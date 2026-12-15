<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Widgets\\List_Sidebars' => array(
        'description' => 'Lists the widget areas (sidebars) of a classic theme — sidebars, footers and other areas the theme registers — with the ids of the widgets in each, in display order. Optional: `include_markup` (default false) also returns each area\'s `class`, `before_widget`, `after_widget`, `before_title` and `after_title` — the CSS class and the HTML the theme registered to wrap each widget and its title ("" for wp_inactive_widgets). Returns { sidebars: [{ id, name, description, status, widgets: [widget ids] }], total }. `status` is "active" for an area the theme registers and "inactive" for `wp_inactive_widgets` (widgets removed from every area but kept with their settings). When the theme has no widget areas — a block theme — returns { sidebars: [], total: 0, hint }: the hint points to wp_list_templates / wp_get_template, because a block theme builds headers and footers from template parts instead. Next steps: wp_list_widgets (settings of each widget), wp_create_widget, wp_update_widget. Requires the edit_theme_options capability, the same as Appearance > Widgets.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'include_markup' => array(
                    'type' => 'boolean',
                    'description' => 'Also return each widget area\'s class, before_widget, after_widget, before_title and after_title (the CSS class and wrapper HTML the theme registered for it). Default false.',
                    'default' => false,
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Widgets\\List_Widgets' => array(
        'description' => 'Lists the widgets placed in a classic theme\'s widget areas, with their settings. Optional: `sidebar` (a sidebar id from wp_list_sidebars, e.g. "sidebar-1" or "wp_inactive_widgets") to list one area only. Returns { widgets: [{ id, id_base, sidebar, position, settings_editable, settings }], total }, grouped by sidebar in display order; `position` is the 0-based index inside its sidebar (the value wp_create_widget / wp_update_widget accept). `settings` is the widget\'s settings object (e.g. { title, content } for a custom_html widget, { content } for a block widget); it is null and `settings_editable` is false for a legacy widget type without a REST representation — those are read-only over MCP. Use wp_get_widget for one widget with its rendered HTML. Refused when the theme has no widget areas (a block theme): use wp_list_templates instead. Requires the edit_theme_options capability, the same as Appearance > Widgets.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'sidebar' => array(
                    'type' => 'string',
                    'description' => 'Only list widgets in this sidebar (an id from wp_list_sidebars). Omit to list every area, including wp_inactive_widgets.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Widgets\\Get_Widget' => array(
        'description' => 'Gets one widget by id, with its settings and a rendered HTML preview. Required: `widget_id` (e.g. "block-3", "text-2", "recent-posts-4" — from wp_list_widgets or wp_list_sidebars). Returns { id, id_base, sidebar, settings_editable, settings, rendered }. `settings` is the settings object wp_update_widget accepts as `instance`; it is null and `settings_editable` is false for a legacy widget type without a REST representation (read-only over MCP). `rendered` is the widget\'s front-end HTML ("" while it sits in wp_inactive_widgets). Refused when the theme has no widget areas (a block theme): use wp_list_templates instead. Requires the edit_theme_options capability, the same as Appearance > Widgets.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'widget_id' => array(
                    'type' => 'string',
                    'description' => 'The widget id, e.g. "block-3" (id_base and instance number).',
                ),
            ),
            'required' => array(
                'widget_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Widgets\\List_Widget_Types' => array(
        'description' => 'Lists the widget types registered on the site — the valid `id_base` values for wp_create_widget. No arguments. Returns { widget_types: [{ id, name, description, is_multi, settings_editable }], total }. `id` is the id_base. Only types with `settings_editable: true` can be created or have their settings changed over MCP; the others are legacy widgets without a REST representation. WordPress publishes no settings schema per type; the core ones are: block { content: block markup }, text { title, text, filter }, custom_html { title, content }, recent-posts { title, number, show_date }, search { title }, categories { title, count, hierarchical, dropdown }, archives { title, count, dropdown }, nav_menu { title, nav_menu: menu id }. Read an existing widget with wp_get_widget to see a type\'s settings. Refused when the theme has no widget areas (a block theme). Requires the edit_theme_options capability, the same as Appearance > Widgets.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Widgets\\Create_Widget' => array(
        'description' => 'Creates a widget in a classic theme\'s widget area. Required: `sidebar` (a sidebar id from wp_list_sidebars) and `id_base` (the widget type, from wp_list_widget_types — must have settings_editable: true). Optional: `instance` (the widget\'s settings object; omitted = the type\'s defaults) and `position` (0-based index in the sidebar; 0 = first; omitted or past the end = last). Settings by type: block { "content": "<!-- wp:paragraph --><p>Text</p><!-- /wp:paragraph -->" } (any block markup — the recommended type for free-form content), custom_html { "title", "content" }, text { "title", "text", "filter": true for automatic paragraphs }, recent-posts { "title", "number", "show_date" }, search { "title" }, nav_menu { "title", "nav_menu": menu id from wp_list_menus }. HTML in block, custom_html and text content is filtered with wp_kses_post unless your user has the unfiltered_html capability, exactly as in Appearance > Widgets. Legacy widget types without a REST representation are refused (read-only over MCP). Returns { id, id_base, sidebar, settings_editable, settings, rendered } plus, when `position` was given, { position, sidebar_widgets }; if the widget was created but could not be moved, { position_applied: false, warning } instead. The new widget is read back from the stored rows: if a plugin stopped WordPress filing it in the area or storing its settings, the call is an error that says what was stored. The change is visible on every page that shows the sidebar. Refused when the theme has no widget areas (a block theme): use wp_update_template instead. Requires the edit_theme_options capability.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'sidebar' => array(
                    'type' => 'string',
                    'description' => 'Id of the widget area to add the widget to, from wp_list_sidebars (e.g. "sidebar-1").',
                ),
                'id_base' => array(
                    'type' => 'string',
                    'description' => 'Widget type, from wp_list_widget_types (e.g. "block", "custom_html", "recent-posts").',
                ),
                'instance' => array(
                    'type' => 'object',
                    'description' => 'The widget settings, keyed by setting name; arbitrary keys allowed, as each widget type defines its own. For a block widget: {"content": "<!-- wp:paragraph --><p>Hello</p><!-- /wp:paragraph -->"}. Omit to use the type\'s defaults.',
                ),
                'position' => array(
                    'type' => 'integer',
                    'description' => '0-based position inside the sidebar (0 = first). Omit, or pass a number past the end, to add it last.',
                    'minimum' => 0,
                ),
            ),
            'required' => array(
                'sidebar',
                'id_base',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Widgets\\Update_Widget' => array(
        'description' => 'Updates a widget\'s settings, moves it to another widget area, or reorders it. Required: `widget_id` (from wp_list_widgets), plus at least one of: `instance` (settings to change — merged over the current settings, so keys you omit keep their values (a stored key the widget\'s own update drops is put back, unless that update moved its value to another key); e.g. {"content": "<!-- wp:paragraph --><p>New footer text</p><!-- /wp:paragraph -->"} for a block widget, {"title": "Latest"} for recent-posts), `sidebar` (move to this area, from wp_list_sidebars; it is added last unless `position` is given) and `position` (0-based index inside its sidebar; 0 = first). Read the current settings with wp_get_widget first. HTML in block, custom_html and text content is filtered with wp_kses_post unless your user has the unfiltered_html capability, exactly as in Appearance > Widgets. A legacy widget without a REST representation (settings_editable: false) can be moved or reordered but its `instance` is refused (read-only over MCP). Returns { id, id_base, sidebar, settings_editable, settings, rendered, changed } plus { position, sidebar_widgets } when `position` was given; if the other changes were saved but the reorder failed, { position_applied: false, warning } instead. A move to another area is read back from the stored widget areas: if the new area is not then the only one listing the widget (a plugin stopped the write, or the widget was listed twice and WordPress moved one copy), the call is an error naming the areas that still list it and saying whether its new settings were saved. `changed` is false when the call left the widget exactly as it was — same stored settings, same sidebar, same place in it (settings you send are still saved through the widget\'s own update callback, so they are written even then). The change is visible on every page that shows the sidebar. To take a widget off the site use wp_delete_widget. Requires the edit_theme_options capability.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'widget_id' => array(
                    'type' => 'string',
                    'description' => 'The widget id, e.g. "block-3".',
                ),
                'instance' => array(
                    'type' => 'object',
                    'description' => 'Settings to change, keyed by setting name; arbitrary keys allowed, as each widget type defines its own. Merged over the current settings. For a block widget: {"content": "<!-- wp:paragraph --><p>Hello</p><!-- /wp:paragraph -->"}.',
                ),
                'sidebar' => array(
                    'type' => 'string',
                    'description' => 'Move the widget to this widget area (an id from wp_list_sidebars). "wp_inactive_widgets" takes it off the site but keeps its settings.',
                ),
                'position' => array(
                    'type' => 'integer',
                    'description' => '0-based position inside the sidebar (0 = first). A number past the end puts it last.',
                    'minimum' => 0,
                ),
            ),
            'required' => array(
                'widget_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Widgets\\Delete_Widget' => array(
        'description' => 'Removes a widget from the site. Required: `widget_id` (from wp_list_widgets). Optional: `force` (boolean, default false). With force false the widget is moved to `wp_inactive_widgets`: it disappears from every page but keeps its settings, and wp_update_widget with a `sidebar` puts it back. With force true the widget and its settings are deleted permanently — this cannot be undone. Returns { id, deleted: false, sidebar: "wp_inactive_widgets" } for a move, or { id, deleted: true, previous_sidebar } for a permanent delete. If a plugin stops the move or the delete, the call is an error. Works for legacy widgets too. Refused when the theme has no widget areas (a block theme). Requires the edit_theme_options capability, the same as Appearance > Widgets.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'widget_id' => array(
                    'type' => 'string',
                    'description' => 'The widget id, e.g. "block-3".',
                ),
                'force' => array(
                    'type' => 'boolean',
                    'description' => 'false (default): move the widget to wp_inactive_widgets, keeping its settings. true: delete it and its settings permanently.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'widget_id',
            ),
        ),
    ),
);
