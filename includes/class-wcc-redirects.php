<?php
/**
 * Redirects (301 and friends): the rules, the checks that keep them safe, and the front-end redirect itself.
 *
 * Rules are kept in one option (dmcp_redirects). Matching is by path only: exact, or a whole folder
 * ("prefix"), never a regular expression the site owner would have to trust. Every change goes through
 * add()/update()/delete() so loops, the home page, admin and REST addresses, and live pages are guarded in one place.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redirect rules and the template_redirect hook that applies them.
 */
class DMCP_Redirects {

	const OPTION = 'dmcp_redirects';
	const MAX    = 300;

	/**
	 * Status codes a rule may use.
	 *
	 * @var int[]
	 */
	const CODES = array( 301, 302, 307, 308 );

	/**
	 * Addresses a rule may never start from: they would lock the owner out or break the plugin itself.
	 *
	 * @var string[]
	 */
	const RESERVED = array( '/wp-admin', '/wp-login.php', '/wp-json', '/wp-cron.php', '/xmlrpc.php', '/wp-content', '/wp-includes' );

	/**
	 * Hook the front end.
	 */
	public static function init() {
		// Priority 0: before WordPress's own canonical/old-slug redirects, so an explicit rule wins.
		add_action( 'template_redirect', array( __CLASS__, 'maybe_redirect' ), 0 );
	}

	// ------------------------------------------------------------------
	// Storage
	// ------------------------------------------------------------------

	/**
	 * All rules.
	 *
	 * @return array id => rule.
	 */
	public static function all() {
		$rules = get_option( self::OPTION, array() );

		return is_array( $rules ) ? $rules : array();
	}

	/**
	 * Replace all rules.
	 *
	 * @param array $rules id => rule.
	 */
	public static function save( array $rules ) {
		// Autoloaded on purpose: it is read on every page view, and the cap keeps it small.
		update_option( self::OPTION, $rules, true );
	}

	// ------------------------------------------------------------------
	// Addresses
	// ------------------------------------------------------------------

	/**
	 * Path of the site's own address (empty for a site in the web root, "/blog" for one in a sub-folder).
	 *
	 * @return string
	 */
	private static function home_path() {
		$path = (string) wp_parse_url( home_url(), PHP_URL_PATH );

		return untrailingslashit( $path );
	}

	/**
	 * Turn what the owner typed into a path from the site root, e.g. "/old-page". Accepts "/old-page/", "old-page",
	 * "https://this-site/old-page?x=1".
	 *
	 * @param string $input Address.
	 * @return string|WP_Error Path without query, without trailing slash ("" is the home page).
	 */
	public static function clean_from( $input ) {
		$input = trim( (string) $input );
		if ( '' === $input ) {
			return new WP_Error( 'dmcp_redirect_from', __( '"from" is required.', 'digitalindo-mcp-claude' ) );
		}

		if ( preg_match( '#^[a-z][a-z0-9+.-]*:#i', $input ) || 0 === strpos( $input, '//' ) ) {
			$parts = wp_parse_url( 0 === strpos( $input, '//' ) ? 'https:' . $input : $input );
			$home  = wp_parse_url( home_url() );
			if ( empty( $parts['host'] ) || empty( $home['host'] ) || 0 !== strcasecmp( preg_replace( '/^www\./i', '', $parts['host'] ), preg_replace( '/^www\./i', '', $home['host'] ) ) ) {
				return new WP_Error( 'dmcp_redirect_from', __( '"from" must be an address on this site.', 'digitalindo-mcp-claude' ) );
			}
			$input = isset( $parts['path'] ) ? $parts['path'] : '/';
		}

		$input = (string) strtok( (string) strtok( $input, '?' ), '#' );
		if ( '' === $input || '/' !== $input[0] ) {
			$input = '/' . $input;
		}
		$input = preg_replace( '#/{2,}#', '/', $input );

		$home = self::home_path();
		if ( '' !== $home && 0 === stripos( $input, $home . '/' ) ) {
			$input = substr( $input, strlen( $home ) );
		}

		if ( preg_match( '/[\x00-\x1f\s<>"\'\\\\]/', rawurldecode( $input ) ) ) {
			return new WP_Error( 'dmcp_redirect_from', __( '"from" contains characters that cannot be part of an address.', 'digitalindo-mcp-claude' ) );
		}
		if ( strlen( $input ) > 255 ) {
			return new WP_Error( 'dmcp_redirect_from', __( '"from" is too long (255 characters at most).', 'digitalindo-mcp-claude' ) );
		}

		return untrailingslashit( $input );
	}

