<?php

namespace Easy_MCP_AI\Provider_IPs;

use Easy_MCP_AI\Admin\Settings_Validator;
use Easy_MCP_AI\Client_IP;
use Easy_MCP_AI\Config;
use Easy_MCP_AI\OAuth\Client_Metadata;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Ranges {

    const FORMAT = 1;

    const PROVIDERS = array(
        'anthropic' => 'Claude',
        'openai'    => 'ChatGPT',
    );

    const OPTION_ALLOW = 'easy_mcp_ai_ip_whitelist_allow_providers';

    const MIN_IPV4_PREFIX = 16;
    const MIN_IPV6_PREFIX = 32;

    const MAX_PREFIXES = 2000;

    const CREATED_FORMAT = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z\z/';

    const BUNDLED = 'assets/provider-ips/list.json';

    private static $current = null;

    private static $bundled_file = null;

    public static function allowed(): bool {
        return true === Config::get( self::OPTION_ALLOW );
    }

    public static function in_use(): bool {
        $whitelist = Config::get( 'easy_mcp_ai_ip_whitelist', '' );
        return self::allowed() && is_string( $whitelist ) && '' !== trim( $whitelist );
    }

    public static function matches( string $ip ): bool {
        if ( ! Client_Metadata::is_public_ip( $ip ) ) {
            return false;
        }
        foreach ( self::current()['providers'] as $prefixes ) {
            if ( Client_IP::matches_any( $ip, $prefixes ) ) {
                return true;
            }
        }
        return false;
    }

    public static function current(): array {
        if ( null !== self::$current ) {
            return self::$current;
        }
        $bundled = self::bundled();
        $synced  = Sync::stored();
        if ( null !== $synced && ( null === $bundled || $synced['serial'] >= $bundled['serial'] ) ) {
            self::$current = $synced + array( 'source' => 'synced' );
        } elseif ( null !== $bundled ) {
            self::$current = $bundled + array( 'source' => 'bundled' );
        } else {
            self::$current = array(
                'serial'    => 0,
                'created'   => 0,
                'source'    => 'bundled',
                'providers' => array(),
            );
        }
        return self::$current;
    }

    public static function reset(): void {
        self::$current = null;
    }

    public static function parse( $list ): ?array {
        if ( ! is_array( $list ) || ! isset( $list['format'], $list['serial'], $list['created'], $list['providers'] )
            || self::FORMAT !== $list['format'] || ! is_int( $list['serial'] ) || $list['serial'] < 0
            || ! is_string( $list['created'] ) || ! is_array( $list['providers'] ) ) {
            return null;
        }
        $created = 1 === preg_match( self::CREATED_FORMAT, $list['created'] ) ? strtotime( $list['created'] ) : false;
        if ( false === $created || $created < 1 ) {
            return null;
        }
        $providers = array();
        foreach ( array_keys( self::PROVIDERS ) as $id ) {
            $row      = isset( $list['providers'][ $id ] ) ? $list['providers'][ $id ] : null;
            $prefixes = is_array( $row ) && isset( $row['prefixes'] ) ? $row['prefixes'] : null;
            if ( ! is_array( $prefixes ) || array() === $prefixes || array_values( $prefixes ) !== $prefixes || count( $prefixes ) > self::MAX_PREFIXES ) {
                return null;
            }
            foreach ( $prefixes as $prefix ) {
                if ( ! self::is_within_limit( $prefix ) ) {
                    return null;
                }
            }
            $providers[ $id ] = $prefixes;
        }
        return array(
            'serial'    => $list['serial'],
            'created'   => $created,
            'providers' => $providers,
        );
    }

    private static function is_within_limit( $prefix ): bool {
        if ( ! is_string( $prefix ) || ! Settings_Validator::is_valid_cidr( $prefix ) ) {
            return false;
        }
        list( $address, $bits ) = explode( '/', $prefix, 2 );
        if ( false === strpos( $address, ':' ) ) {
            return (int) $bits >= self::MIN_IPV4_PREFIX;
        }
        return (int) $bits >= self::MIN_IPV6_PREFIX && 0x20 === ( ord( (string) inet_pton( $address ) ) & 0xE0 );
    }

    private static function bundled(): ?array {
        $file = null !== self::$bundled_file ? self::$bundled_file : ( defined( 'EASY_MCP_AI_PLUGIN_DIR' ) ? EASY_MCP_AI_PLUGIN_DIR . self::BUNDLED : '' );
        if ( '' === $file || ! is_readable( $file ) ) {
            return null;
        }
        return self::parse( json_decode( (string) file_get_contents( $file ), true ) );
    }
}
