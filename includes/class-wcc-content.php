<?php
/**
 * Shared content helpers — HTML sanitising and term-description storage.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DMCP_Content
 */
class DMCP_Content {

	/**
	 * Sanitise HTML for storage: post-level kses, plus <iframe> embeds from a
	 * short list of trusted hosts (video, maps). <script> and <style> are
	 * removed together with their contents — kses alone drops only the tags and
	 * leaves the code behind as visible text.
	 *
	 * @param string $content Raw HTML.
	 * @return string
	 */
	public static function kses( $content ) {
		$content = preg_replace( '~<(script|style)\b[^>]*>.*?</\1\s*>~is', '', (string) $content );

		add_filter( 'wp_kses_allowed_html', array( __CLASS__, 'allow_embed_iframes' ), 10, 2 );
		$clean = wp_kses_post( $content );
		remove_filter( 'wp_kses_allowed_html', array( __CLASS__, 'allow_embed_iframes' ), 10 );

		return preg_replace_callback(
			'~<iframe\b[^>]*>.*?</iframe>~is',
			array( __CLASS__, 'filter_iframe' ),
			$clean
		);
	}

	/**
	 * `wp_kses_allowed_html` callback: permit <iframe> in post content.
	 *
	 * @param array  $tags    Allowed tags.
	 * @param string $context kses context.
	 * @return array
	 */
	public static function allow_embed_iframes( $tags, $context ) {
		if ( 'post' === $context ) {
			$tags['iframe'] = array(
				'src'             => true,
				'width'           => true,
				'height'          => true,
				'title'           => true,
				'frameborder'     => true,
				'allow'           => true,
				'allowfullscreen' => true,
				'loading'         => true,
				'referrerpolicy'  => true,
				'class'           => true,
			);
		}

		return $tags;
	}

