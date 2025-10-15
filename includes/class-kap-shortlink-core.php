<?php
/**
 * Core Handler for Kap Shortlink
 *
 * @package kap-shortlink
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Kap_Shortlink_Core {
    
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
        add_action('init', array($this, 'init_hooks'));
    }
    
    /**
     * Initialize hooks
     */
    public function init_hooks() {
        // Any core initialization can go here
    }
    
    /**
     * Generate a random slug if not provided
     */
    public function generate_random_slug($length = 6) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ_-';
        $random_string = '';
        
        for ($i = 0; $i < $length; $i++) {
            $random_string .= $characters[wp_rand(0, strlen($characters) - 1)];
        }
        
        return $random_string;
    }
    
    /**
     * Validate slug to ensure it doesn't conflict with existing WordPress pages/posts
     */
    public function validate_slug($slug) {
        global $wpdb;
        
        // Check if slug conflicts with WordPress core rewrite rules
        $wp_reserved_slugs = array(
            'category', 'tag', 'tax', 'post', 'page', 'attachment',
            'author', 'archive', 'date', 'year', 'month', 'day', 'time',
            'feed', 'comment', 'trackback', 'embed', 'preview'
        );
        
        if (in_array($slug, $wp_reserved_slugs)) {
            return false;
        }
        
        // Check if slug exists in WordPress pages/posts
        $post = get_page_by_path($slug, OBJECT, array('page', 'post', 'product', 'product_variation', 'shop_order', 'shop_coupon', 'attachment'));
        if ($post) {
            return false;
        }
        
        // Check if slug already exists in our shortlinks table
        $table_name = $wpdb->prefix . 'kap_shortlinks';
        $existing_shortlink = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $table_name WHERE slug = %s",
                $slug
            )
        );
        
        if ($existing_shortlink > 0) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Get statistics for a shortlink
     */
    public function get_shortlink_stats($shortlink_id) {
        global $wpdb;
        
        $clicks_table = $wpdb->prefix . 'kap_clicks';
        
        // Get total clicks
        $total_clicks = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $clicks_table WHERE shortlink_id = %d",
                $shortlink_id
            )
        );
        
        // Get unique clicks (by IP)
        $unique_clicks = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(DISTINCT ip_address) FROM $clicks_table WHERE shortlink_id = %d",
                $shortlink_id
            )
        );
        
        // Get clicks by platform
        $clicks_by_platform = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT platform, COUNT(*) as count FROM $clicks_table WHERE shortlink_id = %d GROUP BY platform",
                $shortlink_id
            )
        );
        
        return array(
            'total_clicks' => intval($total_clicks),
            'unique_clicks' => intval($unique_clicks),
            'clicks_by_platform' => $clicks_by_platform
        );
    }
    
    /**
     * Get overall statistics
     */
    public function get_overall_stats() {
        global $wpdb;
        
        $shortlinks_table = $wpdb->prefix . 'kap_shortlinks';
        $clicks_table = $wpdb->prefix . 'kap_clicks';
        
        // Check if tables exist before querying
        if ($wpdb->get_var("SHOW TABLES LIKE '$shortlinks_table'") !== $shortlinks_table) {
            // Return empty stats if table doesn't exist
            return array(
                'total_shortlinks' => 0,
                'total_clicks' => 0,
                'total_unique_clicks' => 0
            );
        }
        
        // Check if clicks table exists before querying
        if ($wpdb->get_var("SHOW TABLES LIKE '$clicks_table'") !== $clicks_table) {
            // Return stats with only shortlinks count if clicks table doesn't exist
            $total_shortlinks = $wpdb->get_var("SELECT COUNT(*) FROM $shortlinks_table WHERE status = 1");
            return array(
                'total_shortlinks' => intval($total_shortlinks),
                'total_clicks' => 0,
                'total_unique_clicks' => 0
            );
        }
        
        // Total shortlinks
        $total_shortlinks = $wpdb->get_var("SELECT COUNT(*) FROM $shortlinks_table WHERE status = 1");
        
        // Total clicks - count all click records
        $total_clicks = $wpdb->get_var("SELECT COUNT(*) FROM $clicks_table WHERE shortlink_id IN (SELECT id FROM $shortlinks_table WHERE status = 1)");
        
        // Total unique clicks - count unique IP addresses
        $total_unique_clicks = $wpdb->get_var("SELECT COUNT(DISTINCT ip_address) FROM $clicks_table WHERE shortlink_id IN (SELECT id FROM $shortlinks_table WHERE status = 1)");
        
        return array(
            'total_shortlinks' => intval($total_shortlinks),
            'total_clicks' => intval($total_clicks),
            'total_unique_clicks' => intval($total_unique_clicks)
        );
    }
    
    /**
     * Check if a URL is valid
     */
    public function is_valid_url($url) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    
    /**
     * Check if a URL is accessible
     */
    public function is_url_accessible($url) {
        $response = wp_remote_head($url, array(
            'timeout' => 10,
            'httpversion' => '1.1'
        ));
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        
        // Consider URL accessible if status code is 2xx or 3xx
        return $status_code >= 200 && $status_code < 400;
    }
}