	/**
	 * Check and tidy the destination.
	 *
	 * @param string $input Address: "/new-page" (this site) or "https://…".
	 * @return string|WP_Error
	 */
	public static function clean_to( $input ) {
		$input = trim( (string) $input );
		if ( '' === $input ) {
			return new WP_Error( 'dmcp_redirect_to', __( '"to" is required.', 'digitalindo-mcp-claude' ) );
		}
		if ( strlen( $input ) > 500 || preg_match( '/[\x00-\x1f\s<>"\'\\\\]/', $input ) ) {
			return new WP_Error( 'dmcp_redirect_to', __( '"to" is not a valid address.', 'digitalindo-mcp-claude' ) );
		}

		if ( '/' === $input[0] && 0 !== strpos( $input, '//' ) ) {
			return $input; // This site.
		}

		if ( ! preg_match( '#^https?://[^/]+#i', $input ) || ! wp_http_validate_url( $input ) ) {
			return new WP_Error( 'dmcp_redirect_to', __( '"to" must be a path on this site (starting with "/") or a full http(s) address.', 'digitalindo-mcp-claude' ) );
		}

		// A full address on this site is stored as a path, so it keeps working if the domain changes.
		$parts = wp_parse_url( $input );
		$home  = wp_parse_url( home_url() );
		if ( isset( $home['host'] ) && 0 === strcasecmp( $parts['host'], $home['host'] ) && ( empty( $parts['port'] ) || ( isset( $home['port'] ) && $parts['port'] === $home['port'] ) ) ) {
			$path = ( isset( $parts['path'] ) ? $parts['path'] : '/' ) . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' ) . ( isset( $parts['fragment'] ) ? '#' . $parts['fragment'] : '' );
			$home_path = self::home_path();
			if ( '' !== $home_path && 0 === stripos( $path, $home_path . '/' ) ) {
				$path = substr( $path, strlen( $home_path ) );
			}

			return $path;
		}

		return esc_url_raw( $input, array( 'http', 'https' ) );
	}

	/**
	 * Comparison key of a path: decoded, lower case, no trailing slash.
	 *
	 * @param string $path Path.
	 * @return string
	 */
	public static function key( $path ) {
		$path = rawurldecode( (string) $path );
		$path = function_exists( 'mb_strtolower' ) ? mb_strtolower( $path ) : strtolower( $path );

		return untrailingslashit( $path );
	}

	/**
	 * Path part (key form) of a stored destination, or null when it leaves this site.
	 *
	 * @param string $to Stored destination.
	 * @return string|null
	 */
	private static function internal_key( $to ) {
		if ( '' === $to || '/' !== $to[0] ) {
			return null;
		}

		return self::key( (string) strtok( (string) strtok( $to, '?' ), '#' ) );
	}

	// ------------------------------------------------------------------
	// Matching
	// ------------------------------------------------------------------

	/**
	 * Which rule applies to a path, and where does it lead?
	 *
	 * @param string $path  Request path from the site root (decoded or not).
	 * @param array  $rules Rules (default: the saved ones).
	 * @return array|null array( 'rule', 'destination' ) — destination is a path ("/x") or a full address.
	 */
	public static function match( $path, ?array $rules = null ) {
		$rules = null === $rules ? self::all() : $rules;
		$key   = self::key( $path );
		$best  = null;
		$blen  = -1;

		foreach ( $rules as $rule ) {
			$rkey = self::key( $rule['from'] );
			if ( 'exact' === $rule['match'] ) {
				if ( $key === $rkey ) {
					$best = $rule; // An exact rule always beats a folder rule.
					$blen = PHP_INT_MAX;
					break;
				}
			} elseif ( '' !== $rkey && ( $key === $rkey || 0 === strpos( $key . '/', $rkey . '/' ) ) && strlen( $rkey ) > $blen ) {
				$best = $rule;
				$blen = strlen( $rkey );
			}
		}

		if ( ! $best ) {
			return null;
		}

		$destination = $best['to'];
		if ( 'prefix' === $best['match'] ) {
			$decoded = rawurldecode( (string) $path );
			$rest    = (string) substr( untrailingslashit( $decoded ), strlen( untrailingslashit( rawurldecode( $best['from'] ) ) ) );
			if ( '' !== $rest ) {
				$rest = implode( '/', array_map( 'rawurlencode', explode( '/', $rest ) ) );
				$base = (string) strtok( $destination, '?' );
				$tail = false !== strpos( $destination, '?' ) ? '?' . substr( $destination, strpos( $destination, '?' ) + 1 ) : '';
				$destination = untrailingslashit( $base ) . $rest . $tail;
			}
		}

		return array(
			'rule'        => $best,
			'destination' => $destination,
		);
	}

