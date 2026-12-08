<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Elementor_Abilities extends Vendor_Abilities {

    const MODULE_CLASS = 'Elementor\\Modules\\Mcp\\Module';

    const CATEGORY = 'elementor';

    const PREFIX = 'elementor/';

    const VENDOR = 'Elementor';

    const UPLOAD_LINK_ABILITY = 'elementor/request-media-upload';

    const UPLOAD_PATH = '/elementor/v1/mcp-media-upload';

    const PROXY_ROUTE = '/elementor/v1/mcp-proxy';

    const UPLOAD_LINK_PROXY_SLUG = 'request-media-upload';

    public static function unavailable( string $slug, $input ): ?\Easy_MCP_AI\MCP\Detailed_Runtime_Error {
        if ( self::UPLOAD_LINK_ABILITY !== $slug || ! is_array( $input ) || true !== ( $input['consent'] ?? null ) || ! function_exists( 'rest_get_server' ) ) {
            return null;
        }
        try {
            \Easy_MCP_AI\Rest_Routes\Route_Gate::resolve( \rest_get_server(), 'POST', self::UPLOAD_PATH );
            return null;
        } catch ( \RuntimeException $e ) {
            unset( $e );
        }
        $instead = \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_upload_media' );
        return new \Easy_MCP_AI\MCP\Detailed_Runtime_Error(
            'elementor/request-media-upload cannot work here: this site has no upload address for its links, so each would answer 404.' . ( $instead ? ' Use wp_upload_media instead.' : '' ) . ' Nothing was changed.',
            'WordPress serves no POST to elementor/v1/mcp-media-upload, the address the links point to, so no upload token was issued. Elementor registers it only while its own Elementor MCP setting is on.'
                . ( $instead ? ' wp_upload_media returns an upload link of this site for a local file.' : '' )
        );
    }

    public static function proxy_refusal( string $method, string $route, array $params ): ?string {
        if ( 'POST' !== $method || 0 !== strcasecmp( self::PROXY_ROUTE, $route ) || self::UPLOAD_LINK_PROXY_SLUG !== ( $params['tool'] ?? null ) ) {
            return null;
        }
        if ( ! \current_user_can( 'manage_options' ) ) {
            return null;
        }
        $refusal = self::unavailable( self::UPLOAD_LINK_ABILITY, $params['input'] ?? null );
        return null === $refusal ? null : $refusal->getMessage();
    }

    public static function register_abilities( string $class = self::MODULE_CLASS ): void {
        if ( ! self::active() || ! function_exists( 'wp_has_ability_category' ) || ! function_exists( 'wp_get_abilities' ) ) {
            return;
        }
        if ( ! self::has_method( $class, 'instance', true ) || ! self::has_method( $class, 'is_active', true ) || ! self::has_method( $class, 'register_abilities', false ) ) {
            return;
        }
        if ( ! wp_has_ability_category( self::CATEGORY ) || self::any_registered() ) {
            return;
        }
        self::run(
            static function () use ( $class ) {
                if ( true === call_user_func( array( $class, 'is_active' ) ) ) {
                    call_user_func( array( $class, 'instance' ) )->register_abilities();
                }
            },
            $class . '::instance()->register_abilities()'
        );
    }

    protected static function from_own_registration( object $ability ): bool {
        return self::CATEGORY === $ability->get_category();
    }

    public static function plugin_loaded(): bool {
        return class_exists( self::MODULE_CLASS );
    }

    protected static function ran_before_switches_dropped( string $slug ): bool {
        unset( $slug );
        return \Easy_MCP_AI\Meta\Meta_Exposure::is_group_enabled( 'elementor' ) || (bool) \get_option( 'elementor_mcp_enabled', false );
    }
}
