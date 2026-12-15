<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Custom_Post_Type_UI\\Get_Post_Type' => array(
        'description' => 'Reads one post type Custom Post Type UI defines, by `slug`: every setting its screen has, as the screen shows them (a post type\'s description as HTML). Settings and labels another plugin added are kept by the update tools but not returned. Returns { slug, settings, code_names, registered, content_tools }. `code_names` are the PHP callback and class names an administrator may have set in CPT UI\'s screen; these tools never change them. `registered` is whether WordPress registered it on this request (a change saved by these tools registers from the next request). `content_tools` says whether the custom post type item tools reach its items now, and why not. Requires Custom Post Type UI and manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'slug' => array(
                    'type' => 'string',
                    'description' => 'The post type slug: its slug in Custom Post Type UI.',
                ),
            ),
            'required' => array(
                'slug',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Custom_Post_Type_UI\\Get_Taxonomy' => array(
        'description' => 'Reads one taxonomy Custom Post Type UI defines, by `slug`: every setting its screen has, as the screen shows them (a post type\'s description as HTML). Settings and labels another plugin added are kept by the update tools but not returned. Returns { slug, settings, code_names, registered }. `code_names` are the PHP callback and class names an administrator may have set in CPT UI\'s screen; these tools never change them. `registered` is whether WordPress registered it on this request (a change saved by these tools registers from the next request). Requires Custom Post Type UI and manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'slug' => array(
                    'type' => 'string',
                    'description' => 'The taxonomy slug: its slug in Custom Post Type UI.',
                ),
            ),
            'required' => array(
                'slug',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Custom_Post_Type_UI\\Create_Post_Type' => array(
        'description' => 'Adds a post type to Custom Post Type UI, saved by CPT UI\'s own save function, so its screen shows it. `slug`: lowercase letters, digits, _ or -, at most 20 characters, not reserved and not already registered. Every setting left out takes the default CPT UI\'s add screen offers; read them back with the get tool. Text is stored as sent or refused: CPT UI drops " from labels and trims text, so such values are refused, as is an HTML entity (send the character itself), except in a post type\'s description, which is HTML (send & as &amp;). The post type is registered from the next request, and the site\'s rewrite rules are rebuilt then. PHP callback and REST controller class settings cannot be set here. Returns { created, definition, notice }. Requires Custom Post Type UI and manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'slug' => array(
                    'type' => 'string',
                    'description' => 'The new post type\'s slug: lowercase letters, digits, _ or -, at most 20 characters.',
                ),
                'public' => array(
                    'type' => 'boolean',
                    'description' => 'Visible on the front end and in the admin.',
                ),
                'publicly_queryable' => array(
                    'type' => 'boolean',
                    'description' => 'Front-end queries and URLs reach its items.',
                ),
                'show_ui' => array(
                    'type' => 'boolean',
                    'description' => 'Has admin screens.',
                ),
                'show_in_nav_menus' => array(
                    'type' => 'boolean',
                    'description' => 'Selectable in Appearance > Menus.',
                ),
                'delete_with_user' => array(
                    'type' => 'boolean',
                    'description' => 'Delete a user\'s items with the user.',
                ),
                'show_in_rest' => array(
                    'type' => 'boolean',
                    'description' => 'Shown in the REST API and the block editor. Off, the CPT tools still reach a public post type that has admin screens.',
                ),
                'has_archive' => array(
                    'type' => 'boolean',
                    'description' => 'Has an archive page.',
                ),
                'exclude_from_search' => array(
                    'type' => 'boolean',
                    'description' => 'Left out of front-end search.',
                ),
                'hierarchical' => array(
                    'type' => 'boolean',
                    'description' => 'Items can have parents.',
                ),
                'can_export' => array(
                    'type' => 'boolean',
                    'description' => 'Included in Tools > Export.',
                ),
                'rewrite' => array(
                    'type' => 'boolean',
                    'description' => 'Has pretty URLs.',
                ),
                'rewrite_withfront' => array(
                    'type' => 'boolean',
                    'description' => 'URLs start with the front base of the permalink structure.',
                ),
                'query_var' => array(
                    'type' => 'boolean',
                    'description' => 'Queryable by its query var.',
                ),
                'show_in_menu' => array(
                    'type' => 'boolean',
                    'description' => 'Shown in the admin menu.',
                ),
                'label' => array(
                    'type' => 'string',
                    'description' => 'Plural name, e.g. Books.',
                ),
                'singular_label' => array(
                    'type' => 'string',
                    'description' => 'Singular name, e.g. Book.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Description, as HTML: stored as sent once WordPress\'s post filter (wp_kses_post), which Custom Post Type UI applies, would keep it unchanged, so send & as &amp;.',
                ),
                'rest_base' => array(
                    'type' => 'string',
                    'description' => 'REST route base; empty uses the slug.',
                ),
                'rest_namespace' => array(
                    'type' => 'string',
                    'description' => 'REST namespace; empty uses wp/v2.',
                ),
                'has_archive_string' => array(
                    'type' => 'string',
                    'description' => 'Archive slug; empty uses the slug.',
                ),
                'capability_type' => array(
                    'type' => 'string',
                    'description' => 'Capability type: post, page, or a custom singular,plural pair. Decides who can edit its items.',
                ),
                'rewrite_slug' => array(
                    'type' => 'string',
                    'description' => 'URL slug; empty uses the slug.',
                ),
                'query_var_slug' => array(
                    'type' => 'string',
                    'description' => 'Its own query var; empty uses the slug.',
                ),
                'menu_position' => array(
                    'type' => 'string',
                    'description' => 'Admin menu position, a number.',
                ),
                'show_in_menu_string' => array(
                    'type' => 'string',
                    'description' => 'A parent admin menu (e.g. tools.php) to show it under, instead of a top-level entry.',
                ),
                'menu_icon' => array(
                    'type' => 'string',
                    'description' => 'A dashicon class (dashicons-book) or an image URL.',
                ),
                'custom_supports' => array(
                    'type' => 'string',
                    'description' => 'Further supports, comma-separated.',
                ),
                'enter_title_here' => array(
                    'type' => 'string',
                    'description' => 'Placeholder of the title field.',
                ),
                'supports' => array(
                    'type' => 'array',
                    'description' => 'Editor features.',
                    'items' => array(
                        'type' => 'string',
                        'enum' => array(
                            'title',
                            'editor',
                            'thumbnail',
                            'excerpt',
                            'trackbacks',
                            'custom-fields',
                            'comments',
                            'revisions',
                            'author',
                            'page-attributes',
                            'post-formats',
                            'none',
                        ),
                    ),
                ),
                'taxonomies' => array(
                    'type' => 'array',
                    'description' => 'Registered taxonomies attached to it.',
                    'items' => array(
                        'type' => 'string',
                    ),
                ),
                'labels' => array(
                    'type' => 'object',
                    'description' => 'Label texts by key.',
                    'properties' => array(
                        'menu_name' => array(
                            'type' => 'string',
                        ),
                        'all_items' => array(
                            'type' => 'string',
                        ),
                        'add_new' => array(
                            'type' => 'string',
                        ),
                        'add_new_item' => array(
                            'type' => 'string',
                        ),
                        'edit_item' => array(
                            'type' => 'string',
                        ),
                        'new_item' => array(
                            'type' => 'string',
                        ),
                        'view_item' => array(
                            'type' => 'string',
                        ),
                        'view_items' => array(
                            'type' => 'string',
                        ),
                        'search_items' => array(
                            'type' => 'string',
                        ),
                        'not_found' => array(
                            'type' => 'string',
                        ),
                        'not_found_in_trash' => array(
                            'type' => 'string',
                        ),
                        'parent' => array(
                            'type' => 'string',
                        ),
                        'featured_image' => array(
                            'type' => 'string',
                        ),
                        'set_featured_image' => array(
                            'type' => 'string',
                        ),
                        'remove_featured_image' => array(
                            'type' => 'string',
                        ),
                        'use_featured_image' => array(
                            'type' => 'string',
                        ),
                        'archives' => array(
                            'type' => 'string',
                        ),
                        'insert_into_item' => array(
                            'type' => 'string',
                        ),
                        'uploaded_to_this_item' => array(
                            'type' => 'string',
                        ),
                        'filter_items_list' => array(
                            'type' => 'string',
                        ),
                        'filter_by_date' => array(
                            'type' => 'string',
                        ),
                        'items_list_navigation' => array(
                            'type' => 'string',
                        ),
                        'items_list' => array(
                            'type' => 'string',
                        ),
                        'attributes' => array(
                            'type' => 'string',
                        ),
                        'name_admin_bar' => array(
                            'type' => 'string',
                        ),
                        'item_published' => array(
                            'type' => 'string',
                        ),
                        'item_published_privately' => array(
                            'type' => 'string',
                        ),
                        'item_reverted_to_draft' => array(
                            'type' => 'string',
                        ),
                        'item_trashed' => array(
                            'type' => 'string',
                        ),
                        'item_scheduled' => array(
                            'type' => 'string',
                        ),
                        'item_updated' => array(
                            'type' => 'string',
                        ),
                        'template_name' => array(
                            'type' => 'string',
                        ),
                    ),
                ),
            ),
            'required' => array(
                'slug',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Custom_Post_Type_UI\\Update_Post_Type' => array(
        'description' => 'Changes a post type Custom Post Type UI defines, by `slug`, through CPT UI\'s own save function. Send only the settings that change; `labels` changes only the label keys sent. The slug cannot be changed: CPT UI moves items to a new slug only from its own screen. Text is stored as sent or refused (CPT UI drops " from labels and trims text; send characters, not HTML entities, except in a post type\'s description, which is HTML: send & as &amp;). While Draft mode is Strict, a change that would make published items public is refused. The change is registered from the next request, and the site\'s rewrite rules are rebuilt then. Returns { updated, changed, definition, notice }; updated is false, with a notice, when every value sent was already stored. Requires Custom Post Type UI and manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'slug' => array(
                    'type' => 'string',
                    'description' => 'The post type to change: its slug in Custom Post Type UI.',
                ),
                'public' => array(
                    'type' => 'boolean',
                    'description' => 'Visible on the front end and in the admin.',
                ),
                'publicly_queryable' => array(
                    'type' => 'boolean',
                    'description' => 'Front-end queries and URLs reach its items.',
                ),
                'show_ui' => array(
                    'type' => 'boolean',
                    'description' => 'Has admin screens.',
                ),
                'show_in_nav_menus' => array(
                    'type' => 'boolean',
                    'description' => 'Selectable in Appearance > Menus.',
                ),
                'delete_with_user' => array(
                    'type' => 'boolean',
                    'description' => 'Delete a user\'s items with the user.',
                ),
                'show_in_rest' => array(
                    'type' => 'boolean',
                    'description' => 'Shown in the REST API and the block editor. Off, the CPT tools still reach a public post type that has admin screens.',
                ),
                'has_archive' => array(
                    'type' => 'boolean',
                    'description' => 'Has an archive page.',
                ),
                'exclude_from_search' => array(
                    'type' => 'boolean',
                    'description' => 'Left out of front-end search.',
                ),
                'hierarchical' => array(
                    'type' => 'boolean',
                    'description' => 'Items can have parents.',
                ),
                'can_export' => array(
                    'type' => 'boolean',
                    'description' => 'Included in Tools > Export.',
                ),
                'rewrite' => array(
                    'type' => 'boolean',
                    'description' => 'Has pretty URLs.',
                ),
                'rewrite_withfront' => array(
                    'type' => 'boolean',
                    'description' => 'URLs start with the front base of the permalink structure.',
                ),
                'query_var' => array(
                    'type' => 'boolean',
                    'description' => 'Queryable by its query var.',
                ),
                'show_in_menu' => array(
                    'type' => 'boolean',
                    'description' => 'Shown in the admin menu.',
                ),
                'label' => array(
                    'type' => 'string',
                    'description' => 'Plural name, e.g. Books.',
                ),
                'singular_label' => array(
                    'type' => 'string',
                    'description' => 'Singular name, e.g. Book.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Description, as HTML: stored as sent once WordPress\'s post filter (wp_kses_post), which Custom Post Type UI applies, would keep it unchanged, so send & as &amp;.',
                ),
                'rest_base' => array(
                    'type' => 'string',
                    'description' => 'REST route base; empty uses the slug.',
                ),
                'rest_namespace' => array(
                    'type' => 'string',
                    'description' => 'REST namespace; empty uses wp/v2.',
                ),
                'has_archive_string' => array(
                    'type' => 'string',
                    'description' => 'Archive slug; empty uses the slug.',
                ),
                'capability_type' => array(
                    'type' => 'string',
                    'description' => 'Capability type: post, page, or a custom singular,plural pair. Decides who can edit its items.',
                ),
                'rewrite_slug' => array(
                    'type' => 'string',
                    'description' => 'URL slug; empty uses the slug.',
                ),
                'query_var_slug' => array(
                    'type' => 'string',
                    'description' => 'Its own query var; empty uses the slug.',
                ),
                'menu_position' => array(
                    'type' => 'string',
                    'description' => 'Admin menu position, a number.',
                ),
                'show_in_menu_string' => array(
                    'type' => 'string',
                    'description' => 'A parent admin menu (e.g. tools.php) to show it under, instead of a top-level entry.',
                ),
                'menu_icon' => array(
                    'type' => 'string',
                    'description' => 'A dashicon class (dashicons-book) or an image URL.',
                ),
                'custom_supports' => array(
                    'type' => 'string',
                    'description' => 'Further supports, comma-separated.',
                ),
                'enter_title_here' => array(
                    'type' => 'string',
                    'description' => 'Placeholder of the title field.',
                ),
                'supports' => array(
                    'type' => 'array',
                    'description' => 'Editor features.',
                    'items' => array(
                        'type' => 'string',
                        'enum' => array(
                            'title',
                            'editor',
                            'thumbnail',
                            'excerpt',
                            'trackbacks',
                            'custom-fields',
                            'comments',
                            'revisions',
                            'author',
                            'page-attributes',
                            'post-formats',
                            'none',
                        ),
                    ),
                ),
                'taxonomies' => array(
                    'type' => 'array',
                    'description' => 'Registered taxonomies attached to it.',
                    'items' => array(
                        'type' => 'string',
                    ),
                ),
                'labels' => array(
                    'type' => 'object',
                    'description' => 'Label texts by key.',
                    'properties' => array(
                        'menu_name' => array(
                            'type' => 'string',
                        ),
                        'all_items' => array(
                            'type' => 'string',
                        ),
                        'add_new' => array(
                            'type' => 'string',
                        ),
                        'add_new_item' => array(
                            'type' => 'string',
                        ),
                        'edit_item' => array(
                            'type' => 'string',
                        ),
                        'new_item' => array(
                            'type' => 'string',
                        ),
                        'view_item' => array(
                            'type' => 'string',
                        ),
                        'view_items' => array(
                            'type' => 'string',
                        ),
                        'search_items' => array(
                            'type' => 'string',
                        ),
                        'not_found' => array(
                            'type' => 'string',
                        ),
                        'not_found_in_trash' => array(
                            'type' => 'string',
                        ),
                        'parent' => array(
                            'type' => 'string',
                        ),
                        'featured_image' => array(
                            'type' => 'string',
                        ),
                        'set_featured_image' => array(
                            'type' => 'string',
                        ),
                        'remove_featured_image' => array(
                            'type' => 'string',
                        ),
                        'use_featured_image' => array(
                            'type' => 'string',
                        ),
                        'archives' => array(
                            'type' => 'string',
                        ),
                        'insert_into_item' => array(
                            'type' => 'string',
                        ),
                        'uploaded_to_this_item' => array(
                            'type' => 'string',
                        ),
                        'filter_items_list' => array(
                            'type' => 'string',
                        ),
                        'filter_by_date' => array(
                            'type' => 'string',
                        ),
                        'items_list_navigation' => array(
                            'type' => 'string',
                        ),
                        'items_list' => array(
                            'type' => 'string',
                        ),
                        'attributes' => array(
                            'type' => 'string',
                        ),
                        'name_admin_bar' => array(
                            'type' => 'string',
                        ),
                        'item_published' => array(
                            'type' => 'string',
                        ),
                        'item_published_privately' => array(
                            'type' => 'string',
                        ),
                        'item_reverted_to_draft' => array(
                            'type' => 'string',
                        ),
                        'item_trashed' => array(
                            'type' => 'string',
                        ),
                        'item_scheduled' => array(
                            'type' => 'string',
                        ),
                        'item_updated' => array(
                            'type' => 'string',
                        ),
                        'template_name' => array(
                            'type' => 'string',
                        ),
                    ),
                ),
            ),
            'required' => array(
                'slug',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Custom_Post_Type_UI\\Delete_Post_Type' => array(
        'description' => 'Removes a post type from Custom Post Type UI, by `slug`, through CPT UI\'s own delete function. Only the definition goes: its items stay in the database, no longer registered, so no tool reaches them; creating a post type with the same slug again reaches them. Returns { deleted, slug, left_in_database, notice }, where left_in_database counts them by status, or is null when counting failed. While Draft mode is Strict, removing a public post type that has published items is refused. Requires Custom Post Type UI and manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'slug' => array(
                    'type' => 'string',
                    'description' => 'The post type to remove: its slug in Custom Post Type UI.',
                ),
            ),
            'required' => array(
                'slug',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Custom_Post_Type_UI\\Create_Taxonomy' => array(
        'description' => 'Adds a taxonomy to Custom Post Type UI, saved by CPT UI\'s own save function, so its screen shows it. `slug`: lowercase letters, digits, _ or -, at most 32 characters, not reserved and not already registered. `post_types` is required: the post types it attaches to. Every setting left out takes the default CPT UI\'s add screen offers; read them back with the get tool. Text is stored as sent or refused: CPT UI drops " from labels and trims text, so such values are refused, as is an HTML entity (send the character itself), except in a post type\'s description, which is HTML (send & as &amp;). The taxonomy is registered from the next request, and the site\'s rewrite rules are rebuilt then. PHP callback and REST controller class settings cannot be set here. Returns { created, definition, notice }. Requires Custom Post Type UI and manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'slug' => array(
                    'type' => 'string',
                    'description' => 'The new taxonomy\'s slug: lowercase letters, digits, _ or -, at most 32 characters.',
                ),
                'public' => array(
                    'type' => 'boolean',
                    'description' => 'Visible on the front end and in the admin.',
                ),
                'publicly_queryable' => array(
                    'type' => 'boolean',
                    'description' => 'Front-end queries and URLs reach its items.',
                ),
                'hierarchical' => array(
                    'type' => 'boolean',
                    'description' => 'Items can have parents.',
                ),
                'show_ui' => array(
                    'type' => 'boolean',
                    'description' => 'Has admin screens.',
                ),
                'show_in_menu' => array(
                    'type' => 'boolean',
                    'description' => 'Shown in the admin menu.',
                ),
                'show_in_nav_menus' => array(
                    'type' => 'boolean',
                    'description' => 'Selectable in Appearance > Menus.',
                ),
                'query_var' => array(
                    'type' => 'boolean',
                    'description' => 'Queryable by its query var.',
                ),
                'rewrite' => array(
                    'type' => 'boolean',
                    'description' => 'Has pretty URLs.',
                ),
                'rewrite_withfront' => array(
                    'type' => 'boolean',
                    'description' => 'URLs start with the front base of the permalink structure.',
                ),
                'rewrite_hierarchical' => array(
                    'type' => 'boolean',
                    'description' => 'URLs include the parent terms.',
                ),
                'show_admin_column' => array(
                    'type' => 'boolean',
                    'description' => 'A column on the list screens of its post types.',
                ),
                'show_in_rest' => array(
                    'type' => 'boolean',
                    'description' => 'Shown in the REST API and the block editor. Off, the CPT tools still reach a public post type that has admin screens.',
                ),
                'show_tagcloud' => array(
                    'type' => 'boolean',
                    'description' => 'Available to the Tag Cloud widget.',
                ),
                'show_in_quick_edit' => array(
                    'type' => 'boolean',
                    'description' => 'In Quick Edit and Bulk Edit.',
                ),
                'sort' => array(
                    'type' => 'boolean',
                    'description' => 'Keep the order in which terms are added to an item.',
                ),
                'label' => array(
                    'type' => 'string',
                    'description' => 'Plural name, e.g. Books.',
                ),
                'singular_label' => array(
                    'type' => 'string',
                    'description' => 'Singular name, e.g. Book.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Description.',
                ),
                'query_var_slug' => array(
                    'type' => 'string',
                    'description' => 'Its own query var; empty uses the slug.',
                ),
                'rewrite_slug' => array(
                    'type' => 'string',
                    'description' => 'URL slug; empty uses the slug.',
                ),
                'rest_base' => array(
                    'type' => 'string',
                    'description' => 'REST route base; empty uses the slug.',
                ),
                'rest_namespace' => array(
                    'type' => 'string',
                    'description' => 'REST namespace; empty uses wp/v2.',
                ),
                'default_term' => array(
                    'type' => 'string',
                    'description' => 'Default term: name, slug and description, comma-separated.',
                ),
                'post_types' => array(
                    'type' => 'array',
                    'description' => 'Registered post types it is attached to; at least one.',
                    'items' => array(
                        'type' => 'string',
                    ),
                ),
                'labels' => array(
                    'type' => 'object',
                    'description' => 'Label texts by key.',
                    'properties' => array(
                        'menu_name' => array(
                            'type' => 'string',
                        ),
                        'all_items' => array(
                            'type' => 'string',
                        ),
                        'edit_item' => array(
                            'type' => 'string',
                        ),
                        'view_item' => array(
                            'type' => 'string',
                        ),
                        'update_item' => array(
                            'type' => 'string',
                        ),
                        'add_new_item' => array(
                            'type' => 'string',
                        ),
                        'new_item_name' => array(
                            'type' => 'string',
                        ),
                        'parent_item' => array(
                            'type' => 'string',
                        ),
                        'parent_item_colon' => array(
                            'type' => 'string',
                        ),
                        'search_items' => array(
                            'type' => 'string',
                        ),
                        'popular_items' => array(
                            'type' => 'string',
                        ),
                        'separate_items_with_commas' => array(
                            'type' => 'string',
                        ),
                        'add_or_remove_items' => array(
                            'type' => 'string',
                        ),
                        'choose_from_most_used' => array(
                            'type' => 'string',
                        ),
                        'not_found' => array(
                            'type' => 'string',
                        ),
                        'no_terms' => array(
                            'type' => 'string',
                        ),
                        'filter_by_item' => array(
                            'type' => 'string',
                        ),
                        'items_list_navigation' => array(
                            'type' => 'string',
                        ),
                        'items_list' => array(
                            'type' => 'string',
                        ),
                        'back_to_items' => array(
                            'type' => 'string',
                        ),
                        'name_field_description' => array(
                            'type' => 'string',
                        ),
                        'parent_field_description' => array(
                            'type' => 'string',
                        ),
                        'slug_field_description' => array(
                            'type' => 'string',
                        ),
                        'desc_field_description' => array(
                            'type' => 'string',
                        ),
                        'template_name' => array(
                            'type' => 'string',
                        ),
                    ),
                ),
            ),
            'required' => array(
                'slug',
                'post_types',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Custom_Post_Type_UI\\Update_Taxonomy' => array(
        'description' => 'Changes a taxonomy Custom Post Type UI defines, by `slug`, through CPT UI\'s own save function. Send only the settings that change; `labels` changes only the label keys sent. The slug cannot be changed: CPT UI moves items to a new slug only from its own screen. Text is stored as sent or refused (CPT UI drops " from labels and trims text; send characters, not HTML entities, except in a post type\'s description, which is HTML: send & as &amp;). The change is registered from the next request, and the site\'s rewrite rules are rebuilt then. Returns { updated, changed, definition, notice }; updated is false, with a notice, when every value sent was already stored. Requires Custom Post Type UI and manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'slug' => array(
                    'type' => 'string',
                    'description' => 'The taxonomy to change: its slug in Custom Post Type UI.',
                ),
                'public' => array(
                    'type' => 'boolean',
                    'description' => 'Visible on the front end and in the admin.',
                ),
                'publicly_queryable' => array(
                    'type' => 'boolean',
                    'description' => 'Front-end queries and URLs reach its items.',
                ),
                'hierarchical' => array(
                    'type' => 'boolean',
                    'description' => 'Items can have parents.',
                ),
                'show_ui' => array(
                    'type' => 'boolean',
                    'description' => 'Has admin screens.',
                ),
                'show_in_menu' => array(
                    'type' => 'boolean',
                    'description' => 'Shown in the admin menu.',
                ),
                'show_in_nav_menus' => array(
                    'type' => 'boolean',
                    'description' => 'Selectable in Appearance > Menus.',
                ),
                'query_var' => array(
                    'type' => 'boolean',
                    'description' => 'Queryable by its query var.',
                ),
                'rewrite' => array(
                    'type' => 'boolean',
                    'description' => 'Has pretty URLs.',
                ),
                'rewrite_withfront' => array(
                    'type' => 'boolean',
                    'description' => 'URLs start with the front base of the permalink structure.',
                ),
                'rewrite_hierarchical' => array(
                    'type' => 'boolean',
                    'description' => 'URLs include the parent terms.',
                ),
                'show_admin_column' => array(
                    'type' => 'boolean',
                    'description' => 'A column on the list screens of its post types.',
                ),
                'show_in_rest' => array(
                    'type' => 'boolean',
                    'description' => 'Shown in the REST API and the block editor. Off, the CPT tools still reach a public post type that has admin screens.',
                ),
                'show_tagcloud' => array(
                    'type' => 'boolean',
                    'description' => 'Available to the Tag Cloud widget.',
                ),
                'show_in_quick_edit' => array(
                    'type' => 'boolean',
                    'description' => 'In Quick Edit and Bulk Edit.',
                ),
                'sort' => array(
                    'type' => 'boolean',
                    'description' => 'Keep the order in which terms are added to an item.',
                ),
                'label' => array(
                    'type' => 'string',
                    'description' => 'Plural name, e.g. Books.',
                ),
                'singular_label' => array(
                    'type' => 'string',
                    'description' => 'Singular name, e.g. Book.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Description.',
                ),
                'query_var_slug' => array(
                    'type' => 'string',
                    'description' => 'Its own query var; empty uses the slug.',
                ),
                'rewrite_slug' => array(
                    'type' => 'string',
                    'description' => 'URL slug; empty uses the slug.',
                ),
                'rest_base' => array(
                    'type' => 'string',
                    'description' => 'REST route base; empty uses the slug.',
                ),
                'rest_namespace' => array(
                    'type' => 'string',
                    'description' => 'REST namespace; empty uses wp/v2.',
                ),
                'default_term' => array(
                    'type' => 'string',
                    'description' => 'Default term: name, slug and description, comma-separated.',
                ),
                'post_types' => array(
                    'type' => 'array',
                    'description' => 'Registered post types it is attached to; at least one.',
                    'items' => array(
                        'type' => 'string',
                    ),
                ),
                'labels' => array(
                    'type' => 'object',
                    'description' => 'Label texts by key.',
                    'properties' => array(
                        'menu_name' => array(
                            'type' => 'string',
                        ),
                        'all_items' => array(
                            'type' => 'string',
                        ),
                        'edit_item' => array(
                            'type' => 'string',
                        ),
                        'view_item' => array(
                            'type' => 'string',
                        ),
                        'update_item' => array(
                            'type' => 'string',
                        ),
                        'add_new_item' => array(
                            'type' => 'string',
                        ),
                        'new_item_name' => array(
                            'type' => 'string',
                        ),
                        'parent_item' => array(
                            'type' => 'string',
                        ),
                        'parent_item_colon' => array(
                            'type' => 'string',
                        ),
                        'search_items' => array(
                            'type' => 'string',
                        ),
                        'popular_items' => array(
                            'type' => 'string',
                        ),
                        'separate_items_with_commas' => array(
                            'type' => 'string',
                        ),
                        'add_or_remove_items' => array(
                            'type' => 'string',
                        ),
                        'choose_from_most_used' => array(
                            'type' => 'string',
                        ),
                        'not_found' => array(
                            'type' => 'string',
                        ),
                        'no_terms' => array(
                            'type' => 'string',
                        ),
                        'filter_by_item' => array(
                            'type' => 'string',
                        ),
                        'items_list_navigation' => array(
                            'type' => 'string',
                        ),
                        'items_list' => array(
                            'type' => 'string',
                        ),
                        'back_to_items' => array(
                            'type' => 'string',
                        ),
                        'name_field_description' => array(
                            'type' => 'string',
                        ),
                        'parent_field_description' => array(
                            'type' => 'string',
                        ),
                        'slug_field_description' => array(
                            'type' => 'string',
                        ),
                        'desc_field_description' => array(
                            'type' => 'string',
                        ),
                        'template_name' => array(
                            'type' => 'string',
                        ),
                    ),
                ),
            ),
            'required' => array(
                'slug',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Custom_Post_Type_UI\\Delete_Taxonomy' => array(
        'description' => 'Removes a taxonomy from Custom Post Type UI, by `slug`, through CPT UI\'s own delete function. Only the definition goes: its terms stay in the database, no longer registered, so no tool reaches them; creating a taxonomy with the same slug again reaches them. Returns { deleted, slug, left_in_database, notice }, where left_in_database counts them ({ terms }), or is null when counting failed. Requires Custom Post Type UI and manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'slug' => array(
                    'type' => 'string',
                    'description' => 'The taxonomy to remove: its slug in Custom Post Type UI.',
                ),
            ),
            'required' => array(
                'slug',
            ),
        ),
    ),
);
