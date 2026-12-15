<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Users\\Get_User' => array(
        'description' => 'Gets a WordPress user by ID. Pass `user_id` = 0 to get the currently authenticated user. Returns { id, username, name (display name), first_name, last_name, email, roles (array), description, registered_date (ISO 8601), url (website), slug (user_nicename), nickname, locale, link (author posts URL), capabilities (every capability the user has, from roles and grants), extra_capabilities (the user\'s own capability map: role names and direct grants), user_registered (UTC, "Y-m-d H:i:s"), user_status, and on multisite spam and deleted (booleans) }. The password hash and activation key are never returned. Always requests full edit-context data: for the caller\'s own account, or when the caller is an administrator, the complete field set above is returned; requesting another user\'s data without sufficient capability fails with a 403 error rather than returning a partial/subset response.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'user_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the user to retrieve. Use 0 to get the current user.',
                ),
            ),
            'required' => array(
                'user_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Users\\Create_User' => array(
        'description' => 'Creates a new WordPress user. Required: `username`, `email`, `password`. Optional: `first_name`, `last_name`, `roles` (array of role slugs, e.g. ["editor"] — default is the site\'s `default_role`, typically "subscriber"), `name` (display name), `nickname`, `slug` (user_nicename; refused when another user has it), `url` (website), `description` (biography; WordPress keeps the HTML it allows in a biography), `user_registered` (UTC "Y-m-d H:i:s"; default now), `rich_editing` (boolean), `send_email` (boolean, default false: WordPress emails the new user a link to set a password and notifies the site admin, as wp-admin\'s "Send the new user an email" does). Returns { id, username, email, roles, new_user_notification }. Usernames and emails must be unique across the site; duplicate username or email triggers an error. The password is stored hashed and never returned. Creating a user with an administrator-level role, or one that can publish scripts or create accounts (Editor, by default), is the kind of call the site\'s approval switch pauses (when it is on and nothing in the approval settings exempts it).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'username' => array(
                    'type' => 'string',
                    'description' => 'The username for the new user.',
                ),
                'email' => array(
                    'type' => 'string',
                    'description' => 'The email address for the new user.',
                ),
                'password' => array(
                    'type' => 'string',
                    'description' => 'The password for the new user.',
                ),
                'first_name' => array(
                    'type' => 'string',
                    'description' => 'The first name for the new user.',
                ),
                'last_name' => array(
                    'type' => 'string',
                    'description' => 'The last name for the new user.',
                ),
                'roles' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Array of roles to assign to the new user. Assigning ANY role requires the caller to hold `promote_users`; assigning the `administrator` role specifically also requires `manage_options`. Requests missing the required capability are rejected.',
                ),
                'name' => array(
                    'type' => 'string',
                    'description' => 'The display name (REST `name`). Default: the username.',
                ),
                'nickname' => array(
                    'type' => 'string',
                    'description' => 'The nickname. Default: the username.',
                ),
                'slug' => array(
                    'type' => 'string',
                    'description' => 'The URL-friendly name (REST `slug`, the users-table user_nicename). Default: derived from the username. Refused when another user already has it, rather than letting WordPress store a suffixed variant.',
                ),
                'url' => array(
                    'type' => 'string',
                    'description' => 'The user\'s website URL.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'Biographical info. WordPress filters it with kses, so the HTML it allows in a biography is kept.',
                ),
                'user_registered' => array(
                    'type' => 'string',
                    'description' => 'Registration date and time in UTC, "Y-m-d H:i:s". Default: now.',
                ),
                'rich_editing' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the visual editor is enabled for the user. Default: enabled.',
                ),
                'send_email' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'When true, WordPress sends its new-user notification after creating the user: the user gets a link to set a password, the site admin gets a new-user notice. Neither is sent by default.',
                ),
            ),
            'required' => array(
                'username',
                'email',
                'password',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Users\\Delete_User' => array(
        'description' => 'Deletes a WordPress user by ID. Required: `user_id`, and EITHER `reassign` (the user ID to transfer the deleted user\'s posts and links to) OR `delete_content: true` (delete the user\'s posts and links with the account, as WordPress does when no one inherits them). Omitting both is refused. Single site: the account is removed permanently. Multisite (super admins only, as in WordPress): without `network`, the user is removed from THIS site (their posts here reassigned or deleted, the network account kept); with `network: true` (needs manage_network_users, and `delete_content: true` — WordPress deletes the user\'s posts on every site and cannot reassign them), the account is deleted from the whole network; super admins cannot be deleted that way. Deletion is immediate and irreversible (no trash for users). Returns { deleted, previous: { id, name, email }, scope ("account", "site" or "network"), content ("reassigned" or "deleted"), reassigned_to }. On multisite, if a plugin keeps the user a member of this site, the call is an error naming what already happened to their content. Cannot delete the current authenticated user or the last admin.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'user_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the user to delete.',
                ),
                'reassign' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the user to reassign the deleted user\'s posts and links to. Required unless delete_content is true.',
                ),
                'delete_content' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'When true (and `reassign` is omitted), the user\'s posts and links are deleted with the account instead of being reassigned (REST reassign=false; WP-CLI\'s user delete without --reassign).',
                ),
                'network' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Multisite only: delete the account from the whole network, which deletes the user\'s posts and links on every site. Needs a super admin with manage_network_users, and delete_content: true; cannot be combined with reassign.',
                ),
            ),
            'required' => array(
                'user_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Users\\Get_User_Meta' => array(
        'description' => 'Reads user meta for a given user. Required: `user_id`. Optional: `key` (single key — omit to fetch all meta), `single` (boolean, default true — when true returns a single value; when false returns an array of values for the key). Returns { user_id, key, value } for one key, or { user_id, meta, withheld_keys } for all meta, where `withheld_keys` (sorted) names every key the policy left out of `meta`, so an omission is never silent. Users can read their own meta without edit_users. Auth-sensitive keys (session_tokens, _password_reset_key, _application_passwords, two-factor secrets such as a TOTP seed or backup codes, etc.) and the role keys ({prefix}capabilities, {prefix}user_level) are blocked for all callers including administrators; in the all-meta read, `_`-prefixed keys are also withheld from callers without manage_options unless the `easy_mcp_ai_user_meta_readable_protected_keys` filter lists them.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'user_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the user to read meta for.',
                ),
                'key' => array(
                    'type' => 'string',
                    'description' => 'Optional single meta key. Omit to fetch all readable meta.',
                ),
                'single' => array(
                    'type' => 'boolean',
                    'description' => 'Only applies when `key` is provided. When true (default) returns a single value; when false returns an array of values for the key. Ignored when `key` is omitted (all meta is returned in that case).',
                    'default' => true,
                ),
            ),
            'required' => array(
                'user_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Users\\Update_User_Meta' => array(
        'description' => 'Updates a user meta key/value. Required: `user_id`, `key`, `value`. Optional: `mode` ("update", the default, replaces the value with update_user_meta(); "add" appends one more row for the key with add_user_meta(), even when the key already exists), `value_format` ("plaintext", the default, stores `value` as sent; "json" decodes `value` as JSON first, so an object or array is stored as an array). Returns { updated: bool, user_id, key, mode, changed: bool, unchanged: bool, meta_id (add mode only) }: `changed` is whether the stored rows differ afterwards; `unchanged` is true when the key already held exactly this value, so nothing was written — `updated: false` with `unchanged: false` means WordPress refused the write, or a plugin answered it as done and stored nothing (`notice` then says so). Users can update their own meta. Auth-sensitive keys are blocked for everyone, and so is a key with a character outside printable ASCII (an accented letter, a full-width form) or a backslash: the database compares keys ignoring accents and width, and WordPress strips a backslash before storing the key, so either could reach a protected key. Writes to a protected key require manage_options (additional admin-only allowlist via `easy_mcp_ai_user_meta_writable_protected_keys` filter): any `_`-prefixed key, and any other key WordPress reports as protected for user meta that no plugin or theme rule claims. WordPress\'s own per-key check applies on top: a key a plugin or theme registered with its own permission rule (an auth callback or auth_user_meta filter) is refused when that rule does not let this account change it, administrators and allowlisted keys included. A Pods field Pods keeps outside the meta rows (a relationship or file field other than a simple list\'s, or any other field of a pod with table storage) is refused: the write would leave Pods reading the old value.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'user_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the user to update meta for.',
                ),
                'key' => array(
                    'type' => 'string',
                    'description' => 'The meta key to update.',
                ),
                'value' => array(
                    'type' => 'string',
                    'description' => 'The new value for the meta key. For booleans use "1" / "0" (WordPress meta storage semantics); numbers are also accepted as strings. With value_format "json", a JSON document (e.g. {"a":1} or [1,2]) that is decoded before it is stored.',
                ),
                'mode' => array(
                    'type' => 'string',
                    'enum' => array(
                        'update',
                        'add',
                    ),
                    'default' => 'update',
                    'description' => '"update" (default) replaces the value (update_user_meta()). "add" appends a new row for the key (add_user_meta() with unique false), keeping any rows already there.',
                ),
                'value_format' => array(
                    'type' => 'string',
                    'enum' => array(
                        'plaintext',
                        'json',
                    ),
                    'default' => 'plaintext',
                    'description' => '"plaintext" (default) stores `value` as sent. "json" decodes `value` as JSON and stores the result (an object becomes an associative array); invalid JSON is refused.',
                ),
            ),
            'required' => array(
                'user_id',
                'key',
                'value',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Users\\Delete_User_Meta' => array(
        'description' => 'Deletes user meta. Required: `user_id`, `key`. Optional: `value` (deletes only matching rows). Returns { deleted: bool, user_id, key, value_provided: bool }. If a plugin stops the delete (a `delete_user_metadata` filter returning true, which makes WordPress answer true and keep the rows), the call is an error. Users can delete their own meta; deleting another user\'s meta requires the `edit_user` capability for that user. Auth-sensitive keys blocked, and so is a key with a character outside printable ASCII (an accented letter, a full-width form) or a backslash: the database compares keys ignoring accents and width, and WordPress strips a backslash before matching the key, so either could reach a protected key. Protected keys (any `_`-prefixed key, and any other key WordPress reports as protected for user meta that no plugin or theme rule claims) require admin + per-key allowlist. WordPress\'s own per-key check applies on top: a key a plugin or theme registered with its own permission rule (an auth callback or auth_user_meta filter) is refused when that rule does not let this account delete it, administrators and allowlisted keys included. A Pods field Pods keeps outside the meta rows (a relationship or file field other than a simple list\'s, or any other field of a pod with table storage) is refused: deleting the rows would leave Pods reading the old value.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'user_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the user to delete meta for.',
                ),
                'key' => array(
                    'type' => 'string',
                    'description' => 'The meta key to delete.',
                ),
                'value' => array(
                    'type' => 'string',
                    'description' => 'Optional. When provided, only meta rows matching this value are deleted. For booleans use "1" / "0" (WordPress meta storage semantics); numbers are also accepted as strings. WordPress removes backslashes before it matches (`C:\\dir` matches a stored `C:dir`), so a value of one backslash is refused: it would read as empty. Caution: a value another plugin wrote as a native false is stored as an empty string, so "0" will not match it — and passing an empty string here deletes EVERY row for the key, not just the empty-valued one.',
                ),
            ),
            'required' => array(
                'user_id',
                'key',
            ),
        ),
    ),
);
