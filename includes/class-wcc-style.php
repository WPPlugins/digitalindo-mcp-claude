<?php
/**
 * Style analysis of existing Elementor pages ("make it look like that page").
 *
 * Reads the saved Elementor data of one or more pages of THIS site (classic
 * containers/widgets and Elementor 4 atomic elements) and reports what the
 * page actually uses: colours (and which Global Color they are), fonts,
 * section padding, content width, gaps, corner radii, button look, widgets.
 * It also turns that into a suggested "style" that can be handed to
 * elementor_build_from_recipes (one build) or set_design_guide (permanent).
 *
 * Read-only. It never fetches other websites: for those, the AI client looks
 * at the page itself and passes what it saw as a style.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Style analysis.
 */
class DMCP_Style {

	/**
	 * Collected facts while walking pages.
	 *
	 * @var array
	 */
	private $acc = array();

	/**
	 * Global Colors: id => array( hex, title ).
	 *
	 * @var array
	 */
	private $kit = array();

	/**
	 * Analyse pages and build the report.
	 *
	 * @param int[] $post_ids Pages to read (max 5).
	 * @return array|WP_Error
	 */
	public static function analyze( array $post_ids ) {
		$self      = new self();
		$self->kit = array();
		foreach ( DMCP_Elementor_Helper::get_global_colors() as $c ) {
			$hex = DMCP_Design::norm_hex( isset( $c['color'] ) ? $c['color'] : '' );
			if ( '' !== $c['id'] && $hex ) {
				$self->kit[ $c['id'] ] = array( 'hex' => $hex, 'title' => (string) $c['title'] );
			}
		}
		$self->acc = array(
			'widgets'  => array(),
			'sections' => array(),
			'pads'     => array(),
			'widths'   => array(),
			'gaps'     => array(),
			'radii'    => array(),
			'btn_r'    => array(),
			'btn_fill' => 0,
			'btn_line' => 0,
			'btn_bg'   => array(),
			'btn_fg'   => array(),
			'text'     => array(),
			'heading'  => array(),
			'borders'  => array(),
			'bg'       => array(),
			'fonts'    => array(),
			'aligns'   => array(),
			'cards'    => 0,
			'classic'  => 0,
			'atomic'   => 0,
			'colors'   => array(),
		);

		$pages = array();
		foreach ( array_slice( array_unique( array_map( 'absint', $post_ids ) ), 0, 5 ) as $id ) {
			$post = get_post( $id );
			if ( ! $post ) {
				continue;
			}
			$data = DMCP_Elementor_Helper::get_data( $id );
			if ( ! $data ) {
				continue;
			}
			$pages[] = array( 'id' => $id, 'title' => get_the_title( $id ), 'url' => get_permalink( $id ) );
			foreach ( $data as $el ) {
				if ( is_array( $el ) ) {
					$self->walk( $el, 0 );
				}
			}
		}
		if ( ! $pages ) {
			return new WP_Error( 'dmcp_style', __( 'None of these pages has Elementor content, so there is no style to read.', 'digitalindo-mcp-claude' ) );
		}

		return $self->report( $pages );
	}

	/**
	 * Parse a colour value into array( hex, global id|null ).
	 *
	 * @param mixed $v Colour (hex, rgba, or a var(--e-global-color-…)).
	 * @return array|null
	 */
	private function colour( $v ) {
		if ( ! is_string( $v ) || '' === $v ) {
			return null;
		}
		if ( preg_match( '/var\(\s*--e-global-color-([A-Za-z0-9_\-]+)\s*(?:,\s*(#[0-9A-Fa-f]{3,8}))?\s*\)/', $v, $m ) ) {
			$id  = $m[1];
			$hex = isset( $this->kit[ $id ] ) ? $this->kit[ $id ]['hex'] : ( isset( $m[2] ) ? DMCP_Design::norm_hex( $m[2] ) : '' );

			return $hex ? array( $hex, $id ) : null;
		}
		$hex = DMCP_Design::norm_hex( $v );
		if ( ! $hex ) {
			return null;
		}
		$id = null;
		foreach ( $this->kit as $kid => $k ) {
			if ( $k['hex'] === $hex ) {
				$id = $kid;
				break;
			}
		}

		return array( $hex, $id );
	}

