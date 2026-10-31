<?php
/**
 * Shared image handling helpers — sideloading and WebP conversion.
 *
 * WebP conversion is a premium feature (Pro plan or higher). Sideloading is
 * used by the free Stock Photos tools and is not gated.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DMCP_Image_Helper
 */
class DMCP_Image_Helper {

	/**
	 * Download a remote image URL into the media library.
	 *
	 * @param string $url     Image URL.
	 * @param int    $post_id Parent post ID (0 for unattached).
	 * @return int|WP_Error Attachment ID or error.
	 */
	public static function sideload( $url, $post_id = 0 ) {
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

		$attachment_id = media_handle_sideload( $file_array, absint( $post_id ) );

		if ( is_wp_error( $attachment_id ) && file_exists( $tmp ) ) {
			wp_delete_file( $tmp );
		}

		return $attachment_id;
	}

	/**
	 * Whether WebP conversion is available on this site (Pro plan or higher).
	 *
	 * @return bool
	 */
	public static function webp_available() {
		if ( ! function_exists( 'dmcp_fs' ) ) {
			return false;
		}

		// No $exact flag: Pro or any higher plan (Agency) qualifies.
		$available = dmcp_fs()->can_use_premium_code() && dmcp_fs()->is_plan( 'pro' );

		/**
		 * Filter whether WebP conversion should be available.
		 * Only honored when WP_DEBUG is on, so this cannot be used to bypass
		 * licensing on a production site — it exists purely for local testing.
		 *
		 * @param bool $available Default availability based on license/plan.
		 */
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$available = (bool) apply_filters( 'dmcp_webp_conversion_available', $available );
		}

		return $available;
	}

	/**
	 * Convert an already-uploaded attachment to WebP, if the current plan allows it.
	 *
	 * Silently does nothing (returns false) if $requested is false, so callers
	 * can pass the tool's raw convert_webp argument straight through.
	 *
	 * @param int  $attachment_id Attachment ID.
	 * @param bool $requested     Whether the caller asked for WebP conversion.
	 * @return true|false|WP_Error True on success, false if not requested, WP_Error on failure.
	 */
	public static function maybe_convert_to_webp( $attachment_id, $requested ) {
		if ( ! $requested ) {
			return false;
		}

		if ( ! self::webp_available() ) {
			return new WP_Error(
				'dmcp_webp_requires_pro',
				__( 'WebP conversion requires an active Pro (or higher) plan license.', 'digitalindo-mcp-claude' )
			);
		}

		return self::convert_to_webp( $attachment_id );
	}

	/**
	 * Convert an attachment's underlying file to WebP and update WordPress metadata.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return true|WP_Error
	 */
	public static function convert_to_webp( $attachment_id ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$file = get_attached_file( $attachment_id );

		if ( ! $file || ! file_exists( $file ) ) {
			return new WP_Error( 'dmcp_file_missing', __( 'Original attachment file not found.', 'digitalindo-mcp-claude' ) );
		}

		$mime = get_post_mime_type( $attachment_id );

		if ( 'image/webp' === $mime ) {
			return true;
		}

		if ( ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/gif' ), true ) ) {
			return new WP_Error( 'dmcp_unsupported_mime', __( 'Only JPEG, PNG, and GIF images can be converted to WebP.', 'digitalindo-mcp-claude' ) );
		}

		$editor = wp_get_image_editor( $file );

		if ( is_wp_error( $editor ) ) {
			return $editor;
		}

		if ( ! $editor->supports_mime_type( 'image/webp' ) ) {
			return new WP_Error( 'dmcp_webp_not_supported', __( "This server's image library does not support WebP conversion.", 'digitalindo-mcp-claude' ) );
		}

		$path_parts = pathinfo( $file );
		$webp_path  = trailingslashit( $path_parts['dirname'] ) . $path_parts['filename'] . '.webp';

		$saved = $editor->save( $webp_path, 'image/webp' );

		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		// Capture old metadata before it's overwritten, so old sub-size files can be cleaned up.
		$old_metadata = wp_get_attachment_metadata( $attachment_id );
		$old_dir      = trailingslashit( dirname( $file ) );

		update_attached_file( $attachment_id, $saved['path'] );

		wp_update_post(
			array(
				'ID'             => $attachment_id,
				'post_mime_type' => 'image/webp',
			)
		);

		$new_metadata = wp_generate_attachment_metadata( $attachment_id, $saved['path'] );
		wp_update_attachment_metadata( $attachment_id, $new_metadata );

		// Clean up the old original file.
		if ( file_exists( $file ) ) {
			wp_delete_file( $file );
		}

		// Clean up old generated sub-size files (thumbnails, medium, large, etc.).
		if ( ! empty( $old_metadata['sizes'] ) && is_array( $old_metadata['sizes'] ) ) {
			foreach ( $old_metadata['sizes'] as $size ) {
				if ( empty( $size['file'] ) ) {
					continue;
				}
				$old_size_path = $old_dir . $size['file'];
				if ( file_exists( $old_size_path ) ) {
					wp_delete_file( $old_size_path );
				}
			}
		}

		return true;
	}
}
