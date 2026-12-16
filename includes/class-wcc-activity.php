<?php
/**
 * Activity log + undo.
 *
 * Every change Claude makes through this plugin is written to a small log
 * table. For changes to a post, page, product or the Elementor Site Kit, the
 * state of the affected parts is saved just BEFORE the change, so the change
 * can be undone later with the `undo_activity` tool (or the button on the
 * Activity admin page). Undo is itself logged, so it can be undone too.
 *
 * Why not WordPress revisions: they only keep title, content and excerpt.
 * Claude also changes Elementor data, SEO fields, categories/tags, custom
 * fields and the featured image, none of which revisions cover.
 *
 * What is stored: the tool name, who called it, the target, a one-line result
 * and (for undoable changes) the previous values of the changed parts. Tool
 * arguments, API keys and read-only calls are never stored. Entries are
 * deleted after the retention period (default 30 days).
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Activity log, snapshots and undo.
 */
class DMCP_Activity {

	const DB_VERSION = '1';
	const CRON_HOOK  = 'dmcp_activity_prune';

	/**
	 * Tools that only read. They are not logged.
	 *
	 * @var string[]
	 */
	const READ_ONLY = array(
		'get_post', 'list_posts', 'get_post_seo', 'get_term_seo', 'get_seo_templates', 'list_categories', 'list_tags',
		'list_taxonomies', 'list_post_types', 'list_terms', 'get_term', 'get_post_outline', 'list_media', 'get_media', 'search_stock_photos',
		'wc_get_product', 'wc_list_products', 'wc_list_product_categories', 'wc_list_product_tags', 'wc_list_product_variations',
		'wc_list_attributes', 'get_custom_field', 'list_custom_fields', 'get_term_custom_field', 'list_term_custom_fields',
		'elementor_get_page_structure', 'elementor_get_element_details', 'elementor_list_widget_types',
		'elementor_get_widget_schema', 'elementor_list_global_styles', 'elementor_extract_design_patterns',
		'list_activity', 'seo_audit', 'get_design_guide', 'elementor_list_recipes', 'elementor_search_icons', 'elementor_analyze_style',
		'list_menus', 'list_redirects', 'test_redirect',
		'elementor_list_global_classes', 'elementor_list_variables',
		'bbp_list_forums', 'bbp_list_topics', 'bbp_get_topic',
		'wplms_list_courses', 'wplms_get_course', 'wplms_get_quiz',
	);

	/**
	 * Write tools that are logged but cannot be undone (no snapshot is taken).
	 * tool => array( object type, argument holding the object ID ).
	 *
	 * @var array
	 */
	const LOG_ONLY = array(
		'create_category'            => array( 'term', '' ),
		'create_tag'                 => array( 'term', '' ),
		'create_term'                => array( 'term', '' ),
		'update_term'                => array( 'term', 'term_id' ),
		'delete_term'                => array( 'term', 'term_id' ),
		'set_yoast_seo_term'         => array( 'term', 'term_id' ),
		'set_rankmath_seo_term'      => array( 'term', 'term_id' ),
		'set_term_custom_field'      => array( 'term', 'term_id' ),
		'delete_term_custom_field'   => array( 'term', 'term_id' ),
		'set_seo_templates'          => array( 'site', '' ),
		'upload_media'               => array( 'post', '' ),
		'delete_media'               => array( 'post', 'attachment_id' ),
		'import_stock_photo'         => array( 'post', '' ),
		'wc_update_product'          => array( 'post', 'product_id' ),
		'wc_update_stock'            => array( 'post', 'product_id' ),
		'wc_create_product_variation' => array( 'post', 'product_id' ),
		'wc_update_product_variation' => array( 'post', 'variation_id' ),
		'wc_delete_product_variation' => array( 'post', 'variation_id' ),
		'wc_set_product_attributes'  => array( 'post', 'product_id' ),
		'wc_bulk_update_products'    => array( 'site', '' ),
		'wc_create_product_category' => array( 'term', '' ),
		'wc_update_product_category' => array( 'term', 'term_id' ),
		'wc_delete_product_category' => array( 'term', 'term_id' ),
		'wc_create_product_tag'      => array( 'term', '' ),
		'wc_create_attribute'        => array( 'site', '' ),
		'wc_update_attribute'        => array( 'site', 'attribute_id' ),
		'wc_delete_attribute'        => array( 'site', 'attribute_id' ),
		'set_design_guide'           => array( 'site', '' ),
		'bbp_moderate'               => array( 'post', 'id' ),
	);

	/**
	 * Elementor post meta that holds a page's design.
	 *
	 * @var string[]
	 */
	const ELEMENTOR_KEYS = array( '_elementor_data', '_elementor_page_settings', '_elementor_edit_mode', '_elementor_template_type', '_elementor_version' );

	/**
	 * Singleton.
	 *
	 * @var DMCP_Activity
	 */
	private static $instance = null;

