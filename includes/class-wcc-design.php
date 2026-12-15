<?php
/**
 * Per-site design guide and colour/font role resolution.
 *
 * The guide is a small saved document (brand, tone, do/don't, a handful of
 * layout tokens and which Elementor Global Colors play which role). Claude
 * reads it before building, and the section recipes use it, so pages built
 * on different days still look like one site.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Design guide storage and palette resolution.
 */
class DMCP_Design {

	const OPTION = 'dmcp_design_guide';
	const PREV   = 'dmcp_design_guide_prev';

	/**
	 * Colour roles recipes use. The first four exist in every Elementor kit.
	 *
	 * @var string[]
	 */
	const ROLES = array( 'primary', 'secondary', 'text', 'accent', 'heading', 'surface', 'bg', 'muted', 'border', 'on_primary' );

	/**
	 * Layout tokens: key => array( type, min, max, default, description ).
	 *
	 * @return array
	 */
	public static function token_defs() {
		return array(
			'section_padding' => array( 'int', 24, 240, 96, 'Vertical padding of every section, px (desktop; tablet/mobile are scaled down).' ),
			'container_width' => array( 'int', 600, 1800, 1140, 'Width of the content column, px.' ),
			'gap'             => array( 'int', 8, 96, 32, 'Space between columns and cards, px.' ),
			'radius'          => array( 'int', 0, 64, 16, 'Corner radius of cards and images, px.' ),
			'button_radius'   => array( 'int', 0, 64, 8, 'Corner radius of buttons, px (999 is not allowed; use 64 for pill-like).' ),
			'heading_scale'   => array( 'float', 0.7, 1.5, 1.0, 'Multiplier for all heading sizes (1 = default).' ),
			'heading_align'   => array( 'enum', array( 'left', 'center' ), null, 'center', 'Alignment of section titles.' ),
			'section_style'   => array( 'enum', array( 'flat', 'cards' ), null, 'cards', 'cards = items sit on bordered cards; flat = no card boxes.' ),
			'button_style'    => array( 'enum', array( 'solid', 'outline' ), null, 'solid', 'Look of the main button.' ),
			'icon_style'      => array( 'enum', array( 'circle', 'plain' ), null, 'circle', 'circle = icon in a filled round badge; plain = just the icon in the primary colour.' ),
		);
	}

	/**
	 * Free-text fields: key => max length.
	 *
	 * @return array
	 */
	public static function text_fields() {
		return array(
			'brand'   => 120,
			'summary' => 1500,
			'voice'   => 1000,
			'notes'   => 4000,
		);
	}

	/**
	 * The saved guide (empty array when none).
	 *
	 * @return array
	 */
	public static function saved() {
		$guide = get_option( self::OPTION, array() );

		return is_array( $guide ) ? $guide : array();
	}

	/**
	 * Whether a guide has been saved.
	 *
	 * @return bool
	 */
	public static function has_guide() {
		return (bool) self::saved();
	}

	/**
	 * One-off style for the current request (never saved): tokens, palette, fonts.
	 *
	 * @var array|null
	 */
	private static $override = null;

	/**
	 * Set (or clear with null) the one-off style used by tokens()/palette()/fonts().
	 *
	 * @param array|null $style Output of parse_style().
	 */
	public static function set_override( $style ) {
		self::$override = is_array( $style ) ? $style : null;
	}

	/**
	 * Layout tokens derived from the site's Elementor kit (only what the kit really sets).
	 *
	 * @return array token => value
	 */
	public static function kit_tokens() {
		$out = array();
		if ( ! class_exists( '\Elementor\Plugin' ) || empty( \Elementor\Plugin::$instance->kits_manager ) ) {
			return $out;
		}
		$kit = DMCP_Elementor_Helper::get_kit();
		if ( ! $kit ) {
			return $out;
		}
		$s    = (array) $kit->get_settings();
		$defs = self::token_defs();
		if ( isset( $s['container_width']['size'] ) && is_numeric( $s['container_width']['size'] ) && 'px' === ( isset( $s['container_width']['unit'] ) ? $s['container_width']['unit'] : 'px' ) ) {
			$w = (int) $s['container_width']['size'];
			if ( $w >= $defs['container_width'][1] && $w <= $defs['container_width'][2] ) {
				$out['container_width'] = $w;
			}
		}
		if ( isset( $s['button_border_radius']['top'] ) && is_numeric( $s['button_border_radius']['top'] ) ) {
			$r = (int) $s['button_border_radius']['top'];
			if ( $r >= 0 && $r <= $defs['button_radius'][2] ) {
				$out['button_radius'] = $r;
			}
		}

		return $out;
	}

