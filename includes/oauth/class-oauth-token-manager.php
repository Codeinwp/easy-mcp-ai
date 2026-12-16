<?php
namespace Easy_MCP_AI\OAuth;

use Easy_MCP_AI\Auth\Token_Keys;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class OAuth_Token_Manager {

    const ROTATION_SETTLE_MS = 1000;

    const ROTATION_POLL_MS = 100;

    const REFRESH_GRANT_ENDED = 'grant_ended';

    const REFRESH_INELIGIBLE = 'account_ineligible';

    const RECOVERY_MIN_AGE = 5;

    const RECOVERY_WINDOW = 60;

    const TOKEN_PREFIX          = 'wpmcp_oat_';
    const DEFAULT_ACCESS_TTL   = 3600;
    const DEFAULT_REFRESH_TTL  = 2592000;

    public function mint_access_token( string $client_id, int $wp_user_id, string $resource, string $scope, int $parent_id = 0 ): ?array {
        $grant_end = Grant_End::for_grant( $wp_user_id, $client_id );
        if ( false === $grant_end ) {
            return null;
        }
        return $this->mint_pair( $client_id, $wp_user_id, $resource, $scope, $parent_id, $grant_end );
    }

    private function mint_pair( string $client_id, int $wp_user_id, string $resource, string $scope, int $parent_id, ?string $grant_end ): ?array {
        global $wpdb;

        $table = $wpdb->prefix . 'easy_mcp_ai_oauth_access_tokens';

        $minted_at   = time();
        $access_ttl  = Grant_End::cap( self::access_ttl( $client_id, $wp_user_id ), $grant_end, $minted_at );
        $refresh_ttl = Grant_End::cap( (int) \Easy_MCP_AI\Config::get( 'easy_mcp_ai_oauth_refresh_token_ttl', self::DEFAULT_REFRESH_TTL ), $grant_end, $minted_at );

        $key_id        = Token_Keys::current_id();
        $raw_access    = Token_Keys::mint_prefix( self::TOKEN_PREFIX ) . bin2hex( random_bytes( 32 ) );
        $raw_refresh   = Token_Keys::mint_prefix( '' ) . bin2hex( random_bytes( 32 ) );
        $access_hash   = Token_Keys::hash( $raw_access, $key_id );
        $refresh_hash  = Token_Keys::hash( $raw_refresh, $key_id );

        $now               = current_time( 'mysql', true );
        $expires_at        = gmdate( 'Y-m-d H:i:s', $minted_at + $access_ttl );
        $refresh_expires   = gmdate( 'Y-m-d H:i:s', $minted_at + $refresh_ttl );

        $data = array(
            'token_hash'         => $access_hash,
            'refresh_hash'       => $refresh_hash,
            'client_id'          => sanitize_text_field( $client_id ),
            'wp_user_id'         => absint( $wp_user_id ),
            'resource'           => esc_url_raw( $resource ),
            'scope'              => sanitize_text_field( $scope ),
            'expires_at'         => $expires_at,
            'refresh_expires_at' => $refresh_expires,
            'is_active'          => 1,
            'created_at'         => $now,
        );
        $format = array( '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s' );

        if ( $parent_id > 0 ) {
            $data['refresh_parent_id'] = $parent_id;
            $format[] = '%d';
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Plugin-owned table; writes don't need caching.
        $inserted = $wpdb->insert( $table, $data, $format );
        if ( false === $inserted ) {
            return null;
        }
        $token_id = (int) $wpdb->insert_id;

        return array(
            'access_token'  => $raw_access,
            'refresh_token' => $raw_refresh,
            'expires_in'    => $access_ttl,
            'scope'         => $scope,
            'token_id'      => $token_id,
        );
    }

    private static function access_ttl( string $client_id, int $wp_user_id ): int {
        $configured = (int) \Easy_MCP_AI\Config::get( 'easy_mcp_ai_oauth_access_token_ttl', self::DEFAULT_ACCESS_TTL );

        $filtered = \apply_filters( 'easy_mcp_ai_oauth_access_token_ttl', $configured, $wp_user_id, $client_id );

        $valid = false;
        $ttl   = \Easy_MCP_AI\Config::validate( 'oauth_access_token_ttl', $filtered, $valid );
        return $valid ? (int) $ttl : $configured;
    }

    public function validate_access_token( string $raw_token ) {
        global $wpdb;

        $table = $wpdb->prefix . 'easy_mcp_ai_oauth_access_tokens';

        if ( 0 !== strpos( $raw_token, self::TOKEN_PREFIX ) ) {
            return false;
        }

        $key_id     = Token_Keys::parse_id( $raw_token, self::TOKEN_PREFIX );
        $token_hash = Token_Keys::hash( $raw_token, $key_id );
        if ( null === $token_hash ) {
            return false;
        }

        $read = new \Easy_MCP_AI\Database_Read( $wpdb );
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned table prefixed by $wpdb->prefix; token lookup must be fresh.
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id, wp_user_id, client_id, scope, resource, is_active, expires_at, refresh_parent_id, last_used_at FROM {$table} WHERE token_hash = %s LIMIT 1",
                $token_hash
            ),
            ARRAY_A
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        if ( $read->failed() ) {
            return null;
        }
        if ( ! $row ) {
            return false;
        }

        if ( ! (int) $row['is_active'] ) {
            return false;
        }

        if ( ! self::access_is_live( $row, time() ) ) {
            return false;
        }

        $throttle_key = 'easy_mcp_ai_oat_lu_' . (int) $row['id'];
        if ( ! \get_transient( $throttle_key ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned table write; throttled via transient.
            $recorded = $wpdb->update(
                $table,
                array( 'last_used_at' => current_time( 'mysql', true ) ),
                array( 'id' => (int) $row['id'] ),
                array( '%s' ),
                array( '%d' )
            );
            if ( false === $recorded && empty( $row['last_used_at'] ) ) {
                return null;
            }
            \set_transient( $throttle_key, 1, 60 );
        }

        return $row;
    }

    public static function access_is_live( array $row, int $now ): bool {
        return ! ( strtotime( $row['expires_at'] . ' UTC' ) < $now );
    }

    public static function refresh_is_live( array $row, int $now ): bool {
        if ( empty( $row['refresh_hash'] ) ) {
            return false;
        }
        return empty( $row['refresh_expires_at'] ) || ! ( strtotime( $row['refresh_expires_at'] . ' UTC' ) < $now );
    }

    public function refresh_token_is_live( string $raw_refresh_token, string $client_id ): bool {
        global $wpdb;

        $refresh_hash = Token_Keys::hash( $raw_refresh_token, Token_Keys::parse_id( $raw_refresh_token, '' ) );
        if ( null === $refresh_hash ) {
            return false;
        }
        $table = $wpdb->prefix . 'easy_mcp_ai_oauth_access_tokens';
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned table prefixed by $wpdb->prefix; the answer must be fresh, as refresh() reads it.
        $row = $wpdb->get_row(
            $wpdb->prepare( "SELECT is_active, client_id, refresh_hash, refresh_expires_at FROM {$table} WHERE refresh_hash = %s LIMIT 1", $refresh_hash ),
            ARRAY_A
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        if ( ! is_array( $row ) || ! (int) $row['is_active'] || $client_id !== $row['client_id'] ) {
            return false;
        }
        return self::refresh_is_live( $row, time() );
    }

    public function refresh( string $raw_refresh_token, string $client_id, string $resource ) {
        global $wpdb;

        $table        = $wpdb->prefix . 'easy_mcp_ai_oauth_access_tokens';
        $key_id       = Token_Keys::parse_id( $raw_refresh_token, '' );
        $refresh_hash = Token_Keys::hash( $raw_refresh_token, $key_id );
        if ( null === $refresh_hash ) {
            return false;
        }

        $read = new \Easy_MCP_AI\Database_Read( $wpdb );
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned table prefixed by $wpdb->prefix; refresh lookup must be fresh.
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id, is_active, client_id, wp_user_id, resource, scope, refresh_hash, refresh_expires_at, refresh_parent_id, token_hash FROM {$table} WHERE refresh_hash = %s LIMIT 1",
                $refresh_hash
            ),
            ARRAY_A
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        if ( $read->failed() ) {
            return null;
        }
        if ( ! $row ) {
            return false;
        }

        $row['scope'] = implode( ' ', \Easy_MCP_AI\OAuth\Scope_Map::apply_legacy_scope_upgrades(
            array_filter( explode( ' ', $row['scope'] ) )
        ) );

        if ( ! (int) $row['is_active'] ) {
            if ( $row['client_id'] !== $client_id ) {
                return false;
            }
            $chain_id = ! empty( $row['refresh_parent_id'] ) ? (int) $row['refresh_parent_id'] : (int) $row['id'];
            $recovery = $this->recover_lost_rotation( $row, $chain_id, $client_id );
            if ( null === $recovery || is_array( $recovery ) || is_string( $recovery ) ) {
                return $recovery;
            }
            $settled  = $this->successor_settles( $chain_id );
            if ( null === $settled ) {
                return null;
            }
            if ( $settled ) {
                $this->log_refresh_event( 'race_refused', $chain_id, $client_id );
                return false;
            }
            $this->revoke_reused_chain( $chain_id, $client_id );
            return false;
        }

        if ( $row['client_id'] !== $client_id ) {
            return false;
        }

        $gate = $this->mint_gate( $row, $client_id );
        if ( ! is_array( $gate ) ) {
            return $gate;
        }
        $grant_end = $gate['grant_end'];

        if ( ! self::refresh_is_live( $row, time() ) ) {
            return false;
        }

        $parent_id = ! empty( $row['refresh_parent_id'] ) ? (int) $row['refresh_parent_id'] : (int) $row['id'];

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned table prefixed by $wpdb->prefix; atomic claim must hit DB.
        $claimed = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table} SET is_active = 0 WHERE id = %d AND is_active = 1",
                (int) $row['id']
            )
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        if ( false === $claimed ) {
            return null;
        }
        if ( 1 !== (int) $claimed ) {
            $settled = $this->successor_settles( $parent_id );
            if ( null === $settled ) {
                return null;
            }
            if ( $settled ) {
                $this->log_refresh_event( 'race_refused', $parent_id, $client_id );
                return false;
            }
            $this->revoke_reused_chain( $parent_id, $client_id );
            return false;
        }

        $new_pair = $this->mint_pair(
            $client_id,
            (int) $row['wp_user_id'],
            $row['resource'],
            $row['scope'],
            $parent_id,
            $grant_end
        );

        if ( null === $new_pair ) {
            return null;
        }

        $new_pair['wp_user_id'] = (int) $row['wp_user_id'];
        return $new_pair;
    }

    private function mint_gate( array $row, string $client_id ) {
        $grant_end = Grant_End::for_grant( (int) $row['wp_user_id'], $client_id );
        if ( false === $grant_end ) {
            return null;
        }
        if ( Grant_End::has_ended( $grant_end, time() ) ) {
            return self::REFRESH_GRANT_ENDED;
        }
        if ( ! \Easy_MCP_AI\Auth\Connect_Policy::owner_may_use( (int) $row['wp_user_id'], \Easy_MCP_AI\Auth\Connect_Policy::OAUTH_GRANT_CHANNELS ) ) {
            return self::REFRESH_INELIGIBLE;
        }
        return array( 'grant_end' => $grant_end );
    }

    private function recover_lost_rotation( array $row, int $chain_id, string $client_id ) {
        global $wpdb;

        $now = time();
        if ( ! self::refresh_is_live( $row, $now ) ) {
            return false;
        }
        $table = $wpdb->prefix . 'easy_mcp_ai_oauth_access_tokens';
        $read  = new \Easy_MCP_AI\Database_Read( $wpdb );
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned table prefixed by $wpdb->prefix; the chain must be read fresh.
        $successor = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id, is_active, last_used_at, created_at FROM {$table} WHERE refresh_parent_id = %d AND id > %d ORDER BY id LIMIT 1",
                $chain_id,
                (int) $row['id']
            ),
            ARRAY_A
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        if ( $read->failed() ) {
            return null;
        }
        if ( ! is_array( $successor ) || ! (int) $successor['is_active'] || ! empty( $successor['last_used_at'] ) || empty( $successor['created_at'] ) ) {
            return false;
        }
        $age = $now - (int) strtotime( $successor['created_at'] . ' UTC' );
        if ( $age < self::RECOVERY_MIN_AGE || $age > self::RECOVERY_WINDOW ) {
            return false;
        }
        $successor_id = (int) $successor['id'];

        $gate = $this->mint_gate( $row, $client_id );
        if ( ! is_array( $gate ) ) {
            return $gate;
        }

        $new_pair = $this->mint_pair( $client_id, (int) $row['wp_user_id'], (string) $row['resource'], (string) $row['scope'], $chain_id, $gate['grant_end'] );
        if ( null === $new_pair ) {
            return null;
        }

        $ended = gmdate( 'Y-m-d H:i:s', $now - 1 );
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned table prefixed by $wpdb->prefix; the compare-and-swap must hit the database.
        $retired = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table} SET is_active = 0, refresh_expires_at = %s WHERE id = %d AND is_active = 1 AND last_used_at IS NULL",
                $ended,
                $successor_id
            )
        );
        if ( 1 !== (int) $retired ) {
            $wpdb->query(
                $wpdb->prepare( "DELETE FROM {$table} WHERE id = %d", (int) $new_pair['token_id'] )
            );
        } else {
            $wpdb->query(
                $wpdb->prepare(
                    "UPDATE {$table} SET is_active = 0, refresh_expires_at = %s WHERE refresh_parent_id = %d AND id > %d AND id < %d AND is_active = 1 AND last_used_at IS NULL AND created_at <= %s",
                    $ended,
                    $chain_id,
                    $successor_id,
                    (int) $new_pair['token_id'],
                    gmdate( 'Y-m-d H:i:s', $now - self::RECOVERY_MIN_AGE )
                )
            );
        }
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        if ( false === $retired ) {
            return null;
        }
        if ( 1 !== (int) $retired ) {
            return false;
        }
        $this->log_refresh_event( 'lost_rotation_recovered', $chain_id, $client_id );
        $new_pair['wp_user_id'] = (int) $row['wp_user_id'];
        return $new_pair;
    }

    public function revoke_token( string $token_hash, string $client_id = '' ): ?bool {
        global $wpdb;

        $table = $wpdb->prefix . 'easy_mcp_ai_oauth_access_tokens';

        if ( '' !== $client_id ) {
            $read = new \Easy_MCP_AI\Database_Read( $wpdb );
            // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned table prefixed by $wpdb->prefix.
            $stored = $wpdb->get_var(
                $wpdb->prepare( "SELECT client_id FROM {$table} WHERE token_hash = %s LIMIT 1", $token_hash )
            );
            // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            if ( $read->failed() ) {
                return null;
            }
            if ( null === $stored || $stored !== $client_id ) {
                return false;
            }
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned table write.
        $result = $wpdb->update(
            $table,
            array( 'is_active' => 0 ),
            array( 'token_hash' => $token_hash ),
            array( '%d' ),
            array( '%s' )
        );

        return false === $result ? null : true;
    }

    public function revoke_by_refresh_hash( string $refresh_hash, string $client_id = '' ): ?bool {
        global $wpdb;

        $table = $wpdb->prefix . 'easy_mcp_ai_oauth_access_tokens';
        $read  = new \Easy_MCP_AI\Database_Read( $wpdb );
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned table prefixed by $wpdb->prefix.
        $row   = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id, client_id, refresh_parent_id FROM {$table} WHERE refresh_hash = %s LIMIT 1",
                $refresh_hash
            ),
            ARRAY_A
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        if ( $read->failed() ) {
            return null;
        }
        if ( ! $row ) {
            return false;
        }
        if ( '' !== $client_id && $row['client_id'] !== $client_id ) {
            return false;
        }
        $chain_id = ! empty( $row['refresh_parent_id'] ) ? (int) $row['refresh_parent_id'] : (int) $row['id'];
        return $this->revoke_chain( $chain_id ) ? true : null;
    }

    private function successor_settles( int $chain_id ): ?bool {
        $live = $this->chain_has_live_successor( $chain_id );
        for ( $waited = 0; false === $live && $waited < self::ROTATION_SETTLE_MS; $waited += self::ROTATION_POLL_MS ) {
            usleep( self::ROTATION_POLL_MS * 1000 );
            $live = $this->chain_has_live_successor( $chain_id );
        }
        return $live;
    }

    private function chain_has_live_successor( int $chain_id ): ?bool {
        global $wpdb;

        if ( $chain_id <= 0 ) {
            return false;
        }

        $table = $wpdb->prefix . 'easy_mcp_ai_oauth_access_tokens';
        $read  = new \Easy_MCP_AI\Database_Read( $wpdb );

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned table prefixed by $wpdb->prefix; freshness required.
        $count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE refresh_parent_id = %d AND is_active = 1",
                $chain_id
            )
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        if ( $read->failed() ) {
            return null;
        }
        return (int) $count >= 1;
    }

    private function revoke_reused_chain( int $chain_id, string $client_id ): void {
        $this->log_refresh_event( $this->revoke_chain( $chain_id ) ? 'reuse_revoked' : 'reuse_revoke_failed', $chain_id, $client_id );
    }

    private function log_refresh_event( string $event, int $chain_id, string $client_id ): void {
        if ( ! \Easy_MCP_AI\Config::get( 'easy_mcp_ai_audit_log_enabled', true ) ) {
            return;
        }
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned audit table.
        $wpdb->insert(
            $wpdb->prefix . 'easy_mcp_ai_audit_log',
            array(
                'token_id'      => 0,
                'tool_name'     => '_oauth_refresh',
                'arguments'     => \wp_json_encode( array(
                    'event'     => $event,
                    'chain_id'  => $chain_id,
                    'client_id' => $client_id,
                ) ),
                'result_status' => $event,
                'ip_address'    => class_exists( '\\Easy_MCP_AI\\Client_IP' ) ? \Easy_MCP_AI\Client_IP::get() : '',
                'auth_source'     => 'oauth',
                'oauth_client_id' => '' !== $client_id ? $client_id : null,
                'created_at'      => \current_time( 'mysql', true ),
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
        );
    }

    public static function hash_presented( string $token ): ?string {
        $prefix = 0 === strpos( $token, self::TOKEN_PREFIX ) ? self::TOKEN_PREFIX : '';
        return Token_Keys::hash( $token, Token_Keys::parse_id( $token, $prefix ) );
    }

    public function revoke_chain( int $refresh_parent_id ): bool {
        if ( $refresh_parent_id <= 0 ) {
            return false;
        }

        global $wpdb;

        $table  = $wpdb->prefix . 'easy_mcp_ai_oauth_access_tokens';
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Plugin-owned table prefixed by $wpdb->prefix.
        $result = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table} SET is_active = 0 WHERE refresh_parent_id = %d OR id = %d",
                $refresh_parent_id,
                $refresh_parent_id
            )
        );
        // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

        return false !== $result;
    }
}
