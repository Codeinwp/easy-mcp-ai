<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Avada_Forms\\List_Forms' => array(
        'description' => 'Lists the forms of Avada Forms (Avada › Forms) this account may edit, newest first. Optional: `page` (from 1) and `per_page` (1 to 100, default 20). Returns { forms, total, page, pages }, each form { id, title, status, fields, shortcode }: fields is the number of fields with a name, and the shortcode is the Avada Form element a page embeds it with. Requires Avada\'s permission to edit forms.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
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
    'Easy_MCP_AI\\Tools\\Avada_Forms\\Get_Form' => array(
        'description' => 'Reads an Avada form as Avada stores it. Required: `form_id`. Returns { form_id, title, status, shortcode, fields, settings, setting_sections, field_types }. fields lists every element in the order the form shows it, each { position, type, name, label, params }: name is the key its answers are stored under and how the other Avada form tools name it (the notice and the submit button are named notice and submit; a field saved without a name has name "" and is named by its type while it is the only one), params every parameter as stored, with options as { label, value, selected } rows and base64 texts decoded. settings is the form\'s settings (submission, notifications, confirmation, appearance, privacy), repeaters as rows; setting_sections lists the keys Avada offers by section. field_types lists the types a field can be added as, with their parameters and the values a choice parameter takes. Requires Avada\'s permission to edit the form.',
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
);
