<?php

namespace Easy_MCP_AI\Tools\Variation_Swatches;

use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Swatches_Tool {

    public function get_category() {
        return 'swatches';
    }

    protected static function require_swatches(): void {
        if ( ! Variation_Swatches::present() ) {
            throw new \RuntimeException( 'This needs WooCommerce and Variation Swatches for WooCommerce active. Nothing was read or changed.' );
        }
    }

    protected function attribute_target( array $arguments ): array {
        $this->validate_required( $arguments, array( 'attribute_id' ) );
        $id        = $this->parse_required_id( $arguments['attribute_id'], 'attribute_id' );
        $attribute = Variation_Swatches::attribute( $id );
        if ( null === $attribute ) {
            throw new \InvalidArgumentException( sprintf( 'No product attribute has ID %d.%s Nothing was read or changed.', $id, Post_Type_Tool_Hint::may_reach( 'wp_wc_list_product_attributes' ) ? ' wp_wc_list_product_attributes lists them.' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $attribute;
    }
}
