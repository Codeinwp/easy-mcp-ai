<?php

namespace Easy_MCP_AI\Tools\WP_Activity_Log;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Summarize_Events extends Base_Tool {

    use Activity_Log_Tool;
    use Event_Filter_Arguments;

    const MAX_LIMIT = 100;

    const DEFAULT_LIMIT = 20;

    const DEFAULT_DAYS = 7;

    public function get_name() {
        return 'wp_wsal_summarize_events';
    }

    public function get_description() {
        return 'Counts the events WP Activity Log logged, grouped by `group_by`: "event" (default), "user", "event_type", "object", "severity", "ip" or "day" (UTC days). Answers "who changed the most this week" or "which addresses fail to log in". Same filters as the event list: `event_ids`, `event_type`, `object`, `severity`, `user`, `ip`, `post_id`, `site_id`. `since` and `until` are dates (a time without an offset is the site\'s time); without `since`, the 7 days before `until` or now. `limit` 1-100 groups, default 20, biggest first (days: newest first). Returns { since, until, total, group_by, groups: [{ event_id and meaning, user and user_id, event_type, object, severity, ip or day, events, first_at, last_at }], more_groups, not_recorded (event types you named that WP Activity Log is not recording: a count of 0 says nothing about them), log: { oldest_event_at (nothing before it is counted), kept_for, not_logged } }. Requires WP Activity Log active and an administrator its own setting lets view the log.';
    }

    public function get_covers(): string {
        return 'activity log summary, count failed logins, most active users, changes per day';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'group_by' => array(
                    'type'        => 'string',
                    'enum'        => array_keys( Activity_Log_Store::GROUPS ),
                    'default'     => 'event',
                    'description' => 'What to count by.',
                ),
            ) + self::filter_properties() + array(
                'since' => array(
                    'type'        => 'string',
                    'description' => 'Count events at or after this date or date-time. Default: 7 days before `until`, or before now. Without an offset it is the site\'s time.',
                ),
                'until' => array(
                    'type'        => 'string',
                    'description' => 'Count events before this date or date-time. Default: now.',
                ),
                'limit' => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'maximum'     => self::MAX_LIMIT,
                    'default'     => self::DEFAULT_LIMIT,
                    'description' => 'Groups to return, 1-100.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        $group_by = self::text_argument( $arguments, 'group_by' );
        $group_by = '' === $group_by ? 'event' : $group_by;
        $groups   = array_keys( Activity_Log_Store::GROUPS );
        $this->refuse_unless_one_of( 'group_by', $group_by, $groups, $group_by, implode( ', ', $groups ) );
        $limit = self::number_argument( $arguments, 'limit', self::DEFAULT_LIMIT, 1, self::MAX_LIMIT );
        Activity_Log_Store::require_access();
        $filters = $this->filters( $arguments );

        $filters['until'] = $filters['until'] ?? time() + 1;
        $filters['since'] = $filters['since'] ?? $filters['until'] - self::DEFAULT_DAYS * DAY_IN_SECONDS;
        if ( $filters['since'] >= $filters['until'] ) {
            throw new \InvalidArgumentException( 'since must be in the past when until is not sent.' );
        }

        $summary = Activity_Log_Store::summary( $filters, $group_by, $limit + 1 );
        $shown   = array();
        foreach ( array_slice( $summary['groups'], 0, $limit ) as $group ) {
            $shown[] = self::group( $group_by, $group ) + array(
                'events'   => (int) $group['events'],
                'first_at' => self::iso( (float) $group['first_on'] ),
                'last_at'  => self::iso( (float) $group['last_on'] ),
            );
        }
        return array(
            'since'        => self::iso( (float) $filters['since'] ),
            'until'        => self::iso( (float) $filters['until'] ),
            'total'        => $summary['total'],
            'group_by'     => $group_by,
            'groups'       => $shown,
            'more_groups'  => count( $summary['groups'] ) > $limit,
            'not_recorded' => self::not_recorded( $filters ),
            'log'          => self::log_facts(),
        );
    }

    private static function group( string $group_by, array $group ): array {
        switch ( $group_by ) {
            case 'event':
                $id   = (int) $group['alert_id'];
                $type = Activity_Log_Store::event_types()[ $id ] ?? Activity_Log_Store::plugin_event_types()[ $id ] ?? array( 'meaning' => null );
                return array(
                    'event_id' => $id,
                    'meaning'  => $type['meaning'],
                );
            case 'user':
                $id      = (int) $group['account'];
                $account = $id > 0 ? Activity_Log_Store::shown_account( 'id', $id ) : null;
                return array(
                    'user'    => self::text_or_null( $account ? (string) $account->user_login : $group['username'] ),
                    'user_id' => $id > 0 ? $id : null,
                );
            case 'ip':
                return array( 'ip' => self::text_or_null( $group['client_ip'] ) );
            case 'day':
                return array( 'day' => gmdate( 'Y-m-d', (int) $group['day'] * DAY_IN_SECONDS ) );
            case 'severity':
                return array( 'severity' => Activity_Log_Store::severity( $group['severity'] ) );
            default:
                return array( $group_by => (string) $group[ $group_by ] );
        }
    }
}
