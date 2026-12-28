<?php

namespace Easy_MCP_AI\Meta;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Pods_Meta_Guard {

    private static $depth = 0;

    public static function open(): void {
        if ( 0 === self::$depth++ ) {
            add_filter( 'rest_dispatch_request', array( self::class, 'before_dispatch' ), PHP_INT_MAX, 4 );
        }
    }

    public static function close(): void {
        if ( 0 === self::$depth || 0 !== --self::$depth ) {
            return;
        }
        remove_filter( 'rest_dispatch_request', array( self::class, 'before_dispatch' ), PHP_INT_MAX );
    }

    public static function before_dispatch( $result, $request, $route = '', $handler = null ) {
        if ( null !== $result || ! $request instanceof \WP_REST_Request || ( ! function_exists( 'pods_api' ) && ! function_exists( 'CFG' ) ) ) {
            return $result;
        }
        if ( ! in_array( strtoupper( $request->get_method() ), array( 'POST', 'PUT', 'PATCH' ), true ) ) {
            return $result;
        }
        $by_param = array_filter(
            array(
                'meta'      => self::meta_reasons( $request, $handler ),
                'meta_data' => self::meta_data_reasons( $request, $handler ),
            )
        );
        if ( empty( $by_param ) ) {
            return $result;
        }
        $message = 'Nothing was saved: ' . implode( ' ', array_merge( ...array_values( $by_param ) ) );
        return new \WP_Error(
            'rest_invalid_param',
            $message,
            array(
                'status' => 400,
                'params' => array_fill_keys( array_keys( $by_param ), $message ),
            )
        );
    }

    private static function meta_reasons( \WP_REST_Request $request, $handler ): array {
        $meta = $request->get_param( 'meta' );
        if ( ! is_array( $meta ) || empty( $meta ) ) {
            return array();
        }
        $target = self::target( $handler, $request );
        if ( null === $target ) {
            return array();
        }
        list( $meta_type, $subtype ) = $target;
        $object_id = 'create_item' === $handler['callback'][1] ? 0 : (int) $request['id'];
        $reasons   = array();
        foreach ( Sent_Meta_Keys::written_keys( $meta, $meta_type, $subtype ) as $key => $name ) {
            $key  = (string) $key;
            $name = (string) $name;
            $reason = self::reason( $meta_type, $subtype, $object_id, $key, null === $meta[ $name ], $key === $name ? null : '"' . $name . '"' );
            if ( null === $reason ) {
                continue;
            }
            $reasons[] = $reason;
        }
        return $reasons;
    }

    private static function reason( string $meta_type, string $subtype, int $object_id, string $key, bool $delete, ?string $shown, bool $copy = false ): ?string {
        $pods = function_exists( 'pods_api' ) ? Pods_Fields::refusal( $meta_type, $subtype, $key, $delete, $shown ) : null;
        if ( null !== $pods || ! function_exists( 'CFG' ) ) {
            return $pods;
        }
        return Ase_Fields::refusal( $meta_type, $object_id, $key, $delete, $subtype, $shown, $copy );
    }

    private static function meta_data_reasons( \WP_REST_Request $request, $handler ): array {
        $target = self::woocommerce_target( $handler );
        if ( null === $target ) {
            return array();
        }
        list( $controller, $method, $meta_type, $subtype ) = $target;
        $lists = array();
        if ( 'batch_items' === $method ) {
            $query = $request->get_query_params();
            foreach ( is_array( $request['create'] ) ? $request['create'] : array() as $item ) {
                if ( is_array( $item ) ) {
                    $lists[] = array( isset( $item['meta_data'] ) ? $item['meta_data'] : ( $query['meta_data'] ?? null ), 0 );
                }
            }
            foreach ( is_array( $request['update'] ) ? $request['update'] : array() as $item ) {
                if ( is_array( $item ) && isset( $item['meta_data'] ) ) {
                    $lists[] = array( $item['meta_data'], (int) ( $item['id'] ?? 0 ) );
                }
            }
        } else {
            $lists[] = array( $request['meta_data'], 'create_item' === $method ? 0 : (int) $request['id'] );
        }
        $reasons = array();
        foreach ( $lists as list( $entries, $object_id ) ) {
            if ( ! is_array( $entries ) ) {
                continue;
            }
            $rows = null;
            foreach ( $entries as $entry ) {
                if ( ! is_array( $entry ) ) {
                    continue;
                }
                $checks = array();
                $key    = null;
                if ( isset( $entry['key'] ) && is_scalar( $entry['key'] ) ) {
                    $key = (string) $entry['key'];
                    if ( 'user' === $meta_type && function_exists( 'is_protected_meta' ) && \is_protected_meta( $key, 'user' ) ) {
                        continue;
                    }
                    $checks[ $key ] = array( ! isset( $entry['value'] ), null );
                }
                $id = $entry['id'] ?? null;
                if ( is_int( $id ) && 0 !== $id && $object_id > 0 ) {
                    if ( null === $rows ) {
                        $rows = self::woocommerce_rows( $controller, $meta_type, $object_id );
                    }
                    $stored = $rows[ $id ] ?? null;
                    if ( null !== $stored && $stored !== $key ) {
                        $checks[ $stored ] = array( true, sprintf( 'The key of meta row %d', $id ) );
                    }
                }
                foreach ( $checks as $name => list( $delete, $shown ) ) {
                    $reason = self::reason( $meta_type, $subtype, $object_id, (string) $name, $delete, $shown, 'duplicate_product' === $method );
                    if ( null !== $reason && ! in_array( $reason, $reasons, true ) ) {
                        $reasons[] = $reason;
                    }
                }
            }
        }
        return $reasons;
    }

