<?php

namespace Easy_MCP_AI\Tools\WPForms;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Add_Field extends Base_Tool {

    use WPForms_Tool;

    public function get_name() {
        return 'wp_wpforms_add_field';
    }

    public function get_description() {
        return 'Adds one field to a WPForms form, as dragging it in from the WPForms builder, setting it and pressing Save. Required: `form_id` and `type`, a field type WPForms offers on this site, such as text, textarea, email, name, number, select, radio or checkbox; WPForms Pro adds date-time, phone, address, url, file-upload and others' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_wpforms_get_form_fields' ) ? ' (wp_wpforms_get_form_fields lists them, and with `type` the settings one takes)' : '' ) . '. Optional: `settings`, such as { "label": "Company", "required": true }; `choices` for a dropdown (select), multiple choice (radio) or checkboxes field, in order; and `position`, the place the field takes counting from 1 (default: last). Everything not sent is what the builder gives a new field. A setting or value the field cannot hold is refused, naming those it can. Page breaks, layouts, repeaters, entry previews and payment fields are refused, as is `position` on a form with a page break, layout or repeater. Returns { added, form_id, field_id, position, field, also_changed }: field is the new field as WPForms stored it, and also_changed lists what WPForms\' own save changed besides, as paths in the form\'s data. A form or value holding HTML is refused for an account without unfiltered_html, since WPForms would strip it from the whole form. Requires the capability WPForms requires to manage forms (manage_options by default).';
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
                    'description' => 'The field type, such as text, textarea, email, select, radio or checkbox.',
                ),
                'settings' => array(
                    'type'        => 'object',
                    'description' => 'The field\'s settings by WPForms\' names: label, description, required, placeholder, size and the others the type has.',
                ),
                'choices'  => array(
                    'type'        => 'array',
                    'description' => 'The choices, in order. Without it the field gets the three sample choices the builder gives.',
                    'items'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'label'   => array(
                                'type'        => 'string',
                                'description' => 'The text the visitor sees.',
                            ),
                            'value'   => array(
                                'type'        => 'string',
                                'description' => 'What the form submits instead of the label; only while the field\'s show_values setting is on.',
                            ),
                            'default' => array(
                                'type'        => 'boolean',
                                'description' => 'Whether the choice starts selected.',
                            ),
                        ),
                    ),
                ),
                'position' => array(
                    'type'        => 'integer',
                    'description' => 'The place the field takes, counting from 1. Default: last.',
                ),
            ),
            'required'   => array( 'form_id', 'type' ),
        );
    }

    public function describe( array $arguments ) {
        try {
            $plan = $this->plan( $arguments );
        } catch ( \RuntimeException | \InvalidArgumentException $e ) {
            return self::generic_description( $this, $arguments );
        }
        $field = WPForms_Store::summary( $plan['field_id'], $plan['field'] );
        return sprintf( 'Add a %s field "%s" to WPForms form #%d "%s" at position %d', $field['type'], $field['label'], $plan['form_id'], $plan['title'], $plan['position'] );
    }

    public function approval_details( array $arguments ): ?array {
        try {
            $plan = $this->plan( $arguments );
        } catch ( \RuntimeException | \InvalidArgumentException $e ) {
            return null;
        }
        $details = array();
        foreach ( $plan['keys'] as $key ) {
            $details[] = array(
                'label' => $key,
                'after' => self::shown( $key, $plan['field'] ),
            );
        }
        return $details;
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        return WPForms_Store::locked(
            $this->form_id_argument( $arguments ),
            static::lock_wait(),
            function ( string $lock ) use ( $arguments ): array {
                return $this->add( $arguments, $lock );
            }
        );
    }

    private function add( array $arguments, string $lock ): array {
        $plan             = $this->plan( $arguments );
        $id               = $plan['field_id'];
        $data             = $plan['data'];
        $data['field_id'] = $id + 1;
        $saved            = WPForms_Store::save_fields( $plan['form_id'], $data, $plan['fields'], $lock );
        WPForms_Store::require_kept( $plan['form_id'], $id, $plan['field'], $saved['fields'][ $id ], $plan['keys'] );
        return array(
            'added'        => true,
            'form_id'      => $plan['form_id'],
            'field_id'     => $id,
            'position'     => $plan['position'],
            'field'        => WPForms_Store::detail( $id, $saved['fields'][ $id ] ),
            'also_changed' => $saved['also_changed'],
        );
    }

    private function plan( array $arguments ): array {
        $form_id  = $this->form_id_argument( $arguments );
        $type     = $this->type_argument( $arguments );
        $settings = $this->settings_argument( $arguments );
        $choices  = $this->choices_argument( $arguments );
        $form     = WPForms_Store::require_form( $form_id );
        $fields   = WPForms_Store::fields( $form['data'] );
        $id       = WPForms_Store::next_field_id( $form['data'], $fields );
        $field    = Field_Edit::with_settings( Field_Panel::new_field( $type, Field_Panel::require_addable( $type ), $id ), $settings );
        if ( null !== $choices ) {
            unset( $field['choices'] );
        }
        $set      = Field_Edit::with_choices( $field, $choices );
        $keys     = array_merge( array_map( 'strval', array_keys( $settings ) ), null === $choices ? array() : array( 'choices' ) );
        $sent     = array_flip( $keys );
        $field    = array_replace_recursive( array_diff_key( Field_Panel::as_saved( $set ), array_diff_key( $sent, $set ) ), array_intersect_key( $set, $sent ) );
        $position = $this->place( $arguments, $form_id, $fields );
        WPForms_Store::require_savable( $form_id, array( $form['data'], $field ) );
        return array(
            'form_id'  => $form_id,
            'title'    => (string) $form['post']->post_title,
            'field_id' => $id,
            'position' => $position,
            'data'     => $form['data'],
            'field'    => $field,
            'fields'   => array_slice( $fields, 0, $position - 1, true ) + array( $id => $field ) + $fields,
            'keys'     => $keys,
        );
    }

    private function place( array $arguments, int $form_id, array $fields ): int {
        $last = count( $fields ) + 1;
        if ( ! isset( $arguments['position'] ) ) {
            $end = end( $fields );
            return is_array( $end ) && 'pagebreak' === ( $end['type'] ?? '' ) && 'bottom' === ( $end['position'] ?? '' ) ? $last - 1 : $last;
        }
        $position = $this->parse_required_id( $arguments['position'], 'position' );
        foreach ( $fields as $id => $field ) {
            $type = WPForms_Store::summary( $id, $field )['type'];
            if ( in_array( $type, WPForms_Store::STRUCTURE_TYPES, true ) ) {
                throw new \InvalidArgumentException( sprintf( 'Form %d has a %s field (%d), which lays out its other fields. Leave position out to add the field last. %s', $form_id, $type, $id, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( $position > $last ) {
            throw new \InvalidArgumentException( sprintf( 'position must be from 1 to %d for form %d. %s', $last, $form_id, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $position;
    }
}
