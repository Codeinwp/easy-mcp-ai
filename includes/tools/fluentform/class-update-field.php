<?php

namespace Easy_MCP_AI\Tools\Fluentform;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Field extends Base_Tool {

    use Fluentform_Tool;

    public function get_name() {
        return 'wp_fluentform_update_field';
    }

    public function get_description() {
        return 'Changes one field of a Fluent Forms form and keeps everything not sent, as editing the field in the Fluent Forms editor followed by Save. ' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_ability_fluentform_update_form_fields' ) ? 'Fluent Forms\' own fluentform/update-form-fields ability rebuilds every field from the list it is sent and resets settings the list does not carry; this tool changes one field only. ' : '' ) . 'Required: `form_id` and `field`, the field\'s name (its key) or, for a field without one, its uniqElKey' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_fluentform_get_form_fields' ) ? ', as wp_fluentform_get_form_fields lists them' : '' ) . '; then `settings` and/or `attributes`, objects laid over the field\'s own key by key: an object is merged into the stored one, anything else (text, a number, a list such as advanced_options) replaces it. Examples: { "settings": { "label": "Work email", "validation_rules": { "required": { "value": true } } } }, { "attributes": { "placeholder": "you@example.com" } }. Renaming the field (attributes.name) keeps its stored answers under the old name; a name another field has is refused. Returns { changed, form_id, field, fields, also_changed }: changed is false when the field already held every value sent (nothing is saved), and also_changed lists what Fluent Forms\' own save changed besides, as paths. A multi-step form, a container and a field inside a container are refused. Requires Fluent Forms\' permission to manage the form.';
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
                'form_id'    => array(
                    'type'        => 'integer',
                    'description' => 'The form ID.',
                ),
                'field'      => array(
                    'type'        => 'string',
                    'description' => 'The field\'s name (its key), or its uniqElKey when it has no name.',
                ),
                'settings'   => array(
                    'type'        => 'object',
                    'description' => 'Keys of the field\'s settings to set, merged into the stored settings.',
                ),
                'attributes' => array(
                    'type'        => 'object',
                    'description' => 'Keys of the field\'s attributes to set (placeholder, value, class, name), merged into the stored attributes.',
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
        $stored = $reply['_stored'] ?? null;
        unset( $reply['_stored'], $reply['_uniq'] );
        if ( is_array( $stored ) ) {
            $this->require_stored( $form_id, $stored, $arguments, $reply );
        }
        return $reply;
    }

    private function plan( array $form, array $arguments ): array {
        $key        = $this->field_argument( $arguments );
        $settings   = $this->object_argument( $arguments, 'settings' );
        $attributes = $this->object_argument( $arguments, 'attributes' );
        if ( array() === $settings && array() === $attributes ) {
            throw new \InvalidArgumentException( 'Send `settings` and/or `attributes` with the keys to change. ' . Fluentform_Store::NOTHING_CHANGED );
        }
        $index  = Fluentform_Store::require_field( $form, $key );
        $fields = $form['form_fields']['fields'];
        $field  = $fields[ $index ];
        if ( array_key_exists( 'name', $attributes ) ) {
            $name = $attributes['name'];
            if ( ! is_string( $name ) || '' === trim( $name ) ) {
                throw new \InvalidArgumentException( 'attributes.name must be non-empty text: it is the key the field\'s answers are stored under. ' . Fluentform_Store::NOTHING_CHANGED );
            }
            $others = $fields;
            unset( $others[ $index ] );
            if ( $name !== ( $field['attributes']['name'] ?? null ) && in_array( $name, Fluentform_Store::names( $others ), true ) ) {
                throw new \InvalidArgumentException( sprintf( 'Form %d already has a field named "%s"; Fluent Forms refuses two fields with one name. %s', $form['id'], $name, Fluentform_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $changed = $field;
        if ( array() !== $settings ) {
            $changed['settings'] = Fluentform_Store::merge( is_array( $field['settings'] ?? null ) ? $field['settings'] : array(), $settings, 'settings' );
        }
        if ( array() !== $attributes ) {
            $changed['attributes'] = Fluentform_Store::merge( is_array( $field['attributes'] ?? null ) ? $field['attributes'] : array(), $attributes, 'attributes' );
        }
        $reply = array( 'field' => Fluentform_Store::summary( $changed ) );
        if ( $changed === $field ) {
            return array(
                'fields' => null,
                'reply'  => $reply,
            );
        }
        $fields[ $index ] = $changed;
        return array(
            'fields' => $fields,
            'reply'  => $reply,
        );
    }

    private function require_stored( int $form_id, array $stored, array $arguments, array $reply ): void {
        $key   = $reply['field']['key'];
        $field = null;
        foreach ( $stored['fields'] ?? array() as $candidate ) {
            if ( is_array( $candidate ) && Fluentform_Store::key_of( $candidate ) === $key ) {
                $field = $candidate;
                break;
            }
        }
        $missing = new \stdClass();
        $leaves  = Fluentform_Store::leaves( $this->object_argument( $arguments, 'settings' ), 'settings' )
            + Fluentform_Store::leaves( $this->object_argument( $arguments, 'attributes' ), 'attributes' );
        foreach ( $leaves as $path => $sent ) {
            $now = null === $field ? $missing : Fluentform_Store::at( $field, $path, $missing );
            if ( $now === $missing || ! Fluentform_Store::same_value( $sent, $now ) ) {
                throw new \RuntimeException( sprintf( 'Fluent Forms saved form %d, but field "%s" holds %s at %s, not %s as sent.' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_fluentform_get_form_fields' ) ? ' Read it with wp_fluentform_get_form_fields.' : '' ), $form_id, $key, $now === $missing ? 'nothing' : wp_json_encode( $now ), $path, wp_json_encode( $sent ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }
}
