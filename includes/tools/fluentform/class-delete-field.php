<?php

namespace Easy_MCP_AI\Tools\Fluentform;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Field extends Base_Tool {

    use Fluentform_Tool;

    public function get_name() {
        return 'wp_fluentform_delete_field';
    }

    public function get_description() {
        return 'Deletes one field of a Fluent Forms form and keeps every other field as stored, as deleting it in the Fluent Forms editor followed by Save. Required: `form_id` and `field`, the field\'s name (its key) or, for a field without one, its uniqElKey' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_fluentform_get_form_fields' ) ? ', as wp_fluentform_get_form_fields lists them' : '' ) . '. The answers entries already hold for the field stay in those entries, as when the editor deletes it, but the form no longer shows them against a field. Returns { changed, form_id, field, fields, also_changed }: field is the deleted field, fields the form\'s fields left. A multi-step form, a container and a field inside a container are refused. Requires Fluent Forms\' permission to manage the form.';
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
                    'description' => 'The field\'s name (its key), or its uniqElKey when it has no name.',
                ),
            ),
            'required'   => array( 'form_id', 'field' ),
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
        $stored = $reply['_stored'] ?? array();
        $uniq   = $reply['_uniq'] ?? '';
        unset( $reply['_stored'], $reply['_uniq'] );
        foreach ( $stored['fields'] ?? array() as $field ) {
            if ( is_array( $field ) && ( ( '' !== $uniq && ( $field['uniqElKey'] ?? null ) === $uniq ) || Fluentform_Store::key_of( $field ) === $reply['field']['key'] ) ) {
                throw new \RuntimeException( sprintf( 'Fluent Forms saved form %d, but it still holds field "%s".' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_fluentform_get_form_fields' ) ? ' Read it with wp_fluentform_get_form_fields.' : '' ), $form_id, $reply['field']['key'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        return $reply;
    }

    private function plan( array $form, array $arguments ): array {
        $index  = Fluentform_Store::require_field( $form, $this->field_argument( $arguments ) );
        $fields = $form['form_fields']['fields'];
        $field  = $fields[ $index ];
        unset( $fields[ $index ] );
        return array(
            'fields' => array_values( $fields ),
            'reply'  => array(
                'field' => Fluentform_Store::summary( $field ),
                '_uniq' => (string) ( $field['uniqElKey'] ?? '' ),
            ),
        );
    }
}
