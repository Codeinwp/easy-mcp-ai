<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Subscriptions extends Base_Tool {

    use Givewp_Rest;

    const STATUSES = array( 'pending', 'active', 'expired', 'completed', 'failing', 'cancelled', 'suspended', 'paused', 'trashed', 'refunded', 'abandoned' );

    const SORTS = array( 'id', 'createdAt', 'renewsAt', 'status', 'amount', 'feeAmountRecovered', 'donorId', 'firstName', 'lastName' );

    public function get_name() {
        return 'wp_givewp_list_subscriptions';
    }

    public function get_description() {
        return 'Lists GiveWP recurring donation subscriptions. Optional: `mode` ("live", the default, or "test"; the reply says when live has none but test has some), `status` (list), `campaign_id`, `donor_id`, `sort`, `direction` ("asc" or "desc"), `page` (1-based), `per_page` (1-100, default 30), `include_sensitive_data`. Returns { subscriptions: [{ id, status, mode, amount, period, frequency, installments, donorId, firstName, lastName, donationFormId, campaignId, gateway, renewsAt, createdAt, … }], mode, total, total_pages, page, per_page, sensitive_data }. The gateway\'s ids and the last name are redacted unless include_sensitive_data is true. Requires GiveWP active.';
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
                self::mode_property(),
                array(
                    'status'      => array(
                        'type'        => 'array',
                        'items'       => array(
                            'type' => 'string',
                            'enum' => self::STATUSES,
                        ),
                        'description' => 'Subscription statuses to list. Default: every status.',
                    ),
                    'campaign_id' => array( 'type' => 'integer' ),
                    'donor_id'    => array( 'type' => 'integer' ),
                    'sort'        => array(
                        'type' => 'string',
                        'enum' => self::SORTS,
                    ),
                    'direction'   => array(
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
                'mode'     => $mode,
                'page'     => $paging['page'],
                'per_page' => $paging['per_page'],
            ),
            self::read_params( $sensitive, 'donor' )
        );
        if ( self::sent( $arguments, 'status' ) && is_array( $arguments['status'] ) && array() !== $arguments['status'] ) {
            foreach ( $arguments['status'] as $status ) {
                $this->refuse_unless_one_of( 'status', $status, self::STATUSES, $status, implode( ', ', self::STATUSES ) );
            }
            $params['status'] = array_values( array_unique( $arguments['status'] ) );
        }
        foreach ( array( 'campaign_id' => 'campaignId', 'donor_id' => 'donorId' ) as $argument => $param ) {
            if ( self::sent( $arguments, $argument ) ) {
                $params[ $param ] = self::parse_givewp_id( $arguments[ $argument ], $argument );
            }
        }
        if ( self::sent( $arguments, 'sort' ) ) {
            $this->refuse_unless_one_of( 'sort', $arguments['sort'], self::SORTS, $arguments['sort'], implode( ', ', self::SORTS ) );
            $params['sort'] = $arguments['sort'];
        }
        if ( self::sent( $arguments, 'direction' ) ) {
            $this->refuse_unless_one_of( 'direction', $arguments['direction'], array( 'asc', 'desc' ), $arguments['direction'], 'asc or desc' );
            $params['direction'] = strtoupper( $arguments['direction'] );
        }
        $list   = $this->givewp_list( '/subscriptions', $params );
        $result = array_merge(
            array(
                'subscriptions' => $list['items'],
                'mode'          => $mode,
                'total'         => $list['total'],
                'total_pages'   => $list['total_pages'],
                'page'          => $paging['page'],
                'per_page'      => $paging['per_page'],
            ),
            self::sensitive_fields( $sensitive )
        );
        if ( 'live' === $mode && 0 === $list['total'] ) {
            $note = $this->test_mode_note( '/subscriptions', $params, 'subscriptions' );
            if ( null !== $note ) {
                $result['note'] = $note;
            }
        }
        return $result;
    }
}
