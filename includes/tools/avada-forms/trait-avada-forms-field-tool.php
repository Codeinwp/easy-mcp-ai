<?php

namespace Easy_MCP_AI\Tools\Avada_Forms;

use Easy_MCP_AI\Builders\Shortcode_Editor;
use Easy_MCP_AI\Tools\Fluentform\Fluentform_Store;
use Easy_MCP_AI\Tools\Forminator\Forminator_Store;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Avada_Forms_Field_Tool {

    use Avada_Forms_Tool;

    public function precheck( array $arguments ): void {
        $form     = self::writable_form( $this->form_id_argument( $arguments ) );
        $elements = Avada_Forms_Store::elements();
        $plan     = $this->plan( $form, Avada_Forms_Store::entries( $form['content'], $elements ), $elements, $arguments );
        if ( null !== $plan['content'] ) {
            self::require_savable( $plan['content'], $elements );
        }
    }

    public function execute( array $arguments ) {
        $form_id = $this->form_id_argument( $arguments );
        return Avada_Forms_Store::locked(
            $form_id,
            function ( string $lock ) use ( $form_id, $arguments ): array {
                $form     = self::writable_form( $form_id );
                $elements = Avada_Forms_Store::elements();
                $plan     = $this->plan( $form, Avada_Forms_Store::entries( $form['content'], $elements ), $elements, $arguments );
                $reply    = array_merge(
                    array(
                        'changed' => false,
                        'form_id' => $form_id,
                    ),
                    $plan['reply']
                );
                $content  = $form['content'];
                if ( null !== $plan['content'] ) {
                    self::require_savable( $plan['content'], $elements );
                    $content = Avada_Forms_Store::save_content( $form, $plan['content'], $lock );
                    if ( ! Shortcode_Editor::same_text( $content, $plan['content'] ) ) {
                        throw new \RuntimeException( sprintf( 'Avada saved form %d, but stored its fields otherwise than planned.%s', $form_id, Post_Type_Tool_Hint::may_reach( 'wp_avada_get_form' ) ? ' Read it with wp_avada_get_form.' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                    }
                    $reply['changed'] = true;
                }
                $entries = Avada_Forms_Store::entries( $content, $elements );
                if ( null !== $plan['field'] ) {
                    $reply['field'] = Avada_Forms_Store::describe( Avada_Forms_Store::require_entry( $form, $entries, $plan['field'] ), $elements );
                }
                $reply['fields'] = self::field_list( $entries );
                return $reply;
            }
        );
    }

    private static function writable_form( int $form_id ): array {
        $form = Avada_Forms_Store::require_form( $form_id );
        Avada_Forms_Store::require_area( $form_id, 'live_builder_edit' );
        Avada_Forms_Store::require_tested_version();
        Avada_Forms_Store::require_no_global( $form );
        Avada_Forms_Store::require_not_open( $form_id );
        return $form;
    }

    private static function require_savable( string $content, array $elements ): void {
        if ( Avada_Forms_Store::holds_global( $content ) ) {
            throw new \RuntimeException( 'A value this call writes holds the word fusion_global at its start or after a space, which Avada\'s save reads as a global element: it would replace the field with a reference to one. ' . Avada_Forms_Store::NOTHING_CHANGED ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $changed = Avada_Forms_Store::save_problem( $content, $elements );
        if ( null !== $changed ) {
            throw Forminator_Store::refusal( 'When this account saves, WordPress and Avada strip HTML it may not post, which would change %s. Ask an account that may post unfiltered HTML. ' . Avada_Forms_Store::NOTHING_CHANGED, array( $changed ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    protected function field_argument( array $arguments, string $key = 'field' ): string {
        $this->validate_required( $arguments, array( $key ) );
        if ( ! is_string( $arguments[ $key ] ) || '' === trim( $arguments[ $key ] ) ) {
            throw new \InvalidArgumentException( sprintf( '%s must be a field\'s name (the key its answers are stored under), or notice or submit%s. %s', $key, Post_Type_Tool_Hint::may_reach( 'wp_avada_get_form' ) ? ', as wp_avada_get_form lists them' : '', Avada_Forms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $arguments[ $key ];
    }

    protected function place_argument( array $arguments, array $form, array $entries, int $skip ): int {
        $before = isset( $arguments['before'] ) && '' !== $arguments['before'];
        $after  = isset( $arguments['after'] ) && '' !== $arguments['after'];
        if ( $before === $after ) {
            throw new \InvalidArgumentException( 'Send `before` or `after`, one of them: the name of the field the new place is next to. ' . Avada_Forms_Store::NOTHING_CHANGED );
        }
        $key    = $before ? 'before' : 'after';
        $target = Avada_Forms_Store::require_entry( $form, $entries, $this->field_argument( $arguments, $key ), $key );
        if ( $target['position'] === $skip ) {
            throw Forminator_Store::refusal( '%s names the field being moved. ' . Avada_Forms_Store::NOTHING_CHANGED, array( $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        self::require_in_column( $target );
        return $before ? $target['item']['start'] : $target['item']['end'];
    }

    protected static function require_in_column( array $entry ): void {
        if ( Avada_Forms_Store::STEP_TAG === $entry['tag'] ) {
            throw new \InvalidArgumentException( sprintf( 'Element %d is a step separator, which sits between the form\'s containers, not next to a field. Name a field, or move the step in Avada\'s form builder. %s', $entry['position'], Avada_Forms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    protected function params_argument( array $arguments, bool $required ): array {
        $value = $arguments['params'] ?? null;
        if ( is_string( $value ) ) {
            $decoded = json_decode( $value, true );
            $value   = is_array( $decoded ) ? $decoded : $value;
        }
        if ( null === $value && ! $required ) {
            return array();
        }
        if ( ! is_array( $value ) || ( array() !== $value && Fluentform_Store::is_list( $value ) ) || ( $required && array() === $value ) ) {
            throw new \InvalidArgumentException( 'params must be an object of the field\'s parameters to set, such as { "label": "Work email", "required": "yes" }. ' . Avada_Forms_Store::NOTHING_CHANGED );
        }
        return $value;
    }

    protected static function encoded_params( string $tag, array $element, array $params, array $entries, int $own ): array {
        $atts = array();
        $text = null;
        $type = Avada_Forms_Store::type_of( $tag );
        foreach ( $params as $name => $value ) {
            $name = (string) $name;
            $spec = $element['params'][ $name ] ?? null;
            if ( null === $spec ) {
                $known = array_keys( array_filter( $element['params'], static function ( array $param ): bool { return $param['writable']; } ) );
                throw Forminator_Store::refusal( 'A %s field has no parameter "%s". Its parameters: %s. ' . Avada_Forms_Store::NOTHING_CHANGED, array( $type, $name, implode( ', ', $known ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( Avada_Forms_Store::CONTENT_PARAM === $name ) {
                $text = Avada_Forms_Store::encode_param( $tag, $name, $spec, null === $value ? '' : $value );
                continue;
            }
            if ( null === $value ) {
                Avada_Forms_Store::require_writable( $tag, $name, $spec );
                if ( 'name' === $name ) {
                    throw new \InvalidArgumentException( 'A field\'s name cannot be removed: it is the key its answers are stored under. ' . Avada_Forms_Store::NOTHING_CHANGED );
                }
                $atts[ $name ] = null;
                continue;
            }
            $atts[ $name ] = Avada_Forms_Store::encode_param( $tag, $name, $spec, $value );
            if ( 'name' === $name ) {
                self::require_new_name( $atts[ $name ], $entries, $own );
            }
        }
        return array(
            'atts' => $atts,
            'text' => $text,
        );
    }

    protected static function require_new_name( string $name, array $entries, int $own ): void {
        if ( '' === $name || preg_match( '/\s/', $name ) ) {
            throw Forminator_Store::refusal( 'A field\'s name must be text without spaces, such as your_email, not %s. ' . Avada_Forms_Store::NOTHING_CHANGED, array( Forminator_Store::json( $name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        foreach ( $entries as $entry ) {
            if ( $entry['position'] !== $own && ( '' !== $entry['name'] ? $entry['name'] : $entry['type'] ) === $name ) {
                throw Forminator_Store::refusal( 'Another field of this form is named "%s" (position %s), and a form stores each answer under its field\'s name. ' . Avada_Forms_Store::NOTHING_CHANGED, array( $name, (string) $entry['position'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }

    abstract protected function plan( array $form, array $entries, array $elements, array $arguments ): array;
}
