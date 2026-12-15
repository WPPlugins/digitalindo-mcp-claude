<?php
/**
 * Section recipes for Elementor.
 *
 * A recipe is a proven section layout (hero, features, pricing, FAQ ...) with
 * named content slots. Claude supplies the words; this class lays them out
 * with the site's own colours, fonts and spacing (the design guide) and emits
 * ordinary structure nodes for elementor_build_page — either classic Flexbox
 * containers or Elementor 4 atomic elements.
 *
 * Every layout is first described once in a small neutral form (boxes,
 * headings, text, buttons, images) and then translated by one of two emitters.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Section recipe engine.
 */
class DMCP_Recipes {

	/**
	 * Recipe catalogue: name => array( title, description, slots, example ).
	 *
	 * @return array
	 */
	public static function catalogue() {
		$img  = '{"url":"https://…/photo.jpg","alt":"…"} or an attachment ID';
		$btn  = '{"text":"Get a quote","url":"/contact/"}';
		$bg   = '"bg" (white), "surface" (soft tint) or "primary" (brand colour with light text)';

		return array(
			'hero'         => array(
				'title'       => 'Hero',
				'description' => 'Top-of-page section: headline, supporting text and one or two buttons. With an image it becomes text-left / image-right; without, a centred hero.',
				'slots'       => array(
					'headline*'        => 'Main headline (plain text).',
					'eyebrow'          => 'Short label above the headline.',
					'text'             => 'Supporting paragraph (basic HTML allowed).',
					'button'           => 'Main button ' . $btn,
					'secondary_button' => 'Second button, same shape.',
					'image'            => 'Image ' . $img,
					'heading_level'    => '1 (default) or 2 — use 2 when the theme already prints the page title as H1.',
					'bg'               => 'Background: ' . $bg . '. Default "surface".',
				),
			),
			'features'     => array(
				'title'       => 'Features / benefits grid',
				'description' => '2–4 column grid of short benefits, each with an optional badge, title and text.',
				'slots'       => array(
					'title*'   => 'Section title.',
					'eyebrow'  => 'Short label above the title.',
					'intro'    => 'Paragraph under the title.',
					'items*'   => 'List of {"title":"…","text":"…","icon":"shield-alt"} (2–8). icon = a name from Elementor\'s icon library (Font Awesome solid/regular/brands, eicons): "check", "bolt", "far fa-clock", "fab fa-whatsapp" — find names with elementor_search_icons; it becomes an Elementor Icon Box widget. A single character/emoji also works (shown in a coloured circle). Leave out for no icon.',
					'columns'  => '2, 3 (default) or 4.',
					'bg'       => 'Background: ' . $bg . '. Default "bg".',
				),
			),
			'cards'        => array(
				'title'       => 'Cards with image (services, products, articles)',
				'description' => 'Grid of cards with optional picture, title, text and a link button.',
				'slots'       => array(
					'title*'  => 'Section title.',
					'eyebrow' => 'Short label above the title.',
					'intro'   => 'Paragraph under the title.',
					'items*'  => 'List of {"title":"…","text":"…","image":' . $img . ',"link":' . $btn . '} (2–9).',
					'columns' => '2, 3 (default) or 4.',
					'bg'      => 'Background: ' . $bg . '. Default "bg".',
				),
			),
			'split'        => array(
				'title'       => 'Text + image',
				'description' => 'Two columns: title, text, optional check-list and button next to an image (about, story, a single service).',
				'slots'       => array(
					'title*'     => 'Title.',
					'image*'     => 'Image ' . $img,
					'eyebrow'    => 'Short label above the title.',
					'text'       => 'Paragraph (basic HTML allowed).',
					'bullets'    => 'List of short strings, shown as an Elementor Icon List with check icons.',
					'button'     => 'Button ' . $btn,
					'image_side' => '"right" (default) or "left".',
					'bg'         => 'Background: ' . $bg . '. Default "bg".',
				),
			),
			'steps'        => array(
				'title'       => 'Process steps',
				'description' => 'Numbered steps in a row (how it works, our process).',
				'slots'       => array(
					'title*'  => 'Section title.',
					'eyebrow' => 'Short label above the title.',
					'intro'   => 'Paragraph under the title.',
					'items*'  => 'List of {"title":"…","text":"…"} (2–5), numbered automatically.',
					'bg'      => 'Background: ' . $bg . '. Default "surface".',
				),
			),
			'stats'        => array(
				'title'       => 'Numbers / stats',
				'description' => 'A band of 2–4 big numbers with labels (years, clients, projects).',
				'slots'       => array(
					'title'  => 'Optional title above the numbers.',
					'items*' => 'List of {"value":"250+","label":"Projects delivered"} (2–4). Whole numbers with an optional prefix/suffix ("250+", "98%", "Rp 5 jt", "1.200") become animated Elementor Counter widgets; anything else ("24/7", "4,8") stays plain text.',
					'bg'     => 'Background: ' . $bg . '. Default "primary".',
				),
			),
			'testimonials' => array(
				'title'       => 'Testimonials',
				'description' => '1–3 quotes with name and role. Use only real quotes the client has approved.',
				'slots'       => array(
					'title*'  => 'Section title.',
					'eyebrow' => 'Short label above the title.',
					'items*'  => 'List of {"quote":"…","name":"…","role":"Company, city","image":""} (1–3); image (optional) is the person\'s photo: https URL or Media Library ID.',
					'bg'      => 'Background: ' . $bg . '. Default "surface".',
				),
			),
			'pricing'      => array(
				'title'       => 'Pricing plans',
				'description' => '2–4 plan cards with price, feature list and button; one plan can be highlighted.',
				'slots'       => array(
					'title*'  => 'Section title.',
					'eyebrow' => 'Short label above the title.',
					'intro'   => 'Paragraph under the title.',
					'plans*'  => 'List of {"name":"Pro","price":"Rp 1.500.000","period":"/month","description":"…","features":["…"],"button":' . $btn . ',"highlight":true} (2–4); features become an Icon List with check icons.',
					'bg'      => 'Background: ' . $bg . '. Default "bg".',
				),
			),
			'faq'          => array(
				'title'       => 'FAQ',
				'description' => 'Questions and answers. Classic flavour uses an Elementor Accordion with FAQ schema; atomic flavour lists them as question/answer blocks.',
				'slots'       => array(
					'title*'  => 'Section title.',
					'eyebrow' => 'Short label above the title.',
					'intro'   => 'Paragraph under the title.',
					'items*'  => 'List of {"question":"…","answer":"…"} (2–12).',
					'bg'      => 'Background: ' . $bg . '. Default "bg".',
				),
			),
			'team'         => array(
				'title'       => 'Team members',
				'description' => 'Grid of people: photo, name, role and a short line (about us, our experts, our doctors).',
				'slots'       => array(
					'title*'  => 'Section title.',
					'eyebrow' => 'Short label above the title.',
					'intro'   => 'Paragraph under the title.',
					'items*'  => 'List of {"name":"…","role":"…","text":"…","image":' . $img . ',"link":' . $btn . '} (2–8). Use real people only.',
					'columns' => '2, 3 or 4 (default 4 for four or more people, else 3).',
					'bg'      => 'Background: ' . $bg . '. Default "bg".',
				),
			),
			'logos'        => array(
				'title'       => 'Logo strip',
				'description' => 'A quiet row of client / partner / media logos with an optional small caption ("Trusted by").',
				'slots'       => array(
					'title'  => 'Small caption above the logos.',
					'items*' => 'List of {"image":' . $img . ',"name":"Company name (alt text)"} (3–10). Use only logos the client may show.',
					'bg'     => 'Background: ' . $bg . '. Default "bg".',
				),
			),
			'contact'      => array(
				'title'       => 'Contact details',
				'description' => 'Left: title and contact rows (icon + label + text); right: a form (shortcode) and/or a map. Without form and map the rows are centred in a grid.',
				'slots'       => array(
					'title*'         => 'Section title.',
					'eyebrow'        => 'Short label above the title.',
					'intro'          => 'Paragraph under the title.',
					'items*'         => 'List of {"icon":"map-marker-alt","label":"Address","text":"Jl. …","url":"tel:+62…"} (1–6). Icons: elementor_search_icons ("map-marker-alt", "phone", "envelope", "clock", "fab fa-whatsapp"). url (optional) makes the text a link (tel:, mailto:, https://wa.me/…).',
					'form_shortcode' => 'A form plugin shortcode already created on the site, e.g. [wpforms id="123"] or [contact-form-7 id="45"]. Classic flavour only. Only registered shortcodes are accepted.',
					'map'            => 'Address or "lat,lng" shown on a Google map (no API key needed).',
					'bg'             => 'Background: ' . $bg . '. Default "bg".',
				),
			),
			'cta'          => array(
				'title'       => 'Call to action',
				'description' => 'A closing band: short headline, one line of text and one or two buttons.',
				'slots'       => array(
					'title*'           => 'Headline.',
					'text'             => 'One or two sentences.',
					'button*'          => 'Main button ' . $btn,
					'secondary_button' => 'Second button, same shape.',
					'bg'               => 'Background: ' . $bg . '. Default "primary".',
				),
			),
		);
	}

	/**
	 * Render a recipe to structure nodes.
	 *
	 * @param string $name    Recipe name.
	 * @param array  $content Slot values.
	 * @param string $flavor  'classic' or 'atomic'.
	 * @param array  $opts    Options: native (bool, default true) — use Elementor's own Icon Box / Icon List / Counter / Testimonial widgets where the site has them; addon (string, 'talindo') — prefer that add-on's widgets where it has a fitting one.
	 * @return array|WP_Error array( 'nodes' => array, 'computed' => string[] roles with no Global Color, 'widgets' => string[] widgets used, 'notes' => string[] things the caller should know )
	 */
	public static function render( $name, array $content, $flavor, array $opts = array() ) {
		$cat = self::catalogue();
		if ( ! isset( $cat[ $name ] ) ) {
			return new WP_Error( 'dmcp_recipe', sprintf( /* translators: 1: name, 2: names */ __( 'Unknown recipe "%1$s". Available: %2$s.', 'digitalindo-mcp-claude' ), $name, implode( ', ', array_keys( $cat ) ) ) );
		}

		$c = self::clean_content( $name, $content );
		if ( is_wp_error( $c ) ) {
			return $c;
		}

		$ctx = array(
			't'        => DMCP_Design::tokens(),
			'pal'      => DMCP_Design::palette(),
			'fonts'    => DMCP_Design::fonts(),
			'flavor'   => $flavor,
			'native'   => ! isset( $opts['native'] ) || ! empty( $opts['native'] ),
			'have'     => self::have_widgets(),
			'addon'    => ( 'classic' === $flavor && isset( $opts['addon'] ) && 'talindo' === $opts['addon'] ) ? 'talindo' : '',
			'have_add' => self::have_addon_widgets(),
			'computed' => array(),
			'used'     => array(),
			'notes'    => array(),
		);

		if ( ! empty( $opts['addon'] ) ) {
			if ( 'classic' !== $flavor ) {
				$ctx['notes'][] = __( 'Add-on widgets are classic-only (Elementor 4 atomic elements cannot hold them), so Elementor\'s own elements were used.', 'digitalindo-mcp-claude' );
			} elseif ( ! array_filter( $ctx['have_add'] ) ) {
				$ctx['notes'][] = __( 'Talindo Addons for Elementor is not active on this site, so Elementor\'s own widgets were used.', 'digitalindo-mcp-claude' );
			}
		}

		if ( 'atomic' === $flavor && 'contact' === $name && ! empty( $c['form_shortcode'] ) ) {
			return new WP_Error( 'dmcp_recipe', __( 'form_shortcode needs the classic flavour (Elementor 4 atomic elements have no shortcode widget). Build this section with flavor "classic", or leave the form out and add it in the editor.', 'digitalindo-mcp-claude' ) );
		}

		$method = 'ir_' . $name;
		$ir     = self::$method( $ctx, $c );
		$node   = ( 'atomic' === $flavor ) ? self::emit_atomic( $ir, $ctx ) : self::emit_classic( $ir, $ctx );

		return array( 'nodes' => array( $node ), 'computed' => array_keys( $ctx['computed'] ), 'widgets' => array_keys( $ctx['used'] ), 'notes' => array_values( array_unique( $ctx['notes'] ) ) );
	}

	// ------------------------------------------------------------------
	// Widget availability
	// ------------------------------------------------------------------

	/**
	 * Which of Elementor's own widgets exist on this site (cached per request).
	 *
	 * @return array widget type => bool
	 */
	public static function have_widgets() {
		static $have = null;
		if ( null === $have ) {
			$have = array();
			foreach ( array( 'icon', 'icon-box', 'icon-list', 'counter', 'testimonial', 'accordion', 'google_maps', 'shortcode' ) as $w ) {
				$have[ $w ] = ! is_wp_error( DMCP_Elementor_Helper::get_widget_schema( $w ) );
			}
		}

		/**
		 * Lets a site (or the tests) switch Elementor's own widgets off for recipes.
		 *
		 * @param array $have Widget type => available.
		 */
		return (array) apply_filters( 'dmcp_recipes_native_widgets', $have );
	}

	/**
	 * Recipes that can optionally be built with an add-on's widgets, and the widget used for each.
	 *
	 * Currently one provider: Talindo Addons for Elementor (free plugin from the same author).
	 * Add-on widgets are never used unless the caller asks for them (widgets: "addon").
	 *
	 * @return array recipe => widget type
	 */
	public static function addon_map() {
		return array(
			'features' => 'xtra-feature-box',
			'stats'    => 'xtra-counter-up',
			'faq'      => 'xtra-stack-accordion',
			'pricing'  => 'xtra-pricing-table',
		);
	}

