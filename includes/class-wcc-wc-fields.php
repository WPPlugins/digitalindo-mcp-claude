<?php
/**
 * WooCommerce product / variation fields beyond price & stock, plus attribute
 * building. Used by the wc_* product tools.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class DMCP_WC_Fields
 */
class DMCP_WC_Fields {

	/**
	 * Schema for the extra product fields (create and update).
	 *
	 * @return array
	 */
	public static function product_props() {
		return array(
			'slug'              => array( 'type' => 'string', 'description' => 'Product URL slug.' ),
			'virtual'           => array( 'type' => 'boolean', 'description' => 'Virtual product (no shipping).' ),
			'downloadable'      => array( 'type' => 'boolean', 'description' => 'Downloadable product. Provide the files with downloads.' ),
			'downloads'         => array( 'type' => 'array', 'items' => array( 'type' => 'object' ), 'description' => 'Downloadable files: [{"name":"Manual","file":"https://example.com/manual.pdf"}]. REPLACES the existing list; makes the product downloadable.' ),
			'download_limit'    => array( 'type' => 'integer', 'description' => 'Max downloads per purchase (-1 = unlimited).' ),
			'download_expiry'   => array( 'type' => 'integer', 'description' => 'Days until download links expire (-1 = never).' ),
			'sold_individually' => array( 'type' => 'boolean', 'description' => 'Limit purchases to 1 item per order.' ),
			'tax_status'        => array( 'type' => 'string', 'enum' => array( 'taxable', 'shipping', 'none' ), 'description' => 'Tax status.' ),
			'tax_class'         => array( 'type' => 'string', 'description' => 'Tax class slug as shown in WooCommerce > Settings > Tax (e.g. "reduced-rate", "zero-rate"). Empty string or "standard" = Standard rate.' ),
			'shipping_class'    => array( 'type' => 'string', 'description' => 'Shipping class slug or ID. Empty string removes it.' ),
			'backorders'        => array( 'type' => 'string', 'enum' => array( 'no', 'notify', 'yes' ), 'description' => 'Allow backorders: no, notify (allow but tell the customer), or yes. Needs manage_stock.' ),
			'low_stock_amount'  => array( 'type' => 'integer', 'description' => 'Low-stock threshold.' ),
			'date_on_sale_from' => array( 'type' => 'string', 'description' => 'Schedule the sale price: start date/time (e.g. "2026-12-01" or "2026-12-01 08:00"). Empty string clears it.' ),
			'date_on_sale_to'   => array( 'type' => 'string', 'description' => 'Schedule the sale price: end date/time (a date alone means the end of that day). Empty string clears it.' ),
			'upsell_ids'        => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Upsell product IDs (replaces the list; [] clears).' ),
			'cross_sell_ids'    => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Cross-sell product IDs (replaces the list; [] clears).' ),
			'featured'          => array( 'type' => 'boolean', 'description' => 'Mark as a featured product.' ),
			'catalog_visibility' => array( 'type' => 'string', 'enum' => array( 'visible', 'catalog', 'search', 'hidden' ), 'description' => 'Where the product shows: visible (shop + search), catalog (shop only), search (search only), hidden.' ),
			'purchase_note'     => array( 'type' => 'string', 'description' => 'Note emailed to the customer after purchase.' ),
			'menu_order'        => array( 'type' => 'integer', 'description' => 'Custom sort order.' ),
			'reviews_allowed'   => array( 'type' => 'boolean', 'description' => 'Allow customer reviews.' ),
			'product_url'       => array( 'type' => 'string', 'description' => 'External/affiliate products only: the URL the button links to.' ),
			'button_text'       => array( 'type' => 'string', 'description' => 'External products only: button label.' ),
			'grouped_products'  => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Grouped products only: IDs of the child products (replaces the list).' ),
		);
	}

