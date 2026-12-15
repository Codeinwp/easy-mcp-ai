<?php

namespace Easy_MCP_AI\Tools\Media;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Attachment_Write_Guard {

    const FRAMES = 12;

    public static function before_copy( $threshold, $imagesize = null, $file = '', $attachment_id = 0 ) {
        self::refuse_elsewhere( $attachment_id, is_string( $file ) ? $file : '' );
        return $threshold;
    }

    public static function before_sizes( $sizes, $image_meta = null, $attachment_id = 0 ) {
        self::refuse_elsewhere( $attachment_id );
        return $sizes;
    }

    public static function before_missing_sizes( $missing, $image_meta = null, $attachment_id = 0 ) {
        if ( self::asked_by_the_writer() ) {
            self::refuse_elsewhere( $attachment_id );
        }
        return $missing;
    }

    private static function asked_by_the_writer(): bool {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- No argument tells the writer from a read.
        foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, self::FRAMES ) as $frame ) {
            if ( 'wp_update_image_subsizes' === $frame['function'] && ! isset( $frame['class'] ) ) {
                return true;
            }
        }
        return false;
    }

    private static function refuse_elsewhere( $attachment_id, string $file = '' ): void {
        $id = is_numeric( $attachment_id ) ? (int) $attachment_id : 0;
        if ( $id <= 0 || Own_Uploads::holds_files_of( $id, $file ) ) {
            return;
        }
        throw Detailed_Runtime_Error::for_validation( sprintf( 'The file of media %d is not in this site\'s uploads folder, so no image sizes are made for it in a tool call: WordPress would save them beside that file. No image file was written.', $id ) );
    }
}
