<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Lifterlms\\Duplicate_Quiz' => array(
        'name' => 'wp_lifterlms_duplicate_quiz',
        'category' => 'lifterlms',
        'annotations' => array(
            'title' => 'LifterLMS: Duplicate Quiz',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
);
