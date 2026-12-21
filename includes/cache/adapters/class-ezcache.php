<?php

namespace Easy_MCP_AI\Cache\Adapters;

use Easy_MCP_AI\Cache\Cache_Adapter;
use Easy_MCP_AI\Cache\Layer_Result;
use Easy_MCP_AI\Cache\Purge_Request;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Ezcache extends Cache_Adapter {

    const CACHE = 'Upress\\EzCache\\Cache';

    const SETTINGS = 'Upress\\EzCache\\Settings';

    const VARNISH_FILTER = 'ezcache_should_purge_varnish';

    const PURGE_HOST_FILTER = 'ezcache_varnish_purge_host';

    private $varnish_read = null;

    private $purge_hosts = array();

    public function id(): string {
        return 'ezcache';
    }

    public function label(): string {
        return 'ezCache';
    }

    public function kind(): string {
        return self::KIND_PAGE;
    }

    public function tier(): int {
        return self::TIER_PAGE;
    }

    public function scopes(): array {
        return array( Purge_Request::SCOPE_SITE, Purge_Request::SCOPE_URLS, Purge_Request::SCOPE_POSTS );
    }

    public function is_present(): bool {
        $calls = $this->calls();
        return $calls->defined( 'EZCACHE_VERSION' ) && $calls->class_exists( self::CACHE, false );
    }

    public function reaches_network( Purge_Request $request ): bool {
        return Purge_Request::SCOPE_SITE === $request->scope;
    }

    protected function purge_site( Purge_Request $request ): Layer_Result {
        $this->purge_hosts = array();
        return $this->confirm_purge(
            $request,
            'varnish',
            '/.*',
            function (): array {
                return $this->purge_hosts;
            },
            function () use ( $request ): Layer_Result {
                return $this->send_site( $request );
            }
        );
    }

    private function send_site( Purge_Request $request ): Layer_Result {
        $cache = $this->cache();
        if ( null === $cache || ! $this->calls()->method_exists( $cache, 'clear_cache' ) ) {
            return $this->helper_missing( 'Cache::instance()->clear_cache()' );
        }
        $varnish            = array() !== $this->clears_layers( $request );
        $this->varnish_read = null;
        $calls  = $this->calls();
        $record = function ( $host ) {
            if ( is_string( $host ) ) {
                $this->purge_hosts[] = $host;
            }
            return $host;
        };
        $calls->add_filter( self::PURGE_HOST_FILTER, $record, PHP_INT_MAX );
        try {
            $this->with_varnish(
                $varnish,
                function () use ( $cache ): void {
                    $this->calls()->call( array( $cache, 'clear_cache' ) );
                }
            );
        } finally {
            $calls->remove_filter( self::PURGE_HOST_FILTER, $record, PHP_INT_MAX );
        }
        return $this->sent( 'ezCache cleared its whole page cache.' );
    }

    public function clears_layers( Purge_Request $request ): array {
        if ( Purge_Request::SCOPE_SITE !== $request->scope ) {
            return array();
        }
        if ( null === $this->varnish_read || $this->varnish_read[0] !== $request ) {
            $this->varnish_read = array( $request, $this->purges_varnish() );
        }
        return $this->varnish_read[1] ? array( 'varnish' ) : array();
    }

    protected function purge_urls( Purge_Request $request ): Layer_Result {
        $cache = $this->cache();
        if ( null === $cache || ! $this->calls()->method_exists( $cache, 'clear_cache_url' ) ) {
            return $this->helper_missing( 'Cache::instance()->clear_cache_url()' );
        }
        $this->with_varnish(
            false,
            function () use ( $cache, $request ): void {
                foreach ( $request->urls as $url ) {
                    $this->calls()->call( array( $cache, 'clear_cache_url' ), array( $url ) );
                }
            }
        );
        return $this->sent( sprintf( 'ezCache cleared %d page(s).%s', count( $request->urls ), $this->varnish_note() ) );
    }

    protected function purge_posts( Purge_Request $request ): Layer_Result {
        $cache = $this->cache();
        foreach ( array( 'clear_cache_single', 'clear_cache_url' ) as $method ) {
            if ( null === $cache || ! $this->calls()->method_exists( $cache, $method ) ) {
                return $this->helper_missing( 'Cache::instance()->' . $method . '()' );
            }
        }
        $this->with_varnish(
            false,
            function () use ( $cache, $request ): void {
                foreach ( $request->post_ids as $post_id ) {
                    $this->calls()->call( array( $cache, 'clear_cache_single' ), array( $post_id ) );
                }
                foreach ( $request->urls as $url ) {
                    $this->calls()->call( array( $cache, 'clear_cache_url' ), array( $url ) );
                }
            }
        );
        return $this->sent( sprintf( 'ezCache cleared %d post(s) and %d page(s).%s', count( $request->post_ids ), count( $request->urls ), $this->varnish_note() ) );
    }

    private function with_varnish( bool $send, callable $clear ): void {
        $calls = $this->calls();
        $answer = static function () use ( $send ): bool {
            return $send;
        };
        $calls->add_filter( self::VARNISH_FILTER, $answer, PHP_INT_MAX );
        try {
            $clear();
        } finally {
            $calls->remove_filter( self::VARNISH_FILTER, $answer, PHP_INT_MAX );
        }
    }

    private function varnish_note(): string {
        return $this->purges_varnish() ? ' Its Varnish PURGE empties the whole Varnish, so it was not sent; scope "site" sends it.' : '';
    }

    private function purges_varnish(): bool {
        $calls    = $this->calls();
        $settings = $calls->method_exists( self::SETTINGS, 'get_settings' ) ? $calls->call( array( self::SETTINGS, 'get_settings' ) ) : null;
        $enabled  = ! is_object( $settings ) || ! isset( $settings->enable_varnish_purge ) || ! empty( $settings->enable_varnish_purge );
        return (bool) $calls->apply_filters( self::VARNISH_FILTER, $enabled );
    }

    private function cache(): ?object {
        if ( ! $this->calls()->method_exists( self::CACHE, 'instance' ) ) {
            return null;
        }
        $cache = $this->calls()->call( array( self::CACHE, 'instance' ) );
        return is_object( $cache ) ? $cache : null;
    }
}
