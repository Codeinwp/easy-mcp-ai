<?php

namespace Easy_MCP_AI\Usage;

use Easy_MCP_AI\Database_Read;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Connect_Counters {

    const OPTION = 'easy_mcp_ai_connect';

    const VERSION = 1;

    const FIRST_CALL_UNKNOWN = -1;

    const STEPS = array( 'discovery', 'registered', 'consent', 'approved', 'token', 'request', 'tool_call' );

    const NO_HEADER = 'no_header';

    const DENIED = 'denied';

    const REFUSED = 'refused';

    const WINDOW_DAYS = 30;

    const DAY_MAX = 9999;

    const MAX_PENDING = 20;

    const MAX_APPS = 50;

    const HEADER_WAIT = 600;

    const REFUSAL_REASONS = array( 'registration_not_supported', 'insecure_transport', 'rate_limited', 'invalid_client_metadata', 'invalid_redirect_uri', 'server_error', 'other' );

    public static function install(): void {
        try {
            $row = self::row();
            if ( ! $row[0] || null !== self::validated( $row[1] ) ) {
                return;
            }
            $state               = self::empty_state();
            $state['first_call'] = self::credentials_were_used() ? self::FIRST_CALL_UNKNOWN : 0;
            \add_option( self::OPTION, $state, '', false );
        } catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
        }
    }

    public static function reached( string $step ): void {
        self::change(
            static function ( array $state ) use ( $step ): ?array {
                return self::with_step( $state, $step );
            }
        );
    }

    public static function discovery_served(): void {
        self::change(
            static function ( array $state ): ?array {
                return isset( $state['days'][ self::today() ]['discovery'] ) ? null : self::with_step( $state, 'discovery' );
            }
        );
    }

    public static function registration_refused( string $reason ): void {
        if ( ! in_array( $reason, self::REFUSAL_REASONS, true ) ) {
            $reason = 'other';
        }
        self::change(
            static function ( array $state ) use ( $reason ): ?array {
                $day   = self::today();
                $count = isset( $state['days'][ $day ][ self::REFUSED ][ $reason ] ) ? $state['days'][ $day ][ self::REFUSED ][ $reason ] : 0;
                if ( $count >= self::DAY_MAX ) {
                    return null;
                }
                $state['days'][ $day ][ self::REFUSED ][ $reason ] = $count + 1;
                return $state;
            }
        );
    }

    public static function approval_denied(): void {
        self::change(
            static function ( array $state ): ?array {
                return self::with_count( $state, self::DENIED );
            }
        );
    }

    public static function token_issued( string $client_id, int $wp_user_id ): void {
        $key = self::sign_in_key( $client_id, $wp_user_id );
        self::change(
            static function ( array $state ) use ( $key ): ?array {
                $state = self::with_step( $state, 'token' );
                if ( null === $state ) {
                    return null;
                }
                unset( $state['pending'][ $key ] );
                $state['pending'][ $key ] = array( time(), 0, 0 );
                if ( count( $state['pending'] ) > self::MAX_PENDING ) {
                    $state['pending'] = array_slice( $state['pending'], -self::MAX_PENDING, null, true );
                }
                return $state;
            }
        );
    }

    public static function request_accepted( $auth_source, $client_id, int $wp_user_id ): void {
        if ( 'oauth' !== $auth_source || ! is_string( $client_id ) || '' === $client_id ) {
            return;
        }
        $key = self::sign_in_key( $client_id, $wp_user_id );
        self::change(
            static function ( array $state ) use ( $key ): ?array {
                if ( ! isset( $state['pending'][ $key ] ) || 0 !== $state['pending'][ $key ][1] ) {
                    return null;
                }
                $state['pending'][ $key ][1] = 1;
                return self::with_step( $state, 'request' ) ?? $state;
            }
        );
    }

    public static function request_without_credentials(): void {
        self::change(
            static function ( array $state ): ?array {
                $now = time();
                foreach ( $state['pending'] as $key => $sign_in ) {
                    if ( 0 === $sign_in[1] && 0 === $sign_in[2] && $now - $sign_in[0] <= self::HEADER_WAIT ) {
                        $state['pending'][ $key ][2] = 1;
                        return self::with_count( $state, self::NO_HEADER ) ?? $state;
                    }
                }
                return null;
            }
        );
    }

    public static function tool_call_succeeded( $auth_source, $client_id, int $wp_user_id ): void {
        $key = 'oauth' === $auth_source && is_string( $client_id ) && '' !== $client_id ? self::sign_in_key( $client_id, $wp_user_id ) : '';
        self::change(
            static function ( array $state ) use ( $key ): ?array {
                $followed = '' !== $key && isset( $state['pending'][ $key ] );
                if ( 0 !== $state['first_call'] && ! $followed ) {
                    return null;
                }
                if ( 0 === $state['first_call'] ) {
                    $state['first_call'] = time();
                    $state['furthest']   = 'tool_call';
                }
                if ( $followed ) {
                    unset( $state['pending'][ $key ] );
                    $state = self::with_step( $state, 'tool_call' ) ?? $state;
                }
                return $state;
            }
        );
    }

    public static function note_app( $auth_source, $token_id, $client_id, $client_name, $user_agent ): void {
        $credential = self::credential_key( $auth_source, $token_id, $client_id );
        if ( '' === $credential ) {
            return;
        }
        $category = App_Category::of( array( 'client_info' => $client_name, 'user_agent' => $user_agent ) );
        if ( App_Category::UNKNOWN === $category ) {
            return;
        }
        self::change(
            static function ( array $state ) use ( $credential, $category ): ?array {
                if ( isset( $state['apps'][ $credential ] ) ) {
                    return null;
                }
                $state['apps'][ $credential ] = $category;
                if ( count( $state['apps'] ) > self::MAX_APPS ) {
                    $state['apps'] = array_slice( $state['apps'], -self::MAX_APPS, null, true );
                }
                return $state;
            }
        );
    }

    public static function app_of( $auth_source, $token_id, $client_id ): ?string {
        $credential = self::credential_key( $auth_source, $token_id, $client_id );
        $apps       = self::state()['apps'];
        return '' !== $credential && isset( $apps[ $credential ] ) ? $apps[ $credential ] : null;
    }

    public static function first_call( int $installed_at ): ?string {
        $first_call = self::state()['first_call'];
        if ( 0 === $first_call ) {
            return 'none';
        }
        if ( $first_call < 0 || $installed_at <= 0 ) {
            return null;
        }
        $after = $first_call - $installed_at;
        if ( $after < HOUR_IN_SECONDS ) {
            return '1h';
        }
        if ( $after < DAY_IN_SECONDS ) {
            return '1d';
        }
        return $after < 7 * DAY_IN_SECONDS ? '7d' : 'later';
    }

    public static function furthest(): string {
        return self::state()['furthest'];
    }

    public static function window( int $days = self::WINDOW_DAYS ): array {
        $oldest  = self::oldest_day( $days );
        $sums    = array();
        $refused = array();
        foreach ( self::state()['days'] as $day => $counters ) {
            if ( strcmp( (string) $day, $oldest ) < 0 ) {
                continue;
            }
            foreach ( $counters as $name => $count ) {
                if ( self::REFUSED !== $name ) {
                    $sums[ $name ] = ( isset( $sums[ $name ] ) ? $sums[ $name ] : 0 ) + $count;
                    continue;
                }
                foreach ( $count as $reason => $times ) {
                    $refused[ $reason ] = ( isset( $refused[ $reason ] ) ? $refused[ $reason ] : 0 ) + $times;
                }
            }
        }
        $out = array();
        foreach ( self::STEPS as $step ) {
            if ( isset( $sums[ $step ] ) ) {
                $out['reached'][ $step ] = $sums[ $step ];
            }
        }
        if ( array() !== $refused ) {
            $out[ self::REFUSED ] = $refused;
        }
        foreach ( array( self::NO_HEADER, self::DENIED ) as $name ) {
            if ( isset( $sums[ $name ] ) ) {
                $out[ $name ] = $sums[ $name ];
            }
        }
        return $out;
    }

    public static function state(): array {
        return self::state_of( \get_option( self::OPTION, null ) );
    }

    private static function state_of( $stored ): array {
        $state = self::validated( $stored );
        if ( null !== $state ) {
            return $state;
        }
        $state               = self::empty_state();
        $state['first_call'] = self::FIRST_CALL_UNKNOWN;
        return $state;
    }

    private static function change( callable $change ): void {
        try {
            $cached = \get_option( self::OPTION, null );
            $state  = $change( self::state_of( $cached ) );
            if ( null === $state ) {
                return;
            }
            if ( null === $cached || false === $cached ) {
                $row = self::row();
                if ( ! $row[0] ) {
                    return;
                }
                if ( null !== $row[1] ) {
                    \wp_cache_delete( self::OPTION, 'options' );
                    \wp_cache_delete( 'notoptions', 'options' );
                    $state = $change( self::state_of( $row[1] ) );
                    if ( null === $state ) {
                        return;
                    }
                }
            }
            $oldest        = self::oldest_day();
            $state['days'] = array_filter(
                $state['days'],
                static function ( $day ) use ( $oldest ): bool {
                    return strcmp( (string) $day, $oldest ) >= 0;
                },
                ARRAY_FILTER_USE_KEY
            );
            \update_option( self::OPTION, $state, false );
        } catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
        }
    }

    private static function row(): array {
        global $wpdb;
        if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_var' ) || ! method_exists( $wpdb, 'prepare' ) || empty( $wpdb->options ) ) {
            return array( true, null );
        }
        return self::quietly(
            static function () use ( $wpdb ): array {
                $read = new Database_Read( $wpdb );
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Core's options table by its own name; the point is to read past the option caches.
                $raw = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", self::OPTION ) );
                if ( $read->failed() ) {
                    return array( false, null );
                }
                return array( true, null === $raw ? null : \maybe_unserialize( $raw ) );
            }
        );
    }

    private static function quietly( callable $reads ) {
        global $wpdb;
        $shown = method_exists( $wpdb, 'suppress_errors' ) ? $wpdb->suppress_errors( true ) : null;
        try {
            return $reads();
        } finally {
            if ( null !== $shown ) {
                $wpdb->suppress_errors( $shown );
            }
        }
    }

    private static function with_step( array $state, string $step ): ?array {
        $rank = array_search( $step, self::STEPS, true );
        if ( false === $rank ) {
            return null;
        }
        $counted = self::with_count( $state, $step );
        $state   = null === $counted ? $state : $counted;
        $current = array_search( $state['furthest'], self::STEPS, true );
        if ( false === $current || $rank > $current ) {
            $state['furthest'] = $step;
            return $state;
        }
        return null === $counted ? null : $state;
    }

    private static function with_count( array $state, string $name ): ?array {
        $day   = self::today();
        $count = isset( $state['days'][ $day ][ $name ] ) ? $state['days'][ $day ][ $name ] : 0;
        if ( $count >= self::DAY_MAX ) {
            return null;
        }
        $state['days'][ $day ][ $name ] = $count + 1;
        return $state;
    }

    private static function today(): string {
        return gmdate( 'Ymd' );
    }

    public static function window_start( int $days = self::WINDOW_DAYS ): int {
        $days = min( self::WINDOW_DAYS, max( 1, $days ) );
        return ( intdiv( time(), DAY_IN_SECONDS ) - ( $days - 1 ) ) * DAY_IN_SECONDS;
    }

    private static function oldest_day( int $days = self::WINDOW_DAYS ): string {
        return gmdate( 'Ymd', self::window_start( $days ) );
    }

    private static function sign_in_key( string $client_id, int $wp_user_id ): string {
        return hash( 'sha256', $client_id . '|' . $wp_user_id );
    }

    private static function credential_key( $auth_source, $token_id, $client_id ): string {
        if ( 'oauth' === $auth_source ) {
            return is_string( $client_id ) && '' !== $client_id ? 'o' . hash( 'sha256', $client_id ) : '';
        }
        return 'legacy' === $auth_source && (int) $token_id > 0 ? 'k' . (int) $token_id : '';
    }

    private static function empty_state(): array {
        return array(
            'version'    => self::VERSION,
            'first_call' => 0,
            'furthest'   => '',
            'days'       => array(),
            'pending'    => array(),
            'apps'       => array(),
        );
    }

    private static function validated( $stored ): ?array {
        if ( ! is_array( $stored ) || ! isset( $stored['version'], $stored['first_call'], $stored['furthest'], $stored['days'], $stored['pending'], $stored['apps'] )
            || self::VERSION !== $stored['version'] || ! is_int( $stored['first_call'] ) || $stored['first_call'] < self::FIRST_CALL_UNKNOWN
            || ! is_string( $stored['furthest'] ) || ! is_array( $stored['days'] ) || ! is_array( $stored['pending'] ) || ! is_array( $stored['apps'] ) ) {
            return null;
        }
        $state             = self::empty_state();
        $state['first_call'] = $stored['first_call'];
        $state['furthest'] = in_array( $stored['furthest'], self::STEPS, true ) ? $stored['furthest'] : '';
        foreach ( $stored['days'] as $day => $counters ) {
            $is_day   = 1 === preg_match( '/^[0-9]{8}\z/', (string) $day ) && strcmp( (string) $day, self::today() ) <= 0;
            $counters = $is_day && is_array( $counters ) ? self::valid_counters( $counters ) : array();
            if ( array() !== $counters ) {
                $state['days'][ (string) $day ] = $counters;
            }
        }
        foreach ( $stored['pending'] as $key => $sign_in ) {
            if ( 1 === preg_match( '/^[0-9a-f]{64}\z/', (string) $key ) && is_array( $sign_in ) && array( 0, 1, 2 ) === array_keys( $sign_in )
                && is_int( $sign_in[0] ) && in_array( $sign_in[1], array( 0, 1 ), true ) && in_array( $sign_in[2], array( 0, 1 ), true ) ) {
                $state['pending'][ (string) $key ] = $sign_in;
            }
        }
        foreach ( $stored['apps'] as $credential => $category ) {
            if ( 1 === preg_match( '/^(k[0-9]+|o[0-9a-f]{64})\z/', (string) $credential ) && in_array( $category, App_Category::CATEGORIES, true ) ) {
                $state['apps'][ (string) $credential ] = $category;
            }
        }
        $state['pending'] = array_slice( $state['pending'], -self::MAX_PENDING, null, true );
        $state['apps']    = array_slice( $state['apps'], -self::MAX_APPS, null, true );
        return $state;
    }

    private static function valid_counters( array $counters ): array {
        $out = array();
        foreach ( $counters as $name => $count ) {
            if ( self::REFUSED === $name && is_array( $count ) ) {
                foreach ( $count as $reason => $times ) {
                    if ( in_array( $reason, self::REFUSAL_REASONS, true ) && is_int( $times ) && $times > 0 ) {
                        $out[ self::REFUSED ][ (string) $reason ] = min( $times, self::DAY_MAX );
                    }
                }
            } elseif ( ( in_array( $name, self::STEPS, true ) || self::NO_HEADER === $name || self::DENIED === $name ) && is_int( $count ) && $count > 0 ) {
                $out[ $name ] = min( $count, self::DAY_MAX );
            }
        }
        return $out;
    }

    private static function credentials_were_used(): bool {
        global $wpdb;
        if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_var' ) || ! method_exists( $wpdb, 'prepare' ) || ! method_exists( $wpdb, 'esc_like' ) ) {
            return true;
        }
        return self::quietly(
            static function () use ( $wpdb ): bool {
                foreach ( array( 'easy_mcp_ai_tokens', 'easy_mcp_ai_oauth_access_tokens' ) as $suffix ) {
                    $table = $wpdb->prefix . $suffix;
                    $read = new Database_Read( $wpdb );
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- existence check on a plugin-owned table; runs on activation or update.
                    $found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
                    if ( $read->failed() ) {
                        return true;
                    }
                    if ( ! \Easy_MCP_AI\Schema_Guard::table_found( $found, $table ) ) {
                        continue;
                    }
                    $read = new Database_Read( $wpdb );
                    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned table name, no value; runs on activation or update.
                    $used = $wpdb->get_var( "SELECT id FROM `{$table}` WHERE last_used_at IS NOT NULL LIMIT 1" );
                    if ( null !== $used || $read->failed() ) {
                        return true;
                    }
                }
                return false;
            }
        );
    }
}
