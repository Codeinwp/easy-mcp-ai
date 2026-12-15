<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Pages\\List_Pages' => array(
        'name' => 'wp_list_pages',
        'category' => 'pages',
        'annotations' => array(
            'title' => 'List Pages',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
        'unless' => array(
            'translations',
        ),
    ),
    'Easy_MCP_AI\\Tools\\Pages\\Get_Page' => array(
        'name' => 'wp_get_page',
        'category' => 'pages',
        'annotations' => array(
            'title' => 'Get Page',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_pages',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Pages\\Create_Page' => array(
        'name' => 'wp_create_page',
        'category' => 'pages',
        'annotations' => array(
            'title' => 'Create Page',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_pages',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Pages\\Update_Page' => array(
        'name' => 'wp_update_page',
        'category' => 'pages',
        'annotations' => array(
            'title' => 'Update Page',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_pages',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Pages\\Delete_Page' => array(
        'name' => 'wp_delete_page',
        'category' => 'pages',
        'annotations' => array(
            'title' => 'Delete Page',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'delete_pages',
        'requires' => array(),
        'static' => true,
    ),
);
