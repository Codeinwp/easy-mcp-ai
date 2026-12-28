<?php

namespace Easy_MCP_AI\Tools\UpdraftPlus;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Start_Backup extends Base_Tool {

    use UpdraftPlus_Tool;

    const LABEL_LENGTH = 100;

    const HOST_LIMITS = array( 'only_one_backup_per_month', 'monthly_backup_quota_constraint' );

    public function get_name() {
        return 'wp_updraftplus_start_backup';
    }

    public function get_description() {
        return 'Starts a backup of this site with UpdraftPlus, in the background, for example before an update or another risky change. Without arguments it backs up the database and the file parts chosen in UpdraftPlus\'s settings, and sends the backup where those settings say. Optional: `components`, `label`, `protect`, `local_only`. Returns { id, state: "queued", components, remote_storage, protected, label?, retention, note }. The backup has not run when this returns: ' . ( Post_Type_Tool_Hint::may_describe( 'wp_updraftplus_get_backup_status' ) ? 'read wp_updraftplus_get_backup_status with the `id` until its state is finished before you make the change' : 'check that it finished before you make the change' ) . '. When it finishes, UpdraftPlus deletes older backups past the number its settings keep (`retention`), except protected ones. Refused while another backup is waiting or running. Restoring stays with a person, on UpdraftPlus\'s own screen. Requires manage_options, on a network a network administrator.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'idempotentHint'  => false,
            'openWorldHint'   => true,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'components' => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'string' ),
                    'description' => 'What to back up: database, plugins, themes, uploads, mu-plugins, others (the rest of wp-content), and any part an UpdraftPlus add-on adds. Default: the database and the file parts chosen in UpdraftPlus\'s settings.',
                ),
                'label'      => array(
                    'type'        => 'string',
                    'description' => 'A name shown beside the backup, plain text on one line, up to ' . self::LABEL_LENGTH . ' characters, such as "Before WooCommerce update".',
                ),
                'protect'    => array(
                    'type'        => 'boolean',
                    'description' => 'true keeps this backup until a person deletes it. It does not protect older ones. Default false.',
                ),
                'local_only' => array(
                    'type'        => 'boolean',
                    'description' => 'true keeps the backup on this server and does not send it to the remote storage. Default false.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function precheck( array $arguments ): void {
        self::plan( $arguments );
    }

    public function describe( array $arguments ) {
        $plan = self::plan( $arguments );
        return sprintf(
            'Back up %1$s with UpdraftPlus%2$s, %3$s. Older unprotected backups past the %4$d of the files and %5$d of the database it keeps are then deleted.',
            implode( ', ', $plan['components'] ),
            '' === $plan['label'] ? '' : sprintf( ' as "%s"', $plan['label'] ),
            array() === $plan['remote_storage'] ? 'kept on this server only' : 'sent to ' . implode( ', ', $plan['remote_storage'] ),
            $plan['retention']['files'],
            $plan['retention']['database']
        );
    }

    public function execute( array $arguments ) {
        $plan = self::plan( $arguments );
        if ( isset( Backup_Set::all()[ time() ] ) ) {
            sleep( 1 );
        }
        $id      = UpdraftPlus_Site::plugin()->backup_time_nonce();
        $options = array(
            'nocloud'                    => $plan['local_only'],
            'use_nonce'                  => $id,
            'label'                      => $plan['label'],
            'always_keep'                => $plan['protect'],
            'restrict_files_to_override' => $plan['files'],
        );
        $request   = array(
            'backupnow_nocloud'  => $plan['local_only'],
            'backupnow_nodb'     => Backup_Job::START_HOOKS['files'] === $plan['hook'],
            'backupnow_nofiles'  => Backup_Job::START_HOOKS['database'] === $plan['hook'],
            'backupnow_label'    => $plan['label'],
            'always_keep'        => $plan['protect'],
            'onlythisfileentity' => implode( ',', $plan['files'] ),
            'incremental'        => false,
        );
        $options   = \apply_filters( 'updraft_backupnow_options', $options, $request );
        $scheduled = \wp_schedule_single_event( time(), $plan['hook'], array( $options ), true );
        if ( \is_wp_error( $scheduled ) ) {
            throw new \RuntimeException( 'WordPress did not schedule the backup, so none was started: ' . $scheduled->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        Backup_Job::remember( $id );
        \spawn_cron();
        return array(
            'id'             => $id,
            'state'          => 'queued',
            'components'     => $plan['components'],
            'remote_storage' => $plan['remote_storage'],
            'protected'      => $plan['protect'],
        ) + ( '' === $plan['label'] ? array() : array( 'label' => $plan['label'] ) ) + array(
            'retention' => $plan['retention'],
            'note'      => 'It starts with WordPress\'s next scheduled tasks, usually within a minute or two.',
        );
    }

    private static function plan( array $arguments ): array {
        self::require_access();
        $components = self::chosen( $arguments['components'] ?? null );
        $files      = array_values( array_diff( $components, array( UpdraftPlus_Site::DATABASE ) ) );
        $local_only = self::boolean_arg( $arguments, 'local_only', false, 'No backup was started.' );
        $plan       = array(
            'components'     => $components,
            'files'          => $files,
            'hook'           => Backup_Job::START_HOOKS[ array() === $files ? 'database' : ( $files === $components ? 'files' : 'all' ) ],
            'label'          => self::label( $arguments['label'] ?? '' ),
            'local_only'     => $local_only,
            'protect'        => self::boolean_arg( $arguments, 'protect', false, 'No backup was started.' ),
            'remote_storage' => $local_only ? array() : UpdraftPlus_Site::remote_storage(),
            'retention'      => UpdraftPlus_Site::retention(),
        );
        self::require_startable();
        return $plan;
    }

    private static function chosen( $sent ): array {
        if ( null === $sent ) {
            return UpdraftPlus_Site::default_components();
        }
        $known = UpdraftPlus_Site::components();
        foreach ( is_array( $sent ) && array() !== $sent ? $sent : array( null ) as $name ) {
            if ( ! in_array( $name, $known, true ) ) {
                throw UpdraftPlus_Site::refusal( '`components` must be a list of parts UpdraftPlus can back up here: ' . implode( ', ', $known ) . '. No backup was started.' );
            }
        }
        return array_values( array_intersect( $known, $sent ) );
    }

    private static function label( $sent ): string {
        $label = is_string( $sent ) ? trim( $sent ) : null;
        if ( null === $label || \sanitize_text_field( $label ) !== $label || mb_strlen( $label, 'UTF-8' ) > self::LABEL_LENGTH ) {
            throw UpdraftPlus_Site::refusal( sprintf( '`label` must be plain text on one line, without HTML, up to %d characters. No backup was started.', self::LABEL_LENGTH ) );
        }
        return $label;
    }

    private static function require_startable(): void {
        $active = Backup_Job::active();
        if ( null !== $active ) {
            throw UpdraftPlus_Site::refusal( sprintf( 'Backup %s is waiting or running, and UpdraftPlus drops a second one. Wait until it has ended. No backup was started.', $active ) );
        }
        if ( ! \UpdraftPlus_Filesystem_Functions::really_is_writable( UpdraftPlus_Site::plugin()->backups_dir_location() ) ) {
            throw UpdraftPlus_Site::refusal( 'UpdraftPlus cannot write to its backup folder: its permissions are wrong, or the disk is full. No backup was started.' );
        }
        if ( array() !== array_intersect( self::HOST_LIMITS, (array) UpdraftPlus_Site::plugin()->is_hosting_backup_limit_reached() ) ) {
            throw UpdraftPlus_Site::refusal( 'The hosting company allows no more UpdraftPlus backups this month. No backup was started.' );
        }
    }
}
