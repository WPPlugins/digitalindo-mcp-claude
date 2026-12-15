<?php
/**
 * Shared Elementor data helpers — read/write `_elementor_data`, introspect
 * the live widget/control registry, and extract style patterns from
 * existing pages.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DMCP_Elementor_Helper
 */
class DMCP_Elementor_Helper {

	/**
	 * Whether Elementor is active on this site.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return did_action( 'elementor/loaded' ) || class_exists( '\Elementor\Plugin' );
	}

	/**
	 * Get the decoded Elementor data tree for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	public static function get_data( $post_id ) {
		$raw = get_post_meta( $post_id, '_elementor_data', true );

		if ( empty( $raw ) ) {
			return array();
		}

		$data = json_decode( $raw, true );

		return is_array( $data ) ? $data : array();
	}

	/**
	 * Save the Elementor data tree for a post and clear the CSS cache.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $data    Elementor element tree.
	 */
	public static function save_data( $post_id, array $data ) {
		update_post_meta( $post_id, '_elementor_data', wp_slash( wp_json_encode( $data ) ) );

		if ( ! get_post_meta( $post_id, '_elementor_edit_mode', true ) ) {
			update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
		}
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			update_post_meta( $post_id, '_elementor_version', ELEMENTOR_VERSION );
		}
		if ( ! get_post_meta( $post_id, '_elementor_template_type', true ) ) {
			update_post_meta( $post_id, '_elementor_template_type', 'wp-page' );
		}

