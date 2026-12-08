<?php

namespace Easy_MCP_AI\Cache;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Page_Cache_Opt_Out {

    const LITESPEED_HEADER = 'X-LiteSpeed-Cache-Control';

    public static function on_rest_pre_serve_request( $served, $result = null, $request = null, $server = null ) {
        if ( $request instanceof \WP_REST_Request && self::is_own_route( (string) $request->get_route() ) ) {
            self::mark_uncacheable();
            if ( is_object( $server ) && method_exists( $server, 'send_header' ) ) {
                $server->send_header( self::LITESPEED_HEADER, 'no-cache' );
            }
        }
        return $served;
    }

    public static function apply_to_direct_response(): void {
        self::mark_uncacheable();
        if ( ! headers_sent() ) {
            header( self::LITESPEED_HEADER . ': no-cache' );
        }
    }

    public static function is_own_route( string $route ): bool {
        $route = '/' . \Easy_MCP_AI\Ascii::lower( ltrim( $route, '/' ) );
        foreach ( \Easy_MCP_AI\Rest_Routes\Route_Gate::OWN_NAMESPACES as $namespace ) {
            $namespace = '/' . $namespace;
            if ( $namespace === $route || 0 === strpos( $route, $namespace . '/' ) ) {
                return true;
            }
        }
        return false;
    }

    private static function mark_uncacheable(): void {
        if ( ! defined( 'DONOTCACHEPAGE' ) ) {
            define( 'DONOTCACHEPAGE', true );
        }
        \do_action( 'litespeed_control_set_nocache', 'easy-mcp-ai: MCP and OAuth responses are never stored' );
        if ( function_exists( 'batcache_cancel' ) ) {
            batcache_cancel();
        }
    }
}
