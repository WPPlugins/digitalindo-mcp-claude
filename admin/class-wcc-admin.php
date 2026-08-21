<?php
/**
 * Admin panel for Claude AI Connector.
 *
 * Settings page: API key, endpoint URL, tool toggles, connection guide.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers admin menus, settings, and assets.
 */
class DMCP_Admin {

	/**
	 * Register hooks.
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . DMCP_PLUGIN_BASENAME, array( $this, 'plugin_action_links' ) );
		add_action( 'admin_post_dmcp_regenerate_key', array( $this, 'handle_regenerate_key' ) );
	}

	/**
	 * Add Settings submenu.
	 */
	public function add_menu() {
		add_options_page(
			__( 'Claude AI Connector', 'digitalindo-mcp-claude' ),
			__( 'Claude AI Connector', 'digitalindo-mcp-claude' ),
			'manage_options',
			'digitalindo-mcp-claude',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register settings fields.
	 */
	public function register_settings() {
		register_setting(
			'dmcp_settings_group',
			'dmcp_settings',
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
			)
		);

		add_settings_section(
			'dmcp_main',
			'',
			'__return_empty_string',
			'digitalindo-mcp-claude'
		);

		add_settings_field(
			'dmcp_enabled_tools',
			__( 'Enabled Tools', 'digitalindo-mcp-claude' ),
			array( $this, 'render_tools_field' ),
			'digitalindo-mcp-claude',
			'dmcp_main'
		);
	}

	/**
	 * Sanitize settings input.
	 *
	 * @param array $input Raw input.
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		$output = array();

		if ( isset( $input['enabled_tools'] ) && is_array( $input['enabled_tools'] ) ) {
			$all_tools = $this->get_all_tool_names();
			$output['enabled_tools'] = array_intersect(
				array_map( 'sanitize_key', $input['enabled_tools'] ),
				$all_tools
			);
		}

		$allowed_formats = array( 'block', 'classic' );
		if ( isset( $input['content_format'] ) && in_array( $input['content_format'], $allowed_formats, true ) ) {
			$output['content_format'] = $input['content_format'];
		} else {
			$output['content_format'] = 'block';
		}

		return $output;
	}

	/**
	 * Render the tools toggle checkboxes.
	 */
	public function render_tools_field() {
		$settings      = get_option( 'dmcp_settings', array() );
		$all_defs      = $this->get_all_tool_definitions();
		$all_names     = array_keys( $all_defs );
		$enabled_tools = isset( $settings['enabled_tools'] ) ? $settings['enabled_tools'] : $all_names;

		echo '<div class="wcc-tools-grid">';
		foreach ( $all_defs as $tool_name => $def ) {
			$checked = in_array( $tool_name, $enabled_tools, true ) ? 'checked' : '';

			printf(
				'<label class="wcc-tool-toggle"><input type="checkbox" name="dmcp_settings[enabled_tools][]" value="%s" %s> <code>%s</code></label>',
				esc_attr( $tool_name ),
				esc_attr( $checked ),
				esc_html( $tool_name )
			);
		}
		echo '</div>';
	}

	/**
	 * Enqueue admin CSS and JS only on plugin settings page.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( 'settings_page_digitalindo-mcp-claude' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'wcc-admin',
			DMCP_PLUGIN_URL . 'assets/css/wcc-admin.css',
			array(),
			DMCP_VERSION
		);

		wp_enqueue_script(
			'dmcp-admin',
			DMCP_PLUGIN_URL . 'assets/js/dmcp-admin.js',
			array(),
			DMCP_VERSION,
			true
		);

		wp_localize_script(
			'dmcp-admin',
			'dmcpAdmin',
			array(
				'copied' => __( 'Copied!', 'digitalindo-mcp-claude' ),
			)
		);
	}

	/**
	 * Add "Settings" link to plugin list.
	 *
	 * @param array $links Existing action links.
	 * @return array Modified links.
	 */
	public function plugin_action_links( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=digitalindo-mcp-claude' ) ),
			esc_html__( 'Settings', 'digitalindo-mcp-claude' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Handle API key regeneration form action.
	 */
	public function handle_regenerate_key() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'digitalindo-mcp-claude' ) );
		}

		check_admin_referer( 'dmcp_regenerate_key' );
		DMCP_Auth::regenerate_api_key();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'digitalindo-mcp-claude',
					'notice'  => 'key_regenerated',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Render the settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		require_once DMCP_PLUGIN_DIR . 'admin/partials/wcc-admin-display.php';
	}

	/**
	 * Get all tool definitions keyed by tool name.
	 *
	 * @return array  tool_name => definition array
	 */
	private function get_all_tool_definitions() {
		$sources = array(
			new DMCP_Tools_Posts(),
			new DMCP_Tools_SEO(),
			new DMCP_Tools_Taxonomies(),
			new DMCP_Tools_Media(),
			new DMCP_Tools_WooCommerce(),
		);

		$all = array();
		foreach ( $sources as $source ) {
			foreach ( $source->get_tool_definitions() as $def ) {
				$all[ $def['name'] ] = $def;
			}
		}

		return $all;
	}

	/**
	 * Return just the tool names (for backwards compat / sanitize).
	 *
	 * @return string[]
	 */
	private function get_all_tool_names() {
		return array_keys( $this->get_all_tool_definitions() );
	}
}
