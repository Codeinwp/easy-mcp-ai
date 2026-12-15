<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Memory_Failures {

    const OPTION = 'easy_mcp_ai_memory_failures';

    const VERSION = 1;

    const RECENT = 10;

    const RESERVE_BYTES = 65536;

    private static $reserve = null;

    private static $site = 0;

    private static $began = 0;

    public static function watch(): void {
        if ( null !== self::$reserve ) {
            return;
        }
        self::$reserve = str_repeat( '0', self::RESERVE_BYTES );
        $switched   = $GLOBALS['_wp_switched_stack'] ?? array();
        self::$site  = (int) ( is_array( $switched ) && array() !== $switched ? reset( $switched ) : \get_current_blog_id() );
        self::$began = (int) \wp_convert_hr_to_bytes( (string) ( $GLOBALS['easy_mcp_ai_ini_memory_limit'] ?? ini_get( 'memory_limit' ) ) );
        register_shutdown_function( array( self::class, 'on_shutdown' ) );
    }

    public static function on_shutdown(): void {
        self::$reserve = '';
        $limit         = self::served_for_us() ? self::exhausted_limit( error_get_last() ) : null;
        if ( null === $limit || $limit < self::$began ) {
            return;
        }
        if ( (int) \get_current_blog_id() === self::$site ) {
            self::record( $limit, self::opcache_enabled(), time() );
        }
    }

    private static function served_for_us(): bool {
        if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST || ! class_exists( Compat\Vendor_Abilities::class, false ) ) {
            return false;
        }
        $wp = $GLOBALS['wp'] ?? null;
        return is_object( $wp ) && isset( $wp->query_vars['rest_route'] ) && Compat\Vendor_Abilities::is_our_rest_route( (string) $wp->query_vars['rest_route'] );
    }

    public static function exhausted_limit( $error ): ?int {
        if ( ! is_array( $error ) || E_ERROR !== ( $error['type'] ?? null ) || ! is_string( $error['message'] ?? null ) ) {
            return null;
        }
        return 1 === preg_match( '/^Allowed memory size of (\d+) bytes exhausted/', $error['message'], $found ) ? (int) $found[1] : null;
    }

    public static function opcache_enabled(): bool {
        $on = static function ( string $setting ): bool {
            return true === filter_var( ini_get( $setting ), FILTER_VALIDATE_BOOLEAN );
        };
        return extension_loaded( 'Zend OPcache' ) && $on( 'opcache.enable' ) && ( ! in_array( PHP_SAPI, array( 'cli', 'phpdbg' ), true ) || $on( 'opcache.enable_cli' ) );
    }

    public static function record( int $limit, bool $opcache, int $now ): void {
        $log             = self::read();
        $log['count']    = $log['count'] + 1;
        $log['recent'][] = array(
            'at'      => $now,
            'limit'   => $limit,
            'opcache' => $opcache,
        );
        $log['recent']   = array_slice( $log['recent'], -self::RECENT );
        \update_option( self::OPTION, $log, false );
    }

    public static function read(): array {
        $empty  = array(
            'version' => self::VERSION,
            'count'   => 0,
            'recent'  => array(),
        );
        $stored = \get_option( self::OPTION, null );
        if ( ! is_array( $stored ) || self::VERSION !== ( $stored['version'] ?? null ) || ! is_int( $stored['count'] ?? null ) || $stored['count'] < 0 || ! is_array( $stored['recent'] ?? null ) ) {
            return $empty;
        }
        $recent = array();
        foreach ( $stored['recent'] as $failure ) {
            if ( ! is_array( $failure ) || ! is_int( $failure['at'] ?? null ) || ! is_int( $failure['limit'] ?? null ) || ! is_bool( $failure['opcache'] ?? null ) || $failure['at'] <= 0 || $failure['limit'] <= 0 ) {
                return $empty;
            }
            $recent[] = array(
                'at'      => $failure['at'],
                'limit'   => $failure['limit'],
                'opcache' => $failure['opcache'],
            );
        }
        return array(
            'version' => self::VERSION,
            'count'   => $stored['count'],
            'recent'  => array_slice( $recent, -self::RECENT ),
        );
    }
}
