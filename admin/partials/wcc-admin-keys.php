<?php
/**
 * Connection keys card (extra API keys with roles).
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dmcp_roles    = DMCP_Keys::roles();
$dmcp_keys     = DMCP_Keys::all();
$dmcp_new_key  = isset( $GLOBALS['dmcp_new_key'] ) ? $GLOBALS['dmcp_new_key'] : null;
$dmcp_key_note = isset( $_GET['dmcp_key_notice'] ) ? sanitize_key( wp_unslash( $_GET['dmcp_key_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
?>

<div class="wcc-card" id="wcc-keys">
	<h2><?php esc_html_e( '🔑 Connection keys', 'digitalindo-mcp-claude' ); ?></h2>
	<p><?php esc_html_e( 'Give each person or connection its own key with its own role, and revoke one without touching the others. The main key above keeps working and has full access.', 'digitalindo-mcp-claude' ); ?></p>

	<?php if ( 'revoked' === $dmcp_key_note ) : ?>
		<div class="notice notice-success inline"><p><?php esc_html_e( 'Key revoked. It stopped working at once.', 'digitalindo-mcp-claude' ); ?></p></div>
	<?php elseif ( 'error' === $dmcp_key_note ) : ?>
		<div class="notice notice-error inline"><p><?php echo esc_html( isset( $_GET['dmcp_key_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['dmcp_key_msg'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?></p></div>
	<?php endif; ?>

	<?php if ( $dmcp_new_key ) : ?>
		<div class="notice notice-warning inline">
			<p>
				<strong>
					<?php
					printf(
						/* translators: %s: key name */
						esc_html__( 'Key "%s" is ready. Copy it now: it is shown only once and cannot be recovered.', 'digitalindo-mcp-claude' ),
						esc_html( $dmcp_new_key['label'] )
					);
					?>
				</strong>
			</p>
			<div class="wcc-copy-row">
				<code id="wcc-newkey-url"><?php echo esc_url( add_query_arg( 'api_key', rawurlencode( $dmcp_new_key['key'] ), rest_url( DMCP_MCP_NAMESPACE . '/mcp' ) ) ); ?></code>
				<button type="button" class="button button-primary wcc-copy-btn" data-target="wcc-newkey-url"><?php esc_html_e( 'Copy connection URL', 'digitalindo-mcp-claude' ); ?></button>
			</div>
			<div class="wcc-copy-row">
				<code id="wcc-newkey-key" class="wcc-secret"><?php echo esc_html( $dmcp_new_key['key'] ); ?></code>
				<button type="button" class="button wcc-copy-btn" data-target="wcc-newkey-key"><?php esc_html_e( 'Copy key', 'digitalindo-mcp-claude' ); ?></button>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( $dmcp_keys ) : ?>
		<table class="widefat striped" style="margin:12px 0;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Name', 'digitalindo-mcp-claude' ); ?></th>
					<th><?php esc_html_e( 'Role', 'digitalindo-mcp-claude' ); ?></th>
					<th><?php esc_html_e( 'Key ends in', 'digitalindo-mcp-claude' ); ?></th>
					<th><?php esc_html_e( 'Created', 'digitalindo-mcp-claude' ); ?></th>
					<th><?php esc_html_e( 'Last used', 'digitalindo-mcp-claude' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $dmcp_keys as $dmcp_key_row ) : ?>
					<tr>
						<td><?php echo esc_html( $dmcp_key_row['label'] ); ?></td>
						<td><?php echo esc_html( isset( $dmcp_roles[ $dmcp_key_row['role'] ] ) ? $dmcp_roles[ $dmcp_key_row['role'] ]['label'] : $dmcp_key_row['role'] ); ?></td>
						<td><code>…<?php echo esc_html( $dmcp_key_row['hint'] ); ?></code></td>
						<td><?php echo esc_html( wp_date( get_option( 'date_format' ), (int) $dmcp_key_row['created'] ) ); ?></td>
						<td><?php echo $dmcp_key_row['last_used'] ? esc_html( human_time_diff( (int) $dmcp_key_row['last_used'] ) . ' ' . __( 'ago', 'digitalindo-mcp-claude' ) ) : esc_html__( 'Never', 'digitalindo-mcp-claude' ); ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
								<?php wp_nonce_field( 'dmcp_revoke_key' ); ?>
								<input type="hidden" name="action" value="dmcp_revoke_key">
								<input type="hidden" name="key_id" value="<?php echo esc_attr( $dmcp_key_row['id'] ); ?>">
								<button type="submit" class="button button-link-delete" onclick="return confirm('<?php echo esc_js( __( 'Revoke this key? Whoever uses it will be disconnected at once.', 'digitalindo-mcp-claude' ) ); ?>')"><?php esc_html_e( 'Revoke', 'digitalindo-mcp-claude' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'dmcp_create_key' ); ?>
		<input type="hidden" name="action" value="dmcp_create_key">
		<p>
			<label for="dmcp-key-label"><strong><?php esc_html_e( 'Name', 'digitalindo-mcp-claude' ); ?></strong></label><br>
			<input type="text" id="dmcp-key-label" name="label" class="regular-text" maxlength="60" placeholder="<?php esc_attr_e( 'e.g. Content writer, Client review', 'digitalindo-mcp-claude' ); ?>" required>
		</p>
		<p>
			<strong><?php esc_html_e( 'Role', 'digitalindo-mcp-claude' ); ?></strong><br>
			<?php foreach ( $dmcp_roles as $dmcp_role_slug => $dmcp_role ) : ?>
				<label style="display:block;margin:4px 0;">
					<input type="radio" name="role" value="<?php echo esc_attr( $dmcp_role_slug ); ?>" <?php checked( 'editor', $dmcp_role_slug ); ?>>
					<strong><?php echo esc_html( $dmcp_role['label'] ); ?></strong> — <?php echo esc_html( $dmcp_role['description'] ); ?>
				</label>
			<?php endforeach; ?>
		</p>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Create key', 'digitalindo-mcp-claude' ); ?></button></p>
	</form>
	<p class="description"><?php esc_html_e( 'Changes made with a key are listed by its name in Claude Activity.', 'digitalindo-mcp-claude' ); ?></p>
</div>
