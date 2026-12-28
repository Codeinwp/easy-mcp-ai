<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Eps_301_Redirects\\List_Redirects' => array(
        'name' => 'wp_301_list_redirects',
        'category' => 'eps-301-redirects',
        'annotations' => array(
            'title' => '301 Redirects: List Redirects',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Eps_301_Redirects\\Create_Redirect' => array(
        'name' => 'wp_301_create_redirect',
        'category' => 'eps-301-redirects',
        'annotations' => array(
            'title' => '301 Redirects: Create Redirect',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Eps_301_Redirects\\Update_Redirect' => array(
        'name' => 'wp_301_update_redirect',
        'category' => 'eps-301-redirects',
        'annotations' => array(
            'title' => '301 Redirects: Update Redirect',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Eps_301_Redirects\\Delete_Redirects' => array(
        'name' => 'wp_301_delete_redirects',
        'category' => 'eps-301-redirects',
        'annotations' => array(
            'title' => '301 Redirects: Delete Redirects',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Eps_301_Redirects\\List_404s' => array(
        'name' => 'wp_301_list_404s',
        'category' => 'eps-301-redirects',
        'annotations' => array(
            'title' => '301 Redirects: List 404s',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
);
