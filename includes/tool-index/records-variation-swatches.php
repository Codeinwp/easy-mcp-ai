<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Variation_Swatches\\Get_Attribute' => array(
        'name' => 'wp_swatches_get_attribute',
        'category' => 'swatches',
        'annotations' => array(
            'title' => 'Variation Swatches: Get Attribute',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_product_terms',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Variation_Swatches\\Update_Attribute' => array(
        'name' => 'wp_swatches_update_attribute',
        'category' => 'swatches',
        'annotations' => array(
            'title' => 'Variation Swatches: Update Attribute',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_product_terms',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Variation_Swatches\\Update_Terms' => array(
        'name' => 'wp_swatches_update_terms',
        'category' => 'swatches',
        'annotations' => array(
            'title' => 'Variation Swatches: Update Terms',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'edit_product_terms',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Variation_Swatches\\Get_Settings' => array(
        'name' => 'wp_swatches_get_settings',
        'category' => 'swatches',
        'annotations' => array(
            'title' => 'Variation Swatches: Get Settings',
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
    'Easy_MCP_AI\\Tools\\Variation_Swatches\\Update_Settings' => array(
        'name' => 'wp_swatches_update_settings',
        'category' => 'swatches',
        'annotations' => array(
            'title' => 'Variation Swatches: Update Settings',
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
