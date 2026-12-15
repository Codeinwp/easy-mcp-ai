<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Forminator\\List_Forms' => array(
        'description' => 'Lists Forminator forms (not polls or quizzes), newest first, as Forminator › Forms lists them. Optional: `status` (publish or draft; default both), `page` (from 1) and `per_page` (1 to 100, default 20). Returns { forms, total, page, pages }, each form { id, title, status, fields, shortcode }: fields is the number of fields, and the shortcode is what a page embeds. Requires Forminator\'s permission to edit forms.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'status' => array(
                    'type' => 'string',
                    'enum' => array(
                        'publish',
                        'draft',
                    ),
                    'description' => 'Only forms with this status. Default: both.',
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'The page, from 1. Default 1.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Forms per page, 1 to 100. Default 20.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Forminator\\Get_Form' => array(
        'description' => 'Reads a Forminator form as Forminator stores it: its rows in the order the form shows them, each field with every setting (element_id, the key its answers are stored under; type; field_label; required, which Forminator\'s editor saves as the text "true" or "false" (a form made from one of its templates holds true or false until then); placeholder; options; and the rest), and the form\'s settings (submission behaviour, messages, layout). Required: `form_id`. Returns { form_id, title, status, shortcode, rows, settings }: each row { position, row, parent_group, fields }, position counting from 1 the rows outside a group (the place the other Forminator field tools take), row its wrapper_id. Requires Forminator\'s permission to edit forms.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'form_id' => array(
                    'type' => 'integer',
                    'description' => 'The form ID.',
                ),
            ),
            'required' => array(
                'form_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Forminator\\Add_Field' => array(
        'description' => 'Adds one field to a Forminator form and keeps every other field as stored, as dragging a field into the Forminator editor followed by Save. Required: `form_id` and `type`, Forminator\'s field type: text, textarea, email, phone, name, address, number, url, date, time, select, radio, checkbox, consent, gdprcheckbox, upload, hidden, html, section, page-break, captcha, and the others its editor offers. Optional: `settings`, laid over Forminator\'s defaults for the type, in the form Forminator stores them (e.g. { "field_label": "I agree", "required": "true" }; yes or no settings are the text "true" or "false"; a consent field is required by default), and where it goes: `position`, a new row of its own at that place counting from 1 (default: a new last row), or `row`, a row\'s wrapper_id to join (up to 4 fields a row). The field gets the element_id type-N, N one more than the highest such number any field ID of the form holds. Returns { changed, form_id, field, rows, also_changed }. Group, Stripe and PayPal fields are refused. Requires Forminator\'s permission to edit forms.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'form_id' => array(
                    'type' => 'integer',
                    'description' => 'The form ID.',
                ),
                'type' => array(
                    'type' => 'string',
                    'description' => 'Forminator\'s field type, e.g. text, email, textarea, select, checkbox, consent.',
                ),
                'settings' => array(
                    'type' => 'object',
                    'description' => 'Settings laid over Forminator\'s defaults for the type (field_label, required, placeholder, description, options).',
                ),
                'position' => array(
                    'type' => 'integer',
                    'description' => 'A new row of its own at this place, counting from 1. Default: a new last row.',
                ),
                'row' => array(
                    'type' => 'string',
                    'description' => 'A row\'s wrapper_id to join, at its end, instead of a new row.',
                ),
            ),
            'required' => array(
                'form_id',
                'type',
            ),
        ),
    ),
);
