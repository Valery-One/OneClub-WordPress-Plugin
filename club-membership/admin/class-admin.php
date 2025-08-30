<?php

if (!defined('ABSPATH')) {
    exit;
}

class Club_Membership_Admin {
    
    private $settings_manager;
    private $database;
    private $points_manager;
    
    public function __construct() {
        $this->settings_manager = new Club_Settings_Manager();
        $this->database = new Club_Membership_Database();
        $this->points_manager = new Club_Points_Manager();
        
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_process_member_queue', array($this, 'ajax_process_member_queue'));
        add_action('wp_ajax_update_member_points', array($this, 'ajax_update_member_points'));
        
        add_filter('manage_users_columns', array($this, 'add_user_columns'));
        add_action('manage_users_custom_column', array($this, 'show_user_column_content'), 10, 3);
        add_action('edit_user_profile', array($this, 'show_user_profile_fields'));
        add_action('show_user_profile', array($this, 'show_user_profile_fields'));
        add_action('edit_user_profile_update', array($this, 'save_user_profile_fields'));
        add_action('personal_options_update', array($this, 'save_user_profile_fields'));
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'Club Membership',
            'Club Membership',
            'manage_options',
            'club-membership',
            array($this, 'display_main_page'),
            'dashicons-groups',
            30
        );
        
        add_submenu_page(
            'club-membership',
            'Settings',
            'Settings',
            'manage_options',
            'club-membership-settings',
            array($this, 'display_settings_page')
        );
        
        add_submenu_page(
            'club-membership',
            'Member Queue',
            'Member Queue',
            'manage_options',
            'club-membership-queue',
            array($this, 'display_queue_page')
        );
        