	/**
	 * Schema for the extra variation fields (create and update).
	 *
	 * @return array
	 */
	public static function variation_props() {
		return array(
			'description'       => array( 'type' => 'string', 'description' => 'Variation description (shown when this variation is selected).' ),
			'weight'            => array( 'type' => 'string', 'description' => 'Variation weight. Empty string = use the parent\'s.' ),
			'length'            => array( 'type' => 'string', 'description' => 'Variation length. Empty string = use the parent\'s.' ),
			'width'             => array( 'type' => 'string', 'description' => 'Variation width. Empty string = use the parent\'s.' ),
			'height'            => array( 'type' => 'string', 'description' => 'Variation height. Empty string = use the parent\'s.' ),
			'enabled'           => array( 'type' => 'boolean', 'description' => 'false disables the variation (hidden from customers) without deleting it. Default: true.' ),
			'backorders'        => array( 'type' => 'string', 'enum' => array( 'no', 'notify', 'yes' ), 'description' => 'Allow backorders for this variation (needs manage_stock).' ),
			'tax_class'         => array( 'type' => 'string', 'description' => 'Tax class slug, "parent" (same as the product, default) or "standard".' ),
			'shipping_class'    => array( 'type' => 'string', 'description' => 'Shipping class slug or ID. Empty string = same as the product.' ),
			'virtual'           => array( 'type' => 'boolean', 'description' => 'Virtual variation.' ),
			'downloadable'      => array( 'type' => 'boolean', 'description' => 'Downloadable variation (provide downloads).' ),
			'downloads'         => array( 'type' => 'array', 'items' => array( 'type' => 'object' ), 'description' => 'Downloadable files: [{"name":"Manual","file":"https://example.com/manual.pdf"}].' ),
			'low_stock_amount'  => array( 'type' => 'integer', 'description' => 'Low-stock threshold.' ),
			'date_on_sale_from' => array( 'type' => 'string', 'description' => 'Sale schedule start (empty string clears).' ),
			'date_on_sale_to'   => array( 'type' => 'string', 'description' => 'Sale schedule end (a date alone = end of that day; empty string clears).' ),
			'menu_order'        => array( 'type' => 'integer', 'description' => 'Sort order among the variations.' ),
		);
	}

