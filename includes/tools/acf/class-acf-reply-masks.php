<?php

namespace Easy_MCP_AI\Tools\ACF;

use Easy_MCP_AI\Nested_Secrets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Acf_Reply_Masks {

    public static function apply( array $reply, array $fields ): array {
        if ( ! isset( $reply['acf_fields'] ) || ! is_array( $reply['acf_fields'] ) ) {
            return $reply;
        }
        $paths  = array();
        $values = self::masked( $reply['acf_fields'], $fields, 'acf_fields.', $paths );
        if ( array() === $paths ) {
            return $reply;
        }
        $reply['acf_fields'] = $values;
        $reply['redacted']   = Nested_Secrets::listed( $paths );
        return $reply;
    }

    public static function masked( array $values, array $fields, string $prefix, array &$paths ): array {
        $values = self::row( $values, $fields, $prefix, $paths );
        foreach ( $fields as $field ) {
            $name = is_array( $field ) ? (string) ( $field['name'] ?? '' ) : '';
            if ( '' !== $name ) {
                $values = self::source( $values, $field, $name, $prefix, $paths );
            }
        }
        return $values;
    }

    private static function row( array $values, array $fields, string $path, array &$paths ): array {
        foreach ( $fields as $field ) {
            if ( ! is_array( $field ) ) {
                continue;
            }
            foreach ( array_unique( array( (string) ( $field['name'] ?? '' ), (string) ( $field['__name'] ?? '' ) ) ) as $name ) {
                if ( '' !== $name && array_key_exists( $name, $values ) ) {
                    $values[ $name ] = self::value( $values[ $name ], $field, $path . $name, $paths );
                }
            }
        }
        return $values;
    }

    private static function value( $value, array $field, string $path, array &$paths ) {
        $type = $field['type'] ?? '';
        if ( 'password' === $type ) {
            if ( null === $value || '' === $value || false === $value ) {
                return $value;
            }
            $paths[] = $path;
            return Nested_Secrets::MASK;
        }
        if ( ! is_array( $value ) ) {
            return $value;
        }
        if ( 'group' === $type || ( 'clone' === $type && 'group' === ( $field['display'] ?? '' ) ) ) {
            return self::row( $value, Acf_Sent_Fields::sub_fields( $field ), $path . '.', $paths );
        }
        foreach ( $value as $i => $row ) {
            $sub_fields = Acf_Sent_Fields::row_fields( $field, $row );
            if ( is_array( $row ) && null !== $sub_fields ) {
                $value[ $i ] = self::row( $row, $sub_fields, $path . '.' . $i . '.', $paths );
            }
        }
        return $value;
    }

    private static function source( array $values, array $field, string $name, string $prefix, array &$paths ): array {
        $member = $name . '_source';
        if ( ! isset( $values[ $member ] ) || ! is_array( $values[ $member ] ) || ! array_key_exists( 'formatted_value', $values[ $member ] ) ) {
            return $values;
        }
        $at    = $prefix . $member . '.formatted_value';
        $shown = self::value( $values[ $member ]['formatted_value'], $field, $at, $paths );
        $named = Nested_Secrets::for_reply( array( $name => $shown ) );
        foreach ( $named[1] as $path ) {
            $paths[] = 0 === strpos( $path, $name ) ? $at . substr( $path, strlen( $name ) ) : $at;
        }
        $values[ $member ]['formatted_value'] = is_array( $named[0] ) ? $named[0][ $name ] : $named[0];
        return $values;
    }
}
