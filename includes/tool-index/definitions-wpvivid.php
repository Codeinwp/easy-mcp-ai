<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Wpvivid\\List_Backups' => array(
        'description' => 'Lists the backups WPvivid Backup has made, newest first: { backups: [{ id, created_at, type, contains, size_bytes, files, files_on_site, remote_storage, locked }], keeps, removed_by_next_backup, restore }. `contains` is database, files or both, null when its files are not on the site. `files_on_site` below `files` means part of it is missing here. WPvivid keeps `keeps` backups besides the locked ones; `removed_by_next_backup` names the ones it removes when another is made. `restore` has the page a person restores a backup on and what a restore does. No tool restores, downloads or deletes a backup. Requires manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Wpvivid\\Start_Backup' => array(
        'description' => 'Starts a WPvivid Backup of the site, kept on the site itself. It runs in the background: the reply { task_id, state: "queued", contents, locked, removes_backups } means it was queued, not that a backup exists; its status by `task_id` says how it goes. Required: `contents`. Optional: `locked`, `remove_backups`. WPvivid keeps a limited number of backups and removes the oldest before the new one has run, even if that one then fails. The call is refused with the IDs of those backups until `remove_backups` names them. Refused too while another backup is queued, running or waiting to be tried again. Requires manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'contents' => array(
                    'type' => 'string',
                    'enum' => array(
                        'database',
                        'files',
                        'database_and_files',
                    ),
                    'description' => 'What to back up. files is WordPress itself, the plugins, the themes and the uploads.',
                ),
                'locked' => array(
                    'type' => 'boolean',
                    'description' => 'true keeps the backup until a person unlocks or deletes it in WPvivid. Default false.',
                ),
                'remove_backups' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'The IDs of the backups WPvivid may remove to make room: `removed_by_next_backup` in the list of backups. Needed only when it would remove any.',
                ),
            ),
            'required' => array(
                'contents',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Wpvivid\\Get_Backup_Status' => array(
        'description' => 'Says how a WPvivid Backup run is going. Optional: `task_id`; without it, the current or last run, whoever started it. Returns { task_id, state, started_at, last_activity_at, percent?, retry_in_seconds?, error?, note?, backup? }. `state`: queued, running, not_responding (WPvivid heard nothing for 3 minutes and may still retry), waiting_to_retry, canceling, failed (with `error`) or finished, which means the backup is in WPvivid\'s list and `backup` describes it. A database takes seconds, a large site many minutes. Requires manage_options.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'task_id' => array(
                    'type' => 'string',
                    'description' => 'The run\'s ID, which is also its backup\'s ID. Default: the current or last run.',
                ),
            ),
        ),
    ),
);
