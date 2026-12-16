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
						'content'    => array( 'type' => 'string', 'description' => 'Post content (HTML or plain text). Scripts, styles, forms and untrusted iframes are removed for safety.' ),
						'allow_unsafe_html' => array( 'type' => 'boolean', 'description' => 'Keep <script>, <style>, <svg>, <form> etc. in the content you send (e.g. JSON-LD schema). Only set true when the user explicitly asked for such code. Requires an account with the unfiltered_html capability. Default: false.' ),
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
						'content'    => array( 'type' => 'string', 'description' => 'New post content. When editing, resend the existing content (block comments included) with your change — blocks you leave unchanged are never altered, while new or changed scripts/styles/forms/untrusted iframes are removed for safety.' ),
						'allow_unsafe_html' => array( 'type' => 'boolean', 'description' => 'Keep <script>, <style>, <svg>, <form> etc. in new or changed content (e.g. when the user asks you to edit JSON-LD schema). Only set true when explicitly requested. Requires an account with the unfiltered_html capability. Default: false.' ),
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
				'description' => 'List posts, pages or items of another content type (see list_post_types) with optional filters.',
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
	 * Create a new WordPress post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function create_post( $args ) {
		if ( empty( $args['title'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'title is required.', 'digitalindo-mcp-claude' ) );
		}

		$submitted_content = isset( $args['content'] ) ? $args['content'] : '';
		$raw_content       = DMCP_Content::unsafe_html_allowed( $args ) ? $submitted_content : DMCP_Content::sanitize_content( $submitted_content );
		if ( is_wp_error( $raw_content ) ) {
			return DMCP_MCP_Server::tool_error( $raw_content->get_error_message() );
		}

		$status = isset( $args['status'] ) ? DMCP_MCP_Server::valid_post_status( $args['status'] ) : 'draft';
		if ( false === $status ) {
			return DMCP_MCP_Server::tool_error( __( 'Invalid status. Use one of: draft, pending, private, publish, future.', 'digitalindo-mcp-claude' ) );
		}

		$post_data = array(
			'post_title'   => sanitize_text_field( $args['title'] ),
			'post_content' => DMCP_Content::to_blocks( $raw_content ),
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

		// Validate post type: only types the owner lets Claude write (never nav menu items, orders, etc).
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
					__( 'Post type "%s" is not turned on for writing and cannot be created with this tool.', 'digitalindo-mcp-claude' ),
					$post_data['post_type']
				)
			);
		}

		// WordPress write functions expect slashed input; without it backslashes are lost.
		$post_id = wp_insert_post( wp_slash( $post_data ), true );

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
			) . DMCP_Content::removed_elements_notice( $submitted_content, $post_data['post_content'] )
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
			$safe_content = DMCP_Content::unsafe_html_allowed( $args ) ? $args['content'] : DMCP_Content::sanitize_content( $args['content'], $post->post_content );
			if ( is_wp_error( $safe_content ) ) {
				return DMCP_MCP_Server::tool_error( $safe_content->get_error_message() );
			}
			$update_data['post_content'] = DMCP_Content::to_blocks( $safe_content );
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

		$result = wp_update_post( wp_slash( $update_data ), true );

		if ( is_wp_error( $result ) ) {
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		// An explicit empty array clears them (categories fall back to the default category).
		if ( isset( $args['categories'] ) && is_array( $args['categories'] ) ) {
			wp_set_post_categories( $post_id, array_map( 'absint', $args['categories'] ) );
		}

		if ( isset( $args['tags'] ) && is_array( $args['tags'] ) ) {
			wp_set_post_tags( $post_id, array_map( 'absint', $args['tags'] ), false );
		}

		$stripped_note = isset( $update_data['post_content'] ) ? DMCP_Content::removed_elements_notice( $args['content'], $update_data['post_content'] ) : '';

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
			) . $elementor_note . $stripped_note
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
		if ( ! in_array( $list_type, DMCP_MCP_Server::readable_post_types(), true ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Unknown post type, or one that is not turned on for Claude. Use list_post_types.', 'digitalindo-mcp-claude' ) );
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

		$force = ! empty( $args['force'] );

		// wp_delete_post() only uses the Trash for posts and pages: every other content type would be
		// destroyed. So trashing is done with wp_trash_post(), which deletes too when the Trash is off.
		if ( ! $force ) {
			if ( 'trash' === $post->post_status ) {
				return DMCP_MCP_Server::tool_error( __( 'It is already in the Trash. Use force=true only to delete it permanently.', 'digitalindo-mcp-claude' ) );
			}
			if ( ! EMPTY_TRASH_DAYS ) {
				return DMCP_MCP_Server::tool_error( __( 'The Trash is turned off on this site, so this would delete it permanently. Nothing was changed. Call again with force=true if that is intended.', 'digitalindo-mcp-claude' ) );
			}
		}

		$result = $force ? wp_delete_post( $post_id, true ) : wp_trash_post( $post_id );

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
