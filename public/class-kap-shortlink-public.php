<?php
/**
 * Public Handler for Kap Shortlink
 *
 * @package kap-shortlink
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Kap_Shortlink_Public {
    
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
        // Add rewrite rules for shortlinks
        add_action('init', array($this, 'add_rewrite_rules'));
        
        // Handle URL redirects
        add_action('template_redirect', array($this, 'handle_redirects')); // Use template_redirect for better compatibility
        
        // Register activation hook for flush rewrite rules
        register_activation_hook(KAP_SHORTLINK_PLUGIN_DIR . 'kap-shortlink.php', array($this, 'activate'));
        
        // Also flush rewrite rules on init for development purposes
        add_action('init', array($this, 'maybe_flush_rewrite_rules'));
    }
    
    /**
     * Ensure database tables exist before performing operations
     */
    private function ensure_tables_exist() {
        $database = Kap_Shortlink_Database::get_instance();
        $database->ensure_tables_exist();
    }
    
    /**
     * Add rewrite rules for shortlinks
     */
    public function add_rewrite_rules() {
        // Add rewrite rule to catch all shortlink requests
        add_rewrite_rule(
            '^([a-zA-Z0-9_-]+)/?$',
            'index.php?kap_shortlink_slug=$matches[1]',
            'top'
        );
        
        // Add a more specific rewrite rule for common WordPress paths to avoid conflicts
        add_rewrite_rule(
            '^(wp-admin|wp-content|wp-includes|wp-json|index|wp|xmlrpc|feed|comments|trackback)/?$',
            'index.php?error=404',
            'top'
        );
        
        // Register the query var
        add_filter('query_vars', array($this, 'add_query_vars'));
    }
    
    /**
     * Add custom query vars
     */
    public function add_query_vars($vars) {
        $vars[] = 'kap_shortlink_slug';
        return $vars;
    }
    
    /**
     * Handle URL redirects
     */
    public function handle_redirects() {
        global $wp_query;
        
        $slug = get_query_var('kap_shortlink_slug');
        
        // Skip if not a shortlink request or in admin
        if (empty($slug) || is_admin() || !is_main_query()) {
            return;
        }
        
        // Check if this slug matches a WordPress page/post
        $post = get_page_by_path($slug, OBJECT, array('page', 'post', 'product', 'product_variation', 'shop_order', 'shop_coupon', 'attachment'));
        if ($post) {
            return; // This slug is already used by a WordPress post/page
        }
        
        // Check if slug exists in our shortlinks table
        $shortlink = $this->get_shortlink_by_slug($slug);
        
        if ($shortlink) {
            // Track the click
            $this->track_click($shortlink->id);
            
            // Perform redirect based on the shortlink's redirect type
            $this->perform_redirect($shortlink);
        } else {
            // If no shortlink found, let WordPress handle it normally
            return;
        }
    }
    
    /**
     * Get shortlink by slug
     */
    private function get_shortlink_by_slug($slug) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'kap_shortlinks';
        
        // Check if table exists before querying
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") !== $table_name) {
            return null;
        }
        
        $shortlink = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $table_name WHERE slug = %s AND status = %d",
                $slug,
                1
            )
        );
        
        return $shortlink;
    }
    
    /**
     * Track click for analytics
     */
    private function track_click($shortlink_id) {
        global $wpdb;
        
        $clicks_table = $wpdb->prefix . 'kap_clicks';
        $shortlinks_table = $wpdb->prefix . 'kap_shortlinks';
        
        // Check if tables exist before performing operations
        if ($wpdb->get_var("SHOW TABLES LIKE '$clicks_table'") !== $clicks_table) {
            return; // Don't track if clicks table doesn't exist
        }
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$shortlinks_table'") !== $shortlinks_table) {
            return; // Don't update click count if shortlinks table doesn't exist
        }
        
        // Get user data
        $ip_address = $this->get_user_ip();
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : '';
        $referrer = isset($_SERVER['HTTP_REFERER']) ? esc_url_raw($_SERVER['HTTP_REFERER']) : '';
        $platform = $this->get_platform();
        
        // Insert click record
        $wpdb->insert(
            $clicks_table,
            array(
                'shortlink_id' => $shortlink_id,
                'ip_address' => $ip_address,
                'user_agent' => $user_agent,
                'platform' => $platform,
                'referrer' => $referrer
            ),
            array(
                '%d',
                '%s',
                '%s',
                '%s',
                '%s'
            )
        );
        
        // Update click count in shortlinks table
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE $shortlinks_table SET click_count = click_count + 1 WHERE id = %d",
                $shortlink_id
            )
        );
    }
    
    /**
     * Get user's IP address
     */
    private function get_user_ip() {
        $ip_keys = array('HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR');
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (array_map('trim', explode(',', $_SERVER[$key])) as $ip) {
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return filter_var($_SERVER['REMOTE_ADDR'], FILTER_VALIDATE_IP) ?: '0.0.0.0';
    }
    
    /**
     * Determine user platform
     */
    private function get_platform() {
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        if (preg_match('/mobile|android|blackberry|iphone|ipod|opera mini|iemobile|windows phone/i', $user_agent)) {
            return 'mobile';
        } elseif (preg_match('/tablet|ipad/i', $user_agent)) {
            return 'tablet';
        } else {
            return 'desktop';
        }
    }
    
    /**
     * Perform redirect based on redirect type
     */
    private function perform_redirect($shortlink) {
        $target_url = esc_url_raw($shortlink->target_url);
        
        // Check if the target URL is valid
        if (!filter_var($target_url, FILTER_VALIDATE_URL)) {
            // If target URL is invalid, show error page
            wp_die(__('Invalid target URL for this shortlink.', 'kap-shortlink'));
        }
        
        // Apply SEO settings
        $this->apply_seo_settings($shortlink);
        
        // Perform redirect based on type
        switch ($shortlink->redirect_type) {
            case '301':
                wp_redirect($target_url, 301);
                break;
            case '302':
                wp_redirect($target_url, 302);
                break;
            case '307':
                wp_redirect($target_url, 307);
                break;
            case 'javascript':
                $this->javascript_redirect($target_url);
                break;
            default:
                wp_redirect($target_url, 301); // Default to 301
                break;
        }
        
        exit;
    }
    
    /**
     * Apply SEO settings to the page
     */
    private function apply_seo_settings($shortlink) {
        if ($shortlink->nofollow || $shortlink->noindex) {
            add_action('wp_head', function() use ($shortlink) {
                $meta_content = array();
                
                if ($shortlink->nofollow) {
                    $meta_content[] = 'nofollow';
                }
                
                if ($shortlink->noindex) {
                    $meta_content[] = 'noindex';
                }
                
                if (!empty($meta_content)) {
                    echo '<meta name="robots" content="' . esc_attr(implode(',', $meta_content)) . '">' . "\n";
                }
            });
        }
    }
    
    /**
     * JavaScript redirect
     */
    private function javascript_redirect($target_url) {
        echo '<html><head><meta name="robots" content="noindex,nofollow"><script type="text/javascript">window.location = "' . esc_js($target_url) . '";</script></head><body></body></html>';
    }
    
    /**
     * Activate plugin - flush rewrite rules
     */
    public function activate() {
        $this->add_rewrite_rules();
        flush_rewrite_rules();
    }
    
    /**
     * Static method to flush rewrite rules on plugin activation
     */
    public static function flush_rewrite_rules_on_activation() {
        // The rewrite rules will be registered normally during the init hook
        // We just need to flush them on activation
        if (function_exists('flush_rewrite_rules')) {
            flush_rewrite_rules();
        }
    }
    
    /**
     * Conditionally flush rewrite rules
     */
    public function maybe_flush_rewrite_rules() {
        // Only flush rewrite rules once per session to avoid performance issues
        $option_name = 'kap_shortlink_rewrite_rules_flushed';
        if (!get_option($option_name)) {
            $this->add_rewrite_rules();
            flush_rewrite_rules(false); // Don't reset all rules, just update
            update_option($option_name, true);
        }
    }
}
