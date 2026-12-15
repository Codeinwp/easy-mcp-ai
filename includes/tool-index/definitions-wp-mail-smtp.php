<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\WP_Mail_SMTP\\Update_Settings' => array(
        'description' => 'Changes WP Mail SMTP\'s settings, the ones its own `wp wp-mail-smtp option set` command changes, stored the same way. Send only what changes, as groups: `mail` (from_email, from_name, mailer, return_path, from_email_force, from_name_force), `general` (do_not_send: true stops every email the site sends) and one object per mailer with its settings, e.g. { "mail": { "mailer": "smtp" }, "smtp": { "host": "smtp.example.com", "port": 587, "encryption": "tls", "auth": true, "user": "me", "pass": "…" } }. A password or API key is write-only: it is never returned or logged. Every setting sent is checked first, and a call with one refused changes nothing: a setting WP Mail SMTP does not list, a value of the wrong type or outside its allowed values, text WP Mail SMTP would store differently (spaces at the ends, tags), or a setting a constant in wp-config.php sets. Gmail, Outlook, Zoho and Amazon SES sign in through wp-admin and cannot be set up here. Returns { updated, changed, unchanged, settings } where `settings` is what wp_mailsmtp_get_settings returns; updated is false, with a notice, when every value sent was already stored. Requires WP Mail SMTP 4.9 or later and the capability WP Mail SMTP needs to save its settings; on a network whose WP Mail SMTP settings are network-wide, a super admin.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'mail' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s mail settings to change.',
                    'properties' => array(
                        'from_email' => array(
                            'type' => 'string',
                            'description' => 'From email address.',
                        ),
                        'from_name' => array(
                            'type' => 'string',
                            'description' => 'From name.',
                        ),
                        'mailer' => array(
                            'type' => 'string',
                            'description' => 'The mailer that sends the site\'s email; mail is PHP\'s own. Send its settings in its group in the same call.',
                            'enum' => array(
                                'mail',
                                'smtp',
                                'sendgrid',
                                'mailgun',
                                'postmark',
                                'sendlayer',
                                'resend',
                                'smtpcom',
                                'smtp2go',
                                'sparkpost',
                                'mailjet',
                                'mailersend',
                                'brevo',
                                'elasticemail',
                                'mandrill',
                            ),
                        ),
                        'return_path' => array(
                            'type' => 'boolean',
                            'description' => 'Set the Return-Path to the From email, so bounces come back to it.',
                        ),
                        'from_email_force' => array(
                            'type' => 'boolean',
                            'description' => 'Use the From email for every email, whatever a plugin sets.',
                        ),
                        'from_name_force' => array(
                            'type' => 'boolean',
                            'description' => 'Use the From name for every email, whatever a plugin sets.',
                        ),
                    ),
                ),
                'general' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s general settings to change.',
                    'properties' => array(
                        'do_not_send' => array(
                            'type' => 'boolean',
                            'description' => 'true stops every email the site sends.',
                        ),
                        'hide_am_notifications' => array(
                            'type' => 'boolean',
                            'description' => 'Hide WP Mail SMTP\'s product notifications.',
                        ),
                    ),
                ),
                'smtp' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s smtp settings to change.',
                    'properties' => array(
                        'host' => array(
                            'type' => 'string',
                            'description' => 'SMTP server host name.',
                        ),
                        'port' => array(
                            'type' => 'integer',
                            'description' => 'SMTP port, e.g. 587, 465 or 25.',
                        ),
                        'encryption' => array(
                            'type' => 'string',
                            'description' => 'Encryption.',
                            'enum' => array(
                                'none',
                                'ssl',
                                'tls',
                            ),
                        ),
                        'autotls' => array(
                            'type' => 'boolean',
                            'description' => 'Use TLS when the server offers it.',
                        ),
                        'auth' => array(
                            'type' => 'boolean',
                            'description' => 'Whether the server needs a user name and password.',
                        ),
                        'user' => array(
                            'type' => 'string',
                            'description' => 'SMTP user name.',
                        ),
                        'pass' => array(
                            'type' => 'string',
                            'description' => 'SMTP password. Write-only: never returned.',
                        ),
                    ),
                ),
                'sendgrid' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s sendgrid settings to change.',
                    'properties' => array(
                        'api_key' => array(
                            'type' => 'string',
                            'description' => 'SendGrid API key. Write-only.',
                        ),
                        'domain' => array(
                            'type' => 'string',
                            'description' => 'Optional sending domain.',
                        ),
                    ),
                ),
                'mailgun' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s mailgun settings to change.',
                    'properties' => array(
                        'api_key' => array(
                            'type' => 'string',
                            'description' => 'Mailgun API key. Write-only.',
                        ),
                        'domain' => array(
                            'type' => 'string',
                            'description' => 'Mailgun sending domain.',
                        ),
                        'region' => array(
                            'type' => 'string',
                            'description' => 'Mailgun region.',
                            'enum' => array(
                                'US',
                                'EU',
                            ),
                        ),
                    ),
                ),
                'postmark' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s postmark settings to change.',
                    'properties' => array(
                        'api_key' => array(
                            'type' => 'string',
                            'description' => 'Postmark server API token. Write-only.',
                        ),
                        'message_stream' => array(
                            'type' => 'string',
                            'description' => 'Optional message stream.',
                        ),
                    ),
                ),
                'sendlayer' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s sendlayer settings to change.',
                    'properties' => array(
                        'api_key' => array(
                            'type' => 'string',
                            'description' => 'SendLayer API key. Write-only.',
                        ),
                    ),
                ),
                'resend' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s resend settings to change.',
                    'properties' => array(
                        'api_key' => array(
                            'type' => 'string',
                            'description' => 'Resend API key. Write-only.',
                        ),
                    ),
                ),
                'smtpcom' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s smtpcom settings to change.',
                    'properties' => array(
                        'api_key' => array(
                            'type' => 'string',
                            'description' => 'SMTP.com API key. Write-only.',
                        ),
                        'channel' => array(
                            'type' => 'string',
                            'description' => 'SMTP.com sender channel name.',
                        ),
                    ),
                ),
                'smtp2go' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s smtp2go settings to change.',
                    'properties' => array(
                        'api_key' => array(
                            'type' => 'string',
                            'description' => 'SMTP2GO API key. Write-only.',
                        ),
                    ),
                ),
                'sparkpost' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s sparkpost settings to change.',
                    'properties' => array(
                        'api_key' => array(
                            'type' => 'string',
                            'description' => 'SparkPost API key. Write-only.',
                        ),
                        'region' => array(
                            'type' => 'string',
                            'description' => 'SparkPost region.',
                            'enum' => array(
                                'US',
                                'EU',
                            ),
                        ),
                    ),
                ),
                'mailjet' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s mailjet settings to change.',
                    'properties' => array(
                        'api_key' => array(
                            'type' => 'string',
                            'description' => 'Mailjet API key. Write-only.',
                        ),
                        'secret_key' => array(
                            'type' => 'string',
                            'description' => 'Mailjet secret key. Write-only.',
                        ),
                    ),
                ),
                'mailersend' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s mailersend settings to change.',
                    'properties' => array(
                        'api_key' => array(
                            'type' => 'string',
                            'description' => 'MailerSend API key. Write-only.',
                        ),
                        'pro_plan' => array(
                            'type' => 'boolean',
                            'description' => 'Whether the MailerSend account is on a paid plan.',
                        ),
                    ),
                ),
                'brevo' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s brevo settings to change.',
                    'properties' => array(
                        'api_key' => array(
                            'type' => 'string',
                            'description' => 'Brevo (formerly Sendinblue) API key. Write-only.',
                        ),
                        'domain' => array(
                            'type' => 'string',
                            'description' => 'Optional sending domain.',
                        ),
                    ),
                ),
                'elasticemail' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s elasticemail settings to change.',
                    'properties' => array(
                        'api_key' => array(
                            'type' => 'string',
                            'description' => 'Elastic Email API key. Write-only.',
                        ),
                    ),
                ),
                'mandrill' => array(
                    'type' => 'object',
                    'description' => 'WP Mail SMTP\'s mandrill settings to change.',
                    'properties' => array(
                        'api_key' => array(
                            'type' => 'string',
                            'description' => 'Mandrill API key. Write-only.',
                        ),
                    ),
                ),
            ),
            'required' => array(),
        ),
    ),
);
