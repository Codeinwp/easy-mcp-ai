<?php

namespace Easy_MCP_AI\Tools\ACF;

use Easy_MCP_AI\Nested_Secrets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Acf_Rest_Reply {

    const MAX_DEPTH = 8;

    private $fields = array();

    private $hook;

    public static function start(): self {
        $reply       = new self();
        $reply->hook = static function ( $listed ) use ( $reply ) {
            foreach ( is_array( $listed ) ? $listed : array() as $field ) {
                if ( is_array( $field ) ) {
                    $id                    = (string) ( $field['key'] ?? $field['name'] ?? '' );
                    $reply->fields[ $id ] = $field;
                }
            }
            return $listed;
        };
        add_filter( 'acf/rest/get_fields', $reply->hook, PHP_INT_MAX, 1 );
        return $reply;
    }

    public function stop(): void {
        remove_filter( 'acf/rest/get_fields', $this->hook, PHP_INT_MAX );
    }

    public function mask( $result ) {
        if ( array() === $this->fields || ! is_array( $result ) ) {
            return $result;
        }
        $paths  = array();
        $masked = $this->walk( $result, '', 0, $paths );
        if ( array() === $paths ) {
            return $result;
        }
        $listed             = isset( $masked['redacted'] ) && is_array( $masked['redacted'] ) ? array_values( $masked['redacted'] ) : array();
        $masked['redacted'] = array_values( array_unique( array_merge( $listed, Nested_Secrets::listed( $paths ) ) ) );
        return $masked;
    }

    private function walk( array $value, string $path, int $depth, array &$paths ): array {
        foreach ( $value as $key => $item ) {
            if ( ! is_array( $item ) ) {
                continue;
            }
            if ( 'acf' === $key ) {
                $value[ $key ] = Acf_Reply_Masks::masked( $item, array_values( $this->fields ), $path . 'acf.', $paths );
            } elseif ( $depth < self::MAX_DEPTH ) {
                $value[ $key ] = $this->walk( $item, $path . $key . '.', $depth + 1, $paths );
            }
        }
        return $value;
    }
}
