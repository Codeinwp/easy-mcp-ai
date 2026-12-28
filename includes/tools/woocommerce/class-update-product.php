<?php
namespace Easy_MCP_AI\Tools\WooCommerce;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Product extends Base_Tool {

    use Product_Gtin;
    use Product_Images;
    use Product_Meta;
    use Product_Terms;

    public function get_name() {
        return 'wp_wc_update_product';
    }

    public function get_description() {
        return 'Updates an existing WooCommerce product (PATCH semantics). Required: `id`. Optional: `name`, `status` (draft/publish/pending/private), `regular_price` (string, e.g. "29.99"), `sale_price` (string — set to "" to remove a sale), `description`, `short_description`, `sku`, `global_unique_id` (GTIN, UPC, EAN or ISBN, as text; "" removes it), `manage_stock` (boolean), `stock_quantity` (integer), `stock_status` (instock/outofstock/onbackorder), `categories` (array of { id }), `tags` (array of { id }), `images` (see below), `featured` (boolean), `catalog_visibility` (visible/catalog/search/hidden), `tax_status` (taxable/shipping/none), `tax_class`, `date_on_sale_from`, `date_on_sale_to`, `backorders` (no/notify/yes), `sold_individually` (boolean), `virtual`, `downloadable` (booleans), `weight`, `dimensions` (object with length/width/height), `attributes`, `upsell_ids`, `cross_sell_ids` (arrays of product IDs), `author` (user ID the product belongs to: WordPress emails that user new reviews while comment notifications are on, and marketplace plugins read it as the vendor; another user needs edit_others_products), `meta_data` (custom fields: { key, value }; null deletes). `categories`, `tags`, `attributes`, `upsell_ids` and `cross_sell_ids` replace the stored list; `[]` empties it (categories fall back to the store default category). Images: the first is the featured image, the rest the gallery in order; the list replaces both and `[]` removes all. Prefer { id } (media library) over { src }, which is downloaded again as a new media item. To change the gallery, send the whole list read from wp_wc_get_product (if the product has no featured image, that list is the gallery alone and its first image becomes featured). Returns `id`, `name`, `status`, `permalink`, plus `images`, `global_unique_id` and `meta_data` as saved, each when sent, and `author` and `author_changed` (false when the product already had that author) when `author` is sent. To unpublish/hide without deleting set status="draft". Requires WooCommerce active.';
    }

    public function get_category() {
        return 'woocommerce';
    }

