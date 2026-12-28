<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Credential_Names {

    const WORDS = array( 'pass', 'pwd', 'passwd', 'password', 'passphrase', 'passcode', 'secret', 'secrets', 'token', 'credential', 'credentials', 'authorization', 'salt', 'jwt' );

    const COMPOUNDS = array(
        'password',
        'passwd',
        'apikey',
        'secretkey',
        'secretkeys',
        'privatekey',
        'privkey',
        'keyprivate',
        'accesskey',
        'accesskeys',
        'authkey',
        'signingkey',
        'encryptionkey',
        'licensekey',
        'licencekey',
        'merchantkey',
        'consumerkey',
        'transactionkey',
        'serverkey',
        'servicekey',
        'totpkey',
        'otpkey',
        'clientsecret',
        'appsecret',
        'secretcode',
        'apisignature',
        'apiauth',
        'accesstoken',
        'accesstokens',
        'refreshtoken',
        'refreshtokens',
        'apitoken',
        'apitokens',
        'authtoken',
        'authtokens',
        'bearertoken',
        'bearertokens',
        'usertokens',
        'purchasecode',
        'licensecode',
        'licencecode',
        'backupcodes',
        'recoverycodes',
        'applicationpasswords',
        'connectionstring',
    );

    const QUALIFIERS = array( 'live', 'test', 'sandbox', 'prod', 'production', 'staging', 'encrypted', 'enc', 'hash', 'option', 'value', 'transient', 'data', 'v1', 'v2', 'v3' );

    const LABEL_WORDS = array(
        'text', 'label', 'placeholder', 'message', 'msg', 'title', 'heading', 'description', 'desc', 'tooltip', 'help', 'hint',
        'error', 'err', 'errors', 'success', 'invalid', 'missing', 'malformed', 'unknown', 'mismatch',
        'width', 'height', 'color', 'colour', 'size', 'style', 'icon',
        'enable', 'enabled', 'disable', 'disabled', 'show', 'hide', 'toggle', 'display', 'allow', 'require', 'required', 'force', 'generate',
        'strength', 'policy', 'attempts', 'count', 'limit', 'min', 'max',
    );

    const FEATURE_PREFIXES = array( 'lost', 'reset', 'forgot', 'copy', 'generate', 'show', 'toggle', 'change' );

    const PUBLIC_WORDS = array( 'site', 'public', 'publishable', 'pub' );

    const WEB_PUSH_PUBLIC_KEY = 'applicationserverkey';

    const CAPTCHA_WORDS = array( 'captcha', 'recaptcha', 'hcaptcha', 'nocaptcha', 'turnstile' );

    const KEY_PARENTS = array( 'license', 'licence', 'licenses', 'licences', 'purchase' );

    const VENDOR_NAMES = array( 'sq_api', 'sq_site_key', 'maintenance_mode_bypass_key', 'google_map_api' );

    public static function is_secret( string $key, array $extra = array() ): bool {
        $plain = preg_match( '/^[A-Za-z0-9_\-. ]{1,128}\z/', $key );
        if ( false === $plain ) {
            return true;
        }
        if ( 1 !== $plain ) {
            return false;
        }
        $words = self::words( $key );
        if ( PREG_NO_ERROR !== preg_last_error() ) {
            return true;
        }
        if ( array() === $words ) {
            return false;
        }
        if ( in_array( implode( '_', $words ), self::VENDOR_NAMES, true ) || ( array() !== $extra && in_array( implode( '_', $words ), $extra, true ) ) ) {
            return true;
        }
        return self::decide( $words );
    }

    public static function is_server_or_service_key( string $key ): bool {
        if ( false === stripos( $key, 'key' ) ) {
            return false;
        }
        $flat = str_replace( array( '_', '-', '.', ' ' ), '', Ascii::lower( $key ) );
        if ( false === strpos( $flat, 'serverkey' ) && false === strpos( $flat, 'servicekey' ) ) {
            return false;
        }
        return self::is_secret( $key );
    }

    public static function is_parent_key( string $key, string $parent ): bool {
        $lc = Ascii::lower( $key );
        if ( ( 'key' !== $lc && 'code' !== $lc ) || '' === $parent ) {
            return false;
        }
        $words = self::strip( self::words( $parent ) );
        return array() !== $words && in_array( (string) end( $words ), self::KEY_PARENTS, true );
    }

    public static function decide( array $words ): bool {
        if ( self::WEB_PUSH_PUBLIC_KEY === implode( '', $words ) ) {
            return false;
        }
        $words = self::strip( $words );
        $last  = (string) end( $words );
        foreach ( $words as $word ) {
            if ( in_array( $word, self::LABEL_WORDS, true ) ) {
                return false;
            }
        }
        if ( strlen( $last ) > 8 && 'password' === substr( $last, -8 ) && in_array( substr( $last, 0, -8 ), self::FEATURE_PREFIXES, true ) ) {
            return false;
        }
        if ( self::is_public( $words ) ) {
            return false;
        }
        if ( in_array( $last, self::WORDS, true ) || ( strlen( $last ) > 6 && 'secret' === substr( $last, -6 ) ) ) {
            return true;
        }
        $count = count( $words );
        $pair  = $count > 1 ? $words[ $count - 2 ] . $last : $last;
        foreach ( self::COMPOUNDS as $compound ) {
            if ( $pair === $compound || self::ends_with( $last, $compound ) ) {
                return true;
            }
        }
        return false;
    }

    public static function words( string $key ): array {
        $split = preg_replace( '/(?<=[a-z0-9])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/', ' ', $key );
        if ( null === $split ) {
            return array();
        }
        $parts = preg_split( '/[^A-Za-z0-9]+/', $split, -1, PREG_SPLIT_NO_EMPTY );
        return array_values( array_map( array( Ascii::class, 'lower' ), is_array( $parts ) ? $parts : array() ) );
    }

    public static function strip( array $words ): array {
        while ( count( $words ) > 1 && ( in_array( end( $words ), self::QUALIFIERS, true ) || ctype_digit( (string) end( $words ) ) ) ) {
            array_pop( $words );
        }
        return $words;
    }

    private static function is_public( array $words ): bool {
        if ( in_array( 'bearer', $words, true ) ) {
            return false;
        }
        $count = count( $words );
        $last  = $words[ $count - 1 ];
        if ( 'key' === $last && $count > 1 ) {
            $before = $words[ $count - 2 ];
            if ( 'api' === $before && $count > 2 ) {
                $before = $words[ $count - 3 ];
            }
            return in_array( $before, self::PUBLIC_WORDS, true );
        }
        if ( 'token' === $last && $count > 1 && 'site' === $words[ $count - 2 ] ) {
            foreach ( $words as $word ) {
                if ( in_array( $word, self::CAPTCHA_WORDS, true ) ) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function ends_with( string $text, string $end ): bool {
        return strlen( $text ) >= strlen( $end ) && substr( $text, -strlen( $end ) ) === $end;
    }
}