	/**
	 * Follow rules from a path until the trail ends, up to a few hops. Used for loop checks and tests.
	 *
	 * @param string $path  Start path.
	 * @param array  $rules Rules to use.
	 * @param int    $max   Hops to follow.
	 * @return array array( 'hops' => array of destinations, 'loop' => bool, 'end' => final destination or path )
	 */
	public static function follow( $path, array $rules, $max = 10 ) {
		$seen = array( self::key( $path ) => true );
		$hops = array();
		$cur  = $path;

		for ( $i = 0; $i < $max; $i++ ) {
			$m = self::match( $cur, $rules );
			if ( ! $m ) {
				return array( 'hops' => $hops, 'loop' => false, 'end' => $cur );
			}
			$hops[] = $m['destination'];
			$next   = self::internal_key( $m['destination'] );
			if ( null === $next ) {
				return array( 'hops' => $hops, 'loop' => false, 'end' => $m['destination'] );
			}
			if ( isset( $seen[ $next ] ) ) {
				return array( 'hops' => $hops, 'loop' => true, 'end' => $m['destination'] );
			}
			$seen[ $next ] = true;
			$cur           = (string) strtok( (string) strtok( $m['destination'], '?' ), '#' );
		}

		return array( 'hops' => $hops, 'loop' => true, 'end' => $cur );
	}

	// ------------------------------------------------------------------
	// Changing rules
	// ------------------------------------------------------------------

