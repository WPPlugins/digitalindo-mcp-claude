<?php
/**
 * Taxonomy tools for MCP — categories and tags.
 *
 * Tools: create_category, list_categories, create_tag, list_tags,
 *        assign_categories, assign_tags
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles category and tag management via MCP tools.
 */
class DMCP_Tools_Taxonomies {

	/**
	 * Return callable map: tool_name => callable.
	 *
	 * @return array
	 */
	public function get_tools() {
		return array(
			'create_category'    => array( $this, 'create_category' ),
			'list_categories'    => array( $this, 'list_categories' ),
			'create_tag'         => array( $this, 'create_tag' ),
			'list_tags'          => array( $this, 'list_tags' ),
			'assign_categories'  => array( $this, 'assign_categories' ),
			'assign_tags'        => array( $this, 'assign_tags' ),
		);
	}

	/**
	 * Return MCP tool definitions (schema) for tools/list.
	 *
	 * @return array
	 */
	public function get_tool_definitions() {
		return array(
			array(
				'name'        => 'create_category',
				'description' => 'Create a new WordPress category. Returns the new category ID.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'name'        => array( 'type' => 'string', 'description' => 'Category name.' ),
						'slug'        => array( 'type' => 'string', 'description' => 'Category slug (auto-generated if empty).' ),
						'description' => array( 'type' => 'string', 'description' => 'Category description (HTML allowed, e.g. headings, lists, links).' ),
						'parent'      => array( 'type' => 'integer', 'description' => 'Parent category ID (for subcategories).' ),
					),
					'required' => array( 'name' ),
				),
			),
			array(
				'name'        => 'list_categories',
				'description' => 'List all WordPress categories.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'hide_empty' => array( 'type' => 'boolean', 'description' => 'Hide categories with no posts. Default: false.' ),
						'search'     => array( 'type' => 'string', 'description' => 'Search categories by name.' ),
					),
				),
			),
			array(
				'name'        => 'create_tag',
				'description' => 'Create a new WordPress tag. Returns the new tag ID.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'name'        => array( 'type' => 'string', 'description' => 'Tag name.' ),
						'slug'        => array( 'type' => 'string', 'description' => 'Tag slug (auto-generated if empty).' ),
						'description' => array( 'type' => 'string', 'description' => 'Tag description (HTML allowed, e.g. headings, lists, links).' ),
					),
					'required' => array( 'name' ),
				),
			),
			array(
				'name'        => 'list_tags',
				'description' => 'List all WordPress tags.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'hide_empty' => array( 'type' => 'boolean', 'description' => 'Hide unused tags. Default: false.' ),
						'search'     => array( 'type' => 'string', 'description' => 'Search tags by name.' ),
					),
				),
			),
			array(
				'name'        => 'assign_categories',
				'description' => 'Assign categories to a post (replaces existing categories).',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'     => array( 'type' => 'integer', 'description' => 'Post ID.' ),
						'category_ids' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Array of category IDs.' ),
					),
					'required' => array( 'post_id', 'category_ids' ),
				),
			),
			array(
				'name'        => 'assign_tags',
				'description' => 'Assign tags to a post. Use append=true to add to existing tags.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer', 'description' => 'Post ID.' ),
						'tag_ids' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Array of tag IDs.' ),
						'append'  => array( 'type' => 'boolean', 'description' => 'Append to existing tags. Default: false (replace).' ),
					),
					'required' => array( 'post_id', 'tag_ids' ),
				),
			),
		);
	}

	// -------------------------------------------------------------------------
	// Categories
	// -------------------------------------------------------------------------

	/**
	 * Create a new category.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function create_category( $args ) {
		if ( empty( $args['name'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'name is required.', 'digitalindo-mcp-claude' ) );
		}

		$term_args = array(
			'description' => isset( $args['description'] ) ? (string) $args['description'] : '',
			'parent'      => isset( $args['parent'] ) ? absint( $args['parent'] ) : 0,
		);

		if ( ! empty( $args['slug'] ) ) {
			$term_args['slug'] = sanitize_title( $args['slug'] );
		}

		// DMCP_Content sanitises the HTML and guarantees it is stored as sanitised
		// (core and third-party filters on term descriptions are bypassed safely).
		$result = DMCP_Content::insert_term( sanitize_text_field( $args['name'] ), 'category', $term_args );

		if ( is_wp_error( $result ) ) {
			// If term exists, return existing ID.
			if ( 'term_exists' === $result->get_error_code() ) {
				$existing_id = $result->get_error_data();
				$term        = get_term( $existing_id, 'category' );
				return DMCP_MCP_Server::tool_success(
					sprintf(
						/* translators: 1: category name, 2: ID */
						__( 'Category "%1$s" already exists. ID: %2$d', 'digitalindo-mcp-claude' ),
						$term ? $term->name : $args['name'],
						$existing_id
					)
				);
			}
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: category name, 2: ID */
				__( 'Category "%1$s" created. ID: %2$d', 'digitalindo-mcp-claude' ),
				sanitize_text_field( $args['name'] ),
				$result['term_id']
			)
		);
	}

	/**
	 * List all categories.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function list_categories( $args ) {
		$query = array(
			'taxonomy'   => 'category',
			'hide_empty' => ! empty( $args['hide_empty'] ),
		);

		if ( ! empty( $args['search'] ) ) {
			$query['search'] = sanitize_text_field( $args['search'] );
		}

		$terms = get_terms( $query );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No categories found.', 'digitalindo-mcp-claude' ) );
		}

		$lines = array();
		foreach ( $terms as $term ) {
			$parent = $term->parent ? " (parent: {$term->parent})" : '';
			$lines[] = sprintf( '[%d] %s — slug: %s — count: %d%s', $term->term_id, $term->name, $term->slug, $term->count, $parent );
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	// -------------------------------------------------------------------------
	// Tags
	// -------------------------------------------------------------------------

	/**
	 * Create a new tag.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function create_tag( $args ) {
		if ( empty( $args['name'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'name is required.', 'digitalindo-mcp-claude' ) );
		}

		$term_args = array(
			'description' => isset( $args['description'] ) ? (string) $args['description'] : '',
		);

		if ( ! empty( $args['slug'] ) ) {
			$term_args['slug'] = sanitize_title( $args['slug'] );
		}

		$result = DMCP_Content::insert_term( sanitize_text_field( $args['name'] ), 'post_tag', $term_args );

		if ( is_wp_error( $result ) ) {
			if ( 'term_exists' === $result->get_error_code() ) {
				$existing_id = $result->get_error_data();
				return DMCP_MCP_Server::tool_success(
					sprintf(
						/* translators: 1: tag name, 2: ID */
						__( 'Tag "%1$s" already exists. ID: %2$d', 'digitalindo-mcp-claude' ),
						sanitize_text_field( $args['name'] ),
						$existing_id
					)
				);
			}
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: tag name, 2: ID */
				__( 'Tag "%1$s" created. ID: %2$d', 'digitalindo-mcp-claude' ),
				sanitize_text_field( $args['name'] ),
				$result['term_id']
			)
		);
	}

	/**
	 * List all tags.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function list_tags( $args ) {
		$query = array(
			'taxonomy'   => 'post_tag',
			'hide_empty' => ! empty( $args['hide_empty'] ),
		);

		if ( ! empty( $args['search'] ) ) {
			$query['search'] = sanitize_text_field( $args['search'] );
		}

		$terms = get_terms( $query );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No tags found.', 'digitalindo-mcp-claude' ) );
		}

		$lines = array();
		foreach ( $terms as $term ) {
			$lines[] = sprintf( '[%d] %s — slug: %s — count: %d', $term->term_id, $term->name, $term->slug, $term->count );
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	// -------------------------------------------------------------------------
	// Assign
	// -------------------------------------------------------------------------

	/**
	 * Assign categories to a post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function assign_categories( $args ) {
		if ( empty( $args['post_id'] ) || empty( $args['category_ids'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id and category_ids are required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );
		$ids     = array_map( 'absint', (array) $args['category_ids'] );

		if ( ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}

		$missing = $this->missing_term_ids( $ids, 'category' );
		if ( $missing ) {
			return DMCP_MCP_Server::tool_error( $this->missing_terms_message( $missing, 'category' ) );
		}

		$result = wp_set_post_categories( $post_id, $ids );

		if ( is_wp_error( $result ) ) {
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: category IDs, 2: post ID */
				__( 'Categories [%1$s] assigned to post %2$d.', 'digitalindo-mcp-claude' ),
				implode( ', ', $ids ),
				$post_id
			)
		);
	}

	/**
	 * Assign tags to a post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function assign_tags( $args ) {
		if ( empty( $args['post_id'] ) || empty( $args['tag_ids'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id and tag_ids are required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );
		$ids     = array_map( 'absint', (array) $args['tag_ids'] );
		$append  = ! empty( $args['append'] );

		if ( ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}

		$missing = $this->missing_term_ids( $ids, 'post_tag' );
		if ( $missing ) {
			return DMCP_MCP_Server::tool_error( $this->missing_terms_message( $missing, 'post_tag' ) );
		}

		$result = wp_set_post_tags( $post_id, $ids, $append );

		if ( is_wp_error( $result ) ) {
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: tag IDs, 2: post ID */
				__( 'Tags [%1$s] assigned to post %2$d.', 'digitalindo-mcp-claude' ),
				implode( ', ', $ids ),
				$post_id
			)
		);
	}

	/**
	 * IDs that are not terms of the given taxonomy. WordPress silently skips
	 * unknown IDs, which would make a "success" message untrue.
	 *
	 * @param int[]  $ids      Term IDs.
	 * @param string $taxonomy Taxonomy slug.
	 * @return int[]
	 */
	private function missing_term_ids( array $ids, $taxonomy ) {
		$missing = array();
		foreach ( $ids as $id ) {
			$term = $id ? get_term( $id, $taxonomy ) : null;
			if ( ! $term || is_wp_error( $term ) ) {
				$missing[] = $id;
			}
		}

		return $missing;
	}

	/**
	 * Error text for IDs that do not exist.
	 *
	 * @param int[]  $missing  Unknown IDs.
	 * @param string $taxonomy Taxonomy slug.
	 * @return string
	 */
	private function missing_terms_message( array $missing, $taxonomy ) {
		return sprintf(
			/* translators: 1: term IDs, 2: taxonomy slug */
			__( 'Term ID(s) %1$s do not exist in "%2$s". Nothing was changed.', 'digitalindo-mcp-claude' ),
			implode( ', ', $missing ),
			$taxonomy
		);
	}
}
