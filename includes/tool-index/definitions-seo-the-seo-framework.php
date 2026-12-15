<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SEO\\Tsf_Get_Post_Seo' => array(
        'description' => 'Gets The SEO Framework SEO metadata for a post or page (SEO title, description, canonical URL, noindex/nofollow/noarchive, Open Graph and Twitter title/description, social image) via the WordPress post meta API.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post or page.',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Tsf_Update_Post_Seo' => array(
        'description' => 'Updates The SEO Framework SEO metadata for a post or page (SEO title, description, canonical URL, noindex/nofollow/noarchive, Open Graph and Twitter title/description, social image) via the WordPress post meta API. The noindex, nofollow and noarchive fields are tri-state strings: "-1" (force off), "0" (default), "1" (force on) — booleans are rejected. Only the fields you provide are changed.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post or page.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'The SEO title (_genesis_title).',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The meta description (_genesis_description).',
                ),
                'canonical' => array(
                    'type' => 'string',
                    'description' => 'The canonical URL (_genesis_canonical_uri).',
                ),
                'noindex' => array(
                    'type' => 'string',
                    'enum' => array(
                        '-1',
                        '0',
                        '1',
                    ),
                    'description' => 'Tri-state robots noindex: "-1" force off, "0" default, "1" force on.',
                ),
                'nofollow' => array(
                    'type' => 'string',
                    'enum' => array(
                        '-1',
                        '0',
                        '1',
                    ),
                    'description' => 'Tri-state robots nofollow: "-1" force off, "0" default, "1" force on.',
                ),
                'noarchive' => array(
                    'type' => 'string',
                    'enum' => array(
                        '-1',
                        '0',
                        '1',
                    ),
                    'description' => 'Tri-state robots noarchive: "-1" force off, "0" default, "1" force on.',
                ),
                'og_title' => array(
                    'type' => 'string',
                    'description' => 'The Open Graph title (_open_graph_title).',
                ),
                'og_description' => array(
                    'type' => 'string',
                    'description' => 'The Open Graph description (_open_graph_description).',
                ),
                'twitter_title' => array(
                    'type' => 'string',
                    'description' => 'The Twitter card title (_twitter_title).',
                ),
                'twitter_description' => array(
                    'type' => 'string',
                    'description' => 'The Twitter card description (_twitter_description).',
                ),
                'social_image_url' => array(
                    'type' => 'string',
                    'description' => 'The social image URL (_social_image_url). Sent without social_image_id, the id of its Media Library image is stored with it, or none for another image.',
                ),
                'social_image_id' => array(
                    'type' => 'integer',
                    'description' => 'The social image attachment ID (_social_image_id): an image in the media library; 0 clears it.',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
);
