<?php
namespace Easy_MCP_AI\Tools\WooCommerce;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class WC_Meta_Data {

    const ORDER_LINES = array( 'line_items', 'shipping_lines', 'fee_lines' );

    const V4_ORDER_LINES = array( 'line_items', 'shipping_lines', 'fee_lines', 'coupon_lines' );

    const NULL_REMOVES_LINE = array( 'product_id', 'method_id', 'method_title', 'name', 'code' );

    const MESSAGE = 'Nothing was changed: meta_data names one stored value twice, so WooCommerce would keep only the later value. Send it once; the details name both.';

    const DETAILS_KEY = '%1$s and %2$s both have the key %3$s.';

    const DETAILS_ID = '%1$s and %2$s both name the meta row %3$s.';

    public static function refuse_in_batch( array $batch, bool $orders ): void {
        $objects = array();
        foreach ( (array) ( $batch['create'] ?? array() ) as $i => $item ) {
            if ( is_array( $item ) ) {
                $objects[] = array( array( 'create[' . $i . '].', $item ) );
            }
        }
        $by_id = array();
        foreach ( (array) ( $batch['update'] ?? array() ) as $i => $item ) {
            if ( ! is_array( $item ) ) {
                continue;
            }
            $id = self::object_id( $item['id'] ?? null, false );
            if ( $id > 0 ) {
                $by_id[ $id ][] = array( 'update[' . $i . '].', $item );
            } else {
                $objects[] = array( array( 'update[' . $i . '].', $item ) );
            }
        }
        foreach ( array_merge( $objects, array_values( $by_id ) ) as $parts ) {
            self::refuse_in_parts( $parts, $orders ? self::ORDER_LINES : array(), false );
        }
    }

    public static function refuse_in_order( array $order, string $path, bool $cast = false, array $lines = self::ORDER_LINES ): void {
        self::refuse_in_parts( array( array( $path, $order ) ), $lines, $cast );
    }

    public static function refuse_in_object( array $object, string $path, bool $cast = false ): void {
        self::refuse_in_parts( array( array( $path, $object ) ), array(), $cast );
    }

    private static function refuse_in_parts( array $parts, array $lines_written, bool $cast ): void {
        self::refuse_in_entries( $parts, $cast );
        $lines = array();
        foreach ( $parts as list( $path, $order ) ) {
            foreach ( $lines_written as $field ) {
                if ( ! isset( $order[ $field ] ) || ! is_array( $order[ $field ] ) ) {
                    continue;
                }
                foreach ( $order[ $field ] as $i => $line ) {
                    if ( ! is_array( $line ) || self::removes_line( $line, $cast && 'line_items' === $field ) ) {
                        continue;
                    }
                    $part = array( $path . $field . '[' . $i . '].', $line );
                    $id = self::object_id( $order['id'] ?? null, $cast ) > 0 ? abs( self::object_id( $line['id'] ?? null, $cast ) ) : 0;
                    if ( 0 === $id ) {
                        $lines[] = array( $part );
                    } else {
                        $lines[ 'item:' . $id ][] = $part;
                    }
                }
            }
        }
        foreach ( $lines as $line_parts ) {
            self::refuse_in_entries( $line_parts, $cast );
        }
    }

    private static function removes_line( array $line, bool $cast ): bool {
        $quantity = $cast ? self::as_cast( $line['quantity'] ?? null ) : ( $line['quantity'] ?? null );
        if ( ( is_int( $quantity ) || is_float( $quantity ) ) && 0.0 === (float) $quantity ) {
            return true;
        }
        foreach ( self::NULL_REMOVES_LINE as $field ) {
            if ( array_key_exists( $field, $line ) && null === $line[ $field ] ) {
                return true;
            }
        }
        return false;
    }

    private static function refuse_in_entries( array $parts, bool $cast ): void {
        $by_key = array();
        $by_id  = array();
        foreach ( $parts as list( $path, $object ) ) {
            if ( ! isset( $object['meta_data'] ) || ! is_array( $object['meta_data'] ) ) {
                continue;
            }
            $exists = ! empty( $cast ? self::as_cast( $object['id'] ?? null ) : ( $object['id'] ?? null ) );
            foreach ( $object['meta_data'] as $i => $entry ) {
                if ( ! is_array( $entry ) || ! isset( $entry['key'] ) || ! is_scalar( $entry['key'] ) ) {
                    continue;
                }
                $at  = $path . 'meta_data[' . $i . ']';
                $key = self::identity( $entry['key'] );
                $id  = $cast ? self::as_cast( $entry['id'] ?? null ) : ( $entry['id'] ?? null );
                if ( $cast && null !== $id && ! is_int( $id ) && ! is_float( $id ) ) {
                    continue;
                }
                $row = $exists ? self::row_id( $id ) : null;
                if ( null !== $row && isset( $by_id[ $row ] ) ) {
                    self::refuse( self::DETAILS_ID, $by_id[ $row ], $at, $row );
                }
                if ( isset( $by_key[ $key ] ) ) {
                    $earlier = null === $row ? $by_key[ $key ]['first'] : $by_key[ $key ]['by_key'];
                    if ( null !== $earlier ) {
                        self::refuse( self::DETAILS_KEY, $earlier, $at, $entry['key'] );
                    }
                } else {
                    $by_key[ $key ] = array(
                        'first'  => $at,
                        'by_key' => null,
                    );
                }
                if ( null === $row ) {
                    $by_key[ $key ]['by_key'] = $by_key[ $key ]['by_key'] ?? $at;
                } else {
                    $by_id[ $row ] = $at;
                }
            }
        }
    }

    private static function object_id( $id, bool $cast ): int {
        if ( $cast ) {
            $id = self::as_cast( $id );
            if ( is_float( $id ) ) {
                $id = json_decode( (string) wp_json_encode( $id ) );
            }
            return is_int( $id ) ? $id : 0;
        }
        $sent = json_decode( (string) wp_json_encode( $id ), true );
        return is_scalar( $sent ) || is_array( $sent ) ? (int) $sent : 0;
    }

    private static function row_id( $id ): ?int {
        if ( is_float( $id ) ) {
            $id = json_decode( (string) wp_json_encode( $id ) );
        }
        return is_int( $id ) && $id > 0 ? $id : null;
    }

    private static function as_cast( $value ) {
        if ( is_string( $value ) && is_numeric( $value ) && (float) $value === (float) (int) $value ) {
            return (int) $value;
        }
        return $value;
    }

    private static function identity( $value ): string {
        $sent = json_decode( (string) wp_json_encode( $value ) );
        return gettype( $sent ) . ':' . wp_json_encode( $sent );
    }

    private static function refuse( string $details, string $first, string $second, $shared ): void {
        throw new Detailed_Tool_Error( self::MESSAGE, sprintf( $details, $first, $second, wp_json_encode( $shared ) ) );
    }
}
