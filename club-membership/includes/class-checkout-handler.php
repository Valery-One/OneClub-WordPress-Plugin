<?php

if (!defined('ABSPATH')) {
    exit;
}

class Club_Membership_Checkout_Handler {
    
    private $points_manager;
    
    public function __construct() {
        $this->points_manager = new Club_Points_Manager();
        
        add_action('woocommerce_checkout_init', array($this, 'init_checkout_hooks'));
        add_action('woocommerce_review_order_before_payment', array($this, 'display_club_benefits'));
        add_action('woocommerce_checkout_process', array($this, 'apply_benefits'));
        add_action('woocommerce_checkout_order_processed', array($this, 'process_order_points'), 10, 1);
        add_action('wp_enqueue_scripts', array($this, 'enqueue_checkout_scripts'));
        
        add_action('wp_ajax_use_club_points', array($this, 'ajax_use_points'));
        add_action('wp_ajax_use_welcome_benefit', array($this, 'ajax_use_welcome_benefit'));
        add_action('wp_ajax_nopriv_use_club_points', array($this, 'ajax_use_points'));
        add_action('wp_ajax_nopriv_use_welcome_benefit', array($this, 'ajax_use_welcome_benefit'));
    }
    
    public function init_checkout_hooks() {
        if (!is_admin() && function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('order-pay')) {
            return;
        }
    }
    
