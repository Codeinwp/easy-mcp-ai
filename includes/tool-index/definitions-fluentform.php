<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Fluentform\\Get_Form_Fields' => array(
        'description' => 'Reads every field of a Fluent Forms form in the shape Fluent Forms stores it: each field\'s element, attributes (its name, the key its answers are stored under), settings (label, placeholder, validation rules such as Required, options), editor options and uniqElKey, in the form\'s order. Required: `form_id`. Returns { form_id, title, status, multi_step, conversational, fields, submit_button }, where each field also carries `position` (from 1) and `key` (its name, or its uniqElKey when it has none), the name the other Fluent Forms field tools take. A container lists the fields of its columns under `columns`. Requires Fluent Forms\' permission to manage the form.',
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
