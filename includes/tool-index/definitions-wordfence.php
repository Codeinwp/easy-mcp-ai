<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Wordfence\\Get_Scan_Issues' => array(
        'description' => 'Reads the security issues Wordfence\'s last scan found (malware, changed core or plugin files, vulnerable or abandoned plugins, weak settings, known-bad URLs), as its Scan screen lists them, with the scan\'s state. Optional: `status` ("new", the default: issues still open; "ignored": issues an administrator chose to ignore), `limit` (1-100, default 20), `offset`. Returns { scan: { last_scan_at, result ("completed", "failed" or "never"), error, running, failure, truncated }, counts: { new, ignored_always, ignored_until_changed }, status, issues: [{ id, type, status, severity ("critical", "high", "medium", "low" or "none"), severity_level, found_at, updated_at, summary, details, data, truncated }], offset, limit, next_offset }. Each text is cut at 2,000 characters; `truncated` (only when one was) lists the fields cut. `data` is what Wordfence stored for the issue (for a file: its path and the plugin or theme it belongs to), with secrets masked. Wordfence runs scans and changes issues itself; this tool only reads. Requires Wordfence active and the account Wordfence lets see its scan (manage_options; manage_network on a network).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'status' => array(
                    'type' => 'string',
                    'enum' => array(
                        'new',
                        'ignored',
                    ),
                    'description' => '"new" (default): open issues. "ignored": issues an administrator chose to ignore, always or until the file changes.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 100,
                    'default' => 20,
                    'description' => 'Issues to return, 1-100. Wordfence orders them by severity, then type, newest first.',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'default' => 0,
                    'description' => 'Issues to skip, for the next page: send the previous reply\'s next_offset.',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Wordfence\\Get_Live_Traffic' => array(
        'description' => 'Reads Wordfence\'s Live Traffic log, newest first: visits, login attempts (successful and failed), lockouts and requests its firewall or blocking rules stopped, as its Live Traffic screen lists them. Optional: `view` ("all" (default), "humans", "crawlers", "registered_users", "google_crawlers", "not_found", "logins", "failed_logins", "locked_out", "blocked", "blocked_by_firewall"), `ip` (one IP address), `username` (the name a login attempt used), `since` and `until` (dates, e.g. 2026-11-20 or 2026-11-20T08:00:00Z), `limit` (1-100, default 20), `offset`. Returns { logging ("all" or "security_only": Wordfence\'s Traffic logging mode; with "security_only" ordinary visits are not logged), view, hits: [{ id, time, ip, location: { country_code, country, region, city } | null, url, referer, user_agent, status_code, visitor ("human" or "bot"), google_crawler, user: { id, display_name } | null, login_username, action, action_description, ip_blocked, firewall, truncated }], offset, limit, next_offset }. Each text is cut at 2,000 characters; `truncated` (only when one was) lists the fields cut. `action` is Wordfence\'s: "loginOK", "loginFailValidUsername", "loginFailInvalidUsername", "logout", "lockedOut", "blocked:waf", "blocked:wordfence" and others; "" for an ordinary request. `firewall` (only on a request the firewall matched) names the rules, their category and the request value they matched; a value that can be a credential (a cookie, a header, a whole request body, a field named like a password, token or key) is masked, and so are secrets in URLs, user agents and login names. A page may hold fewer than `limit` requests, even none, and still have a `next_offset`: Wordfence drops some after reading a page. Wordfence\'s own reader may ask Wordfence\'s servers where an IP is, and whether a claimed Googlebot is real, as its Live Traffic screen does; this tool adds no lookup of its own. Requires Wordfence active and the account Wordfence lets see Live Traffic (manage_options; manage_network on a network).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'view' => array(
                    'type' => 'string',
                    'enum' => array(
                        'all',
                        'humans',
                        'crawlers',
                        'registered_users',
                        'google_crawlers',
                        'not_found',
                        'logins',
                        'failed_logins',
                        'locked_out',
                        'blocked',
                        'blocked_by_firewall',
                    ),
                    'description' => 'Which requests: Wordfence\'s Live Traffic views. "logins" includes logouts; "failed_logins" only failed attempts; "blocked" every block, "blocked_by_firewall" only the firewall\'s. Default "all".',
                ),
                'ip' => array(
                    'type' => 'string',
                    'description' => 'Only requests from this IP address (IPv4 or IPv6).',
                ),
                'username' => array(
                    'type' => 'string',
                    'description' => 'Only login attempts that used this username, exactly.',
                ),
                'since' => array(
                    'type' => 'string',
                    'description' => 'Only requests after this date or date-time, e.g. 2026-11-20 or 2026-11-20T08:00:00Z.',
                ),
                'until' => array(
                    'type' => 'string',
                    'description' => 'Only requests before this date or date-time.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 100,
                    'default' => 20,
                    'description' => 'Requests to return, 1-100.',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'default' => 0,
                    'description' => 'Requests to skip, for the next page: send the previous reply\'s next_offset.',
                ),
            ),
            'required' => array(),
        ),
    ),
);
