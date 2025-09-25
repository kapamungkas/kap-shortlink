<?php
/**
 * Plugin Name: Kap Shortlink
 * Description: A powerful shortlink management plugin with tracking, SEO control, and link management features.
 * Version: 1.0.0
 * Author: Kap Amungkas
 * Text Domain: kap-shortlink
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('KAP_SHORTLINK_VERSION', '1.0.0');
define('KAP_SHORTLINK_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('KAP_SHORTLINK_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include required files
require_once KAP_SHORTLINK_PLUGIN_DIR . 'includes/class-kap-shortlink-core.php';
require_once KAP_SHORTLINK_PLUGIN_DIR . 'includes/class-kap-shortlink-database.php';
require_once KAP_SHORTLINK_PLUGIN_DIR . 'admin/class-kap-shortlink-admin.php';
require_once KAP_SHORTLINK_PLUGIN_DIR . 'public/class-kap-shortlink-public.php';

// Initialize the plugin
class Kap_Shortlink {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->init();
    }
    
    private function init() {
        // Initialize core functionality
        $core = Kap_Shortlink_Core::get_instance();
        
        // Initialize database
        $database = Kap_Shortlink_Database::get_instance();
        
        // Initialize admin interface
        if (is_admin()) {
            $admin = Kap_Shortlink_Admin::get_instance();
        }
        
        // Initialize public functionality
        $public = Kap_Shortlink_Public::get_instance();
        
        // Register activation and deactivation hooks
        register_activation_hook(__FILE__, array($database, 'create_tables'));
        register_activation_hook(__FILE__, array($public, 'activate'));
        register_deactivation_hook(__FILE__, array($database, 'deactivate'));
        
        // Ensure tables exist on every page load (for safety)
        add_action('init', array($database, 'ensure_tables_exist'));
    }
}

// Start the plugin
add_action('plugins_loaded', array('Kap_Shortlink', 'get_instance'));
