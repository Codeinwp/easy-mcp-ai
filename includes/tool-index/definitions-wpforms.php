<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\WPForms\\Get_Form_Fields' => array(
        'description' => 'Reads the fields of a WPForms form as WPForms stores them, and the field types this site can add. Required: `form_id`, the number in the form\'s shortcode [wpforms id="..."]. Returns { form_id, title, status, fields, field_types }: fields is in the form\'s order, each with its position (from 1), its id (WPForms numbers fields from 0), type, label and stored settings, and for a dropdown, multiple choice or checkboxes field its choices with their positions and defaults; field_types gives each type\'s name in the WPForms builder. With `type`, or `field_id` for one of the form\'s fields, the reply also has `settings`: every setting that type or field takes, each with its kind, its value now (a new field\'s, with `type`) and the values it accepts. Requires the capability WPForms requires to manage forms (manage_options by default).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'form_id' => array(
                    'type' => 'integer',
                    'description' => 'The form ID.',
                ),
                'type' => array(
                    'type' => 'string',
                    'description' => 'A field type, such as text or select, to also list the settings a new field of it takes.',
                ),
                'field_id' => array(
                    'type' => 'integer',
                    'description' => 'One of the form\'s fields, to also list the settings it takes. Not with type.',
                ),
            ),
            'required' => array(
                'form_id',
            ),
        ),
    ),
);
