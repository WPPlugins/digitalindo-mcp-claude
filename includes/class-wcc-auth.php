<?php
/**
 * Authentication handler for MCP requests.
 *
 * Supports two modes:
 *   1. WCC API Key (X-WCC-API-Key header or ?api_key query param)
 *   2. WordPress Application Passwords (Basic Auth)
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles API key and Application Password authentication.
 */
class DMCP_Auth {

	/**
	 * Verify an incoming REST request is authenticated.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return true|WP_Error True on success, WP_Error on failure.
	 */
	public function verify_request( WP_REST_Request $request ) {
		// Try API key first.
		$api_key = $this->get_api_key_from_request( $request );
		if ( $api_key ) {
			return $this->verify_api_key( $api_key );
		}

		// Fall back to WordPress Application Passwords / Basic Auth.
		return $this->verify_application_password( $request );
	}

	/**
	 * Extract API key from headers or query param.
	 *
	 * Public so DMCP_MCP_Server::check_permission() can call it directly.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return string|null API key or null if not present.
	 */
	public function get_api_key_from_request( WP_REST_Request $request ) {
		// 1. Custom header: X-WCC-API-Key
		$key = $request->get_header( 'X-WCC-API-Key' );
		if ( $key ) {
			return sanitize_text_field( $key );
		}

		// 2. Standard Bearer token: Authorization: Bearer <key>
		$auth_header = $request->get_header( 'Authorization' );
		if ( $auth_header && 0 === strncasecmp( $auth_header, 'Bearer ', 7 ) ) {
			$key = trim( substr( $auth_header, 7 ) );
			if ( $key ) {
				return sanitize_text_field( $key );
			}
		}

		// 3. Query parameter: ?api_key=<key>
		$key = $request->get_param( 'api_key' );
		if ( $key ) {
			return sanitize_text_field( $key );
		}

		return null;
	}

	/**
	 * Whether the current request was authenticated with the DMCP API key
	 * (as opposed to a WordPress user session / Application Password).
	 *
	 * API-key requests are admin-equivalent by design. Session requests are
	 * limited to what the logged-in user's own capabilities allow — see
	 * DMCP_MCP_Server::authorize_session_tool().
	 *
	 * @var bool
	 */
	private static $api_key_request = false;

	/**
	 * @return bool
	 */
	public static function is_api_key_request() {
		return self::$api_key_request;
	}

	/**
	 * Forget any previous authentication result. Called at the start of every
	 * permission check so one request's API-key status can never carry over to
	 * the next one handled by the same PHP process.
	 */
	public static function reset_request_state() {
		self::$api_key_request = false;
		self::$key_role        = 'full';
		self::$key_label       = '';
	}

	/**
	 * Role of the key that authenticated this request ('full' for the main key).
	 *
	 * @var string
	 */
	private static $key_role = 'full';

	/**
	 * Name of an extra key ('' for the main key).
	 *
	 * @var string
	 */
	private static $key_label = '';

	/**
	 * @return string 'full', 'editor' or 'viewer'.
	 */
	public static function current_role() {
		return self::$key_role;
	}

	/**
	 * Who to show in the activity log for an API-key request.
	 *
	 * @return string
	 */
	public static function actor_label() {
		return '' === self::$key_label ? 'API key' : 'API key: ' . self::$key_label;
	}

