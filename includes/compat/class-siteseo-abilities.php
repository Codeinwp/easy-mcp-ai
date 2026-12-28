<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Siteseo_Abilities extends Vendor_Abilities {

    const REGISTRAR_CLASS = 'SiteSEO\\AbilitiesRegister';

    const CATEGORIES = array( 'siteseo-posts', 'siteseo-settings', 'siteseo-audit', 'siteseo-sitemap' );

    const CAPABILITIES = array(
        'siteseo-posts/'    => 'edit_posts',
        'siteseo-settings/' => 'manage_options',
        'siteseo-audit/'    => 'manage_options',
        'siteseo-sitemap/'  => 'manage_options',
    );

    const PREFIX = 'siteseo-';

    const VENDOR = 'SiteSEO';

    const TOGGLE_OPTION = 'siteseo_toggle';

    const ABILITIES_TOGGLE = 'toggle-abilities';

    const SETTLED_IN = 13;

    public static function register_categories( string $registrar = self::REGISTRAR_CLASS ): void {
        if ( ! self::active() || ! function_exists( 'wp_has_ability_category' ) || ! self::has_method( $registrar, 'register_categories', true ) ) {
            return;
        }
        foreach ( self::CATEGORIES as $category ) {
            if ( wp_has_ability_category( $category ) ) {
                return;
            }
        }
        self::run(
            static function () use ( $registrar ) {
                call_user_func( array( $registrar, 'register_categories' ) );
            },
            $registrar . '::register_categories()'
        );
    }

    public static function register_abilities( string $registrar = self::REGISTRAR_CLASS ): void {
        if ( ! self::active() || ! self::settled() || ! function_exists( 'wp_has_ability_category' ) || ! function_exists( 'wp_get_abilities' ) ) {
            return;
        }
        if ( ! self::has_method( $registrar, 'register_abilities', true ) || self::any_registered() ) {
            return;
        }
        foreach ( self::CATEGORIES as $category ) {
            if ( ! wp_has_ability_category( $category ) ) {
                return;
            }
        }
        add_filter( 'wp_register_ability_args', array( self::class, 'keep_private' ), PHP_INT_MAX, 2 );
        try {
            self::run(
                static function () use ( $registrar ) {
                    call_user_func( array( $registrar, 'register_abilities' ) );
                },
                $registrar . '::register_abilities()'
            );
        } finally {
            remove_filter( 'wp_register_ability_args', array( self::class, 'keep_private' ), PHP_INT_MAX );
        }
    }

    public static function keep_private( array $args, string $name ): array {
        return self::in_namespace( $name ) ? self::not_public( $args ) : $args;
    }

    public static function namespaces(): array {
        return array_keys( self::CAPABILITIES );
    }

    public static function capability_for( string $slug ): string {
        $slash = strpos( $slug, '/' );
        return false === $slash ? '' : self::CAPABILITIES[ substr( $slug, 0, $slash + 1 ) ] ?? '';
    }

    public static function plugin_loaded(): bool {
        return class_exists( self::REGISTRAR_CLASS );
    }

    protected static function from_own_registration( object $ability ): bool {
        return method_exists( $ability, 'get_name' ) && self::in_namespace( (string) $ability->get_name() );
    }

    protected static function ran_before_switches_dropped( string $slug ): bool {
        unset( $slug );
        $toggles = \get_option( self::TOGGLE_OPTION, array() );
        return is_array( $toggles ) && ! empty( $toggles[ self::ABILITIES_TOGGLE ] );
    }

    private static function in_namespace( string $name ): bool {
        $slash = strpos( $name, '/' );
        return false !== $slash && isset( self::CAPABILITIES[ substr( $name, 0, $slash + 1 ) ] );
    }
}
