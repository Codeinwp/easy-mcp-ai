<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Menus\\List_Menus' => array(
        'description' => 'Lists the WordPress navigation menus (`nav_menu` taxonomy terms), 100 per page, ordered by name. Optional: `page` (1-based, default 1; `total_pages` says how many there are). Returns { menus: [{ id, name, slug, description, locations, count, term_group, term_taxonomy_id, taxonomy, parent }], total, total_pages, page, per_page }. `locations` lists the theme locations the menu is assigned to ([] when none); `count` is WordPress\'s stored term count, which counts published items only (draft items added on the Menus screen but not saved are left out). Does not return the items themselves — use `wp_list_menu_items` for that. On a block theme, whose Navigation blocks show block menus rather than these classic menus, also returns `navigation_menus` [{ id, title, status }] (the `wp_navigation` posts, up to 100; left out when WordPress refuses that read, which the hint then says) and a `hint` naming the tools that read and edit them. Requires WordPress 5.9+.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number (1-based), 100 menus per page. Default: 1.',
                    'minimum' => 1,
                    'default' => 1,
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Menus\\Get_Menu' => array(
        'description' => 'Gets a single WordPress navigation menu by ID. Returns { id, name, slug, description }. Does not include menu items — call `wp_list_menu_items` with the same id for the items themselves. To find a menu by name/slug first, use `wp_list_menus`. Requires WordPress 5.9+.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'menu_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the menu to retrieve.',
                ),
            ),
            'required' => array(
                'menu_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Menus\\List_Menu_Items' => array(
        'description' => 'Lists all items in a WordPress navigation menu (published items; 100 per page by default). Each item includes: type (custom=custom URL, post_type=links to a post/page, taxonomy=links to a term, post_type_archive), type_label (the label wp-admin shows for that type, e.g. "Page", "Custom Link"), title (as displayed, after title filters, tags stripped), title_raw (the item\'s own title as stored, or for an item without one the linked post\'s or term\'s title, before the menu item\'s display filters and without tag stripping), url, object (post type or taxonomy slug, e.g. "post", "page", "category"), object_id (the ID of the linked post/term for post_type and taxonomy items), menu_order (1-based position), parent (parent item ID, 0 if top-level), target ("_blank" or "" for the same tab), attr_title (the link\'s title attribute), description, classes (array of CSS classes) and xfn (array of link relationship values).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'menu_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the menu to retrieve items from.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of items per page (1–100). Default: 100.',
                    'minimum' => 1,
                    'maximum' => 100,
                    'default' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number (1-based). Default: 1.',
                    'minimum' => 1,
                    'default' => 1,
                ),
            ),
            'required' => array(
                'menu_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Menus\\Create_Menu_Item' => array(
        'description' => 'Adds an item to a navigation menu. Required: `menu_id`. `title` is required for a custom link (the default `object_type`); a post_type, taxonomy or post_type_archive item may omit it and then shows the linked object\'s own title, following renames. Without `position` (or with 0 or null) the item goes at the end of the menu; with `position` it takes that place and the later items move down one (`shift_following: false` sets only its own order). Nest it with `parent`. Returns { id, title, url, parent, menu_order }, plus `shifted` (the ids moved down) when a `position` was given and `shift_following` is on. Use `wp_list_menu_items` to find item IDs, positions and object_ids.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'menu_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the menu to add the item to.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'The title for the menu item. Required for a custom link; optional for post_type, taxonomy and post_type_archive items, which otherwise show the linked object\'s title.',
                ),
                'url' => array(
                    'type' => 'string',
                    'description' => 'The URL of a custom link. Other item types link to their object\'s own URL, so a URL sent for one is not shown.',
                ),
                'object_type' => array(
                    'type' => 'string',
                    'description' => 'The type of object for the menu item. Default: custom.',
                    'enum' => array(
                        'custom',
                        'post_type',
                        'taxonomy',
                        'post_type_archive',
                    ),
                ),
                'object' => array(
                    'type' => 'string',
                    'description' => 'The slug of the post type or taxonomy the menu item links to (e.g. "post", "page", "category"). Required when object_type is post_type or taxonomy.',
                ),
                'object_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the linked post or term (post_type and taxonomy items).',
                ),
                'parent' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the parent menu item; 0 or omitted for the top level.',
                ),
                'position' => array(
                    'type' => 'integer',
                    'description' => '1-based menu_order as wp_list_menu_items shows it. The new item takes this place and every item at or after it moves down one. Omit it, or send 0 or null, to add the item at the end. A position after the last item is stored as sent.',
                ),
                'shift_following' => array(
                    'type' => 'boolean',
                    'description' => 'Default true: with `position`, every item at or after it moves down one, so the new item has the place alone. false sets only the new item\'s order, so it can share the place. No effect without `position`.',
                    'default' => true,
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Description text for the menu item (shown by some themes).',
                ),
                'attr_title' => array(
                    'type' => 'string',
                    'description' => 'The title attribute of the link (the tooltip some browsers show on hover).',
                ),
                'target' => array(
                    'type' => 'string',
                    'description' => 'Link target: "_blank" to open in a new tab, or "_self" for the same tab (the default).',
                    'enum' => array(
                        '_blank',
                        '_self',
                    ),
                ),
                'classes' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'CSS class names to apply to the menu item (array of strings).',
                ),
            ),
            'required' => array(
                'menu_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Menus\\Create_Menu' => array(
        'description' => 'Creates a new WordPress navigation menu (a `nav_menu` taxonomy term). Required: `name` (display name). Optional: `slug` (auto-generated from name if omitted; refused when another menu uses it), `description`. Returns { id, name, slug, description }. The new menu has zero items — use `wp_create_menu_item` to add items afterward, then assign the menu to a theme location separately. Creating a menu with a name that already exists is rejected by WordPress core with a `menu_exists` error (HTTP 400) — menu names must be unique. Requires WordPress 5.9+.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'name' => array(
                    'type' => 'string',
                    'description' => 'The name for the menu.',
                ),
                'slug' => array(
                    'type' => 'string',
                    'description' => 'The slug for the menu.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The description for the menu. WordPress keeps the HTML it allows in a term description, such as links and bold text.',
                ),
            ),
            'required' => array(
                'name',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Menus\\Update_Menu' => array(
        'description' => 'Updates an existing WordPress navigation menu (the `nav_menu` term itself — name/slug/description) and the theme locations it is shown in. Required: `menu_id`. Optional: `name`, `slug`, `description`, `locations` — at least one; only the fields you provide are changed, so a rename keeps the slug and the description (a `slug` another menu uses is refused). `locations` is the full list of theme locations (e.g. "primary-menu") this menu is shown in: the menu leaves any location not listed, a listed location shows this menu instead of the one it had, and [] removes it from every location; a slug the active theme does not register is refused, naming the ones it does. Does NOT add or modify items in the menu — use `wp_create_menu_item` / `wp_update_menu_item` / `wp_delete_menu_item` for that. Returns the updated { id, name, slug, description, locations }. Requires WordPress 5.9+.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'menu_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the menu to update.',
                ),
                'name' => array(
                    'type' => 'string',
                    'description' => 'New name for the menu.',
                ),
                'slug' => array(
                    'type' => 'string',
                    'description' => 'New slug for the menu.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'New description for the menu. WordPress keeps the HTML it allows in a term description, such as links and bold text.',
                ),
                'locations' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Every theme location the menu is shown in, replacing the ones it has (e.g. ["primary-menu"]; [] for none).',
                ),
            ),
            'required' => array(
                'menu_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Menus\\Delete_Menu' => array(
        'description' => 'Permanently deletes a WordPress navigation menu and ALL items inside it. Required: `menu_id`. There is no trash for menus — this is irreversible. Theme locations previously assigned to this menu become unassigned (the location remains, just empty). Use `wp_list_menus` to find the menu_id first if you only have the name. If the menu still exists after WordPress answers, the call is an error. Requires WordPress 5.9+.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'menu_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the menu to delete.',
                ),
            ),
            'required' => array(
                'menu_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Menus\\Update_Menu_Item' => array(
        'description' => 'Updates a menu item; only the fields you send change. Required: `item_id`, the menu item\'s own ID from `wp_list_menu_items` (not the linked post or term ID). `position` sets only this item\'s menu_order and moves no other item, so it can share a place with one; to move items, use `wp_reorder_menu_items`. `meta` sets the fields a theme or plugin stores on the item, such as its mega-menu settings; sent alone, only they are written. To re-link the item, send `object_type`, `object` and `object_id` together. Returns the saved item { id, title, url, status, parent, menu_order, target, classes, description, type, object, object_id, menus, attr_title }, `meta` with the saved keys when you sent it, and `changed`: false when nothing differed (an item whose own fields you sent is still saved again, so its modified date moves). A same-tab `target` reads back as "", not "_self".',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'item_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the menu item to update.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'New title for the menu item.',
                ),
                'url' => array(
                    'type' => 'string',
                    'description' => 'New URL of a custom link. Other item types link to their object\'s own URL, so a URL sent for one is not shown.',
                ),
                'position' => array(
                    'type' => 'integer',
                    'description' => 'New position (menu order) for this item only; siblings are ordered by menu order ascending. No other item moves, so it can share the position with the item already there; to move an item among the others, use wp_reorder_menu_items.',
                ),
                'parent' => array(
                    'type' => 'integer',
                    'description' => 'New parent menu item ID; 0 for the top level.',
                ),
                'menu_id' => array(
                    'type' => 'integer',
                    'description' => 'Move the item to a different menu.',
                ),
                'target' => array(
                    'type' => 'string',
                    'description' => 'Link target: "_blank" to open in a new tab, or "_self" for the same tab.',
                    'enum' => array(
                        '_blank',
                        '_self',
                    ),
                ),
                'classes' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'CSS class names to apply to the menu item (array of strings).',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Description text for the menu item (shown by some themes).',
                ),
                'attr_title' => array(
                    'type' => 'string',
                    'description' => 'New title attribute of the link (the tooltip some browsers show on hover). "" clears it.',
                ),
                'object_type' => array(
                    'type' => 'string',
                    'description' => 'When re-linking the item, the family of object it represents: post_type, taxonomy, post_type_archive, or custom. Set together with `object` and `object_id`.',
                ),
                'object' => array(
                    'type' => 'string',
                    'description' => 'When re-linking, the specific object type (e.g. page, post, category). Set together with `object_type` and `object_id`.',
                ),
                'object_id' => array(
                    'type' => 'integer',
                    'description' => 'When re-linking, the database ID of the object this item points to, usually with `object_type` and `object` (the stored ones apply where they are not sent). For a post_type item it must be a post of that post type, for a taxonomy item a term of that taxonomy. A custom link or a post type archive never reads it, so a new one is refused there.',
                ),
                'meta' => array(
                    'type' => 'object',
                    'description' => 'Fields a theme or plugin stores on the item, meta key to value, e.g. {"_menu_item_block": "12"}. An array or object replaces the whole stored value; one nothing registers, or such a key starting with _, needs manage_options. WordPress\'s own keys (_menu_item_url) are set by the other arguments. A key this tool refuses changes nothing; one another plugin stops is in `ignored_keys`, the rest saved.',
                ),
            ),
            'required' => array(
                'item_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Menus\\Delete_Menu_Item' => array(
        'description' => 'Deletes a single menu item from a navigation menu. Required: `item_id` (the menu_item id, NOT the linked post/term id — get it from `wp_list_menu_items`). Deletion is always permanent — WordPress has no trash for menu items, so this is irreversible. By default the item\'s children keep pointing at the deleted id as their parent (`reparent_children` false), and `wp_list_menu_items` still reports that id as their `parent`. WordPress then shows them only where the menu is displayed at every level (a nested menu puts them after its other items, with their own children flattened beside them); a menu limited to a depth, such as a one-level header menu, leaves them out, and converting the menu to a block Navigation menu drops them. With `reparent_children: true` each child is moved to the deleted item\'s own parent (0 = top level), as the Menus screen does, and as WP-CLI does whenever that parent is not 0; the children are checked before the delete, and the call is refused with nothing deleted if one of them cannot be saved or you may not edit it. Returns { deleted, id }, plus `reparented` (child ids moved) when reparent_children was used; if a plugin stops the delete, the call is an error and no child is moved. Does NOT delete the linked post or term — only the menu entry.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'item_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the menu item to delete.',
                ),
                'reparent_children' => array(
                    'type' => 'boolean',
                    'description' => 'Move the item\'s children to the deleted item\'s own parent (0 = top level) after deleting it, so none is left pointing at a deleted id. Default false.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'item_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Menus\\Reorder_Menu_Items' => array(
        'description' => 'Reorders a navigation menu and sets its nesting in one call. Required: `menu_id`, and `items` — an array of { id, parent } objects in the order you want them, where `id` is a menu_item id from `wp_list_menu_items` (NOT the linked post/term id) and `parent` is another item of the same menu, or 0 for top level. Items that share a parent appear in the order they are listed. `strict` (default true) requires every item of the menu to be listed exactly once; with `strict: false`, unlisted items keep their current parent and follow the listed items under it, in their current relative order. The whole request is checked before anything is written and refused with the offending ids if any item or parent belongs to another menu, an id repeats, an item is its own parent, or the result would contain a cycle (an item nested under its own descendant) — nothing is changed in that case. Positions are stored the way the wp-admin menu editor stores them: `menu_order` is each item\'s 1-based place in the whole menu read top to bottom, children directly after their parent. Only items whose parent or position actually changes are saved. Returns { menu_id, changed, items } where items has the `wp_list_menu_items` fields plus `status`. If a save fails part-way the call stops and returns { error, applied, failed: { id, error }, not_applied } — calling again with the same arguments finishes the job, since items already in place are skipped. Requires edit_theme_options, the capability the Menus screen requires; pending (draft) items that wp-admin added but has not saved yet are part of the menu too. To move an item to another menu, use `wp_update_menu_item` with `menu_id`.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'menu_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the menu to reorder (from `wp_list_menus`).',
                ),
                'items' => array(
                    'type' => 'array',
                    'description' => 'The menu items in the desired order. Each entry is { "id": menu item id, "parent": parent menu item id, or 0 for top level }. Siblings (items with the same parent) are ordered by their position in this array.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'id' => array(
                                'type' => 'integer',
                                'description' => 'The menu item id (from `wp_list_menu_items`), not the linked post or term id.',
                                'minimum' => 1,
                            ),
                            'parent' => array(
                                'type' => 'integer',
                                'description' => 'The id of the menu item this one nests under, or 0 for top level. Must be an item of the same menu.',
                                'minimum' => 0,
                            ),
                        ),
                        'required' => array(
                            'id',
                            'parent',
                        ),
                    ),
                ),
                'strict' => array(
                    'type' => 'boolean',
                    'description' => 'When true (default), every item currently in the menu must be listed exactly once or the call is refused. When false, unlisted items keep their current parent and are placed after the listed items that share it.',
                    'default' => true,
                ),
            ),
            'required' => array(
                'menu_id',
                'items',
            ),
        ),
    ),
);
