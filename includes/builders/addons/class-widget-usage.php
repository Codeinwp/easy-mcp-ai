<?php

namespace Easy_MCP_AI\Builders\Addons;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Widget_Usage {

    const LIVE_STATUSES = array( 'publish', 'future', 'private' );

    const LIMIT = 10;

    public static function live_posts( string $widget ): array {
        global $wpdb;
        $statuses = implode( ', ', array_fill( 0, count( self::LIVE_STATUSES ), '%s' ) );
        $like     = '%' . $wpdb->esc_like( '"widgetType":"' . $widget . '"' ) . '%';
        $read     = new \Easy_MCP_AI\Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one read of the layouts, never cached: a cached answer could let a used widget be switched off.
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, p.post_title, p.post_type, p.post_status FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE m.meta_key = '_elementor_data' AND m.meta_value LIKE %s AND p.post_status IN ({$statuses}) GROUP BY p.ID ORDER BY p.ID ASC LIMIT %d", array_merge( array( $like ), self::LIVE_STATUSES, array( self::LIMIT ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $statuses holds only placeholders.
        if ( $read->failed() || ! is_array( $rows ) ) {
            throw \Easy_MCP_AI\MCP\Detailed_Runtime_Error::fitted( sprintf( 'The database did not answer which pages use the %s widget, so nothing was changed. Call again.', $widget ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $posts = array();
        foreach ( $rows as $row ) {
            $posts[] = array(
                'id'     => (int) $row['ID'],
                'title'  => (string) $row['post_title'],
                'type'   => (string) $row['post_type'],
                'status' => (string) $row['post_status'],
            );
        }
        return $posts;
    }
}
