<?php
/**
 * Snapshots of things that are not posts (navigation menus, redirect rules), for the activity log and undo.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Capture and restore the state of a menu or of the redirect rules.
 */
class DMCP_Site_State {

	/**
	 * Object types handled here (the rest of the log is about posts, terms and site options).
	 *
	 * @var string[]
	 */
	const TYPES = array( 'menu', 'redirects', 'elementor_classes', 'elementor_variables' );

	/**
	 * Is this a type handled here?
	 *
	 * @param string $type Object type of a log entry.
	 * @return bool
	 */
	public static function handles( $type ) {
		return in_array( $type, self::TYPES, true );
	}

	/**
	 * Read the current state.
	 *
	 * @param string $type Type.
	 * @param int    $id   Menu ID (0 for redirects).
	 * @return array|null Null when the object does not exist.
	 */
	public static function capture( $type, $id, array $spec = array() ) {
		if ( 'redirects' === $type ) {
			$rules = DMCP_Redirects::all();
			ksort( $rules );

			return array( 'rules' => $rules );
		}

		if ( 'menu' === $type ) {
			return self::capture_menu( (int) $id, $spec );
		}
		if ( 'elementor_classes' === $type ) {
			return self::capture_classes();
		}
		if ( 'elementor_variables' === $type ) {
			return self::capture_variables();
		}

		return null;
	}

	/**
	 * Put a saved state back.
	 *
	 * @param string $type  Type.
	 * @param int    $id    Menu ID.
	 * @param array  $state Saved state.
	 * @return true|WP_Error
	 */
	public static function restore( $type, $id, array $state ) {
		if ( 'redirects' === $type ) {
			DMCP_Redirects::save( isset( $state['rules'] ) && is_array( $state['rules'] ) ? $state['rules'] : array() );

			return true;
		}
		if ( 'menu' === $type ) {
			return self::restore_menu( (int) $id, $state );
		}
		if ( 'elementor_classes' === $type ) {
			return self::restore_classes( $state );
		}
		if ( 'elementor_variables' === $type ) {
			return self::restore_variables( $state );
		}

		return new WP_Error( 'dmcp_undo_type', __( 'This kind of change cannot be undone.', 'digitalindo-mcp-claude' ) );
	}

	/**
	 * Undo a creation: remove the menu that a tool call made.
	 *
	 * @param string $type Type.
	 * @param int    $id   Menu ID.
	 * @return true|WP_Error
	 */
	public static function remove_created( $type, $id ) {
		if ( 'menu' === $type && wp_get_nav_menu_object( (int) $id ) ) {
			$done = wp_delete_nav_menu( (int) $id );

			return is_wp_error( $done ) || ! $done ? new WP_Error( 'dmcp_undo_menu', __( 'WordPress could not remove the menu.', 'digitalindo-mcp-claude' ) ) : true;
		}

		return new WP_Error( 'dmcp_undo_gone', __( 'It no longer exists, so there is nothing to remove.', 'digitalindo-mcp-claude' ) );
	}

	/**
	 * A readable name for a log entry.
	 *
	 * @param string $type Type.
	 * @param int    $id   ID.
	 * @return string
	 */
	public static function label( $type, $id ) {
		if ( 'redirects' === $type ) {
			return __( 'Redirects', 'digitalindo-mcp-claude' );
		}
		if ( 'elementor_classes' === $type ) {
			return __( 'Elementor Global Classes', 'digitalindo-mcp-claude' );
		}
		if ( 'elementor_variables' === $type ) {
			return __( 'Elementor Variables', 'digitalindo-mcp-claude' );
		}
		$menu = $id ? wp_get_nav_menu_object( (int) $id ) : null;

		return $menu ? $menu->name : '';
	}

	// ------------------------------------------------------------------
	// Elementor 4 design system
	// ------------------------------------------------------------------

	/**
	 * All Global Classes: items, order and labels.
	 *
	 * @return array|null
	 */
	private static function capture_classes() {
		if ( ! DMCP_Tools_Elementor4::classes_supported() ) {
			return null;
		}
		$repo   = DMCP_Tools_Elementor4::classes_repository();
		$labels = $repo->all_labels();

		return array(
			'order' => array_keys( $labels ),
			'items' => $repo->get_by_ids( array_keys( $labels ) ),
		);
	}

