<?php

namespace Easy_MCP_AI\Tools\Avada_Forms;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Form extends Base_Tool {

    use Avada_Forms_Tool;

    public function get_name() {
        return 'wp_avada_get_form';
    }

    public function get_description() {
        return 'Reads an Avada form as Avada stores it. Required: `form_id`. Returns { form_id, title, status, shortcode, fields, settings, setting_sections, field_types }. fields lists every element in the order the form shows it, each { position, type, name, label, params }: name is the key its answers are stored under and how the other Avada form tools name it (the notice and the submit button are named notice and submit; a field saved without a name has name "" and is named by its type while it is the only one), params every parameter as stored, with options as { label, value, selected } rows and base64 texts decoded. settings is the form\'s settings (submission, notifications, confirmation, appearance, privacy), repeaters as rows; setting_sections lists the keys Avada offers by section. field_types lists the types a field can be added as, with their parameters and the values a choice parameter takes. Requires Avada\'s permission to edit the form.';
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
                'form_id' => array(
                    'type'        => 'integer',
                    'description' => 'The form ID.',
                ),
            ),
            'required'   => array( 'form_id' ),
        );
    }

    public function execute( array $arguments ) {
        $form     = Avada_Forms_Store::require_form( $this->form_id_argument( $arguments ) );
        $elements = Avada_Forms_Store::elements();
        $schema   = Avada_Forms_Store::settings_schema( $form['id'] );
        $fields   = array();
        foreach ( Avada_Forms_Store::entries( $form['content'], $elements ) as $entry ) {
            $fields[] = array( 'name' => Avada_Forms_Store::address( $entry ) ) + Avada_Forms_Store::describe( $entry, $elements );
        }
        $sections = array();
        foreach ( $schema as $key => $setting ) {
            if ( ! $setting['locked'] ) {
                $sections[ $setting['section'] ][] = $key;
            }
        }
        $settings = Avada_Forms_Store::shown_settings( $form['settings'], $schema );
        return array(
            'form_id'          => $form['id'],
            'title'            => $form['title'],
            'status'           => $form['status'],
            'shortcode'        => sprintf( '[fusion_form form_post_id="%d" /]', $form['id'] ),
            'fields'           => $fields,
            'settings'         => array() === $settings ? new \stdClass() : $settings,
            'setting_sections' => array() === $sections ? new \stdClass() : $sections,
            'field_types'      => self::field_types( $elements ),
        );
    }

    private static function field_types( array $elements ): array {
        $types = array();
        foreach ( $elements as $tag => $element ) {
            if ( in_array( $tag, Avada_Forms_Store::NOT_ADDED, true ) ) {
                continue;
            }
            $params  = array();
            $choices = array();
            foreach ( $element['params'] as $name => $param ) {
                if ( ! $param['writable'] ) {
                    continue;
                }
                $params[] = $name;
                if ( null !== $param['choices'] && 'form_options' !== $param['type'] ) {
                    $choices[ $name ] = $param['choices'];
                }
            }
            $types[ Avada_Forms_Store::type_of( $tag ) ] = array(
                'label'   => $element['label'],
                'params'  => $params,
                'choices' => array() === $choices ? new \stdClass() : $choices,
            );
        }
        return $types;
    }
}
