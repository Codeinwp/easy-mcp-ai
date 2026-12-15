<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Mail\\Send_Email' => array(
        'description' => 'Sends a plain-text service email (an announcement, a notice, a test that the site\'s mail works) through WordPress\'s wp_mail(), so the site\'s own mail setup sends it. Not for marketing. Required: `subject`, `message` (plain text, no HTML, at most 5000 characters), and at least one recipient: `emails` (addresses), `user_ids` (users of this site), `roles` (every user of this site with that role) or `admin: true` (the site\'s admin email address). One email is sent per recipient, so no recipient sees another\'s address; at most 50 recipients per call, after duplicates are removed. An address that is not a user of this site is sent to only when a person approved this exact call; otherwise the call is refused before anything is sent, naming why. Returns { accepted, not_accepted, recipients: [ { to, from, user_id?, accepted, error? } ], note }. accepted means WordPress handed the email to the site\'s mailer, NOT that it was delivered. When no recipient was accepted, the call is an error. A retry sends again, so do not repeat a call whose recipients were accepted. Off by default; an administrator switches it on.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'subject' => array(
                    'type' => 'string',
                    'description' => 'The subject line, at most 200 characters.',
                ),
                'message' => array(
                    'type' => 'string',
                    'description' => 'The body, in plain text (line breaks are kept; HTML tags are refused), at most 5000 characters.',
                ),
                'emails' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Email addresses. An address of a user of this site counts as that user; any other address needs a person to approve the call.',
                ),
                'user_ids' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'IDs of users of this site (wp_list_users).',
                ),
                'roles' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Role slugs, e.g. ["subscriber"]: every user of this site with that role.',
                ),
                'admin' => array(
                    'type' => 'boolean',
                    'description' => 'When true, also send to the site\'s admin email address (Settings › General).',
                ),
            ),
            'required' => array(
                'subject',
                'message',
            ),
        ),
    ),
);
