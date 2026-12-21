<?php

namespace Easy_MCP_AI\Cache;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Edge_Probe {

    const QUERY_ARG = 'easy-mcp-ai-cache-check';

    const TIMEOUT = 3;

    const TTL = 900;

    const TRANSIENT = 'easy_mcp_ai_edge_probe_';

    const MAX_VALUE = 60;

    public static function read( Vendor_Calls $calls, string $url, array $names ): array {
        $host = \wp_parse_url( $url, PHP_URL_HOST );
        if ( ! is_string( $host ) || '' === $host ) {
            return array();
        }
        $key    = self::TRANSIENT . md5( strtolower( $host ) );
        $stored = $calls->get_transient( $key );
        if ( is_array( $stored ) ) {
            return self::kept( $stored, $names );
        }
        try {
            $headers = self::fetch( $calls, $url, $names );
        } catch ( \Throwable $e ) {
            $headers = array();
        }
        $calls->set_transient( $key, $headers, self::TTL );
        return $headers;
    }

    private static function fetch( Vendor_Calls $calls, string $url, array $names ): array {
        $response = $calls->remote_get(
            \add_query_arg( self::QUERY_ARG, bin2hex( random_bytes( 6 ) ), $url ),
            array(
                'timeout'             => self::TIMEOUT,
                'redirection'         => 0,
                'sslverify'           => (bool) $calls->apply_filters( 'https_local_ssl_verify', false ),
                'user-agent'          => 'Easy MCP AI cache check',
                'headers'             => array( 'Accept' => 'text/html' ),
                'cookies'             => array(),
                'limit_response_size' => 4096,
            )
        );
        if ( ! is_array( $response ) ) {
            return array();
        }
        $found = array();
        foreach ( $names as $name ) {
            $value = \wp_remote_retrieve_header( $response, $name );
            $value = is_array( $value ) ? implode( ', ', $value ) : (string) $value;
            if ( '' !== trim( $value ) ) {
                $found[ $name ] = $value;
            }
        }
        return self::kept( $found, $names );
    }

    private static function kept( array $headers, array $names ): array {
        $kept = array();
        foreach ( $names as $name ) {
            $value = isset( $headers[ $name ] ) && is_string( $headers[ $name ] ) ? substr( \sanitize_text_field( $headers[ $name ] ), 0, self::MAX_VALUE ) : '';
            if ( '' !== $value ) {
                $kept[ $name ] = $value;
            }
        }
        return $kept;
    }
}
