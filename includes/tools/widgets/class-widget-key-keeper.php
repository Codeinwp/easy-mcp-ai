<?php
namespace Easy_MCP_AI\Tools\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Widget_Key_Keeper {

    public static function during( string $widget_id, ?array $sent, $handed, callable $dispatch ) {
        $keep = self::keeper( $widget_id, $sent, $handed );
        add_filter( 'widget_update_callback', $keep, PHP_INT_MIN, 4 );
        try {
            return $dispatch();
        } finally {
            remove_filter( 'widget_update_callback', $keep, PHP_INT_MIN );
        }
    }

    public static function as_json_body( array $settings ): array {
        $decoded = json_decode( (string) wp_json_encode( $settings ), true );
        return is_array( $decoded ) ? $decoded : $settings;
    }

    public static function save_of_request( string $method, string $path, array $query, array $body ): ?array {
        if ( ! in_array( strtoupper( $method ), array( 'POST', 'PUT', 'PATCH' ), true ) ) {
            return null;
        }
        if ( 1 !== preg_match( '#^/wp/v2/widgets(?:/([\w\-]+))?$#i', $path, $m ) ) {
            return null;
        }
        $body  = self::as_json_body( $body );
        $param = static function ( string $key ) use ( $query, $body ) {
            return $body[ $key ] ?? $query[ $key ] ?? null;
        };
        $id = $param( 'id' );
        if ( null === $id && isset( $m[1] ) && '' !== $m[1] ) {
            $id = $m[1];
        }
        if ( null !== $id ) {
            if ( ! is_string( $id ) ) {
                return null;
            }
            $parsed = wp_parse_widget_id( $id );
            if ( ! isset( $parsed['number'] ) ) {
                return null;
            }
            $id_base = $parsed['id_base'];
        } else {
            $id_base = $param( 'id_base' );
            if ( ! is_string( $id_base ) || '' === $id_base ) {
                return null;
            }
            $parsed = null;
        }
        $instance = $param( 'instance' );
        if ( null !== $instance ) {
            $handed = null !== $parsed && is_array( $instance ) ? self::instance_of( $instance ) : null;
            return null === $handed ? null : array(
                'widget' => $id_base . '-' . $parsed['number'],
                'handed' => $handed[0],
            );
        }
        $form_data = $param( 'form_data' );
        if ( ! is_string( $form_data ) ) {
            return null;
        }
        $form = array();
        parse_str( $form_data, $form );
        if ( ! empty( $form['delete_widget'] ) ) {
            return null;
        }
        $settings = $form[ 'widget-' . $id_base ] ?? null;
        if ( is_array( $settings ) ) {
            foreach ( $settings as $number => $handed ) {
                return array(
                    'widget' => $id_base . '-' . $number,
                    'handed' => $handed,
                );
            }
            return null;
        }
        if ( isset( $form['id_base'] ) && $form['id_base'] === $id_base ) {
            $number = ! empty( $form['multi_number'] ) ? (int) $form['multi_number'] : (int) ( $form['widget_number'] ?? 0 );
            return array(
                'widget' => $id_base . '-' . $number,
                'handed' => array(),
            );
        }
        return null;
    }

    private static function instance_of( array $instance ): ?array {
        if ( isset( $instance['raw'] ) ) {
            if ( '' === $instance['raw'] ) {
                return array( array() );
            }
            return is_array( $instance['raw'] ) ? array( $instance['raw'] ) : null;
        }
        if ( ! isset( $instance['encoded'], $instance['hash'] ) || ! is_string( $instance['encoded'] ) || ! is_string( $instance['hash'] ) ) {
            return null;
        }
        $serialized = base64_decode( $instance['encoded'] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- core's own reading of an encoded instance.
        if ( ! is_string( $serialized ) || ! hash_equals( wp_hash( $serialized ), $instance['hash'] ) ) {
            return null;
        }
        $settings = unserialize( $serialized, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- the value core itself signed and unserializes; no class is allowed here.
        return is_object( $settings ) ? null : array( $settings );
    }

    private static function keeper( string $widget_id, ?array $sent, $handed ): callable {
        return static function ( $instance, $new_instance, $old_instance, $widget ) use ( $widget_id, $sent, $handed ) {
            if ( ! is_array( $instance ) || ! is_array( $old_instance ) || ! is_object( $widget )
                || ! isset( $widget->id_base, $widget->number )
                || $widget->id_base . '-' . $widget->number !== $widget_id
                || $handed !== $new_instance ) {
                return $instance;
            }
            $asked = null !== $sent ? $sent : ( is_array( $handed ) ? $handed : array() );
            $kept  = self::removed_keys( $instance, $old_instance, $asked );
            if ( array() === $kept || self::derives_from( $instance, $old_instance, $asked, $kept ) ) {
                return $instance;
            }
            return $instance + $kept;
        };
    }

    private static function removed_keys( array $instance, array $old_instance, array $sent ): array {
        $removed = array();
        foreach ( $old_instance as $key => $value ) {
            if ( array_key_exists( $key, $instance ) ) {
                continue;
            }
            if ( array_key_exists( $key, $sent ) && ! self::same( $sent[ $key ], $value ) ) {
                continue;
            }
            $removed[ $key ] = $value;
        }
        return $removed;
    }

    private static function derives_from( array $instance, array $old_instance, array $sent, array $removed ): bool {
        foreach ( $instance as $key => $value ) {
            $explained = array_key_exists( $key, $sent )
                ? self::same( $value, $sent[ $key ] ) || self::cleaned( $value, $sent[ $key ] )
                : array_key_exists( $key, $old_instance ) && self::same( $value, $old_instance[ $key ] );
            if ( $explained ) {
                continue;
            }
            foreach ( $removed as $stored ) {
                if ( self::same( $value, $stored ) ) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function cleaned( $value, $sent ): bool {
        return is_string( $value ) && is_string( $sent ) && sanitize_text_field( $sent ) === $value;
    }

    private static function same( $a, $b ): bool {
        return is_scalar( $a ) && is_scalar( $b ) ? (string) $a === (string) $b : $a === $b;
    }
}
