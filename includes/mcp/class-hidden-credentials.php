<?php

namespace Easy_MCP_AI\MCP;

use Easy_MCP_AI\Auth_Header;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Hidden_Credentials {

    const HEADER_KEYS = array( 'HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION' );

    const PAIR_KEYS = array( 'PHP_AUTH_USER', 'PHP_AUTH_PW' );

    private static $depth = 0;

    const PARAM = 'api_key';

    private static $hidden = array();

    private static $body = null;

    private static $lookups = array();

    public static function guard_user_lookup(): void {
        \add_filter( 'determine_current_user', array( self::class, 'before_user_lookup' ), PHP_INT_MIN );
        \add_filter( 'determine_current_user', array( self::class, 'after_user_lookup' ), PHP_INT_MAX );
    }

    public static function before_user_lookup( $user_id ) {
        self::$lookups[] = self::hide();
        return $user_id;
    }

    public static function after_user_lookup( $user_id ) {
        self::put_back( array_pop( self::$lookups ) ?? array() );
        return $user_id;
    }

    public static function open(): void {
        if ( 0 === self::$depth++ ) {
            self::$hidden = array(
                '_SERVER'  => self::hide(),
                '_GET'     => self::hide_param( $_GET ), // phpcs:ignore WordPress.Security.NonceVerification -- Hidden and put back; never read.
                '_REQUEST' => self::hide_param( $_REQUEST ), // phpcs:ignore WordPress.Security.NonceVerification -- Hidden and put back; never read.
            );
            self::$body   = self::hide_in_body();
        }
    }

    public static function close(): void {
        if ( self::$depth > 0 && 0 === --self::$depth ) {
            self::put_back( self::$hidden['_SERVER'] ?? array() );
            foreach ( self::$hidden['_GET'] ?? array() as $key => $value ) {
                if ( ! array_key_exists( $key, $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- Put back as it was.
                    $_GET[ $key ] = $value;
                }
            }
            foreach ( self::$hidden['_REQUEST'] ?? array() as $key => $value ) {
                if ( ! array_key_exists( $key, $_REQUEST ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- Put back as it was.
                    $_REQUEST[ $key ] = $value;
                }
            }
            if ( null !== self::$body && ( $GLOBALS['HTTP_RAW_POST_DATA'] ?? null ) === self::$body['shown'] ) {
                if ( null === self::$body['was'] ) {
                    unset( $GLOBALS['HTTP_RAW_POST_DATA'] );
                } else {
                    $GLOBALS['HTTP_RAW_POST_DATA'] = self::$body['was']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Put back as it was.
                }
            }
            self::$hidden = array();
            self::$body   = null;
        }
    }

    private static function hide(): array {
        $hidden = array();
        foreach ( self::HEADER_KEYS as $key ) {
            if ( isset( $_SERVER[ $key ] ) && self::header_is_ours( $_SERVER[ $key ] ) ) {
                $hidden[ $key ] = $_SERVER[ $key ]; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Put back as it was; never output.
            }
        }
        $paired = isset( $_SERVER['PHP_AUTH_USER'] ) || isset( $_SERVER['PHP_AUTH_PW'] );
        if ( $paired && Auth_Header::pair_has_plugin_credential_shape( $_SERVER['PHP_AUTH_USER'] ?? '', $_SERVER['PHP_AUTH_PW'] ?? '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Shape test only.
            foreach ( self::PAIR_KEYS as $key ) {
                if ( array_key_exists( $key, $_SERVER ) ) {
                    $hidden[ $key ] = $_SERVER[ $key ]; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Put back as it was; never output.
                }
            }
        }
        foreach ( array_keys( $hidden ) as $key ) {
            unset( $_SERVER[ $key ] );
        }
        return $hidden;
    }

    private static function put_back( array $entries ): void {
        foreach ( $entries as $key => $value ) {
            if ( ! array_key_exists( $key, $_SERVER ) ) {
                $_SERVER[ $key ] = $value;
            }
        }
    }

    private static function hide_param( array &$global ): array {
        if ( ! isset( $global[ self::PARAM ] ) || ! self::is_ours( $global[ self::PARAM ] ) ) {
            return array();
        }
        $hidden = array( self::PARAM => $global[ self::PARAM ] );
        unset( $global[ self::PARAM ] );
        return $hidden;
    }

    private static function hide_in_body(): ?array {
        $was  = isset( $GLOBALS['HTTP_RAW_POST_DATA'] ) && is_string( $GLOBALS['HTTP_RAW_POST_DATA'] ) ? $GLOBALS['HTTP_RAW_POST_DATA'] : null;
        $raw  = $was ?? (string) file_get_contents( 'php://input' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- What core reads.
        $data = '' === $raw ? null : json_decode( $raw, true );
        if ( ! is_array( $data ) || ! isset( $data[ self::PARAM ] ) || ! self::is_ours( $data[ self::PARAM ] ) ) {
            return null;
        }
        unset( $data[ self::PARAM ] );
        $shown = (string) \wp_json_encode( $data );
        $GLOBALS['HTTP_RAW_POST_DATA'] = $shown; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Put back in close().
        return array(
            'was'   => $was,
            'shown' => $shown,
        );
    }

    private static function is_ours( $value ): bool {
        return is_string( $value ) && 0 === strpos( trim( $value ), 'wpmcp_' );
    }

    private static function header_is_ours( $value ): bool {
        if ( ! is_string( $value ) ) {
            return false;
        }
        $value = trim( $value );
        if ( 0 === strncasecmp( $value, 'Bearer ', 7 ) ) {
            return 0 === strpos( ltrim( substr( $value, 7 ) ), 'wpmcp_' );
        }
        if ( 0 !== strncasecmp( $value, 'Basic ', 6 ) ) {
            return false;
        }
        $pair = base64_decode( trim( substr( $value, 6 ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- HTTP Basic is base64 by definition.
        if ( ! is_string( $pair ) || false === strpos( $pair, ':' ) ) {
            return false;
        }
        list( $user, $pass ) = explode( ':', $pair, 2 );
        return Auth_Header::pair_has_plugin_credential_shape( $user, $pass );
    }
}
