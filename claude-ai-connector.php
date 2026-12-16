<?php
/**
 * Plugin Name:       Digitalindo MCP for Claude AI – Connect Claude to WordPress, Elementor & WooCommerce
 * Plugin URI:        https://dgtalindo.id/mcp-for-claude/
 * Description:       Connect Claude AI to WordPress over MCP — Elementor pages, WooCommerce, custom post types, bbPress, WPLMS, SEO and media, with switches for what it may touch.
 * Version:           1.7.0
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
define( 'DMCP_VERSION',       '1.7.0' );
define( 'DMCP_PLUGIN_FILE',   __FILE__ );
define( 'DMCP_PLUGIN_DIR',    plugin_dir_path( __FILE__ ) );
define( 'DMCP_PLUGIN_URL',    plugin_dir_url( __FILE__ ) );
define( 'DMCP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'DMCP_MCP_NAMESPACE', 'dmcp/v1' );

// ─── Freemius SDK (licensing, upgrades, premium feature gating) ───────────────
if ( ! function_exists( 'dmcp_fs' ) ) {
	/**
	 * Freemius SDK helper — lazy singleton accessor.
	 *
	 * Used to gate premium-only tools (e.g. WooCommerce automation) behind an
	 * active paid license, while keeping the free feature set fully functional
	 * without any purchase, per WordPress.org plugin guidelines.
	 *
	 * @return Freemius
	 */
	function dmcp_fs() {
		global $dmcp_fs;

		if ( ! isset( $dmcp_fs ) ) {
			require_once DMCP_PLUGIN_DIR . 'freemius/start.php';

			$dmcp_fs = fs_dynamic_init(
				array(
					'id'                  => '29627',
					'slug'                => 'claude-ai-connector',
					'type'                => 'plugin',
					'public_key'          => 'pk_0c411c2c7255013d47d4ea21ea534',
					'is_premium'          => false,
					/**
					 * Deliberately false: this plugin ships as a SINGLE package on WP.org.
					 * Premium tools are already bundled in this same codebase and unlock
					 * automatically via license checks (is_plan()/can_use_premium_code())
					 * the moment a license is activated — there is no separate premium
					 * package to download/install. Setting this true would make Freemius
					 * show "download the premium version" prompts that lead nowhere.
					 */
					'has_premium_version' => false,
					'has_addons'          => false,
					'has_paid_plans'      => true,
					'is_org_compliant'    => true,
					'menu'                => array(
						'slug'    => 'digitalindo-mcp-claude',
						'account' => true,
						'contact' => false,
						'support' => false,
						'parent'  => array(
							'slug' => 'options-general.php',
						),
					),
				)
			);
		}

		return $dmcp_fs;
	}

	dmcp_fs();
	do_action( 'dmcp_fs_loaded' );
}

// ─── WooCommerce compatibility declarations ───────────────────────────────────
// This plugin only works with products, terms and posts — it never reads or
// writes orders — so it is safe with High-Performance Order Storage (HPOS)
// and the Cart/Checkout blocks. Declaring it stops WooCommerce listing the
// plugin as "incompatible" when a store enables those features.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', DMCP_PLUGIN_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', DMCP_PLUGIN_FILE, true );
		}
	}
);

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
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-keys.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-content.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-posts.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-seo.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-taxonomies.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-terms.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-content-edit.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-image-helper.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-media.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-stock-photos.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-wc-fields.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-woocommerce.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-woo-attributes.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-custom-fields.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-elementor-helper.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-atomic.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-atomic-composites.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-elementor.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-activity.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-activity.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-elementor4.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-redirects.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-site-state.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-redirects.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-menus.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-seo-audit.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-icons.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-style.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-design.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-recipes.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-design.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-modules.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-modules.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-bbpress.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-wplms.php';
		require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-mcp-server.php';

		if ( is_admin() ) {
			require_once DMCP_PLUGIN_DIR . 'admin/class-wcc-admin.php';
		}
	}

	private function init_hooks() {
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'init', array( 'DMCP_Activity', 'maybe_install' ) );
		DMCP_Redirects::init();
		add_action( DMCP_Activity::CRON_HOOK, array( 'DMCP_Activity', 'prune' ) );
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
	wp_clear_scheduled_hook( 'dmcp_activity_prune' );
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
