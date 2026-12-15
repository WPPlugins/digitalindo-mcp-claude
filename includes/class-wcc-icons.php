<?php
/**
 * Icon library lookup for Elementor.
 *
 * Elementor ships Font Awesome (solid, regular, brands) and its own eicons as
 * JSON lists. This class reads those lists so that an icon named by Claude
 * ("check", "fas fa-shield-alt", "brands:whatsapp") is validated against what
 * the site really has and turned into the value Elementor stores:
 * array( 'value' => 'fas fa-check', 'library' => 'fa-solid' ).
 *
 * An unknown name never reaches a page (Elementor would render a blank or a
 * "?" placeholder): it is refused with a few close matches instead.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Icon lookup.
 */
class DMCP_Icons {

	/**
	 * Library definitions: key => array( elementor library, css prefix, json file ).
	 *
	 * @var array
	 */
	const LIBS = array(
		'solid'   => array( 'fa-solid', 'fas fa-', 'solid.json' ),
		'regular' => array( 'fa-regular', 'far fa-', 'regular.json' ),
		'brands'  => array( 'fa-brands', 'fab fa-', 'brands.json' ),
	);

	/**
	 * Names that Font Awesome 6/7 renamed; Elementor's lists are Font Awesome 5.
	 *
	 * @var array
	 */
	const RENAMED = array(
		'magnifying-glass'          => 'search',
		'house'                     => 'home',
		'house-chimney'             => 'home',
		'location-dot'              => 'map-marker-alt',
		'location-pin'              => 'map-marker',
		'circle-check'              => 'check-circle',
		'circle-xmark'              => 'times-circle',
		'circle-info'               => 'info-circle',
		'circle-exclamation'        => 'exclamation-circle',
		'circle-question'           => 'question-circle',
		'circle-user'               => 'user-circle',
		'circle-play'               => 'play-circle',
		'circle-arrow-right'        => 'arrow-circle-right',
		'xmark'                     => 'times',
		'shield-halved'             => 'shield-alt',
		'user-group'                => 'user-friends',
		'users-gear'                => 'users-cog',
		'gear'                      => 'cog',
		'gears'                     => 'cogs',
		'screwdriver-wrench'        => 'tools',
		'wand-magic-sparkles'       => 'magic',
		'wand-magic'                => 'magic',
		'bars'                      => 'bars',
		'triangle-exclamation'      => 'exclamation-triangle',
		'chart-line'                => 'chart-line',
		'envelope-open-text'        => 'envelope-open-text',
		'file-lines'                => 'file-alt',
		'file-pen'                  => 'file-signature',
		'pen-to-square'             => 'edit',
		'pen'                       => 'pen',
		'trash-can'                 => 'trash-alt',
		'rotate'                    => 'sync-alt',
		'arrow-right-long'          => 'long-arrow-alt-right',
		'arrow-up-right-from-square' => 'external-link-alt',
		'up-right-from-square'      => 'external-link-alt',
		'earth-americas'            => 'globe-americas',
		'earth-asia'                => 'globe-asia',
		'globe'                     => 'globe',
		'lightbulb'                 => 'lightbulb',
		'handshake-simple'          => 'handshake',
		'people-group'              => 'users',
		'person'                    => 'male',
		'baby-carriage'             => 'baby-carriage',
		'headset'                   => 'headset',
		'money-bill-wave'           => 'money-bill-wave',
		'credit-card'               => 'credit-card',
		'cart-shopping'             => 'shopping-cart',
		'bag-shopping'              => 'shopping-bag',
		'basket-shopping'           => 'shopping-basket',
		'mobile-screen'             => 'mobile-alt',
		'mobile-screen-button'      => 'mobile-alt',
		'phone-volume'              => 'phone-volume',
		'clock-rotate-left'         => 'history',
		'hand-holding-dollar'       => 'hand-holding-usd',
		'dollar-sign'               => 'dollar-sign',
		'sack-dollar'               => 'money-bill-alt',
		'chart-pie'                 => 'chart-pie',
		'diagram-project'           => 'project-diagram',
		'laptop-code'               => 'laptop-code',
		'code'                      => 'code',
		'brands-x-twitter'          => 'twitter',
		'x-twitter'                 => 'twitter',
		'facebook-f'                => 'facebook-f',
		'square-facebook'           => 'facebook-square',
		'linkedin-in'               => 'linkedin-in',
		'square-instagram'          => 'instagram-square',
		'tiktok'                    => 'tiktok',
	);

	/**
	 * Loaded lists: library key => array( name => aliases[] ).
	 *
	 * @var array|null
	 */
	private static $lists = null;

	/**
	 * Directory of Elementor's bundled assets, or ''.
	 *
	 * @return string
	 */
	private static function assets_dir() {
		if ( defined( 'ELEMENTOR_PATH' ) ) {
			return trailingslashit( ELEMENTOR_PATH ) . 'assets/lib/';
		}

		return '';
	}

