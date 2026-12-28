<?php

namespace Easy_MCP_AI\Tools\WPForms;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Field extends Base_Tool {

    use WPForms_Tool;

    public function get_name() {
        return 'wp_wpforms_update_field';
    }

    public function get_description() {
        return 'Changes the settings or the choices of one field of a WPForms form and keeps what is not sent, as editing the field in the WPForms builder followed by Save: only what the builder changes along with a setting changes too, such as a default outside a new min or max. Required: `form_id`, `field_id`' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_wpforms_get_form_fields' ) ? ' (wp_wpforms_get_form_fields lists the fields, and with `field_id` the settings one takes)' : '' ) . ', and `settings` and/or `choices`. `settings` takes WPForms\' own names, such as { "label": "Company", "required": true, "placeholder": "" }; a setting or value the field cannot hold is refused, naming those it can. `choices` is the whole list in the order to show: an item with the `position` of a stored choice, or with its label, keeps that choice with its default, picture and icon; an item that names none is a new choice; a stored choice left out is removed. Rename one with its position: { "position": 2, "label": "New name" }. Entries already submitted keep the text they were sent with. A field\'s type cannot change, and page breaks, layouts, repeaters, entry previews and payment fields are refused. Returns { updated, form_id, field_id, field, also_changed }: updated is false when the field already held every value (nothing is saved), field is the field as WPForms stored it, and also_changed lists what WPForms\' own save changed besides, as paths in the form\'s data. A form or value holding HTML is refused for an account without unfiltered_html, since WPForms would strip it from the whole form. Requires the capability WPForms requires to manage forms (manage_options by default).';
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
                'field_id' => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the field' . self::where_fields_are_listed() . ' (WPForms numbers fields from 0).',
                ),
                'settings' => array(
                    'type'        => 'object',
                    'description' => 'The settings to change by WPForms\' names: label, description, required, placeholder, size and the others the field has.',
                ),
                'choices'  => array(
                    'type'        => 'array',
                    'description' => 'The field\'s choices as they should be, in order. A stored choice left out is removed.',
                    'items'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'position' => array(
                                'type'        => 'integer',
                                'description' => 'The place, counting from 1, of the stored choice this item keeps. Leave it out for a new choice.',
                            ),
                            'label'    => array(
                                'type'        => 'string',
                                'description' => 'The text the visitor sees.',
                            ),
                            'value'    => array(
                                'type'        => 'string',
                                'description' => 'What the form submits instead of the label; only while the field\'s show_values setting is on.',
                            ),
                            'default'  => array(
                                'type'        => 'boolean',
                                'description' => 'Whether the choice starts selected. Left out, a stored choice keeps its own.',
                            ),
                        ),
                    ),
                ),
            ),
            'required'   => array( 'form_id', 'field_id' ),
        );
    }

    public function describe( array $arguments ) {
        try {
            $plan = $this->plan( $arguments );
        } catch ( \RuntimeException | \InvalidArgumentException $e ) {
            return self::generic_description( $this, $arguments );
        }
        $field = WPForms_Store::summary( $plan['field_id'], $plan['current'] );
        return sprintf( 'Change %s of the %s field #%d "%s" of WPForms form #%d "%s"', implode( ', ', $plan['keys'] ), $field['type'], $field['id'], $field['label'], $plan['form_id'], $plan['title'] );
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
                'label'  => $key,
                'after'  => self::shown( $key, $plan['field'] ),
                'before' => self::shown( $key, $plan['current'] ),
            );
        }
        return $details;
    }

    public function get_approval_policy( array $arguments ) {
        try {
            $plan = $this->plan( $arguments );
        } catch ( \RuntimeException | \InvalidArgumentException $e ) {
            return 'inherit';
        }
        return array() === array_diff_key( (array) ( $plan['current']['choices'] ?? array() ), (array) ( $plan['field']['choices'] ?? array() ) ) ? 'inherit' : 'always';
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        return WPForms_Store::locked(
            $this->form_id_argument( $arguments ),
            static::lock_wait(),
            function ( string $lock ) use ( $arguments ): array {
                return $this->change( $arguments, $lock );
            }
        );
    }

    private function change( array $arguments, string $lock ): array {
        $plan  = $this->plan( $arguments );
        $id    = $plan['field_id'];
        $reply = array(
            'updated'      => false,
            'form_id'      => $plan['form_id'],
            'field_id'     => $id,
            'field'        => WPForms_Store::detail( $id, $plan['current'] ),
            'also_changed' => array(),
        );
        if ( $plan['field'] === $plan['current'] ) {
            return $reply;
        }
        $fields        = WPForms_Store::fields( $plan['data'] );
        $fields[ $id ] = $plan['field'];
        $saved         = WPForms_Store::save_fields( $plan['form_id'], $plan['data'], $fields, $lock );
        WPForms_Store::require_kept( $plan['form_id'], $id, $plan['field'], $saved['fields'][ $id ], $plan['keys'] );
        return array_merge(
            $reply,
            array(
                'updated'      => true,
                'field'        => WPForms_Store::detail( $id, $saved['fields'][ $id ] ),
                'also_changed' => $saved['also_changed'],
            )
        );
    }

    private function plan( array $arguments ): array {
        $form_id  = $this->form_id_argument( $arguments );
        $field_id = $this->field_id_argument( $arguments );
        $settings = $this->settings_argument( $arguments );
        $choices  = $this->choices_argument( $arguments );
        if ( array() === $settings && null === $choices ) {
            throw new \InvalidArgumentException( 'Send `settings` and/or `choices` with what to change. ' . WPForms_Store::NOTHING_CHANGED );
        }
        $form    = WPForms_Store::require_form( $form_id );
        $current = self::editable_field( WPForms_Store::fields( $form['data'] ), $form_id, $field_id );
        $field   = Field_Edit::with_choices( Field_Edit::with_settings( $current, $settings ), $choices );
        if ( $field !== $current ) {
            WPForms_Store::require_savable( $form_id, array( $form['data'], $field ) );
        }
        $keys = array_merge( array_map( 'strval', array_keys( $settings ) ), null === $choices ? array() : array( 'choices' ) );
        foreach ( array_keys( $field + $current ) as $key ) {
            if ( ( $field[ $key ] ?? null ) !== ( $current[ $key ] ?? null ) ) {
                $keys[] = (string) $key;
            }
        }
        return array(
            'form_id'  => $form_id,
            'title'    => (string) $form['post']->post_title,
            'field_id' => $field_id,
            'data'     => $form['data'],
            'current'  => $current,
            'field'    => $field,
            'keys'     => array_values( array_unique( $keys ) ),
        );
    }
}
