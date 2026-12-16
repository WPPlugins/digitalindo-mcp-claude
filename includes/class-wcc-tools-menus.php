<?php
/**
 * Navigation menu tools for MCP (free for every plan).
 *
 * Tools: list_menus, create_menu, add_menu_item, update_menu_item, delete_menu_item, assign_menu_location
 *
 * Classic menus (Appearance → Menus; what Elementor's Nav Menu widget and most themes use). Block themes keep
 * their navigation in the Site Editor; those are not touched.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets Claude read and change classic navigation menus.
 */
class DMCP_Tools_Menus {

	const MAX_ITEMS = 300;

	/**
	 * @return array tool name => callable.
	 */
	public function get_tools() {
		return array(
			'list_menus'           => array( $this, 'list_menus' ),
			'create_menu'          => array( $this, 'create_menu' ),
			'add_menu_item'        => array( $this, 'add_menu_item' ),
			'update_menu_item'     => array( $this, 'update_menu_item' ),
			'delete_menu_item'     => array( $this, 'delete_menu_item' ),
			'assign_menu_location' => array( $this, 'assign_menu_location' ),
		);
	}

	/**
	 * @return array MCP tool definitions.
	 */
	public function get_tool_definitions() {
		$placement = array(
			'parent_id' => array( 'type' => 'integer', 'description' => 'Item ID (from list_menus) to nest this under. 0 or omitted = top level.' ),
			'position'  => array( 'type' => 'integer', 'description' => 'Place among its siblings, 1 = first. Omitted = last when adding, unchanged when updating.' ),
			'target'    => array( 'type' => 'string', 'enum' => array( '', '_blank' ), 'description' => '"_blank" opens in a new tab.' ),
			'css_classes' => array( 'type' => 'string', 'description' => 'Extra CSS classes, space separated (e.g. a button style).' ),
		);

		return array(
			array(
				'name'        => 'list_menus',
				'description' => 'List the classic navigation menus (Appearance → Menus): ID, name, how many items, and which theme locations show it. With menu_id, also returns that menu\'s items as a tree (item ID, label, what it links to, parent, position). Also lists the theme\'s menu locations and which have no menu. If the active theme is a block theme, says so: its navigation lives in the Site Editor and is not managed here.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'menu_id' => array( 'type' => 'integer', 'description' => 'Show this menu\'s items.' ),
					),
				),
			),
			array(
				'name'        => 'create_menu',
				'description' => 'Create an empty navigation menu, optionally showing it at a theme location straight away (a location that already has a menu is replaced: check list_menus first). Logged and undoable.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'name'     => array( 'type' => 'string', 'description' => 'Menu name.' ),
						'location' => array( 'type' => 'string', 'description' => 'Optional theme location slug from list_menus.' ),
					),
					'required'   => array( 'name' ),
				),
			),
			array(
				'name'        => 'add_menu_item',
				'description' => 'Add an item to a menu: a page/post/product ("post" + post_id), a category/tag/other term ("term" + term_id + taxonomy), or any link ("custom" + url + title). The label defaults to the page\'s own title. Warns when the target is not published (visitors would not see it). Logged and undoable.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array_merge(
						array(
							'menu_id'  => array( 'type' => 'integer', 'description' => 'Menu ID from list_menus.' ),
							'type'     => array( 'type' => 'string', 'enum' => array( 'post', 'term', 'custom' ), 'description' => 'What the item links to.' ),
							'post_id'  => array( 'type' => 'integer', 'description' => 'For type "post": the page, post or product.' ),
							'term_id'  => array( 'type' => 'integer', 'description' => 'For type "term": the term.' ),
							'taxonomy' => array( 'type' => 'string', 'description' => 'For type "term": its taxonomy, e.g. "category", "product_cat".' ),
							'url'      => array( 'type' => 'string', 'description' => 'For type "custom": the address (https://…, /path, mailto:, tel:, or #anchor).' ),
							'title'    => array( 'type' => 'string', 'description' => 'Label shown in the menu (required for custom links).' ),
						),
						$placement
					),
					'required'   => array( 'menu_id', 'type' ),
				),
			),
			array(
				'name'        => 'update_menu_item',
				'description' => 'Change a menu item: its label, link (custom links only), parent, position among its siblings, new-tab setting or CSS classes. Send only what changes. Moving an item moves its children with it. Logged and undoable.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array_merge(
						array(
							'item_id' => array( 'type' => 'integer', 'description' => 'Item ID from list_menus.' ),
							'title'   => array( 'type' => 'string', 'description' => 'New label.' ),
							'url'     => array( 'type' => 'string', 'description' => 'New address (custom links only).' ),
						),
						$placement
					),
					'required'   => array( 'item_id' ),
				),
			),
			array(
				'name'        => 'delete_menu_item',
				'description' => 'Remove an item from its menu (the page it linked to is not touched). Its child items move up one level. Logged and undoable.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'item_id' => array( 'type' => 'integer', 'description' => 'Item ID from list_menus.' ),
					),
					'required'   => array( 'item_id' ),
				),
			),
			array(
				'name'        => 'assign_menu_location',
				'description' => 'Show a menu at a theme location (header, footer, …), replacing whatever menu was there; menu_id 0 empties the location. This changes the navigation visitors see on every page: confirm with the site owner. Logged and undoable.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'menu_id'  => array( 'type' => 'integer', 'description' => 'Menu ID, or 0 to show no menu there.' ),
						'location' => array( 'type' => 'string', 'description' => 'Theme location slug from list_menus.' ),
					),
					'required'   => array( 'menu_id', 'location' ),
				),
			),
		);
	}

	// ------------------------------------------------------------------
	// Helpers
	// ------------------------------------------------------------------

	/**
	 * @param array $data Data.
	 * @return array MCP result.
	 */
	private function json( array $data ) {
		return DMCP_MCP_Server::tool_success( wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * Items of a menu in display order, as plain arrays.
	 *
	 * @param int $menu_id Menu ID.
	 * @return array
	 */
	private function items( $menu_id ) {
		$state = DMCP_Site_State::capture( 'menu', $menu_id );

		return $state ? $state['items'] : array();
	}

	/**
	 * Menu an item belongs to.
	 *
	 * @param int $item_id Item ID.
	 * @return int 0 when it is not a menu item.
	 */
	public static function menu_of_item( $item_id ) {
		if ( ! $item_id || 'nav_menu_item' !== get_post_type( $item_id ) ) {
			return 0;
		}
		$ids = wp_get_object_terms( $item_id, 'nav_menu', array( 'fields' => 'ids' ) );

		return ( ! is_wp_error( $ids ) && $ids ) ? (int) $ids[0] : 0;
	}

	/**
	 * Display label of an item (its own title, else the title of what it links to).
	 *
	 * @param array $item Item from capture.
	 * @return string
	 */
	private function label( array $item ) {
		if ( '' !== $item['title'] ) {
			return $item['title'];
		}
		if ( 'post_type' === $item['type'] ) {
			return wp_strip_all_tags( get_the_title( $item['object_id'] ) );
		}
		if ( 'taxonomy' === $item['type'] ) {
			$term = get_term( $item['object_id'], $item['object'] );

			return $term && ! is_wp_error( $term ) ? $term->name : '';
		}

		return $item['url'];
	}

	/**
	 * Where an item points.
	 *
	 * @param array $item Item.
	 * @return string
	 */
	private function target_of( array $item ) {
		if ( 'post_type' === $item['type'] ) {
			return (string) get_permalink( $item['object_id'] );
		}
		if ( 'taxonomy' === $item['type'] ) {
			$link = get_term_link( (int) $item['object_id'], $item['object'] );

			return is_wp_error( $link ) ? '' : (string) $link;
		}

		return $item['url'];
	}

	/**
	 * Nest a flat list by parent.
	 *
	 * @param array $items  Items.
	 * @param int   $parent Parent ID.
	 * @return array
	 */
	private function tree( array $items, $parent = 0 ) {
		$out = array();
		foreach ( $items as $item ) {
			if ( (int) $item['parent'] !== (int) $parent ) {
				continue;
			}
			$node = array(
				'item_id'   => $item['id'],
				'label'     => $this->label( $item ),
				'links_to'  => $this->target_of( $item ),
				'kind'      => 'custom' === $item['type'] ? 'custom link' : ( 'post_type' === $item['type'] ? $item['object'] . ' #' . $item['object_id'] : 'term ' . $item['object'] . ' #' . $item['object_id'] ),
				'new_tab'   => '_blank' === $item['target'],
				'children'  => $this->tree( $items, $item['id'] ),
			);
			if ( '' !== $item['classes'] ) {
				$node['css_classes'] = $item['classes'];
			}
			if ( ! $node['children'] ) {
				unset( $node['children'] );
			}
			$out[] = $node;
		}

		return $out;
	}

	/**
	 * Put an item at a place in the menu and renumber everything.
	 *
	 * @param int      $menu_id  Menu ID.
	 * @param int      $item_id  Item to place.
	 * @param int      $parent   New parent (0 = top).
	 * @param int|null $position 1-based position among the siblings (null = last).
	 */
	private function place( $menu_id, $item_id, $parent, $position ) {
		$items    = $this->items( $menu_id );
		$siblings = array();
		$by_id    = array();
		foreach ( $items as $item ) {
			$by_id[ $item['id'] ] = $item;
		}
		$by_id[ $item_id ]['parent'] = $parent;

		foreach ( $items as $item ) {
			$p = $item['id'] === $item_id ? $parent : $item['parent'];
			if ( $item['id'] !== $item_id ) {
				$siblings[ $p ][] = $item['id'];
			}
		}
		$list = isset( $siblings[ $parent ] ) ? $siblings[ $parent ] : array();
		$at   = null === $position ? count( $list ) : max( 0, min( count( $list ), (int) $position - 1 ) );
		array_splice( $list, $at, 0, array( $item_id ) );
		$siblings[ $parent ] = $list;

		$order = 0;
		$walk  = function ( $pid ) use ( &$walk, &$order, $siblings, $by_id ) {
			foreach ( isset( $siblings[ $pid ] ) ? $siblings[ $pid ] : array() as $id ) {
				++$order;
				update_post_meta( $id, '_menu_item_menu_item_parent', $pid );
				wp_update_post( array( 'ID' => $id, 'menu_order' => $order ) );
				$walk( $id );
			}
		};
		$walk( 0 );
	}

	/**
	 * Is $maybe_child $item itself or somewhere below it?
	 *
	 * @param array $items    Items.
	 * @param int   $item_id  Ancestor.
	 * @param int   $other_id Candidate.
	 * @return bool
	 */
	private function is_inside( array $items, $item_id, $other_id ) {
		$parent_of = array();
		foreach ( $items as $item ) {
			$parent_of[ $item['id'] ] = $item['parent'];
		}
		$guard = 0;
		while ( $other_id && $guard++ < 100 ) {
			if ( (int) $other_id === (int) $item_id ) {
				return true;
			}
			$other_id = isset( $parent_of[ $other_id ] ) ? $parent_of[ $other_id ] : 0;
		}

		return false;
	}

	/**
	 * Clean and check a link target for a custom item.
	 *
	 * @param string $url Address.
	 * @return string|WP_Error
	 */
	private function clean_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return new WP_Error( 'dmcp_menu_url', __( 'url is required for a custom link.', 'digitalindo-mcp-claude' ) );
		}
		$clean = esc_url_raw( $url, array( 'http', 'https', 'mailto', 'tel' ) );
		if ( '' === $clean && ( '#' === $url[0] || '/' === $url[0] ) ) {
			$clean = $url;
		}
		if ( '' === $clean ) {
			return new WP_Error( 'dmcp_menu_url', __( 'That address is not allowed. Use https://…, /path, mailto:, tel: or #anchor.', 'digitalindo-mcp-claude' ) );
		}

		return '/' === $clean[0] && 0 !== strpos( $clean, '//' ) ? home_url( $clean ) : $clean;
	}

	/**
	 * @param int $menu_id Menu ID.
	 * @return WP_Term|WP_Error
	 */
	private function menu_or_error( $menu_id ) {
		$menu = $menu_id ? wp_get_nav_menu_object( (int) $menu_id ) : false;

		return $menu ? $menu : new WP_Error( 'dmcp_menu_none', __( 'No menu with that ID (see list_menus).', 'digitalindo-mcp-claude' ) );
	}

	// ------------------------------------------------------------------
	// Tools
	// ------------------------------------------------------------------

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function list_menus( $args ) {
		$locations_registered = get_registered_nav_menus();
		$assigned             = (array) get_nav_menu_locations();

		$menus = array();
		foreach ( wp_get_nav_menus() as $menu ) {
			$menus[] = array(
				'menu_id'   => (int) $menu->term_id,
				'name'      => $menu->name,
				'items'     => (int) $menu->count,
				'locations' => DMCP_Site_State::menu_locations( $menu->term_id ),
			);
		}

		$locations = array();
		foreach ( $locations_registered as $slug => $label ) {
			$locations[] = array(
				'location' => $slug,
				'label'    => $label,
				'menu_id'  => isset( $assigned[ $slug ] ) && wp_get_nav_menu_object( $assigned[ $slug ] ) ? (int) $assigned[ $slug ] : 0,
			);
		}

		$out = array(
			'menus'     => $menus,
			'locations' => $locations,
		);

		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			$out['note'] = 'The active theme is a block theme: its header/footer navigation lives in the Site Editor (Navigation blocks) and is not managed by these tools. Classic menus below still work where a menu widget or block uses them (for example Elementor\'s Nav Menu widget).';
		}
		if ( ! $locations ) {
			$out['locations_note'] = 'This theme registers no menu locations. A menu is shown through a widget (e.g. Elementor Nav Menu) that picks it by name.';
		}

		$menu_id = isset( $args['menu_id'] ) ? absint( $args['menu_id'] ) : 0;
		if ( $menu_id ) {
			$menu = $this->menu_or_error( $menu_id );
			if ( is_wp_error( $menu ) ) {
				return DMCP_MCP_Server::tool_error( $menu->get_error_message() );
			}
			$out['menu'] = array(
				'menu_id'   => $menu_id,
				'name'      => $menu->name,
				'locations' => DMCP_Site_State::menu_locations( $menu_id ),
				'items'     => $this->tree( $this->items( $menu_id ) ),
			);
		}

		return $this->json( $out );
	}

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function create_menu( $args ) {
		$name = isset( $args['name'] ) && is_string( $args['name'] ) ? trim( wp_strip_all_tags( $args['name'] ) ) : '';
		if ( '' === $name ) {
			return DMCP_MCP_Server::tool_error( __( 'name is required.', 'digitalindo-mcp-claude' ) );
		}
		$location = isset( $args['location'] ) && is_string( $args['location'] ) ? sanitize_key( $args['location'] ) : '';
		if ( '' !== $location && ! isset( get_registered_nav_menus()[ $location ] ) ) {
			return DMCP_MCP_Server::tool_error( sprintf( /* translators: %s: slug */ __( 'This theme has no menu location "%s" (see list_menus).', 'digitalindo-mcp-claude' ), $location ) );
		}
		if ( wp_get_nav_menu_object( $name ) ) {
			return DMCP_MCP_Server::tool_error( __( 'A menu with that name already exists.', 'digitalindo-mcp-claude' ) );
		}

		$id = wp_create_nav_menu( wp_slash( $name ) );
		if ( is_wp_error( $id ) ) {
			return DMCP_MCP_Server::tool_error( $id->get_error_message() );
		}
		if ( '' !== $location ) {
			$locations              = (array) get_theme_mod( 'nav_menu_locations', array() );
			$locations[ $location ] = $id;
			set_theme_mod( 'nav_menu_locations', $locations );
		}

		return DMCP_MCP_Server::tool_success( sprintf( 'Menu "%s" created. ID: %d%s', $name, $id, '' !== $location ? ' (shown at ' . $location . ')' : '' ) );
	}

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function add_menu_item( $args ) {
		$menu_id = isset( $args['menu_id'] ) ? absint( $args['menu_id'] ) : 0;
		$menu    = $this->menu_or_error( $menu_id );
		if ( is_wp_error( $menu ) ) {
			return DMCP_MCP_Server::tool_error( $menu->get_error_message() );
		}
		$items = $this->items( $menu_id );
		if ( count( $items ) >= self::MAX_ITEMS ) {
			return DMCP_MCP_Server::tool_error( sprintf( /* translators: %d: limit */ __( 'A menu can hold %d items here at most.', 'digitalindo-mcp-claude' ), self::MAX_ITEMS ) );
		}

		$type   = isset( $args['type'] ) ? (string) $args['type'] : '';
		$title  = isset( $args['title'] ) && is_string( $args['title'] ) ? trim( wp_strip_all_tags( $args['title'] ) ) : '';
		$notes  = array();
		$item   = array(
			'menu-item-status'   => 'publish',
			'menu-item-position' => 0,
		);

		if ( 'post' === $type ) {
			$post_id = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : 0;
			$post    = $post_id ? get_post( $post_id ) : null;
			if ( ! $post || in_array( $post->post_type, array( 'nav_menu_item', 'revision', 'attachment' ), true ) ) {
				return DMCP_MCP_Server::tool_error( __( 'post_id does not point to a page, post or product.', 'digitalindo-mcp-claude' ) );
			}
			$item['menu-item-type']      = 'post_type';
			$item['menu-item-object']    = $post->post_type;
			$item['menu-item-object-id'] = $post->ID;
			if ( 'publish' !== $post->post_status ) {
				$notes[] = sprintf( /* translators: %s: status */ __( 'Note: that page is "%s", so visitors will not see this item until it is published.', 'digitalindo-mcp-claude' ), $post->post_status );
			}
		} elseif ( 'term' === $type ) {
			$taxonomy = isset( $args['taxonomy'] ) && is_string( $args['taxonomy'] ) ? sanitize_key( $args['taxonomy'] ) : '';
			$term_id  = isset( $args['term_id'] ) ? absint( $args['term_id'] ) : 0;
			$term     = ( $taxonomy && $term_id && taxonomy_exists( $taxonomy ) ) ? get_term( $term_id, $taxonomy ) : null;
			if ( ! $term || is_wp_error( $term ) ) {
				return DMCP_MCP_Server::tool_error( __( 'term_id and taxonomy do not point to an existing term.', 'digitalindo-mcp-claude' ) );
			}
			$item['menu-item-type']      = 'taxonomy';
			$item['menu-item-object']    = $taxonomy;
			$item['menu-item-object-id'] = $term->term_id;
		} elseif ( 'custom' === $type ) {
			$url = $this->clean_url( isset( $args['url'] ) ? $args['url'] : '' );
			if ( is_wp_error( $url ) ) {
				return DMCP_MCP_Server::tool_error( $url->get_error_message() );
			}
			if ( '' === $title ) {
				return DMCP_MCP_Server::tool_error( __( 'title is required for a custom link.', 'digitalindo-mcp-claude' ) );
			}
			$item['menu-item-type'] = 'custom';
			$item['menu-item-url']  = $url;
		} else {
			return DMCP_MCP_Server::tool_error( __( 'type must be "post", "term" or "custom".', 'digitalindo-mcp-claude' ) );
		}

		$parent = isset( $args['parent_id'] ) ? absint( $args['parent_id'] ) : 0;
		if ( $parent && ! array_filter( $items, function ( $i ) use ( $parent ) {
			return $i['id'] === $parent;
		} ) ) {
			return DMCP_MCP_Server::tool_error( __( 'parent_id is not an item of this menu.', 'digitalindo-mcp-claude' ) );
		}

		$item['menu-item-title']   = $title;
		$item['menu-item-target']  = ( isset( $args['target'] ) && '_blank' === $args['target'] ) ? '_blank' : '';
		$item['menu-item-classes'] = isset( $args['css_classes'] ) && is_string( $args['css_classes'] ) ? implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', trim( $args['css_classes'] ) ) ) ) : '';

		$id = wp_update_nav_menu_item( $menu_id, 0, wp_slash( $item ) );
		if ( is_wp_error( $id ) ) {
			return DMCP_MCP_Server::tool_error( $id->get_error_message() );
		}
		$position = isset( $args['position'] ) ? max( 1, (int) $args['position'] ) : null;
		$this->place( $menu_id, (int) $id, $parent, $position );

		$text = sprintf( 'Item added to menu "%s". Item ID: %d', $menu->name, $id );
		if ( $notes ) {
			$text .= "\n" . implode( "\n", $notes );
		}

		return DMCP_MCP_Server::tool_success( $text );
	}

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function update_menu_item( $args ) {
		$item_id = isset( $args['item_id'] ) ? absint( $args['item_id'] ) : 0;
		$menu_id = self::menu_of_item( $item_id );
		if ( ! $menu_id ) {
			return DMCP_MCP_Server::tool_error( __( 'No menu item with that ID (see list_menus).', 'digitalindo-mcp-claude' ) );
		}
		$items = $this->items( $menu_id );
		$cur   = null;
		foreach ( $items as $i ) {
			if ( $i['id'] === $item_id ) {
				$cur = $i;
			}
		}

		$parent = $cur['parent'];
		if ( array_key_exists( 'parent_id', $args ) ) {
			$parent = absint( $args['parent_id'] );
			if ( $parent && ! array_filter( $items, function ( $i ) use ( $parent ) {
				return $i['id'] === $parent;
			} ) ) {
				return DMCP_MCP_Server::tool_error( __( 'parent_id is not an item of this menu.', 'digitalindo-mcp-claude' ) );
			}
			if ( $parent && $this->is_inside( $items, $item_id, $parent ) ) {
				return DMCP_MCP_Server::tool_error( __( 'An item cannot be placed under itself or under one of its own children.', 'digitalindo-mcp-claude' ) );
			}
		}

		$set = array(
			'menu-item-type'        => $cur['type'],
			'menu-item-object'      => $cur['object'],
			'menu-item-object-id'   => $cur['object_id'],
			'menu-item-title'       => $cur['title'],
			'menu-item-url'         => $cur['url'],
			'menu-item-target'      => $cur['target'],
			'menu-item-attr-title'  => $cur['attr_title'],
			'menu-item-description' => $cur['description'],
			'menu-item-classes'     => $cur['classes'],
			'menu-item-xfn'         => $cur['xfn'],
			'menu-item-status'      => $cur['status'],
			'menu-item-position'    => $cur['order'],
			'menu-item-parent-id'   => $parent,
		);
		if ( isset( $args['title'] ) && is_string( $args['title'] ) ) {
			$set['menu-item-title'] = trim( wp_strip_all_tags( $args['title'] ) );
		}
		if ( isset( $args['url'] ) ) {
			if ( 'custom' !== $cur['type'] ) {
				return DMCP_MCP_Server::tool_error( __( 'Only custom links have their own address: this item points at a page or term. Delete it and add a custom link instead.', 'digitalindo-mcp-claude' ) );
			}
			$url = $this->clean_url( $args['url'] );
			if ( is_wp_error( $url ) ) {
				return DMCP_MCP_Server::tool_error( $url->get_error_message() );
			}
			$set['menu-item-url'] = $url;
		}
		if ( isset( $args['target'] ) ) {
			$set['menu-item-target'] = '_blank' === $args['target'] ? '_blank' : '';
		}
		if ( isset( $args['css_classes'] ) && is_string( $args['css_classes'] ) ) {
			$set['menu-item-classes'] = implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', trim( $args['css_classes'] ) ) ) ) );
		}

		$done = wp_update_nav_menu_item( $menu_id, $item_id, wp_slash( $set ) );
		if ( is_wp_error( $done ) ) {
			return DMCP_MCP_Server::tool_error( $done->get_error_message() );
		}

		if ( array_key_exists( 'parent_id', $args ) || isset( $args['position'] ) ) {
			$position = isset( $args['position'] ) ? max( 1, (int) $args['position'] ) : null;
			if ( null === $position && (int) $parent === (int) $cur['parent'] ) {
				$position = 0; // Unchanged place.
			}
			if ( 0 !== $position ) {
				$this->place( $menu_id, $item_id, $parent, $position );
			}
		}

		return DMCP_MCP_Server::tool_success( sprintf( 'Menu item %d updated.', $item_id ) );
	}

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function delete_menu_item( $args ) {
		$item_id = isset( $args['item_id'] ) ? absint( $args['item_id'] ) : 0;
		$menu_id = self::menu_of_item( $item_id );
		if ( ! $menu_id ) {
			return DMCP_MCP_Server::tool_error( __( 'No menu item with that ID (see list_menus).', 'digitalindo-mcp-claude' ) );
		}
		// WordPress does not move the children of a deleted item: do it here, or they would point at nothing and drop out of the menu.
		$parent = (int) get_post_meta( $item_id, '_menu_item_menu_item_parent', true );
		foreach ( $this->items( $menu_id ) as $other ) {
			if ( (int) $other['parent'] === $item_id ) {
				update_post_meta( $other['id'], '_menu_item_menu_item_parent', $parent );
			}
		}
		if ( ! wp_delete_post( $item_id, true ) ) {
			return DMCP_MCP_Server::tool_error( __( 'WordPress could not remove the item.', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success( sprintf( 'Menu item %d removed from its menu. Its children moved up one level.', $item_id ) );
	}

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function assign_menu_location( $args ) {
		$location = isset( $args['location'] ) && is_string( $args['location'] ) ? sanitize_key( $args['location'] ) : '';
		if ( '' === $location || ! isset( get_registered_nav_menus()[ $location ] ) ) {
			return DMCP_MCP_Server::tool_error( sprintf( /* translators: %s: slug */ __( 'This theme has no menu location "%s" (see list_menus).', 'digitalindo-mcp-claude' ), $location ) );
		}
		$menu_id = isset( $args['menu_id'] ) ? absint( $args['menu_id'] ) : 0;
		if ( $menu_id ) {
			$menu = $this->menu_or_error( $menu_id );
			if ( is_wp_error( $menu ) ) {
				return DMCP_MCP_Server::tool_error( $menu->get_error_message() );
			}
		}

		$locations = (array) get_theme_mod( 'nav_menu_locations', array() );
		if ( $menu_id ) {
			$locations[ $location ] = $menu_id;
		} else {
			unset( $locations[ $location ] );
		}
		set_theme_mod( 'nav_menu_locations', $locations );

		return DMCP_MCP_Server::tool_success( $menu_id ? sprintf( 'Menu "%s" now shows at "%s".', $menu->name, $location ) : sprintf( 'Location "%s" now shows no menu.', $location ) );
	}
}
