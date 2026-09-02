<?php
/**
 * Elementor page-building tools for MCP — premium (Agency plan) feature.
 *
 * Discovery: elementor_get_page_structure, elementor_get_element_details,
 *            elementor_list_widget_types, elementor_get_widget_schema,
 *            elementor_list_global_styles, elementor_extract_design_patterns
 * Write:     elementor_update_widget_settings, elementor_insert_widget,
 *            elementor_insert_container, elementor_delete_element,
 *            elementor_build_page
 *
 * Widget settings are validated against Elementor's own live control registry
 * for the widget being edited — this covers core widgets, Elementor Pro, and
 * any third-party add-on widget currently active on the site, without this
 * plugin needing to hardcode per-widget schemas.
 *
 * Gated behind an active Agency-plan Freemius license. If Elementor is not
 * active, or the site does not have a qualifying license, every method here
 * returns an empty array so zero tools are registered.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles Elementor page structure read/write via MCP tools.
 */
class DMCP_Tools_Elementor {

	/**
	 * Whether Elementor is active and this site has a qualifying premium license.
	 *
	 * @return bool
	 */
	private function is_available() {
		if ( ! DMCP_Elementor_Helper::is_active() ) {
			return false;
		}

		if ( ! function_exists( 'dmcp_fs' ) ) {
			return false;
		}

		$available = dmcp_fs()->can_use_premium_code() && dmcp_fs()->is_plan( 'agency' );

		/**
		 * Filter whether Elementor tools should be registered.
		 * Only honored when WP_DEBUG is on, so this cannot be used to bypass
		 * licensing on a production site — it exists purely for local testing.
		 *
		 * @param bool $available Default availability based on license/plan.
		 */
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$available = (bool) apply_filters( 'dmcp_elementor_tools_available', $available );
		}