    private static function woocommerce_rows( $controller, string $meta_type, int $object_id ): array {
        try {
            if ( 'user' === $meta_type ) {
                $object = class_exists( 'WC_Customer' ) ? new \WC_Customer( $object_id ) : null;
            } elseif ( $controller instanceof \WC_REST_CRUD_Controller ) {
                $object = ( function ( int $id ) {
                    return $this->get_object( $id );
                } )->call( $controller, $object_id );
            } else {
                $object = function_exists( 'wc_get_order' ) ? \wc_get_order( $object_id ) : null;
            }
            if ( ! $object instanceof \WC_Data ) {
                return array();
            }
            $meta = ( function () {
                $this->maybe_read_meta_data();
                return $this->meta_data;
            } )->call( $object );
        } catch ( \Throwable $e ) {
            return array();
        }
        $rows = array();
        foreach ( is_array( $meta ) ? $meta : array() as $row ) {
            if ( is_object( $row ) && isset( $row->id, $row->key ) && is_int( $row->id ) && is_scalar( $row->key ) ) {
                $rows[ $row->id ] = (string) $row->key;
            }
        }
        return $rows;
    }

    const WOOCOMMERCE_V4_ORDER_CONTROLLERS = array(
        'Automattic\WooCommerce\Internal\RestApi\Routes\V4\Orders\Controller',
        'Automattic\WooCommerce\Internal\RestApi\Routes\V4\Refunds\Controller',
    );

    private static function woocommerce_target( $handler ): ?array {
        $callback = is_array( $handler ) ? ( $handler['callback'] ?? null ) : null;
        if ( ! is_array( $callback ) || ! isset( $callback[0], $callback[1] ) || ! is_object( $callback[0] ) ) {
            return null;
        }
        $controller = $callback[0];
        $method     = (string) $callback[1];
        if ( ! in_array( $method, array( 'create_item', 'update_item', 'batch_items', 'duplicate_product' ), true ) ) {
            return null;
        }
        if ( $controller instanceof \WC_REST_Customers_V2_Controller ) {
            return 'duplicate_product' === $method ? null : array( $controller, $method, 'user', 'user' );
        }
        if ( ! $controller instanceof \WC_REST_CRUD_Controller && ! in_array( get_class( $controller ), self::WOOCOMMERCE_V4_ORDER_CONTROLLERS, true ) ) {
            return null;
        }
        $post_type = self::property( $controller, 'post_type' );
        if ( '' === $post_type || self::orders_kept_off_posts( $post_type ) ) {
            return null;
        }
        return array( $controller, $method, 'post', $post_type );
    }

    private static function orders_kept_off_posts( string $post_type ): bool {
        if ( ! function_exists( 'wc_get_order_types' ) || ! in_array( $post_type, (array) \wc_get_order_types(), true ) ) {
            return false;
        }
        $util = 'Automattic\WooCommerce\Utilities\OrderUtil';
        if ( ! class_exists( $util ) || ! $util::custom_orders_table_usage_is_enabled() ) {
            return false;
        }
        return 'yes' !== get_option( 'woocommerce_custom_orders_table_data_sync_enabled' );
    }

    private static function target( $handler, \WP_REST_Request $request ): ?array {
        $callback = is_array( $handler ) ? ( $handler['callback'] ?? null ) : null;
        if ( ! is_array( $callback ) || ! isset( $callback[0], $callback[1] ) || ! is_object( $callback[0] ) ) {
            return null;
        }
        $controller = $callback[0];
        $method     = (string) $callback[1];
        if ( ! in_array( $method, array( 'create_item', 'update_item', 'update_current_item' ), true ) ) {
            return null;
        }
        $target = self::served_object( $controller );
        if ( null === $target ) {
            return null;
        }
        if ( 'create_item' === $method && 'term' !== $target[0] && ! empty( $request['id'] ) ) {
            return null;
        }
        $schema = method_exists( $controller, 'get_item_schema' ) ? $controller->get_item_schema() : null;
        if ( ! is_array( $schema ) || empty( $schema['properties']['meta'] ) ) {
            return null;
        }
        return $target;
    }

    public static function served_object( $controller ): ?array {
        if ( $controller instanceof \WP_REST_Posts_Controller ) {
            $target = array( 'post', self::property( $controller, 'post_type' ) );
        } elseif ( $controller instanceof \WP_REST_Terms_Controller ) {
            $target = array( 'term', self::property( $controller, 'taxonomy' ) );
        } elseif ( $controller instanceof \WP_REST_Users_Controller ) {
            $target = array( 'user', 'user' );
        } elseif ( $controller instanceof \WP_REST_Comments_Controller ) {
            $target = array( 'comment', 'comment' );
        } else {
            return null;
        }
        return '' === $target[1] ? null : $target;
    }

    private static function property( $controller, string $name ): string {
        $value = ( function () use ( $name ) {
            return property_exists( $this, $name ) ? $this->$name : null;
        } )->call( $controller );
        return is_string( $value ) ? $value : '';
    }
}
