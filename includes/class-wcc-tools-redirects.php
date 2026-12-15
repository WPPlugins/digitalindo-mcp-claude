<?php
/**
 * Redirect tools for MCP (free for every plan).
 *
 * Tools: list_redirects, add_redirect, update_redirect, delete_redirect, test_redirect
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets Claude manage 301/302/307/308 redirects.
 */
class DMCP_Tools_Redirects {

	/**
	 * @return array tool name => callable.
	 */
	public function get_tools() {
		return array(
			'list_redirects'  => array( $this, 'list_redirects' ),
			'add_redirect'    => array( $this, 'add_redirect' ),
			'update_redirect' => array( $this, 'update_redirect' ),
			'delete_redirect' => array( $this, 'delete_redirect' ),
			'test_redirect'   => array( $this, 'test_redirect' ),
		);
	}

	/**
	 * @return array MCP tool definitions.
	 */
	public function get_tool_definitions() {
		$rule_props = array(
			'from'  => array( 'type' => 'string', 'description' => 'The OLD address, as a path on this site, e.g. "/old-page" (a full address of this site works too; query strings are ignored).' ),
			'to'    => array( 'type' => 'string', 'description' => 'Where visitors should go: a path on this site ("/new-page", may include ?query or #anchor) or a full http(s) address (e.g. when moving to another domain).' ),
			'code'  => array( 'type' => 'integer', 'enum' => array( 301, 302, 307, 308 ), 'description' => '301 = moved for good (default; passes SEO value). 302/307 = temporary. 308 = permanent, keeps the request method.' ),
			'match' => array( 'type' => 'string', 'enum' => array( 'exact', 'prefix' ), 'description' => '"exact" (default): only this address. "prefix": this address and everything under it, with the rest of the path carried over (/old-blog/post-1 → /blog/post-1).' ),
			'note'  => array( 'type' => 'string', 'description' => 'Optional reminder of why (200 characters).' ),
		);

		return array(
			array(
				'name'        => 'list_redirects',
				'description' => 'List the redirects this plugin applies on the site (id, from, to, code, exact/prefix, note). Optionally filter by text. Use before adding one, to avoid duplicates and chains.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'search' => array( 'type' => 'string', 'description' => 'Only rules whose from, to or note contain this text.' ),
					),
				),
			),
			array(
				'name'        => 'add_redirect',
				'description' => 'Add a redirect (default 301, permanent) from an old address to a new one. Applied to normal page visits only (GET/HEAD), before WordPress looks the page up. The query string of the visit is carried over. Refused, with an explanation, when it would loop, start from the home page, wp-admin/login/REST, or hide a page that is live right now (pass allow_live=true only if that is intended). Notes warn about chains (A→B→C): point at the final address instead. Logged and undoable. Use dry_run=true to check without saving. For a page you moved or deleted, redirect its old address to the closest matching page, not blindly to the home page.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array_merge(
						$rule_props,
						array(
							'allow_live' => array( 'type' => 'boolean', 'description' => 'Allow redirecting an address that currently shows a published page. Default false.' ),
							'dry_run'    => array( 'type' => 'boolean', 'description' => 'Check only, save nothing. Default false.' ),
						)
					),
					'required'   => array( 'from', 'to' ),
				),
			),
			array(
				'name'        => 'update_redirect',
				'description' => 'Change a redirect by id (from list_redirects). Send only what changes. The same safety checks as add_redirect apply. Logged and undoable.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array_merge(
						array( 'id' => array( 'type' => 'string', 'description' => 'Redirect id.' ) ),
						$rule_props,
						array(
							'allow_live' => array( 'type' => 'boolean', 'description' => 'Allow a source that shows a published page.' ),
							'dry_run'    => array( 'type' => 'boolean', 'description' => 'Check only.' ),
						)
					),
					'required'   => array( 'id' ),
				),
			),
			array(
				'name'        => 'delete_redirect',
				'description' => 'Remove a redirect by id. The old address then behaves as before (usually a 404). Logged and undoable.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'id' => array( 'type' => 'string', 'description' => 'Redirect id from list_redirects.' ),
					),
					'required'   => array( 'id' ),
				),
			),
			array(
				'name'        => 'test_redirect',
				'description' => 'Read-only: say what happens when a visitor opens an address on this site — which rule applies, the status code and the final destination (following chains). Use after add_redirect to confirm.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'url' => array( 'type' => 'string', 'description' => 'Path or full address on this site, e.g. "/old-page?utm_source=x".' ),
					),
					'required'   => array( 'url' ),
				),
			),
		);
	}

	/**
	 * One-line description of a rule.
	 *
	 * @param array $r Rule.
	 * @return string
	 */
	private function line( array $r ) {
		return sprintf( '[%s] %s %s%s → %s (%d)%s', $r['id'], $r['match'], $r['from'], 'prefix' === $r['match'] ? '/*' : '', $r['to'], $r['code'], '' !== $r['note'] ? ' — ' . $r['note'] : '' );
	}

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function list_redirects( $args ) {
		$rules  = array_values( DMCP_Redirects::all() );
		$search = isset( $args['search'] ) && is_string( $args['search'] ) ? strtolower( trim( $args['search'] ) ) : '';
		if ( '' !== $search ) {
			$rules = array_values(
				array_filter(
					$rules,
					function ( $r ) use ( $search ) {
						return false !== strpos( strtolower( $r['from'] . ' ' . $r['to'] . ' ' . $r['note'] ), $search );
					}
				)
			);
		}

		$out = array(
			'count' => count( $rules ),
			'limit' => DMCP_Redirects::MAX,
			'rules' => $rules,
		);

		return DMCP_MCP_Server::tool_success( wp_json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function add_redirect( $args ) {
		$dry   = ! empty( $args['dry_run'] );
		$added = DMCP_Redirects::add( $args, $dry );
		if ( is_wp_error( $added ) ) {
			return DMCP_MCP_Server::tool_error( $added->get_error_message() );
		}

		$text = ( $dry ? 'Dry run: this redirect would be added (nothing saved): ' : 'Redirect added. ' ) . $this->line( $added['rule'] );
		if ( $added['notes'] ) {
			$text .= "\n" . implode( "\n", $added['notes'] );
		}

		return DMCP_MCP_Server::tool_success( $text );
	}

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function update_redirect( $args ) {
		$id = isset( $args['id'] ) && is_string( $args['id'] ) ? sanitize_key( $args['id'] ) : '';
		if ( '' === $id ) {
			return DMCP_MCP_Server::tool_error( __( 'id is required.', 'digitalindo-mcp-claude' ) );
		}
		$dry  = ! empty( $args['dry_run'] );
		$done = DMCP_Redirects::update( $id, $args, $dry );
		if ( is_wp_error( $done ) ) {
			return DMCP_MCP_Server::tool_error( $done->get_error_message() );
		}

		$text = ( $dry ? 'Dry run: the redirect would become (nothing saved): ' : 'Redirect updated. ' ) . $this->line( $done['rule'] );
		if ( $done['notes'] ) {
			$text .= "\n" . implode( "\n", $done['notes'] );
		}

		return DMCP_MCP_Server::tool_success( $text );
	}

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function delete_redirect( $args ) {
		$id = isset( $args['id'] ) && is_string( $args['id'] ) ? sanitize_key( $args['id'] ) : '';
		if ( '' === $id ) {
			return DMCP_MCP_Server::tool_error( __( 'id is required.', 'digitalindo-mcp-claude' ) );
		}
		$gone = DMCP_Redirects::delete( $id );
		if ( is_wp_error( $gone ) ) {
			return DMCP_MCP_Server::tool_error( $gone->get_error_message() );
		}

		return DMCP_MCP_Server::tool_success( 'Redirect removed: ' . $this->line( $gone ) );
	}

	/**
	 * @param array $args Arguments.
	 * @return array
	 */
	public function test_redirect( $args ) {
		$url  = isset( $args['url'] ) && is_string( $args['url'] ) ? $args['url'] : '';
		$path = DMCP_Redirects::clean_from( $url );
		if ( is_wp_error( $path ) ) {
			return DMCP_MCP_Server::tool_error( $path->get_error_message() );
		}
		if ( '' === $path ) {
			$path = '/';
		}

		$first = DMCP_Redirects::match( $path );
		if ( ! $first ) {
			return DMCP_MCP_Server::tool_success( sprintf( 'No redirect applies to %s: WordPress handles it as usual.', $path ) );
		}

		$trail = DMCP_Redirects::follow( $path, DMCP_Redirects::all() );
		$out   = array(
			'path'        => $path,
			'rule'        => $first['rule'],
			'status_code' => (int) $first['rule']['code'],
			'goes_to'     => DMCP_Redirects::absolute( $first['destination'] ),
			'hops'        => count( $trail['hops'] ),
			'final'       => DMCP_Redirects::absolute( $trail['end'] ),
			'loop'        => $trail['loop'],
		);

		return DMCP_MCP_Server::tool_success( wp_json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	}
}
