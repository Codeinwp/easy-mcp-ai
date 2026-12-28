<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Ase\\List_Definitions' => array(
        'description' => 'Lists what Admin and Site Enhancements (ASE) Pro\'s Custom Content Types define: field groups, custom post types, custom taxonomies and options pages, published and draft. Optional: `kind`, for one of them. Returns { definitions: [{ id, kind, title, status, key?, fields? }] }: id is what the tools that read, change or delete one definition take, key is the registered slug (an options page\'s menu slug), fields is how many a field group has. Requires ASE Pro with Custom Content Types on, and manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'kind' => array(
                    'type' => 'string',
                    'enum' => array(
                        'field_group',
                        'post_type',
                        'taxonomy',
                        'options_page',
                    ),
                    'description' => 'Only this kind. Default all.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Ase\\Create_Definition' => array(
        'description' => 'Creates a field group, custom post type, custom taxonomy or options page in Admin and Site Enhancements (ASE) Pro. Settings left out get the defaults of ASE\'s editor, labels included. In `settings`, a post type needs cpt_singular_name, cpt_plural_name and cpt_key; a taxonomy ctax_singular_name, ctax_plural_name and ctax_key, with ctax_post_types naming the types it belongs to; an options page options_page_title and options_page_menu_slug. A field group needs title and rules, which say where it shows: {"placement":"posts","post_types":["page"]}, {"placement":"taxonomy-terms","taxonomies":["category"]} or {"placement":"options-pages","options_pages":["menu-slug"]}. Its fields are a list of {name, label, type, options, notes, parent, conditional_logic}; choices are options.choices, a list of {"value","label"}; parent names the repeater a sub-field belongs in. A setting that names a PHP class is refused. Registered from the next request. Returns { created, id, kind, title, status, settings, stored_differently? }. Requires ASE Pro 9.5 with Custom Content Types on, and manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'kind' => array(
                    'type' => 'string',
                    'enum' => array(
                        'field_group',
                        'post_type',
                        'taxonomy',
                        'options_page',
                    ),
                    'description' => 'What to create.',
                ),
                'settings' => array(
                    'type' => 'object',
                    'description' => 'The definition\'s settings, with ASE\'s own names.',
                ),
                'status' => array(
                    'type' => 'string',
                    'enum' => array(
                        'publish',
                        'draft',
                    ),
                    'description' => 'publish (default) registers it; draft only stores it.',
                ),
            ),
            'required' => array(
                'kind',
                'settings',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Ase\\Delete_Definition' => array(
        'description' => 'Moves a field group, custom post type, custom taxonomy or options page of Admin and Site Enhancements (ASE) Pro to the trash, so ASE no longer registers it. Its content stays in the database: a post type\'s posts, a taxonomy\'s terms, the values of a field group or options page; restoring the definition in wp-admin brings them back. Required: `id`. Returns { deleted, id, kind, title, status, settings, left_behind, notice }: settings is the definition as it was, left_behind how many items or values stay. Refused on a site without a trash (EMPTY_TRASH_DAYS 0). Requires ASE Pro 9.5 with Custom Content Types on, and manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The definition\'s ID.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Ase\\Get_Field_Values' => array(
        'description' => 'Reads the custom field values Admin and Site Enhancements (ASE) Pro shows on a post, a taxonomy term or one of its options pages, as ASE reads them. Send exactly one of `post_id`, `term_id` and `options_page` (its menu slug). Optional: `fields`, the names to read. Returns { post_id | term_id | options_page, values: { name: value }, fields: [{ name, label, type, choices?, post_types?, taxonomies?, multiple?, required?, sub_fields?, writable }] }: relationship, term, user, file and gallery fields hold IDs, a repeater a list of rows, null means no value. Requires ASE Pro with Custom Content Types on, edit_posts, and permission to edit the post or term, or the options page\'s own capability.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The post, page or custom post type item. Send exactly one of post_id, term_id and options_page.',
                ),
                'term_id' => array(
                    'type' => 'integer',
                    'description' => 'The taxonomy term.',
                ),
                'options_page' => array(
                    'type' => 'string',
                    'description' => 'The menu slug of an ASE options page.',
                ),
                'fields' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Field names to read. Default every field.',
                ),
            ),
        ),
    ),
);
