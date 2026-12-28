<?php
namespace Easy_MCP_AI\Tools\WooCommerce;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Product_Gtin {

    protected static function gtin_schema(): array {
        return array(
            'type'        => 'string',
            'description' => 'GTIN, UPC, EAN or ISBN (WooCommerce 9.2+), as text so leading zeros are kept; "" removes it. Digits and hyphens, plus a final ISBN-10 X from WooCommerce 10.9; spaces, tabs and line breaks are dropped. Refused when another product or variation already has it.',
        );
    }

    protected function checked_gtin( $value, int $id, string $route ): string {
        $code = self::gtin_param( $value, 'global_unique_id' );
        $this->require_gtin_support( $route );
        self::refuse_taken_gtin( $code, $id );
        return $code;
    }

    protected function precheck_gtin( array $arguments, string $id_key ): void {
        if ( ! class_exists( 'WooCommerce' ) || ! isset( $arguments['global_unique_id'] ) ) {
            return;
        }
        $code = self::gtin_param( $arguments['global_unique_id'], 'global_unique_id' );
        self::require_gtin_setter();
        $id = 0;
        if ( '' !== $id_key ) {
            try {
                $id = $this->parse_required_id( $arguments[ $id_key ] ?? null, $id_key );
            } catch ( \InvalidArgumentException $e ) {
                return;
            }
        }
        self::refuse_taken_gtin( $code, $id );
    }

    protected static function gtin_param( $value, string $name ): string {
        if ( ! is_string( $value ) ) {
            throw new \InvalidArgumentException( sprintf( '%s must be text, such as "012345678905": a number loses its leading zeros. Nothing was changed.', $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $code  = (string) preg_replace( '/\s+/', '', $value );
        $saved = self::saved_gtin( $code );
        if ( $saved !== $code ) {
            throw new \InvalidArgumentException( sprintf( 'WooCommerce would save %1$s "%2$s" as "%3$s": it drops every character a GTIN, UPC, EAN or ISBN cannot hold. Send the code exactly as it should be saved. Nothing was changed.', $name, $value, $saved ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $code;
    }

    private static function saved_gtin( string $code ): string {
        if ( ! method_exists( 'WC_Product_Simple', 'set_global_unique_id' ) ) {
            return $code;
        }
        $product = new \WC_Product_Simple();
        $product->set_object_read( false );
        $product->set_global_unique_id( $code );
        return (string) $product->get_global_unique_id( 'edit' );
    }

    protected function require_gtin_support( string $route ): void {
        $options = $this->rest_request( 'OPTIONS', $route );
        if ( ! isset( $options['schema']['properties']['global_unique_id'] ) ) {
            throw self::gtin_unsupported();
        }
    }

    protected static function require_gtin_setter(): void {
        if ( ! method_exists( 'WC_Product_Simple', 'set_global_unique_id' ) ) {
            throw self::gtin_unsupported();
        }
    }

    private static function gtin_unsupported(): \RuntimeException {
        return new \RuntimeException( 'This WooCommerce version has no GTIN, UPC, EAN or ISBN field (added in WooCommerce 9.2), so global_unique_id cannot be saved. Nothing was changed.' );
    }

    protected static function refuse_taken_gtin( string $code, int $id ): void {
        if ( '' === $code || ! function_exists( 'wc_product_has_global_unique_id' ) || wc_product_has_global_unique_id( $id, $code ) ) {
            return;
        }
        $holder = function_exists( 'wc_get_product_id_by_global_unique_id' ) ? (int) wc_get_product_id_by_global_unique_id( $code ) : 0;
        $post   = $holder > 0 && $holder !== $id ? get_post( $holder ) : null;
        if ( ! is_object( $post ) ) {
            throw new \InvalidArgumentException( sprintf( 'WooCommerce refuses global_unique_id "%s": another product or variation may already use it, or a plugin\'s check refused it. Nothing was changed.', $code ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        throw new \InvalidArgumentException( sprintf( 'global_unique_id "%1$s" is already used by %2$s: WooCommerce allows each GTIN, UPC, EAN or ISBN on one product or variation only. Nothing was changed.', $code, self::gtin_holder( $post ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function gtin_holder( object $post ): string {
        if ( 'product_variation' === $post->post_type ) {
            return sprintf( 'variation %d of product %d', (int) $post->ID, (int) $post->post_parent );
        }
        return sprintf( 'product %d', (int) $post->ID );
    }

    protected static function with_saved_gtin( array $reply, array $params, array $data ): array {
        if ( isset( $params['global_unique_id'] ) ) {
            $reply['global_unique_id'] = (string) ( $data['global_unique_id'] ?? '' );
        }
        return $reply;
    }

    protected function checked_batch_gtins( array $body, ?string $route ): array {
        $sent = false;
        foreach ( array( 'create', 'update' ) as $branch ) {
            foreach ( (array) ( $body[ $branch ] ?? array() ) as $key => $item ) {
                if ( ! is_array( $item ) ) {
                    continue;
                }
                $label = $branch . '[' . $key . ']';
                self::refuse_gtin_meta( $item, $label );
                if ( isset( $item['global_unique_id'] ) ) {
                    $body[ $branch ][ $key ]['global_unique_id'] = self::gtin_param( $item['global_unique_id'], $label . '.global_unique_id' );
                    $sent = true;
                }
            }
        }
        if ( $sent && null === $route ) {
            self::require_gtin_setter();
        } elseif ( $sent ) {
            $this->require_gtin_support( $route );
        }
        return $body;
    }

    private static function refuse_gtin_meta( array $item, string $label ): void {
        foreach ( (array) ( $item['meta_data'] ?? array() ) as $index => $entry ) {
            if ( is_array( $entry ) && '_global_unique_id' === ( $entry['key'] ?? null ) ) {
                self::require_gtin_setter();
                throw new \InvalidArgumentException( sprintf( '%1$s.meta_data[%2$s] has the key _global_unique_id, which WooCommerce saves as the GTIN without the checks global_unique_id gets. Send the code as %1$s.global_unique_id instead. Nothing was changed.', $label, $index ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }
}
