<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Mail\\Send_Email' => array(
        'name' => 'wp_send_email',
        'category' => 'mail',
        'annotations' => array(
            'title' => 'Send Email',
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
