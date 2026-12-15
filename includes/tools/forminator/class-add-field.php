<?php

namespace Easy_MCP_AI\Tools\Forminator;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Add_Field extends Base_Tool {

    use Forminator_Write_Tool;

    const REFUSED_TYPES = array( 'group', 'stripe', 'stripe-ocs', 'paypal' );

    const ZERO_WHEN_HIDDEN = array( 'calculation', 'number', 'slider', 'radio', 'currency', 'select', 'checkbox' );

    public function get_name() {
        return 'wp_forminator_add_field';
    }

    public function get_description() {
        return 'Adds one field to a Forminator form and keeps every other field as stored, as dragging a field into the Forminator editor followed by Save. Required: `form_id` and `type`, Forminator\'s field type: text, textarea, email, phone, name, address, number, url, date, time, select, radio, checkbox, consent, gdprcheckbox, upload, hidden, html, section, page-break, captcha, and the others its editor offers. Optional: `settings`, laid over Forminator\'s defaults for the type, in the form Forminator stores them (e.g. { "field_label": "I agree", "required": "true" }; yes or no settings are the text "true" or "false"; a consent field is required by default), and where it goes: `position`, a new row of its own at that place counting from 1 (default: a new last row), or `row`, a row\'s wrapper_id to join (up to 4 fields a row). The field gets the element_id type-N, N one more than the highest such number any field ID of the form holds. Returns { changed, form_id, field, rows, also_changed }. Group, Stripe and PayPal fields are refused. Requires Forminator\'s permission to edit forms.';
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
                'form_id'  => array(
                    'type'        => 'integer',
                    'description' => 'The form ID.',
                ),
                'type'     => array(
                    'type'        => 'string',
                    'description' => 'Forminator\'s field type, e.g. text, email, textarea, select, checkbox, consent.',
                ),
                'settings' => array(
                    'type'        => 'object',
                    'description' => 'Settings laid over Forminator\'s defaults for the type (field_label, required, placeholder, description, options).',
                ),
                'position' => array(
                    'type'        => 'integer',
                    'description' => 'A new row of its own at this place, counting from 1. Default: a new last row.',
                ),
                'row'      => array(
                    'type'        => 'string',
                    'description' => 'A row\'s wrapper_id to join, at its end, instead of a new row.',
                ),
            ),
            'required'   => array( 'form_id', 'type' ),
        );
    }

    protected function plan( array $form, array $arguments ): array {
        $this->validate_required( $arguments, array( 'type' ) );
        $type = $arguments['type'];
        if ( ! is_string( $type ) || '' === $type ) {
            throw new \InvalidArgumentException( 'type must be Forminator\'s field type, e.g. text. ' . Forminator_Store::NOTHING_CHANGED );
        }
        if ( in_array( $type, self::REFUSED_TYPES, true ) ) {
            throw new \InvalidArgumentException( sprintf( 'This tool does not add a %s field: %s Add it in the Forminator editor. %s', $type, 'group' === $type ? 'a group holds other fields in rows of its own.' : 'a payment field needs Forminator\'s payment settings.', Forminator_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $left_out = self::left_out( $form, $type );
        if ( null !== $left_out ) {
            throw new \InvalidArgumentException( sprintf( 'Forminator would not show a new %s field in form %d: %s %s', $type, $form['id'], $left_out, Forminator_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $object = Forminator_Store::field_type( $type );
        if ( null === $object ) {
            throw Forminator_Store::refusal( 'Forminator has no field type "%s"; its types are %s. ' . Forminator_Store::NOTHING_CHANGED, array( $type, implode( ', ', array_diff( Forminator_Store::field_types(), self::REFUSED_TYPES ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $settings = $this->settings_argument( $arguments );
        $target   = $this->target_argument( $arguments, $form, '' );
        $id       = Forminator_Store::next_element_id( $form['fields'], $type );
        $field = array(
            'id'           => $id,
            'element_id'   => $id,
            'form_id'      => '',
            'parent_group' => '',
            'type'         => $type,
            'cols'         => 12,
            'conditions'   => array(),
        );
        if ( isset( $object->options ) && is_array( $object->options ) && array() !== $object->options ) {
            $field['options'] = $object->options;
        }
        if ( in_array( $type, self::ZERO_WHEN_HIDDEN, true ) ) {
            $field['hidden_behavior'] = 'zero';
        }
        $defaults = method_exists( $object, 'defaults' ) ? apply_filters( "forminator_field_{$type}_defaults", $object->defaults() ) : array();
        $defaults = array_diff_key( is_array( $defaults ) ? $defaults : array(), array_flip( Forminator_Store::STRUCTURE_KEYS ) );
        $field    = array_merge( $field, Forminator_Store::filtered( $defaults ), $settings );
        $fields = Forminator_Store::place( $form['fields'], $field, $target['position'], $target['row'] );
        $placed = (array) self::stored_field( $fields, $id );
        return array(
            'fields'   => $fields,
            'rows'     => array( Forminator_Store::text( $placed, 'form_id' ) ),
            'reply'    => array( 'field' => Forminator_Store::summary( $placed ) ),
            'field'    => $id,
            'settings' => $settings,
            'target'   => $target,
        );
    }

    private static function left_out( array $form, string $type ): ?string {
        if ( 'honeypot' === $type ) {
            return 'it leaves honeypot fields out when it loads a form.';
        }
        if ( 'password' === $type ) {
            foreach ( $form['fields'] as $field ) {
                if ( 'password' === Forminator_Store::text( $field, 'type' ) ) {
                    return 'it loads only the first password field of a form, and this form has one.';
                }
            }
        }
        $disabled = apply_filters( 'forminator_disabled_fields', array() );
        if ( is_array( $disabled ) && in_array( $type, $disabled, true ) ) {
            return 'its forminator_disabled_fields filter switches that type off on this site.';
        }
        return null;
    }
}
