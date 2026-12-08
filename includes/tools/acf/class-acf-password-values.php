<?php

namespace Easy_MCP_AI\Tools\ACF;

use Easy_MCP_AI\Database_Read;
use Easy_MCP_AI\Nested_Secrets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Acf_Password_Values {

    const STORED_TYPE = 's:4:"type";s:8:"password";';

    const META_READERS = array(
        'post'    => 'get_post_meta',
        'user'    => 'get_user_meta',
        'term'    => 'get_term_meta',
        'comment' => 'get_comment_meta',
    );

    const REPLY_TOOLS = array(
        'wp_get_post_full' => array( 'post', 'id', array( 'meta', 'post.meta' ) ),
        'wp_get_post_meta' => array( 'post', 'post_id', array( 'meta' ) ),
        'wp_get_user_meta' => array( 'user', 'user_id', array( 'meta' ) ),
        'wp_get_term_meta' => array( 'term', 'term_id', array( 'meta' ) ),
    );

    const CACHE_GROUPS = array(
        'post_meta'    => 'post',
        'term_meta'    => 'term',
        'comment_meta' => 'comment',
    );

    const MAX_DEPTH = 10;

    private static $keys = null;

    private static $keys_unread = false;

    public static function reset(): void {
        self::$keys        = null;
        self::$keys_unread = false;
    }

    public static function hides( string $meta_type, $object_id, string $key ): bool {
        $reader = self::META_READERS[ $meta_type ] ?? '';
        if ( '' === $key || '' === $reader || ! function_exists( $reader ) || (int) $object_id < 1 ) {
            return false;
        }
        return self::is_password_reference( $reader( (int) $object_id, '_' . $key, true ) );
    }

    public static function hides_in_post_meta( int $post_id, string $key ): bool {
        global $wpdb;
        if ( '' === $key || $post_id < 1 || ! is_object( $wpdb ) || ( array() === self::field_keys() && ! self::$keys_unread ) ) {
            return false;
        }
        $read      = new Database_Read( $wpdb );
        $reference = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s ORDER BY meta_id LIMIT 1", $post_id, '_' . $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one row, read without loading the post's meta into the cache.
        return $read->failed() || self::is_password_reference( $reference );
    }

    public static function cached( string $group, string $key, $value ): array {
        if ( ! is_array( $value ) || ! isset( self::CACHE_GROUPS[ $group ] ) ) {
            return array( $value, array() );
        }
        $paths = array();
        foreach ( $value as $name => $member ) {
            $name = (string) $name;
            if ( self::holds_nothing( $member ) || ! self::hides_cached( $group, $key, $name ) ) {
                continue;
            }
            $masked = is_array( $member ) ? array_map( array( self::class, 'masked_value' ), $member ) : Nested_Secrets::MASK;
            if ( $masked === $member ) {
                continue;
            }
            $value[ $name ] = $masked;
            $paths[]        = $name;
        }
        return array( $value, $paths );
    }

    public static function hides_cached( string $group, string $key, string $name ): bool {
        return isset( self::CACHE_GROUPS[ $group ] ) && self::hides( self::CACHE_GROUPS[ $group ], $key, $name );
    }

    public static function masked_value( $value ) {
        return self::holds_nothing( $value ) ? $value : Nested_Secrets::MASK;
    }

    private static function holds_nothing( $value ): bool {
        return null === $value || '' === $value || false === $value;
    }

    public static function keys_unread(): bool {
        self::field_keys();
        return self::$keys_unread;
    }

    public static function is_password_reference( $reference, ?array $keys = null ): bool {
        if ( ! is_string( $reference ) || '' === $reference || strlen( $reference ) > 255 ) {
            return false;
        }
        if ( null === $keys ) {
            $keys = self::field_keys();
            if ( self::$keys_unread && 0 === strpos( $reference, 'field_' ) ) {
                return true;
            }
        }
        if ( isset( $keys[ $reference ] ) ) {
            return true;
        }
        foreach ( $keys as $key => $_ ) {
            $tail = '_' . $key;
            if ( strlen( $reference ) > strlen( $tail ) && substr( $reference, -strlen( $tail ) ) === $tail ) {
                return true;
            }
        }
        return false;
    }

    public static function field_keys(): array {
        if ( null !== self::$keys ) {
            return self::$keys;
        }
        $keys = array();
        if ( function_exists( 'acf_get_field_groups' ) && function_exists( 'acf_get_fields' ) ) {
            foreach ( (array) \acf_get_field_groups() as $group ) {
                if ( is_array( $group ) && isset( $group['key'] ) ) {
                    self::collect( (array) \acf_get_fields( $group['key'] ), $keys, 0 );
                }
            }
        }
        foreach ( self::stored_keys() as $key ) {
            $keys[ $key ] = true;
        }
        self::$keys = $keys;
        return $keys;
    }

    public static function mask_reply( string $tool, $result, array $arguments ) {
        if ( ! isset( self::REPLY_TOOLS[ $tool ] ) || ! is_array( $result ) ) {
            return $result;
        }
        list( $type, $id_at, $members ) = self::REPLY_TOOLS[ $tool ];
        $id = $arguments[ $id_at ] ?? null;
        if ( ! is_numeric( $id ) || (int) $id < 1 ) {
            return $result;
        }
        $paths = array();
        foreach ( $members as $member ) {
            $map = self::member( $result, $member );
            if ( ! is_array( $map ) ) {
                continue;
            }
            foreach ( $map as $name => $value ) {
                if ( self::hides( $type, (int) $id, (string) $name ) ) {
                    $map[ $name ] = self::masked( $value, $member . '.' . $name, $paths );
                }
            }
            $result = self::with_member( $result, $member, $map );
        }
        if ( isset( $result['key'] ) && is_string( $result['key'] ) && array_key_exists( 'value', $result ) && self::hides( $type, (int) $id, $result['key'] ) ) {
            $result['value'] = self::masked( $result['value'], 'value', $paths );
        }
        if ( array() === $paths ) {
            return $result;
        }
        $listed             = isset( $result['redacted'] ) && is_array( $result['redacted'] ) ? array_values( $result['redacted'] ) : array();
        $result['redacted'] = array_values( array_unique( array_merge( $listed, $paths ) ) );
        return $result;
    }

    private static function masked( $value, string $path, array &$paths ) {
        if ( is_array( $value ) && array() !== $value && array_keys( $value ) === range( 0, count( $value ) - 1 ) ) {
            foreach ( $value as $i => $item ) {
                $value[ $i ] = self::masked_one( $item, $path . '.' . $i, $paths );
            }
            return $value;
        }
        return self::masked_one( $value, $path, $paths );
    }

    private static function masked_one( $value, string $path, array &$paths ) {
        if ( self::holds_nothing( $value ) ) {
            return $value;
        }
        $paths[] = $path;
        return Nested_Secrets::MASK;
    }

    private static function collect( array $fields, array &$keys, int $depth ): void {
        foreach ( $fields as $field ) {
            if ( ! is_array( $field ) ) {
                continue;
            }
            if ( 'password' === ( $field['type'] ?? '' ) && isset( $field['key'] ) && is_string( $field['key'] ) && '' !== $field['key'] ) {
                $keys[ $field['key'] ] = true;
            }
            if ( $depth >= self::MAX_DEPTH ) {
                continue;
            }
            if ( isset( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
                self::collect( $field['sub_fields'], $keys, $depth + 1 );
            }
            foreach ( isset( $field['layouts'] ) && is_array( $field['layouts'] ) ? $field['layouts'] : array() as $layout ) {
                if ( is_array( $layout ) && isset( $layout['sub_fields'] ) && is_array( $layout['sub_fields'] ) ) {
                    self::collect( $layout['sub_fields'], $keys, $depth + 1 );
                }
            }
        }
    }

    private static function stored_keys(): array {
        global $wpdb;
        if ( ! is_object( $wpdb ) || ! isset( $wpdb->posts ) || ! method_exists( $wpdb, 'get_col' ) || ! method_exists( $wpdb, 'prepare' ) || ! method_exists( $wpdb, 'esc_like' ) ) {
            return array();
        }
        $read = new Database_Read( $wpdb );
        $keys = $wpdb->get_col( $wpdb->prepare( "SELECT post_name FROM {$wpdb->posts} WHERE post_type = %s AND post_content LIKE %s", 'acf-field', '%' . $wpdb->esc_like( self::STORED_TYPE ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- read once per request; the table name is core's.
        if ( $read->failed() ) {
            self::$keys_unread = true;
            return array();
        }
        return array_values( array_filter( array_map( 'strval', is_array( $keys ) ? $keys : array() ) ) );
    }

    private static function member( array $node, string $path ) {
        foreach ( explode( '.', $path ) as $key ) {
            if ( ! is_array( $node ) || ! array_key_exists( $key, $node ) ) {
                return null;
            }
            $node = $node[ $key ];
        }
        return $node;
    }

    private static function with_member( array $node, string $path, $value ): array {
        $keys = explode( '.', $path );
        $key  = array_shift( $keys );
        $node[ $key ] = array() === $keys ? $value : self::with_member( (array) $node[ $key ], implode( '.', $keys ), $value );
        return $node;
    }
}
