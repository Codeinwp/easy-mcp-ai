<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Feed_Request {

    const TIMEOUT = 10;

    public static function get( string $url, int $limit, string $agent ): array {
        $user_agent = $agent . '/' . ( defined( 'EASY_MCP_AI_VERSION' ) ? EASY_MCP_AI_VERSION : '0' );
        $response = Http_Decode_Bound::around(
            static function () use ( $url, $limit, $user_agent ) {
                return \wp_safe_remote_get(
                    $url,
                    array(
                        'timeout'             => self::TIMEOUT,
                        'redirection'         => 0,
                        'limit_response_size' => $limit + 1,
                        'user-agent'          => $user_agent,
                        'headers'             => array( 'Accept' => 'application/json' ),
                    )
                );
            },
            static function ( array $options ) use ( $limit, $user_agent ): bool {
                return $user_agent === ( $options['useragent'] ?? null ) && $limit + 1 === ( $options['max_bytes'] ?? null );
            }
        );
        if ( \is_wp_error( $response ) ) {
            return array(
                'ok'     => false,
                'error'  => 'fetch_failed',
                'detail' => (string) $response->get_error_code(),
            );
        }
        $code = (int) \wp_remote_retrieve_response_code( $response );
        if ( 200 !== $code ) {
            return array(
                'ok'     => false,
                'error'  => 'http_' . $code,
                'detail' => '',
            );
        }
        $body = (string) \wp_remote_retrieve_body( $response );
        if ( strlen( $body ) > $limit ) {
            return array(
                'ok'     => false,
                'error'  => 'too_large',
                'detail' => '',
            );
        }
        return array(
            'ok'   => true,
            'body' => $body,
        );
    }
}
