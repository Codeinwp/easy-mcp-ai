<?php

namespace Easy_MCP_AI\Tools\UpdraftPlus;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Backup_Status extends Base_Tool {

    use UpdraftPlus_Tool;

    public function get_name() {
        return 'wp_updraftplus_get_backup_status';
    }

    public function get_description() {
        return 'Reads how far one UpdraftPlus backup is. Required: `id`. Returns { id, state, … }. `state` is queued (WordPress has not started it yet), running (with `stage`, `components`, `last_activity`), waiting_to_retry (it hit an error and tries again at `retry_at`), finished (with `backup`: its parts, sizes and where it is stored), failed (with `reason` or `errors`), or unknown (listed, but its log is gone). Make a risky change only once it is finished. A backup can take from seconds to hours; ask again after a minute, not in a tight loop. `warnings` are what UpdraftPlus noted about a finished one. Requires manage_options, on a network a network administrator.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'id' => array(
                    'type'        => 'string',
                    'description' => 'The backup\'s ID, 12 characters from 0-9 and a-f, as returned when it was started or listed.',
                ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function execute( array $arguments ) {
        self::require_access();
        $this->validate_required( $arguments, array( 'id' ) );
        $id = self::text_arg( $arguments, 'id' );
        if ( 1 !== preg_match( '/^[0-9a-f]{12}\z/', $id ) ) {
            throw UpdraftPlus_Site::refusal( '`id` must be a backup\'s ID: 12 characters from 0-9 and a-f.' );
        }
        $state = Backup_Job::state( $id );
        if ( null === $state ) {
            throw UpdraftPlus_Site::refusal( sprintf( 'UpdraftPlus knows no backup %s. The ID is wrong, the backup was deleted, it is only just beginning (ask again in a minute), or it never began because UpdraftPlus could not write its log to the backup folder.', $id ) );
        }
        $reply = array( 'id' => $id ) + $state;
        if ( 'finished' === $state['state'] ) {
            $reply['backup'] = Backup_Set::find( $id );
        }
        if ( $id === ( UpdraftPlus_Site::last_backup()['backup_nonce'] ?? '' ) ) {
            $reply += array_filter(
                array(
                    'errors'   => UpdraftPlus_Site::last_backup_messages( 'error' ),
                    'warnings' => UpdraftPlus_Site::last_backup_messages( 'warning' ),
                )
            );
        }
        return $reply;
    }
}
