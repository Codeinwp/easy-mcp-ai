<?php

namespace Easy_MCP_AI\Tools\UpdraftPlus;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;
use Easy_MCP_AI\Tools\Site_Health\Site_Health_Guard;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Backups extends Base_Tool {

    use UpdraftPlus_Tool;

    const MAX_PER_PAGE = 100;

    const SCHEDULES = array(
        'files'    => array( 'updraft_backup', 'updraft_interval' ),
        'database' => array( 'updraft_backup_database', 'updraft_interval_database' ),
    );

    public function get_name() {
        return 'wp_updraftplus_list_backups';
    }

    public function get_description() {
        return 'Lists the backups UpdraftPlus keeps of this site, newest first, with its schedule. Use it before a risky change to see whether a recent, complete backup exists. Optional: `page`, `per_page`. Returns { backups: [{ id, state, created, label?, components: [{ name, files, bytes }], on_server, remote_storage, protected }], total, page, per_page, active, last_failed?, schedule, retention, sends_to }. Only a backup in state "finished" is complete: one that is running or failed is listed too. `on_server` is all, some or none of its files; `remote_storage` where it goes besides this server; `protected` that UpdraftPlus never deletes it on its own. `active` is the ID of the backup waiting or running now, `retention` how many backups of the files and of the database are kept, `sends_to` where new ones go. File names and download links are not returned.' . ( Post_Type_Tool_Hint::may_describe( 'wp_updraftplus_start_backup' ) ? ' Make a new one with wp_updraftplus_start_backup.' : '' ) . ' Requires manage_options, on a network a network administrator.';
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
                'page'     => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'description' => 'Page of results, from 1.',
                ),
                'per_page' => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'maximum'     => self::MAX_PER_PAGE,
                    'description' => 'Backups a page. Default 20.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        self::require_access();
        $page     = isset( $arguments['page'] ) ? $this->parse_required_id( $arguments['page'], 'page' ) : 1;
        $per_page = isset( $arguments['per_page'] ) ? min( self::MAX_PER_PAGE, $this->parse_required_id( $arguments['per_page'], 'per_page' ) ) : 20;
        $sets     = Backup_Set::all();
        $backups  = array();
        foreach ( array_slice( $sets, ( $page - 1 ) * $per_page, $per_page, true ) as $began => $set ) {
            $backups[] = array( 'state' => Backup_Job::state( $set['nonce'] )['state'] ?? 'unknown' ) + Backup_Set::shown( $began, $set );
        }
        return array(
            'backups'  => $backups,
            'total'    => count( $sets ),
            'page'     => $page,
            'per_page' => $per_page,
            'active'   => Backup_Job::active(),
        ) + self::last_failed() + array(
            'schedule'  => array_map( array( __CLASS__, 'schedule' ), self::SCHEDULES ),
            'retention' => UpdraftPlus_Site::retention(),
            'sends_to'  => UpdraftPlus_Site::remote_storage(),
        );
    }

    private static function last_failed(): array {
        $last = UpdraftPlus_Site::last_backup();
        if ( empty( $last['backup_nonce'] ) || 'failed' !== ( Backup_Job::state( $last['backup_nonce'] )['state'] ?? '' ) ) {
            return array();
        }
        return array(
            'last_failed' => array(
                'id'     => $last['backup_nonce'],
                'errors' => UpdraftPlus_Site::last_backup_messages( 'error' ),
            ),
        );
    }

    private static function schedule( array $schedule ): array {
        $interval = UpdraftPlus_Site::setting( $schedule[1], 'manual' );
        return array(
            'interval' => is_string( $interval ) && '' !== $interval ? $interval : 'manual',
            'next_run' => Site_Health_Guard::iso_utc( \wp_next_scheduled( $schedule[0] ) ),
        );
    }
}
