<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Contact_Form_7\\List_Forms' => array(
        'description' => 'Lists the contact forms of the Contact Form 7 plugin. Optional: `search` (words in the title), `orderby` (ID, title, date, modified; default ID), `order` (ASC or DESC; default ASC), `per_page` (1-100, default 20), `page` (1-based). Returns { forms: [{ id, title, slug, locale, hash, shortcode }], total, page, per_page, total_pages }. `shortcode` is what places the form in a page or post. Read one form\'s fields, mail and messages with wp_cf7_get_form. Requires the Contact Form 7 plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'search' => array(
                    'type' => 'string',
                    'description' => 'Words to find in the form title.',
                ),
                'orderby' => array(
                    'type' => 'string',
                    'enum' => array(
                        'ID',
                        'title',
                        'date',
                        'modified',
                    ),
                    'description' => 'Sort field. Default: ID.',
                ),
                'order' => array(
                    'type' => 'string',
                    'enum' => array(
                        'ASC',
                        'DESC',
                    ),
                    'description' => 'Sort direction. Default: ASC.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Forms per page, 1-100.',
                    'default' => 20,
                    'minimum' => 1,
                    'maximum' => 100,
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
    'Easy_MCP_AI\\Tools\\Contact_Form_7\\Get_Form' => array(
        'description' => 'Gets one contact form of the Contact Form 7 plugin, in the shape wp_cf7_update_form takes. Required: `id` (from wp_cf7_list_forms). Returns { form: { id, title, slug, locale, shortcode, form, fields, mail, mail_2, messages, additional_settings } }: `form` is the template (form-tags such as [text* your-name] and HTML), `fields` the form-tags Contact Form 7 parsed from it, `mail` and `mail_2` the two emails (subject, sender, recipient, body, additional_headers, attachments, use_html, exclude_blank; mail_2 also active), `messages` the texts shown to visitors by message id, `additional_settings` one "name: value" per line. Requires the Contact Form 7 plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The contact form id.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Contact_Form_7\\Create_Form' => array(
        'description' => 'Creates a contact form in the Contact Form 7 plugin. Every field is optional: what you leave out comes from Contact Form 7\'s default form (name, email, subject and message fields; an email to the site admin; the standard messages). Optional: `title`, `locale`, `form` (the template with form-tags), `mail`, `mail_2`, `messages`, `additional_settings`. In `mail`, `mail_2` and `messages`, only the keys you send replace the defaults. Returns { created: true, form, config_errors }: `form` as wp_cf7_get_form returns it, including the `shortcode` that places it in a page; `config_errors` lists the problems Contact Form 7\'s own configuration check found (e.g. an invalid sender), empty when there are none. Requires the Contact Form 7 plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'title' => array(
                    'type' => 'string',
                    'description' => 'Form title, shown in wp-admin and in the shortcode.',
                ),
                'locale' => array(
                    'type' => 'string',
                    'description' => 'Language of the form, e.g. "en_US" or "de_DE".',
                ),
                'form' => array(
                    'type' => 'string',
                    'description' => 'The whole form template: Contact Form 7 form-tags such as [text* your-name], [email* your-email], [textarea your-message] and [submit "Send"], with HTML around them. Replaces the stored template.',
                ),
                'mail' => array(
                    'type' => 'object',
                    'description' => 'The email sent when the form is submitted. Only the keys you send change; the others keep their values.',
                    'properties' => array(
                        'subject' => array(
                            'type' => 'string',
                            'description' => 'Subject line; mail-tags such as [your-subject] are filled in.',
                        ),
                        'sender' => array(
                            'type' => 'string',
                            'description' => 'From, e.g. "[_site_title] <wordpress@example.com>".',
                        ),
                        'recipient' => array(
                            'type' => 'string',
                            'description' => 'To: one or more addresses, comma-separated.',
                        ),
                        'body' => array(
                            'type' => 'string',
                            'description' => 'Message body with mail-tags such as [your-name] and [your-message].',
                        ),
                        'additional_headers' => array(
                            'type' => 'string',
                            'description' => 'Extra headers, one per line, e.g. "Reply-To: [your-email]".',
                        ),
                        'attachments' => array(
                            'type' => 'string',
                            'description' => 'File form-tags or paths to attach, one per line.',
                        ),
                        'use_html' => array(
                            'type' => 'boolean',
                            'description' => 'Send as HTML.',
                        ),
                        'exclude_blank' => array(
                            'type' => 'boolean',
                            'description' => 'Leave out lines whose mail-tags are empty.',
                        ),
                    ),
                ),
                'mail_2' => array(
                    'type' => 'object',
                    'description' => 'The optional second email, e.g. an autoresponder to the visitor; send active: true to switch it on. Only the keys you send change.',
                    'properties' => array(
                        'active' => array(
                            'type' => 'boolean',
                            'description' => 'Whether Mail (2) is sent.',
                        ),
                        'subject' => array(
                            'type' => 'string',
                            'description' => 'Subject line; mail-tags such as [your-subject] are filled in.',
                        ),
                        'sender' => array(
                            'type' => 'string',
                            'description' => 'From, e.g. "[_site_title] <wordpress@example.com>".',
                        ),
                        'recipient' => array(
                            'type' => 'string',
                            'description' => 'To: one or more addresses, comma-separated.',
                        ),
                        'body' => array(
                            'type' => 'string',
                            'description' => 'Message body with mail-tags such as [your-name] and [your-message].',
                        ),
                        'additional_headers' => array(
                            'type' => 'string',
                            'description' => 'Extra headers, one per line, e.g. "Reply-To: [your-email]".',
                        ),
                        'attachments' => array(
                            'type' => 'string',
                            'description' => 'File form-tags or paths to attach, one per line.',
                        ),
                        'use_html' => array(
                            'type' => 'boolean',
                            'description' => 'Send as HTML.',
                        ),
                        'exclude_blank' => array(
                            'type' => 'boolean',
                            'description' => 'Leave out lines whose mail-tags are empty.',
                        ),
                    ),
                ),
                'messages' => array(
                    'type' => 'object',
                    'description' => 'Texts shown to visitors, by message id, e.g. {"mail_sent_ok": "Thank you!", "validation_error": "Please check the fields."}. Read the ids and current texts with wp_cf7_get_form. Only the ids you send change.',
                ),
                'additional_settings' => array(
                    'type' => 'string',
                    'description' => 'Additional settings, one "name: value" per line, e.g. "subscribers_only: true". Replaces the stored settings.',
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Contact_Form_7\\Update_Form' => array(
        'description' => 'Updates a contact form of the Contact Form 7 plugin. Only what you send changes. Required: `id` (from wp_cf7_list_forms). Optional: `title`, `locale`, `form` (the whole template; replaces it), `mail`, `mail_2`, `messages` (in these three only the keys you send change, e.g. mail: {"recipient": "sales@example.com"} keeps the subject and body), `additional_settings` (replaces them). Read the form first with wp_cf7_get_form to edit its template. Returns { updated, changed_fields, form, config_errors }, read back from Contact Form 7; `updated: false` means the form already had these values. `config_errors` lists the problems Contact Form 7\'s own configuration check found; it runs on a save, so a call that would store what the form already holds saves nothing and has no `config_errors`. Requires the Contact Form 7 plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The contact form id (from wp_cf7_list_forms).',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'Form title, shown in wp-admin and in the shortcode.',
                ),
                'locale' => array(
                    'type' => 'string',
                    'description' => 'Language of the form, e.g. "en_US" or "de_DE".',
                ),
                'form' => array(
                    'type' => 'string',
                    'description' => 'The whole form template: Contact Form 7 form-tags such as [text* your-name], [email* your-email], [textarea your-message] and [submit "Send"], with HTML around them. Replaces the stored template.',
                ),
                'mail' => array(
                    'type' => 'object',
                    'description' => 'The email sent when the form is submitted. Only the keys you send change; the others keep their values.',
                    'properties' => array(
                        'subject' => array(
                            'type' => 'string',
                            'description' => 'Subject line; mail-tags such as [your-subject] are filled in.',
                        ),
                        'sender' => array(
                            'type' => 'string',
                            'description' => 'From, e.g. "[_site_title] <wordpress@example.com>".',
                        ),
                        'recipient' => array(
                            'type' => 'string',
                            'description' => 'To: one or more addresses, comma-separated.',
                        ),
                        'body' => array(
                            'type' => 'string',
                            'description' => 'Message body with mail-tags such as [your-name] and [your-message].',
                        ),
                        'additional_headers' => array(
                            'type' => 'string',
                            'description' => 'Extra headers, one per line, e.g. "Reply-To: [your-email]".',
                        ),
                        'attachments' => array(
                            'type' => 'string',
                            'description' => 'File form-tags or paths to attach, one per line.',
                        ),
                        'use_html' => array(
                            'type' => 'boolean',
                            'description' => 'Send as HTML.',
                        ),
                        'exclude_blank' => array(
                            'type' => 'boolean',
                            'description' => 'Leave out lines whose mail-tags are empty.',
                        ),
                    ),
                ),
                'mail_2' => array(
                    'type' => 'object',
                    'description' => 'The optional second email, e.g. an autoresponder to the visitor; send active: true to switch it on. Only the keys you send change.',
                    'properties' => array(
                        'active' => array(
                            'type' => 'boolean',
                            'description' => 'Whether Mail (2) is sent.',
                        ),
                        'subject' => array(
                            'type' => 'string',
                            'description' => 'Subject line; mail-tags such as [your-subject] are filled in.',
                        ),
                        'sender' => array(
                            'type' => 'string',
                            'description' => 'From, e.g. "[_site_title] <wordpress@example.com>".',
                        ),
                        'recipient' => array(
                            'type' => 'string',
                            'description' => 'To: one or more addresses, comma-separated.',
                        ),
                        'body' => array(
                            'type' => 'string',
                            'description' => 'Message body with mail-tags such as [your-name] and [your-message].',
                        ),
                        'additional_headers' => array(
                            'type' => 'string',
                            'description' => 'Extra headers, one per line, e.g. "Reply-To: [your-email]".',
                        ),
                        'attachments' => array(
                            'type' => 'string',
                            'description' => 'File form-tags or paths to attach, one per line.',
                        ),
                        'use_html' => array(
                            'type' => 'boolean',
                            'description' => 'Send as HTML.',
                        ),
                        'exclude_blank' => array(
                            'type' => 'boolean',
                            'description' => 'Leave out lines whose mail-tags are empty.',
                        ),
                    ),
                ),
                'messages' => array(
                    'type' => 'object',
                    'description' => 'Texts shown to visitors, by message id, e.g. {"mail_sent_ok": "Thank you!", "validation_error": "Please check the fields."}. Read the ids and current texts with wp_cf7_get_form. Only the ids you send change.',
                ),
                'additional_settings' => array(
                    'type' => 'string',
                    'description' => 'Additional settings, one "name: value" per line, e.g. "subscribers_only: true". Replaces the stored settings.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Contact_Form_7\\Delete_Form' => array(
        'description' => 'Permanently deletes a contact form of the Contact Form 7 plugin (there is no trash). Pages that place it with its shortcode show a "not found" notice instead. Required: `id` (from wp_cf7_list_forms). Returns { deleted: true, form: { id, title } }; if a plugin stops the delete, the call is an error. Requires the Contact Form 7 plugin active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The contact form id (from wp_cf7_list_forms).',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
);
