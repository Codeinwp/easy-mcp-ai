<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Builder_Presence {

    const ADAPTERS = array(
        'elementor'      => Elementor_Adapter::class,
        'breakdance'     => Breakdance_Adapter::class,
        'oxygen'         => Oxygen_Adapter::class,
        'oxygen_classic' => Oxygen_Classic_Adapter::class,
        'bricks'         => Bricks_Adapter::class,
        'brizy'          => Brizy_Adapter::class,
        'themify'        => Themify_Adapter::class,
        'cornerstone'    => Cornerstone_Adapter::class,
        'divi5'          => Divi5_Adapter::class,
        'divi4'          => Divi4_Adapter::class,
        'wpbakery'       => WPBakery_Adapter::class,
        'flatsome'       => Flatsome_Adapter::class,
    );

    const LAYOUT_KEYS = array(
        'elementor'      => array( '_elementor_data' ),
        'breakdance'     => array( '_breakdance_data' ),
        'oxygen'         => array( '_oxygen_data' ),
        'oxygen_classic' => array( '_ct_builder_json', '_ct_builder_shortcodes' ),
        'bricks'         => array( '_bricks_page_content_2', '_bricks_page_header_2', '_bricks_page_footer_2', '_bricks_page_settings' ),
        'brizy'          => array( 'brizy', 'brizy-compiled-sections', 'brizy_data_version' ),
        'themify'        => array( '_themify_builder_settings_json', '_themify_builder_settings' ),
        'cornerstone'    => array( '_cornerstone_data', '_cornerstone_settings' ),
    );

    public static function of( string $id ): bool {
        switch ( $id ) {
            case 'elementor':
                return function_exists( 'did_action' ) && did_action( 'elementor/loaded' ) > 0 && class_exists( '\\Elementor\\Plugin' );
            case 'breakdance':
            case 'oxygen':
                return defined( 'BREAKDANCE_MODE' ) && $id === constant( 'BREAKDANCE_MODE' )
                    && function_exists( '\\Breakdance\\Data\\get_tree' ) && function_exists( '\\Breakdance\\Data\\save_document' );
            case 'oxygen_classic':
                return defined( 'CT_VERSION' ) && function_exists( 'components_json_to_shortcodes' );
            case 'bricks':
                return defined( 'BRICKS_VERSION' ) && class_exists( '\\Bricks\\Database' );
            case 'brizy':
                return defined( 'BRIZY_VERSION' ) && class_exists( '\\Brizy_Editor_Post' );
            case 'themify':
                return defined( 'THEMIFY_VERSION' ) && class_exists( '\\ThemifyBuilder_Data_Manager' );
            case 'cornerstone':
                return defined( 'CS_VERSION' ) && class_exists( '\\Themeco\\Cornerstone\\Documents\\Document' );
            case 'divi5':
                return function_exists( 'et_builder_d5_enabled' ) && (bool) et_builder_d5_enabled();
            case 'divi4':
                return defined( 'ET_BUILDER_PRODUCT_VERSION' );
            case 'wpbakery':
                return defined( 'WPB_VC_VERSION' ) || class_exists( 'Vc_Manager' );
            case 'flatsome':
                return function_exists( 'get_template' ) && 'flatsome' === get_template();
        }
        return false;
    }

    public static function ids(): array {
        return array_values( array_filter( array_keys( self::ADAPTERS ), array( self::class, 'of' ) ) );
    }
}