	/**
	 * Tally a colour under a bucket.
	 *
	 * @param string $bucket Bucket name.
	 * @param array  $c      array( hex, id ) or null.
	 */
	private function tally( $bucket, $c ) {
		if ( ! $c ) {
			return;
		}
		$key = $c[0] . '|' . ( $c[1] ? $c[1] : '' );
		$this->acc[ $bucket ][ $key ] = ( isset( $this->acc[ $bucket ][ $key ] ) ? $this->acc[ $bucket ][ $key ] : 0 ) + 1;
		$this->acc['colors'][ $key ]  = ( isset( $this->acc['colors'][ $key ] ) ? $this->acc['colors'][ $key ] : 0 ) + 1;
	}

	/**
	 * Colour of a classic setting (reads the Global Color binding first).
	 *
	 * @param array  $settings Element settings.
	 * @param string $key      Setting key.
	 * @return array|null
	 */
	private function classic_colour( array $settings, $key ) {
		if ( ! empty( $settings['__globals__'][ $key ] ) && is_string( $settings['__globals__'][ $key ] ) && preg_match( '/colors\?id=([A-Za-z0-9_\-]+)/', $settings['__globals__'][ $key ], $m ) && isset( $this->kit[ $m[1] ] ) ) {
			return array( $this->kit[ $m[1] ]['hex'], $m[1] );
		}

		return isset( $settings[ $key ] ) ? $this->colour( $settings[ $key ] ) : null;
	}

	/**
	 * Number from an Elementor size / dimensions value.
	 *
	 * @param mixed  $v    Value.
	 * @param string $part size|top|…
	 * @return float|null
	 */
	private function num( $v, $part = 'size' ) {
		if ( is_array( $v ) && isset( $v[ $part ] ) && is_numeric( $v[ $part ] ) && ( ! isset( $v['unit'] ) || in_array( $v['unit'], array( 'px', '' ), true ) ) ) {
			return (float) $v[ $part ];
		}

		return null;
	}

	/**
	 * Walk one element (and its children).
	 *
	 * @param array $el    Element.
	 * @param int   $depth Depth (0 = top level).
	 */
	private function walk( array $el, $depth ) {
		$type = isset( $el['elType'] ) ? (string) $el['elType'] : '';
		$set  = isset( $el['settings'] ) && is_array( $el['settings'] ) ? $el['settings'] : array();
		$kids = isset( $el['elements'] ) && is_array( $el['elements'] ) ? $el['elements'] : array();

		if ( 0 === strpos( $type, 'e-' ) || ( 'widget' === $type && 0 === strpos( (string) ( isset( $el['widgetType'] ) ? $el['widgetType'] : '' ), 'e-' ) ) ) {
			++$this->acc['atomic'];
			$this->walk_atomic( $el, $depth );
		} else {
			++$this->acc['classic'];
			$this->walk_classic( $el, $set, $depth );
		}

		foreach ( $kids as $child ) {
			if ( is_array( $child ) ) {
				$this->walk( $child, $depth + 1 );
			}
		}
	}

