<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\TranslatePress\\List_Strings' => array(
        'name' => 'wp_translatepress_list_strings',
        'category' => 'translatepress',
        'annotations' => array(
            'title' => 'TranslatePress: List Strings',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\TranslatePress\\Update_Translations' => array(
        'name' => 'wp_translatepress_update_translations',
        'category' => 'translatepress',
        'annotations' => array(
            'title' => 'TranslatePress: Update Translations',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
);
