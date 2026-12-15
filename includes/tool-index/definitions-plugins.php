<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Plugins\\Activate_Plugin' => array(
        'description' => 'Activates an installed plugin, exactly as the Activate link on Plugins → Installed Plugins does. Required: `plugin` (the plugin file relative to the plugins directory, e.g. "hello-dolly/hello.php" — the `plugin` field from wp_list_plugins). Optional: `network_wide` (boolean, default false; multisite only, activates for every site in the network and requires a super admin with manage_network_plugins). Returns { plugin, name, version, status ("active" | "network-active"), changed (false when it was already active), network_wide, warning? }. Refused when your WordPress user may not activate that plugin, when a "Network: true" plugin is activated for a single site, or when the plugin is already network-active. WordPress checks the plugin\'s Requires WP / Requires PHP / Requires Plugins headers and its error message is returned as-is. Limit: activation loads the plugin\'s code in this request, so a plugin that throws a fatal error on load fails the whole call with no structured error (WordPress writes the plugin to the active list only after its file loads). Use wp_deactivate_plugin to reverse it.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'plugin' => array(
                    'type' => 'string',
                    'description' => 'Plugin file relative to the plugins directory, e.g. "hello-dolly/hello.php" (the `plugin` field from wp_list_plugins).',
                ),
                'network_wide' => array(
                    'type' => 'boolean',
                    'description' => 'Multisite only: activate for every site in the network. Requires a super admin with manage_network_plugins. Default false.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'plugin',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Plugins\\Deactivate_Plugin' => array(
        'description' => 'Deactivates an active plugin, exactly as the Deactivate link on Plugins → Installed Plugins does (deactivation hooks run; nothing is deleted). Required: `plugin` (e.g. "hello-dolly/hello.php" — the `plugin` field from wp_list_plugins). Optional: `network_wide` (boolean, default false; multisite only, deactivates a network-active plugin for every site and requires a super admin with manage_network_plugins). Returns { plugin, name, status ("inactive"), changed (false when it was already inactive), network_wide }. Refused when the plugin is not installed, when your WordPress user may not deactivate that plugin, when a network-active plugin is deactivated for a single site (a super admin must use network_wide: true), and always for Easy MCP AI itself — deactivating it would cut off this connection. Use wp_activate_plugin to reverse it. If the plugin is still active afterwards (a plugin or theme stopped the write), the call is an error.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'plugin' => array(
                    'type' => 'string',
                    'description' => 'Plugin file relative to the plugins directory, e.g. "hello-dolly/hello.php" (the `plugin` field from wp_list_plugins).',
                ),
                'network_wide' => array(
                    'type' => 'boolean',
                    'description' => 'Multisite only: deactivate a network-active plugin for every site. Requires a super admin with manage_network_plugins. Default false.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'plugin',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Plugins\\List_Plugin_Updates' => array(
        'description' => 'Lists installed plugins that have a newer version available, as Dashboard → Updates shows them. No parameters. Refreshes WordPress\'s update data first (WordPress rate-limits that check to once every 12 hours unless a plugin changed, so this may contact wordpress.org). Returns { updates: [{ plugin, name, version (installed), new_version, slug, requires (WordPress), tested (WordPress), requires_php, url, details_url (changelog), package_available (false when the update needs a licence or manual download and wp_update_plugin cannot install it) }], total, last_checked (Unix time of the last check, or null) }. Pass an entry\'s `plugin` to wp_update_plugin. Requires the update_plugins capability, which WordPress withholds when DISALLOW_FILE_MODS is set and, on multisite, from everyone except super admins.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Plugins\\Update_Plugin' => array(
        'description' => 'Updates one installed plugin to its available new version, exactly as the "Update now" link on the Plugins screen does (download, replace files, the plugin keeps its active state). Required: `plugin` (e.g. "akismet/akismet.php" — the `plugin` field from wp_list_plugin_updates). Optional: `version` — install that exact wordpress.org version instead (a downgrade is allowed; "dev" is the development version), as `wp plugin update --version` does; it needs the install_plugins capability as well and works only for a plugin wordpress.org\'s update data identifies as its own; refused when the plugin is already at that version or wordpress.org does not list it. Returns { plugin, name, old_version, new_version, active (whether it is active after the update), network_active, messages (the upgrader log, last 20 lines, with every URL cut to its host because package URLs can carry licence keys) }. Check wp_list_plugin_updates first: without `version`, refused when no update is available. Also refused when file modifications are disabled (DISALLOW_FILE_MODS), when WordPress would need FTP/SSH credentials to write the files, for Easy MCP AI itself, and on multisite unless you are a super admin with manage_network_plugins. The update runs within this request and can take a minute; while an active plugin is being replaced WordPress puts the site in maintenance mode.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'plugin' => array(
                    'type' => 'string',
                    'description' => 'Plugin file relative to the plugins directory, e.g. "akismet/akismet.php" (the `plugin` field from wp_list_plugin_updates).',
                ),
                'version' => array(
                    'type' => 'string',
                    'description' => 'Optional. Install this exact version from wordpress.org instead of the offered update, e.g. "5.3.2" (a downgrade is allowed), or "dev" for the development version. Omit to install the offered update. Needs install_plugins too.',
                ),
            ),
            'required' => array(
                'plugin',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Plugins\\Delete_Plugin' => array(
        'description' => 'Deletes an inactive plugin\'s files from wp-content/plugins WITHOUT running its uninstall routine, as `wp plugin delete` does: the plugin\'s settings and database tables stay. To remove those too, use wp_uninstall_plugin. Required: `plugin` (e.g. "hello-dolly/hello.php" — the `plugin` field from wp_list_plugins). Returns { plugin, name, version, deleted, changed, uninstall_ran (always false) }. Irreversible: the files are not backed up and change history cannot restore them. Refused when the plugin is not installed, when it is active or network-active (deactivate it first with wp_deactivate_plugin), when other installed plugins require it, when file modifications are disabled (DISALLOW_FILE_MODS), when WordPress cannot write the plugins folder or wp-content directly, on multisite unless you are a super admin with manage_network_plugins, and for Easy MCP AI itself. Off by default; an administrator switches it on.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'plugin' => array(
                    'type' => 'string',
                    'description' => 'Plugin file relative to the plugins directory, e.g. "hello-dolly/hello.php" (the `plugin` field from wp_list_plugins).',
                ),
            ),
            'required' => array(
                'plugin',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Plugins\\Uninstall_Plugin' => array(
        'description' => 'Uninstalls an inactive plugin, as `wp plugin uninstall` does and as the Delete link on the Plugins screen does: runs the plugin\'s own uninstall routine (its uninstall.php or uninstall hook — typically deleting its settings and database tables), then deletes its files and translations. Required: `plugin` (e.g. "hello-dolly/hello.php" — the `plugin` field from wp_list_plugins). Optional: `deactivate` (boolean, default false: deactivate an active plugin first instead of refusing), `skip_delete` (boolean, default false: run only the uninstall routine and keep the files). Returns { plugin, name, version, deactivated, uninstall_routine ("uninstall.php" | "uninstall hook" | "none"), files_deleted, changed }; with skip_delete and no uninstall routine nothing runs and changed is false. Irreversible: change history records option deletions but not dropped tables or deleted files. The plugin\'s uninstall code runs in this request, so a fatal error in it fails the call. Refused when the plugin is not installed, when it is active (unless deactivate: true) or network-active, when other installed plugins require it, when file modifications are disabled (DISALLOW_FILE_MODS), when WordPress cannot write the plugins folder or wp-content directly, on multisite unless you are a super admin with manage_network_plugins, and for Easy MCP AI itself. Use wp_delete_plugin to delete the files without the uninstall routine. Off by default; an administrator switches it on.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'plugin' => array(
                    'type' => 'string',
                    'description' => 'Plugin file relative to the plugins directory, e.g. "hello-dolly/hello.php" (the `plugin` field from wp_list_plugins).',
                ),
                'deactivate' => array(
                    'type' => 'boolean',
                    'description' => 'Deactivate the plugin first when it is active on this site (its deactivation hooks run). Default false: an active plugin is refused. A network-active plugin is always refused.',
                    'default' => false,
                ),
                'skip_delete' => array(
                    'type' => 'boolean',
                    'description' => 'Run only the uninstall routine and keep the plugin\'s files (and its translations). Default false: the files are deleted too.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'plugin',
            ),
        ),
    ),
);
