<?php
/**
 * Stock photo search & import tools for MCP — Pixabay and Unsplash.
 *
 * Tools: search_stock_photos, import_stock_photo
 *
 * Free tools (no plan restriction) — the site owner supplies their own free
 * API key for each provider in the plugin settings page. WebP conversion
 * during import is gated behind the Pro plan via DMCP_Image_Helper.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles stock photo search (Pixabay / Unsplash) and import via MCP tools.
 */
class DMCP_Tools_StockPhotos {

	/**
	 * Return callable map: tool_name => callable.
	 *
	 * @return array
	 */
	public function get_tools() {
		return array(
			'search_stock_photos' => array( $this, 'search_stock_photos' ),
			'import_stock_photo'  => array( $this, 'import_stock_photo' ),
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
				'name'        => 'search_stock_photos',
				'description' => 'Search free stock photo libraries (Pixabay or Unsplash) for images matching a keyword. Requires the matching API key to be configured on the plugin settings page. Returns candidate images with a direct image_url ready to pass to import_stock_photo.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'query'    => array( 'type' => 'string', 'description' => 'Search keyword, e.g. "coffee shop interior".' ),
						'source'   => array( 'type' => 'string', 'enum' => array( 'pixabay', 'unsplash' ), 'description' => 'Stock photo provider. Default: pixabay.' ),
						'per_page' => array( 'type' => 'integer', 'description' => 'Number of results to return. Min 3, max 20. Default: 5.' ),
					),
					'required' => array( 'query' ),
				),
			),
			array(
				'name'        => 'import_stock_photo',
				'description' => 'Download an image (usually the image_url from a search_stock_photos result) into the media library, optionally set it as a post\'s featured image, and optionally convert it to WebP. WebP conversion requires the Pro plan or higher.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'image_url'                  => array( 'type' => 'string', 'description' => 'Direct image URL to import (use the image_url from search_stock_photos, or any public image URL).' ),
						'source'                     => array( 'type' => 'string', 'enum' => array( 'pixabay', 'unsplash', 'other' ), 'description' => 'Where the image came from, for attribution and credit. Default: other.' ),
						'photographer'               => array( 'type' => 'string', 'description' => 'Photographer/author name, stored as the image caption for credit.' ),
						'photographer_url'           => array( 'type' => 'string', 'description' => 'Photographer or source profile URL, appended to the credit.' ),
						'unsplash_download_location' => array( 'type' => 'string', 'description' => 'Required when source=unsplash: the download_location URL from search_stock_photos, used to comply with Unsplash\'s API guidelines.' ),
						'post_id'                    => array( 'type' => 'integer', 'description' => 'Optional: attach the image to this post.' ),
						'set_featured'                => array( 'type' => 'boolean', 'description' => 'Set the imported image as the post\'s featured image. Requires post_id. Default: false.' ),
						'alt_text'                    => array( 'type' => 'string', 'description' => 'Alt text for accessibility and SEO.' ),
						'convert_webp'                => array( 'type' => 'boolean', 'description' => 'Convert the image to WebP after import. Requires the Pro plan or higher.' ),
					),
					'required' => array( 'image_url' ),
				),
			),
		);
	}

	// -------------------------------------------------------------------------
	// Search
	// -------------------------------------------------------------------------

	/**
	 * Search stock photos on Pixabay or Unsplash.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function search_stock_photos( $args ) {
		if ( empty( $args['query'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'query is required.', 'digitalindo-mcp-claude' ) );
		}

		$source   = ! empty( $args['source'] ) && 'unsplash' === $args['source'] ? 'unsplash' : 'pixabay';
		$per_page = isset( $args['per_page'] ) ? absint( $args['per_page'] ) : 5;
		$per_page = max( 3, min( $per_page, 20 ) );
		$query    = sanitize_text_field( $args['query'] );

		return 'unsplash' === $source
			? $this->search_unsplash( $query, $per_page )
			: $this->search_pixabay( $query, $per_page );
	}

	/**
	 * Search Pixabay.
	 *
	 * @param string $query    Search keyword.
	 * @param int    $per_page Number of results.
	 * @return array MCP content result.
	 */
	private function search_pixabay( $query, $per_page ) {
		$settings = get_option( 'dmcp_settings', array() );
		$api_key  = isset( $settings['pixabay_api_key'] ) ? $settings['pixabay_api_key'] : '';

		if ( empty( $api_key ) ) {
			return DMCP_MCP_Server::tool_error(
				__( 'Pixabay API key is not configured. Add it on the plugin settings page (free key from pixabay.com/api/docs/).', 'digitalindo-mcp-claude' )
			);
		}

		$url = add_query_arg(
			array(
				'key'        => $api_key,
				'q'          => rawurlencode( $query ),
				'image_type' => 'photo',
				'per_page'   => $per_page,
				'safesearch' => 'true',
			),
			'https://pixabay.com/api/'
		);

		$response = wp_remote_get( $url, array( 'timeout' => 15 ) );

		if ( is_wp_error( $response ) ) {
			return DMCP_MCP_Server::tool_error( $response->get_error_message() );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['hits'] ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No Pixabay results found for that query.', 'digitalindo-mcp-claude' ) );
		}

		$lines = array();
		foreach ( $body['hits'] as $hit ) {
			$lines[] = sprintf(
				"source: pixabay | id: %d\nimage_url: %s\npreview: %s\ntags: %s\nphotographer: %s\nsize: %dx%d\n",
				$hit['id'],
				$hit['largeImageURL'],
				$hit['previewURL'],
				$hit['tags'],
				$hit['user'],
				$hit['imageWidth'],
				$hit['imageHeight']
			);
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: %d: number of results */
				__( "Found %d Pixabay results. Pass image_url to import_stock_photo to download one.\n\n", 'digitalindo-mcp-claude' ),
				count( $lines )
			) . implode( "\n", $lines )
		);
	}

	/**
	 * Search Unsplash.
	 *
	 * @param string $query    Search keyword.
	 * @param int    $per_page Number of results.
	 * @return array MCP content result.
	 */
	private function search_unsplash( $query, $per_page ) {
		$settings  = get_option( 'dmcp_settings', array() );
		$access_key = isset( $settings['unsplash_access_key'] ) ? $settings['unsplash_access_key'] : '';

		if ( empty( $access_key ) ) {
			return DMCP_MCP_Server::tool_error(
				__( 'Unsplash API key is not configured. Add it on the plugin settings page (free key from unsplash.com/developers).', 'digitalindo-mcp-claude' )
			);
		}

		$url = add_query_arg(
			array(
				'query'    => rawurlencode( $query ),
				'per_page' => $per_page,
			),
			'https://api.unsplash.com/search/photos'
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Client-ID ' . $access_key,
					'Accept-Version' => 'v1',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return DMCP_MCP_Server::tool_error( $response->get_error_message() );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['results'] ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No Unsplash results found for that query.', 'digitalindo-mcp-claude' ) );
		}

		$lines = array();
		foreach ( $body['results'] as $photo ) {
			$lines[] = sprintf(
				"source: unsplash | id: %s\nimage_url: %s\npreview: %s\nphotographer: %s\nphotographer_url: %s\nunsplash_download_location: %s\nsize: %dx%d\n",
				$photo['id'],
				$photo['urls']['regular'],
				$photo['urls']['small'],
				$photo['user']['name'],
				$photo['user']['links']['html'],
				$photo['links']['download_location'],
				$photo['width'],
				$photo['height']
			);
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: %d: number of results */
				__( "Found %d Unsplash results. Unsplash requires crediting the photographer — pass photographer, photographer_url, and unsplash_download_location to import_stock_photo.\n\n", 'digitalindo-mcp-claude' ),
				count( $lines )
			) . implode( "\n", $lines )
		);
	}

	// -------------------------------------------------------------------------
	// Import
	// -------------------------------------------------------------------------

	/**
	 * Import a stock photo (or any direct image URL) into the media library.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function import_stock_photo( $args ) {
		if ( empty( $args['image_url'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'image_url is required.', 'digitalindo-mcp-claude' ) );
		}

		$url = esc_url_raw( $args['image_url'] );

		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Only http and https URLs are allowed.', 'digitalindo-mcp-claude' ) );
		}

		$post_id       = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : 0;
		$attachment_id = DMCP_Image_Helper::sideload( $url, $post_id );

		if ( is_wp_error( $attachment_id ) ) {
			return DMCP_MCP_Server::tool_error( $attachment_id->get_error_message() );
		}

		if ( ! empty( $args['alt_text'] ) ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', wp_slash( sanitize_text_field( $args['alt_text'] ) ) );
		}

		// Store attribution as the attachment caption, if provided.
		if ( ! empty( $args['photographer'] ) ) {
			$credit = sanitize_text_field( $args['photographer'] );
			if ( ! empty( $args['photographer_url'] ) ) {
				$credit .= ' — ' . esc_url_raw( $args['photographer_url'] );
			}
			wp_update_post(
				array(
					'ID'           => $attachment_id,
					'post_excerpt' => wp_slash( $credit ),
				)
			);
		}

		// Unsplash API guidelines require pinging download_location when a photo is used.
		$tracking_notice = '';
		if ( ! empty( $args['unsplash_download_location'] ) ) {
			$settings   = get_option( 'dmcp_settings', array() );
			$access_key = isset( $settings['unsplash_access_key'] ) ? $settings['unsplash_access_key'] : '';
			if ( ! empty( $access_key ) ) {
				// The request carries the site's Unsplash access key, so it may
				// only ever go to Unsplash's own API — never to a caller-supplied
				// host (that would leak the key and allow server-side requests).
				$location = esc_url_raw( $args['unsplash_download_location'] );
				$parts    = wp_parse_url( $location );

				if ( ! empty( $parts['scheme'] ) && ! empty( $parts['host'] ) && 'https' === strtolower( $parts['scheme'] ) && 'api.unsplash.com' === strtolower( $parts['host'] ) ) {
					wp_safe_remote_get(
						$location,
						array(
							'timeout' => 10,
							'headers' => array( 'Authorization' => 'Client-ID ' . $access_key ),
						)
					);
				} else {
					$tracking_notice = "\n" . __( 'Unsplash download tracking skipped: unsplash_download_location must be an https://api.unsplash.com URL.', 'digitalindo-mcp-claude' );
				}
			}
		}

		$webp_notice = '';
		$webp_result = DMCP_Image_Helper::maybe_convert_to_webp( $attachment_id, ! empty( $args['convert_webp'] ) );

		if ( is_wp_error( $webp_result ) ) {
			$webp_notice = "\nWebP conversion skipped: " . $webp_result->get_error_message();
		} elseif ( true === $webp_result ) {
			$webp_notice = "\nConverted to WebP.";
		}

		$featured_notice = '';
		if ( ! empty( $args['set_featured'] ) ) {
			if ( empty( $post_id ) ) {
				$featured_notice = "\nCould not set as featured image: post_id was not provided.";
			} elseif ( ! get_post( $post_id ) ) {
				$featured_notice = "\nCould not set as featured image: post not found.";
			} else {
				set_post_thumbnail( $post_id, $attachment_id );
				$featured_notice = sprintf( "\nSet as featured image on post %d.", $post_id );
			}
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: attachment ID, 2: attachment URL */
				__( "Stock photo imported successfully.\nAttachment ID: %1\$d\nURL: %2\$s", 'digitalindo-mcp-claude' ),
				$attachment_id,
				wp_get_attachment_url( $attachment_id )
			) . $webp_notice . $featured_notice . $tracking_notice
		);
	}
}