	/**
	 * Apply the extra fields to a product object (not saved).
	 *
	 * @param WC_Product $product Product.
	 * @param array      $args    Tool arguments.
	 * @return true|WP_Error
	 */
	public static function apply_product( $product, array $args ) {
		if ( isset( $args['slug'] ) ) {
			$product->set_slug( sanitize_title( $args['slug'] ) );
		}

		foreach ( array(
			'virtual'           => 'set_virtual',
			'sold_individually' => 'set_sold_individually',
			'featured'          => 'set_featured',
			'reviews_allowed'   => 'set_reviews_allowed',
		) as $key => $setter ) {
			if ( isset( $args[ $key ] ) ) {
				$product->$setter( (bool) $args[ $key ] );
			}
		}

		if ( isset( $args['tax_status'] ) ) {
			if ( ! in_array( $args['tax_status'], array( 'taxable', 'shipping', 'none' ), true ) ) {
				return new WP_Error( 'dmcp_tax_status', __( 'tax_status must be taxable, shipping or none.', 'digitalindo-mcp-claude' ) );
			}
			$product->set_tax_status( $args['tax_status'] );
		}

		if ( isset( $args['catalog_visibility'] ) ) {
			if ( ! in_array( $args['catalog_visibility'], array( 'visible', 'catalog', 'search', 'hidden' ), true ) ) {
				return new WP_Error( 'dmcp_visibility', __( 'catalog_visibility must be visible, catalog, search or hidden.', 'digitalindo-mcp-claude' ) );
			}
			$product->set_catalog_visibility( $args['catalog_visibility'] );
		}

		if ( isset( $args['purchase_note'] ) ) {
			$product->set_purchase_note( wp_kses_post( $args['purchase_note'] ) );
		}
		if ( isset( $args['menu_order'] ) ) {
			$product->set_menu_order( (int) $args['menu_order'] );
		}

		$shared = self::apply_shared( $product, $args, false );
		if ( is_wp_error( $shared ) ) {
			return $shared;
		}

		foreach ( array( 'upsell_ids' => 'set_upsell_ids', 'cross_sell_ids' => 'set_cross_sell_ids' ) as $key => $setter ) {
			if ( isset( $args[ $key ] ) && is_array( $args[ $key ] ) ) {
				$ids = array();
				foreach ( array_map( 'absint', $args[ $key ] ) as $related_id ) {
					if ( $related_id && $related_id !== $product->get_id() && wc_get_product( $related_id ) ) {
						$ids[] = $related_id;
					}
				}
				$product->$setter( array_values( array_unique( $ids ) ) );
			}
		}

		if ( isset( $args['product_url'] ) || isset( $args['button_text'] ) ) {
			if ( ! $product->is_type( 'external' ) ) {
				return new WP_Error( 'dmcp_not_external', __( 'product_url and button_text only apply to external/affiliate products (product_type "external").', 'digitalindo-mcp-claude' ) );
			}
			if ( isset( $args['product_url'] ) ) {
				$url = esc_url_raw( (string) $args['product_url'], array( 'http', 'https' ) );
				if ( '' !== (string) $args['product_url'] && '' === $url ) {
					return new WP_Error( 'dmcp_product_url', __( 'product_url must be a valid http(s) URL.', 'digitalindo-mcp-claude' ) );
				}
				$product->set_product_url( $url );
			}
			if ( isset( $args['button_text'] ) ) {
				$product->set_button_text( sanitize_text_field( $args['button_text'] ) );
			}
		}

		if ( isset( $args['grouped_products'] ) && is_array( $args['grouped_products'] ) ) {
			if ( ! $product->is_type( 'grouped' ) ) {
				return new WP_Error( 'dmcp_not_grouped', __( 'grouped_products only applies to grouped products (product_type "grouped").', 'digitalindo-mcp-claude' ) );
			}
			$children = array();
			foreach ( array_map( 'absint', $args['grouped_products'] ) as $child_id ) {
				$child = $child_id ? wc_get_product( $child_id ) : false;
				if ( ! $child || $child_id === $product->get_id() || $child->is_type( array( 'grouped', 'variation' ) ) ) {
					return new WP_Error(
						'dmcp_grouped_child',
						sprintf(
							/* translators: %d: product ID */
							__( 'Product %d cannot be a child of a grouped product (it must exist and not be grouped or a variation).', 'digitalindo-mcp-claude' ),
							$child_id
						)
					);
				}
				$children[] = $child_id;
			}
			$product->set_children( array_values( array_unique( $children ) ) );
		}

		return true;
	}

	/**
	 * Apply the extra fields to a variation object (not saved).
	 *
	 * @param WC_Product_Variation $variation Variation.
	 * @param array                $args      Tool arguments.
	 * @return true|WP_Error
	 */
	public static function apply_variation( $variation, array $args ) {
		if ( isset( $args['description'] ) ) {
			$variation->set_description( DMCP_Content::kses( $args['description'] ) );
		}

		foreach ( array( 'weight', 'length', 'width', 'height' ) as $dimension ) {
			if ( isset( $args[ $dimension ] ) ) {
				$variation->{ 'set_' . $dimension }( sanitize_text_field( (string) $args[ $dimension ] ) );
			}
		}

		if ( isset( $args['enabled'] ) ) {
			$variation->set_status( $args['enabled'] ? 'publish' : 'private' );
		}
		if ( isset( $args['virtual'] ) ) {
			$variation->set_virtual( (bool) $args['virtual'] );
		}
		if ( isset( $args['menu_order'] ) ) {
			$variation->set_menu_order( (int) $args['menu_order'] );
		}

		return self::apply_shared( $variation, $args, true );
	}

