<?php
/**
 * Elementor 4 composite atomic elements (tabs, accordion, list, form, carousel) built from a plain description.
 *
 * These elements need a fixed internal structure (menu + content area, header + content, labelled inputs, ...)
 * that the Elementor editor normally creates. Here the structure is taken from the element's own
 * `default_children`, so it stays correct when Elementor changes it: the first default item is used as the
 * template, copied once per tab / item / field, and filled with the text and child elements the caller gave.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds composite atomic elements.
 */
class DMCP_Atomic_Composites {

	/**
	 * Composite types that can be created, with the node key that lists their parts.
	 *
	 * @var array
	 */
	const TYPES = array(
		'e-tabs'     => 'tabs',
		'e-accordion' => 'items',
		'e-list'     => 'items',
		'e-form'     => 'fields',
		'e-carousel' => 'slides',
	);

	const MAX_PARTS  = 20;
	const MAX_FIELDS = 30;

	/**
	 * Form input types offered for a field.
	 *
	 * @var string[]
	 */
	const INPUT_TYPES = array( 'text', 'email', 'tel', 'number', 'url', 'password' );

	/**
	 * Can this type be built here?
	 *
	 * @param string $name Atomic type name.
	 * @return bool
	 */
	public static function supports( $name ) {
		return isset( self::TYPES[ $name ] );
	}

	/**
	 * Plain-language description of how to give a composite its parts (shown with the widget schema).
	 *
	 * @param string $name Atomic type name.
	 * @return string
	 */
	public static function describe( $name ) {
		switch ( $name ) {
			case 'e-tabs':
				return 'Build it with a "tabs" list (1–' . self::MAX_PARTS . '): each tab is {"title":"Tab label","children":[ …nodes shown when the tab is open… ]}. Setting default-active-tab (a number, 0 = first) chooses the open tab. Use it as a build_page node {"type":"e-tabs","tabs":[…]} or with elementor_insert_container element_type e-tabs and tabs.';
			case 'e-accordion':
				return 'Build it with an "items" list (1–' . self::MAX_PARTS . '): each item is {"title":"Question or heading","children":[ …nodes shown when it is open… ]}. Settings include default_state (expanded|collapsed), max_expanded, show_icon and faq_schema (true adds FAQ structured data). Use it as a build_page node {"type":"e-accordion","items":[…]} or with elementor_insert_container element_type e-accordion and items.';
			case 'e-list':
				return 'Build it with an "items" list (1–' . self::MAX_PARTS . ') of texts (or {"text":"…"}). Setting show_markers turns bullets on or off; tag chooses ul or ol. Use it as a build_page node {"type":"e-list","items":["…","…"]}.';
			case 'e-form':
				return 'Build it with a "fields" list (1–' . self::MAX_FIELDS . '): each field is {"label":"Name","type":"text|email|tel|number|url|password|textarea|checkbox","placeholder":"…","required":true,"description":"what to enter (read by AI agents)"}. Also: "submit_text", "success_message", "error_message". What happens on submit is a setting (form-name, actions-after-submit, email, …): without one the form shows but does nothing useful, so ask the owner what should happen. Use it as a build_page node {"type":"e-form","fields":[…]} or with elementor_insert_container element_type e-form and fields.';
			case 'e-carousel':
				return 'Build it with a "slides" list (1–' . self::MAX_PARTS . '): each slide is {"children":[ …nodes… ]}. Settings include slides_per_view, loop, autoplay, autoplay_delay, show_arrows and pagination_type. Use it as a build_page node {"type":"e-carousel","slides":[…]}.';
		}

		return '';
	}

