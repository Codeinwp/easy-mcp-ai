<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Translations\\List_Languages' => array(
        'name' => 'wp_list_languages',
        'category' => 'translations',
        'annotations' => array(
            'title' => 'List Languages',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
        'unless' => array(
            'translations',
        ),
    ),
    'Easy_MCP_AI\\Tools\\Translations\\Get_Translations' => array(
        'name' => 'wp_get_translations',
        'category' => 'translations',
        'annotations' => array(
            'title' => 'Get Translations',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
        'unless' => array(
            'translations',
        ),
    ),
    'Easy_MCP_AI\\Tools\\Translations\\Link_Translations' => array(
        'name' => 'wp_link_translations',
        'category' => 'translations',
        'annotations' => array(
            'title' => 'Link Translations',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_posts',
        'requires' => array(),
        'static' => true,
        'unless' => array(
            'translations',
        ),
    ),
);
