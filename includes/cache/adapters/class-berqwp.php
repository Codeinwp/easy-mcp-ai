<?php

namespace Easy_MCP_AI\Cache\Adapters;

use Easy_MCP_AI\Cache\Cache_Adapter;
use Easy_MCP_AI\Cache\Layer_Result;
use Easy_MCP_AI\Cache\Purge_Request;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Berqwp extends Cache_Adapter {

    const PAGE_CACHE = 'BerqWP\\Cache\\PageCache';

    const LEGACY_CACHE = 'berqCache';

    const PAGE_CDN = 'BerqWP\\Integration\\Service\\PageCdn';

    const CLOUDFLARE_OPTION = 'berqwp_cf_creden';

    public function id(): string {
        return 'berqwp';
    }

    public function label(): string {
        return 'BerqWP';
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
        return $this->calls()->defined( 'BERQWP_VERSION' ) && '' !== $this->cache_class();
    }

    public function also_clears( Purge_Request $request ): array {
        $calls  = $this->calls();
        $object = $calls->using_ext_object_cache();
        $also   = array();
        if ( Purge_Request::SCOPE_SITE === $request->scope ) {
            if ( $this->cloudflare_saved() || $this->page_cdn_active() || $this->super_page_cache_present() ) {
                $also[] = self::ALSO_CDN;
            }
            if ( $object ) {
                $also[] = self::ALSO_OBJECT_CACHE;
            }
            return $also;
        }
        if ( $this->page_hook_empties_host_cache() ) {
            $also[] = self::ALSO_SITE;
        }
        if ( $this->super_page_cache_present() ) {
            $also[] = self::ALSO_CDN;
        }
        if ( $object && ( $this->wp_engine_present() || $this->pressable_present() || $this->godaddy_present() ) ) {
            $also[] = self::ALSO_OBJECT_CACHE;
        }
        return $also;
    }

    public function clears_layers( Purge_Request $request ): array {
        $layers = array();
        if ( $this->cloudflare_connected() || $this->page_cdn_active() ) {
            $layers[] = 'cloudflare';
        }
        if ( '' !== $this->calls()->server( 'HTTP_X_VARNISH' ) ) {
            $layers[] = 'varnish';
        }
        return $layers;
    }

    public function reaches_network( Purge_Request $request ): bool {
        return Purge_Request::SCOPE_SITE === $request->scope && $this->calls()->is_multisite();
    }

    public function noise_options(): array {
        return array( 'berqwp_recently_optimized', 'bwp_require_flush_cache' );
    }

    protected function purge_site( Purge_Request $request ): Layer_Result {
        $calls = $this->calls();
        $class = $this->cache_class();
        if ( ! $calls->method_exists( $class, 'getInstance' ) || ! $calls->method_exists( $class, 'delete_cache_files' ) ) {
            return $this->helper_missing( $class . '::getInstance()->delete_cache_files()' );
        }
        $calls->call( array( $calls->call( array( $class, 'getInstance' ) ), 'delete_cache_files' ) );
        return $this->sent( 'BerqWP deleted its cached pages and queued them to be built again in the background.' );
    }

    protected function purge_urls( Purge_Request $request ): Layer_Result {
        $calls = $this->calls();
        $class = $this->cache_class();
        if ( ! $calls->method_exists( $class, 'purge_page' ) ) {
            return $this->helper_missing( $class . '::purge_page()' );
        }
        foreach ( $request->urls as $url ) {
            $calls->call( array( $class, 'purge_page' ), array( $url ) );
        }
        return $this->sent( sprintf( 'BerqWP deleted its cached copies of %d URL(s).', count( $request->urls ) ) );
    }

    private function cache_class(): string {
        $calls = $this->calls();
        if ( $calls->class_exists( self::PAGE_CACHE ) ) {
            return self::PAGE_CACHE;
        }
        return $calls->class_exists( self::LEGACY_CACHE ) ? self::LEGACY_CACHE : '';
    }

    private function cloudflare_saved(): bool {
        return ! empty( $this->calls()->get_option( self::CLOUDFLARE_OPTION ) );
    }

    private function cloudflare_connected(): bool {
        $saved = $this->calls()->get_option( self::CLOUDFLARE_OPTION );
        return is_array( $saved ) && ! empty( $saved['apitoken'] ) && ! empty( $saved['zoneid'] );
    }

    private function page_cdn_active(): bool {
        $calls = $this->calls();
        return $calls->method_exists( self::PAGE_CDN, 'active' ) && true === $calls->call( array( self::PAGE_CDN, 'active' ) );
    }

    private function page_hook_empties_host_cache(): bool {
        return $this->calls()->class_exists( 'Nginx_Helper' ) || $this->wp_engine_present() || $this->pressable_present() || $this->super_page_cache_present();
    }

    private function super_page_cache_present(): bool {
        $calls = $this->calls();
        return $calls->class_exists( 'SW_CLOUDFLARE_PAGECACHE' ) && null !== $calls->global_value( 'sw_cloudflare_pagecache' );
    }

    private function wp_engine_present(): bool {
        return $this->calls()->class_exists( 'WpeCommon' );
    }

    private function pressable_present(): bool {
        $calls = $this->calls();
        return $calls->has_server( 'PRESSABLE_PROXIED_REQUEST' ) || false !== strpos( $calls->host_name(), 'atomicsites.net' );
    }

    private function godaddy_present(): bool {
        $calls = $this->calls();
        return $calls->method_exists( 'WPaas\\Plugin', 'vip' ) && '' !== (string) $calls->call( array( 'WPaas\\Plugin', 'vip' ) );
    }
}