	/**
	 * Keep an <iframe> only when it points at a trusted embed host over HTTPS.
	 *
	 * @param array $match preg match.
	 * @return string The iframe markup, or an empty string.
	 */
	public static function filter_iframe( $match ) {
		if ( ! preg_match( '~\bsrc\s*=\s*["\']([^"\']+)["\']~i', $match[0], $m ) ) {
			return '';
		}

		$parts = wp_parse_url( html_entity_decode( $m[1] ) );
		if ( empty( $parts['scheme'] ) || 'https' !== strtolower( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}

		$host = strtolower( $parts['host'] );
		$path = isset( $parts['path'] ) ? $parts['path'] : '';

		$trusted = in_array( $host, array( 'www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'player.vimeo.com' ), true )
			|| ( 'www.google.com' === $host && 0 === strpos( $path, '/maps/embed' ) );

		return $trusted ? $match[0] : '';
	}

	/**
	 * Sanitise a custom-field (post/term meta) string. Plain text stays plain
	 * text; a value that contains HTML keeps its safe markup (headings, lists,
	 * links, ...) — needed for WYSIWYG/ACF fields — and loses anything unsafe.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	public static function sanitize_meta_string( $value ) {
		// Numbers and booleans inside arrays are left as they are.
		if ( ! is_string( $value ) ) {
			return $value;
		}

		if ( preg_match( '/<[a-z\/!]/i', $value ) ) {
			return self::kses( $value );
		}

		return sanitize_textarea_field( $value );
	}

	/**
	 * Create a term and make sure the HTML description we sanitised is exactly
	 * what ends up stored.
	 *
	 * @param string $name     Term name.
	 * @param string $taxonomy Taxonomy.
	 * @param array  $args     wp_insert_term() args; 'description' is raw HTML.
	 * @return array|WP_Error wp_insert_term() result.
	 */
	public static function insert_term( $name, $taxonomy, array $args ) {
		$html = null;
		if ( isset( $args['description'] ) ) {
			$html                = self::kses( $args['description'] );
			$args['description'] = $html;
		}

		remove_filter( 'pre_term_description', 'wp_filter_kses' );
		// Term functions unslash the name. The description is rewritten exactly below.
		$result = wp_insert_term( wp_slash( $name ), $taxonomy, $args );
		add_filter( 'pre_term_description', 'wp_filter_kses' );

		if ( ! is_wp_error( $result ) && null !== $html ) {
			self::ensure_term_description( (int) $result['term_id'], $taxonomy, $html );
		}

		return $result;
	}

	/**
	 * Update a term and make sure the HTML description we sanitised is exactly
	 * what ends up stored.
	 *
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Taxonomy.
	 * @param array  $args     wp_update_term() args; 'description' is raw HTML.
	 * @return array|WP_Error wp_update_term() result.
	 */
	public static function update_term( $term_id, $taxonomy, array $args ) {
		$html = null;
		if ( isset( $args['description'] ) ) {
			$html                = self::kses( $args['description'] );
			$args['description'] = $html;
		}

		if ( isset( $args['name'] ) ) {
			$args['name'] = wp_slash( $args['name'] );
		}

		remove_filter( 'pre_term_description', 'wp_filter_kses' );
		$result = wp_update_term( $term_id, $taxonomy, $args );
		add_filter( 'pre_term_description', 'wp_filter_kses' );

		if ( ! is_wp_error( $result ) && null !== $html ) {
			self::ensure_term_description( (int) $term_id, $taxonomy, $html );
		}

		return $result;
	}

	/**
	 * WordPress runs a term description through several filters on save
	 * (core's comment-level kses, and any security plugin, host mu-plugin or
	 * theme that hooks `pre_term_description` / `pre_{taxonomy}_description`).
	 * Removing core's filter is not enough when something else strips the HTML
	 * too, so after the term is saved, compare what was stored with what we
	 * sanitised and, if they differ, write ours directly. Our sanitising
	 * (DMCP_Content::kses) is the authority for descriptions written through
	 * this plugin.
	 *
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Taxonomy.
	 * @param string $html     Sanitised description.
	 */
	private static function ensure_term_description( $term_id, $taxonomy, $html ) {
		global $wpdb;

		$stored = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT description FROM {$wpdb->term_taxonomy} WHERE term_id = %d AND taxonomy = %s",
				$term_id,
				$taxonomy
			)
		);

		if ( null === $stored || (string) $stored === (string) $html ) {
			return;
		}

		$wpdb->update(
			$wpdb->term_taxonomy,
			array( 'description' => $html ),
			array(
				'term_id'  => $term_id,
				'taxonomy' => $taxonomy,
			),
			array( '%s' ),
			array( '%d', '%s' )
		);

		clean_term_cache( $term_id, $taxonomy );
	}

	/**
	 * Sanitise content for storage: post-level kses plus <iframe> embeds, but
	 * only for a short list of trusted embed hosts (video, maps).
	 *
	 * When updating an existing post, any top-level block that is byte-for-byte
	 * identical to one already stored in that post is left exactly as it is.
	 * It was already accepted when it was saved (e.g. a Custom HTML block with
	 * JSON-LD schema, <style>, <svg> or a <form> added by an administrator), and
	 * running it through kses again would silently delete it every time Claude
	 * edits an unrelated paragraph. Anything new or changed is still sanitised.
	 *
	 * A new or changed Custom HTML block that contains code kses would remove is
	 * rejected outright instead of being saved as a mangled leftover.
	 *
	 * @param string $content  Raw content from the tool call.
	 * @param string $existing The post's currently stored content (empty on create).
	 * @return string|WP_Error Sanitised content, or an error describing what was refused.
	 */
	public static function sanitize_content( $content, $existing = '' ) {
		$kept     = array();
		$problems = array();

		if ( false !== strpos( $content, '<!-- wp:' ) ) {
			$old_keys = array();
			if ( '' !== trim( $existing ) ) {
				foreach ( self::split_block_chunks( $existing ) as $chunk ) {
					if ( $chunk['is_block'] ) {
						$old_keys[ self::chunk_key( $chunk['text'] ) ] = true;
					}
				}
			}

			$nonce  = wp_generate_password( 10, false );
			$chunks = self::split_block_chunks( $content );

			// Walk from the end so earlier offsets stay valid while substituting.
			for ( $i = count( $chunks ) - 1; $i >= 0; $i-- ) {
				$chunk = $chunks[ $i ];
				if ( ! $chunk['is_block'] ) {
					continue;
				}

				if ( isset( $old_keys[ self::chunk_key( $chunk['text'] ) ] ) ) {
					$token          = '<!--dmcp-keep-' . $nonce . '-' . $i . '-->';
					$kept[ $token ] = $chunk['text'];
					$content        = substr_replace( $content, $token, $chunk['start'], strlen( $chunk['text'] ) );
				} elseif ( 0 === strpos( $chunk['text'], '<!-- wp:html' ) ) {
					$removed = self::removed_elements( $chunk['text'], self::kses( $chunk['text'] ) );
					if ( ! empty( $removed ) ) {
						$problems[] = implode( ', ', $removed );
					}
				}
			}
		}

		if ( ! empty( $problems ) ) {
			return new WP_Error(
				'dmcp_unsafe_html',
				sprintf(
					/* translators: %s: list of HTML elements */
					__( 'Nothing was saved. A new or changed Custom HTML block contains code that is not allowed for safety (%s). If the user explicitly asked for this code (for example JSON-LD schema), repeat the call with allow_unsafe_html=true; otherwise remove it. Blocks you leave exactly as you read them are never touched.', 'digitalindo-mcp-claude' ),
					implode( '; ', $problems )
				)
			);
		}

		$clean = self::kses( $content );

		return empty( $kept ) ? $clean : strtr( $clean, $kept );
	}

	/**
	 * Normalised comparison key for a content chunk.
	 *
	 * @param string $chunk Chunk text.
	 * @return string
	 */
	public static function chunk_key( $chunk ) {
		return trim( str_replace( "\r\n", "\n", $chunk ) );
	}

	/**
	 * Split content into its top-level pieces: each complete block comment
	 * pair (nesting respected) and the loose text between them.
	 *
	 * @param string $content Content.
	 * @return array[] Each: array( 'start' => int, 'text' => string, 'is_block' => bool ).
	 */
	public static function split_block_chunks( $content ) {
		$chunks = array();

		preg_match_all(
			'~<!--\s+(/)?wp:([a-z][a-z0-9_-]*(?:/[a-z][a-z0-9_-]*)?)(?:\s+(\{.*?\}))?\s*(/)?-->~s',
			$content,
			$tokens,
			PREG_SET_ORDER | PREG_OFFSET_CAPTURE
		);

		$depth       = 0;
		$chunk_start = 0;
		$last        = 0;

		$add_loose = function ( $from, $to ) use ( &$chunks, $content ) {
			$text = substr( $content, $from, $to - $from );
			if ( '' !== trim( $text ) ) {
				$lead     = strlen( $text ) - strlen( ltrim( $text ) );
				$chunks[] = array(
					'start'    => $from + $lead,
					'text'     => trim( $text ),
					'is_block' => false,
				);
			}
		};

		foreach ( $tokens as $token ) {
			$start    = $token[0][1];
			$end      = $start + strlen( $token[0][0] );
			$is_close = '' !== $token[1][0];
			$is_void  = isset( $token[4] ) && '' !== $token[4][0];

			if ( 0 === $depth ) {
				if ( $is_close ) {
					continue; // Stray closer — leave it as loose text.
				}

				$add_loose( $last, $start );

				if ( $is_void ) {
					$chunks[] = array(
						'start'    => $start,
						'text'     => substr( $content, $start, $end - $start ),
						'is_block' => true,
					);
					$last = $end;
				} else {
					$chunk_start = $start;
					$depth       = 1;
				}
				continue;
			}

			if ( $is_close ) {
				$depth--;
				if ( 0 === $depth ) {
					$chunks[] = array(
						'start'    => $chunk_start,
						'text'     => substr( $content, $chunk_start, $end - $chunk_start ),
						'is_block' => true,
					);
					$last = $end;
				}
			} elseif ( ! $is_void ) {
				$depth++;
			}
		}

		if ( $depth > 0 ) {
			// Unterminated block — keep everything from its start as one chunk.
			$chunks[] = array(
				'start'    => $chunk_start,
				'text'     => substr( $content, $chunk_start ),
				'is_block' => true,
			);
		} else {
			$add_loose( $last, strlen( $content ) );
		}

		return $chunks;
	}

	/**
	 * Elements present in the submitted content but missing from the stored
	 * version (removed by sanitisation).
	 *
	 * @param string $submitted Content as sent by the client.
	 * @param string $stored    Content as stored.
	 * @return string[] e.g. array( '<script> ×1', '<form> ×2' ).
	 */
	public static function removed_elements( $submitted, $stored ) {
		$watch   = array( 'script', 'style', 'iframe', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'object', 'embed', 'link', 'meta' );
		$removed = array();

		foreach ( $watch as $tag ) {
			$before = preg_match_all( '~<' . $tag . '\b~i', $submitted );
			$after  = preg_match_all( '~<' . $tag . '\b~i', $stored );
			if ( $before > $after ) {
				$removed[] = '<' . $tag . '> ×' . ( $before - $after );
			}
		}

		return $removed;
	}

	/**
	 * Describe removed elements so nothing disappears silently.
	 *
	 * @param string $submitted Content as sent by the client.
	 * @param string $stored    Content as stored.
	 * @return string Empty string when nothing was removed, otherwise a notice line.
	 */
	public static function removed_elements_notice( $submitted, $stored ) {
		$removed = self::removed_elements( $submitted, $stored );

		if ( empty( $removed ) ) {
			return '';
		}

		return "\n" . sprintf(
			/* translators: %s: list of removed HTML elements */
			__( 'Notice: these elements are not allowed in new or changed content and were removed for safety: %s. Blocks you did not change are never touched. To deliberately keep such code, repeat the call with allow_unsafe_html=true (needs the unfiltered_html capability).', 'digitalindo-mcp-claude' ),
			implode( ', ', $removed )
		);
	}

	/**
	 * Split HTML into its top-level nodes, respecting nesting (so a nested
	 * <ul> stays inside its parent list instead of ending it early).
	 *
	 * @param string $html HTML.
	 * @return array[] Each node: array( 'kind' => 'text'|'element', 'tag' => string, 'html' => string ).
	 */
	public static function split_top_level( $html ) {
		$void  = array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr' );
		$nodes = array();

		preg_match_all(
			'~<!--.*?-->|</?([a-zA-Z][a-zA-Z0-9-]*)(?:"[^"]*"|\'[^\']*\'|[^>"\'])*>~s',
			$html,
			$tokens,
			PREG_SET_ORDER | PREG_OFFSET_CAPTURE
		);

		$last       = 0;
		$stack      = array();
		$node_start = 0;
		$node_tag   = '';

		$push_text = function ( $from, $to ) use ( &$nodes, $html ) {
			$text = trim( substr( $html, $from, $to - $from ) );
			if ( '' !== $text ) {
				$raw_text = substr( $html, $from, $to - $from );
				$nodes[]  = array(
					'kind'  => 'text',
					'tag'   => '',
					'html'  => $text,
					'start' => $from + ( strlen( $raw_text ) - strlen( ltrim( $raw_text ) ) ),
				);
			}
		};

		foreach ( $tokens as $token ) {
			$raw   = $token[0][0];
			$start = $token[0][1];
			$end   = $start + strlen( $raw );

			if ( 0 === strpos( $raw, '<!--' ) ) {
				continue;
			}

			$tag      = strtolower( $token[1][0] );
			$is_close = '/' === $raw[1];
			$is_void  = in_array( $tag, $void, true ) || '/>' === substr( $raw, -2 );

			if ( empty( $stack ) ) {
				if ( $is_close ) {
					// Stray closing tag at top level — drop it.
					$push_text( $last, $start );
					$last = $end;
					continue;
				}

				$push_text( $last, $start );

				if ( $is_void ) {
					$nodes[] = array( 'kind' => 'element', 'tag' => $tag, 'html' => $raw, 'start' => $start );
					$last    = $end;
				} else {
					$stack      = array( $tag );
					$node_start = $start;
					$node_tag   = $tag;
				}
				continue;
			}

			if ( $is_void ) {
				continue;
			}

			if ( ! $is_close ) {
				$stack[] = $tag;
				continue;
			}

			$pos = array_search( $tag, array_reverse( $stack, true ), true );
			if ( false === $pos ) {
				continue; // Stray close inside an element.
			}
			$stack = array_slice( $stack, 0, $pos );

			if ( empty( $stack ) ) {
				$nodes[] = array( 'kind' => 'element', 'tag' => $node_tag, 'html' => substr( $html, $node_start, $end - $node_start ), 'start' => $node_start );
				$last    = $end;
			}
		}

		if ( ! empty( $stack ) ) {
			// Unclosed element — keep everything from its start as-is.
			$nodes[] = array( 'kind' => 'element', 'tag' => $node_tag, 'html' => substr( $html, $node_start ), 'start' => $node_start );
		} else {
			$push_text( $last, strlen( $html ) );
		}

		return $nodes;
	}

	/**
	 * Convert raw HTML or plain text to Gutenberg block markup.
	 *
	 * Skips conversion if the site is configured to use the Classic editor.
	 * Content that already has block markers is kept as-is, except for any
	 * loose (non-block) HTML or text sitting between the blocks — for example a
	 * paragraph Claude inserted without block comments while editing — which is
	 * converted so it does not end up as an unparsable "Classic" fragment.
	 * Nothing is ever dropped: elements without a matching core block (tables,
	 * divs, embeds, ...) and loose text are preserved as HTML / paragraph blocks.
	 *
	 * @param string $content Raw content.
	 * @return string Block markup (or original content for classic mode).
	 */
	public static function to_blocks( $content ) {
		$settings = get_option( 'dmcp_settings', array() );
		$format   = isset( $settings['content_format'] ) ? $settings['content_format'] : 'block';

		if ( 'classic' === $format ) {
			return $content;
		}

		$content = trim( $content );

		if ( '' === $content ) {
			return '';
		}

		// Already has Gutenberg block markers — keep the blocks, convert only loose segments.
		if ( strpos( $content, '<!-- wp:' ) !== false ) {
			$chunks = self::split_block_chunks( $content );

			for ( $i = count( $chunks ) - 1; $i >= 0; $i-- ) {
				$chunk = $chunks[ $i ];
				if ( $chunk['is_block'] ) {
					continue;
				}

				// Bare HTML comments (e.g. <!--more-->) are not content to wrap.
				if ( '' === trim( preg_replace( '~<!--.*?-->~s', '', $chunk['text'] ) ) ) {
					continue;
				}

				$content = substr_replace( $content, self::html_to_blocks( $chunk['text'] ), $chunk['start'], strlen( $chunk['text'] ) );
			}

			return $content;
		}

		return self::html_to_blocks( $content );
	}

	/**
	 * Convert marker-less HTML or plain text into block markup.
	 *
	 * @param string $content Content without block comments.
	 * @return string
	 */
	public static function html_to_blocks( $content ) {
		// Plain text (no HTML tags) — split into paragraph blocks.
		if ( ! preg_match( '/<[a-zA-Z]/', $content ) ) {
			$chunks = array_filter( array_map( 'trim', explode( "\n\n", $content ) ) );
			$blocks = array();
			foreach ( $chunks as $chunk ) {
				$blocks[] = "<!-- wp:paragraph -->\n<p>" . nl2br( esc_html( $chunk ) ) . "</p>\n<!-- /wp:paragraph -->";
			}
			return implode( "\n\n", $blocks );
		}

		$output = array();

		foreach ( self::split_top_level( $content ) as $node ) {
			$full = $node['html'];
			$tag  = $node['tag'];

			if ( 'text' === $node['kind'] ) {
				$output[] = "<!-- wp:paragraph -->\n<p>" . nl2br( $full ) . "</p>\n<!-- /wp:paragraph -->";
			} elseif ( preg_match( '/^h([1-6])$/', $tag, $h ) ) {
				$output[] = "<!-- wp:heading {\"level\":{$h[1]}} -->\n{$full}\n<!-- /wp:heading -->";
			} elseif ( 'p' === $tag ) {
				$output[] = "<!-- wp:paragraph -->\n{$full}\n<!-- /wp:paragraph -->";
			} elseif ( 'ul' === $tag ) {
				$output[] = "<!-- wp:list -->\n{$full}\n<!-- /wp:list -->";
			} elseif ( 'ol' === $tag ) {
				$output[] = "<!-- wp:list {\"ordered\":true} -->\n{$full}\n<!-- /wp:list -->";
			} elseif ( 'blockquote' === $tag ) {
				$output[] = "<!-- wp:quote -->\n{$full}\n<!-- /wp:quote -->";
			} elseif ( 'pre' === $tag ) {
				$output[] = "<!-- wp:preformatted -->\n{$full}\n<!-- /wp:preformatted -->";
			} elseif ( 'figure' === $tag && false !== stripos( $full, '<img' ) && false === stripos( $full, '<table' ) ) {
				$output[] = "<!-- wp:image -->\n{$full}\n<!-- /wp:image -->";
			} else {
				$output[] = "<!-- wp:html -->\n{$full}\n<!-- /wp:html -->";
			}
		}

		return implode( "\n\n", $output );
	}

	/**
	 * Whether the caller asked to keep unsafe HTML AND is allowed to.
	 *
	 * @param array $args Tool arguments.
	 * @return bool
	 */
	public static function unsafe_html_allowed( array $args ) {
		return ! empty( $args['allow_unsafe_html'] ) && current_user_can( 'unfiltered_html' );
	}
}
