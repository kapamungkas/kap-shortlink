<?php
/**
 * Uninstall script for Kap Shortlink
 *
 * @package kap-shortlink
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

// Remove plugin options
$wpdb->query("DELETE FROM {$wpdb->prefix}options WHERE option_name LIKE 'kap_shortlink_%'");

// Remove database tables if user chooses to delete data
// Check if user wants to keep data (this would be set in settings)
$keep_data_option = $wpdb->get_var(
    $wpdb->prepare(
        "SELECT option_value FROM {$wpdb->prefix}options WHERE option_name = %s",
        'kap_shortlink_keep_data_on_uninstall'
    )
);

if ($keep_data_option === '1') {
    // User wants to keep data, so just exit
    return;
}

// Remove shortlinks table
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}kap_shortlinks");

// Remove link groups table
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}kap_link_groups");

// Remove clicks table
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}kap_clicks");
