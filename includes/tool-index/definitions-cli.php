<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Cli\\Cli_Run' => array(
        'description' => 'Runs one WP-CLI command (WP-CLI 3.0.1 syntax, as typed after `wp`) in-process as your WordPress user: no shell, no wp binary. Example: `post list --post_type=page --format=json`. Run `help`, `help <command>` or `cli has-command "<command>"` to see what you can run. A command that an existing tool performs runs through that tool, so that tool must be switched on and granted to you; writes may pause for approval when the site requires it. Refused by name: eval, eval-file, shell and other developer commands, db query/export/import/reset, config, arguments that read a file on the server, and commands added by other plugins. Shell syntax (pipes, redirects, $variables, globs) is refused. Options it never writes, each with what does the job instead: siteurl, home (`search-replace`); active_plugins, recently_activated (`plugin activate`, `plugin deactivate`); template, stylesheet (`theme activate`); {prefix}user_roles (`role create`, `cap add`, `cap remove`); default_role, users_can_register, admin_email (Settings › General in wp-admin); cron (`cron event schedule`, `cron event delete`); rewrite_rules (`rewrite flush`); permalink_structure (`rewrite structure`); db_version, initial_db_version (`core update-db`); uninstall_plugins (`plugin uninstall`); auto_update_plugins (`plugin auto-updates enable`); auto_update_themes (`theme auto-updates enable`); site_admins (`super-admin add`); active_sitewide_plugins (`plugin activate --network`). Site transients it never writes (the update offers, in any storage form): _site_transient_update_core (`core update`); _site_transient_update_plugins (`plugin update`); _site_transient_update_themes (`theme update`). It never prints the salts, and never touches the options, transients, user meta, cron events or capabilities of the plugin serving this connection. Returns { output, stderr, exit_code, changed, warnings, calls, pending_approval, history, redacted, notes }: `output` and `stderr` are exactly what WP-CLI prints, and `changed` says whether anything was written.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'command' => array(
                    'type' => 'string',
                    'description' => 'One WP-CLI command as typed after `wp`, e.g. "post list --post_type=page --format=json". Quote values that contain spaces. No shell syntax.',
                ),
                'output_offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'Only for `help` and `cli cmd-dump`, whose output can exceed 64 KB: the byte offset to continue from, as the previous result\'s `next_offset` gave it.',
                ),
            ),
            'required' => array(
                'command',
            ),
        ),
    ),
);