        add_submenu_page(
            'club-membership',
            'Members',
            'Members',
            'manage_options',
            'club-membership-members',
            array($this, 'display_members_page')
        );
    }
    
    public function register_settings() {
        register_setting('club_membership_settings', 'club_membership_settings');
    }
    
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'club-membership') !== false) {
            wp_enqueue_script(
                'club-membership-admin',
                CLUB_MEMBERSHIP_PLUGIN_URL . 'admin/js/admin.js',
                array('jquery'),
                CLUB_MEMBERSHIP_VERSION,
                true
            );
            
            wp_localize_script('club-membership-admin', 'club_admin_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('club_admin_nonce')
            ));
        }
    }
    
    public function display_main_page() {
        $stats = $this->get_membership_stats();
        include CLUB_MEMBERSHIP_PLUGIN_PATH . 'admin/views/main-page.php';
    }
    
    public function display_settings_page() {
        if (isset($_POST['submit'])) {
            $this->save_settings();
        }
        
        $settings = $this->settings_manager->get_all_settings();
        include CLUB_MEMBERSHIP_PLUGIN_PATH . 'admin/views/settings-page.php';
    }
    
    public function display_queue_page() {
        $pending_members = $this->database->get_pending_members();
        include CLUB_MEMBERSHIP_PLUGIN_PATH . 'admin/views/queue-page.php';
    }
    
    public function display_members_page() {
        $members = $this->get_club_members();
        include CLUB_MEMBERSHIP_PLUGIN_PATH . 'admin/views/members-page.php';
    }
    
    private function save_settings() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        check_admin_referer('club_membership_settings_nonce');
        
        $settings = array(
            'points_to_currency_ratio',
            'birthday_discount_percentage',
            'minimum_order_for_points',
            'max_points_usage_percentage',
            'welcome_benefit_default',
            'enable_email_notifications',
            'popup_delay_seconds'
        );
        
        foreach ($settings as $setting) {
            if (isset($_POST[$setting])) {
                $this->settings_manager->save_setting($setting, sanitize_text_field($_POST[$setting]));
            }
        }
        
        echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
    }
    
    private function get_membership_stats() {
        global $wpdb;
        
        $stats = array();
        
        $stats['total_members'] = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = 'club_member' AND meta_value = 'yes'");
        
        $stats['pending_queue'] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}new_members_verification_q WHERE status = %s",
            'pending'
        ));
        
        $stats['total_points_issued'] = $wpdb->get_var("SELECT SUM(CAST(meta_value AS UNSIGNED)) FROM {$wpdb->usermeta} WHERE meta_key = 'club_points'") ?: 0;
        
        $stats['active_welcome_benefits'] = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = 'club_welcome_benefit' AND CAST(meta_value AS DECIMAL(10,2)) > 0");
        
        return $stats;
    }
    
    private function get_club_members() {
        global $wpdb;
        
        $user_ids = $wpdb->get_col("SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'club_member' AND meta_value = 'yes'");
        
        if (empty($user_ids)) {
            return array();
        }
        
        $users = get_users(array(
            'include' => $user_ids,
            'orderby' => 'registered',
            'order' => 'DESC'
        ));
        
        $members = array();
        foreach ($users as $user) {
            $members[] = array(
                'ID' => $user->ID,
                'display_name' => $user->display_name,
                'email' => $user->user_email,
                'registered' => $user->user_registered,
                'points' => $this->points_manager->get_user_points($user->ID),
                'welcome_benefit' => $this->points_manager->get_user_welcome_benefit($user->ID),
                'birthday' => get_user_meta($user->ID, 'club_birthday', true)
            );
        }
        
        return $members;
    }
    
    public function ajax_process_member_queue() {
        check_ajax_referer('club_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        $queue_id = intval($_POST['queue_id']);
        $action = sanitize_text_field($_POST['action_type']);
        
        if ($action === 'approve') {
            $this->process_member_approval($queue_id);
        } elseif ($action === 'reject') {
            $this->database->update_member_queue_status($queue_id, 'failed');
        }
        
        wp_send_json_success();
    }
    
    private function process_member_approval($queue_id) {
        global $wpdb;
        
        $member_data = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}new_members_verification_q WHERE id = %d",
            $queue_id
        ));
        
        if (!$member_data) {
            return false;
        }
        
        $existing_user = get_user_by('email', $member_data->email);
        
        if ($existing_user) {
            $user_id = $existing_user->ID;
        } else {
            $user_id = wp_create_user(
                $member_data->email,
                wp_generate_password(),
                $member_data->email
            );
            
            if (is_wp_error($user_id)) {
                return false;
            }
            
            wp_update_user(array(
                'ID' => $user_id,
                'first_name' => $member_data->first_name,
                'last_name' => $member_data->last_name,
                'display_name' => $member_data->first_name . ' ' . $member_data->last_name
            ));
        }
        
        update_user_meta($user_id, 'club_birthday', $member_data->birthday);
        $this->points_manager->make_club_member($user_id);
        
        $this->database->update_member_queue_status($queue_id, 'processed', $user_id);
        
        return true;
    }
    
    public function ajax_update_member_points() {
        check_ajax_referer('club_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        $user_id = intval($_POST['user_id']);
        $points = intval($_POST['points']);
        $action_type = sanitize_text_field($_POST['action_type']);
        $reason = sanitize_text_field($_POST['reason']);
        
        if ($action_type === 'add') {
            $new_balance = $this->points_manager->add_points($user_id, $points, $reason);
        } elseif ($action_type === 'deduct') {
            $new_balance = $this->points_manager->deduct_points($user_id, $points, $reason);
        } else {
            wp_send_json_error('Invalid action type');
        }
        
        wp_send_json_success(array('new_balance' => $new_balance));
    }
    
    public function add_user_columns($columns) {
        $columns['club_member'] = 'Club Member';
        $columns['club_points'] = 'Club Points';
        return $columns;
    }
    
    public function show_user_column_content($value, $column_name, $user_id) {
        switch ($column_name) {
            case 'club_member':
                return $this->points_manager->is_club_member($user_id) ? 'Yes' : 'No';
            case 'club_points':
                return $this->points_manager->get_user_points($user_id);
        }
        return $value;
    }
    
    public function show_user_profile_fields($user) {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        $is_member = $this->points_manager->is_club_member($user->ID);
        $points = $this->points_manager->get_user_points($user->ID);
        $welcome_benefit = $this->points_manager->get_user_welcome_benefit($user->ID);
        $birthday = get_user_meta($user->ID, 'club_birthday', true);
        
        include CLUB_MEMBERSHIP_PLUGIN_PATH . 'admin/views/user-profile-fields.php';
    }
    
    public function save_user_profile_fields($user_id) {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        if (isset($_POST['club_member'])) {
            update_user_meta($user_id, 'club_member', sanitize_text_field($_POST['club_member']));
        }
        
        if (isset($_POST['club_points'])) {
            update_user_meta($user_id, 'club_points', intval($_POST['club_points']));
        }
        
        if (isset($_POST['club_welcome_benefit'])) {
            update_user_meta($user_id, 'club_welcome_benefit', floatval($_POST['club_welcome_benefit']));
        }
        
        if (isset($_POST['club_birthday'])) {
            update_user_meta($user_id, 'club_birthday', sanitize_text_field($_POST['club_birthday']));
        }
    }
}