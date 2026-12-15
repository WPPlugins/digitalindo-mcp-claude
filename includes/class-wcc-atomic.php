<?php
/**
 * Elementor 4 "atomic" (V4) element support.
 *
 * Atomic widgets (e-heading, e-button, e-image, ...) and containers (e-flexbox,
 * e-div-block, e-grid, ...) store typed props (`{"$$type":"string","value":"h2"}`)
 * and keep their styling in a per-element `styles` map instead of flat control
 * settings. This class lets the Elementor tools accept plain values and raw CSS
 * and converts them with Elementor's own resolvers, validators and CSS converter,
 * so what gets saved is exactly what the editor itself would write.
 *
 * Everything here talks to Elementor internals, so each entry point checks that
 * the classes exist and turns failures into WP_Error instead of fatals.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DMCP_Atomic
 */
class DMCP_Atomic {

	/**
	 * Whether the Atomic (V4) module is installed and its experiment is active.
	 *
	 * @return bool
	 */
	public static function is_available() {
		if ( ! DMCP_Elementor_Helper::is_active() || ! class_exists( '\Elementor\Modules\AtomicWidgets\Module' ) ) {
			return false;
		}

		try {
			return (bool) \Elementor\Modules\AtomicWidgets\Module::is_active();
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * Error returned when an atomic operation is requested but cannot run.
	 *
	 * @return WP_Error|null Null when atomic support is usable.
	 */
	private static function require_available() {
		if ( self::is_available() && class_exists( '\Elementor\Modules\AtomicWidgets\Parsers\Props_Parser' ) ) {
			return null;
		}

		return new WP_Error(
			'dmcp_atomic_unavailable',
			__( 'Elementor\'s Atomic (V4) elements are not available on this site. Update Elementor and enable the "Atomic Widgets" experiment under Elementor → Settings → Features.', 'digitalindo-mcp-claude' )
		);
	}

	/**
	 * Get the registered atomic widget/element instance for a type name.
	 *
	 * @param string $name Widget type (e-heading) or element type (e-flexbox).
	 * @return object|null
	 */
	public static function get_type_instance( $name ) {
		if ( ! is_string( $name ) || '' === $name || ! self::is_available() ) {
			return null;
		}

		$plugin   = \Elementor\Plugin::$instance;
		$instance = $plugin->widgets_manager->get_widget_types( $name );

		if ( ! $instance ) {
			$instance = $plugin->elements_manager->get_element_types( $name );
		}

		if ( ! $instance || ! class_exists( '\Elementor\Modules\AtomicWidgets\Utils\Utils' ) ) {
			return null;
		}

		return \Elementor\Modules\AtomicWidgets\Utils\Utils::is_atomic( $instance ) ? $instance : null;
	}

	/**
	 * Whether a type name is an atomic widget or element.
	 *
	 * @param string $name Type name.
	 * @return bool
	 */
	public static function is_atomic_type( $name ) {
		return null !== self::get_type_instance( $name );
	}

	/**
	 * Whether a name looks like an atomic type (e-heading, e-flexbox, ...) that
	 * is not registered on this site — typically because the Atomic experiment
	 * is switched off. Such elements must not be edited as if they were classic
	 * ones: their settings are typed values and a plain write would corrupt them.
	 *
	 * @param string $name Widget or element type name.
	 * @return bool
	 */
	public static function is_missing_atomic_name( $name ) {
		if ( ! is_string( $name ) || 0 !== strpos( $name, 'e-' ) || ! DMCP_Elementor_Helper::is_active() ) {
			return false;
		}

		$plugin = \Elementor\Plugin::$instance;

		return ! $plugin->widgets_manager->get_widget_types( $name ) && ! $plugin->elements_manager->get_element_types( $name );
	}

	/**
	 * Message for an atomic element that cannot be handled right now.
	 *
	 * @param string $name Type name.
	 * @return string
	 */
	public static function missing_message( $name ) {
		return sprintf(
			/* translators: %s: element type */
			__( '"%s" is an Elementor 4 atomic element, but atomic elements are not active on this site. Enable the "Atomic Widgets" experiment under Elementor → Settings → Features (and make sure Elementor is up to date).', 'digitalindo-mcp-claude' ),
			$name
		);
	}

	/**
	 * Whether a stored Elementor element belongs to the atomic system.
	 *
	 * @param array $el Stored element.
	 * @return bool
	 */
	public static function is_atomic_element( array $el ) {
		$name = ! empty( $el['widgetType'] ) ? $el['widgetType'] : ( $el['elType'] ?? '' );

		return self::is_atomic_type( $name );
	}

	/**
	 * Resolve the atomic type name a structure node (build_page input) refers to.
	 * Accepts `{type:'widget', widget_type:'e-heading'}`, `{type:'e-heading'}`
	 * and `{type:'e-flexbox'}`.
	 *
	 * @param array $node Structure node.
	 * @return string Type name, or '' when the node is not atomic.
	 */
	public static function node_type_name( array $node ) {
		$type = isset( $node['type'] ) && is_string( $node['type'] ) ? $node['type'] : '';

		if ( 'widget' === $type ) {
			$name = isset( $node['widget_type'] ) && is_string( $node['widget_type'] ) ? $node['widget_type'] : '';
		} else {
			$name = $type;
		}

		return self::is_atomic_type( $name ) ? $name : '';
	}

	/**
	 * Whether any node of a structure (recursively) is atomic.
	 *
	 * @param array $nodes Structure nodes.
	 * @return bool
	 */
	public static function structure_has_atomic( array $nodes ) {
		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}
			if ( '' !== self::node_type_name( $node ) ) {
				return true;
			}
			if ( ! empty( $node['children'] ) && is_array( $node['children'] ) && self::structure_has_atomic( $node['children'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Why an atomic type cannot be created from scratch by these tools, if so.
	 *
	 * Tabs, accordion, list, form and carousel are built by DMCP_Atomic_Composites
	 * from their default structure. The other composite or internal elements
	 * (single tabs, form inputs, ...) need a parent and are not created on their
	 * own; they can still be edited once they exist.
	 *
	 * @param string $name Atomic type name.
	 * @return string Empty when the type can be created.
	 */
	public static function creation_problem( $name ) {
		$instance = self::get_type_instance( $name );

		if ( ! $instance || ! method_exists( $instance, 'get_config' ) ) {
			return '';
		}

		if ( DMCP_Atomic_Composites::supports( $name ) ) {
			return '';
		}

		$config    = $instance->get_config();
		$composite = ! empty( $config['default_children'] ) || ! empty( $config['allowed_child_types'] ) || 0 === strpos( $name, 'e-form' );
		$internal  = array_key_exists( 'show_in_panel', $config ) && false === $config['show_in_panel'];

		if ( ! $composite && ! $internal ) {
			return '';
		}

		return sprintf(
			/* translators: %s: element type */
			__( '"%s" is a part of a larger Elementor 4 element (or needs a fixed internal structure), so it cannot be created on its own here. Create the whole element instead (e-tabs, e-accordion, e-list, e-form or e-carousel) or add it in the Elementor editor; existing ones can be edited. For layout use e-flexbox, e-div-block or e-grid.', 'digitalindo-mcp-claude' ),
			$name
		);
	}

	/**
	 * List the atomic widgets and containers registered on this site.
	 *
	 * @return array[] Each: name, title, kind (widget|container), creatable (bool).
	 */
	public static function list_types() {
		if ( ! self::is_available() || ! class_exists( '\Elementor\Modules\AtomicWidgets\Utils\Utils' ) ) {
			return array();
		}

		$plugin = \Elementor\Plugin::$instance;
		$out    = array();

		foreach ( $plugin->widgets_manager->get_widget_types() as $name => $instance ) {
			if ( \Elementor\Modules\AtomicWidgets\Utils\Utils::is_atomic( $instance ) ) {
				$out[] = array(
					'name'      => $name,
					'title'     => $instance->get_title(),
					'kind'      => 'widget',
					'creatable' => '' === self::creation_problem( $name ),
				);
			}
		}

		foreach ( $plugin->elements_manager->get_element_types() as $name => $instance ) {
			if ( \Elementor\Modules\AtomicWidgets\Utils\Utils::is_atomic( $instance ) ) {
				$out[] = array(
					'name'      => $name,
					'title'     => $instance->get_title(),
					'kind'      => 'container',
					'creatable' => '' === self::creation_problem( $name ),
				);
			}
		}

		return $out;
	}

	/**
	 * Get an atomic type's props schema (prop name => Prop_Type).
	 *
	 * @param string $name Type name.
	 * @return array
	 */
	public static function get_schema( $name ) {
		$instance = self::get_type_instance( $name );

		if ( ! $instance ) {
			return array();
		}

		try {
			$schema = call_user_func( array( get_class( $instance ), 'get_props_schema' ) );
		} catch ( \Throwable $e ) {
			return array();
		}

		return is_array( $schema ) ? $schema : array();
	}

	/**
	 * Map each alias a prop declares to its canonical prop name.
	 *
	 * @param array $schema Props schema.
	 * @return array alias => canonical.
	 */
	private static function alias_map( array $schema ) {
		$map = array();

		foreach ( $schema as $canonical => $prop_type ) {
			if ( ! is_object( $prop_type ) || ! method_exists( $prop_type, 'get_aliases' ) ) {
				continue;
			}
			foreach ( (array) $prop_type->get_aliases() as $alias ) {
				if ( is_string( $alias ) && '' !== $alias && ! isset( $schema[ $alias ] ) ) {
					$map[ $alias ] = $canonical;
				}
			}
		}

		return $map;
	}

	// -------------------------------------------------------------------------
	// Schema description
	// -------------------------------------------------------------------------

	/**
	 * Describe an atomic type's props in the plain-value format the tools accept.
	 *
	 * @param string $name Type name.
	 * @return string|WP_Error
	 */
	public static function describe( $name ) {
		$instance = self::get_type_instance( $name );

		if ( ! $instance ) {
			return new WP_Error(
				'dmcp_widget_not_found',
				/* translators: %s: widget type slug */
				sprintf( __( 'Atomic widget/element "%s" not found on this site.', 'digitalindo-mcp-claude' ), $name )
			);
		}

		$schema = self::get_schema( $name );
		$lines  = array(
			sprintf(
				'%s — "%s" (atomic %s)',
				$name,
				$instance->get_title(),
				$instance instanceof \Elementor\Widget_Base ? 'widget' : 'container'
			),
			'Settings (pass plain values; they are converted and validated by Elementor):',
		);

		foreach ( $schema as $key => $prop_type ) {
			if ( 'display-conditions' === $key || ! is_object( $prop_type ) ) {
				continue;
			}

			$json    = json_decode( wp_json_encode( $prop_type ), true );
			$json    = is_array( $json ) ? $json : array();
			$meta    = isset( $json['meta'] ) && is_array( $json['meta'] ) ? $json['meta'] : array();
			$aliases = method_exists( $prop_type, 'get_aliases' ) ? (array) $prop_type->get_aliases() : array();
			$type    = self::friendly_type( $key, $json );
			$default = self::plain_default( isset( $json['default'] ) ? $json['default'] : null );

			$line = '  ' . $key;
			if ( $aliases ) {
				$line .= ' (alias: ' . implode( ', ', $aliases ) . ')';
			}
			$line .= ' — ' . $type;
			if ( '' !== $default ) {
				$line .= ' — default: ' . $default;
			}
			if ( ! empty( $meta['description'] ) && is_string( $meta['description'] ) ) {
				$line .= ' — ' . $meta['description'];
			}
			$lines[] = $line;
		}

		if ( DMCP_Atomic_Composites::supports( $name ) ) {
			$lines[] = '';
			$lines[] = 'Parts: ' . DMCP_Atomic_Composites::describe( $name );
		}

		$lines[] = '';
		$lines[] = 'Styling is not a setting: pass `css` (plain CSS declarations, e.g. "color:#111; padding:16px 32px; border-radius:8px"). Pseudo-states and breakpoints use nesting: "&:hover{color:#06f} @media(--tablet){font-size:20px}" (breakpoints: ' . implode( ', ', self::breakpoint_names() ) . ').';

		return implode( "\n", $lines );
	}

	/**
	 * Compact type description for a prop, using the friendly input shapes.
	 *
	 * @param string $key  Prop name.
	 * @param array  $json JSON form of the prop type.
	 * @return string
	 */
	private static function friendly_type( $key, array $json ) {
		if ( 'classes' === $key ) {
			return 'list of global class IDs, e.g. ["e-gc-abc"] (local styles are managed via css)';
		}

		$summary = self::summarize( $json, 0 );

		if ( 0 === strpos( $summary, '{link' ) || false !== strpos( $summary, 'link{' ) ) {
			return '{url: string, new_tab?: bool} or a URL string';
		}
		if ( false !== strpos( $summary, 'image{' ) ) {
			return '{url?: string, id?: attachment ID, size?: thumbnail|medium|large|full, alt?: string} or a URL string or an attachment ID';
		}
		if ( 'attributes' === $key ) {
			return 'list of {key, value} HTML attributes';
		}

		return $summary;
	}

	/**
	 * Recursively summarize a prop type JSON into a short type string.
	 *
	 * @param array $json  Prop type JSON.
	 * @param int   $depth Current depth.
	 * @return string
	 */
	private static function summarize( array $json, $depth ) {
		$kind = isset( $json['kind'] ) ? $json['kind'] : '';
		$key  = isset( $json['key'] ) ? $json['key'] : '';

		if ( $depth > 3 ) {
			return '…';
		}

		switch ( $kind ) {
			case 'union':
				$parts = array();
				foreach ( isset( $json['prop_types'] ) && is_array( $json['prop_types'] ) ? $json['prop_types'] : array() as $variant_key => $variant ) {
					if ( in_array( $variant_key, array( 'dynamic', 'overridable' ), true ) || ! is_array( $variant ) ) {
						continue;
					}
					$parts[] = self::summarize( $variant, $depth + 1 );
				}
				return implode( ' | ', array_unique( $parts ) );

			case 'string':
				$enum = isset( $json['settings']['enum'] ) && is_array( $json['settings']['enum'] ) ? $json['settings']['enum'] : array();
				if ( $enum ) {
					return implode( '|', $enum );
				}
				return in_array( $key, array( 'escaped-html', 'html-v3', 'html' ), true ) ? 'text (basic HTML allowed)' : ( 'url' === $key ? 'url' : 'string' );

			case 'number':
				return 'number';

			case 'boolean':
				return 'boolean';

			case 'array':
				$item = isset( $json['item_prop_type'] ) && is_array( $json['item_prop_type'] ) ? self::summarize( $json['item_prop_type'], $depth + 1 ) : 'any';
				return '[' . $item . ']';

			case 'object':
				$fields = array();
				foreach ( isset( $json['shape'] ) && is_array( $json['shape'] ) ? $json['shape'] : array() as $field => $field_json ) {
					$fields[] = $field . ': ' . ( is_array( $field_json ) ? self::summarize( $field_json, $depth + 1 ) : 'any' );
				}
				return $key . '{' . implode( ', ', $fields ) . '}';
		}

		return $key ? $key : 'any';
	}

	/**
	 * Turn a typed default (`{"$$type":"string","value":"h2"}`) into a short plain string.
	 *
	 * @param mixed $default Typed default.
	 * @return string
	 */
	private static function plain_default( $default ) {
		if ( ! is_array( $default ) || ! isset( $default['$$type'] ) ) {
			return '';
		}

		$value = isset( $default['value'] ) ? $default['value'] : null;

		if ( is_bool( $value ) ) {
			return $value ? 'true' : 'false';
		}
		if ( is_scalar( $value ) ) {
			return (string) $value;
		}

		return '';
	}

	/**
	 * Names of the breakpoints usable in `@media(--name)` blocks.
	 *
	 * @return string[]
	 */
	private static function breakpoint_names() {
		if ( ! DMCP_Elementor_Helper::is_active() || ! isset( \Elementor\Plugin::$instance->breakpoints ) ) {
			return array();
		}

		return array_keys( \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints() );
	}

	// -------------------------------------------------------------------------
	// Settings
	// -------------------------------------------------------------------------

	/**
	 * Convert plain settings into typed props, merge them over the existing
	 * settings, then validate and sanitize with Elementor's own parser.
	 *
	 * @param string $name     Atomic type name.
	 * @param array  $plain    Plain settings keyed by prop name or alias. A null value clears the prop.
	 * @param array  $existing Existing typed settings to merge into.
	 * @return array|WP_Error { settings: array, warnings: string[] }
	 */
	public static function resolve_settings( $name, array $plain, array $existing = array() ) {
		$unavailable = self::require_available();
		if ( $unavailable ) {
			return $unavailable;
		}

		$schema = self::get_schema( $name );
		if ( empty( $schema ) ) {
			return new WP_Error(
				'dmcp_widget_not_found',
				/* translators: %s: widget type slug */
				sprintf( __( 'Atomic widget/element "%s" not found on this site.', 'digitalindo-mcp-claude' ), $name )
			);
		}

		$resolver = \Elementor\Modules\AtomicWidgets\Module::instance()->get_settings_plain_values_resolver();
		$aliases  = self::alias_map( $schema );
		$settings = $existing;
		$warnings = array();
		$errors   = array();

		// `alt` isn't a prop of its own; it is written as an HTML attribute of the image.
		$extra_attributes = array();

		foreach ( $plain as $key => $value ) {
			$canonical = isset( $schema[ $key ] ) ? $key : ( isset( $aliases[ $key ] ) ? $aliases[ $key ] : null );

			if ( null === $canonical ) {
				$warnings[] = sprintf(
					/* translators: 1: prop name, 2: type name, 3: list of valid props */
					__( 'Setting "%1$s" is not supported by %2$s and was skipped. Valid settings: %3$s.', 'digitalindo-mcp-claude' ),
					$key,
					$name,
					implode( ', ', array_diff( array_keys( $schema ), array( 'display-conditions' ) ) )
				);
				continue;
			}

			if ( null === $value ) {
				unset( $settings[ $canonical ] );
				continue;
			}

			if ( 'classes' === $canonical ) {
				$classes = self::resolve_classes( $value, isset( $existing['classes'] ) ? $existing['classes'] : null );
				if ( null === $classes ) {
					$errors[] = __( 'Setting "classes" must be a list of class IDs.', 'digitalindo-mcp-claude' );
				} else {
					$settings['classes'] = $classes;
				}
				continue;
			}

			if ( is_array( $value ) && isset( $value['$$type'] ) ) {
				$settings[ $canonical ] = $value; // Already typed; validated below.
				continue;
			}

			if ( is_string( $value ) ) {
				// Drop script/style blocks together with their contents (kses would leave the code behind as text).
				$value = preg_replace( '#<(script|style)\b[^>]*>.*?</\1\s*>#is', '', $value );
			}

			$value = self::friendly_value( $canonical, $value, $extra_attributes );

			$typed = $resolver->resolve( $value, $schema[ $canonical ] );
			if ( null === $typed ) {
				$errors[] = sprintf(
					/* translators: 1: prop name, 2: encoded value */
					__( 'Setting "%1$s" could not be converted from %2$s. Check its expected shape with elementor_get_widget_schema.', 'digitalindo-mcp-claude' ),
					$canonical,
					substr( (string) wp_json_encode( $value ), 0, 120 )
				);
				continue;
			}

			$settings[ $canonical ] = $typed;
		}

		if ( $extra_attributes && isset( $schema['attributes'] ) && ! array_key_exists( 'attributes', $plain ) ) {
			$typed = $resolver->resolve( $extra_attributes, $schema['attributes'] );
			if ( null !== $typed ) {
				$settings['attributes'] = self::merge_attributes( isset( $settings['attributes'] ) ? $settings['attributes'] : null, $typed );
			}
		}

		if ( $errors ) {
			return new WP_Error( 'dmcp_atomic_invalid_settings', implode( ' ', $errors ) );
		}

		try {
			$parsed = \Elementor\Modules\AtomicWidgets\Parsers\Props_Parser::make( $schema )->parse( $settings );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'dmcp_atomic_invalid_settings', $e->getMessage() );
		}

		if ( ! $parsed->is_valid() ) {
			return new WP_Error(
				'dmcp_atomic_invalid_settings',
				/* translators: %s: validation errors */
				sprintf( __( 'Invalid settings: %s. Check the allowed values with elementor_get_widget_schema.', 'digitalindo-mcp-claude' ), $parsed->errors()->to_string() )
			);
		}

		$final = $parsed->unwrap();

		// A link whose URL did not survive sanitizing (e.g. a javascript: URL) would otherwise be dropped silently.
		foreach ( array_keys( $plain ) as $key ) {
			$canonical = isset( $schema[ $key ] ) ? $key : ( isset( $aliases[ $key ] ) ? $aliases[ $key ] : null );
			if ( 'link' !== $canonical || ! isset( $plain[ $key ] ) || is_array( $plain[ $key ] ) && isset( $plain[ $key ]['$$type'] ) ) {
				continue;
			}
			$wanted = self::friendly_value( 'link', $plain[ $key ], $extra_attributes );
			$wanted = is_array( $wanted ) && isset( $wanted['destination'] ) ? $wanted['destination'] : '';
			$kept   = isset( $final['link']['value']['destination']['value'] ) ? $final['link']['value']['destination']['value'] : '';
			if ( is_string( $wanted ) && '' !== trim( $wanted ) && '' === $kept ) {
				$warnings[] = sprintf(
					/* translators: %s: URL */
					__( 'The link URL "%s" was rejected as invalid or unsafe and not saved.', 'digitalindo-mcp-claude' ),
					$wanted
				);
			}
		}

		return array(
			'settings' => $final,
			'warnings' => $warnings,
		);
	}

	/**
	 * Turn a friendly link/image value into the shape Elementor's resolver expects.
	 *
	 * @param string $prop             Canonical prop name.
	 * @param mixed  $value            Plain value.
	 * @param array  $extra_attributes Collector for HTML attributes derived from the value (by reference).
	 * @return mixed
	 */
	private static function friendly_value( $prop, $value, array &$extra_attributes ) {
		if ( 'link' === $prop ) {
			if ( is_string( $value ) ) {
				return array( 'destination' => $value );
			}
			if ( is_array( $value ) ) {
				if ( isset( $value['url'] ) && ! isset( $value['destination'] ) ) {
					$value['destination'] = $value['url'];
				}
				if ( ! isset( $value['isTargetBlank'] ) ) {
					if ( isset( $value['new_tab'] ) ) {
						$value['isTargetBlank'] = (bool) $value['new_tab'];
					} elseif ( isset( $value['target'] ) ) {
						$value['isTargetBlank'] = '_blank' === $value['target'];
					}
				}
				unset( $value['url'], $value['new_tab'], $value['target'] );
			}
			return $value;
		}

		if ( 'image' === $prop ) {
			if ( is_string( $value ) ) {
				return array( 'src' => array( 'url' => $value ) );
			}
			if ( is_int( $value ) ) {
				return array( 'src' => array( 'id' => $value ) );
			}
			if ( is_array( $value ) ) {
				if ( isset( $value['alt'] ) && is_string( $value['alt'] ) && '' !== $value['alt'] ) {
					$extra_attributes[] = array(
						'key'   => 'alt',
						'value' => $value['alt'],
					);
				}
				if ( ! isset( $value['src'] ) ) {
					$src = array();
					if ( isset( $value['id'] ) ) {
						$src['id'] = absint( $value['id'] );
					}
					if ( isset( $value['url'] ) ) {
						$src['url'] = $value['url'];
					}
					if ( $src ) {
						$value['src'] = $src;
					}
				}
				unset( $value['url'], $value['id'], $value['alt'] );
			}
			return $value;
		}

		return $value;
	}

	/**
	 * Build a typed `classes` value, keeping the element's own local style class.
	 *
	 * @param mixed      $value    Plain list of class IDs.
	 * @param array|null $existing Existing typed `classes` value.
	 * @return array|null Typed value, or null when the input is not a list of strings.
	 */
	private static function resolve_classes( $value, $existing ) {
		if ( is_array( $value ) && isset( $value['$$type'] ) && is_array( $value['value'] ?? null ) ) {
			$value = $value['value'];
		}
		if ( is_string( $value ) ) {
			$value = preg_split( '/[\s,]+/', trim( $value ), -1, PREG_SPLIT_NO_EMPTY );
		}
		if ( ! is_array( $value ) ) {
			return null;
		}

		$ids = array();
		foreach ( $value as $id ) {
			if ( ! is_string( $id ) || '' === $id ) {
				return null;
			}
			$ids[] = sanitize_html_class( $id );
		}

		// Local style classes (e-<random>) belong to this element's `styles` map and must survive.
		$kept = array();
		if ( is_array( $existing ) && is_array( $existing['value'] ?? null ) ) {
			foreach ( $existing['value'] as $id ) {
				if ( is_string( $id ) && 0 === strpos( $id, 'e-' ) && 0 !== strpos( $id, 'e-gc-' ) ) {
					$kept[] = $id;
				}
			}
		}

		return array(
			'$$type' => 'classes',
			'value'  => array_values( array_unique( array_merge( $kept, $ids ) ) ),
		);
	}

	/**
	 * Merge two typed `attributes` values, the second winning on key conflicts.
	 *
	 * @param array|null $existing Existing typed attributes.
	 * @param array      $incoming Typed attributes to add.
	 * @return array
	 */
	private static function merge_attributes( $existing, array $incoming ) {
		if ( ! is_array( $existing ) || ! is_array( $existing['value'] ?? null ) ) {
			return $incoming;
		}

		$incoming_keys = array();
		foreach ( (array) ( $incoming['value'] ?? array() ) as $item ) {
			$incoming_keys[] = $item['value']['key']['value'] ?? null;
		}

		$merged = array();
		foreach ( $existing['value'] as $item ) {
			if ( ! in_array( $item['value']['key']['value'] ?? null, $incoming_keys, true ) ) {
				$merged[] = $item;
			}
		}

		$incoming['value'] = array_merge( $merged, (array) ( $incoming['value'] ?? array() ) );

		return $incoming;
	}

	// -------------------------------------------------------------------------
	// Styles
	// -------------------------------------------------------------------------

	/**
	 * Apply CSS to an atomic element node as its local style.
	 *
	 * @param array  $node Stored element (by reference).
	 * @param string $css  Plain CSS declarations, with `&:state{}` and `@media(--bp){}` nesting.
	 * @param string $mode 'patch' (merge into existing local style) or 'replace'.
	 * @return string[]|WP_Error Warnings on success.
	 */
	public static function apply_css( array &$node, $css, $mode = 'patch' ) {
		$unavailable = self::require_available();
		if ( $unavailable ) {
			return $unavailable;
		}

		$needed = array(
			'\Elementor\Modules\Mcp\Abilities\Appliers\Style_Applier',
			'\Elementor\Modules\AtomicWidgets\CssConverter\Css_Converter',
			'\Elementor\Modules\AtomicWidgets\CssConverter\Converter_Registry_Factory',
			'\Elementor\Modules\AtomicWidgets\CssConverter\Expander_Registry_Factory',
			'\Elementor\Modules\AtomicWidgets\CssConverter\Metrics\Null_Failure_Reporter',
		);
		foreach ( $needed as $class ) {
			if ( ! class_exists( $class ) ) {
				return new WP_Error(
					'dmcp_atomic_css_unavailable',
					__( 'This Elementor version cannot convert CSS to atomic styles. Update Elementor to use the `css` option.', 'digitalindo-mcp-claude' )
				);
			}
		}

		// Elementor's font control holds ONE family name (it loads it from Google Fonts by that exact
		// name), so "'Fraunces', serif" would be saved as a family literally called that. Keep the first family.
		$font_notes = array();
		$css        = preg_replace_callback(
			'/(font-family\s*:\s*)([^;}]+)/i',
			function ( $m ) use ( &$font_notes ) {
				$parts = explode( ',', $m[2] );
				$first = trim( $parts[0], " \t\r\n\"'" );
				if ( count( $parts ) > 1 && '' !== $first ) {
					$font_notes[] = sprintf(
						/* translators: %s: font family name */
						__( 'font-family fallbacks are not supported by Elementor\'s font control; kept "%s" only.', 'digitalindo-mcp-claude' ),
						$first
					);
				}
				return '' === $first ? $m[0] : $m[1] . $first;
			},
			(string) $css
		);

		// Elementor's flex control stores grow/shrink as whole numbers, so 0.8 silently becomes 0.
		if ( preg_match( '/flex(?:-grow|-shrink)?\s*:\s*\d*\.\d+/i', $css ) ) {
			$font_notes[] = __( 'Fractional flex values (e.g. flex:0.8) are not kept by Elementor — use whole numbers such as flex:4 and flex:5 for a 4:5 split.', 'digitalindo-mcp-claude' );
		}

		try {
			$converter = new \Elementor\Modules\AtomicWidgets\CssConverter\Css_Converter(
				\Elementor\Modules\AtomicWidgets\CssConverter\Converter_Registry_Factory::create( null ),
				new \Elementor\Modules\AtomicWidgets\CssConverter\Metrics\Null_Failure_Reporter(),
				\Elementor\Modules\AtomicWidgets\CssConverter\Expander_Registry_Factory::create( null ),
				null
			);
			$applier   = new \Elementor\Modules\Mcp\Abilities\Appliers\Style_Applier( $converter, self::breakpoint_names() );
			$index     = array( 'n' => &$node );
			$result    = $applier->apply( $index, array( 'n' => (string) $css ), 'replace' === $mode ? 'replace' : 'patch' );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'dmcp_atomic_css_failed', $e->getMessage() );
		}

		if ( ! empty( $result['error'] ) ) {
			return new WP_Error( 'dmcp_atomic_css_invalid', preg_replace( '/^\[n\]\s*/', '', $result['error']->get_error_message() ) );
		}

		$invalid = self::validate_styles( $node );
		if ( $invalid ) {
			return $invalid;
		}

		return array_merge(
			array_unique( $font_notes ),
			array_map(
				function ( $warning ) {
					return preg_replace( '/^\[n\]\s*/', '', $warning );
				},
				self::elementor_warning_messages( $result['warnings'] ?? array() )
			)
		);
	}

	/**
	 * Turn the warnings Elementor returns into a plain list of strings.
	 *
	 * Elementor up to 4.3 returns an array of strings; 4.4 returns a Warnings_Bag
	 * object (casting that to an array leaked as the literal text "Array").
	 *
	 * @param mixed $warnings Array of strings, or an object with messages().
	 * @return string[]
	 */
	private static function elementor_warning_messages( $warnings ) {
		if ( is_object( $warnings ) && method_exists( $warnings, 'messages' ) ) {
			$warnings = $warnings->messages();
		}

		$messages = array();
		foreach ( (array) $warnings as $warning ) {
			if ( is_array( $warning ) && isset( $warning['message'] ) ) {
				$warning = $warning['message'];
			}
			if ( is_string( $warning ) && '' !== $warning ) {
				$messages[] = $warning;
			}
		}

		return $messages;
	}

	/**
	 * Validate every style of a node with Elementor's style parser, replacing
	 * each with its sanitized form.
	 *
	 * @param array $node Stored element (by reference).
	 * @return WP_Error|null
	 */
	private static function validate_styles( array &$node ) {
		if ( empty( $node['styles'] ) || ! is_array( $node['styles'] ) ) {
			return null;
		}

		if ( ! class_exists( '\Elementor\Modules\AtomicWidgets\Parsers\Style_Parser' ) || ! class_exists( '\Elementor\Modules\AtomicWidgets\Styles\Style_Schema' ) ) {
			return null;
		}

		try {
			$parser = \Elementor\Modules\AtomicWidgets\Parsers\Style_Parser::make( \Elementor\Modules\AtomicWidgets\Styles\Style_Schema::get() );

			foreach ( $node['styles'] as $style_id => $style ) {
				$result = $parser->parse( $style );
				if ( ! $result->is_valid() ) {
					return new WP_Error(
						'dmcp_atomic_css_invalid',
						/* translators: %s: validation errors */
						sprintf( __( 'The CSS produced an invalid style: %s', 'digitalindo-mcp-claude' ), $result->errors()->to_string() )
					);
				}
				$node['styles'][ $style_id ] = $result->unwrap();
			}
		} catch ( \Throwable $e ) {
			return new WP_Error( 'dmcp_atomic_css_failed', $e->getMessage() );
		}

		return null;
	}

	/**
	 * Render an element's local style back to the CSS form accepted by `css`.
	 *
	 * @param array $el Stored element.
	 * @return string
	 */
	public static function css_of( array $el ) {
		if ( empty( $el['styles'] ) || ! is_array( $el['styles'] ) || ! class_exists( '\Elementor\Modules\AtomicWidgets\Styles\Local_Style_Serializer' ) ) {
			return '';
		}

		try {
			$serialized = \Elementor\Modules\AtomicWidgets\Styles\Local_Style_Serializer::serialize( $el['styles'] );
		} catch ( \Throwable $e ) {
			return '';
		}

		return isset( $serialized['css'] ) ? (string) $serialized['css'] : '';
	}

	// -------------------------------------------------------------------------
	// Elements
	// -------------------------------------------------------------------------

	/**
	 * Build a new, fully validated atomic element (without children).
	 *
	 * @param string      $name     Atomic type name.
	 * @param array       $settings Plain settings.
	 * @param string|null $css      Plain CSS for the local style.
	 * @param string|null $title    Navigator label.
	 * @return array|WP_Error { element: array, warnings: string[] }
	 */
	public static function new_element( $name, array $settings = array(), $css = null, $title = null, array $parts = array() ) {
		$problem = self::creation_problem( $name );
		if ( '' !== $problem && self::get_type_instance( $name ) ) {
			return new WP_Error( 'dmcp_atomic_not_creatable', $problem );
		}

		if ( DMCP_Atomic_Composites::supports( $name ) && self::get_type_instance( $name ) ) {
			$warnings = array();
			$errors   = array();
			$built    = DMCP_Atomic_Composites::build( $name, array_merge( $parts, array( 'settings' => $settings, 'css' => $css, 'title' => $title ) ), $warnings, $errors, '1' );
			if ( is_wp_error( $built ) ) {
				return $built;
			}
			if ( $errors ) {
				return new WP_Error( 'dmcp_atomic_composite', implode( "\n", $errors ) );
			}

			return array(
				'element'  => $built,
				'warnings' => $warnings,
			);
		}

		return self::make_element( $name, $settings, $css, $title );
	}

	/**
	 * Build one validated element without the "can this be created on its own" check.
	 * Used for the parts of a composite.
	 *
	 * @param string      $name     Atomic type name.
	 * @param array       $settings Plain settings.
	 * @param string|null $css      Plain CSS for the local style.
	 * @param string|null $title    Navigator label.
	 * @return array|WP_Error { element: array, warnings: string[] }
	 */
	public static function make_element( $name, array $settings = array(), $css = null, $title = null ) {
		$instance = self::get_type_instance( $name );

		if ( ! $instance ) {
			$unavailable = self::require_available();
			return $unavailable ? $unavailable : new WP_Error(
				'dmcp_widget_not_found',
				/* translators: %s: widget type slug */
				sprintf( __( 'Atomic widget/element "%s" not found on this site.', 'digitalindo-mcp-claude' ), $name )
			);
		}

		$is_widget = $instance instanceof \Elementor\Widget_Base;
		$element   = array(
			'id'              => DMCP_Elementor_Helper::generate_element_id(),
			'elType'          => $is_widget ? 'widget' : $name,
			'settings'        => array(),
			'elements'        => array(),
			'editor_settings' => array(),
			'version'         => '0.0',
		);

		if ( $is_widget ) {
			$element['widgetType'] = $name;
		}

		if ( is_string( $title ) && '' !== trim( $title ) ) {
			$element['editor_settings']['title'] = sanitize_text_field( $title );
		}

		$warnings = array();

		if ( $settings ) {
			$resolved = self::resolve_settings( $name, $settings );
			if ( is_wp_error( $resolved ) ) {
				return $resolved;
			}
			$element['settings'] = $resolved['settings'];
			$warnings            = $resolved['warnings'];
		}

		if ( is_string( $css ) && '' !== trim( $css ) ) {
			$css_warnings = self::apply_css( $element, $css );
			if ( is_wp_error( $css_warnings ) ) {
				return $css_warnings;
			}
			$warnings = array_merge( $warnings, $css_warnings );
		}

		return array(
			'element'  => $element,
			'warnings' => $warnings,
		);
	}

	/**
	 * Build the element tree for a structure that contains atomic nodes.
	 * Atomic nodes are converted and validated; other nodes are built the
	 * classic way. Problems are collected rather than thrown so the caller can
	 * report them all and save nothing.
	 *
	 * @param array  $node     Structure node.
	 * @param array  $warnings Warning accumulator.
	 * @param array  $errors   Error accumulator.
	 * @param string $path     Human-readable position, for messages.
	 * @param bool   $at_root  Whether the node sits directly on the page.
	 * @return array Stored element.
	 */
	public static function build_node( array $node, array &$warnings, array &$errors, $path = '1', $at_root = true ) {
		$name = self::node_type_name( $node );

		if ( '' === $name ) {
			$children  = isset( $node['children'] ) && is_array( $node['children'] ) ? $node['children'] : array();
			$element   = DMCP_Elementor_Helper::build_tree_from_structure( array_diff_key( $node, array( 'children' => true ) ) );
			$type_name = $element['widgetType'] ?? $element['elType'];

			if ( 'widget' === $element['elType'] ) {
				$schema = DMCP_Elementor_Helper::get_widget_schema( $type_name );
				if ( is_wp_error( $schema ) ) {
					/* translators: 1: node position, 2: widget type slug */
					$errors[] = sprintf( __( '#%1$s: unknown widget_type "%2$s"', 'digitalindo-mcp-claude' ), $path, $type_name );
				} else {
					$unknown = DMCP_Elementor_Helper::validate_settings( $type_name, $element['settings'] );
					if ( $unknown ) {
						$warnings[] = sprintf( '#%s %s: unrecognized settings applied anyway: %s', $path, $type_name, implode( ', ', $unknown ) );
					}
				}
			}
		} elseif ( DMCP_Atomic_Composites::supports( $name ) ) {
			$children = array();
			$built    = DMCP_Atomic_Composites::build( $name, $node, $warnings, $errors, $path );
			if ( is_wp_error( $built ) ) {
				$errors[] = sprintf( '#%s %s: %s', $path, $name, $built->get_error_message() );
				$built    = array(
					'id'       => DMCP_Elementor_Helper::generate_element_id(),
					'elType'   => 'container',
					'settings' => array(),
					'elements' => array(),
				);
			}
			$element = $built;
			if ( ! empty( $node['children'] ) ) {
				$warnings[] = sprintf( '#%s %s: "children" is ignored here — give the parts in the "%s" list.', $path, $name, DMCP_Atomic_Composites::TYPES[ $name ] );
			}
		} else {
			$children = isset( $node['children'] ) && is_array( $node['children'] ) ? $node['children'] : array();
			$built    = self::new_element(
				$name,
				isset( $node['settings'] ) && is_array( $node['settings'] ) ? $node['settings'] : array(),
				isset( $node['css'] ) ? $node['css'] : null,
				isset( $node['title'] ) ? $node['title'] : null
			);

			if ( is_wp_error( $built ) ) {
				$errors[] = sprintf( '#%s %s: %s', $path, $name, $built->get_error_message() );
				$element  = array(
					'id'       => DMCP_Elementor_Helper::generate_element_id(),
					'elType'   => 'container',
					'settings' => array(),
					'elements' => array(),
				);
			} else {
				$element = $built['element'];
				foreach ( $built['warnings'] as $warning ) {
					$warnings[] = sprintf( '#%s %s: %s', $path, $name, $warning );
				}
			}

			if ( $at_root && 'widget' === $element['elType'] ) {
				/* translators: 1: node position, 2: widget type slug */
				$errors[] = sprintf( __( '#%1$s: "%2$s" is a widget and cannot sit directly on the page — wrap it in a container such as e-flexbox or e-div-block.', 'digitalindo-mcp-claude' ), $path, $name );
			}
		}

		$child_number = 0;
		foreach ( $children as $child ) {
			++$child_number;
			if ( ! is_array( $child ) ) {
				continue;
			}
			$element['elements'][] = self::build_node( $child, $warnings, $errors, $path . '.' . $child_number, false );
		}

		return $element;
	}

	/**
	 * Check that a child may be placed under a parent atomic element.
	 *
	 * @param array $parent Stored parent element.
	 * @param array $child  Stored child element.
	 * @return WP_Error|null
	 */
	public static function check_child_allowed( array $parent, array $child ) {
		if ( ! self::is_available() ) {
			return null;
		}

		$parent_name = ! empty( $parent['widgetType'] ) ? $parent['widgetType'] : ( $parent['elType'] ?? '' );
		$instance    = self::get_type_instance( $parent_name );

		if ( ! $instance || ! method_exists( $instance, 'get_config' ) ) {
			return null;
		}

		$config  = $instance->get_config();
		$allowed = isset( $config['allowed_child_types'] ) ? $config['allowed_child_types'] : array();

		if ( empty( $allowed ) ) {
			return null;
		}

		$child_name = ! empty( $child['widgetType'] ) ? $child['widgetType'] : ( $child['elType'] ?? '' );

		if ( in_array( $child_name, $allowed, true ) ) {
			return null;
		}

		return new WP_Error(
			'dmcp_atomic_invalid_parent',
			/* translators: 1: child type, 2: parent type, 3: allowed child types */
			sprintf( __( '"%1$s" cannot be placed inside "%2$s" (allowed: %3$s).', 'digitalindo-mcp-claude' ), $child_name, $parent_name, implode( ', ', $allowed ) )
		);
	}

	/**
	 * Short preview text for the page-structure outline of an atomic element.
	 *
	 * @param array $el Stored element.
	 * @return string
	 */
	public static function preview_text( array $el ) {
		$settings = isset( $el['settings'] ) && is_array( $el['settings'] ) ? $el['settings'] : array();

		foreach ( array( 'title', 'paragraph', 'text' ) as $key ) {
			$value = isset( $settings[ $key ]['value'] ) ? $settings[ $key ]['value'] : null;
			if ( is_array( $value ) ) {
				$value = isset( $value['content']['value'] ) ? $value['content']['value'] : ( isset( $value['content'] ) && is_string( $value['content'] ) ? $value['content'] : null );
			}
			if ( is_string( $value ) && '' !== $value ) {
				return wp_trim_words( wp_strip_all_tags( $value ), 8 );
			}
		}

		$src = $settings['image']['value']['src']['value']['url']['value'] ?? '';
		if ( is_string( $src ) && '' !== $src ) {
			return basename( wp_parse_url( $src, PHP_URL_PATH ) ? wp_parse_url( $src, PHP_URL_PATH ) : $src );
		}

		return '';
	}
}