	/**
	 * Where each effective token comes from.
	 *
	 * @return array token => guide|style|site|default
	 */
	public static function token_sources() {
		$saved = self::saved();
		$saved = isset( $saved['tokens'] ) && is_array( $saved['tokens'] ) ? $saved['tokens'] : array();
		$site  = self::kit_tokens();
		$over  = self::$override && isset( self::$override['tokens'] ) ? self::$override['tokens'] : array();
		$out   = array();
		foreach ( self::token_defs() as $key => $def ) {
			if ( array_key_exists( $key, $over ) ) {
				$out[ $key ] = 'style';
			} elseif ( array_key_exists( $key, $saved ) ) {
				$out[ $key ] = 'guide';
			} elseif ( array_key_exists( $key, $site ) ) {
				$out[ $key ] = 'site';
			} else {
				$out[ $key ] = 'default';
			}
		}

		return $out;
	}

	/**
	 * Effective layout tokens: this call's style, then the saved guide, then what the
	 * site's Elementor kit sets, then the defaults.
	 *
	 * @return array
	 */
	public static function tokens() {
		$saved = self::saved();
		$saved = isset( $saved['tokens'] ) && is_array( $saved['tokens'] ) ? $saved['tokens'] : array();
		$site  = self::kit_tokens();
		$over  = self::$override && isset( self::$override['tokens'] ) ? self::$override['tokens'] : array();
		$out   = array();

		foreach ( self::token_defs() as $key => $def ) {
			if ( array_key_exists( $key, $over ) && null !== $over[ $key ] ) {
				$out[ $key ] = $over[ $key ];
			} elseif ( array_key_exists( $key, $saved ) && null !== $saved[ $key ] ) {
				$out[ $key ] = $saved[ $key ];
			} elseif ( array_key_exists( $key, $site ) ) {
				$out[ $key ] = $site[ $key ];
			} else {
				$out[ $key ] = $def[3];
			}
		}

		return $out;
	}

	/**
	 * Validate a tokens object.
	 *
	 * @param mixed $input Raw tokens.
	 * @return array|WP_Error token => value|null
	 */
	public static function clean_tokens( $input ) {
		if ( ! is_array( $input ) ) {
			return new WP_Error( 'dmcp_guide', __( 'tokens must be an object.', 'digitalindo-mcp-claude' ) );
		}
		$defs   = self::token_defs();
		$tokens = array();
		foreach ( $input as $key => $value ) {
			if ( ! isset( $defs[ $key ] ) ) {
				return new WP_Error( 'dmcp_guide', sprintf( /* translators: 1: key, 2: valid keys */ __( 'Unknown token "%1$s". Valid: %2$s.', 'digitalindo-mcp-claude' ), $key, implode( ', ', array_keys( $defs ) ) ) );
			}
			if ( null === $value || '' === $value ) {
				$tokens[ $key ] = null; // Back to the default.
				continue;
			}
			list( $type, $min, $max ) = array( $defs[ $key ][0], $defs[ $key ][1], $defs[ $key ][2] );
			if ( 'enum' === $type ) {
				if ( ! in_array( $value, $min, true ) ) {
					return new WP_Error( 'dmcp_guide', sprintf( /* translators: 1: key, 2: valid values */ __( 'Token "%1$s" must be one of: %2$s.', 'digitalindo-mcp-claude' ), $key, implode( ', ', $min ) ) );
				}
				$tokens[ $key ] = $value;
			} else {
				if ( ! is_numeric( $value ) || $value < $min || $value > $max ) {
					return new WP_Error( 'dmcp_guide', sprintf( /* translators: 1: key, 2: min, 3: max */ __( 'Token "%1$s" must be a number from %2$s to %3$s.', 'digitalindo-mcp-claude' ), $key, $min, $max ) );
				}
				$tokens[ $key ] = 'int' === $type ? (int) $value : round( (float) $value, 2 );
			}
		}

		return $tokens;
	}

