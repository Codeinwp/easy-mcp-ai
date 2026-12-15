<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Redirection\\List_Redirects' => array(
        'description' => 'Lists redirects managed by the Redirection plugin. Optional: `search` (part of the source URL), `target` (part of the destination), `group_id`, `status` ("enabled" or "disabled"), `action_type`, `orderby`, `direction`, `per_page` (5-200, default 25), `page` (1-based). Returns { redirects: [{ id, source, match_type, action_type, code, target, title, group_id, position, enabled, regex, ignore_case, ignore_trailing_slash, query_handling, hits, last_access }], total, page, per_page, total_pages }. `target` is null for match types other than "url"; those carry `action_data` instead. Requires the Redirection plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'search' => array(
                    'type' => 'string',
                    'description' => 'Part of the source URL to match (substring, case-insensitive).',
                ),
                'target' => array(
                    'type' => 'string',
                    'description' => 'Part of the destination to match (substring).',
                ),
                'group_id' => array(
                    'type' => 'integer',
                    'description' => 'Only redirects in this group (ids from wp_redirection_list_groups).',
                ),
                'status' => array(
                    'type' => 'string',
                    'enum' => array(
                        'enabled',
                        'disabled',
                    ),
                    'description' => 'Only enabled or only disabled redirects.',
                ),
                'action_type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'url',
                        'error',
                        'nothing',
                        'random',
                        'pass',
                    ),
                    'description' => 'Only redirects with this action: url (redirect to a URL), error (answer an HTTP error), nothing, random (a random post), pass (serve the target without redirecting).',
                ),
                'orderby' => array(
                    'type' => 'string',
                    'enum' => array(
                        'id',
                        'source',
                        'last_count',
                        'last_access',
                        'position',
                    ),
                    'description' => 'Sort field. Default: id.',
                ),
                'direction' => array(
                    'type' => 'string',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                    'description' => 'Sort direction. Default: desc.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Redirects per page, 5-200 (Redirection\'s own limits).',
                    'default' => 25,
                    'minimum' => 5,
                    'maximum' => 200,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number, starting at 1.',
                    'default' => 1,
                    'minimum' => 1,
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Redirection\\Get_Redirect' => array(
        'description' => 'Gets one redirect from the Redirection plugin. Required: `id` (from wp_redirection_list_redirects). Returns { redirect: { id, source, match_type, action_type, code, target, title, group_id, position, enabled, regex, ignore_case, ignore_trailing_slash, query_handling, hits, last_access } }; a match type other than "url" also carries `action_data`. Refused when no redirect has that id. Requires the Redirection plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The redirect id.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Redirection\\Create_Redirect' => array(
        'description' => 'Creates a redirect in the Redirection plugin, matched on the URL path. Required: `source` (the path to redirect from, e.g. "/old-page"; Redirection stores it as its own editor does: a URL on another site becomes a match on that domain). Optional: `action_type` ("url" default: redirect to `target`; "pass": serve `target` without redirecting; "error": answer an HTTP error; "random": a random post; "nothing"), `target` (required for url and pass, e.g. "/new-page" or "https://example.com/"), `code` (url/random: 301 default, 302, 303, 304, 307, 308; error: 404 default, 410, 400, 401, 403, 418, 451, 500-504), `group_id` (default: Redirection\'s default group; see wp_redirection_list_groups), `title`, `regex` (source is a regular expression), `ignore_case`, `ignore_trailing_slash`, `query_handling` ("exact", "ignore", "pass"; unset uses Redirection\'s defaults), `position` (unset or 0: last in the group). Redirection\'s own rules apply: like its editor, it stores a redirect whose source another redirect already uses (the first one runs) and one whose target is its own source. A source that would redirect the home page, the sign-in page or the REST API is refused unless `allow_protected_source` is true. Returns { created: true, redirect: { id, source, action_type, code, target, group_id, enabled, … } }, read back from Redirection. Requires the Redirection plugin active with its setup finished.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'source' => array(
                    'type' => 'string',
                    'description' => 'Path to redirect from, e.g. "/old-page". With regex true, a regular expression. Redirection stores it as its own editor does.',
                ),
                'action_type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'url',
                        'pass',
                        'error',
                        'random',
                        'nothing',
                    ),
                    'description' => 'url: redirect to target. pass: serve target without redirecting. error: answer the HTTP error in code. random: a random post. nothing: do nothing (stops later redirects matching).',
                ),
                'target' => array(
                    'type' => 'string',
                    'description' => 'Where to send the visitor, for action_type url or pass: a path such as "/new-page" or a full URL.',
                ),
                'code' => array(
                    'type' => 'integer',
                    'description' => 'HTTP code. url/random: 301, 302, 303, 304, 307 or 308. error: 400, 401, 403, 404, 410, 418, 451, 500, 501, 502, 503 or 504. Not used by pass or nothing.',
                ),
                'group_id' => array(
                    'type' => 'integer',
                    'description' => 'Group id from wp_redirection_list_groups.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'A note describing the redirect.',
                ),
                'regex' => array(
                    'type' => 'boolean',
                    'description' => 'Whether source is a regular expression.',
                ),
                'ignore_case' => array(
                    'type' => 'boolean',
                    'description' => 'Match the source regardless of letter case.',
                ),
                'ignore_trailing_slash' => array(
                    'type' => 'boolean',
                    'description' => 'Match the source with or without a trailing slash.',
                ),
                'query_handling' => array(
                    'type' => 'string',
                    'enum' => array(
                        'exact',
                        'ignore',
                        'pass',
                    ),
                    'description' => 'Query parameters: exact (must match), ignore (any query matches), pass (any query matches and is passed on to the target).',
                ),
                'position' => array(
                    'type' => 'integer',
                    'description' => 'Order within the group; lower runs first. Unset or 0: Redirection puts the new redirect last.',
                    'minimum' => 0,
                ),
                'allow_protected_source' => array(
                    'type' => 'boolean',
                    'description' => 'true only when the user asked for this exact redirect of the home page, the sign-in page (wp-login.php) or the REST API (/wp-json/, ?rest_route=). Without it, a source that would redirect one of them is refused.',
                ),
            ),
            'required' => array(
                'source',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Redirection\\Update_Redirect' => array(
        'description' => 'Updates a redirect in the Redirection plugin. Only the fields you send change; every other field keeps its value. Required: `id`. Optional: `source`, `action_type`, `target`, `code`, `group_id`, `title` ("" clears it), `regex`, `ignore_case`, `ignore_trailing_slash`, `query_handling`, `position`, `enabled` (false switches the redirect off without deleting it), `allow_protected_source` (needed to switch on, or change anything but the title or position of, a redirect whose source would redirect the home page, the sign-in page or the REST API). `target` can only be changed on redirects whose match_type is "url". Returns { updated, changed_fields, redirect }, read back from Redirection; `updated: false` means the redirect already had those values. Requires the Redirection plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The redirect id (from wp_redirection_list_redirects).',
                ),
                'source' => array(
                    'type' => 'string',
                    'description' => 'Path to redirect from, e.g. "/old-page". With regex true, a regular expression. Redirection stores it as its own editor does.',
                ),
                'action_type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'url',
                        'pass',
                        'error',
                        'random',
                        'nothing',
                    ),
                    'description' => 'url: redirect to target. pass: serve target without redirecting. error: answer the HTTP error in code. random: a random post. nothing: do nothing (stops later redirects matching).',
                ),
                'target' => array(
                    'type' => 'string',
                    'description' => 'Where to send the visitor, for action_type url or pass: a path such as "/new-page" or a full URL.',
                ),
                'code' => array(
                    'type' => 'integer',
                    'description' => 'HTTP code. url/random: 301, 302, 303, 304, 307 or 308. error: 400, 401, 403, 404, 410, 418, 451, 500, 501, 502, 503 or 504. Not used by pass or nothing.',
                ),
                'group_id' => array(
                    'type' => 'integer',
                    'description' => 'Group id from wp_redirection_list_groups.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'A note describing the redirect. An empty string clears it.',
                ),
                'regex' => array(
                    'type' => 'boolean',
                    'description' => 'Whether source is a regular expression.',
                ),
                'ignore_case' => array(
                    'type' => 'boolean',
                    'description' => 'Match the source regardless of letter case.',
                ),
                'ignore_trailing_slash' => array(
                    'type' => 'boolean',
                    'description' => 'Match the source with or without a trailing slash.',
                ),
                'query_handling' => array(
                    'type' => 'string',
                    'enum' => array(
                        'exact',
                        'ignore',
                        'pass',
                    ),
                    'description' => 'Query parameters: exact (must match), ignore (any query matches), pass (any query matches and is passed on to the target).',
                ),
                'position' => array(
                    'type' => 'integer',
                    'description' => 'Order within the group; lower runs first.',
                    'minimum' => 0,
                ),
                'allow_protected_source' => array(
                    'type' => 'boolean',
                    'description' => 'true only when the user asked for this exact redirect of the home page, the sign-in page (wp-login.php) or the REST API (/wp-json/, ?rest_route=). Without it, a source that would redirect one of them is refused, and so is switching on, or changing anything but the title or position of, a redirect that has one.',
                ),
                'enabled' => array(
                    'type' => 'boolean',
                    'description' => 'true switches the redirect on, false switches it off.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Redirection\\Delete_Redirects' => array(
        'description' => 'Permanently deletes redirects from the Redirection plugin (there is no trash). Required: `redirect_ids` (redirect ids from wp_redirection_list_redirects, at most 100). Every id is checked first: if any names no redirect, the call is refused and nothing is deleted. To stop a redirect without losing it, use wp_redirection_update_redirect with enabled: false. Returns { deleted: true, count, redirects: [{ id, source, target }] }. Requires the Redirection plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'redirect_ids' => array(
                    'type' => 'array',
                    'description' => 'Ids of the redirects to delete (1-100). Duplicates are ignored.',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'minItems' => 1,
                    'maxItems' => 100,
                ),
            ),
            'required' => array(
                'redirect_ids',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Redirection\\List_Groups' => array(
        'description' => 'Lists the Redirection plugin\'s redirect groups. Every redirect belongs to one group; use a group\'s `id` as `group_id` in wp_redirection_create_redirect. No arguments. Returns { groups: [{ id, name, redirects (count), enabled, module, default }], total }. An empty list with a `note` means Redirection\'s setup was never finished, and no redirect can be created until it is. Requires the Redirection plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Redirection\\List_404s' => array(
        'description' => 'Lists the 404 (page not found) log the Redirection plugin keeps, newest first. Optional: `search` (part of the requested URL), `ip`, `group_by` ("url", "ip" or "agent": one row per value with its hit count, most frequent first — use group_by "url" to find the broken URLs worth redirecting), `orderby` ("url" or "ip"; with group_by only "count"), `direction`, `per_page` (5-200, default 25), `page` (1-based). Returns { entries: [{ id, url, created, created_time, ip, agent, referrer, http_code, request_method }], total, page, per_page, total_pages }, or with group_by { groups: [{ value, count }], group_by, total, … }. `ip` is empty unless IP logging is on in Redirection\'s options. Requires the Redirection plugin active with 404 logging on.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'search' => array(
                    'type' => 'string',
                    'description' => 'Part of the requested URL to match (substring).',
                ),
                'ip' => array(
                    'type' => 'string',
                    'description' => 'Only requests from this IP address.',
                ),
                'group_by' => array(
                    'type' => 'string',
                    'enum' => array(
                        'url',
                        'ip',
                        'agent',
                    ),
                    'description' => 'One row per URL, IP or user agent with its hit count.',
                ),
                'orderby' => array(
                    'type' => 'string',
                    'enum' => array(
                        'url',
                        'ip',
                        'count',
                    ),
                    'description' => 'Sort field. Default: newest first, or most frequent first with group_by. With group_by only "count" is accepted; without it, "url" or "ip".',
                ),
                'direction' => array(
                    'type' => 'string',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                    'description' => 'Sort direction. Default: desc.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Rows per page, 5-200 (Redirection\'s own limits).',
                    'default' => 25,
                    'minimum' => 5,
                    'maximum' => 200,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number, starting at 1.',
                    'default' => 1,
                    'minimum' => 1,
                ),
            ),
            'required' => array(),
        ),
    ),
);
