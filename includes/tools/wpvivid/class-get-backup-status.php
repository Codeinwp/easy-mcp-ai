<?php

namespace Easy_MCP_AI\Tools\Wpvivid;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Backup_Status extends Base_Tool {

    use Wpvivid_Tool;

    const STATES = array(
        'ready'       => 'queued',
        'running'     => 'running',
        'no_responds' => 'not_responding',
        'wait_resume' => 'waiting_to_retry',
        'cancel'      => 'canceling',
    );

    const LATE_AFTER = 120;

    public function get_name() {
        return 'wp_wpvivid_get_backup_status';
    }

    public function get_description() {
        return 'Says how a WPvivid Backup run is going. Optional: `task_id`; without it, the current or last run, whoever started it. Returns { task_id, state, started_at, last_activity_at, percent?, retry_in_seconds?, error?, note?, backup? }. `state`: queued, running, not_responding (WPvivid heard nothing for 3 minutes and may still retry), waiting_to_retry, canceling, failed (with `error`) or finished, which means the backup is in WPvivid\'s list and `backup` describes it. A database takes seconds, a large site many minutes. Requires manage_options.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'task_id' => array(
                    'type'        => 'string',
                    'description' => 'The run\'s ID, which is also its backup\'s ID. Default: the current or last run.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        Wpvivid_Store::require_access();
        $tasks = Wpvivid_Store::tasks();
        $last  = Wpvivid_Store::last_run();
        $id    = $arguments['task_id'] ?? '';
        $id    = is_string( $id ) && '' !== $id ? $id : (string) ( array_key_last( $tasks ) ?? $last['id'] ?? '' );
        if ( isset( $tasks[ $id ], self::STATES[ $tasks[ $id ]['status']['str'] ] ) ) {
            return self::going( $id, $tasks[ $id ] );
        }
        $status = $tasks[ $id ]['status'] ?? ( ( $last['id'] ?? '' ) === $id ? $last['status'] ?? null : null );
        $backup = Wpvivid_Store::backups()[ $id ] ?? null;
        if ( null !== $backup && 'error' !== ( $status['str'] ?? '' ) ) {
            return self::timed( $id, 'finished', $status ?? array( 'start_time' => $backup['create_time'] ?? 0 ) ) + array( 'backup' => Wpvivid_Store::describe( $id, $backup ) );
        }
        if ( null !== $status ) {
            return self::ended( $id, $status );
        }
        throw Wpvivid_Store::refusal( '' === $id ? 'WPvivid has not run a backup on this site.' : 'WPvivid knows no run or backup with this `task_id`. It forgets one that was canceled, and a queued one when another backup is started on its own screen.' );
    }

    private static function going( string $id, array $task ): array {
        $status = $task['status'];
        $state  = self::STATES[ $status['str'] ];
        if ( ( new \WPvivid_Backup_Task_2( $id ) )->is_task_canceled() ) {
            $state = 'canceling';
        }
        $reply = self::timed( $id, $state, $status );
        $doing = $task['data']['doing'] ?? '';
        if ( isset( $task['data'][ $doing ]['progress'] ) ) {
            $reply['percent'] = (int) $task['data'][ $doing ]['progress'];
        }
        $due = Wpvivid_Store::due( $id );
        if ( 'waiting_to_retry' === $state && null !== $due ) {
            $reply['retry_in_seconds'] = max( 0, $due - time() );
        }
        if ( 'queued' === $state && time() - (int) ( $status['run_time'] ?? 0 ) > self::LATE_AFTER ) {
            $reply['note'] = null === $due
                ? 'Nothing is going to run it. A new backup can be started.'
                : 'WP-Cron has not picked it up. A person should check that WP-Cron works on this site.';
        }
        return $reply;
    }

    private static function ended( string $id, array $status ): array {
        return self::timed( $id, 'failed', $status ) + array(
            'error' => 'completed' === ( $status['str'] ?? '' )
                ? 'The run ended, but its backup is not in WPvivid\'s list: it made no file, or the backup was deleted since.'
                : ucfirst( Wpvivid_Store::reason( $status['error'] ?? '' ) ),
        );
    }

    private static function timed( string $id, string $state, array $status ): array {
        return array(
            'task_id'          => $id,
            'state'            => $state,
            'started_at'       => Wpvivid_Store::time( $status['start_time'] ?? 0 ),
            'last_activity_at' => Wpvivid_Store::time( $status['run_time'] ?? 0 ),
        );
    }
}
