<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Refund_Donation extends Base_Tool {

    use Givewp_Rest;

    const LOCK_PREFIX = 'easy_mcp_ai_givewp_refund_lock_';

    const LOCK_TTL = 600;

    const COMPLETE = array( 'publish', 'give_subscription' );

    public function get_name() {
        return 'wp_givewp_refund_donation';
    }

    public function get_description() {
        return 'Refunds a complete GiveWP donation in full through its payment gateway (Stripe, PayPal and the others GiveWP supports refunds for): the money goes back to the donor. Required: `id`. Refused, before the gateway is asked, unless the donation is complete ("publish", or "give_subscription" for a recurring renewal), and while another call is refunding it: a donation already refunded is never refunded again. GiveWP has no partial refunds. Returns { refunded, donation, amount, gateway }, the status read back from GiveWP. Requires GiveWP active.';
    }

    public function get_required_capability() {
        return 'edit_give_payments';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'openWorldHint'   => true,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array_merge(
                array(
                    'id' => array(
                        'type'        => 'integer',
                        'description' => 'The donation id.',
                    ),
                ),
                self::sensitive_property()
            ),
            'required'   => array( 'id' ),
        );
    }

    public function describe( array $arguments ) {
        try {
            $id       = self::parse_givewp_id( $arguments['id'] ?? null, 'id' );
            $donation = $this->givewp_find( '/donations/' . $id, self::read_params( false, 'donation' ) );
        } catch ( \Throwable $e ) {
            return '';
        }
        if ( null === $donation ) {
            return '';
        }
        return sprintf(
            /* translators: 1: donation id, 2: amount and currency, 3: payment gateway name, 4: donation mode */
            __( 'Refund GiveWP donation #%1$d in full (%2$s) through %3$s, %4$s mode. The money goes back to the donor.', 'easy-mcp-ai' ),
            $id,
            self::amount_text( $donation ),
            self::gateway_label( $donation ),
            is_string( $donation['mode'] ?? null ) ? $donation['mode'] : '?'
        );
    }

    public function execute( array $arguments ) {
        $this->require_givewp();
        $this->validate_required( $arguments, array( 'id' ) );
        $id        = self::parse_givewp_id( $arguments['id'], 'id' );
        $sensitive = self::wants_sensitive( $arguments );

        $lock_name = self::LOCK_PREFIX . $id;
        $lock      = Option_Lock::acquire( $lock_name, self::LOCK_TTL );
        if ( '' === $lock ) {
            global $wpdb;
            if ( '' !== (string) ( $wpdb->last_error ?? '' ) ) {
                throw new \RuntimeException( 'The database refused the lock this call takes before a refund, so the payment gateway was not asked. Nothing was changed.' );
            }
            throw new \RuntimeException( sprintf( 'Another call is refunding donation %d now, so this one did not ask the payment gateway. Read the donation again before trying. Nothing was changed.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        try {
            $before = $this->givewp_find( '/donations/' . $id, self::read_params( false, 'donation' ) );
            if ( null === $before ) {
                throw new \InvalidArgumentException( sprintf( 'No GiveWP donation with id %d. Nothing was refunded.%s', $id, self::hint( 'wp_givewp_list_donations', 'List donations with %s.' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $status = is_string( $before['status'] ?? null ) ? $before['status'] : '';
            if ( ! in_array( $status, self::COMPLETE, true ) ) {
                throw new \InvalidArgumentException( sprintf( 'Donation %1$d is "%2$s", not complete ("publish", or "give_subscription" for a renewal), so it is not refunded: the payment gateway was not asked. Nothing was changed.', $id, $status ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( array() === ( is_array( $before['gateway'] ?? null ) ? $before['gateway'] : array() ) ) {
                $gateway_id = is_string( $before['gatewayId'] ?? null ) ? $before['gatewayId'] : '';
                throw new \InvalidArgumentException( sprintf( 'Donation %1$d was paid through the gateway "%2$s", which is not active on this site, so GiveWP cannot refund it. Nothing was changed.', $id, $gateway_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }

            $renewed = Option_Lock::renew( $lock_name, $lock );
            if ( '' === $renewed ) {
                throw new \RuntimeException( sprintf( '%s, so the payment gateway was not asked about donation %d. Read the donation again before trying. Nothing was changed.', Option_Lock::lost_cause( $this->get_name(), self::LOCK_TTL ), $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $lock = $renewed;
            $this->givewp_write( 'POST', '/donations/' . $id . '/refund' );

            $after = $this->givewp_find( '/donations/' . $id, self::read_params( $sensitive, 'donation' ) );
            if ( null === $after ) {
                throw new \RuntimeException( sprintf( 'GiveWP answered the refund, but donation %d could not be read back. Check it under GiveWP › Donations before trying again.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        } finally {
            Option_Lock::release( $lock_name, $lock );
        }
        $refunded = 'refunded' === ( $after['status'] ?? null );
        $result   = array_merge(
            array(
                'refunded' => $refunded,
                'donation' => $after,
                'amount'   => self::amount_text( $before ),
                'gateway'  => self::gateway_label( $before ),
            ),
            self::sensitive_fields( $sensitive )
        );
        $result['note'] = $refunded
            ? sprintf( 'Refunded in full (%1$s) through %2$s; GiveWP marked the donation refunded.', $result['amount'], $result['gateway'] )
            : sprintf( 'GiveWP answered the refund, but the donation reads "%s", not refunded. Check the payment in %s and GiveWP › Donations before trying again.', is_string( $after['status'] ?? null ) ? $after['status'] : '', $result['gateway'] );
        return $result;
    }

    private static function amount_text( array $donation ): string {
        $amount = is_array( $donation['amount'] ?? null ) ? $donation['amount'] : array();
        return trim( ( is_scalar( $amount['value'] ?? null ) ? (string) $amount['value'] : '?' ) . ' ' . ( is_string( $amount['currency'] ?? null ) ? $amount['currency'] : '' ) );
    }

    private static function gateway_label( array $donation ): string {
        $gateway = is_array( $donation['gateway'] ?? null ) ? $donation['gateway'] : array();
        foreach ( array( 'label', 'name', 'id' ) as $key ) {
            if ( is_string( $gateway[ $key ] ?? null ) && '' !== $gateway[ $key ] ) {
                return $gateway[ $key ];
            }
        }
        return is_string( $donation['gatewayId'] ?? null ) ? $donation['gatewayId'] : 'its gateway';
    }
}
