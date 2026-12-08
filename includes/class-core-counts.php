<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Core_Counts {

    public static function posts( string $type, string $perm = '' ): object {
        global $wpdb;
        $watch  = new Failed_Statements( $wpdb );
        $counts = wp_count_posts( $type, $perm );
        if ( $watch->read( $wpdb->posts ) ) {
            wp_cache_delete( _count_posts_cache_key( $type, $perm ), 'counts' );
            throw new Count_Unread( 'posts' );
        }
        return $counts;
    }

    public static function attachments( string $mime_type = '' ): object {
        global $wpdb;
        $watch  = new Failed_Statements( $wpdb );
        $counts = wp_count_attachments( $mime_type );
        if ( $watch->read( $wpdb->posts ) ) {
            wp_cache_delete( 'attachments' . ( '' === $mime_type ? '' : ':' . str_replace( '/', '_', $mime_type ) ), 'counts' );
            throw new Count_Unread( 'media files' );
        }
        return $counts;
    }

    public static function comments( int $post_id = 0 ): object {
        global $wpdb;
        $watch  = new Failed_Statements( $wpdb );
        $counts = wp_count_comments( $post_id );
        if ( $watch->read( $wpdb->comments ) ) {
            wp_cache_delete( "comments-{$post_id}", 'counts' );
            self::forget_queries( 'comment' );
            throw new Count_Unread( 'comments' );
        }
        return (object) $counts;
    }

    public static function terms( string $taxonomy ) {
        $count = wp_count_terms(
            array(
                'taxonomy'   => $taxonomy,
                'hide_empty' => false,
            )
        );
        if ( null === $count ) {
            self::forget_queries( 'terms' );
            throw new Count_Unread( 'terms' );
        }
        return is_wp_error( $count ) ? $count : (int) $count;
    }

    public static function users(): array {
        global $wpdb;
        $watch  = new Failed_Statements( $wpdb );
        $counts = count_users();
        if ( $watch->read( $wpdb->usermeta ) ) {
            throw new Count_Unread( 'users' );
        }
        return $counts;
    }

    private static function forget_queries( string $group ): void {
        if ( function_exists( 'wp_cache_set_last_changed' ) ) {
            wp_cache_set_last_changed( $group );
            return;
        }
        wp_cache_set( 'last_changed', microtime(), $group );
    }
}
