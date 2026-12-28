<?php

namespace Easy_MCP_AI\Tools\WP_Activity_Log;

use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Event_Filter_Arguments {

    protected static function filter_properties(): array {
        $names = Post_Type_Tool_Hint::may_describe( 'wp_wsal_list_event_types' ) ? ' wp_wsal_list_event_types lists them.' : '';
        return array(
            'event_ids'  => array(
                'type'        => 'array',
                'items'       => array(
                    'type'    => 'integer',
                    'minimum' => 1,
                ),
                'description' => 'Only events with these WP Activity Log event IDs, e.g. [1002, 1003] for failed logins.' . $names,
            ),
            'event_type' => array(
                'type'        => 'string',
                'description' => 'Only this kind of event, e.g. "failed-login", "login", "created", "modified", "deleted", "activated".' . $names,
            ),
            'object'     => array(
                'type'        => 'string',
                'description' => 'Only events about this kind of thing, e.g. "user", "post", "plugin", "theme", "system-setting".' . $names,
            ),
            'severity'   => array(
                'type'        => 'string',
                'enum'        => array_keys( Activity_Log_Store::SEVERITIES ),
                'description' => 'Only events of this severity.',
            ),
            'user'       => array(
                'type'        => 'string',
                'description' => 'Only events by this account: its ID, login or email address. A failed login with a login that does not exist (event 1003) is logged under "System", with the login tried in its details.',
            ),
            'ip'         => array(
                'type'        => 'string',
                'description' => 'Only events from this IP address.',
            ),
            'post_id'    => array(
                'type'        => 'integer',
                'minimum'     => 1,
                'description' => 'Only events about the post, page or product with this ID.',
            ),
            'site_id'    => array(
                'type'        => 'integer',
                'minimum'     => 1,
                'description' => 'On a network, only events of the site with this ID. A super admin on the main site reads every site; anyone else, only the site they are connected to.',
            ),
        );
    }

    protected function filters( array $arguments ): array {
        $severity = strtolower( self::text_argument( $arguments, 'severity' ) );
        if ( '' !== $severity ) {
            $severities = array_keys( Activity_Log_Store::SEVERITIES );
            $this->refuse_unless_one_of( 'severity', $severity, $severities, $severity, implode( ', ', $severities ) );
        }
        $filters = array(
            'event_ids'  => self::is_empty_arg( $arguments['event_ids'] ?? null ) ? array() : self::whole_number_list( $arguments['event_ids'], 'event_ids', 'a WP Activity Log event ID (1 or more)', 1 ),
            'event_type' => self::name_argument( $arguments, 'event_type' ),
            'object'     => self::name_argument( $arguments, 'object' ),
            'severity'   => $severity,
            'user'       => self::text_argument( $arguments, 'user' ),
            'ip'         => self::text_argument( $arguments, 'ip' ),
            'post_id'    => self::number_argument( $arguments, 'post_id', 0, 1 ),
            'site_id'    => self::number_argument( $arguments, 'site_id', 0, 1 ),
            'since'      => self::time_argument( $arguments, 'since' ),
            'until'      => self::time_argument( $arguments, 'until' ),
        );
        if ( null !== $filters['since'] && null !== $filters['until'] && $filters['since'] >= $filters['until'] ) {
            throw new \InvalidArgumentException( 'since must be before until.' );
        }
        $only_site = Activity_Log_Store::only_site();
        if ( null !== $only_site && $filters['site_id'] > 0 && $filters['site_id'] !== $only_site ) {
            throw new \RuntimeException( sprintf( 'This connection reads only the events of site %1$d, not of site %2$d. A super admin connected to the network\'s main site reads every site.', $only_site, $filters['site_id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $filters;
    }

    protected static function not_recorded( array $filters ): array {
        if ( array() === $filters['event_ids'] && '' === $filters['event_type'] && '' === $filters['object'] ) {
            return array();
        }
        $types   = Activity_Log_Store::event_types();
        $plugins = array_diff_key( Activity_Log_Store::plugin_event_types(), $types );
        $off     = Activity_Log_Store::switched_off();
        $matches = static function ( array $type ) use ( $filters ): bool {
            foreach ( array( 'event_type', 'object', 'severity' ) as $filter ) {
                if ( '' !== $filters[ $filter ] && $filters[ $filter ] !== $type[ $filter ] ) {
                    return false;
                }
            }
            return true;
        };
        $named = $filters['event_ids'] ? $filters['event_ids'] : array_keys( array_filter( $types, $matches ) ? $types : $plugins );
        $found = array();
        foreach ( $named as $id ) {
            $type   = $types[ $id ] ?? $plugins[ $id ] ?? null;
            $reason = null;
            if ( null === $type ) {
                $reason = 'no such event ID';
            } elseif ( $matches( $type ) && ! isset( $types[ $id ] ) ) {
                $reason = 'its plugin is not active';
            } elseif ( $matches( $type ) && in_array( $id, $off, true ) ) {
                $reason = 'switched off';
            }
            if ( null !== $reason ) {
                $found[] = array(
                    'event_id' => $id,
                    'meaning'  => $type['meaning'] ?? null,
                    'reason'   => $reason,
                );
            }
        }
        return $found;
    }

    private static function name_argument( array $arguments, string $key ): string {
        $name = strtolower( self::text_argument( $arguments, $key ) );
        if ( '' === $name ) {
            return '';
        }
        $names = Activity_Log_Store::names( $key );
        if ( ! in_array( $name, $names, true ) ) {
            throw new \InvalidArgumentException( sprintf( 'WP Activity Log has no %1$s "%2$s".', $key, $name ) . ( Post_Type_Tool_Hint::may_reach( 'wp_wsal_list_event_types' ) ? ' wp_wsal_list_event_types lists each event type with its own.' : sprintf( ' Use one of: %s.', implode( ', ', $names ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $name;
    }

    private static function time_argument( array $arguments, string $key ): ?float {
        $text = self::text_argument( $arguments, $key );
        if ( '' === $text ) {
            return null;
        }
        try {
            $time = new \DateTimeImmutable( $text, wp_timezone() );
        } catch ( \Exception $e ) {
            $time = null;
        }
        $errors = \DateTimeImmutable::getLastErrors();
        if ( null === $time || ! empty( $errors['warning_count'] ) ) {
            throw new \InvalidArgumentException( sprintf( '%1$s must be a date or date-time, e.g. 2026-12-01 or 2026-12-01T08:00:00Z, not "%2$s".', $key, $text ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $time->getTimestamp() + (float) $time->format( '0.u' );
    }
}
