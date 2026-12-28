<?php

namespace Easy_MCP_AI\Tools\Sucuri;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Sucuri_Store {

    const SUCCESSFUL_LOGINS = array( 'sucuri-lastlogins.php' );
    const FAILED_LOGINS     = array( 'sucuri-failedlogins.php', 'sucuri-oldfailedlogins.php' );
    const EVENTS            = array( 'sucuri-auditqueue.php' );

    const CHUNK = 65536;

    const MAX_BYTES = 67108864;

    const MAX_LINE = 1048576;

    private int $read = 0;

    private bool $stopped = false;

    public static function setting( string $name ) {
        $name   = 'sucuriscan_' . $name;
        $stored = \SucuriScanOption::getAllOptions();
        if ( array_key_exists( $name, $stored ) ) {
            return $stored[ $name ];
        }
        return get_option( $name, null ) ?? self::defaults()[ $name ] ?? null;
    }

    public static function sends_events(): bool {
        $key = self::setting( 'api_key' );
        return 'disabled' !== self::setting( 'api_service' )
            && defined( 'SUCURISCAN_API_URL' ) && ! empty( constant( 'SUCURISCAN_API_URL' ) )
            && is_string( $key ) && 1 === preg_match( '/^[a-z0-9]{32}$/', $key );
    }

    private static function defaults(): array {
        $defaults = array();
        $read     = static function ( $values ) use ( &$defaults ) {
            $defaults = (array) $values;
            return $values;
        };
        add_filter( 'sucuriscan_option_defaults', $read, PHP_INT_MAX );
        try {
            \SucuriScanOption::getDefaultOptionNames();
        } finally {
            remove_filter( 'sucuriscan_option_defaults', $read, PHP_INT_MAX );
        }
        return $defaults;
    }

    public function lines( array $files ): \Generator {
        foreach ( $files as $file ) {
            $path = (string) \SucuriScan::dataStorePath( $file );
            if ( self::is_absent( $path ) ) {
                continue;
            }
            $handle = is_file( $path ) ? @fopen( $path, 'rb' ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fopen
            if ( false === $handle ) {
                throw self::unreadable( $file );
            }
            try {
                yield from $this->lines_of( $handle, $file );
            } finally {
                fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
            }
        }
    }

    private static function is_absent( string $path ): bool {
        $folder = dirname( $path );
        if ( file_exists( $path ) || $folder === $path ) {
            return false;
        }
        return is_dir( $folder ) ? is_executable( $folder ) || '\\' === DIRECTORY_SEPARATOR : self::is_absent( $folder );
    }

    public function has_unread_entries(): bool {
        return $this->stopped;
    }

    private static function unreadable( string $file ): \RuntimeException {
        return new \RuntimeException( sprintf( 'Sucuri\'s log file %s could not be read.', $file ) );
    }

    private function lines_of( $handle, string $file ): \Generator {
        fseek( $handle, 0, SEEK_END );
        $at   = (int) ftell( $handle );
        $tail = '';
        while ( $at > 0 ) {
            if ( $this->read >= self::MAX_BYTES ) {
                $this->stopped = true;
                return;
            }
            $size = min( self::CHUNK, $at, self::MAX_BYTES - $this->read );
            $at  -= $size;
            fseek( $handle, $at );
            $chunk = (string) stream_get_contents( $handle, $size );
            if ( strlen( $chunk ) !== $size ) {
                throw self::unreadable( $file );
            }
            $this->read += $size;
            $lines       = explode( "\n", $chunk . $tail );
            $tail = $at > 0 ? substr( (string) array_shift( $lines ), 0, self::MAX_LINE + 1 ) : '';
            foreach ( array_reverse( $lines ) as $line ) {
                if ( '' !== trim( $line ) && strlen( $line ) <= self::MAX_LINE ) {
                    yield trim( $line );
                }
            }
        }
    }
}