	/**
	 * Validate a one-off style for a single build (not saved): tokens as in the guide;
	 * palette role => Global Color ID or #hex; fonts role => Global Font ID or a family name.
	 *
	 * @param mixed $style Raw style object.
	 * @return array|WP_Error
	 */
	public static function parse_style( $style ) {
		if ( ! is_array( $style ) ) {
			return new WP_Error( 'dmcp_guide', __( 'style must be an object with tokens, palette and/or fonts.', 'digitalindo-mcp-claude' ) );
		}
		$out = array( 'tokens' => array(), 'palette' => array(), 'fonts' => array() );
		foreach ( array_keys( $style ) as $k ) {
			if ( ! in_array( $k, array( 'tokens', 'palette', 'fonts' ), true ) ) {
				return new WP_Error( 'dmcp_guide', sprintf( /* translators: %s: key */ __( 'Unknown style key "%s". Use tokens, palette and/or fonts.', 'digitalindo-mcp-claude' ), $k ) );
			}
		}
		if ( isset( $style['tokens'] ) ) {
			$tokens = self::clean_tokens( $style['tokens'] );
			if ( is_wp_error( $tokens ) ) {
				return $tokens;
			}
			$out['tokens'] = $tokens;
		}
		if ( isset( $style['palette'] ) ) {
			if ( ! is_array( $style['palette'] ) ) {
				return new WP_Error( 'dmcp_guide', __( 'style.palette must be an object: role => Global Color ID or #hex.', 'digitalindo-mcp-claude' ) );
			}
			$kit = array();
			foreach ( DMCP_Elementor_Helper::get_global_colors() as $c ) {
				$hex = self::norm_hex( isset( $c['color'] ) ? $c['color'] : '' );
				if ( '' !== $c['id'] && $hex ) {
					$kit[ $c['id'] ] = $hex;
				}
			}
			foreach ( $style['palette'] as $role => $val ) {
				if ( ! in_array( $role, self::ROLES, true ) ) {
					return new WP_Error( 'dmcp_guide', sprintf( /* translators: 1: role, 2: valid roles */ __( 'Unknown colour role "%1$s". Valid: %2$s.', 'digitalindo-mcp-claude' ), $role, implode( ', ', self::ROLES ) ) );
				}
				if ( ! is_string( $val ) || '' === $val ) {
					continue;
				}
				if ( isset( $kit[ $val ] ) ) {
					$out['palette'][ $role ] = array( 'hex' => $kit[ $val ], 'id' => $val, 'source' => 'style' );
				} elseif ( self::norm_hex( $val ) ) {
					$out['palette'][ $role ] = array( 'hex' => self::norm_hex( $val ), 'id' => null, 'source' => 'style' );
				} else {
					return new WP_Error( 'dmcp_guide', sprintf( /* translators: 1: value, 2: role */ __( 'style.palette "%1$s" (role "%2$s") is neither a Global Color ID nor a #hex colour.', 'digitalindo-mcp-claude' ), mb_substr( $val, 0, 30 ), $role ) );
				}
			}
		}
		if ( isset( $style['fonts'] ) ) {
			if ( ! is_array( $style['fonts'] ) ) {
				return new WP_Error( 'dmcp_guide', __( 'style.fonts must be an object: {"heading": …, "body": …}.', 'digitalindo-mcp-claude' ) );
			}
			$kit = array();
			foreach ( DMCP_Elementor_Helper::get_global_fonts() as $f ) {
				if ( '' !== $f['id'] ) {
					$kit[ $f['id'] ] = (string) $f['font_family'];
				}
			}
			foreach ( $style['fonts'] as $role => $val ) {
				if ( ! in_array( $role, array( 'heading', 'body' ), true ) ) {
					return new WP_Error( 'dmcp_guide', __( 'style.fonts keys must be "heading" and/or "body".', 'digitalindo-mcp-claude' ) );
				}
				if ( ! is_string( $val ) || '' === trim( $val ) ) {
					continue;
				}
				if ( isset( $kit[ $val ] ) ) {
					$out['fonts'][ $role ] = array( 'id' => $val, 'family' => $kit[ $val ] );
				} else {
					$family = trim( preg_replace( '/[^A-Za-z0-9 \-]/', '', $val ) );
					if ( '' === $family || strlen( $family ) > 60 ) {
						return new WP_Error( 'dmcp_guide', __( 'style.fonts value must be a Global Font ID or a plain font family name.', 'digitalindo-mcp-claude' ) );
					}
					$out['fonts'][ $role ] = array( 'id' => null, 'family' => $family );
				}
			}
		}

		return $out;
	}

