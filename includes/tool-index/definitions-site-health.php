<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Site_Health\\Get_Site_Health' => array(
        'description' => 'Get the WordPress Site Health report: runs core\'s Site Health status tests and, with include_info, returns the Site Health Info data. Optional: `include_async` (default false; also runs the slower tests that contact WordPress.org, make loopback requests and check HTTPS and page cache — can take several seconds), `include_info` (default false; adds the Info data). Returns { counts: { good, recommended, critical }, tests: [{ test, label, status (good | recommended | critical | error), badge, description, actions }], skipped: [{ test, label, reason }], info: { <section>: { label, fields: { <name>: { label, value } } } }, info_truncated, info_omitted }; a passed test (status good) is only { test, label, status }, and info and its two flags come only with include_info true. Text is plain (HTML stripped). Info leaves out every field core marks private — the same set core\'s "Copy site info to clipboard" leaves out (database credentials, table prefix, home/site URLs, ABSPATH) — and redacts secret-shaped values; directory sizes are not computed. Requires the view_site_health_checks capability (administrators; on multisite, super admins only).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'include_async' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Also run the slower tests (WordPress.org communication, loopback, background updates, HTTPS, page cache).',
                ),
                'include_info' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Include the Site Health Info data (versions, server, database, constants, plugins, themes). Default false.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site_Health\\List_Cron_Events' => array(
        'description' => 'List scheduled WP-Cron events, soonest first. Optional: `hook` (case-insensitive substring filter on the hook name), `limit` (default 50, max 500), `offset` (default 0: skip that many matching events, to page through more than 500 — keep `hook` the same and add `returned` to `offset` until `offset` reaches `total`). Returns { events: [{ hook, key, next_run (ISO 8601 UTC), seconds_until_run (negative when past due), overdue (more than 1 hour past due), schedule: { name, interval_seconds (the registered schedule\'s interval, or the stored one when the schedule is not registered), stored_interval_seconds (the interval saved with this event; 0 when it saved none), display, registered } or null for a one-off event, args (secrets redacted) }], total, returned, offset, overdue_count, malformed_timestamps (cron keys that are not integer timestamps, which WP-CLI warns about and ignores; events under a non-numeric key are not listed), cron_disabled (DISABLE_WP_CRON), now }. `key` identifies one instance (core\'s md5 of its arguments) — pass it to wp_run_cron_event when a hook has several instances. Requires manage_options; on multisite only a network administrator may use it, because the same tool family can run events with network-wide effects.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'hook' => array(
                    'type' => 'string',
                    'description' => 'Only events whose hook name contains this text (case-insensitive).',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 500,
                    'default' => 50,
                    'description' => 'Maximum events to return (1-500).',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'default' => 0,
                    'description' => 'Skip this many matching events first (soonest-first order), to read past `limit`. Default 0.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site_Health\\Run_Cron_Event' => array(
        'description' => 'Run one scheduled WP-Cron event now, the way wp-cron.php and `wp cron event run` do: a recurring event is rescheduled to its next occurrence and the due instance removed, a one-off event is removed, then the hook fires with its STORED arguments. Required: `hook` (exact name). Optional: `key` (instance key from wp_list_cron_events) or `args` (the exact stored argument array) to pick one instance when the hook has several; with neither, exactly one instance must exist. Refuses a hook that is not scheduled, every easy_mcp_ai_* hook (use the plugin admin screens for those), and a hook with a callback known to end the PHP request, so the call could get no reply (a handle_cron_healthcheck() of a class named, or extending one named, *WP_Background_Process; an UpdraftPlus backup job); WP-Cron runs those on its own schedule. The callback runs as no logged-in user, exactly like real cron, so it cannot borrow your permissions. Returns { hook, key, args (redacted), schedule, next_run (after this run, or null), had_callbacks, duration_ms, output (echoed text, redacted, truncated at 16 KB), output_truncated, error (null, or the callback\'s exception message) }. Requires manage_options; on multisite only a network administrator, because core\'s update-check and automatic-update events act on the whole network.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'hook' => array(
                    'type' => 'string',
                    'description' => 'Exact hook name of a scheduled event, as listed by wp_list_cron_events.',
                ),
                'key' => array(
                    'type' => 'string',
                    'description' => 'Instance key from wp_list_cron_events, to pick one instance of a hook scheduled several times.',
                ),
                'args' => array(
                    'type' => 'array',
                    'items' => (object) array(),
                    'description' => 'The exact stored argument array of the instance to run. Must match the scheduled arguments exactly; it never replaces them.',
                ),
            ),
            'required' => array(
                'hook',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site_Health\\Get_Error_Log' => array(
        'description' => 'Get the last lines of the PHP error log, newest last. Reads ONLY the error_log path PHP is configured with (where WP_DEBUG_LOG writes) or, failing that, wp-content/debug.log — never any other file. Optional: `lines` (default 100, max 1000), `grep` (plain case-insensitive text match, applied after redaction). Secrets are redacted (API keys, Bearer/Basic tokens, password=… values, URL credentials, salts, JWTs). Returns { path_source ("error_log ini" or "wp-content/debug.log"), path (relative to the WordPress root, or the file name only), size_bytes, modified (ISO 8601 UTC), lines: [...], returned, truncated (true when the 64 KB response cap or the scan limit cut the result), scanned_bytes }, or { path_source: null, reason } when no readable log exists. Requires manage_options; on multisite only a network administrator, because the log is shared by every site on the server.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'lines' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 1000,
                    'default' => 100,
                    'description' => 'How many of the most recent (matching) lines to return, 1-1000.',
                ),
                'grep' => array(
                    'type' => 'string',
                    'description' => 'Only lines containing this text (case-insensitive, not a regex).',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site_Health\\Get_Easy_Mcp_Diagnostics' => array(
        'description' => 'Get the Easy MCP AI self-diagnostics report (the Diagnostics card on the plugin dashboard): the plugin\'s own checks of authentication headers, sessions, database tables, tool visibility, plugin conflicts, configuration and environment. By default returns the cached report; `rerun` (default false) runs the full suite first, including the slower checks, exactly like the card\'s Re-run button, and stores the new report. Returns { generated_at (ISO 8601 UTC or null), stale, summary: { total, pass, warn, fail, unknown, deferred }, results: [{ id, status (PASS | WARN | FAIL | UNKNOWN), tier (blocker | warning | info), label, detail, fix, deferred }] }. A blocker-tier fail is what raises the plugin\'s admin banner. Requires manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'rerun' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Run the full diagnostics suite now (slower; makes loopback requests to this site) instead of returning the cached report.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Site_Health\\Update_Core' => array(
        'description' => 'Updates WordPress itself (core files) to a newer release from wordpress.org, as Dashboard → Updates does, and as `wp core update` does. Optional: `version` ("latest" by default; a newer release such as "6.8.3"; or "nightly" for the development build), `minor` (boolean, default false: the newest patch release of the installed branch instead of the latest release, e.g. 6.8.1 → 6.8.3; not combined with `version`), `locale` (the package language, e.g. "de_DE"; default the site language). Returns { changed, old_version, new_version, locale, source, messages (the updater log, every URL cut to its host) }; when there is nothing newer, changed is false with a `reason`. A version older than the installed one is refused: downgrades and reinstalls are not offered. Runs within this request and can take minutes; while files are copied the whole site, this connection included, answers 503 (maintenance mode). Requires the update_core capability; refused when file modifications are disabled (DISALLOW_FILE_MODS), when WordPress cannot write its own folder or wp-content directly, when another core update is running, when the release needs a newer PHP, and on multisite unless you are a super admin with manage_network_options. Change history cannot record or undo it. Off by default; an administrator switches it on.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'version' => array(
                    'type' => 'string',
                    'description' => '"latest" (the default) for the newest release wordpress.org offers this site; a specific newer release such as "6.8.3"; or "nightly" for the development build. A release older than the installed one is refused.',
                    'default' => 'latest',
                ),
                'minor' => array(
                    'type' => 'boolean',
                    'description' => 'Install only the newest patch release of the installed branch (6.8.1 → 6.8.3, never 6.9). Default false. Not combined with "version".',
                    'default' => false,
                ),
                'locale' => array(
                    'type' => 'string',
                    'description' => 'Language of the WordPress package, e.g. "de_DE" or "en_US". Default: the site language.',
                ),
            ),
        ),
    ),
);
