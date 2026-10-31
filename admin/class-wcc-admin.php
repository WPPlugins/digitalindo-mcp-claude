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

		add_settings_section(
			'dmcp_stock_photos',
			'',
			'__return_empty_string',
			'digitalindo-mcp-claude'
		);

		add_settings_field(
			'dmcp_stock_photo_keys',
			__( 'Stock Photo API Keys', 'digitalindo-mcp-claude' ),
			array( $this, 'render_stock_photo_keys_field' ),
			'digitalindo-mcp-claude',
			'dmcp_stock_photos'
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

		$all_tools = $this->get_all_tool_names();

		if ( isset( $input['enabled_tools'] ) && is_array( $input['enabled_tools'] ) ) {
			$output['enabled_tools'] = array_intersect(
				array_map( 'sanitize_key', $input['enabled_tools'] ),
				$all_tools
			);
		}

		// Snapshot of every tool that existed at save time, so a later
		// release can tell "explicitly unchecked" apart from "didn't exist
		// yet" — see DMCP_MCP_Server::get_enabled_tools().
		$output['known_tools'] = $all_tools;

		$allowed_formats = array( 'block', 'classic' );
		if ( isset( $input['content_format'] ) && in_array( $input['content_format'], $allowed_formats, true ) ) {
			$output['content_format'] = $input['content_format'];
		} else {
			$output['content_format'] = 'block';
		}

		$output['pixabay_api_key']     = isset( $input['pixabay_api_key'] ) ? sanitize_text_field( $input['pixabay_api_key'] ) : '';
		$output['unsplash_access_key'] = isset( $input['unsplash_access_key'] ) ? sanitize_text_field( $input['unsplash_access_key'] ) : '';

		return $output;
	}

	/**
	 * Render the tools toggle checkboxes.
	 */
	public function render_tools_field() {
		$settings  = get_option( 'dmcp_settings', array() );
		$all_defs  = $this->get_all_tool_definitions();
		$all_names = array_keys( $all_defs );

		// A tool absent from a saved `enabled_tools` snapshot is either
		// explicitly unchecked, or simply didn't exist when that snapshot
		// was taken. `known_tools` disambiguates: only a tool that was
		// already known back then and still isn't in `enabled_tools` counts
		// as unchecked — anything newer than that snapshot renders checked,
		// matching how DMCP_MCP_Server::get_enabled_tools() enforces it.
		if ( isset( $settings['enabled_tools'] ) && is_array( $settings['enabled_tools'] ) ) {
			$known_tools   = isset( $settings['known_tools'] ) && is_array( $settings['known_tools'] )
				? $settings['known_tools']
				: $settings['enabled_tools'];
			$disabled_tools = array_diff( $known_tools, $settings['enabled_tools'] );
			$enabled_tools  = array_diff( $all_names, $disabled_tools );
		} else {
			$enabled_tools = $all_names;
		}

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
	 * Render the Pixabay / Unsplash API key fields.
	 */
	public function render_stock_photo_keys_field() {
		$settings     = get_option( 'dmcp_settings', array() );
		$pixabay_key  = isset( $settings['pixabay_api_key'] ) ? $settings['pixabay_api_key'] : '';
		$unsplash_key = isset( $settings['unsplash_access_key'] ) ? $settings['unsplash_access_key'] : '';
		?>
		<p class="description">
			<?php esc_html_e( 'Optional — add free API keys to let Claude search and import stock photos from Pixabay and/or Unsplash via the search_stock_photos and import_stock_photo tools.', 'digitalindo-mcp-claude' ); ?>
		</p>
		<table class="form-table" role="presentation" style="margin-top:0;">
			<tr>
				<th scope="row"><label for="dmcp_pixabay_api_key"><?php esc_html_e( 'Pixabay API Key', 'digitalindo-mcp-claude' ); ?></label></th>
				<td>
					<input type="text" id="dmcp_pixabay_api_key" name="dmcp_settings[pixabay_api_key]" value="<?php echo esc_attr( $pixabay_key ); ?>" class="regular-text" autocomplete="off" />
					<p class="description">
						<?php
						printf(
							/* translators: %s: link to Pixabay API docs */
							esc_html__( 'Get a free key at %s.', 'digitalindo-mcp-claude' ),
							'<a href="https://pixabay.com/api/docs/" target="_blank" rel="noopener noreferrer">pixabay.com/api/docs</a>'
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="dmcp_unsplash_access_key"><?php esc_html_e( 'Unsplash Access Key', 'digitalindo-mcp-claude' ); ?></label></th>
				<td>
					<input type="text" id="dmcp_unsplash_access_key" name="dmcp_settings[unsplash_access_key]" value="<?php echo esc_attr( $unsplash_key ); ?>" class="regular-text" autocomplete="off" />
					<p class="description">
						<?php
						printf(
							/* translators: %s: link to Unsplash developers page */
							esc_html__( 'Get a free key at %s.', 'digitalindo-mcp-claude' ),
							'<a href="https://unsplash.com/developers" target="_blank" rel="noopener noreferrer">unsplash.com/developers</a>'
						);
						?>
					</p>
				</td>
			</tr>
		</table>
		<?php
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
			new DMCP_Tools_Terms(),
			new DMCP_Tools_ContentEdit(),
			new DMCP_Tools_Media(),
			new DMCP_Tools_StockPhotos(),
			new DMCP_Tools_WooCommerce(),
			new DMCP_Tools_WooAttributes(),
			new DMCP_Tools_CustomFields(),
			new DMCP_Tools_Elementor(),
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