	/**
	 * Verify the supplied API key matches the main key or one of the extra connection keys.
	 *
	 * Public so DMCP_MCP_Server::check_permission() can call it directly.
	 * Repeated failures from one IP are throttled (see throttle_key()).
	 *
	 * @param string $key Supplied API key.
	 * @return true|WP_Error
	 */
	public function verify_api_key( $key ) {
		$throttle = $this->throttle_key();
		$max      = (int) apply_filters( 'dmcp_auth_max_failures', 10 );

		if ( $max > 0 && (int) get_transient( $throttle ) >= $max ) {
			return new WP_Error(
				'dmcp_too_many_attempts',
				__( 'Too many failed authentication attempts. Try again later.', 'digitalindo-mcp-claude' ),
				array( 'status' => 429 )
			);
		}

		$stored = get_option( 'dmcp_api_key', '' );
		$main   = ! empty( $stored ) && hash_equals( $stored, (string) $key );
		$extra  = $main ? null : DMCP_Keys::find( $key );

		if ( ! $main && ! $extra ) {
			set_transient(
				$throttle,
				(int) get_transient( $throttle ) + 1,
				(int) apply_filters( 'dmcp_auth_lockout_seconds', 15 * MINUTE_IN_SECONDS )
			);

			return new WP_Error(
				'dmcp_invalid_api_key',
				__( 'Invalid API key.', 'digitalindo-mcp-claude' ),
				array( 'status' => 401 )
			);
		}

		delete_transient( $throttle );

		self::$api_key_request = true;
		self::$key_role        = $extra ? $extra['role'] : 'full';
		self::$key_label       = $extra ? (string) $extra['label'] : '';
		if ( $extra ) {
			DMCP_Keys::touch( $extra['id'] );
		}
		$this->impersonate_administrator();

		return true;
	}

	/**
	 * Transient name used to count failed API-key attempts for this client.
	 * Keyed on REMOTE_ADDR only — forwarded-for headers are client-controlled
	 * and would let an attacker dodge the limit.
	 *
	 * @return string
	 */
	private function throttle_key() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';

		return 'dmcp_authfail_' . md5( $ip );
	}

	/**
	 * Establish a real WordPress user context for API-key requests.
	 *
	 * The API key is admin-generated and already trusted with full content
	 * management access, but WordPress core and third-party plugins (e.g.
	 * Elementor's Document::save()) gate writes behind current_user_can()
	 * checks that only pass for an actual logged-in user. Without this, those
	 * checks silently no-op for every API-key request even though the key
	 * itself carries full trust — impersonating an administrator here makes
	 * that already-intended trust level actually take effect.
	 *
	 * Runs only after the key itself has been verified, and replaces any
	 * other user already attached to the request: a valid key always means
	 * administrator-level access, never less (and never a confusing mix).
	 */
	private function impersonate_administrator() {
		$admins = get_users(
			array(
				'role'    => 'administrator',
				'orderby' => 'ID',
				'order'   => 'ASC',
				'number'  => 1,
				'fields'  => 'ID',
			)
		);

		if ( empty( $admins ) ) {
			$admins = get_users(
				array(
					'capability' => 'manage_options',
					'orderby'    => 'ID',
					'order'      => 'ASC',
					'number'     => 1,
					'fields'     => 'ID',
				)
			);
		}

		if ( ! empty( $admins ) ) {
			wp_set_current_user( (int) $admins[0] );
		}
	}

	/**
	 * Verify using WordPress Application Passwords (Basic Auth).
	 * WordPress core handles the actual credential check; we only
	 * confirm the current request is authenticated.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return true|WP_Error
	 */
	private function verify_application_password( WP_REST_Request $request ) {
		$user = wp_get_current_user();

		if ( ! $user || ! $user->exists() ) {
			return new WP_Error(
				'dmcp_unauthenticated',
				__( 'Authentication required. Provide X-WCC-API-Key header or WordPress Application Password.', 'digitalindo-mcp-claude' ),
				array( 'status' => 401 )
			);
		}

		if ( ! user_can( $user, 'edit_posts' ) ) {
			return new WP_Error(
				'dmcp_forbidden',
				__( 'Your user account does not have permission to manage content.', 'digitalindo-mcp-claude' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Regenerate and save a new API key.
	 *
	 * @return string New API key.
	 */
	public static function regenerate_api_key() {
		$key = wp_generate_password( 40, false );
		update_option( 'dmcp_api_key', $key );
		return $key;
	}
}
