<?php

namespace Easy_MCP_AI\Tools\UpdraftPlus;

use Easy_MCP_AI\Tools\Site_Health\Site_Health_Guard;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Backup_Job {

    const START_HOOKS = array(
        'all'      => 'updraft_backupnow_backup_all',
        'files'    => 'updraft_backupnow_backup',
        'database' => 'updraft_backupnow_backup_database',
    );

    const RESUME_HOOK = 'updraft_backup_resume';

    const STARTED = 'easy_mcp_ai_updraftplus_started';

    const LOG_QUIET = 120;

    const EVENT_LATE = 600;

    const LOG_TAIL = 4000;

    const STOPPED = '/^[\d.]+ \(\d+\) (Failed to gain semaphore lock \(\w+\) - another backup .*|Backup aborted \(via filter\).*|User request for abort.*)/';

    const STAGES = array(
        'begun'                 => 'starting',
        'filescreating'         => 'creating the file archives',
        'filescreated'          => 'file archives created',
        'dbcreating'            => 'exporting the database',
        'dbcreated'             => 'database exported',
        'dbencrypting'          => 'encrypting the database',
        'dbencrypted'           => 'database encrypted',
        'partialclouduploading' => 'uploading to the remote storage',
        'clouduploading'        => 'uploading to the remote storage',
        'pruning'               => 'deleting older backups',
        'resumingforerrors'     => 'waiting to try again after an error',
    );

    public static function active(): ?string {
        $ids = array_map( array( __CLASS__, 'id_of' ), Site_Health_Guard::cron_events() );
        foreach ( array_filter( array_merge( $ids, array( self::just_started() ) ) ) as $id ) {
            if ( in_array( self::state( $id )['state'] ?? '', array( 'queued', 'running' ), true ) ) {
                return $id;
            }
        }
        return null;
    }

    public static function remember( string $id ): void {
        \set_transient( self::STARTED, $id, self::LOG_QUIET );
    }

    private static function just_started(): ?string {
        $id = \get_transient( self::STARTED );
        return is_string( $id ) ? $id : null;
    }

    public static function state( string $id ): ?array {
        $start = self::event( $id, self::START_HOOKS );
        if ( null !== $start ) {
            return array( 'state' => 'queued' ) + self::late( $start );
        }
        $job  = UpdraftPlus_Site::plugin()->jobdata_getarray( $id );
        $job  = is_array( $job ) ? $job : array();
        $log  = self::log_tail( $id );
        $stop = self::stopped_line( $log['lines'] );
        if ( null === $stop && ( 'finished' === ( $job['jobstatus'] ?? '' ) || array() !== $log['lines'] && UpdraftPlus_Site::plugin()->found_backup_complete_in_logfile( $id, false ) ) ) {
            return self::ended( $id );
        }
        $about  = self::about( $job );
        $resume = array() === $job ? null : self::event( $id, array( self::RESUME_HOOK ) );
        if ( null !== $resume ) {
            $activity = array( 'last_activity' => Site_Health_Guard::iso_utc( $log['written'] ) );
            return 'resumingforerrors' === ( $job['jobstatus'] ?? '' )
                ? array( 'state' => 'waiting_to_retry', 'retry_at' => Site_Health_Guard::iso_utc( $resume ) ) + $about + $activity + self::late( $resume )
                : array( 'state' => 'running' ) + $about + $activity + self::late( $resume );
        }
        if ( null !== $stop ) {
            return array( 'state' => 'failed', 'reason' => UpdraftPlus_Site::shown( $stop ) );
        }
        $last = UpdraftPlus_Site::last_backup();
        if ( $id === ( $last['backup_nonce'] ?? '' ) ) {
            return empty( $last['success'] ) ? array( 'state' => 'failed' ) : self::ended( $id );
        }
        if ( null === $log['written'] ) {
            if ( self::just_started() === $id ) {
                return array( 'state' => 'queued' );
            }
            return null === Backup_Set::find( $id ) ? null : array( 'state' => 'unknown', 'reason' => 'UpdraftPlus lists this backup, but its log is not on the server, so whether it completed cannot be told.' );
        }
        if ( time() - $log['written'] < self::LOG_QUIET ) {
            return array( 'state' => 'running' ) + $about + array( 'last_activity' => Site_Health_Guard::iso_utc( $log['written'] ) );
        }
        return array( 'state' => 'failed', 'reason' => 'It stopped without finishing. Its last log line: ' . UpdraftPlus_Site::shown( (string) end( $log['lines'] ) ) );
    }

    private static function ended( string $id ): array {
        $set = Backup_Set::find( $id );
        return null === $set || array() === $set['components'] || ( 'all' !== $set['on_server'] && array() === $set['remote_storage'] )
            ? array( 'state' => 'failed', 'reason' => 'UpdraftPlus has no complete copy of it: there was nothing to store, or files were deleted since.' )
            : array( 'state' => 'finished' );
    }

    private static function id_of( array $event ): ?string {
        $id = null;
        if ( self::RESUME_HOOK === $event['hook'] ) {
            $id = $event['args'][1] ?? null;
        } elseif ( in_array( $event['hook'], self::START_HOOKS, true ) ) {
            $id = $event['args'][0]['use_nonce'] ?? null;
        }
        return is_string( $id ) && '' !== $id ? $id : null;
    }

    private static function event( string $id, array $hooks ): ?int {
        foreach ( Site_Health_Guard::cron_events() as $event ) {
            if ( in_array( $event['hook'], $hooks, true ) && $id === self::id_of( $event ) ) {
                return $event['timestamp'];
            }
        }
        return null;
    }

    private static function late( int $due ): array {
        return time() - $due < self::EVENT_LATE ? array() : array( 'note' => sprintf( 'It has been waiting for WordPress\'s scheduled tasks (WP-Cron) since %s, so they may not be running on this site.', Site_Health_Guard::iso_utc( $due ) ) );
    }

    private static function about( array $job ): array {
        if ( array() === $job ) {
            return array();
        }
        $components = array_map( 'strval', array_keys( (array) ( $job['job_file_entities'] ?? array() ) ) );
        if ( is_array( $job['backup_database'] ?? null ) ) {
            array_unshift( $components, UpdraftPlus_Site::DATABASE );
        }
        return array_filter(
            array(
                'started'    => Site_Health_Guard::iso_utc( $job['backup_time'] ?? null ),
                'label'      => is_string( $job['label'] ?? null ) ? UpdraftPlus_Site::shown( $job['label'] ) : '',
                'components' => $components,
                'stage'      => self::stage( $job ),
            )
        );
    }

    private static function stage( array $job ): string {
        $status = is_string( $job['jobstatus'] ?? null ) ? $job['jobstatus'] : '';
        $name   = rtrim( $status, '0123456789' );
        $stage  = self::STAGES[ $name ] ?? $status;
        if ( 'filescreating' === $name && is_string( $job['filecreating_substatus']['e'] ?? null ) ) {
            return $stage . ': ' . $job['filecreating_substatus']['e'];
        }
        if ( 'dbcreating' === $name && is_string( $job['dbcreating_substatus']['t'] ?? null ) ) {
            return $stage . ': table ' . $job['dbcreating_substatus']['t'];
        }
        if ( 'uploading to the remote storage' === $stage && isset( $job['uploading_substatus']['i'], $job['uploading_substatus']['t'] ) ) {
            $files = max( 1, (int) $job['uploading_substatus']['t'] );
            return sprintf( '%s: file %d of %d', $stage, min( $files, (int) $job['uploading_substatus']['i'] + 1 ), $files );
        }
        return $stage;
    }

    private static function log_tail( string $id ): array {
        $file = UpdraftPlus_Site::plugin()->get_logfile_name( $id );
        clearstatcache( true, $file );
        $written = is_file( $file ) ? filemtime( $file ) : false;
        if ( false === $written ) {
            return array(
                'written' => null,
                'lines'   => array(),
            );
        }
        $tail = file_get_contents( $file, false, null, max( 0, (int) filesize( $file ) - self::LOG_TAIL ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- UpdraftPlus's own log on this server's disk.
        return array(
            'written' => $written,
            'lines'   => array_values( array_filter( array_map( 'trim', explode( "\n", (string) $tail ) ) ) ),
        );
    }

    private static function stopped_line( array $lines ): ?string {
        foreach ( $lines as $line ) {
            if ( 1 === preg_match( self::STOPPED, $line, $found ) ) {
                return $found[1];
            }
        }
        return null;
    }
}
