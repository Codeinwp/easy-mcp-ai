<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Compat_Registry {

    const SHIMS = array(
        'buddypress-loggedin-user'     => 'Easy_MCP_AI\\Compat\\Shims\\Buddypress_Loggedin_User',
        'tec-event-update-fill'        => 'Easy_MCP_AI\\Compat\\Shims\\Tec_Event_Update_Fill',
        'tec-no-duplicate-reuse'       => 'Easy_MCP_AI\\Compat\\Shims\\Tec_No_Duplicate_Reuse',
        'learnpress-mcp-auth'          => 'Easy_MCP_AI\\Compat\\Shims\\Learnpress_Mcp_Auth',
        'astra-customizer-loader'      => 'Easy_MCP_AI\\Compat\\Shims\\Astra_Customizer_Loader',
        'blocksy-customizer-loader'    => 'Easy_MCP_AI\\Compat\\Shims\\Blocksy_Customizer_Loader',
        'flatsome-customizer-loader'   => 'Easy_MCP_AI\\Compat\\Shims\\Flatsome_Customizer_Loader',
        'inspiro-customizer-manager'   => 'Easy_MCP_AI\\Compat\\Shims\\Inspiro_Customizer_Manager',
        'colibri-customizer-preview'   => 'Easy_MCP_AI\\Compat\\Shims\\Colibri_Customizer_Preview',
        'sitekit-user-binding'         => 'Easy_MCP_AI\\Compat\\Shims\\Sitekit_User_Binding',
        'elementor-frontend-controls'  => 'Easy_MCP_AI\\Compat\\Shims\\Elementor_Frontend_Controls',
        'latepoint-abilities-switch'   => 'Easy_MCP_AI\\Compat\\Shims\\Latepoint_Abilities_Switch',
        'sureforms-abilities-switch'   => 'Easy_MCP_AI\\Compat\\Shims\\Sureforms_Abilities_Switch',
        'gravityforms-abilities-switch' => 'Easy_MCP_AI\\Compat\\Shims\\Gravityforms_Abilities_Switch',
        'bricks-abilities-switch'      => 'Easy_MCP_AI\\Compat\\Shims\\Bricks_Abilities_Switch',
        'suredonation-abilities-switch' => 'Easy_MCP_AI\\Compat\\Shims\\Suredonation_Abilities_Switch',
        'surerank-abilities-switch'    => 'Easy_MCP_AI\\Compat\\Shims\\Surerank_Abilities_Switch',
        'surerank-keep-standalone-settings' => 'Easy_MCP_AI\\Compat\\Shims\\Surerank_Keep_Standalone_Settings',
        'wprm-live-edit-switch'        => 'Easy_MCP_AI\\Compat\\Shims\\Wprm_Live_Edit_Switch',
        'navigation-hooked-blocks-meta' => 'Easy_MCP_AI\\Compat\\Shims\\Navigation_Hooked_Blocks_Meta',
        'avada-megamenu-fields'         => 'Easy_MCP_AI\\Compat\\Shims\\Avada_Megamenu_Fields',
        'menu-item-theme-fields'        => 'Easy_MCP_AI\\Compat\\Shims\\Menu_Item_Theme_Fields',
        'image-editor-stale-answer'     => 'Easy_MCP_AI\\Compat\\Shims\\Image_Editor_Stale_Answer',
        'tenweb-save-purge'             => 'Easy_MCP_AI\\Compat\\Shims\\Tenweb_Save_Purge',
        'astra-starter-settings'        => 'Easy_MCP_AI\\Compat\\Shims\\Astra_Starter_Settings',
        'elementor-global-classes-setup' => 'Easy_MCP_AI\\Compat\\Shims\\Elementor_Global_Classes_Setup',
        'ninja-forms-field-cache'       => 'Easy_MCP_AI\\Compat\\Shims\\Ninja_Forms_Field_Cache',
        'variation-swatches-term-schema' => 'Easy_MCP_AI\\Compat\\Shims\\Variation_Swatches_Term_Schema',
        'wpforms-new-choice-defaults'    => 'Easy_MCP_AI\\Compat\\Shims\\Wpforms_New_Choice_Defaults',
        'ilj-keyword-index'             => 'Easy_MCP_AI\\Compat\\Shims\\Ilj_Keyword_Index',
        'elementor-conditions-cache'    => 'Easy_MCP_AI\\Compat\\Shims\\Elementor_Conditions_Cache',
    );

    const ONLY_FOR = array(
        'buddypress-loggedin-user'       => array( 'categories' => array( 'buddypress' ) ),
        'tec-event-update-fill'          => array( 'names' => array( 'wp_tec_update_event' ) ),
        'tec-no-duplicate-reuse'         => array( 'names' => array( 'wp_tec_create_venue', 'wp_tec_create_organizer' ) ),
        'learnpress-mcp-auth'            => array( 'categories' => array( 'abilities' ) ),
        'astra-customizer-loader'        => array( 'names' => array( 'wp_get_theme_mods', 'wp_update_theme_mod', 'wp_delete_theme_mod', 'wp_update_custom_css' ) ),
        'blocksy-customizer-loader'      => array( 'names' => array( 'wp_get_theme_mods', 'wp_update_theme_mod', 'wp_delete_theme_mod', 'wp_update_custom_css', 'wp_cli_run' ) ),
        'flatsome-customizer-loader'     => array( 'names' => array( 'wp_get_theme_mods', 'wp_update_theme_mod', 'wp_delete_theme_mod', 'wp_update_custom_css', 'wp_cli_run' ) ),
        'inspiro-customizer-manager'     => array( 'names' => array( 'wp_get_theme_mods', 'wp_update_theme_mod', 'wp_delete_theme_mod', 'wp_update_custom_css', 'wp_cli_run' ) ),
        'colibri-customizer-preview'     => array( 'names' => array( 'wp_get_theme_mods', 'wp_update_theme_mod', 'wp_delete_theme_mod', 'wp_update_custom_css', 'wp_cli_run' ) ),
        'sitekit-user-binding'           => array( 'categories' => array( 'sitekit', 'rest' ) ),
        'elementor-frontend-controls'    => array( 'categories' => array( 'builders' ) ),
        'latepoint-abilities-switch'     => array( 'abilities' => true ),
        'sureforms-abilities-switch'     => array( 'abilities' => true ),
        'gravityforms-abilities-switch'  => array( 'abilities' => true ),
        'bricks-abilities-switch'        => array( 'abilities' => true ),
        'suredonation-abilities-switch'  => array( 'abilities' => true ),
        'surerank-abilities-switch'      => array( 'abilities' => true ),
        'surerank-keep-standalone-settings' => array( 'abilities' => true ),
        'wprm-live-edit-switch'          => array( 'abilities' => true ),
        'avada-megamenu-fields'          => array( 'names' => array( 'wp_create_menu_item', 'wp_delete_menu_item', 'wp_reorder_menu_items', 'wp_update_menu_item', 'wp_update_post_meta', 'wp_acf_update_fields', 'wp_aioseo_update_post_seo', 'wp_slimseo_update_post_seo', 'wp_rest_write' ) ),
        'menu-item-theme-fields'         => array( 'names' => array( 'wp_create_menu_item', 'wp_delete_menu_item', 'wp_reorder_menu_items', 'wp_update_menu_item', 'wp_update_post_meta', 'wp_acf_update_fields', 'wp_aioseo_update_post_seo', 'wp_slimseo_update_post_seo', 'wp_rest_write' ) ),
        'astra-starter-settings'         => array( 'names' => array( 'wp_update_custom_css', 'wp_update_theme_mod' ) ),
        'elementor-global-classes-setup' => array( 'abilities' => true ),
        'ninja-forms-field-cache'        => array( 'abilities' => true ),
        'variation-swatches-term-schema' => array( 'names' => array( 'wp_swatches_update_terms', 'wp_rest_write' ) ),
        'wpforms-new-choice-defaults'    => array( 'abilities' => true ),
        'ilj-keyword-index'              => array( 'names' => array( 'wp_update_post_meta', 'wp_delete_post_meta', 'wp_duplicate_post', 'wp_republish_post', 'wp_cli_run' ) ),
        'elementor-conditions-cache'     => array( 'names' => array( 'wp_update_post_meta', 'wp_delete_post_meta', 'wp_duplicate_post', 'wp_republish_post', 'wp_restore_revision', 'wp_create_cpt_item', 'wp_update_cpt_item', 'wp_rest_write', 'wp_cli_run', 'wp_elementor_update_popup', 'wp_elementor_save_theme_template' ), 'abilities' => true ),
    );

    private static $shims = array();

    private static $armed = array();

    private static $permission_check = false;

    public static function all_shims() {
        $shims = array();
        foreach ( array_keys( self::SHIMS ) as $id ) {
            $shim = self::shim( $id );
            if ( null !== $shim ) {
                $shims[ $id ] = $shim;
            }
        }
        return $shims;
    }

    private static function shim( string $id ): ?Compat_Shim {
        if ( ! array_key_exists( $id, self::$shims ) ) {
            self::$shims[ $id ] = \Easy_MCP_AI\Class_Map_Loader::load( array( $id => self::SHIMS[ $id ] ), Compat_Shim::class )[ $id ] ?? null;
        }
        return self::$shims[ $id ];
    }

    private static function shims_for( $tool ): array {
        $shims = array();
        foreach ( array_keys( self::SHIMS ) as $id ) {
            $shim = self::may_apply( $id, $tool ) ? self::shim( $id ) : null;
            if ( null !== $shim ) {
                $shims[ $id ] = $shim;
            }
        }
        return $shims;
    }

    private static function may_apply( string $id, $tool ): bool {
        if ( ! isset( self::ONLY_FOR[ $id ] ) ) {
            return true;
        }
        if ( ! is_object( $tool ) ) {
            return false;
        }
        $only = self::ONLY_FOR[ $id ];
        return ( isset( $only['names'] ) && method_exists( $tool, 'get_name' ) && in_array( $tool->get_name(), $only['names'], true ) )
            || ( isset( $only['categories'] ) && method_exists( $tool, 'get_category' ) && in_array( $tool->get_category(), $only['categories'], true ) )
            || ( isset( $only['abilities'] ) && method_exists( $tool, 'get_ability' ) );
    }

    public static function mark() {
        return count( self::$armed );
    }

    public static function arm_for( $tool, array $arguments = array() ) {
        $armed = array();
        foreach ( self::shims_for( $tool ) as $id => $shim ) {
            if ( ! $shim->applies_to( $tool ) ) {
                continue;
            }
            if ( ! $shim->is_required() && false === apply_filters( 'easy_mcp_ai_compat_shim_enabled', true, $id, $tool ) ) {
                continue;
            }
            if ( ! $shim->is_needed() ) {
                continue;
            }
            self::$armed[] = array(
                'id'        => $id,
                'shim'      => $shim,
                'tool'      => $tool,
                'arguments' => $arguments,
                'state'     => $shim->enter( $arguments, $tool ),
            );
            $armed[]       = $id;
        }
        return $armed;
    }

    public static function arm_for_permission_check( $tool, array $arguments = array() ) {
        $outer                  = self::$permission_check;
        self::$permission_check = true;
        try {
            return self::arm_for( $tool, $arguments );
        } finally {
            self::$permission_check = $outer;
        }
    }

    public static function is_permission_check(): bool {
        return self::$permission_check;
    }

    public static function is_armed( string $id, ?object $tool = null, ?array $arguments = null ): bool {
        for ( $i = count( self::$armed ) - 1; $i >= 0; $i-- ) {
            $arming = self::$armed[ $i ];
            if ( $arming['id'] !== $id ) {
                continue;
            }
            return null === $tool || ( $arming['tool'] === $tool && $arming['arguments'] === $arguments );
        }
        return false;
    }

    public static function release( $mark ): void {
        $mark = max( 0, (int) $mark );
        while ( count( self::$armed ) > $mark ) {
            $arming = array_pop( self::$armed );
            try {
                $arming['shim']->leave( $arming['state'] );
            } catch ( \Throwable $e ) {
                error_log( sprintf( 'Easy MCP AI: compatibility shim "%s" failed to unwind: %s', $arming['id'], $e->getMessage() ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional debug logging
            }
        }
    }

    public static function reset(): void {
        self::release( 0 );
        self::$shims            = array();
        self::$permission_check = false;
    }
}