	/**
	 * Build a composite element with its parts.
	 *
	 * @param string $name     Atomic type name (a key of self::TYPES).
	 * @param array  $node     Node: settings, css, title, and the parts list (tabs / items / fields / slides).
	 * @param array  $warnings Warning accumulator.
	 * @param array  $errors   Error accumulator.
	 * @param string $path     Position label for messages.
	 * @return array|WP_Error Stored element.
	 */
	public static function build( $name, array $node, array &$warnings, array &$errors, $path = '1' ) {
		$element = DMCP_Atomic::make_element(
			$name,
			isset( $node['settings'] ) && is_array( $node['settings'] ) ? $node['settings'] : array(),
			isset( $node['css'] ) ? $node['css'] : null,
			isset( $node['title'] ) ? $node['title'] : null
		);
		if ( is_wp_error( $element ) ) {
			return $element;
		}
		foreach ( $element['warnings'] as $warning ) {
			$warnings[] = sprintf( '#%s %s: %s', $path, $name, $warning );
		}
		$el = $element['element'];

		$key   = self::TYPES[ $name ];
		$parts = isset( $node[ $key ] ) && is_array( $node[ $key ] ) ? array_values( $node[ $key ] ) : array();
		$max   = 'e-form' === $name ? self::MAX_FIELDS : self::MAX_PARTS;
		if ( ! $parts ) {
			return new WP_Error( 'dmcp_composite_parts', sprintf( /* translators: 1: list name, 2: type */ __( '"%2$s" needs a "%1$s" list with at least one entry.', 'digitalindo-mcp-claude' ), $key, $name ) );
		}
		if ( count( $parts ) > $max ) {
			return new WP_Error( 'dmcp_composite_parts', sprintf( /* translators: 1: maximum, 2: list name */ __( 'At most %1$d entries in "%2$s".', 'digitalindo-mcp-claude' ), $max, $key ) );
		}

		$defaults = self::defaults( $name );
		if ( ! $defaults ) {
			return new WP_Error( 'dmcp_composite_defaults', sprintf( /* translators: %s: type */ __( 'This Elementor version gives "%s" no default structure to build on.', 'digitalindo-mcp-claude' ), $name ) );
		}

		switch ( $name ) {
			case 'e-tabs':
				$children = self::tabs( $defaults, $parts, $warnings, $errors, $path );
				break;
			case 'e-accordion':
				$children = self::accordion( $defaults, $parts, $warnings, $errors, $path );
				break;
			case 'e-list':
				$children = self::list_items( $defaults, $parts );
				break;
			case 'e-carousel':
				$children = self::carousel( $defaults, $parts, $warnings, $errors, $path );
				break;
			default:
				$children = self::form( $defaults, $node, $parts, $warnings );
		}

		if ( is_wp_error( $children ) ) {
			return $children;
		}
		$el['elements'] = $children;

		return $el;
	}

	// ------------------------------------------------------------------
	// Templates
	// ------------------------------------------------------------------

	/**
	 * The element's default children as fresh stored elements.
	 *
	 * @param string $name Atomic type name.
	 * @return array[]
	 */
	private static function defaults( $name ) {
		$instance = DMCP_Atomic::get_type_instance( $name );
		if ( ! $instance || ! method_exists( $instance, 'get_config' ) ) {
			return array();
		}
		$config = $instance->get_config();

		return self::instantiate_list( isset( $config['default_children'] ) && is_array( $config['default_children'] ) ? $config['default_children'] : array() );
	}

	/**
	 * @param array $defs Default child definitions.
	 * @return array[]
	 */
	private static function instantiate_list( array $defs ) {
		$out = array();
		foreach ( $defs as $def ) {
			if ( is_array( $def ) ) {
				$out[] = self::instantiate( $def );
			}
		}

		return $out;
	}

