<?php
namespace Easy_MCP_AI\Tools\Media;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Attachment_Files {

    const SINGLE_KEYS = array( 'thumb', 'original_image', 'source_image', 'animated_video', 'animated_video_poster' );

    public static function of( string $attached, array $meta, $backup_sizes, string $basedir = '' ): array {
        $base  = self::base( $basedir );
        $files = array();
        $own   = static function ( string $path, string $folder, string $role ) use ( &$files, $base ): void {
            $path   = self::resolve( $path );
            $folder = self::resolve( $folder );
            if ( null !== $path && null !== $folder && 0 !== strpos( $path, $base . '/' ) ) {
                $path   = self::through_links( $path, $base );
                $folder = self::through_links( $folder, $base );
            }
            if ( null === $path || null === $folder || 0 !== strpos( $path, rtrim( $folder, '/' ) . '/' ) || 0 !== strpos( $path, $base . '/' ) ) {
                return;
            }
            $files[] = array(
                'path' => substr( $path, strlen( $base ) + 1 ),
                'role' => $role,
            );
        };

        $file = '' === $attached || self::is_stream( $attached ) ? '' : self::join( $base, self::separators( $attached ) );
        if ( '' !== $file ) {
            $folder = dirname( $file );
            $own( $file, $folder, 'file' );
            $beside = static function ( $name ) use ( $file ): ?string {
                return is_string( $name ) && '' !== $name && ! self::is_stream( $name ) ? self::join( '', str_replace( self::basename( $file ), self::separators( $name ), $file ) ) : null;
            };
            if ( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
                foreach ( $meta['sizes'] as $size => $info ) {
                    $path = is_array( $info ) ? $beside( $info['file'] ?? null ) : null;
                    if ( null !== $path ) {
                        $own( $path, $folder, 'size:' . $size );
                    }
                }
            }
            foreach ( self::SINGLE_KEYS as $key ) {
                $path = empty( $meta[ $key ] ) ? null : $beside( $meta[ $key ] );
                if ( null !== $path ) {
                    $own( $path, $folder, $key );
                }
            }
        }
        if ( is_array( $backup_sizes ) ) {
            $meta_file = isset( $meta['file'] ) && is_string( $meta['file'] ) ? $meta['file'] : '';
            $meta_dir  = '' === $meta_file ? '' : self::separators( dirname( $meta_file ) );
            if ( ! self::is_stream( $meta_dir ) ) {
                foreach ( $backup_sizes as $key => $info ) {
                    $name = is_array( $info ) ? ( $info['file'] ?? null ) : null;
                    if ( is_string( $name ) && '' !== $name && ! self::is_stream( $name ) ) {
                        $own( self::join( $base, self::join( $meta_dir, self::separators( $name ) ) ), self::join( $base, $meta_dir ), 'backup:' . $key );
                    }
                }
            }
        }
        return self::unique( $files );
    }

    public static function relative( string $path, string $basedir ): ?string {
        if ( '' === $path || self::is_stream( $path ) ) {
            return null;
        }
        $base     = self::base( $basedir );
        $resolved = self::resolve( self::join( $base, self::separators( $path ) ) );
        if ( null !== $resolved && 0 !== strpos( $resolved, $base . '/' ) ) {
            $resolved = self::through_links( $resolved, $base );
        }
        return null !== $resolved && 0 === strpos( $resolved, $base . '/' ) ? substr( $resolved, strlen( $base ) + 1 ) : null;
    }

    private static function through_links( string $path, string $base ): ?string {
        static $real_bases = array();
        if ( ! isset( $real_bases[ $base ] ) ) {
            $real                = "/\0uploads" === $base ? false : @realpath( $base ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a folder open_basedir refuses is read as unreadable, never printed into the reply.
            $real_bases[ $base ] = false === $real ? '' : (string) self::resolve( self::separators( $real ) );
        }
        $real_base = $real_bases[ $base ];
        if ( '' === $real_base ) {
            return null;
        }
        $rest = '';
        $head = $path;
        // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition, WordPress.PHP.NoSilencedErrors.Discouraged -- climbs to the deepest part that exists; a path open_basedir refuses is read as absent, never printed into the reply.
        while ( false === ( $real = @realpath( $head ) ) ) {
            $parent = dirname( $head );
            if ( $parent === $head ) {
                return null;
            }
            $rest = '/' . basename( $head ) . $rest;
            $head = $parent;
        }
        $real = self::resolve( self::separators( $real ) . $rest );
        if ( null === $real ) {
            return null;
        }
        if ( $real === $real_base ) {
            return $base;
        }
        return 0 === strpos( $real, rtrim( $real_base, '/' ) . '/' ) ? rtrim( $base, '/' ) . substr( $real, strlen( rtrim( $real_base, '/' ) ) ) : null;
    }

    private static function base( string $basedir ): string {
        $base = '' === $basedir ? null : self::resolve( self::separators( $basedir ) );
        return null === $base || '/' === $base ? "/\0uploads" : rtrim( $base, '/' );
    }

    private static function separators( string $path ): string {
        return '\\' === DIRECTORY_SEPARATOR ? str_replace( '\\', '/', $path ) : $path;
    }

    private static function join( string $base, string $path ): string {
        return self::is_absolute( $path ) ? $path : rtrim( $base, '/' ) . '/' . $path;
    }

    private static function resolve( string $path ): ?string {
        $drive = '';
        if ( 1 === preg_match( '#^([a-zA-Z]:)/#', $path, $m ) ) {
            $drive = strtoupper( $m[1] );
            $path  = substr( $path, 2 );
        }
        $parts = array();
        foreach ( explode( '/', $path ) as $part ) {
            if ( '' === $part || '.' === $part ) {
                continue;
            }
            if ( '..' === $part ) {
                if ( array() === $parts ) {
                    return null;
                }
                array_pop( $parts );
                continue;
            }
            $parts[] = $part;
        }
        return $drive . '/' . implode( '/', $parts );
    }

    private static function is_absolute( string $path ): bool {
        return '' !== $path && ( '/' === $path[0] || '\\' === $path[0] || 1 === preg_match( '#^[a-zA-Z]:[\\\\/]#', $path ) );
    }

    private static function is_stream( string $path ): bool {
        return 1 === preg_match( '#^[a-zA-Z][a-zA-Z0-9+.\-]*://#', $path );
    }

    private static function unique( array $files ): array {
        $seen = array();
        $out  = array();
        foreach ( $files as $file ) {
            if ( ! isset( $seen[ $file['path'] ] ) ) {
                $seen[ $file['path'] ] = true;
                $out[]                 = $file;
            }
        }
        return $out;
    }

    private static function basename( string $path ): string {
        $parts = explode( '/', str_replace( '\\', '/', $path ) );
        return (string) end( $parts );
    }
}
