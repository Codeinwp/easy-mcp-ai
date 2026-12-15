<?php

namespace Easy_MCP_AI\Tools\Forminator;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Move_Field extends Base_Tool {

    use Forminator_Write_Tool;

    public function get_name() {
        return 'wp_forminator_move_field';
    }

    public function get_description() {
        return 'Moves one field of a Forminator form to another place and keeps every field\'s settings as stored, as dragging it in the Forminator editor followed by Save. Required: `form_id`, `field`, the field\'s element_id' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_forminator_get_form' ) ? ' as wp_forminator_get_form lists them' : '' ) . ', and one of: `position`, the place its own new row takes among the rows outside a group once moved, counting from 1 (1 = the first row); or `row`, a row\'s wrapper_id to join at its end (up to 4 fields a row). Each row the field leaves or joins shares its width equally, as the editor sets it. Returns { changed, form_id, field, rows, also_changed }: changed is false when the field already stands alone at that place, or is already the last of that row (nothing is saved). A group field and a field inside a group are refused. Requires Forminator\'s permission to edit forms.';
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
                'form_id'  => array(
                    'type'        => 'integer',
                    'description' => 'The form ID.',
                ),
                'field'    => array(
                    'type'        => 'string',
                    'description' => 'The field\'s element_id, e.g. email-1.',
                ),
                'position' => array(
                    'type'        => 'integer',
                    'description' => 'The place the field\'s own new row takes among the rows outside a group once moved, counting from 1.',
                ),
                'row'      => array(
                    'type'        => 'string',
                    'description' => 'A row\'s wrapper_id to join, at its end.',
                ),
            ),
            'required'   => array( 'form_id', 'field' ),
        );
    }

    protected function plan( array $form, array $arguments ): array {
        $element_id = $this->field_argument( $arguments );
        $index      = Forminator_Store::require_field( $form, $element_id );
        if ( ! isset( $arguments['position'] ) && ( ! isset( $arguments['row'] ) || '' === $arguments['row'] ) ) {
            throw new \InvalidArgumentException( 'Send `position` for a row of its own, or `row` to join an existing row. ' . Forminator_Store::NOTHING_CHANGED );
        }
        $target = $this->target_argument( $arguments, $form, $element_id );
        $field  = $form['fields'][ $index ];
        if ( self::placed( $form['fields'], $element_id, $target ) ) {
            return array(
                'fields' => null,
                'rows'   => array(),
                'reply'  => array( 'field' => Forminator_Store::summary( $field ) ),
                'field'  => $element_id,
            );
        }
        $from   = Forminator_Store::text( $field, 'form_id' );
        $others = $form['fields'];
        unset( $others[ $index ] );
        $fields = Forminator_Store::place( array_values( $others ), $field, $target['position'], $target['row'] );
        $moved  = (array) self::stored_field( $fields, $element_id );
        return array(
            'fields' => $fields,
            'rows'   => array( $from, Forminator_Store::text( $moved, 'form_id' ) ),
            'reply'  => array( 'field' => Forminator_Store::summary( $moved ) ),
            'field'  => $element_id,
            'target' => $target,
        );
    }
}
