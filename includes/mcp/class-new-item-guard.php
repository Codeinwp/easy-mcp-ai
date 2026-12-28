<?php

namespace Easy_MCP_AI\MCP;

use Easy_MCP_AI\Meta\Pods_Meta_Guard;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class New_Item_Guard {

    const CORE_CREATES = array( 'WP_REST_Posts_Controller', 'WP_REST_Comments_Controller' );

    const CORE_META_FIELDS = array( 'WP_REST_Post_Meta_Fields', 'WP_REST_Comment_Meta_Fields' );

    const TYPES = array(
        'post'    => array(
            'post'     => array( 'Post', 'wp_update_post' ),
            'page'     => array( 'Page', 'wp_update_page' ),
            'wp_block' => array( 'Synced pattern', null ),
        ),
        'comment' => array( 'comment' => array( 'Comment', 'wp_update_comment' ) ),
        'user'    => array( 'user' => array( 'User', null ) ),
    );

    private static $calls = array();

    private static $watched = array();

    private static $sites = array();

    public static function open(): void {
        if ( array() === self::$calls ) {
            add_filter( 'rest_dispatch_request', array( self::class, 'before_dispatch' ), PHP_INT_MAX, 4 );
            add_filter( 'rest_request_after_callbacks', array( self::class, 'after_callbacks' ), PHP_INT_MAX, 3 );
        }
        self::$calls[] = array();
        self::$sites[] = get_current_blog_id();
    }

    public static function close(): void {
        array_pop( self::$calls );
        array_pop( self::$sites );
        if ( array() !== self::$calls ) {
            return;
        }
        remove_filter( 'rest_dispatch_request', array( self::class, 'before_dispatch' ), PHP_INT_MAX );
        remove_filter( 'rest_request_after_callbacks', array( self::class, 'after_callbacks' ), PHP_INT_MAX );
        foreach ( array_keys( self::$watched ) as $type ) {
            remove_filter( 'rest_pre_insert_' . $type, array( self::class, 'before_save' ), PHP_INT_MAX );
            remove_action( 'rest_insert_' . $type, array( self::class, 'saved' ), PHP_INT_MIN );
        }
        self::$watched = array();
    }

    public static function before_dispatch( $result, $request, $route = '', $handler = null ) {
        $callback = is_array( $handler ) ? ( $handler['callback'] ?? null ) : null;
        if ( null !== $result || ! $request instanceof \WP_REST_Request || ! is_array( $callback ) || ! is_object( $callback[0] ?? null ) || 'create_item' !== ( $callback[1] ?? '' ) ) {
            return $result;
        }
        $object = Pods_Meta_Guard::served_object( $callback[0] );
        if ( null === $object ) {
            return $result;
        }
        list( $kind, $type ) = $object;
        if ( ! isset( self::$watched[ $type ] ) ) {
            self::$watched[ $type ] = true;
            add_filter( 'rest_pre_insert_' . $type, array( self::class, 'before_save' ), PHP_INT_MAX, 2 );
            add_action( 'rest_insert_' . $type, array( self::class, 'saved' ), PHP_INT_MIN, 2 );
        }
        self::$calls[ count( self::$calls ) - 1 ][ spl_object_id( $request ) ] = array(
            'request'    => $request,
            'controller' => $callback[0],
            'kind'       => $kind,
            'type'       => $type,
            'id'         => 0,
        );
        return $result;
    }

    public static function before_save( $prepared, $request ) {
        $create = is_object( $request ) ? ( self::$calls[ count( self::$calls ) - 1 ][ spl_object_id( $request ) ] ?? null ) : null;
        if ( null === $create || is_wp_error( $prepared ) ) {
            return $prepared;
        }
        return self::meta_refusal( $create['controller'], $create['request'] ) ?? $prepared;
    }

    private static function meta_refusal( $controller, \WP_REST_Request $request ): ?\WP_Error {
        $meta = $request->get_param( 'meta' );
        if ( ! is_array( $meta ) || array() === $meta || ! in_array( ( new \ReflectionMethod( $controller, 'create_item' ) )->getDeclaringClass()->getName(), self::CORE_CREATES, true ) || empty( $controller->get_item_schema()['properties']['meta'] ) ) {
            return null;
        }
        $handler = ( function () {
            return $this->meta;
        } )->call( $controller );
        if ( ! is_object( $handler ) || ! in_array( get_class( $handler ), self::CORE_META_FIELDS, true ) ) {
            return null;
        }
        $fields  = ( function () {
            return $this->get_registered_fields();
        } )->call( $handler );
        $reasons = array();
        foreach ( $fields as $args ) {
            $error = array_key_exists( $args['name'], $meta ) ? self::value_error( $args, $meta[ $args['name'] ] ) : null;
            if ( null !== $error ) {
                $reasons = array_merge( $reasons, $error->get_error_messages() );
            }
        }
        if ( array() === $reasons ) {
            return null;
        }
        $message = 'The new item was not saved: ' . implode( ' ', array_unique( $reasons ) );
        return new \WP_Error( 'rest_invalid_param', $message, array( 'status' => 400, 'params' => array( 'meta' => $message ) ) );
    }

    public static function value_error( array $args, $value ): ?\WP_Error {
        if ( null === $value || ( array() === $value && ! $args['single'] ) ) {
            return null;
        }
        if ( ! $args['single'] && is_array( $value ) && in_array( null, $value, true ) ) {
            return new \WP_Error( 'rest_invalid_stored_value', sprintf( 'The %s property has an invalid stored value, and cannot be updated to null.', $args['name'] ), array( 'status' => 500 ) );
        }
        $valid = rest_validate_value_from_schema( $value, $args['schema'], 'meta.' . $args['name'] );
        if ( ! is_wp_error( $valid ) ) {
            return null;
        }
        $valid->add_data( array( 'status' => 400 ) );
        return $valid;
    }

    public static function saved( $item, $request ): void {
        $call = count( self::$calls ) - 1;
        $key  = is_object( $request ) ? spl_object_id( $request ) : 0;
        if ( isset( self::$calls[ $call ][ $key ] ) && get_current_blog_id() === self::$sites[ $call ] ) {
            self::$calls[ $call ][ $key ]['id'] = (int) ( $item->ID ?? $item->term_id ?? $item->comment_ID ?? 0 );
        }
    }

    public static function after_callbacks( $response, $handler, $request ) {
        if ( ! is_wp_error( $response ) && ! ( $response instanceof \WP_REST_Response && $response->is_error() ) ) {
            unset( self::$calls[ count( self::$calls ) - 1 ][ spl_object_id( $request ) ] );
        }
        return $response;
    }

    public static function name_saved( array $outcome ): array {
        $names = array();
        $tools = array();
        foreach ( self::$calls ? end( self::$calls ) : array() as $item ) {
            $state = 0 === $item['id'] ? null : self::state( $item['kind'], $item['id'] );
            if ( null === $state ) {
                continue;
            }
            $known               = self::TYPES[ $item['kind'] ][ $item['type'] ] ?? null;
            list( $noun, $tool ) = $known ?? array( 'term' === $item['kind'] ? 'Term' : 'Item', null );
            $names[]             = sprintf( '%s %d', $noun, $item['id'] ) . ( null === $known ? ' of type ' . $item['type'] : '' ) . $state;
            if ( null !== $tool && Post_Type_Tool_Hint::may_reach( $tool ) ) {
                $tools[] = $tool;
            }
        }
        if ( array() === $names ) {
            return $outcome;
        }
        $outcome['content'][0]['text'] = sprintf( 'Error: %1$s %2$s saved, but the call then failed: %3$s', implode( ' and ', $names ), count( $names ) > 1 ? 'were' : 'was', preg_replace( '/^Error: /', '', $outcome['content'][0]['text'] ) );
        $outcome['content'][]          = array(
            'type' => 'text',
            'text' => 'Do not send the same call again: it could save another copy. What was saved may lack part of what was sent, so read it first, then finish it' . ( $tools ? ' with ' . implode( ' or ', array_unique( $tools ) ) : '' ) . ' or delete it.',
        );
        return $outcome;
    }

    private static function state( string $kind, int $id ): ?string {
        if ( 'post' === $kind ) {
            $post = get_post( $id );
            return is_object( $post ) ? sprintf( ' (status "%s")', $post->post_status ) : null;
        }
        if ( 'term' === $kind ) {
            return get_term( $id ) instanceof \WP_Term ? '' : null;
        }
        $item = 'user' === $kind ? get_userdata( $id ) : get_comment( $id );
        return $item ? '' : null;
    }
}
