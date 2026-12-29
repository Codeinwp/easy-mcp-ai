<?php

namespace Easy_MCP_AI\Tools\ACF;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Acf_Sent_Fields {

    const LAYOUT_KEYS = array( 'acf_fc_layout', 'acf_fc_layout_disabled', 'acf_fc_layout_custom_label' );

    const CONTROL_KEYS = array( '_acf_field_key_map', '_acf_field_group_scope' );

    public static function refuse_duplicates( array $sent, callable $resolve ): void {
        self::refuse_in_row( $sent, $resolve, '', false );
    }

    public static function sub_fields( array $field ): array {
        return isset( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ? $field['sub_fields'] : array();
    }

    public static function layouts( array $field ): array {
        return isset( $field['layouts'] ) && is_array( $field['layouts'] ) ? $field['layouts'] : array();
    }

    private static function layout( array $field, $name ): ?array {
        foreach ( self::layouts( $field ) as $layout ) {
            if ( is_array( $layout ) && is_string( $name ) && ( $layout['name'] ?? null ) === $name ) {
                return self::sub_fields( $layout );
            }
        }
        return null;
    }

    private static function refuse_in_row( array $row, callable $resolve, string $path, bool $layout_row ): void {
        $seen = array();
        foreach ( $row as $name => $value ) {
            $name = (string) $name;
            if ( $layout_row && in_array( $name, self::LAYOUT_KEYS, true ) ) {
                continue;
            }
            $field = $resolve( $name );
            if ( ! is_array( $field ) || ! isset( $field['key'] ) ) {
                continue;
            }
            $key = (string) $field['key'];
            if ( isset( $seen[ $key ] ) ) {
                throw new Detailed_Tool_Error(
                    'Nothing was changed: fields names one ACF field twice, so only one of the two values would be saved. Send it once; the details name both.',
                    sprintf( '"%1$s" and "%2$s" are both the field %3$s (%4$s).', $path . $seen[ $key ], $path . $name, (string) ( $field['name'] ?? '' ), $key )
                );
            }
            $seen[ $key ] = $name;
            self::refuse_in_value( $value, $field, $path . $name );
        }
    }

    private static function refuse_in_value( $value, array $field, string $path ): void {
        if ( ! is_array( $value ) ) {
            return;
        }
        $type = $field['type'] ?? '';
        if ( self::is_group( $field ) ) {
            $sub_fields = self::sub_fields( $field );
            $resolve    = 'group' === $type ? self::resolver( $sub_fields ) : static function ( string $name ) use ( $field, $sub_fields ): ?array {
                return self::sub_field( $name, $field, $sub_fields );
            };
            self::refuse_in_row( $value, $resolve, $path . '.', false );
            return;
        }
        if ( 'repeater' !== $type && 'flexible_content' !== $type ) {
            return;
        }
        foreach ( $value as $i => $row ) {
            $sub_fields = self::row_fields( $field, $row );
            if ( is_array( $row ) && null !== $sub_fields ) {
                self::refuse_in_row( $row, self::resolver( $sub_fields ), $path . '.' . $i . '.', 'flexible_content' === $type );
            }
        }
    }

    public static function row_fields( array $field, $row ): ?array {
        switch ( $field['type'] ?? '' ) {
            case 'repeater':
                return self::sub_fields( $field );
            case 'flexible_content':
                return is_array( $row ) ? self::layout( $field, $row['acf_fc_layout'] ?? null ) : null;
        }
        return null;
    }

    public static function unmatched( $value, array $field, string $path ): array {
        if ( ! is_array( $value ) ) {
            return array();
        }
        if ( self::is_group( $field ) ) {
            return self::unmatched_in_row( $value, self::sub_fields( $field ), $field, $path );
        }
        if ( ! in_array( $field['type'] ?? '', array( 'repeater', 'flexible_content' ), true ) ) {
            return array();
        }
        $unmatched = array();
        foreach ( $value as $i => $row ) {
            $sub_fields = self::row_fields( $field, $row );
            if ( is_array( $row ) && null !== $sub_fields ) {
                $unmatched += self::unmatched_in_row( $row, $sub_fields, $field, $path . '.' . $i );
            } else {
                $unmatched[ $path . '.' . $i ] = '';
            }
        }
        return $unmatched;
    }

    private static function unmatched_in_row( array $row, array $sub_fields, array $field, string $path ): array {
        $unmatched = array();
        foreach ( $row as $name => $value ) {
            $name = (string) $name;
            if ( 'flexible_content' === ( $field['type'] ?? '' ) && in_array( $name, self::LAYOUT_KEYS, true ) ) {
                continue;
            }
            $sub = self::sub_field( $name, $field, $sub_fields );
            if ( null === $sub ) {
                $unmatched[ $path . '.' . $name ] = self::respelling( $name, $field, $sub_fields );
                continue;
            }
            $unmatched += self::unmatched( $value, $sub, $path . '.' . $name );
        }
        return $unmatched;
    }

    public static function is_group( array $field ): bool {
        return in_array( $field['type'] ?? '', array( 'group', 'clone' ), true );
    }

    public static function emptied( $value, array $field ) {
        if ( ! in_array( $value, array( null, '', array() ), true ) || ! self::is_group( $field ) ) {
            return $value;
        }
        $emptied   = array();
        $has_clone = 'clone' === $field['type'];
        foreach ( self::sub_fields( $field ) as $sub_field ) {
            $sub_value                             = self::emptied( '', $sub_field );
            $emptied[ (string) $sub_field['key'] ] = $sub_value;
            $has_clone                             = $has_clone || '' !== $sub_value;
        }
        return $has_clone ? $emptied : $value;
    }

    public static function sent_by( array $field ): string {
        return self::is_group( $field ) ? '_name' : 'name';
    }

    public static function sub_field( string $name, array $field, array $sub_fields ): ?array {
        return self::find( $name, $sub_fields, array( 'key', self::sent_by( $field ) ) );
    }

    public static function respelling( string $name, array $field, array $sub_fields ): string {
        $meant = self::find( $name, $sub_fields, array( 'name', '_name', '__name' ) );
        return (string) ( $meant[ self::sent_by( $field ) ] ?? '' );
    }

    public static function respelling_notices( array $unmatched ): array {
        $notices = array();
        foreach ( $unmatched as $path => $name ) {
            if ( '' !== $name ) {
                $notices[] = sprintf( 'Send %1$s as %2$s, the name ACF saves that sub field by.', $path, $name );
            }
        }
        return $notices;
    }

    private static function find( string $name, array $fields, array $settings ): ?array {
        foreach ( $settings as $setting ) {
            foreach ( $fields as $field ) {
                if ( is_array( $field ) && ( $field[ $setting ] ?? null ) === $name ) {
                    return $field;
                }
            }
        }
        return null;
    }

    public static function refuse_rest_duplicates( array $acf ): void {
        $key_map = isset( $acf['_acf_field_key_map'] ) && is_array( $acf['_acf_field_key_map'] ) ? $acf['_acf_field_key_map'] : array();
        $lookup  = static function ( string $sent ) use ( $key_map ): ?string {
            if ( in_array( $sent, self::CONTROL_KEYS, true ) ) {
                return null;
            }
            $name = $key_map[ $sent ] ?? $sent;
            return is_string( $name ) ? $name : null;
        };
        $by_key  = array();
        $by_name = array();
        foreach ( array_keys( $acf ) as $sent ) {
            $name  = $lookup( (string) $sent );
            $field = null !== $name && acf_is_field_key( $name ) ? acf_get_field( $name ) : null;
            if ( is_array( $field ) ) {
                $by_key[ $name ] = $field;
                $by_name[ (string) ( $field['name'] ?? '' ) ][] = $field;
            }
        }
        self::refuse_duplicates(
            $acf,
            static function ( string $sent ) use ( $lookup, $by_key, $by_name ): ?array {
                $name = $lookup( $sent );
                if ( null === $name ) {
                    return null;
                }
                if ( isset( $by_key[ $name ] ) ) {
                    return $by_key[ $name ];
                }
                if ( isset( $by_name[ $name ] ) ) {
                    return $by_name[ $name ][0];
                }
                $field = acf_get_field( $name );
                return is_array( $field ) && ( $field['name'] ?? null ) === $name ? $field : null;
            }
        );
    }

    public static function resolver( array $fields ): callable {
        return static function ( string $name ) use ( $fields ): ?array {
            $field = acf_search_fields( $name, $fields );
            return is_array( $field ) ? $field : null;
        };
    }
}
