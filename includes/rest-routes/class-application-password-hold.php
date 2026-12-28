<?php

namespace Easy_MCP_AI\Rest_Routes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Application_Password_Hold {

    const META_KEY = '_application_passwords';

    const FILTERS = array( 'update_user_metadata', 'add_user_metadata' );

    private $held = false;

    public function during( callable $dispatch ) {
        $check = array( $this, 'check_save' );
        foreach ( self::FILTERS as $filter ) {
            \add_filter( $filter, $check, PHP_INT_MAX, 4 );
        }
        try {
            return $dispatch();
        } finally {
            foreach ( self::FILTERS as $filter ) {
                \remove_filter( $filter, $check, PHP_INT_MAX );
            }
        }
    }

    public function held(): bool {
        return $this->held;
    }

    public function check_save( $check, $user_id, $key, $value ) {
        if ( self::META_KEY !== $key || array() === array_diff( self::hashes( $value ), self::hashes( \get_user_meta( $user_id, self::META_KEY, true ) ) ) ) {
            return $check;
        }
        $this->held = true;
        return false;
    }

    private static function hashes( $passwords ): array {
        return is_array( $passwords ) ? array_values( array_filter( array_column( $passwords, 'password' ), 'is_string' ) ) : array();
    }
}
