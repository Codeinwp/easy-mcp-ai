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

    const COMPONENT_STATUS_ROUTE = '/elementor/v1/components/status';

    const UPLOAD_LINK_PROXY_SLUG = 'request-media-upload';

    const RESTORING_ABILITIES = array(
        'elementor/publish-document' => array( 'action' => null, 'id' => 'post_id', 'read' => 'absint', 'restores' => 'autosave' ),
        'elementor/manage-revisions' => array( 'action' => 'restore', 'id' => 'post_id', 'read' => 'absint', 'restores' => 'revision_id' ),
        'elementor/manage-component' => array( 'action' => 'publish', 'id' => 'component_id', 'read' => 'int', 'restores' => 'newer_autosave' ),
    );

    public static function restore_refusal( string $slug, $input ): ?\Easy_MCP_AI\MCP\Detailed_Runtime_Error {
        $restoring = self::RESTORING_ABILITIES[ $slug ] ?? null;
        if ( null === $restoring || ! is_array( $input ) ) {
            return null;
        }
        if ( null !== $restoring['action'] && $restoring['action'] !== ( $input['action'] ?? null ) ) {
            return null;
        }
        $post_id = self::named_post( $input[ $restoring['id'] ] ?? null, $restoring['read'] );
        if ( 0 === $post_id ) {
            return null;
        }
        $editing = \Easy_MCP_AI\Builders\Layout_Adapter::editing_user( $post_id );
        if ( null !== $editing ) {
            return new \Easy_MCP_AI\MCP\Detailed_Runtime_Error(
                sprintf( '%1$s did not run, and nothing was changed: another user has post %2$d open in an editor, and their next save would replace its work. Try again once they close it.', $slug, $post_id ),
                \current_user_can( 'edit_post', $post_id )
                    ? sprintf( '%1$s has post %2$d open in an editor.', $editing, $post_id )
                    : sprintf( 'Another user has post %d open in an editor.', $post_id )
            );
        }
        $post = \get_post( $post_id );
        if ( ! is_object( $post ) ) {
            return null;
        }
        $refusal = \Easy_MCP_AI\Builders\Builder_Registry::access_refusal( $post, array(), self::restored_state( $post_id, $restoring['restores'], $input ) );
        if ( null === $refusal ) {
            return null;
        }
        return new \Easy_MCP_AI\MCP\Detailed_Runtime_Error( sprintf( '%s did not run, and nothing was changed; the reason follows.', $slug ), $refusal );
    }

    private static function component_status_refusal( $ids ): ?string {
        if ( is_scalar( $ids ) ) {
            $ids = \wp_parse_list( $ids );
        }
        foreach ( is_array( $ids ) ? $ids : array() as $id ) {
            $refusal = self::restore_refusal( 'elementor/manage-component', array( 'action' => 'publish', 'component_id' => $id ) );
            if ( null !== $refusal ) {
                return $refusal->getMessage() . ' ' . $refusal->get_details();
            }
        }
        return null;
    }

    private static function named_post( $named, string $read ): int {
        if ( ! is_scalar( $named ) ) {
            return 0;
        }
        $post_id = 'int' === $read ? max( 0, (int) $named ) : \absint( $named );
        if ( 0 === $post_id ) {
            return 0;
        }
        $parent = function_exists( 'wp_is_post_revision' ) ? \wp_is_post_revision( $post_id ) : false;
        return $parent ? (int) $parent : $post_id;
    }

    private static function restored_state( int $post_id, string $restores, array $input ): ?object {
        if ( 'revision_id' !== $restores ) {
            $autosave = function_exists( 'wp_get_post_autosave' ) ? \wp_get_post_autosave( $post_id, \get_current_user_id() ) : false;
            if ( ! is_object( $autosave ) ) {
                return null;
            }
            $post = 'newer_autosave' === $restores ? \get_post( $post_id ) : null;
            if ( null === $post ) {
                return $autosave;
            }
            return \mysql2date( 'U', (string) ( $autosave->post_modified_gmt ?? '' ), false ) > \mysql2date( 'U', (string) ( $post->post_modified_gmt ?? '' ), false ) ? $autosave : null;
        }
        $revision_id = is_scalar( $input['revision_id'] ?? null ) ? \absint( $input['revision_id'] ) : 0;
        $revision    = 0 === $revision_id ? null : \get_post( $revision_id );
        return is_object( $revision ) && 'revision' === ( $revision->post_type ?? '' ) && $post_id === (int) ( $revision->post_parent ?? 0 ) ? $revision : null;
    }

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
        if ( 'PUT' === $method && 0 === strcasecmp( self::COMPONENT_STATUS_ROUTE, $route ) ) {
            return self::component_status_refusal( $params['ids'] ?? null );
        }
        $tool = $params['tool'] ?? null;
        if ( 'POST' !== $method || 0 !== strcasecmp( self::PROXY_ROUTE, $route ) || ! is_string( $tool ) ) {
            return null;
        }
        if ( isset( self::RESTORING_ABILITIES[ self::PREFIX . $tool ] ) ) {
            $refusal = self::restore_refusal( self::PREFIX . $tool, $params['input'] ?? null );
            return null === $refusal ? null : $refusal->getMessage() . ' ' . $refusal->get_details();
        }
        if ( \Easy_MCP_AI\Tools\Ability_Input_Policy::ELEMENTOR_SITE_PARTS === self::PREFIX . $tool ) {
            $input   = $params['input'] ?? null;
            $refusal = Elementor_Bulk_Replies::create_refusal( is_array( $input ) ? $input['operations'] ?? null : null );
            return null === $refusal ? null : $refusal->getMessage() . ' ' . $refusal->get_details();
        }
        if ( self::UPLOAD_LINK_PROXY_SLUG !== $tool ) {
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
