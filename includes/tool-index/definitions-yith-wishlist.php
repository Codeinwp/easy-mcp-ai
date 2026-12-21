<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Yith_Wishlist\\List_Products' => array(
        'description' => 'Lists the products shoppers save to their wishlists in YITH WooCommerce Wishlist, most wishlisted first, or one product\'s counts with `product_id`. Returns { products: [{ product_id, name, parent_id, entries, shoppers }], page, per_page, has_more }. `entries` is every saved entry, including guest lists that expired and are not cleaned up yet; `shoppers` is how many customers and guest sessions have it saved now, the number the shop shows (a guest on two devices counts twice). Counts are for all time: the plugin cannot count by date. A variation is counted under its own ID, with `parent_id` its product; other products have `parent_id` 0. Only published products are listed. Names no customer. Requires WooCommerce and YITH WooCommerce Wishlist, and the capability to manage WooCommerce.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'product_id' => array(
                    'type' => 'integer',
                    'description' => 'Only this product or variation.',
                    'minimum' => 1,
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Only products whose title contains this text.',
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page, from 1. Default 1.',
                    'minimum' => 1,
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Products per page, 1 to 50. Default 20.',
                    'minimum' => 1,
                    'maximum' => 50,
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Yith_Wishlist\\Get_Settings' => array(
        'description' => 'Reads YITH WooCommerce Wishlist\'s settings, every one its panel lists (YITH › Wishlist), by tab: where the Add to wishlist button shows on product and shop pages, its style, icons and colours, every label, the wishlist page and its columns, and sharing. Returns { tabs: [{ tab, label, settings: [{ key, label, type, writable, value, stored, default, options, colors, min, max, depends_on }] }], notices }. `type` is checkbox, choice, number, color, colors (a group of named colours), image (a URL), page (a page ID), text, textarea, css, or other, which cannot be changed here. While `stored` is false nothing is saved yet: `value` is the panel\'s default, which the plugin saves when an administrator next opens wp-admin, and the shop may behave otherwise until then. `depends_on` names the setting and value a setting has an effect beside. A network\'s icon and colours are listed only while sharing and that network are on. Requires WooCommerce and YITH WooCommerce Wishlist, and the capability to manage options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
);
