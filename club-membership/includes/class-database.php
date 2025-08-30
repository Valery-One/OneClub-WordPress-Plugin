<?php

if (!defined('ABSPATH')) {
    exit;
}

class Club_Membership_Database {
    
    public function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $tables = array(
            $this->create_new_members_queue_table($charset_collate),
            $this->create_plugin_settings_table($charset_collate)
        );
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        foreach ($tables as $table_sql) {
            dbDelta($table_sql);
        }
    }
    
    private function create_new_members_queue_table($charset_collate) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'new_members_verification_q';
        
        return "CREATE TABLE $table_name (
            id INT AUTO_INCREMENT PRIMARY KEY,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            phone_mobile VARCHAR(10) NOT NULL,
            email VARCHAR(100) NOT NULL,
            birthday DATE NOT NULL,
            submission_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            status ENUM('pending', 'processed', 'failed') DEFAULT 'pending',
            wp_user_id INT NULL,
            INDEX idx_email (email),
            INDEX idx_phone (phone_mobile),
            INDEX idx_status (status)
        ) $charset_collate;";
    }
    
    private function create_plugin_settings_table($charset_collate) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'club_plugin_settings';
        
        return "CREATE TABLE $table_name (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT NOT NULL,
            setting_type ENUM('string', 'integer', 'decimal', 'boolean') DEFAULT 'string',
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) $charset_collate;";
    }
    
    public function add_new_member_to_queue($data) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'new_members_verification_q';
        
        return $wpdb->insert(
            $table_name,
            array(
                'first_name' => sanitize_text_field($data['first_name']),
                'last_name' => sanitize_text_field($data['last_name']),
                'phone_mobile' => sanitize_text_field($data['phone_mobile']),
                'email' => sanitize_email($data['email']),
                'birthday' => sanitize_text_field($data['birthday'])
            ),
            array('%s', '%s', '%s', '%s', '%s')
        );
    }
    
    public function get_pending_members() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'new_members_verification_q';
        
        return $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM $table_name WHERE status = %s ORDER BY submission_date ASC", 'pending')
        );
    }
    
    public function update_member_queue_status($id, $status, $wp_user_id = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'new_members_verification_q';
        
        $data = array('status' => $status);
        $format = array('%s');
        
        if ($wp_user_id) {
            $data['wp_user_id'] = $wp_user_id;
            $format[] = '%d';
        }
        
        return $wpdb->update(
            $table_name,
            $data,
            array('id' => $id),
            $format,
            array('%d')
        );
    }
    
    public function is_email_in_queue($email) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'new_members_verification_q';
        
        $result = $wpdb->get_var(
            $wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE email = %s AND status = %s", $email, 'pending')
        );
        
        return $result > 0;
    }
    
    public function is_phone_in_queue($phone) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'new_members_verification_q';
        
        $result = $wpdb->get_var(
            $wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE phone_mobile = %s AND status = %s", $phone, 'pending')
        );
        
        return $result > 0;
    }
}