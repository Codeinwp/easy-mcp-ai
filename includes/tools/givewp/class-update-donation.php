<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Donation extends Base_Tool {

    use Givewp_Rest;

    const STATUSES = array( 'pending', 'processing', 'publish', 'refunded', 'failed', 'cancelled', 'abandoned', 'preapproval', 'revoked', 'give_subscription' );

    const FIELDS = array(
        'status'          => 'status',
        'first_name'      => 'firstName',
        'last_name'       => 'lastName',
        'email'           => 'email',
        'phone'           => 'phone',
        'company'         => 'company',
        'comment'         => 'comment',
        'anonymous'       => 'anonymous',
        'billing_address' => 'billingAddress',
        'campaign_id'     => 'campaignId',
        'donor_id'        => 'donorId',
    );

    const IGNORED = array( 'updatedAt' );

    public function get_name() {
        return 'wp_givewp_update_donation';
    }

    public function get_description() {
        return 'Updates a GiveWP donation record. Only the fields you send change. Required: `id`. Optional: `status` (moving a donation to "publish", complete, for the first time makes GiveWP email the donor a receipt and the admin a New Donation notice; "processing" and "failed" send their own emails; "refunded" only marks it, the money is not returned), `amount` (decimal, in the donation\'s currency), `first_name`, `last_name`, `email`, `phone`, `company`, `comment`, `anonymous`, `billing_address` ({ address1, address2, city, state, country, zip }), `campaign_id`, `donor_id`, `include_sensitive_data` (for the reply). Returns { updated, changed_fields, donation, emails_sent: [{ recipients, outcome (sent, failed, not_sent or unknown), subject (only with include_sensitive_data) }] }, read back from GiveWP; `updated: false` means nothing changed. Requires GiveWP active.';
    }

    public function get_required_capability() {
        return 'edit_give_payments';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array_merge(
                array(
                    'id'              => array(
                        'type'        => 'integer',
                        'description' => 'The donation id.',
                    ),
                    'status'          => array(
                        'type' => 'string',
                        'enum' => self::STATUSES,
                    ),
                    'amount'          => array(
                        'type'        => 'number',
                        'description' => 'The amount in the donation\'s currency, e.g. 25.5.',
                    ),
                    'first_name'      => array( 'type' => 'string' ),
                    'last_name'       => array( 'type' => 'string' ),
                    'email'           => array( 'type' => 'string' ),
                    'phone'           => array( 'type' => 'string' ),
                    'company'         => array( 'type' => 'string' ),
                    'comment'         => array( 'type' => 'string' ),
                    'anonymous'       => array( 'type' => 'boolean' ),
                    'billing_address' => array(
                        'type'       => 'object',
                        'properties' => array(
                            'address1' => array( 'type' => 'string' ),
                            'address2' => array( 'type' => 'string' ),
                            'city'     => array( 'type' => 'string' ),
                            'state'    => array( 'type' => 'string' ),
                            'country'  => array( 'type' => 'string' ),
                            'zip'      => array( 'type' => 'string' ),
                        ),
                    ),
                    'campaign_id'     => array( 'type' => 'integer' ),
                    'donor_id'        => array( 'type' => 'integer' ),
                ),
                self::sensitive_property()
            ),
            'required'   => array( 'id' ),
        );
    }

    public function describe( array $arguments ) {
        try {
            $id     = self::parse_givewp_id( $arguments['id'] ?? null, 'id' );
            $before = $this->givewp_find( '/donations/' . $id, self::read_params( false, 'donation' ) );
        } catch ( \Throwable $e ) {
            return '';
        }
        if ( null === $before ) {
            return '';
        }
        $sent = array_intersect_key( $arguments, array_merge( self::FIELDS, array( 'amount' => 'amount' ) ) );
        $text = sprintf(
            /* translators: 1: donation id, 2: JSON of the fields being set */
            __( 'Update GiveWP donation #%1$d: set %2$s', 'easy-mcp-ai' ),
            $id,
            wp_json_encode( $sent )
        );
        $emails = $this->emails_for( $before, $arguments, $id );
        if ( array() !== $emails ) {
            $text .= ' ' . sprintf(
                /* translators: %s: list of GiveWP email names and who receives them */
                __( 'GiveWP will send: %s.', 'easy-mcp-ai' ),
                implode(
                    ', ',
                    array_map(
                        static function ( array $email ): string {
                            return $email['label'] . ' (' . $email['recipient'] . ')';
                        },
                        $emails
                    )
                )
            );
        }
        return $text;
    }

    private function emails_for( array $before, array $arguments, int $id ): array {
        if ( ! isset( $arguments['status'] ) || ! is_string( $arguments['status'] ) ) {
            return array();
        }
        $from = is_string( $before['status'] ?? null ) ? $before['status'] : '';
        $form = isset( $before['formId'] ) && is_numeric( $before['formId'] ) ? (int) $before['formId'] : 0;
        return Givewp_Emails::predicted( $from, $arguments['status'], $id, $form );
    }

    public function execute( array $arguments ) {
        $this->require_givewp();
        $this->validate_required( $arguments, array( 'id' ) );
        $id        = self::parse_givewp_id( $arguments['id'], 'id' );
        $sensitive = self::wants_sensitive( $arguments );

        $body = array();
        foreach ( self::FIELDS as $argument => $field ) {
            if ( self::sent( $arguments, $argument ) ) {
                $body[ $field ] = $arguments[ $argument ];
            }
        }
        if ( isset( $body['status'] ) ) {
            $this->refuse_unless_one_of( 'status', $body['status'], self::STATUSES, $body['status'], implode( ', ', self::STATUSES ) );
        }
        if ( self::sent( $arguments, 'amount' ) && ( ! is_numeric( $arguments['amount'] ) || (float) $arguments['amount'] < 0 ) ) {
            throw new \InvalidArgumentException( 'amount must be a number of 0 or more. Nothing was changed.' );
        }
        if ( array() === $body && ! self::sent( $arguments, 'amount' ) ) {
            throw new \InvalidArgumentException( 'Nothing to update: send at least one field besides id. Nothing was changed.' );
        }
        self::refuse_non_text( $arguments, array( 'first_name', 'last_name', 'email', 'phone', 'company', 'comment' ), 'Nothing was changed.' );
        if ( isset( $body['billingAddress'] ) && ( ! is_array( $body['billingAddress'] ) || ( array() !== $body['billingAddress'] && array_values( $body['billingAddress'] ) === $body['billingAddress'] ) ) ) {
            throw new \InvalidArgumentException( 'billing_address must be an object with any of address1, address2, city, state, country, zip. Nothing was changed.' );
        }
        if ( isset( $body['campaignId'] ) ) {
            $body['campaignId'] = self::parse_givewp_id( $body['campaignId'], 'campaign_id' );
            $exists             = Givewp_Campaign_Forms::exists( $body['campaignId'] ) ?? null !== $this->givewp_find( '/campaigns/' . $body['campaignId'] );
            if ( ! $exists ) {
                throw new \InvalidArgumentException( sprintf( 'No GiveWP campaign with id %d. Nothing was changed.%s', $body['campaignId'], self::hint( 'wp_givewp_list_campaigns', 'List campaigns with %s.' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }

        $before = $this->givewp_find( '/donations/' . $id, self::read_params( true, 'donation' ) );
        if ( null === $before ) {
            throw new \InvalidArgumentException( sprintf( 'No GiveWP donation with id %d. Nothing was changed.%s', $id, self::hint( 'wp_givewp_list_donations', 'List donations with %s.' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( isset( $body['billingAddress'] ) ) {
            $stored                 = is_array( $before['billingAddress'] ?? null ) ? $before['billingAddress'] : array();
            $address                = array();
            foreach ( array( 'address1', 'address2', 'city', 'state', 'country', 'zip' ) as $key ) {
                $value           = array_key_exists( $key, $body['billingAddress'] ) ? $body['billingAddress'][ $key ] : ( $stored[ $key ] ?? '' );
                $address[ $key ] = null === $value ? '' : $value;
            }
            $body['billingAddress'] = $address;
        }
        if ( self::sent( $arguments, 'amount' ) ) {
            $currency       = is_array( $before['amount'] ?? null ) && is_string( $before['amount']['currency'] ?? null ) ? $before['amount']['currency'] : '';
            $body['amount'] = array_filter(
                array(
                    'value'    => (float) $arguments['amount'],
                    'currency' => $currency,
                ),
                static function ( $value ): bool {
                    return '' !== $value;
                }
            );
        }

        list( , $emails_sent ) = Givewp_Emails::watch(
            function () use ( $id, $body ) {
                return $this->givewp_write( 'PATCH', '/donations/' . $id, $body );
            }
        );

        $after = $this->givewp_find( '/donations/' . $id, self::read_params( true, 'donation' ) );
        if ( null === $after ) {
            throw new \RuntimeException( sprintf( 'GiveWP donation %d could not be read back after the update. Check it under GiveWP › Donations.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $changed = self::changed_fields( $before, $after, self::IGNORED );
        $shown   = $sensitive ? $after : $this->givewp_find( '/donations/' . $id, self::read_params( false, 'donation' ) );

        $result = array_merge(
            array(
                'updated'        => ! empty( $changed ),
                'changed_fields' => $changed,
                'donation'       => null === $shown ? array( 'id' => $id ) : $shown,
                'emails_sent'    => Givewp_Emails::shown( $emails_sent, $sensitive ),
            ),
            self::sensitive_fields( $sensitive )
        );
        $notes = array();
        if ( empty( $changed ) ) {
            $notes[] = 'Nothing changed: the donation already had these values, or GiveWP did not take them.';
        } else {
            $missed = array_values( array_diff( array_keys( $body ), $changed ) );
            $missed = array_values(
                array_filter(
                    $missed,
                    static function ( string $field ) use ( $before, $body ): bool {
                        if ( 'amount' === $field ) {
                            return (float) ( $before['amount']['value'] ?? -1 ) !== (float) $body['amount']['value'];
                        }
                        $stored = $before[ $field ] ?? null;
                        $sent   = $body[ $field ];
                        if ( is_array( $stored ) && is_array( $sent ) ) {
                            $stored = array_intersect_key( $stored, $sent );
                            ksort( $stored );
                            ksort( $sent );
                        }
                        return wp_json_encode( $stored ) !== wp_json_encode( $sent );
                    }
                )
            );
            if ( array() !== $missed ) {
                $notes[] = 'GiveWP did not store: ' . implode( ', ', $missed ) . '.';
            }
        }
        if ( array() !== $emails_sent ) {
            $notes[] = Givewp_Emails::summary( $emails_sent );
        }
        if ( 'refunded' === ( $body['status'] ?? null ) && in_array( 'status', $changed, true ) ) {
            $notes[] = 'The donation is marked refunded; no money was returned.' . self::hint( 'wp_givewp_refund_donation', 'A refund through the payment gateway is %s.' );
        }
        if ( array() !== $notes ) {
            $result['note'] = implode( ' ', $notes );
        }
        return $result;
    }
}
