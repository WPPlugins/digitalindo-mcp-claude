<?php
/**
 * Uninstall Claude AI Connector.
 *
 * Runs when the plugin is deleted (not just deactivated).
 * Removes all plugin options from the database.
 *
 * @package Claude_AI_Connector
 */

// Only run if WordPress is uninstalling this plugin.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Delete plugin options.
delete_option( 'dmcp_api_key' );
delete_option( 'dmcp_keys' );
delete_option( 'dmcp_redirects' );
delete_option( 'dmcp_modules' );
delete_option( 'dmcp_version' );
delete_option( 'dmcp_settings' );
delete_option( 'dmcp_activity_db' );
delete_option( 'dmcp_activity_days' );
delete_option( 'dmcp_design_guide' );
delete_option( 'dmcp_design_guide_prev' );
wp_clear_scheduled_hook( 'dmcp_activity_prune' );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$GLOBALS['wpdb']->query( 'DROP TABLE IF EXISTS ' . $GLOBALS['wpdb']->prefix . 'dmcp_activity' );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$GLOBALS['wpdb']->query( "DELETE FROM {$GLOBALS['wpdb']->options} WHERE option_name LIKE '\\_transient\\_dmcp\\_xl\\_%' OR option_name LIKE '\\_transient\\_timeout\\_dmcp\\_xl\\_%'" );

// For multisite: remove options from all sites.
if ( is_multisite() ) {
	$dmcp_sites = get_sites( array( 'fields' => 'ids' ) );
	foreach ( $dmcp_sites as $dmcp_site_id ) {
		switch_to_blog( $dmcp_site_id );
		delete_option( 'dmcp_api_key' );
		delete_option( 'dmcp_keys' );
		delete_option( 'dmcp_redirects' );
		delete_option( 'dmcp_modules' );
		delete_option( 'dmcp_version' );
		delete_option( 'dmcp_settings' );
		delete_option( 'dmcp_activity_db' );
		delete_option( 'dmcp_activity_days' );
		delete_option( 'dmcp_design_guide' );
		delete_option( 'dmcp_design_guide_prev' );
		wp_clear_scheduled_hook( 'dmcp_activity_prune' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$GLOBALS['wpdb']->query( 'DROP TABLE IF EXISTS ' . $GLOBALS['wpdb']->prefix . 'dmcp_activity' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$GLOBALS['wpdb']->query( "DELETE FROM {$GLOBALS['wpdb']->options} WHERE option_name LIKE '\\_transient\\_dmcp\\_xl\\_%' OR option_name LIKE '\\_transient\\_timeout\\_dmcp\\_xl\\_%'" );
		restore_current_blog();
	}
}
