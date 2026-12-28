<?php
namespace Easy_MCP_AI\Tools\Media;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Upload_Type_Check {

    const HOOK = 'wp_check_filetype_and_ext';

    const PREFILTER = 'wp_handle_sideload_prefilter';

    const MOVED = 'wp_handle_upload';

    const DELETE = 'wp_delete_file';

    const DERIVED = '-(?:\\d+x\\d+|scaled|rotated|pdf(?:-\\d+x\\d+)?)\\.[A-Za-z0-9]+';

    const MARKUP_TYPES = array(
        'application/xml',
        'application/xhtml+xml',
        'image/svg',
        'application/javascript',
        'application/x-javascript',
        'application/ecmascript',
        'application/x-httpd-php',
        'application/x-php',
    );

    public static function check( string $path, string $filename, string $not_allowed = 'File type is not allowed for upload.' ): array {
        try {
            return self::answer( $path, $filename, $not_allowed ) + array( 'sha256' => null );
        } catch ( \InvalidArgumentException $refused ) {
            if ( ! has_filter( self::PREFILTER ) ) {
                throw $refused;
            }
            return self::answer_after_prefilters( $path, $filename, $not_allowed );
        }
    }

    public static function sideload( array $file_array, int $post_id, array $post_data, ?string $sha256 ) {
        if ( null === $sha256 ) {
            return media_handle_sideload( $file_array, $post_id, null, $post_data );
        }
        global $wp_current_filter;
        $moved    = null;
        $existing = null;
        $first    = self::first_in_line( self::MOVED );
        $depth    = is_array( $wp_current_filter ) ? count( $wp_current_filter ) + 1 : 1;
        $recorder = static function ( $upload, $context = '' ) use ( &$moved, &$existing, $depth ) {
            if ( null === $moved && 'sideload' === $context && count( (array) ( $GLOBALS['wp_current_filter'] ?? array() ) ) === $depth
                && is_array( $upload ) && isset( $upload['file'] ) && is_string( $upload['file'] ) && '' !== $upload['file'] ) {
                $moved    = $upload['file'];
                $existing = self::lookalikes( $moved );
            }
            return $upload;
        };
        add_filter( self::MOVED, $recorder, PHP_INT_MIN, 2 );
        try {
            $result = media_handle_sideload( $file_array, $post_id, null, $post_data );
        } catch ( \Throwable $thrown ) {
            self::delete_temp( $file_array );
            if ( $first && null !== $moved && ! self::holds( $moved, $sha256 ) ) {
                self::delete_owned( $moved, $existing );
            }
            throw $thrown;
        } finally {
            remove_filter( self::MOVED, $recorder, PHP_INT_MIN );
        }
        $owned = $first ? $moved : null;
        if ( ! is_wp_error( $result ) ) {
            self::confirm_stored( (int) $result, $sha256, $owned, $existing );
            return $result;
        }
        if ( null === $moved ) {
            return $result;
        }
        clearstatcache( true, $moved );
        if ( ! self::exists( $moved ) || self::holds( $moved, $sha256 ) ) {
            return $result;
        }
        $said    = 'WordPress said: ' . $result->get_error_message();
        $deleted = null !== $owned && self::delete_owned( $owned, $existing );
        self::delete_temp( $file_array );
        if ( $deleted ) {
            throw new Detailed_Runtime_Error( 'WordPress stored the file, then refused the attachment. A plugin had changed the file from the one this tool checked, so it was deleted. Nothing was uploaded.', $said ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $where = self::uploads_relative( $moved );
        throw new Detailed_Runtime_Error(
            'WordPress stored the file, then refused the attachment. The file may not be the one this tool checked and was not deleted: ask an administrator to delete it.',
            $said . ( '' !== $where ? ' The file is ' . $where . ' in the uploads folder.' : '' ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        );
    }

    private static function confirm_stored( int $attachment_id, string $sha256, ?string $owned, ?array $existing ): void {
        $file = function_exists( 'wp_get_original_image_path' ) ? wp_get_original_image_path( $attachment_id, true ) : false;
        $file = is_string( $file ) && '' !== $file ? $file : get_attached_file( $attachment_id, true );
        if ( is_string( $file ) && '' !== $file && is_readable( $file ) && hash_equals( $sha256, (string) hash_file( 'sha256', $file ) ) ) {
            return;
        }
        $attached = get_attached_file( $attachment_id, true );
        $attached = is_string( $attached ) ? $attached : '';
        $meta     = wp_get_attachment_metadata( $attachment_id, true );
        $backups  = get_post_meta( $attachment_id, '_wp_attachment_backup_sizes', true );
        $stored   = is_string( $file ) && '' !== $file ? $file : $attached;
        $foreign = null !== $owned && '' !== $stored && ! self::named_after( $owned, $stored, $existing );
        $kept    = false;
        try {
            self::deleting(
                static function ( string $path ) use ( $owned, $existing ): bool {
                    return null !== $owned && self::owns( $owned, $path, $existing );
                },
                static function () use ( $attachment_id, $attached, $meta, $backups, $foreign, &$kept ): void {
                    wp_delete_attachment( $attachment_id, true );
                    $kept = null !== get_post( $attachment_id );
                    if ( $kept && ! $foreign && '' !== $attached ) {
                        wp_delete_attachment_files( $attachment_id, is_array( $meta ) ? $meta : array(), $backups, $attached );
                    }
                }
            );
        } finally {
            if ( null !== $owned && ! self::holds( $owned, $sha256 ) ) {
                self::delete_owned( $owned, $existing );
            }
        }
        if ( $foreign ) {
            self::refuse_foreign( $attachment_id, $kept, $stored, self::exists( $owned ) ? (string) $owned : '' );
        }
        $left = array_filter(
            array( $file, $attached ),
            static function ( $path ): bool {
                return self::exists( $path );
            }
        );
        if ( ! $kept && array() === $left ) {
            throw new \RuntimeException( 'A plugin on this site changed the file while WordPress stored it, so it is not the file this tool checked; the upload was removed. Upload it in the Media Library instead.' );
        }
        $changed = 'A plugin on this site changed the file while WordPress stored it, so it is not the file this tool checked. ';
        if ( ! $kept ) {
            $what = sprintf( 'Attachment %d was removed, but its file remains: ask an administrator to delete it.', $attachment_id );
        } elseif ( array() === $left ) {
            $what = sprintf( 'The file was deleted; a plugin kept attachment %d: delete it in the Media Library.', $attachment_id );
        } else {
            $what = sprintf( 'Attachment %d and its file remain, kept by a plugin: delete it in the Media Library.', $attachment_id );
        }
        throw new \RuntimeException( $changed . $what ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function refuse_foreign( int $attachment_id, bool $kept, string $stored, string $ours_left ): void {
        $record = $kept ? sprintf( 'A plugin kept attachment %d', $attachment_id ) : sprintf( 'Attachment %d was removed', $attachment_id );
        $where  = self::uploads_relative( $stored );
        $theirs = '' !== $where ? 'The attachment\'s file is ' . $where . ' in the uploads folder.' : 'The attachment\'s file is outside the uploads folder.';
        $ours   = '' === $ours_left ? ' The file this tool sent was deleted.' : ' The file this tool sent remains' . ( '' !== self::uploads_relative( $ours_left ) ? ', as ' . self::uploads_relative( $ours_left ) . ' in the uploads folder' : '' ) . ': ask an administrator to delete it.';
        throw new Detailed_Runtime_Error(
            'A plugin on this site stored the upload as a file this tool did not check. ' . $record . '; its file was not created by this tool and was not touched.' . ( '' === $ours_left ? '' : ' See the details.' ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            $theirs . $ours // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        );
    }

    private static function holds( string $path, string $sha256 ): bool {
        return null !== self::identity( $path ) && hash_equals( $sha256, (string) hash_file( 'sha256', $path ) );
    }

    private static function named_after( string $owned, string $path, ?array $existing ): bool {
        $folder = realpath( dirname( $owned ) );
        if ( false === $folder || realpath( dirname( $path ) ) !== $folder ) {
            return false;
        }
        $name = wp_basename( $path );
        $own  = wp_basename( $owned );
        if ( $name === $own ) {
            return true;
        }
        return null !== $existing && ! in_array( $name, $existing, true ) && self::derived_from( $own, $name );
    }

    private static function derived_from( string $own, string $name ): bool {
        return 1 === preg_match( '/\A' . preg_quote( pathinfo( $own, PATHINFO_FILENAME ), '/' ) . self::DERIVED . '\z/', $name );
    }

    private static function lookalikes( string $moved ): ?array {
        $names = @scandir( dirname( $moved ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- an unreadable folder is answered with null.
        if ( false === $names ) {
            return null;
        }
        $own = wp_basename( $moved );
        return array_values(
            array_filter(
                $names,
                static function ( $name ) use ( $own ): bool {
                    return is_string( $name ) && self::derived_from( $own, $name );
                }
            )
        );
    }

    private static function owns( string $owned, string $path, ?array $existing ): bool {
        if ( ( function_exists( 'wp_is_stream' ) && ( wp_is_stream( $path ) || wp_is_stream( $owned ) ) ) || null === self::identity( $path ) || ! self::in_uploads( $path ) ) {
            return false;
        }
        return self::named_after( $owned, $path, $existing );
    }

    private static function in_uploads( string $path ): bool {
        $uploads = wp_get_upload_dir();
        $base    = isset( $uploads['basedir'] ) && is_string( $uploads['basedir'] ) ? realpath( $uploads['basedir'] ) : false;
        $real    = realpath( $path );
        return false !== $base && false !== $real && 0 === strpos( $real, rtrim( $base, '/\\' ) . DIRECTORY_SEPARATOR );
    }

    private static function deleting( callable $ours, callable $delete ): void {
        $gate = static function ( $path ) use ( $ours ) {
            return is_string( $path ) && '' !== $path && $ours( $path ) ? $path : '';
        };
        add_filter( self::DELETE, $gate, PHP_INT_MAX );
        try {
            $delete();
        } finally {
            remove_filter( self::DELETE, $gate, PHP_INT_MAX );
        }
    }

    private static function delete_owned( string $owned, ?array $existing ): bool {
        if ( ! self::owns( $owned, $owned, $existing ) ) {
            return false;
        }
        try {
            self::deleting(
                static function ( string $path ) use ( $owned, $existing ): bool {
                    return self::owns( $owned, $path, $existing );
                },
                static function () use ( $owned ): void {
                    \wp_delete_file( $owned );
                }
            );
        } catch ( \Throwable $ignored ) {
            self::unlink_if( $owned, self::owns( $owned, $owned, $existing ) );
        }
        clearstatcache( true, $owned );
        return ! self::exists( $owned );
    }

    private static function exists( $path ): bool {
        return is_string( $path ) && '' !== $path && ( file_exists( $path ) || is_link( $path ) );
    }

    private static function unlink_if( string $path, bool $ours ): void {
        if ( $ours ) {
            @unlink( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.unlink_unlink -- wp_delete_file() threw for this file of the call's own.
        }
    }

    private static function delete_temp( array $file_array ): void {
        $tmp = isset( $file_array['tmp_name'] ) && is_string( $file_array['tmp_name'] ) ? $file_array['tmp_name'] : '';
        if ( ! self::exists( $tmp ) ) {
            return;
        }
        $identity = self::identity( $tmp );
        try {
            self::deleting(
                static function ( string $path ) use ( $tmp ): bool {
                    return $path === $tmp;
                },
                static function () use ( $tmp ): void {
                    \wp_delete_file( $tmp );
                }
            );
        } catch ( \Throwable $ignored ) {
            clearstatcache( true, $tmp );
            self::unlink_if( $tmp, null !== $identity && self::identity( $tmp ) === $identity );
        }
    }

    private static function uploads_relative( string $path ): string {
        $uploads = wp_get_upload_dir();
        $base    = isset( $uploads['basedir'] ) && is_string( $uploads['basedir'] ) ? rtrim( $uploads['basedir'], '/\\' ) . '/' : '';
        return '' !== $base && 0 === strpos( $path, $base ) ? substr( $path, strlen( $base ) ) : '';
    }

    private static function answer_after_prefilters( string $path, string $filename, string $not_allowed ): array {
        $copy = tempnam( get_temp_dir(), 'emai' );
        if ( false === $copy || ! copy( $path, $copy ) ) {
            if ( false !== $copy ) {
                \wp_delete_file( $copy );
            }
            throw new \RuntimeException( 'Failed to write temporary file.' );
        }
        $own = self::identity( $copy );
        $hold   = null !== $own ? fopen( $copy, 'rb' ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- held, never read.
        $file   = null;
        $hooked = self::hooked();
        try {
            $declared = wp_check_filetype( $filename );
            $file     = apply_filters(
                self::PREFILTER,
                array(
                    'name'     => $filename,
                    'tmp_name' => $copy,
                    'type'     => (string) $declared['type'],
                    'size'     => (int) filesize( $copy ),
                )
            );
            $error = is_array( $file ) && isset( $file['error'] ) ? $file['error'] : 0;
            if ( ! is_numeric( $error ) && $error ) {
                throw new \InvalidArgumentException( (string) $error . ' Nothing was uploaded.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( is_numeric( $error ) && $error > 0 ) {
                throw new \InvalidArgumentException( sprintf( 'A plugin on this site refused the file before WordPress checked it (upload error %d). Nothing was uploaded.', (int) $error ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( ! is_array( $file ) || ! is_string( $file['name'] ?? null ) || '' === $file['name'] || ( $file['tmp_name'] ?? null ) !== $copy ) {
                throw new \InvalidArgumentException( 'A plugin on this site renames or replaces an uploaded file before WordPress checks it, so this tool cannot check the file WordPress would store. Nothing was uploaded; upload it in the Media Library instead.' );
            }
            return self::answer( $copy, $file['name'], $not_allowed ) + array( 'sha256' => (string) hash_file( 'sha256', $copy ) );
        } finally {
            self::rehook( $hooked );
            $moved = is_array( $file ) && isset( $file['tmp_name'] ) && is_string( $file['tmp_name'] ) ? $file['tmp_name'] : '';
            $ours  = '' !== $moved && $moved !== $copy && null !== $own && $own === self::identity( $moved );
            self::deleting(
                static function ( string $path ) use ( $copy, $moved, $ours ): bool {
                    return $path === $copy || ( $ours && $path === $moved );
                },
                static function () use ( $copy, $moved, $ours ): void {
                    \wp_delete_file( $copy );
                    if ( $ours ) {
                        \wp_delete_file( $moved );
                    }
                }
            );
            if ( is_resource( $hold ) ) {
                fclose( $hold ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
            }
        }
    }

    private static function hooked(): array {
        global $wp_filter;
        $hooked = array();
        foreach ( is_array( $wp_filter ) ? $wp_filter : array() as $hook => $object ) {
            if ( ! is_object( $object ) || ! isset( $object->callbacks ) || ! is_array( $object->callbacks ) ) {
                continue;
            }
            foreach ( $object->callbacks as $priority => $callbacks ) {
                foreach ( (array) $callbacks as $id => $callback ) {
                    if ( is_array( $callback ) && isset( $callback['function'] ) ) {
                        $hooked[ (string) $hook ][ $priority ][ (string) $id ] = array( $callback['function'], (int) ( $callback['accepted_args'] ?? 1 ) );
                    }
                }
            }
        }
        return $hooked;
    }

    private static function rehook( array $before ): void {
        $now = self::hooked();
        foreach ( $before as $hook => $priorities ) {
            foreach ( $priorities as $priority => $callbacks ) {
                $here = $now[ $hook ][ $priority ] ?? array();
                if ( array_keys( array_intersect_key( $here, $callbacks ) ) === array_keys( $callbacks ) ) {
                    foreach ( $callbacks as $id => $callback ) {
                        if ( $here[ $id ] !== $callback ) {
                            add_filter( $hook, $callback[0], $priority, $callback[1] );
                        }
                    }
                    continue;
                }
                foreach ( array_diff_key( $callbacks, $here ) as $callback ) {
                    add_filter( $hook, $callback[0], $priority, $callback[1] );
                }
                if ( count( $callbacks ) > 1 ) {
                    foreach ( $callbacks as $callback ) {
                        remove_filter( $hook, $callback[0], $priority );
                        add_filter( $hook, $callback[0], $priority, $callback[1] );
                    }
                }
            }
        }
        foreach ( self::hooked() as $hook => $priorities ) {
            foreach ( $priorities as $priority => $callbacks ) {
                foreach ( array_diff_key( $callbacks, $before[ $hook ][ $priority ] ?? array() ) as $callback ) {
                    remove_filter( $hook, $callback[0], $priority );
                }
            }
        }
    }

    private static function identity( string $path ): ?string {
        clearstatcache( true, $path );
        $stat = @lstat( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a path a plugin returned may not exist.
        if ( ! is_array( $stat ) || empty( $stat['ino'] ) || 0100000 !== ( $stat['mode'] & 0170000 ) ) {
            return null;
        }
        return $stat['dev'] . ':' . $stat['ino'];
    }

    private static function answer( string $path, string $filename, string $not_allowed ): array {
        $core   = self::core_answer( $path, $filename, $result );
        $type   = is_array( $result ) && ! empty( $result['type'] ) ? (string) $result['type'] : '';
        $ext    = is_array( $result ) && ! empty( $result['ext'] ) ? (string) $result['ext'] : '';
        $real   = null !== $core ? $core['real_mime'] : '';
        $actual = '' !== $real ? $real : 'another type';

        if ( '' === $type || '' === $ext ) {
            $declared = wp_check_filetype( $filename );
            if ( empty( $declared['type'] ) ) {
                throw new \InvalidArgumentException( $not_allowed );
            }
            throw new Detailed_Tool_Error(
                sprintf( 'WordPress does not accept this file as %1$s: its content reads as %2$s. Nothing was uploaded.', $declared['type'], $actual ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                'WordPress compares a file\'s content with the type its extension names, and the site\'s upload settings and plugins decide what it accepts for this account. Send the file under a name whose extension matches its content.'
            );
        }
        if ( self::guard_refuses( $core, $type, $filename ) ) {
            throw new Detailed_Tool_Error(
                sprintf( 'Refused: %1$s lacks unfiltered_html, and this file\'s content reads as %2$s, which can carry a script. Nothing was uploaded.', \Easy_MCP_AI\Auth\Role_Ceiling::who_lacks( 'unfiltered_html', 'this account' ), $actual ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                sprintf( 'WordPress\'s own check does not accept this content as %1$s; a plugin\'s upload rule on this site does. A browser can run a script in such a file when it is opened from the site, so this tool uploads it only for an account with the unfiltered_html capability. %2$s', $type, self::who_can() ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
        return array(
            'type' => $type,
            'name' => ! empty( $result['proper_filename'] ) ? (string) $result['proper_filename'] : $filename,
        );
    }

    private static function core_answer( string $path, string $filename, &$result ): ?array {
        global $wp_current_filter;
        $core     = null;
        $first    = self::first_in_line( self::HOOK );
        $depth    = is_array( $wp_current_filter ) ? count( $wp_current_filter ) + 1 : 1;
        $recorder = static function ( $data, $file, $name, $mimes, $real_mime ) use ( &$core, $path, $filename, $first, $depth ) {
            if ( null === $core && count( (array) ( $GLOBALS['wp_current_filter'] ?? array() ) ) === $depth && $file === $path && $name === $filename && null === $mimes ) {
                $core = array(
                    'type'      => is_array( $data ) && ! empty( $data['type'] ) ? (string) $data['type'] : '',
                    'real_mime' => is_string( $real_mime ) ? $real_mime : '',
                    'first'     => $first,
                );
            }
            return $data;
        };
        add_filter( self::HOOK, $recorder, PHP_INT_MIN, 5 );
        try {
            $result = wp_check_filetype_and_ext( $path, $filename );
        } finally {
            remove_filter( self::HOOK, $recorder, PHP_INT_MIN );
        }
        return $core;
    }

    private static function first_in_line( string $hook ): bool {
        global $wp_filter;
        $hook = $wp_filter[ $hook ] ?? null;
        return ! is_object( $hook ) || ! isset( $hook->callbacks ) || ! is_array( $hook->callbacks ) || empty( $hook->callbacks[ PHP_INT_MIN ] );
    }

    private static function guard_refuses( ?array $core, string $type, string $filename ): bool {
        if ( null !== $core && $core['first'] && '' !== $core['type'] ) {
            return false;
        }
        if ( current_user_can( 'unfiltered_html' ) ) {
            return false;
        }
        $real = null !== $core ? strtolower( $core['real_mime'] ) : '';
        if ( 'image/svg+xml' === $type && 'text/xml' === $real && 'image/svg+xml' === wp_check_filetype( $filename )['type'] ) {
            return false;
        }
        return '' === $real || 0 === strpos( $real, 'text/' ) || '+xml' === substr( $real, -4 ) || in_array( $real, self::MARKUP_TYPES, true );
    }

    private static function who_can(): string {
        if ( defined( 'DISALLOW_UNFILTERED_HTML' ) && DISALLOW_UNFILTERED_HTML ) {
            return 'No account on this site has it (DISALLOW_UNFILTERED_HTML is set): upload the file in the Media Library instead.';
        }
        if ( \Easy_MCP_AI\Auth\Role_Ceiling::refuses( (int) get_current_user_id(), 'unfiltered_html' ) ) {
            return 'This account has it, but this connection is limited to a role without it: connect again with another role or access level, or upload the file in the Media Library.';
        }
        if ( is_multisite() ) {
            return 'On this network only super admins have it; the Media Library is the other way to upload the file.';
        }
        return 'Editors and administrators have it by default; the Media Library is the other way to upload the file.';
    }
}
