<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Divi\\Get_Theme_Options' => array(
        'description' => 'Reads the Divi theme\'s performance settings (Divi › Theme Options › General › Performance): dynamic module framework, dynamic CSS, dynamic icons, critical CSS and its threshold, deferred block CSS, Google Fonts loading, emoji script and jQuery loading. Only the settings the running Divi shows are listed (Divi 5 hides some). No arguments. Returns { settings: [{ name, label, type (boolean or select), value, default, values? }] }; change them with wp_divi_update_theme_options. Requires the Divi theme active, and Divi\'s Theme Options permission.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Divi\\Update_Theme_Options' => array(
        'description' => 'Changes Divi theme performance settings, as Divi › Theme Options › General › Performance does. Required: `settings`, an object of setting name to value, for settings wp_divi_get_theme_options lists: a boolean for a switch, one of the listed values for a select (divi_critical_threshold_height: Low, Medium or High). A setting this Divi does not show, or a wrong value, refuses the call and nothing is changed. After a change, Divi\'s cached CSS and JavaScript is cleared for every page, so the next visit rebuilds it. Returns { updated, changed: [{ name, before, after }], unchanged: [names], settings }: updated is false when every value sent was already stored. Requires the Divi theme active, and Divi\'s Theme Options permission.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'settings' => array(
                    'type' => 'object',
                    'description' => 'Setting name => new value: true or false for a switch, a listed value for a select. Names from wp_divi_get_theme_options.',
                ),
            ),
            'required' => array(
                'settings',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Divi\\List_Theme_Builder' => array(
        'description' => 'Lists the Divi Theme Builder\'s templates: where each applies and which header, body and footer layout it uses. Optional `live` (default true): the published Theme Builder; false reads the unpublished draft Divi keeps while someone edits it. Returns { live, theme_builder_id, templates: [{ id, title, default, enabled, use_on, exclude_from, layouts: { header, body, footer: { id, enabled, global, title } } }] }: `use_on` and `exclude_from` are Divi\'s conditions (e.g. "singular:post_type:page:all", "homepage"); a layout id of 0 means the template uses the theme\'s own header, body or footer, and enabled false hides that area. Read and edit a layout with wp_get_page_layout and wp_update_page_layout, passing its id as post_id. Requires the Divi theme, and Divi\'s Theme Builder permission with the right to edit others\' posts, as Divi\'s own Theme Builder.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'live' => array(
                    'type' => 'boolean',
                    'description' => 'The published Theme Builder (true, default) or the draft (false).',
                    'default' => true,
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Divi\\Update_Global_Fonts' => array(
        'description' => 'Changes Divi 5\'s global heading and body fonts, as Divi\'s font manager does: every text that uses them changes. Optional, at least one: `heading`, `body`, each a font name Divi offers (e.g. "Open Sans", "Roboto"). Divi clears its cached CSS afterwards. Returns { updated, before: { heading, body }, after: { heading, body } }. Requires the Divi theme, version 5.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'heading' => array(
                    'type' => 'string',
                    'description' => 'The heading font\'s name.',
                ),
                'body' => array(
                    'type' => 'string',
                    'description' => 'The body font\'s name.',
                ),
            ),
            'required' => array(),
        ),
    ),
);
