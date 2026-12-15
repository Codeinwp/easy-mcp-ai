<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Smart_Slider\\List_Sliders' => array(
        'name' => 'wp_smartslider_list_sliders',
        'category' => 'smart-slider-3',
        'annotations' => array(
            'title' => 'Smart Slider: List Sliders',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Smart_Slider\\Get_Slider' => array(
        'name' => 'wp_smartslider_get_slider',
        'category' => 'smart-slider-3',
        'annotations' => array(
            'title' => 'Smart Slider: Get Slider',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Smart_Slider\\Get_Slide' => array(
        'name' => 'wp_smartslider_get_slide',
        'category' => 'smart-slider-3',
        'annotations' => array(
            'title' => 'Smart Slider: Get Slide',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Smart_Slider\\Update_Slide' => array(
        'name' => 'wp_smartslider_update_slide',
        'category' => 'smart-slider-3',
        'annotations' => array(
            'title' => 'Smart Slider: Update Slide',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Smart_Slider\\Reorder_Slides' => array(
        'name' => 'wp_smartslider_reorder_slides',
        'category' => 'smart-slider-3',
        'annotations' => array(
            'title' => 'Smart Slider: Reorder Slides',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Smart_Slider\\Duplicate_Slide' => array(
        'name' => 'wp_smartslider_duplicate_slide',
        'category' => 'smart-slider-3',
        'annotations' => array(
            'title' => 'Smart Slider: Duplicate Slide',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Smart_Slider\\Delete_Slide' => array(
        'name' => 'wp_smartslider_delete_slide',
        'category' => 'smart-slider-3',
        'annotations' => array(
            'title' => 'Smart Slider: Delete Slide',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
);
