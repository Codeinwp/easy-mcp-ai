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
                    'description' => 'The term\'s taxonomy: its name (e.g. "category", "post_tag", "product_cat") or its REST base (e.g. "categories", "tags").',
                ),
            ),
            'required' => array(
                'term_id',
                'taxonomy',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\ACF\\Get_Field_Definitions' => array(
        'description' => 'Reads how ACF (or Secure Custom Fields) field groups and fields are defined, and reports what is wrong with them. Without arguments: every field group with where it is defined (`source`: database, json or php) and whether its JSON file matches the database, plus the `problems` of the whole site: two fields or groups with one key, a key that is not field_…, a field with no name, two fields of one parent with the same name, an unknown field type, a rule or clone that names a field that does not exist, a field whose group is gone. With `group`: its settings, location rules and its fields as a tree. With `field`: every setting of that field. `check_values` adds, for each field, how many stored values carry its key (`linked`) and how many have lost it (`missing_key`, `unknown_key`), which is why get_field() returns raw values; it does not check values inside ACF blocks. Returns { field_groups, problems } or { group, problems } or { field, problems }.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'group' => array(
                    'type' => 'string',
                    'description' => 'The key (group_…) or post ID of a field group.',
                ),
                'field' => array(
                    'type' => 'string',
                    'description' => 'Instead of `group`: the key (field_…) or post ID of a field.',
                ),
                'check_values' => array(
                    'type' => 'boolean',
                    'description' => 'With `group` or `field`: also count the stored values that carry each field\'s key and those that lost it. Default false.',
                    'default' => false,
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\ACF\\Update_Field_Group' => array(
        'description' => 'Changes an ACF (or Secure Custom Fields) field group: its `title`, `description`, whether it is `active`, the `location` rules that decide where its fields appear, whether its values are in the REST API (`show_in_rest`), and how it is shown on the edit screen. Only what is sent changes. Dry run by default: it returns `changes` with each setting\'s old and new value; send `dry_run` false to save. `location` replaces every rule: a list of alternatives, each a list of rules that must all match, e.g. [[{ "param": "post_type", "operator": "==", "value": "page" }]]. The group\'s JSON file is updated as ACF does it. Refused for a group defined in PHP, one that exists only in a JSON file, and one whose JSON file differs from the database. Stored values are never touched, and its fields are not changed. To undo a change, send the `from` values back: the change history records it but cannot restore it. Returns { changed, dry_run, group: { key, id, title, active }, changes, stored_differently, warnings, notice }.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'group' => array(
                    'type' => 'string',
                    'description' => 'The field group\'s key (group_…) or post ID.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'The new title.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The new description, shown in the list of field groups.',
                ),
                'active' => array(
                    'type' => 'boolean',
                    'description' => 'false hides the group\'s fields everywhere and keeps their values.',
                ),
                'location' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'array',
                        'items' => array(
                            'type' => 'object',
                            'properties' => array(
                                'param' => array(
                                    'type' => 'string',
                                    'description' => 'e.g. post_type, page_template, taxonomy, user_role, options_page',
                                ),
                                'operator' => array(
                                    'type' => 'string',
                                    'description' => '== or !=',
                                ),
                                'value' => array(
                                    'type' => 'string',
                                    'description' => 'e.g. the post type\'s name',
                                ),
                            ),
                        ),
                    ),
                    'description' => 'Every location rule of the group, replacing the ones it has. An empty list shows the group nowhere.',
                ),
                'show_in_rest' => array(
                    'type' => 'boolean',
                    'description' => 'true puts the group\'s values in the REST API, where anyone who may read the post reads them.',
                ),
                'menu_order' => array(
                    'type' => 'integer',
                    'description' => 'The order of the group on the edit screen, lowest first.',
                ),
                'position' => array(
                    'type' => 'string',
                    'enum' => array(
                        'acf_after_title',
                        'normal',
                        'side',
                    ),
                    'description' => 'On the edit screen.',
                ),
                'style' => array(
                    'type' => 'string',
                    'enum' => array(
                        'default',
                        'seamless',
                    ),
                    'description' => 'On the edit screen.',
                ),
                'label_placement' => array(
                    'type' => 'string',
                    'enum' => array(
                        'top',
                        'left',
                    ),
                    'description' => 'On the edit screen.',
                ),
                'instruction_placement' => array(
                    'type' => 'string',
                    'enum' => array(
                        'label',
                        'field',
                    ),
                    'description' => 'On the edit screen.',
                ),
                'hide_on_screen' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                        'enum' => array(
                            'permalink',
                            'the_content',
                            'excerpt',
                            'discussion',
                            'comments',
                            'revisions',
                            'slug',
                            'author',
                            'format',
                            'page_attributes',
                            'featured_image',
                            'categories',
                            'tags',
                            'send-trackbacks',
                        ),
                    ),
                    'description' => 'The parts of the edit screen to hide, replacing the present list. An empty list hides none.',
                ),
                'dry_run' => array(
                    'type' => 'boolean',
                    'description' => 'Default true: report what would change and write nothing. false writes.',
                    'default' => true,
                ),
            ),
            'required' => array(
                'group',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\ACF\\Repair_Field_Keys' => array(
        'description' => 'Repairs stored ACF values that have lost their field. ACF keeps the key of a value\'s field beside the value (`_hero` = `field_…` beside `hero`); when that key is missing or no field has it, get_field() returns an image as its ID, a repeater as its number of rows and a group as nothing. This tool writes the field\'s key there and never changes a value. Send `field` (its sub fields are included) or `group`. Dry run by default; send `dry_run` false to write. It covers posts, their revisions, terms, users, comments and options pages, for definitions in the database, JSON files and PHP alike. A value is repaired only where the field\'s group appears on that object and no other field could own it; the rest are counted in `left` with the reason. When a field\'s key was changed, send the previous key as `old_key` to move every value that still carries it. A call writes up to 500 keys; repeat it while `more` is true. Values inside ACF blocks are not checked. Returns { changed, dry_run, unknown_key, missing_key, examples: [{ on, name, was }], left: [{ count, reason }], more, notice }.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'field' => array(
                    'type' => 'string',
                    'description' => 'The key (field_…) or post ID of the field whose values are repaired, sub fields included.',
                ),
                'group' => array(
                    'type' => 'string',
                    'description' => 'Instead of `field`: the key (group_…) or post ID of a field group, for every field in it.',
                ),
                'old_key' => array(
                    'type' => 'string',
                    'description' => 'With `field`: a key no field has any more. Every value that carries it under this field\'s name is given to this field.',
                ),
                'dry_run' => array(
                    'type' => 'boolean',
                    'description' => 'Default true: report what would change and write nothing. false writes.',
                    'default' => true,
                ),
            ),
        ),
    ),
);
