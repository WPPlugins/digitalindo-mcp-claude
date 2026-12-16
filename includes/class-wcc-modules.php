<?php
/**
 * Modules: what the site owner lets Claude reach. First module: content types.
 *
 * Every content type has one level: "off", "read" or "write". Public types are on
 * (read and write) unless switched off; everything else is off until switched on.
 * The level is enforced here for every tool call, not only by the post tools, so
 * an item of a switched-off type cannot be reached by its ID either.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Content type access.
 */
class DMCP_Modules {

	const OPTION = 'dmcp_modules';

	/**
	 * Types that are never offered to Claude: WordPress internals, shop orders and
	 * coupons (customer data and money), and types whose content is run as code or
	 * holds another plugin's configuration.
	 *
	 * @var string[]
	 */
	const LOCKED = array(
		'revision',
		'nav_menu_item',
		'custom_css',
		'customize_changeset',
		'oembed_cache',
		'user_request',
		'wp_template',
		'wp_template_part',
		'wp_global_styles',
		'wp_navigation',
		'wp_font_family',
		'wp_font_face',
		'shop_order',
		'shop_order_refund',
		'shop_order_placehold',
		'shop_coupon',
		'payments', // WPLMS instructor payouts: money records.
		'scheduled-action',
		'elementor_snippet',
		'elementor_font',
		'elementor_icons',
		'elementor_component',
		'e_global_class',
		'e_default_style',
		'wpcode',
		'custom-css-js',
		'acf-field-group',
		'acf-field',
		'acf-post-type',
		'acf-taxonomy',
		'acf-ui-options-page',
	);

	/**
	 * Tools that work on products without naming one.
	 *
	 * @var string[]
	 */
	const PRODUCT_TOOLS = array( 'wc_create_product', 'wc_list_products', 'wc_bulk_update_products' );

	/**
	 * Other plugins that have one switch for all their content types, when active.
	 *
	 * @return array id => array( 'label', 'types' ).
	 */
	public static function integrations() {
		$list = array();

		if ( function_exists( 'bbp_get_forum_post_type' ) ) {
			$list['bbpress'] = array(
				'label' => __( 'Forums (bbPress)', 'digitalindo-mcp-claude' ),
				'types' => array( bbp_get_forum_post_type(), bbp_get_topic_post_type(), bbp_get_reply_post_type() ),
			);
		}
		if ( function_exists( 'bp_course_get_curriculum' ) ) {
			$list['wplms'] = array(
				'label' => __( 'Courses (WPLMS)', 'digitalindo-mcp-claude' ),
				'types' => array( 'course', 'unit', 'quiz', 'question', 'wplms-assignment' ),
			);
		}

		return $list;
	}

	/**
	 * The integration a content type belongs to.
	 *
	 * @param string $type Post type slug.
	 * @return string Integration id, or an empty string.
	 */
	public static function integration_of( $type ) {
		foreach ( self::integrations() as $id => $integration ) {
			if ( in_array( $type, $integration['types'], true ) ) {
				return $id;
			}
		}

		return '';
	}

	/**
	 * Level of an integration: off until the owner turns it on.
	 *
	 * @param string $id Integration id.
	 * @return string "off", "read" or "write".
	 */
	public static function integration_level( $id ) {
		$saved = get_option( self::OPTION, array() );
		$level = isset( $saved['integrations'][ $id ] ) ? $saved['integrations'][ $id ] : 'off';

		return in_array( $level, array( 'read', 'write' ), true ) ? $level : 'off';
	}

	/**
	 * Save the owner's integration choices.
	 *
	 * @param array $choices id => level.
	 */
	public static function save_integrations( array $choices ) {
		$saved  = get_option( self::OPTION, array() );
		$saved  = is_array( $saved ) ? $saved : array();
		$levels = isset( $saved['integrations'] ) && is_array( $saved['integrations'] ) ? $saved['integrations'] : array();

		foreach ( array_keys( self::integrations() ) as $id ) {
			if ( ! isset( $choices[ $id ] ) || ! in_array( $choices[ $id ], array( 'off', 'read', 'write' ), true ) ) {
				continue;
			}
			if ( 'off' === $choices[ $id ] ) {
				unset( $levels[ $id ] );
			} else {
				$levels[ $id ] = $choices[ $id ];
			}
		}

		$saved['integrations'] = $levels;
		update_option( self::OPTION, $saved, false );
	}

