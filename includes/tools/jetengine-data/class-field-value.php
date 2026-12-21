<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Field_Value {

    public static function same( $a, $b ): bool {
        return self::text( $a ) === self::text( $b );
    }

    private static function text( $value ): string {
        if ( null === $value || is_bool( $value ) ) {
            return null === $value ? '' : (string) (int) $value;
        }
        return is_scalar( $value ) ? (string) $value : (string) \wp_json_encode( $value );
    }
}
