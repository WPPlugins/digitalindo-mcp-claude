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
			'set_yoast_seo'    => array( $this, 'set_yoast_seo' ),
			'set_rankmath_seo' => array( $this, 'set_rankmath_seo' ),
			'get_post_seo'     => array( $this, 'get_post_seo' ),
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
				update_post_meta( $post_id, $meta_key, sanitize_text_field( $args[ $arg_key ] ) );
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
				update_post_meta( $post_id, $meta_key, sanitize_text_field( $args[ $arg_key ] ) );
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