	/**
	 * Put the Global Classes back as they were.
	 *
	 * @param array $state Saved state.
	 * @return true|WP_Error
	 */
	private static function restore_classes( array $state ) {
		if ( ! DMCP_Tools_Elementor4::classes_supported() ) {
			return new WP_Error( 'dmcp_undo_type', __( 'Elementor Global Classes are not available, so this cannot be undone.', 'digitalindo-mcp-claude' ) );
		}
		$repo    = DMCP_Tools_Elementor4::classes_repository();
		$now     = $repo->get_by_ids( array_keys( $repo->all_labels() ) );
		$saved   = isset( $state['items'] ) && is_array( $state['items'] ) ? $state['items'] : array();
		$order   = isset( $state['order'] ) && is_array( $state['order'] ) ? $state['order'] : array_keys( $saved );

		$deleted  = array_values( array_diff( array_keys( $now ), array_keys( $saved ) ) );
		$added    = array_values( array_diff( array_keys( $saved ), array_keys( $now ) ) );
		$modified = array();
		foreach ( $saved as $id => $item ) {
			if ( isset( $now[ $id ] ) && wp_json_encode( $now[ $id ] ) !== wp_json_encode( $item ) ) {
				$modified[] = $id;
			}
		}
		$touched = array();
		foreach ( array_merge( $added, $modified ) as $id ) {
			$touched[ $id ] = $saved[ $id ];
		}

		$repo->apply_changes(
			$touched,
			array(
				'added'    => $added,
				'deleted'  => $deleted,
				'modified' => $modified,
				'order'    => true,
			),
			array_values( array_filter( $order, function ( $id ) use ( $saved ) {
				return isset( $saved[ $id ] );
			} ) )
		);
		if ( isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}

		return true;
	}

	/**
	 * All Variables as stored.
	 *
	 * @return array|null
	 */
	private static function capture_variables() {
		if ( ! DMCP_Tools_Elementor4::variables_supported() ) {
			return null;
		}
		$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();

		return array( 'record' => $kit->get_json_meta( \Elementor\Modules\Variables\Storage\Constants::VARIABLES_META_KEY ) );
	}

	/**
	 * Put the Variables back as they were.
	 *
	 * @param array $state Saved state.
	 * @return true|WP_Error
	 */
	private static function restore_variables( array $state ) {
		if ( ! DMCP_Tools_Elementor4::variables_supported() ) {
			return new WP_Error( 'dmcp_undo_type', __( 'Elementor Variables are not available, so this cannot be undone.', 'digitalindo-mcp-claude' ) );
		}
		$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
		$kit->update_json_meta( \Elementor\Modules\Variables\Storage\Constants::VARIABLES_META_KEY, isset( $state['record'] ) && is_array( $state['record'] ) ? $state['record'] : array() );
		\Elementor\Plugin::$instance->files_manager->clear_cache();

		return true;
	}

	// ------------------------------------------------------------------
	// Menus
	// ------------------------------------------------------------------

	/**
	 * Locations (slug => menu ID) a menu is assigned to.
	 *
	 * @param int $menu_id Menu ID.
	 * @return string[]
	 */
	public static function menu_locations( $menu_id ) {
		$out = array();
		foreach ( (array) get_nav_menu_locations() as $location => $assigned ) {
			if ( (int) $assigned === (int) $menu_id ) {
				$out[] = $location;
			}
		}
		sort( $out );

		return $out;
	}

