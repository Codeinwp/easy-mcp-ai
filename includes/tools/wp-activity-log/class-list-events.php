<?php

namespace Easy_MCP_AI\Tools\WP_Activity_Log;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Events extends Base_Tool {

    use Activity_Log_Tool;
    use Event_Filter_Arguments;

    const MAX_LIMIT = 100;

    const DEFAULT_LIMIT = 20;

    public function get_name() {
        return 'wp_wsal_list_events';
    }

    public function get_description() {
        return 'Lists what happened on the site as WP Activity Log logged it, newest first: logins and failed logins, and changes to content, users, plugins, themes and settings, by anyone and from anywhere (wp-admin, REST, MCP). Optional filters: `event_ids`, `event_type`, `object`, `severity`, `user`, `ip`, `post_id`, `site_id`, `since` and `until` (dates, e.g. 2026-12-01 or 2026-12-01T08:00:00Z; a time without an offset is the site\'s time). `limit` 1-100, default 20. For the next page send next_offset as `offset` and the same before_id. Returns { events: [{ id, at (UTC), event_id, message, severity, object, event_type, user, user_id, ip, post_id, site_id (on a network) }], next_offset (null on the last page), before_id, not_recorded (event types you named that WP Activity Log is not recording: finding none says nothing about them), log: { oldest_event_at, kept_for, not_logged } }.'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_wsal_get_event' ) ? ' Old and new values: wp_wsal_get_event.' : '' )
            . ( Post_Type_Tool_Hint::may_describe( 'wp_wsal_summarize_events' ) ? ' To count events, use wp_wsal_summarize_events.' : '' )
            . ' Secrets are masked. Requires WP Activity Log active and an administrator its own setting lets view the log.';
    }

    public function get_covers(): string {
        return 'activity log, who changed this, who deleted, failed logins, login history, security audit log';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => self::filter_properties() + array(
                'since'     => array(
                    'type'        => 'string',
                    'description' => 'Only events at or after this date or date-time. Without an offset it is the site\'s time.',
                ),
                'until'     => array(
                    'type'        => 'string',
                    'description' => 'Only events before this date or date-time.',
                ),
                'limit'     => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'maximum'     => self::MAX_LIMIT,
                    'default'     => self::DEFAULT_LIMIT,
                    'description' => 'Events to return, 1-100.',
                ),
                'offset'    => array(
                    'type'        => 'integer',
                    'minimum'     => 0,
                    'default'     => 0,
                    'description' => 'Events to skip: the previous reply\'s next_offset.',
                ),
                'before_id' => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'description' => 'With `offset`, the previous reply\'s before_id, so events logged meanwhile do not shift the pages.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        $limit     = self::number_argument( $arguments, 'limit', self::DEFAULT_LIMIT, 1, self::MAX_LIMIT );
        $offset    = self::number_argument( $arguments, 'offset', 0, 0 );
        $before_id = self::number_argument( $arguments, 'before_id', 0, 1 );
        Activity_Log_Store::require_access();
        $filters = $this->filters( $arguments );

        $before_id = $before_id > 0 ? $before_id : Activity_Log_Store::newest_id();
        $rows    = Activity_Log_Store::events( $filters, $before_id, $limit + 1, $offset );
        $page    = array_slice( $rows, 0, $limit );
        $details = Activity_Log_Store::details( array_map( 'intval', array_column( $page, 'id' ) ) );
        $events  = array();
        foreach ( $page as $row ) {
            $events[] = self::event( $row, self::masked_details( $details[ (int) $row['id'] ] ) );
        }
        return self::fitted(
            array(
                'events'       => $events,
                'next_offset'  => count( $rows ) > $limit ? $offset + $limit : null,
                'before_id'    => $before_id,
                'not_recorded' => self::not_recorded( $filters ),
                'log'          => self::log_facts(),
            ),
            'events',
            $offset
        );
    }
}
