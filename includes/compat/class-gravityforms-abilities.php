<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Gravityforms_Abilities extends Vendor_Abilities {

    const PROVIDER_CLASS = 'Gravity_Forms\\Gravity_Forms\\Abilities\\GF_Abilities_Service_Provider';

    const ABILITY_CLASS = 'Gravity_Forms\\Gravity_Forms\\Abilities\\GF_Ability';

    const MASTER = 'gform_mcp_enabled';

    const TICKED_TOOLS = 'gform_mcp_enabled_tools';

    const CATEGORY = 'gravityforms-forms';

    const PREFIX = 'gravityforms/';

    const VENDOR = 'Gravity Forms';

    const SETTLED_IN = 7;

    public static function register_categories( string $provider = self::PROVIDER_CLASS ): void {
        if ( ! self::active() || ! function_exists( 'wp_has_ability_category' ) || ! self::callable_provider( $provider, 'register_categories' ) ) {
            return;
        }
        if ( wp_has_ability_category( self::CATEGORY ) ) {
            return;
        }
        self::run(
            static function () use ( $provider ) {
                ( new $provider() )->register_categories();
            },
            $provider . '::register_categories()'
        );
    }

    public static function register_abilities( string $provider = self::PROVIDER_CLASS ): void {
        if ( ! self::active() || ! self::settled() || ! function_exists( 'wp_has_ability_category' ) || ! function_exists( 'wp_get_abilities' ) ) {
            return;
        }
        if ( ! self::callable_provider( $provider, 'register_abilities' ) ) {
            return;
        }
        if ( ! wp_has_ability_category( self::CATEGORY ) || self::any_registered() ) {
            return;
        }
        self::run(
            static function () use ( $provider ) {
                ( new $provider() )->register_abilities();
            },
            $provider . '::register_abilities()'
        );
    }

    public static function is_gravityforms_ability( ?string $name ): bool {
        if ( null === $name || '' === $name || ! function_exists( 'wp_get_ability' ) ) {
            return false;
        }
        return is_a( wp_get_ability( $name ), self::ABILITY_CLASS );
    }

    public static function answer_for( string $name ): array {
        $answers = array(
            self::MASTER       => static function () {
                return true;
            },
            self::TICKED_TOOLS => static function () use ( $name ) {
                return array( $name );
            },
        );
        foreach ( $answers as $option => $answer ) {
            add_filter( 'pre_option_' . $option, $answer, PHP_INT_MAX );
        }
        return $answers;
    }

    public static function stop_answering( array $answers ): void {
        foreach ( $answers as $option => $answer ) {
            remove_filter( 'pre_option_' . $option, $answer, PHP_INT_MAX );
        }
    }

    public static function plugin_loaded(): bool {
        return class_exists( self::PROVIDER_CLASS );
    }

    protected static function ran_before_switches_dropped( string $slug ): bool {
        if ( ! (bool) get_option( self::MASTER, false ) ) {
            return false;
        }
        $ticked = get_option( self::TICKED_TOOLS, array() );
        return is_array( $ticked ) && in_array( $slug, array_values( $ticked ), true );
    }

    private static function callable_provider( string $provider, string $method ): bool {
        return self::has_method( $provider, $method, false ) && null === ( new \ReflectionClass( $provider ) )->getConstructor();
    }
}
