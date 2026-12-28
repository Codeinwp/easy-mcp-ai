<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Fluentcrm_Abilities extends Vendor_Abilities {

    const MCP_CLASS = 'FluentCrm\\App\\Modules\\MCP\\MCPInit';

    const CATEGORY = 'fluent-crm';

    const PREFIX = 'fluent-crm/';

    const VENDOR = 'FluentCRM';

    const SETTING_READER = 'fluentcrm_get_option';

    const SETTING = 'mcp_enabled';

    const SETTLED_IN = 15;

    public static function register_category( string $class = self::MCP_CLASS ): void {
        if ( ! self::active() || ! self::callable_as_read( $class ) ) {
            return;
        }
        if ( ! function_exists( 'wp_has_ability_category' ) || wp_has_ability_category( self::CATEGORY ) ) {
            return;
        }
        self::run(
            static function () use ( $class ) {
                ( new $class() )->registerCategory();
            },
            $class . '::registerCategory()'
        );
    }

    private static function callable_as_read( string $class ): bool {
        return self::has_method( $class, 'registerCategory', false ) && self::has_method( $class, 'registerAbilities', false );
    }

    public static function register_abilities( string $class = self::MCP_CLASS ): void {
        if ( ! self::active() || ! self::settled() || ! self::callable_as_read( $class ) ) {
            return;
        }
        if ( ! function_exists( 'wp_has_ability_category' ) || ! function_exists( 'wp_get_abilities' ) ) {
            return;
        }
        if ( ! wp_has_ability_category( self::CATEGORY ) || self::any_registered() ) {
            return;
        }
        self::run(
            static function () use ( $class ) {
                $module = new $class();
                $module->registerAbilities();
                if ( is_callable( array( $module, 'structuredInputError' ) ) ) {
                    \add_filter( 'wp_ability_validate_input', array( $module, 'structuredInputError' ), 20, 3 );
                }
            },
            $class . '::registerAbilities()'
        );
    }

    public static function plugin_loaded(): bool {
        return class_exists( self::MCP_CLASS );
    }

    protected static function ran_before_switches_dropped( string $slug ): bool {
        unset( $slug );
        if ( ! function_exists( self::SETTING_READER ) ) {
            return false;
        }
        try {
            return 'yes' === call_user_func( self::SETTING_READER, self::SETTING, 'yes' );
        } catch ( \Throwable $e ) {
            return false;
        }
    }
}