	/**
	 * Turn a default child definition into a stored element, expanding its own defaults when it has none given.
	 *
	 * @param array $def Definition.
	 * @return array
	 */
	private static function instantiate( array $def ) {
		$type = ! empty( $def['widgetType'] ) ? $def['widgetType'] : ( isset( $def['elType'] ) ? $def['elType'] : '' );
		$el   = array(
			'id'              => DMCP_Elementor_Helper::generate_element_id(),
			'elType'          => isset( $def['elType'] ) ? $def['elType'] : 'widget',
			'settings'        => isset( $def['settings'] ) && is_array( $def['settings'] ) ? $def['settings'] : array(),
			'elements'        => array(),
			'editor_settings' => array(),
			'version'         => '0.0',
		);
		if ( ! empty( $def['widgetType'] ) ) {
			$el['widgetType'] = $def['widgetType'];
		}
		if ( isset( $def['editor_settings']['title'] ) ) {
			$el['editor_settings']['title'] = $def['editor_settings']['title'];
		}

		$children = isset( $def['elements'] ) && is_array( $def['elements'] ) ? $def['elements'] : array();
		if ( ! $children && '' !== $type ) {
			$instance = DMCP_Atomic::get_type_instance( $type );
			if ( $instance && method_exists( $instance, 'get_config' ) ) {
				$config   = $instance->get_config();
				$children = isset( $config['default_children'] ) && is_array( $config['default_children'] ) ? $config['default_children'] : array();
			}
		}
		$el['elements'] = self::instantiate_list( $children );

		return $el;
	}

	/**
	 * Copy an element with new IDs all the way down.
	 *
	 * @param array $el Element.
	 * @return array
	 */
	private static function copy( array $el ) {
		$el['id'] = DMCP_Elementor_Helper::generate_element_id();
		foreach ( $el['elements'] as $i => $child ) {
			$el['elements'][ $i ] = self::copy( $child );
		}

		return $el;
	}

	/**
	 * First element of a type, searching down.
	 *
	 * @param array  $el   Element or list.
	 * @param string $type Type name.
	 * @return array|null Reference-free copy.
	 */
	private static function &find( array &$el, $type ) {
		$null = null;
		$name = ! empty( $el['widgetType'] ) ? $el['widgetType'] : ( isset( $el['elType'] ) ? $el['elType'] : '' );
		if ( $name === $type ) {
			return $el;
		}
		foreach ( $el['elements'] as $i => &$child ) {
			$found = &self::find( $child, $type );
			if ( null !== $found ) {
				return $found;
			}
		}

		return $null;
	}

	/**
	 * Typed settings for one text value of a widget.
	 *
	 * @param string $widget Widget name.
	 * @param string $key    Setting key.
	 * @param string $text   Plain text.
	 * @return array|null Typed prop, or null.
	 */
	private static function text_prop( $widget, $key, $text ) {
		$resolved = DMCP_Atomic::resolve_settings( $widget, array( $key => $text ) );

		return is_wp_error( $resolved ) || ! isset( $resolved['settings'][ $key ] ) ? null : $resolved['settings'][ $key ];
	}

	/**
	 * Replace the text of the first paragraph inside an element.
	 *
	 * @param array  $el   Element (by reference).
	 * @param string $text Text.
	 */
	private static function set_text( array &$el, $text ) {
		$p = &self::find( $el, 'e-paragraph' );
		if ( null !== $p ) {
			$prop = self::text_prop( 'e-paragraph', 'paragraph', $text );
			if ( $prop ) {
				$p['settings']['paragraph'] = $prop;
			}
		}
	}

	/**
	 * Build nodes into elements.
	 *
	 * @param mixed  $nodes    List of structure nodes.
	 * @param array  $warnings Warnings.
	 * @param array  $errors   Errors.
	 * @param string $path     Path label.
	 * @return array[]
	 */
	private static function nodes( $nodes, array &$warnings, array &$errors, $path ) {
		$out = array();
		$n   = 0;
		foreach ( is_array( $nodes ) ? $nodes : array() as $child ) {
			++$n;
			if ( is_array( $child ) ) {
				$out[] = DMCP_Atomic::build_node( $child, $warnings, $errors, $path . '.' . $n, false );
			}
		}

		return $out;
	}

	/**
	 * Title text of one part.
	 *
	 * @param mixed  $part     Part definition.
	 * @param string $fallback Used when none was given.
	 * @return string
	 */
	private static function part_title( $part, $fallback ) {
		$title = is_array( $part ) && isset( $part['title'] ) && is_string( $part['title'] ) ? $part['title'] : ( is_string( $part ) ? $part : '' );
		$title = trim( wp_strip_all_tags( $title ) );

		return '' === $title ? $fallback : $title;
	}

	// ------------------------------------------------------------------
	// Per type
	// ------------------------------------------------------------------

