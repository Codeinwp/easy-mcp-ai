<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\WP_Activity_Log\\List_Event_Types' => array(
        'description' => 'Lists the event types WP Activity Log can log on this site (WordPress\'s, and those of the active plugins it covers), with whether each is recorded now. Optional: `search` (text in the meaning or category), `event_type` and `object` (exact, e.g. "failed-login", "user"), `recorded` (true: only those being recorded; false: only those switched off), `limit` (1-200, default 100), `offset`. Returns { event_types: [{ event_id, meaning, category, severity, object, event_type, recorded }], total, next_offset, log: { oldest_event_at, kept_for, not_logged } }. Event types are switched on and off in WP Activity Log. Requires WP Activity Log active and an administrator its own setting lets view the log.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'search' => array(
                    'type' => 'string',
                    'description' => 'Only event types whose meaning or category contains this text.',
                ),
                'event_type' => array(
                    'type' => 'string',
                    'description' => 'Only this kind of event, e.g. "failed-login".',
                ),
                'object' => array(
                    'type' => 'string',
                    'description' => 'Only events about this kind of thing, e.g. "user".',
                ),
                'recorded' => array(
                    'type' => 'boolean',
                    'description' => 'true: only event types being recorded. false: only those switched off. Default: both.',
                ),
                'limit' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 200,
                    'default' => 100,
                    'description' => 'Event types to return, 1-200.',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'default' => 0,
                    'description' => 'Event types to skip: the previous reply\'s next_offset.',
                ),
            ),
            'required' => array(),
        ),
    ),
);
