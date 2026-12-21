<?php

namespace Easy_MCP_AI\Tools\Avada_Forms;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Field extends Base_Tool {

    use Avada_Forms_Field_Tool;

    public function get_name() {
        return 'wp_avada_delete_field';
    }

    public function get_description() {
        return 'Removes one field from an Avada form and keeps everything else as stored, as deleting it in Avada\'s form builder followed by Save. Required: `form_id` and `field`, the name of the field' . ( Post_Type_Tool_Hint::may_describe( 'wp_avada_get_form' ) ? ' as wp_avada_get_form lists it' : '' ) . ' (notice and submit name those). Entries already submitted keep the field\'s answers. Returns { changed, form_id, removed, fields }. Requires Avada\'s permission to edit the form in its builder.';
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
                    'description' => 'The name of the field to remove, or notice or submit; a field saved without a name: its type, while it is the only one.',
                ),
            ),
            'required'   => array( 'form_id', 'field' ),
        );
    }

    protected function plan( array $form, array $entries, array $elements, array $arguments ): array {
        $entry = Avada_Forms_Store::require_entry( $form, $entries, $this->field_argument( $arguments ) );
        return array(
            'content' => substr( $form['content'], 0, $entry['item']['start'] ) . substr( $form['content'], $entry['item']['end'] ),
            'field'   => null,
            'reply'   => array( 'removed' => Avada_Forms_Store::describe( $entry, $elements ) ),
        );
    }
}