	/**
	 * @param array  $defaults Default children.
	 * @param array  $tabs     Tabs.
	 * @param array  $warnings Warnings.
	 * @param array  $errors   Errors.
	 * @param string $path     Path.
	 * @return array[]|WP_Error
	 */
	private static function tabs( array $defaults, array $tabs, array &$warnings, array &$errors, $path ) {
		$menu    = null;
		$content = null;
		foreach ( $defaults as $d ) {
			if ( 'e-tabs-menu' === $d['elType'] ) {
				$menu = $d;
			} elseif ( 'e-tabs-content-area' === $d['elType'] ) {
				$content = $d;
			}
		}
		if ( ! $menu || ! $content || empty( $menu['elements'][0] ) || empty( $content['elements'][0] ) ) {
			return new WP_Error( 'dmcp_composite_defaults', __( 'This Elementor version builds tabs differently from what these tools expect. Update the plugin, or add the tabs in the editor.', 'digitalindo-mcp-claude' ) );
		}
		$tab_proto     = $menu['elements'][0];
		$content_proto = $content['elements'][0];
		$menu['elements']    = array();
		$content['elements'] = array();

		foreach ( $tabs as $i => $tab ) {
			$number = $i + 1;
			$title  = self::part_title( $tab, 'Tab ' . $number );

			$t = self::copy( $tab_proto );
			self::set_text( $t, $title );
			$t['editor_settings']['title'] = $title;
			$menu['elements'][] = $t;

			$c = self::copy( $content_proto );
			$c['editor_settings']['title'] = $title . ' content';
			$c['elements'] = self::nodes( is_array( $tab ) && isset( $tab['children'] ) ? $tab['children'] : array(), $warnings, $errors, $path . '.' . $number );
			if ( ! $c['elements'] ) {
				$warnings[] = sprintf( /* translators: 1: path, 2: title */ __( '#%1$s: the tab "%2$s" has no children, so it opens empty.', 'digitalindo-mcp-claude' ), $path . '.' . $number, $title );
			}
			$content['elements'][] = $c;
		}

		return array( $menu, $content );
	}

	/**
	 * @param array  $defaults Default children.
	 * @param array  $items    Items.
	 * @param array  $warnings Warnings.
	 * @param array  $errors   Errors.
	 * @param string $path     Path.
	 * @return array[]|WP_Error
	 */
	private static function accordion( array $defaults, array $items, array &$warnings, array &$errors, $path ) {
		if ( empty( $defaults[0] ) || 'e-accordion-item' !== $defaults[0]['elType'] ) {
			return new WP_Error( 'dmcp_composite_defaults', __( 'This Elementor version builds accordions differently from what these tools expect. Update the plugin, or add the accordion in the editor.', 'digitalindo-mcp-claude' ) );
		}
		$proto = $defaults[0];
		$out   = array();

		foreach ( $items as $i => $item ) {
			$number = $i + 1;
			$title  = self::part_title( $item, 'Item ' . $number );
			$el     = self::copy( $proto );
			self::set_text( $el, $title );
			$el['editor_settings']['title'] = $title;

			$body = &self::find( $el, 'e-accordion-item-content' );
			if ( null !== $body ) {
				$body['elements'] = self::nodes( is_array( $item ) && isset( $item['children'] ) ? $item['children'] : array(), $warnings, $errors, $path . '.' . $number );
				if ( ! $body['elements'] ) {
					$warnings[] = sprintf( /* translators: 1: path, 2: title */ __( '#%1$s: the item "%2$s" has no children, so it opens empty.', 'digitalindo-mcp-claude' ), $path . '.' . $number, $title );
				}
			}
			unset( $body );
			$out[] = $el;
		}

		return $out;
	}

