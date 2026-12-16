<?php
/**
 * Settings → Claude Modules: what Claude may reach.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dmcp_levels = array(
	'off'   => __( 'Off', 'digitalindo-mcp-claude' ),
	'read'  => __( 'Read only', 'digitalindo-mcp-claude' ),
	'write' => __( 'Read & write', 'digitalindo-mcp-claude' ),
);
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- shows a notice only.
$dmcp_saved = ! empty( $_GET['dmcp_saved'] );
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Claude Modules', 'digitalindo-mcp-claude' ); ?></h1>

	<?php if ( $dmcp_saved ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved. The new choices apply from Claude\'s next action.', 'digitalindo-mcp-claude' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="dmcp_save_modules">
		<?php wp_nonce_field( 'dmcp_save_modules' ); ?>

	<?php if ( DMCP_Modules::integrations() ) : ?>
		<h2><?php esc_html_e( 'Integrations', 'digitalindo-mcp-claude' ); ?></h2>
		<p style="max-width:820px;">
			<?php esc_html_e( 'Off until you turn them on. Forums can hold private discussions, and publishing a topic or reply emails the subscribers. Courses include quiz answers; students, their progress and marks are never shared with Claude. The dedicated forum and course tools need the Agency plan.', 'digitalindo-mcp-claude' ); ?>
		</p>
		<table class="widefat striped" style="max-width:820px;">
			<tbody>
			<?php foreach ( DMCP_Modules::integrations() as $dmcp_id => $dmcp_integration ) : ?>
				<tr>
					<td><strong><?php echo esc_html( $dmcp_integration['label'] ); ?></strong></td>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php echo esc_html( $dmcp_integration['label'] ); ?></legend>
							<?php foreach ( $dmcp_levels as $dmcp_value => $dmcp_label ) : ?>
								<label style="margin-right:14px;white-space:nowrap;">
									<input type="radio" name="integrations[<?php echo esc_attr( $dmcp_id ); ?>]" value="<?php echo esc_attr( $dmcp_value ); ?>" <?php checked( DMCP_Modules::integration_level( $dmcp_id ), $dmcp_value ); ?>>
									<?php echo esc_html( $dmcp_label ); ?>
								</label>
							<?php endforeach; ?>
						</fieldset>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Content types', 'digitalindo-mcp-claude' ); ?></h2>
	<p style="max-width:820px;">
		<?php esc_html_e( 'Choose what Claude may do with each kind of content, including the ones added by other plugins. This applies to every connection key and login, on top of the key\'s role and your tool choices.', 'digitalindo-mcp-claude' ); ?>
	</p>
	<p style="max-width:820px;">
		<?php esc_html_e( 'Internal types are off until you turn them on: they can hold private data, such as form entries, and some plugins expect their own screens to do the saving. Shop orders, coupons, code snippets and WordPress internals are never offered.', 'digitalindo-mcp-claude' ); ?>
	</p>

		<table class="widefat striped" style="max-width:820px;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Content type', 'digitalindo-mcp-claude' ); ?></th>
					<th><?php esc_html_e( 'Kind', 'digitalindo-mcp-claude' ); ?></th>
					<th><?php esc_html_e( 'What Claude may do', 'digitalindo-mcp-claude' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( DMCP_Modules::configurable_types() as $dmcp_slug => $dmcp_type ) : ?>
				<?php
				if ( DMCP_Modules::integration_of( $dmcp_slug ) ) {
					continue; // It has its own switch above.
				}
				?>
				<tr>
					<td>
						<strong><?php echo esc_html( $dmcp_type->labels->name ); ?></strong>
						<code><?php echo esc_html( $dmcp_slug ); ?></code>
					</td>
					<td><?php echo $dmcp_type->public ? esc_html__( 'Public', 'digitalindo-mcp-claude' ) : esc_html__( 'Internal', 'digitalindo-mcp-claude' ); ?></td>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php echo esc_html( $dmcp_type->labels->name ); ?></legend>
							<?php foreach ( $dmcp_levels as $dmcp_value => $dmcp_label ) : ?>
								<label style="margin-right:14px;white-space:nowrap;">
									<input type="radio" name="levels[<?php echo esc_attr( $dmcp_slug ); ?>]" value="<?php echo esc_attr( $dmcp_value ); ?>" <?php checked( DMCP_Modules::level( $dmcp_slug ), $dmcp_value ); ?>>
									<?php echo esc_html( $dmcp_label ); ?>
								</label>
							<?php endforeach; ?>
						</fieldset>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<?php submit_button( __( 'Save', 'digitalindo-mcp-claude' ) ); ?>
	</form>
</div>
