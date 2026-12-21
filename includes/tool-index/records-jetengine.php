<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\JetEngine\\Get_Profile_Builder' => array(
        'name' => 'wp_jetengine_get_profile_builder',
        'category' => 'jetengine',
        'annotations' => array(
            'title' => 'JetEngine: Get Profile Builder',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\JetEngine\\Update_Profile_Builder' => array(
        'name' => 'wp_jetengine_update_profile_builder',
        'category' => 'jetengine',
        'annotations' => array(
            'title' => 'JetEngine: Update Profile Builder',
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
    'Easy_MCP_AI\\Tools\\JetEngine\\Create_Profile_Subpage' => array(
        'name' => 'wp_jetengine_create_profile_subpage',
        'category' => 'jetengine',
        'annotations' => array(
            'title' => 'JetEngine: Create Profile Subpage',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\JetEngine\\Update_Profile_Subpage' => array(
        'name' => 'wp_jetengine_update_profile_subpage',
        'category' => 'jetengine',
        'annotations' => array(
            'title' => 'JetEngine: Update Profile Subpage',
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
    'Easy_MCP_AI\\Tools\\JetEngine\\Delete_Profile_Subpage' => array(
        'name' => 'wp_jetengine_delete_profile_subpage',
        'category' => 'jetengine',
        'annotations' => array(
            'title' => 'JetEngine: Delete Profile Subpage',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => false,
    ),
);
