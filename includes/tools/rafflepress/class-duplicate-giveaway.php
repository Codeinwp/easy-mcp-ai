<?php

namespace Easy_MCP_AI\Tools\RafflePress;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Duplicate_Giveaway extends Base_Tool {

    use RafflePress_Tool;

    const DATE_PATTERN = '^[0-9]{4}-[0-9]{2}-[0-9]{2}( [0-9]{2}:[0-9]{2})?$';

    const DRAFT_DAYS = array(
        'starts' => 2,
        'ends'   => 16,
    );

    public function get_name() {
        return 'wp_rafflepress_duplicate_giveaway';
    }

    public function get_required_capability() {
        return RafflePress_Store::copy_capability();
    }

    public function get_description() {
        return 'Copies a RafflePress giveaway, as Duplicate on the RafflePress dashboard does: the copy keeps the original\'s template, prizes, entry actions (refer-a-friend included), design, rules and webhooks, and starts with no contestants or entries. Unlike the dashboard\'s copy, it is a draft with no dates unless `starts` and `ends` are sent, so it never runs by accident; its builder offers dates 2 and 16 days from now, as for a new RafflePress giveaway, and the builder\'s first save schedules it for them. Required: `giveaway_id`' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_rafflepress_list_giveaways' ) ? ' (from wp_rafflepress_list_giveaways)' : '' ) . '. Optional: `name` (default: the original\'s name and " Copy"), `starts` and `ends` together, as YYYY-MM-DD or YYYY-MM-DD HH:MM in the original\'s timezone (a time on the half hour; a date alone keeps the original\'s time of day). With dates, the copy runs then if the original is switched on. Returns { duplicated, giveaway_id, source_giveaway_id, name, template, status, starts, ends, timezone, prizes, entry_actions, edit_url, url }. Requires the capabilities RafflePress requires to open its dashboard and add a giveaway, and with dates to use its builder (edit_others_posts by default).';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'giveaway_id' => array(
                    'type'        => 'integer',
                    'description' => 'The giveaway to copy.',
                ),
                'name'        => array(
                    'type'        => 'string',
                    'maxLength'   => 250,
                    'description' => 'The copy\'s name. Default: the original\'s name and " Copy".',
                ),
                'starts'      => array(
                    'type'        => 'string',
                    'pattern'     => self::DATE_PATTERN,
                    'description' => 'When the copy starts, YYYY-MM-DD or YYYY-MM-DD HH:MM, in the original\'s timezone. Send with `ends`; without both the copy is a draft.',
                ),
                'ends'        => array(
                    'type'        => 'string',
                    'pattern'     => self::DATE_PATTERN,
                    'description' => 'When the copy ends, after `starts`, in the same form.',
                ),
            ),
            'required'   => array( 'giveaway_id' ),
        );
    }

    public function describe( array $arguments ) {
        try {
            $plan = $this->plan( $arguments );
        } catch ( \RuntimeException | \InvalidArgumentException $e ) {
            return self::generic_description( $this, $arguments );
        }
        $named = null === $plan['name'] ? '' : sprintf( ' named "%s"', $plan['name'] );
        $when  = null === $plan['dates']['starts'] ? 'as a draft' : sprintf( 'from %s to %s', $arguments['starts'], $arguments['ends'] );
        return sprintf( 'Copy RafflePress giveaway #%d "%s"%s %s', (int) $plan['source']->id, (string) $plan['source']->name, $named, $when );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $plan   = $this->plan( $arguments );
        $copy   = RafflePress_Store::duplicate( $plan['source'] );
        $name   = $plan['name'] ?? (string) $copy->name;
        $stored = RafflePress_Store::set_copy( $copy, $name, $plan['dates'] );
        return $this->reply( $stored, (int) $plan['source']->id );
    }

    private function plan( array $arguments ): array {
        $this->validate_required( $arguments, array( 'giveaway_id' ) );
        $id         = $this->parse_required_id( $arguments['giveaway_id'], 'giveaway_id' );
        $with_dates = isset( $arguments['starts'] ) || isset( $arguments['ends'] );
        $gates      = RafflePress_Store::COPY_GATES;
        if ( $with_dates ) {
            $gates[] = RafflePress_Store::BUILDER;
        }
        RafflePress_Store::require_access( $gates );
        $source = RafflePress_Store::require_giveaway( $id );
        return array(
            'source' => $source,
            'name'   => self::name_argument( $arguments ),
            'dates'  => $with_dates ? self::dates( $source, $arguments ) : self::draft_dates( $source ),
        );
    }

    private static function name_argument( array $arguments ): ?string {
        if ( ! isset( $arguments['name'] ) ) {
            return null;
        }
        $name = is_string( $arguments['name'] ) ? \sanitize_text_field( $arguments['name'] ) : '';
        if ( '' === $name || mb_strlen( $name ) > 250 ) {
            throw new \InvalidArgumentException( 'name must be text of 1 to 250 characters once HTML and line breaks are removed. ' . RafflePress_Store::NOTHING_CHANGED );
        }
        return $name;
    }

    private static function dates( object $source, array $arguments ): array {
        if ( ! isset( $arguments['starts'], $arguments['ends'] ) ) {
            throw new \InvalidArgumentException( 'Send starts and ends together, or neither for a draft. ' . RafflePress_Store::NOTHING_CHANGED );
        }
        $settings = RafflePress_Store::settings( $source );
        $timezone = self::timezone( $settings );
        if ( ! self::is_php_timezone( $timezone ) ) {
            throw new \InvalidArgumentException( sprintf( 'The giveaway\'s timezone, %s, is not a PHP timezone such as Europe/Paris, so its dates cannot be set. Choose its timezone in RafflePress\'s builder first. %s', $timezone, RafflePress_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $times    = null;
        $local    = array();
        foreach ( array( 'starts', 'ends' ) as $field ) {
            $value = $arguments[ $field ];
            if ( ! is_string( $value ) || 1 !== preg_match( '/' . self::DATE_PATTERN . '/', $value ) ) {
                throw new \InvalidArgumentException( sprintf( '%s must be YYYY-MM-DD or YYYY-MM-DD HH:MM. %s', $field, RafflePress_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $date = substr( $value, 0, 10 );
            if ( ! checkdate( (int) substr( $date, 5, 2 ), (int) substr( $date, 8, 2 ), (int) substr( $date, 0, 4 ) ) ) {
                throw new \InvalidArgumentException( sprintf( '%s is not a date: %s. %s', $field, $date, RafflePress_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $stored = $field . '_time';
            $time   = strlen( $value ) > 10 ? substr( $value, 11 ) : ( isset( $settings->$stored ) && is_string( $settings->$stored ) ? $settings->$stored : '' );
            if ( strlen( $value ) > 10 ) {
                $times = $times ?? RafflePress_Store::times();
                if ( ! in_array( $time, $times, true ) ) {
                    throw new \InvalidArgumentException( sprintf( 'RafflePress\'s builder offers the times of day 00:00 to 23:30 on the half hour; %s has %s. %s', $field, $time, RafflePress_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
            }
            $timestamp = strtotime( $date . ' ' . $time . ' ' . $timezone );
            if ( false === $timestamp ) {
                throw new \InvalidArgumentException( sprintf( 'The giveaway\'s stored time of day for %1$s, %2$s, is not one PHP can read; send %1$s with a time. %3$s', $field, $time, RafflePress_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $local[ $field ] = array( $date, $time, $timestamp );
        }
        if ( $local['ends'][2] <= $local['starts'][2] ) {
            throw new \InvalidArgumentException( 'ends must be after starts. ' . RafflePress_Store::NOTHING_CHANGED );
        }
        $settings->starts      = $local['starts'][0];
        $settings->starts_time = $local['starts'][1];
        $settings->ends        = $local['ends'][0];
        $settings->ends_time   = $local['ends'][1];
        return array(
            'starts'   => gmdate( 'Y-m-d H:i:s', $local['starts'][2] ),
            'ends'     => gmdate( 'Y-m-d H:i:s', $local['ends'][2] ),
            'settings' => $settings,
        );
    }

    private static function draft_dates( object $source ): array {
        $settings = RafflePress_Store::settings( $source );
        $timezone = self::timezone( $settings );
        $today    = new \DateTimeImmutable( 'now', new \DateTimeZone( self::is_php_timezone( $timezone ) ? $timezone : 'UTC' ) );
        foreach ( self::DRAFT_DAYS as $field => $days ) {
            $settings->$field = $today->modify( '+' . $days . ' days' )->format( 'Y-m-d' );
        }
        return array(
            'starts'   => null,
            'ends'     => null,
            'settings' => $settings,
        );
    }

    private static function timezone( object $settings ): string {
        return isset( $settings->timezone ) && is_string( $settings->timezone ) && '' !== $settings->timezone ? $settings->timezone : 'UTC';
    }

    private static function is_php_timezone( string $timezone ): bool {
        return in_array( $timezone, timezone_identifiers_list( \DateTimeZone::ALL_WITH_BC ), true );
    }

    private function reply( object $row, int $source_id ): array {
        $id       = (int) $row->id;
        $settings = RafflePress_Store::settings( $row );
        $starts   = RafflePress_Store::timestamp( $row->starts );
        $ends     = RafflePress_Store::timestamp( $row->ends );
        $build    = RafflePress_Store::require_build();
        return array(
            'duplicated'         => true,
            'giveaway_id'        => $id,
            'source_giveaway_id' => $source_id,
            'name'               => (string) $row->name,
            'template'           => (string) $row->giveawaytemplate_id,
            'status'             => RafflePress_Store::status( $row ),
            'starts'             => null === $starts ? null : gmdate( 'c', $starts ),
            'ends'               => null === $ends ? null : gmdate( 'c', $ends ),
            'timezone'           => self::timezone( $settings ),
            'prizes'             => isset( $settings->prizes ) && is_array( $settings->prizes ) ? count( $settings->prizes ) : 0,
            'entry_actions'      => isset( $settings->entry_options ) && is_array( $settings->entry_options ) ? count( $settings->entry_options ) : 0,
            'edit_url'           => \admin_url( 'admin.php?page=' . $build['prefix'] . '_builder&id=' . $id . '#/setup/' . $id ),
            'url'                => \add_query_arg(
                array(
                    'rafflepress_page' => 'rafflepress_render',
                    'rafflepress_id'   => $id,
                ),
                \home_url( '/' )
            ),
        );
    }
}
