<?php
/**
 * Database Handler for Kap Shortlink
 *
 * @package kap-shortlink
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Kap_Shortlink_Database {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Constructor
        add_action('plugins_loaded', array($this, 'ensure_tables_exist'));
    }
    
    /**
     * Create necessary database tables
     */
    public function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Table for link groups (created first to avoid foreign key issues)
        $groups_table_name = $wpdb->prefix . 'kap_link_groups';
        
        $groups_sql = "CREATE TABLE $groups_table_name (
            id int(11) NOT NULL AUTO_INCREMENT,
            name varchar(200) NOT NULL,
            description text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($groups_sql);
        
        // Table for shortlinks
        $table_name = $wpdb->prefix . 'kap_shortlinks';
        
        $sql = "CREATE TABLE $table_name (
            id int(11) NOT NULL AUTO_INCREMENT,
            slug varchar(200) NOT NULL,
            target_url text NOT NULL,
            redirect_type varchar(10) NOT NULL DEFAULT '301',
            group_id int(11) NULL,
            nofollow tinyint(1) NOT NULL DEFAULT 0,
            noindex tinyint(1) NOT NULL DEFAULT 0,
            status tinyint(1) NOT NULL DEFAULT 1,
            click_count int(11) NOT NULL DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY slug (slug),
            KEY group_id (group_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        // Table for click tracking
        $clicks_table_name = $wpdb->prefix . 'kap_clicks';
        
        $clicks_sql = "CREATE TABLE $clicks_table_name (
            id int(11) NOT NULL AUTO_INCREMENT,
            shortlink_id int(11) NOT NULL,
            ip_address varchar(45) NOT NULL,
            user_agent text,
            platform varchar(50) DEFAULT NULL,
            referrer text,
            clicked_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY shortlink_id (shortlink_id),
            KEY ip_address (ip_address),
            KEY clicked_at (clicked_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($clicks_sql);
    }
    
    /**
     * Check if tables exist and create them if they don't
     */
    public function ensure_tables_exist() {
        global $wpdb;
        
        // Check if tables exist
        $tables = array(
            $wpdb->prefix . 'kap_shortlinks',
            $wpdb->prefix . 'kap_link_groups',
            $wpdb->prefix . 'kap_clicks'
        );
        
        $missing_tables = array();
        
        foreach ($tables as $table) {
            if ($wpdb->get_var("SHOW TABLES LIKE '$table'") !== $table) {
                $missing_tables[] = $table;
            }
        }
        
        // If any tables are missing, create them all
        if (!empty($missing_tables)) {
            $this->create_tables();
        }
    }
    
    /**
     * Deactivate plugin
     */
    public function deactivate() {
        // Cleanup if needed
    }
}