		return $available;
	}

	/**
	 * Return callable map: tool_name => callable.
	 *
	 * @return array
	 */
	public function get_tools() {
		if ( ! $this->is_available() ) {
			return array();
		}

		return array(
			'elementor_get_page_structure'      => array( $this, 'elementor_get_page_structure' ),
			'elementor_get_element_details'      => array( $this, 'elementor_get_element_details' ),
			'elementor_list_widget_types'         => array( $this, 'elementor_list_widget_types' ),
			'elementor_get_widget_schema'         => array( $this, 'elementor_get_widget_schema' ),
			'elementor_list_global_styles'        => array( $this, 'elementor_list_global_styles' ),
			'elementor_set_global_color'          => array( $this, 'elementor_set_global_color' ),
			'elementor_delete_global_color'       => array( $this, 'elementor_delete_global_color' ),
			'elementor_set_global_font'           => array( $this, 'elementor_set_global_font' ),
			'elementor_delete_global_font'        => array( $this, 'elementor_delete_global_font' ),
			'elementor_extract_design_patterns'   => array( $this, 'elementor_extract_design_patterns' ),
			'elementor_update_widget_settings'    => array( $this, 'elementor_update_widget_settings' ),
			'elementor_insert_widget'             => array( $this, 'elementor_insert_widget' ),
			'elementor_insert_container'          => array( $this, 'elementor_insert_container' ),
			'elementor_delete_element'            => array( $this, 'elementor_delete_element' ),
			'elementor_build_page'                => array( $this, 'elementor_build_page' ),
		);
	}

	/**
	 * Return MCP tool definitions (schema) for tools/list.
	 *
	 * @return array
	 */
	public function get_tool_definitions() {
		if ( ! $this->is_available() ) {
			return array();
		}

		$structure_node_description = 'A recursive node: { "type": "section|container|column|widget", "widget_type": "heading" (only when type=widget), "settings": {...}, "globals": {"setting_key":"globals/colors?id=xxx"} (optional), "children": [ ...same shape... ] }.';

		return array(
			array(
				'name'        => 'elementor_get_page_structure',
				'description' => 'Get a compact, readable tree of a page\'s Elementor structure — element IDs, widget types, and short content previews. Use this first to understand what\'s already on a page before editing it.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer', 'description' => 'Post ID.' ),
					),
					'required' => array( 'post_id' ),
				),
			),
			array(
				'name'        => 'elementor_get_element_details',
				'description' => 'Get the full settings JSON for one specific Elementor element (from an ID returned by elementor_get_page_structure). Use this before editing an element you need full detail on.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'    => array( 'type' => 'integer', 'description' => 'Post ID.' ),
						'element_id' => array( 'type' => 'string', 'description' => 'Element ID.' ),
					),
					'required' => array( 'post_id', 'element_id' ),
				),
			),
			array(
				'name'        => 'elementor_list_widget_types',
				'description' => 'List every Elementor widget type currently active on this site — core widgets, Elementor Pro, and any installed add-on (e.g. Essential Addons, Happy Addons). Use this to discover what\'s available before choosing a widget for new content.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => new stdClass(),
				),
			),
			array(
				'name'        => 'elementor_get_widget_schema',
				'description' => 'Get the live list of valid settings controls for a specific widget type — field names, types, defaults, and option choices. Introspected directly from Elementor\'s own control registry, so it is always accurate for whatever widget/add-on is installed. By default, excludes the ~150 shared "Advanced" tab controls (animation, transform, background, responsive visibility) present on every widget, keeping the result focused on the widget\'s own content/style fields — pass include_advanced=true to get those too. Call this before setting values on a widget you haven\'t used yet.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'widget_type'      => array( 'type' => 'string', 'description' => 'Widget type slug, e.g. "heading", "icon-box".' ),
						'include_advanced' => array( 'type' => 'boolean', 'description' => 'Include the shared Advanced-tab controls (animation, transform, background, etc). Default: false.' ),
					),
					'required' => array( 'widget_type' ),
				),
			),
			array(
				'name'        => 'elementor_list_global_styles',
				'description' => 'List the site\'s Global Colors and Global Fonts (from Elementor\'s Site Kit). Use the returned IDs with the "globals" parameter on write tools to bind a widget\'s color/typography to the site\'s brand instead of a hardcoded value.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => new stdClass(),
				),
			),
			array(
				'name'        => 'elementor_set_global_color',
				'description' => 'Create a new Global Color, or update an existing one (including the 4 default system colors: Primary/Secondary/Text/Accent) by ID. Omit "id" to create a new custom color. Changes apply site-wide wherever that color is bound via "globals".',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'id'    => array( 'type' => 'string', 'description' => 'Existing color ID to update (from elementor_list_global_styles). Omit to create a new color.' ),
						'title' => array( 'type' => 'string', 'description' => 'Color label, e.g. "Accent 2". Required when creating.' ),
						'color' => array( 'type' => 'string', 'description' => 'Hex color value, e.g. "#FF5733".' ),
					),
					'required' => array( 'color' ),
				),
			),
			array(
				'name'        => 'elementor_delete_global_color',
				'description' => 'Delete a custom Global Color by ID. The 4 default system colors (Primary/Secondary/Text/Accent) cannot be deleted, only updated via elementor_set_global_color.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'id' => array( 'type' => 'string', 'description' => 'Color ID (from elementor_list_global_styles).' ),
					),
					'required' => array( 'id' ),
				),
			),
			array(
				'name'        => 'elementor_set_global_font',
				'description' => 'Create a new Global Font, or update an existing one (including the 4 default system fonts: Primary/Secondary/Text/Accent) by ID. Omit "id" to create a new custom font. Changes apply site-wide wherever that font is bound via "globals".',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'id'          => array( 'type' => 'string', 'description' => 'Existing font ID to update (from elementor_list_global_styles). Omit to create a new font.' ),
						'title'       => array( 'type' => 'string', 'description' => 'Font label, e.g. "Heading Font". Required when creating.' ),
						'font_family' => array( 'type' => 'string', 'description' => 'Font family name, e.g. "Poppins". Required when creating.' ),
						'font_size'   => array( 'type' => 'integer', 'description' => 'Font size in px.' ),
						'font_weight' => array( 'type' => 'string', 'description' => 'Font weight, e.g. "400", "700".' ),
					),
					'required' => array(),
				),
			),
			array(
				'name'        => 'elementor_delete_global_font',
				'description' => 'Delete a custom Global Font by ID. The 4 default system fonts (Primary/Secondary/Text/Accent) cannot be deleted, only updated via elementor_set_global_font.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'id' => array( 'type' => 'string', 'description' => 'Font ID (from elementor_list_global_styles).' ),
					),
					'required' => array( 'id' ),
				),
			),
			array(
				'name'        => 'elementor_extract_design_patterns',
				'description' => 'Analyze a set of existing pages built with Elementor and return their common style patterns — most-used widgets, typical section padding, button border-radius, and button colors. Use this before building a NEW page so its styling matches the site\'s established conventions, even though the new page\'s layout/content should be freshly designed for its own purpose (do not copy the structure wholesale).',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_ids' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'IDs of existing Elementor pages to analyze (2-3 recommended).' ),
					),
					'required' => array( 'post_ids' ),
				),
			),
			array(
				'name'        => 'elementor_update_widget_settings',
				'description' => 'Update an existing element\'s settings (partial merge, not a full replace). Settings are checked against the widget\'s live schema; unrecognized keys are applied anyway but flagged as a warning. Automatically clears Elementor\'s CSS cache so changes are visible immediately.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'    => array( 'type' => 'integer', 'description' => 'Post ID.' ),
						'element_id' => array( 'type' => 'string', 'description' => 'Element ID (from elementor_get_page_structure).' ),
						'settings'   => array( 'type' => 'object', 'description' => 'Settings to merge in, e.g. {"title": "New heading text"}.' ),
						'globals'    => array( 'type' => 'object', 'description' => 'Optional: bind specific settings to Global Colors/Fonts, e.g. {"title_color": "globals/colors?id=<id from elementor_list_global_styles>"}.' ),
					),
					'required' => array( 'post_id', 'element_id' ),
				),
			),
			array(
				'name'        => 'elementor_insert_widget',
				'description' => 'Insert a new widget into an existing container/column/section on a page. The element ID is generated automatically.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'     => array( 'type' => 'integer', 'description' => 'Post ID.' ),
						'parent_id'   => array( 'type' => 'string', 'description' => 'ID of the container/column/section to insert into. Omit to insert at the page\'s top level (container-mode sites only).' ),
						'widget_type' => array( 'type' => 'string', 'description' => 'Widget type slug (see elementor_list_widget_types).' ),
						'settings'    => array( 'type' => 'object', 'description' => 'Widget settings (see elementor_get_widget_schema for valid fields).' ),
						'globals'     => array( 'type' => 'object', 'description' => 'Optional: bind settings to Global Colors/Fonts.' ),
						'index'       => array( 'type' => 'integer', 'description' => 'Position among siblings. Default: append at the end.' ),
					),
					'required' => array( 'post_id', 'widget_type' ),
				),
			),
			array(
				'name'        => 'elementor_insert_container',
				'description' => 'Insert a new structural container (Section+Columns, or a flex Container, depending on what this site uses) to hold new widgets. Use this before elementor_insert_widget when you need a new row/section that doesn\'t exist yet.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'   => array( 'type' => 'integer', 'description' => 'Post ID.' ),
						'parent_id' => array( 'type' => 'string', 'description' => 'ID of the parent container to nest inside. Omit to insert at the page\'s top level.' ),
						'columns'   => array( 'type' => 'integer', 'description' => 'Number of equal-width columns to create inside. Default: 1.' ),
						'settings'  => array( 'type' => 'object', 'description' => 'Settings for the new section/container (e.g. padding).' ),
						'index'     => array( 'type' => 'integer', 'description' => 'Position among siblings. Default: append at the end.' ),
					),
					'required' => array( 'post_id' ),
				),
			),
			array(
				'name'        => 'elementor_delete_element',
				'description' => 'Delete an element (and any children it contains) from a page.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'    => array( 'type' => 'integer', 'description' => 'Post ID.' ),
						'element_id' => array( 'type' => 'string', 'description' => 'Element ID to delete.' ),
					),
					'required' => array( 'post_id', 'element_id' ),
				),
			),
			array(
				'name'        => 'elementor_build_page',
				'description' => 'Build (or completely replace) a page\'s Elementor content in one call, from a nested structure you construct. Validates every widget type and its settings before writing anything — if an unknown widget type is used, nothing is saved. This REPLACES any existing Elementor content on the post, so use it on a freshly-created empty page (see create_post), not an existing page you want to preserve. ' . $structure_node_description,
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'   => array( 'type' => 'integer', 'description' => 'Post ID (should be an empty/new page — see create_post).' ),
						'structure' => array( 'type' => 'array', 'items' => array( 'type' => 'object' ), 'description' => 'Array of top-level structure nodes. ' . $structure_node_description ),
					),
					'required' => array( 'post_id', 'structure' ),
				),
			),
		);
	}

	// -------------------------------------------------------------------------
	// Discovery
	// -------------------------------------------------------------------------

	/**
	 * Get a compact tree summary of a page's Elementor structure.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function elementor_get_page_structure( $args ) {
		if ( empty( $args['post_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );

		if ( ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}

		$data = DMCP_Elementor_Helper::get_data( $post_id );

		if ( empty( $data ) ) {
			return DMCP_MCP_Server::tool_success( __( 'This post has no Elementor data (not built with Elementor, or currently empty).', 'digitalindo-mcp-claude' ) );
		}

		$summary = '';
		foreach ( $data as $el ) {
			$summary .= DMCP_Elementor_Helper::summarize_element( $el );
		}

		return DMCP_MCP_Server::tool_success( $summary );
	}

	/**
	 * Get full settings JSON for a single element.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function elementor_get_element_details( $args ) {
		if ( empty( $args['post_id'] ) || empty( $args['element_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id and element_id are required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id    = absint( $args['post_id'] );
		$element_id = sanitize_text_field( $args['element_id'] );
		$data       = DMCP_Elementor_Helper::get_data( $post_id );

		$element =& DMCP_Elementor_Helper::find_element_ref( $data, $element_id );

		if ( null === $element ) {
			return DMCP_MCP_Server::tool_error( __( 'element_id not found on this page.', 'digitalindo-mcp-claude' ) );
		}

		$copy = $element;
		unset( $copy['elements'] );

		return DMCP_MCP_Server::tool_success( wp_json_encode( $copy, JSON_PRETTY_PRINT ) );
	}

	/**
	 * List all active widget types.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function elementor_list_widget_types( $args ) {
		$widgets = DMCP_Elementor_Helper::get_all_widget_types();

		if ( empty( $widgets ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No widgets found.', 'digitalindo-mcp-claude' ) );
		}

		$lines = array();
		foreach ( $widgets as $w ) {
			$lines[] = sprintf( '%s — "%s" (%s)', $w['name'], $w['title'], implode( ', ', $w['categories'] ) );
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	/**
	 * Get a widget type's live control schema.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function elementor_get_widget_schema( $args ) {
		if ( empty( $args['widget_type'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'widget_type is required.', 'digitalindo-mcp-claude' ) );
		}

		$schema = DMCP_Elementor_Helper::get_widget_schema( sanitize_key( $args['widget_type'] ), ! empty( $args['include_advanced'] ) );

		if ( is_wp_error( $schema ) ) {
			return DMCP_MCP_Server::tool_error( $schema->get_error_message() );
		}

		if ( empty( $schema ) ) {
			return DMCP_MCP_Server::tool_success( __( 'This widget has no configurable settings controls.', 'digitalindo-mcp-claude' ) );
		}

		$lines = array();
		foreach ( $schema as $c ) {
			$opts    = $c['options'] ? ' [' . implode( '|', $c['options'] ) . ']' : '';
			$default = is_scalar( $c['default'] ) ? $c['default'] : wp_json_encode( $c['default'] );
			$lines[] = sprintf( '%s (%s)%s — default: %s', $c['name'], $c['type'], $opts, $default );
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	/**
	 * List the site's Global Colors and Global Fonts.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function elementor_list_global_styles( $args ) {
		$colors = DMCP_Elementor_Helper::get_global_colors();
		$fonts  = DMCP_Elementor_Helper::get_global_fonts();

		$lines   = array( 'Global Colors:' );
		foreach ( $colors as $c ) {
			$lines[] = sprintf( '  [%s] %s = %s', $c['id'], $c['title'], $c['color'] );
		}

		$lines[] = '';
		$lines[] = 'Global Fonts:';
		foreach ( $fonts as $f ) {
			$lines[] = sprintf( '  [%s] %s = %s', $f['id'], $f['title'], $f['font_family'] );
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	/**
	 * Create or update a Global Color.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function elementor_set_global_color( $args ) {
		if ( empty( $args['color'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'color is required.', 'digitalindo-mcp-claude' ) );
		}

		$id    = ! empty( $args['id'] ) ? sanitize_text_field( $args['id'] ) : null;
		$title = ! empty( $args['title'] ) ? sanitize_text_field( $args['title'] ) : null;
		$color = sanitize_text_field( $args['color'] );

		$result = DMCP_Elementor_Helper::set_global_color( $id, $title, $color );

		if ( is_wp_error( $result ) ) {
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: color ID, 2: hex color value */
				__( "Global color saved.\nID: %1\$s\nColor: %2\$s", 'digitalindo-mcp-claude' ),
				$result,
				$color
			)
		);
	}

	/**
	 * Delete a custom Global Color.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function elementor_delete_global_color( $args ) {
		if ( empty( $args['id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'id is required.', 'digitalindo-mcp-claude' ) );
		}

		$result = DMCP_Elementor_Helper::delete_global_color( sanitize_text_field( $args['id'] ) );

		if ( is_wp_error( $result ) ) {
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf( /* translators: %s: color ID */ __( 'Global color %s deleted.', 'digitalindo-mcp-claude' ), sanitize_text_field( $args['id'] ) )
		);
	}

	/**
	 * Create or update a Global Font.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function elementor_set_global_font( $args ) {
		$id          = ! empty( $args['id'] ) ? sanitize_text_field( $args['id'] ) : null;
		$title       = ! empty( $args['title'] ) ? sanitize_text_field( $args['title'] ) : null;
		$font_family = ! empty( $args['font_family'] ) ? sanitize_text_field( $args['font_family'] ) : null;
		$font_size   = isset( $args['font_size'] ) ? absint( $args['font_size'] ) : null;
		$font_weight = ! empty( $args['font_weight'] ) ? sanitize_text_field( $args['font_weight'] ) : null;

		$result = DMCP_Elementor_Helper::set_global_font( $id, $title, $font_family, $font_size, $font_weight );

		if ( is_wp_error( $result ) ) {
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf( /* translators: %s: font ID */ __( 'Global font saved. ID: %s', 'digitalindo-mcp-claude' ), $result )
		);
	}

	/**
	 * Delete a custom Global Font.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function elementor_delete_global_font( $args ) {
		if ( empty( $args['id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'id is required.', 'digitalindo-mcp-claude' ) );
		}

		$result = DMCP_Elementor_Helper::delete_global_font( sanitize_text_field( $args['id'] ) );

		if ( is_wp_error( $result ) ) {
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf( /* translators: %s: font ID */ __( 'Global font %s deleted.', 'digitalindo-mcp-claude' ), sanitize_text_field( $args['id'] ) )
		);
	}

	/**
	 * Extract common style patterns from existing pages.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function elementor_extract_design_patterns( $args ) {
		if ( empty( $args['post_ids'] ) || ! is_array( $args['post_ids'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_ids (array) is required.', 'digitalindo-mcp-claude' ) );
		}

		$post_ids = array_map( 'absint', $args['post_ids'] );
		$patterns = DMCP_Elementor_Helper::extract_design_patterns( $post_ids );

		$lines   = array();
		$lines[] = 'Most-used widgets on these pages: ' . ( $patterns['common_widgets'] ? implode( ', ', $patterns['common_widgets'] ) : '(none found)' );
		$lines[] = 'Common section/container padding: ' . ( $patterns['common_section_padding'] ? implode( ', ', $patterns['common_section_padding'] ) : '(none found)' );
		$lines[] = 'Common button border-radius: ' . ( $patterns['common_button_radius'] ? implode( ', ', $patterns['common_button_radius'] ) : '(none found)' );
		$lines[] = 'Common button colors: ' . ( $patterns['common_button_colors'] ? implode( ', ', $patterns['common_button_colors'] ) : '(none found)' );
		$lines[] = '';
		$lines[] = 'Use this as style guidance (colors, spacing, widget vocabulary) — design the new page\'s own layout and content freshly for its purpose, do not copy structure wholesale.';

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	// -------------------------------------------------------------------------
	// Write
	// -------------------------------------------------------------------------

	/**
	 * Update an existing element's settings (partial merge).
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function elementor_update_widget_settings( $args ) {
		if ( empty( $args['post_id'] ) || empty( $args['element_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id and element_id are required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id    = absint( $args['post_id'] );
		$element_id = sanitize_text_field( $args['element_id'] );

		$data = DMCP_Elementor_Helper::get_data( $post_id );

		if ( empty( $data ) ) {
			return DMCP_MCP_Server::tool_error( __( 'No Elementor data found for this post.', 'digitalindo-mcp-claude' ) );
		}

		$element =& DMCP_Elementor_Helper::find_element_ref( $data, $element_id );

		if ( null === $element ) {
			return DMCP_MCP_Server::tool_error( __( 'element_id not found on this page.', 'digitalindo-mcp-claude' ) );
		}

		$new_settings = isset( $args['settings'] ) && is_array( $args['settings'] ) ? $args['settings'] : array();
		$widget_type  = $element['widgetType'] ?? '';
		$unknown      = $widget_type ? DMCP_Elementor_Helper::validate_settings( $widget_type, $new_settings ) : array();

		if ( ! isset( $element['settings'] ) || ! is_array( $element['settings'] ) ) {
			$element['settings'] = array();
		}
		$element['settings'] = array_merge( $element['settings'], $new_settings );

		if ( ! empty( $args['globals'] ) && is_array( $args['globals'] ) ) {
			if ( ! isset( $element['settings']['__globals__'] ) || ! is_array( $element['settings']['__globals__'] ) ) {
				$element['settings']['__globals__'] = array();
			}
			$element['settings']['__globals__'] = array_merge( $element['settings']['__globals__'], $args['globals'] );
		}

		DMCP_Elementor_Helper::save_data( $post_id, $data );

		$warning = empty( $unknown )
			? ''
			: "\nWarning — unrecognized settings keys were applied anyway: " . implode( ', ', $unknown );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: element ID, 2: post ID */
				__( 'Element %1$s updated on post %2$d.', 'digitalindo-mcp-claude' ),
				$element_id,
				$post_id
			) . $warning
		);
	}

	/**
	 * Insert a new widget into an existing container.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function elementor_insert_widget( $args ) {
		if ( empty( $args['post_id'] ) || empty( $args['widget_type'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id and widget_type are required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );

		if ( ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}

		$widget_type = sanitize_key( $args['widget_type'] );
		$schema      = DMCP_Elementor_Helper::get_widget_schema( $widget_type );

		if ( is_wp_error( $schema ) ) {
			return DMCP_MCP_Server::tool_error( $schema->get_error_message() );
		}

		$settings = isset( $args['settings'] ) && is_array( $args['settings'] ) ? $args['settings'] : array();
		$unknown  = DMCP_Elementor_Helper::validate_settings( $widget_type, $settings );

		if ( ! empty( $args['globals'] ) && is_array( $args['globals'] ) ) {
			$settings['__globals__'] = $args['globals'];
		}

		$new_element = array(
			'id'         => DMCP_Elementor_Helper::generate_element_id(),
			'elType'     => 'widget',
			'widgetType' => $widget_type,
			'settings'   => $settings,
			'elements'   => array(),
		);

		$data = DMCP_Elementor_Helper::get_data( $post_id );

		if ( ! empty( $args['parent_id'] ) ) {
			$parent_id = sanitize_text_field( $args['parent_id'] );
			$parent    =& DMCP_Elementor_Helper::find_element_ref( $data, $parent_id );

			if ( null === $parent ) {
				return DMCP_MCP_Server::tool_error( __( 'parent_id not found on this page.', 'digitalindo-mcp-claude' ) );
			}
			if ( ! isset( $parent['elements'] ) || ! is_array( $parent['elements'] ) ) {
				$parent['elements'] = array();
			}
			$index = isset( $args['index'] ) ? absint( $args['index'] ) : count( $parent['elements'] );
			array_splice( $parent['elements'], $index, 0, array( $new_element ) );
		} else {
			$index = isset( $args['index'] ) ? absint( $args['index'] ) : count( $data );
			array_splice( $data, $index, 0, array( $new_element ) );
		}

		DMCP_Elementor_Helper::save_data( $post_id, $data );

		$warning = empty( $unknown )
			? ''
			: "\nWarning — unrecognized settings keys were applied anyway: " . implode( ', ', $unknown );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: element ID, 2: widget type, 3: post ID */
				__( "Widget inserted.\nElement ID: %1\$s\nWidget type: %2\$s\nPost: %3\$d", 'digitalindo-mcp-claude' ),
				$new_element['id'],
				$widget_type,
				$post_id
			) . $warning
		);
	}

	/**
	 * Insert a new structural container (section+columns, or a flex container).
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function elementor_insert_container( $args ) {
		if ( empty( $args['post_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );

		if ( ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}

		$use_container = DMCP_Elementor_Helper::uses_container_experiment();
		$columns       = isset( $args['columns'] ) ? max( 1, absint( $args['columns'] ) ) : 1;
		$settings      = isset( $args['settings'] ) && is_array( $args['settings'] ) ? $args['settings'] : array();

		if ( $use_container ) {
			$new_element = array(
				'id'       => DMCP_Elementor_Helper::generate_element_id(),
				'elType'   => 'container',
				'settings' => array_merge( array( 'flex_direction' => 'row' ), $settings ),
				'elements' => array(),
			);
			for ( $i = 0; $i < $columns; $i++ ) {
				$new_element['elements'][] = array(
					'id'       => DMCP_Elementor_Helper::generate_element_id(),
					'elType'   => 'container',
					'settings' => array( '_column_size' => (int) round( 100 / $columns ) ),
					'elements' => array(),
				);
			}
		} else {
			$new_element = array(
				'id'       => DMCP_Elementor_Helper::generate_element_id(),
				'elType'   => 'section',
				'settings' => $settings,
				'elements' => array(),
			);
			for ( $i = 0; $i < $columns; $i++ ) {
				$new_element['elements'][] = array(
					'id'       => DMCP_Elementor_Helper::generate_element_id(),
					'elType'   => 'column',
					'settings' => array( '_column_size' => (int) round( 100 / $columns ) ),
					'elements' => array(),
				);
			}
		}

		$data = DMCP_Elementor_Helper::get_data( $post_id );

		if ( ! empty( $args['parent_id'] ) ) {
			$parent_id = sanitize_text_field( $args['parent_id'] );
			$parent    =& DMCP_Elementor_Helper::find_element_ref( $data, $parent_id );

			if ( null === $parent ) {
				return DMCP_MCP_Server::tool_error( __( 'parent_id not found on this page.', 'digitalindo-mcp-claude' ) );
			}
			if ( ! isset( $parent['elements'] ) || ! is_array( $parent['elements'] ) ) {
				$parent['elements'] = array();
			}
			$index = isset( $args['index'] ) ? absint( $args['index'] ) : count( $parent['elements'] );
			array_splice( $parent['elements'], $index, 0, array( $new_element ) );
		} else {
			$index = isset( $args['index'] ) ? absint( $args['index'] ) : count( $data );
			array_splice( $data, $index, 0, array( $new_element ) );
		}

		DMCP_Elementor_Helper::save_data( $post_id, $data );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: element ID, 2: element type, 3: number of columns, 4: post ID */
				__( "Container inserted.\nElement ID: %1\$s\nType: %2\$s\nColumns: %3\$d\nPost: %4\$d", 'digitalindo-mcp-claude' ),
				$new_element['id'],
				$new_element['elType'],
				$columns,
				$post_id
			)
		);
	}

	/**
	 * Delete an element and its children.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function elementor_delete_element( $args ) {
		if ( empty( $args['post_id'] ) || empty( $args['element_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id and element_id are required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id    = absint( $args['post_id'] );
		$element_id = sanitize_text_field( $args['element_id'] );

		$data = DMCP_Elementor_Helper::get_data( $post_id );

		if ( empty( $data ) ) {
			return DMCP_MCP_Server::tool_error( __( 'No Elementor data found for this post.', 'digitalindo-mcp-claude' ) );
		}

		$deleted = DMCP_Elementor_Helper::delete_element( $data, $element_id );

		if ( ! $deleted ) {
			return DMCP_MCP_Server::tool_error( __( 'element_id not found on this page.', 'digitalindo-mcp-claude' ) );
		}

		DMCP_Elementor_Helper::save_data( $post_id, $data );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: element ID, 2: post ID */
				__( 'Element %1$s deleted from post %2$d.', 'digitalindo-mcp-claude' ),
				$element_id,
				$post_id
			)
		);
	}

	/**
	 * Build (replace) a page's entire Elementor content from a nested structure.
	 * All-or-nothing: if any widget_type in the structure doesn't exist, nothing is saved.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function elementor_build_page( $args ) {
		if ( empty( $args['post_id'] ) || empty( $args['structure'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id and structure are required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );

		if ( ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}

		$structure = $args['structure'];

		if ( ! is_array( $structure ) ) {
			return DMCP_MCP_Server::tool_error( __( 'structure must be an array of top-level nodes.', 'digitalindo-mcp-claude' ) );
		}

		$warnings = array();
		$errors   = array();
		$this->validate_structure_recursive( $structure, $warnings, $errors );

		if ( ! empty( $errors ) ) {
			return DMCP_MCP_Server::tool_error(
				__( "Nothing was saved — the structure contains unknown widget types:\n", 'digitalindo-mcp-claude' ) . implode( "\n", $errors )
			);
		}

		$tree = array();
		foreach ( $structure as $node ) {
			$tree[] = DMCP_Elementor_Helper::build_tree_from_structure( $node );
		}

		DMCP_Elementor_Helper::save_data( $post_id, $tree );

		$warning_text = empty( $warnings )
			? ''
			: "\n\nWarnings (unrecognized settings keys, applied anyway):\n" . implode( "\n", $warnings );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: post ID, 2: number of top-level elements */
				__( "Elementor page built successfully on post %1\$d.\nTop-level elements: %2\$d", 'digitalindo-mcp-claude' ),
				$post_id,
				count( $tree )
			) . $warning_text
		);
	}

	/**
	 * Recursively pre-validate a structure before writing anything.
	 *
	 * @param array $nodes    Structure nodes.
	 * @param array $warnings Accumulator: soft warnings (unrecognized setting keys).
	 * @param array $errors   Accumulator: hard errors (unknown widget types) — blocks the save.
	 */
	private function validate_structure_recursive( array $nodes, array &$warnings, array &$errors ) {
		foreach ( $nodes as $node ) {
			if ( 'widget' === ( $node['type'] ?? '' ) ) {
				$widget_type = $node['widget_type'] ?? '';
				$schema      = $widget_type ? DMCP_Elementor_Helper::get_widget_schema( $widget_type ) : new WP_Error( 'empty', '' );

				if ( is_wp_error( $schema ) ) {
					/* translators: %s: widget type slug */
					$errors[] = sprintf( __( 'Unknown widget_type: "%s"', 'digitalindo-mcp-claude' ), $widget_type );
					continue;
				}

				$unknown = DMCP_Elementor_Helper::validate_settings( $widget_type, isset( $node['settings'] ) && is_array( $node['settings'] ) ? $node['settings'] : array() );
				if ( ! empty( $unknown ) ) {
					$warnings[] = sprintf( '%s: %s', $widget_type, implode( ', ', $unknown ) );
				}
			}

			if ( ! empty( $node['children'] ) && is_array( $node['children'] ) ) {
				$this->validate_structure_recursive( $node['children'], $warnings, $errors );
			}
		}
	}
}
