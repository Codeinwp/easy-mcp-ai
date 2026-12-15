<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SEO\\Seopress_Get_Post_Seo' => array(
        'description' => 'Gets SEOPress SEO metadata for a post or page, read directly from post meta (fast, works on any post status including drafts). Returns title, description, canonical, robots (noindex/nofollow/noimageindex/nosnippet), Open Graph, Twitter, breadcrumbs title, primary category, target keywords and redirect settings. Returns raw stored values (not the templated/rendered output).',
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
    'Easy_MCP_AI\\Tools\\SEO\\Seopress_Update_Title_Desc' => array(
        'description' => 'Updates the SEOPress SEO title and/or meta description for a post or page via the seopress/v1 REST API. Only the fields you provide are changed. Returns { post_id, updated }; updated is false, with a reason, when no field was sent or SEOPress already stored these values.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post or page.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'The SEOPress SEO title.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The SEOPress meta description.',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Seopress_Update_Robots' => array(
        'description' => 'Updates the SEOPress robots / indexing settings for a post or page via the seopress/v1 REST API (noindex, nofollow, no image index, no snippet, canonical URL, primary category and breadcrumbs). Only the fields you provide are changed. A field SEOPress does not offer for the post is refused and nothing is changed: free SEOPress 10.4 offers no breadcrumbs title. A value SEOPress would delete instead of storing (primary_cat that is not a category ID, breadcrumbs "0") is refused too, and canonical must be an http or https URL or a path starting with "/". Returns { post_id, updated }; updated is false, with a reason, when no field was sent or SEOPress already stored these values.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post or page.',
                ),
                'noindex' => array(
                    'type' => 'boolean',
                    'description' => 'Set true to add this post to the noindex robots directive.',
                ),
                'nofollow' => array(
                    'type' => 'boolean',
                    'description' => 'Set true to add this post to the nofollow robots directive.',
                ),
                'no_image_index' => array(
                    'type' => 'boolean',
                    'description' => 'Set true to add the noimageindex robots directive.',
                ),
                'no_snippet' => array(
                    'type' => 'boolean',
                    'description' => 'Set true to add the nosnippet robots directive.',
                ),
                'canonical' => array(
                    'type' => 'string',
                    'description' => 'The canonical URL for this post.',
                ),
                'primary_cat' => array(
                    'type' => 'string',
                    'description' => 'The primary category for this post.',
                ),
                'breadcrumbs' => array(
                    'type' => 'string',
                    'description' => 'The custom breadcrumbs label for this post.',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Seopress_Update_Social' => array(
        'description' => 'Updates the SEOPress social (Open Graph / Twitter) settings for a post or page via the seopress/v1 REST API. Only the fields you provide are changed; an image URL is stored with the id of its Media Library image, as SEOPress\'s own editor stores it. A text field sent as "0", which SEOPress would delete instead of storing, is refused, and an image URL must be an http or https URL or a path starting with "/"; send "" to clear one. Returns { post_id, updated }; updated is false, with a reason, when no field was sent or SEOPress already stored these values.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post or page.',
                ),
                'og_title' => array(
                    'type' => 'string',
                    'description' => 'The Open Graph (Facebook) title.',
                ),
                'og_description' => array(
                    'type' => 'string',
                    'description' => 'The Open Graph (Facebook) description.',
                ),
                'og_image' => array(
                    'type' => 'string',
                    'description' => 'The Open Graph (Facebook) image URL.',
                ),
                'twitter_title' => array(
                    'type' => 'string',
                    'description' => 'The Twitter card title.',
                ),
                'twitter_description' => array(
                    'type' => 'string',
                    'description' => 'The Twitter card description.',
                ),
                'twitter_image' => array(
                    'type' => 'string',
                    'description' => 'The Twitter card image URL.',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Seopress_Update_Keywords' => array(
        'description' => 'Updates the SEOPress target keywords used for content analysis on a post or page via the seopress/v1 REST API. Pass a comma-separated string (e.g. "wordpress mcp, ai assistant, seo tools"). Returns { post_id, updated }; updated is false, with a reason, when SEOPress already stored these keywords.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post or page.',
                ),
                'target_keywords' => array(
                    'type' => 'string',
                    'description' => 'The target keywords as a comma-separated string, e.g. "wordpress mcp, ai assistant, seo tools".',
                ),
            ),
            'required' => array(
                'post_id',
                'target_keywords',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Seopress_Get_Content_Analysis' => array(
        'description' => 'Gets the SEOPress content analysis for a post or page via the seopress/v1 REST API (SEO score, internal/outbound links, heading hierarchy, content structure and keyword analysis). WARNING: this triggers a server-side loop-back HTTP fetch and render of the post\'s own front-end URL to analyze the live HTML — it can be slow and may be blocked by a CDN or WAF, in which case SEOPress returns a fallback object describing the failure reason. The analysis (or fallback) is returned as-is.',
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
    'Easy_MCP_AI\\Tools\\SEO\\Seopress_Get_Term_Seo' => array(
        'description' => 'Gets SEOPress SEO metadata for a taxonomy term, read directly from term meta (fast, version-independent). Returns title, description, canonical, robots (noindex/nofollow/noimageindex/nosnippet), Open Graph, Twitter and redirect settings. Returns raw stored values (not the templated/rendered output).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'term_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the taxonomy term.',
                ),
                'taxonomy' => array(
                    'type' => 'string',
                    'description' => 'The taxonomy the term belongs to (e.g. category, post_tag).',
                ),
            ),
            'required' => array(
                'term_id',
                'taxonomy',
            ),
        ),
    ),
);