	/**
	 * Classic element.
	 *
	 * @param array $el    Element.
	 * @param array $set   Settings.
	 * @param int   $depth Depth.
	 */
	private function walk_classic( array $el, array $set, $depth ) {
		$type = isset( $el['elType'] ) ? (string) $el['elType'] : '';
		$w    = isset( $el['widgetType'] ) ? (string) $el['widgetType'] : '';

		if ( 'widget' === $type && '' !== $w ) {
			$this->acc['widgets'][ $w ] = ( isset( $this->acc['widgets'][ $w ] ) ? $this->acc['widgets'][ $w ] : 0 ) + 1;
			if ( ! empty( $set['typography_font_family'] ) && is_string( $set['typography_font_family'] ) ) {
				$this->acc['fonts'][ $set['typography_font_family'] ] = ( isset( $this->acc['fonts'][ $set['typography_font_family'] ] ) ? $this->acc['fonts'][ $set['typography_font_family'] ] : 0 ) + 1;
			}
			if ( 'heading' === $w ) {
				$this->tally( 'heading', $this->classic_colour( $set, 'title_color' ) );
				if ( ! empty( $set['align'] ) ) {
					$this->acc['aligns'][] = (string) $set['align'];
				}
			} elseif ( 'text-editor' === $w ) {
				$this->tally( 'text', $this->classic_colour( $set, 'text_color' ) );
			} elseif ( 'button' === $w ) {
				$bg = $this->classic_colour( $set, 'background_color' );
				$r  = isset( $set['border_radius'] ) ? $this->num( $set['border_radius'], 'top' ) : null;
				if ( null !== $r ) {
					$this->acc['btn_r'][] = $r;
				}
				if ( $bg && 'rgba(255,255,255,0)' !== ( isset( $set['background_color'] ) ? $set['background_color'] : '' ) ) {
					++$this->acc['btn_fill'];
					$this->tally( 'btn_bg', $bg );
				} elseif ( isset( $set['background_color'] ) || ! empty( $set['border_border'] ) ) {
					++$this->acc['btn_line'];
				}
				$this->tally( 'btn_fg', $this->classic_colour( $set, 'button_text_color' ) );
			} elseif ( 'icon-box' === $w || 'icon' === $w ) {
				$this->tally( 'btn_bg', null );
			}

			return;
		}

		if ( 'container' !== $type && 'section' !== $type ) {
			return;
		}
		$bg = ( ! empty( $set['background_background'] ) && 'classic' === $set['background_background'] ) ? $this->classic_colour( $set, 'background_color' ) : null;
		if ( $bg ) {
			$this->tally( 'bg', $bg );
		}
		$gap = isset( $set['flex_gap'] ) ? $this->num( $set['flex_gap'], 'size' ) : null;
		if ( null !== $gap && $gap > 0 ) {
			$this->acc['gaps'][] = $gap;
		}
		$radius = isset( $set['border_radius'] ) ? $this->num( $set['border_radius'], 'top' ) : null;
		if ( null !== $radius && $depth > 0 && ( $bg || ! empty( $set['border_border'] ) ) ) {
			$this->acc['radii'][] = $radius;
			++$this->acc['cards'];
		}
		if ( ! empty( $set['border_border'] ) ) {
			$this->tally( 'borders', $this->classic_colour( $set, 'border_color' ) );
		}
		if ( 0 === $depth ) {
			$pad   = isset( $set['padding'] ) ? $this->num( $set['padding'], 'top' ) : null;
			$width = ( isset( $set['content_width'] ) && 'boxed' === $set['content_width'] && isset( $set['boxed_width'] ) ) ? $this->num( $set['boxed_width'], 'size' ) : null;
			if ( null !== $pad ) {
				$this->acc['pads'][] = $pad;
			}
			if ( null !== $width ) {
				$this->acc['widths'][] = $width;
			}
			$this->acc['sections'][] = array( 'bg' => $bg ? $bg : null, 'padding' => $pad, 'width' => $width, 'widgets' => $this->widget_names( $el ) );
		}
	}

	/**
	 * Widget names inside an element (unique, in order).
	 *
	 * @param array $el Element.
	 * @return string[]
	 */
	private function widget_names( array $el ) {
		$out = array();
		$stack = array( $el );
		while ( $stack ) {
			$cur = array_shift( $stack );
			if ( ! empty( $cur['widgetType'] ) ) {
				$out[ $cur['widgetType'] ] = true;
			}
			foreach ( isset( $cur['elements'] ) && is_array( $cur['elements'] ) ? $cur['elements'] : array() as $child ) {
				if ( is_array( $child ) ) {
					$stack[] = $child;
				}
			}
		}

		return array_slice( array_keys( $out ), 0, 8 );
	}

	/**
	 * Desktop props of an atomic element's local style.
	 *
	 * @param array $el Element.
	 * @return array prop => value (unwrapped)
	 */
	private function atomic_props( array $el ) {
		$out = array();
		foreach ( isset( $el['styles'] ) && is_array( $el['styles'] ) ? $el['styles'] : array() as $style ) {
			foreach ( isset( $style['variants'] ) && is_array( $style['variants'] ) ? $style['variants'] : array() as $variant ) {
				$meta = isset( $variant['meta'] ) ? $variant['meta'] : array();
				if ( isset( $meta['breakpoint'] ) && 'desktop' !== $meta['breakpoint'] ) {
					continue;
				}
				if ( ! empty( $meta['state'] ) ) {
					continue;
				}
				foreach ( isset( $variant['props'] ) && is_array( $variant['props'] ) ? $variant['props'] : array() as $k => $v ) {
					$out[ $k ] = is_array( $v ) && isset( $v['value'] ) ? $v['value'] : $v;
				}
			}
		}

		return $out;
	}

