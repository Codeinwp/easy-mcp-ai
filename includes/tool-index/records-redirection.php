<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Redirection\\List_Redirects' => array(
        'name' => 'wp_redirection_list_redirects',
        'category' => 'redirection',
        'annotations' => array(
            'title' => 'Redirection: List Redirects',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Redirection\\Get_Redirect' => array(
        'name' => 'wp_redirection_get_redirect',
        'category' => 'redirection',
        'annotations' => array(
            'title' => 'Redirection: Get Redirect',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Redirection\\Create_Redirect' => array(
        'name' => 'wp_redirection_create_redirect',
        'category' => 'redirection',
        'annotations' => array(
            'title' => 'Redirection: Create Redirect',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Redirection\\Update_Redirect' => array(
        'name' => 'wp_redirection_update_redirect',
        'category' => 'redirection',
        'annotations' => array(
            'title' => 'Redirection: Update Redirect',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Redirection\\Delete_Redirects' => array(
        'name' => 'wp_redirection_delete_redirects',
        'category' => 'redirection',
        'annotations' => array(
            'title' => 'Redirection: Delete Redirects',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Redirection\\List_Groups' => array(
        'name' => 'wp_redirection_list_groups',
        'category' => 'redirection',
        'annotations' => array(
            'title' => 'Redirection: List Groups',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Redirection\\List_404s' => array(
        'name' => 'wp_redirection_list_404s',
        'category' => 'redirection',
        'annotations' => array(
            'title' => 'Redirection: List 404s',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
);
