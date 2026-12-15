<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Feedback\\Send_Feedback' => array(
        'name' => 'wp_send_feedback',
        'category' => 'feedback',
        'annotations' => array(
            'title' => 'Send Feedback to the Plugin Authors',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => true,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => false,
    ),
);
