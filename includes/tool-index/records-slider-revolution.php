<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Slider_Revolution\\List_Sliders' => array(
        'name' => 'wp_revslider_list_sliders',
        'category' => 'slider-revolution',
        'annotations' => array(
            'title' => 'Slider Revolution: List Sliders',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Slider_Revolution\\Get_Slider' => array(
        'name' => 'wp_revslider_get_slider',
        'category' => 'slider-revolution',
        'annotations' => array(
            'title' => 'Slider Revolution: Get Slider',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Slider_Revolution\\Get_Slide' => array(
        'name' => 'wp_revslider_get_slide',
        'category' => 'slider-revolution',
        'annotations' => array(
            'title' => 'Slider Revolution: Get Slide',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Slider_Revolution\\Update_Layers' => array(
        'name' => 'wp_revslider_update_layers',
        'category' => 'slider-revolution',
        'annotations' => array(
            'title' => 'Slider Revolution: Update Layers',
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
