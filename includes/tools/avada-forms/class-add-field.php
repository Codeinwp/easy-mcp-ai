<?php

namespace Easy_MCP_AI\Tools\Avada_Forms;

use Easy_MCP_AI\Builders\Shortcode_Tree;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Forminator\Forminator_Store;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Add_Field extends Base_Tool {

    use Avada_Forms_Field_Tool;

    const FIRST_FIELD_LAYOUT = array( '[fusion_builder_container type="flex" hundred_percent="no"][fusion_builder_row][fusion_builder_column type="1_1" layout="1_1"]', '[/fusion_builder_column][/fusion_builder_row][/fusion_builder_container]' );

    public function get_name() {
        return 'wp_avada_add_field';
    }

    public function get_description() {
        return 'Adds one field to an Avada form, right before or after another field in the same column, and keeps everything else as stored, as adding an element in Avada\'s form builder followed by Save. Required: `form_id`, `type` (text, email, textarea, select, radio, checkbox, consent, number, phone_number, date, time, upload, hidden, rating, range, password, rich_text, recaptcha, turnstile, honeypot, notice, submit' . ( Post_Type_Tool_Hint::may_describe( 'wp_avada_get_form' ) ? '; wp_avada_get_form lists them with their parameters' : '' ) . '), `before` or `after`, the name of the field it goes next to (notice and submit name those; a field saved without a name is named by its type while it is the only one; on a form with no field, notice or button yet send neither, and the field goes in the form\'s first column, or in a new full-width one), and `params`, the parameters to set: a field needs `name`, the key its answers are stored under, unique in the form, e.g. { "name": "company", "label": "Company", "required": "yes" }; options as a list of { label, value, selected } or of labels. Parameters not sent keep Avada\'s defaults. A second notice or submit button is refused, as are image select fields. Returns { changed, form_id, field, fields }. Requires Avada\'s permission to edit the form in its builder.';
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
                'form_id' => array(
                    'type'        => 'integer',
                    'description' => 'The form ID.',
                ),
                'type'    => array(
                    'type'        => 'string',
                    'description' => 'The field type, e.g. text, email, textarea, select, checkbox, consent.',
                ),
                'before'  => array(
                    'type'        => 'string',
                    'description' => 'The name of the field the new one goes right before (or notice, submit).',
                ),
                'after'   => array(
                    'type'        => 'string',
                    'description' => 'The name of the field the new one goes right after (or notice, submit).',
                ),
                'params'  => array(
                    'type'        => 'object',
                    'description' => 'The new field\'s parameters: name (required for a field), label, placeholder, required, options.',
                ),
            ),
            'required'   => array( 'form_id', 'type' ),
        );
    }

    protected function plan( array $form, array $entries, array $elements, array $arguments ): array {
        $this->validate_required( $arguments, array( 'type' ) );
        $type = is_string( $arguments['type'] ) ? strtolower( trim( $arguments['type'] ) ) : '';
        $tag  = Avada_Forms_Store::PREFIX . $type;
        if ( ! isset( $elements[ $tag ] ) || in_array( $tag, Avada_Forms_Store::NOT_ADDED, true ) ) {
            $types = array();
            foreach ( array_keys( $elements ) as $known ) {
                if ( ! in_array( $known, Avada_Forms_Store::NOT_ADDED, true ) ) {
                    $types[] = Avada_Forms_Store::type_of( $known );
                }
            }
            throw Forminator_Store::refusal( 'type %s is not a field type this tool adds. Types: %s. ' . Avada_Forms_Store::NOTHING_CHANGED, array( Forminator_Store::json( $arguments['type'] ), implode( ', ', $types ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $element = $elements[ $tag ];
        $placed  = ( isset( $arguments['before'] ) && '' !== $arguments['before'] ) || ( isset( $arguments['after'] ) && '' !== $arguments['after'] );
        $around  = array( '', '' );
        $held = array_filter(
            $entries,
            static function ( array $entry ): bool {
                return Avada_Forms_Store::STEP_TAG !== $entry['tag'];
            }
        );
        if ( array() !== $held || $placed ) {
            $offset = $this->place_argument( $arguments, $form, $entries, 0 );
        } else {
            $offset = Avada_Forms_Store::first_column_end( Shortcode_Tree::parse( $form['content'], Avada_Forms_Store::tags() ) );
            if ( null === $offset ) {
                $offset = strlen( $form['content'] );
                $around = self::FIRST_FIELD_LAYOUT;
            }
        }
        $sent    = self::encoded_params( $tag, $element, $this->params_argument( $arguments, false ), $entries, 0 );
        $atts    = array_filter(
            $sent['atts'],
            static function ( $value ): bool {
                return null !== $value;
            }
        );
        if ( isset( $element['params']['name'] ) ) {
            if ( ! isset( $atts['name'] ) ) {
                throw new \InvalidArgumentException( sprintf( 'A %s field needs params.name, the key its answers are stored under, unique in the form. %s', $type, Avada_Forms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $address = $atts['name'];
        } else {
            $address = in_array( $type, array( 'notice', 'submit' ), true ) ? $type : null;
            foreach ( $entries as $entry ) {
                if ( $entry['tag'] === $tag ) {
                    throw new \InvalidArgumentException( sprintf( 'Form %d already has a %s element, and the form tools name it by its type. %s', $form['id'], $type, Avada_Forms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                if ( null !== $address && $entry['name'] === $address ) {
                    throw new \InvalidArgumentException( sprintf( 'Field %d of form %d is named %s, and the form tools name a %s element by its type, so they could not tell the two apart. Rename that field first. %s', $entry['position'], $form['id'], $address, $type, Avada_Forms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
            }
        }
        $text      = $element['enclosing'] ? (string) $sent['text'] : null;
        $shortcode = Avada_Forms_Store::shortcode( $tag, $atts, $text );
        return array(
            'content' => substr( $form['content'], 0, $offset ) . $around[0] . $shortcode . $around[1] . substr( $form['content'], $offset ),
            'field'   => $address,
            'reply'   => array(),
        );
    }
}
