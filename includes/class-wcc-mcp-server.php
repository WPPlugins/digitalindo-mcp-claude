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
		$sources = self::tool_sources();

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
	 * One instance of every tool class. The server and the settings page both use
	 * this list, so a new group of tools cannot be missing from one of them.
	 *
	 * @return object[]
	 */
	public static function tool_sources() {
		return array(
			new DMCP_Tools_Posts(),
			new DMCP_Tools_SEO(),
			new DMCP_Tools_Taxonomies(),
			new DMCP_Tools_Terms(),
			new DMCP_Tools_ContentEdit(),
			new DMCP_Tools_Media(),
			new DMCP_Tools_StockPhotos(),
			new DMCP_Tools_WooCommerce(),
			new DMCP_Tools_WooAttributes(),
			new DMCP_Tools_CustomFields(),
			new DMCP_Tools_Elementor(),
			new DMCP_Tools_Elementor4(),
			new DMCP_Tools_Activity(),
			new DMCP_Tools_SEO_Audit(),
			new DMCP_Tools_Redirects(),
			new DMCP_Tools_Menus(),
			new DMCP_Tools_Design(),
			new DMCP_Tools_Modules(),
			new DMCP_Tools_BBPress(),
			new DMCP_Tools_WPLMS(),
		);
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
		DMCP_Auth::reset_request_state();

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

			// A key with a limited role only sees the tools it may use.
			if ( DMCP_Auth::is_api_key_request() && ! DMCP_Keys::allows( DMCP_Auth::current_role(), $def['name'] ) ) {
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
		$name      = isset( $params['name'] ) && is_string( $params['name'] ) ? sanitize_key( $params['name'] ) : '';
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

		// A key with a limited role (editor, read only) may only use the tools of that role.
		if ( DMCP_Auth::is_api_key_request() && ! DMCP_Keys::allows( DMCP_Auth::current_role(), $name ) ) {
			return $this->tool_error( sprintf(
				/* translators: 1: tool name, 2: role name */
				__( 'This key cannot use "%1$s": its role is "%2$s".', 'digitalindo-mcp-claude' ),
				$name,
				DMCP_Auth::current_role()
			) );
		}

		// Coerce/validate argument types against the tool's own schema, so a
		// malformed call (e.g. an array where a string is expected) is a clean
		// tool error instead of a PHP TypeError.
		$arguments = $this->normalize_arguments( $name, $arguments );
		if ( is_string( $arguments ) ) {
			return $this->tool_error( $arguments );
		}

		// API-key requests are administrator-equivalent by design. Anyone else
		// (cookie / Application Password) is limited to what their own WordPress
		// capabilities allow — an `edit_posts` user must not gain site-wide or
		// other-users' powers just because they can reach this endpoint.
		if ( ! DMCP_Auth::is_api_key_request() ) {
			$denied = $this->authorize_session_tool( $name, $arguments );
			if ( true !== $denied ) {
				return $this->tool_error( $denied );
			}
		}

		// Content types the site owner switched off or set to read only. Applies to every
		// kind of login, API keys included.
		$allowed = DMCP_Modules::check_tool( $name, $arguments );
		if ( true !== $allowed ) {
			return $this->tool_error( $allowed );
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
			'delete_term',
			'delete_media',
			'delete_block',
			'wc_delete_product_variation',
			'wc_delete_attribute',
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

		// Activity log: note the state of what is about to change (undo needs it).
		$activity = DMCP_Activity::instance();
		$context  = null;
		try {
			$context = $activity->begin( $name, $arguments );
		} catch ( Throwable $e ) {
			$context = null; // Logging must never stop the actual work.
		}

		try {
			$output = call_user_func( $this->tools[ $name ], $arguments );
		} catch ( Throwable $e ) {
			$output = $this->tool_error( $e->getMessage() );
		}

		try {
			$activity->finish( $context, $output );
		} catch ( Throwable $e ) {
			unset( $e ); // See above.
		}

		return $output;
	}

	/**
	 * Coerce tool arguments to the types declared in the tool's input schema.
	 *
	 * @param string $name      Tool name.
	 * @param array  $arguments Raw arguments.
	 * @return array|string Normalised arguments, or an error message string.
	 */
	private function normalize_arguments( $name, array $arguments ) {
		if ( empty( $this->tool_definitions[ $name ]['inputSchema']['properties'] ) ) {
			return $arguments;
		}

		$properties = (array) $this->tool_definitions[ $name ]['inputSchema']['properties'];

		foreach ( $arguments as $key => $value ) {
			if ( null === $value ) {
				unset( $arguments[ $key ] );
				continue;
			}

			if ( ! isset( $properties[ $key ]['type'] ) || ! is_string( $properties[ $key ]['type'] ) ) {
				continue;
			}

			$type = $properties[ $key ]['type'];

			switch ( $type ) {
				case 'string':
					if ( is_array( $value ) || is_object( $value ) ) {
						return $this->invalid_argument( $key, 'string' );
					}
					$arguments[ $key ] = (string) $value;
					break;

				case 'integer':
					if ( is_int( $value ) ) {
						break;
					}
					if ( ( is_float( $value ) && floor( $value ) === $value ) || ( is_string( $value ) && preg_match( '/^-?\d+$/', trim( $value ) ) ) ) {
						$arguments[ $key ] = (int) $value;
						break;
					}
					return $this->invalid_argument( $key, 'integer' );

				case 'number':
					if ( is_numeric( $value ) && ! is_string( $value ) ) {
						break;
					}
					if ( is_string( $value ) && is_numeric( $value ) ) {
						$arguments[ $key ] = $value + 0;
						break;
					}
					return $this->invalid_argument( $key, 'number' );

				case 'boolean':
					if ( is_bool( $value ) ) {
						break;
					}
					$bool = filter_var( $value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
					if ( is_scalar( $value ) && null !== $bool ) {
						$arguments[ $key ] = $bool;
						break;
					}
					return $this->invalid_argument( $key, 'boolean' );

				case 'array':
				case 'object':
					if ( is_string( $value ) ) {
						$decoded = json_decode( $value, true );
						if ( is_array( $decoded ) ) {
							$arguments[ $key ] = $decoded;
							break;
						}
					}
					if ( ! is_array( $value ) ) {
						return $this->invalid_argument( $key, $type );
					}
					break;
			}
		}

		return $arguments;
	}

	/**
	 * @param string $key      Argument name.
	 * @param string $expected Expected type.
	 * @return string
	 */
	private function invalid_argument( $key, $expected ) {
		return sprintf(
			/* translators: 1: argument name, 2: expected type */
			__( 'Invalid argument "%1$s": expected %2$s.', 'digitalindo-mcp-claude' ),
			sanitize_key( $key ),
			$expected
		);
	}

	/**
	 * Capability gate for non-API-key (WordPress user) requests.
	 *
	 * Fails closed: any tool not listed below requires `manage_options`.
	 *
	 * @param string $name Tool name.
	 * @param array  $args Normalised tool arguments.
	 * @return true|string True when allowed, otherwise an error message.
	 */
	private function authorize_session_tool( $name, array $args ) {
		$deny = __( 'You do not have permission to use this tool.', 'digitalindo-mcp-claude' );

		$id = function ( $key ) use ( $args ) {
			return isset( $args[ $key ] ) ? absint( $args[ $key ] ) : 0;
		};

		$can_edit = function ( $post_id ) {
			return $post_id && get_post( $post_id ) && current_user_can( 'edit_post', $post_id );
		};

		$term_cap = function ( $taxonomy, $cap_name ) {
			$tax = get_taxonomy( $taxonomy );
			return $tax && current_user_can( $tax->cap->$cap_name );
		};

		switch ( $name ) {
			// Activity log / undo: each undo is checked against the entry's own post again.
			case 'list_activity':
			case 'undo_activity':
				return current_user_can( 'edit_posts' ) ? true : $deny;

			// Site-wide read-only audit: reads every published item, so it needs access to everyone's content.
			case 'seo_audit':
				return current_user_can( 'edit_others_posts' ) ? true : $deny;

			// Reading definitions / generic lookups.
			case 'list_taxonomies':
			case 'list_post_types':
			case 'list_terms':
			case 'get_term':
			case 'elementor_list_widget_types':
			case 'elementor_get_widget_schema':
			case 'elementor_list_global_styles':
			case 'get_design_guide':
			case 'elementor_list_recipes':
			case 'elementor_search_icons':
			case 'elementor_analyze_style':
			case 'get_seo_templates':
			case 'list_categories':
			case 'list_tags':
			case 'wc_list_product_categories':
			case 'wc_list_product_tags':
				return current_user_can( 'edit_posts' ) ? true : $deny;

			// Forums: bbPress's own moderator rights.
			case 'bbp_list_forums':
			case 'bbp_list_topics':
			case 'bbp_get_topic':
			case 'bbp_create_topic':
			case 'bbp_create_reply':
			case 'bbp_moderate':
				return current_user_can( 'moderate' ) ? true : $deny;

			case 'bbp_create_forum':
				return current_user_can( 'publish_forums' ) ? true : $deny;

			// Courses: the course types' own rights, item by item.
			case 'wplms_list_courses':
				$obj = get_post_type_object( 'course' );
				return ( $obj && current_user_can( $obj->cap->edit_others_posts ) ) ? true : $deny;

			case 'wplms_get_course':
				return $can_edit( $id( 'course_id' ) ) ? true : $deny;

			case 'wplms_get_quiz':
				return $can_edit( $id( 'quiz_id' ) ) ? true : $deny;

			case 'wplms_update_question':
				return $can_edit( $id( 'question_id' ) ) ? true : $deny;

			case 'wplms_create_course':
			case 'wplms_create_unit':
			case 'wplms_create_quiz':
			case 'wplms_create_question':
				$obj = get_post_type_object( substr( $name, strlen( 'wplms_create_' ) ) );
				if ( ! $obj || ! current_user_can( $obj->cap->create_posts ) ) {
					return $deny;
				}
				if ( isset( $args['status'] ) && 'publish' === $args['status'] && ! current_user_can( $obj->cap->publish_posts ) ) {
					return $deny;
				}
				return true;

			case 'wplms_set_curriculum':
			case 'wplms_set_quiz_questions':
				$list = 'wplms_set_curriculum' === $name ? 'items' : 'questions';
				if ( ! $can_edit( $id( 'wplms_set_curriculum' === $name ? 'course_id' : 'quiz_id' ) ) ) {
					return $deny;
				}
				foreach ( isset( $args[ $list ] ) && is_array( $args[ $list ] ) ? $args[ $list ] : array() as $entry ) {
					if ( is_array( $entry ) && ! empty( $entry['id'] ) && ! $can_edit( absint( $entry['id'] ) ) ) {
						return $deny;
					}
				}
				return true;

			case 'wplms_update_settings':
				if ( ! $can_edit( $id( 'item_id' ) ) ) {
					return $deny;
				}
				$linked = isset( $args['settings']['course'] ) ? absint( $args['settings']['course'] ) : 0;
				return ( $linked && ! $can_edit( $linked ) ) ? $deny : true;

			// Listing other people's content, including drafts.
			case 'list_posts':
			case 'wc_list_products':
				// A non-public type has its own rules for who may see other people's items.
				$listed = 'list_posts' === $name && isset( $args['post_type'] ) ? get_post_type_object( sanitize_key( $args['post_type'] ) ) : null;
				if ( $listed && ! $listed->public && ! current_user_can( $listed->cap->edit_others_posts ) ) {
					return $deny;
				}
				return current_user_can( 'edit_others_posts' ) ? true : $deny;

			// Uploading / importing media.
			case 'upload_media':
			case 'list_media':
			case 'search_stock_photos':
			case 'import_stock_photo':
				return current_user_can( 'upload_files' ) ? true : $deny;

			case 'get_media':
			case 'update_media':
				return $can_edit( $id( 'attachment_id' ) ) ? true : $deny;

			case 'delete_media':
				return ( $id( 'attachment_id' ) && current_user_can( 'delete_post', $id( 'attachment_id' ) ) ) ? true : $deny;

			// Creating content.
			case 'create_post':
				$type = isset( $args['post_type'] ) ? sanitize_key( $args['post_type'] ) : 'post';
				$obj  = get_post_type_object( $type );
				if ( ! $obj || ! current_user_can( $obj->cap->create_posts ) ) {
					return $deny;
				}
				if ( isset( $args['status'] ) && in_array( $args['status'], array( 'publish', 'future' ), true ) && ! current_user_can( $obj->cap->publish_posts ) ) {
					return $deny;
				}
				return true;

			case 'wc_create_product':
				$obj = get_post_type_object( 'product' );
				if ( ! $obj || ! current_user_can( $obj->cap->create_posts ) ) {
					return $deny;
				}
				if ( isset( $args['status'] ) && 'publish' === $args['status'] && ! current_user_can( $obj->cap->publish_posts ) ) {
					return $deny;
				}
				return true;

			// Post / product / page scoped tools (post_id).
			case 'get_post_outline':
			case 'replace_in_post':
			case 'add_link_in_post':
			case 'insert_in_post':
			case 'replace_block':
			case 'delete_block':
			case 'get_post':
			case 'get_post_seo':
			case 'update_post':
			case 'set_yoast_seo':
			case 'set_rankmath_seo':
			case 'set_featured_image':
			case 'assign_categories':
			case 'assign_tags':
			case 'list_custom_fields':
			case 'get_custom_field':
			case 'elementor_get_page_structure':
			case 'elementor_get_element_details':
			case 'elementor_update_widget_settings':
			case 'elementor_insert_widget':
			case 'elementor_insert_container':
			case 'elementor_delete_element':
			case 'elementor_build_page':
			case 'elementor_build_from_recipes':
				if ( ! $can_edit( $id( 'post_id' ) ) ) {
					return $deny;
				}
				if ( 'update_post' === $name && isset( $args['status'] ) && in_array( $args['status'], array( 'publish', 'future' ), true ) ) {
					return current_user_can( 'publish_post', $id( 'post_id' ) ) ? true : $deny;
				}
				return true;

			case 'set_custom_field':
			case 'wc_set_custom_field':
			case 'delete_custom_field':
				$post_id = $id( 'post_id' );
				if ( ! $can_edit( $post_id ) ) {
					return $deny;
				}
				$meta_cap = 'delete_custom_field' === $name ? 'delete_post_meta' : 'edit_post_meta';
				return ( isset( $args['key'] ) && current_user_can( $meta_cap, $post_id, (string) $args['key'] ) ) ? true : $deny;

			case 'delete_post':
				return ( $id( 'post_id' ) && current_user_can( 'delete_post', $id( 'post_id' ) ) ) ? true : $deny;

			case 'wc_delete_product':
				return ( $id( 'product_id' ) && current_user_can( 'delete_post', $id( 'product_id' ) ) ) ? true : $deny;

			case 'wc_update_stock':
				if ( ! $can_edit( $id( 'product_id' ) ) ) {
					return $deny;
				}
				return ( ! $id( 'variation_id' ) || $can_edit( $id( 'variation_id' ) ) ) ? true : $deny;

			case 'wc_update_product':
			case 'wc_get_product':
			case 'wc_set_product_attributes':
			case 'wc_create_product_variation':
			case 'wc_list_product_variations':
				return $can_edit( $id( 'product_id' ) ) ? true : $deny;

			case 'wc_update_product_variation':
				return $can_edit( $id( 'variation_id' ) ) ? true : $deny;

			case 'wc_delete_product_variation':
				return ( $id( 'variation_id' ) && current_user_can( 'delete_post', $id( 'variation_id' ) ) ) ? true : $deny;

			case 'wc_list_attributes':
				return current_user_can( 'edit_posts' ) ? true : $deny;

			case 'wc_create_attribute':
			case 'wc_update_attribute':
			case 'wc_delete_attribute':
				return current_user_can( 'manage_product_terms' ) ? true : $deny;

			case 'elementor_extract_design_patterns':
				if ( ! current_user_can( 'edit_posts' ) ) {
					return $deny;
				}
				foreach ( isset( $args['post_ids'] ) ? (array) $args['post_ids'] : array() as $pid ) {
					if ( ! $can_edit( absint( $pid ) ) ) {
						return $deny;
					}
				}
				return true;

			// Taxonomy management.
			case 'create_term':
				return ( isset( $args['taxonomy'] ) && $term_cap( sanitize_key( (string) $args['taxonomy'] ), 'manage_terms' ) ) ? true : $deny;
			case 'update_term':
				return ( $id( 'term_id' ) && current_user_can( 'edit_term', $id( 'term_id' ) ) ) ? true : $deny;
			case 'delete_term':
				return ( $id( 'term_id' ) && current_user_can( 'delete_term', $id( 'term_id' ) ) ) ? true : $deny;
			case 'assign_terms':
				return ( $can_edit( $id( 'post_id' ) ) && isset( $args['taxonomy'] ) && $term_cap( sanitize_key( (string) $args['taxonomy'] ), 'assign_terms' ) ) ? true : $deny;

			case 'create_category':
				return $term_cap( 'category', 'manage_terms' ) ? true : $deny;
			case 'create_tag':
				return $term_cap( 'post_tag', 'manage_terms' ) ? true : $deny;
			case 'wc_create_product_category':
				return $term_cap( 'product_cat', 'manage_terms' ) ? true : $deny;
			case 'wc_create_product_tag':
				return $term_cap( 'product_tag', 'manage_terms' ) ? true : $deny;

			case 'wc_update_product_category':
				return ( $id( 'term_id' ) && current_user_can( 'edit_term', $id( 'term_id' ) ) ) ? true : $deny;
			case 'wc_delete_product_category':
				return ( $id( 'term_id' ) && current_user_can( 'delete_term', $id( 'term_id' ) ) ) ? true : $deny;

			// Term SEO / term meta.
			case 'set_yoast_seo_term':
			case 'set_rankmath_seo_term':
			case 'get_term_seo':
			case 'get_term_custom_field':
			case 'list_term_custom_fields':
			case 'set_term_custom_field':
			case 'delete_term_custom_field':
				return ( $id( 'term_id' ) && current_user_can( 'edit_term', $id( 'term_id' ) ) ) ? true : $deny;

			// Site-wide design / SEO / catalogue operations.
			case 'elementor_set_global_color':
			case 'elementor_delete_global_color':
			case 'elementor_set_global_font':
			case 'elementor_delete_global_font':
				return current_user_can( 'edit_theme_options' ) ? true : $deny;

			case 'wc_bulk_update_products':
				return current_user_can( 'manage_woocommerce' ) ? true : $deny;

			case 'set_seo_templates':
			default:
				return current_user_can( 'manage_options' ) ? true : $deny;
		}
	}

	/**
	 * Valid statuses for a post, from WordPress's registered post statuses.
	 *
	 * @param mixed $status Requested status.
	 * @return string|false Sanitised status, or false when invalid.
	 */
	public static function valid_post_status( $status ) {
		$status = sanitize_key( (string) $status );
		$allowed = array( 'draft', 'pending', 'private', 'publish', 'future' );

		return in_array( $status, $allowed, true ) ? $status : false;
	}

	/**
	 * Post types the tools may change. The owner chooses under Settings → Claude Modules;
	 * public types are on by default.
	 *
	 * @return string[]
	 */
	public static function writable_post_types() {
		return DMCP_Modules::types( 'write' );
	}

	/**
	 * Post types the tools may read (includes the writable ones).
	 *
	 * @return string[]
	 */
	public static function readable_post_types() {
		return DMCP_Modules::types( 'read' );
	}

	/**
	 * Sanitise a meta key without lowercasing it (sanitize_key would turn
	 * `productBrand` into `productbrand`, silently writing a different key).
	 *
	 * @param string $key Raw key.
	 * @return string Sanitised key, may be empty.
	 */
	public static function sanitize_meta_key( $key ) {
		$key = preg_replace( '/[^A-Za-z0-9_\-.:]/', '', (string) $key );

		return substr( $key, 0, 255 );
	}

	/**
	 * Internal meta keys that must never be written through the generic
	 * custom-field tools (doing so corrupts the page/attachment).
	 *
	 * @param string $key Meta key.
	 * @return bool
	 */
	public static function is_blocked_meta_key( $key ) {
		return in_array(
			$key,
			array(
				'_elementor_data',
				'_elementor_edit_mode',
				'_elementor_page_settings',
				'_elementor_template_type',
				'_wp_attached_file',
				'_wp_attachment_metadata',
				'_wp_trash_meta_status',
				'_wp_trash_meta_time',
				'_edit_lock',
				'_edit_last',
			),
			true
		);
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
