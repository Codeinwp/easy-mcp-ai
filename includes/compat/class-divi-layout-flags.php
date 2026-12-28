<?php

namespace Easy_MCP_AI\Compat;

use Easy_MCP_AI\Builders\Builder_Presence;
use Easy_MCP_AI\Builders\Divi4_Adapter;
use Easy_MCP_AI\Builders\Divi5_Adapter;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Divi_Layout_Flags {

    private static $depth = 0;

    public static function arm(): void {
        if ( 0 === self::$depth++ ) {
            add_action( 'wp_after_insert_post', array( self::class, 'mark' ), 10, 4 );
        }
    }

    public static function release(): void {
        if ( self::$depth > 0 && 0 === --self::$depth ) {
            remove_action( 'wp_after_insert_post', array( self::class, 'mark' ), 10 );
        }
    }

    public static function mark( $post_id, $post, $update = false, $before = null ): void {
        if ( ! is_object( $post ) || 'revision' === ( $post->post_type ?? '' ) ) {
            return;
        }
        foreach ( self::flags( (string) ( $post->post_content ?? '' ), is_object( $before ) ? (string) ( $before->post_content ?? '' ) : null ) as $key ) {
            if ( 'on' !== get_post_meta( (int) $post_id, $key, true ) ) {
                update_post_meta( (int) $post_id, $key, 'on' );
            }
        }
    }

    private static function flags( string $content, ?string $before ): array {
        if ( Divi4_Adapter::is_layout( $content ) ) {
            return $content !== $before ? array( Divi4_Adapter::USE_BUILDER_KEY ) : array();
        }
        return Builder_Presence::of( 'divi5' ) && Divi5_Adapter::holds_blocks( $content ) ? array( Divi5_Adapter::DIVI5_KEY, Divi4_Adapter::USE_BUILDER_KEY ) : array();
    }
}
