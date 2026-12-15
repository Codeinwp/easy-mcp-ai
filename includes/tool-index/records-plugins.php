<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Plugins\\List_Plugins' => array(
        'name' => 'wp_list_plugins',
        'category' => 'plugins',
        'annotations' => array(
            'title' => 'List Plugins',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'activate_plugins',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Plugins\\Activate_Plugin' => array(
        'name' => 'wp_activate_plugin',
        'category' => 'plugins',
        'annotations' => array(
            'title' => 'Activate Plugin',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'activate_plugins',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Plugins\\Deactivate_Plugin' => array(
        'name' => 'wp_deactivate_plugin',
        'category' => 'plugins',
        'annotations' => array(
            'title' => 'Deactivate Plugin',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'activate_plugins',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Plugins\\List_Plugin_Updates' => array(
        'name' => 'wp_list_plugin_updates',
        'category' => 'plugins',
        'annotations' => array(
            'title' => 'List Plugin Updates',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'update_plugins',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Plugins\\Update_Plugin' => array(
        'name' => 'wp_update_plugin',
        'category' => 'plugins',
        'annotations' => array(
            'title' => 'Update Plugin',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'update_plugins',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Plugins\\Install_Plugin' => array(
        'name' => 'wp_install_plugin',
        'category' => 'plugins',
        'annotations' => array(
            'title' => 'Install Plugin',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => true,
        ),
        'default_off' => true,
        'capability' => 'install_plugins',
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\Plugins\\Delete_Plugin' => array(
        'name' => 'wp_delete_plugin',
        'category' => 'plugins',
        'annotations' => array(
            'title' => 'Delete Plugin',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => true,
        'capability' => 'delete_plugins',
        'requires' => array(),
        'static' => true,
    ),
    'Easy_MCP_AI\\Tools\\Plugins\\Uninstall_Plugin' => array(
        'name' => 'wp_uninstall_plugin',
        'category' => 'plugins',
        'annotations' => array(
            'title' => 'Uninstall Plugin',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => true,
        'capability' => 'delete_plugins',
        'requires' => array(),
        'static' => true,
    ),
);