	/**
	 * Validate a rule's pieces and the whole set, without saving.
	 *
	 * @param array $in    from, to, code, match, note, allow_live.
	 * @param array $rules Existing rules, without the one being replaced.
	 * @return array|WP_Error array( 'rule' => cleaned rule, 'notes' => string[] )
	 */
	private static function build( array $in, array $rules ) {
		$from = self::clean_from( isset( $in['from'] ) ? $in['from'] : '' );
		if ( is_wp_error( $from ) ) {
			return $from;
		}
		$to = self::clean_to( isset( $in['to'] ) ? $in['to'] : '' );
		if ( is_wp_error( $to ) ) {
			return $to;
		}

		$code = isset( $in['code'] ) ? (int) $in['code'] : 301;
		if ( ! in_array( $code, self::CODES, true ) ) {
			return new WP_Error( 'dmcp_redirect_code', __( 'code must be 301 (moved for good), 302, 307 or 308.', 'digitalindo-mcp-claude' ) );
		}

		$match = isset( $in['match'] ) ? (string) $in['match'] : 'exact';
		if ( ! in_array( $match, array( 'exact', 'prefix' ), true ) ) {
			return new WP_Error( 'dmcp_redirect_match', __( 'match must be "exact" (this address only) or "prefix" (this address and everything under it).', 'digitalindo-mcp-claude' ) );
		}

		$notes = array();
		$fkey  = self::key( $from );

		if ( '' === $fkey ) {
			return new WP_Error( 'dmcp_redirect_home', __( 'The home page cannot be redirected: it would send every visitor away from the site.', 'digitalindo-mcp-claude' ) );
		}
		foreach ( self::RESERVED as $reserved ) {
			if ( $fkey === $reserved || 0 === strpos( $fkey, $reserved . '/' ) ) {
				return new WP_Error( 'dmcp_redirect_reserved', sprintf( /* translators: %s: path */ __( '%s is part of WordPress itself and cannot be redirected.', 'digitalindo-mcp-claude' ), $reserved ) );
			}
		}

		$tkey = self::internal_key( $to );
		if ( null !== $tkey ) {
			if ( $tkey === $fkey ) {
				return new WP_Error( 'dmcp_redirect_loop', __( 'The destination is the same address: that would loop forever.', 'digitalindo-mcp-claude' ) );
			}
			if ( 'prefix' === $match && 0 === strpos( $tkey . '/', $fkey . '/' ) ) {
				return new WP_Error( 'dmcp_redirect_loop', __( 'A folder rule cannot send visitors to a place inside the same folder: it would loop forever.', 'digitalindo-mcp-claude' ) );
			}
		}

		// Duplicate source.
		foreach ( $rules as $rule ) {
			if ( self::key( $rule['from'] ) === $fkey && $rule['match'] === $match ) {
				return new WP_Error( 'dmcp_redirect_dup', sprintf( /* translators: %s: rule id */ __( 'There is already a rule for that address (id %s). Use update_redirect to change it.', 'digitalindo-mcp-claude' ), $rule['id'] ) );
			}
		}

		$rule = array(
			'id'      => isset( $in['id'] ) ? (string) $in['id'] : bin2hex( random_bytes( 4 ) ),
			'from'    => $from,
			'to'      => $to,
			'code'    => $code,
			'match'   => $match,
			'note'    => isset( $in['note'] ) ? self::cut( trim( sanitize_text_field( (string) $in['note'] ) ), 200 ) : '',
			'created' => isset( $in['created'] ) ? (int) $in['created'] : time(),
		);

		// Loops through other rules (A → B → A).
		$trial        = $rules;
		$trial[ $rule['id'] ] = $rule;
		$trail        = self::follow( $from, $trial );
		if ( $trail['loop'] ) {
			return new WP_Error( 'dmcp_redirect_loop', __( 'That would create a redirect loop with the rules already in place. Change or delete the other rule first.', 'digitalindo-mcp-claude' ) );
		}
		if ( count( $trail['hops'] ) > 1 ) {
			$notes[] = sprintf( /* translators: 1: number of redirects in the chain, 2: final address */ __( 'Note: this leads into other redirects (a chain of %1$d). Point it straight at %2$s so visitors and search engines make one hop.', 'digitalindo-mcp-claude' ), count( $trail['hops'] ), $trail['end'] );
		}
		foreach ( $rules as $other ) {
			$okey = self::internal_key( $other['to'] );
			if ( $other['id'] !== $rule['id'] && null !== $okey && $okey === $fkey ) {
				/* translators: 1: rule id, 2: from path */
				$notes[] = sprintf( __( 'Note: rule %1$s already sends visitors to %2$s, which now redirects again. Update rule %1$s to point at the final address.', 'digitalindo-mcp-claude' ), $other['id'], $from );
			}
		}

		// A live page is hidden by a redirect from its own address: only on purpose.
		if ( empty( $in['allow_live'] ) ) {
			$live = self::live_page( $from );
			if ( $live ) {
				return new WP_Error(
					'dmcp_redirect_live',
					sprintf(
						/* translators: 1: path, 2: title, 3: post id */
						__( '%1$s is a live page right now ("%2$s", ID %3$d). A redirect from it would hide that page from visitors. If that is what you want, call again with allow_live=true; otherwise redirect the old address, not this one.', 'digitalindo-mcp-claude' ),
						$from,
						$live['title'],
						$live['id']
					)
				);
			}
		}

		return array( 'rule' => $rule, 'notes' => $notes );
	}

	/**
	 * Cut a string to a number of characters.
	 *
	 * @param string $text Text.
	 * @param int    $max  Characters.
	 * @return string
	 */
	private static function cut( $text, $max ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
	}

	/**
	 * Is there a published page at this path?
	 *
	 * @param string $path Path from the site root.
	 * @return array|null array( id, title )
	 */
	private static function live_page( $path ) {
		$id = url_to_postid( home_url( $path ) );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			return array( 'id' => (int) $id, 'title' => wp_strip_all_tags( get_the_title( $id ) ) );
		}

