<?php
namespace Easy_MCP_AI\Tools\Themes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Theme_Folder {

    private static function as_core_writes( string $path ): string {
        return str_replace( '\\', '/', $path );
    }

    private static function upgrader_writes( string $root, string $folder ): string {
        global $wp_theme_directories;
        $protected = array( ABSPATH, WP_CONTENT_DIR, defined( 'WP_PLUGIN_DIR' ) ? WP_PLUGIN_DIR : '', WP_CONTENT_DIR . '/themes' );
        if ( is_array( $wp_theme_directories ) ) {
            $protected = array_merge( $protected, $wp_theme_directories );
        }
        return self::as_core_writes( in_array( $root, $protected, true ) ? trailingslashit( $root ) . $folder : $root );
    }

    private static function same_folder( string $first, string $second ): bool {
        $real_first  = realpath( $first );
        $real_second = realpath( $second );
        if ( false !== $real_first && false !== $real_second ) {
            return $real_first === $real_second;
        }
        return untrailingslashit( (string) preg_replace( '#/{2,}#', '/', $first ) ) === untrailingslashit( (string) preg_replace( '#/{2,}#', '/', $second ) );
    }

    private static function shown_folder( string $folder, string $stylesheet ): string {
        $bases = array(
            'wp-content/' => defined( 'WP_CONTENT_DIR' ) ? (string) WP_CONTENT_DIR : '',
            ''            => defined( 'ABSPATH' ) ? (string) ABSPATH : '',
        );
        foreach ( $bases as $label => $base ) {
            if ( '' === trim( $base, '/\\' ) ) {
                continue;
            }
            $base = trailingslashit( $base );
            $rest = null;
            if ( 0 === strpos( $folder, $base ) ) {
                $rest = substr( $folder, strlen( $base ) );
            } elseif ( 0 === strpos( wp_normalize_path( $folder ), trailingslashit( wp_normalize_path( $base ) ) ) ) {
                $rest = substr( wp_normalize_path( $folder ), strlen( trailingslashit( wp_normalize_path( $base ) ) ) );
            }
            if ( null !== $rest && ! preg_match( '#(^|[/\\\\])\.\.([/\\\\]|$)#', $rest ) ) {
                return $label . $rest;
            }
        }
        return $stylesheet . ', in a theme folder outside the WordPress folder';
    }
}
