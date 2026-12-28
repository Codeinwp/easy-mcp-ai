<?php

namespace Easy_MCP_AI\Tools\SiteGuard;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Lockouts extends Base_Tool {

    use SiteGuard_Tool;

    const MAX_LIMIT = 200;

    const DEFAULT_LIMIT = 50;

    public function get_name() {
        return 'wp_siteguard_list_lockouts';
    }

    public function get_description() {
        return 'Lists the IP addresses SiteGuard keeps from logging in now, after too many failed logins, newest first. Use it when somebody cannot log in. Optional: `ip`, `limit` 1-200 (default 50), `offset` (the previous reply\'s next_offset). Returns { lockouts: [{ ip, failed_logins, since, until (UTC) }], next_offset (null on the last page), login_lock_on (false: SiteGuard locks no address), locked_for_seconds }. A lock is short, a minute by default, and one that ended is not listed'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_siteguard_list_logins' ) ? '; wp_siteguard_list_logins with result "locked" shows the logins that set off a lock or were refused by one' : '' )
            . '. Requires the SiteGuard WP Plugin active and an administrator; not on a network, which SiteGuard does not support.';
    }

    public function get_covers(): string {
        return 'locked out, cannot log in, login lock, blocked IP addresses';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'ip' => array(
                    'type'        => 'string',
                    'description' => 'Only the lockout of this IP address.',
                ),
            ) + self::limit_properties( self::DEFAULT_LIMIT, self::MAX_LIMIT ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        $ip     = self::ip_argument( $arguments );
        $limit  = self::number_argument( $arguments, 'limit', self::DEFAULT_LIMIT, 1, self::MAX_LIMIT );
        $offset = self::number_argument( $arguments, 'offset', 0, 0 );
        self::require_siteguard();

        $on       = self::is_on( 'loginlock_enable' );
        $lasts    = (int) self::setting( 'loginlock_locksec' );
        $lockouts = array();
        if ( $on ) {
            $where  = '`status` = %d AND `last_login_time` >= %s';
            $values = array( (int) constant( 'SITEGUARD_LOGIN_LOCKED' ), self::clock_before( time(), $lasts ) );
            if ( '' !== $ip ) {
                $where   .= ' AND INET6_ATON(`ip_address`) = INET6_ATON(%s)';
                $values[] = $ip;
            }
            $rows = self::rows(
                'SITEGUARD_TABLE_LOGIN',
                "SELECT `ip_address`, `count`, `last_login_time` FROM {table} WHERE {$where} ORDER BY `last_login_time` DESC, `ip_address` LIMIT %d OFFSET %d",
                array_merge( $values, array( $limit + 1, $offset ) )
            );
            foreach ( $rows as $row ) {
                $since      = self::site_time( $row['last_login_time'] );
                $lockouts[] = array(
                    'ip'            => (string) $row['ip_address'],
                    'failed_logins' => (int) $row['count'],
                    'since'         => self::iso( $since ),
                    'until'         => self::iso( $since + $lasts ),
                );
            }
        }
        return self::page(
            array(
                'login_lock_on'      => $on,
                'locked_for_seconds' => $lasts,
            ),
            'lockouts',
            $lockouts,
            $limit,
            $offset
        );
    }
}
