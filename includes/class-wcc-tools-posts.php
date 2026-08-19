<?php
/**
 * Post management tools for MCP.
 *
 * Tools: create_post, update_post, get_post, list_posts, delete_post
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles all WordPress post CRUD operations via MCP tools.
 */
class DMCP_Tools_Posts {

	/**
	 * Return callable map: tool_name => callable.
	 *
	 * @return array
	 */
	public function get_tools() {
		return array(
			'create_post'  => array( $this, 'create_post' ),
			'update_post'  => array( $this, 'update_post' ),
			'get_post'     => array( $this, 'get_post' ),
			'list_posts'   => array( $this, 'list_posts' ),
			'delete_post'  => array( $this, 'delete_post' ),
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
				'name'        => 'create_post',
				'description' => 'Create a new WordPress post or custom post type. Returns the new post ID and URL.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'title'      => array( 'type' => 'string', 'description' => 'Post title.' ),
						'content'    => array( 'type' => 'string', 'description' => 'Post content (HTML or plain text).' ),
						'excerpt'    => array( 'type' => 'string', 'description' => 'Short excerpt for the post.' ),
						'status'     => array( 'type' => 'string', 'enum' => array( 'draft', 'publish', 'pending', 'private' ), 'description' => 'Post status. Default: draft.' ),
						'post_type'  => array( 'type' => 'string', 'description' => 'Post type (post, page, or custom). Default: post.' ),
						'slug'       => array( 'type' => 'string', 'description' => 'Custom URL slug (permalink).' ),
						'categories' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Array of category IDs.' ),
						'tags'       => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Array of tag IDs.' ),
						'author'     => array( 'type' => 'integer', 'description' => 'Author user ID.' ),
						'date'       => array( 'type' => 'string', 'description' => 'Publish date (Y-m-d H:i:s). Leave empty for now.' ),
					),
					'required' => array( 'title' ),
				),
			),
			array(
				'name'        => 'update_post',
				'description' => 'Update an existing WordPress post by ID. Only provided fields are changed.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'    => array( 'type' => 'integer', 'description' => 'ID of the post to update.' ),
						'title'      => array( 'type' => 'string', 'description' => 'New post title.' ),
						'content'    => array( 'type' => 'string', 'description' => 'New post content.' ),
						'excerpt'    => array( 'type' => 'string', 'description' => 'New excerpt.' ),
						'status'     => array( 'type' => 'string', 'enum' => array( 'draft', 'publish', 'pending', 'private', 'trash' ) ),
						'slug'       => array( 'type' => 'string', 'description' => 'New URL slug.' ),
						'categories' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
						'tags'       => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
					),
					'required' => array( 'post_id' ),
				),
			),
			array(
				'name'        => 'get_post',
				'description' => 'Get details of a single post by ID.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer', 'description' => 'Post ID.' ),
					),
					'required' => array( 'post_id' ),
				),
			),
			array(
				'name'        => 'list_posts',
				'description' => 'List WordPress posts with optional filters.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'status'    => array( 'type' => 'string', 'description' => 'Filter by status (any, draft, publish, etc.). Default: any.' ),
						'post_type' => array( 'type' => 'string', 'description' => 'Post type. Default: post.' ),
						'per_page'  => array( 'type' => 'integer', 'description' => 'Number of posts to return. Max 100. Default: 10.' ),
						'page'      => array( 'type' => 'integer', 'description' => 'Page number for pagination. Default: 1.' ),
						'search'    => array( 'type' => 'string', 'description' => 'Search keyword.' ),
						'category'  => array( 'type' => 'integer', 'description' => 'Filter by category ID.' ),
						'tag'       => array( 'type' => 'integer', 'description' => 'Filter by tag ID.' ),
					),
				),
			),
			array(
				'name'        => 'delete_post',
				'description' => 'Move a post to the Trash. Use force=true to permanently delete.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer', 'description' => 'Post ID.' ),
						'force'   => array( 'type' => 'boolean', 'description' => 'Permanently delete. Default: false (move to trash).' ),
					),
					'required' => array( 'post_id' ),
				),
			),
		);
	}

	// -------------------------------------------------------------------------
	// Tool implementations
	// -------------------------------------------------------------------------

	/**
	 * Convert raw HTML or plain text to Gutenberg block markup.
	 *
	 * Skips conversion if the content already contains block markers or if the
	 * site is configured to use the Classic editor.
	 *
	 * @param string $content Raw content.
	 * @return string Block markup (or original content for classic mode).
	 */
	private function to_blocks( $content ) {
		$settings = get_option( 'dmcp_settings', array() );
		$format   = isset( $settings['content_format'] ) ? $settings['content_format'] : 'block';

		if ( 'classic' === $format ) {
			return $content;
		}

		$content = trim( $content );

		if ( '' === $content ) {
			return '';
		}

		// Already has Gutenberg block markers — leave alone.
		if ( strpos( $content, '<!-- wp:' ) !== false ) {
			return $content;
		}

		// Plain text (no HTML tags) — split into paragraph blocks.
		if ( ! preg_match( '/<[a-zA-Z]/', $content ) ) {
			$chunks = array_filter( array_map( 'trim', explode( "\n\n", $content ) ) );
			$blocks = array();
			foreach ( $chunks as $chunk ) {
				$blocks[] = "<!-- wp:paragraph -->\n<p>" . nl2br( esc_html( $chunk ) ) . "</p>\n<!-- /wp:paragraph -->";
			}
			return implode( "\n\n", $blocks );
		}

		// HTML content — convert block-level elements one by one.
		$output  = array();
		// Capture the opening tag name so we can route to the right block wrapper.
		$pattern = '~<(h[1-6]|p|ul|ol|blockquote|pre|figure)(?:[^>]*)>[\s\S]*?</\1>~i';

		preg_match_all( $pattern, $content, $matches );

		if ( empty( $matches[0] ) ) {
			// No recognisable block-level elements — wrap as HTML block.
			return "<!-- wp:html -->\n" . $content . "\n<!-- /wp:html -->";
		}

		foreach ( $matches[0] as $i => $full ) {
			$tag = strtolower( $matches[1][ $i ] );
			if ( preg_match( '/^h([1-6])$/', $tag, $h ) ) {
				$level    = $h[1];
				$output[] = "<!-- wp:heading {\"level\":{$level}} -->\n{$full}\n<!-- /wp:heading -->";
			} elseif ( 'p' === $tag ) {
				$output[] = "<!-- wp:paragraph -->\n{$full}\n<!-- /wp:paragraph -->";
			} elseif ( 'ul' === $tag ) {
				$output[] = "<!-- wp:list -->\n{$full}\n<!-- /wp:list -->";
			} elseif ( 'ol' === $tag ) {
				$output[] = "<!-- wp:list {\"ordered\":true} -->\n{$full}\n<!-- /wp:list -->";
			} elseif ( 'blockquote' === $tag ) {
				$output[] = "<!-- wp:quote -->\n{$full}\n<!-- /wp:quote -->";
			} elseif ( 'pre' === $tag ) {
				$output[] = "<!-- wp:preformatted -->\n{$full}\n<!-- /wp:preformatted -->";
			} elseif ( 'figure' === $tag ) {
				$output[] = "<!-- wp:image -->\n{$full}\n<!-- /wp:image -->";
			} else {
				$output[] = "<!-- wp:paragraph -->\n<p>{$full}</p>\n<!-- /wp:paragraph -->";
			}
		}

		return implode( "\n\n", $output );
	}

	/**
	 * Create a new WordPress post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function create_post( $args ) {
		if ( empty( $args['title'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'title is required.', 'digitalindo-mcp-claude' ) );
		}

		$raw_content = isset( $args['content'] ) ? wp_kses_post( $args['content'] ) : '';

		$post_data = array(
			'post_title'   => sanitize_text_field( $args['title'] ),
			'post_content' => $this->to_blocks( $raw_content ),
			'post_excerpt' => isset( $args['excerpt'] ) ? sanitize_textarea_field( $args['excerpt'] ) : '',
			'post_status'  => isset( $args['status'] ) ? sanitize_key( $args['status'] ) : 'draft',
			'post_type'    => isset( $args['post_type'] ) ? sanitize_key( $args['post_type'] ) : 'post',
			'post_author'  => isset( $args['author'] ) ? absint( $args['author'] ) : get_current_user_id(),
		);

		if ( ! empty( $args['slug'] ) ) {
			$post_data['post_name'] = sanitize_title( $args['slug'] );
		}

		if ( ! empty( $args['date'] ) ) {
			$post_data['post_date'] = sanitize_text_field( $args['date'] );
		}

		// Validate post type.
		if ( ! post_type_exists( $post_data['post_type'] ) ) {
			return DMCP_MCP_Server::tool_error(
				sprintf(
					/* translators: %s: post type slug */
					__( 'Post type "%s" does not exist.', 'digitalindo-mcp-claude' ),
					$post_data['post_type']
				)
			);
		}

		$post_id = wp_insert_post( $post_data, true );

		if ( is_wp_error( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( $post_id->get_error_message() );
		}

		// Assign categories.
		if ( ! empty( $args['categories'] ) && is_array( $args['categories'] ) ) {
			wp_set_post_categories( $post_id, array_map( 'absint', $args['categories'] ) );
		}

		// Assign tags.
		if ( ! empty( $args['tags'] ) && is_array( $args['tags'] ) ) {
			wp_set_post_tags( $post_id, array_map( 'absint', $args['tags'] ), false );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: post ID, 2: post URL */
				__( "Post created successfully.\nID: %1\$d\nURL: %2\$s\nStatus: %3\$s", 'digitalindo-mcp-claude' ),
				$post_id,
				get_permalink( $post_id ),
				get_post_status( $post_id )
			)
		);
	}

	/**
	 * Update an existing post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function update_post( $args ) {
		if ( empty( $args['post_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );
		$post    = get_post( $post_id );

		if ( ! $post ) {
			return DMCP_MCP_Server::tool_error(
				sprintf(
					/* translators: %d: post ID */
					__( 'Post with ID %d not found.', 'digitalindo-mcp-claude' ),
					$post_id
				)
			);
		}

		$update_data = array( 'ID' => $post_id );

		if ( isset( $args['title'] ) ) {
			$update_data['post_title'] = sanitize_text_field( $args['title'] );
		}
		if ( isset( $args['content'] ) ) {
			$update_data['post_content'] = $this->to_blocks( wp_kses_post( $args['content'] ) );
		}
		if ( isset( $args['excerpt'] ) ) {
			$update_data['post_excerpt'] = sanitize_textarea_field( $args['excerpt'] );
		}
		if ( isset( $args['status'] ) ) {
			$update_data['post_status'] = sanitize_key( $args['status'] );
		}
		if ( isset( $args['slug'] ) ) {
			$update_data['post_name'] = sanitize_title( $args['slug'] );
		}

		$result = wp_update_post( $update_data, true );

		if ( is_wp_error( $result ) ) {
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		if ( ! empty( $args['categories'] ) && is_array( $args['categories'] ) ) {
			wp_set_post_categories( $post_id, array_map( 'absint', $args['categories'] ) );
		}

		if ( ! empty( $args['tags'] ) && is_array( $args['tags'] ) ) {
			wp_set_post_tags( $post_id, array_map( 'absint', $args['tags'] ), false );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: post ID, 2: post URL */
				__( "Post updated successfully.\nID: %1\$d\nURL: %2\$s", 'digitalindo-mcp-claude' ),
				$post_id,
				get_permalink( $post_id )
			)
		);
	}

	/**
	 * Get details of a single post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function get_post( $args ) {
		if ( empty( $args['post_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$post = get_post( absint( $args['post_id'] ) );

		if ( ! $post ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}

		$categories = wp_get_post_categories( $post->ID, array( 'fields' => 'names' ) );
		$tags_list  = wp_get_post_tags( $post->ID, array( 'fields' => 'names' ) );

		$info = sprintf(
			"ID: %d\nTitle: %s\nStatus: %s\nSlug: %s\nURL: %s\nAuthor: %s\nDate: %s\nType: %s\nCategories: %s\nTags: %s\n\nExcerpt:\n%s\n\nContent:\n%s",
			$post->ID,
			$post->post_title,
			$post->post_status,
			$post->post_name,
			get_permalink( $post->ID ),
			get_the_author_meta( 'display_name', $post->post_author ),
			$post->post_date,
			$post->post_type,
			implode( ', ', $categories ),
			implode( ', ', $tags_list ),
			$post->post_excerpt,
			$post->post_content
		);

		return DMCP_MCP_Server::tool_success( $info );
	}

	/**
	 * List posts with optional filters.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function list_posts( $args ) {
		$per_page = min( absint( isset( $args['per_page'] ) ? $args['per_page'] : 10 ), 100 );
		$paged    = absint( isset( $args['page'] ) ? $args['page'] : 1 );

		$query_args = array(
			'post_status'    => isset( $args['status'] ) ? sanitize_key( $args['status'] ) : 'any',
			'post_type'      => isset( $args['post_type'] ) ? sanitize_key( $args['post_type'] ) : 'post',
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ( ! empty( $args['search'] ) ) {
			$query_args['s'] = sanitize_text_field( $args['search'] );
		}
		if ( ! empty( $args['category'] ) ) {
			$query_args['cat'] = absint( $args['category'] );
		}
		if ( ! empty( $args['tag'] ) ) {
			$query_args['tag_id'] = absint( $args['tag'] );
		}

		$query = new WP_Query( $query_args );
		$lines = array();

		foreach ( $query->posts as $post ) {
			$lines[] = sprintf( '[%d] %s — %s (%s)', $post->ID, $post->post_title, get_permalink( $post->ID ), $post->post_status );
		}

		if ( empty( $lines ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No posts found matching the criteria.', 'digitalindo-mcp-claude' ) );
		}

		$summary = sprintf(
			/* translators: 1: found posts, 2: total posts, 3: current page, 4: total pages */
			__( "Found %1\$d posts (total: %2\$d, page %3\$d of %4\$d):\n\n", 'digitalindo-mcp-claude' ),
			count( $lines ),
			$query->found_posts,
			$paged,
			$query->max_num_pages
		);

		return DMCP_MCP_Server::tool_success( $summary . implode( "\n", $lines ) );
	}

	/**
	 * Delete (trash or permanently delete) a post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function delete_post( $args ) {
		if ( empty( $args['post_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );
		$post    = get_post( $post_id );

		if ( ! $post ) {
			return DMCP_MCP_Server::tool_error(
				sprintf(
					/* translators: %d: post ID */
					__( 'Post with ID %d not found.', 'digitalindo-mcp-claude' ),
					$post_id
				)
			);
		}

		$force  = ! empty( $args['force'] );
		$result = wp_delete_post( $post_id, $force );

		if ( ! $result ) {
			return DMCP_MCP_Server::tool_error( __( 'Failed to delete the post.', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success(
			$force
				? sprintf( /* translators: %d: post ID */ __( 'Post %d permanently deleted.', 'digitalindo-mcp-claude' ), $post_id )
				: sprintf( /* translators: %d: post ID */ __( 'Post %d moved to Trash.', 'digitalindo-mcp-claude' ), $post_id )
		);
	}
}
