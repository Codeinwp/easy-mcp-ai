<?php

namespace Easy_MCP_AI\Usage;

use Easy_MCP_AI\Config;
use Easy_MCP_AI\Database_Read;
use Easy_MCP_AI\Schema_Guard;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Usage_Report {

    const WINDOW_DAYS = Connect_Counters::WINDOW_DAYS;

    const MAX_WINDOW_ROWS = 100000;

    const MAX_TOOLS = 50;

    const MAX_CREDENTIALS = 200;

    const FALLBACK_TOOLS = array( 'wp_rest_read', 'wp_rest_write' );

    const FALLBACK_SCAN_ROWS = 5000;

    const FALLBACK_GAP = 900;

    const FALLBACK_MIN_TIMES = 3;

    const FALLBACK_MAX_PAIRS = 10;

    const INSTALL_OPTION = 'easy_mcp_ai_install';

    public static function data(): array {
        if ( ! self::can_query() ) {
            return array();
        }

        $counters = Connect_Counters::window();
        $out      = array();
        $clients  = self::client_counts();
        if ( array() !== $clients ) {
            $out['clients'] = $clients;
        }
        $out    += self::audit_members();
        $keys    = self::key_counts();
        $connect = self::connection_with( $keys );
        foreach ( array( 'reached', Connect_Counters::REFUSED, Connect_Counters::NO_HEADER ) as $member ) {
            if ( isset( $counters[ $member ] ) ) {
                $connect[ $member ] = $counters[ $member ];
            }
        }
        if ( null !== $keys && $keys['recent'] > 0 ) {
            $connect['keys'] = array( $keys['recent'], $keys['recent_used'] );
        }
        if ( array() !== $connect ) {
            $out['connect'] = $connect;
        }

        return $out;
    }

    public static function connection(): array {
        return self::connection_with( self::key_counts() );
    }

    private static function connection_with( ?array $keys ): array {
        $first_call = Connect_Counters::first_call( (int) \get_option( self::INSTALL_OPTION, 0 ) );
        if ( null === $first_call ) {
            return array();
        }
        $out = array( 'first_call' => $first_call );
        if ( 'none' !== $first_call ) {
            return $out;
        }
        if ( null === $keys ) {
            return $out;
        }
        $stopped = Connect_Counters::furthest();
        if ( $keys['keys'] > 0 ) {
            $key_step = $keys['used'] > 0 ? 'request' : 'token';
            $steps    = array_flip( Connect_Counters::STEPS );
            if ( '' === $stopped || $steps[ $key_step ] > $steps[ $stopped ] ) {
                $stopped = $key_step;
            }
        }
        if ( '' !== $stopped ) {
            $out['stopped_at'] = $stopped;
        }
        return $out;
    }

    private static function client_counts(): array {
        global $wpdb;

        $now   = \gmdate( 'Y-m-d H:i:s' );
        $out   = array();
        $specs = array(
            'api_keys'      => array( 'easy_mcp_ai_tokens', 'WHERE is_active = 1 AND ( expires_at IS NULL OR expires_at > %s )', array( $now ) ),
            'oauth_clients' => array( 'easy_mcp_ai_oauth_clients', 'WHERE is_active = 1', array() ),
            'oauth_grants'  => array( 'easy_mcp_ai_oauth_access_tokens', 'WHERE is_active = 1 AND expires_at > %s', array( $now ) ),
        );

        foreach ( $specs as $key => $spec ) {
            list( $suffix, $where, $args ) = $spec;

            $table = $wpdb->prefix . $suffix;
            if ( ! self::table_exists( $table ) ) {
                continue;
            }
            $sql = "SELECT COUNT(*) FROM `{$table}` {$where}";
            if ( array() !== $args ) {
                $sql = $wpdb->prepare( $sql, $args ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Plugin-owned table name; every value is bound.
            }
            $read = new Database_Read( $wpdb );
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned table, aggregate count, runs at most once per send.
            $count = $wpdb->get_var( $sql );
            if ( null !== $count && ! $read->failed() ) {
                $out[ $key ] = (int) $count;
            }
        }

        return $out;
    }

    private static function key_counts(): ?array {
        global $wpdb;

        if ( ! self::can_query() ) {
            return null;
        }
        $table = $wpdb->prefix . 'easy_mcp_ai_tokens';
        $exists = self::table_exists( $table );
        if ( ! $exists ) {
            return null === $exists ? null : array_fill_keys( array( 'keys', 'used', 'recent', 'recent_used' ), 0 );
        }
        $since = self::since( self::WINDOW_DAYS );
        $rows  = self::rows(
            "SELECT COUNT(*) AS total, SUM(CASE WHEN last_used_at IS NOT NULL THEN 1 ELSE 0 END) AS used, SUM(CASE WHEN created_at >= %s THEN 1 ELSE 0 END) AS recent, SUM(CASE WHEN created_at >= %s AND last_used_at IS NOT NULL THEN 1 ELSE 0 END) AS recent_used FROM `{$table}`",
            array( $since, $since )
        );
        if ( null === $rows || ! isset( $rows[0] ) ) {
            return null;
        }
        return array(
            'keys'        => self::count( $rows[0], 'total' ),
            'used'        => self::count( $rows[0], 'used' ),
            'recent'      => self::count( $rows[0], 'recent' ),
            'recent_used' => self::count( $rows[0], 'recent_used' ),
        );
    }

    private static function audit_members(): array {
        global $wpdb;

        $table = $wpdb->prefix . 'easy_mcp_ai_audit_log';
        if ( ! Config::get( 'easy_mcp_ai_audit_log_enabled', true ) || ! self::table_exists( $table ) ) {
            return array();
        }

        $read = self::window( $table );
        if ( null === $read ) {
            return array();
        }
        $days   = $read['days'];
        $window = array( self::since( $days ), $read['after'], self::internal_rows() );
        $out    = self::tool_members( $table, $window );
        if ( null === $out ) {
            return array();
        }
        if ( isset( $out['tools'] ) && array() !== array_intersect_key( $out['tools'], array_flip( self::FALLBACK_TOOLS ) ) ) {
            $fallback = self::fallback_pairs( $table, $window );
            if ( array() !== $fallback ) {
                $out['fallback'] = $fallback;
            }
        }
        $totals = self::rows(
            "SELECT COUNT(*) AS calls, COUNT(DISTINCT DATE(created_at)) AS days FROM `{$table}` WHERE created_at >= %s AND id > %d AND tool_name NOT LIKE %s",
            $window
        );
        if ( null !== $totals && isset( $totals[0] ) ) {
            $out['days'] = self::count( $totals[0], 'days' );
            $apps        = self::app_calls( $table, self::count( $totals[0], 'calls' ), $window );
            if ( array() !== $apps ) {
                $out['apps'] = $apps;
            }
        }
        $kept = min( $days, max( 1, (int) Config::get( 'easy_mcp_ai_audit_log_retention', self::WINDOW_DAYS ) ) );
        $approvals = self::rows(
            "SELECT SUM(CASE WHEN result_status = 'approval_required' THEN 1 ELSE 0 END) AS asked, SUM(CASE WHEN approved_at IS NOT NULL THEN 1 ELSE 0 END) AS approved FROM `{$table}` WHERE created_at >= %s AND id > %d",
            array( \gmdate( 'Y-m-d H:i:s', Connect_Counters::window_start( $kept ) ), $read['after'] )
        );
        if ( null !== $approvals && isset( $approvals[0] ) ) {
            $counters = Connect_Counters::window( $kept );
            $counts   = array(
                self::count( $approvals[0], 'asked' ),
                self::count( $approvals[0], 'approved' ),
                isset( $counters[ Connect_Counters::DENIED ] ) ? $counters[ Connect_Counters::DENIED ] : 0,
            );
            if ( array( 0, 0, 0 ) !== $counts ) {
                $out['approvals'] = $counts;
            }
        }
        if ( $kept < self::WINDOW_DAYS ) {
            $out['window'] = $kept;
        }

        return $out;
    }

    private static function tool_members( string $table, array $window ): ?array {
        $busiest = self::tool_rows(
            $table,
            $window,
            '',
            'CASE WHEN tool_name IN (' . implode( ', ', array_fill( 0, count( self::FALLBACK_TOOLS ), '%s' ) ) . ') THEN 0 ELSE 1 END, calls DESC',
            self::FALLBACK_TOOLS,
            self::MAX_TOOLS + count( self::FALLBACK_TOOLS )
        );
        $failed  = self::tool_rows( $table, $window, "HAVING SUM(CASE WHEN result_status <> 'success' THEN 1 ELSE 0 END) > 0", 'failed DESC, calls DESC', array(), self::MAX_TOOLS );
        $slowest = self::tool_rows( $table, $window, 'HAVING SUM(CASE WHEN duration_ms >= 1000 THEN 1 ELSE 0 END) > 0', 'slow_1 DESC, calls DESC', array(), self::MAX_TOOLS );
        if ( null === $busiest || null === $failed || null === $slowest ) {
            return null;
        }
        if ( array() === $busiest ) {
            return array();
        }

        $tools = array_replace( $busiest, $failed, $slowest );
        $fail  = array();
        foreach ( array_keys( $failed ) as $name ) {
            if ( array_sum( $tools[ $name ]['fail'] ) > 0 ) {
                $fail[ $name ] = $tools[ $name ]['fail'];
            }
        }
        $slow = array();
        foreach ( array_keys( $slowest ) as $name ) {
            if ( $tools[ $name ]['slow'][0] > 0 ) {
                $slow[ $name ] = $tools[ $name ]['slow'];
            }
        }
        $calls = array();
        foreach ( array_keys( $busiest ) as $name ) {
            $calls[ $name ] = $tools[ $name ]['calls'];
        }
        uksort(
            $calls,
            static function ( string $a, string $b ) use ( $calls ): int {
                return array( $calls[ $b ], $a ) <=> array( $calls[ $a ], $b );
            }
        );
        $named = array();
        foreach ( $tools as $name => $tool ) {
            if ( isset( $fail[ $name ] ) || isset( $slow[ $name ] ) || in_array( $name, self::FALLBACK_TOOLS, true ) ) {
                $named[ $name ] = $tool['calls'];
            }
        }
        $out = array( 'tools' => array_slice( $calls, 0, self::MAX_TOOLS, true ) + $named );
        if ( array() !== $fail ) {
            $out['tool_fail'] = $fail;
        }
        if ( array() !== $slow ) {
            $out['tool_slow'] = $slow;
        }
        return $out;
    }

    private static function tool_rows( string $table, array $window, string $having, string $order, array $values, int $limit ): ?array {
        $rows = self::rows(
            "SELECT tool_name, COUNT(*) AS calls, SUM(CASE WHEN result_status = 'error' THEN 1 ELSE 0 END) AS errors, SUM(CASE WHEN result_status = 'refused' THEN 1 ELSE 0 END) AS refused, SUM(CASE WHEN result_status NOT IN ('success', 'error', 'refused') THEN 1 ELSE 0 END) AS other, SUM(CASE WHEN result_status <> 'success' THEN 1 ELSE 0 END) AS failed, SUM(CASE WHEN duration_ms >= 1000 THEN 1 ELSE 0 END) AS slow_1, SUM(CASE WHEN duration_ms >= 5000 THEN 1 ELSE 0 END) AS slow_5, SUM(CASE WHEN duration_ms >= 30000 THEN 1 ELSE 0 END) AS slow_30 FROM `{$table}` WHERE created_at >= %s AND id > %d AND tool_name NOT LIKE %s GROUP BY tool_name {$having} ORDER BY {$order} LIMIT %d",
            array_merge( $window, $values, array( $limit ) )
        );
        if ( null === $rows ) {
            return null;
        }
        $out = array();
        foreach ( $rows as $row ) {
            if ( isset( $row['tool_name'] ) && self::is_tool_name( (string) $row['tool_name'] ) ) {
                $out[ (string) $row['tool_name'] ] = array(
                    'calls' => self::count( $row, 'calls' ),
                    'fail'  => array( self::count( $row, 'errors' ), self::count( $row, 'refused' ), self::count( $row, 'other' ) ),
                    'slow'  => array( self::count( $row, 'slow_1' ), self::count( $row, 'slow_5' ), self::count( $row, 'slow_30' ) ),
                );
            }
        }
        return $out;
    }

    private static function app_calls( string $table, int $total, array $window ): array {
        $oauth  = self::calls_by_credential( $table, $window, 'oauth', 'oauth_client_id' );
        $legacy = self::calls_by_credential( $table, $window, 'legacy', 'token_id' );
        if ( null === $oauth || null === $legacy ) {
            return array();
        }

        $apps    = array();
        $clients = self::oauth_clients( array_keys( $oauth ) );
        foreach ( $oauth as $client_id => $calls ) {
            $category = App_Category::of( isset( $clients[ $client_id ] ) ? $clients[ $client_id ] : array() );
            if ( App_Category::UNKNOWN === $category ) {
                $category = Connect_Counters::app_of( 'oauth', null, (string) $client_id ) ?? App_Category::UNKNOWN;
            }
            $apps[ $category ] = ( isset( $apps[ $category ] ) ? $apps[ $category ] : 0 ) + $calls;
        }
        foreach ( $legacy as $token_id => $calls ) {
            $category          = Connect_Counters::app_of( 'legacy', $token_id, null ) ?? App_Category::UNKNOWN;
            $apps[ $category ] = ( isset( $apps[ $category ] ) ? $apps[ $category ] : 0 ) + $calls;
        }
        $unnamed = $total - array_sum( $apps );
        if ( $unnamed > 0 ) {
            $apps[ App_Category::UNKNOWN ] = ( isset( $apps[ App_Category::UNKNOWN ] ) ? $apps[ App_Category::UNKNOWN ] : 0 ) + $unnamed;
        }
        return $apps;
    }

    private static function calls_by_credential( string $table, array $window, string $auth_source, string $column ): ?array {
        $rows = self::rows(
            "SELECT {$column} AS credential, COUNT(*) AS calls FROM `{$table}` WHERE created_at >= %s AND id > %d AND tool_name NOT LIKE %s AND auth_source = %s AND {$column} IS NOT NULL GROUP BY {$column} ORDER BY calls DESC LIMIT %d",
            array_merge( $window, array( $auth_source, self::MAX_CREDENTIALS ) )
        );
        if ( null === $rows ) {
            return null;
        }
        $out = array();
        foreach ( $rows as $row ) {
            if ( isset( $row['credential'] ) && '' !== (string) $row['credential'] ) {
                $out[ (string) $row['credential'] ] = self::count( $row, 'calls' );
            }
        }
        return $out;
    }

    private static function oauth_clients( array $client_ids ): array {
        global $wpdb;

        $table = $wpdb->prefix . 'easy_mcp_ai_oauth_clients';
        if ( array() === $client_ids || ! self::table_exists( $table ) ) {
            return array();
        }
        $client_ids = array_map( 'strval', $client_ids );
        $rows       = self::rows(
            "SELECT client_id, client_name, metadata_url FROM `{$table}` WHERE client_id IN (" . implode( ', ', array_fill( 0, count( $client_ids ), '%s' ) ) . ')',
            $client_ids
        );
        $out        = array();
        foreach ( null === $rows ? array() : $rows as $row ) {
            if ( isset( $row['client_id'] ) ) {
                $out[ (string) $row['client_id'] ] = array(
                    'metadata_url' => isset( $row['metadata_url'] ) ? (string) $row['metadata_url'] : '',
                    'client_name'  => isset( $row['client_name'] ) ? (string) $row['client_name'] : '',
                );
            }
        }
        return $out;
    }

    private static function fallback_pairs( string $table, array $window ): array {
        $rows = self::rows(
            "SELECT auth_source, token_id, oauth_client_id, wp_user_id, tool_name, result_status, created_at FROM `{$table}` WHERE created_at >= %s AND id > %d AND tool_name NOT LIKE %s ORDER BY id DESC LIMIT %d",
            array_merge( $window, array( self::FALLBACK_SCAN_ROWS ) )
        );
        if ( null === $rows ) {
            return array();
        }

        $last  = array();
        $pairs = array();
        foreach ( array_reverse( $rows ) as $row ) {
            if ( ! isset( $row['tool_name'], $row['created_at'] ) ) {
                continue;
            }
            $tool   = (string) $row['tool_name'];
            $time   = (int) strtotime( $row['created_at'] . ' UTC' );
            $oauth  = isset( $row['auth_source'] ) && 'oauth' === $row['auth_source'];
            $caller = ( $oauth ? 'o' : 'k' ) . '|' . ( $oauth ? ( isset( $row['oauth_client_id'] ) ? $row['oauth_client_id'] : '' ) : ( isset( $row['token_id'] ) ? $row['token_id'] : '' ) ) . '|' . ( isset( $row['wp_user_id'] ) ? $row['wp_user_id'] : '' );
            $before = isset( $last[ $caller ] ) ? $last[ $caller ] : null;
            if ( null !== $before && in_array( $tool, self::FALLBACK_TOOLS, true ) && $time - $before[2] <= self::FALLBACK_GAP && self::is_tool_name( $before[0] ) ) {
                $pair                         = isset( $pairs[ $tool ][ $before[0] ] ) ? $pairs[ $tool ][ $before[0] ] : array( 0, 0 );
                $pairs[ $tool ][ $before[0] ] = array( $pair[0] + 1, $pair[1] + ( $before[1] ? 1 : 0 ) );
            }
            $last[ $caller ] = array( $tool, isset( $row['result_status'] ) && in_array( $row['result_status'], array( 'error', 'refused' ), true ), $time );
        }

        $out = array();
        foreach ( $pairs as $tool => $earlier ) {
            $earlier = array_filter(
                $earlier,
                static function ( array $pair ): bool {
                    return $pair[0] >= self::FALLBACK_MIN_TIMES;
                }
            );
            uksort(
                $earlier,
                static function ( $a, $b ) use ( $earlier ): int {
                    return array( $earlier[ $b ][0], (string) $a ) <=> array( $earlier[ $a ][0], (string) $b );
                }
            );
            if ( array() !== $earlier ) {
                $out[ $tool ] = array_slice( $earlier, 0, self::FALLBACK_MAX_PAIRS, true );
            }
        }
        return $out;
    }

    private static function can_query(): bool {
        global $wpdb;
        return is_object( $wpdb ) && method_exists( $wpdb, 'get_var' ) && method_exists( $wpdb, 'get_results' ) && method_exists( $wpdb, 'prepare' ) && method_exists( $wpdb, 'esc_like' );
    }

    private static function since( int $days ): string {
        return \gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
    }

    private static function window( string $table ): ?array {
        $newest = self::rows( "SELECT MAX(id) AS newest FROM `{$table}`", array() );
        if ( null === $newest ) {
            return null;
        }
        $whole      = array(
            'days'  => self::WINDOW_DAYS,
            'after' => 0,
        );
        $last_older = ( isset( $newest[0] ) ? self::count( $newest[0], 'newest' ) : 0 ) - self::MAX_WINDOW_ROWS;
        if ( $last_older < 1 ) {
            return $whole;
        }
        $older = self::rows( "SELECT created_at FROM `{$table}` WHERE id <= %d ORDER BY id DESC LIMIT 1", array( $last_older ) );
        if ( null === $older ) {
            return null;
        }
        $made = isset( $older[0]['created_at'] ) ? strtotime( $older[0]['created_at'] . ' UTC' ) : false;
        if ( false === $made ) {
            return $whole;
        }
        $days = intdiv( time() - $made, DAY_IN_SECONDS );
        if ( $days < 1 ) {
            return array(
                'days'  => 1,
                'after' => 0,
            );
        }
        return array(
            'days'  => min( self::WINDOW_DAYS, $days ),
            'after' => $last_older,
        );
    }

    private static function internal_rows(): string {
        global $wpdb;
        return $wpdb->esc_like( '_' ) . '%';
    }

    private static function is_tool_name( string $name ): bool {
        return 1 === preg_match( '/^[A-Za-z0-9][A-Za-z0-9_-]{0,127}\z/', $name );
    }

    private static function count( array $row, string $column ): int {
        return isset( $row[ $column ] ) ? max( 0, (int) $row[ $column ] ) : 0;
    }

    private static function rows( string $sql, array $args ): ?array {
        global $wpdb;

        if ( array() !== $args ) {
            $sql = $wpdb->prepare( $sql, $args ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Plugin-owned table and column names; every value is bound.
        }
        $read = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned table, bounded read, runs at most once per send.
        $rows = $wpdb->get_results( $sql, ARRAY_A );
        if ( $read->failed() || ! is_array( $rows ) ) {
            return null;
        }
        return array_values( array_filter( $rows, 'is_array' ) );
    }

    private static function table_exists( string $table ): ?bool {
        global $wpdb;

        $read = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- existence check on a plugin-owned table.
        $found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );

        return $read->failed() ? null : Schema_Guard::table_found( $found, $table );
    }
}
