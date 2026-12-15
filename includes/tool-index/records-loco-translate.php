<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Loco_Translate\\List_Files' => array(
        'name' => 'wp_loco_list_files',
        'category' => 'loco-translate',
        'annotations' => array(
            'title' => 'Loco Translate: List Files',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'loco_admin',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Loco_Translate\\Get_Translations' => array(
        'name' => 'wp_loco_get_translations',
        'category' => 'loco-translate',
        'annotations' => array(
            'title' => 'Loco Translate: Get Translations',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'loco_admin',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Loco_Translate\\Update_Translations' => array(
        'name' => 'wp_loco_update_translations',
        'category' => 'loco-translate',
        'annotations' => array(
            'title' => 'Loco Translate: Update Translations',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'loco_admin',
        'requires' => array(),
        'static' => true,
    ),
);