	/**
	 * @param int $menu_id Menu ID.
	 * @return array|null
	 */
	private static function capture_menu( $menu_id, array $spec = array() ) {
		$menu = $menu_id ? wp_get_nav_menu_object( $menu_id ) : null;
		if ( ! $menu ) {
			return null;
		}

		$items = array();
		foreach ( (array) wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'any' ) ) as $item ) {
			$raw     = get_post( $item->db_id );
			$items[] = array(
				'id'          => (int) $item->db_id,
				'parent'      => (int) $item->menu_item_parent,
				'order'       => (int) $item->menu_order,
				'title'       => $raw ? (string) $raw->post_title : (string) $item->title,
				'type'        => (string) $item->type,
				'object'      => (string) $item->object,
				'object_id'   => (int) $item->object_id,
				'url'         => 'custom' === $item->type ? (string) $item->url : '',
				'target'      => (string) $item->target,
				'attr_title'  => (string) $item->attr_title,
				'description' => (string) $item->description,
				'classes'     => implode( ' ', array_filter( (array) $item->classes ) ),
				'xfn'         => (string) $item->xfn,
				'status'      => $raw ? (string) $raw->post_status : 'publish',
			);
		}
		usort(
			$items,
			function ( $a, $b ) {
				return array( $a['order'], $a['id'] ) <=> array( $b['order'], $b['id'] );
			}
		);

		$state = array(
			'name'      => (string) $menu->name,
			'locations' => self::menu_locations( $menu_id ),
			'items'     => $items,
		);

		// Showing a menu at a location also takes it away from the menu that was there: remember who owned the location.
		if ( ! empty( $spec['locations'] ) ) {
			$assigned = (array) get_nav_menu_locations();
			foreach ( (array) $spec['locations'] as $location ) {
				$state['owners'][ $location ] = isset( $assigned[ $location ] ) ? (int) $assigned[ $location ] : 0;
			}
			ksort( $state['owners'] );
		}

		return $state;
	}

	/**
	 * @param int   $menu_id Menu ID.
	 * @param array $state   Saved state.
	 * @return true|WP_Error
	 */
	private static function restore_menu( $menu_id, array $state ) {
		if ( ! wp_get_nav_menu_object( $menu_id ) ) {
			return new WP_Error( 'dmcp_undo_gone', __( 'The menu no longer exists, so there is nothing to restore.', 'digitalindo-mcp-claude' ) );
		}

		$saved = isset( $state['items'] ) && is_array( $state['items'] ) ? $state['items'] : array();
		$have  = array();
		foreach ( (array) wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'any' ) ) as $item ) {
			$have[ (int) $item->db_id ] = true;
		}

		if ( isset( $state['name'] ) && '' !== $state['name'] ) {
			wp_update_nav_menu_object( $menu_id, wp_slash( array( 'menu-name' => $state['name'] ) ) );
		}

		$map  = array();
		$keep = array();
		foreach ( $saved as $item ) {
			$args = array(
				'menu-item-type'        => $item['type'],
				'menu-item-object'      => $item['object'],
				'menu-item-object-id'   => $item['object_id'],
				'menu-item-title'       => $item['title'],
				'menu-item-url'         => $item['url'],
				'menu-item-target'      => $item['target'],
				'menu-item-attr-title'  => $item['attr_title'],
				'menu-item-description' => $item['description'],
				'menu-item-classes'     => $item['classes'],
				'menu-item-xfn'         => $item['xfn'],
				'menu-item-status'      => 'publish',
				'menu-item-position'    => $item['order'],
				'menu-item-parent-id'   => 0,
			);
			$existing = isset( $have[ $item['id'] ] ) ? $item['id'] : 0;
			$new_id   = wp_update_nav_menu_item( $menu_id, $existing, wp_slash( $args ) );
			if ( is_wp_error( $new_id ) ) {
				return $new_id;
			}
			$map[ $item['id'] ] = (int) $new_id;
			$keep[ (int) $new_id ] = true;
		}

		// Parents and order, now that every item has its (possibly new) ID.
		foreach ( $saved as $item ) {
			$id = $map[ $item['id'] ];
			update_post_meta( $id, '_menu_item_menu_item_parent', isset( $map[ $item['parent'] ] ) ? $map[ $item['parent'] ] : 0 );
			wp_update_post( array( 'ID' => $id, 'menu_order' => $item['order'] ) );
		}

		// Items that were added after the snapshot go away.
		foreach ( array_keys( $have ) as $id ) {
			if ( ! isset( $keep[ $id ] ) ) {
				wp_delete_post( $id, true );
			}
		}

		// Locations.
		$locations = (array) get_theme_mod( 'nav_menu_locations', array() );
		foreach ( $locations as $location => $assigned ) {
			if ( (int) $assigned === $menu_id ) {
				unset( $locations[ $location ] );
			}
		}
		foreach ( isset( $state['locations'] ) ? (array) $state['locations'] : array() as $location ) {
			$locations[ $location ] = $menu_id;
		}
		foreach ( isset( $state['owners'] ) ? (array) $state['owners'] : array() as $location => $owner ) {
			if ( $owner && wp_get_nav_menu_object( $owner ) ) {
				$locations[ $location ] = $owner;
			} else {
				unset( $locations[ $location ] );
			}
		}
		set_theme_mod( 'nav_menu_locations', $locations );

		wp_cache_delete( 'last_changed', 'posts' );

		return true;
	}
}
