<?php

namespace Easy_MCP_AI\Tools\WPForms;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Form_Fields extends Base_Tool {

    use WPForms_Tool;

    public function get_name() {
        return 'wp_wpforms_get_form_fields';
    }

    public function get_description() {
        return 'Reads the fields of a WPForms form as WPForms stores them, and the field types this site can add. Required: `form_id`, the number in the form\'s shortcode [wpforms id="..."]. Returns { form_id, title, status, fields, field_types }: fields is in the form\'s order, each with its position (from 1), its id (WPForms numbers fields from 0), type, label and stored settings, and for a dropdown, multiple choice or checkboxes field its choices with their positions and defaults; field_types gives each type\'s name in the WPForms builder. With `type`, or `field_id` for one of the form\'s fields, the reply also has `settings`: every setting that type or field takes, each with its kind, its value now (a new field\'s, with `type`) and the values it accepts. Requires the capability WPForms requires to manage forms (manage_options by default).';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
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
                'type'     => array(
                    'type'        => 'string',
                    'description' => 'A field type, such as text or select, to also list the settings a new field of it takes.',
                ),
                'field_id' => array(
                    'type'        => 'integer',
                    'description' => 'One of the form\'s fields, to also list the settings it takes. Not with type.',
                ),
            ),
            'required'   => array( 'form_id' ),
        );
    }

    public function execute( array $arguments ) {
        $form_id  = $this->form_id_argument( $arguments );
        $form     = WPForms_Store::require_form( $form_id );
        $fields   = WPForms_Store::fields( $form['data'] );
        $listed   = array();
        $position = 0;
        foreach ( $fields as $id => $field ) {
            ++$position;
            $listed[] = array( 'position' => $position ) + WPForms_Store::detail( $id, $field );
        }
        $reply = array(
            'form_id'     => $form_id,
            'title'       => (string) $form['post']->post_title,
            'status'      => (string) $form['post']->post_status,
            'fields'      => $listed,
            'field_types' => Field_Panel::addable_types(),
        );
        $asked = $this->asked_field( $arguments, $form_id, $fields );
        return null === $asked ? $reply : $reply + array( 'settings' => Field_Edit::settings_of( $asked ) );
    }

    private function asked_field( array $arguments, int $form_id, array $fields ): ?array {
        if ( isset( $arguments['type'], $arguments['field_id'] ) ) {
            throw new \InvalidArgumentException( 'Send type or field_id, not both.' );
        }
        if ( isset( $arguments['type'] ) ) {
            $type = $this->type_argument( $arguments );
            return Field_Panel::new_field( $type, Field_Panel::require_addable( $type ), WPForms_Store::next_field_id( array(), $fields ) );
        }
        if ( ! isset( $arguments['field_id'] ) ) {
            return null;
        }
        $field_id = $this->field_id_argument( $arguments );
        return self::editable_field( $fields, $form_id, $field_id );
    }
}
