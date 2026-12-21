<?php

namespace Easy_MCP_AI\Tools\Avada_Forms;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Field extends Base_Tool {

    use Avada_Forms_Field_Tool;

    public function get_name() {
        return 'wp_avada_update_field';
    }

    public function get_description() {
        return 'Changes parameters of one field of an Avada form and keeps everything not sent, as editing the field in Avada\'s form builder followed by Save. Required: `form_id`, `field`, the field\'s name' . ( Post_Type_Tool_Hint::may_describe( 'wp_avada_get_form' ) ? ' as wp_avada_get_form lists it' : '' ) . ' (notice and submit for the notice and the submit button), and `params`, the parameters to set: e.g. { "label": "Work email", "required": "yes", "placeholder": "you@example.com" }; options as a list of { label, value, selected } or of labels; the submit button\'s text as element_content; null resets a parameter to Avada\'s default. A choice parameter takes one of its values, and true or false for a yes or no. Renaming a field (name) keeps its answers stored under the old name. Conditional logic, image choices and a field\'s margins are left to Avada\'s builder, and square brackets are refused. Returns { changed, form_id, field, fields }: changed is false when the field already held every value sent (nothing is saved). Requires Avada\'s permission to edit the form in its builder.';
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
                'form_id' => array(
                    'type'        => 'integer',
                    'description' => 'The form ID.',
                ),
                'field'   => array(
                    'type'        => 'string',
                    'description' => 'The field\'s name, or notice or submit; a field saved without a name: its type, while it is the only one.',
                ),
                'params'  => array(
                    'type'        => 'object',
                    'description' => 'The parameters to set, e.g. label, placeholder, required, options; null resets one.',
                ),
            ),
            'required'   => array( 'form_id', 'field', 'params' ),
        );
    }

    protected function plan( array $form, array $entries, array $elements, array $arguments ): array {
        $field   = $this->field_argument( $arguments );
        $entry   = Avada_Forms_Store::require_entry( $form, $entries, $field );
        $item    = $entry['item'];
        $element = $elements[ $entry['tag'] ] ?? null;
        if ( null === $element ) {
            throw new \InvalidArgumentException( sprintf( 'Avada has no element %s registered, so its parameters cannot be checked. %s', $entry['tag'], Avada_Forms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $sent    = self::encoded_params( $entry['tag'], $element, $this->params_argument( $arguments, true ), $entries, $entry['position'] );
        $changes = array();
        foreach ( $sent['atts'] as $name => $value ) {
            $stored = array_key_exists( $name, $item['atts'] ) ? (string) $item['atts'][ $name ] : null;
            if ( $stored !== $value ) {
                $changes[ $name ] = $value;
            }
        }
        $text = null !== $sent['text'] && $sent['text'] !== $item['content'] ? $sent['text'] : null;
        if ( null !== $text && null === $item['content'] ) {
            throw new \InvalidArgumentException( sprintf( 'The %s element is stored without enclosed text, so its element_content cannot be set here. Change it in Avada\'s form builder. %s', $entry['type'], Avada_Forms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $name = array_key_exists( 'name', $changes ) && null !== $changes['name'] ? $changes['name'] : $field;
        return array(
            'content' => array() === $changes && null === $text ? null : Avada_Forms_Store::edited( $form['content'], $item, $changes, $text ),
            'field'   => $name,
            'reply'   => array(),
        );
    }
}
