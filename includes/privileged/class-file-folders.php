<?php
namespace Easy_MCP_AI\Privileged;

use Easy_MCP_AI\Ascii;
use Easy_MCP_AI\Privileged\Files_Read\Resolver;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class File_Folders {

    const NAME = 'EASY_MCP_AI_FILE_FOLDERS';

    const EXTENSIONS = array( 'html', 'htm', 'css', 'js', 'mjs', 'json', 'txt', 'md', 'svg', 'xml' );

    const NAME_PATTERN = '/\A[a-z0-9_-]{1,32}\z/';

    const MAX_FOLDERS = 50;

    const BLANKS = " \t\n\r";

    private $folders = array();

    private $wordpress = array();

    public function __construct( $raw, string $site_root, array $wordpress_dirs ) {
        foreach ( $wordpress_dirs as $dir ) {
            $real = Resolver::real_dir( (string) $dir );
            if ( null !== $real ) {
                $this->wordpress[] = $real;
            }
        }
        $site = Resolver::real_dir( $site_root );
        foreach ( self::entries( $raw ) as $name => $path ) {
            if ( count( $this->folders ) >= self::MAX_FOLDERS ) {
                break;
            }
            $real = Resolver::real_dir( self::is_absolute( $path ) ? $path : rtrim( $site_root, '/\\' ) . '/' . $path );
            if ( null !== $real && ! self::is_filesystem_root( $real ) && ! self::in_dot_folder( $real, $site ) && ! $this->in_wordpress( $real ) ) {
                $this->folders[ $name ] = $real;
            }
        }
    }

    public static function for_site(): self {
        $dirs = array( (string) WP_CONTENT_DIR, ABSPATH . 'wp-admin', ABSPATH . 'wp-includes' );
        foreach ( array( 'WP_PLUGIN_DIR', 'WPMU_PLUGIN_DIR', 'EASY_MCP_AI_PLUGIN_DIR' ) as $constant ) {
            if ( defined( $constant ) ) {
                $dirs[] = (string) constant( $constant );
            }
        }
        if ( function_exists( 'wp_upload_dir' ) ) {
            $uploads = \wp_upload_dir( null, false );
            if ( ! empty( $uploads['basedir'] ) ) {
                $dirs = array_merge( $dirs, Resolver::upload_dirs( (string) $uploads['basedir'], function_exists( 'is_multisite' ) && \is_multisite() ) );
            }
        }
        return new self( self::raw(), (string) ABSPATH, $dirs );
    }

    public function names(): array {
        return array_map( 'strval', array_keys( $this->folders ) );
    }

    public function dir( string $name ): ?string {
        return $this->folders[ $name ] ?? null;
    }

    public function wordpress_dirs(): array {
        return $this->wordpress;
    }

    public function in_wordpress( string $real ): bool {
        $probe = Ascii::lower( rtrim( str_replace( '\\', '/', $real ), '/' ) . '/' );
        foreach ( $this->wordpress as $dir ) {
            if ( 0 === strpos( $probe, Ascii::lower( $dir ) ) ) {
                return true;
            }
        }
        return false;
    }

    public function not_listed( string $name ): string {
        if ( array() === $this->folders ) {
            return 'This site lists no folder outside wp-content, so `folder` cannot be used and nothing was changed. Folders are listed in wp-config.php: define( \'' . self::NAME . '\', \'site=., legacy=old-site\' );';
        }
        $shown = 1 === preg_match( '/\A[A-Za-z0-9_-]{1,32}\z/', $name ) ? '"' . $name . '"' : 'That value';
        return sprintf( '%1$s is not a folder listed on this site, so nothing was changed. Leave `folder` out for a file under wp-content. Listed: %2$s.', $shown, implode( ', ', $this->names() ) );
    }

    private static function raw() {
        if ( defined( self::NAME ) ) {
            return constant( self::NAME );
        }
        $env = getenv( self::NAME );
        return false === $env ? null : $env;
    }

    private static function entries( $raw ): array {
        $pairs = array();
        if ( is_string( $raw ) ) {
            foreach ( (array) preg_split( '/[,\r\n]+/', $raw ) as $entry ) {
                $parts = explode( '=', (string) $entry, 2 );
                if ( 2 === count( $parts ) ) {
                    $pairs[] = $parts;
                }
            }
        } elseif ( is_array( $raw ) ) {
            foreach ( $raw as $name => $path ) {
                $pairs[] = array( (string) $name, $path );
            }
        }
        $entries = array();
        foreach ( $pairs as $pair ) {
            $name = Ascii::lower( trim( $pair[0], self::BLANKS ) );
            $path = is_string( $pair[1] ) ? trim( $pair[1], self::BLANKS ) : '';
            if ( '' !== $path && 1 === preg_match( self::NAME_PATTERN, $name ) && ! isset( $entries[ $name ] ) ) {
                $entries[ $name ] = $path;
            }
        }
        return $entries;
    }

    private static function is_absolute( string $path ): bool {
        return '/' === $path[0] || 1 === preg_match( '/\A[A-Za-z]:[\\\\\/]/', $path );
    }

    private static function is_filesystem_root( string $real ): bool {
        return '/' === $real || 1 === preg_match( '/\A[A-Za-z]:\/\z/', $real );
    }

    private static function in_dot_folder( string $real, ?string $site ): bool {
        $names  = explode( '/', $real );
        $shared = explode( '/', (string) $site );
        foreach ( $names as $depth => $name ) {
            if ( ( $shared[ $depth ] ?? null ) !== $name ) {
                return array() !== preg_grep( '/\A\./', array_slice( $names, $depth ) );
            }
        }
        return false;
    }
}
