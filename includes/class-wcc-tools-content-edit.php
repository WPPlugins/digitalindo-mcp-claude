<?php
/**
 * Partial content-editing tools — change one part of a post, page or product
 * description on the server without resending (and risking) the whole content.
 *
 * Tools: get_post_outline, replace_in_post, add_link_in_post, insert_in_post,
 * replace_block, delete_block.
 *
 * Content is addressed by "units": the top-level blocks of block-editor content
 * (or the top-level HTML elements of classic content), numbered from 0 as shown
 * by get_post_outline. Every edit goes through the same sanitising pipeline as
 * update_post, so blocks that are not touched are never altered.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DMCP_Tools_ContentEdit
 */
class DMCP_Tools_ContentEdit {

	/**
	 * Return callable map: tool_name => callable.
	 *
	 * @return array
	 */
	public function get_tools() {
		return array(
			'get_post_outline'  => array( $this, 'get_post_outline' ),
			'replace_in_post'   => array( $this, 'replace_in_post' ),
			'add_link_in_post'  => array( $this, 'add_link_in_post' ),
			'insert_in_post'    => array( $this, 'insert_in_post' ),
			'replace_block'     => array( $this, 'replace_block' ),
			'delete_block'      => array( $this, 'delete_block' ),
		);
	}

	/**
	 * Return MCP tool definitions (schema) for tools/list.
	 *
	 * @return array
	 */
	public function get_tool_definitions() {
		$post_id = array( 'type' => 'integer', 'description' => 'Post, page or product ID.' );
		$field   = array( 'type' => 'string', 'enum' => array( 'content', 'excerpt' ), 'description' => 'Which text to edit: "content" (default; a product\'s long description) or "excerpt" (a post\'s excerpt / a product\'s short description).' );
		$unsafe  = array( 'type' => 'boolean', 'description' => 'Keep <script>, <style>, <form> etc. in the text you send (e.g. JSON-LD). Only when the user explicitly asked; needs the unfiltered_html capability. Default: false.' );

		return array(
			array(
				'name'        => 'get_post_outline',
				'description' => 'Show a numbered outline of a post/page/product: each top-level block (or HTML element) with its number, type, heading level and a text preview, plus the heading sections. Use these block numbers with insert_in_post, replace_block, delete_block and the block_index options. Read this before making a targeted edit.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => $post_id,
						'field'   => $field,
					),
					'required' => array( 'post_id' ),
				),
			),
			array(
				'name'        => 'replace_in_post',
				'description' => 'Find text in a post and replace it, without resending the whole content. The search runs on the stored HTML, so it can also change links and markup. If the text appears more than once you must say which one (occurrence, or block_index from get_post_outline) or pass occurrence="all". Everything else stays untouched.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'           => $post_id,
						'search'            => array( 'type' => 'string', 'description' => 'Exact text/HTML to find.' ),
						'replace'           => array( 'type' => 'string', 'description' => 'Replacement (may be empty to delete the text).' ),
						'occurrence'        => array( 'type' => 'string', 'description' => '"all", or a number (1 = first match, 2 = second, ...). Omit when the text is unique.' ),
						'block_index'       => array( 'type' => 'integer', 'description' => 'Only search inside this block number (see get_post_outline).' ),
						'case_sensitive'    => array( 'type' => 'boolean', 'description' => 'Default: true.' ),
						'field'             => $field,
						'allow_unsafe_html' => $unsafe,
					),
					'required' => array( 'post_id', 'search', 'replace' ),
				),
			),
			array(
				'name'        => 'add_link_in_post',
				'description' => 'Turn a word or phrase in a post into a link, without resending the content. Only plain text is linked (never inside an existing link, code, or tag attribute). If the phrase appears more than once, say which with occurrence or block_index, or use occurrence="all".',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'        => $post_id,
						'text'           => array( 'type' => 'string', 'description' => 'The word/phrase to turn into a link (matched case-insensitively unless case_sensitive=true).' ),
						'url'            => array( 'type' => 'string', 'description' => 'Link target: http(s) URL, mailto:/tel:, or a /relative path.' ),
						'occurrence'     => array( 'type' => 'string', 'description' => '"all", or a number (1 = first match). Omit when the phrase is unique.' ),
						'block_index'    => array( 'type' => 'integer', 'description' => 'Only look inside this block number (see get_post_outline).' ),
						'new_tab'        => array( 'type' => 'boolean', 'description' => 'Open in a new tab (adds rel="noopener noreferrer"). Default: false.' ),
						'nofollow'       => array( 'type' => 'boolean', 'description' => 'Add rel="nofollow". Default: false.' ),
						'case_sensitive' => array( 'type' => 'boolean', 'description' => 'Default: false.' ),
						'field'          => $field,
					),
					'required' => array( 'post_id', 'text', 'url' ),
				),
			),
			array(
				'name'        => 'insert_in_post',
				'description' => 'Insert new content at a precise spot: the start or end, before/after a numbered block, right after a heading, before a heading, or at the end of a heading\'s section (just before the next heading of the same or higher level). The new content is converted to blocks automatically. Nothing else is changed.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'           => $post_id,
						'content'           => array( 'type' => 'string', 'description' => 'HTML or plain text to insert.' ),
						'where'             => array( 'type' => 'string', 'enum' => array( 'start', 'end', 'before_block', 'after_block', 'after_heading', 'before_heading', 'end_of_section' ), 'description' => 'Where to insert. before_block/after_block need block_index; the heading options need heading (its text) or block_index (the heading\'s number).' ),
						'block_index'       => array( 'type' => 'integer', 'description' => 'Block number (see get_post_outline).' ),
						'heading'           => array( 'type' => 'string', 'description' => 'Heading text to locate (case-insensitive; must be unique, otherwise use block_index).' ),
						'field'             => $field,
						'allow_unsafe_html' => $unsafe,
					),
					'required' => array( 'post_id', 'content', 'where' ),
				),
			),
			array(
				'name'        => 'replace_block',
				'description' => 'Replace one whole block (for example one paragraph, list or heading) with new content. Use expect to guard against a wrong number: the call fails if the block does not contain that text.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'           => $post_id,
						'block_index'       => array( 'type' => 'integer', 'description' => 'Block number (see get_post_outline).' ),
						'content'           => array( 'type' => 'string', 'description' => 'New HTML or plain text for that block (converted to blocks).' ),
						'expect'            => array( 'type' => 'string', 'description' => 'Safety check: text the block is expected to contain.' ),
						'field'             => $field,
						'allow_unsafe_html' => $unsafe,
					),
					'required' => array( 'post_id', 'block_index', 'content' ),
				),
			),
			array(
				'name'        => 'delete_block',
				'description' => 'Delete one block (for example one paragraph) from a post. Use expect to guard against a wrong number. The previous version stays available in the post\'s revisions.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'     => $post_id,
						'block_index' => array( 'type' => 'integer', 'description' => 'Block number (see get_post_outline).' ),
						'expect'      => array( 'type' => 'string', 'description' => 'Safety check: text the block is expected to contain.' ),
						'field'       => $field,
					),
					'required' => array( 'post_id', 'block_index' ),
				),
			),
		);
	}

	// -------------------------------------------------------------------------
	// Shared helpers
	// -------------------------------------------------------------------------

	/**
	 * Load the post and the text being edited.
	 *
	 * @param array $args Tool arguments.
	 * @return array|string Context array, or an error message.
	 */
	private function load( array $args ) {
		$post = ! empty( $args['post_id'] ) ? get_post( absint( $args['post_id'] ) ) : null;
		if ( ! $post ) {
			return __( 'Post not found.', 'digitalindo-mcp-claude' );
		}
		if ( ! in_array( $post->post_type, DMCP_MCP_Server::writable_post_types(), true ) ) {
			return __( 'This post type cannot be edited with this tool.', 'digitalindo-mcp-claude' );
		}

		$field = ( isset( $args['field'] ) && 'excerpt' === $args['field'] ) ? 'excerpt' : 'content';
		$text  = 'excerpt' === $field ? $post->post_excerpt : $post->post_content;

		return array(
			'post'  => $post,
			'field' => $field,
			'text'  => $text,
			'units' => $this->units( $text ),
		);
	}

	/**
	 * Split text into numbered top-level units.
	 *
	 * @param string $text Stored content.
	 * @return array[] Each: start, text, name, level, preview.
	 */
	private function units( $text ) {
		$units = array();

		if ( false !== strpos( $text, '<!-- wp:' ) ) {
			foreach ( DMCP_Content::split_block_chunks( $text ) as $chunk ) {
				$name  = 'text';
				$level = 0;

				if ( $chunk['is_block'] ) {
					if ( preg_match( '~^<!--\s+wp:([a-z][a-z0-9_-]*(?:/[a-z][a-z0-9_-]*)?)(?:\s+(\{.*?\}))?\s*/?-->~s', $chunk['text'], $m ) ) {
						$name = preg_replace( '~^core/~', '', $m[1] );
						if ( 'heading' === $name ) {
							$attrs = isset( $m[2] ) ? json_decode( $m[2], true ) : array();
							$level = isset( $attrs['level'] ) ? (int) $attrs['level'] : 2;
						}
					}
				} elseif ( preg_match( '/<[a-z]/i', $chunk['text'] ) ) {
					$name = 'html';
				}

				$units[] = array(
					'start'   => $chunk['start'],
					'text'    => $chunk['text'],
					'name'    => $name,
					'level'   => $level,
					'preview' => $this->preview( $chunk['text'] ),
				);
			}

			return $units;
		}

		if ( '' === trim( $text ) ) {
			return array();
		}

		foreach ( DMCP_Content::split_top_level( $text ) as $node ) {
			$tag   = $node['tag'];
			$level = preg_match( '/^h([1-6])$/', $tag, $m ) ? (int) $m[1] : 0;

			$units[] = array(
				'start'   => $node['start'],
				'text'    => $node['html'],
				'name'    => '' === $tag ? 'text' : $tag,
				'level'   => $level,
				'preview' => $this->preview( $node['html'] ),
			);
		}

		return $units;
	}

	/**
	 * Short plain-text preview.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private function preview( $html ) {
		$plain = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( preg_replace( '~<!--.*?-->~s', '', $html ) ) ) );

		return mb_strimwidth( $plain, 0, 70, '…' );
	}

	/**
	 * Human label for a unit.
	 *
	 * @param array $unit Unit.
	 * @return string
	 */
	private function label( array $unit ) {
		return $unit['level'] ? $unit['name'] . ' h' . $unit['level'] : $unit['name'];
	}

	/**
	 * Index of the unit that contains a byte offset.
	 *
	 * @param array $units  Units.
	 * @param int   $offset Offset.
	 * @return int|null
	 */
	private function unit_at( array $units, $offset ) {
		foreach ( $units as $i => $unit ) {
			if ( $offset >= $unit['start'] && $offset < $unit['start'] + strlen( $unit['text'] ) ) {
				return $i;
			}
		}

		return null;
	}

	/**
	 * Whether this edit should produce block markup.
	 *
	 * @param array $ctx Context from load().
	 * @return bool
	 */
	private function uses_blocks( array $ctx ) {
		if ( 'content' !== $ctx['field'] ) {
			return false;
		}
		if ( 'product' === $ctx['post']->post_type && false === strpos( $ctx['text'], '<!-- wp:' ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Parse the occurrence option.
	 *
	 * @param array $args Tool arguments.
	 * @return string|int|null 'all', a 1-based number, or null when unspecified.
	 */
	private function parse_occurrence( array $args ) {
		if ( ! isset( $args['occurrence'] ) || '' === trim( (string) $args['occurrence'] ) ) {
			return null;
		}

		$value = strtolower( trim( (string) $args['occurrence'] ) );
		if ( 'all' === $value ) {
			return 'all';
		}
		if ( 'first' === $value ) {
			return 1;
		}

		return max( 1, (int) $value );
	}

	/**
	 * Pick which matches to act on, or build an error.
	 *
	 * @param array       $matches    Match offsets (ascending) => length pairs: array( array( pos, len ) ).
	 * @param string|int|null $occurrence Parsed occurrence option.
	 * @param array       $units      Units.
	 * @param string      $text       Full text.
	 * @param string      $what       What was searched for.
	 * @return array|string Selected matches, or an error message.
	 */
	private function select_matches( array $matches, $occurrence, array $units, $text, $what ) {
		$count = count( $matches );

		if ( 0 === $count ) {
			return sprintf(
				/* translators: %s: searched text */
				__( '"%s" was not found. Check the exact stored text with get_post (the search is on the stored HTML, so formatting tags inside the phrase can split it) or narrow it down with get_post_outline.', 'digitalindo-mcp-claude' ),
				$what
			);
		}

		if ( 'all' === $occurrence ) {
			return $matches;
		}

		if ( null === $occurrence ) {
			if ( 1 === $count ) {
				return $matches;
			}

			$where = array();
			foreach ( array_slice( $matches, 0, 8 ) as $n => $match ) {
				$idx     = $this->unit_at( $units, $match[0] );
				$where[] = sprintf( '#%d in block %s: …%s…', $n + 1, null === $idx ? '?' : $idx, $this->context( $text, $match[0], $match[1] ) );
			}

			return sprintf(
				/* translators: 1: searched text, 2: count, 3: list */
				__( '"%1$s" appears %2$d times, so it is ambiguous. Pass occurrence (a number, or "all") or block_index. Matches: %3$s', 'digitalindo-mcp-claude' ),
				$what,
				$count,
				implode( ' | ', $where )
			);
		}

		if ( $occurrence > $count ) {
			return sprintf(
				/* translators: 1: requested occurrence, 2: count */
				__( 'occurrence %1$d requested but there are only %2$d match(es).', 'digitalindo-mcp-claude' ),
				$occurrence,
				$count
			);
		}

		return array( $matches[ $occurrence - 1 ] );
	}

	/**
	 * Short text around a match, for messages.
	 *
	 * @param string $text   Text.
	 * @param int    $pos    Offset.
	 * @param int    $length Match length.
	 * @return string
	 */
	private function context( $text, $pos, $length ) {
		$from = max( 0, $pos - 25 );
		$slice = substr( $text, $from, $length + 50 );

		return trim( preg_replace( '/\s+/', ' ', $slice ) );
	}

	/**
	 * Find all occurrences of a needle, optionally restricted to a range.
	 *
	 * @param string $text           Haystack.
	 * @param string $needle         Needle.
	 * @param bool   $case_sensitive Case-sensitive match.
	 * @param int    $from           Range start.
	 * @param int    $to             Range end (exclusive).
	 * @return array[] array( array( pos, len ) ).
	 */
	private function find_all( $text, $needle, $case_sensitive, $from = 0, $to = null ) {
		$to      = null === $to ? strlen( $text ) : $to;
		$matches = array();
		$len     = strlen( $needle );
		$offset  = $from;

		if ( 0 === $len ) {
			return $matches;
		}

		while ( $offset < $to ) {
			$pos = $case_sensitive ? strpos( $text, $needle, $offset ) : stripos( $text, $needle, $offset );
			if ( false === $pos || $pos + $len > $to ) {
				break;
			}
			$matches[] = array( $pos, $len );
			$offset    = $pos + $len;
		}

		return $matches;
	}

	/**
	 * Validate an optional block_index against the units.
	 *
	 * @param array $args  Tool arguments.
	 * @param array $units Units.
	 * @return int|null|string Index, null when absent, or an error message.
	 */
	private function block_index( array $args, array $units ) {
		if ( ! isset( $args['block_index'] ) ) {
			return null;
		}

		$index = (int) $args['block_index'];
		if ( $index < 0 || $index >= count( $units ) ) {
			return sprintf(
				/* translators: 1: requested index, 2: number of blocks */
				__( 'block_index %1$d does not exist — this content has %2$d block(s), numbered from 0. Use get_post_outline.', 'digitalindo-mcp-claude' ),
				$index,
				count( $units )
			);
		}

		return $index;
	}

	/**
	 * Sanitise, convert and store the edited text, then build the reply.
	 *
	 * @param array  $ctx     Context from load().
	 * @param string $new     New full text.
	 * @param array  $args    Tool arguments.
	 * @param string $summary What was done (first line of the reply).
	 * @return array MCP content result.
	 */
	private function commit( array $ctx, $new, array $args, $summary ) {
		$post  = $ctx['post'];
		$field = $ctx['field'];

		if ( 'content' === $field ) {
			$safe = DMCP_Content::unsafe_html_allowed( $args ) ? $new : DMCP_Content::sanitize_content( $new, $ctx['text'] );
			if ( is_wp_error( $safe ) ) {
				return DMCP_MCP_Server::tool_error( $safe->get_error_message() );
			}
			$final  = $this->uses_blocks( $ctx ) ? DMCP_Content::to_blocks( $safe ) : $safe;
			$column = 'post_content';
		} else {
			$final  = 'product' === $post->post_type ? DMCP_Content::kses( $new ) : sanitize_textarea_field( $new );
			$column = 'post_excerpt';
		}

		if ( $final === $ctx['text'] ) {
			return DMCP_MCP_Server::tool_error( __( 'Nothing changed — the result is identical to what is already stored.', 'digitalindo-mcp-claude' ) );
		}

		$result = wp_update_post(
			wp_slash(
				array(
					'ID'    => $post->ID,
					$column => $final,
				)
			),
			true
		);

		if ( is_wp_error( $result ) ) {
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		$notes = DMCP_Content::removed_elements_notice( $new, $final );

		if ( 'content' === $field && 'builder' === get_post_meta( $post->ID, '_elementor_edit_mode', true ) ) {
			$notes .= "\n" . __( 'Warning: this page is built with Elementor, which renders its own layout data — this change to the post body will NOT change what visitors see. Use the elementor_* tools to edit the visible page.', 'digitalindo-mcp-claude' );
		}

		$units = $this->units( $final );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: summary, 2: post ID, 3: block count, 4: URL */
				__( "%1\$s\nPost %2\$d now has %3\$d top-level block(s). The previous version is in the post's revisions.\nURL: %4\$s", 'digitalindo-mcp-claude' ),
				$summary,
				$post->ID,
				count( $units ),
				get_permalink( $post->ID )
			) . $notes
		);
	}

	// -------------------------------------------------------------------------
	// Tools
	// -------------------------------------------------------------------------

	/**
	 * Numbered outline of the content.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function get_post_outline( $args ) {
		$ctx = $this->load( $args );
		if ( is_string( $ctx ) ) {
			return DMCP_MCP_Server::tool_error( $ctx );
		}

		$units = $ctx['units'];
		if ( empty( $units ) ) {
			return DMCP_MCP_Server::tool_success( __( 'This content is empty.', 'digitalindo-mcp-claude' ) );
		}

		$lines = array();
		foreach ( array_slice( $units, 0, 300, true ) as $i => $unit ) {
			$lines[] = sprintf( '#%d  %-14s %s', $i, $this->label( $unit ), '' === $unit['preview'] ? '(no text)' : '"' . $unit['preview'] . '"' );
		}

		$sections = array();
		foreach ( $units as $i => $unit ) {
			if ( $unit['level'] ) {
				$end        = $this->section_end( $units, $i );
				$sections[] = sprintf( '"%s" (h%d): blocks #%d–#%d', $unit['preview'], $unit['level'], $i, $end - 1 );
			}
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: title, 2: type, 3: block count */
				__( "\"%1\$s\" — %2\$s content, %3\$d top-level block(s):\n\n", 'digitalindo-mcp-claude' ),
				$ctx['post']->post_title,
				false !== strpos( $ctx['text'], '<!-- wp:' ) ? 'block-editor' : 'classic HTML',
				count( $units )
			) . implode( "\n", $lines ) . ( count( $units ) > 300 ? "\n… (first 300 shown)" : '' ) . ( $sections ? "\n\nSections:\n" . implode( "\n", $sections ) : '' )
		);
	}

	/**
	 * Exclusive end index of the section started by a heading unit.
	 *
	 * @param array $units Units.
	 * @param int   $i     Heading unit index.
	 * @return int
	 */
	private function section_end( array $units, $i ) {
		$level = $units[ $i ]['level'];
		$count = count( $units );

		for ( $j = $i + 1; $j < $count; $j++ ) {
			if ( $units[ $j ]['level'] && $units[ $j ]['level'] <= $level ) {
				return $j;
			}
		}

		return $count;
	}

	/**
	 * Find-and-replace inside a post.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function replace_in_post( $args ) {
		$ctx = $this->load( $args );
		if ( is_string( $ctx ) ) {
			return DMCP_MCP_Server::tool_error( $ctx );
		}
		if ( ! isset( $args['search'] ) || '' === (string) $args['search'] || ! isset( $args['replace'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'search (non-empty) and replace are required.', 'digitalindo-mcp-claude' ) );
		}

		$index = $this->block_index( $args, $ctx['units'] );
		if ( is_string( $index ) ) {
			return DMCP_MCP_Server::tool_error( $index );
		}

		$text   = $ctx['text'];
		$from   = 0;
		$to     = null;
		if ( null !== $index ) {
			$from = $ctx['units'][ $index ]['start'];
			$to   = $from + strlen( $ctx['units'][ $index ]['text'] );
		}

		$case    = ! isset( $args['case_sensitive'] ) || ! empty( $args['case_sensitive'] );
		$matches = $this->find_all( $text, (string) $args['search'], $case, $from, $to );
		$chosen  = $this->select_matches( $matches, $this->parse_occurrence( $args ), $ctx['units'], $text, (string) $args['search'] );

		if ( is_string( $chosen ) ) {
			return DMCP_MCP_Server::tool_error( $chosen );
		}

		$blocks = array();
		foreach ( $chosen as $match ) {
			$idx      = $this->unit_at( $ctx['units'], $match[0] );
			$blocks[] = null === $idx ? '?' : $idx;
		}

		$before = $this->context( $text, $chosen[0][0], $chosen[0][1] );

		// Apply from the end so earlier offsets stay valid.
		$new = $text;
		foreach ( array_reverse( $chosen ) as $match ) {
			$new = substr_replace( $new, (string) $args['replace'], $match[0], $match[1] );
		}

		$first_pos = $chosen[0][0];
		$after     = $this->context( $new, $first_pos, strlen( (string) $args['replace'] ) );

		return $this->commit(
			$ctx,
			$new,
			$args,
			sprintf(
				/* translators: 1: count, 2: block list, 3: before, 4: after */
				__( "Replaced %1\$d occurrence(s) in block(s) #%2\$s.\nBefore: …%3\$s…\nAfter:  …%4\$s…", 'digitalindo-mcp-claude' ),
				count( $chosen ),
				implode( ', #', array_unique( $blocks ) ),
				$before,
				$after
			)
		);
	}

	/**
	 * Wrap a phrase in a link.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function add_link_in_post( $args ) {
		$ctx = $this->load( $args );
		if ( is_string( $ctx ) ) {
			return DMCP_MCP_Server::tool_error( $ctx );
		}
		if ( ! isset( $args['text'] ) || '' === trim( (string) $args['text'] ) || empty( $args['url'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'text and url are required.', 'digitalindo-mcp-claude' ) );
		}

		$url = trim( (string) $args['url'] );
		if ( ! preg_match( '~^(https?://|mailto:|tel:|/|#)~i', $url ) ) {
			return DMCP_MCP_Server::tool_error( __( 'url must start with http://, https://, mailto:, tel:, / or #.', 'digitalindo-mcp-claude' ) );
		}
		$url = esc_url_raw( $url, array( 'http', 'https', 'mailto', 'tel' ) );
		if ( '' === $url ) {
			return DMCP_MCP_Server::tool_error( __( 'The url is not valid.', 'digitalindo-mcp-claude' ) );
		}

		$index = $this->block_index( $args, $ctx['units'] );
		if ( is_string( $index ) ) {
			return DMCP_MCP_Server::tool_error( $index );
		}

		$text = $ctx['text'];
		$from = 0;
		$to   = strlen( $text );
		if ( null !== $index ) {
			$from = $ctx['units'][ $index ]['start'];
			$to   = $from + strlen( $ctx['units'][ $index ]['text'] );
		}

		$needle = (string) $args['text'];
		$case   = ! empty( $args['case_sensitive'] );

		// Walk the markup and collect matches that sit in plain text only.
		$parts   = preg_split( '~(<!--.*?-->|<[^>]+>)~s', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_OFFSET_CAPTURE );
		$in_link = 0;
		$skip    = 0;
		$matches = array();

		foreach ( $parts as $part ) {
			list( $segment, $offset ) = $part;

			if ( '' === $segment ) {
				continue;
			}

			if ( '<' === $segment[0] ) {
				if ( preg_match( '~^<(/?)([a-z0-9-]+)~i', $segment, $m ) && 0 !== strpos( $segment, '<!--' ) ) {
					$tag    = strtolower( $m[2] );
					$closer = '/' === $m[1];
					if ( 'a' === $tag ) {
						$in_link += $closer ? -1 : 1;
						$in_link  = max( 0, $in_link );
					} elseif ( in_array( $tag, array( 'script', 'style', 'code', 'pre', 'textarea', 'button' ), true ) ) {
						$skip += $closer ? -1 : 1;
						$skip  = max( 0, $skip );
					}
				}
				continue;
			}

			if ( $in_link > 0 || $skip > 0 || $offset + strlen( $segment ) <= $from || $offset >= $to ) {
				continue;
			}

			foreach ( $this->find_all( $segment, $needle, $case ) as $match ) {
				$pos = $offset + $match[0];
				if ( $pos >= $from && $pos + $match[1] <= $to ) {
					$matches[] = array( $pos, $match[1] );
				}
			}
		}

		$chosen = $this->select_matches( $matches, $this->parse_occurrence( $args ), $ctx['units'], $text, $needle );
		if ( is_string( $chosen ) ) {
			return DMCP_MCP_Server::tool_error( $chosen . ' ' . __( '(Text inside existing links, code or tag attributes is never linked.)', 'digitalindo-mcp-claude' ) );
		}

		$rel = array();
		if ( ! empty( $args['new_tab'] ) ) {
			$rel[] = 'noopener';
			$rel[] = 'noreferrer';
		}
		if ( ! empty( $args['nofollow'] ) ) {
			$rel[] = 'nofollow';
		}
		$open = '<a href="' . esc_url( $url ) . '"' . ( ! empty( $args['new_tab'] ) ? ' target="_blank"' : '' ) . ( $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '' ) . '>';

		$blocks = array();
		$new    = $text;
		foreach ( array_reverse( $chosen ) as $match ) {
			$original = substr( $new, $match[0], $match[1] );
			$new      = substr_replace( $new, $open . $original . '</a>', $match[0], $match[1] );
		}
		foreach ( $chosen as $match ) {
			$idx      = $this->unit_at( $ctx['units'], $match[0] );
			$blocks[] = null === $idx ? '?' : $idx;
		}

		return $this->commit(
			$ctx,
			$new,
			$args,
			sprintf(
				/* translators: 1: count, 2: text, 3: url, 4: blocks */
				__( 'Linked %1$d occurrence(s) of "%2$s" to %3$s in block(s) #%4$s.', 'digitalindo-mcp-claude' ),
				count( $chosen ),
				$needle,
				$url,
				implode( ', #', array_unique( $blocks ) )
			)
		);
	}

	/**
	 * Insert content at a position.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function insert_in_post( $args ) {
		$ctx = $this->load( $args );
		if ( is_string( $ctx ) ) {
			return DMCP_MCP_Server::tool_error( $ctx );
		}
		if ( ! isset( $args['content'] ) || '' === trim( (string) $args['content'] ) || empty( $args['where'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'content and where are required.', 'digitalindo-mcp-claude' ) );
		}

		$units = $ctx['units'];
		$text  = $ctx['text'];
		$where = (string) $args['where'];

		$index = $this->block_index( $args, $units );
		if ( is_string( $index ) ) {
			return DMCP_MCP_Server::tool_error( $index );
		}

		// Resolve the reference unit.
		$ref = $index;
		if ( in_array( $where, array( 'after_heading', 'before_heading', 'end_of_section' ), true ) ) {
			if ( null === $ref ) {
				$ref = $this->find_heading( $units, isset( $args['heading'] ) ? (string) $args['heading'] : '' );
				if ( is_string( $ref ) ) {
					return DMCP_MCP_Server::tool_error( $ref );
				}
			} elseif ( ! $units[ $ref ]['level'] ) {
				return DMCP_MCP_Server::tool_error( sprintf( /* translators: %d: block number */ __( 'Block #%d is not a heading.', 'digitalindo-mcp-claude' ), $ref ) );
			}
		} elseif ( in_array( $where, array( 'before_block', 'after_block' ), true ) && null === $ref ) {
			return DMCP_MCP_Server::tool_error( __( 'block_index is required for before_block / after_block.', 'digitalindo-mcp-claude' ) );
		}

		// Convert the new content the same way the rest of the page is stored.
		$snippet = (string) $args['content'];
		if ( ! DMCP_Content::unsafe_html_allowed( $args ) ) {
			// Sanitisation runs on the whole result in commit(); converting first keeps blocks consistent.
			$snippet = trim( $snippet );
		}
		if ( $this->uses_blocks( $ctx ) ) {
			$snippet = DMCP_Content::to_blocks( $snippet );
		}
		$sep = ( false !== strpos( $text, '<!-- wp:' ) || $this->uses_blocks( $ctx ) ) ? "\n\n" : "\n";

		switch ( $where ) {
			case 'start':
				$new = $snippet . ( '' === trim( $text ) ? '' : $sep . ltrim( $text ) );
				$at  = 'the start';
				break;

			case 'end':
				$new = ( '' === trim( $text ) ? '' : rtrim( $text ) . $sep ) . $snippet;
				$at  = 'the end';
				break;

			case 'before_block':
			case 'before_heading':
				$pos = $units[ $ref ]['start'];
				$new = substr( $text, 0, $pos ) . $snippet . $sep . substr( $text, $pos );
				$at  = sprintf( 'before block #%d', $ref );
				break;

			case 'after_block':
			case 'after_heading':
				$pos = $units[ $ref ]['start'] + strlen( $units[ $ref ]['text'] );
				$new = substr( $text, 0, $pos ) . $sep . $snippet . substr( $text, $pos );
				$at  = sprintf( 'after block #%d', $ref );
				break;

			case 'end_of_section':
				$end  = $this->section_end( $units, $ref );
				$last = $units[ $end - 1 ];
				$pos  = $last['start'] + strlen( $last['text'] );
				$new  = substr( $text, 0, $pos ) . $sep . $snippet . substr( $text, $pos );
				$at   = sprintf( 'the end of the section "%s" (after block #%d)', $units[ $ref ]['preview'], $end - 1 );
				break;

			default:
				return DMCP_MCP_Server::tool_error( __( 'Unknown where. Use start, end, before_block, after_block, after_heading, before_heading or end_of_section.', 'digitalindo-mcp-claude' ) );
		}

		return $this->commit( $ctx, $new, $args, sprintf( /* translators: %s: position */ __( 'Inserted new content at %s.', 'digitalindo-mcp-claude' ), $at ) );
	}

	/**
	 * Locate a heading by its text.
	 *
	 * @param array  $units   Units.
	 * @param string $heading Heading text.
	 * @return int|string Unit index, or an error message.
	 */
	private function find_heading( array $units, $heading ) {
		$heading = strtolower( trim( $heading ) );
		if ( '' === $heading ) {
			return __( 'Pass heading (its text) or block_index (the heading\'s number from get_post_outline).', 'digitalindo-mcp-claude' );
		}

		$exact = array();
		$loose = array();
		foreach ( $units as $i => $unit ) {
			if ( ! $unit['level'] ) {
				continue;
			}
			$plain = strtolower( trim( wp_strip_all_tags( preg_replace( '~<!--.*?-->~s', '', $unit['text'] ) ) ) );
			if ( $plain === $heading ) {
				$exact[] = $i;
			} elseif ( false !== strpos( $plain, $heading ) ) {
				$loose[] = $i;
			}
		}

		$found = $exact ? $exact : $loose;

		if ( 1 === count( $found ) ) {
			return $found[0];
		}
		if ( empty( $found ) ) {
			return __( 'No heading with that text was found. Use get_post_outline to see the headings.', 'digitalindo-mcp-claude' );
		}

		return sprintf(
			/* translators: %s: block numbers */
			__( 'Several headings match (blocks #%s). Pass block_index to choose one.', 'digitalindo-mcp-claude' ),
			implode( ', #', $found )
		);
	}

	/**
	 * Replace one block.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function replace_block( $args ) {
		return $this->block_op( $args, true );
	}

	/**
	 * Delete one block.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function delete_block( $args ) {
		return $this->block_op( $args, false );
	}

	/**
	 * Shared implementation of replace_block / delete_block.
	 *
	 * @param array $args    Tool arguments.
	 * @param bool  $replace True to replace, false to delete.
	 * @return array MCP content result.
	 */
	private function block_op( array $args, $replace ) {
		$ctx = $this->load( $args );
		if ( is_string( $ctx ) ) {
			return DMCP_MCP_Server::tool_error( $ctx );
		}
		if ( ! isset( $args['block_index'] ) || ( $replace && ! isset( $args['content'] ) ) ) {
			return DMCP_MCP_Server::tool_error( $replace ? __( 'block_index and content are required.', 'digitalindo-mcp-claude' ) : __( 'block_index is required.', 'digitalindo-mcp-claude' ) );
		}

		$index = $this->block_index( $args, $ctx['units'] );
		if ( is_string( $index ) ) {
			return DMCP_MCP_Server::tool_error( $index );
		}

		$unit = $ctx['units'][ $index ];

		if ( isset( $args['expect'] ) && '' !== (string) $args['expect'] && false === stripos( wp_strip_all_tags( $unit['text'] ), (string) $args['expect'] ) && false === stripos( $unit['text'], (string) $args['expect'] ) ) {
			return DMCP_MCP_Server::tool_error(
				sprintf(
					/* translators: 1: block number, 2: preview */
					__( 'Block #%1$d does not contain the expected text — it is: "%2$s". Nothing was changed; check the number with get_post_outline.', 'digitalindo-mcp-claude' ),
					$index,
					$unit['preview']
				)
			);
		}

		$text = $ctx['text'];
		$sep  = ( false !== strpos( $text, '<!-- wp:' ) || $this->uses_blocks( $ctx ) ) ? "\n\n" : "\n";

		if ( $replace ) {
			$snippet = trim( (string) $args['content'] );
			if ( $this->uses_blocks( $ctx ) ) {
				$snippet = DMCP_Content::to_blocks( $snippet );
			}
			$new     = substr_replace( $text, $snippet, $unit['start'], strlen( $unit['text'] ) );
			$summary = sprintf( /* translators: 1: block number, 2: old preview */ __( 'Replaced block #%1$d ("%2$s").', 'digitalindo-mcp-claude' ), $index, $unit['preview'] );
		} else {
			$before = substr( $text, 0, $unit['start'] );
			$after  = substr( $text, $unit['start'] + strlen( $unit['text'] ) );
			$new    = rtrim( $before ) . ( '' === trim( $after ) || '' === trim( $before ) ? '' : $sep ) . ltrim( $after );
			$summary = sprintf( /* translators: 1: block number, 2: old preview */ __( 'Deleted block #%1$d ("%2$s").', 'digitalindo-mcp-claude' ), $index, $unit['preview'] );
		}

		return $this->commit( $ctx, $new, $args, $summary );
	}
}