	/**
	 * Fields shared by products and variations.
	 *
	 * @param WC_Product $product      Product or variation.
	 * @param array      $args         Tool arguments.
	 * @param bool       $is_variation Whether $product is a variation.
	 * @return true|WP_Error
	 */
	private static function apply_shared( $product, array $args, $is_variation ) {
		if ( isset( $args['tax_class'] ) ) {
			$tax_class = self::resolve_tax_class( (string) $args['tax_class'], $is_variation );
			if ( is_wp_error( $tax_class ) ) {
				return $tax_class;
			}
			$product->set_tax_class( $tax_class );
		}

		if ( isset( $args['shipping_class'] ) ) {
			$class_id = self::resolve_shipping_class( (string) $args['shipping_class'] );
			if ( is_wp_error( $class_id ) ) {
				return $class_id;
			}
			$product->set_shipping_class_id( $class_id );
		}

		if ( isset( $args['backorders'] ) ) {
			if ( ! in_array( $args['backorders'], array( 'no', 'notify', 'yes' ), true ) ) {
				return new WP_Error( 'dmcp_backorders', __( 'backorders must be no, notify or yes.', 'digitalindo-mcp-claude' ) );
			}
			$product->set_backorders( $args['backorders'] );
		}

		if ( isset( $args['low_stock_amount'] ) ) {
			$product->set_low_stock_amount( max( 0, (int) $args['low_stock_amount'] ) );
		}

		foreach ( array( 'date_on_sale_from' => 'set_date_on_sale_from', 'date_on_sale_to' => 'set_date_on_sale_to' ) as $key => $setter ) {
			if ( ! isset( $args[ $key ] ) ) {
				continue;
			}

			$value = trim( (string) $args[ $key ] );
			if ( '' === $value ) {
				$product->$setter( null );
				continue;
			}

			if ( false === strtotime( $value ) ) {
				return new WP_Error(
					'dmcp_sale_date',
					sprintf(
						/* translators: %s: argument name */
						__( '%s is not a valid date. Use a format like 2026-12-31 or 2026-12-31 18:00.', 'digitalindo-mcp-claude' ),
						$key
					)
				);
			}

			// A bare end date means "through the end of that day".
			if ( 'date_on_sale_to' === $key && ! preg_match( '/\d{1,2}:\d{2}/', $value ) ) {
				$value .= ' 23:59:59';
			}

			$product->$setter( $value );
		}

		if ( isset( $args['downloads'] ) && is_array( $args['downloads'] ) ) {
			$downloads = self::build_downloads( $args['downloads'] );
			if ( is_wp_error( $downloads ) ) {
				return $downloads;
			}
			$product->set_downloads( $downloads );
			$product->set_downloadable( ! empty( $downloads ) );
		}
		if ( isset( $args['downloadable'] ) ) {
			$product->set_downloadable( (bool) $args['downloadable'] );
		}
		if ( ! $is_variation && isset( $args['download_limit'] ) ) {
			$product->set_download_limit( (int) $args['download_limit'] );
		}
		if ( ! $is_variation && isset( $args['download_expiry'] ) ) {
			$product->set_download_expiry( (int) $args['download_expiry'] );
		}

		return true;
	}

	/**
	 * @param string $value        Requested tax class.
	 * @param bool   $allow_parent Whether "parent" is allowed (variations).
	 * @return string|WP_Error WooCommerce tax-class value ('' = standard).
	 */
	private static function resolve_tax_class( $value, $allow_parent ) {
		$value = sanitize_title( $value );

		if ( '' === $value || 'standard' === $value ) {
			return '';
		}
		if ( $allow_parent && 'parent' === $value ) {
			return 'parent';
		}

		$slugs = class_exists( 'WC_Tax' ) ? WC_Tax::get_tax_class_slugs() : array();
		if ( in_array( $value, $slugs, true ) ) {
			return $value;
		}

		return new WP_Error(
			'dmcp_tax_class',
			sprintf(
				/* translators: %s: available tax classes */
				__( 'Unknown tax_class. Available: standard%s.', 'digitalindo-mcp-claude' ),
				$slugs ? ', ' . implode( ', ', $slugs ) : ''
			)
		);
	}

