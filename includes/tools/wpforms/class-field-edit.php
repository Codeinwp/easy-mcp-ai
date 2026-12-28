<?php

namespace Easy_MCP_AI\Tools\WPForms;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Refusal_Text;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Field_Edit {

    const BUILDER_SETTINGS = array(
        'conditional_logic' => 'its rules are made in the WPForms builder',
        'choices_other'     => 'the WPForms builder adds a choice of its own with it',
    );

    const EXCLUSIVE = array(
        array( 'read_only', 'required' ),
        array( 'choices_images', 'choices_icons' ),
    );

    const RANGES = array(
        array( 'min', 'max' ),
        array( 'limit_min', 'limit_count' ),
        array( 'min_size', 'max_size' ),
        array( 'min_width', 'max_width' ),
        array( 'min_height', 'max_height' ),
    );

    const CHOICE_KEYS = array( 'position', 'label', 'value', 'default' );

    public static function with_settings( array $field, array $settings ): array {
        if ( array() === $settings ) {
            return $field;
        }
        if ( array_key_exists( 'choices', $settings ) ) {
            throw new \InvalidArgumentException( 'Send the field\'s choices in the `choices` argument, not in `settings`. ' . WPForms_Store::NOTHING_CHANGED );
        }
        $draft = $field;
        foreach ( $settings as $key => $value ) {
            if ( ! is_scalar( $value ) ) {
                throw self::refused( 'settings.%1$s must be text, a number or true/false%2$s. %3$s', array( (string) $key, null === $value ? '; send "" to empty it' : '', WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $draft[ $key ] = is_bool( $value ) ? ( $value ? '1' : '' ) : (string) $value;
        }
        $before   = Field_Panel::read( $field );
        $settable = self::settable( $before['controls'] );
        $controls = Field_Panel::read( $draft )['controls'];
        if ( isset( $controls['step'], $controls['default_value'] ) ) {
            $controls['step']['max']   = '';
            $controls['default_value'] = array( 'min' => '', 'max' => '', 'step' => 'any' ) + $controls['default_value'];
        }
        $type     = (string) $field['type'];
        $changed  = array();
        foreach ( $settings as $key => $value ) {
            $key = (string) $key;
            if ( isset( $settable[ $key ] ) && self::holds( $field, $key, $settable, $value ) ) {
                continue;
            }
            $changed[ $key ] = true;
            $stored          = self::stored_value( $type, $key, $value, $controls );
            if ( null === $stored ) {
                unset( $field[ $key ] );
            } else {
                $field[ $key ] = $stored;
            }
        }
        foreach ( self::EXCLUSIVE as list( $first, $second ) ) {
            if ( ( isset( $changed[ $first ] ) || isset( $changed[ $second ] ) ) && ! empty( $field[ $first ] ) && ! empty( $field[ $second ] ) ) {
                throw new \InvalidArgumentException( sprintf( 'A field cannot have both %1$s and %2$s on; the WPForms builder turns %2$s off with %1$s. Send one of them as false. %3$s', $first, $second, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $after = Field_Panel::read( $field );
        self::require_ranges( $field, $after['controls'], $changed );
        self::require_step_in_range( $field, $after['controls'], $changed );
        $field = self::with_default_in_range( $field, $after['controls'], $changed, isset( $settings['default_value'] ) );
        if ( 'boolean' === $before['choice_default'] && 'one_of' === $after['choice_default'] ) {
            $field['choices'] = self::with_first_default( $field['choices'] ?? array() );
        }
        return $field;
    }

    private static function require_ranges( array $field, array $controls, array $changed ): void {
        foreach ( self::RANGES as list( $low, $high ) ) {
            $from = self::in_effect( $low, $field, $controls );
            $to   = self::in_effect( $high, $field, $controls );
            if ( ( isset( $changed[ $low ] ) || isset( $changed[ $high ] ) ) && is_numeric( $from ) && is_numeric( $to ) && (float) $from > (float) $to ) {
                throw new Detailed_Tool_Error( sprintf( 'settings.%1$s cannot be above settings.%2$s: the field would have %3$s and %4$s. %5$s', $low, $high, $from, $to, WPForms_Store::NOTHING_CHANGED ), sprintf( 'Send %s and %s together.', $low, $high ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }

    private static function require_step_in_range( array $field, array $controls, array $changed ): void {
        if ( isset( $controls['step'] ) && array() !== array_intersect_key( $changed, array_flip( array( 'min', 'max', 'step' ) ) ) ) {
            $length = self::range_length( $field, $controls );
            if ( (float) $length <= 0 ) {
                throw new \InvalidArgumentException( sprintf( 'settings.min and settings.max are both %s, which leaves a slider no step to take. Send a max above min. %s', self::in_effect( 'min', $field, $controls ), WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            self::require_in_range( 'step', self::in_effect( 'step', $field, $controls ), array( 'min' => '', 'max' => $length ) );
        }
    }

    private static function range_length( array $field, array $controls ): string {
        return (string) ( (float) self::in_effect( 'max', $field, $controls ) - (float) self::in_effect( 'min', $field, $controls ) );
    }

    private static function with_default_in_range( array $field, array $controls, array $changed, bool $sent ): array {
        $default = self::in_effect( 'default_value', $field, $controls );
        if ( ! is_numeric( $default ) || array() === array_intersect_key( $changed, array_flip( array( 'min', 'max', 'step', 'default_value' ) ) ) ) {
            return $field;
        }
        $range = array(
            'min' => self::in_effect( 'min', $field, $controls ),
            'max' => self::in_effect( 'max', $field, $controls ),
        );
        if ( $sent ) {
            self::require_in_range( 'default_value', $default, $range );
        } elseif ( is_numeric( $range['min'] ) && (float) $default < (float) $range['min'] ) {
            $default                = $range['min'];
            $field['default_value'] = $default;
        } elseif ( is_numeric( $range['max'] ) && (float) $default > (float) $range['max'] ) {
            $default                = $range['max'];
            $field['default_value'] = $default;
        }
        if ( 'number' === ( $controls['default_value']['kind'] ?? '' ) ) {
            self::require_step( 'default_value', $default, $range['min'], $controls['default_value']['step'] );
        }
        return $field;
    }

    private static function in_effect( string $key, array $field, array $controls ): string {
        $stored = $field[ $key ] ?? '';
        return is_numeric( $stored ) ? (string) $stored : ( $controls[ $key ]['value'] ?? '' );
    }

    private static function with_first_default( array $choices ): array {
        $found = false;
        foreach ( $choices as $key => $choice ) {
            if ( ! isset( $choice['default'] ) ) {
                continue;
            }
            if ( $found ) {
                unset( $choices[ $key ]['default'] );
            }
            $found = true;
        }
        return $choices;
    }

    public static function settings_of( array $field ): array {
        $settings = array();
        $controls = self::settable( Field_Panel::read( $field )['controls'] );
        if ( isset( $controls['step'], $controls['default_value'] ) ) {
            $controls['step']['max']          = self::range_length( $field, $controls );
            $controls['default_value']['max'] = self::in_effect( 'max', $field, $controls );
        }
        foreach ( $controls as $key => $control ) {
            $setting = array(
                'type'    => in_array( $control['kind'], array( 'boolean', 'number' ), true ) ? $control['kind'] : 'string',
                'default' => 'boolean' === $control['kind'] ? $control['checked'] : self::shown( $field, $key, $controls ),
            );
            if ( 'one_of' === $control['kind'] ) {
                $setting['options'] = $control['options'];
            }
            foreach ( array( 'min', 'max', 'step' ) as $bound ) {
                if ( 'number' === $control['kind'] && ! in_array( $control[ $bound ], array( '', 'any' ), true ) ) {
                    $setting[ $bound ] = $control[ $bound ];
                }
            }
            $settings[ $key ] = $setting;
        }
        return $settings;
    }

    private static function settable( array $controls ): array {
        return array_filter(
            array_diff_key( $controls, self::BUILDER_SETTINGS ),
            static function ( array $control ): bool {
                return 'fixed' !== $control['kind'];
            }
        );
    }

    private static function holds( array $field, string $key, array $controls, $value ): bool {
        if ( 'boolean' === $controls[ $key ]['kind'] ) {
            return \rest_is_boolean( $value ) && \rest_sanitize_boolean( $value ) === $controls[ $key ]['checked'];
        }
        return ! is_bool( $value ) && (string) $value === self::shown( $field, $key, $controls );
    }

    private static function shown( array $field, string $key, array $controls ): string {
        if ( 'one_of' === $controls[ $key ]['kind'] ) {
            return $controls[ $key ]['value'];
        }
        $value  = self::in_effect( $key, $field, $controls );
        $stored = $field[ $key ] ?? '';
        return is_string( $stored ) && html_entity_decode( $stored, ENT_QUOTES, 'UTF-8' ) === $value ? $stored : $value;
    }

    private static function stored_value( string $type, string $key, $value, array $controls ): ?string {
        if ( isset( self::BUILDER_SETTINGS[ $key ], $controls[ $key ] ) ) {
            throw new \InvalidArgumentException( sprintf( 'settings.%s cannot be set here: %s. %s', $key, self::BUILDER_SETTINGS[ $key ], WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $settable = self::settable( $controls );
        if ( ! isset( $settable[ $key ] ) ) {
            $why = isset( $controls[ $key ] ) ? 'WPForms\' builder sets %2$s of a %1$s field itself, so it cannot be sent. %3$s' : 'A %1$s field has no setting "%2$s". %3$s';
            throw self::refused( $why, array( $type, $key, WPForms_Store::NOTHING_CHANGED ), sprintf( 'The settings a %s field has: %s.', $type, implode( ', ', array_keys( $settable ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $control = $settable[ $key ];
        if ( 'boolean' === $control['kind'] ) {
            if ( ! \rest_is_boolean( $value ) ) {
                throw self::refused( 'settings.%1$s must be true or false, not %2$s. %3$s', array( $key, self::json( $value ), WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return \rest_sanitize_boolean( $value ) ? $control['value'] : null;
        }
        if ( is_bool( $value ) ) {
            throw new \InvalidArgumentException( sprintf( 'settings.%s takes %s, not true or false. %s', $key, 'number' === $control['kind'] ? 'a number' : 'text', WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $text = (string) $value;
        if ( 'one_of' === $control['kind'] && ! in_array( $text, $control['options'], true ) ) {
            throw self::refused( 'settings.%1$s cannot be %2$s. %3$s', array( $key, self::json( $value ), WPForms_Store::NOTHING_CHANGED ), sprintf( 'settings.%s must be one of: %s.', $key, implode( ', ', array_map( array( __CLASS__, 'json' ), $control['options'] ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 'number' === $control['kind'] && '' !== $text ) {
            self::require_number( $key, $text, $control );
        }
        if ( 'text' === $control['kind'] && preg_match( '/[\r\n]/', $text ) ) {
            throw new \InvalidArgumentException( sprintf( 'settings.%s is one line of text; the value sent has a line break. %s', $key, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $text;
    }

    private static function require_number( string $key, string $text, array $control ): void {
        if ( ! is_numeric( $text ) || trim( $text ) !== $text ) {
            throw self::refused( 'settings.%1$s must be a number, not %2$s. %3$s', array( $key, self::json( $text ), WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        self::require_in_range( $key, $text, $control );
        if ( 'step' === $key && (float) $text <= 0 ) {
            throw new \InvalidArgumentException( 'settings.step must be above 0. ' . WPForms_Store::NOTHING_CHANGED );
        }
        self::require_step( $key, $text, $control['min'], $control['step'] );
    }

    private static function require_step( string $key, string $text, string $min, string $step ): void {
        if ( ! is_numeric( $step ) || (float) $step <= 0 ) {
            return;
        }
        $from  = is_numeric( $min ) ? $min : '0';
        $steps = ( (float) $text - (float) $from ) / (float) $step;
        $whole = floor( (float) $from ) === (float) $from && floor( (float) $step ) === (float) $step;
        if ( abs( $steps - round( $steps ) ) > 0.000001 || ( $whole && floor( (float) $text ) !== (float) $text ) ) {
            throw self::refused( 'settings.%1$s goes up from %3$s in steps of %4$s, so it cannot be %2$s. %5$s', array( $key, self::json( $text ), $from, $step, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function require_in_range( string $key, string $text, array $range ): void {
        if ( is_numeric( $range['min'] ) && (float) $text < (float) $range['min'] ) {
            throw new \InvalidArgumentException( sprintf( 'settings.%s must be %s or more. %s', $key, $range['min'], WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( is_numeric( $range['max'] ) && (float) $text > (float) $range['max'] ) {
            throw new \InvalidArgumentException( sprintf( 'settings.%s must be %s or less. %s', $key, $range['max'], WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function with_choices( array $field, ?array $items ): array {
        if ( null === $items ) {
            return $field;
        }
        $type  = (string) $field['type'];
        $panel = Field_Panel::read( $field );
        if ( ! $panel['choices'] ) {
            throw new \InvalidArgumentException( sprintf( 'A %s field has no choices. %s', $type, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! empty( $field['dynamic_choices'] ) ) {
            throw new \InvalidArgumentException( 'This field takes its choices from posts or terms (dynamic_choices). Send settings { "dynamic_choices": "" } with the choices to list your own. ' . WPForms_Store::NOTHING_CHANGED );
        }
        if ( array() === $items ) {
            throw new \InvalidArgumentException( sprintf( 'choices must list at least one choice. %s', WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $stored  = isset( $field['choices'] ) && is_array( $field['choices'] ) ? $field['choices'] : array();
        $kept    = self::kept_keys( $items, $stored );
        $next    = array() === $stored ? 1 : max( array_map( 'intval', array_keys( $stored ) ) ) + 1;
        $choices = array();
        $new     = array();
        foreach ( $items as $index => $item ) {
            $key = $kept[ $index ];
            if ( null === $key ) {
                $key         = $next++;
                $new[ $key ] = true;
            }
            $choices[ $key ] = self::with_texts( isset( $stored[ $key ] ) && is_array( $stored[ $key ] ) ? $stored[ $key ] : array( 'value' => '' ), $item, $index + 1, $field );
        }
        $choices          = self::with_defaults( $choices, $items, $panel['choice_default'], $type );
        $field['choices'] = $choices;
        $saved = array() === $new ? array() : ( Field_Panel::read( $field )['values']['choices'] ?? array() );
        foreach ( array_keys( $new ) as $key ) {
            $field['choices'][ $key ] = $choices[ $key ] + ( isset( $saved[ $key ] ) && is_array( $saved[ $key ] ) ? $saved[ $key ] : array() );
        }
        self::require_other_last( $field['choices'] );
        return $field;
    }

    private static function kept_keys( array $items, array $stored ): array {
        $keys = array_keys( $stored );
        $kept = array_fill( 0, count( $items ), null );
        foreach ( $items as $index => $item ) {
            if ( ! isset( $item['position'] ) ) {
                continue;
            }
            $position = $item['position'];
            $position = is_int( $position ) || ( is_string( $position ) && ctype_digit( $position ) ) ? (int) $position : 0;
            if ( $position < 1 || $position > count( $keys ) ) {
                throw new \InvalidArgumentException( sprintf( 'choices item %d: position names one of the field\'s %d stored choices, counting from 1. Leave it out for a new choice. %s', $index + 1, count( $keys ), WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( in_array( $keys[ $position - 1 ], $kept, true ) ) {
                throw new \InvalidArgumentException( sprintf( 'choices names the stored choice at position %d twice. %s', $position, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $kept[ $index ] = $keys[ $position - 1 ];
        }
        foreach ( $items as $index => $item ) {
            if ( null !== $kept[ $index ] ) {
                continue;
            }
            foreach ( $stored as $key => $choice ) {
                if ( is_array( $choice ) && isset( $choice['label'], $item['label'] ) && (string) $choice['label'] === (string) $item['label'] && ! in_array( $key, $kept, true ) ) {
                    $kept[ $index ] = $key;
                    break;
                }
            }
        }
        return $kept;
    }

    private static function with_texts( array $choice, array $item, int $number, array $field ): array {
        if ( isset( $item['label'] ) ) {
            $choice['label'] = (string) $item['label'];
        }
        if ( ( isset( $item['label'] ) || ! isset( $choice['label'] ) ) && '' === trim( (string) ( $choice['label'] ?? '' ) ) ) {
            throw new \InvalidArgumentException( sprintf( 'choices item %d needs a label. %s', $number, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $value = isset( $item['value'] ) ? (string) $item['value'] : null;
        if ( null !== $value && (string) ( $choice['value'] ?? '' ) !== $value ) {
            if ( '' !== $value && empty( $field['show_values'] ) ) {
                throw new \InvalidArgumentException( sprintf( 'choices item %d sends a value, but this field submits each choice\'s label: WPForms uses values only while its show_values setting is on. %s', $number, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $choice['value'] = $value;
        }
        return $choice;
    }

    private static function with_defaults( array $choices, array $items, ?string $kind, string $type ): array {
        $keys  = array_keys( $choices );
        $asked = array();
        foreach ( $items as $index => $item ) {
            if ( ! isset( $item['default'] ) ) {
                continue;
            }
            if ( null === $kind ) {
                throw new \InvalidArgumentException( sprintf( 'A %s field has no default choice to set. %s', $type, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( \rest_sanitize_boolean( $item['default'] ) ) {
                $asked[] = $keys[ $index ];
            } else {
                unset( $choices[ $keys[ $index ] ]['default'] );
            }
        }
        if ( 'one_of' === $kind && count( $asked ) > 1 ) {
            throw new \InvalidArgumentException( sprintf( 'This %s field selects one choice, so one choice at most can be the default. %s', $type, WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        foreach ( $keys as $key ) {
            if ( in_array( $key, $asked, true ) ) {
                $choices[ $key ]['default'] = '1';
            } elseif ( 'one_of' === $kind && array() !== $asked ) {
                unset( $choices[ $key ]['default'] );
            }
        }
        return $choices;
    }

    private static function require_other_last( array $choices ): void {
        array_pop( $choices );
        foreach ( $choices as $choice ) {
            if ( ! empty( $choice['other'] ) ) {
                throw new \InvalidArgumentException( sprintf( 'The choice "%s" is this field\'s Other option, which WPForms keeps last. %s', mb_substr( (string) ( $choice['label'] ?? '' ), 0, 40 ), WPForms_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }

    private static function refused( string $format, array $values, string $details = '' ): Detailed_Tool_Error {
        return new Detailed_Tool_Error( Refusal_Text::fit( $format, $values, 1 ), $details );
    }

    private static function json( $value ): string {
        $text = wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
        return is_string( $text ) ? $text : gettype( $value );
    }
}
