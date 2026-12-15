<?php
/**
 * Activity log + undo tools for MCP (free for every plan).
 *
 * Tools: list_activity, undo_activity
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets Claude (and the site owner, through Claude) review and undo changes.
 */
class DMCP_Tools_Activity {

	/**
	 * Return callable map: tool_name => callable.
	 *
	 * @return array
	 */
	public function get_tools() {
		return array(
			'list_activity' => array( $this, 'list_activity' ),
			'undo_activity' => array( $this, 'undo_activity' ),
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
				'name'        => 'list_activity',
				'description' => 'List the changes made through this plugin (newest first): when, which tool, which post/page/product, who, and the result. Entries marked [undoable] can be reverted with undo_activity. Covers posts, pages, products (trash), content edits, SEO fields, categories/tags, custom fields, featured image, Elementor pages and Elementor global colors/fonts. Changes to terms, media files, WooCommerce prices/stock/attributes and site SEO templates are logged but cannot be undone. Reads are not logged. Use this before undoing, or to show the site owner what was changed.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id'       => array( 'type' => 'integer', 'description' => 'Only changes to this post/page/product.' ),
						'tool'          => array( 'type' => 'string', 'description' => 'Only this tool, e.g. "update_post".' ),
						'status'        => array( 'type' => 'string', 'enum' => array( 'ok', 'error' ), 'description' => 'Only successful or only failed calls.' ),
						'only_undoable' => array( 'type' => 'boolean', 'description' => 'Only entries that can still be undone.' ),
						'limit'         => array( 'type' => 'integer', 'description' => 'How many entries (default 20, max 100).' ),
						'before_id'     => array( 'type' => 'integer', 'description' => 'Paging: only entries with a smaller ID than this.' ),
					),
				),
			),
			array(
				'name'        => 'undo_activity',
				'description' => 'Undo one logged change by its entry ID (from list_activity): restores the post/page/product, Elementor page, SEO fields, categories/tags, custom field or featured image to how it was before that change. A newly created item is moved to the Trash. If the item was changed again after that entry, nothing is restored unless force=true (undo the newer entries first instead). Every undo is logged and can itself be undone. Use dry_run=true to preview which parts would change back.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'activity_id' => array( 'type' => 'integer', 'description' => 'Entry ID from list_activity.' ),
						'dry_run'     => array( 'type' => 'boolean', 'description' => 'Preview only, change nothing. Default: false.' ),
						'force'       => array( 'type' => 'boolean', 'description' => 'Restore even though the item changed after that entry (overwrites the later changes). Default: false.' ),
					),
					'required' => array( 'activity_id' ),
				),
			),
		);
	}

	/**
	 * List activity.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function list_activity( $args ) {
		if ( ! DMCP_Activity::enabled() ) {
			return DMCP_MCP_Server::tool_success( __( 'The activity log is turned off (Settings → Claude Activity → keep for 0 days).', 'digitalindo-mcp-claude' ) );
		}

		$filters = array(
			'post_id'       => isset( $args['post_id'] ) ? absint( $args['post_id'] ) : 0,
			'tool'          => isset( $args['tool'] ) ? (string) $args['tool'] : '',
			'status'        => isset( $args['status'] ) ? (string) $args['status'] : '',
			'only_undoable' => ! empty( $args['only_undoable'] ),
			'limit'         => isset( $args['limit'] ) ? min( 100, max( 1, (int) $args['limit'] ) ) : 20,
			'before_id'     => isset( $args['before_id'] ) ? absint( $args['before_id'] ) : 0,
		);

		// People without access to everyone's content only see their own changes.
		if ( ! DMCP_Auth::is_api_key_request() && ! current_user_can( 'edit_others_posts' ) ) {
			$filters['user_id'] = get_current_user_id();
		}

		$rows = DMCP_Activity::query( $filters );
		if ( ! $rows ) {
			return DMCP_MCP_Server::tool_success( __( 'No activity found.', 'digitalindo-mcp-claude' ) );
		}

		$lines = array();
		foreach ( $rows as $row ) {
			$target = '';
			if ( (int) $row->object_id ) {
				$target = ' ' . $row->object_type . ' ' . (int) $row->object_id;
			} elseif ( 'site' === $row->object_type ) {
				$target = ' site';
			}
			if ( '' !== $row->object_label ) {
				$target .= ' "' . $row->object_label . '"';
			}

			if ( (int) $row->undone_by ) {
				$flag = ' [undone by #' . (int) $row->undone_by . ']';
			} elseif ( (int) $row->undoable ) {
				$flag = ' [undoable]';
			} elseif ( 'error' === $row->status ) {
				$flag = ' [failed]';
			} else {
				$flag = '';
			}

			$lines[] = sprintf( '#%d  %s UTC  %s%s  by %s%s', $row->id, $row->created_gmt, $row->tool, $target, $row->actor, $flag );
			if ( '' !== $row->summary ) {
				$lines[] = '     ' . $row->summary;
			}
		}

		$last = end( $rows );
		$head = sprintf(
			/* translators: %d: number of entries */
			_n( 'Activity (%d entry, newest first):', 'Activity (%d entries, newest first):', count( $rows ), 'digitalindo-mcp-claude' ),
			count( $rows )
		);
		$foot = count( $rows ) >= $filters['limit'] ? "\n\n" . sprintf( /* translators: %d: entry ID */ __( 'More may exist: call again with before_id=%d.', 'digitalindo-mcp-claude' ), (int) $last->id ) : '';

		return DMCP_MCP_Server::tool_success( $head . "\n\n" . implode( "\n", $lines ) . $foot );
	}

	/**
	 * Undo one entry.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function undo_activity( $args ) {
		if ( empty( $args['activity_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'activity_id is required (see list_activity).', 'digitalindo-mcp-claude' ) );
		}

		$result = DMCP_Activity::instance()->undo( absint( $args['activity_id'] ), ! empty( $args['force'] ), ! empty( $args['dry_run'] ) );

		return $result['ok'] ? DMCP_MCP_Server::tool_success( $result['message'] ) : DMCP_MCP_Server::tool_error( $result['message'] );
	}
}
