<?php
/**
 * Elementor 4 design-system tools: Global Classes and Variables — premium (Agency plan).
 *
 * elementor_list_global_classes     read the reusable classes (CSS), in priority order
 * elementor_manage_global_classes   create / update / delete classes from plain CSS
 * elementor_apply_global_classes    add or remove classes on elements of a page
 * elementor_list_variables          read the design variables (colour, font, size)
 * elementor_manage_variables        create / update / delete variables
 *
 * The work is done by Elementor's own code (the same classes its editor and its own MCP use), so the data
 * stays valid for whatever Elementor version is installed. A CSS value `var(--label)` binds to the variable
 * with that label. Available only where Elementor 4's Global Classes / Variables exist.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Global Classes and Variables tools.
 */
class DMCP_Tools_Elementor4 {

	const MAX_OPERATIONS = 50;

	/**
	 * Same availability rule as DMCP_Tools_Elementor, plus the Elementor 4 modules.
	 *
	 * @return bool
	 */
	private function is_available() {
		if ( ! DMCP_Elementor_Helper::is_active() || ! function_exists( 'dmcp_fs' ) ) {
			return false;
		}

		$available = dmcp_fs()->can_use_premium_code() && dmcp_fs()->is_plan( 'agency' );

		// Test-only override, honoured only with WP_DEBUG (same filter as the other Elementor tools).
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$available = (bool) apply_filters( 'dmcp_elementor_tools_available', $available );
		}

