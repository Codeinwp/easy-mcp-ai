<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Themes\\Get_Active_Theme' => array(
        'description' => 'Gets the currently active WordPress theme. Returns { stylesheet (theme folder identifier), name, version, author, description }. No parameters required. Use `wp_list_themes` to see all installed themes.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Themes\\Switch_Theme' => array(
        'description' => 'Switches the active theme (changes the site\'s appearance immediately), exactly as the Activate button on Appearance → Themes does. Required: `stylesheet` (the theme folder name — the `stylesheet` field from wp_list_themes). Returns { stylesheet, template, name, version, parent (the parent theme\'s stylesheet for a child theme, else null), previous: { stylesheet, name }, changed (false when it was already active) }. Refused when the theme is not installed, is broken (missing files or a missing parent theme), does not meet its Requires WP / Requires PHP headers, or — on multisite — is not enabled for this site by the network. Switch back with the previous stylesheet from the result. Use wp_get_active_theme to see the current theme.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'stylesheet' => array(
                    'type' => 'string',
                    'description' => 'Theme folder name, e.g. "twentytwentyfive" (the `stylesheet` field from wp_list_themes).',
                ),
            ),
            'required' => array(
                'stylesheet',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Themes\\Update_Theme' => array(
        'description' => 'Updates one installed theme to its available new version, exactly as the "Update now" link on Appearance → Themes does (download and replace the theme files; the active theme stays active). Required: `stylesheet` (the theme folder name — the `stylesheet` field from wp_list_themes, which also reports `update_available` and `new_version`). Optional: `version` — install that exact wordpress.org version instead (a downgrade is allowed), as `wp theme update --version` does; it needs the install_themes capability as well and works only for a theme wordpress.org\'s update data lists as its own; refused when the theme is already at that version or wordpress.org does not list it. Returns { stylesheet, name, old_version, new_version, active (whether it is the active theme or its parent), messages (the upgrader log, last 20 lines, with every URL cut to its host because package URLs can carry licence keys) }. Refused when no update is available (without `version`), when a theme_root filter makes WordPress update another folder than the one the theme is in, when file modifications are disabled (DISALLOW_FILE_MODS), when WordPress would need FTP/SSH credentials to write the files, and on multisite unless you are a super admin with manage_network_themes. The update runs within this request; while the active theme is being replaced WordPress puts the site in maintenance mode.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'stylesheet' => array(
                    'type' => 'string',
                    'description' => 'Theme folder name, e.g. "twentytwentyfive" (the `stylesheet` field from wp_list_themes).',
                ),
                'version' => array(
                    'type' => 'string',
                    'description' => 'Optional. Install this exact version from wordpress.org instead of the offered update, e.g. "1.2" (a downgrade is allowed). Omit to install the offered update. Needs install_themes too.',
                ),
            ),
            'required' => array(
                'stylesheet',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Themes\\Delete_Theme' => array(
        'description' => 'Deletes an installed theme\'s files from wp-content/themes, as the Delete button on Appearance → Themes does (its translations are removed too, and on multisite it is disabled for the network). Required: `stylesheet` (the theme folder name — the `stylesheet` field from wp_list_themes). Returns { stylesheet, name, version, deleted, changed }. Irreversible: the files are not backed up and change history cannot restore them. Refused when the theme is not installed, when it is the active theme or the parent of the active theme (switch themes first with wp_switch_theme), when its folder is not in the themes folder WordPress deletes from (a theme folder a plugin added with register_theme_directory(), or one a theme_root filter moved away from), when file modifications are disabled (DISALLOW_FILE_MODS), when WordPress cannot write the themes folder or wp-content directly, and on multisite unless you are a super admin with manage_network_themes (WordPress does not check whether other sites of the network use it). Off by default; an administrator switches it on.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'stylesheet' => array(
                    'type' => 'string',
                    'description' => 'Theme folder name, e.g. "twentytwentythree" (the `stylesheet` field from wp_list_themes).',
                ),
            ),
            'required' => array(
                'stylesheet',
            ),
        ),
    ),
);
