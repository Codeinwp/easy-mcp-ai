<?php

namespace Easy_MCP_AI\Cache\Adapters;

use Easy_MCP_AI\Cache\Cache_Adapter;
use Easy_MCP_AI\Cache\Layer_Result;
use Easy_MCP_AI\Cache\Purge_Request;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Tenweb_Speed_Optimizer extends Cache_Adapter {

    const PAGE_CACHE = 'TenWebOptimizer\\WebPageCache\\OptimizerWebPageCache';
    const UTILS      = 'TenWebOptimizer\\OptimizerUtils';

    public function id(): string {
        return 'tenweb-speed-optimizer';
    }

    public function label(): string {
        return '10Web Booster';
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
        return $this->calls()->class_exists( self::PAGE_CACHE ) && $this->calls()->class_exists( self::UTILS );
    }

    public function reaches_network( Purge_Request $request ): bool {
        return Purge_Request::SCOPE_SITE === $request->scope && $this->calls()->is_multisite();
    }

    protected function purge_site( Purge_Request $request ): Layer_Result {
        if ( ! $this->calls()->method_exists( self::PAGE_CACHE, 'delete_all_cached_pages' ) ) {
            return $this->helper_missing( 'OptimizerWebPageCache::delete_all_cached_pages()' );
        }
        if ( false === $this->calls()->call( array( self::PAGE_CACHE, 'delete_all_cached_pages' ) ) ) {
            return $this->layer( Layer_Result::FAILED, array( 'detail' => '10Web Booster could not delete its page cache: files are left in its page cache folder.' ) );
        }
        return $this->sent( '10Web Booster cleared its whole page cache.' );
    }

    protected function purge_urls( Purge_Request $request ): Layer_Result {
        foreach ( array( 'delete_cache_by_url', 'get_cache_dir_for_page' ) as $helper ) {
            if ( ! $this->calls()->method_exists( self::PAGE_CACHE, $helper ) ) {
                return $this->helper_missing( 'OptimizerWebPageCache::' . $helper . '()' );
            }
        }
        $sent = 0;
        $left = array();
        foreach ( $request->urls as $url ) {
            if ( $this->names_site_folder( $url ) ) {
                $left[] = $url;
                continue;
            }
            $this->calls()->call( array( self::PAGE_CACHE, 'delete_cache_by_url' ), array( $url ) );
            ++$sent;
        }
        $detail = sprintf( '10Web Booster cleared %d page(s), each with the cached pages below it.', $sent );
        if ( array() === $left ) {
            return 0 === $sent ? $this->skip( 'not_deliverable', 'No URL was resolved, so nothing was sent to 10Web Booster.' ) : $this->sent( $detail );
        }
        $note  = sprintf( ' Left out, because 10Web Booster names the folder of the whole site for each: %s. Use scope=site to clear it.', implode( ', ', $left ) );
        $needs = array( 'needs' => 'scope=site' );
        return 0 === $sent ? $this->skip( 'would_purge_site', 'Nothing was sent to 10Web Booster.' . $note, $needs ) : $this->sent( $detail . $note )->with( $needs );
    }

    private function names_site_folder( string $url ): bool {
        $path = $this->path_of( $url );
        if ( '/' === $path ) {
            return false;
        }
        $folder = array( self::PAGE_CACHE, 'get_cache_dir_for_page' );
        $host   = (string) \wp_parse_url( $url, PHP_URL_HOST );
        return $this->calls()->call( $folder, array( $host, $path ) ) === $this->calls()->call( $folder, array( $host, $this->path_of( (string) \home_url( '/' ) ) ) );
    }
}