	/**
	 * @param string $value Shipping class slug or ID ('' = none).
	 * @return int|WP_Error Term ID (0 = none).
	 */
	private static function resolve_shipping_class( $value ) {
		$value = trim( $value );
		if ( '' === $value || '0' === $value ) {
			return 0;
		}

		$term = ctype_digit( $value ) ? get_term( (int) $value, 'product_shipping_class' ) : get_term_by( 'slug', sanitize_title( $value ), 'product_shipping_class' );
		if ( $term && ! is_wp_error( $term ) ) {
			return (int) $term->term_id;
		}

		$available = get_terms( array( 'taxonomy' => 'product_shipping_class', 'hide_empty' => false, 'fields' => 'slugs' ) );

		return new WP_Error(
			'dmcp_shipping_class',
			sprintf(
				/* translators: %s: available shipping classes */
				__( 'Unknown shipping_class. Available: %s. (Create classes in WooCommerce > Settings > Shipping.)', 'digitalindo-mcp-claude' ),
				is_wp_error( $available ) || empty( $available ) ? '(none defined)' : implode( ', ', $available )
			)
		);
	}

	/**
	 * @param array $downloads Requested downloads.
	 * @return WC_Product_Download[]|WP_Error
	 */
	private static function build_downloads( array $downloads ) {
		$result = array();

		foreach ( $downloads as $item ) {
			if ( ! is_array( $item ) || empty( $item['file'] ) ) {
				return new WP_Error( 'dmcp_download', __( 'Each download needs a file URL: {"name":"Manual","file":"https://..."}.', 'digitalindo-mcp-claude' ) );
			}

			$file = trim( (string) $item['file'] );
			if ( ! preg_match( '~^(https?://|/)~i', $file ) ) {
				return new WP_Error( 'dmcp_download', __( 'A download file must be an http(s) URL or a path starting with /.', 'digitalindo-mcp-claude' ) );
			}

			$download = new WC_Product_Download();
			$download->set_id( md5( $file ) );
			$download->set_name( isset( $item['name'] ) && '' !== trim( (string) $item['name'] ) ? sanitize_text_field( $item['name'] ) : wp_basename( $file ) );
			$download->set_file( esc_url_raw( $file ) );
			$result[] = $download;
		}

		return $result;
	}

