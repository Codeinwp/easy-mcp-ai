<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Audit\\Audit_List' => array(
        'description' => 'List entries from the MCP audit log: every tool call (reads included), refusals, authentication failures and OAuth authorize/device/refresh events, newest first. Each entry carries the acting user, the credential source (legacy API key or oauth), the OAuth client, the redacted arguments, the result status, the tool duration in milliseconds and the client IP. Filter by free text over tool name and arguments, tool, user, client, source, status, token id or date range. Entries too long together for one reply come as fewer than `limit`, and the reply then begins with `partial`, which names the offset to continue from. Admin only. For before/after snapshots of what a call changed, use wp_history_list with the entry id as audit_id.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'search' => array(
                    'type' => 'string',
                    'description' => 'Free-text match over the tool name and the redacted arguments (case-insensitive substring).',
                ),
                'tool_name' => array(
                    'type' => 'string',
                    'description' => 'Exact tool name, e.g. wp_update_post. Internal events use a leading underscore: _auth_failure, _oauth_authorize, _oauth_device, _oauth_refresh, _api_key_created.',
                ),
                'wp_user_id' => array(
                    'type' => 'integer',
                    'description' => 'WordPress user the credential belongs to; for an _api_key_created row, the user who created the key (its owner is owner_user_id in the arguments).',
                ),
                'oauth_client_id' => array(
                    'type' => 'string',
                ),
                'auth_source' => array(
                    'type' => 'string',
                    'enum' => array(
                        'legacy',
                        'oauth',
                        'unknown',
                    ),
                    'description' => 'legacy = API key, oauth = OAuth 2.1 grant, unknown = rows written before the source was recorded.',
                ),
                'result_status' => array(
                    'type' => 'string',
                    'description' => 'success, error, pending, refused, auth_failure, approval_required, approval_refused, approval_replayed, or an OAuth refresh event name: rotation_recovered, race_refused, reuse_revoked, reuse_revoke_failed.',
                ),
                'token_id' => array(
                    'type' => 'integer',
                    'description' => 'Credential row id. Combine with auth_source: the id is from the API-key table for legacy rows and from the OAuth access-token table for oauth rows.',
                ),
                'since' => array(
                    'type' => 'string',
                    'description' => 'GMT datetime, e.g. 2026-05-01 00:00:00',
                ),
                'until' => array(
                    'type' => 'string',
                ),
                'before_id' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'Snapshot bound for paging: only rows with id <= this value. Omit on the first page; the response returns the before_id it used, pass that back with the next offset so later pages cannot shift when new rows (including this call\'s own audit row) arrive.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 200,
                    'default' => 50,
                ),
                'offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'default' => 0,
                ),
            ),
            'required' => array(),
        ),
    ),
);
