<?php
/**
 * Tool: list_post_types — which content types exist and what Claude may do with them.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Content type discovery.
 */
class DMCP_Tools_Modules {

	/**
	 * Tool handlers.
	 *
	 * @return array
	 */
	public function get_tools() {
		return array(
			'list_post_types' => array( $this, 'list_post_types' ),
		);
	}

	/**
	 * Tool definitions.
	 *
	 * @return array
	 */
	public function get_tool_definitions() {
		return array(
			array(
				'name'        => 'list_post_types',
				'description' => 'List the content types Claude may work with on this site (posts, pages, products and custom post types added by plugins), with their access level, item count and taxonomies. Call this before working with anything other than posts and pages, then pass the slug as post_type to list_posts or create_post.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => new stdClass(),
				),
			),
		);
	}

	/**
	 * List readable content types.
	 *
	 * @return array MCP content result.
	 */
	public function list_post_types() {
		$lines  = array();
		$hidden = 0;

		foreach ( DMCP_Modules::configurable_types() as $slug => $type ) {
			$level = DMCP_Modules::level( $slug );
			if ( 'off' === $level ) {
				++$hidden;
				continue;
			}

			$counts = (array) wp_count_posts( $slug );
			unset( $counts['auto-draft'], $counts['trash'], $counts['inherit'] );

			$line = sprintf(
				'%s — %s | %s | %d items',
				$slug,
				$type->labels->name,
				'write' === $level ? 'read & write' : 'read only',
				array_sum( array_map( 'intval', $counts ) )
			);
			if ( $type->hierarchical ) {
				$line .= ' | hierarchical';
			}
			$taxonomies = get_object_taxonomies( $slug );
			if ( $taxonomies ) {
				$line .= ' | taxonomies: ' . implode( ', ', $taxonomies );
			}
			$lines[] = $line;
		}

		$text = $lines ? implode( "\n", $lines ) : __( 'No content type is turned on for Claude.', 'digitalindo-mcp-claude' );

		if ( $hidden ) {
			/* translators: %d: number of content types */
			$text .= "\n\n" . sprintf( __( '%d other content type(s) are turned off. The site owner can turn them on under Settings → Claude Modules.', 'digitalindo-mcp-claude' ), $hidden );
		}

		return DMCP_MCP_Server::tool_success( $text );
	}
}
