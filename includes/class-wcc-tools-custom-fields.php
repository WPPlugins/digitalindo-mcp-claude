<?php
/**
 * Custom field (post meta / term meta) CRUD tools for MCP — premium (Pro plan) feature.
 *
 * Tools: set_custom_field, get_custom_field, list_custom_fields, delete_custom_field,
 *        set_term_custom_field, get_term_custom_field, list_term_custom_fields, delete_term_custom_field
 *
 * Works on any post type (post, page, product, etc.) and any taxonomy term
 * (category, product_cat, brand, tag, etc.) — not tied to WooCommerce.
 *
 * Note: wc_set_custom_field (in DMCP_Tools_WooCommerce) remains available as a
 * legacy alias for set_custom_field, for backward compatibility.
 *
 * Gated behind an active Pro-or-higher plan license, per the plugin's pricing
 * (Custom fields are a Pro plan feature, not Agency-only). If the site does
 * not have a qualifying license, every method here returns an empty array so
 * zero tools are registered.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles post meta and term meta CRUD via MCP tools.
 */
class DMCP_Tools_CustomFields {

	/**
	 * Whether this site has a qualifying premium license (Pro plan or higher).
	 *
	 * @return bool
	 */
	private function is_available() {
		if ( ! function_exists( 'dmcp_fs' ) ) {
			return false;
		}

		// No $exact flag: is_plan('pro') is satisfied by Pro or any higher
		// tier (Agency), matching the "Pro plan or higher" intent above.
		// is_plan('pro', true) would require the plan to be exactly Pro,
		// silently excluding Agency customers.
		$available = dmcp_fs()->can_use_premium_code() && dmcp_fs()->is_plan( 'pro' );

		/**
		 * Filter whether custom field tools should be registered.
		 * Only honored when WP_DEBUG is on, so this cannot be used to bypass
		 * licensing on a production site — it exists purely for local testing.
		 *
		 * @param bool $available Default availability based on license/plan.
		 */
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$available = (bool) apply_filters( 'dmcp_custom_fields_available', $available );
		}

