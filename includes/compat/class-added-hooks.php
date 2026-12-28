<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Added_Hooks {

    public static function record( callable $load, array &$added ): void {
        $before = self::all();
        try {
            $load();
        } finally {
            $added = array_merge( $added, array_values( array_diff_key( self::all(), $before ) ) );
        }
    }

    public static function remove( array $added ): void {
        foreach ( $added as $hooked ) {
            remove_filter( $hooked['hook'], $hooked['function'], $hooked['priority'] );
        }
    }

    private static function all(): array {
        $all = array();
        foreach ( (array) ( $GLOBALS['wp_filter'] ?? array() ) as $hook => $wp_hook ) {
            if ( ! is_object( $wp_hook ) || ! isset( $wp_hook->callbacks ) || ! is_array( $wp_hook->callbacks ) ) {
                continue;
            }
            foreach ( $wp_hook->callbacks as $priority => $callbacks ) {
                foreach ( (array) $callbacks as $id => $entry ) {
                    if ( is_array( $entry ) && isset( $entry['function'] ) ) {
                        $all[ $hook . "\0" . $priority . "\0" . $id ] = array(
                            'hook'     => (string) $hook,
                            'priority' => (int) $priority,
                            'function' => $entry['function'],
                        );
                    }
                }
            }
        }
        return $all;
    }
}
