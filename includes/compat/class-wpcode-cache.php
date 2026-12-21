<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Wpcode_Cache {

    const POST_TYPE = 'wpcode';

    const CACHE_OPTION = 'wpcode_snippets';

    const META_HOOKS = array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' );

    const TERM_HOOKS = array( 'set_object_terms', 'deleted_term_relationships' );

    private static $frames = array();

    private static $rebuilding_depth = 0;

    private static $changed_while_rebuilding = false;

    public static function arm(): void {
        if ( array() === self::$frames ) {
            \add_action( 'wp_insert_post', array( self::class, 'note_post' ), PHP_INT_MIN, 2 );
            \add_action( 'deleted_post', array( self::class, 'note_post' ), PHP_INT_MIN, 2 );
            foreach ( self::META_HOOKS as $hook ) {
                \add_action( $hook, array( self::class, 'note_meta' ), PHP_INT_MIN, 2 );
            }
            foreach ( self::TERM_HOOKS as $hook ) {
                \add_action( $hook, array( self::class, 'note_terms' ), PHP_INT_MIN, 1 );
            }
        }
        self::$frames[] = false;
    }

    public static function is_armed(): bool {
        return array() !== self::$frames;
    }

    public static function release(): void {
        if ( array() === self::$frames ) {
            return;
        }
        $deferred = false;
        try {
            if ( self::$frames[ count( self::$frames ) - 1 ] ) {
                $deferred = self::rebuild();
            }
        } finally {
            array_pop( self::$frames );
        }
        if ( $deferred ) {
            self::note();
        }
        if ( array() === self::$frames ) {
            self::$rebuilding_depth         = 0;
            self::$changed_while_rebuilding = false;
            \remove_action( 'wp_insert_post', array( self::class, 'note_post' ), PHP_INT_MIN );
            \remove_action( 'deleted_post', array( self::class, 'note_post' ), PHP_INT_MIN );
            foreach ( self::META_HOOKS as $hook ) {
                \remove_action( $hook, array( self::class, 'note_meta' ), PHP_INT_MIN );
            }
            foreach ( self::TERM_HOOKS as $hook ) {
                \remove_action( $hook, array( self::class, 'note_terms' ), PHP_INT_MIN );
            }
        }
    }

    public static function note_post( $post_id, $post ): void {
        if ( is_object( $post ) && isset( $post->post_type ) && self::POST_TYPE === $post->post_type ) {
            self::note();
        }
    }

    public static function note_meta( $meta_ids, $object_id ): void {
        self::note_id( $object_id );
    }

    public static function note_terms( $object_id ): void {
        self::note_id( $object_id );
    }

    private static function note_id( $id ): void {
        if ( is_numeric( $id ) && self::POST_TYPE === \get_post_type( (int) $id ) ) {
            self::note();
        }
    }

    private static function note(): void {
        if ( 0 !== self::$rebuilding_depth && count( self::$frames ) === self::$rebuilding_depth ) {
            self::$changed_while_rebuilding = true;
            return;
        }
        if ( array() !== self::$frames ) {
            self::$frames[ count( self::$frames ) - 1 ] = true;
        }
    }

    private static function rebuild(): bool {
        $built = null;
        $capture = static function ( $value ) use ( &$built ) {
            if ( null === $built ) {
                $built = $value;
            }
            return $value;
        };
        \add_filter( 'pre_update_option_' . self::CACHE_OPTION, $capture, PHP_INT_MIN );
        $outer_depth                    = self::$rebuilding_depth;
        $outer_changed                  = self::$changed_while_rebuilding;
        self::$rebuilding_depth         = count( self::$frames );
        self::$changed_while_rebuilding = false;
        try {
            \wpcode_get_snippet( array() )->rebuild_cache();
            if ( null !== $built && \maybe_serialize( $built ) !== self::stored() ) {
                self::log( 'the database does not hold what WPCode built' );
            }
        } catch ( \Throwable $e ) {
            self::log( defined( 'WP_DEBUG' ) && WP_DEBUG ? $e->getMessage() : get_class( $e ) );
        } finally {
            $deferred                       = self::$changed_while_rebuilding;
            self::$changed_while_rebuilding = $outer_changed;
            self::$rebuilding_depth         = $outer_depth;
            \remove_filter( 'pre_update_option_' . self::CACHE_OPTION, $capture, PHP_INT_MIN );
        }
        return $deferred;
    }

    private static function stored(): ?string {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the point is to read past the option caches.
        $row = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", self::CACHE_OPTION ) );
        return is_string( $row ) ? $row : null;
    }

    private static function log( string $reason ): void {
        error_log( sprintf( 'Easy MCP AI: WPCode snippet cache not rebuilt after a tool call: %s', $reason ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional: a cache left as it was must be visible
    }
}
