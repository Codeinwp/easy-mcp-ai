<?php

namespace Easy_MCP_AI\Tools\Fluentform;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Add_Field extends Base_Tool {

    use Fluentform_Tool;

    const REFUSED_ELEMENTS = array( 'container', 'form_step' );

    public function get_name() {
        return 'wp_fluentform_add_field';
    }

    public function get_description() {
        return 'Adds one field to a Fluent Forms form and keeps every other field as stored, as dragging an element into the Fluent Forms editor followed by Save. Required: `form_id` and `element`, Fluent Forms\' element name: input_text, input_email, textarea, input_number, select, input_radio, input_checkbox, input_date, phone, input_url, input_name, address, custom_html, section_break, and the others its editor offers' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_fluentform_get_form_fields' ) ? ' (wp_fluentform_get_form_fields shows the elements a form uses)' : '' ) . '. Optional: `settings` and `attributes`, laid over the element\'s defaults (e.g. { "settings": { "label": "Company" }, "attributes": { "name": "company" } }), and `position`, the place the field takes counting from 1 (default: after the last field). Without attributes.name the field gets the element\'s default name, numbered when the form already has it; a name another field has is refused. Returns { changed, form_id, field, position, fields, also_changed }. A multi-step form, a conversational form, and the container and step elements are refused. Requires Fluent Forms\' permission to manage the form.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => false,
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
                'element'    => array(
                    'type'        => 'string',
                    'description' => 'Fluent Forms\' element name, e.g. input_text, input_email, textarea, select, input_checkbox.',
                ),
                'settings'   => array(
                    'type'        => 'object',
                    'description' => 'Settings laid over the element\'s defaults (label, placeholder, validation_rules, advanced_options).',
                ),
                'attributes' => array(
                    'type'        => 'object',
                    'description' => 'Attributes laid over the element\'s defaults (name, placeholder, value, class).',
                ),
                'position'   => array(
                    'type'        => 'integer',
                    'description' => 'The place the field takes, counting from 1. Default: after the last field.',
                ),
            ),
            'required'   => array( 'form_id', 'element' ),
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
        foreach ( $stored['fields'] ?? array() as $index => $field ) {
            if ( is_array( $field ) && ( $field['uniqElKey'] ?? null ) === $uniq ) {
                if ( $index + 1 !== $reply['position'] ) {
                    throw new \RuntimeException( sprintf( 'Fluent Forms saved form %d with the new %s field at position %d, not %d as planned.' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_fluentform_get_form_fields' ) ? ' Read it with wp_fluentform_get_form_fields.' : '' ), $form_id, (string) $arguments['element'], $index + 1, $reply['position'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                $reply['field'] = Fluentform_Store::summary( $field );
                return $reply;
            }
        }
        throw new \RuntimeException( sprintf( 'Fluent Forms saved form %d without the new %s field.' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_fluentform_get_form_fields' ) ? ' Read it with wp_fluentform_get_form_fields.' : '' ), $form_id, (string) $arguments['element'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private function plan( array $form, array $arguments ): array {
        $this->validate_required( $arguments, array( 'element' ) );
        $element = $arguments['element'];
        if ( ! is_string( $element ) || '' === $element ) {
            throw new \InvalidArgumentException( 'element must be Fluent Forms\' element name, e.g. input_text. ' . Fluentform_Store::NOTHING_CHANGED );
        }
        if ( in_array( $element, self::REFUSED_ELEMENTS, true ) ) {
            throw new \InvalidArgumentException( sprintf( 'This tool does not add a %s: it changes how the form\'s other fields are laid out. Add it in the Fluent Forms editor. %s', $element, Fluentform_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( $form['conversational'] ) {
            throw new \InvalidArgumentException( sprintf( 'Form %d is a conversational form, whose fields also carry a screen design. Add the field in the Fluent Forms editor. %s', $form['id'], Fluentform_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $settings   = $this->object_argument( $arguments, 'settings' );
        $attributes = $this->object_argument( $arguments, 'attributes' );
        $fields     = $form['form_fields']['fields'];
        $position   = $this->position_argument( $arguments, count( $fields ) + 1, $form['id'] ) ?? count( $fields ) + 1;
        $names      = Fluentform_Store::names( $fields );
        if ( array_key_exists( 'name', $attributes ) ) {
            if ( ! is_string( $attributes['name'] ) || '' === trim( $attributes['name'] ) ) {
                throw new \InvalidArgumentException( 'attributes.name must be non-empty text: it is the key the field\'s answers are stored under. ' . Fluentform_Store::NOTHING_CHANGED );
            }
            if ( in_array( $attributes['name'], $names, true ) ) {
                throw new \InvalidArgumentException( sprintf( 'Form %d already has a field named "%s"; Fluent Forms refuses two fields with one name. %s', $form['id'], $attributes['name'], Fluentform_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $field = Fluentform_Store::new_field( $element, $attributes, $settings );
        if ( null === $field ) {
            throw new \InvalidArgumentException( sprintf( 'Fluent Forms has no element "%s" it lets be added on this site (an unknown element, or one switched off, such as a captcha without keys). %s', $element, Fluentform_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $name = $field['attributes']['name'] ?? null;
        if ( ! array_key_exists( 'name', $attributes ) && is_string( $name ) && '' !== $name && in_array( $name, $names, true ) ) {
            $count = 1;
            while ( in_array( $name . '_' . $count, $names, true ) ) {
                ++$count;
            }
            $field['attributes']['name'] = $name . '_' . $count;
        }
        array_splice( $fields, $position - 1, 0, array( $field ) );
        return array(
            'fields' => array_values( $fields ),
            'reply'  => array(
                'field'    => Fluentform_Store::summary( $field ),
                'position' => $position,
                '_uniq'    => (string) ( $field['uniqElKey'] ?? '' ),
            ),
        );
    }
}
