<?php
/**
 * Plugin Name:       Digitalindo MCP for Claude AI
 * Plugin URI:        https://dgtalindo.id/mcp-for-claude/
 * Description:       Connect Claude AI to your WordPress site via MCP (Model Context Protocol). Manage posts, categories, tags, media, and SEO meta — directly from Claude AI without opening the dashboard.
 * Version:           1.0.0
 * Requires at least: 5.6
 * Requires PHP:      7.4
 * Author:            Abd Hannan (digi talindo)
 * Author URI:        https://dgtalindo.id
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       digitalindo-mcp-claude
 * Domain Path:       /languages
 *
 * @package Digitalindo_MCP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ─── Constants ────────────────────────────────────────────────────────────────
define( 'DMCP_VERSION',       '1.0.0' );
define( 'DMCP_PLUGIN_FILE',   __FILE__ );
define( 'DMCP_PLUGIN_DIR',    plugin_dir_path( __FILE__ ) );
define( 'DMCP_PLUGIN_URL',    plugin_dir_url( __FILE__ ) );
define( 'DMCP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'DMCP_MCP_NAMESPACE', 'dmcp/v1' );

// ─── Bootstrap ────────────────────────────────────────────────────────────────

/**
 * Main plugin class.
 */
final class Digitalindo_MCP {

	/** @var Digitalindo_MCP */
	private static $instance = null;

	/** @return Digitalindo_MCP */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->load_dependencies();
		$this->init_hooks();
	}

	private function load_dependencies() {
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-loader.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-auth.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-posts.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-seo.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-taxonomies.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-media.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-mcp-server.php';

		if ( is_admin() ) {
			require_once DMCP_PLUGIN_DIR . 'admin/class-wcc-admin.php';
		}
	}

	private function init_hooks() {
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		if ( is_admin() ) {
			$admin = new DMCP_Admin();
			$admin->init();
		}
	}

	/** @return void */
	public function register_rest_routes() {
		$server = new DMCP_MCP_Server();
		$server->register_routes();
	}
}

// ─── Activation / deactivation ───────────────────────────────────────────────

/**
 * Plugin activation: generate API key, flush rewrite rules.
 */
function dmcp_activate() {
	if ( ! get_option( 'dmcp_api_key' ) ) {
		update_option( 'dmcp_api_key', wp_generate_password( 32, false ) );
	}
	update_option( 'dmcp_version', DMCP_VERSION );
	flush_rewrite_rules();
}
register_activation_hook( DMCP_PLUGIN_FILE, 'dmcp_activate' );

/**
 * Plugin deactivation: flush rewrite rules.
 */
function dmcp_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( DMCP_PLUGIN_FILE, 'dmcp_deactivate' );

/**
 * Boot the plugin after all plugins are loaded.
 *
 * @return Digitalindo_MCP
 */
function dmcp_init() {
	return Digitalindo_MCP::instance();
}
add_action( 'plugins_loaded', 'dmcp_init', 0 );
