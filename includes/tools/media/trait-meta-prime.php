<?php
namespace Easy_MCP_AI\Tools\Media;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Meta_Prime {

    protected function prime_meta( array $ids, string $refusal ): void {
        global $wpdb;
        if ( array() === $ids ) {
            return;
        }
        $count = (int) ( $wpdb->num_queries ?? 0 );
        $query = $wpdb->last_query ?? null;
        \update_meta_cache( 'post', $ids );
        $ran = (int) ( $wpdb->num_queries ?? 0 ) !== $count || ( $wpdb->last_query ?? null ) !== $query;
        if ( $ran && isset( $wpdb->last_error ) && '' !== $wpdb->last_error ) {
            foreach ( $ids as $id ) {
                \wp_cache_delete( $id, 'post_meta' );
            }
            throw new \RuntimeException( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- the caller's fixed text.
        }
    }
}
