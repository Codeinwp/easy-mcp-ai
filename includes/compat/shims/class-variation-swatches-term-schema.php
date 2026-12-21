<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Compat_Shim;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Variation_Swatches_Term_Schema extends Compat_Shim {

    const ID = 'variation-swatches-term-schema';

    const TOOLS = array( 'wp_swatches_update_terms', 'wp_rest_write' );

    const OBJECT_TYPE = 'product_attribute_term';
    const FIELD       = 'woo_variation_swatches';

    const ROUTE = '#^/wc/v\d+/products/attributes/\(\?P<attribute_id>[^/]+/terms#';

    private $filter = null;

    public function id() {
        return self::ID;
    }

    public function applies_to( $tool ) {
        return is_object( $tool ) && method_exists( $tool, 'get_name' ) && in_array( $tool->get_name(), self::TOOLS, true );
    }

    public function is_needed() {
        $fields = $GLOBALS['wp_rest_additional_fields'][ self::OBJECT_TYPE ][ self::FIELD ] ?? null;
        if ( ! is_array( $fields ) ) {
            return false;
        }
        $schema = $fields['schema'] ?? null;
        return ! is_array( $schema ) || ! isset( $schema['type'] );
    }

    public function enter( array $arguments = array(), $tool = null ) {
        if ( null !== $this->filter ) {
            return null;
        }
        $this->filter = static function ( $endpoints ) {
            if ( ! is_array( $endpoints ) ) {
                return $endpoints;
            }
            foreach ( $endpoints as $route => $handlers ) {
                if ( ! is_string( $route ) || ! preg_match( self::ROUTE, $route ) || ! is_array( $handlers ) ) {
                    continue;
                }
                foreach ( $handlers as $index => $handler ) {
                    if ( is_array( $handler ) && isset( $handler['args'][ self::FIELD ] ) && is_array( $handler['args'][ self::FIELD ] ) && ! isset( $handler['args'][ self::FIELD ]['type'] ) ) {
                        $endpoints[ $route ][ $index ]['args'][ self::FIELD ]['type'] = 'object';
                    }
                }
            }
            return $endpoints;
        };
        \add_filter( 'rest_endpoints', $this->filter, PHP_INT_MAX );
        return $this->filter;
    }

    public function leave( $state = null ): void {
        if ( null === $state || $state !== $this->filter ) {
            return;
        }
        \remove_filter( 'rest_endpoints', $state, PHP_INT_MAX );
        $this->filter = null;
    }
}
