<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Yith_Wishlist\\List_Products' => array(
        'name' => 'wp_yith_wishlist_list_products',
        'category' => 'yithwishlist',
        'annotations' => array(
            'title' => 'YITH Wishlist: List Products',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_woocommerce',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Yith_Wishlist\\Get_Customer_Wishlists' => array(
        'name' => 'wp_yith_wishlist_get_customer_wishlists',
        'category' => 'yithwishlist',
        'annotations' => array(
            'title' => 'YITH Wishlist: Get Customer Wishlists',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_woocommerce',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Yith_Wishlist\\Get_Settings' => array(
        'name' => 'wp_yith_wishlist_get_settings',
        'category' => 'yithwishlist',
        'annotations' => array(
            'title' => 'YITH Wishlist: Get Settings',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Yith_Wishlist\\Update_Settings' => array(
        'name' => 'wp_yith_wishlist_update_settings',
        'category' => 'yithwishlist',
        'annotations' => array(
            'title' => 'YITH Wishlist: Update Settings',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
);
