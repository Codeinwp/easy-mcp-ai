<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Campaign extends Base_Tool {

    use Givewp_Rest;

    public function get_name() {
        return 'wp_givewp_get_campaign';
    }

    public function get_description() {
        return 'Gets one GiveWP campaign with its totals. Required: `id`. Returns { campaign: { id, title, status, goal, goalType, goalStats, defaultFormId, pageId, pagePermalink, shortDescription, longDescription, logo, image, primaryColor, secondaryColor, startDate, endDate, createdAt }, statistics: { amountRaised, donationCount, donorCount } } (live-mode totals, as GiveWP counts them). A draft or archived campaign needs the right to edit GiveWP forms. Requires GiveWP active.';
    }

    public function get_required_capability() {
        return 'view_give_forms';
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
            'properties' => array(
                'id' => array(
                    'type'        => 'integer',
                    'description' => 'The campaign id.',
                ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function execute( array $arguments ) {
        $this->require_givewp();
        $this->validate_required( $arguments, array( 'id' ) );
        $id       = self::parse_givewp_id( $arguments['id'], 'id' );
        $campaign = $this->givewp_find( '/campaigns/' . $id );
        if ( null === $campaign ) {
            throw new \InvalidArgumentException( sprintf( 'No GiveWP campaign with id %d.%s', $id, self::hint( 'wp_givewp_list_campaigns', 'List campaigns with %s.' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $stats = $this->givewp_find( '/campaigns/' . $id . '/statistics' );
        $first = is_array( $stats ) && isset( $stats[0] ) && is_array( $stats[0] ) ? $stats[0] : ( is_array( $stats ) ? $stats : array() );
        return array(
            'campaign'   => $campaign,
            'statistics' => $first,
        );
    }
}
