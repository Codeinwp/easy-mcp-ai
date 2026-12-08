<?php

namespace Easy_MCP_AI\Cache\Adapters;

use Easy_MCP_AI\Cache\Cache_Adapter;
use Easy_MCP_AI\Cache\Layer_Result;
use Easy_MCP_AI\Cache\Purge_Request;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Clp_Varnish_Cache extends Cache_Adapter {

    const SETTINGS_FILE = '/.varnish-cache/settings.json';

    public function id(): string {
        return 'clp-varnish-cache';
    }

    public function label(): string {
        return 'CloudPanel Varnish Cache';
    }

    public function kind(): string {
        return self::KIND_PROXY;
    }

    public function tier(): int {
        return self::TIER_PROXY;
    }

    public function is_present(): bool {
        return $this->calls()->defined( 'CLP_VARNISH_VERSION' );
    }

    public function reaches_network( Purge_Request $request ): bool {
        return true;
    }

    protected function purge_site( Purge_Request $request ): Layer_Result {
        $settings = $this->settings();
        $server   = $settings['server'] ?? '';
        if ( ! is_string( $server ) || '' === $server ) {
            return $this->skip( 'not_deliverable', 'CloudPanel\'s Varnish settings file for this site could not be read or names no server, so nothing was sent.' );
        }
        $purges = array( 'host' => array( 'Host' => (string) \wp_parse_url( (string) \home_url(), PHP_URL_HOST ) ) );
        $prefix = $settings['cacheTagPrefix'] ?? '';
        if ( is_string( $prefix ) && '' !== $prefix ) {
            $purges['cache tag'] = array( 'X-Cache-Tags' => $prefix );
        }
        foreach ( $purges as $by => $headers ) {
            $refused = $this->refused( $server, $headers );
            if ( '' !== $refused ) {
                return $this->layer( Layer_Result::FAILED, array( 'detail' => sprintf( 'CloudPanel\'s Varnish server did not accept the purge by %s: %s.', $by, $refused ) ) );
            }
        }
        return $this->sent( 'CloudPanel\'s Varnish server accepted the purge of every page of this site.' );
    }

    private function settings(): array {
        $calls    = $this->calls();
        $file     = rtrim( (string) $calls->call( 'getenv', array( 'HOME' ) ), '/' ) . self::SETTINGS_FILE;
        $settings = json_decode( $calls->read_file( $file ), true );
        return is_array( $settings ) ? $settings : array();
    }

    private function refused( string $server, array $headers ): string {
        $response = $this->calls()->call(
            'wp_remote_request',
            array(
                'http://' . $server,
                array(
                    'method'  => 'PURGE',
                    'headers' => $headers,
                ),
            )
        );
        if ( $response instanceof \WP_Error ) {
            return $response->get_error_message();
        }
        $code = is_array( $response ) ? (int) ( $response['response']['code'] ?? 0 ) : 0;
        return 200 === $code ? '' : sprintf( 'it answered HTTP %d', $code );
    }
}