		return $available;
	}

	/**
	 * Return callable map: tool_name => callable.
	 *
	 * @return array
	 */
	public function get_tools() {
		if ( ! $this->is_available() ) {
			return array();
		}

		return array(
			'set_custom_field'         => array( $this, 'set_custom_field' ),
			'get_custom_field'         => array( $this, 'get_custom_field' ),
			'list_custom_fields'       => array( $this, 'list_custom_fields' ),
			'delete_custom_field'      => array( $this, 'delete_custom_field' ),
			'set_term_custom_field'    => array( $this, 'set_term_custom_field' ),
			'get_term_custom_field'    => array( $this, 'get_term_custom_field' ),
			'list_term_custom_fields'  => array( $this, 'list_term_custom_fields' ),
			'delete_term_custom_field' => array( $this, 'delete_term_custom_field' ),
		);
	}

	/**
	 * Return MCP tool definitions (schema) for tools/list.
	 *
	 * @return array
	 */
	public function get_tool_definitions() {
		if ( ! $this->is_available() ) {
			return array();
		}

		return array(
			array(
				'name'        => 'set_custom_field',
				'description' => 'Set (create or update) a custom field / post meta value on any post, page, or product. ACF-compatible — works with any meta key.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer', 'description' => 'Post ID.' ),
						'key'     => array( 'type' => 'string', 'description' => 'Meta/field key.' ),
						'value'   => array( 'description' => 'Field value. String, number, boolean, or array.' ),
						'allow_protected' => array( 'type' => 'boolean', 'description' => 'Required to touch keys starting with "_" (internal meta). Some critical internal keys (e.g. _elementor_data) can never be changed here. Default: false.' ),
					),
					'required' => array( 'post_id', 'key', 'value' ),
				),
			),
			array(
				'name'        => 'get_custom_field',
				'description' => 'Get the value of a single custom field on a post.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer', 'description' => 'Post ID.' ),
						'key'     => array( 'type' => 'string', 'description' => 'Meta/field key.' ),
					),
					'required' => array( 'post_id', 'key' ),
				),
			),
			array(
				'name'        => 'list_custom_fields',
				'description' => 'List all custom fields (post meta) set on a post. Internal WordPress/plugin meta keys (starting with "_") are omitted by default.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'          => array( 'type' => 'integer', 'description' => 'Post ID.' ),
						'include_internal' => array( 'type' => 'boolean', 'description' => 'Include internal "_"-prefixed meta keys too. Default: false.' ),
					),
					'required' => array( 'post_id' ),
				),
			),
			array(
				'name'        => 'delete_custom_field',
				'description' => 'Delete a custom field from a post.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer', 'description' => 'Post ID.' ),
						'key'     => array( 'type' => 'string', 'description' => 'Meta/field key to delete.' ),
						'allow_protected' => array( 'type' => 'boolean', 'description' => 'Required to touch keys starting with "_" (internal meta). Some critical internal keys (e.g. _elementor_data) can never be changed here. Default: false.' ),
					),
					'required' => array( 'post_id', 'key' ),
				),
			),
			array(
				'name'        => 'set_term_custom_field',
				'description' => 'Set (create or update) a custom field / term meta value on any taxonomy term — category, WooCommerce product category, product brand, tag, etc.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'term_id'  => array( 'type' => 'integer', 'description' => 'Term ID.' ),
						'taxonomy' => array( 'type' => 'string', 'description' => 'Taxonomy slug, e.g. "product_cat", "category", "product_brand".' ),
						'key'      => array( 'type' => 'string', 'description' => 'Meta/field key.' ),
						'value'    => array( 'description' => 'Field value. String, number, boolean, or array.' ),
						'allow_protected' => array( 'type' => 'boolean', 'description' => 'Required to touch keys starting with "_" (internal meta). Some critical internal keys (e.g. _elementor_data) can never be changed here. Default: false.' ),
					),
					'required' => array( 'term_id', 'taxonomy', 'key', 'value' ),
				),
			),
			array(
				'name'        => 'get_term_custom_field',
				'description' => 'Get the value of a single custom field on a taxonomy term.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'term_id'  => array( 'type' => 'integer', 'description' => 'Term ID.' ),
						'taxonomy' => array( 'type' => 'string', 'description' => 'Taxonomy slug.' ),
						'key'      => array( 'type' => 'string', 'description' => 'Meta/field key.' ),
					),
					'required' => array( 'term_id', 'taxonomy', 'key' ),
				),
			),
			array(
				'name'        => 'list_term_custom_fields',
				'description' => 'List all custom fields (term meta) set on a taxonomy term. Internal "_"-prefixed keys are omitted by default.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'term_id'          => array( 'type' => 'integer', 'description' => 'Term ID.' ),
						'taxonomy'         => array( 'type' => 'string', 'description' => 'Taxonomy slug.' ),
						'include_internal' => array( 'type' => 'boolean', 'description' => 'Include internal "_"-prefixed meta keys too. Default: false.' ),
					),
					'required' => array( 'term_id', 'taxonomy' ),
				),
			),
			array(
				'name'        => 'delete_term_custom_field',
				'description' => 'Delete a custom field from a taxonomy term.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'term_id'  => array( 'type' => 'integer', 'description' => 'Term ID.' ),
						'taxonomy' => array( 'type' => 'string', 'description' => 'Taxonomy slug.' ),
						'key'      => array( 'type' => 'string', 'description' => 'Meta/field key to delete.' ),
						'allow_protected' => array( 'type' => 'boolean', 'description' => 'Required to touch keys starting with "_" (internal meta). Some critical internal keys (e.g. _elementor_data) can never be changed here. Default: false.' ),
					),
					'required' => array( 'term_id', 'taxonomy', 'key' ),
				),
			),
		);
	}

	// -------------------------------------------------------------------------
	// Shared helpers
	// -------------------------------------------------------------------------

	/**
	 * Sanitize a meta value that may be a scalar or array.
	 *
	 * @param mixed $value Raw value.
	 * @return mixed Sanitized value.
	 */
	private function sanitize_value( $value ) {
		if ( is_string( $value ) ) {
			return DMCP_Content::sanitize_meta_string( $value );
		}
		if ( is_array( $value ) ) {
			return map_deep( $value, array( 'DMCP_Content', 'sanitize_meta_string' ) );
		}
		return $value;
	}

	/**
	 * Format a meta value for text output.
	 *
	 * @param mixed $value Meta value.
	 * @return string
	 */
	private function format_value( $value ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			return wp_json_encode( $value );
		}
		return (string) $value;
	}

	// -------------------------------------------------------------------------
	// Post meta
	// -------------------------------------------------------------------------

	/**
	 * Refuse writes/deletes to protected meta unless explicitly allowed.
	 *
	 * Keys starting with "_" are internal to WordPress or other plugins.
	 * A short list of them can corrupt the page or attachment if overwritten,
	 * so those are never writable here; the rest require allow_protected=true.
	 *
	 * @param string $key  Sanitised meta key.
	 * @param array  $args Tool arguments.
	 * @return string|null Error message, or null when the write may proceed.
	 */
	private function protected_key_error( $key, array $args ) {
		if ( '' === $key ) {
			return __( 'A valid meta key is required (letters, numbers, _ - . : only).', 'digitalindo-mcp-claude' );
		}

		if ( DMCP_MCP_Server::is_blocked_meta_key( $key ) ) {
			return sprintf(
				/* translators: %s: meta key */
				__( '"%s" is internal data that would corrupt the page if overwritten here. Use the dedicated tools (e.g. elementor_* tools) instead.', 'digitalindo-mcp-claude' ),
				$key
			);
		}

		if ( 0 === strpos( $key, '_' ) && empty( $args['allow_protected'] ) ) {
			return sprintf(
				/* translators: %s: meta key */
				__( '"%s" starts with "_" and is treated as internal meta. If you really mean to change it, repeat the call with allow_protected=true.', 'digitalindo-mcp-claude' ),
				$key
			);
		}

		return null;
	}

	/**
	 * @return string
	 */
	private function personal_meta_message() {
		return __( 'That field is a student\'s course record (WPLMS names it after the user ID). Claude cannot read or change it.', 'digitalindo-mcp-claude' );
	}

	/**
	 * WPLMS keeps a cached copy of each question; drop it after its fields change.
	 *
	 * @param int $post_id Post ID.
	 */
	private static function forget_question_cache( $post_id ) {
		if ( 'question' === get_post_type( $post_id ) && DMCP_Modules::integration_of( 'question' ) ) {
			delete_post_meta( $post_id, 'vibe_question_json' );
		}
	}

	/**
	 * Set a custom field on a post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function set_custom_field( $args ) {
		if ( empty( $args['post_id'] ) || ! isset( $args['key'] ) || ! isset( $args['value'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id, key, and value are required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );

		if ( ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}

		$key = DMCP_MCP_Server::sanitize_meta_key( $args['key'] );

		if ( DMCP_Modules::is_personal_meta( $post_id, $key ) ) {
			return DMCP_MCP_Server::tool_error( $this->personal_meta_message() );
		}

		$key_error = $this->protected_key_error( $key, $args );
		if ( null !== $key_error ) {
			return DMCP_MCP_Server::tool_error( $key_error );
		}
		update_post_meta( $post_id, $key, wp_slash( $this->sanitize_value( $args['value'] ) ) );
		self::forget_question_cache( $post_id );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: meta key, 2: post ID */
				__( 'Custom field "%1$s" set on post %2$d.', 'digitalindo-mcp-claude' ),
				$key,
				$post_id
			)
		);
	}

	/**
	 * Get a single custom field from a post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function get_custom_field( $args ) {
		if ( empty( $args['post_id'] ) || empty( $args['key'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id and key are required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );

		if ( ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}

		$key = DMCP_MCP_Server::sanitize_meta_key( $args['key'] );

		if ( DMCP_Modules::is_personal_meta( $post_id, $key ) ) {
			return DMCP_MCP_Server::tool_error( $this->personal_meta_message() );
		}

		if ( ! metadata_exists( 'post', $post_id, $key ) ) {
			return DMCP_MCP_Server::tool_success(
				sprintf( /* translators: %s: meta key */ __( 'Custom field "%s" is not set on this post.', 'digitalindo-mcp-claude' ), $key )
			);
		}

		$value = get_post_meta( $post_id, $key, true );

		return DMCP_MCP_Server::tool_success(
			sprintf( '%s: %s', $key, $this->format_value( $value ) )
		);
	}

	/**
	 * List all custom fields on a post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function list_custom_fields( $args ) {
		if ( empty( $args['post_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );

		if ( ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}

		$include_internal = ! empty( $args['include_internal'] );
		$all_meta         = get_post_meta( $post_id );

		$lines = array();
		foreach ( $all_meta as $key => $values ) {
			if ( ! $include_internal && 0 === strpos( $key, '_' ) ) {
				continue;
			}
			if ( DMCP_Modules::is_personal_meta( $post_id, (string) $key ) ) {
				continue;
			}
			$value = maybe_unserialize( $values[0] ?? '' );
			$lines[] = sprintf( '%s: %s', $key, $this->format_value( $value ) );
		}

		if ( empty( $lines ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No custom fields found on this post.', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	/**
	 * Delete a custom field from a post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function delete_custom_field( $args ) {
		if ( empty( $args['post_id'] ) || empty( $args['key'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id and key are required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );

		if ( ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}

		$key = DMCP_MCP_Server::sanitize_meta_key( $args['key'] );

		if ( DMCP_Modules::is_personal_meta( $post_id, $key ) ) {
			return DMCP_MCP_Server::tool_error( $this->personal_meta_message() );
		}

		$key_error = $this->protected_key_error( $key, $args );
		if ( null !== $key_error ) {
			return DMCP_MCP_Server::tool_error( $key_error );
		}

		if ( ! metadata_exists( 'post', $post_id, $key ) ) {
			return DMCP_MCP_Server::tool_error(
				sprintf( /* translators: %s: meta key */ __( 'Custom field "%s" is not set on this post.', 'digitalindo-mcp-claude' ), $key )
			);
		}

		delete_post_meta( $post_id, $key );
		self::forget_question_cache( $post_id );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: meta key, 2: post ID */
				__( 'Custom field "%1$s" deleted from post %2$d.', 'digitalindo-mcp-claude' ),
				$key,
				$post_id
			)
		);
	}

	// -------------------------------------------------------------------------
	// Term meta
	// -------------------------------------------------------------------------

	/**
	 * Set a custom field on a taxonomy term.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function set_term_custom_field( $args ) {
		if ( empty( $args['term_id'] ) || empty( $args['taxonomy'] ) || ! isset( $args['key'] ) || ! isset( $args['value'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'term_id, taxonomy, key, and value are required.', 'digitalindo-mcp-claude' ) );
		}

		$term_id  = absint( $args['term_id'] );
		$taxonomy = sanitize_key( $args['taxonomy'] );

		if ( ! get_term( $term_id, $taxonomy ) || is_wp_error( get_term( $term_id, $taxonomy ) ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Term not found for that taxonomy.', 'digitalindo-mcp-claude' ) );
		}

		$key = DMCP_MCP_Server::sanitize_meta_key( $args['key'] );

		$key_error = $this->protected_key_error( $key, $args );
		if ( null !== $key_error ) {
			return DMCP_MCP_Server::tool_error( $key_error );
		}
		update_term_meta( $term_id, $key, wp_slash( $this->sanitize_value( $args['value'] ) ) );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: meta key, 2: term ID */
				__( 'Custom field "%1$s" set on term %2$d.', 'digitalindo-mcp-claude' ),
				$key,
				$term_id
			)
		);
	}

	/**
	 * Get a single custom field from a taxonomy term.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function get_term_custom_field( $args ) {
		if ( empty( $args['term_id'] ) || empty( $args['taxonomy'] ) || empty( $args['key'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'term_id, taxonomy, and key are required.', 'digitalindo-mcp-claude' ) );
		}

		$term_id  = absint( $args['term_id'] );
		$taxonomy = sanitize_key( $args['taxonomy'] );

		if ( ! get_term( $term_id, $taxonomy ) || is_wp_error( get_term( $term_id, $taxonomy ) ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Term not found for that taxonomy.', 'digitalindo-mcp-claude' ) );
		}

		$key = DMCP_MCP_Server::sanitize_meta_key( $args['key'] );

		if ( ! metadata_exists( 'term', $term_id, $key ) ) {
			return DMCP_MCP_Server::tool_success(
				sprintf( /* translators: %s: meta key */ __( 'Custom field "%s" is not set on this term.', 'digitalindo-mcp-claude' ), $key )
			);
		}

		$value = get_term_meta( $term_id, $key, true );

		return DMCP_MCP_Server::tool_success(
			sprintf( '%s: %s', $key, $this->format_value( $value ) )
		);
	}

	/**
	 * List all custom fields on a taxonomy term.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function list_term_custom_fields( $args ) {
		if ( empty( $args['term_id'] ) || empty( $args['taxonomy'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'term_id and taxonomy are required.', 'digitalindo-mcp-claude' ) );
		}

		$term_id  = absint( $args['term_id'] );
		$taxonomy = sanitize_key( $args['taxonomy'] );

		if ( ! get_term( $term_id, $taxonomy ) || is_wp_error( get_term( $term_id, $taxonomy ) ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Term not found for that taxonomy.', 'digitalindo-mcp-claude' ) );
		}

		$include_internal = ! empty( $args['include_internal'] );
		$all_meta         = get_term_meta( $term_id );

		$lines = array();
		foreach ( $all_meta as $key => $values ) {
			if ( ! $include_internal && 0 === strpos( $key, '_' ) ) {
				continue;
			}
			$value   = maybe_unserialize( $values[0] ?? '' );
			$lines[] = sprintf( '%s: %s', $key, $this->format_value( $value ) );
		}

		if ( empty( $lines ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No custom fields found on this term.', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	/**
	 * Delete a custom field from a taxonomy term.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function delete_term_custom_field( $args ) {
		if ( empty( $args['term_id'] ) || empty( $args['taxonomy'] ) || empty( $args['key'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'term_id, taxonomy, and key are required.', 'digitalindo-mcp-claude' ) );
		}

		$term_id  = absint( $args['term_id'] );
		$taxonomy = sanitize_key( $args['taxonomy'] );

		if ( ! get_term( $term_id, $taxonomy ) || is_wp_error( get_term( $term_id, $taxonomy ) ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Term not found for that taxonomy.', 'digitalindo-mcp-claude' ) );
		}

		$key = DMCP_MCP_Server::sanitize_meta_key( $args['key'] );

		$key_error = $this->protected_key_error( $key, $args );
		if ( null !== $key_error ) {
			return DMCP_MCP_Server::tool_error( $key_error );
		}

		if ( ! metadata_exists( 'term', $term_id, $key ) ) {
			return DMCP_MCP_Server::tool_error(
				sprintf( /* translators: %s: meta key */ __( 'Custom field "%s" is not set on this term.', 'digitalindo-mcp-claude' ), $key )
			);
		}

		delete_term_meta( $term_id, $key );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: meta key, 2: term ID */
				__( 'Custom field "%1$s" deleted from term %2$d.', 'digitalindo-mcp-claude' ),
				$key,
				$term_id
			)
		);
	}
}