	/**
	 * Validate and normalise input for the guide.
	 *
	 * @param array $input Raw input (only keys present are validated).
	 * @return array|WP_Error Clean partial guide.
	 */
	public static function sanitize( array $input ) {
		$clean = array();

		foreach ( self::text_fields() as $key => $max ) {
			if ( array_key_exists( $key, $input ) ) {
				if ( ! is_string( $input[ $key ] ) ) {
					return new WP_Error( 'dmcp_guide', sprintf( /* translators: %s: field */ __( '%s must be text.', 'digitalindo-mcp-claude' ), $key ) );
				}
				$clean[ $key ] = self::cut( sanitize_textarea_field( $input[ $key ] ), $max );
			}
		}

		foreach ( array( 'dos', 'donts' ) as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				if ( ! is_array( $input[ $key ] ) ) {
					return new WP_Error( 'dmcp_guide', sprintf( /* translators: %s: field */ __( '%s must be a list of short sentences.', 'digitalindo-mcp-claude' ), $key ) );
				}
				$list = array();
				foreach ( array_slice( $input[ $key ], 0, 15 ) as $line ) {
					if ( is_string( $line ) && '' !== trim( $line ) ) {
						$list[] = self::cut( sanitize_text_field( $line ), 200 );
					}
				}
				$clean[ $key ] = $list;
			}
		}

		if ( array_key_exists( 'tokens', $input ) ) {
			$tokens = self::clean_tokens( $input['tokens'] );
			if ( is_wp_error( $tokens ) ) {
				return $tokens;
			}
			$clean['tokens'] = $tokens;
		}

		if ( array_key_exists( 'palette', $input ) ) {
			if ( ! is_array( $input['palette'] ) ) {
				return new WP_Error( 'dmcp_guide', __( 'palette must be an object: role => Global Color ID.', 'digitalindo-mcp-claude' ) );
			}
			$ids     = wp_list_pluck( DMCP_Elementor_Helper::get_global_colors(), 'id' );
			$palette = array();
			foreach ( $input['palette'] as $role => $id ) {
				if ( ! in_array( $role, self::ROLES, true ) ) {
					return new WP_Error( 'dmcp_guide', sprintf( /* translators: 1: role, 2: valid roles */ __( 'Unknown colour role "%1$s". Valid: %2$s.', 'digitalindo-mcp-claude' ), $role, implode( ', ', self::ROLES ) ) );
				}
				if ( null === $id || '' === $id ) {
					$palette[ $role ] = null;
					continue;
				}
				if ( ! is_string( $id ) || ! in_array( $id, $ids, true ) ) {
					return new WP_Error( 'dmcp_guide', sprintf( /* translators: 1: id, 2: role, 3: known IDs */ __( 'Global Color ID "%1$s" (for role "%2$s") does not exist. Known IDs: %3$s. See elementor_list_global_styles.', 'digitalindo-mcp-claude' ), is_string( $id ) ? $id : '?', $role, implode( ', ', $ids ) ) );
				}
				$palette[ $role ] = $id;
			}
			$clean['palette'] = $palette;
		}

		if ( array_key_exists( 'fonts', $input ) ) {
			if ( ! is_array( $input['fonts'] ) ) {
				return new WP_Error( 'dmcp_guide', __( 'fonts must be an object: {"heading": id, "body": id}.', 'digitalindo-mcp-claude' ) );
			}
			$ids   = wp_list_pluck( DMCP_Elementor_Helper::get_global_fonts(), 'id' );
			$fonts = array();
			foreach ( $input['fonts'] as $role => $id ) {
				if ( ! in_array( $role, array( 'heading', 'body' ), true ) ) {
					return new WP_Error( 'dmcp_guide', __( 'fonts keys must be "heading" and/or "body".', 'digitalindo-mcp-claude' ) );
				}
				if ( null === $id || '' === $id ) {
					$fonts[ $role ] = null;
					continue;
				}
				if ( ! is_string( $id ) || ! in_array( $id, $ids, true ) ) {
					return new WP_Error( 'dmcp_guide', sprintf( /* translators: 1: id, 2: known IDs */ __( 'Global Font ID "%1$s" does not exist. Known IDs: %2$s. See elementor_list_global_styles.', 'digitalindo-mcp-claude' ), is_string( $id ) ? $id : '?', implode( ', ', $ids ) ) );
				}
				$fonts[ $role ] = $id;
			}
			$clean['fonts'] = $fonts;
		}

