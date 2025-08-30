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
    }

    public function init() {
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
        $database = new Club_Membership_Database();
        $database->create_tables();
        
        $settings = new Club_Settings_Manager();
        $settings->initialize_default_settings();
    }

    public function deactivate() {
        
    }
}

new Club_Membership_Main();