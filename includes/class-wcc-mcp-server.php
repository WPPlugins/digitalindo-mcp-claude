<?php
/**
 * MCP Server — implements Model Context Protocol over WordPress REST API.
 *
 * Protocol:  JSON-RPC 2.0 (MCP spec 2024-11-05 / Streamable HTTP transport)
 * Endpoints: POST /wp-json/wcc/v1/mcp
 *            GET  /wp-json/wcc/v1/sse   (SSE endpoint for Claude web)
 *            POST /wp-json/wcc/v1/messages (paired with SSE)
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers REST routes and dispatches JSON-RPC requests.
 */
class DMCP_MCP_Server {

	/**
	 * Auth handler.
	 *
	 * @var DMCP_Auth
	 */
	private $auth;

	/**
	 * All registered tool handlers.
	 *
	 * @var array  [ tool_name => callable ]
	 */
	private $tools = array();

	/**
	 * All registered tool definitions (for tools/list and plan checks).
	 *
	 * @var array  [ tool_name => definition_array ]
	 */
	private $tool_definitions = array();

	/**
	 * Constructor — wire up tool classes.
	 */
	public function __construct() {
		$this->auth = new DMCP_Auth();
		$this->register_tools();
	}

	/**
	 * Load tool definitions and handlers from all tool classes.
	 */
	private function register_tools() {
		$sources = array(
			new DMCP_Tools_Posts(),
			new DMCP_Tools_SEO(),
			new DMCP_Tools_Taxonomies(),
			new DMCP_Tools_Media(),
			new DMCP_Tools_StockPhotos(),
			new DMCP_Tools_WooCommerce(),
			new DMCP_Tools_CustomFields(),
			new DMCP_Tools_Elementor(),
		);

		foreach ( $sources as $source ) {
			// Register callables.
			foreach ( $source->get_tools() as $name => $handler ) {
				$this->tools[ $name ] = $handler;
			}

			// Index definitions by tool name for fast lookup.
			foreach ( $source->get_tool_definitions() as $def ) {
				if ( isset( $def['name'] ) ) {
					$this->tool_definitions[ $def['name'] ] = $def;
				}
			}
		}
	}

	/**
	 * Register WordPress REST routes.
	 */
	public function register_routes() {
		// Add CORS headers for all MCP routes so Claude's servers can connect.
		add_filter( 'rest_pre_serve_request', array( $this, 'add_cors_headers' ), 10, 4 );

		// Streamable HTTP — accepts GET (discovery), POST (JSON-RPC), and OPTIONS (CORS preflight).
		// Streamable HTTP transport — GET (discovery), POST (JSON-RPC), OPTIONS (CORS).
		// permission_callback validates the API key or WordPress user capability.
		// OPTIONS is left public so CORS preflight requests from browsers succeed.
		register_rest_route(
			DMCP_MCP_NAMESPACE,
			'/mcp',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'handle_mcp_discovery' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'handle_mcp' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
				array(
					'methods'             => 'OPTIONS',
					'callback'            => array( $this, 'handle_options' ),
					'permission_callback' => '__return_true', // Public: CORS preflight must not require auth.
				),
			)
		);

