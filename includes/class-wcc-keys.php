<?php
/**
 * Connection keys: extra API keys, each with a label and a role, that can be revoked on their own.
 *
 * The main key (option dmcp_api_key) keeps working exactly as before and always has full access.
 * Extra keys are stored only as a SHA-256 hash (the key is shown once, when it is made).
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Extra API keys and what each role may do.
 */
class DMCP_Keys {

	const OPTION = 'dmcp_keys';
	const MAX    = 20;

	/**
	 * Tools an "editor" key may not use: removing whole items, undoing other changes,
	 * and settings that change the whole site.
	 *
	 * @var string[]
	 */
	const EDITOR_DENIED = array(
		'delete_post',
		'delete_media',
		'delete_term',
		'delete_term_custom_field',
		'wc_delete_product',
		'wc_delete_product_category',
		'wc_delete_product_variation',
		'wc_delete_attribute',
		'wc_create_attribute',
		'wc_update_attribute',
		'wc_bulk_update_products',
		'elementor_delete_global_color',
		'elementor_delete_global_font',
		'elementor_set_global_color',
		'elementor_set_global_font',
		'set_seo_templates',
		'set_design_guide',
		'undo_activity',
		'elementor_manage_global_classes',
		'elementor_manage_variables',
		'add_redirect',
		'update_redirect',
		'delete_redirect',
		'create_menu',
		'add_menu_item',
		'update_menu_item',
		'delete_menu_item',
		'assign_menu_location',
	);

	/**
	 * The roles a key can have.
	 *
	 * @return array slug => array( label, description ).
	 */
	public static function roles() {
		return array(
			'full'   => array(
				'label'       => __( 'Full access', 'digitalindo-mcp-claude' ),
				'description' => __( 'Everything the main key can do, including deleting and site-wide settings.', 'digitalindo-mcp-claude' ),
			),
			'editor' => array(
				'label'       => __( 'Editor', 'digitalindo-mcp-claude' ),
				'description' => __( 'Read, create and edit content, SEO, media, products and Elementor pages. Cannot delete whole items, undo changes, or change site-wide settings (global colours and fonts, SEO templates, design guide, product attributes, redirects, navigation menus).', 'digitalindo-mcp-claude' ),
			),
			'viewer' => array(
				'label'       => __( 'Read only', 'digitalindo-mcp-claude' ),
				'description' => __( 'Can read and audit, and cannot change anything.', 'digitalindo-mcp-claude' ),
			),
		);
	}

	/**
	 * May a key with this role use this tool? Fails closed: a tool nobody has classified is for full keys only.
	 *
	 * @param string $role Role slug.
	 * @param string $tool Tool name.
	 * @return bool
	 */
	public static function allows( $role, $tool ) {
		if ( 'full' === $role ) {
			return true;
		}

		$class = DMCP_Activity::tool_class( $tool );

		if ( 'viewer' === $role ) {
			return 'read' === $class;
		}

		if ( 'editor' === $role ) {
			return in_array( $class, array( 'read', 'undoable', 'log' ), true ) && ! in_array( $tool, self::EDITOR_DENIED, true );
		}

		return false;
	}

	/**
	 * All extra keys.
	 *
	 * @return array id => record.
	 */
	public static function all() {
		$keys = get_option( self::OPTION, array() );

		return is_array( $keys ) ? $keys : array();
	}

	/**
	 * Make a new key. The key itself is returned once and never stored.
	 *
	 * @param string $label Short name, e.g. who or what uses it.
	 * @param string $role  Role slug.
	 * @return array|WP_Error array( 'id', 'key' ) or an error.
	 */
	public static function create( $label, $role ) {
		$label = trim( sanitize_text_field( (string) $label ) );
		$label = function_exists( 'mb_substr' ) ? mb_substr( $label, 0, 60 ) : substr( $label, 0, 60 );

		if ( '' === $label ) {
			return new WP_Error( 'dmcp_key_label', __( 'Give the key a name, so you can tell connections apart.', 'digitalindo-mcp-claude' ) );
		}
		if ( ! isset( self::roles()[ $role ] ) ) {
			return new WP_Error( 'dmcp_key_role', __( 'Unknown role.', 'digitalindo-mcp-claude' ) );
		}

		$keys = self::all();
		if ( count( $keys ) >= self::MAX ) {
			return new WP_Error( 'dmcp_key_max', __( 'Too many keys. Revoke one you no longer use first.', 'digitalindo-mcp-claude' ) );
		}

		$key = wp_generate_password( 40, false );
		$id  = bin2hex( random_bytes( 4 ) );

		$keys[ $id ] = array(
			'id'        => $id,
			'label'     => $label,
			'role'      => $role,
			'hash'      => hash( 'sha256', $key ),
			'hint'      => substr( $key, -4 ),
			'created'   => time(),
			'last_used' => 0,
		);
		update_option( self::OPTION, $keys, false );

		return array(
			'id'  => $id,
			'key' => $key,
		);
	}

	/**
	 * Stop a key from working.
	 *
	 * @param string $id Key ID.
	 * @return bool Whether a key was removed.
	 */
	public static function revoke( $id ) {
		$keys = self::all();
		if ( ! isset( $keys[ $id ] ) ) {
			return false;
		}
		unset( $keys[ $id ] );
		update_option( self::OPTION, $keys, false );

		return true;
	}

	/**
	 * Find the record for a supplied key. Compares against every key so the time taken does not show which one matched.
	 *
	 * @param string $key Supplied key.
	 * @return array|null
	 */
	public static function find( $key ) {
		$hash  = hash( 'sha256', (string) $key );
		$found = null;

		foreach ( self::all() as $record ) {
			if ( isset( $record['hash'] ) && hash_equals( (string) $record['hash'], $hash ) ) {
				$found = $record;
			}
		}

		return $found;
	}

	/**
	 * Remember when a key was last used (at most every ten minutes, to keep the database quiet).
	 *
	 * @param string $id Key ID.
	 */
	public static function touch( $id ) {
		$keys = self::all();
		if ( ! isset( $keys[ $id ] ) || time() - (int) $keys[ $id ]['last_used'] < 10 * MINUTE_IN_SECONDS ) {
			return;
		}
		$keys[ $id ]['last_used'] = time();
		update_option( self::OPTION, $keys, false );
	}
}
