<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Text_Redactor {

    const MASK = '[REDACTED]';

    private const SENSITIVE_KEY_PATTERN = '/pass(word|wd)?|pwd|secret|token|api[_\-]?key|apikey|salt|auth[_\-]?key|private[_\-]?key|credential/';

    public static function is_sensitive_key( string $key ): bool {
        return Ascii::matches( self::SENSITIVE_KEY_PATTERN, $key ) || Credential_Names::is_server_or_service_key( $key );
    }

    public static function sensitive_key_words(): string {
        return substr( self::SENSITIVE_KEY_PATTERN, 1, -1 );
    }

    public static function redact( $text, bool $heuristic = true ) {
        if ( ! is_string( $text ) || '' === $text ) {
            return is_string( $text ) ? $text : '';
        }

        $text = Ascii::replace_callback(
            '#(?<![a-z0-9_])([a-z][a-z0-9+.\-]*://)[^/\s:@]+:[^/\s@]*@#',
            static function ( array $m ): string {
                return $m[1] . self::MASK . '@';
            },
            $text
        );
        if ( null === $text ) {
            return '';
        }

        $text = Ascii::replace_callback(
            '/(?<![a-z0-9_])(bearer|basic)\s+[a-z0-9._~+\/=\-]{8,}/',
            static function ( array $m ): string {
                return $m[1] . ' ' . self::MASK;
            },
            $text
        );
        if ( null === $text ) {
            return '';
        }

        $text = Secret_Shapes::redact( $text );
        if ( null === $text ) {
            return '';
        }

        $text = preg_replace( '/(?<![A-Za-z0-9_])(wpmcp_|emcps_)[A-Za-z0-9_]{8,}/', '$1' . self::MASK, $text );

        $text = preg_replace( '/(?<![A-Za-z0-9_])eyJ[A-Za-z0-9_\-]{5,}\.[A-Za-z0-9_\-]{5,}\.[A-Za-z0-9_\-]{5,}/', self::MASK, $text );

        $text = preg_replace(
            '/(define\s*\(\s*[\'"][A-Z0-9_]*(?:KEY|SALT|PASSWORD|SECRET|TOKEN)[A-Z0-9_]*[\'"]\s*,\s*)([\'"])(?:(?!\2).)*\2/',
            '$1$2' . self::MASK . '$2',
            $text
        );

        $text = Ascii::replace_callback(
            '/(?<![a-z0-9])((?:password|passwd|pass|pwd|secret|client_secret|token|access_token|refresh_token|api[_\-]?key|apikey|auth_key|private_key)["\'\]]?\s*(?:=>|[=:])\s*["\']?)([^\s"\'&,;<>]+)/',
            static function ( array $m ): string {
                return $m[1] . self::MASK;
            },
            (string) $text
        );
        if ( null === $text ) {
            return '';
        }

        if ( false !== strpos( $text, '://' ) ) {
            $text = preg_replace_callback(
                Nested_Secrets::QUERY_PARAMETER,
                static function ( array $m ): string {
                    return self::MASK !== $m[3] && Nested_Secrets::is_secret_query_name( $m[2] ) ? $m[1] . $m[2] . '=' . self::MASK : $m[0];
                },
                $text
            );
            if ( null === $text ) {
                return '';
            }
        }

        if ( ! $heuristic ) {
            return $text;
        }

        $text = preg_replace_callback(
            '/\S{32,}/',
            static function ( $m ) {
                $s = $m[0];
                if ( false !== strpos( $s, self::MASK ) ) {
                    return $s;
                }
                return self::is_salt_like( $s ) ? self::MASK : $s;
            },
            $text
        );

        return $text;
    }

    private static function is_salt_like( string $run ): bool {
        foreach ( explode( "'", str_replace( '"', "'", $run ) ) as $stretch ) {
            $bare = (string) preg_replace( '#<\\\\?/?[a-z][a-z0-9-]*\\\\?/?>#i', '', $stretch );
            if ( strlen( $bare ) >= 32 && preg_match( '/[a-z]/', $bare ) && preg_match( '/[A-Z]/', $bare ) && preg_match( '/[0-9]/', $bare )
                && preg_match( '/[!@#$^*()\[\]{}<>~+|,;`]/', $bare ) ) {
                return true;
            }
        }
        return false;
    }

    public static function redact_value( $value, $key = '', $depth = 0 ) {
        if ( '' !== (string) $key && ! is_int( $key ) && self::is_sensitive_key( (string) $key ) ) {
            return self::MASK;
        }
        if ( is_array( $value ) ) {
            if ( $depth >= 8 ) {
                return self::MASK;
            }
            $out = array();
            foreach ( $value as $k => $v ) {
                $out[ $k ] = self::redact_value( $v, $k, $depth + 1 );
            }
            return $out;
        }
        if ( is_object( $value ) ) {
            return '[object ' . get_class( $value ) . ']';
        }
        if ( is_string( $value ) ) {
            return self::redact( $value );
        }
        return $value;
    }
}
