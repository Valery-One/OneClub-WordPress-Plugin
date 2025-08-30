<?php

if (!defined('ABSPATH')) {
    exit;
}

class Club_Points_Manager {
    
    private $settings_manager;
    
    public function __construct() {
        $this->settings_manager = new Club_Settings_Manager();
    }
    
    public function get_user_points($user_id) {
        return intval(get_user_meta($user_id, 'club_points', true));
    }
    
    public function add_points($user_id, $points, $reason = '') {
        $current_points = $this->get_user_points($user_id);
        $new_points = $current_points + intval($points);
        
        update_user_meta($user_id, 'club_points', $new_points);
        
        do_action('club_membership_points_added', $user_id, $points, $reason, $new_points);
        
        return $new_points;
    }
    
    public function deduct_points($user_id, $points, $reason = '') {
        $current_points = $this->get_user_points($user_id);
        $points_to_deduct = intval($points);
        
        if ($points_to_deduct > $current_points) {
            return false;
        }
        
        $new_points = $current_points - $points_to_deduct;
        update_user_meta($user_id, 'club_points', $new_points);
        
        do_action('club_membership_points_deducted', $user_id, $points_to_deduct, $reason, $new_points);
        
        return $new_points;
    }
    
    public function calculate_point_usage($order_total, $available_points, $user_selected_points) {
        $max_points = min($available_points, $this->get_max_usable_points($order_total));
        $points_to_use = min($user_selected_points, $max_points);
        
        $discount_amount = $points_to_use * $this->get_points_ratio();
        
        return array(
            'points_used' => $points_to_use,
            'discount_amount' => $discount_amount,
            'remaining_points' => $available_points - $points_to_use
        );
    }
    
    public function get_max_usable_points($order_total) {
        $max_percentage = $this->settings_manager->get_setting('max_points_usage_percentage', 100);
        $points_ratio = $this->get_points_ratio();
        
        $max_discount = ($order_total * $max_percentage) / 100;
        $max_points = floor($max_discount / $points_ratio);
        
        return $max_points;
    }
    
    public function get_points_ratio() {
        return floatval($this->settings_manager->get_setting('points_to_currency_ratio', 2));
    }
    
    public function calculate_points_from_order($order_total) {
        $minimum_order = $this->settings_manager->get_setting('minimum_order_for_points', 50);
        
        if ($order_total < $minimum_order) {
            return 0;
        }
        
        $points_ratio = $this->get_points_ratio();
        return floor($order_total / $points_ratio);
    }
    
    public function get_user_welcome_benefit($user_id) {
        return floatval(get_user_meta($user_id, 'club_welcome_benefit', true));
    }
    
    public function set_user_welcome_benefit($user_id, $amount) {
        return update_user_meta($user_id, 'club_welcome_benefit', floatval($amount));
    }
    
    public function use_welcome_benefit($user_id) {
        $benefit_amount = $this->get_user_welcome_benefit($user_id);
        
        if ($benefit_amount > 0) {
            update_user_meta($user_id, 'club_welcome_benefit', 0);
            do_action('club_membership_welcome_benefit_used', $user_id, $benefit_amount);
            return $benefit_amount;
        }
        
        return 0;
    }
    
    public function is_user_birthday($user_id) {
        $user_birthday = get_user_meta($user_id, 'club_birthday', true);
        
        if (empty($user_birthday)) {
            return false;
        }
        
        $today = date('m-d');
        $birthday = date('m-d', strtotime($user_birthday));
        
        return $today === $birthday;
    }
    
    public function get_birthday_discount_percentage() {
        return intval($this->settings_manager->get_setting('birthday_discount_percentage', 10));
    }
    
    public function calculate_birthday_discount($order_total) {
        $discount_percentage = $this->get_birthday_discount_percentage();
        return ($order_total * $discount_percentage) / 100;
    }
    
    public function is_club_member($user_id) {
        return get_user_meta($user_id, 'club_member', true) === 'yes';
    }
    
    public function make_club_member($user_id, $welcome_benefit = null) {
        update_user_meta($user_id, 'club_member', 'yes');
        
        if ($welcome_benefit === null) {
            $welcome_benefit = $this->settings_manager->get_setting('welcome_benefit_default', 0);
        }
        
        if ($welcome_benefit > 0) {
            $this->set_user_welcome_benefit($user_id, $welcome_benefit);
        }
        
        do_action('club_membership_member_created', $user_id, $welcome_benefit);
        
        return true;
    }
}