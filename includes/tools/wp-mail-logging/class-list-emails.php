<?php

namespace Easy_MCP_AI\Tools\WP_Mail_Logging;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Emails extends Base_Tool {

    use Mail_Logging_Tool;

    const STATUSES = array( 'any', 'sent', 'failed' );

    const MAX_LIMIT = 100;

    const DEFAULT_LIMIT = 20;

    public function get_name() {
        return 'wp_mail_logging_list_emails';
    }

    public function get_description() {
        return 'Lists the emails WP Mail Logging logged, newest first, to check whether the site sent an email (a registration, an order, a password reset) and why one failed. Optional: `recipient`, `subject` and `search` (text each must contain; `search` looks in the recipients, subject, headers and body), `status` ("any" (default), "sent" or "failed"), `since` and `until` (dates, e.g. 2026-12-01 or 2026-12-01T08:00:00Z; a time without an offset is the site\'s time), `limit` (1-100, default 20), `offset`. Returns { emails: [{ id, sent_at (site time, as logged), sent_at_utc, recipients, subject, status, error, attachments (how many), host (only while WP Mail Logging\'s "Display host" setting is on) }], total, offset, limit, next_offset }. "sent" means WordPress handed the email over without an error, not that it was delivered.' . ( Post_Type_Tool_Hint::may_describe( 'wp_mail_logging_get_email' ) ? ' Read one email whole with wp_mail_logging_get_email.' : '' ) . ' Recipients are returned as logged; secrets in links (a password reset key) are masked. Requires WP Mail Logging active and an account it shows its log to (administrators, or its "Can see submission data" capability).';
    }

    public function get_covers(): string {
        return 'email log, sent emails, failed emails, did the site send an email';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'recipient' => array(
                    'type'        => 'string',
                    'description' => 'Only emails to an address containing this text, e.g. a whole address or a domain.',
                ),
                'subject'   => array(
                    'type'        => 'string',
                    'description' => 'Only emails whose subject contains this text.',
                ),
                'search'    => array(
                    'type'        => 'string',
                    'description' => 'Only emails whose recipients, subject, headers or body contain this text.',
                ),
                'status'    => array(
                    'type'        => 'string',
                    'enum'        => self::STATUSES,
                    'description' => '"any" (default), "sent" (WordPress reported no error) or "failed" (WordPress reported an error, given in `error`).',
                ),
                'since'     => array(
                    'type'        => 'string',
                    'description' => 'Only emails sent at or after this date or date-time, e.g. 2026-12-01 or 2026-12-01T08:00:00Z. Without an offset it is the site\'s time.',
                ),
                'until'     => array(
                    'type'        => 'string',
                    'description' => 'Only emails sent before this date or date-time.',
                ),
                'limit'     => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'maximum'     => self::MAX_LIMIT,
                    'default'     => self::DEFAULT_LIMIT,
                    'description' => 'Emails to return, 1-100.',
                ),
                'offset'    => array(
                    'type'        => 'integer',
                    'minimum'     => 0,
                    'default'     => 0,
                    'description' => 'Emails to skip, for the next page: send the previous reply\'s next_offset.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        $status = self::is_empty_arg( $arguments['status'] ?? null ) ? 'any' : $arguments['status'];
        $this->refuse_unless_one_of( 'status', $status, self::STATUSES, $status, '"any", "sent" or "failed"' );
        $limit  = self::count_argument( $arguments, 'limit', self::DEFAULT_LIMIT, 1 );
        if ( $limit > self::MAX_LIMIT ) {
            throw new \InvalidArgumentException( sprintf( 'limit must be from 1 to %d.', self::MAX_LIMIT ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $offset  = self::count_argument( $arguments, 'offset', 0, 0 );
        $filters = array(
            'recipient' => self::filter_text( $arguments, 'recipient' ),
            'subject'   => self::filter_text( $arguments, 'subject' ),
            'search'    => self::filter_text( $arguments, 'search' ),
            'status'    => $status,
            'since'     => self::site_time( $arguments, 'since' ),
            'until'     => self::site_time( $arguments, 'until' ),
        );
        if ( null !== $filters['since'] && null !== $filters['until'] && $filters['since'] >= $filters['until'] ) {
            throw new \InvalidArgumentException( 'since must be before until.' );
        }

        Mail_Log_Store::require_access();
        $page = Mail_Log_Store::page( $filters, $limit, $offset );

        $emails = array();
        foreach ( $page['rows'] as $mail ) {
            $emails[] = self::summary( $mail ) + array( 'attachments' => count( Mail_Log_Store::split( $mail['attachments'] ?? '' ) ) );
        }
        return array(
            'emails'      => $emails,
            'total'       => $page['total'],
            'offset'      => $offset,
            'limit'       => $limit,
            'next_offset' => $offset + count( $emails ) < $page['total'] ? $offset + count( $emails ) : null,
        );
    }

    private static function count_argument( array $arguments, string $key, int $default, int $min ): int {
        $value = $arguments[ $key ] ?? null;
        return self::is_empty_arg( $value ) ? $default : self::whole_number_arg( $value, $key, sprintf( 'a whole number of %d or more', $min ), $min );
    }

    private static function filter_text( array $arguments, string $key ): string {
        return isset( $arguments[ $key ] ) ? trim( self::markup_arg( $arguments, $key ) ) : '';
    }

    private static function site_time( array $arguments, string $key ): ?string {
        $text = self::filter_text( $arguments, $key );
        if ( '' === $text ) {
            return null;
        }
        try {
            $time = new \DateTimeImmutable( $text, wp_timezone() );
        } catch ( \Exception $e ) {
            throw new \InvalidArgumentException( sprintf( '%1$s must be a date or date-time, e.g. 2026-12-01 or 2026-12-01T08:00:00Z, not "%2$s".', $key, $text ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $time->setTimezone( wp_timezone() )->format( 'Y-m-d H:i:s' );
    }
}
