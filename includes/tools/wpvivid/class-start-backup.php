<?php

namespace Easy_MCP_AI\Tools\Wpvivid;

use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Start_Backup extends Base_Tool {

    use Wpvivid_Tool;

    const CONTENTS = array(
        'database'           => 'db',
        'files'              => 'files',
        'database_and_files' => 'files+db',
    );

    const LOCK = 'easy_mcp_ai_wpvivid_lock';

    const LOCK_TTL = 60;

    public function get_name() {
        return 'wp_wpvivid_start_backup';
    }

    public function get_description() {
        return 'Starts a WPvivid Backup of the site, kept on the site itself. It runs in the background: the reply { task_id, state: "queued", contents, locked, removes_backups } means it was queued, not that a backup exists; its status by `task_id` says how it goes. Required: `contents`. Optional: `locked`, `remove_backups`. WPvivid keeps a limited number of backups and removes the oldest before the new one has run, even if that one then fails. The call is refused with the IDs of those backups until `remove_backups` names them. Refused too while another backup is queued, running or waiting to be tried again. Requires manage_options.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'contents'       => array(
                    'type'        => 'string',
                    'enum'        => array_keys( self::CONTENTS ),
                    'description' => 'What to back up. files is WordPress itself, the plugins, the themes and the uploads.',
                ),
                'locked'         => array(
                    'type'        => 'boolean',
                    'description' => 'true keeps the backup until a person unlocks or deletes it in WPvivid. Default false.',
                ),
                'remove_backups' => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'string' ),
                    'description' => 'The IDs of the backups WPvivid may remove to make room: `removed_by_next_backup` in the list of backups. Needed only when it would remove any.',
                ),
            ),
            'required'   => array( 'contents' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $lock = Option_Lock::acquire_waiting( self::LOCK, self::LOCK_TTL, 5, $this->get_name() );
        try {
            Wpvivid_Store::read_again();
            $plan = $this->plan( $arguments );
            $id   = Wpvivid_Store::start( self::CONTENTS[ $plan['contents'] ], $plan['locked'] );
        } finally {
            Option_Lock::release( self::LOCK, $lock );
        }
        return array(
            'task_id'         => $id,
            'state'           => 'queued',
            'contents'        => $plan['contents'],
            'locked'          => $plan['locked'],
            'removes_backups' => $plan['removes'],
        );
    }

    private function plan( array $arguments ): array {
        $this->validate_required( $arguments, array( 'contents' ) );
        Wpvivid_Store::require_access();
        $contents = $arguments['contents'];
        if ( ! is_string( $contents ) || ! isset( self::CONTENTS[ $contents ] ) ) {
            throw Wpvivid_Store::refusal( sprintf( '`contents` must be one of %s.', implode( ', ', array_keys( self::CONTENTS ) ) ) );
        }
        $pending = Wpvivid_Store::pending_task();
        if ( null !== $pending ) {
            throw Wpvivid_Store::refusal( sprintf( 'WPvivid already has a backup queued, running or waiting to be tried again, task %s. Start another when it has ended.', $pending ) );
        }
        if ( ! Wpvivid_Store::can_write() ) {
            throw Wpvivid_Store::refusal( 'WPvivid cannot write to its backup folder in wp-content. A person has to correct the folder\'s permissions.' );
        }
        $locked  = ! empty( $arguments['locked'] );
        $removes = Wpvivid_Store::removed_by_next( $locked );
        $missing = array_diff( $removes, (array) ( $arguments['remove_backups'] ?? array() ) );
        if ( array() !== $missing ) {
            throw Wpvivid_Store::refusal( sprintf( 'WPvivid keeps %1$d unlocked backups and would remove %2$s to make room, the first of them before the new one has run. Ask whether that is wanted, then send `remove_backups` with every ID named here, or have a person lock the backup in WPvivid.', Wpvivid_Store::kept(), implode( ', ', $removes ) ) );
        }
        return array(
            'contents' => $contents,
            'locked'   => $locked,
            'removes'  => $removes,
        );
    }
}
