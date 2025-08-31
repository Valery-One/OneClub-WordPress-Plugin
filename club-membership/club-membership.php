<?php
/**
 * Plugin Name: OneClub - Club Membership
 * Plugin URI: https://example.com
 * Description: Complete membership system with points, benefits, and member management.
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: club-membership
 */

if (!defined('ABSPATH')) {
    exit;
}

define('CLUB_MEMBERSHIP_VERSION', '1.0.0');
define('CLUB_MEMBERSHIP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CLUB_MEMBERSHIP_PLUGIN_PATH', plugin_dir_path(__FILE__));

class Club_Membership_Main {
    public function __construct() {
        add_action('plugins_loaded', array($this, 'init'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        add_action('admin_notices', array($this, 'check_woocommerce_dependency'));
    }

    public function init() {
        if (!$this->is_woocommerce_active()) {
            return;
        }
        
        $this->load_dependencies();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }

    private function load_dependencies() {
        require_once CLUB_MEMBERSHIP_PLUGIN_PATH . 'includes/class-database.php';
        require_once CLUB_MEMBERSHIP_PLUGIN_PATH . 'includes/class-settings-manager.php';
        require_once CLUB_MEMBERSHIP_PLUGIN_PATH . 'includes/class-points-manager.php';
        require_once CLUB_MEMBERSHIP_PLUGIN_PATH . 'includes/class-api-handler.php';
        require_once CLUB_MEMBERSHIP_PLUGIN_PATH . 'includes/class-checkout-handler.php';
        require_once CLUB_MEMBERSHIP_PLUGIN_PATH . 'admin/class-admin.php';
        require_once CLUB_MEMBERSHIP_PLUGIN_PATH . 'public/class-public.php';
    }

    private function define_admin_hooks() {
        $admin = new Club_Membership_Admin();
    }

    private function define_public_hooks() {
        $public = new Club_Membership_Public();
    }

    public function activate() {
        // Check if WordPress is fully loaded
        if (!function_exists('add_option')) {
            wp_die('WordPress functions not available during activation.');
        }
        
        // Set activation flag first
        add_option('club_membership_activated', '1');
        
        try {
            // Load required dependencies for activation
            if (!class_exists('Club_Membership_Database')) {
                require_once CLUB_MEMBERSHIP_PLUGIN_PATH . 'includes/class-database.php';
            }
            if (!class_exists('Club_Settings_Manager')) {
                require_once CLUB_MEMBERSHIP_PLUGIN_PATH . 'includes/class-settings-manager.php';
            }
            
            $database = new Club_Membership_Database();
            $database->create_tables();
            
            $settings = new Club_Settings_Manager();
            $settings->initialize_default_settings();
            
        } catch (Exception $e) {
            // Log the error for debugging
            error_log('OneClub Plugin Activation Error: ' . $e->getMessage());
            // Remove activation flag on failure
            delete_option('club_membership_activated');
            wp_die('OneClub Plugin activation failed: ' . $e->getMessage());
        } catch (Error $e) {
            // Catch PHP fatal errors
            error_log('OneClub Plugin Fatal Error: ' . $e->getMessage());
            delete_option('club_membership_activated');
            wp_die('OneClub Plugin fatal error: ' . $e->getMessage());
        }
    }

    public function deactivate() {
        
    }
    
    public function is_woocommerce_active() {
        return class_exists('WooCommerce');
    }
    
    public function check_woocommerce_dependency() {
        if (!$this->is_woocommerce_active()) {
            echo '<div class="error notice">';
            echo '<p><strong>OneClub - Club Membership</strong> requires WooCommerce to be installed and activated. Please install and activate WooCommerce first.</p>';
            echo '</div>';
        }
    }
}

new Club_Membership_Main();