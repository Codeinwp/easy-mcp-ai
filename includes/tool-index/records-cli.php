<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Cli\\Cli_Run' => array(
        'name' => 'wp_cli_run',
        'category' => 'cli',
        'annotations' => array(
            'title' => 'WP-CLI Command',
            'readOnlyHint' => false,
            'destructiveHint' => true,
            'idempotentHint' => false,
            'openWorldHint' => true,
        ),
        'default_off' => true,
        'capability' => 'manage_options',
        'requires' => array(),
        'static' => true,
    ),
);
