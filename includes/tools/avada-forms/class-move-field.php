<?php

namespace Easy_MCP_AI\Tools\Avada_Forms;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Move_Field extends Base_Tool {

    use Avada_Forms_Field_Tool;

    public function get_name() {
        return 'wp_avada_move_field';
    }

    public function get_description() {
        return 'Moves one field of an Avada form right before or after another field, into that field\'s column, keeping the moved field as stored, as dragging it in Avada\'s form builder followed by Save. Required: `form_id`, `field`, the name of the field to move' . ( Post_Type_Tool_Hint::may_describe( 'wp_avada_get_form' ) ? ' as wp_avada_get_form lists it' : '' ) . ' (notice and submit name those), and `before` or `after`, the name of the field it goes next to. Returns { changed, form_id, field, fields }: changed is false when the field already stands there (nothing is saved). Requires Avada\'s permission to edit the form in its builder.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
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
                'field'   => array(
                    'type'        => 'string',
                    'description' => 'The name of the field to move, or notice or submit; a field saved without a name: its type, while it is the only one.',
                ),
                'before'  => array(
                    'type'        => 'string',
                    'description' => 'The name of the field it goes right before.',
                ),
                'after'   => array(
                    'type'        => 'string',
                    'description' => 'The name of the field it goes right after.',
                ),
            ),
            'required'   => array( 'form_id', 'field' ),
        );
    }

    protected function plan( array $form, array $entries, array $elements, array $arguments ): array {
        $field   = $this->field_argument( $arguments );
        $entry   = Avada_Forms_Store::require_entry( $form, $entries, $field );
        self::require_in_column( $entry );
        $target  = $this->place_argument( $arguments, $form, $entries, $entry['position'] );
        $start   = $entry['item']['start'];
        $end     = $entry['item']['end'];
        $content = $form['content'];
        $moved   = substr( $content, $start, $end - $start );
        if ( $target === $start || $target === $end ) {
            $planned = null;
        } elseif ( $target < $start ) {
            $planned = substr( $content, 0, $target ) . $moved . substr( $content, $target, $start - $target ) . substr( $content, $end );
        } else {
            $planned = substr( $content, 0, $start ) . substr( $content, $end, $target - $end ) . $moved . substr( $content, $target );
        }
        return array(
            'content' => $planned,
            'field'   => $field,
            'reply'   => array(),
        );
    }
}