		return null;
	}

	/**
	 * Add a rule.
	 *
	 * @param array $in    from, to, code, match, note, allow_live.
	 * @param bool  $dry   Only check.
	 * @return array|WP_Error array( 'rule', 'notes' )
	 */
	public static function add( array $in, $dry = false ) {
		$rules = self::all();
		if ( count( $rules ) >= self::MAX ) {
			return new WP_Error( 'dmcp_redirect_max', sprintf( /* translators: %d: limit */ __( 'There are already %d redirects, the most this plugin keeps. Delete ones you no longer need.', 'digitalindo-mcp-claude' ), self::MAX ) );
		}
		$built = self::build( $in, $rules );
		if ( is_wp_error( $built ) ) {
			return $built;
		}
		if ( ! $dry ) {
			$rules[ $built['rule']['id'] ] = $built['rule'];
			self::save( $rules );
		}

		return $built;
	}

	/**
	 * Change a rule.
	 *
	 * @param string $id  Rule id.
	 * @param array  $in  Fields to change.
	 * @param bool   $dry Only check.
	 * @return array|WP_Error
	 */
	public static function update( $id, array $in, $dry = false ) {
		$rules = self::all();
		if ( ! isset( $rules[ $id ] ) ) {
			return new WP_Error( 'dmcp_redirect_none', __( 'No redirect with that id.', 'digitalindo-mcp-claude' ) );
		}
		$old = $rules[ $id ];
		unset( $rules[ $id ] );

		$merged = array_merge( $old, array_intersect_key( $in, array_flip( array( 'from', 'to', 'code', 'match', 'note', 'allow_live' ) ) ) );
		// Keep an unchanged source from being re-checked against live pages.
		if ( ! isset( $in['from'] ) && ! isset( $in['match'] ) ) {
			$merged['allow_live'] = true;
		}
		$merged['id']      = $id;
		$merged['created'] = $old['created'];

		$built = self::build( $merged, $rules );
		if ( is_wp_error( $built ) ) {
			return $built;
		}
		if ( ! $dry ) {
			$rules[ $id ] = $built['rule'];
			self::save( $rules );
		}

		return $built;
	}

	/**
	 * Remove a rule.
	 *
	 * @param string $id Rule id.
	 * @return array|WP_Error The removed rule.
	 */
	public static function delete( $id ) {
		$rules = self::all();
		if ( ! isset( $rules[ $id ] ) ) {
			return new WP_Error( 'dmcp_redirect_none', __( 'No redirect with that id.', 'digitalindo-mcp-claude' ) );
		}
		$gone = $rules[ $id ];
		unset( $rules[ $id ] );
		self::save( $rules );

		return $gone;
	}

	// ------------------------------------------------------------------
	// The redirect itself
	// ------------------------------------------------------------------

	/**
	 * Full address for a stored destination.
	 *
	 * @param string $destination Path ("/x?y") or full address.
	 * @return string
	 */
	public static function absolute( $destination ) {
		if ( '' !== $destination && '/' === $destination[0] ) {
			return home_url( $destination );
		}

		return $destination;
	}

	/**
	 * Decide what to do with a request, without doing it.
	 *
	 * @param string     $uri    REQUEST_URI.
	 * @param string     $method HTTP method.
	 * @param array|null $rules  Rules (default: saved).
	 * @return array|null array( 'target' => full address, 'code' => int, 'rule' => rule ) or null.
	 */
	public static function resolve_request( $uri, $method = 'GET', ?array $rules = null ) {
		if ( ! in_array( strtoupper( $method ), array( 'GET', 'HEAD' ), true ) ) {
			return null; // A form posting to an old address must not be turned into a GET.
		}

		$rules = null === $rules ? self::all() : $rules;
		if ( ! $rules || '' === $uri ) {
			return null;
		}

		$path  = (string) strtok( $uri, '?' );
		$query = false !== strpos( $uri, '?' ) ? (string) substr( $uri, strpos( $uri, '?' ) + 1 ) : '';

		$home = self::home_path();
		if ( '' !== $home && 0 === stripos( $path, $home . '/' ) ) {
			$path = substr( $path, strlen( $home ) );
		} elseif ( '' !== $home && 0 === strcasecmp( $path, $home ) ) {
			$path = '/';
		}

		$m = self::match( $path, $rules );
		if ( ! $m ) {
			return null;
		}

		$target = self::absolute( $m['destination'] );
		// Keep the visitor's query string (campaign tags and the like) unless the rule's own destination has one.
		if ( '' !== $query && false === strpos( $target, '?' ) ) {
			$fragment = '';
			if ( false !== strpos( $target, '#' ) ) {
				$fragment = substr( $target, strpos( $target, '#' ) );
				$target   = substr( $target, 0, strpos( $target, '#' ) );
			}
			$target .= '?' . $query . $fragment;
		}

		return array(
			'target' => $target,
			'code'   => (int) $m['rule']['code'],
			'rule'   => $m['rule'],
		);
	}

	/**
	 * Send the visitor on when the address has a rule.
	 */
	public static function maybe_redirect() {
		if ( is_admin() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) ) {
			return;
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : 'GET';
		$uri    = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only parsed, never output.

		$go = self::resolve_request( $uri, $method );
		if ( ! $go ) {
			return;
		}

		// wp_redirect, not wp_safe_redirect: sending visitors to another domain is a legitimate rule (a site move).
		// Only the site owner (or Claude with their key) can add a rule, never a visitor.
		wp_redirect( $go['target'], $go['code'], 'Digitalindo MCP' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		exit;
	}
}