	/**
	 * @param array $defaults Default children.
	 * @param array $items    Items.
	 * @return array[]|WP_Error
	 */
	private static function list_items( array $defaults, array $items ) {
		if ( empty( $defaults[0] ) || 'e-list-item' !== $defaults[0]['elType'] ) {
			return new WP_Error( 'dmcp_composite_defaults', __( 'This Elementor version builds lists differently from what these tools expect. Update the plugin, or add the list in the editor.', 'digitalindo-mcp-claude' ) );
		}
		$out = array();
		foreach ( $items as $i => $item ) {
			$text = is_array( $item ) && isset( $item['text'] ) ? (string) $item['text'] : ( is_string( $item ) ? $item : '' );
			$text = trim( wp_strip_all_tags( $text ) );
			if ( '' === $text ) {
				return new WP_Error( 'dmcp_composite_parts', sprintf( /* translators: %d: number */ __( 'List item %d has no text.', 'digitalindo-mcp-claude' ), $i + 1 ) );
			}
			$el = self::copy( $defaults[0] );
			self::set_text( $el, $text );
			$el['editor_settings']['title'] = $text;
			$out[] = $el;
		}

		return $out;
	}

	/**
	 * @param array  $defaults Default children.
	 * @param array  $slides   Slides.
	 * @param array  $warnings Warnings.
	 * @param array  $errors   Errors.
	 * @param string $path     Path.
	 * @return array[]|WP_Error
	 */
	private static function carousel( array $defaults, array $slides, array &$warnings, array &$errors, $path ) {
		$viewport = null;
		$index    = null;
		foreach ( $defaults as $i => $d ) {
			if ( 'e-carousel-viewport' === $d['elType'] ) {
				$viewport = $d;
				$index    = $i;
			}
		}
		$container = null !== $viewport ? self::find( $viewport, 'e-carousel-container' ) : null;
		if ( ! $container || empty( $container['elements'][0] ) ) {
			return new WP_Error( 'dmcp_composite_defaults', __( 'This Elementor version builds carousels differently from what these tools expect. Update the plugin, or add the carousel in the editor.', 'digitalindo-mcp-claude' ) );
		}
		$proto = $container['elements'][0];
		$made  = array();
		foreach ( $slides as $i => $slide ) {
			$number = $i + 1;
			$el     = self::copy( $proto );
			$el['editor_settings']['title'] = 'Slide ' . $number;
			$el['elements'] = self::nodes( is_array( $slide ) && isset( $slide['children'] ) ? $slide['children'] : array(), $warnings, $errors, $path . '.' . $number );
			$made[] = $el;
		}
		$slot = &self::find( $defaults[ $index ], 'e-carousel-container' );
		$slot['elements'] = $made;
		unset( $slot );

		return $defaults;
	}

