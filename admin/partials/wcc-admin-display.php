<?php
/**
 * Settings page template.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dmcp_api_key        = get_option( 'dmcp_api_key', '' );
$dmcp_endpoint_url   = rest_url( DMCP_MCP_NAMESPACE . '/mcp' );
$dmcp_connect_url    = add_query_arg( 'api_key', rawurlencode( $dmcp_api_key ), $dmcp_endpoint_url );
$dmcp_notice         = isset( $_GET['notice'] ) ? sanitize_key( $_GET['notice'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$dmcp_settings       = get_option( 'dmcp_settings', array() );
$dmcp_content_format = isset( $dmcp_settings['content_format'] ) ? $dmcp_settings['content_format'] : 'block';

// Plan status — reads live from Freemius so this always reflects the site's actual license.
$dmcp_fs_instance  = function_exists( 'dmcp_fs' ) ? dmcp_fs() : null;
$dmcp_plan_title   = __( 'Free', 'digitalindo-mcp-claude' );
$dmcp_is_top_plan  = false;
$dmcp_upgrade_url  = 'https://dgtalindo.id/mcp-for-claude/#pricing';

if ( $dmcp_fs_instance && $dmcp_fs_instance->is_registered() ) {
	$dmcp_plan_title  = $dmcp_fs_instance->get_plan_title();
	$dmcp_is_top_plan = $dmcp_fs_instance->is_plan( 'agency' );
	$dmcp_upgrade_url = $dmcp_fs_instance->get_upgrade_url();
}
?>

<div class="wrap wcc-wrap">

	<div class="wcc-header">
		<img src="<?php echo esc_url( DMCP_PLUGIN_URL . 'assets/images/icon-128x128.gif' ); ?>" alt="Claude AI Connector" width="64" height="64">
		<div>
			<h1><?php esc_html_e( 'Digitalindo MCP for Claude AI', 'digitalindo-mcp-claude' ); ?></h1>
			<p class="wcc-tagline"><?php esc_html_e( 'Connect Claude AI to your WordPress site via Model Context Protocol (MCP)', 'digitalindo-mcp-claude' ); ?></p>
		</div>
	</div>

	<?php if ( 'key_regenerated' === $dmcp_notice ) : ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'API key regenerated successfully. Update your Claude connector with the new key.', 'digitalindo-mcp-claude' ); ?></p>
		</div>
	<?php endif; ?>

	<?php settings_errors( 'dmcp_settings_group' ); ?>

	<!-- ===== Plan status ===== -->
	<div class="wcc-plan-badge">
		<?php
		printf(
			/* translators: %s: current plan title (Free, Starter, Pro, Agency) */
			esc_html__( 'Current plan: %s', 'digitalindo-mcp-claude' ),
			'<strong>' . esc_html( $dmcp_plan_title ) . '</strong>'
		);
		?>
	</div>

	<!-- ===== Upgrade notice — hidden once already on the top (Agency) plan ===== -->
	<?php if ( ! $dmcp_is_top_plan ) : ?>
	<div class="wcc-upgrade-banner">
		<div class="wcc-upgrade-banner__inner">
			<span class="wcc-upgrade-banner__icon">⚡</span>
			<div>
				<strong><?php esc_html_e( 'Need more features? Premium plans add custom fields, WebP conversion, WooCommerce tools, Elementor AI page building, and priority support.', 'digitalindo-mcp-claude' ); ?></strong>
			</div>
		</div>
		<a href="<?php echo esc_url( $dmcp_upgrade_url ); ?>" class="button button-primary wcc-upgrade-btn" target="_blank" rel="noopener noreferrer">
			<?php esc_html_e( 'View Plans', 'digitalindo-mcp-claude' ); ?>
		</a>
	</div>
	<?php endif; ?>

	<!-- ===== Connection Details ===== -->
	<div class="wcc-card">
		<h2><?php esc_html_e( '🔌 Connection Details', 'digitalindo-mcp-claude' ); ?></h2>
		<p><?php esc_html_e( 'Use these details to connect Claude AI to your WordPress site.', 'digitalindo-mcp-claude' ); ?></p>

		<table class="wcc-info-table">
			<tr>
				<th><?php esc_html_e( 'Claude Connection URL', 'digitalindo-mcp-claude' ); ?></th>
				<td>
					<div class="wcc-copy-row">
						<code id="wcc-connect-url"><?php echo esc_url( $dmcp_connect_url ); ?></code>
						<button class="button button-primary wcc-copy-btn" data-target="wcc-connect-url"><?php esc_html_e( 'Copy', 'digitalindo-mcp-claude' ); ?></button>
					</div>
					<p class="description"><?php esc_html_e( 'Paste this URL directly into Claude.ai → Settings → Connectors. The API key is already embedded — no separate field needed.', 'digitalindo-mcp-claude' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'API Key', 'digitalindo-mcp-claude' ); ?></th>
				<td>
					<div class="wcc-copy-row">
						<code id="wcc-apikey" class="wcc-secret"><?php echo esc_html( $dmcp_api_key ); ?></code>
						<button class="button wcc-copy-btn" data-target="wcc-apikey"><?php esc_html_e( 'Copy', 'digitalindo-mcp-claude' ); ?></button>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
							<?php wp_nonce_field( 'dmcp_regenerate_key' ); ?>
							<input type="hidden" name="action" value="dmcp_regenerate_key">
							<button type="submit" class="button button-secondary" onclick="return confirm('<?php echo esc_js( __( 'Regenerate API key? Your existing Claude connection will stop working until you update the Connection URL.', 'digitalindo-mcp-claude' ) ); ?>')">
								<?php esc_html_e( 'Regenerate', 'digitalindo-mcp-claude' ); ?>
							</button>
						</form>
					</div>
					<p class="description"><?php esc_html_e( 'For advanced setups: send as X-WCC-API-Key header or Authorization: Bearer token.', 'digitalindo-mcp-claude' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'MCP Endpoint', 'digitalindo-mcp-claude' ); ?></th>
				<td>
					<div class="wcc-copy-row">
						<code id="wcc-endpoint"><?php echo esc_url( $dmcp_endpoint_url ); ?></code>
						<button class="button wcc-copy-btn" data-target="wcc-endpoint"><?php esc_html_e( 'Copy', 'digitalindo-mcp-claude' ); ?></button>
					</div>
					<p class="description"><?php esc_html_e( 'Base endpoint for MCP-compatible clients that support custom headers.', 'digitalindo-mcp-claude' ); ?></p>
				</td>
			</tr>
		</table>
	</div>

	<?php require DMCP_PLUGIN_DIR . 'admin/partials/wcc-admin-keys.php'; ?>

	<!-- ===== Setup Guide ===== -->
	<div class="wcc-card">
		<h2><?php esc_html_e( '🚀 How to Connect Claude', 'digitalindo-mcp-claude' ); ?></h2>

		<div class="wcc-tabs">
			<button class="wcc-tab active" data-tab="claude-web"><?php esc_html_e( 'Claude.ai Web', 'digitalindo-mcp-claude' ); ?></button>
			<button class="wcc-tab" data-tab="claude-code"><?php esc_html_e( 'Claude Code (CLI)', 'digitalindo-mcp-claude' ); ?></button>
			<button class="wcc-tab" data-tab="tips"><?php esc_html_e( 'Tips & Commands', 'digitalindo-mcp-claude' ); ?></button>
		</div>

		<div id="wcc-tab-claude-web" class="wcc-tab-content active">
			<ol>
				<li>
					<?php esc_html_e( 'Copy the "Claude Connection URL" from the Connection Details card above.', 'digitalindo-mcp-claude' ); ?>
					<br><em style="font-size:12px;color:#50575e;">
					<?php
					/* translators: %s: full connection URL in <code> tags */
					printf( esc_html__( 'It looks like: %s', 'digitalindo-mcp-claude' ), '<code>' . esc_url( $dmcp_connect_url ) . '</code>' );
					?>
					</em>
				</li>
				<li><?php esc_html_e( 'Open Claude.ai → click your profile icon → Settings → Connectors.', 'digitalindo-mcp-claude' ); ?></li>
				<li><?php esc_html_e( 'Click "Add Custom Connector" → paste the Connection URL into the URL field.', 'digitalindo-mcp-claude' ); ?></li>
				<li><?php esc_html_e( 'Leave the OAuth fields empty — authentication is already in the URL.', 'digitalindo-mcp-claude' ); ?></li>
				<li><?php esc_html_e( 'Name it (e.g. "My WordPress Site") and save.', 'digitalindo-mcp-claude' ); ?></li>
				<li><?php esc_html_e( 'Start a new chat, enable the connector, and give Claude a command!', 'digitalindo-mcp-claude' ); ?></li>
			</ol>
			<div class="wcc-example">
				<strong><?php esc_html_e( 'Example command:', 'digitalindo-mcp-claude' ); ?></strong><br>
				<em><?php esc_html_e( '"Create a WordPress post titled \'Top 10 SEO Tips for 2025\' with focus keyword \'SEO tips\', set Yoast meta description to \'Best SEO tips for 2025 to boost your rankings\', add to category \'SEO\', and publish it."', 'digitalindo-mcp-claude' ); ?></em>
			</div>
		</div>

		<div id="wcc-tab-claude-code" class="wcc-tab-content">
			<p><?php esc_html_e( 'Run this command to add the server to Claude Code:', 'digitalindo-mcp-claude' ); ?></p>
			<pre class="wcc-code-block"><code>claude mcp add wordpress --transport http <?php echo esc_url( $dmcp_connect_url ); ?></code></pre>

			<p style="margin-top:16px;"><?php esc_html_e( 'Or add manually to your MCP config file (~/.claude/claude_desktop_config.json):', 'digitalindo-mcp-claude' ); ?></p>
			<pre class="wcc-code-block"><code>{
  "mcpServers": {
    "wordpress": {
      "type": "http",
      "url": "<?php echo esc_url( $dmcp_connect_url ); ?>"
    }
  }
}</code></pre>
			<p class="description">
				<?php esc_html_e( 'For header-based auth (optional, more secure — keeps API key out of the URL):', 'digitalindo-mcp-claude' ); ?>
			</p>
			<pre class="wcc-code-block"><code>{
  "mcpServers": {
    "wordpress": {
      "type": "http",
      "url": "<?php echo esc_url( $dmcp_endpoint_url ); ?>",
      "headers": {
        "X-WCC-API-Key": "<?php echo esc_html( $dmcp_api_key ); ?>"
      }
    }
  }
}</code></pre>
		</div>

		<div id="wcc-tab-tips" class="wcc-tab-content">
			<p><strong><?php esc_html_e( 'Create posts:', 'digitalindo-mcp-claude' ); ?></strong></p>
			<div class="wcc-example"><em><?php esc_html_e( '"Create a draft post titled \'My First AI Post\' with this content: [your content]. Set the slug to my-first-ai-post."', 'digitalindo-mcp-claude' ); ?></em></div>

			<p style="margin-top:14px;"><strong><?php esc_html_e( 'Publish with SEO (Yoast / Rank Math):', 'digitalindo-mcp-claude' ); ?></strong></p>
			<div class="wcc-example"><em><?php esc_html_e( '"Publish post ID 42, set Yoast focus keyword to \'best coffee maker\', meta title to \'Best Coffee Makers 2025 — Tested\', and meta description to \'We tested 20 coffee makers so you don\'t have to.\'"', 'digitalindo-mcp-claude' ); ?></em></div>

			<p style="margin-top:14px;"><strong><?php esc_html_e( 'Manage categories & tags:', 'digitalindo-mcp-claude' ); ?></strong></p>
			<div class="wcc-example"><em><?php esc_html_e( '"Create a category called \'Reviews\', then assign post ID 42 to it and add tags: coffee, kitchen, gadgets."', 'digitalindo-mcp-claude' ); ?></em></div>

			<p style="margin-top:14px;"><strong><?php esc_html_e( 'Upload & set featured image:', 'digitalindo-mcp-claude' ); ?></strong></p>
			<div class="wcc-example"><em><?php esc_html_e( '"Upload the image at [URL] to the media library and set it as the featured image for post ID 42."', 'digitalindo-mcp-claude' ); ?></em></div>

			<p style="margin-top:14px;"><strong><?php esc_html_e( 'List & audit:', 'digitalindo-mcp-claude' ); ?></strong></p>
			<div class="wcc-example"><em><?php esc_html_e( '"List all draft posts and tell me which ones are missing a Yoast focus keyword."', 'digitalindo-mcp-claude' ); ?></em></div>
		</div>
	</div>

	<!-- ===== Modules ===== -->
	<div class="wcc-card">
		<h2><?php esc_html_e( 'Content types Claude can reach', 'digitalindo-mcp-claude' ); ?></h2>
		<p><?php esc_html_e( 'Posts, pages, products and the content types added by other plugins: choose for each one whether Claude may read it, change it, or not touch it.', 'digitalindo-mcp-claude' ); ?></p>
		<p><a class="button" href="<?php echo esc_url( admin_url( 'options-general.php?page=digitalindo-mcp-claude-modules' ) ); ?>"><?php esc_html_e( 'Open Claude Modules', 'digitalindo-mcp-claude' ); ?></a></p>
	</div>

	<!-- ===== Editor Setting + Tool Toggles ===== -->
	<form method="post" action="options.php">
		<?php settings_fields( 'dmcp_settings_group' ); ?>

		<!-- Editor Type -->
		<div class="wcc-card">
			<h2><?php esc_html_e( '✍️ Content Editor Format', 'digitalindo-mcp-claude' ); ?></h2>
			<p><?php esc_html_e( 'Tell Claude which editor your site uses so content is saved in the right format.', 'digitalindo-mcp-claude' ); ?></p>

			<label style="display:flex;align-items:flex-start;gap:10px;margin-bottom:12px;cursor:pointer;">
				<input type="radio" name="dmcp_settings[content_format]" value="block" <?php checked( $dmcp_content_format, 'block' ); ?> style="margin-top:3px;flex-shrink:0;">
				<span>
					<strong><?php esc_html_e( 'Block Editor (Gutenberg)', 'digitalindo-mcp-claude' ); ?></strong><br>
					<span class="description"><?php esc_html_e( 'Content is converted to proper Gutenberg blocks (paragraphs, headings, lists). Prevents Classic Editor wrapping and CDATA issues.', 'digitalindo-mcp-claude' ); ?></span>
				</span>
			</label>
			<label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;">
				<input type="radio" name="dmcp_settings[content_format]" value="classic" <?php checked( $dmcp_content_format, 'classic' ); ?> style="margin-top:3px;flex-shrink:0;">
				<span>
					<strong><?php esc_html_e( 'Classic Editor', 'digitalindo-mcp-claude' ); ?></strong><br>
					<span class="description"><?php esc_html_e( 'Content is saved as raw HTML. Use this only if you have the Classic Editor plugin installed.', 'digitalindo-mcp-claude' ); ?></span>
				</span>
			</label>
		</div>

		<!-- Tool Toggles -->
		<div class="wcc-card">
			<h2><?php esc_html_e( '🛠️ Available Tools', 'digitalindo-mcp-claude' ); ?></h2>
			<p><?php esc_html_e( 'Enable or disable individual tools. Disabled tools will not be visible to Claude.', 'digitalindo-mcp-claude' ); ?></p>

			<?php do_settings_fields( 'digitalindo-mcp-claude', 'dmcp_main' ); ?>
		</div>

		<!-- Stock Photo API Keys -->
		<div class="wcc-card">
			<h2><?php esc_html_e( '🖼️ Stock Photos', 'digitalindo-mcp-claude' ); ?></h2>

			<?php do_settings_fields( 'digitalindo-mcp-claude', 'dmcp_stock_photos' ); ?>

			<?php submit_button( __( 'Save Settings', 'digitalindo-mcp-claude' ) ); ?>
		</div>
	</form>

	<!-- ===== Status ===== -->
	<div class="wcc-card">
		<h2><?php esc_html_e( '✅ System Status', 'digitalindo-mcp-claude' ); ?></h2>
		<table class="wcc-status-table">
			<tr>
				<td><?php esc_html_e( 'WordPress REST API', 'digitalindo-mcp-claude' ); ?></td>
				<td><span class="wcc-status-ok">✓ <?php esc_html_e( 'Enabled', 'digitalindo-mcp-claude' ); ?></span></td>
			</tr>
			<tr>
				<td><?php esc_html_e( 'Application Passwords', 'digitalindo-mcp-claude' ); ?></td>
				<td>
					<?php if ( class_exists( 'WP_Application_Passwords' ) ) : ?>
						<span class="wcc-status-ok">✓ <?php esc_html_e( 'Available', 'digitalindo-mcp-claude' ); ?></span>
					<?php else : ?>
						<span class="wcc-status-warn">! <?php esc_html_e( 'Requires WP 5.6+', 'digitalindo-mcp-claude' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<td><?php esc_html_e( 'SEO Plugin', 'digitalindo-mcp-claude' ); ?></td>
				<td>
					<?php if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) ) : ?>
						<span class="wcc-status-ok">✓ <?php esc_html_e( 'Yoast SEO', 'digitalindo-mcp-claude' ); ?></span>
					<?php elseif ( defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ) ) : ?>
						<span class="wcc-status-ok">✓ <?php esc_html_e( 'Rank Math', 'digitalindo-mcp-claude' ); ?></span>
					<?php else : ?>
						<span class="wcc-status-info">– <?php esc_html_e( 'No SEO plugin detected (Yoast or Rank Math recommended)', 'digitalindo-mcp-claude' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<td><?php esc_html_e( 'PHP Version', 'digitalindo-mcp-claude' ); ?></td>
				<td>
					<?php if ( version_compare( PHP_VERSION, '7.4', '>=' ) ) : ?>
						<span class="wcc-status-ok">✓ <?php echo esc_html( PHP_VERSION ); ?></span>
					<?php else : ?>
						<span class="wcc-status-error">✗ <?php echo esc_html( PHP_VERSION ); ?> <?php esc_html_e( '(7.4+ required)', 'digitalindo-mcp-claude' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
		</table>
	</div>

	<!-- ===== Footer ===== -->
	<div class="wcc-footer">
		<p>
			<?php
			printf(
				/* translators: link to author site */
				esc_html__( 'Digitalindo MCP for Claude AI by %s', 'digitalindo-mcp-claude' ),
				'<a href="https://dgtalindo.id" target="_blank" rel="noopener noreferrer">Abd Hannan — digi talindo</a>'
			);
			?>
			&nbsp;|&nbsp;
			<a href="https://wordpress.org/plugins/digitalindo-mcp-claude/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Plugin Page', 'digitalindo-mcp-claude' ); ?></a>
		</p>
	</div>

</div>
