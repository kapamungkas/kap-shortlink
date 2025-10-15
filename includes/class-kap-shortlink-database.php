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
            country_code varchar(5) DEFAULT NULL,
            country_name varchar(100) DEFAULT NULL,
            region varchar(100) DEFAULT NULL,
            city varchar(100) DEFAULT NULL,
            os varchar(100) DEFAULT NULL,
            browser varchar(100) DEFAULT NULL,
            utm_source varchar(200) DEFAULT NULL,
            utm_medium varchar(200) DEFAULT NULL,
            utm_campaign varchar(200) DEFAULT NULL,
            utm_term varchar(200) DEFAULT NULL,
            utm_content varchar(200) DEFAULT NULL,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($clicks_sql);
        
        // Add indexes separately to ensure they are created properly
        $indexes_sql = array(
            "ALTER TABLE %s ADD KEY shortlink_id (shortlink_id);",
            "ALTER TABLE %s ADD KEY ip_address (ip_address);",
            "ALTER TABLE %s ADD KEY clicked_at (clicked_at);",
            "ALTER TABLE %s ADD KEY country_code (country_code);",
            "ALTER TABLE %s ADD KEY platform (platform);",
            "ALTER TABLE %s ADD KEY os (os);",
            "ALTER TABLE %s ADD KEY browser (browser);"
        );
        
        foreach ($indexes_sql as $sql_template) {
            // Only add index if it doesn't exist already
            $index_name = $this->extract_index_name_from_template($sql_template);
            $existing_indexes = $wpdb->get_results($wpdb->prepare("SHOW INDEX FROM %s", $clicks_table_name), 'ARRAY_A');
            $existing_index_names = array_column($existing_indexes, 'Key_name');
            
            if (!in_array($index_name, $existing_index_names)) {
                $sql = sprintf($sql_template, $wpdb->esc_like($clicks_table_name));
                $wpdb->query($sql);
            }
        }
    }
    
    /**
     * Extract index name from ALTER TABLE statement
     */
    private function extract_index_name($sql) {
        // Extract the index name from the SQL statement
        preg_match('/ADD KEY ([^ ]+)/', $sql, $matches);
        if (!empty($matches[1])) {
            return trim($matches[1], '();');
        }
        return '';
    }
    
    /**
     * Extract index name from ALTER TABLE template
     */
    private function extract_index_name_from_template($template) {
        // Extract the index name from the template by replacing placeholder and using the same logic
        $sql = sprintf($template, 'dummy_table');
        return $this->extract_index_name($sql);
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
            if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table)) !== $table) {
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
