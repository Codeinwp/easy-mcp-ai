<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Estatik\\List_Fields' => array(
        'name' => 'wp_estatik_list_fields',
        'category' => 'estatik',
        'annotations' => array(
            'title' => 'Estatik: List Fields',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_es_properties',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Estatik\\Get_Property' => array(
        'name' => 'wp_estatik_get_property',
        'category' => 'estatik',
        'annotations' => array(
            'title' => 'Estatik: Get Property',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_es_properties',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Estatik\\Update_Property' => array(
        'name' => 'wp_estatik_update_property',
        'category' => 'estatik',
        'annotations' => array(
            'title' => 'Estatik: Update Property',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_es_properties',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Estatik\\List_Properties' => array(
        'name' => 'wp_estatik_list_properties',
        'category' => 'estatik',
        'annotations' => array(
            'title' => 'Estatik: List Properties',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_es_properties',
        'requires' => array(),
        'static' => false,
    ),
);
