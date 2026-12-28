<?php
namespace Easy_MCP_AI\Meta;

use Easy_MCP_AI\Rest_Routes\Route_Gate;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Custom_Fields_Opening {

    const FEATURE = 'custom-fields';

    const CONTROLLER = 'WP_REST_Posts_Controller';

    const MENU_ITEMS_CONTROLLER = 'WP_REST_Menu_Items_Controller';

    const METHODS = array( 'GET', 'POST' );

    private static $closed = array();

    public static function run( int $post_id, string $route, callable $call ) {
        $type        = (string) get_post_type( $post_id );
        $controllers = '' === $type ? array() : self::controllers( $type, $route );
        if ( array() === $controllers ) {
            return self::run_closed( $type, $call );
        }
        $saved = array();
        add_post_type_support( $type, self::FEATURE );
        try {
            foreach ( $controllers as $controller ) {
                $saved[] = array( $controller, self::swap_schema( $controller, null ) );
            }
            return $call();
        } finally {
            foreach ( array_reverse( $saved ) as list( $controller, $schema ) ) {
                self::swap_schema( $controller, $schema );
            }
            remove_post_type_support( $type, self::FEATURE );
        }
    }

    private static function run_closed( string $type, callable $call ) {
        self::$closed[ $type ] = ( self::$closed[ $type ] ?? 0 ) + 1;
        try {
            return $call();
        } finally {
            if ( 0 === --self::$closed[ $type ] ) {
                unset( self::$closed[ $type ] );
            }
        }
    }

    public static function carries_meta( string $type ): bool {
        if ( post_type_supports( $type, self::FEATURE ) || self::is_menu_items_type( $type ) ) {
            return true;
        }
        return ! isset( self::$closed[ $type ] ) && self::opens_type( $type );
    }

    private static function is_menu_items_type( string $type ): bool {
        $object     = get_post_type_object( $type );
        $controller = is_object( $object ) && method_exists( $object, 'get_rest_controller' ) ? $object->get_rest_controller() : null;
        return is_object( $controller ) && self::MENU_ITEMS_CONTROLLER === get_class( $controller );
    }

    private static function controllers( string $type, string $route ): array {
        if ( post_type_supports( $type, self::FEATURE ) || ! self::opens_type( $type ) ) {
            return array();
        }
        $found  = array( get_post_type_object( $type )->get_rest_controller() );
        $server = rest_get_server();
        foreach ( self::METHODS as $method ) {
            try {
                $callback = Route_Gate::resolve( $server, $method, untrailingslashit( $route ) )['handler']['callback'] ?? null;
            } catch ( \RuntimeException $e ) {
                return array();
            }
            $found[] = is_array( $callback ) && isset( $callback[0] ) ? $callback[0] : null;
        }
        $controllers = array();
        foreach ( $found as $controller ) {
            if ( ! self::is_core_controller_for( $controller, $type ) ) {
                return array();
            }
            $controllers[ spl_object_id( $controller ) ] = $controller;
        }
        return array_values( $controllers );
    }

    public static function opens_type( string $type ): bool {
        $object = get_post_type_object( $type );
        if ( ! is_object( $object ) || ! empty( $object->_builtin ) || ! method_exists( $object, 'get_rest_controller' ) ) {
            return false;
        }
        return self::is_core_controller_for( $object->get_rest_controller(), $type );
    }

    private static function is_core_controller_for( $controller, string $type ): bool {
        return is_object( $controller ) && self::CONTROLLER === get_class( $controller ) && $type === self::post_type_of( $controller );
    }

    private static function post_type_of( object $controller ): string {
        return (string) ( function () {
            return $this->post_type;
        } )->call( $controller );
    }

    private static function swap_schema( object $controller, $schema ) {
        return ( function ( $schema ) {
            $held         = $this->schema;
            $this->schema = $schema;
            return $held;
        } )->call( $controller, $schema );
    }
}
