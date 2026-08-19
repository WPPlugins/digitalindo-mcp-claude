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
delete_option( 'dmcp_version' );
delete_option( 'dmcp_settings' );

// For multisite: remove options from all sites.
if ( is_multisite() ) {
	$dmcp_sites = get_sites( array( 'fields' => 'ids' ) );
	foreach ( $dmcp_sites as $dmcp_site_id ) {
		switch_to_blog( $dmcp_site_id );
		delete_option( 'dmcp_api_key' );
		delete_option( 'dmcp_version' );
		delete_option( 'dmcp_settings' );
		restore_current_blog();
	}
}
