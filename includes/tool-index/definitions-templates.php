<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Templates\\List_Templates' => array(
        'description' => 'Lists block templates or template parts. Optional: `type` (`template` — default — or `template_part`; template parts are the header, footer and other reusable areas of a block theme), `area` (template parts only: `header`, `footer` or `uncategorized`, exact match applied locally), `search` (case-insensitive match on title, slug, or description, applied locally), `per_page` (default 10, max 100), `page` (pagination applied locally). Returns { templates: [{ id, slug, title, description, type, area, status, has_theme_file }], total, total_pages, page, per_page }. `area` is an empty string for templates. IDs are `theme-slug//slug` for both types and are accepted by wp_get_template / wp_update_template with the same `type`. Requires an active block theme (Full Site Editing).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'type' => array(
                    'type' => 'string',
                    'description' => 'What to list: `template` (page templates such as index, single, archive) or `template_part` (header, footer and other reusable areas).',
                    'enum' => array(
                        'template',
                        'template_part',
                    ),
                    'default' => 'template',
                ),
                'area' => array(
                    'type' => 'string',
                    'description' => 'Template parts only: keep parts whose area equals this value (`header`, `footer`, `uncategorized`). Applied locally.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Items per page (1-100).',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number for pagination.',
                    'default' => 1,
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Search by keyword.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Templates\\Get_Template' => array(
        'description' => 'Gets a single block template or template part by ID with full content. `type` selects `template` (default) or `template_part` (header, footer and other reusable areas); the ID format is `theme-slug//slug` for both. Returns { id, slug, title, content, description, type, area, status, has_theme_file }; `area` is `header`, `footer` or `uncategorized` for template parts and an empty string for templates. Requires an active block theme (Full Site Editing).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'template_id' => array(
                    'type' => 'string',
                    'description' => 'The template or template part ID (e.g. theme-slug//template-slug).',
                ),
                'type' => array(
                    'type' => 'string',
                    'description' => 'Whether `template_id` names a `template` (default) or a `template_part`.',
                    'enum' => array(
                        'template',
                        'template_part',
                    ),
                    'default' => 'template',
                ),
            ),
            'required' => array(
                'template_id',
            ),
        ),
    ),
);
