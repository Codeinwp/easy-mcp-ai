<?php

namespace Easy_MCP_AI\Tools\WP_Activity_Log;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Posts\Text_Matcher;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Event_Types extends Base_Tool {

    use Activity_Log_Tool;
    use Event_Filter_Arguments;

    const MAX_LIMIT = 200;

    const DEFAULT_LIMIT = 100;

    public function get_name() {
        return 'wp_wsal_list_event_types';
    }

    public function get_description() {
        return 'Lists the event types WP Activity Log can log on this site (WordPress\'s, and those of the active plugins it covers), with whether each is recorded now. Optional: `search` (text in the meaning or category), `event_type` and `object` (exact, e.g. "failed-login", "user"), `recorded` (true: only those being recorded; false: only those switched off), `limit` (1-200, default 100), `offset`. Returns { event_types: [{ event_id, meaning, category, severity, object, event_type, recorded }], total, next_offset, log: { oldest_event_at, kept_for, not_logged } }. Event types are switched on and off in WP Activity Log. Requires WP Activity Log active and an administrator its own setting lets view the log.';
    }

    public function get_covers(): string {
        return 'activity log event IDs, what is logged, is failed login logging on';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'search'     => array(
                    'type'        => 'string',
                    'description' => 'Only event types whose meaning or category contains this text.',
                ),
                'event_type' => array(
                    'type'        => 'string',
                    'description' => 'Only this kind of event, e.g. "failed-login".',
                ),
                'object'     => array(
                    'type'        => 'string',
                    'description' => 'Only events about this kind of thing, e.g. "user".',
                ),
                'recorded'   => array(
                    'type'        => 'boolean',
                    'description' => 'true: only event types being recorded. false: only those switched off. Default: both.',
                ),
                'limit'      => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'maximum'     => self::MAX_LIMIT,
                    'default'     => self::DEFAULT_LIMIT,
                    'description' => 'Event types to return, 1-200.',
                ),
                'offset'     => array(
                    'type'        => 'integer',
                    'minimum'     => 0,
                    'default'     => 0,
                    'description' => 'Event types to skip: the previous reply\'s next_offset.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        $limit    = self::number_argument( $arguments, 'limit', self::DEFAULT_LIMIT, 1, self::MAX_LIMIT );
        $offset   = self::number_argument( $arguments, 'offset', 0, 0 );
        $search   = self::text_argument( $arguments, 'search' );
        $recorded = isset( $arguments['recorded'] ) && '' !== $arguments['recorded'] ? self::boolean_arg( $arguments, 'recorded', true, '' ) : null;
        Activity_Log_Store::require_access();
        $only = array(
            'event_type' => self::name_argument( $arguments, 'event_type' ),
            'object'     => self::name_argument( $arguments, 'object' ),
        );

        $off   = Activity_Log_Store::switched_off();
        $found = array();
        foreach ( Activity_Log_Store::event_types() as $id => $type ) {
            $type += array( 'recorded' => ! in_array( $id, $off, true ) );
            if ( ( '' === $search || Text_Matcher::contains( $type['meaning'] . "\n" . $type['category'], $search ) )
                && in_array( $only['event_type'], array( '', $type['event_type'] ), true )
                && in_array( $only['object'], array( '', $type['object'] ), true )
                && ( null === $recorded || $recorded === $type['recorded'] ) ) {
                $found[ $id ] = array( 'event_id' => $id ) + $type;
            }
        }
        ksort( $found );
        $page = array_slice( array_values( $found ), $offset, $limit );
        return self::fitted(
            array(
                'event_types' => $page,
                'total'       => count( $found ),
                'next_offset' => $offset + count( $page ) < count( $found ) ? $offset + count( $page ) : null,
                'log'         => self::log_facts(),
            ),
            'event_types',
            $offset
        );
    }
}