	/**
	 * @return DMCP_Activity
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	// ------------------------------------------------------------------
	// Setup, settings, retention
	// ------------------------------------------------------------------

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;

		return $wpdb->prefix . 'dmcp_activity';
	}

	/**
	 * Create / upgrade the table (cheap option check on every load).
	 */
	public static function maybe_install() {
		if ( get_option( 'dmcp_activity_db' ) !== self::DB_VERSION ) {
			global $wpdb;
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';

			$table   = self::table();
			$charset = $wpdb->get_charset_collate();

			dbDelta(
				"CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  created_gmt datetime NOT NULL,
  tool varchar(64) NOT NULL DEFAULT '',
  actor varchar(100) NOT NULL DEFAULT '',
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  object_type varchar(20) NOT NULL DEFAULT '',
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  object_label varchar(255) NOT NULL DEFAULT '',
  status varchar(10) NOT NULL DEFAULT 'ok',
  summary text NOT NULL,
  undoable tinyint(1) NOT NULL DEFAULT 0,
  undone_by bigint(20) unsigned NOT NULL DEFAULT 0,
  undo_of bigint(20) unsigned NOT NULL DEFAULT 0,
  before_data longtext NULL,
  after_hash char(32) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY object_idx (object_type,object_id),
  KEY created_idx (created_gmt)
) {$charset};"
			);

			update_option( 'dmcp_activity_db', self::DB_VERSION );
		}

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Days entries are kept. 0 turns the log (and undo) off.
	 *
	 * @return int
	 */
	public static function retention_days() {
		$days = (int) get_option( 'dmcp_activity_days', 30 );

		/**
		 * Filter the number of days activity is kept (0 = log off).
		 *
		 * @param int $days Days.
		 */
		return max( 0, (int) apply_filters( 'dmcp_activity_retention_days', $days ) );
	}

