<?php

namespace Easy_MCP_AI\Tools\Media;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Own_Uploads {

    public static function holds( string $path ): bool {
        $base = (string) ( \wp_get_upload_dir()['basedir'] ?? '' );
        if ( '' === $path || '' === $base ) {
            return false;
        }
        if ( \wp_is_stream( $path ) || \wp_is_stream( $base ) ) {
            return ! self::has_dot_segment( $path ) && self::is_under( \wp_normalize_path( $path ), rtrim( \wp_normalize_path( $base ), '/' ) );
        }
        $target = realpath( $path );
        $base   = realpath( $base );
        if ( false === $target || false === $base ) {
            return false;
        }
        $target = \wp_normalize_path( $target );
        $base   = rtrim( \wp_normalize_path( $base ), '/' );
        if ( $target === $base ) {
            return true;
        }
        $folder = realpath( dirname( $path ) );
        return false !== $folder
            && self::is_under( $target, $base )
            && self::is_under( rtrim( \wp_normalize_path( $folder ), '/' ) . '/' . basename( $path ), $base );
    }

    private static function is_under( string $path, string $base ): bool {
        if ( $path === $base ) {
            return true;
        }
        return 0 === strpos( $path, $base . '/' ) && ! self::is_another_sites( $path, $base );
    }

    public static function holds_files_of( int $attachment_id, string ...$also ): bool {
        $files = array_merge( $also, array( \get_attached_file( $attachment_id ) ) );
        if ( function_exists( 'wp_get_original_image_path' ) ) {
            $files[] = \wp_get_original_image_path( $attachment_id );
        }
        foreach ( $files as $file ) {
            if ( is_string( $file ) && '' !== $file && file_exists( $file ) && ! self::holds( $file ) ) {
                return false;
            }
        }
        return true;
    }

    public static function delete_file( string $path ): bool {
        if ( ! self::holds( $path ) ) {
            return false;
        }
        \wp_delete_file_from_directory( $path, (string) \wp_get_upload_dir()['basedir'] );
        return ! file_exists( $path );
    }

    private static function has_dot_segment( string $path ): bool {
        return 1 === preg_match( '#(?:^|[\\\\/])\.\.?(?:[\\\\/]|$)#', $path );
    }

    private static function is_another_sites( string $path, string $base ): bool {
        if ( ! \is_multisite() ) {
            return false;
        }
        if ( 1 === preg_match( '#^sites/\d+(?:/|$)#i', substr( $path, strlen( $base ) + 1 ) ) ) {
            return true;
        }
        foreach ( self::ms_files_folders( $path ) as $folder ) {
            if ( self::is_in( $path, $folder ) && ! self::is_in( $base, $folder ) ) {
                return true;
            }
        }
        return false;
    }

    private static function ms_files_folders( string $path ): array {
        $folders = array();
        if ( defined( 'UPLOADBLOGSDIR' ) ) {
            $sites = preg_quote( self::resolved( \path_join( ABSPATH, UPLOADBLOGSDIR ) ), '#' );
            if ( 1 === preg_match( '#^' . $sites . '/\d+/files#i', $path, $found ) ) {
                $folders[] = $found[0];
            }
        }
        if ( defined( 'UPLOADS' ) ) {
            $folders[] = self::resolved( \path_join( ABSPATH, UPLOADS ) );
        }
        if ( defined( 'BLOGUPLOADDIR' ) ) {
            $folders[] = self::resolved( BLOGUPLOADDIR );
        }
        return $folders;
    }

    private static function resolved( string $folder ): string {
        $real = realpath( $folder );
        return rtrim( \wp_normalize_path( false === $real ? $folder : $real ), '/' );
    }

    private static function is_in( string $path, string $folder ): bool {
        return 0 === strcasecmp( $path, $folder ) || 0 === stripos( $path, $folder . '/' );
    }
}
