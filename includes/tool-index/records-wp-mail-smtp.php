<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\WP_Mail_SMTP\\Get_Settings' => array(
        'name' => 'wp_mailsmtp_get_settings',
        'category' => 'wp-mail-smtp',
        'annotations' => array(
            'title' => 'WP Mail SMTP: Get Settings',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\WP_Mail_SMTP\\Update_Settings' => array(
        'name' => 'wp_mailsmtp_update_settings',
        'category' => 'wp-mail-smtp',
        'annotations' => array(
            'title' => 'WP Mail SMTP: Update Settings',
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => true,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => true,
    ),
);
