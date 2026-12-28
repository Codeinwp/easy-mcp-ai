<?php

namespace Easy_MCP_AI\MCP;

use Easy_MCP_AI\Config;
use Easy_MCP_AI\OAuth\Discovery;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Public_Path {

    const ROUTE = 'easy-mcp-ai/v1/mcp';

    const MAX_LENGTH = 100;

    const RESERVED = array( 'easy-mcp-ai', 'feed', 'rss', 'rss2', 'rdf', 'atom', 'comments', 'embed', 'author', 'category', 'tag', 'search', 'page' );

    const ROOT_ENDPOINTS = array( 'authorize', 'register', 'token' );

    const BELOW = array(
        '.well-known/oauth-protected-resource'     => self::ROUTE . '/.well-known/oauth-protected-resource',
        '.well-known/oauth-authorization-server'   => self::ROUTE . '/.well-known/oauth-authorization-server',
        '.well-known/openid-configuration'         => self::ROUTE . '/.well-known/openid-configuration',
        'discovery/oauth-protected-resource'       => 'easy-mcp-ai/v1/discovery/oauth-protected-resource',
        'discovery/resource/oauth-protected-resource' => 'easy-mcp-ai/v1/discovery/resource/oauth-protected-resource',
    );

    private static $short_request = false;

    public static function normalize( string $raw ): ?string {
        $path = trim( trim( $raw ), '/' );
        if ( '' === $path ) {
            return '';
        }
        if ( strlen( $path ) > self::MAX_LENGTH || ! preg_match( '#^[A-Za-z0-9][A-Za-z0-9_-]*(?:/[A-Za-z0-9][A-Za-z0-9_-]*)*$#D', $path ) ) {
            return null;
        }
        $first = \Easy_MCP_AI\Ascii::lower( explode( '/', $path, 2 )[0] );
        if ( 0 === strpos( $first, 'wp-' ) || in_array( $first, self::RESERVED, true ) || in_array( \Easy_MCP_AI\Ascii::lower( $path ), self::ROOT_ENDPOINTS, true ) ) {
            return null;
        }
        return $path;
    }

    public static function route_request(): void {
        if ( ! isset( $_SERVER['REQUEST_URI'] ) || ! is_string( $_SERVER['REQUEST_URI'] ) ) {
            return;
        }
        $target = self::target( $_SERVER['REQUEST_URI'], self::path(), self::home_path() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared with known addresses; its query is kept as the web server gave it.
        if ( null === $target ) {
            return;
        }
        self::$short_request    = true;
        $_SERVER['REQUEST_URI'] = $target['uri'];
        if ( '' === $target['route'] ) {
            return;
        }
        $route = '/' . $target['route'];
        \add_action(
            'parse_request',
            static function ( $wp ) use ( $route ) {
                if ( empty( $wp->query_vars['rest_route'] ) ) {
                    $wp->query_vars['rest_route'] = $route;
                }
            },
            0
        );
    }

    public static function target( string $uri, string $path, string $home ): ?array {
        if ( '' === $path || false === strpos( $uri, '/' . $path ) ) {
            return null;
        }
        $parts   = explode( '?', $uri, 2 );
        $query   = isset( $parts[1] ) ? '?' . $parts[1] : '';
        $request = rtrim( $parts[0], '/' );
        $prefix  = '' === $home ? '' : '/' . $home;
        $short   = $prefix . '/' . $path;

        if ( $short . '/authorize' === $request ) {
            return array(
                'uri'   => $prefix . '/easy-mcp-ai/authorize/resource' . $query,
                'route' => '',
            );
        }
        $route = self::route_of( $request, $short, $prefix );
        return null === $route ? null : array(
            'uri'   => $prefix . '/wp-json/' . $route . $query,
            'route' => $route,
        );
    }

    private static function route_of( string $request, string $short, string $prefix ): ?string {
        if ( $request === $short ) {
            return self::ROUTE;
        }
        if ( 0 === strpos( $request, $short . '/' ) ) {
            $below = substr( $request, strlen( $short ) + 1 );
            if ( 1 === preg_match( '/^wpmcp_[A-Za-z0-9_]+$/D', $below ) ) {
                return self::ROUTE . '/' . $below;
            }
            return self::BELOW[ $below ] ?? null;
        }
        foreach ( array( '.well-known/oauth-protected-resource', '.well-known/oauth-authorization-server', '.well-known/openid-configuration' ) as $document ) {
            if ( '/' . $document . $short === $request || $prefix . '/' . $document . $short === $request ) {
                return self::BELOW[ $document ];
            }
        }
        return null;
    }

    public static function answers( string $uri ): bool {
        return null !== self::target( $uri, self::path(), self::home_path() );
    }

    public static function is_short_request(): bool {
        return self::$short_request;
    }

    public static function short_url(): string {
        $path = self::path();
        $base = '' === $path ? '' : self::origin();
        return '' === $base ? '' : $base . self::short_path();
    }

    public static function request_url(): string {
        return self::$short_request ? self::short_url() : \rest_url( self::ROUTE );
    }

    public static function url(): string {
        $short = self::short_url();
        return '' !== $short && Discovery::has_pretty_permalinks() ? $short : \rest_url( self::ROUTE );
    }

    public static function short_path(): string {
        $path = self::path();
        $home = self::home_path();
        return '' === $path ? '' : ( '' === $home ? '' : '/' . $home ) . '/' . $path;
    }

    public static function resource_metadata_urls(): array {
        $short = self::short_url();
        return array(
            'root'       => self::origin() . '/.well-known/oauth-protected-resource' . self::short_path(),
            'dot_free'   => $short . '/discovery/oauth-protected-resource',
            'mcp_issuer' => $short . '/discovery/resource/oauth-protected-resource',
        );
    }

    private static function path(): string {
        return (string) Config::get( 'mcp_path' );
    }

    private static function origin(): string {
        $parts = \wp_parse_url( \rest_url( self::ROUTE ) );
        if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
            return '';
        }
        return $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
    }

    private static function home_path(): string {
        return trim( (string) \wp_parse_url( (string) \get_option( 'home' ), PHP_URL_PATH ), '/' );
    }
}
