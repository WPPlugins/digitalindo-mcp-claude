<?php
/**
 * Plugin updater stub for WordPress.org hosted plugins.
 *
 * This plugin is distributed via WordPress.org. Auto-updates are handled
 * through the WordPress.org update system. The Freemius SDK is initialised
 * with is_org_compliant => true, which prevents this class from ever being
 * instantiated; the full implementation is intentionally omitted to comply
 * with WordPress.org plugin guidelines.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'FS_Plugin_Updater' ) ) {
	/**
	 * Stub — never instantiated when is_org_compliant is true.
	 */
	class FS_Plugin_Updater {
		const UPDATES_CHECK_CACHE_EXPIRATION = 0;
	}
}