		self::clear_css_cache( $post_id );
	}

	/**
	 * Clear Elementor's generated CSS cache for a post so style changes apply immediately.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function clear_css_cache( $post_id ) {
		delete_post_meta( $post_id, '_elementor_css' );

		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			try {
				\Elementor\Plugin::$instance->files_manager->clear_cache();
			} catch ( \Throwable $e ) {
				// Non-fatal — CSS regenerates on next page load regardless.
			}
		}
	}

	/**
	 * Generate a new Elementor-style element ID (7-char hex).
	 *
	 * @return string
	 */
	public static function generate_element_id() {
		return substr( bin2hex( random_bytes( 4 ) ), 0, 7 );
	}

	/**
	 * Recursively find an element by ID and return it by reference (for in-place edits).
	 *
	 * @param array  $elements   Element tree (by reference).
	 * @param string $element_id Target element ID.
	 * @return array|null Reference to the found element, or null.
	 */
	public static function &find_element_ref( array &$elements, $element_id ) {
		$null = null;

		foreach ( $elements as &$el ) {
			if ( isset( $el['id'] ) && $el['id'] === $element_id ) {
				return $el;
			}
			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
				$found =& self::find_element_ref( $el['elements'], $element_id );
				if ( null !== $found ) {
					return $found;
				}
			}
		}

		return $null;
	}

	/**
	 * Recursively delete an element by ID.
	 *
	 * @param array  $elements   Element tree (by reference).
	 * @param string $element_id Target element ID.
	 * @return bool True if deleted.
	 */
	public static function delete_element( array &$elements, $element_id ) {
		foreach ( $elements as $index => &$el ) {
			if ( isset( $el['id'] ) && $el['id'] === $element_id ) {
				unset( $elements[ $index ] );
				$elements = array_values( $elements );
				return true;
			}
			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
				if ( self::delete_element( $el['elements'], $element_id ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Build a compact, human-readable summary of an element and its children.
	 *
	 * @param array $el    Element.
	 * @param int   $depth Nesting depth (for indentation).
	 * @return string
	 */
	public static function summarize_element( array $el, $depth = 0 ) {
		$indent      = str_repeat( '  ', $depth );
		$type        = $el['elType'] ?? 'unknown';
		$widget_type = $el['widgetType'] ?? null;
		$label       = $widget_type ? $widget_type : $type;
		$preview     = self::preview_text( $el );

		$line = sprintf( "%s[%s] %s%s\n", $indent, $el['id'] ?? '?', $label, $preview ? " — {$preview}" : '' );

		if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
			foreach ( $el['elements'] as $child ) {
				$line .= self::summarize_element( $child, $depth + 1 );
			}
		}

		return $line;
	}

	/**
	 * Extract a short preview string from a widget's settings for the tree summary.
	 *
	 * @param array $el Element.
	 * @return string
	 */
	private static function preview_text( array $el ) {
		$settings = $el['settings'] ?? array();

		// Atomic (V4) elements store typed props like {"$$type":"escaped-html","value":"…"}.
		$atomic_preview = DMCP_Atomic::preview_text( $el );
		if ( '' !== $atomic_preview ) {
			return $atomic_preview;
		}

		foreach ( array( 'title', 'text', 'editor', 'html', 'caption' ) as $key ) {
			if ( ! empty( $settings[ $key ] ) && is_string( $settings[ $key ] ) ) {
				return wp_trim_words( wp_strip_all_tags( $settings[ $key ] ), 8 );
			}
		}

		if ( ! empty( $settings['image']['url'] ) ) {
			return basename( $settings['image']['url'] );
		}

		if ( ! empty( $settings['selected_icon']['value'] ) ) {
			$icon = $settings['selected_icon']['value'];
			return 'icon: ' . ( is_array( $icon ) ? ( $icon['value'] ?? '' ) : $icon );
		}

		return '';
	}

	/**
	 * Whether this site has Elementor's Container experiment (flex/grid layout) active.
	 *
	 * @return bool
	 */
	public static function uses_container_experiment() {
		if ( ! self::is_active() || ! isset( \Elementor\Plugin::$instance->experiments ) ) {
			return false;
		}

		return (bool) \Elementor\Plugin::$instance->experiments->is_feature_active( 'container' );
	}

	/**
	 * Get all registered widget types on this site (core, Pro, and any active add-ons).
	 *
	 * @return array
	 */
	public static function get_all_widget_types() {
		if ( ! self::is_active() ) {
			return array();
		}

		$widgets = \Elementor\Plugin::$instance->widgets_manager->get_widget_types();
		$out     = array();

		foreach ( $widgets as $name => $instance ) {
			$ns = explode( '\\', get_class( $instance ) );
			$ns = $ns[0];
			$out[] = array(
				'name'       => $name,
				'title'      => $instance->get_title(),
				'categories' => $instance->get_categories(),
				// Where the widget comes from, read from its class: core, pro, or the add-on's own namespace.
				'provider'   => 'Elementor' === $ns ? 'core' : ( 'ElementorPro' === $ns ? 'pro' : $ns ),
			);
		}

		return $out;
	}

	/**
	 * Get the live control schema for a widget type.
	 *
	 * By default, excludes the ~150 "Advanced" tab controls that Elementor
	 * auto-registers on every widget (animation, transform, background,
	 * responsive visibility, custom CSS, etc.) so the result stays focused on
	 * the widget's own content/style fields. Pass $include_advanced = true to
	 * get everything.
	 *
	 * @param string $widget_type      Widget type slug.
	 * @param bool   $include_advanced Include the shared Advanced-tab controls too.
	 * @return array|WP_Error
	 */
	public static function get_widget_schema( $widget_type, $include_advanced = false ) {
		if ( ! self::is_active() ) {
			return new WP_Error( 'dmcp_elementor_inactive', __( 'Elementor is not active.', 'digitalindo-mcp-claude' ) );
		}

		$instance = \Elementor\Plugin::$instance->widgets_manager->get_widget_types( $widget_type );

		if ( ! $instance ) {
			return new WP_Error(
				'dmcp_widget_not_found',
				/* translators: %s: widget type slug */
				sprintf( __( 'Widget type "%s" not found on this site.', 'digitalindo-mcp-claude' ), $widget_type )
			);
		}

		$controls     = $instance->get_controls();
		$out          = array();
		$skip         = array( 'section', 'tab', 'divider', 'heading', 'raw_html', 'popover_toggle' );
		$common_keys  = $include_advanced ? array() : self::get_common_control_keys();

		foreach ( $controls as $id => $control ) {
			if ( in_array( $control['type'], $skip, true ) ) {
				continue;
			}
			if ( ! $include_advanced && self::is_advanced_control_key( $id, $common_keys ) ) {
				continue;
			}

			$fields = null;
			if ( 'repeater' === $control['type'] && ! empty( $control['fields'] ) && is_array( $control['fields'] ) ) {
				$fields = array();
				foreach ( $control['fields'] as $fid => $f ) {
					if ( is_array( $f ) && ! empty( $f['type'] ) && ! in_array( $f['type'], $skip, true ) ) {
						$fields[ $fid ] = $f['type'];
					}
				}
			}

			$out[] = array(
				'name'    => $id,
				'label'   => $control['label'] ?? $id,
				'type'    => $control['type'],
				'default' => $control['default'] ?? null,
				'options' => isset( $control['options'] ) && is_array( $control['options'] ) ? array_keys( $control['options'] ) : null,
				'tab'     => isset( $control['tab'] ) ? (string) $control['tab'] : '',
				'fields'  => $fields,
			);
		}

		return $out;
	}

	/**
	 * Get the control keys shared by every widget (the "Advanced" tab: animation,
	 * transform, background, responsive visibility, custom CSS, etc.), sourced from
	 * Elementor's own "common" pseudo-widget so it stays accurate across versions.
	 *
	 * @return array
	 */
	private static function get_common_control_keys() {
		static $keys = null;

		if ( null !== $keys ) {
			return $keys;
		}

		$keys = array();

		if ( self::is_active() ) {
			$common = \Elementor\Plugin::$instance->widgets_manager->get_widget_types( 'common' );
			if ( $common ) {
				$keys = array_keys( $common->get_controls() );
			}
		}

		return $keys;
	}

	/**
	 * Whether a control key belongs to the shared "Advanced" tab rather than
	 * being specific to the widget itself.
	 *
	 * @param string $key         Control key.
	 * @param array  $common_keys Keys from get_common_control_keys().
	 * @return bool
	 */
	private static function is_advanced_control_key( $key, array $common_keys ) {
		if ( in_array( $key, $common_keys, true ) ) {
			return true;
		}

		// Responsive/hover variants of a common key (e.g. _animation_tablet, _padding_hover).
		$base_key = preg_replace( '/_(tablet|mobile|hover)$/', '', $key );
		if ( $base_key !== $key && in_array( $base_key, $common_keys, true ) ) {
			return true;
		}

		// Fallback pattern match for known Advanced-tab prefixes, in case the
		// "common" widget doesn't fully cover them on this Elementor version.
		$advanced_prefixes = array( '_transform_', '_background_', '_mask_', '_animation', '_position', '_element_', '_tabs_', '_css_classes', 'hide_desktop', 'hide_tablet', 'hide_mobile', 'motion_fx_', 'sticky_' );
		foreach ( $advanced_prefixes as $prefix ) {
			if ( 0 === strpos( $key, $prefix ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check settings keys against a widget's live schema, returning any unrecognized keys.
	 * Unrecognized keys are a warning, not a hard failure — Elementor generally ignores
	 * unknown setting keys gracefully rather than breaking.
	 *
	 * @param string $widget_type Widget type slug.
	 * @param array  $settings    Settings to validate.
	 * @return array Unknown key names.
	 */
	public static function validate_settings( $widget_type, array $settings ) {
		// Validate against the FULL schema (including Advanced-tab controls) —
		// get_widget_schema()'s default filtered view is for display only.
		$schema = self::get_widget_schema( $widget_type, true );

		if ( is_wp_error( $schema ) ) {
			return array();
		}

		$valid_keys = wp_list_pluck( $schema, 'name' );
		$unknown    = array();

		foreach ( array_keys( $settings ) as $key ) {
			if ( '__globals__' === $key ) {
				continue;
			}
			$base_key = preg_replace( '/_(tablet|mobile)$/', '', $key );
			if ( ! in_array( $key, $valid_keys, true ) && ! in_array( $base_key, $valid_keys, true ) ) {
				$unknown[] = $key;
			}
		}

		return $unknown;
	}

	/**
	 * Get the site's Global Colors (from the active Elementor Kit).
	 *
	 * @return array
	 */
	public static function get_global_colors() {
		$kit = self::get_kit();

		if ( ! $kit ) {
			return array();
		}

		$settings = $kit->get_settings_for_display();
		$colors   = array();

		foreach ( array( 'system_colors', 'custom_colors' ) as $key ) {
			if ( empty( $settings[ $key ] ) || ! is_array( $settings[ $key ] ) ) {
				continue;
			}
			foreach ( $settings[ $key ] as $c ) {
				$colors[] = array(
					'id'    => $c['_id'] ?? '',
					'title' => $c['title'] ?? '',
					'color' => $c['color'] ?? '',
				);
			}
		}

		return $colors;
	}

	/**
	 * Get the site's Global Fonts (from the active Elementor Kit).
	 *
	 * @return array
	 */
	public static function get_global_fonts() {
		$kit = self::get_kit();

		if ( ! $kit ) {
			return array();
		}

		$settings = $kit->get_settings_for_display();
		$fonts    = array();

		foreach ( array( 'system_typography', 'custom_typography' ) as $key ) {
			if ( empty( $settings[ $key ] ) || ! is_array( $settings[ $key ] ) ) {
				continue;
			}
			foreach ( $settings[ $key ] as $t ) {
				$fonts[] = array(
					'id'          => $t['_id'] ?? '',
					'title'       => $t['title'] ?? '',
					'font_family' => $t['typography_font_family'] ?? '',
				);
			}
		}

		return $fonts;
	}

	/**
	 * Get the site's active Elementor Kit document.
	 *
	 * @return \Elementor\Core\Kits\Documents\Kit|null
	 */
	public static function get_kit() {
		if ( ! self::is_active() || ! isset( \Elementor\Plugin::$instance->kits_manager ) ) {
			return null;
		}

		$kit_id = \Elementor\Plugin::$instance->kits_manager->get_active_id();
		if ( ! $kit_id ) {
			return null;
		}

		/*
		 * Bypass Elementor's document cache (Documents_Manager::get() caches by
		 * post ID with $from_cache = true by default). Without this, calling
		 * get_kit() more than once in the same request — e.g. updating one
		 * color then deleting another — reads a stale in-memory settings
		 * snapshot from before the earlier save(), silently discarding it.
		 */
		return \Elementor\Plugin::$instance->documents->get( $kit_id, false );
	}

	/**
	 * Write a single top-level key into the Kit's settings, without disturbing
	 * any other saved Kit setting.
	 *
	 * Elementor's Page_Settings_Manager::save_settings_to_db() REPLACES the
	 * entire `_elementor_page_settings` postmeta with whatever array it is
	 * given — it does not merge. Calling $kit->save(['settings' => [$key =>
	 * $value]]) directly would therefore silently wipe out every other saved
	 * Kit setting (other global colors/fonts, layout, custom CSS, etc). To
	 * avoid that, we read the RAW saved meta first (not the control-defaults-
	 * merged display settings), overwrite only $key, and save the full raw
	 * array back — the same pattern Elementor's own Kit::add_repeater_row()
	 * uses internally.
	 *
	 * @param \Elementor\Core\Kits\Documents\Kit $kit   Kit document.
	 * @param string                             $key   Top-level settings key to write.
	 * @param mixed                              $value New value for that key.
	 * @return true|WP_Error
	 */
	private static function save_kit_setting( $kit, $key, $value ) {
		$raw_settings = $kit->get_meta( '_elementor_page_settings' );
		if ( ! is_array( $raw_settings ) ) {
			$raw_settings = array();
		}

		$raw_settings[ $key ] = $value;

		// Document::save() returns false (and writes nothing) when the current
		// user may not edit the Kit — don't report that as a success.
		if ( ! $kit->save( array( 'settings' => $raw_settings ) ) ) {
			return new WP_Error(
				'dmcp_kit_save_failed',
				__( 'Elementor refused to save the change (the current user cannot edit the site Kit, or the Kit is locked).', 'digitalindo-mcp-claude' )
			);
		}

		return true;
	}

	/**
	 * Create a new global color, or update an existing one (system or custom) by ID.
	 *
	 * @param string|null $id    Existing color ID to update, or null to create a new one.
	 * @param string|null $title Color label. Required when creating.
	 * @param string      $color Hex color value.
	 * @return string|WP_Error The color's ID on success.
	 */
	public static function set_global_color( $id, $title, $color ) {
		$kit = self::get_kit();

		if ( ! $kit ) {
			return new WP_Error( 'dmcp_no_kit', __( 'No active Elementor Kit found.', 'digitalindo-mcp-claude' ) );
		}

		$settings      = $kit->get_settings_for_display();
		$system_colors = isset( $settings['system_colors'] ) && is_array( $settings['system_colors'] ) ? $settings['system_colors'] : array();
		$custom_colors = isset( $settings['custom_colors'] ) && is_array( $settings['custom_colors'] ) ? $settings['custom_colors'] : array();

		if ( $id ) {
			foreach ( $system_colors as $index => $c ) {
				if ( isset( $c['_id'] ) && $c['_id'] === $id ) {
					$system_colors[ $index ]['color'] = $color;
					if ( $title ) {
						$system_colors[ $index ]['title'] = $title;
					}
					$saved = self::save_kit_setting( $kit, 'system_colors', $system_colors );
					if ( is_wp_error( $saved ) ) {
						return $saved;
					}
					return $id;
				}
			}
			foreach ( $custom_colors as $index => $c ) {
				if ( isset( $c['_id'] ) && $c['_id'] === $id ) {
					$custom_colors[ $index ]['color'] = $color;
					if ( $title ) {
						$custom_colors[ $index ]['title'] = $title;
					}
					$saved = self::save_kit_setting( $kit, 'custom_colors', $custom_colors );
					if ( is_wp_error( $saved ) ) {
						return $saved;
					}
					return $id;
				}
			}
			return new WP_Error( 'dmcp_color_not_found', __( 'No global color found with that ID.', 'digitalindo-mcp-claude' ) );
		}

		if ( empty( $title ) ) {
			return new WP_Error( 'dmcp_title_required', __( 'title is required when creating a new global color.', 'digitalindo-mcp-claude' ) );
		}

		$new_id            = 'custom_' . self::generate_element_id();
		$custom_colors[]   = array(
			'_id'   => $new_id,
			'title' => $title,
			'color' => $color,
		);

		$saved = self::save_kit_setting( $kit, 'custom_colors', $custom_colors );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return $new_id;
	}

	/**
	 * Delete a custom global color by ID. The 4 default system colors
	 * (Primary/Secondary/Text/Accent) cannot be deleted, only updated.
	 *
	 * @param string $id Color ID.
	 * @return true|WP_Error
	 */
	public static function delete_global_color( $id ) {
		$kit = self::get_kit();

		if ( ! $kit ) {
			return new WP_Error( 'dmcp_no_kit', __( 'No active Elementor Kit found.', 'digitalindo-mcp-claude' ) );
		}

		$settings      = $kit->get_settings_for_display();
		$system_colors = isset( $settings['system_colors'] ) && is_array( $settings['system_colors'] ) ? $settings['system_colors'] : array();

		foreach ( $system_colors as $c ) {
			if ( isset( $c['_id'] ) && $c['_id'] === $id ) {
				return new WP_Error(
					'dmcp_cannot_delete_system_color',
					__( 'This is one of the 4 default system colors (Primary/Secondary/Text/Accent) and cannot be deleted — you can only update its value with elementor_set_global_color.', 'digitalindo-mcp-claude' )
				);
			}
		}

		$custom_colors = isset( $settings['custom_colors'] ) && is_array( $settings['custom_colors'] ) ? $settings['custom_colors'] : array();
		$filtered      = array_values(
			array_filter(
				$custom_colors,
				function ( $c ) use ( $id ) {
					return ! isset( $c['_id'] ) || $c['_id'] !== $id;
				}
			)
		);

		if ( count( $filtered ) === count( $custom_colors ) ) {
			return new WP_Error( 'dmcp_color_not_found', __( 'No custom global color found with that ID.', 'digitalindo-mcp-claude' ) );
		}

		$saved = self::save_kit_setting( $kit, 'custom_colors', $filtered );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return true;
	}

	/**
	 * Create a new global font, or update an existing one (system or custom) by ID.
	 *
	 * @param string|null $id          Existing font ID to update, or null to create a new one.
	 * @param string|null $title       Font label. Required when creating.
	 * @param string|null $font_family Font family name.
	 * @param int|null    $font_size   Font size in px.
	 * @param string|null $font_weight Font weight, e.g. "400", "700".
	 * @return string|WP_Error The font's ID on success.
	 */
	public static function set_global_font( $id, $title, $font_family, $font_size = null, $font_weight = null ) {
		$kit = self::get_kit();

		if ( ! $kit ) {
			return new WP_Error( 'dmcp_no_kit', __( 'No active Elementor Kit found.', 'digitalindo-mcp-claude' ) );
		}

		$settings          = $kit->get_settings_for_display();
		$system_typography = isset( $settings['system_typography'] ) && is_array( $settings['system_typography'] ) ? $settings['system_typography'] : array();
		$custom_typography = isset( $settings['custom_typography'] ) && is_array( $settings['custom_typography'] ) ? $settings['custom_typography'] : array();

		$apply_fields = function ( &$item ) use ( $title, $font_family, $font_size, $font_weight ) {
			if ( $title ) {
				$item['title'] = $title;
			}
			$item['typography_typography'] = 'custom';
			if ( $font_family ) {
				$item['typography_font_family'] = $font_family;
			}
			if ( $font_size ) {
				$item['typography_font_size'] = array(
					'unit' => 'px',
					'size' => $font_size,
				);
			}
			if ( $font_weight ) {
				$item['typography_font_weight'] = (string) $font_weight;
			}
		};

		if ( $id ) {
			foreach ( $system_typography as $index => $t ) {
				if ( isset( $t['_id'] ) && $t['_id'] === $id ) {
					$apply_fields( $system_typography[ $index ] );
					$saved = self::save_kit_setting( $kit, 'system_typography', $system_typography );
					if ( is_wp_error( $saved ) ) {
						return $saved;
					}
					return $id;
				}
			}
			foreach ( $custom_typography as $index => $t ) {
				if ( isset( $t['_id'] ) && $t['_id'] === $id ) {
					$apply_fields( $custom_typography[ $index ] );
					$saved = self::save_kit_setting( $kit, 'custom_typography', $custom_typography );
					if ( is_wp_error( $saved ) ) {
						return $saved;
					}
					return $id;
				}
			}
			return new WP_Error( 'dmcp_font_not_found', __( 'No global font found with that ID.', 'digitalindo-mcp-claude' ) );
		}

		if ( empty( $title ) || empty( $font_family ) ) {
			return new WP_Error( 'dmcp_fields_required', __( 'title and font_family are required when creating a new global font.', 'digitalindo-mcp-claude' ) );
		}

		$new_item = array(
			'_id'   => 'custom_' . self::generate_element_id(),
			'title' => $title,
		);
		$apply_fields( $new_item );

		$custom_typography[] = $new_item;
		$saved = self::save_kit_setting( $kit, 'custom_typography', $custom_typography );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return $new_item['_id'];
	}

	/**
	 * Delete a custom global font by ID. The 4 default system fonts
	 * (Primary/Secondary/Text/Accent) cannot be deleted, only updated.
	 *
	 * @param string $id Font ID.
	 * @return true|WP_Error
	 */
	public static function delete_global_font( $id ) {
		$kit = self::get_kit();

		if ( ! $kit ) {
			return new WP_Error( 'dmcp_no_kit', __( 'No active Elementor Kit found.', 'digitalindo-mcp-claude' ) );
		}

		$settings          = $kit->get_settings_for_display();
		$system_typography = isset( $settings['system_typography'] ) && is_array( $settings['system_typography'] ) ? $settings['system_typography'] : array();

		foreach ( $system_typography as $t ) {
			if ( isset( $t['_id'] ) && $t['_id'] === $id ) {
				return new WP_Error(
					'dmcp_cannot_delete_system_font',
					__( 'This is one of the 4 default system fonts (Primary/Secondary/Text/Accent) and cannot be deleted — you can only update it with elementor_set_global_font.', 'digitalindo-mcp-claude' )
				);
			}
		}

		$custom_typography = isset( $settings['custom_typography'] ) && is_array( $settings['custom_typography'] ) ? $settings['custom_typography'] : array();
		$filtered           = array_values(
			array_filter(
				$custom_typography,
				function ( $t ) use ( $id ) {
					return ! isset( $t['_id'] ) || $t['_id'] !== $id;
				}
			)
		);

		if ( count( $filtered ) === count( $custom_typography ) ) {
			return new WP_Error( 'dmcp_font_not_found', __( 'No custom global font found with that ID.', 'digitalindo-mcp-claude' ) );
		}

		$saved = self::save_kit_setting( $kit, 'custom_typography', $filtered );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return true;
	}

	/**
	 * Recursively convert a simplified structure node (from the MCP tool input)
	 * into a valid Elementor element, generating IDs along the way.
	 *
	 * @param array $node Simplified node: { type, widget_type?, settings?, globals?, children? }.
	 * @return array Elementor element.
	 */
	public static function build_tree_from_structure( array $node ) {
		$type = $node['type'] ?? 'container';

		$element = array(
			'id'       => self::generate_element_id(),
			'elType'   => $type,
			'settings' => isset( $node['settings'] ) && is_array( $node['settings'] ) ? $node['settings'] : array(),
			'elements' => array(),
		);

		if ( 'widget' === $type ) {
			$element['widgetType'] = $node['widget_type'] ?? '';
		}

		if ( ! empty( $node['globals'] ) && is_array( $node['globals'] ) ) {
			$element['settings']['__globals__'] = $node['globals'];
		}

		if ( ! empty( $node['children'] ) && is_array( $node['children'] ) ) {
			foreach ( $node['children'] as $child ) {
				$element['elements'][] = self::build_tree_from_structure( $child );
			}
		}

		return $element;
	}

	/**
	 * Extract common style patterns (spacing, button style, widget usage frequency)
	 * from a set of existing pages, as guidance for building visually-consistent new pages.
	 *
	 * @param int[] $post_ids Post IDs to analyze.
	 * @return array
	 */
	public static function extract_design_patterns( array $post_ids ) {
		$widget_freq   = array();
		$paddings      = array();
		$border_radii  = array();
		$button_colors = array();

		foreach ( $post_ids as $post_id ) {
			$data = self::get_data( $post_id );
			self::walk_for_patterns( $data, $widget_freq, $paddings, $border_radii, $button_colors );
		}

		arsort( $widget_freq );

		return array(
			'common_widgets'          => array_slice( array_keys( $widget_freq ), 0, 10 ),
			'common_section_padding'  => self::most_common( $paddings, 3 ),
			'common_button_radius'    => self::most_common( $border_radii, 3 ),
			'common_button_colors'    => self::most_common( $button_colors, 3 ),
		);
	}

	/**
	 * Recursive walker used by extract_design_patterns().
	 *
	 * @param array $elements      Element tree.
	 * @param array $widget_freq   Accumulator: widget_type => count.
	 * @param array $paddings      Accumulator: section/container padding values.
	 * @param array $radii         Accumulator: button border-radius values.
	 * @param array $colors        Accumulator: button background colors.
	 */
	private static function walk_for_patterns( array $elements, array &$widget_freq, array &$paddings, array &$radii, array &$colors ) {
		foreach ( $elements as $el ) {
			$type        = $el['elType'] ?? '';
			$widget_type = $el['widgetType'] ?? null;
			$settings    = $el['settings'] ?? array();

			if ( $widget_type ) {
				$widget_freq[ $widget_type ] = ( $widget_freq[ $widget_type ] ?? 0 ) + 1;
			}

			if ( in_array( $type, array( 'section', 'container' ), true ) && ! empty( $settings['padding']['size'] ) ) {
				$paddings[] = $settings['padding']['size'] . ( $settings['padding']['unit'] ?? 'px' );
			}

			if ( 'button' === $widget_type ) {
				if ( ! empty( $settings['border_radius']['size'] ) ) {
					$radii[] = $settings['border_radius']['size'] . ( $settings['border_radius']['unit'] ?? 'px' );
				}
				if ( ! empty( $settings['background_color'] ) ) {
					$colors[] = $settings['background_color'];
				}
			}

			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
				self::walk_for_patterns( $el['elements'], $widget_freq, $paddings, $radii, $colors );
			}
		}
	}

	/**
	 * Return the top N most frequent values from a list.
	 *
	 * @param array $values List of values.
	 * @param int   $top    Number of top values to return.
	 * @return array
	 */
	private static function most_common( array $values, $top = 1 ) {
		if ( empty( $values ) ) {
			return array();
		}

		$counts = array_count_values( $values );
		arsort( $counts );

		return array_slice( array_keys( $counts ), 0, $top );
	}
}
