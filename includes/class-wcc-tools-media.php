<?php
/**
 * Media management tools for MCP.
 *
 * Tools: upload_media, list_media, get_media, update_media, delete_media, set_featured_image
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles WordPress media library operations via MCP tools.
 */
class DMCP_Tools_Media {

	/**
	 * Return callable map: tool_name => callable.
	 *
	 * @return array
	 */
	public function get_tools() {
		return array(
			'upload_media'        => array( $this, 'upload_media' ),
			'list_media'          => array( $this, 'list_media' ),
			'get_media'           => array( $this, 'get_media' ),
			'update_media'        => array( $this, 'update_media' ),
			'delete_media'        => array( $this, 'delete_media' ),
			'set_featured_image'  => array( $this, 'set_featured_image' ),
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
				'name'        => 'upload_media',
				'description' => 'Upload an image or file to the WordPress media library from a URL. Returns the attachment ID and URL.',
				'inputSchema'   => array(
					'type'       => 'object',
					'properties' => array(
						'url'         => array( 'type' => 'string', 'description' => 'Public URL of the image/file to download and import.' ),
						'title'       => array( 'type' => 'string', 'description' => 'Media title (alt text).' ),
						'description' => array( 'type' => 'string', 'description' => 'Media description.' ),
						'caption'     => array( 'type' => 'string', 'description' => 'Media caption.' ),
						'alt_text'    => array( 'type' => 'string', 'description' => 'Image alt text for accessibility and SEO.' ),
						'post_id'     => array( 'type' => 'integer', 'description' => 'Attach media to this post ID (optional).' ),
						'convert_webp' => array( 'type' => 'boolean', 'description' => 'Convert the image to WebP after upload. Requires the Pro plan or higher.' ),
					),
					'required' => array( 'url' ),
				),
			),
			array(
				'name'        => 'list_media',
				'description' => 'List items in the WordPress media library.',
				'inputSchema'   => array(
					'type'       => 'object',
					'properties' => array(
						'per_page'  => array( 'type' => 'integer', 'description' => 'Number of items. Max 50. Default: 10.' ),
						'page'      => array( 'type' => 'integer', 'description' => 'Page number. Default: 1.' ),
						'search'    => array( 'type' => 'string', 'description' => 'Search keyword.' ),
						'mime_type' => array( 'type' => 'string', 'description' => 'Filter by MIME type (e.g., image/jpeg, image/png, video/mp4).' ),
					),
				),
			),
			array(
				'name'        => 'get_media',
				'description' => 'Get everything about one media item: title, alt text, caption, description, type, URL, dimensions, available sizes, the post it is attached to, and where it is used (featured image / inside content). Check this before deleting.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'attachment_id' => array( 'type' => 'integer', 'description' => 'Media (attachment) ID.' ),
					),
					'required' => array( 'attachment_id' ),
				),
			),
			array(
				'name'        => 'update_media',
				'description' => 'Edit a media item\'s title, alt text, caption, description, or the post it is attached to. Only the fields you pass are changed.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'attachment_id' => array( 'type' => 'integer', 'description' => 'Media (attachment) ID.' ),
						'title'         => array( 'type' => 'string', 'description' => 'New title.' ),
						'alt_text'      => array( 'type' => 'string', 'description' => 'New alt text (SEO / accessibility). Empty string clears it.' ),
						'caption'       => array( 'type' => 'string', 'description' => 'New caption.' ),
						'description'   => array( 'type' => 'string', 'description' => 'New description.' ),
						'post_id'       => array( 'type' => 'integer', 'description' => 'Attach to this post ID; 0 detaches it.' ),
					),
					'required' => array( 'attachment_id' ),
				),
			),
			array(
				'name'        => 'delete_media',
				'description' => 'Permanently delete a media item and all its generated sizes. Refuses when the item is used as a featured image or inside post content unless ignore_in_use=true (the posts would then show a broken image).',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'attachment_id' => array( 'type' => 'integer', 'description' => 'Media (attachment) ID.' ),
						'ignore_in_use' => array( 'type' => 'boolean', 'description' => 'Delete even if the item is still used somewhere. Default: false.' ),
					),
					'required' => array( 'attachment_id' ),
				),
			),
			array(
				'name'        => 'set_featured_image',
				'description' => 'Set a featured image (thumbnail) on a post. Provide either attachment_id or image_url.',
				'inputSchema'   => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'       => array( 'type' => 'integer', 'description' => 'Post ID to set the featured image on.' ),
						'attachment_id' => array( 'type' => 'integer', 'description' => 'Media library attachment ID.' ),
						'image_url'     => array( 'type' => 'string', 'description' => 'URL of the image (will be uploaded to media library first).' ),
						'alt_text'      => array( 'type' => 'string', 'description' => 'Alt text for the image (used when importing from URL).' ),
						'convert_webp'  => array( 'type' => 'boolean', 'description' => 'Convert the image to WebP after import (only applies when using image_url). Requires the Pro plan or higher.' ),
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
	 * Upload a file to the media library from a URL.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function upload_media( $args ) {
		if ( empty( $args['url'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'url is required.', 'digitalindo-mcp-claude' ) );
		}

		$url = esc_url_raw( $args['url'] );

		// Validate URL scheme.
		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Only http and https URLs are allowed.', 'digitalindo-mcp-claude' ) );
		}

		$attachment_id = $this->sideload_image( $url, isset( $args['post_id'] ) ? absint( $args['post_id'] ) : 0 );

		if ( is_wp_error( $attachment_id ) ) {
			return DMCP_MCP_Server::tool_error( $attachment_id->get_error_message() );
		}

		// Update attachment metadata.
		if ( ! empty( $args['title'] ) ) {
			wp_update_post( array(
				'ID'         => $attachment_id,
				'post_title' => wp_slash( sanitize_text_field( $args['title'] ) ),
			) );
		}
		if ( ! empty( $args['description'] ) ) {
			wp_update_post( array(
				'ID'           => $attachment_id,
				'post_content' => wp_slash( sanitize_textarea_field( $args['description'] ) ),
			) );
		}
		if ( ! empty( $args['caption'] ) ) {
			wp_update_post( array(
				'ID'            => $attachment_id,
				'post_excerpt'  => wp_slash( sanitize_text_field( $args['caption'] ) ),
			) );
		}
		if ( ! empty( $args['alt_text'] ) ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', wp_slash( sanitize_text_field( $args['alt_text'] ) ) );
		}

		$webp_notice = '';
		$webp_result = DMCP_Image_Helper::maybe_convert_to_webp( $attachment_id, ! empty( $args['convert_webp'] ) );

		if ( is_wp_error( $webp_result ) ) {
			$webp_notice = "\nWebP conversion skipped: " . $webp_result->get_error_message();
		} elseif ( true === $webp_result ) {
			$webp_notice = "\nConverted to WebP.";
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: attachment ID, 2: attachment URL */
				__( "Media uploaded successfully.\nAttachment ID: %1\$d\nURL: %2\$s", 'digitalindo-mcp-claude' ),
				$attachment_id,
				wp_get_attachment_url( $attachment_id )
			) . $webp_notice
		);
	}

	/**
	 * List media library items.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function list_media( $args ) {
		$per_page = min( absint( isset( $args['per_page'] ) ? $args['per_page'] : 10 ), 50 );
		$paged    = absint( isset( $args['page'] ) ? $args['page'] : 1 );

		$query_args = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ( ! empty( $args['search'] ) ) {
			$query_args['s'] = sanitize_text_field( $args['search'] );
		}
		if ( ! empty( $args['mime_type'] ) ) {
			$query_args['post_mime_type'] = sanitize_text_field( $args['mime_type'] );
		}

		$query = new WP_Query( $query_args );
		$lines = array();

		foreach ( $query->posts as $item ) {
			$lines[] = sprintf(
				'[%d] %s — %s — %s',
				$item->ID,
				$item->post_title,
				get_post_mime_type( $item->ID ),
				wp_get_attachment_url( $item->ID )
			);
		}

		if ( empty( $lines ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No media found.', 'digitalindo-mcp-claude' ) );
		}

		$header = sprintf(
			/* translators: 1: found items, 2: total, 3: page, 4: total pages */
			__( "Found %1\$d items (total: %2\$d, page %3\$d of %4\$d):\n\n", 'digitalindo-mcp-claude' ),
			count( $lines ),
			$query->found_posts,
			$paged,
			$query->max_num_pages
		);

		return DMCP_MCP_Server::tool_success( $header . implode( "\n", $lines ) );
	}

	/**
	 * Find posts that use an attachment as featured image or reference its URL in content.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array array( 'featured' => int[], 'content' => int[] ).
	 */
	private function find_usage( $attachment_id ) {
		global $wpdb;

		$featured = array_map(
			'intval',
			$wpdb->get_col(
				$wpdb->prepare(
					"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %d LIMIT 50",
					$attachment_id
				)
			)
		);

		$content = array();
		$file    = get_post_meta( $attachment_id, '_wp_attached_file', true );
		if ( $file ) {
			$base = pathinfo( $file, PATHINFO_FILENAME );
			$like = '%' . $wpdb->esc_like( '/' . $base ) . '%';
			$content = array_map(
				'intval',
				$wpdb->get_col(
					$wpdb->prepare(
						"SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN ('revision','attachment') AND post_status NOT IN ('trash','auto-draft') AND post_content LIKE %s LIMIT 50",
						$like
					)
				)
			);
		}

		return array(
			'featured' => $featured,
			'content'  => $content,
		);
	}

	/**
	 * Get one media item in full.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function get_media( $args ) {
		$att = ! empty( $args['attachment_id'] ) ? get_post( absint( $args['attachment_id'] ) ) : null;
		if ( ! $att || 'attachment' !== $att->post_type ) {
			return DMCP_MCP_Server::tool_error( __( 'Media item not found.', 'digitalindo-mcp-claude' ) );
		}

		$meta  = wp_get_attachment_metadata( $att->ID );
		$sizes = array();
		if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
			foreach ( array_keys( $meta['sizes'] ) as $size ) {
				$src = wp_get_attachment_image_src( $att->ID, $size );
				if ( $src ) {
					$sizes[] = $size . ': ' . $src[0] . ' (' . $src[1] . 'x' . $src[2] . ')';
				}
			}
		}

		$file  = get_attached_file( $att->ID );
		$usage = $this->find_usage( $att->ID );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				"ID: %d\nTitle: %s\nType: %s\nURL: %s\nFile size: %s\nDimensions: %s\nAlt text: %s\nCaption: %s\nDescription: %s\nAttached to post: %s\nUploaded: %s\nSizes: %s\nUsed as featured image on posts: %s\nReferenced in content of posts: %s",
				$att->ID,
				$att->post_title,
				get_post_mime_type( $att->ID ),
				wp_get_attachment_url( $att->ID ),
				( $file && file_exists( $file ) ) ? size_format( filesize( $file ) ) : 'unknown',
				( ! empty( $meta['width'] ) ) ? $meta['width'] . 'x' . $meta['height'] : 'n/a',
				get_post_meta( $att->ID, '_wp_attachment_image_alt', true ),
				$att->post_excerpt,
				$att->post_content,
				$att->post_parent ? (int) $att->post_parent : 'none',
				$att->post_date,
				$sizes ? "\n  " . implode( "\n  ", $sizes ) : 'none',
				$usage['featured'] ? implode( ', ', $usage['featured'] ) : 'none',
				$usage['content'] ? implode( ', ', $usage['content'] ) : 'none'
			)
		);
	}

	/**
	 * Update a media item's text fields / parent.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function update_media( $args ) {
		$att = ! empty( $args['attachment_id'] ) ? get_post( absint( $args['attachment_id'] ) ) : null;
		if ( ! $att || 'attachment' !== $att->post_type ) {
			return DMCP_MCP_Server::tool_error( __( 'Media item not found.', 'digitalindo-mcp-claude' ) );
		}

		$update  = array( 'ID' => $att->ID );
		$changed = array();

		if ( isset( $args['title'] ) ) {
			$update['post_title'] = sanitize_text_field( $args['title'] );
			$changed[]            = 'title';
		}
		if ( isset( $args['caption'] ) ) {
			$update['post_excerpt'] = DMCP_Content::kses( $args['caption'] );
			$changed[]              = 'caption';
		}
		if ( isset( $args['description'] ) ) {
			$update['post_content'] = DMCP_Content::kses( $args['description'] );
			$changed[]              = 'description';
		}
		if ( isset( $args['post_id'] ) ) {
			$parent = absint( $args['post_id'] );
			if ( $parent && ! get_post( $parent ) ) {
				return DMCP_MCP_Server::tool_error( __( 'The post to attach to was not found.', 'digitalindo-mcp-claude' ) );
			}
			$update['post_parent'] = $parent;
			$changed[]             = 'attached post';
		}

		if ( count( $update ) > 1 ) {
			$result = wp_update_post( wp_slash( $update ), true );
			if ( is_wp_error( $result ) ) {
				return DMCP_MCP_Server::tool_error( $result->get_error_message() );
			}
		}

		if ( isset( $args['alt_text'] ) ) {
			update_post_meta( $att->ID, '_wp_attachment_image_alt', wp_slash( sanitize_text_field( $args['alt_text'] ) ) );
			$changed[] = 'alt text';
		}

		if ( empty( $changed ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Nothing to update — pass at least one of title, alt_text, caption, description, post_id.', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: media ID, 2: changed fields */
				__( 'Media %1$d updated: %2$s.', 'digitalindo-mcp-claude' ),
				$att->ID,
				implode( ', ', $changed )
			)
		);
	}

	/**
	 * Delete a media item.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function delete_media( $args ) {
		$att = ! empty( $args['attachment_id'] ) ? get_post( absint( $args['attachment_id'] ) ) : null;
		if ( ! $att || 'attachment' !== $att->post_type ) {
			return DMCP_MCP_Server::tool_error( __( 'Media item not found.', 'digitalindo-mcp-claude' ) );
		}

		$usage = $this->find_usage( $att->ID );

		if ( empty( $args['ignore_in_use'] ) && ( $usage['featured'] || $usage['content'] ) ) {
			return DMCP_MCP_Server::tool_error(
				sprintf(
					/* translators: 1: featured-image post IDs, 2: content post IDs */
					__( 'Not deleted: this media is still in use. Featured image of posts: %1$s. Referenced in content of posts: %2$s. Replace it there first, or repeat with ignore_in_use=true to delete anyway.', 'digitalindo-mcp-claude' ),
					$usage['featured'] ? implode( ', ', $usage['featured'] ) : 'none',
					$usage['content'] ? implode( ', ', $usage['content'] ) : 'none'
				)
			);
		}

		if ( ! wp_delete_attachment( $att->ID, true ) ) {
			return DMCP_MCP_Server::tool_error( __( 'The media item could not be deleted.', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: media ID, 2: title */
				__( 'Media %1$d ("%2$s") and all its sizes were permanently deleted.', 'digitalindo-mcp-claude' ),
				$att->ID,
				$att->post_title
			)
		);
	}

	/**
	 * Set a featured image on a post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function set_featured_image( $args ) {
		if ( empty( $args['post_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );

		if ( ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}

		$attachment_id = 0;

		if ( ! empty( $args['attachment_id'] ) ) {
			$attachment_id = absint( $args['attachment_id'] );
		} elseif ( ! empty( $args['image_url'] ) ) {
			$url  = esc_url_raw( $args['image_url'] );
			$imported = $this->sideload_image( $url, $post_id );
			if ( is_wp_error( $imported ) ) {
				return DMCP_MCP_Server::tool_error( $imported->get_error_message() );
			}
			$attachment_id = $imported;
			if ( ! empty( $args['alt_text'] ) ) {
				update_post_meta( $attachment_id, '_wp_attachment_image_alt', wp_slash( sanitize_text_field( $args['alt_text'] ) ) );
			}
		} else {
			return DMCP_MCP_Server::tool_error( __( 'Provide either attachment_id or image_url.', 'digitalindo-mcp-claude' ) );
		}

		$webp_notice = '';
		if ( ! empty( $args['image_url'] ) ) {
			$webp_result = DMCP_Image_Helper::maybe_convert_to_webp( $attachment_id, ! empty( $args['convert_webp'] ) );
			if ( is_wp_error( $webp_result ) ) {
				$webp_notice = "\nWebP conversion skipped: " . $webp_result->get_error_message();
			} elseif ( true === $webp_result ) {
				$webp_notice = "\nConverted to WebP.";
			}
		}

		$result = set_post_thumbnail( $post_id, $attachment_id );

		if ( ! $result ) {
			return DMCP_MCP_Server::tool_error( __( 'Failed to set featured image.', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: attachment ID, 2: post ID */
				__( 'Featured image (attachment %1$d) set on post %2$d.', 'digitalindo-mcp-claude' ),
				$attachment_id,
				$post_id
			) . $webp_notice
		);
	}

	// -------------------------------------------------------------------------
	// Internal helpers
	// -------------------------------------------------------------------------

	/**
	 * Sideload an image from URL into the media library.
	 *
	 * @param string $url     Image URL.
	 * @param int    $post_id Parent post ID (0 for unattached).
	 * @return int|WP_Error Attachment ID or error.
	 */
	private function sideload_image( $url, $post_id = 0 ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = download_url( $url );

		if ( is_wp_error( $tmp ) ) {
			return $tmp;
		}

		$file_array = array(
			'name'     => basename( wp_parse_url( $url, PHP_URL_PATH ) ),
			'tmp_name' => $tmp,
		);

		$attachment_id = media_handle_sideload( $file_array, $post_id );

		// Clean up temp file on error.
		if ( is_wp_error( $attachment_id ) && file_exists( $tmp ) ) {
			wp_delete_file( $tmp );
		}

		return $attachment_id;
	}
}
