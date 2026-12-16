<?php
/**
 * SEO tools for MCP — supports Yoast SEO and Rank Math.
 *
 * Tools: set_yoast_seo, set_rankmath_seo, get_post_seo
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes Yoast SEO and Rank Math meta fields via MCP.
 */
class DMCP_Tools_SEO {

	/**
	 * Return callable map: tool_name => callable.
	 *
	 * @return array
	 */
	public function get_tools() {
		return array(
			'set_yoast_seo'       => array( $this, 'set_yoast_seo' ),
			'set_rankmath_seo'    => array( $this, 'set_rankmath_seo' ),
			'get_post_seo'        => array( $this, 'get_post_seo' ),
			'set_yoast_seo_term'    => array( $this, 'set_yoast_seo_term' ),
			'set_rankmath_seo_term' => array( $this, 'set_rankmath_seo_term' ),
			'get_term_seo'          => array( $this, 'get_term_seo' ),
			'get_seo_templates'     => array( $this, 'get_seo_templates' ),
			'set_seo_templates'     => array( $this, 'set_seo_templates' ),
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
				'name'        => 'set_yoast_seo',
				'description' => 'Set Yoast SEO fields on a post: meta title, meta description, focus keyword, canonical URL, and robots settings. Requires Yoast SEO plugin.',
				'inputSchema'  => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'          => array( 'type' => 'integer', 'description' => 'Post ID.' ),
						'title'            => array( 'type' => 'string', 'description' => 'Yoast SEO meta title (shown in search results).' ),
						'description'      => array( 'type' => 'string', 'description' => 'Yoast SEO meta description (shown in search results, max 160 chars).' ),
						'focus_keyword'    => array( 'type' => 'string', 'description' => 'Primary focus keyword for SEO analysis.' ),
						'canonical'        => array( 'type' => 'string', 'description' => 'Canonical URL (leave empty to use post URL).' ),
						'noindex'          => array( 'type' => 'boolean', 'description' => 'Set to true to noindex this page. Default: false.' ),
						'og_title'         => array( 'type' => 'string', 'description' => 'Open Graph / social media title.' ),
						'og_description'   => array( 'type' => 'string', 'description' => 'Open Graph / social media description.' ),
						'twitter_title'    => array( 'type' => 'string', 'description' => 'Twitter card title.' ),
						'twitter_description' => array( 'type' => 'string', 'description' => 'Twitter card description.' ),
					),
					'required' => array( 'post_id' ),
				),
			),
			array(
				'name'        => 'set_rankmath_seo',
				'description' => 'Set Rank Math SEO fields on a post: title, description, focus keyword, canonical, and robots settings. Requires Rank Math plugin.',
				'inputSchema'   => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'       => array( 'type' => 'integer', 'description' => 'Post ID.' ),
						'title'         => array( 'type' => 'string', 'description' => 'Rank Math SEO title.' ),
						'description'   => array( 'type' => 'string', 'description' => 'Rank Math meta description (max 160 chars).' ),
						'focus_keyword' => array( 'type' => 'string', 'description' => 'Primary focus keyword.' ),
						'canonical'     => array( 'type' => 'string', 'description' => 'Canonical URL.' ),
						'noindex'       => array( 'type' => 'boolean', 'description' => 'Set noindex. Default: false.' ),
						'og_title'      => array( 'type' => 'string', 'description' => 'Open Graph title.' ),
						'og_description' => array( 'type' => 'string', 'description' => 'Open Graph description.' ),
					),
					'required' => array( 'post_id' ),
				),
			),
			array(
				'name'        => 'get_post_seo',
				'description' => 'Get current SEO meta values for a post (Yoast, Rank Math, or raw meta).',
				'inputSchema'   => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer', 'description' => 'Post ID.' ),
					),
					'required' => array( 'post_id' ),
				),
			),
			array(
				'name'        => 'set_yoast_seo_term',
				'description' => 'Set Yoast SEO fields on a taxonomy term (e.g. a WooCommerce product category, or a regular category/tag) — separate storage from post SEO. Only the fields you pass are changed; the term\'s other saved SEO fields are kept (pass an empty string to clear one). Requires Yoast SEO plugin.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'term_id'       => array( 'type' => 'integer', 'description' => 'Term ID.' ),
						'taxonomy'      => array( 'type' => 'string', 'description' => 'Taxonomy slug, e.g. "product_cat" or "category".' ),
						'title'         => array( 'type' => 'string', 'description' => 'Yoast SEO meta title for the term archive page.' ),
						'description'   => array( 'type' => 'string', 'description' => 'Yoast SEO meta description.' ),
						'focus_keyword' => array( 'type' => 'string', 'description' => 'Primary focus keyword.' ),
						'canonical'     => array( 'type' => 'string', 'description' => 'Canonical URL.' ),
						'noindex'       => array( 'type' => 'boolean', 'description' => 'Set to true to noindex this term archive.' ),
					),
					'required' => array( 'term_id', 'taxonomy' ),
				),
			),
			array(
				'name'        => 'set_rankmath_seo_term',
				'description' => 'Set Rank Math SEO fields on a taxonomy term (e.g. a WooCommerce product category, or a regular category/tag) — separate storage from post SEO. Requires Rank Math plugin.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'term_id'       => array( 'type' => 'integer', 'description' => 'Term ID.' ),
						'taxonomy'      => array( 'type' => 'string', 'description' => 'Taxonomy slug, e.g. "product_cat" or "category".' ),
						'title'         => array( 'type' => 'string', 'description' => 'Rank Math SEO title for the term archive page.' ),
						'description'   => array( 'type' => 'string', 'description' => 'Rank Math meta description.' ),
						'focus_keyword' => array( 'type' => 'string', 'description' => 'Primary focus keyword.' ),
						'canonical'     => array( 'type' => 'string', 'description' => 'Canonical URL.' ),
						'noindex'       => array( 'type' => 'boolean', 'description' => 'Set to true to noindex this term archive.' ),
					),
					'required' => array( 'term_id', 'taxonomy' ),
				),
			),
			array(
				'name'        => 'get_term_seo',
				'description' => 'Get current SEO meta values for a taxonomy term (Yoast or Rank Math).',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'term_id'  => array( 'type' => 'integer', 'description' => 'Term ID.' ),
						'taxonomy' => array( 'type' => 'string', 'description' => 'Taxonomy slug, e.g. "product_cat" or "category".' ),
					),
					'required' => array( 'term_id', 'taxonomy' ),
				),
			),
			array(
				'name'        => 'get_seo_templates',
				'description' => 'Get the site-wide SEO title/description templates for a post type (e.g. "product") — the pattern Yoast/Rank Math auto-applies to every post of that type that doesn\'t have a custom SEO title set. Useful for auditing before a bulk SEO change.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_type' => array( 'type' => 'string', 'description' => 'Post type slug, e.g. "product", "post", "page".' ),
					),
					'required' => array( 'post_type' ),
				),
			),
			array(
				'name'        => 'set_seo_templates',
				'description' => 'Set the site-wide SEO title/description template for a post type (e.g. "product"). This affects EVERY post of that type that doesn\'t have its own custom SEO title/description already set via set_yoast_seo/set_rankmath_seo — a single call can effectively fix SEO for hundreds of products at once. Supports Yoast placeholders like %%title%%, %%sitename%%, %%sep%% and Rank Math placeholders like %title%, %sitename%, %sep% (use whichever matches the active plugin).',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_type'             => array( 'type' => 'string', 'description' => 'Post type slug, e.g. "product".' ),
						'title_template'        => array( 'type' => 'string', 'description' => 'Title template, e.g. "%%title%% %%sep%% %%sitename%%".' ),
						'description_template'  => array( 'type' => 'string', 'description' => 'Meta description template.' ),
					),
					'required' => array( 'post_type' ),
				),
			),
		);
	}

	// -------------------------------------------------------------------------
	// Yoast SEO
	// -------------------------------------------------------------------------

	/**
	 * Set Yoast SEO meta fields on a post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function set_yoast_seo( $args ) {
		if ( empty( $args['post_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );

		if ( ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error(
				sprintf( /* translators: %d: post ID */ __( 'Post %d not found.', 'digitalindo-mcp-claude' ), $post_id )
			);
		}

		if ( ! defined( 'WPSEO_VERSION' ) && ! class_exists( 'WPSEO_Options' ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Yoast SEO is not active, so nothing was saved. Use set_rankmath_seo if the site runs Rank Math.', 'digitalindo-mcp-claude' ) );
		}

		$field_map = array(
			'title'               => '_yoast_wpseo_title',
			'description'         => '_yoast_wpseo_metadesc',
			'focus_keyword'       => '_yoast_wpseo_focuskw',
			'canonical'           => '_yoast_wpseo_canonical',
			'og_title'            => '_yoast_wpseo_opengraph-title',
			'og_description'      => '_yoast_wpseo_opengraph-description',
			'twitter_title'       => '_yoast_wpseo_twitter-title',
			'twitter_description' => '_yoast_wpseo_twitter-description',
		);

		$updated = array();

		foreach ( $field_map as $arg_key => $meta_key ) {
			if ( isset( $args[ $arg_key ] ) ) {
				update_post_meta( $post_id, $meta_key, wp_slash( sanitize_text_field( $args[ $arg_key ] ) ) );
				$updated[] = $arg_key;
			}
		}

		// Robots noindex.
		if ( isset( $args['noindex'] ) ) {
			$robots = $args['noindex'] ? 'noindex' : 'index';
			update_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', $args['noindex'] ? '1' : '0' );
			$updated[] = 'noindex';
		}

		if ( empty( $updated ) ) {
			return DMCP_MCP_Server::tool_error( __( 'No Yoast SEO fields provided to update.', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: post ID, 2: updated fields */
				__( "Yoast SEO updated for post %1\$d.\nUpdated fields: %2\$s", 'digitalindo-mcp-claude' ),
				$post_id,
				implode( ', ', $updated )
			)
		);
	}

	// -------------------------------------------------------------------------
	// Rank Math SEO
	// -------------------------------------------------------------------------

	/**
	 * Set Rank Math SEO meta fields on a post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function set_rankmath_seo( $args ) {
		if ( empty( $args['post_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );

		if ( ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error(
				sprintf( /* translators: %d: post ID */ __( 'Post %d not found.', 'digitalindo-mcp-claude' ), $post_id )
			);
		}

		if ( ! defined( 'RANK_MATH_VERSION' ) && ! class_exists( 'RankMath' ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Rank Math SEO is not active, so nothing was saved. Use set_yoast_seo if the site runs Yoast.', 'digitalindo-mcp-claude' ) );
		}

		$field_map = array(
			'title'          => 'rank_math_title',
			'description'    => 'rank_math_description',
			'focus_keyword'  => 'rank_math_focus_keyword',
			'canonical'      => 'rank_math_canonical_url',
			'og_title'       => 'rank_math_facebook_title',
			'og_description' => 'rank_math_facebook_description',
		);

		$updated = array();

		foreach ( $field_map as $arg_key => $meta_key ) {
			if ( isset( $args[ $arg_key ] ) ) {
				update_post_meta( $post_id, $meta_key, wp_slash( sanitize_text_field( $args[ $arg_key ] ) ) );
				$updated[] = $arg_key;
			}
		}

		if ( isset( $args['noindex'] ) ) {
			$robots = $args['noindex'] ? 'noindex' : 'index,follow';
			update_post_meta( $post_id, 'rank_math_robots', array( $robots ) );
			$updated[] = 'noindex';
		}

		if ( empty( $updated ) ) {
			return DMCP_MCP_Server::tool_error( __( 'No Rank Math SEO fields provided to update.', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: post ID, 2: updated fields */
				__( "Rank Math SEO updated for post %1\$d.\nUpdated fields: %2\$s", 'digitalindo-mcp-claude' ),
				$post_id,
				implode( ', ', $updated )
			)
		);
	}

	// -------------------------------------------------------------------------
	// Term SEO (categories, tags, WooCommerce product categories, etc.)
	// -------------------------------------------------------------------------

	/**
	 * Set Yoast SEO meta fields on a taxonomy term.
	 *
	 * Yoast stores term SEO in the 'wpseo_taxonomy_meta' option (via
	 * WPSEO_Taxonomy_Meta), not term meta — this is a different storage
	 * mechanism from post-level Yoast SEO.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function set_yoast_seo_term( $args ) {
		if ( empty( $args['term_id'] ) || empty( $args['taxonomy'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'term_id and taxonomy are required.', 'digitalindo-mcp-claude' ) );
		}

		if ( ! class_exists( 'WPSEO_Taxonomy_Meta' ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Yoast SEO is not active.', 'digitalindo-mcp-claude' ) );
		}

		$term_id  = absint( $args['term_id'] );
		$taxonomy = sanitize_key( $args['taxonomy'] );

		if ( ! get_term( $term_id, $taxonomy ) || is_wp_error( get_term( $term_id, $taxonomy ) ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Term not found for that taxonomy.', 'digitalindo-mcp-claude' ) );
		}

		$field_map = array(
			'title'         => 'wpseo_title',
			'description'   => 'wpseo_desc',
			'focus_keyword' => 'wpseo_focuskw',
			'canonical'     => 'wpseo_canonical',
		);

		/**
		 * Build ALL changed fields into one array and write them in a single
		 * WPSEO_Taxonomy_Meta::set_values() call. Calling ::set_value() in a
		 * loop (one write per field) was tried first and does NOT work — each
		 * call re-reads the option from a stale cache that doesn't yet see
		 * the previous call's write within the same request, so only the
		 * LAST field survives. Batching avoids that entirely.
		 */
		$meta_values = array();
		$updated     = array();

		foreach ( $field_map as $arg_key => $meta_key ) {
			if ( isset( $args[ $arg_key ] ) ) {
				$meta_values[ $meta_key ] = sanitize_text_field( $args[ $arg_key ] );
				$updated[]                = $arg_key;
			}
		}

		if ( isset( $args['noindex'] ) ) {
			$meta_values['wpseo_noindex'] = $args['noindex'] ? 'noindex' : 'index';
			$updated[]                    = 'noindex';
		}

		if ( empty( $meta_values ) ) {
			return DMCP_MCP_Server::tool_error( __( 'No Yoast SEO fields provided to update.', 'digitalindo-mcp-claude' ) );
		}

		/*
		 * WPSEO_Taxonomy_Meta::set_values() is NOT a partial-update API: it
		 * rebuilds the stored record from only what it is given, keeping old
		 * values for just a few fields (noindex, breadcrumb title...). Passing
		 * only e.g. `description` would therefore silently erase the term's
		 * existing title, focus keyword and canonical. Merge the new values
		 * over the full existing record first so unspecified fields survive.
		 * (An explicitly empty string still clears that one field.)
		 */
		$existing = WPSEO_Taxonomy_Meta::get_term_meta( $term_id, $taxonomy );
		if ( is_array( $existing ) ) {
			$meta_values = array_merge( $existing, $meta_values );
		}

		WPSEO_Taxonomy_Meta::set_values( $term_id, $taxonomy, $meta_values );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: term ID, 2: updated fields */
				__( "Yoast SEO updated for term %1\$d.\nUpdated fields: %2\$s", 'digitalindo-mcp-claude' ),
				$term_id,
				implode( ', ', $updated )
			)
		);
	}

	/**
	 * Set Rank Math SEO meta fields on a taxonomy term.
	 *
	 * Rank Math uses the SAME meta key names as post-level SEO, just stored
	 * via term meta instead of post meta.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function set_rankmath_seo_term( $args ) {
		if ( empty( $args['term_id'] ) || empty( $args['taxonomy'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'term_id and taxonomy are required.', 'digitalindo-mcp-claude' ) );
		}

		if ( 'rankmath' !== $this->detect_seo_plugin() ) {
			return DMCP_MCP_Server::tool_error( __( 'Rank Math SEO is not active.', 'digitalindo-mcp-claude' ) );
		}

		$term_id  = absint( $args['term_id'] );
		$taxonomy = sanitize_key( $args['taxonomy'] );

		if ( ! get_term( $term_id, $taxonomy ) || is_wp_error( get_term( $term_id, $taxonomy ) ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Term not found for that taxonomy.', 'digitalindo-mcp-claude' ) );
		}

		$field_map = array(
			'title'          => 'rank_math_title',
			'description'    => 'rank_math_description',
			'focus_keyword'  => 'rank_math_focus_keyword',
			'canonical'      => 'rank_math_canonical_url',
		);

		$updated = array();

		foreach ( $field_map as $arg_key => $meta_key ) {
			if ( isset( $args[ $arg_key ] ) ) {
				update_term_meta( $term_id, $meta_key, wp_slash( sanitize_text_field( $args[ $arg_key ] ) ) );
				$updated[] = $arg_key;
			}
		}

		if ( isset( $args['noindex'] ) ) {
			$robots = $args['noindex'] ? array( 'noindex' ) : array( 'index', 'follow' );
			update_term_meta( $term_id, 'rank_math_robots', $robots );
			$updated[] = 'noindex';
		}

		if ( empty( $updated ) ) {
			return DMCP_MCP_Server::tool_error( __( 'No Rank Math SEO fields provided to update.', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: term ID, 2: updated fields */
				__( "Rank Math SEO updated for term %1\$d.\nUpdated fields: %2\$s", 'digitalindo-mcp-claude' ),
				$term_id,
				implode( ', ', $updated )
			)
		);
	}

	/**
	 * Get current SEO meta for a taxonomy term.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function get_term_seo( $args ) {
		if ( empty( $args['term_id'] ) || empty( $args['taxonomy'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'term_id and taxonomy are required.', 'digitalindo-mcp-claude' ) );
		}

		$term_id  = absint( $args['term_id'] );
		$taxonomy = sanitize_key( $args['taxonomy'] );
		$term     = get_term( $term_id, $taxonomy );

		if ( ! $term || is_wp_error( $term ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Term not found for that taxonomy.', 'digitalindo-mcp-claude' ) );
		}

		$plugin = $this->detect_seo_plugin();

		if ( 'yoast' === $plugin && class_exists( 'WPSEO_Taxonomy_Meta' ) ) {
			$data = array(
				'plugin'        => 'Yoast SEO',
				'title'         => WPSEO_Taxonomy_Meta::get_term_meta( $term_id, $taxonomy, 'title' ),
				'description'   => WPSEO_Taxonomy_Meta::get_term_meta( $term_id, $taxonomy, 'desc' ),
				'focus_keyword' => WPSEO_Taxonomy_Meta::get_term_meta( $term_id, $taxonomy, 'focuskw' ),
				'canonical'     => WPSEO_Taxonomy_Meta::get_term_meta( $term_id, $taxonomy, 'canonical' ),
				'noindex'       => WPSEO_Taxonomy_Meta::get_term_meta( $term_id, $taxonomy, 'noindex' ),
			);
		} elseif ( 'rankmath' === $plugin ) {
			$data = array(
				'plugin'        => 'Rank Math SEO',
				'title'         => get_term_meta( $term_id, 'rank_math_title', true ),
				'description'   => get_term_meta( $term_id, 'rank_math_description', true ),
				'focus_keyword' => get_term_meta( $term_id, 'rank_math_focus_keyword', true ),
				'canonical'     => get_term_meta( $term_id, 'rank_math_canonical_url', true ),
				'noindex'       => get_term_meta( $term_id, 'rank_math_robots', true ),
			);
		} else {
			return DMCP_MCP_Server::tool_success( __( 'No supported SEO plugin (Yoast or Rank Math) detected.', 'digitalindo-mcp-claude' ) );
		}

		$lines = array();
		foreach ( $data as $k => $v ) {
			if ( is_array( $v ) ) {
				$v = implode( ', ', $v );
			}
			$lines[] = ucfirst( str_replace( '_', ' ', $k ) ) . ': ' . ( $v !== '' && $v !== false ? $v : '(not set)' );
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	// -------------------------------------------------------------------------
	// Site-wide SEO title/description templates
	// -------------------------------------------------------------------------

	/**
	 * Get the site-wide SEO title/description template for a post type.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function get_seo_templates( $args ) {
		if ( empty( $args['post_type'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_type is required.', 'digitalindo-mcp-claude' ) );
		}

		$post_type = sanitize_key( $args['post_type'] );
		$plugin    = $this->detect_seo_plugin();

		if ( 'yoast' === $plugin ) {
			$titles = get_option( 'wpseo_titles', array() );
			return DMCP_MCP_Server::tool_success(
				sprintf(
					"Plugin: Yoast SEO\nPost type: %s\nTitle template: %s\nDescription template: %s",
					$post_type,
					isset( $titles[ 'title-' . $post_type ] ) ? $titles[ 'title-' . $post_type ] : '(not set)',
					isset( $titles[ 'metadesc-' . $post_type ] ) ? $titles[ 'metadesc-' . $post_type ] : '(not set)'
				)
			);
		}

		if ( 'rankmath' === $plugin ) {
			$titles = get_option( 'rank-math-options-titles', array() );
			return DMCP_MCP_Server::tool_success(
				sprintf(
					"Plugin: Rank Math\nPost type: %s\nTitle template: %s\nDescription template: %s",
					$post_type,
					isset( $titles[ 'pt_' . $post_type . '_title' ] ) ? $titles[ 'pt_' . $post_type . '_title' ] : '(not set)',
					isset( $titles[ 'pt_' . $post_type . '_description' ] ) ? $titles[ 'pt_' . $post_type . '_description' ] : '(not set)'
				)
			);
		}

		return DMCP_MCP_Server::tool_error( __( 'No supported SEO plugin (Yoast or Rank Math) detected.', 'digitalindo-mcp-claude' ) );
	}

	/**
	 * Set the site-wide SEO title/description template for a post type.
	 * This affects every post of that type without its own custom SEO title.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function set_seo_templates( $args ) {
		if ( empty( $args['post_type'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_type is required.', 'digitalindo-mcp-claude' ) );
		}

		if ( ! isset( $args['title_template'] ) && ! isset( $args['description_template'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Provide at least one of title_template or description_template.', 'digitalindo-mcp-claude' ) );
		}

		$post_type = sanitize_key( $args['post_type'] );

		if ( ! post_type_exists( $post_type ) ) {
			return DMCP_MCP_Server::tool_error(
				sprintf( /* translators: %s: post type slug */ __( 'Post type "%s" does not exist.', 'digitalindo-mcp-claude' ), $post_type )
			);
		}

		$plugin  = $this->detect_seo_plugin();
		$updated = array();

		if ( 'yoast' === $plugin && class_exists( 'WPSEO_Options' ) ) {
			if ( isset( $args['title_template'] ) ) {
				WPSEO_Options::set( 'title-' . $post_type, sanitize_text_field( $args['title_template'] ) );
				$updated[] = 'title_template';
			}
			if ( isset( $args['description_template'] ) ) {
				WPSEO_Options::set( 'metadesc-' . $post_type, sanitize_textarea_field( $args['description_template'] ) );
				$updated[] = 'description_template';
			}
		} elseif ( 'rankmath' === $plugin ) {
			$titles = get_option( 'rank-math-options-titles', array() );
			if ( isset( $args['title_template'] ) ) {
				$titles[ 'pt_' . $post_type . '_title' ] = sanitize_text_field( $args['title_template'] );
				$updated[] = 'title_template';
			}
			if ( isset( $args['description_template'] ) ) {
				$titles[ 'pt_' . $post_type . '_description' ] = sanitize_textarea_field( $args['description_template'] );
				$updated[] = 'description_template';
			}
			update_option( 'rank-math-options-titles', $titles );
		} else {
			return DMCP_MCP_Server::tool_error( __( 'No supported SEO plugin (Yoast or Rank Math) detected.', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: post type, 2: updated fields */
				__( "SEO template updated for post type \"%1\$s\".\nUpdated: %2\$s\n\nThis applies to every %1\$s that doesn't have its own custom SEO title/description set.", 'digitalindo-mcp-claude' ),
				$post_type,
				implode( ', ', $updated )
			)
		);
	}

	// -------------------------------------------------------------------------
	// Read SEO data
	// -------------------------------------------------------------------------

	/**
	 * Get current SEO meta for a post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function get_post_seo( $args ) {
		if ( empty( $args['post_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );

		if ( ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}

		// Detect active SEO plugin.
		$plugin = $this->detect_seo_plugin();

		if ( 'yoast' === $plugin ) {
			$data = array(
				'plugin'        => 'Yoast SEO',
				'title'         => get_post_meta( $post_id, '_yoast_wpseo_title', true ),
				'description'   => get_post_meta( $post_id, '_yoast_wpseo_metadesc', true ),
				'focus_keyword' => get_post_meta( $post_id, '_yoast_wpseo_focuskw', true ),
				'canonical'     => get_post_meta( $post_id, '_yoast_wpseo_canonical', true ),
				'noindex'       => get_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', true ),
				'og_title'      => get_post_meta( $post_id, '_yoast_wpseo_opengraph-title', true ),
				'og_description' => get_post_meta( $post_id, '_yoast_wpseo_opengraph-description', true ),
			);
		} elseif ( 'rankmath' === $plugin ) {
			$data = array(
				'plugin'        => 'Rank Math SEO',
				'title'         => get_post_meta( $post_id, 'rank_math_title', true ),
				'description'   => get_post_meta( $post_id, 'rank_math_description', true ),
				'focus_keyword' => get_post_meta( $post_id, 'rank_math_focus_keyword', true ),
				'canonical'     => get_post_meta( $post_id, 'rank_math_canonical_url', true ),
				'noindex'       => get_post_meta( $post_id, 'rank_math_robots', true ),
				'og_title'      => get_post_meta( $post_id, 'rank_math_facebook_title', true ),
				'og_description' => get_post_meta( $post_id, 'rank_math_facebook_description', true ),
			);
		} else {
			$data = array(
				'plugin'      => 'None detected',
				'description' => get_post_meta( $post_id, '_yoast_wpseo_metadesc', true ) ?: get_post_meta( $post_id, 'rank_math_description', true ),
			);
		}

		$lines = array();
		foreach ( $data as $k => $v ) {
			if ( is_array( $v ) ) {
				$v = implode( ', ', $v );
			}
			$lines[] = ucfirst( str_replace( '_', ' ', $k ) ) . ': ' . ( $v ?: '(not set)' );
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	/**
	 * Detect which SEO plugin is active.
	 *
	 * @return string 'yoast', 'rankmath', or 'none'.
	 */
	private function detect_seo_plugin() {
		if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) ) {
			return 'yoast';
		}
		if ( defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ) ) {
			return 'rankmath';
		}
		return 'none';
	}
}
