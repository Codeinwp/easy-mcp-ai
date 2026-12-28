<?php
namespace Easy_MCP_AI\Tools\WooCommerce;

use Easy_MCP_AI\Drafts\Strict_Ceiling;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Product extends Base_Tool {

    use Product_Gtin;
    use Product_Images;
    use Product_Meta;
    use Product_Terms;

    public function get_name() {
        return 'wp_wc_create_product';
    }

    public function get_description() {
        return 'Creates a new WooCommerce product. Required: name. Optional: type (simple/variable/grouped/external), regular_price, sale_price, description, short_description, sku, global_unique_id (GTIN, UPC, EAN or ISBN, as text), stock_quantity, manage_stock, stock_status, status (draft/publish/pending/private), virtual, downloadable, weight, categories (array of {id}), tags (array of {id}), images (first = featured image, rest = gallery in order; prefer {id} from the media library, since each {src} is downloaded as a new media item), featured (boolean), catalog_visibility (visible/catalog/search/hidden), tax_status (taxable/shipping/none), tax_class, date_on_sale_from, date_on_sale_to, backorders (no/notify/yes), sold_individually (boolean), dimensions (object with length/width/height), attributes, upsell_ids (array of product IDs), cross_sell_ids (array of product IDs), meta_data (custom fields: array of {key, value}). Returns id, name, status, permalink, plus images, global_unique_id and meta_data as saved, each when sent.';
    }

    public function get_category() {
        return 'woocommerce';
    }

    public function get_required_capability() {
        return 'publish_products';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'name'              => array(
                    'type'        => 'string',
                    'description' => 'The product name.',
                ),
                'type'              => array(
                    'type'        => 'string',
                    'description' => 'Product type.',
                    'enum'        => array( 'simple', 'variable', 'grouped', 'external' ),
                    'default'     => 'simple',
                ),
                'regular_price'     => array(
                    'type'        => 'string',
                    'description' => 'Product regular price.',
                ),
                'description'       => array(
                    'type'        => 'string',
                    'description' => 'Product description.',
                ),
                'short_description' => array(
                    'type'        => 'string',
                    'description' => 'Product short description.',
                ),
                'sku'               => array(
                    'type'        => 'string',
                    'description' => 'Unique product SKU.',
                ),
                'global_unique_id'  => self::gtin_schema(),
                'stock_quantity'    => array(
                    'type'        => 'integer',
                    'description' => 'Stock quantity.',
                ),
                'manage_stock'      => array(
                    'type'        => 'boolean',
                    'description' => 'Whether to manage stock.',
                ),
                'stock_status'      => array(
                    'type'        => 'string',
                    'description' => 'Stock status.',
                    'enum'        => array( 'instock', 'outofstock', 'onbackorder' ),
                ),
                'status'            => array(
                    'type'        => 'string',
                    'description' => 'Product status.',
                    'enum'        => array( 'draft', 'publish', 'pending', 'private' ),
                    'default'     => 'draft',
                ),
                'categories'        => array(
                    'type'        => 'array',
                    'description' => 'Array of category objects with id.',
                    'items'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'id' => array( 'type' => 'integer' ),
                        ),
                    ),
                ),
                'images'            => array(
                    'type'        => 'array',
                    'description' => 'First = featured image, rest = gallery, in order.',
                    'items'       => $this->image_item_schema(),
                ),
                'sale_price'        => array(
                    'type'        => 'string',
                    'description' => 'Product sale price.',
                ),
                'tags'              => array(
                    'type'        => 'array',
                    'description' => 'Array of tag objects with id.',
                    'items'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'id' => array( 'type' => 'integer' ),
                        ),
                    ),
                ),
                'weight'            => array(
                    'type'        => 'string',
                    'description' => 'Product weight.',
                ),
                'virtual'           => array(
                    'type'        => 'boolean',
                    'description' => 'Whether the product is virtual (no shipping required).',
                ),
                'downloadable'      => array(
                    'type'        => 'boolean',
                    'description' => 'Whether the product is downloadable.',
                ),
                'featured'           => array(
                    'type'        => 'boolean',
                    'description' => 'Whether the product is featured.',
                ),
                'catalog_visibility' => array(
                    'type'        => 'string',
                    'description' => 'Catalog visibility.',
                    'enum'        => array( 'visible', 'catalog', 'search', 'hidden' ),
                ),
                'tax_status'         => array(
                    'type'        => 'string',
                    'description' => 'Tax status.',
                    'enum'        => array( 'taxable', 'shipping', 'none' ),
                ),
                'tax_class'          => array(
                    'type'        => 'string',
                    'description' => 'Tax class slug.',
                ),
                'date_on_sale_from'  => array(
                    'type'        => 'string',
                    'description' => 'Sale start date in ISO 8601 format.',
                ),
                'date_on_sale_to'    => array(
                    'type'        => 'string',
                    'description' => 'Sale end date in ISO 8601 format.',
                ),
                'backorders'         => array(
                    'type'        => 'string',
                    'description' => 'Backorders policy.',
                    'enum'        => array( 'no', 'notify', 'yes' ),
                ),
                'sold_individually'  => array(
                    'type'        => 'boolean',
                    'description' => 'Whether to limit purchases to one item per order.',
                ),
                'dimensions'         => array(
                    'type'        => 'object',
                    'description' => 'Product dimensions object with length, width, height (strings).',
                    'properties'  => array(
                        'length' => array( 'type' => 'string' ),
                        'width'  => array( 'type' => 'string' ),
                        'height' => array( 'type' => 'string' ),
                    ),
                ),
                'attributes'         => array(
                    'type'        => 'array',
                    'description' => 'Array of product attribute objects (id, name, position, visible, variation, options).',
                    'items'       => array( 'type' => 'object' ),
                ),
                'upsell_ids'         => array(
                    'type'        => 'array',
                    'description' => 'Array of upsell product IDs. Each must be the ID of a product or a variation of this site; one that is not is refused before anything is saved.',
                    'items'       => array( 'type' => 'integer' ),
                ),
                'cross_sell_ids'     => array(
                    'type'        => 'array',
                    'description' => 'Array of cross-sell product IDs. Each must be the ID of a product or a variation of this site; one that is not is refused before anything is saved.',
                    'items'       => array( 'type' => 'integer' ),
                ),
                'meta_data'          => self::meta_data_schema( false ),
            ),
            'required'   => array( 'name' ),
        );
    }

    public function precheck( array $arguments ): void {
        if ( class_exists( 'WooCommerce' ) && ! empty( $arguments['attributes'] ) ) {
            $this->refuse_unknown_attribute_ids( $this->parse_json_param( $arguments['attributes'], 'attributes' ), 'attributes', true, 'Nothing was saved.' );
        }
        $this->precheck_gtin( $arguments, '' );
        $this->precheck_meta_data( $arguments, '', 'product' );
    }

    public function execute( array $arguments ) {
        if ( ! class_exists( 'WooCommerce' ) ) {
            throw new \RuntimeException( 'WooCommerce is not active.' );
        }

        $this->validate_required( $arguments, array( 'name' ) );

        $params = array(
            'name'   => sanitize_text_field( $arguments['name'] ),
            'status' => isset( $arguments['status'] ) ? sanitize_text_field( $arguments['status'] ) : 'draft',
        );

        if ( isset( $arguments['type'] ) ) {
            $params['type'] = sanitize_text_field( $arguments['type'] );
        }
        if ( isset( $arguments['regular_price'] ) ) {
            $params['regular_price'] = sanitize_text_field( $arguments['regular_price'] );
        }
        if ( isset( $arguments['description'] ) ) {
            $params['description'] = wp_kses_post( $arguments['description'] );
        }
        if ( isset( $arguments['short_description'] ) ) {
            $params['short_description'] = wp_kses_post( $arguments['short_description'] );
        }
        if ( isset( $arguments['sku'] ) ) {
            $params['sku'] = sanitize_text_field( $arguments['sku'] );
        }
        if ( isset( $arguments['global_unique_id'] ) ) {
            $params['global_unique_id'] = $this->checked_gtin( $arguments['global_unique_id'], 0, '/wc/v3/products' );
        }
        if ( isset( $arguments['stock_quantity'] ) && ! self::is_empty_arg( $arguments['stock_quantity'] ) ) {
            $params['stock_quantity'] = self::whole_number_arg( $arguments['stock_quantity'], 'stock_quantity', 'a whole number (negative for backorders)' );
        }
        if ( isset( $arguments['manage_stock'] ) ) {
            $params['manage_stock'] = (bool) $arguments['manage_stock'];
        }
        if ( isset( $arguments['stock_status'] ) ) {
            $params['stock_status'] = sanitize_text_field( $arguments['stock_status'] );
        }
        if ( ! empty( $arguments['categories'] ) ) {
            $params['categories'] = $this->product_terms_param( $arguments['categories'], 'categories', 'product_cat', 'product category' );
        }
        if ( isset( $arguments['images'] ) ) {
            $params['images'] = $this->product_images_param( $arguments['images'] );
        }
        if ( isset( $arguments['sale_price'] ) ) {
            $params['sale_price'] = sanitize_text_field( $arguments['sale_price'] );
        }
        if ( ! empty( $arguments['tags'] ) ) {
            $params['tags'] = $this->product_terms_param( $arguments['tags'], 'tags', 'product_tag', 'product tag' );
        }
        if ( isset( $arguments['weight'] ) ) {
            $params['weight'] = sanitize_text_field( $arguments['weight'] );
        }
        if ( isset( $arguments['virtual'] ) ) {
            $params['virtual'] = (bool) $arguments['virtual'];
        }
        if ( isset( $arguments['downloadable'] ) ) {
            $params['downloadable'] = (bool) $arguments['downloadable'];
        }
        if ( isset( $arguments['featured'] ) ) {
            $params['featured'] = (bool) $arguments['featured'];
        }
        if ( isset( $arguments['catalog_visibility'] ) ) {
            $params['catalog_visibility'] = sanitize_text_field( $arguments['catalog_visibility'] );
        }
        if ( isset( $arguments['tax_status'] ) ) {
            $params['tax_status'] = sanitize_text_field( $arguments['tax_status'] );
        }
        if ( isset( $arguments['tax_class'] ) ) {
            $params['tax_class'] = sanitize_text_field( $arguments['tax_class'] );
        }
        if ( isset( $arguments['date_on_sale_from'] ) ) {
            $params['date_on_sale_from'] = sanitize_text_field( $arguments['date_on_sale_from'] );
        }
        if ( isset( $arguments['date_on_sale_to'] ) ) {
            $params['date_on_sale_to'] = sanitize_text_field( $arguments['date_on_sale_to'] );
        }
        if ( isset( $arguments['backorders'] ) ) {
            $params['backorders'] = sanitize_text_field( $arguments['backorders'] );
        }
        if ( isset( $arguments['sold_individually'] ) ) {
            $params['sold_individually'] = (bool) $arguments['sold_individually'];
        }
        if ( ! empty( $arguments['dimensions'] ) ) {
            $params['dimensions'] = array_map( 'sanitize_text_field', $this->parse_json_param( $arguments['dimensions'], 'dimensions' ) );
        }
        if ( ! empty( $arguments['attributes'] ) ) {
            $params['attributes'] = $this->parse_json_param( $arguments['attributes'], 'attributes' );
            $this->refuse_unknown_attribute_ids( $params['attributes'], 'attributes', true, 'Nothing was saved.' );
        }
        if ( ! empty( $arguments['upsell_ids'] ) ) {
            $params['upsell_ids'] = $this->product_ids_param( $this->parse_json_param( $arguments['upsell_ids'], 'upsell_ids' ), 'upsell_ids' );
        }
        if ( ! empty( $arguments['cross_sell_ids'] ) ) {
            $params['cross_sell_ids'] = $this->product_ids_param( $this->parse_json_param( $arguments['cross_sell_ids'], 'cross_sell_ids' ), 'cross_sell_ids' );
        }
        if ( isset( $arguments['meta_data'] ) ) {
            $params['meta_data'] = $this->checked_meta_data( $arguments['meta_data'], 0, 'product' );
        }

        $this->maybe_force_draft( $params );

        list( $data, $unstored_alt ) = $this->with_image_alt_watched(
            $params,
            function () use ( $params ) {
                return Strict_Ceiling::with_capabilities(
                    function () use ( $params ) {
                        return $this->rest_request( 'POST', '/wc/v3/products', $params );
                    }
                );
            }
        );

        $reply = array(
            'id'        => $data['id'],
            'name'      => $data['name'],
            'status'    => $data['status'],
            'permalink' => $data['permalink'],
        );
        if ( isset( $params['images'] ) ) {
            $reply['images'] = $this->images_reply( $data['images'] ?? array() );
        }
        $reply = self::with_saved_gtin( $reply, $params, $data );
        $reply = $this->with_saved_meta( $reply, $params, $data, '/wc/v3/products/' . $data['id'] );
        return $this->with_unstored_alt( $reply, $unstored_alt );
    }
}
