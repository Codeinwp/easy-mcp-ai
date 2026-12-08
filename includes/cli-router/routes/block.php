<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'block binding get' => array( 'route' => 'unimplemented', 'instead' => null ),
    'block binding list' => array( 'route' => 'unimplemented', 'instead' => null ),
    'block pattern get' => array( 'route' => 'unimplemented', 'instead' => 'wp_list_patterns' ),
    'block pattern list' => array( 'route' => 'unimplemented', 'instead' => 'wp_list_patterns' ),
    'block pattern-category get' => array( 'route' => 'unimplemented', 'instead' => null ),
    'block pattern-category list' => array( 'route' => 'unimplemented', 'instead' => null ),
    'block style get' => array( 'route' => 'unimplemented', 'instead' => null ),
    'block style list' => array( 'route' => 'unimplemented', 'instead' => null ),
    'block synced-pattern create' => array( 'route' => 'unimplemented', 'instead' => 'wp_create_block' ),
    'block synced-pattern delete' => array( 'route' => 'unimplemented', 'instead' => 'wp_delete_block' ),
    'block synced-pattern get' => array( 'route' => 'unimplemented', 'instead' => 'wp_get_block' ),
    'block synced-pattern list' => array( 'route' => 'unimplemented', 'instead' => 'wp_list_blocks' ),
    'block synced-pattern update' => array( 'route' => 'unimplemented', 'instead' => 'wp_update_block' ),
    'block template export' => array( 'route' => 'unimplemented', 'instead' => 'wp_get_template' ),
    'block template get' => array( 'route' => 'unimplemented', 'instead' => 'wp_get_template' ),
    'block template list' => array( 'route' => 'unimplemented', 'instead' => 'wp_list_templates' ),
    'block type exists' => array( 'route' => 'unimplemented', 'instead' => 'wp_list_block_types' ),
    'block type get' => array( 'route' => 'unimplemented', 'instead' => 'wp_list_block_types' ),
    'block type list' => array( 'route' => 'unimplemented', 'instead' => 'wp_list_block_types' ),
);
