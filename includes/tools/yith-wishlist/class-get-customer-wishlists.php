<?php
namespace Easy_MCP_AI\Tools\Yith_Wishlist;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Customer_Wishlists extends Base_Tool {

    use Yith_Wishlist_Tool;

    const PER_PAGE = 50;

    const MAX_PER_PAGE = 100;

    const PRIVACY = array( 'public', 'shared', 'private' );

    public function get_name() {
        return 'wp_yith_wishlist_get_customer_wishlists';
    }

    public function get_description() {
        return 'Reads one customer\'s wishlists in YITH WooCommerce Wishlist, for support. Required: `customer_id`, the WordPress user ID' . ( Post_Type_Tool_Hint::may_describe( 'wp_wc_list_customers' ) ? ' (wp_wc_list_customers finds it)' : '' ) . '. Returns { customer_id, wishlists: [{ id, name, privacy, is_default, date_added, url, total_items, has_more, items: [{ product_id, name, parent_id, quantity, date_added, price, stock_status, url }] }], page, per_page }; an empty `wishlists` means the customer has none. `price` and `stock_status` are the product\'s now. Items whose product is unpublished, or hidden from the catalogue, are left out, as on the customer\'s own wishlist page; the plugin refreshes its list of hidden products every 30 days. `url` is null for a shared or private list, because the link alone opens it, and while the shop has no published wishlist page. `page` and `per_page` page each list\'s items. Guests\' lists belong to no customer and are never returned. Requires WooCommerce and YITH WooCommerce Wishlist, and the capabilities to manage WooCommerce and to read orders.';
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
                'customer_id' => array(
                    'type'        => 'integer',
                    'description' => 'The customer\'s WordPress user ID.',
                    'minimum'     => 1,
                ),
                'page'        => array(
                    'type'        => 'integer',
                    'description' => 'Page of each list\'s items, from 1. Default 1.',
                    'minimum'     => 1,
                ),
                'per_page'    => array(
                    'type'        => 'integer',
                    'description' => 'Items per page, 1 to 100. Default 50.',
                    'minimum'     => 1,
                    'maximum'     => self::MAX_PER_PAGE,
                ),
            ),
            'required'   => array( 'customer_id' ),
        );
    }

    public function execute( array $arguments ) {
        self::require_wishlist();
        $this->validate_required( $arguments, array( 'customer_id' ) );
        $customer_id = $this->parse_required_id( $arguments['customer_id'], 'customer_id' );
        $paging      = $this->paging( $arguments, self::PER_PAGE, self::MAX_PER_PAGE );
        if ( ! function_exists( 'wc_rest_check_post_permissions' ) || ! \wc_rest_check_post_permissions( 'shop_order', 'read' ) ) {
            throw new \RuntimeException( 'Reading a customer\'s wishlists needs the permission to read orders, which your account does not have.' );
        }
        if ( ! \get_userdata( $customer_id ) ) {
            throw new \InvalidArgumentException( sprintf( 'No customer has ID %d.', $customer_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $wishlists = array();
        foreach ( Yith_Wishlist::lists_of( $customer_id ) as $list ) {
            $wishlists[] = self::wishlist( $list, $paging['page'], $paging['per_page'] );
        }
        return array(
            'customer_id' => $customer_id,
            'wishlists'   => $wishlists,
            'page'        => $paging['page'],
            'per_page'    => $paging['per_page'],
        );
    }

    private static function wishlist( $list, int $page, int $per_page ): array {
        $items   = Yith_Wishlist::items_of( $list );
        $offset  = ( $page - 1 ) * $per_page;
        $privacy = self::PRIVACY[ (int) $list->get_privacy( 'edit' ) ] ?? 'private';
        return array(
            'id'          => (int) $list->get_id(),
            'name'        => (string) $list->get_formatted_name(),
            'privacy'     => $privacy,
            'is_default'  => (bool) $list->is_default(),
            'date_added'  => (string) $list->get_date_added(),
            'url'         => 'public' === $privacy && Yith_Wishlist::has_wishlist_page() ? (string) $list->get_url() : null,
            'total_items' => count( $items ),
            'has_more'    => count( $items ) > $offset + $per_page,
            'items'       => array_map( array( __CLASS__, 'item' ), array_slice( $items, $offset, $per_page ) ),
        );
    }

    private static function item( $item ): array {
        $product_id = (int) $item->get_original_product_id();
        $product    = \wc_get_product( $product_id );
        $exists     = is_object( $product );
        return array(
            'product_id'   => $product_id,
            'name'         => $exists ? \wp_strip_all_tags( (string) $product->get_name() ) : '',
            'parent_id'    => $exists ? (int) $product->get_parent_id() : 0,
            'quantity'     => (int) $item->get_quantity(),
            'date_added'   => (string) $item->get_date_added(),
            'price'        => $exists ? (string) $product->get_price() : '',
            'stock_status' => $exists ? (string) $product->get_stock_status() : '',
            'url'          => $exists ? (string) $product->get_permalink() : '',
        );
    }
}
