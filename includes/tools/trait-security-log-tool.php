<?php

namespace Easy_MCP_AI\Tools;

use Easy_MCP_AI\Credential_Options;
use Easy_MCP_AI\Database_Read;
use Easy_MCP_AI\MCP\Reply_Fit;
use Easy_MCP_AI\Text_Redactor;
use Easy_MCP_AI\Url_Secrets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Security_Log_Tool {

    protected static int $max_text_chars = 500;

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    protected static function page_properties( int $default, int $max ): array {
        return array(
            'since'  => array(
                'type'        => 'string',
                'description' => 'Only entries at or after this date or date-time. Without an offset it is the site\'s time.',
            ),
            'until'  => array(
                'type'        => 'string',
                'description' => 'Only entries before this date or date-time. With `offset`, the previous reply\'s until, so entries logged meanwhile do not shift the pages.',
            ),
        ) + self::limit_properties( $default, $max );
    }

    protected static function limit_properties( int $default, int $max ): array {
        return array(
            'limit'  => array(
                'type'        => 'integer',
                'minimum'     => 1,
                'maximum'     => $max,
                'default'     => $default,
                'description' => sprintf( 'Entries to return, 1-%d.', $max ),
            ),
            'offset' => array(
                'type'        => 'integer',
                'minimum'     => 0,
                'default'     => 0,
                'description' => 'Entries to skip: the previous reply\'s next_offset.',
            ),
        );
    }

    protected static function period( array $arguments ): array {
        $since = self::time_argument( $arguments, 'since' );
        $until = self::time_argument( $arguments, 'until' );
        if ( null !== $since && null !== $until && $since >= $until ) {
            throw new \InvalidArgumentException( 'since must be before until.' );
        }
        $until = min( $until ?? PHP_INT_MAX, time() + 1 );
        return array( $since, $until, gmdate( 'Y-m-d\TH:i:s\Z', $until ) );
    }

    protected static function page( array $reply, string $list, array $entries, int $limit, int $offset ): array {
        $more  = count( $entries ) > $limit;
        $reply = array( $list => array_slice( $entries, 0, $limit ), 'next_offset' => $more ? $offset + $limit : null ) + $reply;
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

    protected function choice_argument( array $arguments, string $key, array $names, string $default ): string {
        $sent = self::text_argument( $arguments, $key );
        if ( '' === $sent ) {
            return $default;
        }
        $this->refuse_unless_one_of( $key, $sent, $names, $sent, implode( ', ', $names ) );
        return $sent;
    }

    protected static function ip_argument( array $arguments ): string {
        $sent = self::text_argument( $arguments, 'ip' );
        $ip   = self::canonical_ip( $sent );
        if ( '' !== $sent && false === filter_var( $ip, FILTER_VALIDATE_IP ) ) {
            throw new \InvalidArgumentException( sprintf( 'ip must be one IPv4 or IPv6 address, not "%s".', $sent ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $ip;
    }

    protected static function canonical_ip( string $ip ): string {
        return false === filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : (string) inet_ntop( (string) inet_pton( $ip ) );
    }

    protected static function masked( $text ): string {
        return self::cut( self::masked_whole( $text ) );
    }

    protected static function masked_whole( $text ): string {
        static $stored = null;
        if ( ! is_scalar( $text ) ) {
            return '';
        }
        $stored = $stored ?? Credential_Options::value_masks();
        $text   = wp_check_invalid_utf8( (string) $text, true );
        return Text_Redactor::redact( Url_Secrets::mask( (string) Credential_Options::mask_values( $text, $stored )[0], true ), false );
    }

    protected static function cut( string $text ): string {
        return mb_strlen( $text, 'UTF-8' ) > self::$max_text_chars ? mb_substr( $text, 0, self::$max_text_chars, 'UTF-8' ) . '…' : $text;
    }

    protected static function iso( $time ): ?string {
        return is_numeric( $time ) && (int) $time > 0 ? gmdate( 'Y-m-d\TH:i:s\Z', (int) $time ) : null;
    }

    protected static function read_rows( string $sql, array $values, string $plugin ): array {
        global $wpdb;
        $suppressed = $wpdb->suppress_errors( true );
        $read       = new Database_Read( $wpdb );
        $rows       = $wpdb->get_results( $values ? $wpdb->prepare( $sql, $values ) : $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
        $failed     = $read->failed();
        $wpdb->suppress_errors( $suppressed );
        if ( $failed || ! is_array( $rows ) ) {
            throw new \RuntimeException( sprintf( '%s\'s log could not be read: the database refused the query, it never ran, or its table is missing. Deactivating and activating the plugin creates its tables again.', $plugin ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $rows;
    }

    private static function time_argument( array $arguments, string $key ): ?int {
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
        return $time->getTimestamp() + ( (int) $time->format( 'u' ) > 0 ? 1 : 0 );
    }
}
