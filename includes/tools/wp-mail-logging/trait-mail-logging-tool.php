<?php

namespace Easy_MCP_AI\Tools\WP_Mail_Logging;

use Easy_MCP_AI\Text_Redactor;
use Easy_MCP_AI\Url_Secrets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Mail_Logging_Tool {

    public function get_category() {
        return 'wp-mail-logging';
    }

    public function get_required_capability() {
        return Mail_Log_Store::capability();
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    protected static function masked( $text ): string {
        return is_scalar( $text ) ? Text_Redactor::redact( Url_Secrets::mask( (string) $text, true ), false ) : '';
    }

    protected static function summary( array $mail ): array {
        $error   = isset( $mail['error'] ) && is_scalar( $mail['error'] ) ? trim( (string) $mail['error'] ) : '';
        $stored  = isset( $mail['timestamp'] ) && is_string( $mail['timestamp'] ) ? $mail['timestamp'] : '';
        $summary = array(
            'id'          => (int) ( $mail['mail_id'] ?? 0 ),
            'sent_at'     => $stored,
            'sent_at_utc' => self::utc( $stored ),
            'recipients'  => Mail_Log_Store::split( $mail['receiver'] ?? '' ),
            'subject'     => self::masked( $mail['subject'] ?? '' ),
            'status'      => '' === $error ? 'sent' : 'failed',
            'error'       => '' === $error ? null : self::masked( $error ),
        );
        if ( Mail_Log_Store::shows_host() ) {
            $summary['host'] = is_scalar( $mail['host'] ?? null ) ? (string) $mail['host'] : '';
        }
        return $summary;
    }

    private static function utc( string $stored ): ?string {
        $time = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $stored, wp_timezone() );
        return false === $time ? null : $time->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d\TH:i:s\Z' );
    }
}
