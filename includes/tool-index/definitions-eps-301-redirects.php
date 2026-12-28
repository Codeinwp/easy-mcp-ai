<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Eps_301_Redirects\\List_Redirects' => array(
        'description' => 'Lists the redirects of the 301 Redirects plugin, newest first. Optional: `search` (part of a source or target), `enabled` (true or false), `per_page` (1-200, default 20), `page`. Returns { redirects: [{ id, source, source_url, target (where visitors are sent; null when the target post no longer exists), target_post_id (set when the target is a post of this site), code (null while switched off), enabled, hits }], total, page, per_page, total_pages }. When two redirects have the same source, the one with the higher ID runs.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'search' => array(
                    'type' => 'string',
                    'description' => 'Only redirects whose source or target contains this text, in any letter case.',
                ),
                'enabled' => array(
                    'type' => 'boolean',
                    'description' => 'true: only redirects that are switched on. false: only those switched off.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Redirects per page, 1-200.',
                    'default' => 20,
                    'minimum' => 1,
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
    'Easy_MCP_AI\\Tools\\Eps_301_Redirects\\Create_Redirect' => array(
        'description' => 'Creates a redirect in the 301 Redirects plugin: visitors who ask for `source` are sent to `target`. Optional: `code` (301 default, 302, 307), `enabled`. It matches one exact address, so create one redirect for each. Like its own screen, 301 Redirects stores a second redirect for an address that has one (the newest runs) and one that leads back to itself: the redirect is saved and `warnings` says so. Tell the user about every warning. A source that would redirect the home page, the sign-in page or the REST API is refused unless `allow_protected_source` is true. Returns { created: true, redirect: { id, source, source_url, target (where visitors are sent), target_post_id, code, enabled, hits }, warnings }, read back from the plugin. A page cache can keep serving the old page until it is cleared.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'source' => array(
                    'type' => 'string',
                    'description' => 'The address to redirect, as a path from the site\'s address ("/old-page") or a full URL on this site. It matches that whole address only: letter case and a trailing slash do not matter, but a query string must be the same, and there are no wildcards.',
                ),
                'target' => array(
                    'type' => 'string',
                    'description' => 'Where to send visitors: a full URL, a path from the domain root ("/new-page"), or the ID of a post or page. A URL of a post or page of this site is stored as its ID, so the redirect follows it when its address changes.',
                ),
                'code' => array(
                    'type' => 'integer',
                    'description' => '301 (permanent, the default), 302 or 307 (temporary).',
                ),
                'enabled' => array(
                    'type' => 'boolean',
                    'description' => 'false saves the redirect switched off. Default: true.',
                ),
                'allow_protected_source' => array(
                    'type' => 'boolean',
                    'description' => 'true only when the user asked for this exact redirect of the home page, the sign-in page (wp-login.php) or the REST API (/wp-json/, ?rest_route=). Without it, a source that would redirect one of them is refused.',
                ),
            ),
            'required' => array(
                'source',
                'target',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Eps_301_Redirects\\Update_Redirect' => array(
        'description' => 'Changes a redirect of the 301 Redirects plugin, or switches it on or off, and keeps every field not sent. Required: `id` and at least one of `source`, `target`, `code` (301, 302, 307), `enabled`. Switching off loses the code; switching on uses `code`, or 301. As on create, a redirect whose source another one has, or that leads back to itself, is saved and `warnings` says so: tell the user. Leaving a redirect of the home page, the sign-in page or the REST API switched on needs `allow_protected_source: true`. Returns { updated, changed_fields, redirect, warnings }; `updated` is false when the redirect already had these values.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The redirect\'s ID.',
                ),
                'source' => array(
                    'type' => 'string',
                    'description' => 'The address to redirect, as a path from the site\'s address ("/old-page") or a full URL on this site. It matches that whole address only: letter case and a trailing slash do not matter, but a query string must be the same, and there are no wildcards.',
                ),
                'target' => array(
                    'type' => 'string',
                    'description' => 'Where to send visitors: a full URL, a path from the domain root ("/new-page"), or the ID of a post or page. A URL of a post or page of this site is stored as its ID, so the redirect follows it when its address changes.',
                ),
                'code' => array(
                    'type' => 'integer',
                    'description' => '301 (permanent), 302 or 307 (temporary). A redirect that is switched off has no code: send it with `enabled: true`, or 301 is used.',
                ),
                'enabled' => array(
                    'type' => 'boolean',
                    'description' => 'false switches the redirect off, which loses its code; true switches it on.',
                ),
                'allow_protected_source' => array(
                    'type' => 'boolean',
                    'description' => 'true only when the user asked for this exact redirect of the home page, the sign-in page (wp-login.php) or the REST API (/wp-json/, ?rest_route=). Without it, a change that leaves such a redirect switched on is refused.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Eps_301_Redirects\\Delete_Redirects' => array(
        'description' => 'Permanently deletes redirects from the 301 Redirects plugin (it has no trash). Required: `redirect_ids` (1-100 redirect IDs). If any ID names no redirect, the call is refused and nothing is deleted. Returns { deleted: true, count, redirects }, each redirect as it was. To stop a redirect without losing it, switch it off instead.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'redirect_ids' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'minItems' => 1,
                    'maxItems' => 100,
                    'description' => 'IDs of the redirects to delete, 1-100.',
                ),
            ),
            'required' => array(
                'redirect_ids',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Eps_301_Redirects\\List_404s' => array(
        'description' => 'Lists the 404 (page not found) log the 301 Redirects plugin keeps, newest first: the last 50 requests, so a URL that appears often is worth a redirect. Optional: `search` (part of the requested URL), `per_page` (1-200, default 50), `page`. Returns { entries: [{ url (path and query, from the domain root), time (the site\'s time), user_agent }], total, page, per_page, total_pages }. Many entries are scanners looking for files the site never had; those need no redirect. Credentials in a URL are masked.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'search' => array(
                    'type' => 'string',
                    'description' => 'Only requests whose URL contains this text, in any letter case.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Entries per page, 1-200.',
                    'default' => 50,
                    'minimum' => 1,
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
