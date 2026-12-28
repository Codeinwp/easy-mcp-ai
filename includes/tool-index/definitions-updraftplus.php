<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\UpdraftPlus\\Get_Backup_Status' => array(
        'description' => 'Reads how far one UpdraftPlus backup is. Required: `id`. Returns { id, state, … }. `state` is queued (WordPress has not started it yet), running (with `stage`, `components`, `last_activity`), waiting_to_retry (it hit an error and tries again at `retry_at`), finished (with `backup`: its parts, sizes and where it is stored), failed (with `reason` or `errors`), or unknown (listed, but its log is gone). Make a risky change only once it is finished. A backup can take from seconds to hours; ask again after a minute, not in a tight loop. `warnings` are what UpdraftPlus noted about a finished one. Requires manage_options, on a network a network administrator.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'string',
                    'description' => 'The backup\'s ID, 12 characters from 0-9 and a-f, as returned when it was started or listed.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
);
