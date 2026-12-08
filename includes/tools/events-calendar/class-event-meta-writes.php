<?php

namespace Easy_MCP_AI\Tools\Events_Calendar;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Delete_Outcome;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;
use Easy_MCP_AI\Tools\Stored_Meta;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Event_Meta_Writes {

    const EVENT_FIELDS = array(
        'start_date'         => array( array( '_EventStartDate', '_EventStartDateUTC', '_EventDuration', '_EventTimezoneAbbr' ), 'start date' ),
        'end_date'           => array( array( '_EventEndDate', '_EventEndDateUTC', '_EventDuration' ), 'end date' ),
        'all_day'            => array( array( '_EventAllDay' ), 'all-day setting' ),
        'timezone'           => array( array( '_EventTimezone', '_EventTimezoneAbbr', '_EventStartDateUTC', '_EventEndDateUTC' ), 'timezone' ),
        'venue'              => array( array( '_EventVenueID' ), 'venue' ),
        'organizer'          => array( array( '_EventOrganizerID' ), 'organizer list' ),
        'cost'               => array( array( '_EventCost', '_EventCurrencySymbol', '_EventCurrencyPosition' ), 'cost' ),
        'url'                => array( array( '_EventURL' ), 'website URL' ),
        'image'              => array( array( '_thumbnail_id' ), 'featured image' ),
        'featured'           => array( array( '_tribe_featured' ), 'featured setting' ),
        'show_map'           => array( array( '_EventShowMap' ), 'map setting' ),
        'show_map_link'      => array( array( '_EventShowMapLink' ), 'map link setting' ),
        'hide_from_listings' => array( array( '_EventHideFromUpcoming' ), 'hide-from-listings setting' ),
    );

    const VENUE_FIELDS = array(
        'address' => array( array( '_VenueAddress' ), 'address' ),
        'city'    => array( array( '_VenueCity' ), 'city' ),
        'country' => array( array( '_VenueCountry' ), 'country' ),
        'state'   => array( array( '_VenueState', '_VenueStateProvince' ), 'state' ),
        'zip'     => array( array( '_VenueZip' ), 'ZIP code' ),
        'phone'   => array( array( '_VenuePhone' ), 'phone' ),
        'url'     => array( array( '_VenueURL' ), 'website URL' ),
    );

    const ORGANIZER_FIELDS = array(
        'email' => array( array( '_OrganizerEmail' ), 'email' ),
        'phone' => array( array( '_OrganizerPhone' ), 'phone' ),
        'url'   => array( array( '_OrganizerWebsite' ), 'website URL' ),
    );

    const ATTEMPTED = 'attempted';

    const PENDING = 'pending';

    const STORED = 'stored';

    const REFUSED = 'refused';

    private $keys;

    private $prevented = array();

    private $writes = array();

    private function __construct( array $keys ) {
        $this->keys = array_fill_keys( $keys, true );
    }

    const ALL_DAY_DATES = array( '_EventStartDate', '_EventEndDate', '_EventStartDateUTC', '_EventEndDateUTC', '_EventDuration', '_EventTimezoneAbbr' );

    const OWNED_KEYS = array(
        'Event'     => array(
            '_EventAllDay', '_EventStartDate', '_EventEndDate', '_EventStartDateUTC', '_EventEndDateUTC', '_EventDuration',
            '_EventVenueID', '_EventShowMapLink', '_EventShowMap', '_EventCurrencySymbol', '_EventCurrencyCode',
            '_EventCurrencyPosition', '_EventCost', '_EventCostMin', '_EventCostMax', '_EventURL', '_EventOrganizerID',
            '_EventPhone', '_EventHideFromUpcoming', '_EventTimezone', '_EventTimezoneAbbr', '_EventOrigin',
            '_tribe_featured', '_thumbnail_id',
        ),
        'Venue'     => array(
            '_VenueCountry', '_VenueAddress', '_VenueCity', '_VenueStateProvince', '_VenueState', '_VenueProvince',
            '_VenueZip', '_VenuePhone', '_VenueURL', '_VenueShowMap', '_VenueShowMapLink', '_EventShowMap', '_EventShowMapLink',
        ),
        'Organizer' => array( '_OrganizerEmail', '_OrganizerWebsite', '_OrganizerPhone' ),
    );

    const KEY_LABELS = array(
        'Venue' => array(
            '_VenueShowMap'     => 'map setting',
            '_VenueShowMapLink' => 'map link setting',
            '_EventShowMap'     => 'map setting',
            '_EventShowMapLink' => 'map link setting',
        ),
    );

    public static function sent( array $arguments, array $fields ): array {
        $sent = array_intersect_key(
            $fields,
            array_filter(
                $arguments,
                static function ( $value ): bool {
                    return null !== $value;
                }
            )
        );
        if ( self::EVENT_FIELDS === $fields && isset( $sent['start_date'] ) && ! isset( $sent['end_date'] ) ) {
            $sent['start_date'][0][] = '_EventEndDate';
        }
        if ( self::EVENT_FIELDS === $fields && isset( $sent['all_day'] ) ) {
            $sent['all_day'][0] = array_values( array_unique( array_merge( $sent['all_day'][0], self::ALL_DAY_DATES ) ) );
        }
        return $sent;
    }

    public static function during( array $fields, callable $save ): array {
        $keys = array_merge( self::owned_keys( 'Event' ), self::owned_keys( 'Venue' ), self::owned_keys( 'Organizer' ) );
        foreach ( $fields as list( $field_keys ) ) {
            $keys = array_merge( $keys, $field_keys );
        }
        $watcher = new self( array_values( array_unique( $keys ) ) );
        $hooks   = $watcher->hooks();
        foreach ( $hooks as list( $add, $hook, $callback, $priority, $args ) ) {
            $add( $hook, $callback, $priority, $args );
        }
        try {
            return array( $save(), $watcher );
        } finally {
            foreach ( $hooks as list( $add, $hook, $callback, $priority ) ) {
                'add_action' === $add ? remove_action( $hook, $callback, $priority ) : remove_filter( $hook, $callback, $priority );
            }
        }
    }

    public function refuse_prevented( int $event_id ): void {
        if ( ! empty( $this->prevented[ $event_id ] ) ) {
            throw new \RuntimeException( sprintf( 'Event %d was not saved: a plugin\'s tribe_events_event_prevent_update filter stopped The Events Calendar\'s save. Nothing was changed.', $event_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public function refuse_unstored( string $noun, int $post_id, array $fields, array $sent, bool $created, array $reply ): void {
        $unstored = array();
        $lines    = array();
        foreach ( $fields as $field => list( $keys, $label ) ) {
            if ( $this->all_stored( $post_id, $keys ) ) {
                continue;
            }
            $verb                = 'image' === $field && 0 === absint( $sent[ $field ] ) ? 'removed' : 'stored';
            $unstored[ $verb ][] = $label;
            $lines[]             = sprintf( '%s %s: not %s.', $field, wp_json_encode( $sent[ $field ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), $verb );
        }
        $judged = array();
        foreach ( $fields as list( $keys ) ) {
            $judged = array_merge( $judged, $keys );
        }
        foreach ( array_diff( self::owned_keys( $noun ), $judged ) as $key ) {
            if ( $this->stored( $post_id, $key ) ) {
                continue;
            }
            $label = self::label_of( $noun, $key );
            if ( ! in_array( $label, $unstored['stored'] ?? array(), true ) ) {
                $unstored['stored'][] = $label;
            }
            $lines[] = sprintf( '%s (not sent; written by The Events Calendar): not stored.', $key );
        }
        if ( ! $unstored ) {
            return;
        }
        $clauses = array();
        foreach ( $unstored as $verb => $labels ) {
            $clauses[] = sprintf( 'its %s %s not %s', implode( ' and ', $labels ), count( $labels ) > 1 ? 'were' : 'was', $verb );
        }
        $what    = implode( ', and ', $clauses );
        $message = $created ? sprintf( '%1$s %2$d was created, but %3$s.', $noun, $post_id, $what ) : sprintf( '%1$s %2$d: %3$s.', $noun, $post_id, $what );
        $details = $message
            . ( $created ? '' : ' Other fields this call sent may have been saved.' )
            . ' A plugin refused the write, or the database failed it.'
            . self::remedy( $noun, $created )
            . "\n" . implode( "\n", $lines );
        if ( $created ) {
            $details .= "\nThe reply it would have given: " . wp_json_encode( $reply );
        }
        throw new Detailed_Runtime_Error( $message, $details );
    }

    private static function owned_keys( string $noun ): array {
        $keys = self::OWNED_KEYS[ $noun ] ?? array();
        if ( class_exists( 'Tribe__Events__Main' ) && method_exists( 'Tribe__Events__Main', 'instance' ) ) {
            $property = array(
                'Event'     => 'metaTags',
                'Venue'     => 'venueTags',
                'Organizer' => 'organizerTags',
            )[ $noun ] ?? '';
            $listed   = '' !== $property ? ( \Tribe__Events__Main::instance()->$property ?? null ) : null;
            if ( is_array( $listed ) ) {
                $keys = array_merge( $keys, array_filter( $listed, 'is_string' ) );
            }
        }
        return array_values( array_unique( $keys ) );
    }

    private static function label_of( string $noun, string $key ): string {
        if ( isset( self::KEY_LABELS[ $noun ][ $key ] ) ) {
            return self::KEY_LABELS[ $noun ][ $key ];
        }
        $map = array(
            'Event'     => self::EVENT_FIELDS,
            'Venue'     => self::VENUE_FIELDS,
            'Organizer' => self::ORGANIZER_FIELDS,
        )[ $noun ] ?? array();
        foreach ( $map as list( $keys, $label ) ) {
            if ( in_array( $key, $keys, true ) ) {
                return $label;
            }
        }
        return $key;
    }

    private static function remedy( string $noun, bool $created ): string {
        if ( 'Event' === $noun && Post_Type_Tool_Hint::may_reach( 'wp_tec_update_event' ) ) {
            return $created ? ' Set it again with wp_tec_update_event, or delete the event.' : ' Send it again with wp_tec_update_event.';
        }
        return $created ? sprintf( ' Finish it by hand, or delete the %s.', strtolower( $noun ) ) : '';
    }

    private function all_stored( int $post_id, array $keys ): bool {
        foreach ( $keys as $key ) {
            if ( ! $this->stored( $post_id, $key ) ) {
                return false;
            }
        }
        return true;
    }

    private function stored( int $event_id, string $key ): bool {
        $writes = $this->writes[ $event_id ][ $key ] ?? array();
        $start  = 0;
        foreach ( $writes as $index => $write ) {
            if ( 'update' === $write['kind'] || ( 'delete' === $write['kind'] && self::whole_key( $write ) ) ) {
                $start = $index;
            }
        }
        $last = array_slice( $writes, $start );
        foreach ( $last as $index => $write ) {
            $fell_through = 'update' === $write['kind'] && self::ATTEMPTED === $write['status'] && isset( $last[ $index + 1 ] );
            if ( $fell_through || self::failed( $write ) ) {
                return $this->rows_hold( $event_id, $key, $last );
            }
        }
        return true;
    }

    private static function failed( array $write ): bool {
        if ( self::REFUSED === $write['status'] || self::PENDING === $write['status'] ) {
            return true;
        }
        return 'delete' === $write['kind'] && self::ATTEMPTED === $write['status'];
    }

    private function rows_hold( int $event_id, string $key, array $writes ): bool {
        $rows = Delete_Outcome::stored_meta_values( 'post', $event_id, $key );
        if ( null === $rows ) {
            return false;
        }
        $added   = array();
        $deleted = array();
        foreach ( $writes as $index => $write ) {
            $form = Stored_Meta::form( $write['value'] );
            if ( 'add' === $write['kind'] ) {
                $added[]  = $form;
                $deleted  = array_values( array_diff( $deleted, array( $form ) ) );
            } elseif ( 'delete' === $write['kind'] && $index > 0 ) {
                $added     = array_values( array_diff( $added, array( $form ) ) );
                $deleted[] = $form;
            }
        }
        if ( 'update' === $writes[0]['kind'] ) {
            if ( $rows && array( Stored_Meta::form( $writes[0]['value'] ) ) === array_values( array_unique( $rows ) ) ) {
                return true;
            }
            if ( $added && self::ATTEMPTED === $writes[0]['status'] && $rows === $added ) {
                return true;
            }
            $held = array_slice( $rows, 0, count( $rows ) - count( $added ) );
            return $held && array_slice( $rows, count( $held ) ) === $added
                && array( Stored_Meta::form( $writes[0]['value'] ) ) === array_values( array_unique( $held ) );
        }
        if ( self::whole_key( $writes[0] ) ) {
            return $rows === $added;
        }
        if ( 'delete' === $writes[0]['kind'] ) {
            $deleted[] = Stored_Meta::form( $writes[0]['value'] );
            $deleted   = array_values( array_diff( $deleted, $added ) );
        }
        return ! array_intersect( $rows, $deleted ) && ! array_diff( $added, $rows );
    }

    private static function inside_update_args(): bool {
        foreach ( debug_backtrace( 0 ) as $frame ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- a caller check, nothing is logged.
            if ( 'apply_filters' === ( $frame['function'] ?? '' ) && ! isset( $frame['class'] )
                && 'tribe_events_event_update_args' === ( $frame['args'][0] ?? null ) ) {
                return true;
            }
        }
        return false;
    }

    private static function whole_key( array $write ): bool {
        return 'delete' === $write['kind'] && ( null === $write['value'] || '' === $write['value'] || false === $write['value'] );
    }

    private function hooks(): array {
        $hooks = array(
            array(
                'add_filter',
                'tribe_events_event_prevent_update',
                function ( $prevent, $event_id = 0 ) {
                    $event_id = absint( $event_id );
                    if ( ! isset( $this->prevented[ $event_id ] ) && ! self::inside_update_args() ) {
                        $this->prevented[ $event_id ] = (bool) $prevent;
                    }
                    return $prevent;
                },
                PHP_INT_MAX,
                2,
            ),
        );
        foreach ( array( 'update', 'add', 'delete' ) as $kind ) {
            $hooks[] = array(
                'add_filter',
                "{$kind}_post_metadata",
                function ( $check, $object_id, $meta_key, $meta_value ) use ( $kind ) {
                    $this->open( $kind, $object_id, $meta_key, $meta_value, $check );
                    return $check;
                },
                PHP_INT_MAX,
                4,
            );
        }
        $before = array(
            'update' => 2,
            'add'    => 1,
            'delete' => 2,
        );
        foreach ( $before as $kind => $position ) {
            $hooks[] = array(
                'add_action',
                "{$kind}_post_meta",
                function ( ...$args ) use ( $position ) {
                    $this->mark( $args[ $position - 1 ], $args[ $position ], self::PENDING );
                },
                PHP_INT_MIN,
                $position + 1,
            );
        }
        foreach ( array( 'updated_post_meta', 'added_post_meta', 'deleted_post_meta' ) as $hook ) {
            $hooks[] = array(
                'add_action',
                $hook,
                function ( $meta_id, $object_id, $meta_key ) {
                    $this->mark( $object_id, $meta_key, self::STORED );
                },
                PHP_INT_MIN,
                3,
            );
        }
        return $hooks;
    }

    private function open( string $kind, $object_id, $meta_key, $meta_value, $check ): void {
        if ( ! is_string( $meta_key ) || ! isset( $this->keys[ $meta_key ] ) ) {
            return;
        }
        $object_id = absint( $object_id );
        if ( null === $check ) {
            $status = self::ATTEMPTED;
        } else {
            $status = $check ? self::STORED : self::REFUSED;
        }
        $this->writes[ $object_id ][ $meta_key ][] = array(
            'kind'   => $kind,
            'status' => $status,
            'value'  => $meta_value,
        );
    }

    private function mark( $object_id, $meta_key, string $status ): void {
        $object_id = absint( $object_id );
        if ( ! is_string( $meta_key ) || empty( $this->writes[ $object_id ][ $meta_key ] ) ) {
            return;
        }
        $last = count( $this->writes[ $object_id ][ $meta_key ] ) - 1;
        $this->writes[ $object_id ][ $meta_key ][ $last ]['status'] = $status;
    }
}
