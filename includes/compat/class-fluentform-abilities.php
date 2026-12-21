<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Fluentform_Abilities extends Vendor_Abilities {

    const MCP_CLASS = 'FluentForm\\App\\Modules\\MCP\\MCPInit';

    const PAYMENT_CLASS = 'FluentForm\\App\\Modules\\MCP\\Support\\PaymentDataProvider';

    const CATEGORY = 'fluentform';

    const PREFIX = 'fluentform/';

    const VENDOR = 'Fluent Forms';

    const SETTING = '_fluentform_mcp_settings';

    const SETTLED_IN = 3;

    const DRY_RUN_ABILITIES = array(
        'fluentform/create-form',
        'fluentform/update-form-fields',
        'fluentform/update-form-styling',
        'fluentform/upsert-email-notification',
        'fluentform/update-submission-status',
        'fluentform/add-submission-note',
        'fluentform/delete-submission',
        'fluentform/bulk-update-submissions',
    );

    public static function register_category( string $class = self::MCP_CLASS ): void {
        if ( ! self::active() || ! self::has_method( $class, 'registerCategory', false ) || ! function_exists( 'wp_has_ability_category' ) ) {
            return;
        }
        if ( wp_has_ability_category( self::CATEGORY ) ) {
            return;
        }
        self::run(
            static function () use ( $class ) {
                ( new $class() )->registerCategory();
            },
            $class . '::registerCategory()'
        );
    }

    public static function register_abilities( string $class = self::MCP_CLASS, string $payment = self::PAYMENT_CLASS ): void {
        if ( ! self::active() || ! self::settled() || ! self::has_method( $class, 'registerAbilities', false ) || ! self::has_method( $payment, 'register', true ) ) {
            return;
        }
        if ( ! function_exists( 'wp_has_ability_category' ) || ! function_exists( 'wp_get_abilities' ) ) {
            return;
        }
        if ( ! wp_has_ability_category( self::CATEGORY ) || self::any_registered() ) {
            return;
        }
        self::run(
            static function () use ( $class, $payment ) {
                ( new $class() )->registerAbilities();
                call_user_func( array( $payment, 'register' ) );
            },
            $class . '::registerAbilities()'
        );
    }

    public static function plugin_loaded(): bool {
        return class_exists( self::MCP_CLASS );
    }

    public static function is_dry_run( string $ability, $arguments ): bool {
        return in_array( $ability, self::DRY_RUN_ABILITIES, true )
            && is_array( $arguments )
            && array_key_exists( 'dry_run', $arguments )
            && true === $arguments['dry_run'];
    }

    protected static function ran_before_switches_dropped( string $slug ): bool {
        unset( $slug );
        $settings = \get_option( self::SETTING, array() );
        return is_array( $settings ) && isset( $settings['enabled'] ) && 'yes' === $settings['enabled'];
    }
}
