<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Builder_Presence {

    const ADAPTERS = array(
        'elementor'  => Elementor_Adapter::class,
        'breakdance' => Breakdance_Adapter::class,
        'divi5'      => Divi5_Adapter::class,
        'divi4'      => Divi4_Adapter::class,
        'wpbakery'   => WPBakery_Adapter::class,
        'flatsome'   => Flatsome_Adapter::class,
    );

    const LAYOUT_KEYS = array(
        'elementor'  => array( '_elementor_data' ),
        'breakdance' => array( '_breakdance_data' ),
    );

    public static function of( string $id ): bool {
        switch ( $id ) {
            case 'elementor':
                return function_exists( 'did_action' ) && did_action( 'elementor/loaded' ) > 0 && class_exists( '\\Elementor\\Plugin' );
            case 'breakdance':
                return defined( 'BREAKDANCE_MODE' ) && 'breakdance' === constant( 'BREAKDANCE_MODE' )
                    && function_exists( '\\Breakdance\\Data\\get_tree' ) && function_exists( '\\Breakdance\\Data\\save_document' );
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
