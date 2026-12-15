<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SEO\\Aioseo_Get_Post_Seo' => array(
        'description' => 'Gets AIOSEO SEO metadata for a post or page. Returns two fields: aioseo_head_json (available on free plan, read-only rendered JSON of SEO head tags) and aioseo_meta_data (writable SEO fields including title, description, og_title, og_description, twitter_title, twitter_description, no_index, canonical_url). The AIOSEO REST API is included free in core since AIOSEO 4.9.8+ for all plans; on AIOSEO < 4.9.8 free it required the legacy REST API addon.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post or page.',
                ),
                'post_type' => array(
                    'type' => 'string',
                    'description' => 'The REST API base for the post type (e.g. posts, pages). A post_type slug is also accepted.',
                    'default' => 'posts',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Aioseo_Update_Post_Seo' => array(
        'description' => 'Updates AIOSEO SEO metadata on a post or page via the WP REST API aioseo_meta_data field. AIOSEO 4.9.8+ — REST API is included free in core; on AIOSEO < 4.9.8 free, writes require the legacy REST API addon. Pass fields as an object keyed by AIOSEO friendly field-map keys (NOT column names): title, description, canonical_url, og_title, og_description, og_object_type, og_image_type, og_image_custom_url, og_article_section, og_article_tags, twitter_title, twitter_description, twitter_use_og, twitter_card, twitter_image_type, twitter_image_custom_url, FLAT robots keys noindex/nofollow/noarchive/nosnippet/noimageindex/notranslate (booleans), maxSnippet/maxVideoPreview (int, -1=default), maxImagePreview (string large/standard/none), pillar_content (boolean), primary_term, keyphrases (object), schema (object). Setting any robots flag auto-sets default:false so AIOSEO honours the per-post override (it ignores per-post robots while default is on). canonical_url may not persist on the AIOSEO free plan. Only the SEO fields are written: the post itself is not saved (its modified date and revisions stay as they are); send `resave: true` to save the whole post too.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post or page.',
                ),
                'post_type' => array(
                    'type' => 'string',
                    'description' => 'The REST API base for the post type (e.g. posts, pages). A post_type slug is also accepted.',
                    'default' => 'posts',
                ),
                'fields' => array(
                    'type' => 'object',
                    'description' => 'AIOSEO fields to update, keyed by friendly field-map keys (NOT column names). Freeform passthrough to the aioseo_meta_data REST field; patch semantics (only supplied keys are written, others preserved). Robots flags are FLAT top-level keys (e.g. {"noindex":true}), NOT nested under a "robots" object; the key is "noindex" (no underscore). Setting any robots flag auto-injects default:false (AIOSEO ignores per-post robots while robots_default is on). canonical_url may not persist on the AIOSEO free plan. Keys not listed below are still accepted and forwarded unchanged.',
                    'properties' => array(
                        'title' => array(
                            'type' => 'string',
                            'description' => 'SEO title.',
                        ),
                        'description' => array(
                            'type' => 'string',
                            'description' => 'Meta description.',
                        ),
                        'canonical_url' => array(
                            'type' => 'string',
                            'description' => 'Canonical URL (may not persist on AIOSEO free).',
                        ),
                        'og_title' => array(
                            'type' => 'string',
                            'description' => 'Open Graph title.',
                        ),
                        'og_description' => array(
                            'type' => 'string',
                            'description' => 'Open Graph description.',
                        ),
                        'og_object_type' => array(
                            'type' => 'string',
                            'description' => 'Open Graph object type (e.g. default, article).',
                        ),
                        'og_image_type' => array(
                            'type' => 'string',
                            'description' => 'OG image source (e.g. default, featured, custom); pair with og_image_custom_url for a custom image.',
                        ),
                        'og_image_custom_url' => array(
                            'type' => 'string',
                            'description' => 'Custom Open Graph image URL (used when og_image_type is the custom option).',
                        ),
                        'og_article_section' => array(
                            'type' => 'string',
                            'description' => 'Open Graph article section.',
                        ),
                        'og_article_tags' => array(
                            'type' => 'string',
                            'description' => 'Open Graph article tags (comma-separated).',
                        ),
                        'twitter_title' => array(
                            'type' => 'string',
                            'description' => 'Twitter card title.',
                        ),
                        'twitter_description' => array(
                            'type' => 'string',
                            'description' => 'Twitter card description.',
                        ),
                        'twitter_use_og' => array(
                            'type' => 'boolean',
                            'description' => 'Reuse the Open Graph values for Twitter.',
                        ),
                        'twitter_card' => array(
                            'type' => 'string',
                            'description' => 'Twitter card type (e.g. summary, summary_large_image).',
                        ),
                        'twitter_image_type' => array(
                            'type' => 'string',
                            'description' => 'Twitter image source (as og_image_type).',
                        ),
                        'twitter_image_custom_url' => array(
                            'type' => 'string',
                            'description' => 'Custom Twitter image URL.',
                        ),
                        'default' => array(
                            'type' => 'boolean',
                            'description' => 'Robots: use AIOSEO site defaults. Auto-set to false when any robots flag below is supplied.',
                        ),
                        'noindex' => array(
                            'type' => 'boolean',
                            'description' => 'Robots: noindex this post.',
                        ),
                        'nofollow' => array(
                            'type' => 'boolean',
                            'description' => 'Robots: nofollow.',
                        ),
                        'noarchive' => array(
                            'type' => 'boolean',
                            'description' => 'Robots: noarchive.',
                        ),
                        'nosnippet' => array(
                            'type' => 'boolean',
                            'description' => 'Robots: nosnippet.',
                        ),
                        'noimageindex' => array(
                            'type' => 'boolean',
                            'description' => 'Robots: noimageindex.',
                        ),
                        'notranslate' => array(
                            'type' => 'boolean',
                            'description' => 'Robots: notranslate.',
                        ),
                        'maxSnippet' => array(
                            'type' => 'integer',
                            'description' => 'Robots: max snippet length (-1 = default / no limit).',
                        ),
                        'maxVideoPreview' => array(
                            'type' => 'integer',
                            'description' => 'Robots: max video preview seconds (-1 = default).',
                        ),
                        'maxImagePreview' => array(
                            'type' => 'string',
                            'description' => 'Robots: max image preview size (large, standard, or none).',
                        ),
                        'pillar_content' => array(
                            'type' => 'boolean',
                            'description' => 'Mark as pillar / cornerstone content.',
                        ),
                        'primary_term' => array(
                            'type' => 'object',
                            'description' => 'Primary term mapping (AIOSEO structure, keyed by taxonomy). Not restricted to specific keys.',
                        ),
                        'keyphrases' => array(
                            'type' => 'object',
                            'description' => 'Focus + additional keyphrases (AIOSEO structure: { focus: { keyphrase }, additional: [...] }). Not restricted to specific keys.',
                        ),
                        'schema' => array(
                            'type' => 'object',
                            'description' => 'Schema / structured-data options (AIOSEO structure). Not restricted to specific keys.',
                        ),
                    ),
                ),
                'resave' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Also save the whole post, as an edit in WordPress does: its save hooks run, a revision may be added and its modified date moves. By default a call that changes only SEO fields writes just that and leaves the post itself untouched.',
                ),
            ),
            'required' => array(
                'post_id',
                'fields',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Aioseo_Get_Breadcrumb' => array(
        'description' => 'Gets the AIOSEO breadcrumb JSON for a post or page (the aioseo_breadcrumb_json REST field added in AIOSEO 4.9.8). Returns the breadcrumb trail data used for breadcrumb structured data and display.',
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
);
