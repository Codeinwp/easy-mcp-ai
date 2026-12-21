<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Donation extends Base_Tool {

    use Givewp_Rest;

    public function get_name() {
        return 'wp_givewp_get_donation';
    }

    public function get_description() {
        return 'Gets one GiveWP donation, in live or test mode. Required: `id`. Optional: `include_sensitive_data` (default false: donor email, phone, address, IP address and purchase key are redacted, GiveWP\'s own default). Returns { donation: { id, status, mode, type, amount, feeAmountRecovered, donorId, firstName, lastName, email, phone, billingAddress, campaignId, formId, subscriptionId, gateway, comment, createdAt, updatedAt, … }, sensitive_data }. Requires GiveWP active.';
    }

    public function get_required_capability() {
        return 'view_give_payments';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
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

    public function execute( array $arguments ) {
        $this->require_givewp();
        $this->validate_required( $arguments, array( 'id' ) );
        $id        = self::parse_givewp_id( $arguments['id'], 'id' );
        $sensitive = self::wants_sensitive( $arguments );
        $donation  = $this->givewp_find( '/donations/' . $id, self::read_params( $sensitive, 'donation' ) );
        if ( null === $donation ) {
            throw new \InvalidArgumentException( sprintf( 'No GiveWP donation with id %d.%s', $id, self::hint( 'wp_givewp_list_donations', 'List donations with %s.' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array_merge( array( 'donation' => $donation ), self::sensitive_fields( $sensitive ) );
    }
}
