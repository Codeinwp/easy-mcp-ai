<?php

namespace Easy_MCP_AI\Tools\Forminator;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Field extends Base_Tool {

    use Forminator_Write_Tool;

    public function get_name() {
        return 'wp_forminator_delete_field';
    }

    public function get_description() {
        return 'Deletes one field of a Forminator form and keeps every other field as stored, as deleting it in the Forminator editor followed by Save. Required: `form_id` and `field`, the field\'s element_id' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_forminator_get_form' ) ? ' as wp_forminator_get_form lists them' : '' ) . '. The answers submissions already hold for the field stay in those submissions, as when the editor deletes it. The fields left in its row share the row\'s width equally, as the editor sets it. Returns { changed, form_id, field, rows, also_changed }: field is the deleted field, rows the form\'s rows left. A group field and a field inside a group are refused. Requires Forminator\'s permission to edit forms.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'idempotentHint'  => false,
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
                'field'   => array(
                    'type'        => 'string',
                    'description' => 'The field\'s element_id, e.g. email-1.',
                ),
            ),
            'required'   => array( 'form_id', 'field' ),
        );
    }

    protected function plan( array $form, array $arguments ): array {
        $element_id = $this->field_argument( $arguments );
        $index      = Forminator_Store::require_field( $form, $element_id );
        $fields     = $form['fields'];
        $field      = $fields[ $index ];
        unset( $fields[ $index ] );
        return array(
            'fields'  => array_values( $fields ),
            'rows'    => array( Forminator_Store::text( $field, 'form_id' ) ),
            'reply'   => array( 'field' => Forminator_Store::summary( $field ) ),
            'field'   => $element_id,
            'removed' => true,
        );
    }
}
