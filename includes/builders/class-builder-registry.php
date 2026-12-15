<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Builder_Registry {

    private static ?array $adapters = null;

    private static array $built = array();

    public static function all(): array {
        return self::$adapters ?? array_map( array( self::class, 'adapter' ), array_keys( Builder_Presence::ADAPTERS ) );
    }

    private static function adapter( string $id ): Layout_Adapter {
        if ( ! isset( self::$built[ $id ] ) ) {
            $class              = Builder_Presence::ADAPTERS[ $id ];
            self::$built[ $id ] = new $class();
        }
        return self::$built[ $id ];
    }

    public static function present(): array {
        if ( null === self::$adapters ) {
            return array_map( array( self::class, 'adapter' ), Builder_Presence::ids() );
        }
        return array_values(
            array_filter(
                self::$adapters,
                static function ( Layout_Adapter $adapter ): bool {
                    return $adapter->is_present();
                }
            )
        );
    }

    public static function any_present(): bool {
        return null === self::$adapters ? array() !== Builder_Presence::ids() : array() !== self::present();
    }

    public static function any_writes_here(): bool {
        foreach ( self::present() as $adapter ) {
            if ( $adapter->writes_here() ) {
                return true;
            }
        }
        return false;
    }

    public static function for_post( object $post ): ?Layout_Adapter {
        foreach ( self::present() as $adapter ) {
            if ( $adapter->owns( $post ) ) {
                return $adapter;
            }
        }
        return null;
    }

    public static function get( string $id ): ?Layout_Adapter {
        foreach ( self::present() as $adapter ) {
            if ( $adapter->id() === $id ) {
                return $adapter;
            }
        }
        return null;
    }

    public static function set_adapters( ?array $adapters ): void {
        self::$adapters = $adapters;
    }
}
