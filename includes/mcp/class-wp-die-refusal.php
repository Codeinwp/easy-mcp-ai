<?php
namespace Easy_MCP_AI\MCP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Wp_Die_Refusal extends Detailed_Tool_Error {

    private $stopped_by;

    private $said;

    private $what;

    private $base_message;

    private $base_details;

    private $created;

    private $named;

    public function __construct( string $message, string $details, string $stopped_by, string $said, string $what = '', array $created = array(), array $named = array() ) {
        parent::__construct( self::message_for( $message, $what, $stopped_by, $created ), self::details_for( $details, $created, $named ) );
        $this->stopped_by   = $stopped_by;
        $this->said         = $said;
        $this->what         = $what;
        $this->base_message = $message;
        $this->base_details = $details;
        $this->created      = $created;
        $this->named        = $named;
    }

    public function with_created( array $created ): self {
        return new self( $this->base_message, $this->base_details, $this->stopped_by, $this->said, $this->what, $created, $this->named );
    }

    public function created(): array {
        return $this->created;
    }

    public function stopped_by(): string {
        return $this->stopped_by;
    }

    public function said(): string {
        return $this->said;
    }

    private static function message_for( string $message, string $what, string $stopped_by, array $created ): string {
        if ( '' === $what || array() === $created ) {
            return $message;
        }
        if ( $created[0]['id'] < 1 ) {
            return sprintf( '%1$s was stopped by %2$s after the call created %3$s. A retry may create %4$s again.', $what, $stopped_by, Created_Objects::describe( $created ), 1 === count( $created ) ? 'it' : 'them' );
        }
        $first = Created_Objects::name( $created[0] );
        if ( 1 === count( $created ) ) {
            return sprintf( '%1$s was stopped by %2$s after the call created %3$s. Check it before retrying: a retry creates it again.', $what, $stopped_by, $first );
        }
        return sprintf( '%1$s was stopped by %2$s after the call created %3$s and %4$d more. Check them before retrying: a retry creates them again.', $what, $stopped_by, $first, count( $created ) - 1 );
    }

    private static function details_for( string $details, array $created, array $named ): string {
        $others = array_values(
            array_filter(
                $created,
                static function ( array $object ) use ( $named ): bool {
                    return $object['site'] !== $object['origin'] || ! in_array( $object['kind'] . ':' . $object['id'], $named, true );
                }
            )
        );
        if ( array() === $others ) {
            return $details;
        }
        $sentence = array() === $named
            ? sprintf( 'Created before the stop: %s.', Created_Objects::describe( $others ) )
            : sprintf( 'It also created %s before the stop.', Created_Objects::describe( $others ) );
        return trim( $details . ' ' . $sentence );
    }
}
