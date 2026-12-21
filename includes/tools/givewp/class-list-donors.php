<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Donors extends Base_Tool {

    use Givewp_Rest;

    const SORTS = array( 'id', 'createdAt', 'name', 'firstName', 'lastName', 'totalAmountDonated', 'totalNumberOfDonations' );

    public function get_name() {
        return 'wp_givewp_list_donors';
    }

    public function get_description() {
        return 'Lists GiveWP donors. Optional: `mode` ("live", the default, or "test": totals and the donors with donations are counted in that mode; the reply says when live has none but test has some), `search` (name or email), `campaign_id`, `only_with_donations` (default true, GiveWP\'s own default: a donor with no donation in `mode` is left out), `sort`, `direction` ("asc" or "desc"), `page` (1-based), `per_page` (1-100, default 30), `include_sensitive_data`. Returns { donors: [{ id, name, firstName, lastName, email, phone, company, totalAmountDonated, totalNumberOfDonations, createdAt, … }], mode, total, total_pages, page, per_page, sensitive_data }. Donor details are redacted unless include_sensitive_data is true. Requires GiveWP active.';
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
                self::mode_property(),
                array(
                    'search'              => array(
                        'type'        => 'string',
                        'description' => 'Part of a donor\'s name or email.',
                    ),
                    'campaign_id'         => array( 'type' => 'integer' ),
                    'only_with_donations' => array(
                        'type'        => 'boolean',
                        'description' => 'Default true: only donors with a donation in `mode`.',
                    ),
                    'sort'                => array(
                        'type' => 'string',
                        'enum' => self::SORTS,
                    ),
                    'direction'           => array(
                        'type' => 'string',
                        'enum' => array( 'asc', 'desc' ),
                    ),
                ),
                self::paging_properties(),
                self::sensitive_property()
            ),
        );
    }

    public function execute( array $arguments ) {
        $this->require_givewp();
        $sensitive = self::wants_sensitive( $arguments );
        $mode      = $this->mode_of( $arguments );
        $paging    = self::paging( $arguments );
        $params    = array_merge(
            array(
                'mode'              => $mode,
                'page'              => $paging['page'],
                'per_page'          => $paging['per_page'],
                'onlyWithDonations' => self::boolean_arg( $arguments, 'only_with_donations', true, 'Nothing was read.' ),
            ),
            self::read_params( $sensitive, 'donor' )
        );
        if ( isset( $arguments['search'] ) && is_string( $arguments['search'] ) && '' !== trim( $arguments['search'] ) ) {
            $params['search'] = trim( $arguments['search'] );
        }
        if ( self::sent( $arguments, 'campaign_id' ) ) {
            $params['campaignId'] = self::parse_givewp_id( $arguments['campaign_id'], 'campaign_id' );
        }
        if ( self::sent( $arguments, 'sort' ) ) {
            $this->refuse_unless_one_of( 'sort', $arguments['sort'], self::SORTS, $arguments['sort'], implode( ', ', self::SORTS ) );
            $params['sort'] = $arguments['sort'];
        }
        if ( self::sent( $arguments, 'direction' ) ) {
            $this->refuse_unless_one_of( 'direction', $arguments['direction'], array( 'asc', 'desc' ), $arguments['direction'], 'asc or desc' );
            $params['direction'] = strtoupper( $arguments['direction'] );
        }
        $list   = $this->givewp_list( '/donors', $params );
        $result = array_merge(
            array(
                'donors'      => $list['items'],
                'mode'        => $mode,
                'total'       => $list['total'],
                'total_pages' => $list['total_pages'],
                'page'        => $paging['page'],
                'per_page'    => $paging['per_page'],
            ),
            self::sensitive_fields( $sensitive )
        );
        if ( 'live' === $mode && 0 === $list['total'] && $params['onlyWithDonations'] ) {
            $note = $this->test_mode_note( '/donors', $params, 'donors' );
            if ( null !== $note ) {
                $result['note'] = $note;
            }
        }
        return $result;
    }
}
