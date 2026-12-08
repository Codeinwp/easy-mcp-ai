<?php

namespace Easy_MCP_AI\Cache\Adapters;

use Easy_MCP_AI\Cache\Cache_Adapter;
use Easy_MCP_AI\Cache\Layer_Result;
use Easy_MCP_AI\Cache\Purge_Request;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Seraphinite_Accelerator extends Cache_Adapter {

    const API = 'seraph_accel\\API';
    const GEN = 'seraph_accel\\Gen';

    public function id(): string {
        return 'seraphinite-accelerator';
    }

    public function label(): string {
        return 'Seraphinite Accelerator';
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
        return $this->calls()->class_exists( self::API ) && $this->calls()->method_exists( self::API, 'OperateCache' );
    }

    protected function purge_site( Purge_Request $request ): Layer_Result {
        return $this->delete( array( \home_url( '/' ) . '*' ), 'Seraphinite Accelerator queued the deletion of every cached page of this site; it runs in a background request of its own.' );
    }

    protected function purge_urls( Purge_Request $request ): Layer_Result {
        if ( array() === $request->urls ) {
            return $this->skip( 'not_deliverable', 'No URL was resolved, and Seraphinite Accelerator reads an empty list as its whole cache, so nothing was sent.' );
        }
        return $this->delete( $request->urls, sprintf( 'Seraphinite Accelerator queued the deletion of %d page(s); it runs in a background request of its own.', count( $request->urls ) ) );
    }

    private function delete( array $urls, string $detail ): Layer_Result {
        $calls = $this->calls();
        $op    = $calls->constant( self::API . '::CACHE_OP_DEL' );
        if ( ! is_int( $op ) || ! $calls->method_exists( self::GEN, 'HrFail' ) ) {
            return $this->helper_missing( 'API::CACHE_OP_DEL or Gen::HrFail()' );
        }
        $code = $calls->call( array( self::API, 'OperateCache' ), array( $op, $urls ) );
        if ( true === $calls->call( array( self::GEN, 'HrFail' ), array( $code ) ) ) {
            return $this->layer( Layer_Result::FAILED, array( 'detail' => sprintf( 'Seraphinite Accelerator answered error 0x%08X, so the deletion may not have been queued.', $code ) ) );
        }
        return $this->parked( $detail );
    }
}
