<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Formidable_Abilities extends Vendor_Abilities {

    const MCP_CLASS = 'FrmMcpController';

    const DOMAIN_CLASSES = array(
        'FrmAbilitiesFormsController',
        'FrmAbilitiesFieldsController',
        'FrmAbilitiesEntriesController',
        'FrmAbilitiesStylesController',
        'FrmAbilitiesFormActionsController',
        'FrmAbilitiesPaymentsController',
        'FrmAbilitiesSubscriptionsController',
    );

    const CATEGORY = 'formidable-forms';

    const PREFIX = 'formidable-forms/';

    const VENDOR = 'Formidable Forms';

    const SETUP_ABILITY = 'formidable-forms/get-ai-status';

    const SETTINGS_OPTION = 'frm_options';

    const ADDON_OPTION = 'frm_api_options';

    const SETTLED_IN = 4;

    public static function register_abilities( array $controllers = self::DOMAIN_CLASSES, string $mcp = self::MCP_CLASS ): void {
        if ( ! self::active() || ! self::settled() || ! function_exists( 'wp_has_ability_category' ) || ! function_exists( 'wp_get_abilities' ) ) {
            return;
        }
        foreach ( $controllers as $controller ) {
            if ( ! self::has_method( $controller, 'register_abilities', true ) ) {
                return;
            }
        }
        if ( ! wp_has_ability_category( self::CATEGORY ) || self::any_registered() || self::older_addon_owns_mcp( $mcp ) ) {
            return;
        }
        self::run(
            static function () use ( $controllers ) {
                foreach ( $controllers as $controller ) {
                    call_user_func( array( $controller, 'register_abilities' ) );
                }
            },
            'FrmAbilities*Controller::register_abilities()'
        );
    }

    public static function older_addon_owns_mcp( string $mcp = self::MCP_CLASS ): bool {
        if ( ! self::has_method( $mcp, 'api_addon_owns_mcp', true ) ) {
            return true;
        }
        return (bool) call_user_func( array( $mcp, 'api_addon_owns_mcp' ) );
    }

    public static function plugin_loaded(): bool {
        return class_exists( 'FrmAbilitiesController' );
    }

    protected static function from_own_registration( object $ability ): bool {
        return ! method_exists( $ability, 'get_name' ) || self::SETUP_ABILITY !== (string) $ability->get_name();
    }

    protected static function ran_before_switches_dropped( string $slug ): bool {
        if ( self::SETUP_ABILITY === $slug ) {
            return true;
        }
        $saved = self::stored_mcp( self::SETTINGS_OPTION );
        if ( null !== $saved && '' !== $saved ) {
            return (bool) $saved;
        }
        $inherited = self::stored_mcp( self::ADDON_OPTION );
        if ( null !== $inherited ) {
            return (bool) $inherited;
        }
        return (bool) \apply_filters( 'frm_mcp_enabled_by_default', false );
    }

    private static function stored_mcp( string $option ) {
        $stored = \get_option( $option );
        if ( is_object( $stored ) ) {
            $stored = (array) $stored;
        }
        return is_array( $stored ) && isset( $stored['mcp'] ) ? $stored['mcp'] : null;
    }
}
