<?php
/**
 * Generic taxonomy-term tools — list, read, create, update, delete and assign
 * terms of any public taxonomy: categories, tags, WooCommerce product
 * categories / tags / Brands, product attributes, and custom taxonomies from
 * other plugins.
 *
 * Product taxonomies (anything attached to the `product` post type) are part of
 * the WooCommerce tool set and need the same plan as the wc_* tools.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DMCP_Tools_Terms
 */
class DMCP_Tools_Terms {

	/**
	 * Return callable map: tool_name => callable.
	 *
	 * @return array
	 */
	public function get_tools() {
		return array(
			'list_taxonomies' => array( $this, 'list_taxonomies' ),
			'list_terms'      => array( $this, 'list_terms' ),
			'get_term'        => array( $this, 'get_term' ),
			'create_term'     => array( $this, 'create_term' ),
			'update_term'     => array( $this, 'update_term' ),
			'delete_term'     => array( $this, 'delete_term' ),
			'assign_terms'    => array( $this, 'assign_terms' ),
		);
	}

	/**
	 * Return MCP tool definitions (schema) for tools/list.
	 *
	 * @return array
	 */
	public function get_tool_definitions() {
		$taxonomy = array( 'type' => 'string', 'description' => 'Taxonomy slug, e.g. "category", "post_tag", "product_cat", "product_tag", "product_brand" (WooCommerce Brands). Use list_taxonomies to discover the exact slug on this site.' );

		return array(
			array(
				'name'        => 'list_taxonomies',
				'description' => 'List the taxonomies available on this site (categories, tags, WooCommerce product categories/tags/Brands, product attributes, and custom taxonomies from other plugins) with the content types they apply to. Use this first to find the right taxonomy slug, e.g. for brands.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => new stdClass(),
				),
			),
			array(
				'name'        => 'list_terms',
				'description' => 'List terms of any taxonomy, including each term\'s ID, slug, parent, post count and a short description preview.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'taxonomy'   => $taxonomy,
						'search'     => array( 'type' => 'string', 'description' => 'Search terms by name.' ),
						'parent'     => array( 'type' => 'integer', 'description' => 'Only children of this term ID; 0 for top-level terms only. Omit for all.' ),
						'hide_empty' => array( 'type' => 'boolean', 'description' => 'Hide terms with no items. Default: false.' ),
						'per_page'   => array( 'type' => 'integer', 'description' => 'Terms per page (max 200). Default: 50.' ),
						'page'       => array( 'type' => 'integer', 'description' => 'Page number. Default: 1.' ),
					),
					'required' => array( 'taxonomy' ),
				),
			),
			array(
				'name'        => 'get_term',
				'description' => 'Get everything about one term: name, slug, parent, count, link, image (if any) and the FULL description exactly as stored (HTML). Read this before editing a description.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'term_id'  => array( 'type' => 'integer', 'description' => 'Term ID.' ),
						'taxonomy' => $taxonomy,
					),
					'required' => array( 'term_id', 'taxonomy' ),
				),
			),
			array(
				'name'        => 'create_term',
				'description' => 'Create a term in any taxonomy (a category, tag, WooCommerce product category or Brand, ...). The description may contain HTML (headings, lists, links, tables, images; scripts/styles are removed). Returns the new term ID; if the name already exists, returns the existing ID.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'taxonomy'    => $taxonomy,
						'name'        => array( 'type' => 'string', 'description' => 'Term name.' ),
						'slug'        => array( 'type' => 'string', 'description' => 'Slug (auto-generated if empty).' ),
						'description' => array( 'type' => 'string', 'description' => 'Description (HTML allowed, e.g. headings, lists, links).' ),
						'parent'      => array( 'type' => 'integer', 'description' => 'Parent term ID (hierarchical taxonomies only).' ),
						'image_url'   => array( 'type' => 'string', 'description' => 'Image URL to download and set as the term thumbnail (WooCommerce product categories and Brands).' ),
					),
					'required' => array( 'taxonomy', 'name' ),
				),
			),
			array(
				'name'        => 'update_term',
				'description' => 'Update a term in any taxonomy. Only the fields you pass are changed. To edit part of a description, read it with get_term, change what you need, and send the whole description back.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'term_id'     => array( 'type' => 'integer', 'description' => 'Term ID.' ),
						'taxonomy'    => $taxonomy,
						'name'        => array( 'type' => 'string', 'description' => 'New name.' ),
						'slug'        => array( 'type' => 'string', 'description' => 'New slug.' ),
						'description' => array( 'type' => 'string', 'description' => 'New description (HTML allowed). Empty string clears it.' ),
						'parent'      => array( 'type' => 'integer', 'description' => 'New parent term ID; 0 makes it top-level (hierarchical taxonomies only).' ),
						'image_url'   => array( 'type' => 'string', 'description' => 'Image URL to download and set as the new term thumbnail (WooCommerce product categories and Brands).' ),
					),
					'required' => array( 'term_id', 'taxonomy' ),
				),
			),
			array(
				'name'        => 'delete_term',
				'description' => 'Permanently delete a term from any taxonomy. Items that used it are not deleted, only unassigned (the default category cannot be deleted).',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'term_id'  => array( 'type' => 'integer', 'description' => 'Term ID.' ),
						'taxonomy' => $taxonomy,
					),
					'required' => array( 'term_id', 'taxonomy' ),
				),
			),
			array(
				'name'        => 'assign_terms',
				'description' => 'Set which terms of a taxonomy a post, page or product belongs to — for example assign a WooCommerce Brand to a product, or a custom taxonomy term to any post. Replaces the existing terms of that taxonomy unless append=true; an empty term_ids list removes them all.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'  => array( 'type' => 'integer', 'description' => 'Post, page or product ID.' ),
						'taxonomy' => $taxonomy,
						'term_ids' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Term IDs to assign.' ),
						'append'   => array( 'type' => 'boolean', 'description' => 'Add to the existing terms instead of replacing them. Default: false.' ),
					),
					'required' => array( 'post_id', 'taxonomy', 'term_ids' ),
				),
			),
		);
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Whether a taxonomy may be managed with these tools.
	 *
	 * @param WP_Taxonomy $tax Taxonomy object.
	 * @return bool
	 */
	private function is_manageable( $tax ) {
		if ( in_array( $tax->name, array( 'nav_menu', 'link_category', 'post_format' ), true ) ) {
			return false;
		}

		return ! empty( $tax->public ) || ( 0 === strpos( $tax->name, 'pa_' ) && ! empty( $tax->show_ui ) );
	}

	/**
	 * Whether a taxonomy belongs to WooCommerce products (needs the WooCommerce plan).
	 *
	 * @param WP_Taxonomy $tax Taxonomy object.
	 * @return bool
	 */
	private function is_product_taxonomy( $tax ) {
		return (bool) array_intersect( (array) $tax->object_type, array( 'product', 'product_variation' ) );
	}

	/**
	 * Resolve and validate a taxonomy slug for use by a tool.
	 *
	 * @param mixed $slug Raw slug.
	 * @return WP_Taxonomy|string Taxonomy object, or an error message.
	 */
	private function resolve_taxonomy( $slug ) {
		$slug = sanitize_key( (string) $slug );
		$tax  = $slug ? get_taxonomy( $slug ) : false;

		if ( ! $tax || ! $this->is_manageable( $tax ) ) {
			return sprintf(
				/* translators: %s: taxonomy slug */
				__( 'Unknown or unsupported taxonomy "%s". Use list_taxonomies to see what is available.', 'digitalindo-mcp-claude' ),
				$slug
			);
		}

		if ( $this->is_product_taxonomy( $tax ) && ! $this->woo_licensed() ) {
			return __( 'WooCommerce product taxonomies (product categories, tags, brands, attributes) require WooCommerce and the Agency plan.', 'digitalindo-mcp-claude' );
		}

		return $tax;
	}

	/**
	 * @return bool
	 */
	private function woo_licensed() {
		if ( ! class_exists( 'DMCP_Tools_WooCommerce' ) ) {
			return false;
		}

		$woo = new DMCP_Tools_WooCommerce();

		return $woo->is_licensed();
	}

	/**
	 * Fetch a term and make sure it belongs to the taxonomy.
	 *
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Taxonomy slug.
	 * @return WP_Term|false
	 */
	private function find_term( $term_id, $taxonomy ) {
		$term = get_term( absint( $term_id ), $taxonomy );

		return ( $term && ! is_wp_error( $term ) ) ? $term : false;
	}

	/**
	 * Taxonomies whose term thumbnail is stored in the `thumbnail_id` term meta.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @return bool
	 */
	private function supports_image( $taxonomy ) {
		return in_array( $taxonomy, array( 'product_cat', 'product_brand' ), true );
	}

	/**
	 * Download an image and attach it as the term thumbnail.
	 *
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Taxonomy slug.
	 * @param string $url      Image URL.
	 * @return string Empty string on success, otherwise a note describing the problem.
	 */
	private function set_term_image( $term_id, $taxonomy, $url ) {
		if ( ! $this->supports_image( $taxonomy ) ) {
			return "\n" . __( 'Note: image_url was ignored — only WooCommerce product categories and Brands have a thumbnail.', 'digitalindo-mcp-claude' );
		}

		$attachment_id = DMCP_Image_Helper::sideload( esc_url_raw( $url ) );

		if ( is_wp_error( $attachment_id ) ) {
			return "\n" . sprintf(
				/* translators: %s: error message */
				__( 'Note: the image could not be set (%s).', 'digitalindo-mcp-claude' ),
				$attachment_id->get_error_message()
			);
		}

		update_term_meta( $term_id, 'thumbnail_id', $attachment_id );

		return '';
	}

	// -------------------------------------------------------------------------
	// Tools
	// -------------------------------------------------------------------------

	/**
	 * List available taxonomies.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function list_taxonomies( $args ) {
		$lines = array();

		foreach ( get_taxonomies( array(), 'objects' ) as $tax ) {
			if ( ! $this->is_manageable( $tax ) ) {
				continue;
			}
			if ( $this->is_product_taxonomy( $tax ) && ! $this->woo_licensed() ) {
				continue;
			}

			$count   = wp_count_terms( array( 'taxonomy' => $tax->name, 'hide_empty' => false ) );
			$lines[] = sprintf(
				'%s — %s — applies to: %s — %s — %d terms',
				$tax->name,
				$tax->label,
				implode( ', ', (array) $tax->object_type ),
				$tax->hierarchical ? 'hierarchical' : 'flat',
				is_wp_error( $count ) ? 0 : (int) $count
			);
		}

		if ( empty( $lines ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No manageable taxonomies found.', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	/**
	 * List terms.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function list_terms( $args ) {
		$tax = $this->resolve_taxonomy( isset( $args['taxonomy'] ) ? $args['taxonomy'] : '' );
		if ( is_string( $tax ) ) {
			return DMCP_MCP_Server::tool_error( $tax );
		}

		$per_page = isset( $args['per_page'] ) ? max( 1, min( 200, absint( $args['per_page'] ) ) ) : 50;
		$page     = isset( $args['page'] ) ? max( 1, absint( $args['page'] ) ) : 1;

		$query = array(
			'taxonomy'   => $tax->name,
			'hide_empty' => ! empty( $args['hide_empty'] ),
			'number'     => $per_page,
			'offset'     => ( $page - 1 ) * $per_page,
			'orderby'    => 'name',
		);

		if ( ! empty( $args['search'] ) ) {
			$query['search'] = sanitize_text_field( $args['search'] );
		}
		if ( isset( $args['parent'] ) ) {
			$query['parent'] = absint( $args['parent'] );
		}

		$terms = get_terms( $query );

		if ( is_wp_error( $terms ) ) {
			return DMCP_MCP_Server::tool_error( $terms->get_error_message() );
		}
		if ( empty( $terms ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No terms found.', 'digitalindo-mcp-claude' ) );
		}

		$total = wp_count_terms( array_diff_key( $query, array( 'number' => 1, 'offset' => 1, 'orderby' => 1 ) ) );
		$lines = array();

		foreach ( $terms as $term ) {
			$preview = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $term->description ) ) );
			$lines[] = sprintf(
				'[%d] %s — slug: %s — parent: %d — count: %d%s',
				$term->term_id,
				$term->name,
				$term->slug,
				$term->parent,
				$term->count,
				'' !== $preview ? ' — ' . mb_strimwidth( $preview, 0, 80, '…' ) : ''
			);
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: shown, 2: total, 3: page */
				__( "Showing %1\$d of %2\$d terms (page %3\$d):\n\n", 'digitalindo-mcp-claude' ),
				count( $lines ),
				is_wp_error( $total ) ? count( $lines ) : (int) $total,
				$page
			) . implode( "\n", $lines )
		);
	}

	/**
	 * Get one term in full.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function get_term( $args ) {
		$tax = $this->resolve_taxonomy( isset( $args['taxonomy'] ) ? $args['taxonomy'] : '' );
		if ( is_string( $tax ) ) {
			return DMCP_MCP_Server::tool_error( $tax );
		}

		$term = $this->find_term( isset( $args['term_id'] ) ? $args['term_id'] : 0, $tax->name );
		if ( ! $term ) {
			return DMCP_MCP_Server::tool_error( __( 'Term not found in that taxonomy.', 'digitalindo-mcp-claude' ) );
		}

		$image = '';
		if ( $this->supports_image( $tax->name ) ) {
			$thumb = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			$image = $thumb ? wp_get_attachment_url( $thumb ) : '';
		}

		$link = get_term_link( $term );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				"ID: %d\nTaxonomy: %s\nName: %s\nSlug: %s\nParent: %d\nCount: %d\nURL: %s\nImage: %s\n\nDescription:\n%s",
				$term->term_id,
				$term->taxonomy,
				$term->name,
				$term->slug,
				$term->parent,
				$term->count,
				is_wp_error( $link ) ? '' : $link,
				$image ? $image : '(none)',
				$term->description
			)
		);
	}

	/**
	 * Create a term.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function create_term( $args ) {
		$tax = $this->resolve_taxonomy( isset( $args['taxonomy'] ) ? $args['taxonomy'] : '' );
		if ( is_string( $tax ) ) {
			return DMCP_MCP_Server::tool_error( $tax );
		}

		if ( empty( $args['name'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'name is required.', 'digitalindo-mcp-claude' ) );
		}

		$term_args = array(
			'description' => isset( $args['description'] ) ? (string) $args['description'] : '',
		);

		if ( ! empty( $args['slug'] ) ) {
			$term_args['slug'] = sanitize_title( $args['slug'] );
		}

		if ( isset( $args['parent'] ) && absint( $args['parent'] ) ) {
			if ( ! $tax->hierarchical ) {
				return DMCP_MCP_Server::tool_error( __( 'This taxonomy is not hierarchical, so it has no parent terms.', 'digitalindo-mcp-claude' ) );
			}
			if ( ! $this->find_term( $args['parent'], $tax->name ) ) {
				return DMCP_MCP_Server::tool_error( __( 'Parent term not found in that taxonomy.', 'digitalindo-mcp-claude' ) );
			}
			$term_args['parent'] = absint( $args['parent'] );
		}

		$name   = sanitize_text_field( $args['name'] );
		$result = DMCP_Content::insert_term( $name, $tax->name, $term_args );

		if ( is_wp_error( $result ) ) {
			if ( 'term_exists' === $result->get_error_code() ) {
				return DMCP_MCP_Server::tool_success(
					sprintf(
						/* translators: 1: taxonomy label, 2: name, 3: ID */
						__( '%1$s "%2$s" already exists. ID: %3$d', 'digitalindo-mcp-claude' ),
						$tax->labels->singular_name,
						$name,
						(int) $result->get_error_data()
					)
				);
			}
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		$note = ! empty( $args['image_url'] ) ? $this->set_term_image( $result['term_id'], $tax->name, $args['image_url'] ) : '';

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: taxonomy label, 2: name, 3: ID */
				__( '%1$s "%2$s" created. ID: %3$d', 'digitalindo-mcp-claude' ),
				$tax->labels->singular_name,
				$name,
				$result['term_id']
			) . $note
		);
	}

	/**
	 * Update a term.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function update_term( $args ) {
		$tax = $this->resolve_taxonomy( isset( $args['taxonomy'] ) ? $args['taxonomy'] : '' );
		if ( is_string( $tax ) ) {
			return DMCP_MCP_Server::tool_error( $tax );
		}

		$term = $this->find_term( isset( $args['term_id'] ) ? $args['term_id'] : 0, $tax->name );
		if ( ! $term ) {
			return DMCP_MCP_Server::tool_error( __( 'Term not found in that taxonomy.', 'digitalindo-mcp-claude' ) );
		}

		$term_args = array();

		if ( isset( $args['name'] ) ) {
			$term_args['name'] = sanitize_text_field( $args['name'] );
		}
		if ( isset( $args['slug'] ) ) {
			$term_args['slug'] = sanitize_title( $args['slug'] );
		}
		if ( isset( $args['description'] ) ) {
			$term_args['description'] = (string) $args['description'];
		}
		if ( isset( $args['parent'] ) ) {
			$parent = absint( $args['parent'] );
			if ( $parent ) {
				if ( ! $tax->hierarchical ) {
					return DMCP_MCP_Server::tool_error( __( 'This taxonomy is not hierarchical, so it has no parent terms.', 'digitalindo-mcp-claude' ) );
				}
				if ( $parent === (int) $term->term_id || ! $this->find_term( $parent, $tax->name ) ) {
					return DMCP_MCP_Server::tool_error( __( 'Invalid parent term.', 'digitalindo-mcp-claude' ) );
				}
			}
			$term_args['parent'] = $parent;
		}

		if ( empty( $term_args ) && empty( $args['image_url'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Nothing to update — pass at least one of name, slug, description, parent, image_url.', 'digitalindo-mcp-claude' ) );
		}

		if ( ! empty( $term_args ) ) {
			$result = DMCP_Content::update_term( $term->term_id, $tax->name, $term_args );
			if ( is_wp_error( $result ) ) {
				return DMCP_MCP_Server::tool_error( $result->get_error_message() );
			}
		}

		$note = ! empty( $args['image_url'] ) ? $this->set_term_image( $term->term_id, $tax->name, $args['image_url'] ) : '';

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: taxonomy label, 2: ID */
				__( '%1$s %2$d updated.', 'digitalindo-mcp-claude' ),
				$tax->labels->singular_name,
				$term->term_id
			) . $note
		);
	}

	/**
	 * Delete a term.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function delete_term( $args ) {
		$tax = $this->resolve_taxonomy( isset( $args['taxonomy'] ) ? $args['taxonomy'] : '' );
		if ( is_string( $tax ) ) {
			return DMCP_MCP_Server::tool_error( $tax );
		}

		$term = $this->find_term( isset( $args['term_id'] ) ? $args['term_id'] : 0, $tax->name );
		if ( ! $term ) {
			return DMCP_MCP_Server::tool_error( __( 'Term not found in that taxonomy.', 'digitalindo-mcp-claude' ) );
		}

		$result = wp_delete_term( $term->term_id, $tax->name );

		if ( is_wp_error( $result ) ) {
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}
		if ( ! $result ) {
			return DMCP_MCP_Server::tool_error( __( 'The term could not be deleted (it may be the default category).', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: taxonomy label, 2: name, 3: ID */
				__( '%1$s "%2$s" (ID %3$d) deleted. Items that used it were not deleted.', 'digitalindo-mcp-claude' ),
				$tax->labels->singular_name,
				$term->name,
				$term->term_id
			)
		);
	}

	/**
	 * Assign terms of a taxonomy to a post / page / product.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function assign_terms( $args ) {
		$tax = $this->resolve_taxonomy( isset( $args['taxonomy'] ) ? $args['taxonomy'] : '' );
		if ( is_string( $tax ) ) {
			return DMCP_MCP_Server::tool_error( $tax );
		}

		$post = ! empty( $args['post_id'] ) ? get_post( absint( $args['post_id'] ) ) : null;
		if ( ! $post ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}

		if ( ! isset( $args['term_ids'] ) || ! is_array( $args['term_ids'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'term_ids is required (use an empty list to remove all terms).', 'digitalindo-mcp-claude' ) );
		}

		if ( ! is_object_in_taxonomy( $post->post_type, $tax->name ) ) {
			return DMCP_MCP_Server::tool_error(
				sprintf(
					/* translators: 1: taxonomy slug, 2: post type */
					__( 'The "%1$s" taxonomy does not apply to "%2$s" content.', 'digitalindo-mcp-claude' ),
					$tax->name,
					$post->post_type
				)
			);
		}

		$term_ids = array_values( array_unique( array_map( 'absint', $args['term_ids'] ) ) );
		foreach ( $term_ids as $term_id ) {
			if ( ! $this->find_term( $term_id, $tax->name ) ) {
				return DMCP_MCP_Server::tool_error(
					sprintf(
						/* translators: 1: term ID, 2: taxonomy slug */
						__( 'Term %1$d does not exist in "%2$s". Nothing was changed.', 'digitalindo-mcp-claude' ),
						$term_id,
						$tax->name
					)
				);
			}
		}

		$result = wp_set_object_terms( $post->ID, $term_ids, $tax->name, ! empty( $args['append'] ) );

		if ( is_wp_error( $result ) ) {
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		$names = wp_get_object_terms( $post->ID, $tax->name, array( 'fields' => 'names' ) );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: post ID, 2: taxonomy label, 3: term names */
				__( 'Post %1$d now has these %2$s terms: %3$s', 'digitalindo-mcp-claude' ),
				$post->ID,
				$tax->label,
				empty( $names ) || is_wp_error( $names ) ? __( '(none)', 'digitalindo-mcp-claude' ) : implode( ', ', $names )
			)
		);
	}
}
