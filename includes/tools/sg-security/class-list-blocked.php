<?php

namespace Easy_MCP_AI\Tools\SG_Security;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Blocked extends Base_Tool {

    use SG_Security_Tool;

    const LOCKOUT = 'login_lockout';
    const IP      = 'blocked_ip';
    const USER    = 'blocked_user';

    const MAX_LIMIT = 200;

    const DEFAULT_LIMIT = 50;

    public function get_name() {
        return 'wp_sgs_list_blocked';
    }

    public function get_description() {
        return 'Lists who SiteGround Security keeps out now: addresses locked out of the login page after failed logins ("login_lockout"), addresses blocked from the whole site ("blocked_ip"), and accounts blocked by an administrator, which made them Subscribers ("blocked_user"). Lockouts that have ended are left out. Use it when somebody cannot log in. Optional: `kind`, `ip`, `limit` 1-200 (default 50), `offset` (the previous reply\'s next_offset). Returns { blocked: [{ kind, ip, user_id, user, failed_logins, since (null for a lockout: SiteGround Security keeps only its end), until (UTC; null for a block that does not end) }], next_offset (null on the last page), failed_logins_before_lockout (null: SiteGround Security locks no address out), allowed_ips_only (true: only the addresses allowed in its settings reach the login page, whoever is blocked) }. Requires SiteGround Security active and an administrator.';
    }

    public function get_covers(): string {
        return 'locked out, cannot log in, blocked IP addresses, login lockouts, blocked users';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'kind' => array(
                    'type'        => 'string',
                    'enum'        => array( self::LOCKOUT, self::IP, self::USER ),
                    'description' => 'Only this kind of block.',
                ),
                'ip'   => array(
                    'type'        => 'string',
                    'description' => 'Only blocks of this IP address.',
                ),
            ) + self::limit_properties( self::DEFAULT_LIMIT, self::MAX_LIMIT ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        $kind   = $this->choice_argument( $arguments, 'kind', array( self::LOCKOUT, self::IP, self::USER ), '' );
        $ip     = self::ip_argument( $arguments );
        $limit  = self::number_argument( $arguments, 'limit', self::DEFAULT_LIMIT, 1, self::MAX_LIMIT );
        $offset = self::number_argument( $arguments, 'offset', 0, 0 );
        self::require_sg_security();

        $blocked = array_merge(
            in_array( $kind, array( '', self::LOCKOUT ), true ) ? self::lockouts() : array(),
            self::LOCKOUT === $kind ? array() : self::blocks()
        );
        $blocked = array_filter(
            $blocked,
            static function ( array $block ) use ( $kind, $ip ): bool {
                return ( '' === $kind || $kind === $block['kind'] ) && ( '' === $ip || $ip === self::canonical_ip( (string) $block['ip'] ) );
            }
        );
        return self::page(
            array(
                'failed_logins_before_lockout' => self::login_limit(),
                'allowed_ips_only'             => ! empty( get_option( 'sg_login_access', array() ) ),
            ),
            'blocked',
            array_slice( array_values( $blocked ), $offset, $limit + 1 ),
            $limit,
            $offset
        );
    }

    private static function lockouts(): array {
        $stored = get_option( 'sg_security_unsuccessful_login', array() );
        if ( null === self::login_limit() || ! is_array( $stored ) ) {
            return array();
        }
        $ends = array();
        foreach ( $stored as $ip => $attempts ) {
            if ( is_array( $attempts ) && (int) ( $attempts['timestamp'] ?? 0 ) > time() ) {
                $ends[ $ip ] = (int) $attempts['timestamp'];
            }
        }
        arsort( $ends );
        $lockouts = array();
        foreach ( $ends as $ip => $end ) {
            $lockouts[] = array(
                'kind'          => self::LOCKOUT,
                'ip'            => (string) $ip,
                'user_id'       => null,
                'user'          => null,
                'failed_logins' => (int) ( $stored[ $ip ]['attempts'] ?? 0 ),
                'since'         => null,
                'until'         => self::iso( $end ),
            );
        }
        return $lockouts;
    }

    private static function blocks(): array {
        $rows   = self::rows( 'SELECT `ip`, `user_id`, `blocked_on` FROM {visitors} WHERE `block` = 1 ORDER BY `user_id` > 0, `blocked_on` DESC, `id` DESC' );
        $logins = self::logins( array_map( 'intval', array_column( $rows, 'user_id' ) ) );
        $blocks = array();
        foreach ( $rows as $row ) {
            $user_id  = (int) $row['user_id'];
            $blocks[] = array(
                'kind'          => $user_id > 0 ? self::USER : self::IP,
                'ip'            => $user_id > 0 ? null : (string) $row['ip'],
                'user_id'       => $user_id > 0 ? $user_id : null,
                'user'          => $logins[ $user_id ] ?? null,
                'failed_logins' => null,
                'since'         => self::iso( $row['blocked_on'] ),
                'until'         => null,
            );
        }
        return $blocks;
    }
}
