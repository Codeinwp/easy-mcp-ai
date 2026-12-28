<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Manager_Previewing {

    public static function set( object $manager, bool $previewing ): bool {
        $set = function ( bool $value ): bool {
            $before           = (bool) $this->previewing;
            $this->previewing = $value;
            return $before;
        };
        return \Closure::bind( $set, $manager, get_class( $manager ) )( $previewing );
    }
}