	/**
	 * @param array $defaults Default children.
	 * @param array $node     Node.
	 * @param array $fields   Fields.
	 * @param array $warnings Warnings.
	 * @return array[]|WP_Error
	 */
	private static function form( array $defaults, array $node, array $fields, array &$warnings ) {
		$success = null;
		$error   = null;
		$submit  = null;
		$row     = null;
		foreach ( $defaults as $d ) {
			if ( 'e-form-success-message' === $d['elType'] ) {
				$success = $d;
			} elseif ( 'e-form-error-message' === $d['elType'] ) {
				$error = $d;
			} elseif ( ! empty( $d['widgetType'] ) && 'e-form-submit-button' === $d['widgetType'] ) {
				$submit = $d;
			} elseif ( 'e-flexbox' === $d['elType'] ) {
				$row = $d;
			}
		}
		if ( ! $success || ! $error || ! $submit ) {
			return new WP_Error( 'dmcp_composite_defaults', __( 'This Elementor version builds forms differently from what these tools expect. Update the plugin, or add the form in the editor.', 'digitalindo-mcp-claude' ) );
		}

		$out  = array();
		$used = array();
		foreach ( $fields as $i => $field ) {
			if ( ! is_array( $field ) || empty( $field['label'] ) || ! is_string( $field['label'] ) ) {
				return new WP_Error( 'dmcp_composite_parts', sprintf( /* translators: %d: number */ __( 'Field %d needs a label.', 'digitalindo-mcp-claude' ), $i + 1 ) );
			}
			$label = trim( wp_strip_all_tags( $field['label'] ) );
			$type  = isset( $field['type'] ) && is_string( $field['type'] ) ? strtolower( $field['type'] ) : 'text';
			if ( ! in_array( $type, array_merge( self::INPUT_TYPES, array( 'textarea', 'checkbox' ) ), true ) ) {
				return new WP_Error( 'dmcp_composite_parts', sprintf( /* translators: 1: number, 2: type, 3: allowed */ __( 'Field %1$d: type "%2$s" is not supported (use %3$s).', 'digitalindo-mcp-claude' ), $i + 1, $type, implode( ', ', array_merge( self::INPUT_TYPES, array( 'textarea', 'checkbox' ) ) ) ) );
			}

			$base = 'e-form-' . ( sanitize_title( $label ) ? sanitize_title( $label ) : 'field' );
			$id   = $base;
			$n    = 1;
			while ( isset( $used[ $id ] ) ) {
				$id = $base . '-' . ( ++$n );
			}
			$used[ $id ] = true;

			$required    = ! empty( $field['required'] );
			$description = isset( $field['description'] ) && is_string( $field['description'] ) ? sanitize_text_field( $field['description'] ) : $label;
			$placeholder = isset( $field['placeholder'] ) && is_string( $field['placeholder'] ) ? sanitize_text_field( $field['placeholder'] ) : '';

			$label_el = DMCP_Atomic::make_element( 'e-form-label', array( 'text' => $label, 'input-id' => $id ) );
			if ( is_wp_error( $label_el ) ) {
				return $label_el;
			}

			if ( 'checkbox' === $type ) {
				$box = DMCP_Atomic::make_element( 'e-form-checkbox', array( '_cssid' => $id, 'required' => $required, 'name' => $id, 'webmcp-param-description' => $description ) );
				if ( is_wp_error( $box ) ) {
					return $box;
				}
				$wrap = $row ? self::copy( $row ) : DMCP_Atomic::make_element( 'e-flexbox', array() )['element'];
				$wrap['elements'] = array( $box['element'], $label_el['element'] );
				$out[] = $wrap;
				continue;
			}

			$settings = array( '_cssid' => $id, 'required' => $required, 'webmcp-param-description' => $description );
			if ( '' !== $placeholder ) {
				$settings['placeholder'] = $placeholder;
			}
			if ( 'textarea' === $type ) {
				$settings['rows'] = isset( $field['rows'] ) ? max( 1, min( 20, (int) $field['rows'] ) ) : 4;
				$input = DMCP_Atomic::make_element( 'e-form-textarea', $settings );
			} else {
				$settings['type'] = $type;
				$input = DMCP_Atomic::make_element( 'e-form-input', $settings );
			}
			if ( is_wp_error( $input ) ) {
				return $input;
			}
			$out[] = $label_el['element'];
			$out[] = $input['element'];
		}

		$submit_text = isset( $node['submit_text'] ) && is_string( $node['submit_text'] ) && '' !== trim( $node['submit_text'] ) ? trim( wp_strip_all_tags( $node['submit_text'] ) ) : '';
		if ( '' !== $submit_text ) {
			$prop = self::text_prop( 'e-form-submit-button', 'text', $submit_text );
			if ( $prop ) {
				$submit['settings']['text'] = $prop;
			}
		}
		$out[] = $submit;

		if ( isset( $node['success_message'] ) && is_string( $node['success_message'] ) && '' !== trim( $node['success_message'] ) ) {
			self::set_text( $success, trim( wp_strip_all_tags( $node['success_message'] ) ) );
		}
		if ( isset( $node['error_message'] ) && is_string( $node['error_message'] ) && '' !== trim( $node['error_message'] ) ) {
			self::set_text( $error, trim( wp_strip_all_tags( $node['error_message'] ) ) );
		}
		$out[] = $success;
		$out[] = $error;

		if ( empty( $node['settings']['actions-after-submit'] ) ) {
			$warnings[] = __( 'The form has no "actions-after-submit" setting, so nothing happens with the data people send. Ask the owner what should happen (for example send an email) and set it.', 'digitalindo-mcp-claude' );
		}

		return $out;
	}
}