	/**
	 * Build WC_Product_Attribute objects.
	 *
	 * Each item: name, options[], visible (default true), variation (default
	 * $default_variation), and optionally global=true / taxonomy="pa_xxx" to use
	 * a store-wide (global) attribute whose terms are managed under Products >
	 * Attributes. Missing terms of a global attribute are created.
	 *
	 * @param array $attributes        Requested attributes.
	 * @param bool  $default_variation Default for "used for variations".
	 * @return WC_Product_Attribute[]|WP_Error
	 */
	public static function build_attributes( array $attributes, $default_variation ) {
		$position = 0;
		$result   = array();

		foreach ( $attributes as $attribute ) {
			if ( ! is_array( $attribute ) || empty( $attribute['name'] ) ) {
				return new WP_Error( 'dmcp_attribute', __( 'Each attribute needs a name and a non-empty options list.', 'digitalindo-mcp-claude' ) );
			}
			if ( empty( $attribute['options'] ) || ! is_array( $attribute['options'] ) ) {
				return new WP_Error( 'dmcp_attribute', sprintf( /* translators: %s: attribute name */ __( 'Attribute "%s" needs a non-empty options list.', 'digitalindo-mcp-claude' ), sanitize_text_field( $attribute['name'] ) ) );
			}

			$attr = new WC_Product_Attribute();

			if ( ! empty( $attribute['global'] ) || ! empty( $attribute['taxonomy'] ) ) {
				if ( ! empty( $attribute['taxonomy'] ) ) {
					$taxonomy = sanitize_key( $attribute['taxonomy'] );
					if ( 0 !== strpos( $taxonomy, 'pa_' ) ) {
						$taxonomy = wc_attribute_taxonomy_name( $taxonomy );
					}
				} else {
					$taxonomy = self::find_global_taxonomy( (string) $attribute['name'] );
				}

				if ( ! taxonomy_exists( $taxonomy ) ) {
					$labels = array();
					foreach ( wc_get_attribute_taxonomies() as $existing ) {
						$labels[] = $existing->attribute_label . ' (' . wc_attribute_taxonomy_name( $existing->attribute_name ) . ')';
					}

					return new WP_Error(
						'dmcp_global_attribute',
						sprintf(
							/* translators: 1: requested name, 2: existing global attributes */
							__( 'Global attribute "%1$s" does not exist. Existing global attributes: %2$s. Create a new one with wc_create_attribute.', 'digitalindo-mcp-claude' ),
							sanitize_text_field( (string) $attribute['name'] ),
							$labels ? implode( ', ', $labels ) : __( '(none yet)', 'digitalindo-mcp-claude' )
						)
					);
				}

				$term_ids = array();
				foreach ( $attribute['options'] as $option ) {
					$option = trim( (string) $option );
					if ( '' === $option ) {
						continue;
					}

					$term = get_term_by( 'slug', sanitize_title( $option ), $taxonomy );
					if ( ! $term ) {
						$term = get_term_by( 'name', $option, $taxonomy );
					}
					if ( $term ) {
						$term_ids[] = (int) $term->term_id;
						continue;
					}

					$created = wp_insert_term( wp_slash( sanitize_text_field( $option ) ), $taxonomy );
					if ( is_wp_error( $created ) ) {
						return $created;
					}
					$term_ids[] = (int) $created['term_id'];
				}

				$attr->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
				$attr->set_name( $taxonomy );
				$attr->set_options( array_values( array_unique( $term_ids ) ) );
			} else {
				$attr->set_id( 0 );
				$attr->set_name( sanitize_text_field( $attribute['name'] ) );
				$attr->set_options( array_map( 'sanitize_text_field', array_map( 'strval', $attribute['options'] ) ) );
			}

			$attr->set_position( $position++ );
			$attr->set_visible( isset( $attribute['visible'] ) ? (bool) $attribute['visible'] : true );
			$attr->set_variation( isset( $attribute['variation'] ) ? (bool) $attribute['variation'] : (bool) $default_variation );

			$result[] = $attr;
		}

		return $result;
	}

	/**
	 * Find the taxonomy of a global attribute by its label, slug or pa_ name.
	 *
	 * @param string $name Label ("Warna"), slug ("warna") or taxonomy ("pa_warna").
	 * @return string Taxonomy name (may not exist).
	 */
	private static function find_global_taxonomy( $name ) {
		$name = trim( $name );
		$slug = sanitize_title( $name );

		foreach ( wc_get_attribute_taxonomies() as $attr ) {
			if (
				0 === strcasecmp( $attr->attribute_label, $name )
				|| $attr->attribute_name === $slug
				|| wc_attribute_taxonomy_name( $attr->attribute_name ) === sanitize_key( $name )
			) {
				return wc_attribute_taxonomy_name( $attr->attribute_name );
			}
		}

		return wc_attribute_taxonomy_name( $slug );
	}

