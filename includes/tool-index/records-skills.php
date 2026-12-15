<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Skills\\Get_Skill' => array(
        'name' => 'wp_get_skill',
        'category' => 'skills',
        'annotations' => array(
            'title' => 'Get Skill',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => 'read',
        'requires' => array(),
        'static' => true,
    ),
);
