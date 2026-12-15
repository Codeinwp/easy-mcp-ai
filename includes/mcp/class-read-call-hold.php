<?php

namespace Easy_MCP_AI\MCP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Read_Call_Hold {

    const HELD_TYPES = array( 'wp_global_styles', 'wp_navigation' );

    private static $frames = array();

    public static function run( bool $read_only, callable $call ) {
        if ( ! self::$frames ) {
            add_filter( 'wp_insert_post_empty_content', array( self::class, 'refuse_insert' ), PHP_INT_MAX, 2 );
        }
        self::$frames[] = $read_only;
        try {
            return $call();
        } finally {
            array_pop( self::$frames );
            if ( ! self::$frames ) {
                remove_filter( 'wp_insert_post_empty_content', array( self::class, 'refuse_insert' ), PHP_INT_MAX );
            }
        }
    }

    public static function refuse_insert( $maybe_empty, $postarr ) {
        if ( ! self::$frames || ! end( self::$frames ) || ! is_array( $postarr ) || ! empty( $postarr['ID'] ) ) {
            return $maybe_empty;
        }
        $type = isset( $postarr['post_type'] ) ? $postarr['post_type'] : '';
        return in_array( $type, self::HELD_TYPES, true ) ? true : $maybe_empty;
    }
}
