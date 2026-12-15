<?php

namespace Easy_MCP_AI\Provider_IPs;

use Easy_MCP_AI\Config;
use Easy_MCP_AI\Feed_Request;
use Easy_MCP_AI\Skills\Skill_Trust;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Sync {

    const HOOK = 'easy_mcp_ai_provider_ips_fetch';

    const FILTER = 'easy_mcp_ai_provider_ips_sync';

    const OPTION_LIST = 'easy_mcp_ai_provider_ips_list';

    const OPTION_STATE = 'easy_mcp_ai_provider_ips_state';

    const BASE_URL = 'https://app.easymcpai.com/provider-ips';

    const BASE_URL_FILTER = 'easy_mcp_ai_provider_ips_base_url';

    const AGENT = 'EasyMCPAI-ProviderIPs';

    const LIST_MAX_BYTES = 262144;

    const MIN_INTERVAL = 72000;

    public static function switched_off_by(): string {
        if ( true !== Config::get( 'provider_ips_sync' ) ) {
            $source = Config::source( 'provider_ips_sync' );
            return '' === $source ? 'option' : $source;
        }
        return true === \apply_filters( self::FILTER, true ) ? '' : 'filter';
    }

    public static function recurring(): bool {
        return Ranges::in_use() && '' === self::switched_off_by();
    }

    public static function arm(): bool {
        if ( ! self::recurring() ) {
            return false;
        }
        if ( false === \wp_next_scheduled( self::HOOK ) ) {
            \wp_schedule_event( time(), 'daily', self::HOOK );
        }
        return true;
    }

    public static function run(): string {
        if ( ! self::recurring() ) {
            \wp_clear_scheduled_hook( self::HOOK );
            return 'disabled';
        }
        $state = self::state();
        if ( isset( $state['last_check'] ) && time() - $state['last_check'] < self::MIN_INTERVAL ) {
            return 'recent';
        }
        return self::refresh();
    }

    public static function refresh(): string {
        $state = self::state( true );
        $held  = self::held( $state, true );
        $base  = self::base_url();
        $sig   = Feed_Request::get( $base . '/v1/list.sig', Skill_Trust::SIGNATURE_MAX_BYTES, self::AGENT );
        if ( ! $sig['ok'] ) {
            return self::finish( $sig['error'], array( $sig['detail'] ) );
        }
        $file = json_decode( $sig['body'], true );
        if ( ! is_array( $file ) || ! isset( $file['serial'] ) || ! is_int( $file['serial'] ) || $file['serial'] < 1 ) {
            return self::finish( 'malformed' );
        }
        if ( null !== $held && $file['serial'] <= $held['serial'] ) {
            return self::finish( 'up_to_date' );
        }

        $body = Feed_Request::get( $base . '/v1/lists/' . $file['serial'] . '/list.json', self::LIST_MAX_BYTES, self::AGENT );
        if ( ! $body['ok'] ) {
            return self::finish( $body['error'], array( $body['detail'] ) );
        }
        $result = Verifier::verify(
            $body['body'],
            $file,
            Skill_Trust::roots(),
            time(),
            isset( $state['serial'] ) ? $state['serial'] : null,
            isset( $state['revocations_issued'] ) ? $state['revocations_issued'] : null
        );
        if ( ! $result['ok'] ) {
            return self::finish( 'refused', $result['reasons'] );
        }
        return self::store( $result );
    }

    private static function store( array $result ): string {
        $serial = $result['list']['serial'];
        $state  = self::state( true );
        $held   = self::held( $state, true );
        if ( null !== $held && $held['serial'] >= $serial ) {
            return self::finish( 'up_to_date' );
        }
        if ( isset( $state['serial'] ) && $state['serial'] > $serial ) {
            return self::finish( 'refused', array( 'rollback' ) );
        }
        if ( isset( $state['revocations_issued'] ) && $state['revocations_issued'] > $result['revocations_issued'] ) {
            return self::finish( 'refused', array( 'revocations_rollback' ) );
        }
        if ( isset( $state['revoked'] ) && in_array( $result['public_key'], $state['revoked'], true ) ) {
            return self::finish( 'refused', array( 'key_revoked' ) );
        }

        $revocations = array(
            'revocations_issued' => $result['revocations_issued'],
            'revoked'            => $result['revoked'],
        );
        $record      = array(
            'list'       => $result['list'],
            'public_key' => $result['public_key'],
        );
        \update_option( self::OPTION_LIST, $record, false );
        $landed = Config::read_uncached( self::OPTION_LIST ) === $record;
        Ranges::reset();
        if ( ! $landed ) {
            return self::finish( 'store_failed', array(), $revocations );
        }
        return self::finish(
            'updated',
            array(),
            $revocations + array(
                'serial'       => $serial,
                'last_success' => time(),
            )
        );
    }

    public static function stored(): ?array {
        return self::held( self::state() );
    }

    private static function held( array $state, bool $fresh = false ): ?array {
        $record = $fresh ? Config::read_uncached( self::OPTION_LIST ) : \get_option( self::OPTION_LIST, null );
        if ( ! is_array( $record ) || ! isset( $record['list'], $record['public_key'] ) || ! is_string( $record['public_key'] ) || '' === $record['public_key'] ) {
            return null;
        }
        if ( isset( $state['revoked'] ) && in_array( $record['public_key'], $state['revoked'], true ) ) {
            return null;
        }
        return Ranges::parse( $record['list'] );
    }

    public static function state( bool $fresh = false ): array {
        $raw   = $fresh ? Config::read_uncached( self::OPTION_STATE ) : \get_option( self::OPTION_STATE, null );
        $raw   = is_array( $raw ) ? $raw : array();
        $now   = time();
        $state = array();
        foreach ( array( 'serial', 'revocations_issued', 'last_check', 'last_success' ) as $key ) {
            $is_time = 0 === strpos( $key, 'last_' );
            if ( isset( $raw[ $key ] ) && is_int( $raw[ $key ] ) && $raw[ $key ] >= 0 && ( ! $is_time || $raw[ $key ] <= $now ) ) {
                $state[ $key ] = $raw[ $key ];
            }
        }
        foreach ( array( 'revoked', 'last_reasons' ) as $key ) {
            if ( isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ) {
                $state[ $key ] = array_values( array_filter( $raw[ $key ], 'is_string' ) );
            }
        }
        if ( isset( $raw['last_result'] ) && is_string( $raw['last_result'] ) ) {
            $state['last_result'] = $raw['last_result'];
        }
        return $state;
    }

    public static function base_url(): string {
        $url = \apply_filters( self::BASE_URL_FILTER, self::BASE_URL );
        if ( ! is_string( $url ) || 0 !== strpos( $url, 'https://' ) || false !== strpos( $url, '?' ) || false !== strpos( $url, '#' ) ) {
            return self::BASE_URL;
        }
        return rtrim( $url, '/' );
    }

    public static function list_url(): string {
        return self::base_url() . '/v1/list.json';
    }

    private static function finish( string $result, array $reasons = array(), array $fields = array() ): string {
        $state = self::state( true );
        if ( isset( $fields['revocations_issued'], $state['revocations_issued'] ) && $state['revocations_issued'] > $fields['revocations_issued'] ) {
            unset( $fields['revocations_issued'], $fields['revoked'] );
        }
        $state                 = array_merge( $state, $fields );
        $state['last_check']   = time();
        $state['last_result']  = $result;
        $state['last_reasons'] = array_values( array_filter( $reasons, 'strlen' ) );
        \update_option( self::OPTION_STATE, $state, false );
        return $result;
    }
}
