<?php

namespace Easy_MCP_AI\Cache\Adapters;

use Easy_MCP_AI\Cache\Cache_Adapter;
use Easy_MCP_AI\Cache\Layer_Result;
use Easy_MCP_AI\Cache\Purge_Request;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Wp_Optimize extends Cache_Adapter {

    const PAGE_CACHE = 'WPO_Page_Cache';

    const MINIFY_CACHE = 'WP_Optimize_Minify_Cache_Functions';

    public function id(): string {
        return 'wp-optimize';
    }

    public function label(): string {
        return 'WP-Optimize';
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
        return $calls->defined( 'WPO_VERSION' ) && $calls->class_exists( self::PAGE_CACHE, false );
    }

    public function reaches_network( Purge_Request $request ): bool {
        return Purge_Request::SCOPE_SITE === $request->scope;
    }

    public function clears_minified(): bool {
        $calls  = $this->calls();
        $config = $this->minify_config();
        if ( null === $config || ! $calls->defined( 'WP_OPTIMIZE_MINIFY_DIR' ) || ! $calls->class_exists( self::MINIFY_CACHE, false ) ) {
            return false;
        }
        foreach ( array( 'cache_increment', 'purge', 'purge_temp_files', 'purge_old' ) as $method ) {
            if ( ! $calls->method_exists( self::MINIFY_CACHE, $method ) ) {
                return false;
            }
        }
        return true === $calls->call( array( $config, 'is_enabled' ) )
            && $calls->method_exists( 'WP_Optimize_Utils', 'current_user_can_purge_cache' )
            && true === $calls->call( array( 'WP_Optimize_Utils', 'current_user_can_purge_cache' ) );
    }

    protected function purge_site( Purge_Request $request ): Layer_Result {
        $cache = $this->page_cache();
        if ( null === $cache || ! $this->calls()->method_exists( $cache, 'purge' ) ) {
            return $this->helper_missing( 'WPO_Page_Cache::instance()->purge()' );
        }
        if ( $request->include_minified ) {
            $this->purge_minified();
        }
        $this->calls()->call( array( $cache, 'purge' ) );
        return $this->sent( $request->include_minified ? 'WP-Optimize ran the steps of its Purge the minified files button, so pages name newly minified CSS and JS files, and cleared its whole cache folder.' : 'WP-Optimize cleared its whole cache folder.' );
    }

    private function purge_minified(): void {
        $calls  = $this->calls();
        $config = $this->minify_config();
        $calls->call( array( self::MINIFY_CACHE, 'cache_increment' ) );
        if ( null !== $config && $calls->method_exists( $config, 'always_purge_everything' ) && true === $calls->call( array( $config, 'always_purge_everything' ) ) ) {
            $calls->call( array( self::MINIFY_CACHE, 'purge' ) );
            return;
        }
        $calls->call( array( self::MINIFY_CACHE, 'purge_temp_files' ) );
        $calls->call( array( self::MINIFY_CACHE, 'purge_old' ) );
    }

    private function minify_config(): ?object {
        if ( ! $this->calls()->function_exists( 'wp_optimize_minify_config' ) ) {
            return null;
        }
        $config = $this->calls()->call( 'wp_optimize_minify_config' );
        return is_object( $config ) && $this->calls()->method_exists( $config, 'is_enabled' ) ? $config : null;
    }

    protected function purge_urls( Purge_Request $request ): Layer_Result {
        if ( ! $this->calls()->method_exists( self::PAGE_CACHE, 'delete_cache_by_url' ) ) {
            return $this->helper_missing( 'WPO_Page_Cache::delete_cache_by_url()' );
        }
        foreach ( $request->urls as $url ) {
            $this->calls()->call( array( self::PAGE_CACHE, 'delete_cache_by_url' ), array( $this->vendor_url( $url ), false ) );
        }
        return $this->sent( sprintf( 'WP-Optimize cleared %d page(s).', count( $request->urls ) ) );
    }

    protected function purge_posts( Purge_Request $request ): Layer_Result {
        $calls = $this->calls();
        foreach ( array( 'delete_single_post_cache', 'delete_cache_by_url' ) as $method ) {
            if ( ! $calls->method_exists( self::PAGE_CACHE, $method ) ) {
                return $this->helper_missing( 'WPO_Page_Cache::' . $method . '()' );
            }
        }
        $own = 0;
        foreach ( $request->post_ids as $post_id ) {
            $permalink = $calls->call( 'get_permalink', array( $post_id ) );
            if ( is_string( $permalink ) && ! $this->is_home_url( $permalink ) ) {
                $calls->call( array( self::PAGE_CACHE, 'delete_single_post_cache' ), array( $post_id ) );
                ++$own;
            }
        }
        $this->purge_urls( $request );
        return $this->sent( sprintf( 'WP-Optimize cleared %d post(s) at their own address, and %d page(s).', $own, count( $request->urls ) ) );
    }

    private function page_cache(): ?object {
        if ( ! $this->calls()->method_exists( self::PAGE_CACHE, 'instance' ) ) {
            return null;
        }
        $cache = $this->calls()->call( array( self::PAGE_CACHE, 'instance' ) );
        return is_object( $cache ) ? $cache : null;
    }

    private function vendor_url( string $url ): string {
        $host = \wp_parse_url( $url, PHP_URL_HOST );
        if ( ! is_string( $host ) || '' === $host ) {
            return $url;
        }
        $at = strpos( $url, $host );
        return false === $at ? $url : substr_replace( $url, strtolower( $host ), $at, strlen( $host ) );
    }
}