		return $clean;
	}

	/**
	 * Merge a clean partial guide into the saved one and store it (the old
	 * version is kept once, for restore).
	 *
	 * @param array $clean Output of sanitize().
	 * @param bool  $reset Start from an empty guide instead of merging.
	 * @return array The new guide.
	 */
	public static function save( array $clean, $reset = false ) {
		$old   = self::saved();
		$guide = $reset ? array() : $old;

		foreach ( $clean as $key => $value ) {
			if ( in_array( $key, array( 'tokens', 'palette', 'fonts' ), true ) ) {
				$merged = isset( $guide[ $key ] ) && is_array( $guide[ $key ] ) ? $guide[ $key ] : array();
				foreach ( $value as $k => $v ) {
					if ( null === $v ) {
						unset( $merged[ $k ] );
					} else {
						$merged[ $k ] = $v;
					}
				}
				if ( $merged ) {
					$guide[ $key ] = $merged;
				} else {
					unset( $guide[ $key ] );
				}
			} elseif ( '' === $value || array() === $value ) {
				unset( $guide[ $key ] );
			} else {
				$guide[ $key ] = $value;
			}
		}

		if ( $old !== $guide ) {
			update_option( self::PREV, $old, false );
		}
		if ( $guide ) {
			$guide['updated'] = time();
			update_option( self::OPTION, $guide, false );
		} else {
			delete_option( self::OPTION );
		}

		return $guide;
	}

	/**
	 * Put the previous version back (swapping, so it can be repeated to redo).
	 *
	 * @return bool False when there is no previous version.
	 */
	public static function restore_previous() {
		$prev = get_option( self::PREV, null );
		if ( ! is_array( $prev ) ) {
			return false;
		}
		$current = self::saved();
		update_option( self::PREV, $current, false );
		if ( $prev ) {
			update_option( self::OPTION, $prev, false );
		} else {
			delete_option( self::OPTION );
		}

		return true;
	}

	// ------------------------------------------------------------------
	// Palette and fonts
	// ------------------------------------------------------------------

	/**
	 * Resolve every colour role to a concrete colour.
	 *
	 * @return array role => array( 'hex' => '#RRGGBB', 'id' => Global Color ID or null, 'source' => guide|kit|title|computed )
	 */
	public static function palette() {
		$kit     = array();
		$by_title = array();
		foreach ( DMCP_Elementor_Helper::get_global_colors() as $c ) {
			$hex = self::norm_hex( isset( $c['color'] ) ? $c['color'] : '' );
			if ( '' !== $c['id'] && $hex ) {
				$kit[ $c['id'] ] = $hex;
				$title           = strtolower( trim( (string) $c['title'] ) );
				if ( '' !== $title && ! isset( $by_title[ $title ] ) ) {
					$by_title[ $title ] = $c['id'];
				}
			}
		}

		$saved = self::saved();
		$map   = isset( $saved['palette'] ) && is_array( $saved['palette'] ) ? $saved['palette'] : array();
		$out   = array();

		$over = self::$override && ! empty( self::$override['palette'] ) ? self::$override['palette'] : array();

		foreach ( self::ROLES as $role ) {
			if ( isset( $over[ $role ] ) ) {
				$out[ $role ] = $over[ $role ];
			} elseif ( isset( $map[ $role ], $kit[ $map[ $role ] ] ) ) {
				$out[ $role ] = array( 'hex' => $kit[ $map[ $role ] ], 'id' => $map[ $role ], 'source' => 'guide' );
			} elseif ( in_array( $role, array( 'primary', 'secondary', 'text', 'accent' ), true ) && isset( $kit[ $role ] ) ) {
				$out[ $role ] = array( 'hex' => $kit[ $role ], 'id' => $role, 'source' => 'kit' );
			} elseif ( isset( $by_title[ str_replace( '_', ' ', $role ) ], $kit[ $by_title[ str_replace( '_', ' ', $role ) ] ] ) ) {
				$id           = $by_title[ str_replace( '_', ' ', $role ) ];
				$out[ $role ] = array( 'hex' => $kit[ $id ], 'id' => $id, 'source' => 'title' );
			}
		}

		// Fallbacks computed from what exists (not bound to a Global Color).
		$primary = isset( $out['primary'] ) ? $out['primary']['hex'] : '#2563EB';
		$text    = isset( $out['text'] ) ? $out['text']['hex'] : '#475569';
		$white   = '#FFFFFF';

		$computed = array(
			'primary'    => $primary,
			'secondary'  => '#64748B',
			'text'       => $text,
			'accent'     => '#F59E0B',
			'bg'         => $white,
			'heading'    => self::luminance( $text ) > 0.12 ? self::mix( $text, '#000000', 0.55 ) : $text,
			'surface'    => self::mix( $primary, $white, 0.94 ),
			'muted'      => self::mix( $text, $white, 0.25 ),
			'border'     => self::mix( $text, $white, 0.85 ),
			'on_primary' => self::luminance( $primary ) > 0.179 ? '#111111' : '#FFFFFF', // Whichever of dark/white has more contrast (crossover at 0.179).
		);
		foreach ( self::ROLES as $role ) {
			if ( ! isset( $out[ $role ] ) ) {
				$out[ $role ] = array( 'hex' => strtoupper( $computed[ $role ] ), 'id' => null, 'source' => 'computed' );
			}
		}

		return $out;
	}

	/**
	 * Heading and body font roles.
	 *
	 * @return array role => array( 'id' => string|null, 'family' => string )
	 */
	public static function fonts() {
		$kit = array();
		foreach ( DMCP_Elementor_Helper::get_global_fonts() as $f ) {
			if ( '' !== $f['id'] ) {
				$kit[ $f['id'] ] = (string) $f['font_family'];
			}
		}
		$saved = self::saved();
		$map   = isset( $saved['fonts'] ) && is_array( $saved['fonts'] ) ? $saved['fonts'] : array();
		$out   = array();

		$over = self::$override && ! empty( self::$override['fonts'] ) ? self::$override['fonts'] : array();

		foreach ( array( 'heading' => 'primary', 'body' => 'text' ) as $role => $default_id ) {
			if ( isset( $over[ $role ] ) ) {
				$out[ $role ] = $over[ $role ];
				continue;
			}
			$id = isset( $map[ $role ] ) && isset( $kit[ $map[ $role ] ] ) ? $map[ $role ] : $default_id;
			if ( isset( $kit[ $id ] ) && '' !== $kit[ $id ] ) {
				$out[ $role ] = array( 'id' => $id, 'family' => $kit[ $id ] );
			} else {
				$out[ $role ] = array( 'id' => null, 'family' => '' );
			}
		}

		return $out;
	}

	// ------------------------------------------------------------------
	// Binding of literal values in a hand-written structure
	// ------------------------------------------------------------------

	/**
	 * Replace literal colours/fonts that equal a Global Color/Font with a
	 * reference to it, throughout a structure written for elementor_build_page.
	 * Classic nodes get "globals" entries; atomic nodes get var(--e-global-…) in css.
	 *
	 * @param array $nodes  Structure nodes (modified).
	 * @param int[] $report Counters: colors, fonts.
	 * @return array The nodes.
	 */
	public static function bind_structure( array $nodes, array &$report ) {
		$colors = array();
		foreach ( DMCP_Elementor_Helper::get_global_colors() as $c ) {
			$hex = self::norm_hex( isset( $c['color'] ) ? $c['color'] : '' );
			if ( $hex && '' !== $c['id'] && ! isset( $colors[ $hex ] ) ) {
				$colors[ $hex ] = $c['id'];
			}
		}
		$fonts = array();
		foreach ( DMCP_Elementor_Helper::get_global_fonts() as $f ) {
			$family = strtolower( trim( (string) $f['font_family'] ) );
			if ( '' !== $family && '' !== $f['id'] && ! isset( $fonts[ $family ] ) ) {
				$fonts[ $family ] = $f['id'];
			}
		}

		return self::bind_nodes( $nodes, $colors, $fonts, $report );
	}

	/**
	 * Recursive part of bind_structure().
	 *
	 * @param array $nodes  Nodes.
	 * @param array $colors hex => id.
	 * @param array $fonts  lower-case family => id.
	 * @param array $report Counters.
	 * @return array
	 */
	private static function bind_nodes( array $nodes, array $colors, array $fonts, array &$report ) {
		foreach ( $nodes as $i => $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}
			$report += array( 'colors' => 0, 'fonts' => 0 );

			if ( isset( $node['settings'] ) && is_array( $node['settings'] ) && '' === DMCP_Atomic::node_type_name( $node ) ) {
				$globals = isset( $node['globals'] ) && is_array( $node['globals'] ) ? $node['globals'] : array();
				foreach ( $node['settings'] as $key => $value ) {
					if ( is_string( $value ) && preg_match( '/(^|_)color$/', $key ) && ! isset( $globals[ $key ] ) ) {
						$hex = self::norm_hex( $value );
						if ( $hex && isset( $colors[ $hex ] ) ) {
							$globals[ $key ] = 'globals/colors?id=' . $colors[ $hex ];
							++$report['colors'];
						}
					}
				}
				if ( $globals ) {
					$node['globals'] = $globals;
				}
			}

			if ( isset( $node['css'] ) && is_string( $node['css'] ) && '' !== $node['css'] ) {
				$node['css'] = preg_replace_callback(
					'/#(?:[0-9a-f]{6}|[0-9a-f]{3})\b/i',
					function ( $m ) use ( $colors, &$report ) {
						$hex = self::norm_hex( $m[0] );
						if ( $hex && isset( $colors[ $hex ] ) ) {
							++$report['colors'];

							return 'var(--e-global-color-' . $colors[ $hex ] . ', ' . $hex . ')';
						}

						return $m[0];
					},
					$node['css']
				);
				$node['css'] = preg_replace_callback(
					'/font-family\s*:\s*([^;}{]+)/i',
					function ( $m ) use ( $fonts, &$report ) {
						$first = strtolower( trim( explode( ',', $m[1] )[0], " \t\n\r\"'" ) );
						if ( '' !== $first && isset( $fonts[ $first ] ) && false === strpos( $m[1], 'var(' ) ) {
							++$report['fonts'];

							return 'font-family:var(--e-global-typography-' . $fonts[ $first ] . '-font-family, ' . trim( $m[1] ) . ')';
						}

						return $m[0];
					},
					$node['css']
				);
			}

			if ( ! empty( $node['children'] ) && is_array( $node['children'] ) ) {
				$node['children'] = self::bind_nodes( $node['children'], $colors, $fonts, $report );
			}
			$nodes[ $i ] = $node;
		}

		return $nodes;
	}

	// ------------------------------------------------------------------
	// Colour helpers
	// ------------------------------------------------------------------

	/**
	 * Normalise #RGB / #RRGGBB to upper-case #RRGGBB; '' for anything else.
	 *
	 * @param string $value Colour.
	 * @return string
	 */
	public static function norm_hex( $value ) {
		$value = strtoupper( trim( (string) $value ) );
		if ( preg_match( '/^#([0-9A-F])([0-9A-F])([0-9A-F])$/', $value, $m ) ) {
			return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
		}

		return preg_match( '/^#[0-9A-F]{6}$/', $value ) ? $value : '';
	}

	/**
	 * Blend two colours: $t = share of $b.
	 *
	 * @param string $a Hex.
	 * @param string $b Hex.
	 * @param float  $t 0..1.
	 * @return string Hex.
	 */
	public static function mix( $a, $b, $t ) {
		$a   = self::norm_hex( $a );
		$b   = self::norm_hex( $b );
		$out = '#';
		for ( $i = 1; $i <= 5; $i += 2 ) {
			$va   = hexdec( substr( $a, $i, 2 ) );
			$vb   = hexdec( substr( $b, $i, 2 ) );
			$out .= str_pad( dechex( (int) round( $va + ( $vb - $va ) * $t ) ), 2, '0', STR_PAD_LEFT );
		}

		return strtoupper( $out );
	}

	/**
	 * Relative luminance (0 dark .. 1 light).
	 *
	 * @param string $hex Hex.
	 * @return float
	 */
	public static function luminance( $hex ) {
		$hex = self::norm_hex( $hex );
		if ( '' === $hex ) {
			return 0.5;
		}
		$ch = array();
		for ( $i = 1; $i <= 5; $i += 2 ) {
			$v    = hexdec( substr( $hex, $i, 2 ) ) / 255;
			$ch[] = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
		}

		return 0.2126 * $ch[0] + 0.7152 * $ch[1] + 0.0722 * $ch[2];
	}

	/**
	 * Shorten text.
	 *
	 * @param string $s   Text.
	 * @param int    $max Max chars.
	 * @return string
	 */
	private static function cut( $s, $max ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $max ) : substr( $s, 0, $max );
	}
}
