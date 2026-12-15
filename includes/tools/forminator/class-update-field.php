<?php

namespace Easy_MCP_AI\Tools\Forminator;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Fluentform\Fluentform_Store;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Field extends Base_Tool {

    use Forminator_Write_Tool;

    public function get_name() {
        return 'wp_forminator_update_field';
    }

    public function get_description() {
        return 'Changes one field of a Forminator form and keeps everything not sent, as editing the field in the Forminator editor followed by Save. Required: `form_id`, `field`, the field\'s element_id' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_forminator_get_form' ) ? ' as wp_forminator_get_form lists them' : '' ) . ', and `settings`, laid over the field\'s own key by key: an object is merged into the stored one, anything else (text, a number, a list such as options) replaces it. Send values in the form Forminator stores them: yes or no settings are the text "true" or "false". Examples: { "field_label": "Work email", "required": "true" }, { "placeholder": "you@example.com" }. A value Forminator\'s editor would store differently (markup in a label, a key with capitals) is refused, naming what it would store. The element_id, type and row are not settings' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_forminator_move_field' ) ? ' (wp_forminator_move_field changes the row)' : '' ) . '. Returns { changed, form_id, field, rows, also_changed }: changed is false when the field already held every value sent (nothing is saved), and also_changed lists what Forminator\'s save changed besides, as paths. A group field and a field inside a group are refused. Requires Forminator\'s permission to edit forms.';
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
                'settings' => array(
                    'type'        => 'object',
                    'description' => 'The field\'s settings to set (field_label, required, placeholder, description, options), merged into the stored settings.',
                ),
            ),
            'required'   => array( 'form_id', 'field', 'settings' ),
        );
    }

    protected function plan( array $form, array $arguments ): array {
        $element_id = $this->field_argument( $arguments );
        $settings   = $this->settings_argument( $arguments );
        if ( array() === $settings ) {
            throw new \InvalidArgumentException( 'Send `settings` with the keys to change. ' . Forminator_Store::NOTHING_CHANGED );
        }
        $index   = Forminator_Store::require_field( $form, $element_id );
        $fields  = $form['fields'];
        $field   = $fields[ $index ];
        $changed = Fluentform_Store::merge( $field, $settings );
        $same    = array() === Fluentform_Store::changed_paths( $changed, $field, '' );
        if ( ! $same ) {
            $fields[ $index ] = $changed;
        }
        return array(
            'fields'   => $same ? null : $fields,
            'rows'     => array(),
            'reply'    => array( 'field' => Forminator_Store::summary( $changed ) ),
            'field'    => $element_id,
            'settings' => $settings,
        );
    }
}
