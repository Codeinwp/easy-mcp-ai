<?php

namespace Easy_MCP_AI\Tools\Wpvivid;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Backups extends Base_Tool {

    use Wpvivid_Tool;

    public function get_name() {
        return 'wp_wpvivid_list_backups';
    }

    public function get_description() {
        return 'Lists the backups WPvivid Backup has made, newest first: { backups: [{ id, created_at, type, contains, size_bytes, files, files_on_site, remote_storage, locked }], keeps, removed_by_next_backup, restore }. `contains` is database, files or both, null when its files are not on the site. `files_on_site` below `files` means part of it is missing here. WPvivid keeps `keeps` backups besides the locked ones; `removed_by_next_backup` names the ones it removes when another is made. `restore` has the page a person restores a backup on and what a restore does. No tool restores, downloads or deletes a backup. Requires manage_options.';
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
            'properties' => (object) array(),
        );
    }

    public function execute( array $arguments ) {
        Wpvivid_Store::require_access();
        $backups = array();
        foreach ( Wpvivid_Store::backups() as $id => $backup ) {
            $backups[] = Wpvivid_Store::describe( (string) $id, $backup );
        }
        return array(
            'backups'                => $backups,
            'keeps'                  => Wpvivid_Store::kept(),
            'removed_by_next_backup' => Wpvivid_Store::removed_by_next(),
            'restore'                => array(
                'page'    => \admin_url( 'admin.php?page=WPvivid' ),
                'warning' => 'A person restores a backup on this page and keeps it open until it ends. The site\'s content goes back to the day of the backup, and what changed since is lost. While it runs, visitors get an empty page or an error and this connection does not answer. Afterwards it works only if the backup already held its key or sign-in; otherwise connect again.',
            ),
        );
    }
}
