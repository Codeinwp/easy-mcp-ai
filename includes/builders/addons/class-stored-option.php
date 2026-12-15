<?php

namespace Easy_MCP_AI\Builders\Addons;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Stored_Option {

    public static function forget( array $names ): void {
        wp_cache_delete( 'alloptions', 'options' );
        wp_cache_delete( 'notoptions', 'options' );
        foreach ( $names as $name ) {
            wp_cache_delete( $name, 'options' );
        }
    }

    public static function require_absent( string $name, string $refusal ): void {
        global $wpdb;
        $read = new \Easy_MCP_AI\Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- whether the row exists, never cached: a cached answer could let the save replace it.
        $rows = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name = %s", array( $name ) ) );
        if ( $read->failed() || '0' !== (string) $rows ) {
            throw Detailed_Runtime_Error::fitted( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }
}
