<?php

namespace Easy_MCP_AI\Cache;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Unmanaged_Layers {

    const LAYERS = array(
        'cloudflare' => array(
            'label'     => 'Cloudflare',
            'headers'   => array( 'HTTP_CF_RAY', 'HTTP_CF_CONNECTING_IP' ),
            'responses' => array(),
            'purged_by' => array( 'cloudflare', 'super-page-cache', 'wp-fastest-cache', 'w3-total-cache', 'kinsta', 'wp-engine', 'bigscoots' ),
            'where'     => 'The Cloudflare dashboard (Caching > Configuration > Purge Cache). It matters only if APO or a Cache Rule caches HTML; by default Cloudflare does not cache HTML.',
        ),
        'sucuri'     => array(
            'label'     => 'Sucuri firewall',
            'headers'   => array( 'HTTP_X_SUCURI_CLIENTIP' ),
            'responses' => array(),
            'purged_by' => array(),
            'where'     => 'The Sucuri dashboard, or the Sucuri plugin\'s Firewall (WAF) page.',
        ),
        'varnish'    => array(
            'label'     => 'Varnish',
            'headers'   => array( 'HTTP_X_VARNISH' ),
            'responses' => array( 'x-varnish', 'x-varnish-cache' ),
            'purged_by' => array( 'proxy-cache-purge', 'clp-varnish-cache', 'breeze', 'wp-fastest-cache', 'w3-total-cache', 'wp-rocket', 'nginx-helper', 'wp-engine', 'godaddy' ),
            'where'     => 'The hosting panel\'s cache tools, or a Varnish purge plugin such as Proxy Cache Purge.',
        ),
        'proxy'      => array(
            'label'     => 'Nginx or proxy page cache',
            'headers'   => array(),
            'responses' => array( 'x-proxy-cache', 'x-fastcgi-cache', 'x-nginx-cache', 'x-cache-status', 'x-srcache-fetch-status' ),
            'purged_by' => array( 'nginx-helper', 'proxy-cache-purge', 'sg-cachepress', 'kinsta', 'spinupwp', 'flywp', 'pressidium', 'pressable', 'godaddy', 'wp-engine', 'bigscoots' ),
            'where'     => 'The hosting panel\'s cache tools, or a purge plugin for the server\'s cache such as Nginx Helper or Proxy Cache Purge.',
        ),
        'fastly'     => array(
            'label'     => 'Fastly',
            'headers'   => array( 'HTTP_FASTLY_CLIENT_IP' ),
            'responses' => array(),
            'purged_by' => array(),
            'where'     => 'The Fastly dashboard, or the Fastly WordPress plugin.',
        ),
        'bunny'      => array(
            'label'     => 'bunny.net',
            'headers'   => array( 'HTTP_CDN_PULLZONEID', 'HTTP_CDN_REQUESTID' ),
            'responses' => array(),
            'purged_by' => array(),
            'where'     => 'The bunny.net dashboard (Pull Zone > Purge Cache).',
        ),
    );

    public static function response_headers(): array {
        $names = array();
        foreach ( self::LAYERS as $layer ) {
            $names = array_merge( $names, $layer['responses'] );
        }
        return array_values( array_unique( $names ) );
    }

    public static function detect( Vendor_Calls $calls, array $layers, array $responses = array() ): array {
        $handled = self::handled( $layers );
        $found   = array();
        foreach ( self::LAYERS as $id => $layer ) {
            $evidence = self::evidence( $calls, $layer['headers'] );
            if ( '' === $evidence ) {
                $evidence = self::response_evidence( $responses, $layer['responses'] );
            }
            if ( '' === $evidence || isset( $handled[ $id ] ) || array() !== array_intersect( $layer['purged_by'], array_keys( $handled ) ) ) {
                continue;
            }
            $found[] = array(
                'id'       => $id,
                'label'    => $layer['label'],
                'evidence' => $evidence,
                'where'    => $layer['where'],
                'detail'   => sprintf( '%s sits in front of this site and nothing in WordPress cleared it in this call. Only the site owner can clear it.', $layer['label'] ),
            );
        }
        return $found;
    }

    private static function handled( array $layers ): array {
        $handled = array();
        foreach ( $layers as $layer ) {
            if ( ! in_array( $layer->status(), array( Layer_Result::CLEARED, Layer_Result::QUEUED, Layer_Result::WOULD_CLEAR ), true ) ) {
                continue;
            }
            $handled[ $layer->id() ] = true;
            $also                    = $layer->get( 'also_cleared' );
            foreach ( is_array( $also ) ? $also : array() as $other ) {
                $handled[ $other ] = true;
            }
        }
        return $handled;
    }

    private static function evidence( Vendor_Calls $calls, array $headers ): string {
        foreach ( $headers as $key ) {
            if ( '' !== $calls->server( $key ) ) {
                return str_replace( '_', '-', substr( $key, 5 ) ) . ' header on this request';
            }
        }
        return '';
    }

    private static function response_evidence( array $responses, array $names ): string {
        foreach ( $names as $name ) {
            if ( isset( $responses[ $name ] ) ) {
                return sprintf( '%s: %s on this site\'s page', $name, $responses[ $name ] );
            }
        }
        return '';
    }
}
