<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Estatik\\Get_Property' => array(
        'description' => 'Reads an Estatik real estate property\'s own fields (price, area, bedrooms, address, features, gallery …) as Estatik reads them. Required: `post_id`. Optional: `fields` (names; default every writable field that holds a value). Returns { post_id, title, status, link, fields: { name: { value, formatted?, terms?, term_id? } } }: `value` is in the form the update takes (term IDs for a taxonomy field with their names in `terms`, attachment IDs for a media field, true/false for a switch, the place name for a location field with its Estatik location term in `term_id`); `formatted` is the text the site shows where it differs (a price with its currency). Requires Estatik active and permission to edit the property.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The property\'s post ID.',
                ),
                'fields' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Field names to read, empty ones included; default every writable field that holds a value.',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
);
