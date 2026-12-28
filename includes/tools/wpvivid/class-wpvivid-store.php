<?php

namespace Easy_MCP_AI\Tools\Wpvivid;

use Easy_MCP_AI\Builders\Addons\Stored_Option;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Text_Redactor;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Wpvivid_Store {

    const BACKUPS = 'wpvivid_backup_list';

    const TASKS = 'wpvivid_task_list';

    const RUN_HOOK = 'wpvivid_backup_2_schedule_event';

    const PREPARED_FOR = 60;

    const NEEDS = array(
        'WPvivid_Backup_2'      => array( 'pre_new_backup', 'is_tasks_backup_running' ),
        'WPvivid_Backup_Task_2' => array( 'is_task_canceled' ),
        'WPvivid_Backup_Item'   => array( 'get_backup_path', 'get_file_info' ),
        'WPvivid_Backuplist'    => array( 'get_oldest_backup_id' ),
        'WPvivid_Setting'       => array( 'get_backupdir' ),
        'WPvivid_taskmanager'   => array( 'delete_task' ),
        'WPvivid_Option'        => array( 'get_last_backup_message' ),
    );

    public static function require_access(): void {
        if ( \is_multisite() ) {
            throw self::refusal( 'WPvivid Backup without its Pro version does not support a WordPress network, so these tools do not run on one.' );
        }
        $engine = self::plugin()->backup2 ?? null;
        if ( ! is_object( $engine ) ) {
            throw self::refusal( 'WPvivid Backup is not active on this site.' );
        }
        foreach ( self::NEEDS as $class => $methods ) {
            foreach ( $methods as $method ) {
                if ( ! method_exists( $class, $method ) ) {
                    throw self::refusal( sprintf( 'This version of WPvivid Backup has no %1$s::%2$s(), which these tools call. They were measured on 0.9.141.', $class, $method ) );
                }
            }
        }
        if ( ! \apply_filters( 'wpvivid_ajax_check_security', \current_user_can( 'manage_options' ) ) ) {
            throw self::refusal( 'WPvivid Backup does not admit this account.' );
        }
    }

    private static function plugin(): ?object {
        return is_object( $GLOBALS['wpvivid_plugin'] ?? null ) ? $GLOBALS['wpvivid_plugin'] : null;
    }

    public static function refusal( string $message ): Detailed_Runtime_Error {
        return Detailed_Runtime_Error::for_validation( $message . ' Nothing was changed.' );
    }

    public static function backups(): array {
        $backups = array_filter( (array) \get_option( self::BACKUPS, array() ), 'is_array' );
        uasort(
            $backups,
            static function ( array $a, array $b ): int {
                return (int) ( $b['create_time'] ?? 0 ) <=> (int) ( $a['create_time'] ?? 0 );
            }
        );
        return $backups;
    }

    public static function describe( string $id, array $backup ): array {
        $files = array_values( (array) ( $backup['backup']['files'] ?? array() ) );
        $item  = new \WPvivid_Backup_Item( $backup );
        $names = array();
        foreach ( array_column( $files, 'file_name' ) as $name ) {
            if ( is_file( $item->get_backup_path( $name ) ) ) {
                $names[] = $name;
            }
        }
        return array(
            'id'             => $id,
            'created_at'     => self::time( $backup['create_time'] ?? 0 ),
            'type'           => (string) ( $backup['type'] ?? '' ),
            'contains'       => self::contains( $item, $names ),
            'size_bytes'     => (int) array_sum( array_column( $files, 'size' ) ),
            'files'          => count( $files ),
            'files_on_site'  => count( $names ),
            'remote_storage' => array_values( array_unique( array_map( 'strval', array_column( (array) ( $backup['remote'] ?? array() ), 'type' ) ) ) ),
            'locked'         => self::is_locked( $backup ),
        );
    }

    private static function contains( object $item, array $names ): ?array {
        $holds = array();
        foreach ( $names as $name ) {
            $parts = array( $name );
            if ( false !== strpos( $name, '_backup_all' ) ) {
                $info  = $item->get_file_info( $name );
                $parts = array_keys( (array) ( is_array( $info ) ? $info['child_file'] ?? array() : array() ) );
            }
            foreach ( $parts as $part ) {
                $holds[ 1 === preg_match( '/_backup_(?:additional_)?db\b/', (string) $part ) ? 'database' : 'files' ] = true;
            }
        }
        ksort( $holds );
        return array() === $holds ? null : array_keys( $holds );
    }

    private static function is_locked( array $backup ): bool {
        return 1 === (int) ( $backup['lock'] ?? 0 );
    }

    public static function kept(): int {
        $settings = \get_option( 'wpvivid_common_setting', array() );
        return (int) ( empty( $settings ) ? WPVIVID_DEFAULT_BACKUP_COUNT : $settings['max_backup_count'] ?? WPVIVID_MAX_BACKUP_COUNT );
    }

    public static function removed_by_next( bool $locked = false ): array {
        $kept     = self::kept();
        $unlocked = array_filter(
            (array) \get_option( self::BACKUPS, array() ),
            static function ( $backup ): bool {
                return is_array( $backup ) && ! self::is_locked( $backup );
            }
        );
        $removed  = array();
        $room_for = $locked ? $kept : $kept - 1;
        if ( count( $unlocked ) >= $kept ) {
            $room_for = min( $room_for, count( $unlocked ) - 1 );
        }
        while ( count( $unlocked ) > $room_for ) {
            $id = \WPvivid_Backuplist::get_oldest_backup_id( $unlocked );
            if ( ! is_string( $id ) ) {
                break;
            }
            $removed[] = $id;
            unset( $unlocked[ $id ] );
        }
        return $removed;
    }

    public static function tasks(): array {
        return array_filter(
            (array) \get_option( self::TASKS, array() ),
            static function ( $task ): bool {
                return isset( $task['status']['str'] );
            }
        );
    }

    public static function due( string $id ): ?int {
        $due = \wp_next_scheduled( self::RUN_HOOK, array( $id ) );
        return is_int( $due ) ? $due : null;
    }

    public static function read_again(): void {
        Stored_Option::forget( array( self::TASKS, self::BACKUPS, 'wpvivid_common_setting', 'cron' ) );
    }

    public static function pending_task(): ?string {
        foreach ( self::tasks() as $id => $task ) {
            $state = $task['status']['str'];
            if ( in_array( $state, array( 'running', 'no_responds', 'wait_resume' ), true ) ) {
                return (string) $id;
            }
            if ( 'ready' === $state && ( null !== self::due( (string) $id ) || time() - (int) ( $task['status']['run_time'] ?? 0 ) < self::PREPARED_FOR ) ) {
                return (string) $id;
            }
        }
        return null;
    }

    public static function can_write(): bool {
        try {
            return \wp_is_writable( WP_CONTENT_DIR . '/' . \WPvivid_Setting::get_backupdir() );
        } catch ( \Throwable $unusable ) {
            return false;
        }
    }

    public static function start( string $contents, bool $locked ): string {
        $before = self::backups();
        $answer = array();
        try {
            $answer = self::plugin()->backup2->pre_new_backup(
                array(
                    'type'         => 'Manual',
                    'action'       => 'backup',
                    'backup_files' => $contents,
                    'local'        => '1',
                    'remote'       => '0',
                    'lock'         => $locked ? '1' : '0',
                )
            );
        } catch ( \Throwable $thrown ) {
            $answer = array( 'error' => $thrown->getMessage() );
        }
        $id = $answer['task_id'] ?? null;
        if ( ! is_string( $id ) || ! isset( self::tasks()[ $id ] ) ) {
            throw self::not_started( 'WPvivid did not take the backup: ' . self::reason( $answer['error'] ?? '' ), $before );
        }
        \wp_schedule_single_event( time(), self::RUN_HOOK, array( $id ) );
        if ( null === self::due( $id ) ) {
            \WPvivid_taskmanager::delete_task( $id );
            throw self::not_started( 'WordPress did not schedule the WP-Cron event that runs the backup.', $before );
        }
        \spawn_cron();
        return $id;
    }

    private static function not_started( string $message, array $before ): \RuntimeException {
        $gone = array_keys( array_diff_key( $before, self::backups() ) );
        return Detailed_Runtime_Error::fitted( $message . ' No backup was started.' . ( array() === $gone ? '' : sprintf( ' WPvivid had already removed %s from its list to make room.', implode( ', ', $gone ) ) ) );
    }

    public static function last_run(): array {
        return (array) \WPvivid_Option::get_last_backup_message();
    }

    public static function reason( $error ): string {
        $text = is_string( $error ) ? trim( \wp_strip_all_tags( $error ) ) : '';
        if ( 1 === preg_match( '/;msg:(.*);code:/s', $text, $wrapped ) ) {
            $text = $wrapped[1];
        }
        $text = (string) preg_replace( '~([\'"])(?:[A-Za-z]:)?[/\\\\].*[/\\\\].*\1(?!\w)~s', '$1(path)$1', $text );
        $text = (string) preg_replace( '~(?<![\w.])(?:[A-Za-z]:)?[/\\\\](?:[^"<>:/\\\\]*[^\s"<>:/\\\\][/\\\\])+(?:[^"<>:/\\\\]*\.\w{1,5}\b|[^\s\'"<>;,:]*)~', '(path)', $text );
        $text = (string) preg_replace( '~[^\s\'"<>;,()]+\.zip\b~i', '(archive)', $text );
        return '' === $text ? 'it gave no reason.' : rtrim( Text_Redactor::redact( $text ), '. ' ) . '.';
    }

    public static function time( $timestamp ): ?string {
        return is_numeric( $timestamp ) && $timestamp > 0 ? gmdate( 'Y-m-d\TH:i:s\Z', (int) $timestamp ) : null;
    }
}
