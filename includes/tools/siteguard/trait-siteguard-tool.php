<?php

namespace Easy_MCP_AI\Tools\SiteGuard;

use Easy_MCP_AI\Tools\Security_Log_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait SiteGuard_Tool {

    use Security_Log_Tool;

    public function get_category() {
        return 'siteguard';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    protected static function require_siteguard(): void {
        if ( ! class_exists( '\\SiteGuard_LoginHistory' ) || ! defined( 'SITEGUARD_VERSION' ) ) {
            throw new \RuntimeException( 'SiteGuard is not active on this site. Install and activate the SiteGuard WP Plugin.' );
        }
        foreach ( array( 'SITEGUARD_TABLE_HISTORY', 'SITEGUARD_TABLE_LOGIN', 'SITEGUARD_LOGIN_LOCKED' ) as $constant ) {
            if ( ! defined( $constant ) ) {
                throw new \RuntimeException( sprintf( 'This SiteGuard version (%1$s) has no %2$s, which this tool reads. It was measured on SiteGuard 1.8.12.', (string) constant( 'SITEGUARD_VERSION' ), $constant ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( is_multisite() ) {
            throw new \RuntimeException( 'SiteGuard does not support WordPress multisite, so what it stored on this network is not read.' );
        }
    }

    protected static function is_on( string $name ): bool {
        return '1' === (string) self::setting( $name );
    }

    protected static function setting( string $name ) {
        $settings = get_option( 'siteguard_config', array() );
        $value    = is_array( $settings ) ? $settings[ $name ] ?? '' : '';
        return is_scalar( $value ) ? $value : '';
    }

    protected static function rows( string $constant, string $sql, array $values = array() ): array {
        global $wpdb;
        return self::read_rows( str_replace( '{table}', '`' . $wpdb->prefix . constant( $constant ) . '`', $sql ), $values, 'SiteGuard' );
    }

    protected static function site_time( ?string $stored ): int {
        $time = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', (string) $stored, wp_timezone() );
        return false === $time ? 0 : $time->getTimestamp();
    }

    protected static function clock_before( int $now, int $seconds ): string {
        return gmdate( 'Y-m-d H:i:s', $now + wp_timezone()->getOffset( new \DateTimeImmutable( "@{$now}" ) ) - $seconds );
    }

    protected static function stored_time( int $time ): string {
        return (string) wp_date( 'Y-m-d H:i:s', $time, wp_timezone() );
    }
}