    public function enqueue_checkout_scripts() {
        if (is_checkout() || is_cart()) {
            wp_enqueue_script(
                'club-membership-checkout',
                CLUB_MEMBERSHIP_PLUGIN_URL . 'public/js/club-membership.js',
                array('jquery'),
                CLUB_MEMBERSHIP_VERSION,
                true
            );
            
            wp_localize_script('club-membership-checkout', 'club_membership_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('club_membership_nonce'),
                'user_id' => get_current_user_id()
            ));
        }
    }
    
    public function display_club_benefits() {
        $user_id = get_current_user_id();
        
        if (!$user_id) {
            $this->display_non_member_message();
            return;
        }
        
        if (!$this->points_manager->is_club_member($user_id)) {
            $this->display_non_member_message();
            return;
        }
        
        $this->display_member_benefits($user_id);
    }
    
    private function display_non_member_message() {
        echo '<div class="club-benefits-section non-member">';
        echo '<p>Are you a club member? <a href="#" id="club-login-link">Sign in here</a> to enjoy club benefits.</p>';
        echo '<p>Not a member? <a href="#" id="club-join-link">Join now</a> and start earning points!</p>';
        echo '</div>';
    }
    
    private function display_member_benefits($user_id) {
        $points = $this->points_manager->get_user_points($user_id);
        $welcome_benefit = $this->points_manager->get_user_welcome_benefit($user_id);
        $is_birthday = $this->points_manager->is_user_birthday($user_id);
        $birthday_discount = 0;
        
        if ($is_birthday && function_exists('WC') && WC()->cart) {
            $cart_total = WC()->cart->get_subtotal();
            $birthday_discount = $this->points_manager->calculate_birthday_discount($cart_total);
        }
        
        echo '<div class="club-benefits-section member">';
        echo '<h3>🎖️ Club Benefits</h3>';
        
        if ($points > 0) {
            echo '<div class="points-display">';
            echo '<p>Points Available: <span id="user-points">' . $points . '</span></p>';
            echo '<button type="button" class="button use-points-btn" id="use-points-btn">Use Points</button>';
            echo '</div>';
        }
        
        if ($welcome_benefit > 0) {
            echo '<div class="welcome-benefit">';
            echo '<p>Welcome Bonus: <span id="welcome-amount">' . (function_exists('wc_price') ? wc_price($welcome_benefit) : '$' . number_format($welcome_benefit, 2)) . '</span></p>';
            echo '<button type="button" class="button use-welcome-btn" id="use-welcome-btn">Use Welcome Bonus</button>';
            echo '</div>';
        }
        
        if ($is_birthday) {
            echo '<div class="birthday-discount active">';
            echo '<p>🎂 Birthday Discount Applied: ' . (function_exists('wc_price') ? wc_price($birthday_discount) : '$' . number_format($birthday_discount, 2)) . ' (' . $this->points_manager->get_birthday_discount_percentage() . '%)</p>';
            echo '</div>';
        }
        
        echo '<div class="benefits-summary" id="benefits-summary" style="display: none;">';
        echo '<h4>Applied Benefits:</h4>';
        echo '<ul id="applied-benefits-list"></ul>';
        echo '<p><strong>Total Savings: <span id="total-savings">0</span></strong></p>';
        echo '</div>';
        
        echo '</div>';
        
        $this->display_points_modal();
    }
    
    private function display_points_modal() {
        echo '<div id="points-selection-modal" class="club-modal" style="display: none;">';
        echo '<div class="modal-content">';
        echo '<span class="close-modal">&times;</span>';
        echo '<h3>Use Your Points</h3>';
        echo '<p>Available Points: <span id="modal-available-points"></span></p>';
        echo '<div class="points-slider-container">';
        echo '<input type="range" id="points-slider" min="0" max="100" step="1" value="0">';
        echo '</div>';
        echo '<div class="points-preview">';
        echo '<p>Points to use: <span id="points-to-use">0</span></p>';
        echo '<p>Discount amount: <span id="discount-preview">' . (function_exists('wc_price') ? wc_price(0) : '$0.00') . '</span></p>';
        echo '</div>';
        echo '<button type="button" class="button button-primary" id="apply-points">Apply Points</button>';
        echo '</div>';
        echo '</div>';
    }
    
    public function apply_benefits() {
        $user_id = get_current_user_id();
        
        if (!$user_id || !$this->points_manager->is_club_member($user_id)) {
            return;
        }
        
        $this->apply_birthday_discount($user_id);
        $this->apply_session_benefits($user_id);
    }
    
    private function apply_birthday_discount($user_id) {
        if ($this->points_manager->is_user_birthday($user_id) && function_exists('WC') && WC()->cart) {
            $cart_total = WC()->cart->get_subtotal();
            $discount_amount = $this->points_manager->calculate_birthday_discount($cart_total);
            
            if ($discount_amount > 0) {
                WC()->cart->add_fee('Birthday Discount', -$discount_amount);
            }
        }
    }
    
    private function apply_session_benefits($user_id) {
        $session_points = (function_exists('WC') && WC()->session) ? WC()->session->get('club_points_to_use', 0) : 0;
        $session_welcome = (function_exists('WC') && WC()->session) ? WC()->session->get('club_welcome_benefit_to_use', 0) : 0;
        
        if ($session_points > 0 && function_exists('WC') && WC()->cart) {
            $points_ratio = $this->points_manager->get_points_ratio();
            $discount_amount = $session_points * $points_ratio;
            WC()->cart->add_fee('Points Discount (' . $session_points . ' points)', -$discount_amount);
        }
        
        if ($session_welcome > 0 && function_exists('WC') && WC()->cart) {
            WC()->cart->add_fee('Welcome Bonus', -$session_welcome);
        }
    }
    
    public function process_order_points($order_id) {
        if (!function_exists('wc_get_order')) return;
        $order = wc_get_order($order_id);
        $user_id = $order->get_user_id();
        
        if (!$user_id || !$this->points_manager->is_club_member($user_id)) {
            return;
        }
        
        $session_points = (function_exists('WC') && WC()->session) ? WC()->session->get('club_points_to_use', 0) : 0;
        $session_welcome = (function_exists('WC') && WC()->session) ? WC()->session->get('club_welcome_benefit_to_use', 0) : 0;
        
        if ($session_points > 0) {
            $this->points_manager->deduct_points($user_id, $session_points, 'Order #' . $order_id);
            $order->add_order_note('Used ' . $session_points . ' club points for discount.');
            if (function_exists('WC') && WC()->session) {
                WC()->session->__unset('club_points_to_use');
            }
        }
        
        if ($session_welcome > 0) {
            $this->points_manager->use_welcome_benefit($user_id);
            $order->add_order_note('Used welcome benefit of ' . (function_exists('wc_price') ? wc_price($session_welcome) : '$' . number_format($session_welcome, 2)) . '.');
            if (function_exists('WC') && WC()->session) {
                WC()->session->__unset('club_welcome_benefit_to_use');
            }
        }
        
        $order_total = $order->get_total();
        $earned_points = $this->points_manager->calculate_points_from_order($order_total);
        
        if ($earned_points > 0) {
            $this->points_manager->add_points($user_id, $earned_points, 'Order #' . $order_id);
            $order->add_order_note('Customer earned ' . $earned_points . ' club points from this order.');
        }
    }
    
    public function ajax_use_points() {
        check_ajax_referer('club_membership_nonce', 'nonce');
        
        $user_id = intval($_POST['user_id']);
        $points_to_use = intval($_POST['points']);
        $order_total = floatval($_POST['order_total']);
        
        if ($user_id !== get_current_user_id()) {
            wp_die('Unauthorized');
        }
        
        $available_points = $this->points_manager->get_user_points($user_id);
        $calculation = $this->points_manager->calculate_point_usage($order_total, $available_points, $points_to_use);
        
        if (function_exists('WC') && WC()->session) {
            WC()->session->set('club_points_to_use', $calculation['points_used']);
        }
        
        wp_send_json_success(array(
            'points_used' => $calculation['points_used'],
            'discount_amount' => $calculation['discount_amount'],
            'discount_formatted' => function_exists('wc_price') ? wc_price($calculation['discount_amount']) : '$' . number_format($calculation['discount_amount'], 2)
        ));
    }
    
    public function ajax_use_welcome_benefit() {
        check_ajax_referer('club_membership_nonce', 'nonce');
        
        $user_id = intval($_POST['user_id']);
        
        if ($user_id !== get_current_user_id()) {
            wp_die('Unauthorized');
        }
        
        $welcome_benefit = $this->points_manager->get_user_welcome_benefit($user_id);
        
        if ($welcome_benefit > 0) {
            if (function_exists('WC') && WC()->session) {
                WC()->session->set('club_welcome_benefit_to_use', $welcome_benefit);
            }
            
            wp_send_json_success(array(
                'benefit_amount' => $welcome_benefit,
                'benefit_formatted' => function_exists('wc_price') ? wc_price($welcome_benefit) : '$' . number_format($welcome_benefit, 2)
            ));
        } else {
            wp_send_json_error('No welcome benefit available');
        }
    }
}