<?php

namespace Easy_MCP_AI\Tools\Fluentform;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Form_Fields extends Base_Tool {

    use Fluentform_Tool;

    public function get_name() {
        return 'wp_fluentform_get_form_fields';
    }

    public function get_description() {
        return 'Reads every field of a Fluent Forms form in the shape Fluent Forms stores it: each field\'s element, attributes (its name, the key its answers are stored under), settings (label, placeholder, validation rules such as Required, options), editor options and uniqElKey, in the form\'s order. Required: `form_id`. Returns { form_id, title, status, multi_step, conversational, fields, submit_button }, where each field also carries `position` (from 1) and `key` (its name, or its uniqElKey when it has none), the name the other Fluent Forms field tools take. A container lists the fields of its columns under `columns`. Requires Fluent Forms\' permission to manage the form.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'form_id' => array(
                    'type'        => 'integer',
                    'description' => 'The form ID.',
                ),
            ),
            'required'   => array( 'form_id' ),
        );
    }

    public function execute( array $arguments ) {
        $form   = Fluentform_Store::require_form( $this->form_id_argument( $arguments ) );
        $fields = array();
        foreach ( $form['form_fields']['fields'] as $index => $field ) {
            if ( is_array( $field ) ) {
                $fields[] = array(
                    'position' => $index + 1,
                    'key'      => Fluentform_Store::key_of( $field ),
                ) + $field;
            }
        }
        return array(
            'form_id'        => $form['id'],
            'title'          => $form['title'],
            'status'         => $form['status'],
            'multi_step'     => ! empty( $form['form_fields']['stepsWrapper'] ),
            'conversational' => $form['conversational'],
            'fields'         => $fields,
            'submit_button'  => isset( $form['form_fields']['submitButton'] ) && is_array( $form['form_fields']['submitButton'] ) ? $form['form_fields']['submitButton'] : new \stdClass(),
        );
    }
}
