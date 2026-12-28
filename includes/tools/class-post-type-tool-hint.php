<?php
namespace Easy_MCP_AI\Tools;

use Easy_MCP_AI\Rest_Routes\Route_Gate;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Post_Type_Tool_Hint {

    const TOOLS = array(
        'post'              => array(
            'get'    => 'wp_get_post',
            'update' => 'wp_update_post',
            'delete' => 'wp_delete_post',
        ),
        'page'              => array(
            'get'    => 'wp_get_page',
            'update' => 'wp_update_page',
            'delete' => 'wp_delete_page',
        ),
        'attachment'        => array(
            'get'    => 'wp_get_media',
            'update' => 'wp_update_media',
            'delete' => 'wp_delete_media',
        ),
        'revision'          => array(
            'get'    => 'wp_get_revision',
            'delete' => 'wp_delete_revision',
        ),
        'product'           => array(
            'get'    => 'wp_wc_get_product',
            'update' => 'wp_wc_update_product',
            'delete' => 'wp_wc_delete_product',
        ),
        'product_variation' => array(
            'get'    => 'wp_wc_get_product_variation',
            'update' => 'wp_wc_update_product_variation',
            'delete' => 'wp_wc_delete_product_variation',
        ),
    );

    const ARGUMENTS = array(
        'post'              => 'post_id %1$d',
        'page'              => 'page_id %1$d',
        'attachment'        => 'media_id %1$d',
        'revision'          => 'post_id %2$d, revision_id %1$d',
        'product'           => 'id %1$d',
        'product_variation' => 'product_id %2$d, id %1$d',
    );

    const CPT_TOOLS = array(
        'get'    => 'wp_get_cpt_item',
        'update' => 'wp_update_cpt_item',
        'delete' => 'wp_delete_cpt_item',
    );

    const VENDOR_TOOLS = array(
        'product_variation' => array( 'WooCommerce', array( 'wp_wc_get_product_variation', 'wp_wc_update_product_variation' ), 'meta_data' ),
        'llms_quiz'         => array( 'LifterLMS', array( 'wp_ability_lifterlms_get_quiz', 'wp_ability_lifterlms_update_quiz', 'wp_lifterlms_duplicate_quiz' ) ),
        'llms_question'     => array( 'LifterLMS', array( 'wp_ability_lifterlms_get_question', 'wp_ability_lifterlms_update_question' ) ),
        'tablepress_table'  => array( 'TablePress', array( 'wp_tablepress_list_tables', 'wp_tablepress_get_table', 'wp_tablepress_update_table' ) ),
    );

    public static function hidden_type( string $post_type ): string {
        $vendor = self::vendor_tools( $post_type );
        return '' === $vendor ? '' : sprintf( 'Post type "%1$s" is hidden from the REST API; %2$s.', $post_type, $vendor );
    }

    private static function vendor_tools( string $post_type ): string {
        $vendor = self::VENDOR_TOOLS[ $post_type ] ?? null;
        $named  = null === $vendor ? '' : self::reachable_list( $vendor[1] );
        if ( '' === $named ) {
            return '';
        }
        return sprintf( '%1$s\'s own tools reach it: %2$s', $vendor[0], $named ) . ( isset( $vendor[2] ) ? sprintf( ' (custom fields: %s)', $vendor[2] ) : '' );
    }

    const VERBS = array(
        'get'    => 'read',
        'update' => 'update',
        'delete' => 'delete',
    );

    public static function other_type( object $post, string $expected_type, string $verb, string $tool ): string {
        $id        = (int) $post->ID;
        $type      = (string) $post->post_type;
        $candidate = self::usable_tool( $post, $verb );
        if ( null !== $candidate ) {
            return sprintf( 'Use %1$s for that ID, which has post type "%2$s", not "%3$s": %4$s.', $candidate[0], $type, $expected_type, $candidate[1] );
        }
        return sprintf( 'ID %1$d has post type "%2$s", not "%3$s", so %4$s cannot %5$s it.', $id, $type, $expected_type, $tool, self::VERBS[ $verb ] );
    }

    public static function other_base( object $post, string $expected_type, string $argument, string $tool ): string {
        $type   = (string) $post->post_type;
        $object = \get_post_type_object( $type );
        $reach  = Post_Type_Rest_Base::inspect( $type, $object );
        $sends  = Post_Type_Rest_Base::OK === $reach['reason']
            ? Post_Type_Rest_Base::uses_core_get_post( $object )
            : Post_Type_Rest_Base::HIDDEN === $reach['reason'] && in_array( $tool, self::CPT_TOOLS, true );
        if ( $sends ) {
            return sprintf( 'ID %1$d has post type "%2$s", not "%3$s". Send %4$s: %5$s', (int) $post->ID, $type, $expected_type, $argument, $reach['base'] );
        }
        $vendor = self::vendor_tools( $type );
        if ( '' !== $vendor ) {
            return sprintf( 'ID %1$d has post type "%2$s", not "%3$s"; %4$s.', (int) $post->ID, $type, $expected_type, $vendor );
        }
        return sprintf( 'ID %1$d has post type "%2$s", not "%3$s", and %4$s cannot reach that type.', (int) $post->ID, $type, $expected_type, $tool );
    }

    public static function usable_tool( object $post, string $verb ): ?array {
        foreach ( self::candidates( $post, $verb ) as $candidate ) {
            if ( self::may_use( $candidate[0] ) ) {
                return $candidate;
            }
        }
        return null;
    }

    public static function tool_for( object $post, string $verb, bool $reachable = true ): ?array {
        foreach ( self::candidates( $post, $verb ) as $candidate ) {
            if ( ! $reachable || self::may_reach( $candidate[0] ) ) {
                return $candidate;
            }
        }
        return null;
    }

    public static function no_route( string $value ): string {
        if ( self::may_use( 'wp_get_post_types' ) ) {
            return sprintf( 'Pass a rest_base or post type slug from wp_get_post_types: no route answers this request at /wp/v2/%s', $value );
        }
        return sprintf( 'Pass the rest_base or slug of a post type shown in the REST API: no route answers this request at /wp/v2/%s', $value );
    }

    public static function not_a_post_type( string $value ): string {
        if ( self::may_use( 'wp_get_post_types' ) ) {
            return sprintf( 'Pass a rest_base or post type slug from wp_get_post_types: this tool reaches posts only, and no post type is served at /wp/v2/%s', $value );
        }
        return sprintf( 'Pass the rest_base or slug of a post type shown in the REST API: this tool reaches posts only, and no post type is served at /wp/v2/%s', $value );
    }

    public static function other_controller( string $path ): string {
        return sprintf( 'This tool reaches posts only, and on this site another REST controller, not the post type\'s, answers this request: %s', $path );
    }

    public static function post_meta_tool( string $post_type ): string {
        if ( ! \Easy_MCP_AI\Meta\Custom_Fields_Opening::opens_type( $post_type ) || ! self::may_reach( 'wp_update_post_meta' ) ) {
            return '';
        }
        return 'wp_update_post_meta writes this post type\'s meta. ';
    }

    public static function property_fields( string $post_type ): string {
        if ( 'properties' !== $post_type || ! function_exists( 'es_get_property' ) || ! self::may_reach( 'wp_estatik_update_property' ) ) {
            return '';
        }
        return 'Estatik property fields are written with wp_estatik_update_property. ';
    }

    public static function may_use( string $tool ): bool {
        return class_exists( '\\Easy_MCP_AI\\MCP\\Server' ) && true === \Easy_MCP_AI\MCP\Server::current_call_may_use( $tool );
    }

    public static function may_reach( string $tool ): bool {
        return class_exists( '\\Easy_MCP_AI\\MCP\\Server' ) && true === \Easy_MCP_AI\MCP\Server::current_caller_may_reach( $tool );
    }

    public static function may_describe( string $tool ): bool {
        return ! class_exists( '\\Easy_MCP_AI\\MCP\\Server' ) || false !== \Easy_MCP_AI\MCP\Server::current_caller_may_reach( $tool );
    }

    public static function reachable_list( array $tools ): string {
        $named = array_values( array_filter( $tools, array( self::class, 'may_reach' ) ) );
        $last  = array_pop( $named );
        if ( null === $last ) {
            return '';
        }
        return array() === $named ? $last : implode( ', ', $named ) . ' and ' . $last;
    }

    private static function candidates( object $post, string $verb ): array {
        $type   = (string) $post->post_type;
        $id     = (int) $post->ID;
        $parent = isset( $post->post_parent ) ? (int) $post->post_parent : 0;
        $found  = array();
        if ( isset( self::TOOLS[ $type ][ $verb ] ) && ( 'revision' !== $type || self::revision_route_exists( $post, $verb ) ) ) {
            $found[] = array( self::TOOLS[ $type ][ $verb ], sprintf( self::ARGUMENTS[ $type ], $id, $parent ) );
        }
        $object = Post_Type_Rest_Base::is_builtin( $type ) ? null : \get_post_type_object( $type );
        if ( is_object( $object ) ) {
            $reach = Post_Type_Rest_Base::inspect( $type, $object );
            if ( Post_Type_Rest_Base::OK === $reach['reason'] || Post_Type_Rest_Base::HIDDEN === $reach['reason'] ) {
                $found[] = array( self::CPT_TOOLS[ $verb ], sprintf( 'item_id %1$d, rest_base "%2$s"', $id, $reach['base'] ) );
            }
        }
        return $found;
    }

    private static function revision_route_exists( object $revision, string $verb ): bool {
        $parent = isset( $revision->post_parent ) ? \get_post( (int) $revision->post_parent ) : null;
        $object = is_object( $parent ) ? \get_post_type_object( (string) $parent->post_type ) : null;
        if ( ! is_object( $object ) ) {
            return false;
        }
        if ( empty( $object->show_in_rest ) ) {
            return Hidden_Post_Types::reaches_revisions( (string) $parent->post_type, $object );
        }
        $server = \function_exists( 'rest_get_server' ) ? \rest_get_server() : null;
        if ( ! is_object( $server ) ) {
            return false;
        }
        $base = ! empty( $object->rest_base ) ? (string) $object->rest_base : (string) $parent->post_type;
        try {
            Route_Gate::resolve( $server, 'delete' === $verb ? 'DELETE' : 'GET', sprintf( '/%s/%s/%d/revisions/%d', Post_Type_Rest_Base::namespace_of( $object ), $base, (int) $parent->ID, (int) $revision->ID ) );
        } catch ( \RuntimeException $e ) {
            return false;
        }
        return true;
    }
}
