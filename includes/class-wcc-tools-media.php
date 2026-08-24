<?php
/**
 * Media management tools for MCP.
 *
 * Tools: upload_media, list_media, set_featured_image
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
				'post_title' => sanitize_text_field( $args['title'] ),
			) );
		}
		if ( ! empty( $args['description'] ) ) {
			wp_update_post( array(
				'ID'           => $attachment_id,
				'post_content' => sanitize_textarea_field( $args['description'] ),
			) );
		}
		if ( ! empty( $args['caption'] ) ) {
			wp_update_post( array(
				'ID'            => $attachment_id,
				'post_excerpt'  => sanitize_text_field( $args['caption'] ),
			) );
		}
		if ( ! empty( $args['alt_text'] ) ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $args['alt_text'] ) );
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
				update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $args['alt_text'] ) );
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
