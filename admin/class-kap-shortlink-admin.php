<?php
/**
 * Admin Handler for Kap Shortlink
 *
 * @package kap-shortlink
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Kap_Shortlink_Admin {
    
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
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'init_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // Handle form submissions
        add_action('admin_post_save_shortlink', array($this, 'save_shortlink'));
        add_action('admin_post_delete_shortlink', array($this, 'delete_shortlink'));
        add_action('admin_post_reset_shortlink_clicks', array($this, 'reset_shortlink_clicks'));
        add_action('admin_post_reset_all_clicks', array($this, 'reset_all_clicks'));
        add_action('admin_post_save_group', array($this, 'save_group'));
        add_action('admin_post_delete_group', array($this, 'delete_group'));
        
        // AJAX handlers
        add_action('wp_ajax_check_slug', array($this, 'ajax_check_slug'));
        add_action('wp_ajax_health_check', array($this, 'ajax_health_check'));
        add_action('wp_ajax_get_click_stats', array($this, 'ajax_get_click_stats'));
        add_action('wp_ajax_get_click_data', array($this, 'ajax_get_click_data'));
        add_action('wp_ajax_export_click_data', array($this, 'ajax_export_click_data'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('Kap Shortlink', 'kap-shortlink'),
            __('Kap Shortlink', 'kap-shortlink'),
            'manage_options',
            'kap-shortlink',
            array($this, 'admin_page'),
            'dashicons-admin-links',
            30
        );
        
        // Add submenu for managing shortlinks
        add_submenu_page(
            'kap-shortlink',
            __('Manage Shortlinks', 'kap-shortlink'),
            __('Shortlinks', 'kap-shortlink'),
            'manage_options',
            'kap-shortlink',
            array($this, 'admin_page')
        );
        
        // Add submenu for managing groups
        add_submenu_page(
            'kap-shortlink',
            __('Manage Groups', 'kap-shortlink'),
            __('Groups', 'kap-shortlink'),
            'manage_options',
            'kap-shortlink-groups',
            array($this, 'groups_page')
        );
        
        // Add submenu for settings
        add_submenu_page(
            'kap-shortlink',
            __('Settings', 'kap-shortlink'),
            __('Settings', 'kap-shortlink'),
            'manage_options',
            'kap-shortlink-settings',
            array($this, 'settings_page')
        );
    }
    
    /**
     * Initialize settings
     */
    public function init_settings() {
        // Register settings with sanitization callbacks
        register_setting('kap_shortlink_settings', 'kap_shortlink_default_redirect', array($this, 'sanitize_redirect_type'));
        register_setting('kap_shortlink_settings', 'kap_shortlink_default_nofollow', array($this, 'sanitize_checkbox'));
        register_setting('kap_shortlink_settings', 'kap_shortlink_default_noindex', array($this, 'sanitize_checkbox'));
        register_setting('kap_shortlink_settings', 'kap_shortlink_track_unique_users', array($this, 'sanitize_checkbox'));
    }
    
    /**
     * Sanitize redirect type setting
     */
    public function sanitize_redirect_type($input) {
        $allowed_redirect_types = array('301', '302', '307', 'javascript');
        if (in_array($input, $allowed_redirect_types)) {
            return $input;
        }
        return '301'; // Default to 301 if invalid value
    }
    
    /**
     * Sanitize checkbox setting
     */
    public function sanitize_checkbox($input) {
        return (bool) $input; // Convert to boolean
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'kap-shortlink') !== false) {
            wp_enqueue_style('kap-shortlink-admin-css', KAP_SHORTLINK_PLUGIN_URL . 'assets/admin.css', array(), KAP_SHORTLINK_VERSION);
            wp_enqueue_script('kap-shortlink-admin-js', KAP_SHORTLINK_PLUGIN_URL . 'assets/admin.js', array('jquery'), KAP_SHORTLINK_VERSION, true);
            
            wp_localize_script('kap-shortlink-admin-js', 'kapShortlink', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('kap_shortlink_nonce')
            ));
        }
    }
    
    /**
     * Main admin page
     */
    public function admin_page() {
        // Handle actions
        if (isset($_GET['action'])) {
            switch ($_GET['action']) {
                case 'add':
                case 'edit':
                    $this->edit_page();
                    return;
                case 'analytics':
                    $this->analytics_page();
                    return;
            }
        }
        
        // Display main list table
        $this->display_shortlinks_table();
    }
    
    /**
     * Groups admin page
     */
    public function groups_page() {
        // Handle actions
        if (isset($_GET['action'])) {
            switch ($_GET['action']) {
                case 'add_group':
                case 'edit_group':
                    $this->edit_group_page();
                    return;
            }
        }
        
        // Display groups list
        $this->display_groups_table();
    }
    
    /**
     * Settings admin page
     */
    public function settings_page() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Kap Shortlink Settings', 'kap-shortlink'); ?></h1>
            
            <form method="post" action="options.php">
                <?php settings_fields('kap_shortlink_settings'); ?>
                <?php do_settings_sections('kap_shortlink_settings'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php esc_html_e('Default Redirect Type', 'kap-shortlink'); ?></th>
                        <td>
                            <select name="kap_shortlink_default_redirect">
                                <option value="301" <?php selected(get_option('kap_shortlink_default_redirect', '301'), '301'); ?>>301 - Permanent Redirect</option>
                                <option value="302" <?php selected(get_option('kap_shortlink_default_redirect', '301'), '302'); ?>>302 - Temporary Redirect</option>
                                <option value="307" <?php selected(get_option('kap_shortlink_default_redirect', '301'), '307'); ?>>307 - Temporary Redirect</option>
                                <option value="javascript" <?php selected(get_option('kap_shortlink_default_redirect', '301'), 'javascript'); ?>>JavaScript Redirect</option>
                            </select>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php esc_html_e('Default No Follow', 'kap-shortlink'); ?></th>
                        <td>
                            <input type="checkbox" name="kap_shortlink_default_nofollow" value="1" <?php checked(get_option('kap_shortlink_default_nofollow', 0), 1); ?> />
                            <?php esc_html_e('Add rel="nofollow" to all shortlinks by default', 'kap-shortlink'); ?>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php esc_html_e('Default No Index', 'kap-shortlink'); ?></th>
                        <td>
                            <input type="checkbox" name="kap_shortlink_default_noindex" value="1" <?php checked(get_option('kap_shortlink_default_noindex', 0), 1); ?> />
                            <?php esc_html_e('Add meta robots noindex to all shortlinks by default', 'kap-shortlink'); ?>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php esc_html_e('Track Unique Users', 'kap-shortlink'); ?></th>
                        <td>
                            <input type="checkbox" name="kap_shortlink_track_unique_users" value="1" <?php checked(get_option('kap_shortlink_track_unique_users', 1), 1); ?> />
                            <?php esc_html_e('Track unique users separately (by IP)', 'kap-shortlink'); ?>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Display shortlinks table
     */
    public function display_shortlinks_table() {
        global $wpdb;
        
        // Handle bulk actions
        if (isset($_POST['action']) && $_POST['action'] === 'bulk_delete') {
            if (isset($_POST['shortlink_ids']) && is_array($_POST['shortlink_ids'])) {
                foreach ($_POST['shortlink_ids'] as $id) {
                    $this->delete_shortlink_by_id($id);
                }
            }
        }
        
        $table_name = $wpdb->prefix . 'kap_shortlinks';
        $groups_table = $wpdb->prefix . 'kap_link_groups';
        
        // Check if tables exist before querying
        $shortlinks_table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") === $table_name;
        $groups_table_exists = $wpdb->get_var("SHOW TABLES LIKE '$groups_table'") === $groups_table;
        
        if ($shortlinks_table_exists) {
            // Get shortlinks with group names
            $shortlinks = $wpdb->get_results("
                SELECT s.*, g.name as group_name 
                FROM $table_name s 
                LEFT JOIN $groups_table g ON s.group_id = g.id 
                ORDER BY s.created_at DESC
            ");
        } else {
            $shortlinks = array();
        }
        
        if ($groups_table_exists) {
            // Get groups for filter
            $groups = $wpdb->get_results("SELECT * FROM $groups_table ORDER BY name");
        } else {
            $groups = array();
        }
        
        // Handle success messages
        $message = isset($_GET['message']) ? sanitize_text_field($_GET['message']) : '';
        $notice = '';
        
        if ($message === 'clicks_reset') {
            $notice = '<div class="notice notice-success is-dismissible"><p>' . esc_html(__('Clicks for the shortlink have been reset successfully.', 'kap-shortlink')) . '</p></div>';
        } elseif ($message === 'all_clicks_reset') {
            $notice = '<div class="notice notice-success is-dismissible"><p>' . esc_html(__('All clicks for all shortlinks have been reset successfully.', 'kap-shortlink')) . '</p></div>';
        }
        
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Shortlinks', 'kap-shortlink'); ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=kap-shortlink&action=add')); ?>" class="page-title-action"><?php esc_html_e('Add New', 'kap-shortlink'); ?></a>
            </h1>
            
            <?php echo $notice; /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */ ?>
            
            <!-- Stats Summary -->
            <div class="stats-summary">
                <?php
                $core = Kap_Shortlink_Core::get_instance();
                $stats = $core->get_overall_stats();
                ?>
                <div class="stats-box">
                    <h3><?php echo esc_html($stats['total_shortlinks']); ?></h3>
                    <p><?php esc_html_e('Total Shortlinks', 'kap-shortlink'); ?></p>
                </div>
                <div class="stats-box">
                    <h3><?php echo esc_html($stats['total_clicks']); ?></h3>
                    <p><?php esc_html_e('Total Clicks', 'kap-shortlink'); ?></p>
                </div>
                <div class="stats-box">
                    <h3><?php echo esc_html($stats['total_unique_clicks']); ?></h3>
                    <p><?php esc_html_e('Unique Clicks', 'kap-shortlink'); ?></p>
                </div>
            </div>
            
            <!-- Filter Form -->
            <form method="get" action="">
                <input type="hidden" name="page" value="kap-shortlink" />
                
                <select name="group_filter">
                    <option value=""><?php esc_html_e('All Groups', 'kap-shortlink'); ?></option>
                    <?php foreach ($groups as $group): ?>
                        <option value="<?php echo esc_attr($group->id); ?>" <?php selected(isset($_GET['group_filter']) ? $_GET['group_filter'] : '', $group->id); ?>>
                            <?php echo esc_html($group->name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <input type="submit" class="button" value="<?php esc_attr_e('Filter', 'kap-shortlink'); ?>" />
            </form>
            
            <!-- Shortlinks Table -->
            <form method="post" action="">
                <input type="hidden" name="action" value="bulk_delete" />
                <input type="hidden" name="page" value="kap-shortlink" />
                
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <td id="cb" class="manage-column column-cb check-column">
                                <label class="screen-reader-text" for="cb-select-all-1"><?php esc_html_e('Select All', 'kap-shortlink'); ?></label>
                                <input id="cb-select-all-1" type="checkbox">
                            </td>
                            <th><?php esc_html_e('Slug', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('Target URL', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('Clicks', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('Redirect Type', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('Group', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('SEO', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('Status', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('Date', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('Actions', 'kap-shortlink'); ?></th>
                        </tr>
                    </thead>
                    
                    <tbody>
                        <?php if ($shortlinks_table_exists): ?>
                            <?php foreach ($shortlinks as $shortlink): ?>
                                <tr>
                                    <th class="check-column">
                                        <input type="checkbox" name="shortlink_ids[]" value="<?php echo esc_attr($shortlink->id); ?>" />
                                    </th>
                                    <td>
                                        <strong>
                                            <a href="<?php echo esc_url(home_url('/') . $shortlink->slug); ?>" target="_blank"><?php echo esc_html($shortlink->slug); ?></a>
                                        </strong>
                                    </td>
                                    <td>
                                        <a href="<?php echo esc_url($shortlink->target_url); ?>" target="_blank">
                                            <?php echo esc_url($shortlink->target_url); ?>
                                        </a>
                                    </td>
                                    <td><?php echo esc_html($shortlink->click_count); ?></td>
                                    <td><?php echo esc_html($shortlink->redirect_type); ?></td>
                                    <td><?php echo $shortlink->group_name ? esc_html($shortlink->group_name) : esc_html__('Ungrouped', 'kap-shortlink'); ?></td>
                                    <td>
                                        <?php 
                                        $seo_info = array();
                                        if ($shortlink->nofollow) $seo_info[] = 'nofollow';
                                        if ($shortlink->noindex) $seo_info[] = 'noindex';
                                        echo esc_html(!empty($seo_info) ? implode(', ', $seo_info) : esc_html__('None', 'kap-shortlink'));
                                        ?>
                                    </td>
                                    <td>
                                        <?php 
                                        if ($shortlink->status) {
                                            echo '<span class="status-active">' . esc_html__('Active', 'kap-shortlink') . '</span>';
                                        } else {
                                            echo '<span class="status-inactive">' . esc_html__('Inactive', 'kap-shortlink') . '</span>';
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo esc_html(gmdate('Y-m-d H:i', strtotime($shortlink->created_at))); ?></td>
                                    <td>
                                        <a href="<?php echo esc_url(admin_url('admin.php?page=kap-shortlink&action=edit&id=' . $shortlink->id)); ?>" class="button button-small"><?php esc_html_e('Edit', 'kap-shortlink'); ?></a>
                                        <a href="<?php echo esc_url(admin_url('admin.php?page=kap-shortlink&action=analytics&id=' . $shortlink->id)); ?>" class="button button-small button-secondary"><?php esc_html_e('Analytics', 'kap-shortlink'); ?></a>
                                        <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=reset_shortlink_clicks&id=' . $shortlink->id), 'reset_shortlink_clicks_' . $shortlink->id)); ?>" class="button button-small button-reset" onclick="return confirm('<?php esc_attr_e('Are you sure you want to reset clicks for this shortlink?', 'kap-shortlink'); ?>');"><?php esc_html_e('Reset Clicks', 'kap-shortlink'); ?></a>
                                        <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=delete_shortlink&id=' . $shortlink->id), 'delete_shortlink_' . $shortlink->id)); ?>" class="button button-small button-delete" onclick="return confirm('<?php esc_attr_e('Are you sure you want to delete this shortlink?', 'kap-shortlink'); ?>');"><?php esc_html_e('Delete', 'kap-shortlink'); ?></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10"><?php esc_html_e('Database tables not found. Please activate the plugin to create the required tables.', 'kap-shortlink'); ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    
                    <tfoot>
                        <tr>
                            <td class="manage-column column-cb check-column">
                                <label class="screen-reader-text" for="cb-select-all-2"><?php esc_html_e('Select All', 'kap-shortlink'); ?></label>
                                <input id="cb-select-all-2" type="checkbox">
                            </td>
                            <th><?php esc_html_e('Slug', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('Target URL', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('Clicks', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('Redirect Type', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('Group', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('SEO', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('Status', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('Date', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('Actions', 'kap-shortlink'); ?></th>
                        </tr>
                    </tfoot>
                </table>
                
                <?php if ($shortlinks_table_exists): ?>
                    <div class="reset-all-container" style="margin-top: 15px;">
                        <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=reset_all_clicks'), 'reset_all_clicks')); ?>" class="button button-secondary" onclick="return confirm('<?php esc_attr_e('Are you sure you want to reset all clicks for all shortlinks?', 'kap-shortlink'); ?>');"><?php esc_html_e('Reset All Clicks', 'kap-shortlink'); ?></a>
                    </div>
                    <?php submit_button(__('Delete Selected', 'kap-shortlink'), 'delete', 'submit', false); ?>
                <?php endif; ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Display groups table
     */
    public function display_groups_table() {
        global $wpdb;
        
        $groups_table = $wpdb->prefix . 'kap_link_groups';
        
        // Check if groups table exists before querying
        $groups_table_exists = $wpdb->get_var("SHOW TABLES LIKE '$groups_table'") === $groups_table;
        
        if ($groups_table_exists) {
            // Get groups
            $groups = $wpdb->get_results("SELECT * FROM $groups_table ORDER BY name");
        } else {
            $groups = array();
        }
        
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Link Groups', 'kap-shortlink'); ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=kap-shortlink-groups&action=add_group')); ?>" class="page-title-action"><?php esc_html_e('Add New', 'kap-shortlink'); ?></a>
            </h1>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Name', 'kap-shortlink'); ?></th>
                        <th><?php esc_html_e('Description', 'kap-shortlink'); ?></th>
                            <th><?php esc_html_e('Date', 'kap-shortlink'); ?></th>
                                <th><?php esc_html_e('Actions', 'kap-shortlink'); ?></th>
                    </tr>
                </thead>
                
                <tbody>
                    <?php if ($groups_table_exists): ?>
                        <?php foreach ($groups as $group): ?>
                            <tr>
                                <td><strong><?php echo esc_html($group->name); ?></strong></td>
                            <td><?php echo !empty($group->description) ? esc_html($group->description) : esc_html_e('No description', 'kap-shortlink'); ?></td>
                            <td><?php echo esc_html(gmdate('Y-m-d H:i', strtotime($group->created_at))); ?></td>
                                <td>
                                    <a href="<?php echo esc_url(admin_url('admin.php?page=kap-shortlink-groups&action=edit_group&id=' . $group->id)); ?>" class="button button-small"><?php esc_html_e('Edit', 'kap-shortlink'); ?></a>
                                    <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=delete_group&id=' . $group->id), 'delete_group_' . $group->id)); ?>" class="button button-small button-delete" onclick="return confirm('<?php esc_attr_e('Are you sure you want to delete this group?', 'kap-shortlink'); ?>');"><?php esc_html_e('Delete', 'kap-shortlink'); ?></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4"><?php esc_html_e('Database tables not found. Please activate the plugin to create the required tables.', 'kap-shortlink'); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
    
    /**
     * Edit shortlink page
     */
    public function edit_page() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'kap_shortlinks';
        $groups_table = $wpdb->prefix . 'kap_link_groups';
        
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $shortlink = null;
        
        if ($id) {
            $shortlink = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $id));
            if (!$shortlink) {
                wp_die(__('Shortlink not found.', 'kap-shortlink'));
            }
        }
        
        // Get all groups
        $groups = $wpdb->get_results("SELECT * FROM $groups_table ORDER BY name");
        
        ?>
        <div class="wrap">
            <h1><?php echo esc_html($id ? __('Edit Shortlink', 'kap-shortlink') : __('Add New Shortlink', 'kap-shortlink')); ?></h1>
            
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="save_shortlink" />
                <?php wp_nonce_field('save_shortlink_' . $id); ?>
                <?php if ($id): ?>
                    <input type="hidden" name="id" value="<?php echo esc_attr($id); ?>" />
                <?php endif; ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="slug"><?php esc_html_e('Slug', 'kap-shortlink'); ?></label></th>
                        <td>
                            <input 
                                type="text" 
                                id="slug" 
                                name="slug" 
                                value="<?php echo $shortlink ? esc_attr($shortlink->slug) : ''; ?>" 
                                class="regular-text" 
                                required 
                                <?php echo $shortlink ? 'readonly' : ''; ?>
                            />
                            <p class="description"><?php esc_html_e('The custom slug for your shortlink. Leave empty to generate automatically.', 'kap-shortlink'); ?></p>
                            <?php if (!$shortlink): ?>
                                <label>
                                    <input type="checkbox" id="auto-generate" name="auto_generate" value="1" />
                                    <?php esc_html_e('Auto-generate slug', 'kap-shortlink'); ?>
                                </label>
                            <?php endif; ?>
                            <div id="slug-availability" style="margin-top: 5px;"></div>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><label for="target_url"><?php esc_html_e('Target URL', 'kap-shortlink'); ?></label></th>
                        <td>
                            <input 
                                type="url" 
                                id="target_url" 
                                name="target_url" 
                                value="<?php echo $shortlink ? esc_url($shortlink->target_url) : ''; ?>" 
                                class="regular-text" 
                                required 
                            />
                            <p class="description"><?php esc_html_e('The URL to redirect to when the shortlink is accessed.', 'kap-shortlink'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><label for="redirect_type"><?php esc_html_e('Redirect Type', 'kap-shortlink'); ?></label></th>
                        <td>
                            <select id="redirect_type" name="redirect_type">
                                <option value="301" <?php selected($shortlink ? $shortlink->redirect_type : get_option('kap_shortlink_default_redirect', '301'), '301'); ?>>301 - Permanent Redirect</option>
                                <option value="302" <?php selected($shortlink ? $shortlink->redirect_type : get_option('kap_shortlink_default_redirect', '301'), '302'); ?>>302 - Temporary Redirect</option>
                                <option value="307" <?php selected($shortlink ? $shortlink->redirect_type : get_option('kap_shortlink_default_redirect', '301'), '307'); ?>>307 - Temporary Redirect</option>
                                <option value="javascript" <?php selected($shortlink ? $shortlink->redirect_type : get_option('kap_shortlink_default_redirect', '301'), 'javascript'); ?>>JavaScript Redirect</option>
                            </select>
                            <p class="description"><?php esc_html_e('Type of redirect to use.', 'kap-shortlink'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><label for="group_id"><?php esc_html_e('Group', 'kap-shortlink'); ?></label></th>
                        <td>
                            <select id="group_id" name="group_id">
                                <option value=""><?php esc_html_e('Ungrouped', 'kap-shortlink'); ?></option>
                                <?php foreach ($groups as $group): ?>
                                    <option value="<?php echo esc_attr($group->id); ?>" <?php selected($shortlink ? $shortlink->group_id : '', $group->id); ?>>
                                        <?php echo esc_html($group->name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description"><?php esc_html_e('Assign this shortlink to a group for better organization.', 'kap-shortlink'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php esc_html_e('SEO Settings', 'kap-shortlink'); ?></th>
                        <td>
                            <fieldset>
                                <legend class="screen-reader-text"><span><?php esc_html_e('SEO Settings', 'kap-shortlink'); ?></span></legend>
                                <label>
                                    <input 
                                        type="checkbox" 
                                        name="nofollow" 
                                        value="1" 
                                        <?php checked($shortlink ? $shortlink->nofollow : get_option('kap_shortlink_default_nofollow', 0), 1); ?>
                                    />
                                    <?php esc_html_e('Add rel="nofollow"', 'kap-shortlink'); ?>
                                </label><br />
                                <label>
                                    <input 
                                        type="checkbox" 
                                        name="noindex" 
                                        value="1" 
                                        <?php checked($shortlink ? $shortlink->noindex : get_option('kap_shortlink_default_noindex', 0), 1); ?>
                                    />
                                    <?php esc_html_e('Add meta robots noindex', 'kap-shortlink'); ?>
                                </label>
                            </fieldset>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><label for="status"><?php esc_html_e('Status', 'kap-shortlink'); ?></label></th>
                        <td>
                            <select id="status" name="status">
                                <option value="1" <?php selected($shortlink ? $shortlink->status : 1, 1); ?>><?php esc_html_e('Active', 'kap-shortlink'); ?></option>
                                <option value="0" <?php selected($shortlink ? $shortlink->status : 1, 0); ?>><?php esc_html_e('Inactive', 'kap-shortlink'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Whether this shortlink is active or not.', 'kap-shortlink'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button($id ? __('Update Shortlink', 'kap-shortlink') : __('Create Shortlink', 'kap-shortlink')); ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Edit group page
     */
    public function edit_group_page() {
        global $wpdb;
        
        $groups_table = $wpdb->prefix . 'kap_link_groups';
        
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $group = null;
        
        if ($id) {
            $group = $wpdb->get_row($wpdb->prepare("SELECT * FROM $groups_table WHERE id = %d", $id));
            if (!$group) {
                wp_die(__('Group not found.', 'kap-shortlink'));
            }
        }
        
        ?>
        <div class="wrap">
            <h1><?php echo esc_html($id ? __('Edit Group', 'kap-shortlink') : __('Add New Group', 'kap-shortlink')); ?></h1>
            
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                <input type="hidden" name="action" value="save_group" />
                <?php wp_nonce_field('save_group_' . $id); ?>
                <?php if ($id): ?>
                    <input type="hidden" name="id" value="<?php echo esc_attr($id); ?>" />
                <?php endif; ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="name"><?php esc_html_e('Name', 'kap-shortlink'); ?></label></th>
                        <td>
                            <input 
                                type="text" 
                                id="name" 
                                name="name" 
                                value="<?php echo $group ? esc_attr($group->name) : ''; ?>" 
                                class="regular-text" 
                                required 
                            />
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><label for="description"><?php esc_html_e('Description', 'kap-shortlink'); ?></label></th>
                        <td>
                            <textarea 
                                id="description" 
                                name="description" 
                                class="large-text"
                            ><?php echo $group ? esc_textarea($group->description) : ''; ?></textarea>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button($id ? __('Update Group', 'kap-shortlink') : __('Create Group', 'kap-shortlink')); ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Save shortlink
     */
    public function save_shortlink() {
        // Verify nonce
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if (!wp_verify_nonce($_POST['_wpnonce'], 'save_shortlink_' . $id)) {
            wp_die(__('Security check failed.', 'kap-shortlink'));
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to manage shortlinks.', 'kap-shortlink'));
        }
        
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'kap_shortlinks';
        
        // Get form data
        $slug = isset($_POST['slug']) ? sanitize_text_field($_POST['slug']) : '';
        $target_url = isset($_POST['target_url']) ? esc_url_raw($_POST['target_url']) : '';
        $redirect_type = isset($_POST['redirect_type']) ? sanitize_text_field($_POST['redirect_type']) : '301';
        $group_id = isset($_POST['group_id']) ? intval($_POST['group_id']) : null;
        $nofollow = isset($_POST['nofollow']) ? 1 : 0;
        $noindex = isset($_POST['noindex']) ? 1 : 0;
        $status = isset($_POST['status']) ? intval($_POST['status']) : 1;
        $auto_generate = isset($_POST['auto_generate']) ? intval($_POST['auto_generate']) : 0;
        
        // Validate URL
        if (!filter_var($target_url, FILTER_VALIDATE_URL)) {
            wp_die(__('Invalid target URL.', 'kap-shortlink'));
        }
        
        // Generate slug if auto-generate is checked
        if ($auto_generate || empty($slug)) {
            $core = Kap_Shortlink_Core::get_instance();
            $i = 0;
            do {
                $slug = $core->generate_random_slug(6 + $i);
                $i++;
            } while (!$core->validate_slug($slug));
        } else {
            // Validate custom slug
            $core = Kap_Shortlink_Core::get_instance();
            if (!$core->validate_slug($slug)) {
                wp_die(__('Slug is not valid or already exists.', 'kap-shortlink'));
            }
        }
        
        // Check if slug already exists (for edit mode with different slug)
        if ($id) {
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table_name WHERE slug = %s AND id != %d",
                $slug,
                $id
            ));
        } else {
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table_name WHERE slug = %s",
                $slug
            ));
        }
        
        if ($existing > 0) {
            wp_die(__('Slug already exists.', 'kap-shortlink'));
        }
        
        // Prepare data
        $data = array(
            'slug' => $slug,
            'target_url' => $target_url,
            'redirect_type' => $redirect_type,
            'group_id' => $group_id,
            'nofollow' => $nofollow,
            'noindex' => $noindex,
            'status' => $status
        );
        
        $format = array('%s', '%s', '%s', '%d', '%d', '%d', '%d');
        
        // Insert or update
        if ($id) {
            $result = $wpdb->update(
                $table_name,
                $data,
                array('id' => $id),
                $format,
                array('%d')
            );
        } else {
            $result = $wpdb->insert(
                $table_name,
                $data,
                $format
            );
        }
        
        if ($result !== false) {
            // Redirect back to admin page with success message
            $redirect_url = admin_url('admin.php?page=kap-shortlink');
            $message = $id ? 'updated' : 'created';
            wp_redirect(add_query_arg(array('message' => $message), $redirect_url));
        } else {
            wp_die(__('Error saving shortlink.', 'kap-shortlink'));
        }
        
        exit;
    }
    
    /**
     * Delete shortlink
     */
    public function delete_shortlink() {
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        // Verify nonce
        if (!wp_verify_nonce($_GET['_wpnonce'], 'delete_shortlink_' . $id)) {
            wp_die(__('Security check failed.', 'kap-shortlink'));
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to delete shortlinks.', 'kap-shortlink'));
        }
        
        $this->delete_shortlink_by_id($id);
        
        // Redirect back to admin page with success message
        $redirect_url = admin_url('admin.php?page=kap-shortlink');
        wp_redirect(add_query_arg(array('message' => 'deleted'), $redirect_url));
        exit;
    }
    
    /**
     * Reset clicks for a specific shortlink
     */
    public function reset_shortlink_clicks() {
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        // Verify nonce
        if (!wp_verify_nonce($_GET['_wpnonce'], 'reset_shortlink_clicks_' . $id)) {
            wp_die(__('Security check failed.', 'kap-shortlink'));
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to reset clicks.', 'kap-shortlink'));
        }
        
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'kap_shortlinks';
        $clicks_table = $wpdb->prefix . 'kap_clicks';
        
        // Check if shortlink exists
        $shortlink = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $id));
        
        if (!$shortlink) {
            wp_die(__('Shortlink not found.', 'kap-shortlink'));
        }
        
        // Reset the click count to 0
        $wpdb->update(
            $table_name,
            array('click_count' => 0),
            array('id' => $id),
            array('%d'),
            array('%d')
        );
        
        // Delete associated clicks from the clicks table
        $wpdb->delete(
            $clicks_table,
            array('shortlink_id' => $id),
            array('%d')
        );
        
        // Redirect back to admin page with success message
        $redirect_url = admin_url('admin.php?page=kap-shortlink');
        wp_redirect(add_query_arg(array('message' => 'clicks_reset'), $redirect_url));
        exit;
    }
    
    /**
     * Reset clicks for all shortlinks
     */
    public function reset_all_clicks() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['_wpnonce'], 'reset_all_clicks')) {
            wp_die(__('Security check failed.', 'kap-shortlink'));
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to reset clicks.', 'kap-shortlink'));
        }
        
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'kap_shortlinks';
        $clicks_table = $wpdb->prefix . 'kap_clicks';
        
        // Reset all click counts to 0
        $wpdb->update(
            $table_name,
            array('click_count' => 0),
            array(), // Empty where clause to update all records
            array('%d')
        );
        
        // Delete all records from the clicks table
        $wpdb->query("DELETE FROM $clicks_table");
        
        // Redirect back to admin page with success message
        $redirect_url = admin_url('admin.php?page=kap-shortlink');
        wp_redirect(add_query_arg(array('message' => 'all_clicks_reset'), $redirect_url));
        exit;
    }
    
    /**
     * Delete shortlink by ID
     */
    private function delete_shortlink_by_id($id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'kap_shortlinks';
        $clicks_table = $wpdb->prefix . 'kap_clicks';
        
        // Delete the shortlink
        $wpdb->delete(
            $table_name,
            array('id' => $id),
            array('%d')
        );
        
        // Delete associated clicks
        $wpdb->delete(
            $clicks_table,
            array('shortlink_id' => $id),
            array('%d')
        );
    }
    
    /**
     * Save group
     */
    public function save_group() {
        // Verify nonce
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if (!wp_verify_nonce($_POST['_wpnonce'], 'save_group_' . $id)) {
            wp_die(__('Security check failed.', 'kap-shortlink'));
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to manage groups.', 'kap-shortlink'));
        }
        
        global $wpdb;
        
        $groups_table = $wpdb->prefix . 'kap_link_groups';
        
        // Get form data
        $name = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
        $description = isset($_POST['description']) ? sanitize_textarea_field($_POST['description']) : '';
        
        if (empty($name)) {
            wp_die(__('Group name is required.', 'kap-shortlink'));
        }
        
        // Prepare data
        $data = array(
            'name' => $name,
            'description' => $description
        );
        
        $format = array('%s', '%s');
        
        // Insert or update
        if ($id) {
            $result = $wpdb->update(
                $groups_table,
                $data,
                array('id' => $id),
                $format,
                array('%d')
            );
        } else {
            $result = $wpdb->insert(
                $groups_table,
                $data,
                $format
            );
        }
        
        if ($result !== false) {
            // Redirect back to admin page with success message
            $redirect_url = admin_url('admin.php?page=kap-shortlink-groups');
            $message = $id ? 'group_updated' : 'group_created';
            wp_redirect(add_query_arg(array('message' => $message), $redirect_url));
        } else {
            wp_die(__('Error saving group.', 'kap-shortlink'));
        }
        
        exit;
    }
    
    /**
     * Delete group
     */
    public function delete_group() {
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        // Verify nonce
        if (!wp_verify_nonce($_GET['_wpnonce'], 'delete_group_' . $id)) {
            wp_die(__('Security check failed.', 'kap-shortlink'));
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to delete groups.', 'kap-shortlink'));
        }
        
        global $wpdb;
        
        $groups_table = $wpdb->prefix . 'kap_link_groups';
        $shortlinks_table = $wpdb->prefix . 'kap_shortlinks';
        
        // Remove association from shortlinks
        $wpdb->update(
            $shortlinks_table,
            array('group_id' => null),
            array('group_id' => $id),
            array('%d'),
            array('%d')
        );
        
        // Delete the group
        $wpdb->delete(
            $groups_table,
            array('id' => $id),
            array('%d')
        );
        
        // Redirect back to admin page with success message
        $redirect_url = admin_url('admin.php?page=kap-shortlink-groups');
        wp_redirect(add_query_arg(array('message' => 'group_deleted'), $redirect_url));
        exit;
    }
    
    /**
     * AJAX handler for checking slug availability
     */
    public function ajax_check_slug() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'kap_shortlink_nonce')) {
            wp_die(__('Security check failed.', 'kap-shortlink'));
        }
        
        $slug = isset($_POST['slug']) ? sanitize_text_field($_POST['slug']) : '';
        
        $core = Kap_Shortlink_Core::get_instance();
        $is_available = $core->validate_slug($slug);
        
        wp_send_json(array(
            'available' => $is_available
        ));
        
        wp_die();
    }
    
    /**
     * AJAX handler for health check
     */
    public function ajax_health_check() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'kap_shortlink_nonce')) {
            wp_die(__('Security check failed.', 'kap-shortlink'));
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform health checks.', 'kap-shortlink'));
        }
        
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'kap_shortlinks';
        
        // Check if table exists before querying
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") === $table_name;
        
        if ($table_exists) {
            // Get all shortlinks
            $shortlinks = $wpdb->get_results("SELECT id, target_url FROM $table_name");
        } else {
            $shortlinks = array();
        }
        
        $results = array();
        
        foreach ($shortlinks as $shortlink) {
            $core = Kap_Shortlink_Core::get_instance();
            $is_accessible = $core->is_url_accessible($shortlink->target_url);
            
            $results[] = array(
                'id' => $shortlink->id,
                'url' => $shortlink->target_url,
                'accessible' => $is_accessible
            );
        }
        
        wp_send_json($results);
        
        wp_die();
    }
    
    /**
     * AJAX handler for getting click stats
     */
    public function ajax_get_click_stats() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'kap_shortlink_nonce')) {
            wp_die(__('Security check failed.', 'kap-shortlink'));
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to view click stats.', 'kap-shortlink'));
        }
        
        $shortlink_id = isset($_POST['shortlink_id']) ? intval($_POST['shortlink_id']) : 0;
        
        global $wpdb;
        $clicks_table = $wpdb->prefix . 'kap_clicks';
        
        // Get click statistics
        $total_clicks = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $clicks_table WHERE shortlink_id = %d",
            $shortlink_id
        ));
        
        $unique_clicks = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT ip_address) FROM $clicks_table WHERE shortlink_id = %d",
            $shortlink_id
        ));
        
        // Get platform distribution
        $platform_stats = $wpdb->get_results($wpdb->prepare(
            "SELECT platform, COUNT(*) as count FROM $clicks_table WHERE shortlink_id = %d GROUP BY platform",
            $shortlink_id
        ));
        
        // Get browser distribution
        $browser_stats = $wpdb->get_results($wpdb->prepare(
            "SELECT browser, COUNT(*) as count FROM $clicks_table WHERE shortlink_id = %d GROUP BY browser",
            $shortlink_id
        ));
        
        // Get OS distribution
        $os_stats = $wpdb->get_results($wpdb->prepare(
            "SELECT os, COUNT(*) as count FROM $clicks_table WHERE shortlink_id = %d GROUP BY os",
            $shortlink_id
        ));
        
        // Get referrer distribution
        $referrer_stats = $wpdb->get_results($wpdb->prepare(
            "SELECT referrer, COUNT(*) as count FROM $clicks_table WHERE shortlink_id = %d GROUP BY referrer",
            $shortlink_id
        ));
        
        // Get country distribution
        $country_stats = $wpdb->get_results($wpdb->prepare(
            "SELECT country_name, COUNT(*) as count FROM $clicks_table WHERE shortlink_id = %d AND country_name IS NOT NULL GROUP BY country_name",
            $shortlink_id
        ));
        
        wp_send_json(array(
            'total_clicks' => intval($total_clicks),
            'unique_clicks' => intval($unique_clicks),
            'platform_stats' => $platform_stats,
            'browser_stats' => $browser_stats,
            'os_stats' => $os_stats,
            'referrer_stats' => $referrer_stats,
            'country_stats' => $country_stats
        ));
        
        wp_die();
    }
    
    /**
     * AJAX handler for getting click data
     */
    public function ajax_get_click_data() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'kap_shortlink_nonce')) {
            wp_die(__('Security check failed.', 'kap-shortlink'));
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to view click data.', 'kap-shortlink'));
        }
        
        $shortlink_id = isset($_POST['shortlink_id']) ? intval($_POST['shortlink_id']) : 0;
        $start_date = isset($_POST['start_date']) ? sanitize_text_field($_POST['start_date']) : '';
        $end_date = isset($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : '';
        
        global $wpdb;
        $clicks_table = $wpdb->prefix . 'kap_clicks';
        
        // Build query with filters
        $query = "SELECT * FROM $clicks_table WHERE shortlink_id = %d";
        $params = array($shortlink_id);
        
        if (!empty($start_date)) {
            $query .= " AND clicked_at >= %s";
            $params[] = $start_date;
        }
        
        if (!empty($end_date)) {
            $query .= " AND clicked_at <= %s";
            $params[] = $end_date;
        }
        
        $query .= " ORDER BY clicked_at DESC";
        
        // Add pagination
        $page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
        $per_page = 50; // Show 50 records per page
        $offset = ($page - 1) * $per_page;
        
        $query .= " LIMIT %d OFFSET %d";
        $params[] = $per_page;
        $params[] = $offset;
        
        // Prepare the query
        $click_data = $wpdb->get_results($wpdb->prepare($query, $params));
        
        // Get total count for pagination
        $count_query = "SELECT COUNT(*) FROM $clicks_table WHERE shortlink_id = %d";
        $count_params = array($shortlink_id);
        
        if (!empty($start_date)) {
            $count_query .= " AND clicked_at >= %s";
            $count_params[] = $start_date;
        }
        
        if (!empty($end_date)) {
            $count_query .= " AND clicked_at <= %s";
            $count_params[] = $end_date;
        }
        
        $total_count = $wpdb->get_var($wpdb->prepare($count_query, $count_params));
        
        wp_send_json(array(
            'click_data' => $click_data,
            'total_count' => intval($total_count),
            'total_pages' => ceil(intval($total_count) / $per_page),
            'current_page' => $page
        ));
        
        wp_die();
    }
    
    /**
     * Analytics page for a specific shortlink
     */
    public function analytics_page() {
        global $wpdb;
        
        $shortlink_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        
        if (!$shortlink_id) {
            wp_die(__('Shortlink ID is required.', 'kap-shortlink'));
        }
        
        $table_name = $wpdb->prefix . 'kap_shortlinks';
        $clicks_table = $wpdb->prefix . 'kap_clicks';
        
        // Check if tables exist before querying
        $shortlinks_table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") === $table_name;
        $clicks_table_exists = $wpdb->get_var("SHOW TABLES LIKE '$clicks_table'") === $clicks_table;
        
        if (!$shortlinks_table_exists) {
            wp_die(__('Shortlinks table does not exist.', 'kap-shortlink'));
        }
        
        $shortlink = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $shortlink_id));
        
        if (!$shortlink) {
            wp_die(__('Shortlink not found.', 'kap-shortlink'));
        }
        
        // Get click statistics
        $total_clicks = 0;
        $unique_clicks = 0;
        
        if ($clicks_table_exists) {
            $total_clicks = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $clicks_table WHERE shortlink_id = %d",
                $shortlink_id
            ));
            
            $unique_clicks = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(DISTINCT ip_address) FROM $clicks_table WHERE shortlink_id = %d",
                $shortlink_id
            ));
        }
        
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Analytics for Shortlink:', 'kap-shortlink'); ?> <?php echo esc_html($shortlink->slug); ?></h1>
            <p><a href="<?php echo esc_url(admin_url('admin.php?page=kap-shortlink')); ?>" class="button"><?php esc_html_e('Back to Shortlinks', 'kap-shortlink'); ?></a></p>
            
            <!-- Stats Summary -->
            <div class="stats-summary">
                <div class="stats-box">
                    <h3><?php echo esc_html($wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE status = 1")); ?></h3>
                    <p><?php esc_html_e('Total Shortlinks', 'kap-shortlink'); ?></p>
                </div>
                <div class="stats-box">
                    <h3><?php echo esc_html($total_clicks); ?></h3>
                    <p><?php esc_html_e('Total Clicks', 'kap-shortlink'); ?></p>
                </div>
                <div class="stats-box">
                    <h3><?php echo esc_html($unique_clicks); ?></h3>
                    <p><?php esc_html_e('Unique Clicks', 'kap-shortlink'); ?></p>
                </div>
                <div class="stats-box">
                    <h3><?php echo esc_url($shortlink->target_url); ?></h3>
                    <p><?php esc_html_e('Target URL', 'kap-shortlink'); ?></p>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="analytics-filters">
                <h2><?php esc_html_e('Filters', 'kap-shortlink'); ?></h2>
                <form id="analytics-filters-form">
                    <table class="form-table">
                        <tr>
                                <th scope="row"><?php esc_html_e('Date Range', 'kap-shortlink'); ?></th>
                                <td>
                                    <input type="date" id="start_date" name="start_date" />
                                    <input type="date" id="end_date" name="end_date" />
                                </td>
                            </tr>
                        </table>
                        <p class="submit">
                            <input type="button" id="apply-filters" class="button button-primary" value="<?php esc_attr_e('Apply Filters', 'kap-shortlink'); ?>" />
                            <input type="button" id="export-data" class="button button-secondary" value="<?php esc_attr_e('Export Data', 'kap-shortlink'); ?>" />
                        </p>
                    </form>
                </div>
            
            <!-- Charts Section -->
            <div class="analytics-charts">
                <h2><?php esc_html_e('Click Distribution', 'kap-shortlink'); ?></h2>
                <div class="chart-container">
                    <div id="platform-chart" style="width: 100%; height: 400px;"></div>
                </div>
                <div class="chart-container">
                    <div id="browser-chart" style="width: 100%; height: 400px;"></div>
                </div>
                <div class="chart-container">
                    <div id="os-chart" style="width: 100%; height: 400px;"></div>
                </div>
            </div>
            
            <!-- Clicks Log -->
            <div class="clicks-log">
                <h2><?php esc_html_e('Clicks Log', 'kap-shortlink'); ?></h2>
                <div id="clicks-table-container">
                    <table class="wp-list-table widefat fixed striped" id="clicks-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Time', 'kap-shortlink'); ?></th>
                                <th><?php esc_html_e('IP Address', 'kap-shortlink'); ?></th>
                                <th><?php esc_html_e('Referrer', 'kap-shortlink'); ?></th>
                                <th><?php esc_html_e('Platform', 'kap-shortlink'); ?></th>
                                <th><?php esc_html_e('OS', 'kap-shortlink'); ?></th>
                                <th><?php esc_html_e('Browser', 'kap-shortlink'); ?></th>
                                <th><?php esc_html_e('UTM Source', 'kap-shortlink'); ?></th>
                            </tr>
                        </thead>
                        <tbody id="clicks-table-body">
                            <tr>
                                <td colspan="7"><?php esc_html_e('No click data found.', 'kap-shortlink'); ?></td>
                            </tr>
                        </tbody>
                    </table>
                    <div id="pagination-container" style="text-align: center; margin-top: 20px;"></div>
                </div>
            </div>
        </div>
        
        <script type="text/javascript">
            jQuery(document).ready(function($) {
                console.log('Document is ready'); // Debug log
                console.log('Shortlink ID:', <?php echo $shortlink_id; ?>); // Debug log
                console.log('Nonce:', kapShortlink.nonce); // Debug log
                
                var shortlinkId = <?php echo $shortlink_id; ?>;
                var nonce = kapShortlink.nonce;
                
                // Load Google Charts library and then load initial data
                loadGoogleCharts(function() {
                    console.log('Google Charts loaded'); // Debug log
                    // Load initial data after charts are loaded
                    loadAnalyticsData();
                });
                
                // Apply filters
                $('#apply-filters').click(function() {
                    loadAnalyticsData();
                });
                
                // Export data
                $('#export-data').click(function() {
                    exportClickData();
                });
                
                function loadAnalyticsData() {
                    console.log('Loading analytics data'); // Debug log
                    // Get filter values
                    var startDate = $('#start_date').val();
                    var endDate = $('#end_date').val();
                    
                    console.log('Filter values:', {startDate, endDate}); // Debug log
                    
                    // Load click stats with date range filters only
                    console.log('Making AJAX request for click stats...'); // Debug log
                    $.post(kapShortlink.ajax_url, {
                        action: 'get_click_stats',
                        shortlink_id: shortlinkId,
                        start_date: startDate,
                        end_date: endDate,
                        nonce: nonce
                    }, function(response) {
                        console.log('AJAX response received:', response); // Debug log
                        // The response is not wrapped in a success property, so treat the entire response as the data
                        if (response && typeof response === 'object') {
                            // Update charts with response data
                            console.log('Drawing charts with data:', response); // Debug log
                            drawCharts(response);
                        } else {
                            console.error('Invalid response format:', response); // Debug log
                            // Try to draw charts with empty data to show "No Data" message
                            drawCharts({
                                total_clicks: 0,
                                unique_clicks: 0,
                                platform_stats: [],
                                browser_stats: [],
                                os_stats: [],
                                referrer_stats: [],
                                country_stats: []
                            });
                        }
                    }).fail(function(xhr, status, error) {
                        console.error('AJAX request failed:', error); // Debug log
                        console.log('XHR:', xhr);
                        console.log('Status:', status);
                        console.log('Response text:', xhr.responseText); // Debug log
                        // Try to draw charts with empty data to show "No Data" message
                        drawCharts({
                            total_clicks: 0,
                            unique_clicks: 0,
                            platform_stats: [],
                            browser_stats: [],
                            os_stats: [],
                            referrer_stats: [],
                            country_stats: []
                        });
                    });
                    
                    // Load click data
                    loadClickData(1); // Load first page
                }
                
                function loadGoogleCharts(callback) {
                    // Load Google Charts library
                    $.getScript('https://www.gstatic.com/charts/loader.js', function() {
                        console.log('Google Charts library loaded'); // Debug log
                        google.charts.load('current', {'packages':['corechart', 'geochart']});
                        google.charts.setOnLoadCallback(callback);
                    }).fail(function() {
                        console.error('Failed to load Google Charts library'); // Debug log
                    });
                }
                
                function loadClickData(page) {
                    // Get filter values
                    var startDate = $('#start_date').val();
                    var endDate = $('#end_date').val();
                    
                    $.post(kapShortlink.ajax_url, {
                        action: 'get_click_data',
                        shortlink_id: shortlinkId,
                        start_date: startDate,
                        end_date: endDate,
                        page: page,
                        nonce: nonce
                    }, function(response) {
                        // The response from WordPress AJAX is not wrapped in a success property
                        // Check if the response has the expected data structure
                        if (response && response.click_data !== undefined) {
                            // Update clicks table
                            updateClicksTable(response.click_data);
                            
                            // Update pagination
                            updatePagination(response.current_page, response.total_pages);
                        } else {
                            // Handle error case
                            console.error('Invalid response format:', response);
                            var tbody = $('#clicks-table-body');
                            tbody.empty();
                            tbody.append('<tr><td colspan="7">Error loading click data.</td></tr>');
                        }
                    }).fail(function(xhr, status, error) {
                        console.error('AJAX request failed:', error);
                        console.log('XHR:', xhr);
                        console.log('Status:', status);
                        console.log('Response text:', xhr.responseText);
                        var tbody = $('#clicks-table-body');
                        tbody.empty();
                        tbody.append('<tr><td colspan="7">Error loading click data.</td></tr>');
                    });
                }
                
                function updateClicksTable(clickData) {
                    var tbody = $('#clicks-table-body');
                    tbody.empty();
                    
                    if (clickData.length > 0) {
                        $.each(clickData, function(index, click) {
                            var row = '<tr>' +
                                '<td>' + click.clicked_at + '</td>' +
                                '<td>' + click.ip_address + '</td>' +
                                '<td>' + (click.referrer || 'Direct') + '</td>' +
                                '<td>' + (click.platform || 'Unknown') + '</td>' +
                                '<td>' + (click.os || 'Unknown') + '</td>' +
                                '<td>' + (click.browser || 'Unknown') + '</td>' +
                                '<td>' + (click.utm_source || 'None') + '</td>' +
                                '</tr>';
                            tbody.append(row);
                        });
                    } else {
                        tbody.append('<tr><td colspan="7"><?php esc_html_e('No click data found.', 'kap-shortlink'); ?></td></tr>');
                    }
                }
                
                function updatePagination(currentPage, totalPages) {
                    var container = $('#pagination-container');
                    container.empty();
                    
                    if (totalPages <= 1) {
                        return; // No pagination needed
                    }
                    
                    var pagination = '<div class="tablenav"><div class="tablenav-pages">';
                    
                    // Previous button
                    if (currentPage > 1) {
                        pagination += '<a class="prev-page button" href="#" data-page="' + (currentPage - 1) + '"><?php esc_html_e('Previous', 'kap-shortlink'); ?></a> ';
                    }
                    
                    // Page numbers
                    pagination += '<span class="paging-input">';
                    pagination += '<span class="total-pages"><?php esc_html_e('Page', 'kap-shortlink'); ?> ' + currentPage + ' <?php esc_html_e('of', 'kap-shortlink'); ?> ' + totalPages + '</span>';
                    pagination += '</span> ';
                    
                    // Next button
                    if (currentPage < totalPages) {
                        pagination += '<a class="next-page button" href="#" data-page="' + (currentPage + 1) + '"><?php esc_html_e('Next', 'kap-shortlink'); ?></a>';
                    }
                    
                    pagination += '</div></div>';
                    
                    container.html(pagination);
                    
                    // Bind pagination events
                    container.find('.prev-page, .next-page').click(function(e) {
                        e.preventDefault();
                        var page = $(this).data('page');
                        loadClickData(page);
                    });
                }
                
                function drawCharts(data) {
                    console.log('Drawing charts with data:', data); // Debug log
                    
                    // Wait a bit for the Google Charts library to fully load
                    setTimeout(function() {
                        // Platform chart
                        var platformData = new google.visualization.DataTable();
                        platformData.addColumn('string', 'Platform');
                        platformData.addColumn('number', 'Clicks');
                        
                        if (data.platform_stats && data.platform_stats.length > 0) {
                            $.each(data.platform_stats, function(index, stat) {
                                console.log('Platform stat:', stat); // Debug log
                                platformData.addRow([stat.platform || 'Unknown', parseInt(stat.count)]);
                            });
                        } else {
                            platformData.addRow(['No Data', 0]);
                        }
                        
                        try {
                            var platformChart = new google.visualization.PieChart(document.getElementById('platform-chart'));
                            platformChart.draw(platformData, {
                                title: 'Clicks by Platform',
                                width: '100%',
                                height: 400,
                                pieHole: 0.4 // Make it a donut chart
                            });
                        } catch (e) {
                            console.error('Error drawing platform chart:', e);
                            document.getElementById('platform-chart').innerHTML = '<p>Error: ' + e.message + '</p>';
                        }
                        
                        // Browser chart
                        var browserData = new google.visualization.DataTable();
                        browserData.addColumn('string', 'Browser');
                        browserData.addColumn('number', 'Clicks');
                        
                        if (data.browser_stats && data.browser_stats.length > 0) {
                            $.each(data.browser_stats, function(index, stat) {
                                console.log('Browser stat:', stat); // Debug log
                                browserData.addRow([stat.browser || 'Unknown', parseInt(stat.count)]);
                            });
                        } else {
                            browserData.addRow(['No Data', 0]);
                        }
                        
                        try {
                            var browserChart = new google.visualization.PieChart(document.getElementById('browser-chart'));
                            browserChart.draw(browserData, {
                                title: 'Clicks by Browser',
                                width: '100%',
                                height: 400,
                                pieHole: 0.4 // Make it a donut chart
                            });
                        } catch (e) {
                            console.error('Error drawing browser chart:', e);
                            document.getElementById('browser-chart').innerHTML = '<p>Error: ' + e.message + '</p>';
                        }
                        
                        // OS chart
                        var osData = new google.visualization.DataTable();
                        osData.addColumn('string', 'OS');
                        osData.addColumn('number', 'Clicks');
                        
                        if (data.os_stats && data.os_stats.length > 0) {
                            $.each(data.os_stats, function(index, stat) {
                                console.log('OS stat:', stat); // Debug log
                                osData.addRow([stat.os || 'Unknown', parseInt(stat.count)]);
                            });
                        } else {
                            osData.addRow(['No Data', 0]);
                        }
                        
                        try {
                            var osChart = new google.visualization.PieChart(document.getElementById('os-chart'));
                            osChart.draw(osData, {
                                title: 'Clicks by Operating System',
                                width: '100%',
                                height: 400,
                                pieHole: 0.4 // Make it a donut chart
                            });
                        } catch (e) {
                            console.error('Error drawing OS chart:', e);
                            document.getElementById('os-chart').innerHTML = '<p>Error: ' + e.message + '</p>';
                        }
                        
                    }, 500); // Delay execution by 500ms
                }
                
                function exportClickData() {
                    // Get filter values
                    var startDate = $('#start_date').val();
                    var endDate = $('#end_date').val();
                    
                    // Create a temporary form to submit the export request
                    var form = $('<form method="post" action="' + kapShortlink.ajax_url + '"></form>');
                    form.append($('<input type="hidden" name="action" value="export_click_data" />'));
                    form.append($('<input type="hidden" name="shortlink_id" value="' + shortlinkId + '" />'));
                    form.append($('<input type="hidden" name="start_date" value="' + startDate + '" />'));
                    form.append($('<input type="hidden" name="end_date" value="' + endDate + '" />'));
                    form.append($('<input type="hidden" name="nonce" value="' + nonce + '" />'));
                    
                    $('body').append(form);
                    form.submit();
                    form.remove();
                }
            });
        </script>
        <?php
    }
    
    /**
     * AJAX handler for exporting click data
     */
    public function ajax_export_click_data() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'kap_shortlink_nonce')) {
            wp_die(__('Security check failed.', 'kap-shortlink'));
        }
        
        // Check permissions
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to export click data.', 'kap-shortlink'));
        }
        
        $shortlink_id = isset($_POST['shortlink_id']) ? intval($_POST['shortlink_id']) : 0;
        $start_date = isset($_POST['start_date']) ? sanitize_text_field($_POST['start_date']) : '';
        $end_date = isset($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : '';
        
        global $wpdb;
        $clicks_table = $wpdb->prefix . 'kap_clicks';
        
        // Build query with filters
        $query = "SELECT * FROM $clicks_table WHERE shortlink_id = %d";
        $params = array($shortlink_id);
        
        if (!empty($start_date)) {
            $query .= " AND clicked_at >= %s";
            $params[] = $start_date;
        }
        
        if (!empty($end_date)) {
            $query .= " AND clicked_at <= %s";
            $params[] = $end_date;
        }
        
        $query .= " ORDER BY clicked_at DESC";
        
        // Prepare the query
        $click_data = $wpdb->get_results($wpdb->prepare($query, $params));
        
        // Create CSV content
        $csv_content = "Time,IP Address,Referrer,Platform,OS,Browser,UTM Source,UTM Medium,UTM Campaign\n";
        
        foreach ($click_data as $click) {
            $csv_content .= sprintf(
                '"%s","%s","%s","%s","%s","%s","%s","%s","%s"' . "\n",
                $click->clicked_at,
                $click->ip_address,
                $click->referrer,
                $click->platform,
                $click->os,
                $click->browser,
                $click->utm_source,
                $click->utm_medium,
                $click->utm_campaign
            );
        }
        
        // Send CSV as download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="click-data-export.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        echo $csv_content;
        exit;
    }
}
