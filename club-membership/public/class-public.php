<?php

if (!defined('ABSPATH')) {
    exit;
}

class Club_Membership_Public {
    
    private $points_manager;
    private $database;
    
    public function __construct() {
        $this->points_manager = new Club_Points_Manager();
        $this->database = new Club_Membership_Database();
        
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_shortcode('club_join_form', array($this, 'display_join_form'));
        add_action('wp_footer', array($this, 'add_popups_to_footer'));
        
        add_action('wp_ajax_club_join_form_submit', array($this, 'ajax_handle_join_form'));
        add_action('wp_ajax_nopriv_club_join_form_submit', array($this, 'ajax_handle_join_form'));
        
        add_action('wp_ajax_check_club_membership', array($this, 'ajax_check_membership'));
        add_action('wp_ajax_nopriv_check_club_membership', array($this, 'ajax_check_membership'));
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script(
            'club-membership-public',
            CLUB_MEMBERSHIP_PLUGIN_URL . 'public/js/club-membership.js',
            array('jquery'),
            CLUB_MEMBERSHIP_VERSION,
            true
        );
        
        wp_enqueue_style(
            'club-membership-public',
            CLUB_MEMBERSHIP_PLUGIN_URL . 'public/css/club-membership.css',
            array(),
            CLUB_MEMBERSHIP_VERSION
        );
        
        $settings_manager = new Club_Settings_Manager();
        
        wp_localize_script('club-membership-public', 'club_membership', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('club_membership_public_nonce'),
            'user_id' => get_current_user_id(),
            'is_checkout' => function_exists('is_checkout') ? is_checkout() : false,
            'popup_delay' => $settings_manager->get_setting('popup_delay_seconds', 3) * 1000,
            'currency_symbol' => function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : '$',
            'points_ratio' => $this->points_manager->get_points_ratio()
        ));
    }
    
    public function display_join_form($atts = array()) {
        $atts = shortcode_atts(array(
            'title' => 'Join Our Club',
            'show_benefits' => 'yes'
        ), $atts);
        
        ob_start();
        include CLUB_MEMBERSHIP_PLUGIN_PATH . 'templates/join-form.php';
        return ob_get_clean();
    }
    
    public function add_popups_to_footer() {
        if (is_checkout() && !is_user_logged_in()) {
            include CLUB_MEMBERSHIP_PLUGIN_PATH . 'templates/popups.php';
        }
    }
    
    public function ajax_handle_join_form() {
        check_ajax_referer('club_membership_public_nonce', 'nonce');
        
        $first_name = sanitize_text_field($_POST['first_name']);
        $last_name = sanitize_text_field($_POST['last_name']);
        $phone_mobile = sanitize_text_field($_POST['phone_mobile']);
        $email = sanitize_email($_POST['email']);
        $birthday = sanitize_text_field($_POST['birthday']);
        
        if (empty($first_name) || empty($last_name) || empty($phone_mobile) || empty($email) || empty($birthday)) {
            wp_send_json_error('All fields are required.');
        }
        
        if (!$this->validate_phone_format($phone_mobile)) {
            wp_send_json_error('Phone number must be 10 digits starting with 0.');
        }
        
        if (!is_email($email)) {
            wp_send_json_error('Please enter a valid email address.');
        }
        
        if (!$this->validate_birthday($birthday)) {
            wp_send_json_error('Please enter a valid birthday (YYYY-MM-DD).');
        }
        
        if ($this->database->is_email_in_queue($email)) {
            wp_send_json_error('This email is already in our membership queue.');
        }
        
        if ($this->database->is_phone_in_queue($phone_mobile)) {
            wp_send_json_error('This phone number is already in our membership queue.');
        }
        
        $existing_user = get_user_by('email', $email);
        if ($existing_user && $this->points_manager->is_club_member($existing_user->ID)) {
            wp_send_json_error('You are already a club member! Please log in to access your benefits.');
        }
        
        $result = $this->database->add_new_member_to_queue(array(
            'first_name' => $first_name,
            'last_name' => $last_name,
            'phone_mobile' => $phone_mobile,
            'email' => $email,
            'birthday' => $birthday
        ));
        
        if ($result === false) {
            wp_send_json_error('There was an error submitting your application. Please try again.');
        }
        
        wp_send_json_success('Thank you! Your membership application has been submitted. We will contact you soon.');
    }
    
    public function ajax_check_membership() {
        check_ajax_referer('club_membership_public_nonce', 'nonce');
        
        $email = sanitize_email($_POST['email']);
        
        if (!is_email($email)) {
            wp_send_json_error('Please enter a valid email address.');
        }
        
        $user = get_user_by('email', $email);
        
        if (!$user) {
            wp_send_json_error('No account found with this email address.');
        }
        
        if ($this->points_manager->is_club_member($user->ID)) {
            wp_send_json_success(array(
                'is_member' => true,
                'points' => $this->points_manager->get_user_points($user->ID),
                'welcome_benefit' => $this->points_manager->get_user_welcome_benefit($user->ID),
                'login_url' => wp_login_url(get_permalink())
            ));
        } else {
            wp_send_json_success(array(
                'is_member' => false,
                'has_account' => true
            ));
        }
    }
    
    private function validate_phone_format($phone) {
        return preg_match('/^0\d{9}$/', $phone);
    }
    
    private function validate_birthday($birthday) {
        $date = DateTime::createFromFormat('Y-m-d', $birthday);
        return $date && $date->format('Y-m-d') === $birthday && $date <= new DateTime();
    }
}