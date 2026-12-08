<?php
namespace Easy_MCP_AI\Tools\Users;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait User_Meta_Auth_Guard {

    private static function auth_protected_pattern(): string {
        return '/(_session|_token|_password|_app(lication)?_password|_reset|_login_attempts|_2fa|_totp|_otp|_recovery|_new_email|_passkey|_webauthn)/';
    }

    private static function two_factor_secret_pattern(): string {
        return '/(priv_key|_secret|backup_codes|emergency_codes|trusted_devices|two_?factor_?nonce|two_factor_app_pass|gauth_key|auth_rnd_string|ga_qrcode|kba_challenge)/';
    }

    private static function auth_protected_keys(): array {
        return array(
            'session_tokens',
            '_password_reset_key',
            '_application_passwords',
            'default_password_nonce',
        );
    }

    protected static function is_auth_protected( string $key ): bool {
        if ( in_array( $key, self::auth_protected_keys(), true ) ) {
            return true;
        }
        return \Easy_MCP_AI\Ascii::matches( self::auth_protected_pattern(), $key )
            || \Easy_MCP_AI\Ascii::matches( self::two_factor_secret_pattern(), $key );
    }

    protected static function is_blocked_by_filter( string $key ): bool {
        static $blocked_patterns = null;
        if ( null === $blocked_patterns ) {
            $blocked_patterns = apply_filters( 'easy_mcp_ai_user_meta_blocked_key_patterns', array() );
        }
        foreach ( $blocked_patterns as $pattern ) {
            if ( fnmatch( $pattern, $key ) ) {
                return true;
            }
        }
        return false;
    }

    protected static function holds_to_allowlist( string $key, int $user_id ): bool {
        if ( '_' === ( $key[0] ?? '' ) ) {
            return true;
        }
        if ( ! is_protected_meta( $key, 'user' ) ) {
            return false;
        }
        return ! \Easy_MCP_AI\Meta\Meta_Key_Rule::is_claimed( 'user', \Easy_MCP_AI\Meta\Meta_Key_Rule::subtype_of( 'user', $user_id, 'user' ), $key );
    }

    protected static function refuse_protected_key( string $key, int $user_id ): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            throw new \RuntimeException( 'Protected meta keys require administrator privileges.' );
        }
        $allowed = apply_filters( 'easy_mcp_ai_user_meta_writable_protected_keys', array() );
        if ( ! in_array( $key, (array) $allowed, true ) ) {
            throw \Easy_MCP_AI\Meta\Meta_Key_Rule::refusal( 'Protected meta key %2$s is not in the writable allowlist.', array( 'user', $key, $user_id ) );
        }
    }

    protected static function refuse_unless_wordpress_allows( string $cap, int $user_id, string $key ): void {
        $subtype = \Easy_MCP_AI\Meta\Meta_Key_Rule::subtype_of( 'user', $user_id, 'user' );
        if ( ! current_user_can( $cap, $user_id, $key ) ) {
            $claimed = \Easy_MCP_AI\Meta\Meta_Key_Rule::is_claimed( 'user', $subtype, $key );
            if ( $claimed || ! is_protected_meta( $key, 'user' ) ) {
                throw \Easy_MCP_AI\Meta\Meta_Key_Rule::denial( 'user', $user_id, $key, $cap, $claimed );
            }
        }
        $lookalike = \Easy_MCP_AI\Meta\Meta_Key_Rule::lookalike_denial(
            'user',
            $subtype,
            $user_id,
            $key,
            $cap,
            static function ( string $other ) use ( $user_id ): ?\RuntimeException {
                return self::protected_lookalike_refusal( $user_id, $other );
            }
        );
        if ( null !== $lookalike ) {
            throw $lookalike;
        }
    }

    private static function protected_lookalike_refusal( int $user_id, string $other ): ?\RuntimeException {
        $allowed = apply_filters( 'easy_mcp_ai_user_meta_writable_protected_keys', array() );
        if ( current_user_can( 'manage_options' ) && in_array( $other, (array) $allowed, true ) ) {
            return null;
        }
        return \Easy_MCP_AI\Meta\Meta_Key_Rule::refusal( \Easy_MCP_AI\Meta\Meta_Key_Rule::PROTECTED_LOOKALIKE_ALLOWLIST, array( 'user', $other, $user_id ) );
    }

    protected static function is_outside_printable_ascii( string $key ): bool {
        return 1 === preg_match( '/[^\x20-\x7E]/', $key );
    }

    protected static function outside_printable_ascii_refusal( string $key, string $verb ): string {
        return sprintf( 'Meta key "%1$s" has a character outside printable ASCII, and such keys cannot be %2$s via this tool: the database compares user meta keys ignoring accents, character width and case, so the key could reach a protected key (wp_capabilities, session_tokens) under another spelling.', $key, $verb );
    }

    protected static function has_slash( string $key ): bool {
        return false !== strpos( $key, '\\' );
    }

    protected static function slash_refusal( string $key, string $verb ): string {
        return sprintf( 'Meta key "%1$s" contains a backslash, and such keys cannot be %2$s via this tool: WordPress removes the backslash before it stores or matches the key, so the key could reach a protected key (wp_capabilities, session_tokens) under another spelling.', $key, $verb );
    }

    protected static function is_privilege_key( string $key ): bool {
        global $wpdb;
        $prefixes = array( 'wp_' );
        if ( isset( $wpdb ) && ! empty( $wpdb->base_prefix ) ) {
            $prefixes[] = $wpdb->base_prefix;
        }
        $prefixes = array_unique( $prefixes );
        foreach ( $prefixes as $prefix ) {
            $pattern = '/^' . preg_quote( \Easy_MCP_AI\Ascii::lower( $prefix ), '/' ) . '(\d+_)?(capabilities|user_level)$/';
            if ( \Easy_MCP_AI\Ascii::matches( $pattern, $key ) ) {
                return true;
            }
        }
        if ( preg_match( '/[^\x21-\x7E]/', $key ) ) {
            $folded = self::fold_for_collation( $key );
            foreach ( $prefixes as $prefix ) {
                $loose = str_replace( '_', '_?', preg_quote( \Easy_MCP_AI\Ascii::lower( $prefix ), '/' ) );
                if ( preg_match( '/^' . $loose . '(\d+_?)?(capabilities|user_?level)\z/', $folded ) ) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function fold_for_collation( string $key ): string {
        $chars = preg_split( '//u', $key, -1, PREG_SPLIT_NO_EMPTY );
        if ( false === $chars ) {
            return \Easy_MCP_AI\Ascii::lower( (string) preg_replace( '/[^\x21-\x7E]/', '', $key ) );
        }
        $out = '';
        foreach ( $chars as $char ) {
            $out .= self::fold_character( $char );
        }
        return \Easy_MCP_AI\Ascii::lower( $out );
    }

    private static function fold_character( string $char ): string {
        if ( 1 === strlen( $char ) ) {
            return preg_match( '/[\x21-\x7E]/', $char ) ? $char : '';
        }
        if ( 3 !== strlen( $char ) || "\xEF" !== $char[0] || ( "\xBC" !== $char[1] && "\xBD" !== $char[1] ) ) {
            return '';
        }
        $code = ( ( ord( $char[1] ) & 0x3F ) << 6 ) | ( ord( $char[2] ) & 0x3F ) | 0xF000;
        return ( $code >= 0xFF01 && $code <= 0xFF5E ) ? chr( $code - 0xFEE0 ) : '';
    }
}
