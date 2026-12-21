<?php
namespace Easy_MCP_AI\Tools\Yith_Wishlist;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Products extends Base_Tool {

    use Yith_Wishlist_Tool;

    const PER_PAGE = 20;

    const MAX_PER_PAGE = 50;

    public function get_name() {
        return 'wp_yith_wishlist_list_products';
    }

    public function get_description() {
        return 'Lists the products shoppers save to their wishlists in YITH WooCommerce Wishlist, most wishlisted first, or one product\'s counts with `product_id`. Returns { products: [{ product_id, name, parent_id, entries, shoppers }], page, per_page, has_more }. `entries` is every saved entry, including guest lists that expired and are not cleaned up yet; `shoppers` is how many customers and guest sessions have it saved now, the number the shop shows (a guest on two devices counts twice). Counts are for all time: the plugin cannot count by date. A variation is counted under its own ID, with `parent_id` its product; other products have `parent_id` 0. Only published products are listed. Names no customer. Requires WooCommerce and YITH WooCommerce Wishlist, and the capability to manage WooCommerce.';
    }

    public function get_required_capability() {
        return 'manage_woocommerce';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'product_id' => array(
                    'type'        => 'integer',
                    'description' => 'Only this product or variation.',
                    'minimum'     => 1,
                ),
                'search'     => array(
                    'type'        => 'string',
                    'description' => 'Only products whose title contains this text.',
                ),
                'page'       => array(
                    'type'        => 'integer',
                    'description' => 'Page, from 1. Default 1.',
                    'minimum'     => 1,
                ),
                'per_page'   => array(
                    'type'        => 'integer',
                    'description' => 'Products per page, 1 to 50. Default 20.',
                    'minimum'     => 1,
                    'maximum'     => self::MAX_PER_PAGE,
                ),
            ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        self::require_wishlist();
        $paging     = $this->paging( $arguments, self::PER_PAGE, self::MAX_PER_PAGE );
        $product_id = isset( $arguments['product_id'] ) ? $this->parse_required_id( $arguments['product_id'], 'product_id' ) : 0;
        $search     = isset( $arguments['search'] ) ? trim( (string) $arguments['search'] ) : '';
        if ( '0' === $search ) {
            throw new \InvalidArgumentException( 'search cannot be 0: YITH WooCommerce Wishlist reads it as no search. Search for more of the title.' );
        }
        if ( 0 !== $product_id ) {
            self::refuse_uncounted_product( $product_id );
        }

        $rows     = Yith_Wishlist::popular( $product_id, $search, $paging['per_page'] + 1, ( $paging['page'] - 1 ) * $paging['per_page'] );
        $has_more = count( $rows ) > $paging['per_page'];
        $products = array();
        foreach ( array_slice( $rows, 0, $paging['per_page'] ) as $row ) {
            $products[] = self::row( $row['product_id'], $row['name'], $row['entries'] );
        }
        if ( 0 !== $product_id && array() === $rows && '' === $search && 1 === $paging['page'] ) {
            $products[] = self::row( $product_id, (string) \get_post_field( 'post_title', $product_id, 'raw' ), 0 );
        }
        return array(
            'products' => $products,
            'page'     => $paging['page'],
            'per_page' => $paging['per_page'],
            'has_more' => $has_more,
        );
    }

    private static function refuse_uncounted_product( int $product_id ): void {
        if ( ! in_array( \get_post_type( $product_id ), array( 'product', 'product_variation' ), true ) ) {
            throw new \InvalidArgumentException( sprintf( 'No product or variation has ID %d.', $product_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 'publish' !== \get_post_field( 'post_status', $product_id, 'raw' ) ) {
            throw new \InvalidArgumentException( sprintf( 'Product %d is not published, and YITH WooCommerce Wishlist counts only published products.', $product_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function row( int $product_id, string $name, int $entries ): array {
        return array(
            'product_id' => $product_id,
            'name'       => $name,
            'parent_id'  => 'product_variation' === \get_post_type( $product_id ) ? (int) \wp_get_post_parent_id( $product_id ) : 0,
            'entries'    => $entries,
            'shoppers'   => 0 === $entries ? 0 : Yith_Wishlist::shoppers( $product_id ),
        );
    }
}
