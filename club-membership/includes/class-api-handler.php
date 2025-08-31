<?php

if (!defined('ABSPATH')) {
    exit;
}

class Club_Membership_API_Handler {
    
    public function __construct() {
        add_action('rest_api_init', array($this, 'register_rest_fields'));
        add_action('rest_api_init', array($this, 'register_custom_endpoints'));
        add_filter('woocommerce_rest_customer_schema', array($this, 'add_club_fields_to_customer_schema'));
        add_filter('woocommerce_rest_prepare_customer', array($this, 'add_club_data_to_customer_response'), 10, 3);
    }
    
    public function register_rest_fields() {
        register_rest_field('user', 'club_member', array(
            'get_callback' => array($this, 'get_club_member_meta'),
            'update_callback' => array($this, 'update_club_member_meta'),
            'schema' => array('type' => 'string', 'enum' => array('yes', 'no'))
        ));
        
        register_rest_field('user', 'club_points', array(
            'get_callback' => array($this, 'get_club_points_meta'),
            'update_callback' => array($this, 'update_club_points_meta'),
            'schema' => array('type' => 'integer', 'minimum' => 0)
        ));
        
        register_rest_field('user', 'club_welcome_benefit', array(
            'get_callback' => array($this, 'get_club_welcome_benefit_meta'),
            'update_callback' => array($this, 'update_club_welcome_benefit_meta'),
            'schema' => array('type' => 'number', 'minimum' => 0)
        ));
        
        register_rest_field('user', 'club_birthday', array(
            'get_callback' => array($this, 'get_club_birthday_meta'),
            'update_callback' => array($this, 'update_club_birthday_meta'),
            'schema' => array('type' => 'string', 'format' => 'date')
        ));
    }
    
    public function register_custom_endpoints() {
        register_rest_route('club-membership/v1', '/join', array(
            'methods' => 'POST',
            'callback' => array($this, 'handle_join_request'),
            'permission_callback' => '__return_true',
            'args' => array(
                'first_name' => array('required' => true, 'type' => 'string'),
                'last_name' => array('required' => true, 'type' => 'string'),
                'phone_mobile' => array('required' => true, 'type' => 'string'),
                'email' => array('required' => true, 'type' => 'string', 'format' => 'email'),
                'birthday' => array('required' => true, 'type' => 'string', 'format' => 'date')
            )
        ));
        
        register_rest_route('club-membership/v1', '/user/(?P<user_id>\d+)/benefits', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_user_benefits'),
            'permission_callback' => array($this, 'check_user_permissions')
        ));
        