	/**
	 * Which add-on widgets exist on this site (cached per request). A widget only counts when it
	 * really comes from the add-on's own classes, not when another plugin reuses the name.
	 *
	 * @return array widget type => bool
	 */
	public static function have_addon_widgets() {
		static $have = null;
		if ( null === $have ) {
			$have = array();
			$wm   = ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->widgets_manager ) ) ? \Elementor\Plugin::$instance->widgets_manager : null;
			foreach ( array_unique( array_values( self::addon_map() ) ) as $w ) {
				$obj        = $wm ? $wm->get_widget_types( $w ) : null;
				$have[ $w ] = $obj && 0 === strpos( get_class( $obj ), 'Xtra\\Addons\\' );
			}
		}

		/**
		 * Lets a site (or the tests) switch the add-on widgets off for recipes.
		 *
		 * @param array $have Widget type => available.
		 */
		return (array) apply_filters( 'dmcp_recipes_addon_widgets', $have );
	}

	/**
	 * Whether this render uses Elementor's own widget of that type.
	 *
	 * @param array  $ctx    Context.
	 * @param string $widget Widget type.
	 * @return bool
	 */
	private static function native( array $ctx, $widget ) {
		return 'classic' === $ctx['flavor'] && ! empty( $ctx['native'] ) && ! empty( $ctx['have'][ $widget ] );
	}

	/**
	 * Whether this render uses the add-on's widget of that type.
	 *
	 * @param array  $ctx    Context.
	 * @param string $widget Add-on widget type.
	 * @return bool
	 */
	private static function addon( array $ctx, $widget ) {
		return 'classic' === $ctx['flavor'] && 'talindo' === $ctx['addon'] && ! empty( $ctx['have_add'][ $widget ] );
	}

	// ------------------------------------------------------------------
	// Content cleaning
	// ------------------------------------------------------------------

	/**
	 * Validate and sanitise slot values for a recipe.
	 *
	 * @param string $name    Recipe.
	 * @param array  $content Raw slots.
	 * @return array|WP_Error
	 */
	private static function clean_content( $name, array $content ) {
		$cat      = self::catalogue();
		$required = array();
		$known    = array();
		foreach ( array_keys( $cat[ $name ]['slots'] ) as $slot ) {
			$key           = rtrim( $slot, '*' );
			$known[ $key ] = true;
			if ( '*' === substr( $slot, -1 ) ) {
				$required[] = $key;
			}
		}

		$unknown = array_diff( array_keys( $content ), array_keys( $known ) );
		if ( $unknown ) {
			return new WP_Error( 'dmcp_recipe', sprintf( /* translators: 1: recipe, 2: given, 3: valid */ __( 'Recipe "%1$s" has no slot(s): %2$s. Valid slots: %3$s.', 'digitalindo-mcp-claude' ), $name, implode( ', ', $unknown ), implode( ', ', array_keys( $known ) ) ) );
		}
		foreach ( $required as $key ) {
			if ( empty( $content[ $key ] ) ) {
				return new WP_Error( 'dmcp_recipe', sprintf( /* translators: 1: recipe, 2: slot */ __( 'Recipe "%1$s" needs "%2$s".', 'digitalindo-mcp-claude' ), $name, $key ) );
			}
		}

		$out = array();
		foreach ( $content as $key => $value ) {
			switch ( $key ) {
				case 'headline':
				case 'title':
				case 'eyebrow':
					$out[ $key ] = self::plain( $value );
					break;
				case 'text':
				case 'intro':
					$out[ $key ] = self::html( $value );
					break;
				case 'button':
				case 'secondary_button':
					$out[ $key ] = self::button( $value );
					break;
				case 'image':
					$out[ $key ] = self::image( $value );
					if ( null === $out[ $key ] ) {
						return new WP_Error( 'dmcp_recipe', __( 'The image could not be used: give a full https URL, or the ID of an image in the Media Library.', 'digitalindo-mcp-claude' ) );
					}
					break;
				case 'form_shortcode':
					$code = is_string( $value ) ? trim( $value ) : '';
					if ( ! preg_match( '/^\[([A-Za-z0-9_\-]+)(\s[^\[\]]{0,200})?\]$/', $code, $sm ) || ! shortcode_exists( $sm[1] ) ) {
						return new WP_Error( 'dmcp_recipe', __( 'form_shortcode must be a single registered shortcode such as [wpforms id="123"] (the form plugin must be active and the form created).', 'digitalindo-mcp-claude' ) );
					}
					$out[ $key ] = $code;
					break;
				case 'map':
					$out[ $key ] = mb_substr( self::plain( $value ), 0, 200 );
					break;
				case 'bg':
					if ( ! in_array( $value, array( 'bg', 'surface', 'primary' ), true ) ) {
						return new WP_Error( 'dmcp_recipe', __( 'bg must be "bg", "surface" or "primary".', 'digitalindo-mcp-claude' ) );
					}
					$out[ $key ] = $value;
					break;
				case 'columns':
					$out[ $key ] = in_array( (int) $value, array( 2, 3, 4 ), true ) ? (int) $value : 3;
					break;
				case 'heading_level':
					$out[ $key ] = ( 2 === (int) $value ) ? 2 : 1;
					break;
				case 'image_side':
					$out[ $key ] = ( 'left' === $value ) ? 'left' : 'right';
					break;
				case 'bullets':
					$out[ $key ] = is_array( $value ) ? array_slice( array_values( array_filter( array_map( array( __CLASS__, 'plain' ), $value ) ) ), 0, 10 ) : array();
					break;
				case 'items':
				case 'plans':
					if ( ! is_array( $value ) || ! isset( $value[0] ) ) {
						return new WP_Error( 'dmcp_recipe', sprintf( /* translators: %s: slot */ __( '"%s" must be a list of objects.', 'digitalindo-mcp-claude' ), $key ) );
					}
					$out[ $key ] = array();
					foreach ( array_slice( $value, 0, 12 ) as $item ) {
						if ( ! is_array( $item ) ) {
							return new WP_Error( 'dmcp_recipe', sprintf( /* translators: %s: slot */ __( 'Every entry of "%s" must be an object.', 'digitalindo-mcp-claude' ), $key ) );
						}
						$out[ $key ][] = self::clean_item( $name, $item );
					}
					break;
			}
		}

		foreach ( array( 'button', 'secondary_button' ) as $b ) {
			if ( array_key_exists( $b, $out ) && null === $out[ $b ] ) {
				unset( $out[ $b ] );
				if ( in_array( $b . '*', array_keys( $cat[ $name ]['slots'] ), true ) ) {
					return new WP_Error( 'dmcp_recipe', sprintf( /* translators: %s: slot */ __( '"%s" needs {"text":"…","url":"…"}.', 'digitalindo-mcp-claude' ), $b ) );
				}
			}
		}

		$list = isset( $out['items'] ) ? 'items' : ( isset( $out['plans'] ) ? 'plans' : '' );
		if ( '' !== $list ) {
			$limits = array( 'features' => array( 2, 8 ), 'cards' => array( 2, 9 ), 'steps' => array( 2, 5 ), 'stats' => array( 2, 4 ), 'testimonials' => array( 1, 3 ), 'pricing' => array( 2, 4 ), 'faq' => array( 2, 12 ), 'team' => array( 2, 8 ), 'logos' => array( 3, 10 ), 'contact' => array( 1, 6 ) );
			if ( isset( $limits[ $name ] ) && ( count( $out[ $list ] ) < $limits[ $name ][0] || count( $out[ $list ] ) > $limits[ $name ][1] ) ) {
				return new WP_Error( 'dmcp_recipe', sprintf( /* translators: 1: recipe, 2: slot, 3: min, 4: max */ __( 'Recipe "%1$s" takes %3$d to %4$d entries in "%2$s".', 'digitalindo-mcp-claude' ), $name, $list, $limits[ $name ][0], $limits[ $name ][1] ) );
			}
			$need = array( 'features' => array( 'title' ), 'cards' => array( 'title' ), 'steps' => array( 'title' ), 'stats' => array( 'value' ), 'testimonials' => array( 'quote' ), 'pricing' => array( 'name' ), 'faq' => array( 'question', 'answer' ), 'team' => array( 'name' ), 'logos' => array( 'image' ), 'contact' => array( 'text' ) );
			foreach ( $out[ $list ] as $n => $item ) {
				if ( isset( $item['icon'] ) && is_wp_error( $item['icon'] ) ) {
					return new WP_Error( 'dmcp_recipe', sprintf( /* translators: 1: slot, 2: number, 3: problem */ __( 'Entry %2$d of "%1$s": %3$s', 'digitalindo-mcp-claude' ), $list, $n + 1, $item['icon']->get_error_message() ) );
				}
				if ( array_key_exists( 'image', $item ) && null === $item['image'] ) {
					return new WP_Error( 'dmcp_recipe', sprintf( /* translators: 1: slot, 2: number */ __( 'Entry %2$d of "%1$s": the image could not be used (full https URL or Media Library ID needed).', 'digitalindo-mcp-claude' ), $list, $n + 1 ) );
				}
				foreach ( $need[ $name ] as $field ) {
					if ( empty( $item[ $field ] ) ) {
						return new WP_Error( 'dmcp_recipe', sprintf( /* translators: 1: slot, 2: number, 3: field */ __( 'Entry %2$d of "%1$s" needs "%3$s".', 'digitalindo-mcp-claude' ), $list, $n + 1, $field ) );
					}
				}
			}
		}

		return $out;
	}

	/**
	 * Sanitise one list entry.
	 *
	 * @param string $recipe Recipe.
	 * @param array  $item   Entry.
	 * @return array
	 */
	private static function clean_item( $recipe, array $item ) {
		$o = array();
		foreach ( $item as $k => $v ) {
			switch ( $k ) {
				case 'title':
				case 'name':
				case 'role':
				case 'value':
				case 'label':
				case 'price':
				case 'period':
				case 'question':
					$o[ $k ] = self::plain( $v );
					break;
				case 'url':
					$o[ $k ] = ( is_string( $v ) && '' !== trim( $v ) ) ? esc_url_raw( trim( $v ), array( 'http', 'https', 'tel', 'mailto' ) ) : '';
					break;
				case 'icon':
					$o[ $k ] = self::icon( $v );
					break;
				case 'text':
				case 'quote':
				case 'answer':
				case 'description':
					$o[ $k ] = self::html( $v );
					break;
				case 'image':
					$o[ $k ] = self::image( $v );
					break;
				case 'link':
				case 'button':
					$o[ $k ] = self::button( $v );
					break;
				case 'highlight':
					$o[ $k ] = ! empty( $v );
					break;
				case 'features':
					$o[ $k ] = is_array( $v ) ? array_slice( array_values( array_filter( array_map( array( __CLASS__, 'plain' ), $v ) ) ), 0, 12 ) : array();
					break;
			}
		}

		return $o;
	}

	/**
	 * An icon: a name from Elementor's icon library, or (legacy) one character / emoji for a badge.
	 *
	 * @param mixed $v Value.
	 * @return array|WP_Error|null array( value, library, name ) | array( char ) | null for none
	 */
	public static function icon( $v ) {
		if ( is_array( $v ) ) {
			return DMCP_Icons::resolve( $v );
		}
		if ( ! is_scalar( $v ) ) {
			return null;
		}
		$s = trim( wp_strip_all_tags( (string) $v ) );
		if ( '' === $s ) {
			return null;
		}
		if ( ! preg_match( '/^[\x20-\x7E]+$/', $s ) || 1 === strlen( $s ) || ctype_digit( $s ) ) {
			return array( 'char' => mb_substr( $s, 0, 3 ) );
		}

		return DMCP_Icons::resolve( $s );
	}

	/**
	 * Plain text.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function plain( $v ) {
		return is_scalar( $v ) ? trim( wp_strip_all_tags( (string) $v ) ) : '';
	}

	/**
	 * Basic HTML.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function html( $v ) {
		return is_scalar( $v ) ? trim( wp_kses_post( (string) $v ) ) : '';
	}

	/**
	 * Button {text,url}.
	 *
	 * @param mixed $v Value.
	 * @return array|null
	 */
	private static function button( $v ) {
		if ( ! is_array( $v ) || empty( $v['text'] ) ) {
			return null;
		}

		return array( 'text' => self::plain( $v['text'] ), 'url' => isset( $v['url'] ) && is_string( $v['url'] ) ? esc_url_raw( $v['url'] ) : '' );
	}

	/**
	 * Image from URL, attachment ID or {url,id,alt}.
	 *
	 * @param mixed $v Value.
	 * @return array|null array( url, id, alt )
	 */
	private static function image( $v ) {
		$id  = 0;
		$url = '';
		$alt = '';
		if ( is_array( $v ) ) {
			$id  = isset( $v['id'] ) ? absint( $v['id'] ) : 0;
			$url = isset( $v['url'] ) && is_string( $v['url'] ) ? esc_url_raw( $v['url'] ) : '';
			$alt = isset( $v['alt'] ) ? self::plain( $v['alt'] ) : '';
		} elseif ( is_numeric( $v ) ) {
			$id = absint( $v );
		} elseif ( is_string( $v ) ) {
			$url = esc_url_raw( $v );
		}
		if ( $id ) {
			$real = wp_get_attachment_url( $id );
			if ( $real ) {
				$url = $real;
				if ( '' === $alt ) {
					$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
				}
			} else {
				$id = 0;
			}
		}

		return '' === $url ? null : array( 'url' => $url, 'id' => $id, 'alt' => $alt );
	}

	// ------------------------------------------------------------------
	// Layouts in the neutral form
	// ------------------------------------------------------------------

	/**
	 * Section wrapper: full-width band with the content column inside.
	 *
	 * @param array  $ctx  Context.
	 * @param string $bg   Background role.
	 * @param array  $kids Children of the content column.
	 * @param array  $o    Options: gap, align.
	 * @return array
	 */
	private static function section( array $ctx, $bg, array $kids, array $o = array() ) {
		$pad = (int) round( (int) $ctx['t']['section_padding'] * ( isset( $o['pad_scale'] ) ? (float) $o['pad_scale'] : 1 ) );

		return array(
			'n'    => 'box',
			'full' => true,
			'dir'  => 'column',
			'bg'   => $bg,
			'pad'  => array( $pad, 24, $pad, 24 ),
			'ch'   => array(
				array(
					'n'     => 'box',
					'dir'   => 'column',
					'max'   => (int) $ctx['t']['container_width'],
					'gap'   => isset( $o['gap'] ) ? $o['gap'] : 48,
					'align' => isset( $o['align'] ) ? $o['align'] : 'stretch',
					'ch'    => $kids,
				),
			),
		);
	}

	/**
	 * Text colours for a background.
	 *
	 * @param string $bg Background role.
	 * @return array array( heading, body, muted, dark )
	 */
	private static function inks( $bg ) {
		return 'primary' === $bg ? array( 'on_primary', 'on_primary', 'on_primary', true ) : array( 'heading', 'text', 'muted', false );
	}

	/**
	 * Eyebrow + title + intro block.
	 *
	 * @param array  $ctx Context.
	 * @param array  $c   Content.
	 * @param string $bg  Background role.
	 * @return array|null
	 */
	private static function head( array $ctx, array $c, $bg, $force_align = null, $narrow = false ) {
		list( $h, $b, , $dark ) = self::inks( $bg );
		$align = $force_align ? $force_align : $ctx['t']['heading_align'];
		$kids  = array();
		if ( ! empty( $c['eyebrow'] ) ) {
			$kids[] = array( 'n' => 'h', 'text' => $c['eyebrow'], 'lvl' => 6, 'size' => 'eyebrow', 'align' => $align, 'color' => $dark ? 'on_primary' : 'primary' );
		}
		if ( ! empty( $c['title'] ) ) {
			$kids[] = array( 'n' => 'h', 'text' => $c['title'], 'lvl' => 2, 'size' => 'h2', 'align' => $align, 'color' => $h );
		}
		if ( ! empty( $c['intro'] ) ) {
			$kids[] = array( 'n' => 'p', 'html' => $c['intro'], 'size' => 'lead', 'align' => $align, 'color' => $b );
		}
		if ( ! $kids ) {
			return null;
		}

		if ( $narrow ) {
			// Inside a column that is already narrow: fill it instead of centring a 760px block.
			return array( 'n' => 'box', 'dir' => 'column', 'gap' => 14, 'align' => 'start', 'ch' => $kids );
		}

		return array( 'n' => 'box', 'dir' => 'column', 'gap' => 14, 'align' => 'center' === $align ? 'center' : 'start', 'max' => 760, 'self' => 'center' === $align ? 'center' : 'start', 'ch' => $kids );
	}

	/**
	 * Row of buttons.
	 *
	 * @param array  $ctx  Context.
	 * @param array  $btns Up to two buttons (main, secondary).
	 * @param string $bg   Background role.
	 * @param string $just Justify.
	 * @return array|null
	 */
	private static function buttons( array $ctx, array $btns, $bg, $just = 'start' ) {
		list( , , , $dark ) = self::inks( $bg );
		$kids = array();
		if ( ! empty( $btns[0] ) ) {
			$main   = ( 'outline' === $ctx['t']['button_style'] ) ? 'outline' : 'solid';
			$kids[] = array( 'n' => 'btn', 'text' => $btns[0]['text'], 'url' => $btns[0]['url'], 'variant' => $main, 'dark' => $dark );
		}
		if ( ! empty( $btns[1] ) ) {
			$kids[] = array( 'n' => 'btn', 'text' => $btns[1]['text'], 'url' => $btns[1]['url'], 'variant' => ( 'outline' === $ctx['t']['button_style'] ) ? 'solid' : 'outline', 'dark' => $dark );
		}

		return $kids ? array( 'n' => 'box', 'dir' => 'row', 'gap' => 16, 'wrap' => true, 'justify' => $just, 'ch' => $kids ) : null;
	}

	/**
	 * A card on the current background.
	 *
	 * @param array  $ctx  Context.
	 * @param string $bg   Section background.
	 * @param array  $kids Children.
	 * @param array  $o    Extra options.
	 * @return array
	 */
	private static function card( array $ctx, $bg, array $kids, array $o = array() ) {
		$cards = ( 'cards' === $ctx['t']['section_style'] );
		$base  = array(
			'n'   => 'box',
			'dir' => 'column',
			'gap' => 14,
			'ch'  => $kids,
		);
		if ( $cards ) {
			$base['bg']     = ( 'bg' === $bg ) ? 'surface' : 'bg';
			$base['pad']    = array( 28, 28, 28, 28 );
			$base['radius'] = (int) $ctx['t']['radius'];
			$base['border'] = 'border';
		}

		return array_merge( $base, $o );
	}

	/**
	 * Hero.
	 *
	 * @param array $ctx Context.
	 * @param array $c   Content.
	 * @return array
	 */
	private static function ir_hero( array $ctx, array $c ) {
		$bg                  = isset( $c['bg'] ) ? $c['bg'] : 'surface';
		list( $h, $b )       = self::inks( $bg );
		$split               = ! empty( $c['image'] );
		$align               = $split ? 'start' : 'center';
		$level               = isset( $c['heading_level'] ) ? (int) $c['heading_level'] : 1;
		$kids                = array();
		if ( ! empty( $c['eyebrow'] ) ) {
			$kids[] = array( 'n' => 'h', 'text' => $c['eyebrow'], 'lvl' => 6, 'size' => 'eyebrow', 'align' => $align, 'color' => 'primary' === $bg ? 'on_primary' : 'primary' );
		}
		$kids[] = array( 'n' => 'h', 'text' => $c['headline'], 'lvl' => $level, 'size' => 'h1', 'align' => $align, 'color' => $h );
		if ( ! empty( $c['text'] ) ) {
			$kids[] = array( 'n' => 'p', 'html' => $c['text'], 'size' => 'lead', 'align' => $align, 'color' => $b );
		}
		$btns = self::buttons( $ctx, array( isset( $c['button'] ) ? $c['button'] : null, isset( $c['secondary_button'] ) ? $c['secondary_button'] : null ), $bg, $split ? 'start' : 'center' );
		if ( $btns ) {
			$kids[] = $btns;
		}

		if ( $split ) {
			$left  = array( 'n' => 'box', 'dir' => 'column', 'gap' => 20, 'w' => 52, 'justify' => 'center', 'ch' => $kids );
			$right = array( 'n' => 'box', 'dir' => 'column', 'w' => 48, 'justify' => 'center', 'ch' => array( array( 'n' => 'img', 'img' => $c['image'], 'radius' => (int) $ctx['t']['radius'] ) ) );
			$inner = array( array( 'n' => 'box', 'dir' => 'row', 'gap' => (int) $ctx['t']['gap'] * 2, 'align' => 'center', 'stack' => 'tablet', 'ch' => array( $left, $right ) ) );

			return self::section( $ctx, $bg, $inner );
		}

		return self::section( $ctx, $bg, array( array( 'n' => 'box', 'dir' => 'column', 'gap' => 20, 'align' => 'center', 'max' => 820, 'self' => 'center', 'ch' => $kids ) ) );
	}

	/**
	 * Features grid.
	 *
	 * @param array $ctx Context.
	 * @param array $c   Content.
	 * @return array
	 */
	private static function ir_features( array $ctx, array $c ) {
		$bg    = isset( $c['bg'] ) ? $c['bg'] : 'bg';
		$cols  = isset( $c['columns'] ) ? $c['columns'] : 3;
		$cells = array();
		foreach ( $c['items'] as $item ) {
			$box = array(
				'n'     => 'iconbox',
				'icon'  => isset( $item['icon'] ) ? $item['icon'] : null,
				'title' => $item['title'],
				'html'  => isset( $item['text'] ) ? $item['text'] : '',
				'bg'    => $bg,
				'align' => 'left',
			);
			if ( is_array( $box['icon'] ) && isset( $box['icon']['value'] ) && self::addon( $ctx, 'xtra-feature-box' ) ) {
				// The add-on's Feature Box is a card by itself, so it is styled as the card instead of being wrapped in one.
				$box['carded']  = 'cards' === $ctx['t']['section_style'];
				$box['card_bg'] = ( 'bg' === $bg ) ? 'surface' : 'bg';
				$cells[]        = $box;
				continue;
			}
			$cells[] = self::card( $ctx, $bg, array( $box ) );
		}
		$out = array();
		if ( $head = self::head( $ctx, $c, $bg ) ) {
			$out[] = $head;
		}
		$out[] = array( 'n' => 'grid', 'cols' => $cols, 'gap' => (int) $ctx['t']['gap'], 'ch' => $cells );

		return self::section( $ctx, $bg, $out );
	}

	/**
	 * Cards with images.
	 *
	 * @param array $ctx Context.
	 * @param array $c   Content.
	 * @return array
	 */
	private static function ir_cards( array $ctx, array $c ) {
		$bg            = isset( $c['bg'] ) ? $c['bg'] : 'bg';
		list( $h, $b ) = self::inks( $bg );
		$cols          = isset( $c['columns'] ) ? $c['columns'] : 3;
		$cells         = array();
		foreach ( $c['items'] as $item ) {
			$kids = array();
			if ( ! empty( $item['image'] ) ) {
				$kids[] = array( 'n' => 'img', 'img' => $item['image'], 'radius' => max( 0, (int) $ctx['t']['radius'] - 4 ), 'ratio' => '16/10' );
			}
			$kids[] = array( 'n' => 'h', 'text' => $item['title'], 'lvl' => 3, 'size' => 'h3', 'align' => 'left', 'color' => $h );
			if ( ! empty( $item['text'] ) ) {
				$kids[] = array( 'n' => 'p', 'html' => $item['text'], 'size' => 'md', 'align' => 'left', 'color' => $b );
			}
			if ( ! empty( $item['link'] ) ) {
				$kids[] = array( 'n' => 'btn', 'text' => $item['link']['text'], 'url' => $item['link']['url'], 'variant' => 'outline', 'dark' => 'primary' === $bg );
			}
			$cells[] = self::card( $ctx, $bg, $kids );
		}
		$out = array();
		if ( $head = self::head( $ctx, $c, $bg ) ) {
			$out[] = $head;
		}
		$out[] = array( 'n' => 'grid', 'cols' => $cols, 'gap' => (int) $ctx['t']['gap'], 'ch' => $cells );

		return self::section( $ctx, $bg, $out );
	}

	/**
	 * Text + image.
	 *
	 * @param array $ctx Context.
	 * @param array $c   Content.
	 * @return array
	 */
	private static function ir_split( array $ctx, array $c ) {
		$bg            = isset( $c['bg'] ) ? $c['bg'] : 'bg';
		list( $h, $b ) = self::inks( $bg );
		$kids          = array();
		if ( ! empty( $c['eyebrow'] ) ) {
			$kids[] = array( 'n' => 'h', 'text' => $c['eyebrow'], 'lvl' => 6, 'size' => 'eyebrow', 'align' => 'left', 'color' => 'primary' === $bg ? 'on_primary' : 'primary' );
		}
		$kids[] = array( 'n' => 'h', 'text' => $c['title'], 'lvl' => 2, 'size' => 'h2', 'align' => 'left', 'color' => $h );
		if ( ! empty( $c['text'] ) ) {
			$kids[] = array( 'n' => 'p', 'html' => $c['text'], 'size' => 'md', 'align' => 'left', 'color' => $b );
		}
		if ( ! empty( $c['bullets'] ) ) {
			$rows = array();
			foreach ( $c['bullets'] as $line ) {
				$rows[] = array( 'text' => $line, 'icon' => self::check_icon() );
			}
			$kids[] = array( 'n' => 'iconlist', 'items' => $rows, 'bg' => $bg, 'align' => 'left' );
		}
		if ( ! empty( $c['button'] ) ) {
			$kids[] = self::buttons( $ctx, array( $c['button'] ), $bg );
		}
		$text  = array( 'n' => 'box', 'dir' => 'column', 'gap' => 16, 'w' => 50, 'justify' => 'center', 'ch' => $kids );
		$image = array( 'n' => 'box', 'dir' => 'column', 'w' => 50, 'justify' => 'center', 'ch' => array( array( 'n' => 'img', 'img' => $c['image'], 'radius' => (int) $ctx['t']['radius'] ) ) );
		$pair  = ( isset( $c['image_side'] ) && 'left' === $c['image_side'] ) ? array( $image, $text ) : array( $text, $image );

		return self::section( $ctx, $bg, array( array( 'n' => 'box', 'dir' => 'row', 'gap' => (int) $ctx['t']['gap'] * 2, 'align' => 'center', 'stack' => 'tablet', 'ch' => $pair ) ) );
	}

	/**
	 * Steps.
	 *
	 * @param array $ctx Context.
	 * @param array $c   Content.
	 * @return array
	 */
	private static function ir_steps( array $ctx, array $c ) {
		$bg            = isset( $c['bg'] ) ? $c['bg'] : 'surface';
		list( $h, $b ) = self::inks( $bg );
		$cells         = array();
		foreach ( $c['items'] as $i => $item ) {
			$kids = array( array( 'n' => 'badge', 'text' => (string) ( $i + 1 ), 'dark' => 'primary' === $bg ), array( 'n' => 'h', 'text' => $item['title'], 'lvl' => 3, 'size' => 'h3', 'align' => 'left', 'color' => $h ) );
			if ( ! empty( $item['text'] ) ) {
				$kids[] = array( 'n' => 'p', 'html' => $item['text'], 'size' => 'md', 'align' => 'left', 'color' => $b );
			}
			$cells[] = array( 'n' => 'box', 'dir' => 'column', 'gap' => 14, 'ch' => $kids );
		}
		$out = array();
		if ( $head = self::head( $ctx, $c, $bg ) ) {
			$out[] = $head;
		}
		$out[] = array( 'n' => 'grid', 'cols' => min( 4, count( $cells ) ), 'gap' => (int) $ctx['t']['gap'], 'ch' => $cells );

		return self::section( $ctx, $bg, $out );
	}

	/**
	 * Stats.
	 *
	 * @param array $ctx Context.
	 * @param array $c   Content.
	 * @return array
	 */
	private static function ir_stats( array $ctx, array $c ) {
		$bg            = isset( $c['bg'] ) ? $c['bg'] : 'primary';
		list( $h, $b ) = self::inks( $bg );
		$cells         = array();
		foreach ( $c['items'] as $item ) {
			$cells[] = array( 'n' => 'counter', 'value' => $item['value'], 'label' => isset( $item['label'] ) ? $item['label'] : '', 'bg' => $bg );
		}
		$out = array();
		if ( $head = self::head( $ctx, array( 'title' => isset( $c['title'] ) ? $c['title'] : '' ), $bg ) ) {
			$out[] = $head;
		}
		$out[] = array( 'n' => 'grid', 'cols' => count( $cells ), 'gap' => (int) $ctx['t']['gap'], 'ch' => $cells, 'tablet_cols' => 2 );

		return self::section( $ctx, $bg, $out );
	}

	/**
	 * Testimonials.
	 *
	 * @param array $ctx Context.
	 * @param array $c   Content.
	 * @return array
	 */
	private static function ir_testimonials( array $ctx, array $c ) {
		$bg            = isset( $c['bg'] ) ? $c['bg'] : 'surface';
		list( $h, $b, $m ) = self::inks( $bg );
		$cells         = array();
		foreach ( $c['items'] as $item ) {
			$cells[] = self::card(
				$ctx,
				$bg,
				array(
					array(
						'n'     => 'testimonial',
						'quote' => $item['quote'],
						'name'  => isset( $item['name'] ) ? $item['name'] : '',
						'role'  => isset( $item['role'] ) ? $item['role'] : '',
						'image' => isset( $item['image'] ) ? $item['image'] : null,
						'bg'    => $bg,
					),
				),
				array( 'gap' => 12 )
			);
		}
		$out = array();
		if ( $head = self::head( $ctx, $c, $bg ) ) {
			$out[] = $head;
		}
		$out[] = array( 'n' => 'grid', 'cols' => count( $cells ), 'gap' => (int) $ctx['t']['gap'], 'ch' => $cells );

		return self::section( $ctx, $bg, $out );
	}

	/**
	 * Pricing.
	 *
	 * @param array $ctx Context.
	 * @param array $c   Content.
	 * @return array
	 */
	private static function ir_pricing( array &$ctx, array $c ) {
		$bg                = isset( $c['bg'] ) ? $c['bg'] : 'bg';
		list( $h, $b, $m ) = self::inks( $bg );
		$cells             = array();

		// The add-on's Pricing Table is a whole card with no field for a description and always shows a button,
		// so it is used only when every plan fits that shape; otherwise content would be lost or an empty button shown.
		if ( 'bg' !== $bg && 'surface' !== $bg ) {
			$why = 'primary background';
		} else {
			$why = '';
			foreach ( $c['plans'] as $plan ) {
				if ( ! empty( $plan['description'] ) ) {
					$why = 'a plan has a description (the add-on card has no field for it)';
				} elseif ( empty( $plan['button'] ) ) {
					$why = 'a plan has no button (the add-on card always shows one)';
				}
			}
		}
		if ( self::addon( $ctx, 'xtra-pricing-table' ) && '' === $why ) {
			foreach ( $c['plans'] as $plan ) {
				$cells[] = array( 'n' => 'addon_price', 'plan' => $plan, 'bg' => $bg );
			}
			$out = array();
			if ( $head = self::head( $ctx, $c, $bg ) ) {
				$out[] = $head;
			}
			$out[] = array( 'n' => 'grid', 'cols' => count( $cells ), 'gap' => (int) $ctx['t']['gap'], 'ch' => $cells, 'tablet_cols' => min( 2, count( $cells ) ) );

			return self::section( $ctx, $bg, $out );
		}
		if ( 'talindo' === $ctx['addon'] && 'classic' === $ctx['flavor'] && ! empty( $ctx['have_add']['xtra-pricing-table'] ) && '' !== $why ) {
			/* translators: %s: reason */
			$ctx['notes'][] = sprintf( __( 'Pricing was built with Elementor\'s own elements: %s.', 'digitalindo-mcp-claude' ), $why );
		}
		foreach ( $c['plans'] as $plan ) {
			$kids = array( array( 'n' => 'h', 'text' => $plan['name'], 'lvl' => 3, 'size' => 'h3', 'align' => 'left', 'color' => $h ) );
			if ( ! empty( $plan['price'] ) ) {
				$kids[] = array( 'n' => 'h', 'text' => $plan['price'], 'lvl' => 4, 'size' => 'price', 'align' => 'left', 'color' => 'primary' === $bg ? 'on_primary' : 'primary' );
			}
			if ( ! empty( $plan['period'] ) ) {
				$kids[] = array( 'n' => 'p', 'html' => esc_html( $plan['period'] ), 'size' => 'sm', 'align' => 'left', 'color' => $m );
			}
			if ( ! empty( $plan['description'] ) ) {
				$kids[] = array( 'n' => 'p', 'html' => $plan['description'], 'size' => 'md', 'align' => 'left', 'color' => $b );
			}
			if ( ! empty( $plan['features'] ) ) {
				$rows = array();
				foreach ( $plan['features'] as $line ) {
					$rows[] = array( 'text' => $line, 'icon' => self::check_icon() );
				}
				$kids[] = array( 'n' => 'iconlist', 'items' => $rows, 'bg' => $bg, 'align' => 'left' );
			}
			if ( ! empty( $plan['button'] ) ) {
				$hl     = ! empty( $plan['highlight'] );
				$kids[] = array( 'n' => 'btn', 'text' => $plan['button']['text'], 'url' => $plan['button']['url'], 'variant' => $hl ? 'solid' : 'outline', 'dark' => 'primary' === $bg, 'full' => true );
			}
			$extra = ! empty( $plan['highlight'] ) ? array( 'border' => 'primary', 'border_w' => 2, 'shadow' => true ) : array();
			$card  = self::card( $ctx, $bg, $kids, array_merge( array( 'gap' => 12, 'bg' => ( 'bg' === $bg ) ? 'bg' : 'bg', 'pad' => array( 32, 28, 32, 28 ), 'radius' => (int) $ctx['t']['radius'], 'border' => 'border' ), $extra ) );
			$cells[] = $card;
		}
		$out = array();
		if ( $head = self::head( $ctx, $c, $bg ) ) {
			$out[] = $head;
		}
		$out[] = array( 'n' => 'grid', 'cols' => count( $cells ), 'gap' => (int) $ctx['t']['gap'], 'ch' => $cells, 'tablet_cols' => min( 2, count( $cells ) ) );

		return self::section( $ctx, $bg, $out );
	}

	/**
	 * FAQ.
	 *
	 * @param array $ctx Context.
	 * @param array $c   Content.
	 * @return array
	 */
	private static function ir_faq( array $ctx, array $c ) {
		$bg    = isset( $c['bg'] ) ? $c['bg'] : 'bg';
		$items = array();
		foreach ( $c['items'] as $item ) {
			$items[] = array( 'q' => $item['question'], 'a' => $item['answer'] );
		}
		$out = array();
		if ( $head = self::head( $ctx, $c, $bg ) ) {
			$out[] = $head;
		}
		$out[] = array( 'n' => 'faq', 'items' => $items, 'bg' => $bg, 'max' => 820 );

		return self::section( $ctx, $bg, $out );
	}

	/**
	 * Team.
	 *
	 * @param array $ctx Context.
	 * @param array $c   Content.
	 * @return array
	 */
	private static function ir_team( array $ctx, array $c ) {
		$bg            = isset( $c['bg'] ) ? $c['bg'] : 'bg';
		list( $h, $b ) = self::inks( $bg );
		$cols          = isset( $c['columns'] ) ? $c['columns'] : ( count( $c['items'] ) >= 4 ? 4 : 3 );
		$cells         = array();
		foreach ( $c['items'] as $item ) {
			$kids = array();
			if ( ! empty( $item['image'] ) ) {
				$kids[] = array( 'n' => 'img', 'img' => $item['image'], 'radius' => max( 0, (int) $ctx['t']['radius'] - 4 ), 'ratio' => '1/1' );
			}
			$kids[] = array( 'n' => 'h', 'text' => $item['name'], 'lvl' => 3, 'size' => 'h4', 'align' => 'left', 'color' => $h );
			if ( ! empty( $item['role'] ) ) {
				$kids[] = array( 'n' => 'p', 'html' => esc_html( $item['role'] ), 'size' => 'sm', 'align' => 'left', 'color' => 'primary' === $bg ? 'on_primary' : 'primary' );
			}
			if ( ! empty( $item['text'] ) ) {
				$kids[] = array( 'n' => 'p', 'html' => $item['text'], 'size' => 'md', 'align' => 'left', 'color' => $b );
			}
			if ( ! empty( $item['link'] ) ) {
				$kids[] = array( 'n' => 'btn', 'text' => $item['link']['text'], 'url' => $item['link']['url'], 'variant' => 'outline', 'dark' => 'primary' === $bg );
			}
			$cells[] = self::card( $ctx, $bg, $kids, array( 'gap' => 10 ) );
		}
		$out = array();
		if ( $head = self::head( $ctx, $c, $bg ) ) {
			$out[] = $head;
		}
		$out[] = array( 'n' => 'grid', 'cols' => $cols, 'gap' => (int) $ctx['t']['gap'], 'ch' => $cells );

		return self::section( $ctx, $bg, $out );
	}

	/**
	 * Logo strip.
	 *
	 * @param array $ctx Context.
	 * @param array $c   Content.
	 * @return array
	 */
	private static function ir_logos( array $ctx, array $c ) {
		$bg   = isset( $c['bg'] ) ? $c['bg'] : 'bg';
		$kids = array();
		if ( ! empty( $c['title'] ) ) {
			$kids[] = array( 'n' => 'h', 'text' => $c['title'], 'lvl' => 6, 'size' => 'eyebrow', 'align' => 'center', 'color' => 'primary' === $bg ? 'on_primary' : 'muted' );
		}
		$logos = array();
		foreach ( $c['items'] as $item ) {
			$img = $item['image'];
			if ( '' === $img['alt'] && ! empty( $item['name'] ) ) {
				$img['alt'] = $item['name'];
			}
			$logos[] = array( 'n' => 'img', 'img' => $img, 'wpx' => 150 );
		}
		$kids[] = array( 'n' => 'box', 'dir' => 'row', 'gap' => 40, 'wrap' => true, 'justify' => 'center', 'align' => 'center', 'ch' => $logos );

		return self::section( $ctx, $bg, $kids, array( 'pad_scale' => 0.55, 'gap' => 28 ) );
	}

	/**
	 * Contact.
	 *
	 * @param array $ctx Context.
	 * @param array $c   Content.
	 * @return array
	 */
	private static function ir_contact( array $ctx, array $c ) {
		$bg    = isset( $c['bg'] ) ? $c['bg'] : 'bg';
		$side  = ! empty( $c['form_shortcode'] ) || ! empty( $c['map'] );
		$rows  = array();
		foreach ( $c['items'] as $item ) {
			$text = isset( $item['url'] ) && '' !== $item['url'] ? '<a href="' . esc_url( $item['url'] ) . '" style="color:inherit;text-decoration:underline">' . wp_strip_all_tags( $item['text'] ) . '</a>' : $item['text'];
			$rows[] = array(
				'n'      => 'iconbox',
				'icon'   => isset( $item['icon'] ) ? $item['icon'] : null,
				'title'  => ! empty( $item['label'] ) ? $item['label'] : '',
				'html'   => $text,
				'bg'     => $bg,
				'align'  => 'left',
				'inline' => true,
			);
		}
		$left = array();
		if ( $head = self::head( $ctx, $c, $bg, 'left', true ) ) {
			$left[] = $head;
		}
		if ( ! $side ) {
			$out = array();
			if ( $head = self::head( $ctx, $c, $bg ) ) {
				$out[] = $head;
			}
			$cells = array();
			foreach ( $rows as $r ) {
				$cells[] = self::card( $ctx, $bg, array( $r ) );
			}
			$out[] = array( 'n' => 'grid', 'cols' => min( 3, count( $cells ) ), 'gap' => (int) $ctx['t']['gap'], 'ch' => $cells );

			return self::section( $ctx, $bg, $out );
		}
		$left[] = array( 'n' => 'box', 'dir' => 'column', 'gap' => 20, 'ch' => $rows );
		$right  = array();
		if ( ! empty( $c['form_shortcode'] ) ) {
			$right[] = self::card( $ctx, $bg, array( array( 'n' => 'shortcode', 'code' => $c['form_shortcode'] ) ), array( 'gap' => 0 ) );
		}
		if ( ! empty( $c['map'] ) ) {
			$right[] = array( 'n' => 'map', 'address' => $c['map'], 'radius' => (int) $ctx['t']['radius'], 'height' => ! empty( $c['form_shortcode'] ) ? 260 : 380 );
		}
		$cols = array(
			array( 'n' => 'box', 'dir' => 'column', 'gap' => 24, 'w' => 45, 'justify' => 'center', 'ch' => $left ),
			array( 'n' => 'box', 'dir' => 'column', 'gap' => 20, 'w' => 55, 'justify' => 'center', 'ch' => $right ),
		);

		return self::section( $ctx, $bg, array( array( 'n' => 'box', 'dir' => 'row', 'gap' => (int) $ctx['t']['gap'] * 2, 'align' => 'start', 'stack' => 'tablet', 'ch' => $cols ) ) );
	}

	/**
	 * Call to action.
	 *
	 * @param array $ctx Context.
	 * @param array $c   Content.
	 * @return array
	 */
	private static function ir_cta( array $ctx, array $c ) {
		$bg            = isset( $c['bg'] ) ? $c['bg'] : 'primary';
		list( $h, $b ) = self::inks( $bg );
		$kids          = array( array( 'n' => 'h', 'text' => $c['title'], 'lvl' => 2, 'size' => 'h2', 'align' => 'center', 'color' => $h ) );
		if ( ! empty( $c['text'] ) ) {
			$kids[] = array( 'n' => 'p', 'html' => $c['text'], 'size' => 'lead', 'align' => 'center', 'color' => $b );
		}
		$btns = self::buttons( $ctx, array( $c['button'], isset( $c['secondary_button'] ) ? $c['secondary_button'] : null ), $bg, 'center' );
		if ( $btns ) {
			$kids[] = $btns;
		}

		return self::section( $ctx, $bg, array( array( 'n' => 'box', 'dir' => 'column', 'gap' => 18, 'align' => 'center', 'max' => 760, 'self' => 'center', 'ch' => $kids ) ) );
	}

	// ------------------------------------------------------------------
	// Rich nodes (icon box, icon list, counter, testimonial)
	// ------------------------------------------------------------------

	/**
	 * The tick used for lists.
	 *
	 * @return array
	 */
	private static function check_icon() {
		static $c = null;
		if ( null === $c ) {
			$r = DMCP_Icons::resolve( 'check-circle' );
			$c = is_wp_error( $r ) ? array( 'char' => '✓' ) : $r;
		}

		return $c;
	}

	/**
	 * Neutral node for an icon (badge for a legacy character).
	 *
	 * @param array|null $icon  Resolved icon, or array( char ).
	 * @param bool       $dark  On a primary-colour background.
	 * @param array      $ctx   Context.
	 * @param string     $align left|center.
	 * @return array|null
	 */
	private static function icon_node( $icon, $dark, array $ctx, $align = 'left' ) {
		if ( ! is_array( $icon ) ) {
			return null;
		}
		if ( isset( $icon['char'] ) ) {
			return array( 'n' => 'badge', 'text' => $icon['char'], 'dark' => $dark );
		}

		return array( 'n' => 'icon', 'icon' => $icon, 'dark' => $dark, 'style' => $ctx['t']['icon_style'], 'align' => $align );
	}

	/**
	 * Split "250+", "Rp 5jt", "1.500" or "98%" into counter parts, or null when it is not a plain whole number.
	 *
	 * @param string $value Text.
	 * @return array|null array( prefix, number, suffix, sep )
	 */
	private static function parse_number( $value ) {
		if ( ! preg_match( '/^\s*([^\d]*?)\s*(\d{1,3}(?:[.,\x{00a0} ]\d{3})+|\d+)(.*)$/su', (string) $value, $m ) ) {
			return null;
		}
		list( , $prefix, $num, $suffix ) = $m;
		if ( preg_match( '/^([.,\/:\-]\d|\d)/', $suffix ) || strlen( $prefix ) > 8 || strlen( $suffix ) > 12 ) {
			return null; // Decimals ("4.8") or long text: leave as text.
		}
		$digits = preg_replace( '/\D/', '', $num );
		if ( strlen( $digits ) > 12 ) {
			return null;
		}
		$grouped = (bool) preg_match( '/^\d{1,3}([.,\x{00a0} ])\d{3}/u', $num, $s );
		$char    = '';
		if ( $grouped ) {
			$char = ( '.' === $s[1] ) ? '.' : ( ',' === $s[1] ? '' : ' ' );
		}

		return array( 'prefix' => trim( $prefix ), 'number' => (int) $digits, 'suffix' => $suffix, 'grouped' => $grouped, 'char' => $char );
	}

	/**
	 * The plain layout of a rich node, used when Elementor's own widget is not
	 * wanted or not available (atomic, or a site without that widget).
	 *
	 * @param array $n   Rich node.
	 * @param array $ctx Context.
	 * @return array Neutral node.
	 */
	private static function expand( array $n, array $ctx ) {
		list( $h, $b, $m, $dark ) = self::inks( isset( $n['bg'] ) ? $n['bg'] : 'bg' );

		switch ( $n['n'] ) {
			case 'iconbox':
				$align = isset( $n['align'] ) ? $n['align'] : 'left';
				$kids  = array();
				$icon  = self::icon_node( isset( $n['icon'] ) ? $n['icon'] : null, $dark, $ctx, $align );
				if ( $icon && empty( $n['inline'] ) ) {
					$kids[] = $icon;
				}
				if ( ! empty( $n['inline'] ) ) {
					$txt = array();
					if ( '' !== $n['title'] ) {
						$txt[] = array( 'n' => 'h', 'text' => $n['title'], 'lvl' => 4, 'size' => 'h4', 'align' => 'left', 'color' => $h );
					}
					if ( '' !== $n['html'] ) {
						$txt[] = array( 'n' => 'p', 'html' => $n['html'], 'size' => 'md', 'align' => 'left', 'color' => $b );
					}

					return array( 'n' => 'box', 'dir' => 'row', 'gap' => 16, 'align' => 'start', 'ch' => array_filter( array( $icon, array( 'n' => 'box', 'dir' => 'column', 'gap' => 4, 'ch' => $txt ) ) ) );
				}
				$kids[] = array( 'n' => 'h', 'text' => $n['title'], 'lvl' => 3, 'size' => 'h3', 'align' => $align, 'color' => $h );
				if ( '' !== $n['html'] ) {
					$kids[] = array( 'n' => 'p', 'html' => $n['html'], 'size' => 'md', 'align' => $align, 'color' => $b );
				}

				return array( 'n' => 'box', 'dir' => 'column', 'gap' => 14, 'align' => 'center' === $align ? 'center' : 'start', 'ch' => $kids );

			case 'iconlist':
				$rows = array();
				foreach ( $n['items'] as $item ) {
					$lead = null;
					if ( isset( $item['icon']['char'] ) ) {
						$lead = array( 'n' => 'p', 'html' => esc_html( $item['icon']['char'] ), 'size' => 'md', 'align' => 'left', 'color' => $dark ? 'on_primary' : 'primary' );
					} elseif ( ! empty( $item['icon'] ) ) {
						$lead = array( 'n' => 'icon', 'icon' => $item['icon'], 'dark' => $dark, 'style' => 'plain', 'size' => 20, 'align' => 'left' );
					}
					$row    = array( 'n' => 'box', 'dir' => 'row', 'gap' => 10, 'align' => 'start', 'ch' => array_filter( array( $lead, array( 'n' => 'p', 'html' => esc_html( $item['text'] ), 'size' => 'md', 'align' => 'left', 'color' => $h ) ) ) );
					$rows[] = $row;
				}

				return array( 'n' => 'box', 'dir' => 'column', 'gap' => 10, 'ch' => $rows );

			case 'counter':
				$kids = array( array( 'n' => 'h', 'text' => $n['value'], 'lvl' => 3, 'size' => 'stat', 'align' => 'center', 'color' => $dark ? 'on_primary' : 'primary' ) );
				if ( '' !== $n['label'] ) {
					$kids[] = array( 'n' => 'p', 'html' => esc_html( $n['label'] ), 'size' => 'md', 'align' => 'center', 'color' => $b );
				}

				return array( 'n' => 'box', 'dir' => 'column', 'gap' => 6, 'align' => 'center', 'ch' => $kids );

			case 'testimonial':
				$kids = array( array( 'n' => 'p', 'html' => $n['quote'], 'size' => 'lead', 'align' => 'left', 'color' => $h ) );
				$who  = array();
				if ( ! empty( $n['image'] ) ) {
					$who[] = array( 'n' => 'img', 'img' => $n['image'], 'avatar' => 52 );
				}
				$txt = array();
				if ( '' !== $n['name'] ) {
					$txt[] = array( 'n' => 'h', 'text' => $n['name'], 'lvl' => 4, 'size' => 'h4', 'align' => 'left', 'color' => $h );
				}
				if ( '' !== $n['role'] ) {
					$txt[] = array( 'n' => 'p', 'html' => esc_html( $n['role'] ), 'size' => 'sm', 'align' => 'left', 'color' => $m );
				}
				if ( $txt ) {
					$who[] = array( 'n' => 'box', 'dir' => 'column', 'gap' => 2, 'ch' => $txt );
				}
				if ( $who ) {
					$kids[] = array( 'n' => 'box', 'dir' => 'row', 'gap' => 14, 'align' => 'center', 'ch' => $who );
				}

				return array( 'n' => 'box', 'dir' => 'column', 'gap' => 16, 'ch' => $kids );
		}

		return array( 'n' => 'box', 'dir' => 'column', 'ch' => array() );
	}

	// ------------------------------------------------------------------
	// Shared style tables
	// ------------------------------------------------------------------

	/**
	 * Type scale: size key => array( desktop, tablet, mobile, weight, line-height, uppercase, letter-spacing em ).
	 *
	 * @param array $ctx Context.
	 * @return array
	 */
	private static function scale( array $ctx ) {
		$k = (float) $ctx['t']['heading_scale'];
		$s = function ( $d, $t, $m ) use ( $k ) {
			return array( (int) round( $d * $k ), (int) round( $t * $k ), (int) round( $m * $k ) );
		};

		return array(
			'h1'      => array_merge( $s( 56, 44, 34 ), array( 700, 1.1, false, 0 ) ),
			'h2'      => array_merge( $s( 40, 34, 28 ), array( 700, 1.2, false, 0 ) ),
			'h3'      => array_merge( $s( 24, 22, 20 ), array( 600, 1.3, false, 0 ) ),
			'h4'      => array( 18, 18, 17, 600, 1.35, false, 0 ),
			'stat'    => array_merge( $s( 52, 44, 36 ), array( 700, 1.1, false, 0 ) ),
			'price'   => array_merge( $s( 36, 34, 30 ), array( 700, 1.1, false, 0 ) ),
			'eyebrow' => array( 13, 13, 12, 600, 1.4, true, 0.08 ),
			'lead'    => array( 19, 18, 17, 400, 1.6, false, 0 ),
			'md'      => array( 16, 16, 16, 400, 1.7, false, 0 ),
			'sm'      => array( 14, 14, 14, 400, 1.6, false, 0 ),
		);
	}

	/**
	 * Resolve a colour role, noting roles that are only computed.
	 *
	 * @param array  $ctx  Context (by reference for the note).
	 * @param string $role Role.
	 * @return array array( hex, id|null )
	 */
	private static function color( array &$ctx, $role ) {
		$p = $ctx['pal'][ $role ];
		if ( 'computed' === $p['source'] ) {
			$ctx['computed'][ $role ] = true;
		}

		return array( $p['hex'], $p['id'] );
	}

	// ------------------------------------------------------------------
	// Atomic emitter
	// ------------------------------------------------------------------

	/**
	 * CSS value for a colour role (a Global Color variable with the hex as fallback).
	 *
	 * @param array  $ctx  Context.
	 * @param string $role Role.
	 * @return string
	 */
	private static function acolor( array &$ctx, $role ) {
		list( $hex, $id ) = self::color( $ctx, $role );

		return $id ? sprintf( 'var(--e-global-color-%s, %s)', $id, $hex ) : $hex;
	}

	/**
	 * CSS font-family declaration for heading/body, or ''.
	 *
	 * @param array  $ctx  Context.
	 * @param string $kind heading|body.
	 * @return string
	 */
	private static function afont( array $ctx, $kind ) {
		$f = $ctx['fonts'][ $kind ];
		if ( ! $f['id'] ) {
			return '';
		}

		// No fallback value: Elementor's font control rejects "var(x, fallback)".
		return sprintf( 'font-family:var(--e-global-typography-%s-font-family); ', $f['id'] );
	}

	/**
	 * Emit one neutral node as an atomic structure node.
	 *
	 * @param array $n   Node.
	 * @param array $ctx Context (by reference).
	 * @return array
	 */
	private static function emit_atomic( array $n, array &$ctx ) {
		$t = $ctx['t'];

		switch ( $n['n'] ) {
			case 'box':
			case 'grid':
				$css = 'display:' . ( 'grid' === $n['n'] ? 'grid' : 'flex' ) . '; ';
				if ( 'grid' === $n['n'] ) {
					$cols  = max( 1, (int) $n['cols'] );
					$tab   = isset( $n['tablet_cols'] ) ? (int) $n['tablet_cols'] : min( 2, $cols );
					$css  .= sprintf( 'grid-template-columns:repeat(%d,minmax(0,1fr)); gap:%dpx; align-items:stretch; ', $cols, $n['gap'] );
					$media = sprintf( '@media(--tablet){grid-template-columns:repeat(%d,minmax(0,1fr))} @media(--mobile){grid-template-columns:1fr} ', $tab );
				} else {
					$dir   = isset( $n['dir'] ) ? $n['dir'] : 'column';
					$css  .= 'flex-direction:' . $dir . '; ';
					$css  .= isset( $n['gap'] ) ? 'gap:' . (int) $n['gap'] . 'px; ' : '';
					$css  .= ! empty( $n['wrap'] ) ? 'flex-wrap:wrap; ' : '';
					$map   = array( 'start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end', 'stretch' => 'stretch', 'between' => 'space-between' );
					$css  .= isset( $n['align'] ) ? 'align-items:' . $map[ $n['align'] ] . '; ' : '';
					$css  .= isset( $n['justify'] ) ? 'justify-content:' . $map[ $n['justify'] ] . '; ' : '';
					$media = '';
					if ( 'row' === $dir && ! empty( $n['stack'] ) ) {
						$bp    = ( 'tablet' === $n['stack'] ) ? '--tablet' : '--mobile';
						$media = '@media(' . $bp . '){flex-direction:column; align-items:stretch} ';
					}
				}
				if ( isset( $n['w'] ) ) {
					$css  .= 'width:' . (int) $n['w'] . '%; ';
					$media .= '@media(--tablet){width:100%} ';
				}
				if ( ! empty( $n['full'] ) ) {
					$css .= 'width:100%; ';
				}
				if ( isset( $n['max'] ) ) {
					$css .= 'width:100%; max-width:' . (int) $n['max'] . 'px; margin-left:auto; margin-right:auto; ';
				}
				if ( isset( $n['self'] ) && ! isset( $n['max'] ) ) {
					$css .= 'align-self:' . ( 'center' === $n['self'] ? 'center' : 'flex-start' ) . '; ';
				}
				if ( isset( $n['pad'] ) ) {
					$p     = $n['pad'];
					$css  .= sprintf( 'padding:%dpx %dpx %dpx %dpx; ', $p[0], $p[1], $p[2], $p[3] );
					$media .= sprintf( '@media(--tablet){padding:%dpx %dpx %dpx %dpx} @media(--mobile){padding:%dpx 20px %dpx 20px} ', (int) round( $p[0] * 0.75 ), $p[1], (int) round( $p[2] * 0.75 ), $p[3], (int) round( $p[0] * 0.55 ), (int) round( $p[2] * 0.55 ) );
				}
				if ( isset( $n['bg'] ) ) {
					$css .= 'background-color:' . self::acolor( $ctx, $n['bg'] ) . '; ';
				}
				if ( isset( $n['border'] ) ) {
					$css .= sprintf( 'border:%dpx solid %s; ', isset( $n['border_w'] ) ? $n['border_w'] : 1, self::acolor( $ctx, $n['border'] ) );
				}
				if ( isset( $n['radius'] ) ) {
					$css .= 'border-radius:' . (int) $n['radius'] . 'px; ';
				}
				if ( ! empty( $n['shadow'] ) ) {
					$css .= 'box-shadow:0 12px 32px rgba(15,23,42,.12); ';
				}
				$kids = array();
				foreach ( $n['ch'] as $child ) {
					if ( $child ) {
						$kids[] = self::emit_atomic( $child, $ctx );
					}
				}

				$node = array( 'type' => 'e-flexbox', 'css' => trim( $css . $media ), 'children' => $kids );
				if ( ! empty( $n['full'] ) ) {
					$node['settings'] = array( 'tag' => 'section' );
				}

				return $node;

			case 'h':
				$sc  = self::scale( $ctx )[ $n['size'] ];
				$css = self::afont( $ctx, 'heading' ) . sprintf( 'font-size:%dpx; font-weight:%d; line-height:%s; margin:0; text-align:%s; color:%s; ', $sc[0], $sc[3], $sc[4], $n['align'], self::acolor( $ctx, $n['color'] ) );
				$css .= $sc[5] ? sprintf( 'text-transform:uppercase; letter-spacing:%sem; ', $sc[6] ) : '';
				$css .= sprintf( '@media(--tablet){font-size:%dpx} @media(--mobile){font-size:%dpx}', $sc[1], $sc[2] );

				return array( 'type' => 'widget', 'widget_type' => 'e-heading', 'settings' => array( 'title' => $n['text'], 'tag' => 'h' . min( 6, max( 1, (int) $n['lvl'] ) ) ), 'css' => $css );

			case 'p':
				$sc  = self::scale( $ctx )[ $n['size'] ];
				$css = self::afont( $ctx, 'body' ) . sprintf( 'font-size:%dpx; font-weight:%d; line-height:%s; margin:0; text-align:%s; color:%s; ', $sc[0], $sc[3], $sc[4], $n['align'], self::acolor( $ctx, $n['color'] ) );
				$css .= sprintf( '@media(--mobile){font-size:%dpx}', $sc[2] );

				return array( 'type' => 'widget', 'widget_type' => 'e-paragraph', 'settings' => array( 'paragraph' => $n['html'] ), 'css' => $css );

			case 'btn':
				$css = self::afont( $ctx, 'body' ) . sprintf( 'display:inline-flex; align-items:center; justify-content:center; padding:14px 28px; border-radius:%dpx; font-size:16px; font-weight:600; line-height:1.2; text-decoration:none; ', (int) $t['button_radius'] );
				$css .= ! empty( $n['full'] ) ? 'width:100%; ' : '';
				$css .= self::abutton( $ctx, $n['variant'], ! empty( $n['dark'] ) );
				$set  = array( 'text' => $n['text'] );
				if ( '' !== $n['url'] ) {
					$set['link'] = array( 'url' => $n['url'] );
				}

				return array( 'type' => 'widget', 'widget_type' => 'e-button', 'settings' => $set, 'css' => $css );

			case 'img':
				$css = 'width:100%; height:auto; display:block; object-fit:cover; ' . ( isset( $n['radius'] ) ? 'border-radius:' . (int) $n['radius'] . 'px; ' : '' ) . ( isset( $n['ratio'] ) ? 'aspect-ratio:' . $n['ratio'] . '; ' : '' );
				if ( isset( $n['avatar'] ) ) {
					$css = sprintf( 'width:%1$dpx; height:%1$dpx; border-radius:50%%; object-fit:cover; display:block; flex-shrink:0;', (int) $n['avatar'] );
				}
				if ( isset( $n['wpx'] ) ) {
					$css = sprintf( 'width:%dpx; max-width:100%%; height:auto; object-fit:contain; display:block; opacity:.85;', (int) $n['wpx'] );
				}
				// Elementor 4 takes either an attachment ID or a URL, never both.
				$img = $n['img']['id'] ? array( 'id' => $n['img']['id'] ) : array( 'url' => $n['img']['url'] );
				if ( '' !== $n['img']['alt'] ) {
					$img['alt'] = $n['img']['alt'];
				}

				return array( 'type' => 'widget', 'widget_type' => 'e-image', 'settings' => array( 'image' => $img ), 'css' => trim( $css ) );

			case 'iconbox':
			case 'iconlist':
			case 'counter':
			case 'testimonial':
				return self::emit_atomic( self::expand( $n, $ctx ), $ctx );

			case 'map':
				return array(
					'type'        => 'widget',
					'widget_type' => 'e-google-maps',
					'settings'    => array( 'location' => $n['address'], 'zoom' => 14 ),
					'css'         => sprintf( 'width:100%%; height:%dpx; border-radius:%dpx; overflow:hidden;', (int) $n['height'], (int) $n['radius'] ),
				);

			case 'icon':
				$plain = ( 'plain' === $n['style'] );
				$dark  = ! empty( $n['dark'] );
				$px    = isset( $n['size'] ) ? (int) $n['size'] : ( $plain ? 36 : 26 );
				$col   = $plain ? ( $dark ? 'on_primary' : 'primary' ) : ( $dark ? 'primary' : 'on_primary' );
				$svg   = array(
					'type'        => 'widget',
					'widget_type' => 'e-svg',
					'settings'    => array( 'svg' => array( 'value' => $n['icon']['value'], 'library' => $n['icon']['library'] ) ),
					'css'         => sprintf( 'width:%1$dpx; height:%1$dpx; color:%2$s; flex-shrink:0;', $px, self::acolor( $ctx, $col ) ),
				);
				if ( $plain ) {
					return $svg;
				}
				$d = (int) round( $px * 2.1 );

				return array(
					'type'     => 'e-flexbox',
					'css'      => sprintf( 'display:flex; align-items:center; justify-content:center; width:%1$dpx; height:%1$dpx; border-radius:50%%; flex-shrink:0; background-color:%2$s;', $d, self::acolor( $ctx, $dark ? 'on_primary' : 'primary' ) ),
					'children' => array( $svg ),
				);

			case 'badge':
				$bgc  = ! empty( $n['dark'] ) ? 'on_primary' : 'primary';
				$fgc  = ! empty( $n['dark'] ) ? 'primary' : 'on_primary';
				$box  = sprintf( 'display:flex; align-items:center; justify-content:center; width:48px; height:48px; border-radius:50%%; background-color:%s; ', self::acolor( $ctx, $bgc ) );
				$text = self::afont( $ctx, 'heading' ) . sprintf( 'font-size:20px; font-weight:700; line-height:1; margin:0; color:%s;', self::acolor( $ctx, $fgc ) );

				return array( 'type' => 'e-flexbox', 'css' => trim( $box ), 'children' => array( array( 'type' => 'widget', 'widget_type' => 'e-heading', 'settings' => array( 'title' => $n['text'], 'tag' => 'span' ), 'css' => $text ) ) );

			case 'faq':
				$kids = array();
				foreach ( $n['items'] as $item ) {
					list( $h, $b ) = self::inks( $n['bg'] );
					$kids[]        = self::emit_atomic(
						array(
							'n'      => 'box',
							'dir'    => 'column',
							'gap'    => 8,
							'pad'    => array( 0, 0, 20, 0 ),
							'border' => null,
							'ch'     => array(
								array( 'n' => 'h', 'text' => $item['q'], 'lvl' => 3, 'size' => 'h3', 'align' => 'left', 'color' => $h ),
								array( 'n' => 'p', 'html' => $item['a'], 'size' => 'md', 'align' => 'left', 'color' => $b ),
							),
						),
						$ctx
					);
				}

				return array( 'type' => 'e-flexbox', 'css' => sprintf( 'display:flex; flex-direction:column; gap:20px; width:100%%; max-width:%dpx; margin-left:auto; margin-right:auto;', (int) $n['max'] ), 'children' => $kids );
		}

		return array( 'type' => 'e-flexbox', 'css' => '', 'children' => array() );
	}

	/**
	 * Button colours as CSS.
	 *
	 * @param array  $ctx     Context.
	 * @param string $variant solid|outline.
	 * @param bool   $dark    On a dark (primary) background.
	 * @return string
	 */
	private static function abutton( array &$ctx, $variant, $dark ) {
		if ( 'solid' === $variant ) {
			$bg = $dark ? 'bg' : 'primary';
			$fg = $dark ? 'primary' : 'on_primary';

			return sprintf( 'background-color:%1$s; color:%2$s; border:2px solid %1$s; &:hover{opacity:.9}', self::acolor( $ctx, $bg ), self::acolor( $ctx, $fg ) );
		}
		$c = $dark ? 'on_primary' : 'primary';

		return sprintf( 'background-color:transparent; color:%1$s; border:2px solid %1$s; &:hover{opacity:.8}', self::acolor( $ctx, $c ) );
	}

	// ------------------------------------------------------------------
	// Classic (Flexbox container) emitter
	// ------------------------------------------------------------------

	/**
	 * Settings + globals entry for a colour role.
	 *
	 * @param array  $ctx      Context.
	 * @param string $role     Role.
	 * @param string $key      Setting key.
	 * @param array  $settings Settings (by reference).
	 * @param array  $globals  Globals (by reference).
	 */
	private static function ccolor( array &$ctx, $role, $key, array &$settings, array &$globals ) {
		list( $hex, $id ) = self::color( $ctx, $role );
		$settings[ $key ] = $hex;
		if ( $id ) {
			$globals[ $key ] = 'globals/colors?id=' . $id;
		}
	}

	/**
	 * Elementor dimensions value.
	 *
	 * @param int $t Top.
	 * @param int $r Right.
	 * @param int $b Bottom.
	 * @param int $l Left.
	 * @return array
	 */
	private static function dim( $t, $r, $b, $l ) {
		return array( 'unit' => 'px', 'top' => (string) $t, 'right' => (string) $r, 'bottom' => (string) $b, 'left' => (string) $l, 'isLinked' => ( $t === $r && $r === $b && $b === $l ) );
	}

	/**
	 * Elementor size value.
	 *
	 * @param float  $n    Size.
	 * @param string $unit Unit.
	 * @return array
	 */
	private static function sz( $n, $unit = 'px' ) {
		return array( 'unit' => $unit, 'size' => $n, 'sizes' => array() );
	}

	/**
	 * Typography settings for a text size key.
	 *
	 * @param array  $ctx  Context.
	 * @param string $size Size key.
	 * @return array
	 */
	private static function ctype( array $ctx, $size, $kind, $prefix = 'typography' ) {
		$sc = self::scale( $ctx )[ $size ];
		$o  = array(
			$prefix . '_typography'       => 'custom',
			$prefix . '_font_size'        => self::sz( $sc[0] ),
			$prefix . '_font_size_tablet' => self::sz( $sc[1] ),
			$prefix . '_font_size_mobile' => self::sz( $sc[2] ),
			$prefix . '_font_weight'      => (string) $sc[3],
			$prefix . '_line_height'      => self::sz( $sc[4], 'em' ),
		);
		if ( ! empty( $ctx['fonts'][ $kind ]['family'] ) ) {
			// A Global Font cannot be bound without also taking its size and weight, so only the family is matched.
			$o[ $prefix . '_font_family' ] = $ctx['fonts'][ $kind ]['family'];
		}
		if ( $sc[5] ) {
			$o[ $prefix . '_text_transform' ] = 'uppercase';
			$o[ $prefix . '_letter_spacing' ]  = self::sz( $sc[6] * 16, 'px' );
		}

		return $o;
	}

	/**
	 * Emit one neutral node as a classic structure node.
	 *
	 * @param array $n   Node.
	 * @param array $ctx Context (by reference).
	 * @return array
	 */
	private static function emit_classic( array $n, array &$ctx ) {
		$t = $ctx['t'];

		switch ( $n['n'] ) {
			case 'box':
			case 'grid':
				$s = array();
				$g = array();
				if ( ! empty( $n['full'] ) && 1 === count( $n['ch'] ) && isset( $n['ch'][0]['max'] ) ) {
					// One boxed top-level container does what the full-width band + inner column do.
					$inner = $n['ch'][0];
					$band  = array( 'full' => true, 'pad' => $n['pad'], 'top_boxed' => $inner['max'] );
					if ( isset( $n['bg'] ) ) {
						$band['bg'] = $n['bg'];
					}
					$n = array_merge( $inner, $band );
					unset( $n['max'] );
				}
				if ( 'grid' === $n['n'] ) {
					$cols = max( 1, (int) $n['cols'] );
					$tab  = isset( $n['tablet_cols'] ) ? (int) $n['tablet_cols'] : min( 2, $cols );
					$s    = array(
						'container_type'            => 'grid',
						'grid_columns_grid'         => array( 'unit' => 'fr', 'size' => $cols, 'sizes' => array() ),
						'grid_columns_grid_tablet'  => array( 'unit' => 'fr', 'size' => $tab, 'sizes' => array() ),
						'grid_columns_grid_mobile'  => array( 'unit' => 'fr', 'size' => 1, 'sizes' => array() ),
						'grid_rows_grid'            => array( 'unit' => 'fr', 'size' => 1, 'sizes' => array() ),
						'content_width'             => 'full',
						'flex_gap'                  => array( 'unit' => 'px', 'size' => (int) $n['gap'], 'column' => (string) (int) $n['gap'], 'row' => (string) (int) $n['gap'] ),
					);
				} else {
					$dir = isset( $n['dir'] ) ? $n['dir'] : 'column';
					$map = array( 'start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end', 'stretch' => 'stretch', 'between' => 'space-between' );
					$s   = array( 'flex_direction' => $dir, 'content_width' => 'full' );
					if ( isset( $n['gap'] ) ) {
						$s['flex_gap'] = array( 'unit' => 'px', 'size' => (int) $n['gap'], 'column' => (string) (int) $n['gap'], 'row' => (string) (int) $n['gap'] );
					}
					if ( ! empty( $n['wrap'] ) ) {
						$s['flex_wrap'] = 'wrap';
					}
					if ( isset( $n['align'] ) ) {
						$s['flex_align_items'] = $map[ $n['align'] ];
					}
					if ( isset( $n['justify'] ) ) {
						$s['flex_justify_content'] = $map[ $n['justify'] ];
					}
					if ( 'row' === $dir && ! empty( $n['stack'] ) ) {
						if ( 'tablet' === $n['stack'] ) {
							$s['flex_direction_tablet'] = 'column';
						}
						$s['flex_direction_mobile'] = 'column';
						$s['flex_align_items_tablet'] = 'stretch';
					}
				}
				if ( isset( $n['w'] ) ) {
					$s['width']        = array( 'unit' => '%', 'size' => (int) $n['w'] );
					$s['width_tablet'] = array( 'unit' => '%', 'size' => 100 );
					$s['width_mobile'] = array( 'unit' => '%', 'size' => 100 );
				}
				if ( isset( $n['top_boxed'] ) ) {
					$s['content_width'] = 'boxed';
					$s['boxed_width']   = array( 'unit' => 'px', 'size' => (int) $n['top_boxed'], 'sizes' => array() );
					$s['html_tag']      = 'section';
				} elseif ( isset( $n['max'] ) ) {
					// A narrower column inside the section: fixed width on desktop, full width on smaller screens.
					$s['width']        = array( 'unit' => 'px', 'size' => (int) $n['max'] );
					$s['width_tablet'] = array( 'unit' => '%', 'size' => 100 );
					$s['width_mobile'] = array( 'unit' => '%', 'size' => 100 );
					$s['_flex_align_self'] = 'center';
				}
				if ( isset( $n['self'] ) && ! isset( $n['max'] ) && ! isset( $n['top_boxed'] ) ) {
					$s['_flex_align_self'] = 'center' === $n['self'] ? 'center' : 'flex-start';
				}
				if ( isset( $n['pad'] ) ) {
					$p                 = $n['pad'];
					$s['padding']        = self::dim( $p[0], $p[1], $p[2], $p[3] );
					$s['padding_tablet'] = self::dim( (int) round( $p[0] * 0.75 ), $p[1], (int) round( $p[2] * 0.75 ), $p[3] );
					$s['padding_mobile'] = self::dim( (int) round( $p[0] * 0.55 ), 20, (int) round( $p[2] * 0.55 ), 20 );
				}
				if ( isset( $n['bg'] ) ) {
					$s['background_background'] = 'classic';
					self::ccolor( $ctx, $n['bg'], 'background_color', $s, $g );
				}
				if ( isset( $n['border'] ) ) {
					$w                   = isset( $n['border_w'] ) ? (int) $n['border_w'] : 1;
					$s['border_border']  = 'solid';
					$s['border_width']   = self::dim( $w, $w, $w, $w );
					self::ccolor( $ctx, $n['border'], 'border_color', $s, $g );
				}
				if ( isset( $n['radius'] ) ) {
					$r                  = (int) $n['radius'];
					$s['border_radius'] = self::dim( $r, $r, $r, $r );
				}
				if ( ! empty( $n['shadow'] ) ) {
					$s['box_shadow_box_shadow_type'] = 'yes';
					$s['box_shadow_box_shadow']      = array( 'horizontal' => 0, 'vertical' => 12, 'blur' => 32, 'spread' => 0, 'color' => 'rgba(15,23,42,0.12)' );
				}
				$kids = array();
				foreach ( $n['ch'] as $child ) {
					if ( $child ) {
						$kids[] = self::emit_classic( $child, $ctx );
					}
				}
				$node = array( 'type' => 'container', 'settings' => $s, 'children' => $kids );
				if ( $g ) {
					$node['globals'] = $g;
				}

				return $node;

			case 'h':
				$s = array_merge( array( 'title' => $n['text'], 'header_size' => 'h' . min( 6, max( 1, (int) $n['lvl'] ) ), 'align' => $n['align'] ), self::ctype( $ctx, $n['size'], 'heading' ) );
				$g = array();
				self::ccolor( $ctx, $n['color'], 'title_color', $s, $g );
				$node = array( 'type' => 'widget', 'widget_type' => 'heading', 'settings' => $s );
				if ( $g ) {
					$node['globals'] = $g;
				}

				return $node;

			case 'p':
				$s = array_merge( array( 'editor' => '<p>' . $n['html'] . '</p>', 'align' => $n['align'] ), self::ctype( $ctx, $n['size'], 'body' ) );
				$g = array();
				self::ccolor( $ctx, $n['color'], 'text_color', $s, $g );
				$node = array( 'type' => 'widget', 'widget_type' => 'text-editor', 'settings' => $s );
				if ( $g ) {
					$node['globals'] = $g;
				}

				return $node;

			case 'btn':
				$s = array( 'text' => $n['text'], 'size' => 'md', 'align' => ! empty( $n['full'] ) ? 'justify' : 'left', 'typography_typography' => 'custom', 'typography_font_weight' => '600', 'typography_font_size' => self::sz( 16 ), 'text_padding' => self::dim( 14, 28, 14, 28 ), 'border_radius' => self::dim( (int) $t['button_radius'], (int) $t['button_radius'], (int) $t['button_radius'], (int) $t['button_radius'] ), 'border_border' => 'solid', 'border_width' => self::dim( 2, 2, 2, 2 ) );
				if ( ! empty( $ctx['fonts']['body']['family'] ) ) {
					$s['typography_font_family'] = $ctx['fonts']['body']['family'];
				}
				if ( '' !== $n['url'] ) {
					$s['link'] = array( 'url' => $n['url'], 'is_external' => '', 'nofollow' => '', 'custom_attributes' => '' );
				}
				$g    = array();
				$dark = ! empty( $n['dark'] );
				if ( 'solid' === $n['variant'] ) {
					$bg = $dark ? 'bg' : 'primary';
					$fg = $dark ? 'primary' : 'on_primary';
					self::ccolor( $ctx, $bg, 'background_color', $s, $g );
					self::ccolor( $ctx, $bg, 'border_color', $s, $g );
					self::ccolor( $ctx, $fg, 'button_text_color', $s, $g );
				} else {
					$c = $dark ? 'on_primary' : 'primary';
					$s['background_color'] = 'rgba(255,255,255,0)';
					self::ccolor( $ctx, $c, 'border_color', $s, $g );
					self::ccolor( $ctx, $c, 'button_text_color', $s, $g );
				}
				$node = array( 'type' => 'widget', 'widget_type' => 'button', 'settings' => $s );
				if ( $g ) {
					$node['globals'] = $g;
				}

				return $node;

			case 'img':
				$img = array( 'url' => $n['img']['url'], 'id' => $n['img']['id'] ? $n['img']['id'] : '', 'alt' => $n['img']['alt'] );
				$s   = array( 'image' => $img, 'image_size' => 'full', 'width' => array( 'unit' => '%', 'size' => 100 ) );
				if ( isset( $n['wpx'] ) ) {
					$s['width']        = array( 'unit' => 'px', 'size' => (int) $n['wpx'] );
					$s['width_mobile'] = array( 'unit' => '%', 'size' => 40 );
					$s['opacity']      = array( 'unit' => 'px', 'size' => 0.85 );
				}
				if ( isset( $n['avatar'] ) ) {
					$s['width']               = array( 'unit' => 'px', 'size' => (int) $n['avatar'] );
					$s['height']              = array( 'unit' => 'px', 'size' => (int) $n['avatar'] );
					$s['object-fit']          = 'cover';
					$s['image_border_radius'] = array( 'unit' => '%', 'top' => '50', 'right' => '50', 'bottom' => '50', 'left' => '50', 'isLinked' => true );
				}
				if ( isset( $n['radius'] ) ) {
					$r                      = (int) $n['radius'];
					$s['image_border_radius'] = self::dim( $r, $r, $r, $r );
				}
				if ( isset( $n['ratio'] ) ) {
					$s['_css_classes'] = 'dmcp-ratio';
				}

				return array( 'type' => 'widget', 'widget_type' => 'image', 'settings' => $s );

			case 'shortcode':
				$ctx['used']['shortcode'] = true;

				return array( 'type' => 'widget', 'widget_type' => 'shortcode', 'settings' => array( 'shortcode' => $n['code'] ) );

			case 'map':
				$ctx['used']['google_maps'] = true;
				$map = array( 'type' => 'widget', 'widget_type' => 'google_maps', 'settings' => array( 'address' => $n['address'], 'zoom' => array( 'unit' => 'px', 'size' => 14 ), 'height' => array( 'unit' => 'px', 'size' => (int) $n['height'] ) ) );
				$r   = (int) $n['radius'];

				return array(
					'type'     => 'container',
					'settings' => array( 'flex_direction' => 'column', 'content_width' => 'full', 'overflow' => 'hidden', 'border_radius' => self::dim( $r, $r, $r, $r ) ),
					'children' => array( $map ),
				);

			case 'icon':
				$plain = ( 'plain' === $n['style'] );
				$dark  = ! empty( $n['dark'] );
				$px    = isset( $n['size'] ) ? (int) $n['size'] : ( $plain ? 36 : 26 );
				$s     = array(
					'selected_icon' => array( 'value' => $n['icon']['value'], 'library' => $n['icon']['library'] ),
					'view'          => $plain ? 'default' : 'stacked',
					'shape'         => 'circle',
					'size'          => self::sz( $px ),
					'align'         => ( isset( $n['align'] ) && 'center' === $n['align'] ) ? 'center' : 'start',
				);
				$g     = array();
				self::ccolor( $ctx, $dark ? 'on_primary' : 'primary', 'primary_color', $s, $g );
				if ( ! $plain ) {
					self::ccolor( $ctx, $dark ? 'primary' : 'on_primary', 'secondary_color', $s, $g );
				}
				$node = array( 'type' => 'widget', 'widget_type' => 'icon', 'settings' => $s );
				if ( $g ) {
					$node['globals'] = $g;
				}

				return $node;

			case 'iconbox':
				if ( empty( $n['inline'] ) && is_array( $n['icon'] ) && isset( $n['icon']['value'] ) && self::addon( $ctx, 'xtra-feature-box' ) ) {
					list( $h, $b, , $dark ) = self::inks( $n['bg'] );
					$ctx['used']['xtra-feature-box'] = true;
					$plain = ( 'plain' === $t['icon_style'] );
					$fill  = $dark ? 'on_primary' : 'primary';
					$s     = array(
						'box_preset'  => $plain ? 'preset-1' : 'preset-3', // Framed: the coloured circle hugs the icon instead of spanning the card.
						'icon'        => array( 'value' => $n['icon']['value'], 'library' => $n['icon']['library'] ),
						'title'       => $n['title'],
						'description' => html_entity_decode( wp_strip_all_tags( (string) $n['html'] ), ENT_QUOTES, 'UTF-8' ),
						'text_align'  => 'center' === $n['align'] ? 'center' : 'left',
						'icon_width'  => self::sz( $plain ? 44 : 28 ), // Framed preset adds 14px padding on each side: 28 + 28 = a 56px circle.
						'icon_height' => self::sz( $plain ? 44 : 28 ),
						'icon_size'   => self::sz( $plain ? 36 : 26 ),
						'icon_box_radius' => self::dim( 999, 999, 999, 999 ),
						// No shadow of its own: the recipe's look is flat, with an optional border.
						'box_shadow_box_shadow_type' => 'yes',
						'box_shadow_box_shadow'      => array( 'horizontal' => 0, 'vertical' => 0, 'blur' => 0, 'spread' => 0, 'color' => 'rgba(0,0,0,0)' ),
						'box_bg_background'          => 'classic',
					);
					$g     = array();
					if ( ! empty( $n['carded'] ) ) {
						$rad                 = (int) $t['radius'];
						$s['box_padding']    = self::dim( 28, 28, 28, 28 );
						$s['box_border_radius'] = self::dim( $rad, $rad, $rad, $rad );
						$s['box_border_border'] = 'solid';
						$s['box_border_width']  = self::dim( 1, 1, 1, 1 );
						self::ccolor( $ctx, 'border', 'box_border_color', $s, $g );
						self::ccolor( $ctx, $n['card_bg'], 'box_bg_color', $s, $g );
					} else {
						$s['box_padding']       = self::dim( 0, 0, 0, 0 );
						$s['box_border_radius'] = self::dim( 0, 0, 0, 0 );
						$s['box_bg_color']      = 'rgba(0,0,0,0)';
					}
					if ( $plain ) {
						self::ccolor( $ctx, $fill, 'icon_color_tab', $s, $g );
						$s['icon_bg'] = '';
					} else {
						self::ccolor( $ctx, $fill, 'icon_bg', $s, $g );
						self::ccolor( $ctx, $dark ? 'primary' : 'on_primary', 'icon_color_tab', $s, $g );
					}
					self::ccolor( $ctx, $h, 'title_color', $s, $g );
					self::ccolor( $ctx, $b, 'desc_color', $s, $g );
					$s    = array_merge( $s, self::ctype( $ctx, 'h3', 'heading', 'title_typography' ), self::ctype( $ctx, 'md', 'body', 'desc_typography' ) );
					$node = array( 'type' => 'widget', 'widget_type' => 'xtra-feature-box', 'settings' => $s );
					if ( $g ) {
						$node['globals'] = $g;
					}

					return $node;
				}
				if ( is_array( $n['icon'] ) && isset( $n['icon']['value'] ) && self::native( $ctx, 'icon-box' ) ) {
					list( $h, $b, , $dark ) = self::inks( $n['bg'] );
					$ctx['used']['icon-box'] = true;
					$plain = ( 'plain' === $t['icon_style'] );
					$s     = array(
						'selected_icon'     => array( 'value' => $n['icon']['value'], 'library' => $n['icon']['library'] ),
						'title_text'        => $n['title'],
						'description_text'  => $n['html'],
						'title_size'        => 'h3',
						'position'          => ! empty( $n['inline'] ) ? 'inline-start' : 'block-start',
						'position_mobile'   => ! empty( $n['inline'] ) ? 'inline-start' : 'block-start',
						'text_align'        => 'center' === $n['align'] ? 'center' : 'start',
						'view'              => $plain ? 'default' : 'stacked',
						'shape'             => 'circle',
						'icon_size'         => self::sz( $plain ? 36 : 26 ),
						'icon_space'        => self::sz( 18 ),
						'title_bottom_space' => self::sz( 8 ),
					);
					$g     = array();
					self::ccolor( $ctx, $dark ? 'on_primary' : 'primary', 'primary_color', $s, $g );
					if ( ! $plain ) {
						self::ccolor( $ctx, $dark ? 'primary' : 'on_primary', 'secondary_color', $s, $g );
					}
					self::ccolor( $ctx, $h, 'title_color', $s, $g );
					self::ccolor( $ctx, $b, 'description_color', $s, $g );
					$s    = array_merge( $s, self::ctype( $ctx, 'h3', 'heading', 'title_typography' ), self::ctype( $ctx, 'md', 'body', 'description_typography' ) );
					$node = array( 'type' => 'widget', 'widget_type' => 'icon-box', 'settings' => $s );
					if ( $g ) {
						$node['globals'] = $g;
					}

					return $node;
				}

				return self::emit_classic( self::expand( $n, $ctx ), $ctx );

			case 'iconlist':
				$all = true;
				foreach ( $n['items'] as $item ) {
					$all = $all && isset( $item['icon']['value'] );
				}
				if ( $all && self::native( $ctx, 'icon-list' ) ) {
					list( $h, , , $dark ) = self::inks( $n['bg'] );
					$ctx['used']['icon-list'] = true;
					$rows = array();
					foreach ( $n['items'] as $i => $item ) {
						$rows[] = array( '_id' => substr( md5( 'li' . $i . $item['text'] ), 0, 7 ), 'text' => $item['text'], 'selected_icon' => array( 'value' => $item['icon']['value'], 'library' => $item['icon']['library'] ) );
					}
					$s = array(
						'icon_list'     => $rows,
						'view'          => 'traditional',
						'icon_align'    => ( isset( $n['align'] ) && 'center' === $n['align'] ) ? 'center' : 'start',
						'icon_size'     => self::sz( 18 ),
						'space_between' => self::sz( 12 ),
						'text_indent'   => self::sz( 10 ),
					);
					$g = array();
					self::ccolor( $ctx, $dark ? 'on_primary' : 'primary', 'icon_color', $s, $g );
					self::ccolor( $ctx, $h, 'text_color', $s, $g );
					$s    = array_merge( $s, self::ctype( $ctx, 'md', 'body', 'icon_typography' ) );
					$node = array( 'type' => 'widget', 'widget_type' => 'icon-list', 'settings' => $s );
					if ( $g ) {
						$node['globals'] = $g;
					}

					return $node;
				}

				return self::emit_classic( self::expand( $n, $ctx ), $ctx );

			case 'counter':
				$num = self::parse_number( $n['value'] );
				if ( $num && self::addon( $ctx, 'xtra-counter-up' ) ) {
					list( , $b, , $dark ) = self::inks( $n['bg'] );
					$ctx['used']['xtra-counter-up'] = true;
					$sep = array( '.' => 'dot', ' ' => 'space', ',' => 'comma' );
					$s   = array(
						'number'     => $num['number'],
						'prefix'     => $num['prefix'],
						'suffix'     => $num['suffix'],
						'separator'  => ( $num['grouped'] && isset( $sep[ $num['char'] ] ) ) ? $sep[ $num['char'] ] : 'none',
						'title'      => $n['label'],
						'text_align' => 'center',
					);
					$g = array();
					self::ccolor( $ctx, $dark ? 'on_primary' : 'primary', 'number_color', $s, $g );
					self::ccolor( $ctx, $dark ? 'on_primary' : 'primary', 'prefix_suffix_color', $s, $g );
					self::ccolor( $ctx, $b, 'title_color', $s, $g );
					$s    = array_merge( $s, self::ctype( $ctx, 'stat', 'heading', 'number_typography' ), self::ctype( $ctx, 'md', 'body', 'title_typography' ) );
					$node = array( 'type' => 'widget', 'widget_type' => 'xtra-counter-up', 'settings' => $s );
					if ( $g ) {
						$node['globals'] = $g;
					}

					return $node;
				}
				if ( $num && self::native( $ctx, 'counter' ) ) {
					list( , $b, , $dark ) = self::inks( $n['bg'] );
					$ctx['used']['counter'] = true;
					$s = array(
						'starting_number'         => 0,
						'ending_number'           => $num['number'],
						'prefix'                  => $num['prefix'],
						'suffix'                  => $num['suffix'],
						'duration'                => 1800,
						'thousand_separator'      => $num['grouped'] ? 'yes' : '',
						'thousand_separator_char' => $num['char'],
						'title'                   => $n['label'],
					);
					$g = array();
					self::ccolor( $ctx, $dark ? 'on_primary' : 'primary', 'number_color', $s, $g );
					self::ccolor( $ctx, $b, 'title_color', $s, $g );
					$s    = array_merge( $s, self::ctype( $ctx, 'stat', 'heading', 'typography_number' ), self::ctype( $ctx, 'md', 'body', 'typography_title' ) );
					$node = array( 'type' => 'widget', 'widget_type' => 'counter', 'settings' => $s );
					if ( $g ) {
						$node['globals'] = $g;
					}

					return $node;
				}

				return self::emit_classic( self::expand( $n, $ctx ), $ctx );

			case 'testimonial':
				if ( self::native( $ctx, 'testimonial' ) ) {
					list( $h, $b, $m ) = self::inks( $n['bg'] );
					$ctx['used']['testimonial'] = true;
					$img = ! empty( $n['image'] ) ? array( 'url' => $n['image']['url'], 'id' => $n['image']['id'] ? $n['image']['id'] : '' ) : array( 'url' => '', 'id' => '' );
					$s   = array(
						'testimonial_content'        => wp_strip_all_tags( $n['quote'] ),
						'testimonial_name'           => $n['name'],
						'testimonial_job'            => $n['role'],
						'testimonial_image'          => $img,
						'testimonial_image_position' => 'aside',
						'testimonial_alignment'      => 'left',
					);
					$g   = array();
					self::ccolor( $ctx, $h, 'content_content_color', $s, $g );
					self::ccolor( $ctx, $h, 'name_text_color', $s, $g );
					self::ccolor( $ctx, $m, 'job_text_color', $s, $g );
					$s    = array_merge( $s, self::ctype( $ctx, 'lead', 'body', 'content_typography' ), self::ctype( $ctx, 'h4', 'heading', 'name_typography' ), self::ctype( $ctx, 'sm', 'body', 'job_typography' ) );
					$node = array( 'type' => 'widget', 'widget_type' => 'testimonial', 'settings' => $s );
					if ( $g ) {
						$node['globals'] = $g;
					}

					return $node;
				}

				return self::emit_classic( self::expand( $n, $ctx ), $ctx );

			case 'badge':
				$bgc = ! empty( $n['dark'] ) ? 'on_primary' : 'primary';
				$fgc = ! empty( $n['dark'] ) ? 'primary' : 'on_primary';
				$s   = array(
					'flex_direction'       => 'column',
					'content_width'        => 'full',
					'width'                => array( 'unit' => 'px', 'size' => 48 ),
					'min_height'           => array( 'unit' => 'px', 'size' => 48, 'sizes' => array() ),
					'flex_justify_content' => 'center',
					'flex_align_items'     => 'center',
					'background_background' => 'classic',
					'border_radius'        => array( 'unit' => '%', 'top' => '50', 'right' => '50', 'bottom' => '50', 'left' => '50', 'isLinked' => true ),
				);
				$g   = array();
				self::ccolor( $ctx, $bgc, 'background_color', $s, $g );
				$hs = array( 'title' => $n['text'], 'header_size' => 'span', 'align' => 'center', 'typography_typography' => 'custom', 'typography_font_size' => self::sz( 20 ), 'typography_font_weight' => '700', 'typography_line_height' => self::sz( 1, 'em' ) );
				$hg = array();
				self::ccolor( $ctx, $fgc, 'title_color', $hs, $hg );
				$head = array( 'type' => 'widget', 'widget_type' => 'heading', 'settings' => $hs );
				if ( $hg ) {
					$head['globals'] = $hg;
				}
				$node = array( 'type' => 'container', 'settings' => $s, 'children' => array( $head ) );
				if ( $g ) {
					$node['globals'] = $g;
				}

				return $node;

			case 'addon_price':
				$plan = $n['plan'];
				list( $h, $b, $m ) = self::inks( 'bg' );
				$ctx['used']['xtra-pricing-table'] = true;
				$rows = array();
				foreach ( isset( $plan['features'] ) ? $plan['features'] : array() as $line ) {
					$rows[] = array( 'feature_text' => html_entity_decode( wp_strip_all_tags( (string) $line ), ENT_QUOTES, 'UTF-8' ), 'feature_included' => 'yes' );
				}
				$hl = ! empty( $plan['highlight'] );
				$s  = array(
					'plan_name'      => $plan['name'],
					'is_featured'    => $hl ? 'yes' : '',
					'badge_text'     => '',
					'billing_group'  => '',
					'currency'       => '',
					'price_monthly'  => isset( $plan['price'] ) ? $plan['price'] : '',
					'price_yearly'   => isset( $plan['price'] ) ? $plan['price'] : '',
					'period_monthly' => isset( $plan['period'] ) ? $plan['period'] : '',
					'period_yearly'  => isset( $plan['period'] ) ? $plan['period'] : '',
					'features'       => $rows,
					'btn_text'       => $plan['button']['text'],
					'btn_url'        => array( 'url' => $plan['button']['url'], 'is_external' => '', 'nofollow' => '', 'custom_attributes' => '' ),
					'card_radius'    => self::dim( (int) $t['radius'], (int) $t['radius'], (int) $t['radius'], (int) $t['radius'] ),
				);
				$g  = array();
				self::ccolor( $ctx, 'primary', 'accent_color', $s, $g );
				self::ccolor( $ctx, $h, 'plan_color', $s, $g );
				self::ccolor( $ctx, 'primary', 'price_color', $s, $g );
				self::ccolor( $ctx, 'primary', 'currency_color', $s, $g );
				self::ccolor( $ctx, $m, 'period_color', $s, $g );
				self::ccolor( $ctx, $b, 'feature_color', $s, $g );
				self::ccolor( $ctx, 'primary', 'feature_icon_inc_color', $s, $g );
				self::ccolor( $ctx, 'on_primary', 'badge_text_color', $s, $g );
				self::ccolor( $ctx, 'on_primary', 'btn_text_color', $s, $g );
				$s['card_bg_background'] = 'classic';
				self::ccolor( $ctx, 'bg', 'card_bg_color', $s, $g );
				$s    = array_merge( $s, self::ctype( $ctx, 'h3', 'heading', 'plan_typography' ), self::ctype( $ctx, 'price', 'heading', 'price_typography' ) );
				$node = array( 'type' => 'widget', 'widget_type' => 'xtra-pricing-table', 'settings' => $s );
				if ( $g ) {
					$node['globals'] = $g;
				}

				return $node;

			case 'faq':
				/**
				 * Whether the FAQ recipe may use Elementor's Accordion widget (it is being
				 * phased out in Elementor 4). When not available the answers are laid out
				 * as heading + text blocks instead.
				 *
				 * @param bool $use Default: the widget exists on this site.
				 */
				$use_accordion = (bool) apply_filters( 'dmcp_recipes_use_accordion', ! is_wp_error( DMCP_Elementor_Helper::get_widget_schema( 'accordion' ) ) );
				if ( $use_accordion ) {
					$ctx['used']['accordion'] = true;
				}
				if ( ! $use_accordion ) {
					list( $h, $b ) = self::inks( $n['bg'] );
					$rows          = array();
					foreach ( $n['items'] as $item ) {
						$rows[] = array(
							'n'   => 'box',
							'dir' => 'column',
							'gap' => 8,
							'ch'  => array(
								array( 'n' => 'h', 'text' => $item['q'], 'lvl' => 3, 'size' => 'h3', 'align' => 'left', 'color' => $h ),
								array( 'n' => 'p', 'html' => $item['a'], 'size' => 'md', 'align' => 'left', 'color' => $b ),
							),
						);
					}

					return self::emit_classic( array( 'n' => 'box', 'dir' => 'column', 'gap' => 24, 'max' => (int) $n['max'], 'ch' => $rows ), $ctx );
				}
				if ( self::addon( $ctx, 'xtra-stack-accordion' ) ) {
					list( $h, $b, , $dark ) = self::inks( $n['bg'] );
					$ctx['used']['xtra-stack-accordion'] = true;
					unset( $ctx['used']['accordion'] );
					$rows = array();
					foreach ( $n['items'] as $i => $item ) {
						$rows[] = array( '_id' => substr( md5( 'xfaq' . $i . $item['q'] ), 0, 7 ), 'item_title' => $item['q'], 'item_content' => $item['a'], 'item_open' => '' );
					}
					$acc = array( 'items' => $rows, 'faq_schema' => 'yes', 'allow_multiple' => '' );
					$ag  = array();
					self::ccolor( $ctx, $h, 'header_text_color', $acc, $ag );
					self::ccolor( $ctx, $dark ? 'on_primary' : 'primary', 'active_color', $acc, $ag );
					self::ccolor( $ctx, $b, 'content_color', $acc, $ag );
					$wnode = array( 'type' => 'widget', 'widget_type' => 'xtra-stack-accordion', 'settings' => $acc );
					if ( $ag ) {
						$wnode['globals'] = $ag;
					}

					return array(
						'type'     => 'container',
						'settings' => array( 'flex_direction' => 'column', 'content_width' => 'full', 'width' => array( 'unit' => 'px', 'size' => (int) $n['max'] ), 'width_tablet' => array( 'unit' => '%', 'size' => 100 ), 'width_mobile' => array( 'unit' => '%', 'size' => 100 ), '_flex_align_self' => 'center' ),
						'children' => array( $wnode ),
					);
				}
				$tabs = array();
				foreach ( $n['items'] as $i => $item ) {
					$tabs[] = array( '_id' => substr( md5( 'faq' . $i . $item['q'] ), 0, 7 ), 'tab_title' => $item['q'], 'tab_content' => $item['a'] );
				}

				list( $h, $b, $m, $dark ) = self::inks( $n['bg'] );
				$acc                      = array( 'tabs' => $tabs, 'faq_schema' => 'yes', 'title_html_tag' => 'h3' );
				$ag                       = array();
				self::ccolor( $ctx, $h, 'title_color', $acc, $ag );
				self::ccolor( $ctx, $dark ? 'on_primary' : 'primary', 'tab_active_color', $acc, $ag );
				self::ccolor( $ctx, $h, 'icon_color', $acc, $ag );
				self::ccolor( $ctx, $dark ? 'on_primary' : 'primary', 'icon_active_color', $acc, $ag );
				self::ccolor( $ctx, $b, 'content_color', $acc, $ag );
				self::ccolor( $ctx, $dark ? 'on_primary' : 'border', 'border_color', $acc, $ag );
				if ( $ag ) {
					$acc['__globals__'] = $ag;
				}

				return array(
					'type'     => 'container',
					'settings' => array( 'flex_direction' => 'column', 'content_width' => 'full', 'width' => array( 'unit' => 'px', 'size' => (int) $n['max'] ), 'width_tablet' => array( 'unit' => '%', 'size' => 100 ), 'width_mobile' => array( 'unit' => '%', 'size' => 100 ), '_flex_align_self' => 'center' ),
					'children' => array( array( 'type' => 'widget', 'widget_type' => 'accordion', 'settings' => $acc ) ),
				);
		}

		return array( 'type' => 'container', 'settings' => array(), 'children' => array() );
	}
}
