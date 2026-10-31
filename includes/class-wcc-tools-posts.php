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
	 * Sanitise content for storage: post-level kses plus <iframe> embeds, but
	 * only for a short list of trusted embed hosts (video, maps).
	 *
	 * @param string $content Raw content.
	 * @return string
	 */
	private function sanitize_content( $content ) {
		add_filter( 'wp_kses_allowed_html', array( $this, 'allow_embed_iframes' ), 10, 2 );
		$clean = wp_kses_post( $content );
		remove_filter( 'wp_kses_allowed_html', array( $this, 'allow_embed_iframes' ), 10 );

		return preg_replace_callback(
			'~<iframe\b[^>]*>.*?</iframe>~is',
			array( $this, 'filter_iframe' ),
			$clean
		);
	}

	/**
	 * `wp_kses_allowed_html` callback: permit <iframe> in post content.
	 *
	 * @param array  $tags    Allowed tags.
	 * @param string $context kses context.
	 * @return array
	 */
	public function allow_embed_iframes( $tags, $context ) {
		if ( 'post' === $context ) {
			$tags['iframe'] = array(
				'src'             => true,
				'width'           => true,
				'height'          => true,
				'title'           => true,
				'frameborder'     => true,
				'allow'           => true,
				'allowfullscreen' => true,
				'loading'         => true,
				'referrerpolicy'  => true,
				'class'           => true,
			);
		}

		return $tags;
	}

	/**
	 * Keep an <iframe> only when it points at a trusted embed host over HTTPS.
	 *
	 * @param array $match preg match.
	 * @return string The iframe markup, or an empty string.
	 */
	private function filter_iframe( $match ) {
		if ( ! preg_match( '~\bsrc\s*=\s*["\']([^"\']+)["\']~i', $match[0], $m ) ) {
			return '';
		}

		$parts = wp_parse_url( html_entity_decode( $m[1] ) );
		if ( empty( $parts['scheme'] ) || 'https' !== strtolower( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}

		$host = strtolower( $parts['host'] );
		$path = isset( $parts['path'] ) ? $parts['path'] : '';

		$trusted = in_array( $host, array( 'www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'player.vimeo.com' ), true )
			|| ( 'www.google.com' === $host && 0 === strpos( $path, '/maps/embed' ) );

		return $trusted ? $match[0] : '';
	}

	/**
	 * Split HTML into its top-level nodes, respecting nesting (so a nested
	 * <ul> stays inside its parent list instead of ending it early).
	 *
	 * @param string $html HTML.
	 * @return array[] Each node: array( 'kind' => 'text'|'element', 'tag' => string, 'html' => string ).
	 */
	private function split_top_level( $html ) {
		$void  = array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr' );
		$nodes = array();

		preg_match_all(
			'~<!--.*?-->|</?([a-zA-Z][a-zA-Z0-9-]*)(?:"[^"]*"|\'[^\']*\'|[^>"\'])*>~s',
			$html,
			$tokens,
			PREG_SET_ORDER | PREG_OFFSET_CAPTURE
		);

		$last       = 0;
		$stack      = array();
		$node_start = 0;
		$node_tag   = '';

		$push_text = function ( $from, $to ) use ( &$nodes, $html ) {
			$text = trim( substr( $html, $from, $to - $from ) );
			if ( '' !== $text ) {
				$nodes[] = array( 'kind' => 'text', 'tag' => '', 'html' => $text );
			}
		};

		foreach ( $tokens as $token ) {
			$raw   = $token[0][0];
			$start = $token[0][1];
			$end   = $start + strlen( $raw );

			if ( 0 === strpos( $raw, '<!--' ) ) {
				continue;
			}

			$tag      = strtolower( $token[1][0] );
			$is_close = '/' === $raw[1];
			$is_void  = in_array( $tag, $void, true ) || '/>' === substr( $raw, -2 );

			if ( empty( $stack ) ) {
				if ( $is_close ) {
					// Stray closing tag at top level — drop it.
					$push_text( $last, $start );
					$last = $end;
					continue;
				}

				$push_text( $last, $start );

				if ( $is_void ) {
					$nodes[] = array( 'kind' => 'element', 'tag' => $tag, 'html' => $raw );
					$last    = $end;
				} else {
					$stack      = array( $tag );
					$node_start = $start;
					$node_tag   = $tag;
				}
				continue;
			}

			if ( $is_void ) {
				continue;
			}

			if ( ! $is_close ) {
				$stack[] = $tag;
				continue;
			}

			$pos = array_search( $tag, array_reverse( $stack, true ), true );
			if ( false === $pos ) {
				continue; // Stray close inside an element.
			}
			$stack = array_slice( $stack, 0, $pos );

			if ( empty( $stack ) ) {
				$nodes[] = array( 'kind' => 'element', 'tag' => $node_tag, 'html' => substr( $html, $node_start, $end - $node_start ) );
				$last    = $end;
			}
		}

		if ( ! empty( $stack ) ) {
			// Unclosed element — keep everything from its start as-is.
			$nodes[] = array( 'kind' => 'element', 'tag' => $node_tag, 'html' => substr( $html, $node_start ) );
		} else {
			$push_text( $last, strlen( $html ) );
		}

		return $nodes;
	}

	/**
	 * Convert raw HTML or plain text to Gutenberg block markup.
	 *
	 * Skips conversion if the content already contains block markers or if the
	 * site is configured to use the Classic editor. Nothing is ever dropped:
	 * elements without a matching core block (tables, divs, embeds, ...) and
	 * loose text are preserved as HTML / paragraph blocks.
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

		$output = array();

		foreach ( $this->split_top_level( $content ) as $node ) {
			$full = $node['html'];
			$tag  = $node['tag'];

			if ( 'text' === $node['kind'] ) {
				$output[] = "<!-- wp:paragraph -->\n<p>" . nl2br( $full ) . "</p>\n<!-- /wp:paragraph -->";
			} elseif ( preg_match( '/^h([1-6])$/', $tag, $h ) ) {
				$output[] = "<!-- wp:heading {\"level\":{$h[1]}} -->\n{$full}\n<!-- /wp:heading -->";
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
			} elseif ( 'figure' === $tag && false !== stripos( $full, '<img' ) && false === stripos( $full, '<table' ) ) {
				$output[] = "<!-- wp:image -->\n{$full}\n<!-- /wp:image -->";
			} else {
				$output[] = "<!-- wp:html -->\n{$full}\n<!-- /wp:html -->";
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

		$raw_content = isset( $args['content'] ) ? $this->sanitize_content( $args['content'] ) : '';

		$status = isset( $args['status'] ) ? DMCP_MCP_Server::valid_post_status( $args['status'] ) : 'draft';
		if ( false === $status ) {
			return DMCP_MCP_Server::tool_error( __( 'Invalid status. Use one of: draft, pending, private, publish, future.', 'digitalindo-mcp-claude' ) );
		}

		$post_data = array(
			'post_title'   => sanitize_text_field( $args['title'] ),
			'post_content' => $this->to_blocks( $raw_content ),
			'post_excerpt' => isset( $args['excerpt'] ) ? sanitize_textarea_field( $args['excerpt'] ) : '',
			'post_status'  => $status,
			'post_type'    => isset( $args['post_type'] ) ? sanitize_key( $args['post_type'] ) : 'post',
			'post_author'  => isset( $args['author'] ) ? absint( $args['author'] ) : get_current_user_id(),
		);

		if ( ! empty( $args['slug'] ) ) {
			$post_data['post_name'] = sanitize_title( $args['slug'] );
		}

		if ( ! empty( $args['date'] ) ) {
			$timestamp = strtotime( sanitize_text_field( $args['date'] ) );
			if ( false === $timestamp ) {
				return DMCP_MCP_Server::tool_error( __( 'Invalid date. Use a format like 2026-12-31 09:00:00.', 'digitalindo-mcp-claude' ) );
			}
			$post_data['post_date'] = wp_date( 'Y-m-d H:i:s', $timestamp );
		}

		// Validate post type: only public types (never nav menu items, orders, etc).
		if ( ! post_type_exists( $post_data['post_type'] ) ) {
			return DMCP_MCP_Server::tool_error(
				sprintf(
					/* translators: %s: post type slug */
					__( 'Post type "%s" does not exist.', 'digitalindo-mcp-claude' ),
					$post_data['post_type']
				)
			);
		}
		if ( ! in_array( $post_data['post_type'], DMCP_MCP_Server::writable_post_types(), true ) ) {
			return DMCP_MCP_Server::tool_error(
				sprintf(
					/* translators: %s: post type slug */
					__( 'Post type "%s" is not a public content type and cannot be created with this tool.', 'digitalindo-mcp-claude' ),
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

		if ( ! in_array( $post->post_type, DMCP_MCP_Server::writable_post_types(), true ) ) {
			return DMCP_MCP_Server::tool_error( __( 'This post type cannot be edited with this tool.', 'digitalindo-mcp-claude' ) );
		}

		$update_data = array( 'ID' => $post_id );

		if ( isset( $args['title'] ) ) {
			$update_data['post_title'] = sanitize_text_field( $args['title'] );
		}
		if ( isset( $args['content'] ) ) {
			$update_data['post_content'] = $this->to_blocks( $this->sanitize_content( $args['content'] ) );
		}
		if ( isset( $args['excerpt'] ) ) {
			$update_data['post_excerpt'] = sanitize_textarea_field( $args['excerpt'] );
		}
		if ( isset( $args['status'] ) ) {
			$status = DMCP_MCP_Server::valid_post_status( $args['status'] );
			if ( false === $status ) {
				return DMCP_MCP_Server::tool_error( __( 'Invalid status. Use one of: draft, pending, private, publish, future.', 'digitalindo-mcp-claude' ) );
			}
			$update_data['post_status'] = $status;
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

		$elementor_note = '';
		if ( isset( $args['content'] ) && 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true ) ) {
			$elementor_note = "\n" . __( 'Warning: this page is built with Elementor, which renders its own layout data — the new content was saved to the post body but will NOT change what visitors see. Use the elementor_* tools (e.g. elementor_get_page_structure, elementor_update_widget_settings) to edit the visible page.', 'digitalindo-mcp-claude' );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: post ID, 2: post URL */
				__( "Post updated successfully.\nID: %1\$d\nURL: %2\$s", 'digitalindo-mcp-claude' ),
				$post_id,
				get_permalink( $post_id )
			) . $elementor_note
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

		$list_type = isset( $args['post_type'] ) ? sanitize_key( $args['post_type'] ) : 'post';
		if ( ! in_array( $list_type, DMCP_MCP_Server::writable_post_types(), true ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Unknown or non-public post type.', 'digitalindo-mcp-claude' ) );
		}

		$query_args = array(
			'post_status'    => isset( $args['status'] ) ? sanitize_key( $args['status'] ) : 'any',
			'post_type'      => $list_type,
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

		if ( ! in_array( $post->post_type, DMCP_MCP_Server::writable_post_types(), true ) ) {
			return DMCP_MCP_Server::tool_error( __( 'This post type cannot be deleted with this tool.', 'digitalindo-mcp-claude' ) );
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
