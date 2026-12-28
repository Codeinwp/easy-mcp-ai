<?php

namespace Easy_MCP_AI\Tools\WPForms;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait WPForms_Tool {

    public function get_category() {
        return 'wpforms';
    }

    public function get_required_capability() {
        return WPForms_Store::capability();
    }

    protected function form_id_argument( array $arguments ): int {
        $this->validate_required( $arguments, array( 'form_id' ) );
        return $this->parse_required_id( $arguments['form_id'], 'form_id' );
    }

    protected function field_id_argument( array $arguments ): int {
        $this->validate_required( $arguments, array( 'field_id' ) );
        $value = $arguments['field_id'];
        if ( is_int( $value ) && $value >= 0 ) {
            return $value;
        }
        if ( is_string( $value ) && ctype_digit( $value ) && self::integer_text_fits( $value ) ) {
            return (int) $value;
        }
        throw new \InvalidArgumentException( sprintf( 'Invalid field_id: must be a whole number, 0 or more, got: %s. %s', wp_json_encode( $value ), WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    protected function type_argument( array $arguments ): string {
        $this->validate_required( $arguments, array( 'type' ) );
        if ( ! is_string( $arguments['type'] ) ) {
            throw new \InvalidArgumentException( 'type must be a WPForms field type, such as text or select. ' . WPForms_Store::NOTHING_CHANGED );
        }
        return trim( $arguments['type'] );
    }

    protected static function editable_field( array $fields, int $form_id, int $field_id ): array {
        $field = WPForms_Store::require_field( $fields, $form_id, $field_id );
        Field_Panel::require_type( WPForms_Store::summary( $field_id, $field )['type'] );
        return $field;
    }

    protected static function shown( string $key, array $field ): string {
        $value = $field[ $key ] ?? '';
        if ( ! is_array( $value ) ) {
            return (string) $value;
        }
        $labels = array();
        foreach ( $value as $choice ) {
            $label    = is_array( $choice ) && isset( $choice['label'] ) && is_scalar( $choice['label'] ) ? (string) $choice['label'] : '';
            $submits  = is_array( $choice ) && isset( $choice['value'] ) && is_scalar( $choice['value'] ) ? (string) $choice['value'] : '';
            $labels[] = $label . ( '' === $submits ? '' : sprintf( ' (submits "%s")', $submits ) ) . ( isset( $choice['default'] ) ? ' (default)' : '' );
        }
        return implode( "\n", $labels );
    }

    protected function settings_argument( array $arguments ): array {
        $value = self::decoded( $arguments['settings'] ?? array() );
        if ( ! is_array( $value ) || ( array() !== $value && array_values( $value ) === $value ) ) {
            throw new \InvalidArgumentException( 'settings must be an object of settings to set, such as { "label": "Company" }. ' . WPForms_Store::NOTHING_CHANGED );
        }
        return $value;
    }

    protected function choices_argument( array $arguments ): ?array {
        if ( ! isset( $arguments['choices'] ) ) {
            return null;
        }
        $value = self::decoded( $arguments['choices'] );
        if ( ! is_array( $value ) || array_values( $value ) !== $value ) {
            throw new \InvalidArgumentException( 'choices must be a list of choices, such as [ { "label": "Sales" } ]. ' . WPForms_Store::NOTHING_CHANGED );
        }
        foreach ( $value as $index => $item ) {
            if ( ! is_array( $item ) ) {
                throw new \InvalidArgumentException( sprintf( 'choices item %d must be an object such as { "label": "Sales" }. %s', $index + 1, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            foreach ( $item as $key => $part ) {
                self::require_choice_part( $index + 1, (string) $key, $part );
            }
        }
        return $value;
    }

    private static function require_choice_part( int $number, string $key, $part ): void {
        if ( ! in_array( $key, Field_Edit::CHOICE_KEYS, true ) ) {
            throw new \InvalidArgumentException( sprintf( 'choices item %d: a choice takes %s, not "%s". Set pictures and icons in the WPForms builder. %s', $number, implode( ', ', Field_Edit::CHOICE_KEYS ), mb_substr( $key, 0, 20 ), WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 'default' === $key && null !== $part && ! \rest_is_boolean( $part ) ) {
            throw new \InvalidArgumentException( sprintf( 'choices item %d: default must be true or false. %s', $number, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( in_array( $key, array( 'label', 'value' ), true ) && null !== $part && ! is_string( $part ) && ! is_int( $part ) && ! is_float( $part ) ) {
            throw new \InvalidArgumentException( sprintf( 'choices item %d: %s must be text. %s', $number, $key, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function decoded( $value ) {
        $decoded = is_string( $value ) ? json_decode( $value, true ) : null;
        return is_array( $decoded ) ? $decoded : $value;
    }

    protected static function where_fields_are_listed(): string {
        if ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_wpforms_get_form_fields' ) ) {
            return ', as wp_wpforms_get_form_fields lists it';
        }
        return \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_ability_wpforms_get_form' ) ? ', as WPForms\' wpforms/get-form ability lists it' : '';
    }

    protected static function lock_wait(): int {
        return WPForms_Store::LOCK_WAIT;
    }

    protected static function previewed_field( array $arguments ): ?array {
        $id       = isset( $arguments['form_id'] ) && is_numeric( $arguments['form_id'] ) ? (int) $arguments['form_id'] : 0;
        $field_id = isset( $arguments['field_id'] ) && is_numeric( $arguments['field_id'] ) ? (int) $arguments['field_id'] : 0;
        try {
            $form = WPForms_Store::require_form( $id );
        } catch ( \RuntimeException | \InvalidArgumentException $e ) {
            return null;
        }
        $fields = WPForms_Store::fields( $form['data'] );
        if ( ! isset( $fields[ $field_id ] ) ) {
            return null;
        }
        return array(
            'post'  => $form['post'],
            'field' => WPForms_Store::summary( $field_id, $fields[ $field_id ] ),
        );
    }
}
