<?php
namespace Easy_MCP_AI\Tools\Givewp;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Givewp_Emails {

    const ON_STATUS = array(
        'publish'    => array( array( 'donation-receipt', 'donor' ), array( 'new-donation', 'admin' ) ),
        'processing' => array( array( 'donation-processing-receipt', 'donor' ) ),
        'failed'     => array( array( 'failed-donation', 'admin' ) ),
    );

    const OUTCOMES = array(
        'sent'     => 'sent',
        'failed'   => 'failed to send',
        'not_sent' => 'stopped before sending',
        'unknown'  => 'handed to WordPress, with no word on whether it went out',
    );

    private static $sent = null;

    private static $pending = array();

    private static $depth = 0;

    public static function predicted( string $from, string $to, int $donation_id, int $form_id ): array {
        if ( $from === $to || ! isset( self::ON_STATUS[ $to ] ) ) {
            return array();
        }
        if ( 'publish' === $to && function_exists( 'give_get_meta' ) && '' !== (string) give_get_meta( $donation_id, '_give_completed_date', true ) ) {
            return array();
        }
        $emails = array();
        foreach ( self::ON_STATUS[ $to ] as $row ) {
            list( $id, $recipient ) = $row;
            $active = self::is_active( $id, 'donation-receipt' === $id ? $form_id : 0 );
            if ( false === $active ) {
                continue;
            }
            $emails[] = array(
                'email'     => $id,
                'label'     => self::label( $id ),
                'recipient' => $recipient,
            );
        }
        return $emails;
    }

    private static function is_active( string $id, int $form_id ): ?bool {
        if ( ! class_exists( '\\Give_Email_Notification' ) || ! is_callable( array( '\\Give_Email_Notification', 'get_instance' ) ) ) {
            return null;
        }
        try {
            $email = \Give_Email_Notification::get_instance( $id );
            if ( ! is_object( $email ) ) {
                return null;
            }
            if ( class_exists( '\\Give_Email_Notification_Util' ) && is_callable( array( '\\Give_Email_Notification_Util', 'is_email_notification_active' ) ) ) {
                return (bool) \Give_Email_Notification_Util::is_email_notification_active( $email, $form_id > 0 ? $form_id : null );
            }
            return function_exists( 'give_is_setting_enabled' ) ? (bool) give_is_setting_enabled( $email->get_notification_status() ) : null;
        } catch ( \Throwable $e ) {
            return null;
        }
    }

    private static function label( string $id ): string {
        $labels = array(
            'donation-receipt'            => 'Donation Receipt',
            'new-donation'                => 'New Donation',
            'donation-processing-receipt' => 'Donation Processing Receipt',
            'failed-donation'             => 'Failed Donation',
        );
        return $labels[ $id ];
    }

    public static function watch( callable $run ): array {
        $outer         = self::$sent;
        $outer_pending = self::$pending;
        self::$sent    = array();
        self::$pending = array();
        if ( 0 === self::$depth++ ) {
            add_filter( 'wp_mail', array( self::class, 'record' ), PHP_INT_MAX );
            add_filter( 'pre_wp_mail', array( self::class, 'record_short_circuit' ), PHP_INT_MAX );
            add_action( 'wp_mail_succeeded', array( self::class, 'record_sent' ), PHP_INT_MAX );
            add_action( 'wp_mail_failed', array( self::class, 'record_failed' ), PHP_INT_MAX );
        }
        try {
            $result = $run();
            $sent   = self::$sent;
        } finally {
            if ( 0 === --self::$depth ) {
                remove_filter( 'wp_mail', array( self::class, 'record' ), PHP_INT_MAX );
                remove_filter( 'pre_wp_mail', array( self::class, 'record_short_circuit' ), PHP_INT_MAX );
                remove_action( 'wp_mail_succeeded', array( self::class, 'record_sent' ), PHP_INT_MAX );
                remove_action( 'wp_mail_failed', array( self::class, 'record_failed' ), PHP_INT_MAX );
            }
            self::$sent    = is_array( $outer ) ? array_merge( $outer, self::$sent ) : $outer;
            self::$pending = $outer_pending;
        }
        return array( $result, $sent );
    }

    public static function record( $args ) {
        if ( is_array( self::$sent ) && is_array( $args ) ) {
            $to           = $args['to'] ?? array();
            $recipients   = is_array( $to ) ? count( $to ) : count( array_filter( array_map( 'trim', explode( ',', (string) $to ) ) ) );
            self::$sent[] = array(
                'subject'    => is_string( $args['subject'] ?? null ) ? $args['subject'] : '',
                'recipients' => $recipients,
                'outcome'    => 'unknown',
            );
            self::$pending[] = count( self::$sent ) - 1;
        }
        return $args;
    }

    public static function record_short_circuit( $return ) {
        if ( null !== $return ) {
            self::settle( $return ? 'sent' : 'not_sent' );
        }
        return $return;
    }

    public static function record_sent(): void {
        self::settle( 'sent' );
    }

    public static function record_failed(): void {
        self::settle( 'failed' );
    }

    private static function settle( string $outcome ): void {
        $index = array_pop( self::$pending );
        if ( null !== $index && isset( self::$sent[ $index ] ) ) {
            self::$sent[ $index ]['outcome'] = $outcome;
        }
    }

    public static function shown( array $emails, bool $subjects ): array {
        if ( $subjects ) {
            return $emails;
        }
        return array_map(
            static function ( array $email ): array {
                unset( $email['subject'] );
                return $email;
            },
            $emails
        );
    }

    public static function summary( array $emails ): string {
        $counts = array_count_values( array_column( $emails, 'outcome' ) );
        $parts  = array();
        foreach ( self::OUTCOMES as $outcome => $words ) {
            if ( isset( $counts[ $outcome ] ) ) {
                $parts[] = sprintf( '%d %s', $counts[ $outcome ], $words );
            }
        }
        return sprintf( 'GiveWP asked WordPress to send %d email(s) during this update: %s.', count( $emails ), implode( '; ', $parts ) );
    }
}
