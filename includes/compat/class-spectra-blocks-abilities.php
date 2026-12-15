<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Spectra_Blocks_Abilities extends Vendor_Abilities {

    const MANAGER_CLASS = 'SpectraBlocks\\AbilitiesManager';

    const CATEGORY = 'spectra-blocks-discovery';

    const PREFIX = 'spectra-blocks/';

    const VENDOR = 'Spectra Blocks';

    const SETTLED_IN = 6;

    const ABILITIES_SETTING = 'spectra_blocks_enable_abilities';

    const EDIT_SETTING = 'spectra_blocks_enable_edit_abilities';

    const EDIT_TOOLS = 'wp_ability_spectra_blocks_*';

    const EDIT_SETTING_PLACE = 'Spectra\'s own setting "Enable Edit Abilities" (in Spectra\'s settings in wp-admin) is off, so Spectra registers only its abilities that read. An administrator can switch it on there.';

    public static function register_categories( string $class = self::MANAGER_CLASS ): void {
        if ( ! self::wanted( $class, 'register_categories' ) || ! function_exists( 'wp_has_ability_category' ) ) {
            return;
        }
        if ( wp_has_ability_category( self::CATEGORY ) ) {
            return;
        }
        self::call( $class, 'register_categories' );
    }

    public static function register_abilities( string $class = self::MANAGER_CLASS ): void {
        if ( ! self::wanted( $class, 'register_abilities' ) || ! function_exists( 'wp_has_ability_category' ) || ! function_exists( 'wp_get_abilities' ) ) {
            return;
        }
        if ( ! wp_has_ability_category( self::CATEGORY ) || self::any_registered() ) {
            return;
        }
        self::call( $class, 'register_abilities' );
    }

    public static function edit_abilities_off(): bool {
        return self::plugin_loaded() && 'enabled' !== \get_option( self::EDIT_SETTING, 'enabled' );
    }

    private static function wanted( string $class, string $method ): bool {
        return self::active() && self::settled() && self::has_method( $class, 'instance', true ) && self::has_method( $class, $method, false );
    }

    private static function call( string $class, string $method ): void {
        self::run(
            static function () use ( $class, $method ) {
                call_user_func( array( $class, 'instance' ) )->$method();
            },
            $class . '::instance()->' . $method . '()'
        );
    }

    public static function plugin_loaded(): bool {
        return class_exists( self::MANAGER_CLASS );
    }

    protected static function ran_before_switches_dropped( string $slug ): bool {
        unset( $slug );
        return 'enabled' === \get_option( self::ABILITIES_SETTING, 'disabled' );
    }
}
