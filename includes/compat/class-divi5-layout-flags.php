<?php

namespace Easy_MCP_AI\Compat;

use Easy_MCP_AI\Builders\Divi4_Adapter;
use Easy_MCP_AI\Builders\Divi5_Adapter;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Divi5_Layout_Flags {

    private static $depth = 0;

    public static function arm(): void {
        if ( 0 === self::$depth++ ) {
            add_action( 'wp_after_insert_post', array( self::class, 'mark' ), 10, 2 );
        }
    }

    public static function release(): void {
        if ( self::$depth > 0 && 0 === --self::$depth ) {
            remove_action( 'wp_after_insert_post', array( self::class, 'mark' ), 10 );
        }
    }

    public static function mark( $post_id, $post ): void {
        if ( ! is_object( $post ) || 'revision' === ( $post->post_type ?? '' ) || false === strpos( (string) ( $post->post_content ?? '' ), '<!-- wp:divi/' ) ) {
            return;
        }
        foreach ( array( Divi5_Adapter::DIVI5_KEY, Divi4_Adapter::USE_BUILDER_KEY ) as $key ) {
            if ( 'on' !== get_post_meta( (int) $post_id, $key, true ) ) {
                update_post_meta( (int) $post_id, $key, 'on' );
            }
        }
    }
}
