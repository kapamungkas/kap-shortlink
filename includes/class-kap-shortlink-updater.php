<?php
/**
 * Database Updater for Kap Shortlink
 *
 * @package kap-shortlink
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Kap_Shortlink_Updater {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Constructor
    }
    
    public function check_and_update_tables() {
        global $wpdb;
        
        $clicks_table = $wpdb->prefix . 'kap_clicks';
        
        // Check if the clicks table exists
        if ($wpdb->get_var("SHOW TABLES LIKE '$clicks_table'") !== $clicks_table) {
            return; // Table doesn't exist, nothing to update
        }
        
        // Check for missing columns in the clicks table
        $columns = $wpdb->get_results("DESCRIBE $clicks_table", 'ARRAY_A');
        $existing_columns = array_column($columns, 'Field');
        
        // Define required columns
        $required_columns = array(
            'shortlink_id', 'ip_address', 'user_agent', 'platform', 'referrer', 
            'clicked_at', 'country_code', 'country_name', 'region', 'city', 
            'os', 'browser', 'utm_source', 'utm_medium', 'utm_campaign', 
            'utm_term', 'utm_content'
        );
        
        // Check if any required columns are missing
        $missing_columns = array_diff($required_columns, $existing_columns);
        
        if (!empty($missing_columns)) {
            // Add missing columns
            foreach ($missing_columns as $column) {
                $this->add_missing_column($clicks_table, $column);
            }
        }
        
        // Also make sure indexes exist
        $this->ensure_indexes_exist($clicks_table);
    }
    
    private function add_missing_column($table_name, $column_name) {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        switch ($column_name) {
            case 'shortlink_id':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN shortlink_id int(11) NOT NULL AFTER id");
                break;
            case 'ip_address':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN ip_address varchar(45) NOT NULL AFTER shortlink_id");
                break;
            case 'user_agent':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN user_agent text AFTER ip_address");
                break;
            case 'platform':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN platform varchar(50) DEFAULT NULL AFTER user_agent");
                break;
            case 'referrer':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN referrer text AFTER platform");
                break;
            case 'clicked_at':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN clicked_at datetime DEFAULT CURRENT_TIMESTAMP AFTER referrer");
                break;
            case 'country_code':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN country_code varchar(5) DEFAULT NULL AFTER clicked_at");
                break;
            case 'country_name':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN country_name varchar(100) DEFAULT NULL AFTER country_code");
                break;
            case 'region':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN region varchar(100) DEFAULT NULL AFTER country_name");
                break;
            case 'city':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN city varchar(100) DEFAULT NULL AFTER region");
                break;
            case 'os':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN os varchar(100) DEFAULT NULL AFTER city");
                break;
            case 'browser':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN browser varchar(100) DEFAULT NULL AFTER os");
                break;
            case 'utm_source':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN utm_source varchar(200) DEFAULT NULL AFTER browser");
                break;
            case 'utm_medium':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN utm_medium varchar(200) DEFAULT NULL AFTER utm_source");
                break;
            case 'utm_campaign':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN utm_campaign varchar(200) DEFAULT NULL AFTER utm_medium");
                break;
            case 'utm_term':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN utm_term varchar(200) DEFAULT NULL AFTER utm_campaign");
                break;
            case 'utm_content':
                $wpdb->query("ALTER TABLE $table_name ADD COLUMN utm_content varchar(200) DEFAULT NULL AFTER utm_term");
                break;
        }
    }
    
    private function ensure_indexes_exist($table_name) {
        global $wpdb;
        
        // Check and add indexes if they don't exist
        $indexes = $wpdb->get_results("SHOW INDEX FROM $table_name", 'ARRAY_A');
        $existing_indexes = array_column($indexes, 'Key_name');
        
        // Add indexes if they don't exist
        if (!in_array('shortlink_id', $existing_indexes)) {
            $wpdb->query("ALTER TABLE $table_name ADD KEY shortlink_id (shortlink_id)");
        }
        
        if (!in_array('ip_address', $existing_indexes)) {
            $wpdb->query("ALTER TABLE $table_name ADD KEY ip_address (ip_address)");
        }
        
        if (!in_array('clicked_at', $existing_indexes)) {
            $wpdb->query("ALTER TABLE $table_name ADD KEY clicked_at (clicked_at)");
        }
        
        if (!in_array('country_code', $existing_indexes)) {
            $wpdb->query("ALTER TABLE $table_name ADD KEY country_code (country_code)");
        }
        
        if (!in_array('platform', $existing_indexes)) {
            $wpdb->query("ALTER TABLE $table_name ADD KEY platform (platform)");
        }
        
        if (!in_array('os', $existing_indexes)) {
            $wpdb->query("ALTER TABLE $table_name ADD KEY os (os)");
        }
        
        if (!in_array('browser', $existing_indexes)) {
            $wpdb->query("ALTER TABLE $table_name ADD KEY browser (browser)");
        }
    }
}
