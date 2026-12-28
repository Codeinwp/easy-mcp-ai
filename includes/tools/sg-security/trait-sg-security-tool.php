<?php

namespace Easy_MCP_AI\Tools\SG_Security;

use Easy_MCP_AI\Tools\Security_Log_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait SG_Security_Tool {

    use Security_Log_Tool;

    public function get_category() {
        return 'sg-security';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    protected static function require_sg_security(): void {
        if ( ! defined( 'SG_Security\\VERSION' ) ) {
            throw new \RuntimeException( 'SiteGround Security is not active on this site. Install and activate the SiteGround Security plugin.' );
        }
        foreach ( array( 'Options_Service\\Options_Service' => 'is_enabled', 'Activity_Log\\Activity_Log' => 'get_activity_log_lifetime' ) as $class => $method ) {
            if ( ! method_exists( '\\SG_Security\\' . $class, $method ) ) {
                throw new \RuntimeException( sprintf( 'This SiteGround Security version (%1$s) has no %2$s::%3$s(), which this tool reads. It was measured on SiteGround Security 1.7.1.', (string) constant( 'SG_Security\\VERSION' ), $class, $method ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }

    protected static function login_limit(): ?int {
        $limit = (int) get_option( 'sg_security_login_attempts', 0 );
        return $limit > 0 ? $limit : null;
    }

    protected static function not_recording_because(): ?string {
        if ( 1 === (int) get_option( 'sg_security_disable_activity_log', 0 ) ) {
            return 'switched off in SiteGround Security';
        }
        return defined( 'WP_ENVIRONMENT_TYPE' ) && 'staging' === constant( 'WP_ENVIRONMENT_TYPE' ) ? 'this is a staging site' : null;
    }

    protected static function rows( string $sql, array $values = array() ): array {
        global $wpdb;
        $tables = array(
            '{events}'   => "`{$wpdb->prefix}sgs_log_events`",
            '{visitors}' => "`{$wpdb->prefix}sgs_log_visitors`",
        );
        return self::read_rows( strtr( $sql, $tables ), $values, 'SiteGround Security' );
    }

    protected static function logins( array $user_ids ): array {
        $user_ids = array_values( array_unique( array_filter( $user_ids ) ) );
        cache_users( $user_ids );
        $logins = array();
        foreach ( $user_ids as $user_id ) {
            $user = get_userdata( $user_id );
            if ( $user ) {
                $logins[ $user_id ] = (string) $user->user_login;
            }
        }
        return $logins;
    }
}
