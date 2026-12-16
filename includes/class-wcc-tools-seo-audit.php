<?php
/**
 * Read-only SEO audit for MCP (free for every plan).
 *
 * Tool: seo_audit
 *
 * Looks at the site's published content and reports problems a person would
 * otherwise find with a crawler: missing/duplicate/too long or short titles and
 * meta descriptions, images without alt text, noindex pages, thin posts,
 * several H1s, broken internal links, links to unpublished items and pages
 * nothing links to, plus broken external links. It never changes content. The
 * only outgoing requests are HEAD/GET checks of external link targets (public
 * addresses only, a few seconds' budget per run, results cached so repeated
 * runs continue where the last stopped).
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SEO audit tool.
 */
class DMCP_Tools_SEO_Audit {

	/**
	 * Checks, in output order => label.
	 *
	 * @var array
	 */
	const CHECKS = array(
		'missing_description'    => 'No meta description set',
		'description_length'     => 'Meta description too short or too long',
		'title_length'           => 'Title too long for search results',
		'duplicate_titles'       => 'Duplicate titles',
		'duplicate_descriptions' => 'Duplicate meta descriptions',
		'missing_alt'            => 'Images without alt text',
		'noindex'                => 'Marked noindex (hidden from search engines)',
		'thin_content'           => 'Thin posts (very few words)',
		'multiple_h1'            => 'More than one H1 in the content',
		'broken_links'           => 'Broken internal links',
		'external_links'         => 'Broken external links',
		'unpublished_links'      => 'Links to items that are not published',
		'orphans'                => 'Pages no other page or menu links to',
	);

	/**
	 * Internal-link scan caches.
	 *
	 * @var array
	 */
	private $url_cache = array();

	/**
	 * Alt-text cache per attachment ID.
	 *
	 * @var array
	 */
	private $alt_cache = array();

	/**
	 * Known non-post URL paths (terms, archives, home) => true.
	 *
	 * @var array|null
	 */
	private $known_paths = null;

	/**
	 * Outcome of the external-link pass (for the report footer).
	 *
	 * @var array
	 */
	private $ext = array( 'total' => 0, 'checked' => 0, 'pending' => 0, 'blocked' => 0, 'skipped' => 0, 'ran' => false );

	/**
	 * Return callable map: tool_name => callable.
	 *
	 * @return array
	 */
	public function get_tools() {
		return array(
			'seo_audit' => array( $this, 'seo_audit' ),
		);
	}

