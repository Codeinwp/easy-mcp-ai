<?php

namespace Easy_MCP_AI\Tools\Media;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Attachment_Delete_Guard {

    private static $attachment = null;

    private static $kept = array();

    public static function begin( $post_id, $post = null ): void {
        if ( ! is_object( $post ) || 'attachment' !== ( $post->post_type ?? '' ) ) {
            return;
        }
        if ( null === self::$attachment ) {
            \add_filter( 'wp_delete_file', array( self::class, 'keep_outside' ), PHP_INT_MAX );
            \add_action( 'clean_post_cache', array( self::class, 'end' ), PHP_INT_MIN, 0 );
        }
        self::$attachment = (int) $post_id;
    }

    public static function keep_outside( $file ) {
        if ( null === self::$attachment || ! is_string( $file ) || '' === $file || Own_Uploads::holds( $file ) ) {
            return $file;
        }
        if ( file_exists( $file ) ) {
            self::$kept[ self::$attachment ][] = \wp_basename( $file );
        }
        return '';
    }

    public static function end(): void {
        if ( null === self::$attachment ) {
            return;
        }
        \remove_filter( 'wp_delete_file', array( self::class, 'keep_outside' ), PHP_INT_MAX );
        \remove_action( 'clean_post_cache', array( self::class, 'end' ), PHP_INT_MIN );
        self::$attachment = null;
    }

    public static function kept( int $attachment_id ): array {
        return self::$kept[ $attachment_id ] ?? array();
    }

    public static function reset(): void {
        self::end();
        self::$kept = array();
    }
}
