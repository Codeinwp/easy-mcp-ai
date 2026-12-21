<?php
namespace Easy_MCP_AI\Tools\Styles;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Theme_Block_Styles {

    const SAVE_FILTERS = array( 'content_save_pre', 'content_filtered_save_pre' );

    private static $depth = 0;

    public static function arm(): void {
        if ( 0 === self::$depth++ ) {
            foreach ( self::SAVE_FILTERS as $hook ) {
                \add_filter( $hook, array( self::class, 'before_save' ), 8 );
            }
        }
    }

    public static function release(): void {
        if ( self::$depth > 0 && 0 === --self::$depth ) {
            foreach ( self::SAVE_FILTERS as $hook ) {
                \remove_filter( $hook, array( self::class, 'before_save' ), 8 );
            }
        }
    }

    public static function before_save( $data ) {
        if ( is_string( $data )
            && false !== has_filter( (string) current_filter(), 'wp_filter_global_styles_post' )
            && false !== strpos( $data, 'isGlobalStylesUserThemeJSON' ) ) {
            self::register();
        }
        return $data;
    }

    public static function register(): void {
        if ( ! function_exists( 'wp_register_block_style_variations_from_theme_json_partials' )
            || ! class_exists( 'WP_Theme_JSON_Resolver' )
            || ! method_exists( 'WP_Theme_JSON_Resolver', 'get_style_variations' ) ) {
            return;
        }
        wp_register_block_style_variations_from_theme_json_partials( \WP_Theme_JSON_Resolver::get_style_variations( 'block' ) );
    }
}
