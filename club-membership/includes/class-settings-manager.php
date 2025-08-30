<?php

if (!defined('ABSPATH')) {
    exit;
}

class Club_Settings_Manager {
    
    private $default_settings = array(
        'points_to_currency_ratio' => '2',
        'birthday_discount_percentage' => '10',
        'minimum_order_for_points' => '50',
        'max_points_usage_percentage' => '100',
        'welcome_benefit_default' => '0',
        'enable_email_notifications' => 'yes',
        'popup_delay_seconds' => '3'
    );
    
    public function __construct() {
        
    }
    
    public function initialize_default_settings() {
        foreach ($this->default_settings as $key => $value) {
            if (!$this->setting_exists($key)) {
                $this->save_setting($key, $value);
            }
        }
    }
    
    public function get_setting($key, $default = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'club_plugin_settings';
        
        $result = $wpdb->get_row(
            $wpdb->prepare("SELECT setting_value, setting_type FROM $table_name WHERE setting_key = %s", $key)
        );
        
        if ($result) {
            return $this->cast_setting_value($result->setting_value, $result->setting_type);
        }
        
        return $default !== null ? $default : (isset($this->default_settings[$key]) ? $this->default_settings[$key] : null);
    }
    
    public function save_setting($key, $value, $type = null) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'club_plugin_settings';
        
        if ($type === null) {
            $type = $this->detect_setting_type($value);
        }
        
        $existing = $wpdb->get_var(
            $wpdb->prepare("SELECT id FROM $table_name WHERE setting_key = %s", $key)
        );
        
        if ($existing) {
            return $wpdb->update(
                $table_name,
                array(
                    'setting_value' => $value,
                    'setting_type' => $type
                ),
                array('setting_key' => $key),
                array('%s', '%s'),
                array('%s')
            );
        } else {
            return $wpdb->insert(
                $table_name,
                array(
                    'setting_key' => $key,
                    'setting_value' => $value,
                    'setting_type' => $type
                ),
                array('%s', '%s', '%s')
            );
        }
    }
    
    public function delete_setting($key) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'club_plugin_settings';
        
        return $wpdb->delete(
            $table_name,
            array('setting_key' => $key),
            array('%s')
        );
    }
    
    public function get_all_settings() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'club_plugin_settings';
        
        $results = $wpdb->get_results("SELECT setting_key, setting_value, setting_type FROM $table_name");
        
        $settings = array();
        foreach ($results as $result) {
            $settings[$result->setting_key] = $this->cast_setting_value($result->setting_value, $result->setting_type);
        }
        
        foreach ($this->default_settings as $key => $default_value) {
            if (!isset($settings[$key])) {
                $settings[$key] = $default_value;
            }
        }
        
        return $settings;
    }
    
    private function setting_exists($key) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'club_plugin_settings';
        
        $result = $wpdb->get_var(
            $wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE setting_key = %s", $key)
        );
        
        return $result > 0;
    }
    
    private function detect_setting_type($value) {
        if (is_bool($value) || $value === 'yes' || $value === 'no') {
            return 'boolean';
        } elseif (is_int($value) || (is_string($value) && ctype_digit($value))) {
            return 'integer';
        } elseif (is_float($value) || (is_string($value) && is_numeric($value) && strpos($value, '.') !== false)) {
            return 'decimal';
        } else {
            return 'string';
        }
    }
    
    private function cast_setting_value($value, $type) {
        switch ($type) {
            case 'boolean':
                return $value === 'yes' || $value === '1' || $value === 'true';
            case 'integer':
                return intval($value);
            case 'decimal':
                return floatval($value);
            default:
                return $value;
        }
    }
}