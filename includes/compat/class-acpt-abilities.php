<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Acpt_Abilities extends Vendor_Abilities {

    const REGISTRAR_CLASS = 'ACPT\\Integrations\\AbilitiesAPI\\ACPT_AbilitiesAPI';

    const CATEGORIES_CLASS = 'ACPT\\Core\\Ability\\Categories\\AbilityCategories';

    const CATEGORIES = array( 'acpt-content-model', 'acpt-content-data' );

    const PREFIX = 'acpt/';

    const VENDOR = 'ACPT';

    const SETTING = 'ACPT_ENABLE_ABILITIES_API';

    const SETTLED_IN = 17;

    public static function register_categories( string $class = self::CATEGORIES_CLASS, string $registrar = self::REGISTRAR_CLASS ): void {
        if ( ! self::active() ) {
            return;
        }
        \add_filter( 'wp_register_ability_args', array( Acpt_Saves::class, 'guard' ), 10, 2 );
        if ( ! self::callable_as_read( $class, $registrar ) || ! function_exists( 'wp_has_ability_category' ) ) {
            return;
        }
        foreach ( self::CATEGORIES as $category ) {
            if ( wp_has_ability_category( $category ) ) {
                return;
            }
        }
        self::run(
            static function () use ( $class ) {
                call_user_func( array( $class, 'register' ) );
            },
            $class . '::register()'
        );
    }

    public static function register_abilities( string $registrar = self::REGISTRAR_CLASS, string $class = self::CATEGORIES_CLASS ): void {
        if ( ! self::active() || ! self::settled() || ! self::callable_as_read( $class, $registrar ) ) {
            return;
        }
        if ( ! function_exists( 'wp_has_ability_category' ) || ! function_exists( 'wp_get_abilities' ) || self::any_registered() ) {
            return;
        }
        foreach ( self::CATEGORIES as $category ) {
            if ( ! wp_has_ability_category( $category ) ) {
                return;
            }
        }
        \add_filter( 'wp_register_ability_args', array( self::class, 'keep_private' ), PHP_INT_MAX, 2 );
        try {
            self::run(
                static function () use ( $registrar ) {
                    ( new $registrar() )->registerAbilities();
                },
                $registrar . '::registerAbilities()'
            );
        } finally {
            \remove_filter( 'wp_register_ability_args', array( self::class, 'keep_private' ), PHP_INT_MAX );
        }
    }

    private static function callable_as_read( string $class, string $registrar ): bool {
        return self::has_method( $class, 'register', true ) && self::has_method( $registrar, 'registerAbilities', false );
    }

    public static function keep_private( array $args, string $name ): array {
        return 0 === strpos( $name, self::PREFIX ) ? self::not_public( $args ) : $args;
    }

    public static function capability_for( string $slug ): string {
        return isset( Acpt_Values::NEEDS[ $slug ] ) ? 'edit_posts' : 'manage_options';
    }

    public static function plugin_loaded(): bool {
        return class_exists( self::REGISTRAR_CLASS );
    }

    protected static function ran_before_switches_dropped( string $slug ): bool {
        unset( $slug );
        return defined( self::SETTING ) && (bool) constant( self::SETTING );
    }
}
