<?php
/**
 * Design guide + section recipe tools for Elementor — premium (Agency plan).
 *
 * get_design_guide            read the site's saved design guide and live palette
 * set_design_guide            save/merge the guide (admin only; previous version is kept)
 * elementor_list_recipes      list the section recipes and their content slots
 * elementor_build_from_recipes  lay out sections from recipes with the site's own
 *                             colours, fonts and spacing (undoable, all-or-nothing)
 *
 * Gated exactly like the other Elementor tools: Elementor active + Agency plan.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Design guide and recipe tools.
 */
class DMCP_Tools_Design {

	/**
	 * Same availability rule as DMCP_Tools_Elementor.
	 *
	 * @return bool
	 */
	private function is_available() {
		if ( ! DMCP_Elementor_Helper::is_active() || ! function_exists( 'dmcp_fs' ) ) {
			return false;
		}

		$available = dmcp_fs()->can_use_premium_code() && dmcp_fs()->is_plan( 'agency' );

		// Test-only override, honoured only with WP_DEBUG (same filter as the other Elementor tools).
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$available = (bool) apply_filters( 'dmcp_elementor_tools_available', $available );
		}

		return $available;
	}

	/**
	 * Tool name => callable.
	 *
	 * @return array
	 */
	public function get_tools() {
		if ( ! $this->is_available() ) {
			return array();
		}

		return array(
			'get_design_guide'             => array( $this, 'get_design_guide' ),
			'set_design_guide'             => array( $this, 'set_design_guide' ),
			'elementor_list_recipes'       => array( $this, 'elementor_list_recipes' ),
			'elementor_build_from_recipes' => array( $this, 'elementor_build_from_recipes' ),
			'elementor_search_icons'       => array( $this, 'elementor_search_icons' ),
			'elementor_analyze_style'      => array( $this, 'elementor_analyze_style' ),
		);
	}

	/**
	 * Tool definitions for tools/list.
	 *
	 * @return array
	 */
	public function get_tool_definitions() {
		if ( ! $this->is_available() ) {
			return array();
		}

		$token_lines = array();
		foreach ( DMCP_Design::token_defs() as $key => $def ) {
			$token_lines[] = $key . ' (' . $def[4] . ')';
		}

		return array(
			array(
				'name'        => 'get_design_guide',
				'description' => 'Read this site\'s design guide BEFORE building or restyling any page: brand, tone of voice, do/don\'t rules, layout tokens (section padding, content width, gaps, corner radius, button style) and which Elementor Global Colors/Fonts play which role. Returns the saved guide plus the live palette and fonts it resolves to. If no guide is saved it says so and returns sensible defaults — then consider asking the user about brand and tone and saving them with set_design_guide.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => new stdClass(),
				),
			),
			array(
				'name'        => 'set_design_guide',
				'description' => 'Save or update the site\'s design guide (administrators only). Only the fields you pass are changed; pass null/empty to clear one. The previous version is kept and can be brought back with restore_previous. This only stores guidance — it never changes any page.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'brand'            => array( 'type' => 'string', 'description' => 'Brand / site name as it should appear in copy.' ),
						'summary'          => array( 'type' => 'string', 'description' => 'What the business does and for whom (1–3 sentences).' ),
						'voice'            => array( 'type' => 'string', 'description' => 'Tone of voice and language, e.g. "Friendly, plain Indonesian, no jargon, address the reader as Anda".' ),
						'dos'              => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'Up to 15 short rules to follow.' ),
						'donts'            => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'Up to 15 short things to avoid.' ),
						'notes'            => array( 'type' => 'string', 'description' => 'Anything else worth remembering (max 4000 chars).' ),
						'tokens'           => array( 'type' => 'object', 'description' => 'Layout tokens. Allowed: ' . implode( '; ', $token_lines ) . '.' ),
						'palette'          => array( 'type' => 'object', 'description' => 'Map a role to an existing Global Color ID (see elementor_list_global_styles). Roles: ' . implode( ', ', DMCP_Design::ROLES ) . '. Roles not mapped are found by Global Color title (e.g. a color titled "Surface") or computed from the primary/text colours.' ),
						'fonts'            => array( 'type' => 'object', 'description' => '{"heading":"<Global Font ID>","body":"<Global Font ID>"}. Defaults: the kit\'s Primary (headings) and Text (body) fonts.' ),
						'reset'            => array( 'type' => 'boolean', 'description' => 'Replace the whole guide with what you pass instead of merging.' ),
						'restore_previous' => array( 'type' => 'boolean', 'description' => 'Bring back the version saved before the last change (call again to redo). Pass alone.' ),
					),
				),
			),
			array(
				'name'        => 'elementor_list_recipes',
				'description' => 'List the section recipes (hero, features, cards, split, steps, stats, testimonials, pricing, faq, cta) with their content slots (* = required). Use before elementor_build_from_recipes.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => new stdClass(),
				),
			),
			array(
				'name'        => 'elementor_build_from_recipes',
				'description' => 'Build page sections from recipes: you supply the words (and images), the plugin lays them out using the site\'s design guide and binds every colour/font that matches a Global Color/Font to it, so the page follows the site palette and changes with it. Works on Elementor 3/4 Flexbox containers ("classic") or Elementor 4 atomic elements. All-or-nothing and undoable (undo_activity). Call get_design_guide and elementor_list_recipes first. Default mode is append (adds below what is already there); use replace only when asked to rebuild the page. Use one H1 per page: the hero uses H1 unless heading_level is 2.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'  => array( 'type' => 'integer', 'description' => 'Post/page ID.' ),
						'sections' => array(
							'type'        => 'array',
							'description' => 'Sections in page order, each { "recipe": "hero", "content": { …slots… } }.',
							'items'       => array(
								'type'       => 'object',
								'properties' => array(
									'recipe'  => array( 'type' => 'string', 'description' => 'Recipe name from elementor_list_recipes.' ),
									'content' => array( 'type' => 'object', 'description' => 'Slot values for this recipe.' ),
								),
								'required'   => array( 'recipe', 'content' ),
							),
						),
						'mode'     => array( 'type' => 'string', 'enum' => array( 'append', 'prepend', 'replace' ), 'description' => 'append (default): after existing content; prepend: before it; replace: discard existing content.' ),
						'flavor'   => array( 'type' => 'string', 'enum' => array( 'auto', 'classic', 'atomic' ), 'description' => 'auto (default): match the page; empty page → Flexbox containers if available, else atomic. classic = Flexbox/Grid containers + core widgets; atomic = Elementor 4 atomic elements.' ),
						'widgets'  => array( 'type' => 'string', 'enum' => array( 'native', 'basic', 'addon' ), 'description' => 'native (default): use Elementor\'s own Icon Box, Icon List, Counter, Testimonial and Accordion widgets where the site has them (what a human Elementor user would reach for, easy to edit in the panel). basic: only heading/text/button/image in containers. addon: where Talindo Addons for Elementor is active, use its Feature Box (features), Counter Up (stats), Stack Accordion (faq) and Pricing Table (pricing), classic flavour only; anything it has no fitting widget for stays native. Use it only when the user asks for it or the saved guide says so: pages built this way show nothing for those widgets if the add-on is later deactivated.' ),
						'style'    => array( 'type' => 'object', 'description' => 'One-off style for THIS build only (not saved): { "tokens": {…as in set_design_guide…}, "palette": { role: Global Color ID or "#hex" }, "fonts": { "heading": Global Font ID or family name, "body": … } }. Use it to follow another page or site (see elementor_analyze_style), or to try a look without changing the saved guide.' ),
						'dry_run'  => array( 'type' => 'boolean', 'description' => 'Check the content and report what would be built without saving anything.' ),
					),
					'required'   => array( 'post_id', 'sections' ),
				),
			),
			array(
				'name'        => 'elementor_analyze_style',
				'description' => 'Read the visual style of existing Elementor page(s) of THIS site (colours and which Global Color they are, fonts, section padding, content width, gaps, corner radius, button look, which widgets are used) and return a suggested_style. Use it when the user says "make it look like the page /about/": pass that suggested_style as `style` to elementor_build_from_recipes (one build) or its tokens/palette to set_design_guide (permanent). Read-only. It cannot read other websites: for a foreign URL look at the page yourself (browser, screenshot, or the HTML) and pass the colours/fonts/spacing you saw as `style`.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer', 'description' => 'Page/post ID to read.' ),
						'url'     => array( 'type' => 'string', 'description' => 'Permalink of a page on this site (alternative to post_id).' ),
						'post_ids' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Up to 5 pages to read together (e.g. home + about) for a more reliable result.' ),
					),
				),
			),
			array(
				'name'        => 'elementor_search_icons',
				'description' => 'Search Elementor\'s icon library (Font Awesome solid/regular/brands and eicons) by keyword, e.g. "shield", "phone", "whatsapp", "truck", "calendar". Returns exact names you can use as the "icon" of recipe items, e.g. "fas fa-shield-alt". Names that are not in this library are refused when building, so search first when unsure. Read-only.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'query'   => array( 'type' => 'string', 'description' => 'One or more keywords (English works best: icon names are English).' ),
						'library' => array( 'type' => 'string', 'enum' => array( 'solid', 'regular', 'brands', 'eicons' ), 'description' => 'Limit to one library (optional). brands = logos like whatsapp, facebook, google.' ),
						'limit'   => array( 'type' => 'integer', 'description' => 'Max results (default 20, max 60).' ),
					),
					'required'   => array( 'query' ),
				),
			),
		);
	}

	// ------------------------------------------------------------------
	// Tools
	// ------------------------------------------------------------------

	/**
	 * Search icons.
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	public function elementor_search_icons( $args ) {
		$query = isset( $args['query'] ) && is_string( $args['query'] ) ? trim( $args['query'] ) : '';
		if ( '' === $query ) {
			return DMCP_MCP_Server::tool_error( __( 'query is required.', 'digitalindo-mcp-claude' ) );
		}
		if ( ! DMCP_Icons::available() ) {
			return DMCP_MCP_Server::tool_error( __( 'The Elementor icon library could not be read on this site.', 'digitalindo-mcp-claude' ) );
		}
		$lib = isset( $args['library'] ) ? (string) $args['library'] : null;
		if ( $lib && ! in_array( $lib, array( 'solid', 'regular', 'brands', 'eicons' ), true ) ) {
			return DMCP_MCP_Server::tool_error( __( 'library must be solid, regular, brands or eicons.', 'digitalindo-mcp-claude' ) );
		}
		$limit = isset( $args['limit'] ) ? max( 1, min( 60, (int) $args['limit'] ) ) : 20;
		$found = DMCP_Icons::search( $query, $lib, $limit );
		if ( ! $found ) {
			return DMCP_MCP_Server::tool_success( sprintf( /* translators: %s: query */ __( 'No icon matches "%s". Try a simpler or related English word (e.g. "mail" instead of "email address").', 'digitalindo-mcp-claude' ), $query ) );
		}
		$lines = array();
		foreach ( $found as $f ) {
			$lines[] = $f['value'] . '   (' . $f['library'] . ')';
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) . "\n\nUse the first column as the \"icon\" value." );
	}

	/**
	 * Analyse the style of pages on this site.
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	public function elementor_analyze_style( $args ) {
		$ids = array();
		if ( ! empty( $args['post_ids'] ) && is_array( $args['post_ids'] ) ) {
			$ids = array_map( 'absint', $args['post_ids'] );
		}
		if ( ! empty( $args['post_id'] ) ) {
			$ids[] = absint( $args['post_id'] );
		}
		if ( ! empty( $args['url'] ) && is_string( $args['url'] ) ) {
			$url  = trim( $args['url'] );
			$home = wp_parse_url( home_url(), PHP_URL_HOST );
			$host = wp_parse_url( $url, PHP_URL_HOST );
			if ( $host && $home && strtolower( $host ) !== strtolower( $home ) ) {
				return DMCP_MCP_Server::tool_error( __( 'This tool reads pages of this site only. For another website, look at it yourself (browser or its HTML) and pass what you saw as the `style` of elementor_build_from_recipes: tokens (container_width, section_padding, radius, button_radius…), palette (role => #hex) and fonts (heading/body family names).', 'digitalindo-mcp-claude' ) );
			}
			$pid = url_to_postid( $url );
			if ( ! $pid ) {
				return DMCP_MCP_Server::tool_error( __( 'No page of this site matches that URL. Give a post_id, or check the permalink.', 'digitalindo-mcp-claude' ) );
			}
			$ids[] = $pid;
		}
		$ids = array_values( array_filter( array_unique( $ids ) ) );
		if ( ! $ids ) {
			return DMCP_MCP_Server::tool_error( __( 'Give post_id, post_ids or url.', 'digitalindo-mcp-claude' ) );
		}
		foreach ( $ids as $id ) {
			if ( ! current_user_can( 'edit_post', $id ) ) {
				return DMCP_MCP_Server::tool_error( sprintf( /* translators: %d: post ID */ __( 'You may not read post %d.', 'digitalindo-mcp-claude' ), $id ) );
			}
		}

		$report = DMCP_Style::analyze( $ids );
		if ( is_wp_error( $report ) ) {
			return DMCP_MCP_Server::tool_error( $report->get_error_message() );
		}

		return DMCP_MCP_Server::tool_success( wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * Widgets on this site, grouped by who provides them.
	 *
	 * @return array
	 */
	private function widget_providers() {
		$out = array( 'core' => 0, 'third_party' => array() );
		if ( ! class_exists( '\\Elementor\\Plugin' ) || ! isset( \Elementor\Plugin::$instance->widgets_manager ) ) {
			return $out;
		}
		foreach ( \Elementor\Plugin::$instance->widgets_manager->get_widget_types() as $name => $widget ) {
			$ns = explode( '\\', get_class( $widget ) );
			$ns = $ns[0];
			if ( in_array( $ns, array( 'Elementor', 'ElementorPro' ), true ) ) {
				++$out['core'];
				continue;
			}
			if ( ! isset( $out['third_party'][ $ns ] ) ) {
				$out['third_party'][ $ns ] = array( 'count' => 0, 'examples' => array() );
			}
			++$out['third_party'][ $ns ]['count'];
			if ( count( $out['third_party'][ $ns ]['examples'] ) < 6 ) {
				$out['third_party'][ $ns ]['examples'][] = $name;
			}
		}

		return $out;
	}

	/**
	 * How Claude should pick and fill widgets from any provider (read live from the site, nothing hard-coded).
	 *
	 * @return string[]
	 */
	private function widget_guidance() {
		return array(
				'ANY OTHER WIDGET (Elementor free, Pro or any add-on; nothing is hard-coded, the list is read live from this site): when the user asks for a specific widget set ("use Essential Addons", "use the best widgets you have") or a section the recipes do not cover, (1) call elementor_list_widget_types and pick the widget built for that content (add-on ones are marked {add-on: vendor}, Pro ones {Pro}); (2) call elementor_get_widget_schema for its exact fields, including the fields of repeater items and the style controls; (3) build with elementor_insert_widget or elementor_build_page: set every text field you use, empty or replace every demo default you do not, bind colour settings to Global Colors with "globals" (ids from elementor_list_global_styles, matching the guide\'s palette roles) and follow the guide\'s radius and spacing; (4) check the result with elementor_get_page_structure.',
				'Which widget for which content: services/features -> icon box or feature box; bullet lists -> icon list; FAQ -> accordion or toggle (prefer one that outputs FAQ schema); numbers -> counter; quotes -> testimonial; plans -> price table; people -> team member; clients -> logo or client carousel; steps -> process or timeline; contact -> info box or icon list, plus a form and a map. Use a widget made for the content over headings and text in containers.',
				'ELEMENTOR 4 (atomic) pages: build tabs, accordions/FAQs, lists, forms and carousels as whole elements (e-tabs with tabs, e-accordion with items, e-list, e-form with fields, e-carousel with slides) instead of stacking containers by hand. Before styling anything by hand, call elementor_list_global_classes and elementor_list_variables and reuse what exists: apply a class with elementor_apply_global_classes, and when you create a class write colours and sizes as var(--variable-label) so it follows the design system. Create a class or variable only when nothing fits, name it by purpose (e.g. btn-primary, brand-primary), and never change an existing variable or class the user did not mention: it restyles every page that uses it.',
				'Default when the user names no widget set: Elementor\'s own widgets through the recipes, which work on every site. Use Pro or add-on widgets only when the user asks for them or the saved guide says so, stay with one vendor per page unless asked, and tell the user those widgets need that plugin to stay active (they show nothing if it is deactivated).',
				'Never invent facts. Add-on widgets ship demo content (sample names, "Popular" badges, 5-star ratings, example emails and phone numbers): replace or empty all of it, and mark any sample copy you write yourself with "(contoh)".',
		);
	}

	/**
	 * Which add-on widget sets the recipes know how to use, and whether each is active here.
	 *
	 * @return array
	 */
	private function addon_report() {
		$have = DMCP_Recipes::have_addon_widgets();
		$map  = array();
		foreach ( DMCP_Recipes::addon_map() as $recipe => $widget ) {
			if ( ! empty( $have[ $widget ] ) ) {
				$map[ $recipe ] = $widget;
			}
		}

		return array(
			'talindo' => array(
				'name'            => 'Talindo Addons for Elementor',
				'active'          => (bool) $map,
				'recipes'         => $map,
				'use_with'        => 'widgets: "addon" (classic flavour only)',
				'depends_on_addon' => 'Pages built this way need the add-on to stay active.',
			),
		);
	}

	/**
	 * Context about the site that helps pick content and style.
	 *
	 * @return array
	 */
	private function site_context() {
		$theme  = wp_get_theme();
		// Page titles are only handed out when the owner lets Claude read pages.
		$pages  = 'off' === DMCP_Modules::level( 'page' ) ? array() : get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'numberposts'    => 15,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
			)
		);
		$titles = array();
		foreach ( $pages as $pg ) {
			$titles[] = array( 'id' => $pg->ID, 'title' => get_the_title( $pg ), 'url' => get_permalink( $pg ) );
		}

		return array(
			'name'        => get_bloginfo( 'name' ),
			'tagline'     => get_bloginfo( 'description' ),
			'language'    => get_locale(),
			'theme'       => $theme->get( 'Name' ),
			'woocommerce' => class_exists( 'WooCommerce' ),
			'pages'       => $titles,
		);
	}

	/**
	 * Read the guide.
	 *
	 * @param array $args Arguments (none).
	 * @return array
	 */
	public function get_design_guide( $args ) {
		unset( $args );

		$saved  = DMCP_Design::saved();
		$tokens = DMCP_Design::tokens();
		$pal    = array();
		foreach ( DMCP_Design::palette() as $role => $p ) {
			$pal[ $role ] = array(
				'color'  => $p['hex'],
				'global' => $p['id'],
				'source' => $p['source'],
			);
		}

		$out = array(
			'has_guide'   => (bool) $saved,
			'guide'       => (object) $saved,
			'tokens'      => $tokens,
			'palette'     => $pal,
			'fonts'       => DMCP_Design::fonts(),
			'recipes'     => array_keys( DMCP_Recipes::catalogue() ),
			'tokens_source' => DMCP_Design::token_sources(),
			'site'        => $this->site_context(),
			'elementor'   => array(
				'atomic_available'  => DMCP_Atomic::is_available(),
				'containers_active' => DMCP_Elementor_Helper::uses_container_experiment(),
				'native_widgets'    => array_keys( array_filter( DMCP_Recipes::have_widgets() ) ),
				'widgets'           => $this->widget_providers(),
				'addons'            => $this->addon_report(),
			),
			'how_to_use'  => array(
				'Write copy in the guide\'s voice and follow its dos/donts.',
				'Build with elementor_build_from_recipes so colours and fonts bind to the Global Colors/Fonts. Recipes use Elementor\'s own Icon Box / Icon List / Counter / Testimonial / Accordion widgets where the site has them (elementor.native_widgets).',
				'Icons: pass a name from Elementor\'s icon library ("shield-alt", "far fa-clock", "fab fa-whatsapp"); look names up with elementor_search_icons.',
				'palette source "computed" means no Global Color matched that role: those colours are fixed values, not bound.',
				'tokens_source says where each token comes from: guide (saved), site (the Elementor Site Settings: container width, button radius), or default.',
				'CASE 1 (a prompt with content, no style given): this call, then elementor_list_recipes ("blueprints" and "choosing"), then build. CASE 2 (follow the site\'s default style): same, nothing saved is needed, tokens come from the site settings and Global Colors. CASE 3 (follow another page): elementor_analyze_style for a page of this site, or read the foreign page yourself, then pass the result as `style` to the build (one build) or set_design_guide (permanent). CASE 4 (short prompt, "just build the page"): read the site context below, pick the blueprint for the page type, write believable copy from the site name/tagline/pages and mark invented facts (prices, phone numbers, names) clearly so the user can replace them, then build.',
				'Never invent facts the user would be liable for (prices, guarantees, certifications, reviews, staff). Use obvious placeholders and say so in your reply.',
			),
		);

		if ( ! $saved ) {
			$out['note'] = 'No design guide saved yet. The tokens above are defaults. Ask the user about brand, audience and tone, then save them with set_design_guide.';
		}

		$out['how_to_use'] = array_merge( $out['how_to_use'], $this->widget_guidance() );

		return DMCP_MCP_Server::tool_success( wp_json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * Save the guide.
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	public function set_design_guide( $args ) {
		if ( ! empty( $args['restore_previous'] ) ) {
			if ( ! DMCP_Design::restore_previous() ) {
				return DMCP_MCP_Server::tool_error( __( 'There is no previous version of the design guide to restore.', 'digitalindo-mcp-claude' ) );
			}

			return DMCP_MCP_Server::tool_success( __( 'Previous design guide restored. Call again to switch back.', 'digitalindo-mcp-claude' ) );
		}

		$input = array_intersect_key( (array) $args, array_flip( array( 'brand', 'summary', 'voice', 'dos', 'donts', 'notes', 'tokens', 'palette', 'fonts' ) ) );
		if ( ! $input && empty( $args['reset'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Pass at least one field to save (brand, summary, voice, dos, donts, notes, tokens, palette, fonts).', 'digitalindo-mcp-claude' ) );
		}

		$clean = DMCP_Design::sanitize( $input );
		if ( is_wp_error( $clean ) ) {
			return DMCP_MCP_Server::tool_error( $clean->get_error_message() );
		}

		$guide = DMCP_Design::save( $clean, ! empty( $args['reset'] ) );

		return DMCP_MCP_Server::tool_success(
			__( "Design guide saved. Nothing on any page was changed.\n", 'digitalindo-mcp-claude' ) .
			wp_json_encode( (object) $guide, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
		);
	}

	/**
	 * List recipes.
	 *
	 * @param array $args Arguments (none).
	 * @return array
	 */
	public function elementor_list_recipes( $args ) {
		unset( $args );

		$out = array();
		foreach ( DMCP_Recipes::catalogue() as $name => $r ) {
			$out[ $name ] = array(
				'title'       => $r['title'],
				'description' => $r['description'],
				'slots'       => $r['slots'],
			);
		}

		$result = array(
			'recipes'   => $out,
			'choosing'  => array(
				'A list of services/features with a title and a sentence each' => 'features (Icon Box widgets, one icon per item: use elementor_search_icons)',
				'Items that each need a button, price or image'                => 'cards',
				'Bullet points / checklist'                                    => 'split.bullets (Icon List widget)',
				'Questions and answers'                                        => 'faq (Accordion widget; SEO-friendly)',
				'Numbers / achievements'                                       => 'stats (Counter widgets for plain numbers)',
				'Quotes from clients'                                          => 'testimonials (Testimonial widgets, optional photo)',
				'Plans with prices'                                            => 'pricing (feature lists with check icons)',
				'A process in order'                                           => 'steps',
				'The people behind the business'                               => 'team',
				'Client / partner / media logos'                               => 'logos',
				'Address, phone, e-mail, opening hours, form or map'           => 'contact',
				'One last push to act'                                         => 'cta',
			),
			'blueprints' => array(
				'home'            => array( 'hero', 'logos (if there are known clients)', 'features', 'split (about in short)', 'stats (only with real numbers)', 'testimonials (only real ones)', 'faq (3-5)', 'cta' ),
				'about'           => array( 'hero (short)', 'split (story)', 'stats', 'team', 'cta' ),
				'services'        => array( 'hero', 'features (one item per service, each with its icon)', 'steps (how we work)', 'pricing or cta', 'faq' ),
				'service_detail'  => array( 'hero', 'split (what it is, benefits as bullets)', 'steps', 'testimonials', 'faq', 'cta' ),
				'landing'         => array( 'hero (one clear action)', 'features (benefits)', 'testimonials', 'pricing (optional)', 'faq', 'cta' ),
				'pricing'         => array( 'hero (short)', 'pricing', 'features (what every plan includes)', 'faq', 'cta' ),
				'contact'         => array( 'hero (short)', 'contact (rows + form shortcode and/or map)', 'faq (short)' ),
				'faq'             => array( 'hero (short)', 'faq', 'cta (still have questions?)' ),
			),
			'rules'     => array(
				'One H1 per page: only the first hero has it.',
				'Alternate section backgrounds (bg, surface, bg…) so sections read as separate blocks; use "primary" once at most, for the final cta or stats.',
				'Keep titles short; 3 or 4 items per row look best.',
				'Add-on widgets: elementor.addons lists add-on sets that recipes have a tested shortcut for (widgets: "addon" on elementor_build_from_recipes; classic flavour only; anything without a fitting widget stays native).',
			),
		);

		$result['rules'] = array_merge( $result['rules'], $this->widget_guidance() );

		return DMCP_MCP_Server::tool_success( wp_json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * Build sections from recipes.
	 *
	 * @param array $args Arguments.
	 * @return array
	 */
	public function elementor_build_from_recipes( $args ) {
		$post_id = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : 0;
		if ( ! $post_id || ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}
		$sections = isset( $args['sections'] ) && is_array( $args['sections'] ) ? array_values( $args['sections'] ) : array();
		if ( ! $sections || count( $sections ) > 12 ) {
			return DMCP_MCP_Server::tool_error( __( 'sections must be a list of 1 to 12 recipes.', 'digitalindo-mcp-claude' ) );
		}
		$mode = isset( $args['mode'] ) ? (string) $args['mode'] : 'append';
		if ( ! in_array( $mode, array( 'append', 'prepend', 'replace' ), true ) ) {
			return DMCP_MCP_Server::tool_error( __( 'mode must be append, prepend or replace.', 'digitalindo-mcp-claude' ) );
		}
		$want = isset( $args['flavor'] ) ? (string) $args['flavor'] : 'auto';
		if ( ! in_array( $want, array( 'auto', 'classic', 'atomic' ), true ) ) {
			return DMCP_MCP_Server::tool_error( __( 'flavor must be auto, classic or atomic.', 'digitalindo-mcp-claude' ) );
		}

		$widgets = isset( $args['widgets'] ) ? (string) $args['widgets'] : 'native';
		if ( ! in_array( $widgets, array( 'native', 'basic', 'addon' ), true ) ) {
			return DMCP_MCP_Server::tool_error( __( 'widgets must be native, basic or addon.', 'digitalindo-mcp-claude' ) );
		}
		$style = null;
		if ( isset( $args['style'] ) && array() !== $args['style'] ) {
			$style = DMCP_Design::parse_style( $args['style'] );
			if ( is_wp_error( $style ) ) {
				return DMCP_MCP_Server::tool_error( $style->get_error_message() );
			}
		}

		$existing = DMCP_Elementor_Helper::get_data( $post_id );
		$flavor   = $this->pick_flavor( $want, 'replace' === $mode ? array() : $existing );
		if ( is_wp_error( $flavor ) ) {
			return DMCP_MCP_Server::tool_error( $flavor->get_error_message() );
		}

		// Render everything first; any problem aborts before a single byte is saved.
		$structure = array();
		$computed  = array();
		$titles    = array();
		$used      = array();
		$notes     = array();
		foreach ( $sections as $i => $section ) {
			$n = $i + 1;
			if ( ! is_array( $section ) || empty( $section['recipe'] ) || ! is_string( $section['recipe'] ) ) {
				/* translators: %d: section number */
				return DMCP_MCP_Server::tool_error( sprintf( __( 'Section %d needs a "recipe".', 'digitalindo-mcp-claude' ), $n ) );
			}
			$content = isset( $section['content'] ) && is_array( $section['content'] ) ? $section['content'] : array();
			DMCP_Design::set_override( $style );
			$out = DMCP_Recipes::render( $section['recipe'], $content, $flavor, array( 'native' => 'basic' !== $widgets, 'addon' => 'addon' === $widgets ? 'talindo' : '' ) );
			DMCP_Design::set_override( null );
			if ( is_wp_error( $out ) ) {
				/* translators: 1: section number, 2: recipe, 3: problem */
				return DMCP_MCP_Server::tool_error( sprintf( __( 'Nothing was saved. Section %1$d (%2$s): %3$s', 'digitalindo-mcp-claude' ), $n, $section['recipe'], $out->get_error_message() ) );
			}
			foreach ( $out['nodes'] as $node ) {
				$structure[] = $node;
			}
			$computed = array_merge( $computed, $out['computed'] );
			$used     = array_merge( $used, $out['widgets'] );
			$notes    = array_merge( $notes, $out['notes'] );
			$titles[] = $section['recipe'];
		}

		$warnings = array();
		$errors   = array();
		$tree     = array();
		if ( 'atomic' === $flavor ) {
			foreach ( $structure as $i => $node ) {
				$tree[] = DMCP_Atomic::build_node( $node, $warnings, $errors, (string) ( $i + 1 ), true );
			}
		} else {
			$this->check_classic( $structure, $errors );
			if ( ! $errors ) {
				foreach ( $structure as $node ) {
					$tree[] = DMCP_Elementor_Helper::build_tree_from_structure( $node );
				}
			}
		}
		if ( $errors ) {
			return DMCP_MCP_Server::tool_error( __( "Nothing was saved — the layout could not be built:\n", 'digitalindo-mcp-claude' ) . implode( "\n", array_slice( array_unique( $errors ), 0, 8 ) ) );
		}

		$bound = $this->count_bound( $tree );
		$computed = array_values( array_unique( $computed ) );

		if ( empty( $args['dry_run'] ) ) {
			if ( 'replace' === $mode ) {
				$data = $tree;
			} elseif ( 'prepend' === $mode ) {
				$data = array_merge( $tree, $existing );
			} else {
				$data = array_merge( $existing, $tree );
			}
			DMCP_Elementor_Helper::save_data( $post_id, $data );
		}

		$lines   = array();
		$lines[] = empty( $args['dry_run'] )
			? sprintf( /* translators: 1: number, 2: post ID, 3: mode */ __( 'Built %1$d section(s) on post %2$d (%3$s).', 'digitalindo-mcp-claude' ), count( $sections ), $post_id, $mode )
			: sprintf( /* translators: 1: number, 2: post ID */ __( 'Dry run — nothing saved. %1$d section(s) would be built on post %2$d.', 'digitalindo-mcp-claude' ), count( $sections ), $post_id );
		$lines[] = 'Sections: ' . implode( ', ', $titles ) . '.';
		$lines[] = 'Flavor: ' . ( 'atomic' === $flavor ? 'Elementor 4 atomic elements' : 'Flexbox/Grid containers + core widgets' ) . '.';
		$used    = array_values( array_unique( $used ) );
		$lines[] = $used ? 'Elementor widgets used: ' . implode( ', ', $used ) . ' (plus heading, text, button, image, container as needed).' : 'Built from headings, text, buttons, images and containers' . ( 'basic' === $widgets ? ' (widgets: basic).' : ' (no icon/counter/testimonial widget was needed or available).' );
		foreach ( array_values( array_unique( $notes ) ) as $note ) {
			$lines[] = 'Note: ' . $note;
		}
		if ( array_filter( $used, static function ( $w ) { return 0 === strpos( $w, 'xtra-' ); } ) ) {
			$lines[] = 'Add-on widgets (Talindo Addons for Elementor) were used: keep that plugin active, otherwise those widgets show nothing on the page.';
		}
		if ( $style ) {
			$lines[] = 'A one-off style was applied to this build only (not saved).';
		}
		$lines[] = sprintf( 'Bound to Global Colors/Fonts: %d colour setting(s), %d font setting(s).', $bound['colors'], $bound['fonts'] );
		if ( ! DMCP_Design::has_guide() ) {
			$lines[] = 'No design guide is saved, so defaults were used (spacing, corner radius). Consider saving one with set_design_guide.';
		}
		if ( $computed ) {
			$lines[] = 'Note: these colour roles have no matching Global Color, so fixed values computed from your primary/text colours were used: ' . implode( ', ', $computed ) . '. To bind them, create Global Colors titled like the role (e.g. "Surface") or map one with set_design_guide (palette).';
		}
		if ( $warnings ) {
			$lines[] = 'Warnings: ' . implode( '; ', array_slice( array_unique( $warnings ), 0, 6 ) );
		}
		$lines[] = 'Check the result with elementor_get_page_structure or by viewing the page. Undo with undo_activity.';

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	// ------------------------------------------------------------------
	// Helpers
	// ------------------------------------------------------------------

	/**
	 * Decide classic vs atomic.
	 *
	 * @param string $want     auto|classic|atomic.
	 * @param array  $existing Existing top-level elements that stay on the page.
	 * @return string|WP_Error
	 */
	private function pick_flavor( $want, array $existing ) {
		$atomic_ok  = DMCP_Atomic::is_available();
		$classic_ok = DMCP_Elementor_Helper::uses_container_experiment();

		if ( 'atomic' === $want ) {
			return $atomic_ok ? 'atomic' : new WP_Error( 'dmcp_flavor', __( 'Atomic elements are not active on this site. Enable the "Atomic Widgets" experiment under Elementor → Settings → Features, or use flavor "classic".', 'digitalindo-mcp-claude' ) );
		}
		if ( 'classic' === $want ) {
			return $classic_ok ? 'classic' : new WP_Error( 'dmcp_flavor', __( 'Flexbox Containers are not active on this site (Elementor → Settings → Features → Container). Enable it, or use flavor "atomic".', 'digitalindo-mcp-claude' ) );
		}

		// Auto: follow what the page already uses.
		if ( $existing ) {
			if ( $this->contains_atomic( $existing ) && $atomic_ok ) {
				return 'atomic';
			}
			if ( $classic_ok ) {
				return 'classic';
			}
			if ( $atomic_ok ) {
				return 'atomic';
			}
		}
		if ( $classic_ok ) {
			return 'classic';
		}
		if ( $atomic_ok ) {
			return 'atomic';
		}

		return new WP_Error( 'dmcp_flavor', __( 'Neither Flexbox Containers nor Atomic elements are active on this site, so recipes cannot be built. Enable one under Elementor → Settings → Features.', 'digitalindo-mcp-claude' ) );
	}

	/**
	 * Whether stored elements include an atomic one.
	 *
	 * @param array $elements Stored elements.
	 * @return bool
	 */
	private function contains_atomic( array $elements ) {
		foreach ( $elements as $el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			if ( DMCP_Atomic::is_atomic_element( $el ) ) {
				return true;
			}
			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) && $this->contains_atomic( $el['elements'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Verify the widget types of a classic structure exist. (Setting keys are not
	 * re-validated: the recipes only emit keys checked against real Elementor data.)
	 *
	 * @param array $nodes  Structure nodes.
	 * @param array $errors Errors (by reference).
	 */
	private function check_classic( array $nodes, array &$errors ) {
		foreach ( $nodes as $node ) {
			if ( 'widget' === ( $node['type'] ?? '' ) ) {
				$type   = (string) ( $node['widget_type'] ?? '' );
				$schema = DMCP_Elementor_Helper::get_widget_schema( $type );
				if ( is_wp_error( $schema ) ) {
					/* translators: %s: widget type */
					$errors[] = sprintf( __( 'The widget "%s" is not available on this site.', 'digitalindo-mcp-claude' ), $type );
					continue;
				}
			}
			if ( ! empty( $node['children'] ) && is_array( $node['children'] ) ) {
				$this->check_classic( $node['children'], $errors );
			}
		}
	}

	/**
	 * Count colour and font settings tied to a Global Color/Font in a built tree.
	 *
	 * @param array $elements Built elements.
	 * @return array array( colors, fonts )
	 */
	private function count_bound( array $elements ) {
		$out = array( 'colors' => 0, 'fonts' => 0 );
		foreach ( $elements as $el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			if ( ! empty( $el['settings']['__globals__'] ) && is_array( $el['settings']['__globals__'] ) ) {
				$out['colors'] += count( $el['settings']['__globals__'] );
			}
			if ( ! empty( $el['styles'] ) ) {
				$json = wp_json_encode( $el['styles'] );
				$out['colors'] += substr_count( (string) $json, 'var(--e-global-color-' );
				$out['fonts']  += substr_count( (string) $json, 'var(--e-global-typography-' );
			}
			if ( ! empty( $el['elements'] ) && is_array( $el['elements'] ) ) {
				$sub = $this->count_bound( $el['elements'] );
				$out['colors'] += $sub['colors'];
				$out['fonts']  += $sub['fonts'];
			}
		}

		return $out;
	}
}