        register_rest_route('club-membership/v1', '/user/(?P<user_id>\d+)/points/use', array(
            'methods' => 'POST',
            'callback' => array($this, 'use_points'),
            'permission_callback' => array($this, 'check_user_permissions'),
            'args' => array(
                'points' => array('required' => true, 'type' => 'integer', 'minimum' => 1),
                'order_total' => array('required' => true, 'type' => 'number', 'minimum' => 0)
            )
        ));
    }
    
    public function get_club_member_meta($user, $field_name, $request) {
        return get_user_meta($user['id'], 'club_member', true) ?: 'no';
    }
    
    public function update_club_member_meta($value, $user, $field_name) {
        if (!current_user_can('edit_user', $user->ID)) {
            return new WP_Error('rest_cannot_update', 'Sorry, you are not allowed to update this user.', array('status' => rest_authorization_required_code()));
        }
        
        return update_user_meta($user->ID, 'club_member', $value);
    }
    
    public function get_club_points_meta($user, $field_name, $request) {
        return intval(get_user_meta($user['id'], 'club_points', true));
    }
    
    public function update_club_points_meta($value, $user, $field_name) {
        if (!current_user_can('edit_user', $user->ID)) {
            return new WP_Error('rest_cannot_update', 'Sorry, you are not allowed to update this user.', array('status' => rest_authorization_required_code()));
        }
        
        return update_user_meta($user->ID, 'club_points', intval($value));
    }
    
    public function get_club_welcome_benefit_meta($user, $field_name, $request) {
        return floatval(get_user_meta($user['id'], 'club_welcome_benefit', true));
    }
    
    public function update_club_welcome_benefit_meta($value, $user, $field_name) {
        if (!current_user_can('edit_user', $user->ID)) {
            return new WP_Error('rest_cannot_update', 'Sorry, you are not allowed to update this user.', array('status' => rest_authorization_required_code()));
        }
        
        return update_user_meta($user->ID, 'club_welcome_benefit', floatval($value));
    }
    
    public function get_club_birthday_meta($user, $field_name, $request) {
        return get_user_meta($user['id'], 'club_birthday', true) ?: '';
    }
    
    public function update_club_birthday_meta($value, $user, $field_name) {
        if (!current_user_can('edit_user', $user->ID)) {
            return new WP_Error('rest_cannot_update', 'Sorry, you are not allowed to update this user.', array('status' => rest_authorization_required_code()));
        }
        
        return update_user_meta($user->ID, 'club_birthday', sanitize_text_field($value));
    }
    
    public function add_club_fields_to_customer_schema($schema) {
        $schema['properties']['club_member'] = array(
            'description' => 'Whether the customer is a club member',
            'type' => 'string',
            'enum' => array('yes', 'no'),
            'context' => array('view', 'edit')
        );
        
        $schema['properties']['club_points'] = array(
            'description' => 'Customer club points',
            'type' => 'integer',
            'minimum' => 0,
            'context' => array('view', 'edit')
        );
        
        $schema['properties']['club_welcome_benefit'] = array(
            'description' => 'Customer welcome benefit amount',
            'type' => 'number',
            'minimum' => 0,
            'context' => array('view', 'edit')
        );
        
        $schema['properties']['club_birthday'] = array(
            'description' => 'Customer birthday',
            'type' => 'string',
            'format' => 'date',
            'context' => array('view', 'edit')
        );
        
        return $schema;
    }
    
    public function add_club_data_to_customer_response($response, $user_data, $request) {
        $user_id = $user_data->ID;
        
        $response->data['club_member'] = get_user_meta($user_id, 'club_member', true) ?: 'no';
        $response->data['club_points'] = intval(get_user_meta($user_id, 'club_points', true));
        $response->data['club_welcome_benefit'] = floatval(get_user_meta($user_id, 'club_welcome_benefit', true));
        $response->data['club_birthday'] = get_user_meta($user_id, 'club_birthday', true) ?: '';
        
        return $response;
    }
    
    public function handle_join_request($request) {
        $params = $request->get_params();
        
        if (!$this->validate_phone_format($params['phone_mobile'])) {
            return new WP_Error('invalid_phone', 'Phone number must be 10 digits starting with 0.', array('status' => 400));
        }
        
        if (!$this->validate_birthday($params['birthday'])) {
            return new WP_Error('invalid_birthday', 'Invalid birthday format. Use YYYY-MM-DD.', array('status' => 400));
        }
        
        $database = new Club_Membership_Database();
        
        if ($database->is_email_in_queue($params['email'])) {
            return new WP_Error('email_exists', 'Email is already in the verification queue.', array('status' => 409));
        }
        
        if ($database->is_phone_in_queue($params['phone_mobile'])) {
            return new WP_Error('phone_exists', 'Phone number is already in the verification queue.', array('status' => 409));
        }
        
        $result = $database->add_new_member_to_queue($params);
        
        if ($result === false) {
            return new WP_Error('database_error', 'Failed to add member to queue.', array('status' => 500));
        }
        
        global $wpdb;
        
        return new WP_REST_Response(array(
            'success' => true,
            'message' => 'Membership request submitted successfully. You will be contacted soon.',
            'queue_id' => $wpdb->insert_id
        ), 201);
    }
    
    public function get_user_benefits($request) {
        $user_id = $request['user_id'];
        $points_manager = new Club_Points_Manager();
        
        if (!$points_manager->is_club_member($user_id)) {
            return new WP_Error('not_member', 'User is not a club member.', array('status' => 403));
        }
        
        return new WP_REST_Response(array(
            'points' => $points_manager->get_user_points($user_id),
            'welcome_benefit' => $points_manager->get_user_welcome_benefit($user_id),
            'is_birthday' => $points_manager->is_user_birthday($user_id),
            'birthday_discount_percentage' => $points_manager->get_birthday_discount_percentage()
        ));
    }
    
    public function use_points($request) {
        $user_id = $request['user_id'];
        $points_to_use = $request['points'];
        $order_total = $request['order_total'];
        
        $points_manager = new Club_Points_Manager();
        
        if (!$points_manager->is_club_member($user_id)) {
            return new WP_Error('not_member', 'User is not a club member.', array('status' => 403));
        }
        
        $available_points = $points_manager->get_user_points($user_id);
        $calculation = $points_manager->calculate_point_usage($order_total, $available_points, $points_to_use);
        
        if ($calculation['points_used'] !== $points_to_use) {
            return new WP_Error('insufficient_points', 'Cannot use the requested amount of points.', array('status' => 400));
        }
        
        $new_balance = $points_manager->deduct_points($user_id, $points_to_use, 'Order checkout');
        
        if ($new_balance === false) {
            return new WP_Error('deduction_failed', 'Failed to deduct points.', array('status' => 500));
        }
        
        return new WP_REST_Response(array(
            'success' => true,
            'points_used' => $calculation['points_used'],
            'discount_amount' => $calculation['discount_amount'],
            'new_balance' => $new_balance
        ));
    }
    
    public function check_user_permissions($request) {
        $user_id = $request['user_id'];
        $current_user_id = get_current_user_id();
        
        if ($current_user_id === 0) {
            return false;
        }
        
        return $current_user_id == $user_id || current_user_can('manage_options');
    }
    
    private function validate_phone_format($phone) {
        return preg_match('/^0\d{9}$/', $phone);
    }
    
    private function validate_birthday($birthday) {
        $date = DateTime::createFromFormat('Y-m-d', $birthday);
        return $date && $date->format('Y-m-d') === $birthday;
    }
}