	/**
	 * Is this type never available?
	 *
	 * @param string $type Post type slug.
	 * @return bool
	 */
	public static function is_locked( $type ) {
		if ( in_array( $type, self::LOCKED, true ) ) {
			return true;
		}

		/**
		 * Lock more content types away from Claude. This can only add to the built-in list.
		 *
		 * @param string[] $types Extra post type slugs.
		 */
		return in_array( $type, (array) apply_filters( 'dmcp_locked_post_types', array() ), true );
	}

	/**
	 * The content types the owner can choose a level for: registered, visible in
	 * WordPress (public or with its own admin screen), and not locked. Media files
	 * have their own tools and are not listed.
	 *
	 * @return WP_Post_Type[] Keyed by slug.
	 */
	public static function configurable_types() {
		$types = array();

		foreach ( get_post_types( array(), 'objects' ) as $slug => $type ) {
			if ( 'attachment' === $slug || 'product_variation' === $slug || self::is_locked( $slug ) ) {
				continue;
			}
			if ( $type->public || $type->show_ui ) {
				$types[ $slug ] = $type;
			}
		}

		return $types;
	}

	/**
	 * Level a type has when the owner has not chosen one.
	 *
	 * @param string $type Post type slug.
	 * @return string "write" or "off".
	 */
	public static function default_level( $type ) {
		$object = get_post_type_object( $type );

		return ( $object && $object->public && ! self::is_locked( $type ) ) ? 'write' : 'off';
	}

	/**
	 * Levels the owner chose (only the ones that differ from the default are stored).
	 *
	 * @return array slug => level.
	 */
	public static function saved_levels() {
		$saved = get_option( self::OPTION, array() );

		return isset( $saved['post_types'] ) && is_array( $saved['post_types'] ) ? $saved['post_types'] : array();
	}

	/**
	 * Current level of a content type.
	 *
	 * @param string $type Post type slug.
	 * @return string "off", "read" or "write".
	 */
	public static function level( $type ) {
		if ( 'attachment' === $type ) {
			return 'write'; // Media has its own tools and tool switches.
		}
		if ( 'product_variation' === $type ) {
			return self::level( 'product' ); // A variation is part of its product.
		}
		if ( self::is_locked( $type ) ) {
			return 'off';
		}

		$object = get_post_type_object( $type );
		if ( ! $object || ( ! $object->public && ! $object->show_ui ) ) {
			return 'off';
		}

		$integration = self::integration_of( $type );
		if ( $integration ) {
			return self::integration_level( $integration );
		}

		$saved = self::saved_levels();
		if ( isset( $saved[ $type ] ) && in_array( $saved[ $type ], array( 'off', 'read', 'write' ), true ) ) {
			return $saved[ $type ];
		}

		return self::default_level( $type );
	}

	/**
	 * Content types with at least this access, for the post tools.
	 *
	 * @param string $need "read" or "write".
	 * @return string[]
	 */
	public static function types( $need ) {
		$allowed = 'write' === $need ? array( 'write' ) : array( 'read', 'write' );
		$types   = array();

		foreach ( array_keys( self::configurable_types() ) as $slug ) {
			if ( in_array( self::level( $slug ), $allowed, true ) ) {
				$types[] = $slug;
			}
		}

		return $types;
	}

	/**
	 * Save the owner's choices.
	 *
	 * @param array $choices slug => level, as sent by the form.
	 */
	public static function save( array $choices ) {
		$types  = self::configurable_types();
		$levels = self::saved_levels(); // Keeps choices for plugins that are inactive right now.

		foreach ( $choices as $slug => $level ) {
			$slug = sanitize_key( $slug );
			if ( ! isset( $types[ $slug ] ) || self::integration_of( $slug ) || ! in_array( $level, array( 'off', 'read', 'write' ), true ) ) {
				continue;
			}
			if ( self::default_level( $slug ) === $level ) {
				unset( $levels[ $slug ] );
			} else {
				$levels[ $slug ] = $level;
			}
		}

		$saved               = get_option( self::OPTION, array() );
		$saved               = is_array( $saved ) ? $saved : array();
		$saved['post_types'] = $levels;
		update_option( self::OPTION, $saved, false );
	}

