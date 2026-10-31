<?php
/**
 * WooCommerce global (store-wide) product attributes — the definitions under
 * Products > Attributes. Their values are ordinary taxonomy terms and are
 * managed with the term tools (list_terms / create_term / update_term /
 * delete_term on the "pa_…" taxonomy); products use them through
 * wc_set_product_attributes (global=true).
 *
 * Part of the WooCommerce tool set: needs WooCommerce and the Agency plan.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DMCP_Tools_WooAttributes
 */
class DMCP_Tools_WooAttributes {

	/**
	 * @return bool
	 */
	private function is_available() {
		if ( ! class_exists( 'DMCP_Tools_WooCommerce' ) ) {
			return false;
		}

		$woo = new DMCP_Tools_WooCommerce();

		return $woo->is_licensed();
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
			'wc_list_attributes'  => array( $this, 'wc_list_attributes' ),
			'wc_create_attribute' => array( $this, 'wc_create_attribute' ),
			'wc_update_attribute' => array( $this, 'wc_update_attribute' ),
			'wc_delete_attribute' => array( $this, 'wc_delete_attribute' ),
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

		$order_by = array( 'type' => 'string', 'enum' => array( 'menu_order', 'name', 'name_num', 'id' ), 'description' => 'How its values are sorted: menu_order (custom), name, name_num (numeric names), id.' );

		return array(
			array(
				'name'        => 'wc_list_attributes',
				'description' => 'List the store-wide (global) product attributes (Products > Attributes) with their taxonomy slug (pa_…), settings and values. Use their values with list_terms / create_term, and use them on products with wc_set_product_attributes (global=true).',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => new stdClass(),
				),
			),
			array(
				'name'        => 'wc_create_attribute',
				'description' => 'Create a store-wide product attribute such as Color or Size. Afterwards add its values with create_term (taxonomy "pa_<slug>") or simply use wc_set_product_attributes with global=true, which creates missing values automatically.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'name'         => array( 'type' => 'string', 'description' => 'Attribute label, e.g. "Warna".' ),
						'slug'         => array( 'type' => 'string', 'description' => 'Slug without the pa_ prefix, max 28 characters (auto-generated from the name if empty).' ),
						'order_by'     => $order_by,
						'has_archives' => array( 'type' => 'boolean', 'description' => 'Enable archives (public pages listing products with each value). Default: false.' ),
					),
					'required' => array( 'name' ),
				),
			),
			array(
				'name'        => 'wc_update_attribute',
				'description' => 'Rename a global attribute or change its sorting / archives setting. (The slug cannot be changed here because products and values depend on it.)',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'attribute_id' => array( 'type' => 'integer', 'description' => 'Attribute ID (from wc_list_attributes).' ),
						'name'         => array( 'type' => 'string', 'description' => 'New label.' ),
						'order_by'     => $order_by,
						'has_archives' => array( 'type' => 'boolean', 'description' => 'Enable/disable archives.' ),
					),
					'required' => array( 'attribute_id' ),
				),
			),
			array(
				'name'        => 'wc_delete_attribute',
				'description' => 'Permanently delete a global attribute AND all its values. Refuses while any product still uses it unless ignore_in_use=true (those products then lose the attribute).',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'attribute_id'  => array( 'type' => 'integer', 'description' => 'Attribute ID (from wc_list_attributes).' ),
						'ignore_in_use' => array( 'type' => 'boolean', 'description' => 'Delete even if products use it. Default: false.' ),
					),
					'required' => array( 'attribute_id' ),
				),
			),
		);
	}

	/**
	 * Number of products that use at least one value of the taxonomy.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @return int
	 */
	private function usage_count( $taxonomy ) {
		global $wpdb;

		if ( ! taxonomy_exists( $taxonomy ) ) {
			return 0;
		}

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT tr.object_id) FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.taxonomy = %s",
				$taxonomy
			)
		);
	}

	/**
	 * List global attributes.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_list_attributes( $args ) {
		$attributes = wc_get_attribute_taxonomies();

		if ( empty( $attributes ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No global attributes defined yet. Create one with wc_create_attribute.', 'digitalindo-mcp-claude' ) );
		}

		$lines = array();
		foreach ( $attributes as $attr ) {
			$taxonomy = wc_attribute_taxonomy_name( $attr->attribute_name );
			$values   = taxonomy_exists( $taxonomy ) ? get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'number' => 15, 'fields' => 'names' ) ) : array();
			$total    = taxonomy_exists( $taxonomy ) ? wp_count_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) ) : 0;

			$lines[] = sprintf(
				'[%d] %s — taxonomy: %s — sort: %s — archives: %s — used by %d product(s) — %d value(s)%s',
				$attr->attribute_id,
				$attr->attribute_label,
				$taxonomy,
				$attr->attribute_orderby,
				$attr->attribute_public ? 'yes' : 'no',
				$this->usage_count( $taxonomy ),
				is_wp_error( $total ) ? 0 : (int) $total,
				( ! is_wp_error( $values ) && $values ) ? ': ' . implode( ', ', $values ) . ( $total > 15 ? ', …' : '' ) : ''
			);
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	/**
	 * Create a global attribute.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_create_attribute( $args ) {
		if ( empty( $args['name'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'name is required.', 'digitalindo-mcp-claude' ) );
		}

		$label = sanitize_text_field( $args['name'] );
		$slug  = ! empty( $args['slug'] ) ? sanitize_title( $args['slug'] ) : sanitize_title( $label );
		$slug  = preg_replace( '/^pa_/', '', $slug );

		if ( '' === $slug || strlen( $slug ) > 28 ) {
			return DMCP_MCP_Server::tool_error( __( 'The slug must be 1–28 characters (letters, numbers, hyphens). Pass a shorter slug.', 'digitalindo-mcp-claude' ) );
		}

		$order_by = isset( $args['order_by'] ) ? (string) $args['order_by'] : 'menu_order';
		if ( ! in_array( $order_by, array( 'menu_order', 'name', 'name_num', 'id' ), true ) ) {
			return DMCP_MCP_Server::tool_error( __( 'order_by must be menu_order, name, name_num or id.', 'digitalindo-mcp-claude' ) );
		}

		$id = wc_create_attribute(
			array(
				'name'         => $label,
				'slug'         => $slug,
				'type'         => 'select',
				'order_by'     => $order_by,
				'has_archives' => ! empty( $args['has_archives'] ),
			)
		);

		if ( is_wp_error( $id ) ) {
			return DMCP_MCP_Server::tool_error( $id->get_error_message() );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: label, 2: ID, 3: taxonomy */
				__( 'Global attribute "%1$s" created. ID: %2$d — taxonomy: %3$s. Add values with create_term, or use it on a product with wc_set_product_attributes (global=true).', 'digitalindo-mcp-claude' ),
				$label,
				$id,
				wc_attribute_taxonomy_name( $slug )
			)
		);
	}

	/**
	 * Update a global attribute.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_update_attribute( $args ) {
		$attr = ! empty( $args['attribute_id'] ) ? wc_get_attribute( absint( $args['attribute_id'] ) ) : null;
		if ( ! $attr ) {
			return DMCP_MCP_Server::tool_error( __( 'Attribute not found. See wc_list_attributes.', 'digitalindo-mcp-claude' ) );
		}

		$update  = array(
			'name'         => $attr->name,
			'slug'         => $attr->slug,
			'type'         => $attr->type,
			'order_by'     => $attr->order_by,
			'has_archives' => $attr->has_archives,
		);
		$changed = array();

		if ( isset( $args['name'] ) && '' !== trim( (string) $args['name'] ) ) {
			$update['name'] = sanitize_text_field( $args['name'] );
			$changed[]      = 'name';
		}
		if ( isset( $args['order_by'] ) ) {
			if ( ! in_array( $args['order_by'], array( 'menu_order', 'name', 'name_num', 'id' ), true ) ) {
				return DMCP_MCP_Server::tool_error( __( 'order_by must be menu_order, name, name_num or id.', 'digitalindo-mcp-claude' ) );
			}
			$update['order_by'] = $args['order_by'];
			$changed[]          = 'order_by';
		}
		if ( isset( $args['has_archives'] ) ) {
			$update['has_archives'] = (bool) $args['has_archives'];
			$changed[]              = 'has_archives';
		}

		if ( empty( $changed ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Nothing to update — pass at least one of name, order_by, has_archives.', 'digitalindo-mcp-claude' ) );
		}

		$result = wc_update_attribute( $attr->id, $update );

		if ( is_wp_error( $result ) ) {
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: ID, 2: changed fields */
				__( 'Global attribute %1$d updated: %2$s.', 'digitalindo-mcp-claude' ),
				$attr->id,
				implode( ', ', $changed )
			)
		);
	}

	/**
	 * Delete a global attribute.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_delete_attribute( $args ) {
		$attr = ! empty( $args['attribute_id'] ) ? wc_get_attribute( absint( $args['attribute_id'] ) ) : null;
		if ( ! $attr ) {
			return DMCP_MCP_Server::tool_error( __( 'Attribute not found. See wc_list_attributes.', 'digitalindo-mcp-claude' ) );
		}

		$used = $this->usage_count( $attr->slug );

		if ( $used > 0 && empty( $args['ignore_in_use'] ) ) {
			return DMCP_MCP_Server::tool_error(
				sprintf(
					/* translators: 1: label, 2: count */
					__( 'Not deleted: "%1$s" is still used by %2$d product(s). Remove it from them first, or repeat with ignore_in_use=true.', 'digitalindo-mcp-claude' ),
					$attr->name,
					$used
				)
			);
		}

		if ( ! wc_delete_attribute( $attr->id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'The attribute could not be deleted.', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: label, 2: ID */
				__( 'Global attribute "%1$s" (ID %2$d) and all its values were deleted.', 'digitalindo-mcp-claude' ),
				$attr->name,
				$attr->id
			)
		);
	}
}
