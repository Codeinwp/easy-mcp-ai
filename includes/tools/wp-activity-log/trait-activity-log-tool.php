<?php

namespace Easy_MCP_AI\Tools\WP_Activity_Log;

use Easy_MCP_AI\Credential_Options;
use Easy_MCP_AI\MCP\Reply_Fit;
use Easy_MCP_AI\Nested_Secrets;
use Easy_MCP_AI\Text_Redactor;
use Easy_MCP_AI\Url_Secrets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Activity_Log_Tool {

    public function get_category() {
        return 'wp-activity-log';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    protected static function event( array $event, array $details ): array {
        $shown = array(
            'id'         => (int) $event['id'],
            'at'         => self::iso( (float) $event['created_on'] ),
            'event_id'   => (int) $event['alert_id'],
            'message'    => Activity_Log_Store::message( $event, $details ),
            'severity'   => Activity_Log_Store::severity( $event['severity'] ),
            'object'     => (string) $event['object'],
            'event_type' => (string) $event['event_type'],
            'user'       => self::text_or_null( $event['username'] ),
            'user_id'    => (int) $event['user_id'] > 0 ? (int) $event['user_id'] : null,
            'ip'         => self::text_or_null( $event['client_ip'] ),
            'post_id'    => (int) $event['post_id'] > 0 ? (int) $event['post_id'] : null,
        );
        return is_multisite() ? $shown + array( 'site_id' => (int) $event['site_id'] ) : $shown;
    }

    protected static function masked_details( array $details ): array {
        $of_secret = false;
        foreach ( $details as $name => $value ) {
            if ( self::holds_name( $name ) && is_string( $value ) && self::is_secret_name( $value ) ) {
                $of_secret = true;
                break;
            }
        }
        foreach ( $details as $name => $value ) {
            if ( $of_secret && self::holds_value( $name ) ) {
                $details[ $name ] = Text_Redactor::MASK;
                continue;
            }
            $read             = Nested_Secrets::for_reply( array( $name => $value ), self::stored_credentials() )[0];
            $details[ $name ] = is_array( $read ) ? self::masked_value( $read[ $name ], $name ) : Text_Redactor::MASK;
        }
        return $details;
    }

    private static function masked( string $text ): string {
        return (string) Text_Redactor::redact( Url_Secrets::mask( $text, true ), false );
    }

    private static function stored_credentials(): array {
        static $stored = null;
        $stored = $stored ?? Credential_Options::value_masks();
        return $stored;
    }

    protected static function log_facts(): array {
        $oldest   = Activity_Log_Store::oldest();
        $excluded = array_filter( Activity_Log_Store::excluded() );
        return array(
            'oldest_event_at' => null === $oldest ? null : self::iso( $oldest ),
            'kept_for'        => Activity_Log_Store::kept_for(),
        ) + ( $excluded ? array( 'not_logged' => $excluded ) : array() );
    }

    protected static function fitted( array $reply, string $list, int $offset ): array {
        while ( count( $reply[ $list ] ) > 1 && ! Reply_Fit::result_fits( $reply ) ) {
            array_pop( $reply[ $list ] );
            $reply['next_offset'] = $offset + count( $reply[ $list ] );
        }
        return $reply;
    }

    protected static function number_argument( array $arguments, string $key, int $default, int $min, int $max = PHP_INT_MAX ): int {
        if ( self::is_empty_arg( $arguments[ $key ] ?? null ) ) {
            return $default;
        }
        $number = self::whole_number_arg( $arguments[ $key ], $key, sprintf( 'a whole number of %d or more', $min ), $min );
        if ( $number > $max ) {
            throw new \InvalidArgumentException( sprintf( '%1$s must be from %2$d to %3$d.', $key, $min, $max ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $number;
    }

    protected static function text_argument( array $arguments, string $key ): string {
        return isset( $arguments[ $key ] ) ? trim( self::markup_arg( $arguments, $key ) ) : '';
    }

    protected static function iso( float $time ): string {
        $whole    = (int) floor( $time );
        $fraction = substr( sprintf( '%.6F', $time - $whole ), 1 );
        return gmdate( 'Y-m-d\TH:i:s', $whole ) . ( '.000000' === $fraction ? '' : $fraction ) . 'Z';
    }

    protected static function text_or_null( ?string $stored ): ?string {
        return null === $stored || '' === $stored ? null : $stored;
    }

    private static function masked_value( $value, $name ) {
        if ( is_string( $name ) && self::is_secret_name( $name ) && null !== $value && '' !== $value ) {
            return Text_Redactor::MASK;
        }
        $value = is_object( $value ) ? (array) $value : $value;
        if ( is_array( $value ) ) {
            foreach ( $value as $key => $item ) {
                $value[ $key ] = self::masked_value( $item, $key );
            }
            return $value;
        }
        $value = Text_Redactor::redact_named_number( $value, $name );
        return is_string( $value ) ? self::masked( $value ) : $value;
    }

    private static function holds_name( string $name ): bool {
        return ! self::holds_value( $name ) && 1 === preg_match( '/metakey|(?:name|key|setting|field|option|metalink)$/i', $name );
    }

    private static function holds_value( string $name ): bool {
        return 1 === preg_match( '/value|^(?:old|new|previous)/i', $name );
    }

    private static function is_secret_name( string $name ): bool {
        return Nested_Secrets::is_secret_key( $name ) || Text_Redactor::is_sensitive_key( $name );
    }
}
