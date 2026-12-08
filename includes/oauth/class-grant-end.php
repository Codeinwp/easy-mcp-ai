<?php
namespace Easy_MCP_AI\OAuth;

use Easy_MCP_AI\Admin\Admin_Page;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Grant_End {

    const SCHEMA_VERSION = '1.0.13';

    const NEVER = 'never';

    const CUSTOM = 'custom';

    const KEEP = 'keep';

    private static function end_of_day( string $date ): string {
        return $date . ' 23:59:59';
    }

    public static function from_submission( $choice, $date, ?string $current, ?int $now = null ) {
        $now = null === $now ? time() : $now;
        if ( null === $choice || '' === $choice || self::NEVER === $choice ) {
            return null;
        }
        if ( self::KEEP === $choice ) {
            if ( null === $current || self::has_ended( $current, $now ) ) {
                return new \WP_Error( 'grant_end_changed', __( 'This connection no longer has the end date shown. Choose when access ends, then approve again.', 'easy-mcp-ai' ) );
            }
            return $current;
        }
        if ( ! is_string( $choice ) || ( self::CUSTOM !== $choice && ! isset( Admin_Page::token_expiry_presets()[ $choice ] ) ) ) {
            return new \WP_Error( 'grant_end_refused', __( 'Choose when access ends, then approve again.', 'easy-mcp-ai' ) );
        }
        $day = Admin_Page::resolve_submitted_expiry( $choice, is_string( $date ) ? $date : '', null, $now );
        if ( \is_wp_error( $day ) ) {
            return $day;
        }
        if ( ! self::column_ready() ) {
            return new \WP_Error( 'grant_end_unavailable', __( 'An end date cannot be saved on this site yet. Approve with no end date and try again later.', 'easy-mcp-ai' ) );
        }
        return self::end_of_day( (string) $day );
    }

    public static function has_ended( $stored, int $now ): bool {
        if ( null === $stored || '' === $stored ) {
            return false;
        }
        $end = self::timestamp( $stored );
        return null === $end || $end < $now;
    }

    public static function cap( int $ttl, ?string $ends_at, int $now ): int {
        if ( null === $ends_at || '' === $ends_at ) {
            return $ttl;
        }
        $end = self::timestamp( $ends_at );
        return null === $end ? 1 : max( 1, min( $ttl, $end - $now ) );
    }

    public static function for_grant( int $user_id, string $client_id ) {
        if ( ! self::column_ready() ) {
            return null;
        }
        global $wpdb;
        $table = $wpdb->prefix . 'easy_mcp_ai_oauth_consents';
        $read  = new \Easy_MCP_AI\Database_Read( $wpdb );
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin table; name is prefixed by $wpdb->prefix (trusted); the end must be read fresh.
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT ends_at FROM {$table} WHERE wp_user_id = %d AND client_id = %s LIMIT 1", $user_id, $client_id ) );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        if ( $read->failed() ) {
            return false;
        }
        if ( ! is_object( $row ) ) {
            return null;
        }
        return isset( $row->ends_at ) && '' !== (string) $row->ends_at ? (string) $row->ends_at : null;
    }

    public static function column_ready(): bool {
        return version_compare( (string) \get_option( OAuth_Schema::VERSION_OPTION, '0' ), self::SCHEMA_VERSION, '>=' );
    }

    private static function timestamp( $stored ): ?int {
        if ( ! is_string( $stored ) || ! preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $stored ) ) {
            return null;
        }
        $end = strtotime( $stored . ' UTC' );
        return false === $end ? null : $end;
    }
}
