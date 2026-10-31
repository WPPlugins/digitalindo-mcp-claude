<?php
/**
 * WooCommerce automation tools for MCP — premium (Agency plan) feature.
 *
 * Tools: wc_create_product, wc_update_product, wc_get_product, wc_list_products,
 *        wc_delete_product, wc_create_product_category, wc_list_product_categories,
 *        wc_create_product_tag, wc_list_product_tags, wc_update_stock,
 *        wc_create_product_variation, wc_list_product_variations,
 *        wc_update_product_variation, wc_set_custom_field
 *
 * Existing tools already work for WooCommerce products without change:
 *   - set_yoast_seo / set_rankmath_seo (SEO meta is keyed by post_id, any post type)
 *   - set_featured_image / upload_media
 *
 * Gated behind an active Agency-plan Freemius license. If WooCommerce is not
 * active, or the site does not have a qualifying license, every method here
 * returns an empty array so zero tools are registered — the free feature set
 * (posts, SEO, taxonomies, media) is entirely unaffected.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles all WooCommerce product/inventory automation via MCP tools.
 */
class DMCP_Tools_WooCommerce {

	/**
	 * Whether WooCommerce is active and this site has a qualifying premium license.
	 *
	 * @return bool
	 */
	private function is_available() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return false;
		}

		if ( ! function_exists( 'dmcp_fs' ) ) {
			return false;
		}

		$available = dmcp_fs()->can_use_premium_code() && dmcp_fs()->is_plan( 'agency' );

		/**
		 * Filter whether WooCommerce tools should be registered.
		 * Only honored when WP_DEBUG is on, so this cannot be used to bypass
		 * licensing on a production site — it exists purely for local testing.
		 *
		 * @param bool $available Default availability based on license/plan.
		 */
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$available = (bool) apply_filters( 'dmcp_woocommerce_tools_available', $available );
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
			'wc_create_product'           => array( $this, 'wc_create_product' ),
			'wc_update_product'           => array( $this, 'wc_update_product' ),
			'wc_get_product'              => array( $this, 'wc_get_product' ),
			'wc_list_products'            => array( $this, 'wc_list_products' ),
			'wc_delete_product'           => array( $this, 'wc_delete_product' ),
			'wc_create_product_category'  => array( $this, 'wc_create_product_category' ),
			'wc_update_product_category'  => array( $this, 'wc_update_product_category' ),
			'wc_delete_product_category'  => array( $this, 'wc_delete_product_category' ),
			'wc_list_product_categories'  => array( $this, 'wc_list_product_categories' ),
			'wc_create_product_tag'       => array( $this, 'wc_create_product_tag' ),
			'wc_list_product_tags'        => array( $this, 'wc_list_product_tags' ),
			'wc_update_stock'             => array( $this, 'wc_update_stock' ),
			'wc_create_product_variation' => array( $this, 'wc_create_product_variation' ),
			'wc_list_product_variations'  => array( $this, 'wc_list_product_variations' ),
			'wc_update_product_variation' => array( $this, 'wc_update_product_variation' ),
			'wc_set_product_attributes'   => array( $this, 'wc_set_product_attributes' ),
			'wc_bulk_update_products'     => array( $this, 'wc_bulk_update_products' ),
			'wc_set_custom_field'         => array( $this, 'wc_set_custom_field' ),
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

		$price_props = array(
			'regular_price' => array( 'type' => 'string', 'description' => 'Regular price (numeric string, e.g. "199000").' ),
			'sale_price'    => array( 'type' => 'string', 'description' => 'Sale price (numeric string). Leave empty to remove sale price.' ),
		);

		$stock_props = array(
			'manage_stock'   => array( 'type' => 'boolean', 'description' => 'Enable stock management for this product. Default: false.' ),
			'stock_quantity' => array( 'type' => 'integer', 'description' => 'Stock quantity (only used when manage_stock is true).' ),
			'stock_status'   => array( 'type' => 'string', 'enum' => array( 'instock', 'outofstock', 'onbackorder' ), 'description' => 'Stock status.' ),
		);

		return array(
			array(
				'name'        => 'wc_create_product',
				'description' => 'Create a new WooCommerce product (simple or variable). Returns the new product ID and URL.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array_merge(
						array(
							'name'              => array( 'type' => 'string', 'description' => 'Product name.' ),
							'description'       => array( 'type' => 'string', 'description' => 'Full product description (HTML allowed).' ),
							'short_description' => array( 'type' => 'string', 'description' => 'Short description shown near the price/add-to-cart area.' ),
							'sku'               => array( 'type' => 'string', 'description' => 'Stock Keeping Unit.' ),
							'product_type'      => array( 'type' => 'string', 'enum' => array( 'simple', 'variable' ), 'description' => 'Product type. Default: simple.' ),
							'status'            => array( 'type' => 'string', 'enum' => array( 'draft', 'publish', 'pending', 'private' ), 'description' => 'Product status. Default: draft.' ),
							'categories'        => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Array of product category IDs.' ),
							'tags'              => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Array of product tag IDs.' ),
							'featured_image'    => array( 'type' => 'string', 'description' => 'URL of an image to sideload and set as the featured/product image.' ),
							'gallery_images'    => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'Array of image URLs to sideload into the product gallery.' ),
							'weight'            => array( 'type' => 'string', 'description' => 'Weight (numeric string, in the store\'s configured unit).' ),
							'length'            => array( 'type' => 'string', 'description' => 'Length (numeric string).' ),
							'width'             => array( 'type' => 'string', 'description' => 'Width (numeric string).' ),
							'height'            => array( 'type' => 'string', 'description' => 'Height (numeric string).' ),
							'attributes'        => array(
								'type'        => 'array',
								'description' => 'For variable products: attributes used to generate variations, e.g. [{"name":"Color","options":["Red","Blue"]}].',
								'items'       => array(
									'type'       => 'object',
									'properties' => array(
										'name'    => array( 'type' => 'string' ),
										'options' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
									),
								),
							),
						),
						$price_props,
						$stock_props
					),
					'required' => array( 'name' ),
				),
			),
			array(
				'name'        => 'wc_update_product',
				'description' => 'Update an existing WooCommerce product by ID. Only provided fields are changed.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array_merge(
						array(
							'product_id'        => array( 'type' => 'integer', 'description' => 'ID of the product to update.' ),
							'name'              => array( 'type' => 'string', 'description' => 'New product name.' ),
							'description'       => array( 'type' => 'string', 'description' => 'New full description.' ),
							'short_description' => array( 'type' => 'string', 'description' => 'New short description.' ),
							'sku'               => array( 'type' => 'string', 'description' => 'New SKU.' ),
							'status'            => array( 'type' => 'string', 'enum' => array( 'draft', 'publish', 'pending', 'private' ) ),
							'categories'        => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Replaces existing product categories.' ),
							'tags'              => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Replaces existing product tags.' ),
							'featured_image'    => array( 'type' => 'string', 'description' => 'URL of an image to sideload and set as the featured/product image.' ),
							'gallery_images'    => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'Image URLs to sideload; REPLACES the existing product gallery.' ),
							'weight'            => array( 'type' => 'string', 'description' => 'Weight (numeric string, in the store\'s configured unit). Empty string clears it.' ),
							'length'            => array( 'type' => 'string', 'description' => 'Length (numeric string). Empty string clears it.' ),
							'width'             => array( 'type' => 'string', 'description' => 'Width (numeric string). Empty string clears it.' ),
							'height'            => array( 'type' => 'string', 'description' => 'Height (numeric string). Empty string clears it.' ),
						),
						$price_props,
						$stock_props
					),
					'required' => array( 'product_id' ),
				),
			),
			array(
				'name'        => 'wc_get_product',
				'description' => 'Get full details of a single WooCommerce product by ID, including price, stock, categories, and tags.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'product_id' => array( 'type' => 'integer', 'description' => 'Product ID.' ),
					),
					'required' => array( 'product_id' ),
				),
			),
			array(
				'name'        => 'wc_list_products',
				'description' => 'List WooCommerce products with optional filters (status, category, stock status, search).',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'status'       => array( 'type' => 'string', 'description' => 'Filter by status (any, draft, publish, etc.). Default: any.' ),
						'category'     => array( 'type' => 'integer', 'description' => 'Filter by product category ID.' ),
						'stock_status' => array( 'type' => 'string', 'enum' => array( 'instock', 'outofstock', 'onbackorder' ) ),
						'search'       => array( 'type' => 'string', 'description' => 'Search keyword.' ),
						'per_page'     => array( 'type' => 'integer', 'description' => 'Number of products to return. Max 100. Default: 10.' ),
						'page'         => array( 'type' => 'integer', 'description' => 'Page number for pagination. Default: 1.' ),
					),
				),
			),
			array(
				'name'        => 'wc_delete_product',
				'description' => 'Move a product to the Trash. Use force=true to permanently delete.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'product_id' => array( 'type' => 'integer', 'description' => 'Product ID.' ),
						'force'      => array( 'type' => 'boolean', 'description' => 'Permanently delete. Default: false (move to trash).' ),
					),
					'required' => array( 'product_id' ),
				),
			),
			array(
				'name'        => 'wc_create_product_category',
				'description' => 'Create a new WooCommerce product category. Returns the new category ID.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'name'        => array( 'type' => 'string', 'description' => 'Category name.' ),
						'slug'        => array( 'type' => 'string', 'description' => 'Category slug (auto-generated if empty).' ),
						'description' => array( 'type' => 'string', 'description' => 'Category description (HTML allowed, e.g. headings, lists, links).' ),
						'parent'      => array( 'type' => 'integer', 'description' => 'Parent category ID (for subcategories).' ),
						'image_url'   => array( 'type' => 'string', 'description' => 'URL of an image to sideload as the category thumbnail.' ),
					),
					'required' => array( 'name' ),
				),
			),
			array(
				'name'        => 'wc_update_product_category',
				'description' => 'Update an existing WooCommerce product category. Only provided fields are changed.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'term_id'     => array( 'type' => 'integer', 'description' => 'Category term ID.' ),
						'name'        => array( 'type' => 'string', 'description' => 'New category name.' ),
						'slug'        => array( 'type' => 'string', 'description' => 'New slug.' ),
						'description' => array( 'type' => 'string', 'description' => 'New description (HTML allowed, e.g. headings, lists, links).' ),
						'parent'      => array( 'type' => 'integer', 'description' => 'New parent category ID (0 for top-level).' ),
						'image_url'   => array( 'type' => 'string', 'description' => 'URL of an image to sideload as the new category thumbnail.' ),
					),
					'required' => array( 'term_id' ),
				),
			),
			array(
				'name'        => 'wc_delete_product_category',
				'description' => 'Delete a WooCommerce product category. Products in this category are not deleted, just uncategorized from it.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'term_id' => array( 'type' => 'integer', 'description' => 'Category term ID.' ),
					),
					'required' => array( 'term_id' ),
				),
			),
			array(
				'name'        => 'wc_list_product_categories',
				'description' => 'List all WooCommerce product categories.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'hide_empty' => array( 'type' => 'boolean', 'description' => 'Hide categories with no products. Default: false.' ),
						'search'     => array( 'type' => 'string', 'description' => 'Search categories by name.' ),
					),
				),
			),
			array(
				'name'        => 'wc_create_product_tag',
				'description' => 'Create a new WooCommerce product tag. Returns the new tag ID.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'name'        => array( 'type' => 'string', 'description' => 'Tag name.' ),
						'slug'        => array( 'type' => 'string', 'description' => 'Tag slug (auto-generated if empty).' ),
						'description' => array( 'type' => 'string', 'description' => 'Tag description (HTML allowed, e.g. headings, lists, links).' ),
					),
					'required' => array( 'name' ),
				),
			),
			array(
				'name'        => 'wc_list_product_tags',
				'description' => 'List all WooCommerce product tags.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'hide_empty' => array( 'type' => 'boolean', 'description' => 'Hide unused tags. Default: false.' ),
						'search'     => array( 'type' => 'string', 'description' => 'Search tags by name.' ),
					),
				),
			),
			array(
				'name'        => 'wc_update_stock',
				'description' => 'Quickly update stock quantity/status for a product or a specific variation.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array_merge(
						array(
							'product_id'   => array( 'type' => 'integer', 'description' => 'Product ID (or parent product ID if updating a variation).' ),
							'variation_id' => array( 'type' => 'integer', 'description' => 'Optional: variation ID, if updating a specific variation instead of the parent product.' ),
						),
						$stock_props
					),
					'required' => array( 'product_id' ),
				),
			),
			array(
				'name'        => 'wc_create_product_variation',
				'description' => 'Create a variation for a variable product. The parent product\'s attributes must already include the given attribute names.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array_merge(
						array(
							'product_id' => array( 'type' => 'integer', 'description' => 'Parent (variable) product ID.' ),
							'attributes' => array(
								'type'        => 'object',
								'description' => 'Map of attribute name to selected value, e.g. {"Color":"Red","Size":"M"}.',
							),
							'sku'        => array( 'type' => 'string', 'description' => 'Variation SKU.' ),
							'image_url'  => array( 'type' => 'string', 'description' => 'URL of an image to sideload as the variation image.' ),
						),
						$price_props,
						$stock_props
					),
					'required' => array( 'product_id', 'attributes' ),
				),
			),
			array(
				'name'        => 'wc_list_product_variations',
				'description' => 'List all variations of a variable product, with their attribute combination, price, and stock.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'product_id' => array( 'type' => 'integer', 'description' => 'Parent (variable) product ID.' ),
					),
					'required' => array( 'product_id' ),
				),
			),
			array(
				'name'        => 'wc_update_product_variation',
				'description' => 'Update an existing product variation by ID. Only provided fields are changed.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array_merge(
						array(
							'variation_id' => array( 'type' => 'integer', 'description' => 'Variation ID.' ),
							'sku'          => array( 'type' => 'string', 'description' => 'New SKU.' ),
						),
						$price_props,
						$stock_props
					),
					'required' => array( 'variation_id' ),
				),
			),
			array(
				'name'        => 'wc_set_product_attributes',
				'description' => 'Set (replace) the attributes on an existing product — e.g. for turning a simple product into a variable one, or fixing/adding attributes after creation. Pass the FULL desired attribute list; this replaces whatever attributes currently exist. After adding variation-enabled attributes, use wc_create_product_variation to add the actual variations.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'product_id' => array( 'type' => 'integer', 'description' => 'Product ID.' ),
						'attributes' => array(
							'type'        => 'array',
							'description' => 'e.g. [{"name":"Kapasitas","options":["1 Ton","2 Ton","3 Ton"]}].',
							'items'       => array(
								'type'       => 'object',
								'properties' => array(
									'name'    => array( 'type' => 'string' ),
									'options' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
								),
							),
						),
					),
					'required' => array( 'product_id', 'attributes' ),
				),
			),
			array(
				'name'        => 'wc_bulk_update_products',
				'description' => 'Update multiple products at once, matched by filters (category, status, stock_status, search). By default this is a DRY RUN — it only lists which products would be affected, without changing anything. Set dry_run=false to actually apply the updates. Capped at `limit` products per call (default 20, max 100) — for filters matching more, call again to continue.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'filters' => array(
							'type'       => 'object',
							'description' => 'Which products to match.',
							'properties' => array(
								'category'     => array( 'type' => 'integer', 'description' => 'Only products in this category ID.' ),
								'status'       => array( 'type' => 'string', 'description' => 'Only products with this status. Default: any.' ),
								'stock_status' => array( 'type' => 'string', 'enum' => array( 'instock', 'outofstock', 'onbackorder' ) ),
								'search'       => array( 'type' => 'string', 'description' => 'Search keyword.' ),
							),
						),
						'updates' => array(
							'type'        => 'object',
							'description' => 'Fields to apply to every matched product. Only status, stock_status, regular_price, and sale_price are supported (kept narrow to avoid accidentally overwriting per-product content like titles/descriptions).',
							'properties'  => array(
								'status'         => array( 'type' => 'string', 'enum' => array( 'draft', 'publish', 'pending', 'private' ) ),
								'stock_status'   => array( 'type' => 'string', 'enum' => array( 'instock', 'outofstock', 'onbackorder' ) ),
								'regular_price'  => array( 'type' => 'string' ),
								'sale_price'     => array( 'type' => 'string' ),
							),
						),
						'dry_run' => array( 'type' => 'boolean', 'description' => 'Preview only, no changes made. Default: true.' ),
						'limit'   => array( 'type' => 'integer', 'description' => 'Max products per call. Default: 20, max: 100.' ),
					),
					'required' => array( 'filters', 'updates' ),
				),
			),
			array(
				'name'        => 'wc_set_custom_field',
				'description' => 'Set a custom field (post meta / ACF field) on a product or any post by ID.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'post_id' => array( 'type' => 'integer', 'description' => 'Post or product ID.' ),
						'key'     => array( 'type' => 'string', 'description' => 'Meta/field key.' ),
						'value'   => array( 'description' => 'Field value. String, number, boolean, or array.' ),
					),
					'required' => array( 'post_id', 'key', 'value' ),
				),
			),
		);
	}

	// -------------------------------------------------------------------------
	// Shared helpers
	// -------------------------------------------------------------------------

	/**
	 * Sideload a remote image URL into the media library and return the attachment ID.
	 *
	 * @param string $url Image URL.
	 * @return int|WP_Error Attachment ID, or WP_Error on failure.
	 */
	private function sideload_image( $url ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		return media_sideload_image( esc_url_raw( $url ), 0, null, 'id' );
	}

	/**
	 * After saving a variation, re-sync the parent variable product.
	 *
	 * WooCommerce does not do this automatically when a variation is saved
	 * outside its own admin screen, which leaves the parent's cached min/max
	 * price and stock status stale (wrong shop sorting, price filters, and
	 * "in stock" badges).
	 *
	 * @param WC_Product $product Product that was just saved.
	 */
	private function sync_parent_product( $product ) {
		if ( ! $product || ! $product->is_type( 'variation' ) ) {
			return;
		}

		$parent_id = $product->get_parent_id();
		if ( ! $parent_id ) {
			return;
		}

		WC_Product_Variable::sync( $parent_id );
		wc_delete_product_transients( $parent_id );
	}

	/**
	 * Apply shared price fields (regular/sale) to a WC_Product.
	 *
	 * @param WC_Product $product Product or variation object.
	 * @param array      $args    Tool arguments.
	 */
	private function apply_price_fields( $product, array $args ) {
		if ( isset( $args['regular_price'] ) ) {
			$product->set_regular_price( sanitize_text_field( (string) $args['regular_price'] ) );
		}
		if ( isset( $args['sale_price'] ) ) {
			$product->set_sale_price( sanitize_text_field( (string) $args['sale_price'] ) );
		}
	}

	/**
	 * Apply shared stock fields to a WC_Product.
	 *
	 * @param WC_Product $product Product or variation object.
	 * @param array      $args    Tool arguments.
	 */
	private function apply_stock_fields( $product, array $args ) {
		if ( isset( $args['manage_stock'] ) ) {
			$product->set_manage_stock( (bool) $args['manage_stock'] );
		}
		if ( isset( $args['stock_quantity'] ) ) {
			$product->set_stock_quantity( absint( $args['stock_quantity'] ) );
		}
		if ( ! empty( $args['stock_status'] ) && in_array( $args['stock_status'], array( 'instock', 'outofstock', 'onbackorder' ), true ) ) {
			$product->set_stock_status( sanitize_key( $args['stock_status'] ) );
		}
	}

	/**
	 * Build WC_Product_Attribute objects from a simplified attributes array.
	 *
	 * @param array $attributes Array of { name, options[] }.
	 * @return WC_Product_Attribute[]
	 */
	private function build_variation_attributes( array $attributes ) {
		$position = 0;
		$result   = array();

		foreach ( $attributes as $attribute ) {
			if ( empty( $attribute['name'] ) || empty( $attribute['options'] ) ) {
				continue;
			}

			$attr = new WC_Product_Attribute();
			$attr->set_id( 0 );
			$attr->set_name( sanitize_text_field( $attribute['name'] ) );
			$attr->set_options( array_map( 'sanitize_text_field', (array) $attribute['options'] ) );
			$attr->set_position( $position++ );
			$attr->set_visible( true );
			$attr->set_variation( true );

			$result[] = $attr;
		}

		return $result;
	}

	// -------------------------------------------------------------------------
	// Products
	// -------------------------------------------------------------------------

	/**
	 * Create a new WooCommerce product.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_create_product( $args ) {
		if ( empty( $args['name'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'name is required.', 'digitalindo-mcp-claude' ) );
		}

		$is_variable = isset( $args['product_type'] ) && 'variable' === $args['product_type'];
		$product     = $is_variable ? new WC_Product_Variable() : new WC_Product_Simple();

		$product->set_name( sanitize_text_field( $args['name'] ) );
		$status = isset( $args['status'] ) ? DMCP_MCP_Server::valid_post_status( $args['status'] ) : 'draft';
		if ( false === $status ) {
			return DMCP_MCP_Server::tool_error( __( 'Invalid status. Use one of: draft, pending, private, publish.', 'digitalindo-mcp-claude' ) );
		}
		$product->set_status( $status );

		if ( isset( $args['description'] ) ) {
			$product->set_description( wp_kses_post( $args['description'] ) );
		}
		if ( isset( $args['short_description'] ) ) {
			$product->set_short_description( wp_kses_post( $args['short_description'] ) );
		}
		if ( ! empty( $args['sku'] ) ) {
			$product->set_sku( sanitize_text_field( $args['sku'] ) );
		}
		if ( ! empty( $args['weight'] ) ) {
			$product->set_weight( sanitize_text_field( (string) $args['weight'] ) );
		}
		if ( ! empty( $args['length'] ) ) {
			$product->set_length( sanitize_text_field( (string) $args['length'] ) );
		}
		if ( ! empty( $args['width'] ) ) {
			$product->set_width( sanitize_text_field( (string) $args['width'] ) );
		}
		if ( ! empty( $args['height'] ) ) {
			$product->set_height( sanitize_text_field( (string) $args['height'] ) );
		}
		if ( ! empty( $args['categories'] ) && is_array( $args['categories'] ) ) {
			$product->set_category_ids( array_map( 'absint', $args['categories'] ) );
		}
		if ( ! empty( $args['tags'] ) && is_array( $args['tags'] ) ) {
			$product->set_tag_ids( array_map( 'absint', $args['tags'] ) );
		}

		if ( $is_variable && ! empty( $args['attributes'] ) && is_array( $args['attributes'] ) ) {
			$product->set_attributes( $this->build_variation_attributes( $args['attributes'] ) );
		} elseif ( ! $is_variable ) {
			$this->apply_price_fields( $product, $args );
			$this->apply_stock_fields( $product, $args );
		}

		$product_id = $product->save();

		if ( ! $product_id ) {
			return DMCP_MCP_Server::tool_error( __( 'Failed to create product.', 'digitalindo-mcp-claude' ) );
		}

		if ( ! empty( $args['featured_image'] ) ) {
			$attachment_id = $this->sideload_image( $args['featured_image'] );
			if ( ! is_wp_error( $attachment_id ) ) {
				set_post_thumbnail( $product_id, $attachment_id );
			}
		}

		if ( ! empty( $args['gallery_images'] ) && is_array( $args['gallery_images'] ) ) {
			$gallery_ids = array();
			foreach ( $args['gallery_images'] as $image_url ) {
				$attachment_id = $this->sideload_image( $image_url );
				if ( ! is_wp_error( $attachment_id ) ) {
					$gallery_ids[] = $attachment_id;
				}
			}
			if ( ! empty( $gallery_ids ) ) {
				update_post_meta( $product_id, '_product_image_gallery', implode( ',', $gallery_ids ) );
			}
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: product ID, 2: product URL, 3: product type */
				__( "Product created successfully.\nID: %1\$d\nURL: %2\$s\nType: %3\$s", 'digitalindo-mcp-claude' ),
				$product_id,
				get_permalink( $product_id ),
				$is_variable ? 'variable' : 'simple'
			)
		);
	}

	/**
	 * Update an existing WooCommerce product.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_update_product( $args ) {
		if ( empty( $args['product_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'product_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$product = wc_get_product( absint( $args['product_id'] ) );

		if ( ! $product ) {
			return DMCP_MCP_Server::tool_error( __( 'Product not found.', 'digitalindo-mcp-claude' ) );
		}

		if ( isset( $args['name'] ) ) {
			$product->set_name( sanitize_text_field( $args['name'] ) );
		}
		if ( isset( $args['description'] ) ) {
			$product->set_description( wp_kses_post( $args['description'] ) );
		}
		if ( isset( $args['short_description'] ) ) {
			$product->set_short_description( wp_kses_post( $args['short_description'] ) );
		}
		if ( isset( $args['sku'] ) ) {
			$product->set_sku( sanitize_text_field( $args['sku'] ) );
		}
		if ( isset( $args['status'] ) ) {
			$status = DMCP_MCP_Server::valid_post_status( $args['status'] );
			if ( false === $status ) {
				return DMCP_MCP_Server::tool_error( __( 'Invalid status. Use one of: draft, pending, private, publish.', 'digitalindo-mcp-claude' ) );
			}
			$product->set_status( $status );
		}
		if ( ! empty( $args['categories'] ) && is_array( $args['categories'] ) ) {
			$product->set_category_ids( array_map( 'absint', $args['categories'] ) );
		}
		if ( ! empty( $args['tags'] ) && is_array( $args['tags'] ) ) {
			$product->set_tag_ids( array_map( 'absint', $args['tags'] ) );
		}
		foreach ( array( 'weight', 'length', 'width', 'height' ) as $dimension ) {
			if ( isset( $args[ $dimension ] ) ) {
				$product->{ 'set_' . $dimension }( sanitize_text_field( (string) $args[ $dimension ] ) );
			}
		}

		if ( ! empty( $args['gallery_images'] ) && is_array( $args['gallery_images'] ) ) {
			$gallery_ids = array();
			foreach ( $args['gallery_images'] as $image_url ) {
				$attachment_id = $this->sideload_image( (string) $image_url );
				if ( ! is_wp_error( $attachment_id ) ) {
					$gallery_ids[] = $attachment_id;
				}
			}
			if ( ! empty( $gallery_ids ) ) {
				$product->set_gallery_image_ids( $gallery_ids );
			}
		}

		if ( ! $product->is_type( 'variable' ) ) {
			$this->apply_price_fields( $product, $args );
			$this->apply_stock_fields( $product, $args );
		}

		$product_id = $product->save();

		if ( ! empty( $args['featured_image'] ) ) {
			$attachment_id = $this->sideload_image( $args['featured_image'] );
			if ( ! is_wp_error( $attachment_id ) ) {
				set_post_thumbnail( $product_id, $attachment_id );
			}
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: product ID, 2: product URL */
				__( "Product updated successfully.\nID: %1\$d\nURL: %2\$s", 'digitalindo-mcp-claude' ),
				$product_id,
				get_permalink( $product_id )
			)
		);
	}

	/**
	 * Get details of a single product.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_get_product( $args ) {
		if ( empty( $args['product_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'product_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$product = wc_get_product( absint( $args['product_id'] ) );

		if ( ! $product ) {
			return DMCP_MCP_Server::tool_error( __( 'Product not found.', 'digitalindo-mcp-claude' ) );
		}

		$categories = wp_list_pluck( wc_get_product_terms( $product->get_id(), 'product_cat' ), 'name' );
		$tags_list  = wp_list_pluck( wc_get_product_terms( $product->get_id(), 'product_tag' ), 'name' );

		$info = sprintf(
			"ID: %d\nName: %s\nType: %s\nStatus: %s\nSKU: %s\nURL: %s\nRegular price: %s\nSale price: %s\nManage stock: %s\nStock quantity: %s\nStock status: %s\nCategories: %s\nTags: %s\n\nShort description:\n%s\n\nDescription:\n%s",
			$product->get_id(),
			$product->get_name(),
			$product->get_type(),
			$product->get_status(),
			$product->get_sku(),
			get_permalink( $product->get_id() ),
			$product->get_regular_price(),
			$product->get_sale_price(),
			$product->get_manage_stock() ? 'yes' : 'no',
			$product->get_manage_stock() ? $product->get_stock_quantity() : 'n/a',
			$product->get_stock_status(),
			implode( ', ', $categories ),
			implode( ', ', $tags_list ),
			$product->get_short_description(),
			$product->get_description()
		);

		return DMCP_MCP_Server::tool_success( $info );
	}

	/**
	 * List products with optional filters.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_list_products( $args ) {
		$per_page = min( absint( isset( $args['per_page'] ) ? $args['per_page'] : 10 ), 100 );
		$paged    = absint( isset( $args['page'] ) ? $args['page'] : 1 );

		$query_args = array(
			'post_type'      => 'product',
			'post_status'    => isset( $args['status'] ) ? sanitize_key( $args['status'] ) : 'any',
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ( ! empty( $args['search'] ) ) {
			$query_args['s'] = sanitize_text_field( $args['search'] );
		}

		if ( ! empty( $args['category'] ) ) {
			$query_args['tax_query'] = array(
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => absint( $args['category'] ),
				),
			);
		}

		if ( ! empty( $args['stock_status'] ) ) {
			$query_args['meta_query'] = array(
				array(
					'key'   => '_stock_status',
					'value' => sanitize_key( $args['stock_status'] ),
				),
			);
		}

		$query = new WP_Query( $query_args );
		$lines = array();

		foreach ( $query->posts as $post ) {
			$product = wc_get_product( $post->ID );
			if ( ! $product ) {
				continue;
			}
			$lines[] = sprintf(
				'[%d] %s — %s — price: %s — stock: %s (%s)',
				$product->get_id(),
				$product->get_name(),
				$product->get_status(),
				$product->get_price() ? $product->get_price() : '—',
				$product->get_stock_status(),
				$product->get_type()
			);
		}

		if ( empty( $lines ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No products found matching the criteria.', 'digitalindo-mcp-claude' ) );
		}

		$summary = sprintf(
			/* translators: 1: found products, 2: total products, 3: current page, 4: total pages */
			__( "Found %1\$d products (total: %2\$d, page %3\$d of %4\$d):\n\n", 'digitalindo-mcp-claude' ),
			count( $lines ),
			$query->found_posts,
			$paged,
			$query->max_num_pages
		);

		return DMCP_MCP_Server::tool_success( $summary . implode( "\n", $lines ) );
	}

	/**
	 * Delete (trash or permanently delete) a product.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_delete_product( $args ) {
		if ( empty( $args['product_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'product_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$product = wc_get_product( absint( $args['product_id'] ) );

		if ( ! $product ) {
			return DMCP_MCP_Server::tool_error( __( 'Product not found.', 'digitalindo-mcp-claude' ) );
		}

		$product_id = $product->get_id();
		$force      = ! empty( $args['force'] );
		$result     = $product->delete( $force );

		if ( ! $result ) {
			return DMCP_MCP_Server::tool_error( __( 'Failed to delete the product.', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success(
			$force
				? sprintf( /* translators: %d: product ID */ __( 'Product %d permanently deleted.', 'digitalindo-mcp-claude' ), $product_id )
				: sprintf( /* translators: %d: product ID */ __( 'Product %d moved to Trash.', 'digitalindo-mcp-claude' ), $product_id )
		);
	}

	// -------------------------------------------------------------------------
	// Categories & tags
	// -------------------------------------------------------------------------

	/**
	 * Create a new product category.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_create_product_category( $args ) {
		if ( empty( $args['name'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'name is required.', 'digitalindo-mcp-claude' ) );
		}

		$term_args = array(
			'description' => isset( $args['description'] ) ? wp_kses_post( $args['description'] ) : '',
			'parent'      => isset( $args['parent'] ) ? absint( $args['parent'] ) : 0,
		);

		if ( ! empty( $args['slug'] ) ) {
			$term_args['slug'] = sanitize_title( $args['slug'] );
		}

		/*
		 * WordPress core always re-sanitizes term descriptions on save via
		 * the pre_term_description filter, which defaults to wp_filter_kses()
		 * — a much more restrictive, comment-level tag set that strips
		 * headings, lists, and paragraphs even though we already sanitized
		 * with wp_kses_post() above. Remove it for just this call so our own
		 * post-level sanitization is what actually applies, then restore it
		 * immediately so nothing else is affected.
		 */
		remove_filter( 'pre_term_description', 'wp_filter_kses' );
		$result = wp_insert_term( sanitize_text_field( $args['name'] ), 'product_cat', $term_args );
		add_filter( 'pre_term_description', 'wp_filter_kses' );

		if ( is_wp_error( $result ) ) {
			if ( 'term_exists' === $result->get_error_code() ) {
				$existing_id = $result->get_error_data();
				return DMCP_MCP_Server::tool_success(
					sprintf(
						/* translators: 1: category name, 2: ID */
						__( 'Product category "%1$s" already exists. ID: %2$d', 'digitalindo-mcp-claude' ),
						sanitize_text_field( $args['name'] ),
						$existing_id
					)
				);
			}
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		$term_id = $result['term_id'];

		if ( ! empty( $args['image_url'] ) ) {
			$attachment_id = $this->sideload_image( $args['image_url'] );
			if ( ! is_wp_error( $attachment_id ) ) {
				update_term_meta( $term_id, 'thumbnail_id', $attachment_id );
			}
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: category name, 2: ID */
				__( 'Product category "%1$s" created. ID: %2$d', 'digitalindo-mcp-claude' ),
				sanitize_text_field( $args['name'] ),
				$term_id
			)
		);
	}

	/**
	 * Update an existing product category.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_update_product_category( $args ) {
		if ( empty( $args['term_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'term_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$term_id = absint( $args['term_id'] );
		$term    = get_term( $term_id, 'product_cat' );

		if ( ! $term || is_wp_error( $term ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Product category not found.', 'digitalindo-mcp-claude' ) );
		}

		$term_args = array();

		if ( isset( $args['name'] ) ) {
			$term_args['name'] = sanitize_text_field( $args['name'] );
		}
		if ( isset( $args['slug'] ) ) {
			$term_args['slug'] = sanitize_title( $args['slug'] );
		}
		if ( isset( $args['description'] ) ) {
			$term_args['description'] = wp_kses_post( $args['description'] );
		}
		if ( isset( $args['parent'] ) ) {
			$term_args['parent'] = absint( $args['parent'] );
		}

		if ( ! empty( $term_args ) ) {
			// See wc_create_product_category() for why this filter is temporarily removed.
			remove_filter( 'pre_term_description', 'wp_filter_kses' );
			$result = wp_update_term( $term_id, 'product_cat', $term_args );
			add_filter( 'pre_term_description', 'wp_filter_kses' );
			if ( is_wp_error( $result ) ) {
				return DMCP_MCP_Server::tool_error( $result->get_error_message() );
			}
		}

		if ( ! empty( $args['image_url'] ) ) {
			$attachment_id = $this->sideload_image( $args['image_url'] );
			if ( ! is_wp_error( $attachment_id ) ) {
				update_term_meta( $term_id, 'thumbnail_id', $attachment_id );
			}
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: %d: term ID */
				__( 'Product category %d updated.', 'digitalindo-mcp-claude' ),
				$term_id
			)
		);
	}

	/**
	 * Delete a product category.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_delete_product_category( $args ) {
		if ( empty( $args['term_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'term_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$term_id = absint( $args['term_id'] );
		$term    = get_term( $term_id, 'product_cat' );

		if ( ! $term || is_wp_error( $term ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Product category not found.', 'digitalindo-mcp-claude' ) );
		}

		$result = wp_delete_term( $term_id, 'product_cat' );

		if ( is_wp_error( $result ) ) {
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		if ( ! $result ) {
			return DMCP_MCP_Server::tool_error( __( 'Failed to delete the category.', 'digitalindo-mcp-claude' ) );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: %d: term ID */
				__( 'Product category %d deleted.', 'digitalindo-mcp-claude' ),
				$term_id
			)
		);
	}

	/**
	 * List product categories.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_list_product_categories( $args ) {
		$query = array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => ! empty( $args['hide_empty'] ),
		);

		if ( ! empty( $args['search'] ) ) {
			$query['search'] = sanitize_text_field( $args['search'] );
		}

		$terms = get_terms( $query );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No product categories found.', 'digitalindo-mcp-claude' ) );
		}

		$lines = array();
		foreach ( $terms as $term ) {
			$parent  = $term->parent ? " (parent: {$term->parent})" : '';
			$lines[] = sprintf( '[%d] %s — slug: %s — count: %d%s', $term->term_id, $term->name, $term->slug, $term->count, $parent );
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	/**
	 * Create a new product tag.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_create_product_tag( $args ) {
		if ( empty( $args['name'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'name is required.', 'digitalindo-mcp-claude' ) );
		}

		$term_args = array(
			'description' => isset( $args['description'] ) ? wp_kses_post( $args['description'] ) : '',
		);

		if ( ! empty( $args['slug'] ) ) {
			$term_args['slug'] = sanitize_title( $args['slug'] );
		}

		// See wc_create_product_category() for why this filter is temporarily removed.
		remove_filter( 'pre_term_description', 'wp_filter_kses' );
		$result = wp_insert_term( sanitize_text_field( $args['name'] ), 'product_tag', $term_args );
		add_filter( 'pre_term_description', 'wp_filter_kses' );

		if ( is_wp_error( $result ) ) {
			if ( 'term_exists' === $result->get_error_code() ) {
				$existing_id = $result->get_error_data();
				return DMCP_MCP_Server::tool_success(
					sprintf(
						/* translators: 1: tag name, 2: ID */
						__( 'Product tag "%1$s" already exists. ID: %2$d', 'digitalindo-mcp-claude' ),
						sanitize_text_field( $args['name'] ),
						$existing_id
					)
				);
			}
			return DMCP_MCP_Server::tool_error( $result->get_error_message() );
		}

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: tag name, 2: ID */
				__( 'Product tag "%1$s" created. ID: %2$d', 'digitalindo-mcp-claude' ),
				sanitize_text_field( $args['name'] ),
				$result['term_id']
			)
		);
	}

	/**
	 * List product tags.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_list_product_tags( $args ) {
		$query = array(
			'taxonomy'   => 'product_tag',
			'hide_empty' => ! empty( $args['hide_empty'] ),
		);

		if ( ! empty( $args['search'] ) ) {
			$query['search'] = sanitize_text_field( $args['search'] );
		}

		$terms = get_terms( $query );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No product tags found.', 'digitalindo-mcp-claude' ) );
		}

		$lines = array();
		foreach ( $terms as $term ) {
			$lines[] = sprintf( '[%d] %s — slug: %s — count: %d', $term->term_id, $term->name, $term->slug, $term->count );
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	// -------------------------------------------------------------------------
	// Stock
	// -------------------------------------------------------------------------

	/**
	 * Update stock for a product or a specific variation.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_update_stock( $args ) {
		if ( empty( $args['product_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'product_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$target_id = ! empty( $args['variation_id'] ) ? absint( $args['variation_id'] ) : absint( $args['product_id'] );
		$product   = wc_get_product( $target_id );

		if ( ! $product ) {
			return DMCP_MCP_Server::tool_error( __( 'Product or variation not found.', 'digitalindo-mcp-claude' ) );
		}

		if ( ! empty( $args['variation_id'] ) && (int) $product->get_parent_id() !== absint( $args['product_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'That variation does not belong to the given product.', 'digitalindo-mcp-claude' ) );
		}

		$this->apply_stock_fields( $product, $args );
		$product->save();
		$this->sync_parent_product( $product );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: product/variation ID, 2: stock status, 3: stock quantity */
				__( "Stock updated for ID %1\$d.\nStatus: %2\$s\nQuantity: %3\$s", 'digitalindo-mcp-claude' ),
				$target_id,
				$product->get_stock_status(),
				$product->get_manage_stock() ? $product->get_stock_quantity() : 'n/a'
			)
		);
	}

	// -------------------------------------------------------------------------
	// Variations
	// -------------------------------------------------------------------------

	/**
	 * Create a variation for a variable product.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_create_product_variation( $args ) {
		if ( empty( $args['product_id'] ) || empty( $args['attributes'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'product_id and attributes are required.', 'digitalindo-mcp-claude' ) );
		}

		$parent = wc_get_product( absint( $args['product_id'] ) );

		if ( ! $parent || ! $parent->is_type( 'variable' ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Parent product not found or is not a variable product.', 'digitalindo-mcp-claude' ) );
		}

		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $parent->get_id() );

		$attribute_map = array();
		foreach ( (array) $args['attributes'] as $attr_name => $attr_value ) {
			$taxonomy_key                  = 'attribute_' . sanitize_title( $attr_name );
			$attribute_map[ $taxonomy_key ] = sanitize_text_field( $attr_value );
		}
		$variation->set_attributes( $attribute_map );

		if ( ! empty( $args['sku'] ) ) {
			$variation->set_sku( sanitize_text_field( $args['sku'] ) );
		}

		$this->apply_price_fields( $variation, $args );
		$this->apply_stock_fields( $variation, $args );

		$variation_id = $variation->save();

		if ( ! $variation_id ) {
			return DMCP_MCP_Server::tool_error( __( 'Failed to create variation.', 'digitalindo-mcp-claude' ) );
		}

		if ( ! empty( $args['image_url'] ) ) {
			$attachment_id = $this->sideload_image( $args['image_url'] );
			if ( ! is_wp_error( $attachment_id ) ) {
				set_post_thumbnail( $variation_id, $attachment_id );
			}
		}

		// Sync the parent product's variation data.
		WC_Product_Variable::sync( $parent->get_id() );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: variation ID, 2: parent product ID */
				__( 'Variation created. ID: %1$d (parent product: %2$d)', 'digitalindo-mcp-claude' ),
				$variation_id,
				$parent->get_id()
			)
		);
	}

	/**
	 * List variations of a variable product.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_list_product_variations( $args ) {
		if ( empty( $args['product_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'product_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$parent = wc_get_product( absint( $args['product_id'] ) );

		if ( ! $parent || ! $parent->is_type( 'variable' ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Parent product not found or is not a variable product.', 'digitalindo-mcp-claude' ) );
		}

		$variation_ids = $parent->get_children();

		if ( empty( $variation_ids ) ) {
			return DMCP_MCP_Server::tool_success( __( 'This product has no variations yet.', 'digitalindo-mcp-claude' ) );
		}

		$lines = array();
		foreach ( $variation_ids as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation ) {
				continue;
			}
			$attr_summary = array();
			foreach ( $variation->get_variation_attributes() as $attr_key => $attr_val ) {
				$attr_summary[] = str_replace( 'attribute_', '', $attr_key ) . '=' . $attr_val;
			}
			$lines[] = sprintf(
				'[%d] %s — price: %s — stock: %s (%s)',
				$variation_id,
				implode( ', ', $attr_summary ),
				$variation->get_price() ? $variation->get_price() : '—',
				$variation->get_stock_status(),
				$variation->get_manage_stock() ? $variation->get_stock_quantity() . ' units' : 'not managed'
			);
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	/**
	 * Update an existing product variation.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_update_product_variation( $args ) {
		if ( empty( $args['variation_id'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'variation_id is required.', 'digitalindo-mcp-claude' ) );
		}

		$variation = wc_get_product( absint( $args['variation_id'] ) );

		if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Variation not found.', 'digitalindo-mcp-claude' ) );
		}

		if ( isset( $args['sku'] ) ) {
			$variation->set_sku( sanitize_text_field( $args['sku'] ) );
		}

		$this->apply_price_fields( $variation, $args );
		$this->apply_stock_fields( $variation, $args );

		$variation->save();
		$this->sync_parent_product( $variation );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: %d: variation ID */
				__( 'Variation %d updated.', 'digitalindo-mcp-claude' ),
				$variation->get_id()
			)
		);
	}

	// -------------------------------------------------------------------------
	// Attributes & bulk operations
	// -------------------------------------------------------------------------

	/**
	 * Set (replace) the attributes on an existing product.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_set_product_attributes( $args ) {
		if ( empty( $args['product_id'] ) || empty( $args['attributes'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'product_id and attributes are required.', 'digitalindo-mcp-claude' ) );
		}

		$product = wc_get_product( absint( $args['product_id'] ) );

		if ( ! $product ) {
			return DMCP_MCP_Server::tool_error( __( 'Product not found.', 'digitalindo-mcp-claude' ) );
		}

		$attributes = $this->build_variation_attributes( $args['attributes'] );

		if ( empty( $attributes ) ) {
			return DMCP_MCP_Server::tool_error( __( 'No valid attributes provided (each needs a name and at least one option).', 'digitalindo-mcp-claude' ) );
		}

		$product->set_attributes( $attributes );
		$product->save();

		$names = array_map(
			function ( $attr ) {
				return $attr->get_name();
			},
			$attributes
		);

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: product ID, 2: attribute names */
				__( "Attributes set on product %1\$d: %2\$s\n\nIf this is a variable product, use wc_create_product_variation to add variations for these attributes.", 'digitalindo-mcp-claude' ),
				$product->get_id(),
				implode( ', ', $names )
			)
		);
	}

	/**
	 * Update multiple products at once, matched by filters. Dry-run by default.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_bulk_update_products( $args ) {
		if ( empty( $args['filters'] ) || ! is_array( $args['filters'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'filters is required.', 'digitalindo-mcp-claude' ) );
		}
		if ( empty( $args['updates'] ) || ! is_array( $args['updates'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'updates is required.', 'digitalindo-mcp-claude' ) );
		}

		$filters = $args['filters'];
		$updates = $args['updates'];
		$dry_run = ! isset( $args['dry_run'] ) || ! empty( $args['dry_run'] );
		$limit   = isset( $args['limit'] ) ? max( 1, min( absint( $args['limit'] ), 100 ) ) : 20;

		$allowed_updates = array( 'status', 'stock_status', 'regular_price', 'sale_price' );
		$updates         = array_intersect_key( $updates, array_flip( $allowed_updates ) );

		if ( empty( $updates ) ) {
			return DMCP_MCP_Server::tool_error(
				sprintf(
					/* translators: %s: comma-separated list of allowed update fields */
					__( 'updates must contain at least one of: %s', 'digitalindo-mcp-claude' ),
					implode( ', ', $allowed_updates )
				)
			);
		}

		$query_args = array(
			'post_type'      => 'product',
			'post_status'    => isset( $filters['status'] ) ? sanitize_key( $filters['status'] ) : 'any',
			'posts_per_page' => $limit,
			'fields'         => 'ids',
		);

		if ( ! empty( $filters['search'] ) ) {
			$query_args['s'] = sanitize_text_field( $filters['search'] );
		}
		if ( ! empty( $filters['category'] ) ) {
			$query_args['tax_query'] = array(
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => absint( $filters['category'] ),
				),
			);
		}
		if ( ! empty( $filters['stock_status'] ) ) {
			$query_args['meta_query'] = array(
				array(
					'key'   => '_stock_status',
					'value' => sanitize_key( $filters['stock_status'] ),
				),
			);
		}

		$query       = new WP_Query( $query_args );
		$product_ids = $query->posts;

		if ( empty( $product_ids ) ) {
			return DMCP_MCP_Server::tool_success( __( 'No products matched the given filters.', 'digitalindo-mcp-claude' ) );
		}

		if ( $dry_run ) {
			$lines = array();
			foreach ( $product_ids as $product_id ) {
				$product = wc_get_product( $product_id );
				if ( $product ) {
					$lines[] = sprintf( '[%d] %s', $product->get_id(), $product->get_name() );
				}
			}

			return DMCP_MCP_Server::tool_success(
				sprintf(
					/* translators: 1: number of matched products, 2: total found, 3: product list, 4: proposed updates */
					__( "DRY RUN — no changes made.\nMatched %1\$d products (total matching filters: %2\$d, capped at limit).\n\n%3\$s\n\nWould apply: %4\$s\n\nCall again with dry_run=false to actually apply these changes.", 'digitalindo-mcp-claude' ),
					count( $lines ),
					$query->found_posts,
					implode( "\n", $lines ),
					wp_json_encode( $updates )
				)
			);
		}

		if ( isset( $updates['status'] ) && false === DMCP_MCP_Server::valid_post_status( $updates['status'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Invalid status. Use one of: draft, pending, private, publish.', 'digitalindo-mcp-claude' ) );
		}

		$changed  = 0;
		$mismatch = array();
		foreach ( $product_ids as $product_id ) {
			$product = wc_get_product( $product_id );
			if ( ! $product ) {
				continue;
			}

			if ( isset( $updates['status'] ) ) {
				$product->set_status( sanitize_key( $updates['status'] ) );
			}
			if ( isset( $updates['stock_status'] ) && in_array( $updates['stock_status'], array( 'instock', 'outofstock', 'onbackorder' ), true ) ) {
				$product->set_stock_status( sanitize_key( $updates['stock_status'] ) );
			}
			if ( isset( $updates['regular_price'] ) ) {
				$product->set_regular_price( sanitize_text_field( (string) $updates['regular_price'] ) );
			}
			if ( isset( $updates['sale_price'] ) ) {
				$product->set_sale_price( sanitize_text_field( (string) $updates['sale_price'] ) );
			}

			$product->save();
			$changed++;

			// WooCommerce can override a requested value on save (e.g. stock
			// status is recalculated from quantity when stock management is
			// on). Re-read and report instead of claiming success blindly.
			$fresh = wc_get_product( $product_id );
			if ( $fresh && isset( $updates['stock_status'] ) && $fresh->get_stock_status() !== $updates['stock_status'] ) {
				$mismatch[] = sprintf(
					/* translators: 1: product ID, 2: requested stock status, 3: resulting stock status */
					__( '#%1$d: requested %2$s but WooCommerce kept %3$s (stock management is on — change the quantity instead)', 'digitalindo-mcp-claude' ),
					$product_id,
					$updates['stock_status'],
					$fresh->get_stock_status()
				);
			}
		}

		$mismatch_note = empty( $mismatch ) ? '' : "\n\n" . __( 'Not applied as requested:', 'digitalindo-mcp-claude' ) . "\n" . implode( "\n", $mismatch );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: number of products updated, 2: total found, 3: applied updates */
				__( "Updated %1\$d products (total matching filters: %2\$d — capped at limit, call again to continue if there are more).\nApplied: %3\$s", 'digitalindo-mcp-claude' ),
				$changed,
				$query->found_posts,
				wp_json_encode( $updates )
			) . $mismatch_note
		);
	}

	// -------------------------------------------------------------------------
	// Custom fields
	// -------------------------------------------------------------------------

	/**
	 * Set a custom field (post meta / ACF field) on a post or product.
	 *
	 * @param array $args Tool arguments.
	 * @return array MCP content result.
	 */
	public function wc_set_custom_field( $args ) {
		if ( empty( $args['post_id'] ) || ! isset( $args['key'] ) || ! isset( $args['value'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'post_id, key, and value are required.', 'digitalindo-mcp-claude' ) );
		}

		$post_id = absint( $args['post_id'] );

		if ( ! get_post( $post_id ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Post not found.', 'digitalindo-mcp-claude' ) );
		}

		$key = DMCP_MCP_Server::sanitize_meta_key( $args['key'] );

		if ( '' === $key || DMCP_MCP_Server::is_blocked_meta_key( $key ) ) {
			return DMCP_MCP_Server::tool_error( __( 'This meta key cannot be set with this tool.', 'digitalindo-mcp-claude' ) );
		}

		$value = $args['value'];

		if ( is_string( $value ) ) {
			$value = sanitize_textarea_field( $value );
		} elseif ( is_array( $value ) ) {
			$value = map_deep( $value, 'sanitize_text_field' );
		}

		update_post_meta( $post_id, $key, $value );

		return DMCP_MCP_Server::tool_success(
			sprintf(
				/* translators: 1: meta key, 2: post ID */
				__( 'Custom field "%1$s" set on post %2$d.', 'digitalindo-mcp-claude' ),
				$key,
				$post_id
			)
		);
	}
}
