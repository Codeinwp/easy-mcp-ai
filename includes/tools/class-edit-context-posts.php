<?php

namespace Easy_MCP_AI\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Edit_Context_Posts {

    const MARK = '__easy_mcp_ai_left_out';

    private $requests = array();

    private $hooks = array();

    private $token;

    private function __construct() {
        $this->token = uniqid( '', true );
    }

    public static function during( callable $dispatch ) {
        $rule = new self();
        \add_filter( 'rest_dispatch_request', array( $rule, 'note' ), PHP_INT_MAX, 4 );
        \add_filter( 'rest_request_after_callbacks', array( $rule, 'strip' ), PHP_INT_MIN, 3 );
        try {
            return $dispatch();
        } finally {
            \remove_filter( 'rest_dispatch_request', array( $rule, 'note' ), PHP_INT_MAX );
            \remove_filter( 'rest_request_after_callbacks', array( $rule, 'strip' ), PHP_INT_MIN );
            foreach ( $rule->hooks as $hook ) {
                \remove_filter( $hook, array( $rule, 'prepare' ), PHP_INT_MAX );
            }
        }
    }

    public function note( $result, $request, $route, $handler ) {
        $type = null === $result && $request instanceof \WP_REST_Request && is_array( $handler ) ? self::listed_type( $request, $handler ) : null;
        if ( null === $type ) {
            return $result;
        }
        $this->requests[] = $request;
        $hook             = 'rest_prepare_' . $type;
        if ( ! in_array( $hook, $this->hooks, true ) ) {
            $this->hooks[] = $hook;
            \add_filter( $hook, array( $this, 'prepare' ), PHP_INT_MAX, 3 );
        }
        return $result;
    }

    public function prepare( $response, $post, $request ) {
        if ( ! in_array( $request, $this->requests, true ) || ! is_object( $post ) || ! isset( $post->ID ) || \current_user_can( 'edit_post', (int) $post->ID ) ) {
            return $response;
        }
        return new \WP_REST_Response( array( self::MARK => $this->token ) );
    }

    public function strip( $response, $handler, $request ) {
        if ( ! in_array( $request, $this->requests, true ) ) {
            return $response;
        }
        if ( $response instanceof \WP_REST_Response ) {
            $data = $response->get_data();
            if ( is_array( $data ) ) {
                $response->set_data( $this->without_markers( $data ) );
            }
            return $response;
        }
        return is_array( $response ) ? $this->without_markers( $response ) : $response;
    }

    private function without_markers( array $items ): array {
        $kept = array_filter(
            $items,
            function ( $item ): bool {
                return ! is_array( $item ) || ! isset( $item[ self::MARK ] ) || $item[ self::MARK ] !== $this->token;
            }
        );
        return count( $kept ) === count( $items ) ? $items : array_values( $kept );
    }

    private static function listed_type( \WP_REST_Request $request, array $handler ): ?string {
        $callback = $handler['callback'] ?? null;
        if ( 'GET' !== $request->get_method() || 'edit' !== $request->get_param( 'context' ) || ! is_array( $callback ) || ! isset( $callback[0], $callback[1] )
            || ! $callback[0] instanceof \WP_REST_Posts_Controller || ! is_string( $callback[1] ) || 'get_items' !== \Easy_MCP_AI\Ascii::lower( $callback[1] )
            || ! property_exists( \WP_REST_Posts_Controller::class, 'post_type' ) ) {
            return null;
        }
        $property = new \ReflectionProperty( \WP_REST_Posts_Controller::class, 'post_type' );
        if ( PHP_VERSION_ID < 80100 ) {
            $property->setAccessible( true );
        }
        return (string) $property->getValue( $callback[0] );
    }
}
