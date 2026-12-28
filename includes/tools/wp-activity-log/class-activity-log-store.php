<?php

namespace Easy_MCP_AI\Tools\WP_Activity_Log;

use Easy_MCP_AI\Database_Read;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Activity_Log_Store {

    const OCCURRENCES     = 'WSAL\\Entities\\Occurrences_Entity';
    const METADATA        = 'WSAL\\Entities\\Metadata_Entity';
    const ALERT_MANAGER   = 'WSAL\\Controllers\\Alert_Manager';
    const ALERT           = 'WSAL\\Controllers\\Alert';
    const SETTINGS        = 'WSAL\\Helpers\\Settings_Helper';
    const PLUGIN_SETTINGS = 'WSAL\\Helpers\\Plugin_Settings_Helper';

    const METHODS = array(
        self::OCCURRENCES     => array( 'get_connection', 'get_table_name', 'get_alert_message' ),
        self::METADATA        => array( 'get_table_name' ),
        self::ALERT_MANAGER   => array( 'get_alerts', 'get_event_type_data', 'get_event_objects_data' ),
        self::ALERT           => array( 'get_deactivated_alerts_array' ),
        self::SETTINGS        => array( 'current_user_can', 'get_disabled_alerts', 'get_option_value', 'get_boolean_option_value' ),
        self::PLUGIN_SETTINGS => array( 'get_pruning_date' ),
    );

    const SEVERITIES = array(
        'critical'      => array( '500', 'WSAL_CRITICAL', 'E_CRITICAL' ),
        'high'          => array( '400', 'WSAL_HIGH' ),
        'medium'        => array( '300', 'WSAL_MEDIUM', 'E_WARNING', '2' ),
        'low'           => array( '250', 'WSAL_LOW' ),
        'informational' => array( '200', 'WSAL_INFORMATIONAL', 'E_NOTICE', '100', '8' ),
    );

    const GROUPS = array(
        'user'       => '`account`, `login`',
        'event'      => '`alert_id`',
        'event_type' => '`event_type`',
        'object'     => '`object`',
        'severity'   => '`severity`',
        'ip'         => '`client_ip`',
        'day'        => 'FLOOR(`created_on` / 86400)',
    );

    public static function require_access(): void {
        if ( ! class_exists( '\\' . self::OCCURRENCES ) ) {
            throw new \RuntimeException( 'WP Activity Log is not active on this site. Install and activate the WP Activity Log plugin.' );
        }
        foreach ( self::METHODS as $class => $methods ) {
            foreach ( $methods as $method ) {
                if ( ! method_exists( '\\' . $class, $method ) ) {
                    throw new \RuntimeException( sprintf( 'This WP Activity Log version (%1$s) has no %2$s::%3$s(), which this tool reads. It was measured on WP Activity Log 5.7.0.', defined( 'WSAL_VERSION' ) ? (string) constant( 'WSAL_VERSION' ) : 'unknown', $class, $method ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
            }
        }
        if ( ! self::vendor( self::SETTINGS, 'current_user_can', 'view' ) ) {
            throw new \RuntimeException( 'WP Activity Log does not show its log to this account: its own settings for who can view it (on a single site, "Restrict plugin access") leave it out. An account they allow can change them.' );
        }
    }

    public static function only_site(): ?int {
        if ( ! is_multisite() || ( is_main_site() && is_super_admin() && current_user_can( 'manage_network_options' ) ) ) {
            return null;
        }
        return get_current_blog_id();
    }

    public static function shown_account( string $field, $value ) {
        $account = get_user_by( $field, $value );
        $site    = self::only_site();
        return $account && ( null === $site || is_user_member_of_blog( (int) $account->ID, $site ) ) ? $account : null;
    }

    public static function newest_id(): int {
        list( $where, $values ) = self::where( array() );
        $rows = self::read( 'SELECT `id` FROM ' . self::events_table() . " WHERE {$where} ORDER BY `id` DESC LIMIT 1", $values );
        return (int) ( $rows[0]['id'] ?? 0 );
    }

    public static function events( array $filters, int $before_id, int $limit, int $offset ): array {
        list( $where, $values ) = self::where( $filters );
        return self::read(
            'SELECT * FROM ' . self::events_table() . " WHERE {$where} AND `id` <= %d ORDER BY `created_on` DESC, `id` DESC LIMIT %d OFFSET %d",
            array_merge( $values, array( $before_id, $limit, $offset ) )
        );
    }

    public static function find( int $id ): ?array {
        list( $where, $values ) = self::where( array() );
        $rows = self::read( 'SELECT * FROM ' . self::events_table() . " WHERE {$where} AND `id` = %d", array_merge( $values, array( $id ) ) );
        return $rows[0] ?? null;
    }

    public static function details( array $event_ids ): array {
        if ( array() === $event_ids ) {
            return array();
        }
        $table = self::identifier( (string) self::vendor( self::METADATA, 'get_table_name', self::connection() ) );
        $rows  = self::read( "SELECT `occurrence_id`, `name`, `value` FROM {$table} WHERE `occurrence_id` IN (" . self::placeholders( $event_ids, '%d' ) . ') ORDER BY `id`', $event_ids );

        $details = array_fill_keys( $event_ids, array() );
        foreach ( $rows as $row ) {
            $value = (string) $row['value'];
            if ( is_serialized( $value ) ) {
                $read  = @unserialize( trim( $value ), array( 'allowed_classes' => array( 'stdClass' ) ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
                $value = false === $read && 'b:0;' !== trim( $value ) ? $value : $read;
            }
            $details[ (int) $row['occurrence_id'] ][ (string) $row['name'] ] = $value;
        }
        return $details;
    }

    public static function summary( array $filters, string $group_by, int $limit ): array {
        list( $where, $values ) = self::where( $filters );
        $from   = 'FROM ' . self::events_table() . " WHERE {$where}";
        $column = 'severity' === $group_by ? self::severity_sql() : self::GROUPS[ $group_by ];
        $shown  = in_array( $group_by, array( 'day', 'severity' ), true ) ? "{$column} AS `{$group_by}`" : $column;
        $named  = array();
        if ( 'user' === $group_by ) {
            list( $shown, $named ) = self::account_sql( $where, $values );
        }
        $order  = 'day' === $group_by ? '`day` DESC' : "`events` DESC, {$column}";
        $groups = self::read(
            "SELECT {$shown}, COUNT(*) AS `events`, MIN(`created_on`) AS `first_on`, MAX(`created_on`) AS `last_on`, (SELECT COUNT(*) {$from}) AS `total` {$from} GROUP BY {$column} ORDER BY {$order} LIMIT %d",
            array_merge( $named, $values, $values, array( $limit ) )
        );
        return array(
            'total'  => (int) ( $groups[0]['total'] ?? 0 ),
            'groups' => $groups,
        );
    }

    private static function account_sql( string $where, array $values ): array {
        $ids    = '';
        $logins = '';
        $id_of  = array();
        foreach ( self::read( 'SELECT DISTINCT `username` FROM ' . self::events_table() . " WHERE {$where} AND COALESCE(`user_id`, 0) = 0", $values ) as $row ) {
            $account = self::shown_account( 'login', (string) $row['username'] );
            if ( $account ) {
                $ids    .= ' WHEN `username` = %s THEN %d';
                $logins .= ' WHEN `username` = %s THEN \'\'';
                $id_of[] = array( (string) $row['username'], (int) $account->ID );
            }
        }
        return array(
            "CASE WHEN COALESCE(`user_id`, 0) <> 0 THEN `user_id`{$ids} ELSE 0 END AS `account`, CASE WHEN COALESCE(`user_id`, 0) <> 0 THEN ''{$logins} ELSE COALESCE(`username`, '') END AS `login`, MAX(`username`) AS `username`",
            array_merge( array_merge( array(), ...$id_of ), array_column( $id_of, 0 ) ),
        );
    }

    public static function oldest(): ?float {
        list( $where, $values ) = self::where( array() );
        $rows = self::read( 'SELECT `created_on` FROM ' . self::events_table() . " WHERE {$where} ORDER BY `created_on` LIMIT 1", $values );
        return isset( $rows[0]['created_on'] ) ? (float) $rows[0]['created_on'] : null;
    }

    public static function kept_for(): ?string {
        return self::vendor( self::SETTINGS, 'get_boolean_option_value', 'pruning-date-e', false ) ? (string) self::vendor( self::PLUGIN_SETTINGS, 'get_pruning_date' ) : null;
    }

    public static function excluded(): array {
        $excluded = array();
        foreach ( array( 'users' => 'excluded-users', 'roles' => 'excluded-roles', 'ips' => 'excluded-ip' ) as $kind => $option ) {
            $stored            = self::vendor( self::SETTINGS, 'get_option_value', $option, '' );
            $names             = is_array( $stored ) ? array_filter( $stored, 'is_scalar' ) : explode( ',', is_scalar( $stored ) ? (string) $stored : '' );
            $excluded[ $kind ] = array_values( array_filter( array_map( 'trim', array_map( 'strval', $names ) ), 'strlen' ) );
        }
        return $excluded;
    }

    public static function event_types(): array {
        $types = array();
        foreach ( (array) self::vendor( self::ALERT_MANAGER, 'get_alerts' ) as $id => $alert ) {
            $types[ (int) $id ] = array(
                'meaning'    => self::text( $alert['desc'] ?? '' ),
                'category'   => self::text( $alert['category'] ?? '' ),
                'severity'   => self::severity( $alert['severity'] ?? '' ),
                'object'     => (string) ( $alert['object'] ?? '' ),
                'event_type' => (string) ( $alert['event_type'] ?? '' ),
            );
        }
        return $types;
    }

    public static function plugin_event_types(): array {
        $types = array();
        foreach ( (array) self::vendor( self::ALERT, 'get_deactivated_alerts_array' ) as $id => $alert ) {
            $types[ (int) $id ] = array(
                'meaning'    => self::text( $alert[2] ?? '' ),
                'severity'   => self::severity( $alert[1] ?? '' ),
                'object'     => (string) ( $alert[6] ?? '' ),
                'event_type' => (string) ( $alert[7] ?? '' ),
            );
        }
        return $types;
    }

    public static function switched_off(): array {
        return array_values( array_unique( array_filter( array_map( 'intval', (array) self::vendor( self::SETTINGS, 'get_disabled_alerts' ) ) ) ) );
    }

    public static function names( string $column ): array {
        $listed = array_keys( (array) self::vendor( self::ALERT_MANAGER, 'event_type' === $column ? 'get_event_type_data' : 'get_event_objects_data' ) );
        $names  = array_merge( $listed, array_column( self::event_types(), $column ), array_column( self::plugin_event_types(), $column ) );
        $names  = array_values( array_unique( array_filter( array_map( 'strval', $names ), 'strlen' ) ) );
        sort( $names );
        return $names;
    }

    public static function message( array $event, array $details ): string {
        $event['meta_values'] = $details + array(
            'ClientIP'         => $event['client_ip'],
            'Severity'         => $event['severity'],
            'Object'           => $event['object'],
            'EventType'        => $event['event_type'],
            'CurrentUserRoles' => $event['user_roles'],
            'Username'         => $event['username'],
            'CurrentUserID'    => $event['user_id'],
            'PostStatus'       => $event['post_status'],
            'PostType'         => $event['post_type'],
            'PostID'           => $event['post_id'],
        );
        return self::text( self::vendor( self::OCCURRENCES, 'get_alert_message', $event, 'dashboard-widget' ) );
    }

    public static function severity( $stored ): string {
        $stored = is_scalar( $stored ) ? (string) $stored : '';
        foreach ( self::SEVERITIES as $name => $values ) {
            if ( in_array( $stored, $values, true ) ) {
                return $name;
            }
        }
        return $stored;
    }

    private static function severity_sql(): string {
        $cases = '';
        foreach ( self::SEVERITIES as $name => $values ) {
            $cases .= " WHEN `severity` IN ('" . implode( "', '", $values ) . "') THEN '{$name}'";
        }
        return "CASE{$cases} ELSE `severity` END";
    }

    private static function where( array $filters ): array {
        $clauses   = array( '1=1' );
        $values    = array();
        $only_site = self::only_site();
        if ( null !== $only_site ) {
            $clauses[] = '`site_id` = %d';
            $values[]  = $only_site;
        }
        foreach ( array( 'site_id' => 'site_id', 'post_id' => 'post_id' ) as $filter => $column ) {
            if ( ! empty( $filters[ $filter ] ) ) {
                $clauses[] = "`{$column}` = %d";
                $values[]  = $filters[ $filter ];
            }
        }
        foreach ( array( 'event_type' => 'event_type', 'object' => 'object', 'ip' => 'client_ip' ) as $filter => $column ) {
            if ( '' !== ( $filters[ $filter ] ?? '' ) ) {
                $clauses[] = "`{$column}` = %s";
                $values[]  = $filters[ $filter ];
            }
        }
        if ( ! empty( $filters['event_ids'] ) ) {
            $clauses[] = '`alert_id` IN (' . self::placeholders( $filters['event_ids'], '%d' ) . ')';
            $values    = array_merge( $values, $filters['event_ids'] );
        }
        if ( '' !== ( $filters['severity'] ?? '' ) ) {
            $stored    = self::SEVERITIES[ $filters['severity'] ];
            $clauses[] = '`severity` IN (' . self::placeholders( $stored, '%s' ) . ')';
            $values    = array_merge( $values, $stored );
        }
        if ( '' !== ( $filters['user'] ?? '' ) ) {
            list( $clause, $user_values ) = self::user_clause( $filters['user'] );
            $clauses[] = $clause;
            $values    = array_merge( $values, $user_values );
        }
        foreach ( array( 'since' => '>=', 'until' => '<' ) as $filter => $operator ) {
            if ( isset( $filters[ $filter ] ) ) {
                $clauses[] = "`created_on` {$operator} %f";
                $values[]  = $filters[ $filter ];
            }
        }
        return array( implode( ' AND ', $clauses ), $values );
    }

    private static function user_clause( string $user ): array {
        $account = ctype_digit( $user ) ? get_user_by( 'id', (int) $user ) : false;
        $by_id   = (bool) $account;
        $account = $account ? $account : get_user_by( 'login', $user );
        $account = $account ? $account : get_user_by( 'email', $user );
        if ( $account && self::shown_account( 'id', (int) $account->ID ) ) {
            return array( '(`user_id` = %d OR (`username` = %s AND COALESCE(`user_id`, 0) = 0))', array( (int) $account->ID, (string) $account->user_login ) );
        }
        if ( $account ) {
            return $by_id ? array( '`user_id` = %d', array( (int) $account->ID ) ) : array( '(`username` = %s AND COALESCE(`user_id`, 0) IN (0, %d))', array( $user, (int) $account->ID ) );
        }
        if ( ctype_digit( $user ) && (int) $user > 0 ) {
            return array( '(`user_id` = %d OR `username` = %s)', array( (int) $user, $user ) );
        }
        return array( '`username` = %s', array( $user ) );
    }

    private static function read( string $sql, array $values ): array {
        $db = self::connection();
        if ( ! $db->ready ) {
            throw new \RuntimeException( 'WP Activity Log keeps its log in an external database, which this site cannot reach now. Nothing was read; this does not mean the log is empty.' );
        }
        $suppressed = $db->suppress_errors( true );
        $read       = new Database_Read( $db );
        $rows       = $db->get_results( $values ? $db->prepare( $sql, $values ) : $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
        $failed     = $read->failed();
        $db->suppress_errors( $suppressed );
        if ( $failed ) {
            throw new \RuntimeException( 'WP Activity Log\'s log could not be read: the database refused the query, or it never ran. Nothing was read; this does not mean the log is empty.' );
        }
        return is_array( $rows ) ? array_values( $rows ) : array();
    }

    private static function connection(): \wpdb {
        return self::vendor( self::OCCURRENCES, 'get_connection' );
    }

    private static function events_table(): string {
        return self::identifier( (string) self::vendor( self::OCCURRENCES, 'get_table_name', self::connection() ) );
    }

    private static function identifier( string $name ): string {
        return '`' . str_replace( '`', '``', $name ) . '`';
    }

    private static function placeholders( array $values, string $placeholder ): string {
        return implode( ', ', array_fill( 0, count( $values ), $placeholder ) );
    }

    private static function text( $html ): string {
        $text = is_scalar( $html ) ? wp_strip_all_tags( (string) preg_replace( '/<br\s*\/?>/i', ' ', (string) $html ), true ) : '';
        return html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
    }

    private static function vendor( string $class, string $method, ...$arguments ) {
        return call_user_func_array( array( '\\' . $class, $method ), $arguments );
    }
}
