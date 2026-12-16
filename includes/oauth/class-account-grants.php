<?php

namespace Easy_MCP_AI\OAuth;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Account_Grants {

    const AUDIT_EVENT = '_oauth_account_revoked';

    const PASSWORD_CHANGE_CONSTANT = 'EASY_MCP_AI_REVOKE_OAUTH_ON_PASSWORD_CHANGE';

    public static function revokes_on_password_change(): bool {
        return defined( self::PASSWORD_CHANGE_CONSTANT )
            && in_array( constant( self::PASSWORD_CHANGE_CONSTANT ), array( true, 1, '1', 'true' ), true );
    }

    public static function password_set( $password, $user_id, $old_user_data = null ): void {
        if ( ! self::revokes_on_password_change() ) {
            return;
        }
        if ( is_object( $old_user_data ) && isset( $old_user_data->user_pass ) && is_string( $password )
            && \wp_check_password( $password, (string) $old_user_data->user_pass ) ) {
            return;
        }
        self::revoke_everywhere( (int) $user_id, 'password_changed' );
    }

    public static function profile_updated( $user_id, $old_user_data = null ): void {
        if ( ! self::revokes_on_password_change() || ! is_object( $old_user_data ) || ! isset( $old_user_data->user_pass ) ) {
            return;
        }
        $user = \get_userdata( (int) $user_id );
        if ( ! is_object( $user ) || (string) $user->user_pass === (string) $old_user_data->user_pass ) {
            return;
        }
        self::revoke_everywhere( (int) $user_id, 'password_changed' );
    }

    public static function user_deleted( $user_id ): void {
        self::revoke_here( (int) $user_id, 'user_deleted' );
    }

    public static function user_left_site( $user_id ): void {
        self::revoke_here( (int) $user_id, 'removed_from_site' );
    }

    private static function revoke_everywhere( int $user_id, string $reason ): void {
        if ( $user_id < 1 ) {
            return;
        }
        if ( ! \is_multisite() ) {
            self::revoke_here( $user_id, $reason );
            return;
        }
        $blog_ids = array_keys( (array) \get_blogs_of_user( $user_id, true ) );
        if ( \is_super_admin( $user_id ) ) {
            $blog_ids = array_merge(
                $blog_ids,
                (array) \get_sites(
                    array(
                        'fields' => 'ids',
                        'number' => 0,
                    )
                )
            );
        }
        foreach ( array_unique( array_map( 'intval', $blog_ids ) ) as $blog_id ) {
            if ( ! self::holds_grant_on( $blog_id, $user_id ) ) {
                continue;
            }
            \switch_to_blog( $blog_id );
            try {
                self::revoke_here( $user_id, $reason );
            } finally {
                \restore_current_blog();
            }
        }
    }

    private static function holds_grant_on( int $blog_id, int $user_id ): bool {
        global $wpdb;
        $prefix     = $wpdb->get_blog_prefix( $blog_id ) . 'easy_mcp_ai_oauth_';
        $suppressed = $wpdb->suppress_errors( true );
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned tables of another site, read without switching to it.
        $counts = array();
        foreach ( array( 'consents WHERE wp_user_id = %d', 'access_tokens WHERE wp_user_id = %d AND is_active = 1' ) as $from ) {
            $read  = new \Easy_MCP_AI\Database_Read( $wpdb );
            $count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$prefix}{$from}", $user_id ) );
            if ( ! $read->failed() ) {
                $counts[] = (int) $count;
            } else {
                $counts[] = preg_match( "/doesn't exist/i", (string) $wpdb->last_error ) ? 0 : null;
            }
        }
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $wpdb->suppress_errors( $suppressed );
        return in_array( null, $counts, true ) || array_sum( $counts ) > 0;
    }

    public static function revoke_here( int $user_id, string $reason ): bool {
        if ( $user_id < 1 || '0' === (string) \get_option( OAuth_Schema::VERSION_OPTION, '0' ) ) {
            return true;
        }
        global $wpdb;
        $consents = $wpdb->prefix . 'easy_mcp_ai_oauth_consents';
        $tokens   = $wpdb->prefix . 'easy_mcp_ai_oauth_access_tokens';

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned tables prefixed by $wpdb->prefix; revocation writes must hit the database.
        $emptied     = $wpdb->query( $wpdb->prepare( "UPDATE {$consents} SET scope = '' WHERE wp_user_id = %d", $user_id ) );
        $deactivated = $wpdb->query( $wpdb->prepare( "UPDATE {$tokens} SET is_active = 0 WHERE wp_user_id = %d AND is_active = 1", $user_id ) );
        $deleted = false === $deactivated && ! Role_Limit::column_ready()
            ? false
            : $wpdb->query( $wpdb->prepare( "DELETE FROM {$consents} WHERE wp_user_id = %d", $user_id ) );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        $ok = false !== $emptied && false !== $deactivated && false !== $deleted;
        if ( $ok && 0 === (int) $deactivated && 0 === (int) $deleted ) {
            return true;
        }
        OAuth_Audit_Log::write(
            self::AUDIT_EVENT,
            array(
                'reason'   => $reason,
                'tokens'   => false === $deactivated ? null : (int) $deactivated,
                'consents' => false === $deleted ? null : (int) $deleted,
            ),
            $ok ? 'success' : 'error',
            '',
            $user_id
        );
        return $ok;
    }
}
