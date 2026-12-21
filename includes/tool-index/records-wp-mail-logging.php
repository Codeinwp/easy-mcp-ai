<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\WP_Mail_Logging\\List_Emails' => array(
        'name' => 'wp_mail_logging_list_emails',
        'category' => 'wp-mail-logging',
        'annotations' => array(
            'title' => 'WP Mail Logging: List Emails',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
    'Easy_MCP_AI\\Tools\\WP_Mail_Logging\\Get_Email' => array(
        'name' => 'wp_mail_logging_get_email',
        'category' => 'wp-mail-logging',
        'annotations' => array(
            'title' => 'WP Mail Logging: Get Email',
            'readOnlyHint' => true,
            'destructiveHint' => false,
            'openWorldHint' => false,
        ),
        'default_off' => false,
        'capability' => null,
        'requires' => array(),
        'static' => false,
    ),
);