		// SSE endpoint — opens persistent connection for Claude web.
		register_rest_route(
			DMCP_MCP_NAMESPACE,
			'/sse',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'handle_sse' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		// Message endpoint paired with SSE transport.
		register_rest_route(
			DMCP_MCP_NAMESPACE,
			'/messages',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'handle_sse_message' ),
					'permission_callback' => array( $this, 'check_permission' ),
				),
				array(
					'methods'             => 'OPTIONS',
					'callback'            => array( $this, 'handle_options' ),
					'permission_callback' => '__return_true', // Public: CORS preflight must not require auth.
				),
			)
		);
	}

	/**
	 * Verify the request is authorised before any callback runs.
	 *
	 * Accepts two authentication modes:
	 *   1. DMCP API key (X-WCC-API-Key header, Bearer token, or ?api_key= param).
	 *      The API key is admin-generated and grants full content management access.
	 *   2. WordPress Application Password / cookie session with edit_posts capability.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return true|WP_Error True if authorised, WP_Error otherwise.
	 */
	public function check_permission( WP_REST_Request $request ) {
		// 1. API key authentication (non-interactive clients such as Claude AI).
		$api_key = $this->auth->get_api_key_from_request( $request );
		if ( $api_key ) {
			return $this->auth->verify_api_key( $api_key );
		}

		// 2. WordPress user session / Application Password.
		$user = wp_get_current_user();
		if ( $user && $user->exists() && user_can( $user, 'edit_posts' ) ) {
			return true;
		}

		return new WP_Error(
			'dmcp_unauthorized',
			__( 'Authentication required. Provide a valid API key or a WordPress Application Password.', 'digitalindo-mcp-claude' ),
			array( 'status' => 401 )
		);
	}

	/**
	 * Add CORS headers so Claude AI servers can reach our endpoints.
	 *
	 * @param bool             $served  Whether the request has already been served.
	 * @param WP_HTTP_Response $result  Result to send.
	 * @param WP_REST_Request  $request Request used to generate the response.
	 * @param WP_REST_Server   $server  Server instance.
	 * @return bool
	 */
	public function add_cors_headers( $served, $result, $request, $server ) {
		$route = $request->get_route();
		if ( strpos( $route, '/' . DMCP_MCP_NAMESPACE . '/' ) !== false ) {
			header( 'Access-Control-Allow-Origin: *' );
			header( 'Access-Control-Allow-Methods: GET, POST, OPTIONS' );
			header( 'Access-Control-Allow-Headers: Content-Type, X-WCC-API-Key, Authorization' );
			header( 'Access-Control-Max-Age: 86400' );
		}
		return $served;
	}

	/**
	 * Handle OPTIONS preflight requests.
	 *
	 * @return WP_REST_Response
	 */
	public function handle_options() {
		$response = new WP_REST_Response( null, 204 );
		$response->header( 'Access-Control-Allow-Origin', '*' );
		$response->header( 'Access-Control-Allow-Methods', 'GET, POST, OPTIONS' );
		$response->header( 'Access-Control-Allow-Headers', 'Content-Type, X-WCC-API-Key, Authorization' );
		return $response;
	}

	// -------------------------------------------------------------------------
	// Streamable HTTP handler
	// -------------------------------------------------------------------------

	/**
	 * GET /mcp — discovery endpoint so Claude web can verify connectivity.
	 *
	 * Returns server info so the client knows the endpoint is alive and
	 * what protocol version it speaks.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response
	 */
	public function handle_mcp_discovery( WP_REST_Request $request ) {
		$auth = $this->auth->verify_request( $request );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		return rest_ensure_response( array(
			'name'            => 'Digitalindo MCP for Claude AI',
			'version'         => DMCP_VERSION,
			'protocolVersion' => '2024-11-05',
			'transport'       => 'streamable-http',
		) );
	}

	/**
	 * Main MCP handler (Streamable HTTP transport).
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle_mcp( WP_REST_Request $request ) {
		$auth = $this->auth->verify_request( $request );
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$body = $request->get_json_params();

		// Handle batch requests (array of messages).
		if ( isset( $body[0] ) && is_array( $body[0] ) ) {
			$responses = array();
			foreach ( $body as $message ) {
				$result = $this->dispatch( $message );
				if ( null !== $result ) {
					$responses[] = $result;
				}
			}
			return rest_ensure_response( $responses );
		}

		// Single message.
		$response = $this->dispatch( $body );
		if ( null === $response ) {
			// Notification — no response body per JSON-RPC spec.
			return new WP_REST_Response( null, 204 );
		}

		return rest_ensure_response( $response );
	}

	// -------------------------------------------------------------------------
	// SSE transport handlers
	// -------------------------------------------------------------------------

	/**
	 * SSE endpoint — keeps connection open and sends the message endpoint URL.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 */
	public function handle_sse( WP_REST_Request $request ) {
		$auth = $this->auth->verify_request( $request );
		if ( is_wp_error( $auth ) ) {
			// Return JSON error instead of bare 401 so Claude can read the message.
			status_header( 401 );
			header( 'Content-Type: application/json' );
			echo wp_json_encode( array( 'error' => 'Invalid or missing API key. Append ?api_key=YOUR_KEY to the URL.' ) );
			exit;
		}

		// Disable output buffering for streaming.
		if ( ob_get_level() ) {
			ob_end_clean();
		}

		header( 'Content-Type: text/event-stream' );
		header( 'Cache-Control: no-cache' );
		header( 'X-Accel-Buffering: no' );
		header( 'Access-Control-Allow-Origin: *' );

		// Build messages URL — carry the api_key forward so Claude can POST back.
		$messages_url = rest_url( DMCP_MCP_NAMESPACE . '/messages' );
		$api_key      = $request->get_param( 'api_key' );
		if ( $api_key ) {
			$messages_url = add_query_arg( 'api_key', rawurlencode( $api_key ), $messages_url );
		}

		// Send endpoint event so Claude knows where to POST messages.
		echo "event: endpoint\n";
		echo 'data: ' . esc_url( $messages_url ) . "\n\n";
		flush();

		// Keep connection alive — exit when client disconnects.
		while ( ! connection_aborted() ) {
			echo ": keep-alive\n\n";
			flush();
			sleep( 15 );
		}
		exit;
	}

	/**
	 * Handle messages posted via SSE transport.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle_sse_message( WP_REST_Request $request ) {
		return $this->handle_mcp( $request );
	}

	// -------------------------------------------------------------------------
	// JSON-RPC dispatcher
	// -------------------------------------------------------------------------

	/**
	 * Route a JSON-RPC message to the correct handler.
	 *
	 * @param array $message Decoded JSON-RPC message.
	 * @return array|null Response array or null for notifications.
	 */
	private function dispatch( $message ) {
		if ( ! is_array( $message ) || empty( $message['jsonrpc'] ) || '2.0' !== $message['jsonrpc'] ) {
			return $this->rpc_error( null, -32600, __( 'Invalid JSON-RPC request.', 'digitalindo-mcp-claude' ) );
		}

		$method = isset( $message['method'] ) ? $message['method'] : '';
		$id     = isset( $message['id'] ) ? $message['id'] : null;
		$params = isset( $message['params'] ) ? $message['params'] : array();

		// Notifications have no id — process but return nothing.
		$is_notification = ! array_key_exists( 'id', $message );

		$result = null;

		switch ( $method ) {
			case 'initialize':
				$result = $this->rpc_result( $id, $this->method_initialize( $params ) );
				break;

			case 'notifications/initialized':
				// No response needed.
				return null;

			case 'ping':
				$result = $this->rpc_result( $id, new stdClass() );
				break;

			case 'tools/list':
				$result = $this->rpc_result( $id, $this->method_tools_list() );
				break;

			case 'tools/call':
				$result = $this->rpc_result( $id, $this->method_tools_call( $params ) );
				break;

			default:
				if ( $is_notification ) {
					return null;
				}
				$result = $this->rpc_error( $id, -32601, __( 'Method not found.', 'digitalindo-mcp-claude' ) );
		}

		return $is_notification ? null : $result;
	}

	// -------------------------------------------------------------------------
	// MCP method implementations
	// -------------------------------------------------------------------------

	/**
	 * Handle 'initialize' — return server capabilities.
	 *
	 * @param array $params Client capabilities.
	 * @return array Server info.
	 */
	private function method_initialize( $params ) {
		return array(
			'protocolVersion' => '2024-11-05',
			'capabilities'    => array(
				'tools' => array(
					'listChanged' => false,
				),
			),
			'serverInfo'      => array(
				'name'    => 'Digitalindo MCP for Claude AI',
				'version' => DMCP_VERSION,
			),
		);
	}

	/**
	 * Handle 'tools/list' — return all available tool definitions.
	 *
	 * @return array
	 */
	private function method_tools_list() {
		$enabled = $this->get_enabled_tools();
		$list    = array();

		foreach ( $this->tool_definitions as $def ) {
			if ( ! in_array( $def['name'], $enabled, true ) ) {
				continue;
			}

			// Strip internal key before sending to client (not part of MCP spec).
			unset( $def['plan_required'] );

			$list[] = $def;
		}

		return array( 'tools' => $list );
	}

	/**
	 * Handle 'tools/call' — execute a named tool.
	 *
	 * @param array $params { name, arguments }.
	 * @return array MCP content result.
	 */
	private function method_tools_call( $params ) {
		$name      = isset( $params['name'] ) ? sanitize_key( $params['name'] ) : '';
		$arguments = isset( $params['arguments'] ) && is_array( $params['arguments'] ) ? $params['arguments'] : array();

		$enabled = $this->get_enabled_tools();
		if ( ! in_array( $name, $enabled, true ) ) {
			return $this->tool_error( sprintf(
				/* translators: %s: tool name */
				__( 'Tool "%s" is not available or has been disabled.', 'digitalindo-mcp-claude' ),
				$name
			) );
		}

		if ( ! isset( $this->tools[ $name ] ) || ! is_callable( $this->tools[ $name ] ) ) {
			return $this->tool_error( sprintf(
				/* translators: %s: tool name */
				__( 'Tool "%s" is not registered.', 'digitalindo-mcp-claude' ),
				$name
			) );
		}

		// Destructive operations require delete_posts capability for WP user sessions.
		// API-key requests are impersonated as an administrator (see
		// DMCP_Auth::impersonate_administrator()), so they always pass this
		// check — this only meaningfully blocks cookie/app-password auth.
		$destructive_tools = array(
			'delete_post',
			'wc_delete_product',
			'wc_delete_product_category',
			'elementor_delete_element',
			'elementor_delete_global_color',
			'elementor_delete_global_font',
			'delete_custom_field',
			'delete_term_custom_field',
		);
		if ( in_array( $name, $destructive_tools, true ) ) {
			$user = wp_get_current_user();
			// If a user is set (non-API-key request) they must have delete_posts.
			if ( $user && $user->exists() && ! user_can( $user, 'delete_posts' ) ) {
				return $this->tool_error(
					__( 'You do not have permission to delete posts.', 'digitalindo-mcp-claude' )
				);
			}
		}

		try {
			$output = call_user_func( $this->tools[ $name ], $arguments );
		} catch ( Exception $e ) {
			return $this->tool_error( $e->getMessage() );
		}

		return $output;
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Get the list of enabled tool names from settings.
	 *
	 * `enabled_tools` is a snapshot of what was checked the last time the
	 * settings page was saved. A tool added in a later release won't be in
	 * that old snapshot — without correcting for this, every new tool would
	 * be silently invisible to any site that has ever saved this page, even
	 * though the admin never chose to disable it.
	 *
	 * `known_tools` (saved alongside `enabled_tools` since 1.5.1) is the full
	 * tool list that existed at save time, so we can tell "explicitly
	 * unchecked" apart from "didn't exist yet": only a tool present in
	 * `known_tools` but absent from `enabled_tools` counts as disabled. For
	 * settings saved before 1.5.1 (no `known_tools` yet), we fall back to
	 * `enabled_tools` itself as the known set, so nothing is considered
	 * explicitly disabled and every tool defaults back on.
	 *
	 * @return string[]
	 */
	private function get_enabled_tools() {
		$settings  = get_option( 'dmcp_settings', array() );
		$all_tools = array_keys( $this->tools );

		if ( empty( $settings['enabled_tools'] ) || ! is_array( $settings['enabled_tools'] ) ) {
			return $all_tools;
		}

		$known_tools = isset( $settings['known_tools'] ) && is_array( $settings['known_tools'] )
			? $settings['known_tools']
			: $settings['enabled_tools'];

		$explicitly_disabled = array_diff( $known_tools, $settings['enabled_tools'] );

		return array_diff( $all_tools, $explicitly_disabled );
	}

	/**
	 * Build a JSON-RPC success response.
	 *
	 * @param mixed $id     Request ID.
	 * @param mixed $result Result value.
	 * @return array
	 */
	private function rpc_result( $id, $result ) {
		return array(
			'jsonrpc' => '2.0',
			'id'      => $id,
			'result'  => $result,
		);
	}

	/**
	 * Build a JSON-RPC error response.
	 *
	 * @param mixed  $id      Request ID.
	 * @param int    $code    JSON-RPC error code.
	 * @param string $message Human-readable message.
	 * @return array
	 */
	private function rpc_error( $id, $code, $message ) {
		return array(
			'jsonrpc' => '2.0',
			'id'      => $id,
			'error'   => array(
				'code'    => $code,
				'message' => $message,
			),
		);
	}

	/**
	 * Build an MCP tool error content block.
	 *
	 * @param string $message Error description.
	 * @return array
	 */
	public static function tool_error( $message ) {
		return array(
			'isError' => true,
			'content' => array(
				array(
					'type' => 'text',
					'text' => $message,
				),
			),
		);
	}

	/**
	 * Build an MCP tool success content block.
	 *
	 * @param string $message Success description.
	 * @return array
	 */
	public static function tool_success( $message ) {
		return array(
			'content' => array(
				array(
					'type' => 'text',
					'text' => $message,
				),
			),
		);
	}
}