	/**
	 * May this tool call go ahead, given the levels of the content types it touches?
	 *
	 * @param string $name Tool name.
	 * @param array  $args Normalised tool arguments.
	 * @return true|string True, or the reason it was refused.
	 */
	public static function check_tool( $name, array $args ) {
		$need = 'read' === DMCP_Activity::tool_class( $name ) ? 'read' : 'write';

		// Linking to a page from a menu only reads that page.
		if ( 'add_menu_item' === $name ) {
			$need = 'read';
		}

		$types = array();

		if ( 'create_post' === $name || 'list_posts' === $name ) {
			$types[] = isset( $args['post_type'] ) ? sanitize_key( $args['post_type'] ) : 'post';
		} elseif ( isset( $args['post_type'] ) && is_string( $args['post_type'] ) && '' !== $args['post_type'] ) {
			$types[] = sanitize_key( $args['post_type'] );
		}

		if ( in_array( $name, self::PRODUCT_TOOLS, true ) ) {
			$types[] = 'product';
		}
		if ( 0 === strpos( $name, 'bbp_' ) && function_exists( 'bbp_get_topic_post_type' ) ) {
			$types[] = bbp_get_topic_post_type(); // Forums, topics and replies share one switch.
		}
		if ( 0 === strpos( $name, 'wplms_' ) && function_exists( 'bp_course_get_curriculum' ) ) {
			$types[] = 'course'; // Courses, units, quizzes and questions share one switch.
		}

		$ids = array();
		foreach ( array( 'post_id', 'product_id', 'variation_id' ) as $key ) {
			if ( ! empty( $args[ $key ] ) && is_scalar( $args[ $key ] ) ) {
				$ids[] = absint( $args[ $key ] );
			}
		}
		if ( ! empty( $args['post_ids'] ) && is_array( $args['post_ids'] ) ) {
			$ids = array_merge( $ids, array_map( 'absint', array_filter( $args['post_ids'], 'is_scalar' ) ) );
		}
		if ( 'elementor_analyze_style' === $name && ! empty( $args['url'] ) && is_string( $args['url'] ) ) {
			$ids[] = url_to_postid( trim( $args['url'] ) );
		}
		if ( 'undo_activity' === $name && ! empty( $args['activity_id'] ) ) {
			$entry = DMCP_Activity::get_entry( absint( $args['activity_id'] ) );
			if ( $entry && 'post' === $entry->object_type ) {
				$ids[] = (int) $entry->object_id;
			}
		}

		foreach ( array_filter( $ids ) as $id ) {
			$type = get_post_type( $id );
			if ( $type ) {
				$types[] = $type; // A missing item is left for the tool to report.
			}
		}

		foreach ( array_unique( $types ) as $type ) {
			if ( 'product_variation' !== $type && ! post_type_exists( $type ) ) {
				continue; // The tool says it does not exist.
			}

			$level = self::level( $type );
			if ( 'write' === $level || ( 'read' === $level && 'read' === $need ) ) {
				continue;
			}

			if ( self::is_locked( $type ) ) {
				/* translators: %s: post type slug */
				return sprintf( __( 'Claude cannot work with "%s" content: it is internal to WordPress or a plugin.', 'digitalindo-mcp-claude' ), $type );
			}

			$integration = self::integration_of( $type );
			if ( $integration ) {
				$label = self::integrations()[ $integration ]['label'];
				if ( 'read' === $level ) {
					/* translators: %s: integration name */
					return sprintf( __( '%s content is read only for Claude on this site. The site owner can change this under Settings → Claude Modules.', 'digitalindo-mcp-claude' ), $label );
				}

				/* translators: %s: integration name */
				return sprintf( __( '%s content is turned off for Claude on this site. The site owner can turn it on under Settings → Claude Modules.', 'digitalindo-mcp-claude' ), $label );
			}

			if ( 'read' === $level ) {
				/* translators: %s: post type slug */
				return sprintf( __( '"%s" content is read only for Claude on this site. The site owner can change this under Settings → Claude Modules.', 'digitalindo-mcp-claude' ), $type );
			}

			/* translators: %s: post type slug */
			return sprintf( __( '"%s" content is turned off for Claude on this site. The site owner can turn it on under Settings → Claude Modules.', 'digitalindo-mcp-claude' ), $type );
		}

		// A generic "new post" would leave out what ties forum content together.
		if ( 'create_post' === $name && 'bbpress' === self::integration_of( $types[0] ) ) {
			return __( 'Forum content cannot be made with create_post: it would be missing its forum links and counts. Use bbp_create_forum, bbp_create_topic or bbp_create_reply (Agency plan), or bbPress itself.', 'digitalindo-mcp-claude' );
		}

		return true;
	}

	/**
	 * Custom fields that hold people's records rather than content. WPLMS stores
	 * each student's status, time and marks on courses, units, quizzes and
	 * assignments under a key that is the student's user ID (instructor payouts
	 * under "payout_ID" and "currency_ID").
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @return bool
	 */
	public static function is_personal_meta( $post_id, $key ) {
		// "payout_12" and "currency_12" are the same idea for an instructor's commission.
		return 1 === preg_match( '/^(?:(?:payout|currency)_)?\d+$/', (string) $key ) && 'wplms' === self::integration_of( (string) get_post_type( $post_id ) );
	}
}
