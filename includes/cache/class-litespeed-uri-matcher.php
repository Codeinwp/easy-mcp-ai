<?php

namespace Easy_MCP_AI\Cache;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class LiteSpeed_Uri_Matcher {

    public static function hits( string $rule, string $subject ): bool {
        if ( is_callable( array( '\LiteSpeed\REST', 'str_hit_uri' ) ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- saved and restored below; nothing is acted on.
            $saved = array_key_exists( 'rest_route', $_GET ) ? array( $_GET['rest_route'] ) : array();
            $query = array();
            parse_str( (string) wp_parse_url( $subject, PHP_URL_QUERY ), $query );
            unset( $_GET['rest_route'] );
            if ( isset( $query['rest_route'] ) ) {
                $_GET['rest_route'] = $query['rest_route'];
            }
            try {
                return false !== \LiteSpeed\REST::str_hit_uri( $subject, array( $rule ) );
            } catch ( \Throwable $e ) {
                unset( $e );
            } finally {
                unset( $_GET['rest_route'] );
                if ( $saved ) {
                    $_GET['rest_route'] = $saved[0];
                }
            }
        }

        $starts = '^' === substr( $rule, 0, 1 );
        $ends   = '$' === substr( $rule, -1 );

        if ( $starts && $ends ) {
            return substr( $rule, 1, -1 ) === $subject;
        }
        if ( $ends ) {
            $needle = substr( $rule, 0, -1 );
            return '' !== $needle && substr( $subject, -strlen( $needle ) ) === $needle;
        }
        if ( $starts ) {
            $needle = substr( $rule, 1 );
            return '' !== $needle && 0 === strpos( $subject, $needle );
        }
        return false !== strpos( $subject, $rule );
    }
}
