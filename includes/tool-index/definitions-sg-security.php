<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SG_Security\\Get_Status' => array(
        'description' => 'Reads which SiteGround Security protections are on: its site hardening, its login protection and its activity log. No arguments. Returns { version, protections: { each one: true or false }, login: { failed_logins_before_lockout (null: no limit), renamed_login_page (true or false; its address is never returned), allowed_ips (when not empty, only these addresses and ranges reach the login page) }, blocked_so_far: { logins, visits }, activity_log: { recording, not_recording_because, kept_days, oldest_at (UTC) } }. SiteGround Security never writes a failed login to its activity log. Requires SiteGround Security active and an administrator.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SG_Security\\List_Blocked' => array(
        'description' => 'Lists who SiteGround Security keeps out now: addresses locked out of the login page after failed logins ("login_lockout"), addresses blocked from the whole site ("blocked_ip"), and accounts blocked by an administrator, which made them Subscribers ("blocked_user"). Lockouts that have ended are left out. Use it when somebody cannot log in. Optional: `kind`, `ip`, `limit` 1-200 (default 50), `offset` (the previous reply\'s next_offset). Returns { blocked: [{ kind, ip, user_id, user, failed_logins, since (null for a lockout: SiteGround Security keeps only its end), until (UTC; null for a block that does not end) }], next_offset (null on the last page), failed_logins_before_lockout (null: SiteGround Security locks no address out), allowed_ips_only (true: only the addresses allowed in its settings reach the login page, whoever is blocked) }. Requires SiteGround Security active and an administrator.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'kind' => array(
                    'type' => 'string',
                    'enum' => array(
                        'login_lockout',
                        'blocked_ip',
                        'blocked_user',
                    ),
                    'description' => 'Only this kind of block.',
                ),
                'ip' => array(
                    'type' => 'string',
                    'description' => 'Only blocks of this IP address.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 200,
                    'default' => 50,
                    'description' => 'Entries to return, 1-200.',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'default' => 0,
                    'description' => 'Entries to skip: the previous reply\'s next_offset.',
                ),
            ),
            'required' => array(),
        ),
    ),
);
