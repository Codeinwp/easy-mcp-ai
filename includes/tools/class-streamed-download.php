<?php
namespace Easy_MCP_AI\Tools;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Streamed_Download {

    public static function target_unwritable( string $file, bool $created ): bool {
        if ( ! wp_is_writable( dirname( $file ) ) ) {
            return true;
        }
        if ( ! is_file( $file ) ) {
            return $created;
        }
        return ! wp_is_writable( $file );
    }

    public static function can_grow( string $file ): bool {
        // phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors -- the probe measures PHP's own temporary folder, as the transport writes it, and a full disk's warning is the answer.
        $handle = @fopen( $file, 'ab' );
        if ( false === $handle ) {
            return false;
        }
        $stat = @fstat( $handle );
        if ( ! is_array( $stat ) ) {
            fclose( $handle );
            return false;
        }
        $grew     = 1 === @fwrite( $handle, "\0" ) && @fflush( $handle );
        $restored = @ftruncate( $handle, (int) $stat['size'] );
        fclose( $handle );
        // phpcs:enable
        clearstatcache( true, $file );
        return $grew && $restored;
    }

    public static function refusal( string $outcome ): Detailed_Runtime_Error {
        return new Detailed_Runtime_Error(
            sprintf( 'The site could not write the download to its temporary folder (its disk may be full, or the folder not writable), so %s.', $outcome ),
            'The URL is not the cause, so a fresh URL will not help. Ask the site administrator or host to free disk space, or to fix the temporary folder (WP_TEMP_DIR).'
        );
    }
}