	/**
	 * Load (once) the icon names of every library.
	 *
	 * @return array library key => array( name => aliases[] )
	 */
	private static function lists() {
		if ( null !== self::$lists ) {
			return self::$lists;
		}
		self::$lists = array( 'solid' => array(), 'regular' => array(), 'brands' => array(), 'eicons' => array() );
		$base        = self::assets_dir();
		if ( '' === $base ) {
			return self::$lists;
		}

		foreach ( self::LIBS as $key => $def ) {
			$file = $base . 'font-awesome/json/' . $def[2];
			if ( ! is_readable( $file ) ) {
				continue;
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local bundled asset.
			$data = json_decode( (string) file_get_contents( $file ), true );
			if ( ! is_array( $data ) || empty( $data['icons'] ) ) {
				continue;
			}
			foreach ( $data['icons'] as $name => $info ) {
				self::$lists[ $key ][ (string) $name ] = ( is_array( $info ) && isset( $info[2] ) && is_array( $info[2] ) ) ? array_map( 'strval', $info[2] ) : array();
			}
		}

		$file = $base . 'eicons/eicons.json';
		if ( is_readable( $file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local bundled asset.
			$data = json_decode( (string) file_get_contents( $file ), true );
			if ( is_array( $data ) ) {
				foreach ( array_keys( $data ) as $name ) {
					self::$lists['eicons'][ (string) $name ] = array();
				}
			}
		}

		return self::$lists;
	}

	/**
	 * Whether the icon lists could be read (Elementor present).
	 *
	 * @return bool
	 */
	public static function available() {
		$l = self::lists();

		return ! empty( $l['solid'] );
	}

	/**
	 * Turn an Elementor value into the library key it belongs to.
	 *
	 * @param string $library Elementor library ("fa-solid" ...).
	 * @return string|null
	 */
	private static function lib_key( $library ) {
		foreach ( self::LIBS as $key => $def ) {
			if ( $def[0] === $library ) {
				return $key;
			}
		}

		return 'eicons' === $library ? 'eicons' : null;
	}

	/**
	 * Build the stored value for a name in a library.
	 *
	 * @param string $key  Library key.
	 * @param string $name Icon name (without prefix).
	 * @return array
	 */
	private static function build( $key, $name ) {
		if ( 'eicons' === $key ) {
			return array( 'value' => 'eicon-' . $name, 'library' => 'eicons', 'name' => $name );
		}
		$def = self::LIBS[ $key ];

		return array( 'value' => $def[1] . $name, 'library' => $def[0], 'name' => $name );
	}

	/**
	 * Find a name inside one library, also by alias.
	 *
	 * @param array  $names Library names => aliases.
	 * @param string $name  Wanted name.
	 * @return string|null Canonical name.
	 */
	private static function find_in( array $names, $name ) {
		if ( isset( $names[ $name ] ) ) {
			return $name;
		}
		foreach ( $names as $canonical => $aliases ) {
			if ( in_array( $name, $aliases, true ) ) {
				return (string) $canonical;
			}
		}

		return null;
	}

	/**
	 * Resolve an icon given by Claude.
	 *
	 * Accepts: "check", "fa-check", "fas fa-check", "far fa-star", "fab fa-whatsapp",
	 * "brands:whatsapp", "regular:star", "eicon-star", or array( value, library ).
	 *
	 * @param mixed $spec Icon spec.
	 * @return array|WP_Error array( value, library, name )
	 */
	public static function resolve( $spec ) {
		if ( ! self::available() ) {
			return new WP_Error( 'dmcp_icon', __( 'The icon library is not available (Elementor is not active).', 'digitalindo-mcp-claude' ) );
		}
		$lists   = self::lists();
		$wanted  = null; // Library key the caller asked for.
		$text    = '';
		$library = '';

		if ( is_array( $spec ) ) {
			$text    = isset( $spec['value'] ) && is_string( $spec['value'] ) ? $spec['value'] : ( isset( $spec['name'] ) && is_string( $spec['name'] ) ? $spec['name'] : '' );
			$library = isset( $spec['library'] ) && is_string( $spec['library'] ) ? $spec['library'] : '';
		} elseif ( is_string( $spec ) ) {
			$text = $spec;
		}
		$text = strtolower( trim( $text ) );
		if ( '' === $text ) {
			return new WP_Error( 'dmcp_icon', __( 'An icon name is required (for example "check" or "fas fa-check").', 'digitalindo-mcp-claude' ) );
		}

		if ( '' !== $library ) {
			$wanted = self::lib_key( $library );
		}
		if ( 0 === strpos( $text, 'eicon-' ) ) {
			$wanted = 'eicons';
			$text   = substr( $text, 6 );
		} elseif ( preg_match( '/^(solid|regular|brands|eicons):(.+)$/', $text, $m ) ) {
			$wanted = $m[1];
			$text   = trim( $m[2] );
		} elseif ( preg_match( '/^(fas|far|fab|fa-solid|fa-regular|fa-brands|fa)\s+(?:fa-)?(.+)$/', $text, $m ) ) {
			$map    = array( 'fas' => 'solid', 'fa-solid' => 'solid', 'far' => 'regular', 'fa-regular' => 'regular', 'fab' => 'brands', 'fa-brands' => 'brands' );
			$wanted = isset( $map[ $m[1] ] ) ? $map[ $m[1] ] : $wanted;
			$text   = trim( $m[2] );
		}
		$text = preg_replace( '/^fa-/', '', $text );
		$text = preg_replace( '/[\s_]+/', '-', $text );
		if ( ! preg_match( '/^[a-z0-9][a-z0-9\-]*$/', $text ) ) {
			return new WP_Error( 'dmcp_icon', sprintf( /* translators: %s: value */ __( '"%s" is not an icon name. Use names like "check", "shield-alt", "fab fa-whatsapp" — search with elementor_search_icons.', 'digitalindo-mcp-claude' ), mb_substr( $text, 0, 40 ) ) );
		}

		$order = $wanted ? array( $wanted ) : array( 'solid', 'regular', 'brands', 'eicons' );
		$tries = array( $text );
		if ( isset( self::RENAMED[ $text ] ) ) {
			$tries[] = self::RENAMED[ $text ];
		}
		foreach ( $order as $key ) {
			foreach ( $tries as $try ) {
				$hit = self::find_in( $lists[ $key ], $try );
				if ( null !== $hit ) {
					return self::build( $key, $hit );
				}
			}
		}

		$near = array();
		foreach ( self::search( $text, $wanted, 5 ) as $r ) {
			$near[] = $r['value'];
		}

		return new WP_Error(
			'dmcp_icon',
			sprintf(
				/* translators: 1: name, 2: suggestions */
				__( 'Icon "%1$s" does not exist in the Elementor icon library.%2$s Search with elementor_search_icons.', 'digitalindo-mcp-claude' ),
				$text,
				$near ? ' ' . sprintf( /* translators: %s: names */ __( 'Close matches: %s.', 'digitalindo-mcp-claude' ), implode( ', ', $near ) ) : ''
			)
		);
	}

	/**
	 * Search the libraries by keyword.
	 *
	 * @param string      $query   Keywords (space separated).
	 * @param string|null $library solid|regular|brands|eicons or null for all.
	 * @param int         $limit   Max results.
	 * @return array[] array( value, library, name )
	 */
	public static function search( $query, $library = null, $limit = 20 ) {
		$lists  = self::lists();
		$tokens = array_values( array_filter( preg_split( '/[\s,\-_]+/', strtolower( trim( (string) $query ) ) ) ) );
		if ( ! $tokens || ! self::available() ) {
			return array();
		}
		$keys = ( $library && isset( $lists[ $library ] ) ) ? array( $library ) : array( 'solid', 'regular', 'brands', 'eicons' );
		$hits = array();
		foreach ( $keys as $key ) {
			foreach ( $lists[ $key ] as $name => $aliases ) {
				$hay   = array_merge( array( $name ), $aliases );
				$score = 0;
				foreach ( $tokens as $tok ) {
					$best = 0;
					foreach ( $hay as $h ) {
						if ( $h === $tok ) {
							$best = max( $best, 100 );
						} elseif ( false !== strpos( '-' . $h . '-', '-' . $tok . '-' ) ) {
							$best = max( $best, 70 );
						} elseif ( 0 === strpos( $h, $tok ) ) {
							$best = max( $best, 50 );
						} elseif ( false !== strpos( $h, $tok ) ) {
							$best = max( $best, 30 );
						}
					}
					$score += $best;
				}
				if ( $score > 0 ) {
					// Shorter names are usually the plainer icon; solid before the other libraries.
					$score  -= min( 20, strlen( $name ) / 2 );
					$score  += ( 'solid' === $key ) ? 5 : 0;
					$hits[]  = array( 'score' => $score, 'icon' => self::build( $key, (string) $name ) );
				}
			}
		}
		usort(
			$hits,
			function ( $a, $b ) {
				return $b['score'] <=> $a['score'];
			}
		);

		return array_slice( array_column( $hits, 'icon' ), 0, max( 1, (int) $limit ) );
	}

	/**
	 * Count of icons per library (for the tool description).
	 *
	 * @return array
	 */
	public static function counts() {
		$out = array();
		foreach ( self::lists() as $key => $names ) {
			$out[ $key ] = count( $names );
		}

		return $out;
	}
}