	/**
	 * Extra detail lines for wc_get_product.
	 *
	 * @param WC_Product $product Product.
	 * @return string Lines each starting with a newline.
	 */
	public static function describe( $product ) {
		$yn    = function ( $v ) {
			return $v ? 'yes' : 'no';
		};
		$lines = array();

		$lines[] = 'Slug: ' . $product->get_slug();
		$lines[] = 'Featured: ' . $yn( $product->get_featured() ) . ' | Catalog visibility: ' . $product->get_catalog_visibility();
		$lines[] = 'Virtual: ' . $yn( $product->get_virtual() ) . ' | Downloadable: ' . $yn( $product->get_downloadable() ) . ' | Sold individually: ' . $yn( $product->get_sold_individually() );

		if ( $product->get_downloadable() ) {
			$files = array();
			foreach ( $product->get_downloads() as $download ) {
				$files[] = $download->get_name() . ' (' . $download->get_file() . ')';
			}
			$lines[] = 'Downloads: ' . ( $files ? implode( '; ', $files ) : 'none' ) . ' | limit ' . $product->get_download_limit() . ' | expiry ' . $product->get_download_expiry();
		}

		$tax_class = $product->get_tax_class();
		$lines[]   = 'Tax status: ' . $product->get_tax_status() . ' | Tax class: ' . ( '' === $tax_class ? 'standard' : $tax_class );
		$ship      = $product->get_shipping_class_id() ? get_term( $product->get_shipping_class_id(), 'product_shipping_class' ) : null;
		$lines[]   = 'Shipping class: ' . ( $ship && ! is_wp_error( $ship ) ? $ship->slug : 'none' );
		$lines[]   = 'Weight: ' . ( '' === $product->get_weight() ? '-' : $product->get_weight() ) . ' | L×W×H: ' . ( $product->get_length() ?: '-' ) . ' × ' . ( $product->get_width() ?: '-' ) . ' × ' . ( $product->get_height() ?: '-' );

		if ( $product->is_type( array( 'simple', 'external', 'variable' ) ) ) {
			$from    = $product->get_date_on_sale_from();
			$to      = $product->get_date_on_sale_to();
			$lines[] = 'Backorders: ' . $product->get_backorders() . ' | Low stock amount: ' . ( '' === $product->get_low_stock_amount() ? '-' : $product->get_low_stock_amount() );
			$lines[] = 'Sale schedule: ' . ( $from ? $from->date( 'Y-m-d H:i' ) : '-' ) . ' → ' . ( $to ? $to->date( 'Y-m-d H:i' ) : '-' );
		}

		$lines[] = 'Upsells: ' . ( $product->get_upsell_ids() ? implode( ', ', $product->get_upsell_ids() ) : 'none' ) . ' | Cross-sells: ' . ( $product->get_cross_sell_ids() ? implode( ', ', $product->get_cross_sell_ids() ) : 'none' );
		$lines[] = 'Reviews allowed: ' . $yn( $product->get_reviews_allowed() ) . ' | Menu order: ' . $product->get_menu_order() . ' | Purchase note: ' . ( '' === $product->get_purchase_note() ? '-' : wp_strip_all_tags( $product->get_purchase_note() ) );

		if ( $product->is_type( 'external' ) ) {
			$lines[] = 'External URL: ' . $product->get_product_url() . ' | Button: ' . $product->get_button_text();
		}
		if ( $product->is_type( 'grouped' ) ) {
			$lines[] = 'Grouped children: ' . ( $product->get_children() ? implode( ', ', $product->get_children() ) : 'none' );
		}

		$attrs = array();
		foreach ( $product->get_attributes() as $attr ) {
			if ( ! is_object( $attr ) || ! method_exists( $attr, 'get_name' ) ) {
				continue;
			}
			$options = $attr->is_taxonomy() ? wp_list_pluck( $attr->get_terms() ?: array(), 'name' ) : $attr->get_options();
			$attrs[] = sprintf(
				'%s%s: %s [%s%s]',
				$attr->is_taxonomy() ? wc_attribute_label( $attr->get_name() ) . ' (global ' . $attr->get_name() . ')' : $attr->get_name(),
				'',
				implode( ' | ', (array) $options ),
				$attr->get_visible() ? 'visible' : 'hidden',
				$attr->get_variation() ? ', for variations' : ''
			);
		}
		$lines[] = 'Attributes: ' . ( $attrs ? implode( '; ', $attrs ) : 'none' );

		return "\n" . implode( "\n", $lines );
	}
}
