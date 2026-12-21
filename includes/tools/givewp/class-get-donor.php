<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Donor extends Base_Tool {

    use Givewp_Rest;

    public function get_name() {
        return 'wp_givewp_get_donor';
    }

    public function get_description() {
        return 'Gets one GiveWP donor with their giving statistics. Required: `id`. Optional: `mode` ("live", the default, or "test": which donations the statistics count), `campaign_id` (statistics for one campaign), `include_sensitive_data` (default false: email, phone, addresses, company and last name are redacted, GiveWP\'s own default). Returns { donor: { id, name, firstName, lastName, prefix, email, additionalEmails, phone, company, addresses, userId, totalAmountDonated, totalNumberOfDonations, createdAt }, statistics: { donations: { lifetimeAmount, highestAmount, averageAmount, count, first, last }, donorType, preferredPaymentMethod }, mode, sensitive_data }. Requires GiveWP active.';
    }

    public function get_required_capability() {
        return 'view_give_reports';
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
                    'id'          => array(
                        'type'        => 'integer',
                        'description' => 'The donor id.',
                    ),
                    'campaign_id' => array( 'type' => 'integer' ),
                ),
                self::mode_property(),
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
        $mode      = $this->mode_of( $arguments );
        $donor     = $this->givewp_find( '/donors/' . $id, array_merge( array( 'mode' => $mode ), self::read_params( $sensitive, 'donor' ) ) );
        if ( null === $donor ) {
            throw new \InvalidArgumentException( sprintf( 'No GiveWP donor with id %d.%s', $id, self::hint( 'wp_givewp_list_donors', 'List donors with %s.' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $stats_params = array( 'mode' => $mode );
        if ( self::sent( $arguments, 'campaign_id' ) ) {
            $stats_params['campaignId'] = self::parse_givewp_id( $arguments['campaign_id'], 'campaign_id' );
        }
        $stats = $this->givewp_find( '/donors/' . $id . '/statistics', $stats_params );
        return array_merge(
            array(
                'donor'      => $donor,
                'statistics' => null === $stats ? array() : $stats,
                'mode'       => $mode,
            ),
            self::sensitive_fields( $sensitive )
        );
    }
}
