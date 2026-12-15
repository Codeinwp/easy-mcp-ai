<?php

namespace Easy_MCP_AI\Tools\Fluentform;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Move_Field extends Base_Tool {

    use Fluentform_Tool;

    public function get_name() {
        return 'wp_fluentform_move_field';
    }

    public function get_description() {
        return 'Moves one field of a Fluent Forms form to another place and keeps every field as stored, as dragging it in the Fluent Forms editor followed by Save. Required: `form_id`, `field`, the field\'s name (its key) or, for a field without one, its uniqElKey' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_fluentform_get_form_fields' ) ? ', as wp_fluentform_get_form_fields lists them' : '' ) . ', and `position`, the place the field takes counting from 1 (1 = the first field). Returns { changed, form_id, field, position, fields, also_changed }: changed is false when the field was already there (nothing is saved). A multi-step form, a container and a field inside a container are refused. Requires Fluent Forms\' permission to manage the form.';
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
                    'description' => 'The field\'s name (its key), or its uniqElKey when it has no name.',
                ),
                'position' => array(
                    'type'        => 'integer',
                    'description' => 'The place the field takes, counting from 1 (1 = the first field, the number of fields = the last).',
                ),
            ),
            'required'   => array( 'form_id', 'field', 'position' ),
        );
    }

    public function precheck( array $arguments ): void {
        $form = Fluentform_Store::require_form( $this->form_id_argument( $arguments ) );
        Fluentform_Store::require_single_step( $form );
        $this->plan( $form, $arguments );
    }

    public function execute( array $arguments ) {
        $form_id = $this->form_id_argument( $arguments );
        $reply   = $this->change_fields(
            $form_id,
            function ( array $form ) use ( $arguments ): array {
                return $this->plan( $form, $arguments );
            }
        );
        $stored = $reply['_stored'] ?? null;
        unset( $reply['_stored'], $reply['_uniq'] );
        if ( is_array( $stored ) ) {
            $at = $stored['fields'][ $reply['position'] - 1 ] ?? null;
            if ( ! is_array( $at ) || Fluentform_Store::key_of( $at ) !== $reply['field']['key'] ) {
                throw new \RuntimeException( sprintf( 'Fluent Forms saved form %d, but field "%s" is not at position %d.' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_fluentform_get_form_fields' ) ? ' Read it with wp_fluentform_get_form_fields.' : '' ), $form_id, $reply['field']['key'], $reply['position'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        return $reply;
    }

    private function plan( array $form, array $arguments ): array {
        $index = Fluentform_Store::require_field( $form, $this->field_argument( $arguments ) );
        $this->validate_required( $arguments, array( 'position' ) );
        $fields   = $form['form_fields']['fields'];
        $position = (int) $this->position_argument( $arguments, count( $fields ), $form['id'] );
        $field    = $fields[ $index ];
        $reply    = array(
            'field'    => Fluentform_Store::summary( $field ),
            'position' => $position,
        );
        if ( $index === $position - 1 ) {
            return array(
                'fields' => null,
                'reply'  => $reply,
            );
        }
        unset( $fields[ $index ] );
        $fields = array_values( $fields );
        array_splice( $fields, $position - 1, 0, array( $field ) );
        return array(
            'fields' => $fields,
            'reply'  => $reply,
        );
    }
}