	/**
	 * Whether logging is on.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return self::retention_days() > 0;
	}

	/**
	 * Delete expired entries and trim old snapshots.
	 */
	public static function prune() {
		global $wpdb;

		$days = self::retention_days();
		$tbl = esc_sql( self::table() );

		if ( $days <= 0 ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
			$wpdb->query( "DELETE FROM {$tbl}" );
			return;
		}

		$cutoff = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$tbl} WHERE created_gmt < %s", $cutoff ) );
	}

	/**
	 * Keep only the newest snapshots of one object (older entries stay in the
	 * log, but can no longer be undone).
	 *
	 * @param string $type Object type.
	 * @param int    $id   Object ID.
	 */
	private static function trim_snapshots( $type, $id ) {
		global $wpdb;

		/**
		 * Filter how many undoable snapshots are kept per object.
		 *
		 * @param int $keep Count.
		 */
		$keep = max( 1, (int) apply_filters( 'dmcp_activity_snapshots_per_object', 30 ) );
		$tbl = esc_sql( self::table() );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$tbl} WHERE object_type = %s AND object_id = %d AND undoable = 1 ORDER BY id DESC LIMIT 1000000 OFFSET %d", $type, $id, $keep ) );
		if ( $ids ) {
			$list = implode( ',', array_map( 'intval', $ids ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
			$wpdb->query( "UPDATE {$tbl} SET undoable = 0, before_data = NULL WHERE id IN ({$list})" );
		}
	}

	/**
	 * Remove everything (admin "Clear log" button, uninstall).
	 */
	public static function clear() {
		global $wpdb;
		$tbl = esc_sql( self::table() );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		$wpdb->query( "DELETE FROM {$tbl}" );
	}

	// ------------------------------------------------------------------
	// Classification
	// ------------------------------------------------------------------

	/**
	 * What kind of tool is this?
	 *
	 * @param string $name Tool name.
	 * @return string 'read', 'undoable', 'log' (written but not undoable) or 'unknown'.
	 */
	public static function tool_class( $name ) {
		if ( in_array( $name, self::READ_ONLY, true ) ) {
			return 'read';
		}
		if ( 'undo_activity' === $name || isset( self::LOG_ONLY[ $name ] ) ) {
			return 'log';
		}
		if ( null !== self::profile( $name, array( 'post_id' => 1, 'product_id' => 1, 'attachment_id' => 1, 'key' => 'k' ), true ) ) {
			return 'undoable';
		}

		return 'unknown';
	}

	/**
	 * Describe what a tool call touches.
	 *
	 * @param string $name      Tool name.
	 * @param array  $args      Arguments.
	 * @param bool   $for_class Only classify (skip argument-dependent decisions).
	 * @return array|null array( 'type', 'id', 'spec', 'created' ) or null when the tool is not undoable.
	 */
	public static function profile( $name, array $args, $for_class = false ) {
		$id = function ( $key ) use ( $args ) {
			return isset( $args[ $key ] ) ? absint( $args[ $key ] ) : 0;
		};

		$seo_yoast = array( '_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_yoast_wpseo_focuskw', '_yoast_wpseo_canonical', '_yoast_wpseo_meta-robots-noindex', '_yoast_wpseo_opengraph-title', '_yoast_wpseo_opengraph-description', '_yoast_wpseo_twitter-title', '_yoast_wpseo_twitter-description' );
		$seo_rank  = array( 'rank_math_title', 'rank_math_description', 'rank_math_focus_keyword', 'rank_math_canonical_url', 'rank_math_facebook_title', 'rank_math_facebook_description', 'rank_math_robots' );
		$forced    = ! $for_class && ! empty( $args['force'] );

		switch ( $name ) {
			case 'create_post':
			case 'wc_create_product':
			case 'bbp_create_forum':
			case 'bbp_create_topic':
			case 'bbp_create_reply':
			case 'wplms_create_course':
			case 'wplms_create_unit':
			case 'wplms_create_quiz':
			case 'wplms_create_question':
				return array( 'type' => 'post', 'id' => 0, 'spec' => array( 'core' => true ), 'created' => true );

			case 'wplms_set_curriculum':
				return array( 'type' => 'post', 'id' => $id( 'course_id' ), 'spec' => array( 'keys' => array( 'vibe_course_curriculum' ) ) );

			case 'wplms_set_quiz_questions':
				return array( 'type' => 'post', 'id' => $id( 'quiz_id' ), 'spec' => array( 'keys' => array( 'vibe_quiz_questions', 'vibe_type' ) ) );

			case 'wplms_update_question':
				require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-wplms.php';
				return array( 'type' => 'post', 'id' => $id( 'question_id' ), 'spec' => array( 'core' => true, 'keys' => DMCP_Tools_WPLMS::QUESTION_KEYS ) );

			case 'wplms_update_settings':
				require_once DMCP_PLUGIN_DIR . 'includes/class-wcc-tools-wplms.php';
				$known = $for_class ? array() : DMCP_Tools_WPLMS::settings_of( (string) get_post_type( $id( 'item_id' ) ) );
				$names = isset( $args['settings'] ) && is_array( $args['settings'] ) ? array_keys( $args['settings'] ) : array();
				$keys  = array();
				foreach ( $names as $setting ) {
					if ( isset( $known[ $setting ] ) ) {
						$keys[] = $known[ $setting ][0];
					}
				}
				return array( 'type' => 'post', 'id' => $id( 'item_id' ), 'spec' => array( 'keys' => $keys ) );

			case 'update_post':
				return array( 'type' => 'post', 'id' => $id( 'post_id' ), 'spec' => array( 'core' => true, 'terms' => true ) );

			case 'delete_post':
				return $forced ? null : array( 'type' => 'post', 'id' => $id( 'post_id' ), 'spec' => array( 'core' => true ) );

			case 'wc_delete_product':
				return $forced ? null : array( 'type' => 'post', 'id' => $id( 'product_id' ), 'spec' => array( 'core' => true ) );

			case 'replace_in_post':
			case 'add_link_in_post':
			case 'insert_in_post':
			case 'replace_block':
			case 'delete_block':
				return array( 'type' => 'post', 'id' => $id( 'post_id' ), 'spec' => array( 'core' => true ) );

			case 'set_yoast_seo':
				return array( 'type' => 'post', 'id' => $id( 'post_id' ), 'spec' => array( 'keys' => $seo_yoast ) );

			case 'set_rankmath_seo':
				return array( 'type' => 'post', 'id' => $id( 'post_id' ), 'spec' => array( 'keys' => $seo_rank ) );

			case 'assign_categories':
			case 'assign_tags':
			case 'assign_terms':
				return array( 'type' => 'post', 'id' => $id( 'post_id' ), 'spec' => array( 'terms' => true ) );

			case 'set_featured_image':
				return array( 'type' => 'post', 'id' => $id( 'post_id' ), 'spec' => array( 'keys' => array( '_thumbnail_id' ) ) );

			case 'set_custom_field':
			case 'delete_custom_field':
			case 'wc_set_custom_field':
				$key = isset( $args['key'] ) && is_string( $args['key'] ) ? DMCP_MCP_Server::sanitize_meta_key( $args['key'] ) : '';
				return array( 'type' => 'post', 'id' => $id( 'post_id' ), 'spec' => array( 'keys' => '' === $key ? array() : array( $key ) ) );

			case 'update_media':
				return array( 'type' => 'post', 'id' => $id( 'attachment_id' ), 'spec' => array( 'core' => true, 'keys' => array( '_wp_attachment_image_alt' ) ) );

			case 'elementor_update_widget_settings':
			case 'elementor_insert_widget':
			case 'elementor_insert_container':
			case 'elementor_delete_element':
			case 'elementor_build_page':
			case 'elementor_build_from_recipes':
			case 'elementor_apply_global_classes':
				return array( 'type' => 'post', 'id' => $id( 'post_id' ), 'spec' => array( 'keys' => self::ELEMENTOR_KEYS, 'elementor' => true ) );

			// Elementor 4 design system: one snapshot of all Global Classes / all Variables.
			case 'elementor_manage_global_classes':
				return array( 'type' => 'elementor_classes', 'id' => 1, 'spec' => array( 'custom' => 'elementor_classes' ) );

			case 'elementor_manage_variables':
				return array( 'type' => 'elementor_variables', 'id' => 1, 'spec' => array( 'custom' => 'elementor_variables' ) );

			// Navigation menus: one snapshot of the whole menu (items, order, locations).
			case 'create_menu':
				return array( 'type' => 'menu', 'id' => 0, 'spec' => array( 'custom' => 'menu' ), 'created' => true );

			case 'add_menu_item':
				return array( 'type' => 'menu', 'id' => $id( 'menu_id' ), 'spec' => array( 'custom' => 'menu' ) );

			case 'update_menu_item':
			case 'delete_menu_item':
				return array( 'type' => 'menu', 'id' => $for_class ? 1 : DMCP_Tools_Menus::menu_of_item( $id( 'item_id' ) ), 'spec' => array( 'custom' => 'menu' ) );

			case 'assign_menu_location':
				$location = isset( $args['location'] ) && is_string( $args['location'] ) ? sanitize_key( $args['location'] ) : '';
				$target   = $id( 'menu_id' );
				if ( ! $target && '' !== $location ) {
					$locations = (array) get_nav_menu_locations();
					$target    = isset( $locations[ $location ] ) ? (int) $locations[ $location ] : 0;
				}
				return array( 'type' => 'menu', 'id' => $for_class ? 1 : $target, 'spec' => array( 'custom' => 'menu', 'locations' => '' === $location ? array() : array( $location ) ) );

			// Redirect rules: one snapshot of the whole rule set.
			case 'add_redirect':
			case 'update_redirect':
			case 'delete_redirect':
				return array( 'type' => 'redirects', 'id' => 1, 'spec' => array( 'custom' => 'redirects' ) );

			case 'elementor_set_global_color':
			case 'elementor_delete_global_color':
			case 'elementor_set_global_font':
			case 'elementor_delete_global_font':
				return array( 'type' => 'post', 'id' => (int) get_option( 'elementor_active_kit' ), 'spec' => array( 'keys' => array( '_elementor_page_settings' ), 'elementor' => true ) );
		}

		return null;
	}

	// ------------------------------------------------------------------
	// Snapshots
	// ------------------------------------------------------------------

	/**
	 * Read the parts of a post named by $spec.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $spec    What to read.
	 * @return array|null State, or null when the post does not exist.
	 */
	public static function capture( $post_id, array $spec ) {
		global $wpdb;

		// Navigation menus and redirect rules are not posts.
		if ( ! empty( $spec['custom'] ) ) {
			return DMCP_Site_State::capture( $spec['custom'], $post_id, $spec );
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			return null;
		}

		$state = array();

		if ( ! empty( $spec['core'] ) ) {
			foreach ( array( 'post_title', 'post_content', 'post_excerpt', 'post_status', 'post_name', 'post_date', 'post_date_gmt' ) as $field ) {
				$state['core'][ $field ] = (string) $post->$field;
			}
			// An undated draft gets "now" written into post_date by WordPress on every save; that is not a change.
			if ( '0000-00-00 00:00:00' === $state['core']['post_date_gmt'] ) {
				$state['core']['post_date'] = '0000-00-00 00:00:00';
			}
		}

		if ( ! empty( $spec['terms'] ) ) {
			$state['terms'] = array();
			foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $tax ) {
				if ( ! $tax->public && ! $tax->show_ui ) {
					continue;
				}
				$ids = wp_get_object_terms( $post->ID, $tax->name, array( 'fields' => 'ids' ) );
				if ( is_wp_error( $ids ) ) {
					continue;
				}
				$ids = array_map( 'intval', $ids );
				sort( $ids );
				$state['terms'][ $tax->name ] = $ids;
			}
			ksort( $state['terms'] );
		}

		if ( ! empty( $spec['keys'] ) ) {
			$keys = array_values( array_unique( array_map( 'strval', $spec['keys'] ) ) );
			$in   = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key IN ({$in}) ORDER BY meta_id ASC", array_merge( array( $post->ID ), $keys ) ) );
			$meta = array();
			foreach ( (array) $rows as $row ) {
				$meta[ $row->meta_key ][] = (string) $row->meta_value;
			}
			ksort( $meta );
			$state['meta'] = $meta;
		}

		return $state;
	}

	/**
	 * Fingerprint of a state.
	 *
	 * @param array|null $state State.
	 * @return string
	 */
	public static function hash( $state ) {
		return md5( (string) wp_json_encode( $state ) );
	}

	/**
	 * Put a saved state back.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $spec    What the snapshot covers.
	 * @param array $state   Saved state.
	 * @return true|WP_Error
	 */
	private static function restore( $post_id, array $spec, array $state ) {
		if ( ! empty( $spec['custom'] ) ) {
			return DMCP_Site_State::restore( $spec['custom'], $post_id, $state );
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			return new WP_Error( 'dmcp_undo_gone', __( 'The item no longer exists, so there is nothing to restore.', 'digitalindo-mcp-claude' ) );
		}

		if ( ! empty( $spec['core'] ) && ! empty( $state['core'] ) ) {
			$data = array_merge( array( 'ID' => $post_id, 'edit_date' => true ), $state['core'] );

			// The content being restored was already in the database; do not let
			// the current user's HTML filter strip parts of it (e.g. JSON-LD).
			$had_kses = false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' );
			if ( $had_kses ) {
				kses_remove_filters();
			}
			$result = wp_update_post( wp_slash( $data ), true );
			if ( $had_kses ) {
				kses_init_filters();
			}
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			if ( 'trash' !== $state['core']['post_status'] ) {
				delete_post_meta( $post_id, '_wp_trash_meta_status' );
				delete_post_meta( $post_id, '_wp_trash_meta_time' );
			}
		}

		if ( ! empty( $spec['terms'] ) && isset( $state['terms'] ) ) {
			foreach ( $state['terms'] as $taxonomy => $ids ) {
				if ( taxonomy_exists( $taxonomy ) ) {
					wp_set_object_terms( $post_id, array_map( 'intval', $ids ), $taxonomy, false );
				}
			}
		}

		if ( ! empty( $spec['keys'] ) ) {
			$saved = isset( $state['meta'] ) && is_array( $state['meta'] ) ? $state['meta'] : array();
			foreach ( $spec['keys'] as $key ) {
				delete_post_meta( $post_id, $key );
				foreach ( isset( $saved[ $key ] ) ? $saved[ $key ] : array() as $raw ) {
					add_post_meta( $post_id, $key, wp_slash( maybe_unserialize( $raw ) ) );
				}
			}
		}

		if ( ! empty( $spec['elementor'] ) ) {
			delete_post_meta( $post_id, '_elementor_css' );
			if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
				\Elementor\Plugin::$instance->files_manager->clear_cache();
			}
		}

		if ( 'question' === get_post_type( $post_id ) && function_exists( 'bp_course_get_curriculum' ) ) {
			delete_post_meta( $post_id, 'vibe_question_json' ); // WPLMS's cached copy of the question.
		}

		clean_post_cache( $post_id );

		return true;
	}

	// ------------------------------------------------------------------
	// Recording (called from the MCP server around every tool call)
	// ------------------------------------------------------------------

	/**
	 * Before a tool runs: decide whether it is logged and take the snapshot.
	 *
	 * @param string $name Tool name.
	 * @param array  $args Arguments.
	 * @return array|null Context for finish(), or null when nothing is logged.
	 */
	public function begin( $name, array $args ) {
		$class = self::tool_class( $name );
		if ( ! self::enabled() || 'undo_activity' === $name || 'read' === $class || 'unknown' === $class ) {
			return null;
		}

		$ctx = array(
			'tool'    => $name,
			'type'    => 'post',
			'id'      => 0,
			'spec'    => null,
			'created' => false,
			'before'  => null,
			'label'   => '',
		);

		$profile = self::profile( $name, $args );
		if ( $profile ) {
			$ctx['type']    = $profile['type'];
			$ctx['id']      = $profile['id'];
			$ctx['spec']    = $profile['spec'];
			$ctx['created'] = ! empty( $profile['created'] );
		} elseif ( isset( self::LOG_ONLY[ $name ] ) ) {
			list( $type, $key ) = self::LOG_ONLY[ $name ];
			$ctx['type']        = $type;
			$ctx['id']          = ( '' !== $key && isset( $args[ $key ] ) ) ? absint( $args[ $key ] ) : 0;
		}

		if ( $ctx['spec'] && $ctx['id'] && ! $ctx['created'] ) {
			$ctx['before'] = self::capture( $ctx['id'], $ctx['spec'] );
		}

		$ctx['label'] = $this->label_for( $ctx, $args );

		return $ctx;
	}

	/**
	 * After a tool ran: write the log entry.
	 *
	 * @param array|null $ctx    From begin().
	 * @param array      $output Tool result.
	 */
	public function finish( $ctx, $output ) {
		if ( ! $ctx ) {
			return;
		}

		$text     = $this->result_text( $output );
		$is_error = ! empty( $output['isError'] );
		$id       = (int) $ctx['id'];

		if ( ! $id && ! $is_error && preg_match( '/\bID:\s*(\d+)/i', $text, $m ) ) {
			$id = (int) $m[1];
		}

		$entry = array(
			'tool'         => $ctx['tool'],
			'object_type'  => $ctx['type'],
			'object_id'    => $id,
			'object_label' => '' !== $ctx['label'] ? $ctx['label'] : $this->post_label( $id ),
			'status'       => $is_error ? 'error' : 'ok',
			'summary'      => $this->first_line( $text ),
			'undoable'     => 0,
			'before_data'  => null,
			'after_hash'   => '',
		);

		if ( ! $is_error && $ctx['spec'] && $id ) {
			if ( $ctx['created'] ) {
				$after = self::capture( $id, $ctx['spec'] );
				if ( $after ) {
					$entry['undoable']    = 1;
					$entry['before_data'] = wp_json_encode( array( 'created' => true ) );
					$entry['after_hash']  = self::hash( $after );
				}
			} elseif ( null !== $ctx['before'] ) {
				$after = self::capture( $id, $ctx['spec'] );
				if ( null === $after ) {
					$entry['summary'] .= ' ' . __( '(permanently deleted: cannot be undone)', 'digitalindo-mcp-claude' );
				} elseif ( self::hash( $after ) === self::hash( $ctx['before'] ) ) {
					$entry['summary'] = __( '(no change) ', 'digitalindo-mcp-claude' ) . $entry['summary'];
				} else {
					$json = wp_json_encode( array( 'spec' => $ctx['spec'], 'state' => $ctx['before'] ) );
					/**
					 * Filter the largest snapshot (bytes) that is stored.
					 *
					 * @param int $max Bytes.
					 */
					if ( $json && strlen( $json ) <= (int) apply_filters( 'dmcp_activity_max_snapshot_bytes', 12 * MB_IN_BYTES ) ) {
						$entry['undoable']    = 1;
						$entry['before_data'] = $json;
						$entry['after_hash']  = self::hash( $after );
					} else {
						$entry['summary'] .= ' ' . __( '(too large to keep for undo)', 'digitalindo-mcp-claude' );
					}
				}
			}
		}

		$new_id = $this->insert( $entry );
		if ( $new_id && $entry['undoable'] ) {
			self::trim_snapshots( $entry['object_type'], $entry['object_id'] );
		}
	}

	/**
	 * Insert a row.
	 *
	 * @param array $entry Row values.
	 * @return int New ID, 0 on failure.
	 */
	private function insert( array $entry ) {
		global $wpdb;

		$api_key = DMCP_Auth::is_api_key_request();
		$user    = wp_get_current_user();

		$row = array(
			'created_gmt'  => gmdate( 'Y-m-d H:i:s' ),
			'tool'         => substr( (string) $entry['tool'], 0, 64 ),
			'actor'        => $api_key ? substr( DMCP_Auth::actor_label(), 0, 100 ) : substr( 'user: ' . ( $user && $user->exists() ? $user->user_login : '?' ), 0, 100 ),
			'user_id'      => $user && $user->exists() ? (int) $user->ID : 0,
			'object_type'  => (string) $entry['object_type'],
			'object_id'    => (int) $entry['object_id'],
			'object_label' => $this->cut( (string) $entry['object_label'], 255 ),
			'status'       => (string) $entry['status'],
			'summary'      => $this->cut( (string) $entry['summary'], 300 ),
			'undoable'     => (int) $entry['undoable'],
			'undo_of'      => isset( $entry['undo_of'] ) ? (int) $entry['undo_of'] : 0,
			'before_data'  => $entry['before_data'],
			'after_hash'   => (string) $entry['after_hash'],
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$ok = $wpdb->insert( self::table(), $row );

		return $ok ? (int) $wpdb->insert_id : 0;
	}

	// ------------------------------------------------------------------
	// Reading
	// ------------------------------------------------------------------

	/**
	 * Fetch one entry.
	 *
	 * @param int $id Entry ID.
	 * @return object|null
	 */
	public static function get_entry( $id ) {
		global $wpdb;
		$tbl = esc_sql( self::table() );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tbl} WHERE id = %d", $id ) );
	}

	/**
	 * List entries, newest first. before_data is never returned.
	 *
	 * @param array $f Filters: limit, before_id, post_id, tool, status, only_undoable, user_id.
	 * @return object[]
	 */
	public static function query( array $f = array() ) {
		global $wpdb;

		$tbl = esc_sql( self::table() );
		$where = array( '1=1' );
		$vals  = array();

		if ( ! empty( $f['post_id'] ) ) {
			$where[] = "object_type = 'post' AND object_id = %d";
			$vals[]  = absint( $f['post_id'] );
		}
		if ( ! empty( $f['tool'] ) ) {
			$where[] = 'tool = %s';
			$vals[]  = sanitize_key( $f['tool'] );
		}
		if ( ! empty( $f['status'] ) && in_array( $f['status'], array( 'ok', 'error' ), true ) ) {
			$where[] = 'status = %s';
			$vals[]  = $f['status'];
		}
		if ( ! empty( $f['only_undoable'] ) ) {
			$where[] = 'undoable = 1 AND undone_by = 0';
		}
		if ( ! empty( $f['user_id'] ) ) {
			$where[] = 'user_id = %d';
			$vals[]  = absint( $f['user_id'] );
		}
		if ( ! empty( $f['before_id'] ) ) {
			$where[] = 'id < %d';
			$vals[]  = absint( $f['before_id'] );
		}

		$limit  = isset( $f['limit'] ) ? max( 1, min( 200, (int) $f['limit'] ) ) : 20;
		$vals[] = $limit;
		$sql    = "SELECT id, created_gmt, tool, actor, user_id, object_type, object_id, object_label, status, summary, undoable, undone_by, undo_of FROM {$tbl} WHERE " . implode( ' AND ', $where ) . ' ORDER BY id DESC LIMIT %d';

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $sql only holds the escaped table name and %s/%d placeholders; every value goes through prepare().
		return (array) $wpdb->get_results( $wpdb->prepare( $sql, $vals ) );
	}

	// ------------------------------------------------------------------
	// Undo
	// ------------------------------------------------------------------

	/**
	 * May the current user undo this entry?
	 *
	 * @param object $entry Entry row.
	 * @return bool
	 */
	public static function user_can_undo( $entry ) {
		if ( DMCP_Auth::is_api_key_request() ) {
			return true; // API-key requests act as an administrator by design.
		}
		if ( 'post' !== $entry->object_type || ! (int) $entry->object_id ) {
			return current_user_can( 'manage_options' );
		}
		if ( ! current_user_can( 'edit_post', (int) $entry->object_id ) ) {
			return false;
		}

		return (int) $entry->user_id === get_current_user_id() || current_user_can( 'edit_others_posts' );
	}

	/**
	 * Undo one entry.
	 *
	 * @param int  $entry_id Entry ID.
	 * @param bool $force    Undo even when the item changed after this entry.
	 * @param bool $dry_run  Only describe what would be restored.
	 * @return array array( 'ok' => bool, 'message' => string )
	 */
	public function undo( $entry_id, $force = false, $dry_run = false ) {
		$entry = self::get_entry( absint( $entry_id ) );

		if ( ! $entry ) {
			return $this->fail( __( 'No activity entry with that ID.', 'digitalindo-mcp-claude' ) );
		}
		if ( ! self::user_can_undo( $entry ) ) {
			return $this->fail( __( 'You do not have permission to undo this.', 'digitalindo-mcp-claude' ) );
		}
		if ( (int) $entry->undone_by ) {
			return $this->fail( sprintf( /* translators: %d: entry ID */ __( 'This entry was already undone (by entry #%d).', 'digitalindo-mcp-claude' ), (int) $entry->undone_by ) );
		}
		if ( ! (int) $entry->undoable || empty( $entry->before_data ) ) {
			return $this->fail( __( 'This entry cannot be undone (it was a read, a change that is not covered by undo, no change, or its saved copy has expired).', 'digitalindo-mcp-claude' ) );
		}

		$data   = json_decode( $entry->before_data, true );
		$id     = (int) $entry->object_id;
		$custom = DMCP_Site_State::handles( $entry->object_type );
		$post   = $custom ? null : get_post( $id );

		if ( ! $custom && ! $post ) {
			return $this->fail( __( 'The item no longer exists, so there is nothing to restore.', 'digitalindo-mcp-claude' ) );
		}

		// ---- undo the creation of a menu: remove it
		if ( $custom && ! empty( $data['created'] ) ) {
			if ( ! DMCP_Site_State::capture( $entry->object_type, $id ) ) {
				return $this->fail( __( 'It no longer exists, so there is nothing to remove.', 'digitalindo-mcp-claude' ) );
			}
			if ( $dry_run ) {
				return $this->done( sprintf( /* translators: 1: name */ __( 'Dry run: would remove the menu %1$s. Nothing was changed.', 'digitalindo-mcp-claude' ), '"' . DMCP_Site_State::label( $entry->object_type, $id ) . '"' ) );
			}
			$spec   = array( 'custom' => $entry->object_type );
			$before = DMCP_Site_State::capture( $entry->object_type, $id );
			$gone   = DMCP_Site_State::remove_created( $entry->object_type, $id );
			if ( is_wp_error( $gone ) ) {
				return $this->fail( $gone->get_error_message() );
			}
			$this->record_undo( $entry, $spec, $before, sprintf( /* translators: 1: entry ID */ __( 'Undid entry #%1$d: removed the menu it created.', 'digitalindo-mcp-claude' ), (int) $entry->id ) );

			return $this->done( sprintf( /* translators: 1: entry */ __( 'Undone: the menu was removed. Undo of entry #%1$d is recorded in the log.', 'digitalindo-mcp-claude' ), (int) $entry->id ) );
		}

		// ---- undo a creation: move the item to the Trash
		if ( ! empty( $data['created'] ) ) {
			if ( 'trash' === $post->post_status ) {
				return $this->fail( __( 'It is already in the Trash.', 'digitalindo-mcp-claude' ) );
			}
			if ( ! DMCP_Auth::is_api_key_request() && ! current_user_can( 'delete_post', $id ) ) {
				return $this->fail( __( 'You do not have permission to undo this.', 'digitalindo-mcp-claude' ) );
			}
			if ( $dry_run ) {
				return $this->done( sprintf( /* translators: 1: ID, 2: title */ __( 'Dry run: would move %2$s (ID %1$d) to the Trash. Nothing was changed.', 'digitalindo-mcp-claude' ), $id, '"' . get_the_title( $id ) . '"' ) );
			}

			$spec   = array( 'core' => true );
			$before = self::capture( $id, $spec );
			if ( ! wp_trash_post( $id ) ) {
				return $this->fail( __( 'WordPress could not move it to the Trash.', 'digitalindo-mcp-claude' ) );
			}

			$this->record_undo( $entry, $spec, $before, sprintf( /* translators: 1: ID */ __( 'Undid entry #%1$d: moved the new item to the Trash.', 'digitalindo-mcp-claude' ), (int) $entry->id ) );

			return $this->done( sprintf( /* translators: 1: ID, 2: entry */ __( 'Undone: item %1$d was moved to the Trash (it can be restored from there). Undo of entry #%2$d is recorded in the log.', 'digitalindo-mcp-claude' ), $id, (int) $entry->id ) );
		}

		$spec  = isset( $data['spec'] ) && is_array( $data['spec'] ) ? $data['spec'] : array();
		$state = isset( $data['state'] ) && is_array( $data['state'] ) ? $data['state'] : array();
		if ( ! $spec ) {
			return $this->fail( __( 'The saved copy is damaged, so this cannot be undone.', 'digitalindo-mcp-claude' ) );
		}

		$current = self::capture( $id, $spec );

		// ---- has it changed since?
		if ( ! $force && self::hash( $current ) !== $entry->after_hash ) {
			$later = array();
			foreach ( self::query( array( 'post_id' => $id, 'limit' => 50 ) ) as $row ) {
				if ( (int) $row->id > (int) $entry->id && (int) $row->undoable && ! (int) $row->undone_by ) {
					$later[] = '#' . $row->id;
				}
			}

			return $this->fail(
				sprintf(
					/* translators: 1: list of newer entries */
					__( 'This item was changed after that entry%1$s, so undoing it would also overwrite those later changes. Undo the newer entries first (newest first), or call again with force=true to restore this older state anyway.', 'digitalindo-mcp-claude' ),
					$later ? ' (newer undoable entries: ' . implode( ', ', $later ) . ')' : ''
				)
			);
		}

		$diff = $this->describe_diff( $state, $current );

		if ( $dry_run ) {
			return $this->done(
				sprintf(
					/* translators: 1: entry ID, 2: item ID, 3: description of the parts */
					__( 'Dry run: undoing entry #%1$d would restore item %2$d. Parts that would change back: %3$s. Nothing was changed.', 'digitalindo-mcp-claude' ),
					(int) $entry->id,
					$id,
					'' === $diff ? __( '(none: it already matches)', 'digitalindo-mcp-claude' ) : $diff
				)
			);
		}

		$result = self::restore( $id, $spec, $state );
		if ( is_wp_error( $result ) ) {
			return $this->fail( $result->get_error_message() );
		}

		$this->record_undo( $entry, $spec, $current, sprintf( /* translators: 1: entry ID, 2: parts */ __( 'Undid entry #%1$d: restored %2$s.', 'digitalindo-mcp-claude' ), (int) $entry->id, '' === $diff ? __( 'the previous state', 'digitalindo-mcp-claude' ) : $diff ) );

		return $this->done(
			sprintf(
				/* translators: 1: item ID, 2: parts, 3: entry ID */
				__( 'Undone: item %1$d restored (%2$s). This undo is recorded in the log and can itself be undone (entry #%3$d).', 'digitalindo-mcp-claude' ),
				$id,
				'' === $diff ? __( 'previous state', 'digitalindo-mcp-claude' ) : $diff,
				$this->last_id
			)
		);
	}

	/**
	 * ID of the newest entry written by record_undo().
	 *
	 * @var int
	 */
	private $last_id = 0;

	/**
	 * Log an undo and link it to the entry it reverted.
	 *
	 * @param object $entry   Undone entry.
	 * @param array  $spec    Snapshot spec.
	 * @param array  $before  State just before the undo.
	 * @param string $summary Log text.
	 */
	private function record_undo( $entry, array $spec, $before, $summary ) {
		global $wpdb;

		$id    = (int) $entry->object_id;
		$after = self::capture( $id, $spec );

		$new_id = $this->insert(
			array(
				'tool'         => 'undo_activity',
				'object_type'  => $entry->object_type,
				'object_id'    => $id,
				'object_label' => DMCP_Site_State::handles( $entry->object_type ) ? (string) $entry->object_label : $this->post_label( $id ),
				'status'       => 'ok',
				'summary'      => $summary,
				'undoable'     => ( $before && $after ) ? 1 : 0,
				'undo_of'      => (int) $entry->id,
				'before_data'  => $before ? wp_json_encode( array( 'spec' => $spec, 'state' => $before ) ) : null,
				'after_hash'   => $after ? self::hash( $after ) : '',
			)
		);

		$this->last_id = $new_id;

		if ( $new_id ) {
			$tbl = esc_sql( self::table() );
			// Undoing an undo makes the original change undoable again.
			if ( 'undo_activity' === $entry->tool && (int) $entry->undo_of ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->update( $tbl, array( 'undone_by' => 0 ), array( 'id' => (int) $entry->undo_of ) );
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update( $tbl, array( 'undone_by' => $new_id ), array( 'id' => (int) $entry->id ) );
			self::trim_snapshots( $entry->object_type, $id );
		}
	}

	/**
	 * Name the parts that differ between two states.
	 *
	 * @param array $target  State to go back to.
	 * @param array $current Current state.
	 * @return string
	 */
	private function describe_diff( array $target, $current ) {
		$parts   = array();
		$current = is_array( $current ) ? $current : array();

		foreach ( isset( $target['core'] ) ? $target['core'] : array() as $field => $value ) {
			if ( ! isset( $current['core'][ $field ] ) || $current['core'][ $field ] !== $value ) {
				$parts[] = str_replace( 'post_', '', $field );
			}
		}
		foreach ( isset( $target['terms'] ) ? $target['terms'] : array() as $taxonomy => $ids ) {
			if ( ! isset( $current['terms'][ $taxonomy ] ) || $current['terms'][ $taxonomy ] !== $ids ) {
				$parts[] = $taxonomy;
			}
		}
		$keys = array_unique( array_merge( array_keys( isset( $target['meta'] ) ? $target['meta'] : array() ), array_keys( isset( $current['meta'] ) ? $current['meta'] : array() ) ) );
		foreach ( $keys as $key ) {
			$a = isset( $target['meta'][ $key ] ) ? $target['meta'][ $key ] : null;
			$b = isset( $current['meta'][ $key ] ) ? $current['meta'][ $key ] : null;
			if ( $a !== $b ) {
				$parts[] = $key;
			}
		}

		return implode( ', ', $parts );
	}

	// ------------------------------------------------------------------
	// Small helpers
	// ------------------------------------------------------------------

	/**
	 * @param string $message Message.
	 * @return array
	 */
	private function fail( $message ) {
		return array( 'ok' => false, 'message' => $message );
	}

	/**
	 * @param string $message Message.
	 * @return array
	 */
	private function done( $message ) {
		return array( 'ok' => true, 'message' => $message );
	}

	/**
	 * Text of a tool result.
	 *
	 * @param array $output MCP result.
	 * @return string
	 */
	private function result_text( $output ) {
		$text = '';
		if ( is_array( $output ) && isset( $output['content'] ) && is_array( $output['content'] ) ) {
			foreach ( $output['content'] as $block ) {
				$text .= isset( $block['text'] ) ? $block['text'] : '';
			}
		}

		return $text;
	}

	/**
	 * First non-empty line.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private function first_line( $text ) {
		foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				return $this->cut( $line, 300 );
			}
		}

		return '';
	}

	/**
	 * Shorten a string safely.
	 *
	 * @param string $text Text.
	 * @param int    $max  Max characters.
	 * @return string
	 */
	private function cut( $text, $max ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
	}

	/**
	 * Title of a post-like object, or ''.
	 *
	 * @param int $id Post ID.
	 * @return string
	 */
	private function post_label( $id ) {
		if ( ! $id ) {
			return '';
		}
		$post = get_post( $id );

		return $post ? wp_strip_all_tags( (string) $post->post_title ) : '';
	}

	/**
	 * A readable name for the target, taken before the tool runs (so deletions still have one).
	 *
	 * @param array $ctx  Context.
	 * @param array $args Arguments.
	 * @return string
	 */
	private function label_for( array $ctx, array $args ) {
		if ( DMCP_Site_State::handles( $ctx['type'] ) ) {
			$label = DMCP_Site_State::label( $ctx['type'], $ctx['id'] );
			if ( '' === $label && 'menu' === $ctx['type'] && isset( $args['name'] ) && is_string( $args['name'] ) ) {
				$label = wp_strip_all_tags( $args['name'] );
			}

			return $label;
		}
		if ( 'post' === $ctx['type'] && $ctx['id'] ) {
			return $this->post_label( $ctx['id'] );
		}
		if ( 'term' === $ctx['type'] ) {
			if ( $ctx['id'] && isset( $args['taxonomy'] ) && is_string( $args['taxonomy'] ) ) {
				$term = get_term( $ctx['id'], sanitize_key( $args['taxonomy'] ) );
			} elseif ( $ctx['id'] ) {
				$term = get_term( $ctx['id'] );
			} else {
				$term = null;
			}
			if ( $term && ! is_wp_error( $term ) ) {
				return $term->name;
			}
			if ( isset( $args['name'] ) && is_string( $args['name'] ) ) {
				return wp_strip_all_tags( $args['name'] );
			}
		}
		if ( isset( $args['post_type'] ) && 'site' === $ctx['type'] && is_string( $args['post_type'] ) ) {
			return sanitize_key( $args['post_type'] );
		}

		return '';
	}
}
