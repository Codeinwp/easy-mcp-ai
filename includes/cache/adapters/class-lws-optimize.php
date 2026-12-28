<?php

namespace Easy_MCP_AI\Cache\Adapters;

use Easy_MCP_AI\Cache\Cache_Adapter;
use Easy_MCP_AI\Cache\Layer_Result;
use Easy_MCP_AI\Cache\Purge_Request;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Lws_Optimize extends Cache_Adapter {

    const HOST_ENGINES = array( 'varnish', 'litespeed' );

    public function id(): string {
        return 'lws-optimize';
    }

    public function label(): string {
        return 'LWS Optimize';
    }

    public function kind(): string {
        return self::KIND_PAGE;
    }

    public function tier(): int {
        return self::TIER_PAGE;
    }

    public function scopes(): array {
        if ( $this->calls()->get_option( 'lws_optimize_deactivate_temporarily' ) ) {
            return array( Purge_Request::SCOPE_SITE );
        }
        return array( Purge_Request::SCOPE_SITE, Purge_Request::SCOPE_URLS, Purge_Request::SCOPE_POSTS );
    }

    public function is_present(): bool {
        $calls = $this->calls();
        return $calls->defined( 'LWS_OP_UPLOADS' ) && $calls->class_exists( 'Lws\\Classes\\LwsOptimize' );
    }

    public function also_clears( Purge_Request $request ): array {
        if ( Purge_Request::SCOPE_SITE === $request->scope || null !== $this->url_purger() ) {
            return array();
        }
        return $this->host_cache_on() ? array( self::ALSO_SITE ) : array();
    }

    public function clears_layers( Purge_Request $request ): array {
        if ( Purge_Request::SCOPE_SITE !== $request->scope && null === $this->url_purger() ) {
            return array();
        }
        return 'varnish' === $this->host_engine() ? array( 'varnish' ) : array();
    }

    public function reaches_network( Purge_Request $request ): bool {
        return Purge_Request::SCOPE_SITE === $request->scope && $this->calls()->is_multisite();
    }

    public function clears_minified(): bool {
        return true;
    }

    public function noise_options(): array {
        return array( 'lws_optimize_sitemap_urls', 'lws_optimize_preload_is_ongoing', 'lws_optimize_cache_statistics' );
    }

    protected function purge_site( Purge_Request $request ): Layer_Result {
        if ( ! $this->calls()->has_action( 'lws_optimize_clear_all_cache' ) ) {
            return $this->helper_missing( 'lws_optimize_clear_all_cache action (LWS Optimize 3.3.8 and later)' );
        }
        $this->calls()->do_action( 'lws_optimize_clear_all_cache' );
        return $this->sent( 'LWS Optimize deleted its whole page cache with its combined CSS and JS files, reset OPcache and, when this site runs behind a host cache, asked it to empty itself.' );
    }

    protected function purge_urls( Purge_Request $request ): Layer_Result {
        $calls  = $this->calls();
        $purger = $this->url_purger();
        if ( null === $purger ) {
            if ( ! $calls->has_action( 'lws_optimize_clear_url_cache' ) ) {
                return $this->helper_missing( 'lws_optimize_clear_url_cache action (LWS Optimize 3.3.8 and later)' );
            }
            foreach ( $request->urls as $url ) {
                $calls->do_action( 'lws_optimize_clear_url_cache', $this->page_url( $url ) );
            }
            return $this->sent( sprintf( 'LWS Optimize deleted its stored copies of %d URL(s).', count( $request->urls ) ) );
        }
        $host = null;
        foreach ( $request->urls as $url ) {
            $url = $this->page_url( $url );
            $calls->call( array( $purger, 'lwsop_purge_url_files' ), array( $this->path_of( $url ) ) );
            $host = $calls->call( array( $purger, 'lwsop_purge_varnish_url' ), array( $url ) );
        }
        $detail = sprintf( 'LWS Optimize deleted its stored copies of %d URL(s)', count( $request->urls ) );
        if ( is_string( $host ) && '' !== $host ) {
            $detail .= sprintf( ' and sent a PURGE of each to the host\'s %s cache', $host );
        }
        return $this->sent( $detail . '.' );
    }

    private function page_url( string $url ): string {
        $path = $this->path_of( $url );
        if ( '/' === substr( $path, -1 ) || preg_match( '/\.(html|xml)/i', $path ) || '/' !== substr( (string) $this->calls()->get_option( 'permalink_structure', '' ), -1 ) ) {
            return $url;
        }
        return $url . '/';
    }

    private function url_purger() {
        $calls  = $this->calls();
        $purger = $calls->global_value( 'lws_optimize' );
        if ( ! is_object( $purger ) ) {
            return null;
        }
        return $calls->method_exists( $purger, 'lwsop_purge_url_files' ) && $calls->method_exists( $purger, 'lwsop_purge_varnish_url' ) ? $purger : null;
    }

    private function host_cache_on(): bool {
        return '' !== $this->host_engine() || 'on' === strtolower( trim( $this->calls()->env( 'lwscache' ) ) );
    }

    private function host_engine(): string {
        $calls  = $this->calls();
        $engine = $calls->server( 'HTTP_EDGE_CACHE_ENGINE' );
        return '1' === $calls->server( 'HTTP_X_CACHE_ENABLED' ) && in_array( $engine, self::HOST_ENGINES, true ) ? $engine : '';
    }
}