    public function get_required_capability() {
        return 'edit_products';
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
                'id'                => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the product to update.',
                ),
                'name'              => array(
                    'type'        => 'string',
                    'description' => 'Product name.',
                ),
                'regular_price'     => array(
                    'type'        => 'string',
                    'description' => 'Product regular price.',
                ),
                'sale_price'        => array(
                    'type'        => 'string',
                    'description' => 'Product sale price.',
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
                'images'            => array(
                    'type'        => 'array',
                    'description' => 'First = featured image, rest = gallery, in order. Replaces both; [] removes all.',
                    'items'       => $this->image_item_schema(),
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
                    'description' => 'Whether to limit purchases to one per order.',
                ),
                'virtual'            => array(
                    'type'        => 'boolean',
                    'description' => 'Whether the product is virtual (no shipping required).',
                ),
                'downloadable'       => array(
                    'type'        => 'boolean',
                    'description' => 'Whether the product is downloadable.',
                ),
                'weight'             => array(
                    'type'        => 'string',
                    'description' => 'Product weight.',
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
                    'description' => 'Array of product attribute objects.',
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
                'author'             => array(
                    'type'        => 'integer',
                    'description' => 'ID of the user to reassign the product to (its post author). WooCommerce\'s own API has no such field, so WordPress saves the whole product for it. Assigning it to another user needs the edit_others_products capability.',
                ),
                'meta_data'          => self::meta_data_schema( true ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function precheck( array $arguments ): void {
        if ( class_exists( 'WooCommerce' ) && isset( $arguments['attributes'] ) ) {
            $this->refuse_unknown_attribute_ids( $this->parse_json_param( $arguments['attributes'], 'attributes' ), 'attributes', true, 'Nothing was saved.' );
        }
        if ( class_exists( 'WooCommerce' ) && isset( $arguments['id'], $arguments['author'] ) ) {
            try {
                $id     = $this->parse_required_id( $arguments['id'], 'id' );
                $author = $this->parse_required_id( $arguments['author'], 'author' );
            } catch ( \InvalidArgumentException $e ) {
                return;
            }
            Product_Author::check( $id, $author );
        }
        $this->precheck_gtin( $arguments, 'id' );
        $this->precheck_meta_data( $arguments, 'id', 'product' );
    }

    public function execute( array $arguments ) {
        if ( ! class_exists( 'WooCommerce' ) ) {
            throw new \RuntimeException( 'WooCommerce is not active.' );
        }

        $this->validate_required( $arguments, array( 'id' ) );
        $id     = $this->parse_required_id( $arguments['id'], 'id' );
        $params = array();

        if ( isset( $arguments['name'] ) ) {
            $params['name'] = sanitize_text_field( $arguments['name'] );
        }
        if ( isset( $arguments['regular_price'] ) ) {
            $params['regular_price'] = sanitize_text_field( $arguments['regular_price'] );
        }
        if ( isset( $arguments['sale_price'] ) ) {
            $params['sale_price'] = sanitize_text_field( $arguments['sale_price'] );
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
            $params['global_unique_id'] = $this->checked_gtin( $arguments['global_unique_id'], $id, '/wc/v3/products' );
        }
        if ( isset( $arguments['stock_quantity'] ) ) {
            $params['stock_quantity'] = self::whole_number_arg( $arguments['stock_quantity'], 'stock_quantity', 'a whole number (negative for backorders)' );
        }
        if ( isset( $arguments['manage_stock'] ) ) {
            $params['manage_stock'] = (bool) $arguments['manage_stock'];
        }
        if ( isset( $arguments['stock_status'] ) ) {
            $params['stock_status'] = sanitize_text_field( $arguments['stock_status'] );
        }
        if ( isset( $arguments['status'] ) ) {
            $params['status'] = sanitize_text_field( $arguments['status'] );
        }
        if ( isset( $arguments['categories'] ) ) {
            $params['categories'] = $this->product_terms_param( $arguments['categories'], 'categories', 'product_cat', 'product category' );
        }
        if ( isset( $arguments['tags'] ) ) {
            $params['tags'] = $this->product_terms_param( $arguments['tags'], 'tags', 'product_tag', 'product tag' );
        }
        if ( isset( $arguments['images'] ) ) {
            $params['images'] = $this->product_images_param( $arguments['images'] );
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
        if ( isset( $arguments['virtual'] ) ) {
            $params['virtual'] = (bool) $arguments['virtual'];
        }
        if ( isset( $arguments['downloadable'] ) ) {
            $params['downloadable'] = (bool) $arguments['downloadable'];
        }
        if ( isset( $arguments['weight'] ) ) {
            $params['weight'] = sanitize_text_field( $arguments['weight'] );
        }
        if ( ! empty( $arguments['dimensions'] ) ) {
            $params['dimensions'] = array_map( 'sanitize_text_field', $this->parse_json_param( $arguments['dimensions'], 'dimensions' ) );
        }
        if ( isset( $arguments['attributes'] ) ) {
            $params['attributes'] = $this->parse_json_param( $arguments['attributes'], 'attributes' );
            $this->refuse_unknown_attribute_ids( $params['attributes'], 'attributes', true, 'Nothing was saved.' );
        }
        if ( isset( $arguments['upsell_ids'] ) ) {
            $params['upsell_ids'] = $this->product_ids_param( $this->parse_json_param( $arguments['upsell_ids'], 'upsell_ids' ), 'upsell_ids' );
        }
        if ( isset( $arguments['cross_sell_ids'] ) ) {
            $params['cross_sell_ids'] = $this->product_ids_param( $this->parse_json_param( $arguments['cross_sell_ids'], 'cross_sell_ids' ), 'cross_sell_ids' );
        }
        if ( isset( $arguments['meta_data'] ) ) {
            $params['meta_data'] = $this->checked_meta_data( $arguments['meta_data'], $id, 'product' );
        }

        $author = isset( $arguments['author'] ) ? $this->parse_required_id( $arguments['author'], 'author' ) : null;
        if ( null !== $author ) {
            Product_Author::check( $id, $author );
        }

        $this->refuse_builder_owned_write( $id, array_key_exists( 'description', $params ) );
        if ( isset( $params['description'] ) ) {
            self::refuse_layout_copy_edit( $id, (string) $params['description'] );
        }

        if ( null !== $author && array() === $params ) {
            list( $data, $unstored_alt ) = array( $this->rest_request( 'GET', '/wc/v3/products/' . $id ), array() );
        } else {
            list( $data, $unstored_alt ) = $this->with_image_alt_watched(
                $params,
                function () use ( $id, $params ) {
                    return $this->rest_request( 'PUT', '/wc/v3/products/' . $id, $params );
                }
            );
        }
        $author_changed = null !== $author && Product_Author::write( $id, $author );
        $post = $author_changed ? get_post( $id ) : null;
        if ( is_object( $post ) ) {
            $data['status']    = (string) $post->post_status;
            $data['permalink'] = (string) get_permalink( $id );
        }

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
        $reply = $this->with_saved_meta( $reply, $params, $data, '/wc/v3/products/' . $id );
        if ( null !== $author ) {
            $reply['author']         = $author;
            $reply['author_changed'] = $author_changed;
        }
        return $this->with_unstored_alt( $reply, $unstored_alt );
    }
}