	/**
	 * Atomic element.
	 *
	 * @param array $el    Element.
	 * @param int   $depth Depth.
	 */
	private function walk_atomic( array $el, $depth ) {
		$type  = isset( $el['elType'] ) ? (string) $el['elType'] : '';
		$w     = isset( $el['widgetType'] ) ? (string) $el['widgetType'] : '';
		$props = $this->atomic_props( $el );
		$color = isset( $props['color'] ) ? $this->colour( is_string( $props['color'] ) ? $props['color'] : '' ) : null;
		$bgc   = ( isset( $props['background']['color']['value'] ) && is_string( $props['background']['color']['value'] ) ) ? $this->colour( $props['background']['color']['value'] ) : null;

		if ( isset( $props['font-family'] ) && is_string( $props['font-family'] ) && preg_match( '/--e-global-typography-([A-Za-z0-9_\-]+)-font-family/', $props['font-family'], $m ) ) {
			$this->acc['fonts']['global:' . $m[1]] = ( isset( $this->acc['fonts'][ 'global:' . $m[1] ] ) ? $this->acc['fonts'][ 'global:' . $m[1] ] : 0 ) + 1;
		} elseif ( isset( $props['font-family'] ) && is_string( $props['font-family'] ) ) {
			$this->acc['fonts'][ $props['font-family'] ] = ( isset( $this->acc['fonts'][ $props['font-family'] ] ) ? $this->acc['fonts'][ $props['font-family'] ] : 0 ) + 1;
		}

		if ( '' !== $w ) {
			$this->acc['widgets'][ $w ] = ( isset( $this->acc['widgets'][ $w ] ) ? $this->acc['widgets'][ $w ] : 0 ) + 1;
			if ( 'e-heading' === $w ) {
				$this->tally( 'heading', $color );
				if ( isset( $props['text-align']['value'] ) || isset( $props['text-align'] ) ) {
					$this->acc['aligns'][] = (string) ( is_array( $props['text-align'] ) ? $props['text-align']['value'] : $props['text-align'] );
				}
			} elseif ( 'e-paragraph' === $w ) {
				$this->tally( 'text', $color );
			} elseif ( 'e-button' === $w ) {
				$r = ( isset( $props['border-radius']['size'] ) && ( ! isset( $props['border-radius']['unit'] ) || 'px' === $props['border-radius']['unit'] ) ) ? (float) $props['border-radius']['size'] : null;
				if ( null !== $r ) {
					$this->acc['btn_r'][] = $r;
				}
				if ( $bgc ) {
					++$this->acc['btn_fill'];
					$this->tally( 'btn_bg', $bgc );
				} else {
					++$this->acc['btn_line'];
				}
				$this->tally( 'btn_fg', $color );
			}

			return;
		}

		if ( $bgc ) {
			$this->tally( 'bg', $bgc );
		}
		$size = function ( $p ) use ( $props ) {
			if ( isset( $props[ $p ]['size'] ) && is_numeric( $props[ $p ]['size'] ) && ( ! isset( $props[ $p ]['unit'] ) || 'px' === $props[ $p ]['unit'] ) ) {
				return (float) $props[ $p ]['size'];
			}

			return null;
		};
		$gap = $size( 'gap' );
		if ( null !== $gap && $gap > 0 ) {
			$this->acc['gaps'][] = $gap;
		}
		$radius = $size( 'border-radius' );
		if ( null !== $radius && $depth > 0 && ( $bgc || isset( $props['border-width'] ) || isset( $props['border'] ) ) ) {
			$this->acc['radii'][] = $radius;
			++$this->acc['cards'];
		}
		if ( 0 === $depth ) {
			$pad   = isset( $props['padding']['block-start']['value']['size'] ) ? (float) $props['padding']['block-start']['value']['size'] : null;
			$width = $size( 'max-width' );
			if ( null !== $pad ) {
				$this->acc['pads'][] = $pad;
			}
			if ( null !== $width ) {
				$this->acc['widths'][] = $width;
			}
			$this->acc['sections'][] = array( 'bg' => $bgc, 'padding' => $pad, 'width' => $width, 'widgets' => $this->widget_names( $el ) );
		}
	}