		return $available && self::classes_supported() && self::variables_supported();
	}

	/**
	 * @return bool
	 */
	public static function classes_supported() {
		return class_exists( '\Elementor\Modules\GlobalClasses\Global_Classes_Repository' )
			&& class_exists( '\Elementor\Modules\Mcp\Abilities\Manage_Classes_Ability' );
	}

	/**
	 * @return bool
	 */
	public static function variables_supported() {
		return class_exists( '\Elementor\Modules\Variables\Services\Variables_Service' )
			&& class_exists( '\Elementor\Modules\Mcp\Abilities\Manage_Variable_Ability' );
	}

	/**
	 * @return array tool name => callable.
	 */
	public function get_tools() {
		if ( ! $this->is_available() ) {
			return array();
		}

		return array(
			'elementor_list_global_classes'   => array( $this, 'list_global_classes' ),
			'elementor_manage_global_classes' => array( $this, 'manage_global_classes' ),
			'elementor_apply_global_classes'  => array( $this, 'apply_global_classes' ),
			'elementor_list_variables'        => array( $this, 'list_variables' ),
			'elementor_manage_variables'      => array( $this, 'manage_variables' ),
		);
	}

	/**
	 * @return array MCP tool definitions.
	 */
	public function get_tool_definitions() {
		if ( ! $this->is_available() ) {
			return array();
		}

		$operations = function ( $what ) {
			return array(
				'type'        => 'array',
				'description' => sprintf( 'Operations (1–%d), run in order. %s', self::MAX_OPERATIONS, $what ),
				'items'       => array( 'type' => 'object' ),
			);
		};

		return array(
			array(
				'name'          => 'elementor_list_global_classes',
				'description'   => 'List the site\'s Elementor 4 Global Classes (reusable styles) in priority order — when two classes on one element set the same property, the EARLIER one wins. Each has id, label and its CSS. Check this BEFORE styling an element by hand: reuse a class that already exists. with_usage adds the pages that use each class.',
				'plan_required' => 'agency',
				'inputSchema'   => array(
					'type'       => 'object',
					'properties' => array(
						'search'     => array( 'type' => 'string', 'description' => 'Only classes whose label contains this text.' ),
						'with_usage' => array( 'type' => 'boolean', 'description' => 'Also list the pages that use each class (slower on big sites).' ),
					),
				),
			),
			array(
				'name'          => 'elementor_manage_global_classes',
				'description'   => 'Create, update or delete Elementor 4 Global Classes from plain CSS (use the same css syntax as the atomic `css` option: declarations, "&:hover{…}", "@media(--tablet){…}"). Write a CSS value as var(--label) to bind it to a Variable of that label (see elementor_list_variables) so it follows the design system. create needs label + css; update needs id or label (+ css, optionally a new label; mode "patch" keeps what is not mentioned, "replace" overwrites; "prop: null" removes a property); delete needs id or label. A duplicate label is renamed with a DUP_ prefix by Elementor. Deleting a class that pages use is refused unless force is true (those elements lose its style). Apply a class with elementor_apply_global_classes. Logged and undoable.',
				'plan_required' => 'agency',
				'inputSchema'   => array(
					'type'       => 'object',
					'properties' => array(
						'operations' => $operations( 'Each: {"action":"create|update|delete","id":"g-…","label":"btn-primary","css":"background-color:var(--brand); padding:12px 24px; border-radius:8px; &:hover{opacity:.9}","mode":"patch|replace"}' ),
						'force'      => array( 'type' => 'boolean', 'description' => 'Allow deleting classes that are in use.' ),
					),
					'required'   => array( 'operations' ),
				),
			),
			array(
				'name'          => 'elementor_apply_global_classes',
				'description'   => 'Add and/or remove Global Classes on elements of an Elementor 4 page. The element\'s own local style is kept. Give element_ids (from elementor_get_page_structure) and the class ids to add / remove (from elementor_list_global_classes). All-or-nothing; dry_run shows what would change. Logged and undoable.',
				'plan_required' => 'agency',
				'inputSchema'   => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'     => array( 'type' => 'integer', 'description' => 'Post ID.' ),
						'element_ids' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'Elements to change (atomic elements only).' ),
						'add'         => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'Class ids to add.' ),
						'remove'      => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'Class ids to remove.' ),
						'dry_run'     => array( 'type' => 'boolean', 'description' => 'Show what would change without saving.' ),
					),
					'required'   => array( 'post_id', 'element_ids' ),
				),
			),
			array(
				'name'          => 'elementor_list_variables',
				'description'   => 'List the site\'s Elementor 4 Variables (design tokens): colours, fonts and sizes with their id, label, type and value. In a class\'s CSS, var(--label) binds to the variable with that label. Check this before using a fixed colour or size.',
				'plan_required' => 'agency',
				'inputSchema'   => array(
					'type'       => 'object',
					'properties' => array(
						'type' => array( 'type' => 'string', 'enum' => array( 'color', 'font', 'size' ), 'description' => 'Only this kind.' ),
					),
				),
			),
			array(
				'name'          => 'elementor_manage_variables',
				'description'   => 'Create, update or delete Elementor 4 Variables. create needs type (global-color-variable | global-font-variable | global-size-variable | global-custom-size-variable), label and value (a colour like #1a73e8, a font family name, or a size like 16px / 1.5rem); update needs id, label and value; delete needs id. Size variables need Elementor Pro. A deleted variable stays stored so existing styles keep working. Changing a value changes every place that uses it, site-wide. Logged and undoable.',
				'plan_required' => 'agency',
				'inputSchema'   => array(
					'type'       => 'object',
					'properties' => array(
						'operations' => $operations( 'Each: {"action":"create|update|delete","id":"e-gv-…","type":"global-color-variable","label":"brand-primary","value":"#1a73e8"}' ),
					),
					'required'   => array( 'operations' ),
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
	 * @return \Elementor\Modules\GlobalClasses\Global_Classes_Repository
	 */
	public static function classes_repository() {
		return \Elementor\Modules\GlobalClasses\Global_Classes_Repository::make( \Elementor\Plugin::$instance->kits_manager->get_active_kit() );
	}

	/**
	 * @return \Elementor\Modules\Variables\Services\Variables_Service
	 */
	public static function variables_service() {
		return new \Elementor\Modules\Variables\Services\Variables_Service(
			new \Elementor\Modules\Variables\Storage\Variables_Repository( \Elementor\Plugin::$instance->kits_manager->get_active_kit() ),
			new \Elementor\Modules\Variables\Services\Batch_Operations\Batch_Processor()
		);
	}

	/**
	 * Pages whose Elementor data mentions a class id.
	 *
	 * @param string $class_id Class id (g-…).
	 * @return array[] post_id, title.
	 */
	private function pages_using( $class_id ) {
		global $wpdb;

		$like = '%' . $wpdb->esc_like( '"' . $class_id . '"' ) . '%';
		$ids  = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_elementor_data' AND meta_value LIKE %s LIMIT 50", $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$out  = array();
		foreach ( $ids as $id ) {
			$post = get_post( (int) $id );
			if ( $post && 'revision' !== $post->post_type && 'trash' !== $post->post_status ) {
				// The page still counts as a user of the class, but its title stays private when its type is off.
				$title = 'off' === DMCP_Modules::level( $post->post_type ) ? __( '(content type turned off)', 'digitalindo-mcp-claude' ) : wp_strip_all_tags( get_the_title( $post ) );
				$out[] = array( 'post_id' => (int) $id, 'title' => $title, 'status' => $post->post_status );
			}
		}

		return $out;
	}

	/**
	 * CSS of a stored class.
	 *
	 * @param string $id   Class id.
	 * @param array  $item Stored item.
	 * @return string
	 */
	private function css_of_class( $id, array $item ) {
		if ( ! class_exists( '\Elementor\Modules\AtomicWidgets\Styles\Local_Style_Serializer' ) ) {
			return '';
		}
		try {
			$serialized = \Elementor\Modules\AtomicWidgets\Styles\Local_Style_Serializer::serialize( array( $id => $item ) );
		} catch ( \Throwable $e ) {
			return '';
		}

		return isset( $serialized['css'] ) ? (string) $serialized['css'] : '';
	}

	/**
	 * Check the operations list shared by both manage tools.
	 *
	 * @param mixed $operations Input.
	 * @return array|WP_Error
	 */
	private function clean_operations( $operations ) {
		if ( ! is_array( $operations ) || ! $operations ) {
			return new WP_Error( 'dmcp_ops', __( 'operations is required: a list with at least one operation.', 'digitalindo-mcp-claude' ) );
		}
		if ( count( $operations ) > self::MAX_OPERATIONS ) {
			return new WP_Error( 'dmcp_ops', sprintf( /* translators: %d: maximum */ __( 'At most %d operations at a time.', 'digitalindo-mcp-claude' ), self::MAX_OPERATIONS ) );
		}
		$out = array();
		foreach ( array_values( $operations ) as $i => $op ) {
			if ( ! is_array( $op ) || empty( $op['action'] ) || ! in_array( $op['action'], array( 'create', 'update', 'delete' ), true ) ) {
				return new WP_Error( 'dmcp_ops', sprintf( /* translators: %d: number */ __( 'Operation %d needs an "action" of create, update or delete.', 'digitalindo-mcp-claude' ), $i + 1 ) );
			}
			$out[] = $op;
		}

		return $out;
	}

	/**
	 * Turn Elementor's bulk result into text.
	 *
	 * @param array|WP_Error $result Result of an ability.
	 * @param array          $ops    The operations sent.
	 * @return array MCP result.
	 */
	private function report( $result, array $ops ) {
		if ( is_wp_error( $result ) ) {
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		$lines = array();
		$ok    = 0;
		foreach ( isset( $result['results'] ) && is_array( $result['results'] ) ? $result['results'] : array() as $row ) {
			$index  = isset( $row['index'] ) ? (int) $row['index'] : 0;
			$action = isset( $row['action'] ) ? $row['action'] : ( isset( $ops[ $index ]['action'] ) ? $ops[ $index ]['action'] : '' );
			if ( 'ok' === ( $row['status'] ?? '' ) ) {
				++$ok;
				$lines[] = sprintf(
					'%d. %s OK%s%s%s',
					$index + 1,
					$action,
					isset( $row['id'] ) ? ' — id: ' . $row['id'] : '',
					isset( $row['label'] ) ? ' — label: ' . $row['label'] : '',
					! empty( $row['warnings'] ) ? ' — notes: ' . wp_json_encode( $row['warnings'] ) : ''
				);
			} else {
				$lines[] = sprintf( '%d. %s FAILED — %s%s', $index + 1, $action, isset( $row['code'] ) ? '[' . $row['code'] . '] ' : '', isset( $row['message'] ) ? $row['message'] : '' );
			}
		}

		$text = ( $ok ? sprintf( '%d of %d operations done.', $ok, count( $ops ) ) : 'Nothing was changed.' ) . "\n" . implode( "\n", $lines );

		return $ok ? DMCP_MCP_Server::tool_success( $text ) : DMCP_MCP_Server::tool_error( $text );
	}

	// ------------------------------------------------------------------
	// Classes
	// ------------------------------------------------------------------

	/**
	 * Why a class label is not allowed (the rules of Elementor's own editor), or '' when it is fine.
	 *
	 * @param mixed $label Label.
	 * @return string
	 */
	public static function label_problem( $label ) {
		if ( ! is_string( $label ) ) {
			return __( 'the label must be text.', 'digitalindo-mcp-claude' );
		}
		$len = strlen( $label );
		if ( $len < 2 || $len > 50 ) {
			return __( 'a class label must be 2 to 50 characters.', 'digitalindo-mcp-claude' );
		}
		if ( 'container' === strtolower( $label ) ) {
			return __( '"container" is reserved by Elementor; pick another label.', 'digitalindo-mcp-claude' );
		}
		if ( ! preg_match( '/^[a-zA-Z_-][a-zA-Z0-9_-]*$/', $label ) || 0 === strpos( $label, '--' ) || preg_match( '/^-[0-9]/', $label ) ) {
			return __( 'a class label may only use letters, digits, "-" and "_", with no spaces, and must not start with a digit or "--".', 'digitalindo-mcp-claude' );
		}

		return '';
	}

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function list_global_classes( $args ) {
		$repo   = self::classes_repository();
		$labels = $repo->all_labels();
		$search = isset( $args['search'] ) && is_string( $args['search'] ) ? strtolower( trim( $args['search'] ) ) : '';
		$items  = $repo->get_by_ids( array_keys( $labels ) );
		$usage  = ! empty( $args['with_usage'] );

		$out = array();
		foreach ( $labels as $id => $label ) {
			if ( '' !== $search && false === strpos( strtolower( $label ), $search ) ) {
				continue;
			}
			$row = array(
				'id'    => $id,
				'label' => $label,
				'css'   => isset( $items[ $id ] ) ? $this->css_of_class( $id, $items[ $id ] ) : '',
			);
			if ( $usage ) {
				$row['used_on'] = $this->pages_using( $id );
			}
			$out[] = $row;
		}

		return $this->json(
			array(
				'priority_note' => 'Listed from highest to lowest priority: when two classes on one element set the same property, the earlier one wins.',
				'count'         => count( $out ),
				'classes'       => $out,
			)
		);
	}

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function manage_global_classes( $args ) {
		$ops = $this->clean_operations( isset( $args['operations'] ) ? $args['operations'] : null );
		if ( is_wp_error( $ops ) ) {
			return DMCP_MCP_Server::tool_error( $ops->get_error_message() );
		}

		// Elementor's editor refuses odd class names; its bulk ability does not, so check them here.
		foreach ( $ops as $i => $op ) {
			if ( 'delete' === $op['action'] || ! isset( $op['label'] ) ) {
				continue;
			}
			$problem = self::label_problem( $op['label'] );
			if ( '' !== $problem ) {
				return DMCP_MCP_Server::tool_error( sprintf( /* translators: 1: number, 2: problem */ __( 'Nothing was changed. Operation %1$d: %2$s', 'digitalindo-mcp-claude' ), $i + 1, $problem ) );
			}
		}

		// Deleting a class strips its style from every element that uses it: only on purpose.
		$labels = self::classes_repository()->all_labels();
		if ( empty( $args['force'] ) ) {
			foreach ( $ops as $op ) {
				if ( 'delete' !== $op['action'] ) {
					continue;
				}
				$id = isset( $op['id'] ) && is_string( $op['id'] ) ? $op['id'] : (string) array_search( isset( $op['label'] ) ? $op['label'] : '', $labels, true );
				if ( '' === $id || ! isset( $labels[ $id ] ) ) {
					continue;
				}
				$pages = $this->pages_using( $id );
				if ( $pages ) {
					return DMCP_MCP_Server::tool_error(
						sprintf(
							/* translators: 1: class label, 2: id, 3: pages */
							__( 'Nothing was changed: the class "%1$s" (%2$s) is used on %3$s. Deleting it removes its style from those elements. If that is what you want, call again with force=true; otherwise remove it from the elements first (elementor_apply_global_classes).', 'digitalindo-mcp-claude' ),
							$labels[ $id ],
							$id,
							implode( ', ', array_map( function ( $p ) {
								return '"' . $p['title'] . '" (ID ' . $p['post_id'] . ')';
							}, $pages ) )
						)
					);
				}
			}
		}

		$ability = new \Elementor\Modules\Mcp\Abilities\Manage_Classes_Ability();

		return $this->report( $ability->execute( array( 'operations' => $ops ) ), $ops );
	}

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function apply_global_classes( $args ) {
		$post_id = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : 0;
		if ( ! $post_id || ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id does not point to a post.', 'digitalindo-mcp-claude' ) );
		}
		$element_ids = isset( $args['element_ids'] ) && is_array( $args['element_ids'] ) ? array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $args['element_ids'] ) ) ) ) : array();
		$add         = isset( $args['add'] ) && is_array( $args['add'] ) ? array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $args['add'] ) ) ) ) : array();
		$remove      = isset( $args['remove'] ) && is_array( $args['remove'] ) ? array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $args['remove'] ) ) ) ) : array();
		if ( ! $element_ids || ( ! $add && ! $remove ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Give element_ids and at least one class id in add or remove.', 'digitalindo-mcp-claude' ) );
		}
		if ( array_intersect( $add, $remove ) ) {
			return DMCP_MCP_Server::tool_error( __( 'The same class is in both add and remove.', 'digitalindo-mcp-claude' ) );
		}

		$known = self::classes_repository()->all_labels();
		foreach ( $add as $id ) {
			if ( ! isset( $known[ $id ] ) ) {
				return DMCP_MCP_Server::tool_error( sprintf( /* translators: %s: class id */ __( 'No global class "%s" (see elementor_list_global_classes).', 'digitalindo-mcp-claude' ), $id ) );
			}
		}

		$data    = DMCP_Elementor_Helper::get_data( $post_id );
		$changes = array();
		foreach ( $element_ids as $element_id ) {
			$el =& DMCP_Elementor_Helper::find_element_ref( $data, $element_id );
			if ( null === $el ) {
				return DMCP_MCP_Server::tool_error( sprintf( /* translators: %s: element id */ __( 'Element "%s" was not found on this page. Nothing was changed.', 'digitalindo-mcp-claude' ), $element_id ) );
			}
			if ( ! DMCP_Atomic::is_atomic_element( $el ) ) {
				return DMCP_MCP_Server::tool_error( sprintf( /* translators: %s: element id */ __( 'Element "%s" is not an Elementor 4 (atomic) element: Global Classes only work on those. Nothing was changed.', 'digitalindo-mcp-claude' ), $element_id ) );
			}

			$current = isset( $el['settings']['classes']['value'] ) && is_array( $el['settings']['classes']['value'] ) ? array_values( $el['settings']['classes']['value'] ) : array();
			$next    = array_values( array_diff( $current, $remove ) );
			foreach ( $add as $id ) {
				if ( ! in_array( $id, $next, true ) ) {
					$next[] = $id;
				}
			}
			if ( $next === $current ) {
				continue;
			}
			$changes[] = sprintf( '%s: %s → %s', $element_id, $current ? implode( ' ', $current ) : '(none)', $next ? implode( ' ', $next ) : '(none)' );
			if ( ! empty( $args['dry_run'] ) ) {
				unset( $el );
				continue;
			}
			$el['settings']['classes'] = array( '$$type' => 'classes', 'value' => $next );
			unset( $el );
		}

		if ( ! $changes ) {
			return DMCP_MCP_Server::tool_success( __( 'Nothing to change: those elements already have exactly that.', 'digitalindo-mcp-claude' ) );
		}
		if ( ! empty( $args['dry_run'] ) ) {
			return DMCP_MCP_Server::tool_success( __( "Dry run — nothing was saved. Would change:\n", 'digitalindo-mcp-claude' ) . implode( "\n", $changes ) );
		}

		DMCP_Elementor_Helper::save_data( $post_id, $data );

		return DMCP_MCP_Server::tool_success( sprintf( /* translators: 1: count, 2: post */ __( "Classes updated on %1\$d element(s) of post %2\$d:\n", 'digitalindo-mcp-claude' ), count( $changes ), $post_id ) . implode( "\n", $changes ) );
	}

	// ------------------------------------------------------------------
	// Variables
	// ------------------------------------------------------------------

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function list_variables( $args ) {
		$loaded = self::variables_service()->load();
		$data   = isset( $loaded['data'] ) && is_array( $loaded['data'] ) ? $loaded['data'] : array();
		$want   = isset( $args['type'] ) && is_string( $args['type'] ) ? $args['type'] : '';

		$out = array();
		foreach ( $data as $id => $variable ) {
			if ( ! is_array( $variable ) || ! empty( $variable['deleted'] ) ) {
				continue;
			}
			$type = isset( $variable['type'] ) ? (string) $variable['type'] : '';
			if ( '' !== $want && false === strpos( $type, $want ) ) {
				continue;
			}
			$out[] = array(
				'id'    => $id,
				'label' => isset( $variable['label'] ) ? $variable['label'] : '',
				'type'  => $type,
				'value' => isset( $variable['value'] ) ? $variable['value'] : '',
				'css'   => isset( $variable['label'] ) ? 'var(--' . $variable['label'] . ')' : '',
			);
		}

		return $this->json(
			array(
				'note'      => 'Use the css value in a class\'s CSS (elementor_manage_global_classes) to bind it to the variable.',
				'count'     => count( $out ),
				'variables' => $out,
			)
		);
	}

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function manage_variables( $args ) {
		$ops = $this->clean_operations( isset( $args['operations'] ) ? $args['operations'] : null );
		if ( is_wp_error( $ops ) ) {
			return DMCP_MCP_Server::tool_error( $ops->get_error_message() );
		}

		$ability = new \Elementor\Modules\Mcp\Abilities\Manage_Variable_Ability();

		return $this->report( $ability->execute( array( 'operations' => $ops ) ), $ops );
	}
}
