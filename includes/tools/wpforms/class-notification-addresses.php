<?php

namespace Easy_MCP_AI\Tools\WPForms;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Notification_Addresses {

    const SMART_TAG = '~^\{([a-z0-9_]+)(|[ =][^\n}]*)\}$~';

    const ADDRESS_TAGS = array( 'admin_email', 'user_email' );

    const NEVER_ADDRESS = array( 'form_id', 'page_id', 'page_url', 'date', 'user_ip', 'user_id', 'author_id', 'url_referer', 'url_login', 'url_logout', 'url_register', 'url_lost_password', 'unique_value', 'order_summary', 'trial_end_date', 'trial_first_payment' );

    const KEYED_TAGS = array( 'query_var', 'user_meta' );

    public static function list_problem( string $list, array $data ): ?string {
        $entries = self::entries( $list );
        if ( array() === $entries ) {
            return 'holds no address, so WPForms would mail no one';
        }
        foreach ( $entries as $entry ) {
            if ( ! self::is_address( $entry ) && ! self::may_hold_address( $entry, $data ) ) {
                return sprintf( 'holds "%s", which WPForms would %s when it mails', $entry, '' === sanitize_email( $entry ) ? 'drop' : 'send to as ' . sanitize_email( $entry ) );
            }
        }
        return null;
    }

    public static function sends_to_someone( string $list, array $data ): bool {
        foreach ( self::entries( $list ) as $entry ) {
            if ( '' !== sanitize_email( $entry ) || self::may_hold_address( $entry, $data ) ) {
                return true;
            }
        }
        return false;
    }

    public static function is_from( string $value, array $data ): bool {
        return self::is_address_tag( $value, $data ) || self::is_from_address( $value );
    }

    public static function is_reply_to( string $value, array $data ): bool {
        $address = $value;
        if ( preg_match( '/^(.+) (<.+>)$/', $value, $matches ) ) {
            $address = trim( $matches[2], '<> ' );
        }
        return self::is_address_tag( $address, $data ) || false !== is_email( $address );
    }

    private static function entries( string $list ): array {
        return array_values( array_filter( array_map( 'trim', explode( ',', $list ) ), 'strlen' ) );
    }

    private static function is_address( string $entry ): bool {
        return '' !== $entry && sanitize_email( $entry ) === $entry && false !== is_email( $entry );
    }

    private static function is_from_address( string $value ): bool {
        if ( ! self::is_address( $value ) || strlen( $value ) > 254 ) {
            return false;
        }
        list( $local, $domain ) = explode( '@', $value, 2 );
        foreach ( explode( '.', $domain ) as $label ) {
            $label = trim( $label );
            if ( '' === $label || '0' === $label || strlen( $label ) > 63 ) {
                return false;
            }
        }
        return strlen( $local ) <= 63;
    }

    private static function tag_name( string $entry ): ?string {
        if ( 1 !== preg_match( self::SMART_TAG, $entry, $matches ) ) {
            return null;
        }
        $registry = function_exists( 'wpforms' ) && is_object( \wpforms() ) && method_exists( \wpforms(), 'obj' ) ? \wpforms()->obj( 'smart_tags' ) : null;
        if ( is_object( $registry ) && method_exists( $registry, 'get_smart_tags' ) && ! array_key_exists( $matches[1], (array) $registry->get_smart_tags() ) ) {
            return null;
        }
        return $matches[1];
    }

    private static function may_hold_address( string $entry, array $data ): bool {
        $name = self::tag_name( $entry );
        if ( null === $name || in_array( $name, self::NEVER_ADDRESS, true ) ) {
            return false;
        }
        if ( in_array( $name, self::KEYED_TAGS, true ) ) {
            return ! empty( self::attributes( $entry )['key'] );
        }
        return ! in_array( $name, array( 'field_id', 'field_value_id', 'field_html_id' ), true ) || self::names_a_field( $name, $entry, $data );
    }

    private static function is_address_tag( string $value, array $data ): bool {
        $name = self::tag_name( $value );
        if ( null === $name ) {
            return false;
        }
        return in_array( $name, self::ADDRESS_TAGS, true ) || ( in_array( $name, array( 'field_id', 'field_value_id' ), true ) && self::names_a_field( $name, $value, $data ) );
    }

    private static function attributes( string $tag ): array {
        preg_match_all( '/(\w+)=(["\'])(.+?)\2/', html_entity_decode( $tag, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), $matches );
        return array_combine( $matches[1], $matches[3] );
    }

    private static function names_a_field( string $name, string $tag, array $data ): bool {
        $attributes = self::attributes( $tag );
        if ( ! isset( $attributes[ $name ] ) ) {
            return false;
        }
        $id = $attributes[ $name ];
        if ( 'field_id' === $name ) {
            $parts = explode( '|', $id );
            if ( ! in_array( empty( $parts[1] ) ? 'value' : sanitize_key( $parts[1] ), array( 'value', 'value_raw' ), true ) ) {
                return false;
            }
            $id = $parts[0];
        } elseif ( 'field_html_id' === $name ) {
            $id = is_numeric( $id ) && $id >= 0 ? (string) absint( $id ) : '';
        }
        return '' !== $id && array_key_exists( $id, WPForms_Store::fields( $data ) );
    }
}
