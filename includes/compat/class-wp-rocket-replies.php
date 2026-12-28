<?php

namespace Easy_MCP_AI\Compat;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Delete_Outcome;
use Easy_MCP_AI\Tools\Posts\Update_Post;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Wp_Rocket_Replies {

    const READ_ABILITY = 'wp-rocket/get-options';

    const SETTINGS_OPTION = 'wp_rocket_settings';

    const SWITCH_TEXT = array( '1', '0', 'true', 'yes', 'on' );

    public static function describe(): string {
        return 'Send option_value as true or false for a setting that is on or off, and as a list for a setting that holds a list; a value WP Rocket would misread is refused.';
    }

    public static function input_refusal( array $arguments ): ?string {
        $option = $arguments['option_name'] ?? null;
        $value  = $arguments['option_value'] ?? null;
        if ( ! is_string( $option ) || null === $value ) {
            return null;
        }
        $expected = self::expected( self::option_schema( $option ), $value );
        return null === $expected ? null : Refusal_Text::fit(
            'Refused: option_value for %2$s must be %3$s, not %1$s. Nothing was changed.',
            array( Update_Post::shown( $value ), $option, $expected ),
            0,
            Detailed_Tool_Error::MAX_DETAILS
        );
    }

    private static function expected( array $schema, $value ): ?string {
        $type = $schema['type'] ?? null;
        $enum = isset( $schema['enum'] ) && is_array( $schema['enum'] ) ? array_values( $schema['enum'] ) : array();
        if ( 'array' === $type ) {
            return is_array( $value ) ? null : 'a list of text';
        }
        if ( array( 0, 1 ) === $enum ) {
            return self::is_switch_value( $value ) ? null : 'true or false';
        }
        if ( array() !== $enum ) {
            $sent = 'integer' === $type && Update_Post::is_whole_number( $value ) ? (int) $value : $value;
            return in_array( $sent, $enum, true ) ? null : 'one of ' . implode( ', ', array_map( array( Update_Post::class, 'shown' ), $enum ) );
        }
        if ( 'integer' === $type ) {
            return Update_Post::is_whole_number( $value ) && (int) $value >= 0 ? null : 'a whole number of 0 or more';
        }
        return null;
    }

    private static function is_switch_value( $value ): bool {
        if ( is_string( $value ) ) {
            return in_array( strtolower( $value ), self::SWITCH_TEXT, true );
        }
        return is_bool( $value ) || 0 === $value || 1 === $value;
    }

    private static function option_schema( string $option ): array {
        $ability = function_exists( 'wp_get_ability' ) ? \wp_get_ability( self::READ_ABILITY ) : null;
        if ( ! is_object( $ability ) || ! method_exists( $ability, 'get_output_schema' ) ) {
            return array();
        }
        $schema = $ability->get_output_schema()['properties'][ $option ] ?? null;
        return is_array( $schema ) ? $schema : array();
    }

    public static function stored(): ?array {
        $row = Delete_Outcome::stored_option( self::SETTINGS_OPTION );
        if ( null === $row ) {
            return null;
        }
        return is_array( $row[1] ) ? $row[1] : array();
    }

    public static function reply( $input, $result, array $before ) {
        $option = is_array( $input ) ? ( $input['option_name'] ?? null ) : null;
        $after  = self::stored();
        if ( ! is_string( $option ) || null === $after || ! array_key_exists( $option, $after ) || ! is_array( $result ) || true !== ( $result['success'] ?? null ) ) {
            return $result;
        }
        $stored  = $after[ $option ];
        $changed = ! self::same( $before[ $option ] ?? null, $stored );
        $reply   = array_replace( array( 'changed' => $changed ), $result, array( 'new_value' => $stored ) );
        if ( array_key_exists( $option, $before ) ) {
            $reply['previous_value'] = $before[ $option ];
        }
        if ( ! self::same( $result['new_value'] ?? null, $stored ) || ! self::holds( $stored, $input['option_value'] ?? null ) ) {
            $reply['message'] = sprintf( 'WP Rocket stored another value for %s than it was given: new_value is what is stored.', $option );
        } elseif ( ! $changed ) {
            $reply['message'] = sprintf( 'Nothing changed: %s holds what it held before the call.', $option );
        }
        return $reply;
    }

    private static function holds( $stored, $sent ): bool {
        $text = static function ( $value ): string {
            return is_scalar( $value ) ? trim( (string) preg_replace( '/\s+/', ' ', (string) $value ) ) : '';
        };
        if ( is_array( $stored ) && is_array( $sent ) ) {
            return array() === array_diff( array_map( $text, $sent ), array_map( $text, $stored ) );
        }
        return ! is_string( $stored ) || ! is_string( $sent ) || $text( $stored ) === $text( $sent );
    }

    private static function same( $one, $other ): bool {
        if ( is_array( $one ) && is_array( $other ) ) {
            return array_values( $one ) === array_values( $other );
        }
        return is_scalar( $one ) && is_scalar( $other ) ? (string) $one === (string) $other : $one === $other;
    }
}