	/**
	 * Return MCP tool definitions (schema) for tools/list.
	 *
	 * @return array
	 */
	public function get_tool_definitions() {
		return array(
			array(
				'name'        => 'seo_audit',
				'description' => 'Read-only SEO audit of published content (changes no content). Finds: missing / too short / too long meta descriptions, too long titles, duplicate titles and descriptions, images without alt text (in content, Elementor pages and, optionally, the featured image), noindex pages, thin posts, several H1s, broken internal links, broken external links (404/410, server errors, dead domains: checked over HTTP, public addresses only, about 20 seconds and 60 links per run, results cached 12 hours, so call again to continue on big sites), links to draft/private/trashed items, and orphan pages that no other page or menu links to. Works with Yoast SEO and Rank Math; without one, meta checks are skipped. Returns a summary with counts per check, then the affected items (ID, title, detail). Pass post_id to audit a single item. Use the result to decide what to fix with update_post, set_yoast_seo / set_rankmath_seo, update_media, replace_in_post, etc.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'   => array( 'type' => 'integer', 'description' => 'Audit only this post/page/product (duplicate and link checks still compare against the whole site).' ),
						'post_type' => array( 'type' => 'string', 'description' => 'Limit to one public post type, e.g. "post", "page", "product". Default: all public types.' ),
						'checks'    => array(
							'type'        => 'array',
							'items'       => array( 'type' => 'string', 'enum' => array_keys( self::CHECKS ) ),
							'description' => 'Run only these checks. Default: all.',
						),
						'limit'     => array( 'type' => 'integer', 'description' => 'Items listed per check (default 15, max 100).' ),
						'recheck'   => array( 'type' => 'boolean', 'description' => 'Ignore cached external-link results and test again. Default: false.' ),
					),
				),
			),
		);
	}

	/**
	 * Run the audit.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function seo_audit( $args ) {
		$only_id = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : 0;
		$limit   = isset( $args['limit'] ) ? min( 100, max( 1, (int) $args['limit'] ) ) : 15;
		$checks  = array_keys( self::CHECKS );

		if ( ! empty( $args['checks'] ) ) {
			if ( ! is_array( $args['checks'] ) ) {
				return DMCP_MCP_Server::tool_error( __( 'checks must be a list of check names.', 'digitalindo-mcp-claude' ) );
			}
			$unknown = array_diff( array_map( 'strval', $args['checks'] ), $checks );
			if ( $unknown ) {
				return DMCP_MCP_Server::tool_error( sprintf( /* translators: 1: names, 2: valid names */ __( 'Unknown check(s): %1$s. Valid: %2$s.', 'digitalindo-mcp-claude' ), implode( ', ', $unknown ), implode( ', ', $checks ) ) );
			}
			$checks = array_values( array_intersect( $checks, array_map( 'strval', $args['checks'] ) ) );
		}

		// Default: public types that appear in search results (templates, popups and
		// other builder-internal types are public in WordPress but not real pages).
		$types = array_values( array_intersect( array_keys( get_post_types( array( 'public' => true, 'exclude_from_search' => false ) ) ), DMCP_MCP_Server::readable_post_types() ) );
		if ( ! empty( $args['post_type'] ) ) {
			$type = sanitize_key( $args['post_type'] );
			if ( ! in_array( $type, $types, true ) ) {
				return DMCP_MCP_Server::tool_error( __( 'Unknown or non-public post type.', 'digitalindo-mcp-claude' ) );
			}
			$types = array( $type );
		}

		if ( $only_id ) {
			$one = get_post( $only_id );
			if ( ! $one || 'publish' !== $one->post_status || ! in_array( $one->post_type, DMCP_MCP_Server::readable_post_types(), true ) ) {
				return DMCP_MCP_Server::tool_error( __( 'Post not found, or not a published public item.', 'digitalindo-mcp-claude' ) );
			}
		}

		/**
		 * Filter the most items a single audit reads.
		 *
		 * @param int $max Item cap.
		 */
		if ( $only_id && ! in_array( $one->post_type, $types, true ) ) {
			$types[] = $one->post_type;
		}
		$max   = max( 50, (int) apply_filters( 'dmcp_seo_audit_max_posts', 2000 ) );
		$posts = $this->load_posts( $types, $max + 1 );
		$trunc = count( $posts ) > $max;
		$posts = array_slice( $posts, 0, $max );

		$plugin  = $this->seo_plugin();
		$data    = $this->analyse( $posts, $plugin );
		$results = $this->evaluate( $data, $plugin, $checks, $only_id, ! empty( $args['recheck'] ) );

		if ( $only_id ) {
			foreach ( $results as $key => $rows ) {
				$results[ $key ] = array_values( array_filter( $rows, function ( $row ) use ( $only_id ) {
					return (int) $row['id'] === $only_id;
				} ) );
			}
		}

		return DMCP_MCP_Server::tool_success( $this->format( $results, $checks, $limit, count( $posts ), $trunc, $plugin, $only_id ? 1 : 0, $types ) );
	}

	// ------------------------------------------------------------------
	// Loading and per-item analysis
	// ------------------------------------------------------------------

	/**
	 * Active SEO plugin.
	 *
	 * @return string yoast|rankmath|none
	 */
	private function seo_plugin() {
		if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) ) {
			return 'yoast';
		}
		if ( defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ) ) {
			return 'rankmath';
		}

		return 'none';
	}

	/**
	 * Published items, oldest ID first.
	 *
	 * @param string[] $types Post types.
	 * @param int      $cap   Row cap.
	 * @return object[]
	 */
	private function load_posts( array $types, $cap ) {
		global $wpdb;

		$in = implode( ',', array_fill( 0, count( $types ), '%s' ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_title, post_name, post_type, post_content FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ({$in}) ORDER BY ID ASC LIMIT %d", array_merge( $types, array( (int) $cap ) ) ) );
	}

	/**
	 * Read the SEO meta values for one item.
	 *
	 * @param int    $id     Post ID.
	 * @param string $plugin SEO plugin.
	 * @return array title, description, noindex.
	 */
	private function seo_meta( $id, $plugin ) {
		if ( 'yoast' === $plugin ) {
			return array(
				'title'       => trim( (string) get_post_meta( $id, '_yoast_wpseo_title', true ) ),
				'description' => trim( (string) get_post_meta( $id, '_yoast_wpseo_metadesc', true ) ),
				'noindex'     => '1' === (string) get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ),
			);
		}
		if ( 'rankmath' === $plugin ) {
			$robots = get_post_meta( $id, 'rank_math_robots', true );

			return array(
				'title'       => trim( (string) get_post_meta( $id, 'rank_math_title', true ) ),
				'description' => trim( (string) get_post_meta( $id, 'rank_math_description', true ) ),
				'noindex'     => is_array( $robots ) && in_array( 'noindex', $robots, true ),
			);
		}

		return array( 'title' => '', 'description' => '', 'noindex' => false );
	}

	/**
	 * Read every item once and keep only small summaries.
	 *
	 * @param object[] $posts  Rows from load_posts().
	 * @param string   $plugin SEO plugin.
	 * @return array
	 */
	private function analyse( array $posts, $plugin ) {
		$items   = array();
		$front   = ( 'page' === get_option( 'show_on_front' ) ) ? (int) get_option( 'page_on_front' ) : 0;
		$posts_p = ( 'page' === get_option( 'show_on_front' ) ) ? (int) get_option( 'page_for_posts' ) : 0;

		foreach ( $posts as $post ) {
			$id      = (int) $post->ID;
			$content = (string) $post->post_content;
			$raw_el  = '';
			$is_el   = false;

			if ( '' !== (string) get_post_meta( $id, '_elementor_edit_mode', true ) ) {
				$is_el = true;
				$raw   = get_post_meta( $id, '_elementor_data', true );
				$raw_el = is_string( $raw ) ? $raw : '';
			}

			$meta = $this->seo_meta( $id, $plugin );

			$items[ $id ] = array(
				'id'          => $id,
				'type'        => $post->post_type,
				'title'       => wp_strip_all_tags( (string) $post->post_title ),
				'seo_title'   => $meta['title'],
				'description' => $meta['description'],
				'noindex'     => $meta['noindex'],
				'elementor'   => $is_el,
				'words'       => $is_el ? null : str_word_count( wp_strip_all_tags( strip_shortcodes( $content ) ) ),
				'h1'          => preg_match_all( '/<h1\b/i', $content ),
				'alt_missing' => $this->missing_alt( $content, $raw_el ),
				'links'       => $this->extract_links( $content, $raw_el ),
				'is_front'    => ( $id === $front || $id === $posts_p ),
			);

			unset( $raw_el, $content );
		}

		return $items;
	}

	/**
	 * Count images without alt text in HTML and in Elementor data.
	 *
	 * @param string $html    Post content.
	 * @param string $el_json Raw _elementor_data.
	 * @return int
	 */
	private function missing_alt( $html, $el_json ) {
		$count = 0;

		if ( preg_match_all( '/<img\b[^>]*>/i', $html, $matches ) ) {
			foreach ( $matches[0] as $tag ) {
				if ( ! preg_match( '/\balt\s*=\s*("([^"]*)"|\'([^\']*)\')/i', $tag, $alt ) || '' === trim( $alt[2] . ( isset( $alt[3] ) ? $alt[3] : '' ) ) ) {
					++$count;
				}
			}
		}

		if ( '' !== $el_json ) {
			$decoded = json_decode( $el_json, true );
			if ( is_array( $decoded ) ) {
				$ids = array();
				$this->collect_image_ids( $decoded, $ids );
				foreach ( array_unique( $ids ) as $att ) {
					if ( '' === $this->library_alt( $att ) ) {
						++$count;
					}
				}
			}
		}

		return $count;
	}

	/**
	 * Find attachment IDs in Elementor data (classic and atomic image controls).
	 *
	 * @param array $node Decoded data.
	 * @param int[] $ids  Collected IDs.
	 */
	private function collect_image_ids( array $node, array &$ids ) {
		if ( isset( $node['$$type'] ) && 'image-attachment-id' === $node['$$type'] && isset( $node['value'] ) && is_numeric( $node['value'] ) ) {
			$ids[] = (int) $node['value'];
		}
		if ( isset( $node['url'], $node['id'] ) && is_numeric( $node['id'] ) && (int) $node['id'] > 0 && is_string( $node['url'] ) && preg_match( '/\.(jpe?g|png|gif|webp|avif|svg)(\?|$)/i', $node['url'] ) ) {
			$ids[] = (int) $node['id'];
		}
		foreach ( $node as $child ) {
			if ( is_array( $child ) ) {
				$this->collect_image_ids( $child, $ids );
			}
		}
	}

	/**
	 * Alt text stored with an attachment.
	 *
	 * @param int $att Attachment ID.
	 * @return string
	 */
	private function library_alt( $att ) {
		if ( ! isset( $this->alt_cache[ $att ] ) ) {
			$this->alt_cache[ $att ] = ( 'attachment' === get_post_type( $att ) ) ? trim( (string) get_post_meta( $att, '_wp_attachment_image_alt', true ) ) : 'n/a';
		}

		return $this->alt_cache[ $att ];
	}

	/**
	 * Links found in content and in Elementor data.
	 *
	 * @param string $html    Post content.
	 * @param string $el_json Raw _elementor_data.
	 * @return string[] Unique raw URLs.
	 */
	private function extract_links( $html, $el_json ) {
		$urls = array();

		if ( preg_match_all( '/<a\b[^>]*\bhref\s*=\s*("([^"]*)"|\'([^\']*)\')/i', $html, $m ) ) {
			foreach ( $m[2] as $i => $u ) {
				$urls[] = '' !== $u ? $u : $m[3][ $i ];
			}
		}

		if ( '' !== $el_json ) {
			$flat = str_replace( '\\/', '/', $el_json );
			if ( preg_match_all( '#"(?:url|destination|href|link)"\s*:\s*"((?:https?:)?//[^"\\\\]+|/[^"\\\\]*)"#i', $flat, $m ) ) {
				$urls = array_merge( $urls, $m[1] );
			}
			if ( preg_match_all( '#<a\b[^>]*\bhref=\\\\?"([^"\\\\]+)#i', $flat, $m ) ) {
				$urls = array_merge( $urls, $m[1] );
			}
		}

		$urls = array_map( 'html_entity_decode', array_map( 'trim', $urls ) );

		return array_values( array_unique( array_filter( $urls, function ( $u ) {
			return '' !== $u && '#' !== $u[0] && ! preg_match( '/^(mailto|tel|sms|javascript|data|whatsapp):/i', $u );
		} ) ) );
	}

	// ------------------------------------------------------------------
	// Link resolution
	// ------------------------------------------------------------------

	/**
	 * Normalised path of the home URL's host, for comparing links.
	 *
	 * @param string $host Host name.
	 * @return string
	 */
	private function bare_host( $host ) {
		return preg_replace( '/^www\./i', '', strtolower( (string) $host ) );
	}

	/**
	 * Paths of home, term archives and post type archives => true.
	 *
	 * @return array
	 */
	private function known_paths() {
		if ( null !== $this->known_paths ) {
			return $this->known_paths;
		}

		$paths = array();
		$add   = function ( $url ) use ( &$paths ) {
			if ( is_string( $url ) && '' !== $url ) {
				$paths[ $this->norm_path( wp_parse_url( $url, PHP_URL_PATH ) ) ] = true;
			}
		};

		$add( home_url( '/' ) );

		foreach ( get_taxonomies( array( 'public' => true ) ) as $taxonomy ) {
			$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'number' => 5000, 'fields' => 'ids' ) );
			if ( is_wp_error( $terms ) ) {
				continue;
			}
			foreach ( $terms as $term_id ) {
				$link = get_term_link( (int) $term_id, $taxonomy );
				if ( ! is_wp_error( $link ) ) {
					$add( $link );
				}
			}
		}

		foreach ( get_post_types( array( 'public' => true, 'has_archive' => true ) ) as $type ) {
			$add( get_post_type_archive_link( $type ) );
		}

		$this->known_paths = $paths;

		return $paths;
	}

	/**
	 * Path without trailing slash or pagination.
	 *
	 * @param string|null $path URL path.
	 * @return string
	 */
	private function norm_path( $path ) {
		$path = preg_replace( '#/page/\d+/?$#', '', (string) $path );

		return '/' . trim( $path, '/' );
	}

	/**
	 * Classify a link.
	 *
	 * @param string $url Raw URL from content.
	 * @return array array( 'kind' => external|other|post|missing, 'id' => int, 'status' => string, 'path' => string )
	 */
	private function resolve( $url ) {
		if ( isset( $this->url_cache[ $url ] ) ) {
			return $this->url_cache[ $url ];
		}

		$result = $this->resolve_uncached( $url );

		$this->url_cache[ $url ] = $result;

		return $result;
	}

	/**
	 * Classify a link (uncached).
	 *
	 * @param string $url Raw URL from content.
	 * @return array
	 */
	private function resolve_uncached( $url ) {
		$home = wp_parse_url( home_url( '/' ) );
		$full = $url;

		if ( 0 === strpos( $url, '//' ) ) {
			$full = ( isset( $home['scheme'] ) ? $home['scheme'] : 'https' ) . ':' . $url;
		} elseif ( '/' === $url[0] ) {
			$full = untrailingslashit( home_url() ) . $url;
		} elseif ( ! preg_match( '#^https?://#i', $url ) ) {
			return array( 'kind' => 'other', 'id' => 0, 'status' => '', 'path' => $url ); // Relative to the page, unknowable here.
		}

		$parts = wp_parse_url( $full );
		if ( empty( $parts['host'] ) || $this->bare_host( $parts['host'] ) !== $this->bare_host( isset( $home['host'] ) ? $home['host'] : '' ) ) {
			return array( 'kind' => 'external', 'id' => 0, 'status' => '', 'path' => $url );
		}

		$path  = isset( $parts['path'] ) ? $parts['path'] : '/';
		$other = array( 'kind' => 'other', 'id' => 0, 'status' => '', 'path' => $path );

		// Plain links by ID (also how WordPress links to drafts): ?p=12 / ?page_id=12.
		if ( ! empty( $parts['query'] ) ) {
			parse_str( $parts['query'], $by_id );
			$by_id = isset( $by_id['p'] ) ? $by_id['p'] : ( isset( $by_id['page_id'] ) ? $by_id['page_id'] : 0 );
			if ( is_scalar( $by_id ) && (int) $by_id > 0 ) {
				$status = get_post_status( (int) $by_id );

				return array( 'kind' => 'post', 'id' => (int) $by_id, 'status' => $status ? $status : 'missing', 'path' => '?p=' . (int) $by_id );
			}
		}

		// Site installed in a sub-folder: compare relative to it.
		if ( ! empty( $home['path'] ) && '/' !== $home['path'] && 0 === strpos( $path, rtrim( $home['path'], '/' ) ) ) {
			$path = '/' . ltrim( substr( $path, strlen( rtrim( $home['path'], '/' ) ) ), '/' );
		}

		// Files: uploads and other wp-content files must exist on disk.
		if ( preg_match( '#^/wp-content/#', $path ) ) {
			$file = WP_CONTENT_DIR . '/' . substr( urldecode( $path ), strlen( '/wp-content/' ) );

			return file_exists( $file ) ? $other : array( 'kind' => 'missing', 'id' => 0, 'status' => '', 'path' => $path );
		}

		if ( preg_match( '#^/(wp-admin|wp-login\.php|wp-json|wp-includes|xmlrpc\.php|feed|comments/feed)#i', $path ) || preg_match( '#/feed/?$#i', $path ) || preg_match( '#\.(pdf|zip|xml|txt|jpe?g|png|gif|webp|avif|svg|docx?|xlsx?|pptx?|csv|mp4|mp3|css|js|json)$#i', $path ) ) {
			return $other;
		}

		// Search, filters and tracking parameters: judge the path itself.
		$full = ( isset( $parts['scheme'] ) ? $parts['scheme'] : 'https' ) . '://' . $parts['host'] . $path;

		$known = $this->known_paths();
		if ( isset( $known[ $this->norm_path( $path ) ] ) ) {
			return $other;
		}

		$id = (int) url_to_postid( $full );
		if ( ! $id ) {
			$id = (int) url_to_postid( trailingslashit( preg_replace( '#/page/\d+/?$#', '', $full ) ) );
		}

		if ( $id ) {
			$status = get_post_status( $id );

			return array( 'kind' => 'post', 'id' => $id, 'status' => $status ? $status : 'missing', 'path' => $path );
		}

		return array( 'kind' => 'missing', 'id' => 0, 'status' => '', 'path' => $path );
	}

	// ------------------------------------------------------------------
	// Evaluation
	// ------------------------------------------------------------------

	/**
	 * Turn the per-item data into findings per check.
	 *
	 * @param array  $items  Per-item summaries.
	 * @param string $plugin SEO plugin.
	 * @param array  $checks Checks to run.
	 * @param int    $focus   Only test external links of this item (0 = all).
	 * @param bool   $recheck Ignore cached external results.
	 * @return array check => list of array( id, title, detail )
	 */
	private function evaluate( array $items, $plugin, array $checks, $focus = 0, $recheck = false ) {
		$out = array();
		foreach ( $checks as $check ) {
			$out[ $check ] = array();
		}
		$has = function ( $check ) use ( $checks ) {
			return in_array( $check, $checks, true );
		};

		$thin_min = (int) apply_filters( 'dmcp_seo_audit_thin_words', 300 );
		$titles   = array();
		$descs    = array();
		$meta_on  = ( 'none' !== $plugin );

		foreach ( $items as $it ) {
			$id    = $it['id'];
			$title = '' !== $it['seo_title'] ? $it['seo_title'] : $it['title'];
			$row   = function ( $detail ) use ( $it ) {
				return array( 'id' => $it['id'], 'title' => $it['title'], 'detail' => $detail );
			};

			if ( $meta_on && $has( 'missing_description' ) && '' === $it['description'] ) {
				$out['missing_description'][] = $row( $it['type'] );
			}
			if ( $meta_on && $has( 'description_length' ) && '' !== $it['description'] && false === strpos( $it['description'], '%%' ) ) {
				$len = $this->len( $it['description'] );
				if ( $len < 70 || $len > 160 ) {
					$out['description_length'][] = $row( sprintf( '%d characters (aim for 70–160)', $len ) );
				}
			}
			if ( $has( 'title_length' ) && false === strpos( $title, '%%' ) && $this->len( $title ) > 60 ) {
				$out['title_length'][] = $row( sprintf( '%d characters (about 60 fit in search results)', $this->len( $title ) ) );
			}
			if ( $has( 'duplicate_titles' ) && '' !== $title && false === strpos( $title, '%%' ) ) {
				$titles[ $this->fold( $title ) ][] = $id;
			}
			if ( $has( 'duplicate_descriptions' ) && '' !== $it['description'] && false === strpos( $it['description'], '%%' ) ) {
				$descs[ $this->fold( $it['description'] ) ][] = $id;
			}
			if ( $has( 'missing_alt' ) && $it['alt_missing'] > 0 ) {
				$out['missing_alt'][] = $row( sprintf( '%d image(s)', $it['alt_missing'] ) );
			}
			if ( $meta_on && $has( 'noindex' ) && $it['noindex'] ) {
				$out['noindex'][] = $row( $it['type'] );
			}
			if ( $has( 'thin_content' ) && 'post' === $it['type'] && null !== $it['words'] && $it['words'] < $thin_min ) {
				$out['thin_content'][] = $row( sprintf( '%d words', $it['words'] ) );
			}
			if ( $has( 'multiple_h1' ) && $it['h1'] > 1 ) {
				$out['multiple_h1'][] = $row( sprintf( '%d H1 tags (the theme usually adds one more for the title)', $it['h1'] ) );
			}
		}

		foreach ( array( 'duplicate_titles' => $titles, 'duplicate_descriptions' => $descs ) as $check => $groups ) {
			if ( ! $has( $check ) ) {
				continue;
			}
			foreach ( $groups as $ids ) {
				if ( count( $ids ) < 2 ) {
					continue;
				}
				foreach ( $ids as $id ) {
					$others             = array_values( array_diff( $ids, array( $id ) ) );
					$out[ $check ][] = array(
						'id'     => $id,
						'title'  => $items[ $id ]['title'],
						'detail' => 'same as ' . implode( ', ', array_map( function ( $o ) {
							return '#' . $o;
						}, array_slice( $others, 0, 5 ) ) ) . ( count( $others ) > 5 ? ' …' : '' ),
					);
				}
			}
		}

		// Links.
		if ( $has( 'broken_links' ) || $has( 'external_links' ) || $has( 'unpublished_links' ) || $has( 'orphans' ) ) {
			$inbound  = array();
			$external = array(); // Normalised URL => item IDs.
			foreach ( $items as $it ) {
				$broken = array();
				$unpub  = array();
				foreach ( $it['links'] as $url ) {
					$r = $this->resolve( $url );
					if ( 'external' === $r['kind'] ) {
						if ( $has( 'external_links' ) && ( ! $focus || $focus === $it['id'] ) && preg_match( '#^(https?:)?//#i', $url ) ) {
							$external[ $this->external_key( $url ) ][] = $it['id'];
						}
					} elseif ( 'post' === $r['kind'] ) {
						if ( $r['id'] !== $it['id'] ) {
							$inbound[ $r['id'] ][ $it['id'] ] = true;
						}
						if ( 'publish' !== $r['status'] && 'inherit' !== $r['status'] ) {
							$unpub[] = sprintf( '%s → #%d is %s', $this->shorten( $r['path'] ), $r['id'], $r['status'] );
						}
					} elseif ( 'missing' === $r['kind'] ) {
						$broken[] = $this->shorten( $r['path'] );
					}
				}
				if ( $has( 'broken_links' ) && $broken ) {
					$out['broken_links'][] = array( 'id' => $it['id'], 'title' => $it['title'], 'detail' => implode( ', ', array_slice( $broken, 0, 5 ) ) . ( count( $broken ) > 5 ? sprintf( ' … (%d in total)', count( $broken ) ) : '' ) );
				}
				if ( $has( 'unpublished_links' ) && $unpub ) {
					$out['unpublished_links'][] = array( 'id' => $it['id'], 'title' => $it['title'], 'detail' => implode( '; ', array_slice( $unpub, 0, 5 ) ) );
				}
			}

			if ( $has( 'external_links' ) && $external ) {
				$verdicts = $this->check_external( array_keys( $external ), $recheck );
				$by_item  = array();
				foreach ( $external as $url => $ids ) {
					if ( isset( $verdicts[ $url ] ) && 'broken' === $verdicts[ $url ]['state'] ) {
						foreach ( array_unique( $ids ) as $id ) {
							$by_item[ $id ][] = $this->shorten( $url ) . ' (' . $verdicts[ $url ]['label'] . ')';
						}
					}
				}
				foreach ( $by_item as $id => $list ) {
					$out['external_links'][] = array( 'id' => $id, 'title' => $items[ $id ]['title'], 'detail' => implode( ', ', array_slice( $list, 0, 5 ) ) . ( count( $list ) > 5 ? sprintf( ' … (%d in total)', count( $list ) ) : '' ) );
				}
			}

			if ( $has( 'orphans' ) ) {
				$in_menu = $this->menu_targets();
				foreach ( $items as $it ) {
					if ( $it['is_front'] || isset( $inbound[ $it['id'] ] ) || isset( $in_menu[ $it['id'] ] ) ) {
						continue;
					}
					if ( ! in_array( $it['type'], array( 'post', 'page', 'product' ), true ) ) {
						continue; // Custom post types may be reached through their own archive/search.
					}
					$out['orphans'][] = array( 'id' => $it['id'], 'title' => $it['title'], 'detail' => $it['type'] );
				}
			}
		}

		return $out;
	}

	/**
	 * Cache key for an external URL: no fragment, protocol-relative made https.
	 *
	 * @param string $url Raw URL.
	 * @return string
	 */
	private function external_key( $url ) {
		if ( 0 === strpos( $url, '//' ) ) {
			$url = 'https:' . $url;
		}

		return preg_replace( '/#.*$/', '', $url );
	}

	/**
	 * Test external URLs, a limited number per run, results cached.
	 *
	 * @param string[] $urls    Normalised URLs.
	 * @param bool     $recheck Ignore cached results.
	 * @return array url => array( state ok|broken|blocked|skip, label )
	 */
	private function check_external( array $urls, $recheck ) {
		$verdicts = array();
		$pending  = array();
		$seconds  = max( 1, (int) apply_filters( 'dmcp_seo_audit_external_seconds', 20 ) );
		$batch    = max( 1, (int) apply_filters( 'dmcp_seo_audit_external_batch', 60 ) );
		$started  = microtime( true );
		$done     = 0;

		$this->ext = array( 'total' => count( $urls ), 'checked' => 0, 'pending' => 0, 'blocked' => 0, 'skipped' => 0, 'ran' => true );

		foreach ( $urls as $url ) {
			$cached = $recheck ? false : get_transient( 'dmcp_xl_' . md5( $url ) );
			if ( is_array( $cached ) && isset( $cached['state'] ) ) {
				$verdicts[ $url ] = $cached;
			} else {
				$pending[] = $url;
			}
		}

		foreach ( $pending as $url ) {
			if ( $done >= $batch || ( microtime( true ) - $started ) > $seconds ) {
				++$this->ext['pending'];
				continue;
			}
			$verdicts[ $url ] = $this->probe( $url );
			set_transient( 'dmcp_xl_' . md5( $url ), $verdicts[ $url ], 'broken' === $verdicts[ $url ]['state'] ? HOUR_IN_SECONDS : 12 * HOUR_IN_SECONDS );
			++$done;
		}

		foreach ( $verdicts as $v ) {
			if ( 'blocked' === $v['state'] ) {
				++$this->ext['blocked'];
			} elseif ( 'skip' === $v['state'] ) {
				++$this->ext['skipped'];
			}
		}
		$this->ext['checked'] = count( $verdicts );

		return $verdicts;
	}

	/**
	 * Request one external URL.
	 *
	 * @param string $url URL.
	 * @return array array( 'state' => ok|broken|blocked|skip, 'label' => string )
	 */
	private function probe( $url ) {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );

		// Never request private, local or reserved addresses.
		if ( '' === $host || 'localhost' === $host || preg_match( '/\.(local|localhost|test|internal|lan|home|corp)$/', $host )
			|| ( false !== filter_var( trim( $host, '[]' ), FILTER_VALIDATE_IP ) && false === filter_var( trim( $host, '[]' ), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) ) {
			return array( 'state' => 'skip', 'label' => 'private address' );
		}

		$args = array(
			'timeout'            => 5,
			'redirection'        => 3,
			'limit_response_size' => 4096,
		);

		$res = wp_safe_remote_head( $url, $args );
		if ( ! is_wp_error( $res ) && in_array( (int) wp_remote_retrieve_response_code( $res ), array( 400, 403, 405, 501 ), true ) ) {
			$res = wp_safe_remote_get( $url, $args ); // Many servers refuse HEAD.
		}

		if ( is_wp_error( $res ) ) {
			$message = $res->get_error_message();
			if ( false !== stripos( $message, 'valid URL was not provided' ) ) {
				// WordPress refused it: either the name does not resolve or it points to a private address.
				return ( gethostbyname( $host ) === $host ) ? array( 'state' => 'broken', 'label' => 'domain not found' ) : array( 'state' => 'skip', 'label' => 'private address' );
			}
			if ( false !== stripos( $message, 'could not resolve' ) || false !== stripos( $message, 'getaddrinfo' ) ) {
				return array( 'state' => 'broken', 'label' => 'domain not found' );
			}
			if ( false !== stripos( $message, 'ssl' ) || false !== stripos( $message, 'certificate' ) ) {
				return array( 'state' => 'broken', 'label' => 'SSL error' );
			}

			return array( 'state' => 'broken', 'label' => 'no response' );
		}

		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( $code >= 200 && $code < 400 ) {
			return array( 'state' => 'ok', 'label' => (string) $code );
		}
		if ( 404 === $code || 410 === $code ) {
			return array( 'state' => 'broken', 'label' => (string) $code );
		}
		if ( $code >= 500 ) {
			return array( 'state' => 'broken', 'label' => 'server error ' . $code );
		}

		return array( 'state' => 'blocked', 'label' => (string) $code ); // 401/403/429/999...: the site refuses automated checks.
	}

	/**
	 * Post IDs that appear in any navigation menu => true.
	 *
	 * @return array
	 */
	private function menu_targets() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$ids = $wpdb->get_col( "SELECT CAST(pm2.meta_value AS UNSIGNED) FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->postmeta} pm2 ON pm2.post_id = pm.post_id AND pm2.meta_key = '_menu_item_object_id' INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id AND p.post_status = 'publish' WHERE pm.meta_key = '_menu_item_type' AND pm.meta_value = 'post_type'" );

		return array_fill_keys( array_map( 'intval', (array) $ids ), true );
	}

	/**
	 * Characters in a string.
	 *
	 * @param string $s Text.
	 * @return int
	 */
	private function len( $s ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $s ) : strlen( $s );
	}

	/**
	 * Lower-case form for comparing titles.
	 *
	 * @param string $s Text.
	 * @return string
	 */
	private function fold( $s ) {
		$s = function_exists( 'mb_strtolower' ) ? mb_strtolower( $s ) : strtolower( $s );

		return trim( preg_replace( '/\s+/u', ' ', $s ) );
	}

	/**
	 * Short form of a path for the report.
	 *
	 * @param string $path URL path.
	 * @return string
	 */
	private function shorten( $path ) {
		return ( function_exists( 'mb_strlen' ) && mb_strlen( $path ) > 80 ) ? mb_substr( $path, 0, 77 ) . '...' : $path;
	}

	// ------------------------------------------------------------------
	// Output
	// ------------------------------------------------------------------

	/**
	 * Build the text report.
	 *
	 * @param array    $results Findings per check.
	 * @param array    $checks  Checks that ran.
	 * @param int      $limit   Items per check.
	 * @param int      $count   Items scanned.
	 * @param bool     $trunc   Whether the scan was cut off.
	 * @param string   $plugin  SEO plugin.
	 * @param int      $single  1 when a single item was requested.
	 * @param string[] $types   Post types scanned.
	 * @return string
	 */
	private function format( array $results, array $checks, $limit, $count, $trunc, $plugin, $single, array $types ) {
		$names = array( 'yoast' => 'Yoast SEO', 'rankmath' => 'Rank Math', 'none' => 'none detected' );
		$total = 0;
		$lines = array();
		$body  = array();

		foreach ( $checks as $check ) {
			$rows   = isset( $results[ $check ] ) ? $results[ $check ] : array();
			$total += count( $rows );
			$lines[] = sprintf( '- %s: %d', self::CHECKS[ $check ], count( $rows ) );

			if ( ! $rows ) {
				continue;
			}
			$body[] = '';
			$body[] = sprintf( '## %s (%d)', self::CHECKS[ $check ], count( $rows ) );
			foreach ( array_slice( $rows, 0, $limit ) as $row ) {
				$body[] = sprintf( '[%d] %s — %s', $row['id'], '' !== $row['title'] ? $row['title'] : '(no title)', $row['detail'] );
			}
			if ( count( $rows ) > $limit ) {
				$body[] = sprintf( '… and %d more (raise limit, or run this check alone).', count( $rows ) - $limit );
			}
		}

		$head = array(
			sprintf( 'SEO audit — %s, %d published item(s) checked (%s). SEO plugin: %s.', $single ? 'single item' : 'whole site', $count, implode( ', ', $types ), $names[ $plugin ] ),
			sprintf( '%d finding(s):', $total ),
		);

		$notes = array();
		if ( 'none' === $plugin ) {
			$notes[] = 'No Yoast SEO or Rank Math detected: meta description, noindex checks were skipped and titles are the post titles.';
		} else {
			$notes[] = 'An empty description or title field means the SEO plugin falls back to its site-wide template; check that template before treating a missing description as an error.';
		}
		if ( $trunc ) {
			$notes[] = 'The site has more published items than one audit reads; only the first ones (by ID) were checked. Audit one post type at a time.';
		}
		if ( $this->ext['ran'] ) {
			$notes[] = sprintf( 'External links: %d of %d unique link(s) tested.', $this->ext['checked'], $this->ext['total'] );
			if ( $this->ext['pending'] > 0 ) {
				$notes[] = sprintf( '%d external link(s) are still untested (each run tests up to about 60 links or 20 seconds): call seo_audit again to continue; results already found are kept for 12 hours.', $this->ext['pending'] );
			}
			if ( $this->ext['blocked'] > 0 ) {
				$notes[] = sprintf( '%d external link(s) could not be verified because the other site refuses automated requests (401/403/429): they are not reported as broken.', $this->ext['blocked'] );
			}
			if ( $this->ext['skipped'] > 0 ) {
				$notes[] = sprintf( '%d link(s) to private/local addresses were not requested.', $this->ext['skipped'] );
			}
		}
		$notes[] = 'Read-only: no content was changed (only short-lived cached link results are stored). "orphans" counts links in post content, Elementor data and navigation menus (widgets, footers and theme templates are not seen).';

		return implode( "\n", array_merge( $head, $lines, $body, array( '' ), $notes ) );
	}
}
