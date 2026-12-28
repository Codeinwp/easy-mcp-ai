<?php

namespace Easy_MCP_AI\Rest_Routes;

use Easy_MCP_AI\Tools\Divi\Divi5_Global_Data;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Divi_Template_Routes {

    const FILL = '/divi/v1/outside-vb/theme-builder/upsert-layout';

    const ROUTES = array(
        '/divi/v1/outside-vb/theme-builder/create-template',
        '/divi/v1/outside-vb/theme-builder/update-template',
        '/divi/v1/outside-vb/theme-builder/assign-template',
        '/divi/v1/outside-vb/theme-builder/delete-template',
        self::FILL,
    );

    const EDIT_TOOL = 'wp_update_page_layout';

    public static function nonce( string $route ): ?string {
        if ( ! in_array( $route, self::ROUTES, true ) || ! class_exists( Divi5_Global_Data::CONTROLLER ) ) {
            return null;
        }
        return Divi5_Global_Data::nonce( substr( $route, strlen( '/' . Divi5_Global_Data::REST_NAMESPACE ) ) );
    }

    public static function refusal( string $route, array $params ): ?string {
        if ( self::FILL !== $route || ! function_exists( 'et_theme_builder_get_theme_builder_post_id' ) || ! function_exists( 'et_theme_builder_get_theme_builder_templates' ) ) {
            return null;
        }
        if ( ! current_user_can( 'edit_others_posts' ) || ( function_exists( 'et_pb_is_allowed' ) && ! et_pb_is_allowed( 'theme_builder' ) ) ) {
            return null;
        }
        $live    = ! isset( $params['live'] ) || filter_var( $params['live'], FILTER_VALIDATE_BOOLEAN );
        $builder = (int) et_theme_builder_get_theme_builder_post_id( $live, false );
        if ( 0 === $builder ) {
            return null;
        }
        $default = filter_var( $params['use_default_website_template'] ?? false, FILTER_VALIDATE_BOOLEAN );
        $area    = sanitize_key( $params['layout_type'] ?? '' );
        foreach ( (array) et_theme_builder_get_theme_builder_templates( $live, $builder ) as $template ) {
            if ( $default ? empty( $template['default'] ) : (int) $template['id'] !== (int) ( $params['template_id'] ?? 0 ) ) {
                continue;
            }
            $layout_id = (int) ( $template['layouts'][ $area ]['id'] ?? 0 );
            if ( $layout_id <= 0 || ! current_user_can( 'edit_post', (int) $template['id'] ) || ! current_user_can( 'edit_post', $layout_id ) ) {
                continue;
            }
            $layout = get_post( $layout_id );
            if ( is_object( $layout ) && '' !== trim( (string) $layout->post_content ) ) {
                return sprintf( 'POST %1$s is refused and nothing was changed: the %2$s of template %3$d (post %4$d) already has content, which this route replaces whole. %5$s', $route, $area, (int) $template['id'], $layout_id, self::pointer() );
            }
        }
        return null;
    }

    private static function pointer(): string {
        return class_exists( '\\Easy_MCP_AI\\MCP\\Server' ) && true === \Easy_MCP_AI\MCP\Server::current_caller_may_reach( self::EDIT_TOOL )
            ? sprintf( 'Edit it with %s.', self::EDIT_TOOL )
            : 'It is edited in Divi\'s Theme Builder.';
    }
}