	/**
	 * Median of a list, or null.
	 *
	 * @param float[] $list Values.
	 * @return float|null
	 */
	private static function median( array $list ) {
		if ( ! $list ) {
			return null;
		}
		sort( $list );
		$mid = (int) floor( count( $list ) / 2 );

		return (float) $list[ $mid ];
	}

	/**
	 * HSL-style saturation 0..1 of a #RRGGBB colour.
	 *
	 * @param string $hex Colour.
	 * @return float
	 */
	private static function saturation( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 6 !== strlen( $hex ) ) {
			return 0.0;
		}
		$r   = hexdec( substr( $hex, 0, 2 ) ) / 255;
		$g   = hexdec( substr( $hex, 2, 2 ) ) / 255;
		$b   = hexdec( substr( $hex, 4, 2 ) ) / 255;
		$max = max( $r, $g, $b );
		$min = min( $r, $g, $b );
		$l   = ( $max + $min ) / 2;
		if ( $max === $min ) {
			return 0.0;
		}
		$d = $max - $min;

		return $d / ( $l > 0.5 ? ( 2 - $max - $min ) : ( $max + $min ) );
	}

	/**
	 * Most frequent key of a tally.
	 *
	 * @param array $tally key => count.
	 * @return string|null
	 */
	private static function top( array $tally ) {
		if ( ! $tally ) {
			return null;
		}
		arsort( $tally );

		return (string) array_key_first( $tally );
	}

	/**
	 * Describe a "hex|id" key.
	 *
	 * @param string $key Key.
	 * @return array
	 */
	private function describe_colour( $key ) {
		list( $hex, $id ) = array_pad( explode( '|', $key, 2 ), 2, '' );
		$out              = array( 'color' => $hex, 'global' => '' !== $id ? $id : null );
		if ( '' !== $id && isset( $this->kit[ $id ] ) ) {
			$out['global_title'] = $this->kit[ $id ]['title'];
		}

		return $out;
	}

	/**
	 * Role value for a suggested palette: the Global Color ID when there is one, else the hex.
	 *
	 * @param string|null $key "hex|id".
	 * @return string|null
	 */
	private function role_value( $key ) {
		if ( null === $key ) {
			return null;
		}
		list( $hex, $id ) = array_pad( explode( '|', $key, 2 ), 2, '' );

		return '' !== $id ? $id : $hex;
	}

	/**
	 * Build the final report.
	 *
	 * @param array $pages Pages analysed.
	 * @return array
	 */
	private function report( array $pages ) {
		$a = $this->acc;

		$tokens = array();
		if ( $m = self::median( $a['pads'] ) ) {
			$tokens['section_padding'] = (int) round( $m );
		}
		if ( $m = self::median( $a['widths'] ) ) {
			$tokens['container_width'] = (int) round( $m );
		}
		if ( $m = self::median( $a['gaps'] ) ) {
			$tokens['gap'] = (int) round( $m );
		}
		if ( null !== ( $m = self::median( $a['radii'] ) ) ) {
			$tokens['radius'] = (int) round( $m );
		}
		if ( null !== ( $m = self::median( $a['btn_r'] ) ) ) {
			$tokens['button_radius'] = (int) round( $m );
		}
		if ( $a['btn_fill'] + $a['btn_line'] > 0 ) {
			$tokens['button_style'] = $a['btn_line'] > $a['btn_fill'] ? 'outline' : 'solid';
		}
		if ( $a['aligns'] ) {
			$counts = array_count_values( $a['aligns'] );
			arsort( $counts );
			$al = (string) array_key_first( $counts );
			if ( in_array( $al, array( 'left', 'start' ), true ) ) {
				$tokens['heading_align'] = 'left';
			} elseif ( 'center' === $al ) {
				$tokens['heading_align'] = 'center';
			}
		}
		$tokens['section_style'] = $a['cards'] >= 3 ? 'cards' : 'flat';
		$valid                   = DMCP_Design::clean_tokens( $tokens );
		$tokens                  = is_wp_error( $valid ) ? array() : array_filter( $valid, 'strlen' );

		// Colours.
		$palette = array();
		$top     = function ( $bucket ) use ( $a ) {
			return self::top( $a[ $bucket ] );
		};
		// Primary: the most used colour that is clearly a colour (not white/grey/black).
		// Buttons on a primary-coloured section are inverted, so button fills alone mislead.
		$primary = null;
		$ranked  = $a['colors'];
		arsort( $ranked );
		foreach ( array_keys( $ranked ) as $k ) {
			$hex = explode( '|', $k )[0];
			if ( self::saturation( $hex ) >= 0.25 && DMCP_Design::luminance( $hex ) < 0.8 ) {
				$primary = $k;
				break;
			}
		}
		$dark = function ( $bucket ) use ( $a ) {
			$t = $a[ $bucket ];
			arsort( $t );
			foreach ( array_keys( $t ) as $k ) {
				if ( DMCP_Design::luminance( explode( '|', $k )[0] ) < 0.45 ) {
					return $k;
				}
			}

			return null;
		};
		$map = array(
			'primary' => $primary ? $primary : $top( 'btn_bg' ),
			'heading' => $dark( 'heading' ),
			'text'    => $dark( 'text' ),
			'border'  => $top( 'borders' ),
		);
		// Surface: the most used section background that is not (near) white.
		$surface = null;
		$bgs     = $a['bg'];
		arsort( $bgs );
		foreach ( array_keys( $bgs ) as $k ) {
			$hex = explode( '|', $k )[0];
			if ( DMCP_Design::luminance( $hex ) < 0.97 && DMCP_Design::luminance( $hex ) > 0.5 ) {
				$surface = $k;
				break;
			}
		}
		$map['surface'] = $surface;
		foreach ( $map as $role => $key ) {
			$v = $this->role_value( $key );
			if ( null !== $v ) {
				$palette[ $role ] = $v;
			}
		}

		$colors = array();
		$tally  = $a['colors'];
		arsort( $tally );
		foreach ( array_slice( $tally, 0, 10, true ) as $key => $count ) {
			$colors[] = array_merge( $this->describe_colour( $key ), array( 'uses' => $count ) );
		}

		$fonts = $a['fonts'];
		arsort( $fonts );
		$font_list = array();
		foreach ( array_slice( $fonts, 0, 5, true ) as $f => $count ) {
			$font_list[] = array( 'font' => $f, 'uses' => $count );
		}
		$fonts_suggest = array();

		$widgets = $a['widgets'];
		arsort( $widgets );

		$sections = array();
		foreach ( array_slice( $a['sections'], 0, 25 ) as $s ) {
			$sections[] = array(
				'background' => $s['bg'] ? $this->describe_colour( $s['bg'][0] . '|' . ( $s['bg'][1] ? $s['bg'][1] : '' ) ) : null,
				'padding_top' => $s['padding'],
				'width'      => $s['width'],
				'widgets'    => $s['widgets'],
			);
		}

		$flavor = ( $a['atomic'] && $a['classic'] ) ? 'mixed' : ( $a['atomic'] ? 'atomic' : 'classic' );

		$out = array(
			'pages'           => $pages,
			'flavor'          => $flavor,
			'sections'        => $sections,
			'widgets_used'    => array_slice( $widgets, 0, 14, true ),
			'colors_used'     => $colors,
			'fonts_used'      => $font_list,
			'suggested_style' => array_filter(
				array(
					'tokens'  => $tokens,
					'palette' => $palette,
					'fonts'   => $fonts_suggest,
				)
			),
			'notes'           => array(
				'Pass suggested_style as "style" to elementor_build_from_recipes to follow this page for one build, or to set_design_guide (tokens/palette) to make it permanent.',
				'Palette values that are Global Color IDs stay bound to the Global Color; plain hex values are fixed colours.',
				'These are measured from the page and may include one-off choices: look at the page too, and adjust.',
			),
		);
		if ( ! $tokens && ! $palette ) {
			$out['notes'][] = 'Little style information was found: the page may rely on the theme/kit defaults. Building without a style follows those defaults.';
		}

		return $out;
	}
}
