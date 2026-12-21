<?php

namespace Easy_MCP_AI\Tools\Yith_Wishlist;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Yith_Wishlist_Tool {

    public function get_category() {
        return 'yithwishlist';
    }

    protected static function require_wishlist(): void {
        if ( ! Yith_Wishlist::present() ) {
            throw new \RuntimeException( 'This needs WooCommerce and the free YITH WooCommerce Wishlist active. Nothing was read or changed.' );
        }
    }

    protected function paging( array $arguments, int $default, int $max ): array {
        $per_page = isset( $arguments['per_page'] ) ? $this->parse_required_id( $arguments['per_page'], 'per_page' ) : $default;
        if ( $per_page > $max ) {
            throw new \InvalidArgumentException( sprintf( 'per_page must be 1 to %d.', $max ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'page'     => isset( $arguments['page'] ) ? $this->parse_required_id( $arguments['page'], 'page' ) : 1,
            'per_page' => $per_page,
        );
    }
}
