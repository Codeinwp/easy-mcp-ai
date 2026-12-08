<?php

namespace Easy_MCP_AI\Cache\Adapters;

use Easy_MCP_AI\Cache\Cache_Adapter;
use Easy_MCP_AI\Cache\Layer_Result;
use Easy_MCP_AI\Cache\Purge_Request;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Flyingpress extends Cache_Adapter {

    const PURGE = 'FlyingPress\\Purge';

    public function id(): string {
        return 'flyingpress';
    }

    public function label(): string {
        return 'FlyingPress';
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
        return $this->calls()->class_exists( self::PURGE );
    }

    public function reaches_network( Purge_Request $request ): bool {
        return Purge_Request::SCOPE_SITE === $request->scope;
    }

    protected function purge_site( Purge_Request $request ): Layer_Result {
        if ( ! $this->calls()->method_exists( self::PURGE, 'purge_pages' ) ) {
            return $this->helper_missing( 'FlyingPress\\Purge::purge_pages()' );
        }
        $this->calls()->call( array( self::PURGE, 'purge_pages' ) );
        return $this->sent( 'FlyingPress was asked to clear every cached page of this site; its purge reports no result.' );
    }

    protected function purge_urls( Purge_Request $request ): Layer_Result {
        if ( ! $this->calls()->method_exists( self::PURGE, 'purge_urls' ) ) {
            return $this->helper_missing( 'FlyingPress\\Purge::purge_urls()' );
        }
        if ( array() === $request->urls ) {
            return $this->skip( 'not_deliverable', 'No URL was resolved, so nothing was sent to FlyingPress.' );
        }
        $urls = array_values( array_unique( array_map( 'trailingslashit', $request->urls ) ) );
        $this->calls()->call( array( self::PURGE, 'purge_urls' ), array( $urls ) );
        return $this->sent( sprintf( 'FlyingPress was asked to clear %d page(s); its purge reports no result.', count( $urls ) ) );
    }
}
