<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SEO\\Slimseo_Get_Post_Seo' => array(
        'description' => 'Gets the Slim SEO metadata for a post or page via the WordPress core REST API. Returns { post_id, slim_seo } where `slim_seo` is Slim SEO\'s stored meta verbatim. Slim SEO stores SPARSELY — only keys that have been set are present, so a post with no SEO data returns an empty object rather than a fixed shape. Possible keys: title, description, facebook_image, twitter_image, canonical, noindex.',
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
    'Easy_MCP_AI\\Tools\\SEO\\Slimseo_Update_Post_Seo' => array(
        'description' => 'Updates the Slim SEO metadata for a post or page (title, description, facebook_image, twitter_image, canonical, noindex) via the WordPress core REST API. Slim SEO stores all fields in a single object, so this tool reads the stored values and merges your changes over them — fields you omit stay as stored, unset ones included (a template-rendered title is not saved in their place). Only the SEO fields are written: the post itself is not saved (its modified date and revisions stay as they are); send `resave: true` to save the whole post too.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post or page.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'The Slim SEO title.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The Slim SEO meta description.',
                ),
                'facebook_image' => array(
                    'type' => 'string',
                    'description' => 'The Open Graph (Facebook) image URL.',
                ),
                'twitter_image' => array(
                    'type' => 'string',
                    'description' => 'The Twitter card image URL.',
                ),
                'canonical' => array(
                    'type' => 'string',
                    'description' => 'The canonical URL.',
                ),
                'noindex' => array(
                    'type' => 'boolean',
                    'description' => 'Set true to mark this post as noindex.',
                ),
                'resave' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Also save the whole post, as an edit in WordPress does: its save hooks run, a revision may be added and its modified date moves. By default a call that changes only SEO fields writes just that and leaves the post itself untouched.',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
);
