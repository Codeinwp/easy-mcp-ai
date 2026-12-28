<?php

namespace Easy_MCP_AI\Tools\UpdraftPlus;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Text_Redactor;
use Easy_MCP_AI\Url_Secrets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class UpdraftPlus_Site {

    const DATABASE = 'database';

    const METHODS = array(
        'UpdraftPlus'                           => array( 'backup_time_nonce', 'backups_dir_location', 'found_backup_complete_in_logfile', 'get_backupable_file_entities', 'get_canonical_service_list', 'get_logfile_name', 'is_hosting_backup_limit_reached', 'jobdata_getarray', 'just_one' ),
        'UpdraftPlus_Options'                   => array( 'get_updraft_option', 'user_can_manage' ),
        'UpdraftPlus_Backup_History'            => array( 'get_history' ),
        'UpdraftPlus_Filesystem_Functions'      => array( 'really_is_writable' ),
        'UpdraftPlus_Storage_Methods_Interface' => array( 'get_enabled_storage_objects_and_ids' ),
    );

    const ARCHIVE_NAME = '~[^\s/"\'<>:]*_[0-9a-f]{12}-[^\s/"\'<>:]+~';

    const TEXT_LENGTH = 500;

    public static function plugin(): object {
        return $GLOBALS['updraftplus'];
    }

    public static function require_access(): void {
        if ( ! isset( $GLOBALS['updraftplus'] ) || ! $GLOBALS['updraftplus'] instanceof \UpdraftPlus ) {
            throw self::refusal( 'UpdraftPlus is not active on this site.' );
        }
        foreach ( self::METHODS as $class => $methods ) {
            foreach ( $methods as $method ) {
                if ( ! method_exists( $class, $method ) ) {
                    throw self::refusal( sprintf( 'This version of UpdraftPlus has no %s::%s(), which these tools call.', $class, $method ) );
                }
            }
        }
        if ( ! \UpdraftPlus_Options::user_can_manage() ) {
            throw self::refusal( 'UpdraftPlus does not let this account manage backups.' );
        }
    }

    public static function refusal( string $message ): Detailed_Runtime_Error {
        return Detailed_Runtime_Error::for_validation( $message );
    }

    public static function setting( string $name, $default = null ) {
        return \UpdraftPlus_Options::get_updraft_option( $name, $default );
    }

    public static function components(): array {
        return array_merge( array( self::DATABASE ), array_map( 'strval', array_keys( self::plugin()->get_backupable_file_entities( true ) ) ) );
    }

    public static function default_components(): array {
        return array_values(
            array_filter(
                self::components(),
                static function ( string $component ): bool {
                    return self::DATABASE === $component || self::setting( 'updraft_include_' . $component, \apply_filters( 'updraftplus_defaultoption_include_' . $component, true ) );
                }
            )
        );
    }

    public static function remote_storage(): array {
        $chosen = self::plugin()->get_canonical_service_list();
        return self::storage_names( (array) self::plugin()->just_one( array_keys( \UpdraftPlus_Storage_Methods_Interface::get_enabled_storage_objects_and_ids( $chosen ) ) ) );
    }

    public static function storage_names( array $services ): array {
        $names = array();
        foreach ( self::plugin()->get_canonical_service_list( $services ) as $service ) {
            $names[] = (string) ( self::plugin()->backup_methods[ $service ] ?? $service );
        }
        return $names;
    }

    public static function retention(): array {
        $files    = self::setting( 'updraft_retain', 2 );
        $files    = is_numeric( $files ) ? (int) $files : 1;
        $database = self::setting( 'updraft_retain_db', $files );
        return array(
            'files'    => $files,
            'database' => is_numeric( $database ) ? (int) $database : 1,
        );
    }

    public static function last_backup(): array {
        $last = self::setting( 'updraft_last_backup', array() );
        return is_array( $last ) ? $last : array();
    }

    public static function last_backup_messages( string $level ): array {
        $messages = array();
        foreach ( (array) ( self::last_backup()['errors'] ?? array() ) as $entry ) {
            if ( $level !== ( is_array( $entry ) ? $entry['level'] ?? 'error' : 'error' ) ) {
                continue;
            }
            $message = is_array( $entry ) ? $entry['message'] ?? '' : $entry;
            $message = \is_wp_error( $message ) ? $message->get_error_message() : $message;
            if ( is_string( $message ) && '' !== $message ) {
                $messages[] = self::shown( $message );
            }
        }
        return array_values( array_unique( $messages ) );
    }

    public static function shown( string $text ): string {
        $text    = html_entity_decode( \wp_strip_all_tags( $text, true ), ENT_QUOTES, 'UTF-8' );
        $folders = array(
            self::plugin()->backups_dir_location() => '[backup folder]',
            WP_CONTENT_DIR                         => '[wp-content]',
            rtrim( ABSPATH, '/' )                  => '[site folder]',
        );
        $text    = str_replace( array_keys( $folders ), array_values( $folders ), $text );
        $text    = (string) preg_replace( self::ARCHIVE_NAME, '[backup file]', $text );
        return Text_Redactor::utf8_head( (string) Text_Redactor::redact( Url_Secrets::mask( $text ) ), self::TEXT_LENGTH );
    }
}
