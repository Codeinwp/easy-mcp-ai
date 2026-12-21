<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Cancel_Subscription extends Base_Tool {

    use Givewp_Rest;

    const CANCELLABLE = array( 'active', 'failing', 'paused', 'suspended' );

    public function get_name() {
        return 'wp_givewp_cancel_subscription';
    }

    public function get_description() {
        return 'Cancels a GiveWP recurring donation subscription: GiveWP tells the payment gateway to stop charging the donor, or, when the subscription\'s gateway is not active on the site, only marks it cancelled here (the gateway may still charge). Required: `id`. Refused, before the gateway is asked, unless the subscription is active, failing, paused or suspended, and where GiveWP cannot cancel through its gateway (none recorded, or one without subscription support). Returns { cancelled, subscription, gateway_told }, the status read back from GiveWP. Cannot be undone. Requires GiveWP active.';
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
                        'description' => 'The subscription id.',
                    ),
                ),
                self::sensitive_property()
            ),
            'required'   => array( 'id' ),
        );
    }

    public function describe( array $arguments ) {
        try {
            $id           = self::parse_givewp_id( $arguments['id'] ?? null, 'id' );
            $subscription = $this->givewp_find( '/subscriptions/' . $id, self::read_params( false, 'donor' ) );
        } catch ( \Throwable $e ) {
            return '';
        }
        if ( null === $subscription ) {
            return '';
        }
        return sprintf(
            /* translators: 1: subscription id, 2: what happens at the gateway */
            __( 'Cancel GiveWP subscription #%1$d. %2$s', 'easy-mcp-ai' ),
            $id,
            self::gateway_registered( $subscription )
                ? __( 'GiveWP tells the payment gateway to stop charging the donor.', 'easy-mcp-ai' )
                : __( 'Its gateway is not active on this site: only the site\'s record is marked cancelled.', 'easy-mcp-ai' )
        );
    }

    private static function gateway_registered( array $subscription ): bool {
        return is_array( $subscription['gateway'] ?? null ) && array() !== $subscription['gateway'];
    }

    private static function gateway_refusal( array $subscription, int $id ): ?string {
        $gateway_id = $subscription['gatewayId'] ?? null;
        if ( ! is_string( $gateway_id ) || '' === $gateway_id ) {
            return sprintf( 'Subscription %d records no payment gateway, and GiveWP cannot cancel a subscription without one. Nothing was changed.', $id );
        }
        if ( ! self::gateway_registered( $subscription ) || ! function_exists( 'give' ) || ! class_exists( '\\Give\\Framework\\PaymentGateways\\PaymentGatewayRegister' ) ) {
            return null;
        }
        try {
            $gateway = give( \Give\Framework\PaymentGateways\PaymentGatewayRegister::class )->getPaymentGateway( $gateway_id );
        } catch ( \Throwable $e ) {
            return null;
        }
        if ( is_object( $gateway ) && method_exists( $gateway, 'supportsSubscriptions' ) && ! $gateway->supportsSubscriptions() ) {
            return sprintf( 'Subscription %1$d\'s gateway "%2$s" cannot handle subscriptions on this site (GiveWP\'s Recurring Donations add-on adds that), so GiveWP cannot cancel it. Nothing was changed.', $id, $gateway_id );
        }
        return null;
    }

    public function execute( array $arguments ) {
        $this->require_givewp();
        $this->validate_required( $arguments, array( 'id' ) );
        $id        = self::parse_givewp_id( $arguments['id'], 'id' );
        $sensitive = self::wants_sensitive( $arguments );

        $before = $this->givewp_find( '/subscriptions/' . $id, self::read_params( false, 'donor' ) );
        if ( null === $before ) {
            throw new \InvalidArgumentException( sprintf( 'No GiveWP subscription with id %d. Nothing was changed.%s', $id, self::hint( 'wp_givewp_list_subscriptions', 'List subscriptions with %s.' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $status = is_string( $before['status'] ?? null ) ? $before['status'] : '';
        if ( ! in_array( $status, self::CANCELLABLE, true ) ) {
            throw new \InvalidArgumentException( sprintf( 'Subscription %1$d is "%2$s", so it is not cancelled: only an active, failing, paused or suspended subscription is, and the payment gateway was not asked. Nothing was changed.', $id, $status ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $refusal = self::gateway_refusal( $before, $id );
        if ( null !== $refusal ) {
            throw new \InvalidArgumentException( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $gateway_told = self::gateway_registered( $before );

        $this->givewp_write( 'POST', '/subscriptions/' . $id . '/cancel' );

        $after = $this->givewp_find( '/subscriptions/' . $id, self::read_params( $sensitive, 'donor' ) );
        if ( null === $after ) {
            throw new \RuntimeException( sprintf( 'GiveWP answered the cancel, but subscription %d could not be read back. Check it under GiveWP › Subscriptions.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $cancelled = 'cancelled' === ( $after['status'] ?? null );
        $result    = array_merge(
            array(
                'cancelled'    => $cancelled,
                'subscription' => $after,
                'gateway_told' => $gateway_told,
            ),
            self::sensitive_fields( $sensitive )
        );
        if ( ! $cancelled ) {
            $result['note'] = sprintf( 'GiveWP answered the cancel, but the subscription reads "%s". Check it under GiveWP › Subscriptions and at the payment gateway.', is_string( $after['status'] ?? null ) ? $after['status'] : '' );
        } elseif ( ! $gateway_told ) {
            $result['note'] = sprintf( 'Only this site\'s record is cancelled: the subscription\'s gateway "%s" is not active here, so GiveWP could not tell it. Cancel the subscription at the gateway too, or it may keep charging the donor.', is_string( $before['gatewayId'] ?? null ) ? $before['gatewayId'] : '' );
        } else {
            $result['note'] = 'Cancelled: GiveWP told the payment gateway to stop charging the donor.';
        }
        return $result;
    }
}
