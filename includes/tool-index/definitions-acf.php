<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\ACF\\Get_User_Fields' => array(
        'description' => 'Gets ACF (Advanced Custom Fields) field values attached to a WordPress user. Field groups need location rules targeting Users; groups with "Show in REST API" off are included when you can edit that user.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'user_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the WordPress user to retrieve ACF fields from.',
                ),
            ),
            'required' => array(
                'user_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\ACF\\Get_Term_Fields' => array(
        'description' => 'Gets ACF field values attached to a taxonomy term (category, tag, or custom taxonomy). Field groups need location rules targeting the taxonomy; groups with "Show in REST API" off are included when you can edit the term.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'term_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the taxonomy term.',
                ),
                'taxonomy' => array(
                    'type' => 'string',
                    'description' => 'The REST base of the taxonomy (e.g. "categories", "tags", or a custom taxonomy slug).',
                ),
            ),
            'required' => array(
                'term_id',
                'taxonomy',
            ),
        ),
    ),
);
