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
		add_action( 'admin_post_dmcp_create_key', array( $this, 'handle_create_key' ) );
		add_action( 'admin_post_dmcp_revoke_key', array( $this, 'handle_revoke_key' ) );
		add_action( 'admin_post_dmcp_save_modules', array( $this, 'handle_save_modules' ) );
		add_action( 'admin_post_dmcp_undo_activity', array( $this, 'handle_undo_activity' ) );
		add_action( 'admin_post_dmcp_clear_activity', array( $this, 'handle_clear_activity' ) );
		add_action( 'admin_post_dmcp_activity_settings', array( $this, 'handle_activity_settings' ) );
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

		add_submenu_page(
			'options-general.php',
			__( 'Claude Modules', 'digitalindo-mcp-claude' ),
			__( 'Claude Modules', 'digitalindo-mcp-claude' ),
			'manage_options',
			'digitalindo-mcp-claude-modules',
			array( $this, 'render_modules_page' )
		);

		add_submenu_page(
			'options-general.php',
			__( 'Claude Activity', 'digitalindo-mcp-claude' ),
			__( 'Claude Activity', 'digitalindo-mcp-claude' ),
			'manage_options',
			'digitalindo-mcp-claude-activity',
			array( $this, 'render_activity_page' )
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
	 * Back to the keys card with a notice.
	 *
	 * @param string $notice Notice code.
	 * @param string $msg    Optional message.
	 */
	private function back_to_keys( $notice, $msg = '' ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'            => 'digitalindo-mcp-claude',
					'dmcp_key_notice' => $notice,
					'dmcp_key_msg'    => $msg,
				),
				admin_url( 'options-general.php' )
			) . '#wcc-keys'
		);
		exit;
	}

	/**
	 * Make a connection key. The key is shown on the page this request answers with and is never stored in plain text.
	 */
	public function handle_create_key() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'digitalindo-mcp-claude' ) );
		}
		check_admin_referer( 'dmcp_create_key' );

		$label = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';
		$role  = isset( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : '';

		$made = DMCP_Keys::create( $label, $role );
		if ( is_wp_error( $made ) ) {
			$this->back_to_keys( 'error', $made->get_error_message() );
		}

		$GLOBALS['dmcp_new_key'] = array(
			'label' => $label,
			'key'   => $made['key'],
		);

		// Answer with the page itself (no redirect), so the key is never kept anywhere.
		require_once ABSPATH . 'wp-admin/admin-header.php';
		require DMCP_PLUGIN_DIR . 'admin/partials/wcc-admin-display.php';
		require_once ABSPATH . 'wp-admin/admin-footer.php';
		exit;
	}

	/**
	 * Revoke a connection key.
	 */
	public function handle_revoke_key() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'digitalindo-mcp-claude' ) );
		}
		check_admin_referer( 'dmcp_revoke_key' );

		$id = isset( $_POST['key_id'] ) ? sanitize_key( wp_unslash( $_POST['key_id'] ) ) : '';
		DMCP_Keys::revoke( $id );

		$this->back_to_keys( 'revoked' );
	}

	/**
	 * Save the content type choices.
	 */
	public function handle_save_modules() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'digitalindo-mcp-claude' ) );
		}
		check_admin_referer( 'dmcp_save_modules' );

		$levels = isset( $_POST['levels'] ) && is_array( $_POST['levels'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['levels'] ) ) : array();
		DMCP_Modules::save( $levels );
		$integrations = isset( $_POST['integrations'] ) && is_array( $_POST['integrations'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['integrations'] ) ) : array();
		DMCP_Modules::save_integrations( $integrations );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => 'digitalindo-mcp-claude-modules',
					'dmcp_saved' => '1',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Render the Modules page.
	 */
	public function render_modules_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		require DMCP_PLUGIN_DIR . 'admin/partials/wcc-admin-modules.php';
	}

	/**
	 * Redirect back to the Activity page with a notice.
	 *
	 * @param string $notice Notice code.
	 * @param string $text   Optional text (shown as the notice).
	 */
	private function back_to_activity( $notice, $text = '' ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'        => 'digitalindo-mcp-claude-activity',
					'dmcp_notice' => $notice,
					'dmcp_text'   => rawurlencode( $text ),
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * "Undo" button on the Activity page.
	 */
	public function handle_undo_activity() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'digitalindo-mcp-claude' ) );
		}

		$entry_id = isset( $_POST['entry'] ) ? absint( wp_unslash( $_POST['entry'] ) ) : 0;
		check_admin_referer( 'dmcp_undo_' . $entry_id );

		$result = DMCP_Activity::instance()->undo( $entry_id, ! empty( $_POST['force'] ) );
		$this->back_to_activity( $result['ok'] ? 'undone' : 'undo_failed', $result['message'] );
	}

	/**
	 * "Clear log" button.
	 */
	public function handle_clear_activity() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'digitalindo-mcp-claude' ) );
		}
		check_admin_referer( 'dmcp_clear_activity' );

		DMCP_Activity::clear();
		$this->back_to_activity( 'cleared' );
	}

	/**
	 * Save how long activity is kept.
	 */
	public function handle_activity_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'digitalindo-mcp-claude' ) );
		}
		check_admin_referer( 'dmcp_activity_settings' );

		$days = isset( $_POST['days'] ) ? min( 365, max( 0, absint( wp_unslash( $_POST['days'] ) ) ) ) : 30;
		update_option( 'dmcp_activity_days', $days );
		DMCP_Activity::prune();

		$this->back_to_activity( 'saved' );
	}

	/**
	 * Render the Activity page.
	 */
	public function render_activity_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- display of a notice only; the value is sanitized with sanitize_text_field() below.
		$notice = isset( $_GET['dmcp_notice'] ) ? sanitize_key( wp_unslash( $_GET['dmcp_notice'] ) ) : '';
		$text   = isset( $_GET['dmcp_text'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['dmcp_text'] ) ) ) : '';
		// phpcs:enable

		$rows = DMCP_Activity::enabled() ? DMCP_Activity::query( array( 'limit' => 100 ) ) : array();
		$days = (int) get_option( 'dmcp_activity_days', 30 );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Claude Activity', 'digitalindo-mcp-claude' ); ?></h1>

			<?php if ( 'undone' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $text ); ?></p></div>
			<?php elseif ( 'undo_failed' === $notice ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php echo esc_html( $text ); ?></p></div>
			<?php elseif ( 'cleared' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Activity log cleared.', 'digitalindo-mcp-claude' ); ?></p></div>
			<?php elseif ( 'saved' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'digitalindo-mcp-claude' ); ?></p></div>
			<?php endif; ?>

			<p>
				<?php esc_html_e( 'Every change Claude makes through this plugin is listed here. Changes to posts, pages, products (trash), SEO fields, categories/tags, custom fields, featured images, Elementor pages/colors/fonts/classes/variables, redirects and navigation menus can be undone. Undoing is also logged, so it can be undone again. Changes to terms, media files, WooCommerce prices/stock and site SEO templates are logged only. Reading is never logged, and neither are the contents Claude sent or any API key.', 'digitalindo-mcp-claude' ); ?>
			</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:12px 0;">
				<input type="hidden" name="action" value="dmcp_activity_settings">
				<?php wp_nonce_field( 'dmcp_activity_settings' ); ?>
				<label for="dmcp-days"><?php esc_html_e( 'Keep activity (and the saved copies used for undo) for', 'digitalindo-mcp-claude' ); ?></label>
				<input type="number" id="dmcp-days" name="days" min="0" max="365" value="<?php echo esc_attr( $days ); ?>" style="width:5em;">
				<?php esc_html_e( 'days (0 = turn the log and undo off).', 'digitalindo-mcp-claude' ); ?>
				<button type="submit" class="button"><?php esc_html_e( 'Save', 'digitalindo-mcp-claude' ); ?></button>
			</form>

			<?php if ( ! DMCP_Activity::enabled() ) : ?>
				<p><strong><?php esc_html_e( 'The activity log is turned off.', 'digitalindo-mcp-claude' ); ?></strong></p>
			<?php elseif ( ! $rows ) : ?>
				<p><?php esc_html_e( 'Nothing yet. Changes Claude makes will appear here.', 'digitalindo-mcp-claude' ); ?></p>
			<?php else : ?>
				<table class="widefat striped" style="max-width:1200px;">
					<thead>
						<tr>
							<th><?php esc_html_e( 'ID', 'digitalindo-mcp-claude' ); ?></th>
							<th><?php esc_html_e( 'When (UTC)', 'digitalindo-mcp-claude' ); ?></th>
							<th><?php esc_html_e( 'Tool', 'digitalindo-mcp-claude' ); ?></th>
							<th><?php esc_html_e( 'What', 'digitalindo-mcp-claude' ); ?></th>
							<th><?php esc_html_e( 'By', 'digitalindo-mcp-claude' ); ?></th>
							<th><?php esc_html_e( 'Result', 'digitalindo-mcp-claude' ); ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td>#<?php echo esc_html( $row->id ); ?></td>
							<td><?php echo esc_html( $row->created_gmt ); ?></td>
							<td><code><?php echo esc_html( $row->tool ); ?></code></td>
							<td>
								<?php
								$label = '' !== $row->object_label ? $row->object_label : ( (int) $row->object_id ? $row->object_type . ' ' . (int) $row->object_id : '' );
								if ( 'post' === $row->object_type && (int) $row->object_id && get_post( (int) $row->object_id ) && current_user_can( 'edit_post', (int) $row->object_id ) ) {
									printf( '<a href="%s">%s</a>', esc_url( get_edit_post_link( (int) $row->object_id ) ), esc_html( $label ) );
								} else {
									echo esc_html( $label );
								}
								?>
							</td>
							<td><?php echo esc_html( $row->actor ); ?></td>
							<td>
								<?php echo esc_html( $row->summary ); ?>
								<?php if ( 'error' === $row->status ) : ?>
									<strong>(<?php esc_html_e( 'failed', 'digitalindo-mcp-claude' ); ?>)</strong>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( (int) $row->undone_by ) : ?>
									<?php /* translators: %d: entry ID */ echo esc_html( sprintf( __( 'Undone by #%d', 'digitalindo-mcp-claude' ), (int) $row->undone_by ) ); ?>
								<?php elseif ( (int) $row->undoable ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="dmcp_undo_activity">
										<input type="hidden" name="entry" value="<?php echo esc_attr( $row->id ); ?>">
										<?php wp_nonce_field( 'dmcp_undo_' . (int) $row->id ); ?>
										<button type="submit" class="button button-small"><?php esc_html_e( 'Undo', 'digitalindo-mcp-claude' ); ?></button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px;" onsubmit="return confirm('<?php echo esc_js( __( 'Delete the whole activity log? Undo will no longer be possible for these changes.', 'digitalindo-mcp-claude' ) ); ?>');">
					<input type="hidden" name="action" value="dmcp_clear_activity">
					<?php wp_nonce_field( 'dmcp_clear_activity' ); ?>
					<button type="submit" class="button"><?php esc_html_e( 'Clear the log', 'digitalindo-mcp-claude' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php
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
		$sources = DMCP_MCP_Server::tool_sources();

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
