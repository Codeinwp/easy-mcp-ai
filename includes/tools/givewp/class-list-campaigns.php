<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Campaigns extends Base_Tool {

    use Givewp_Rest;

    const STATUSES = array( 'active', 'draft', 'archived' );

    public function get_name() {
        return 'wp_givewp_list_campaigns';
    }

    public function get_description() {
        return 'Lists GiveWP campaigns with their goal and progress. Optional: `status` (list of "active", "draft", "archived"; default all three: GiveWP alone lists only active ones), `search` (part of the title), `sort_by` ("date", "amount", "donors" or "donations"; default date), `order` ("asc" or "desc"; default desc), `page` (1-based), `per_page` (1-100, default 30). Returns { campaigns: [{ id, title, status, goal, goalType, goalStats: { actual, goal, percentage }, defaultFormId, pageId, pagePermalink, shortDescription, startDate, endDate, … }], total, total_pages, page, per_page }. Requires GiveWP active.';
    }

    public function get_required_capability() {
        return 'edit_give_forms';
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
                    'status'  => array(
                        'type'        => 'array',
                        'items'       => array(
                            'type' => 'string',
                            'enum' => self::STATUSES,
                        ),
                        'description' => 'Campaign statuses to list. Default: active, draft and archived.',
                    ),
                    'search'  => array(
                        'type'        => 'string',
                        'description' => 'Part of the campaign title.',
                    ),
                    'sort_by' => array(
                        'type' => 'string',
                        'enum' => array( 'date', 'amount', 'donors', 'donations' ),
                    ),
                    'order'   => array(
                        'type' => 'string',
                        'enum' => array( 'asc', 'desc' ),
                    ),
                ),
                self::paging_properties()
            ),
        );
    }

    public function execute( array $arguments ) {
        $this->require_givewp();
        $paging = self::paging( $arguments );
        $status = self::STATUSES;
        if ( self::sent( $arguments, 'status' ) ) {
            $status = is_array( $arguments['status'] ) ? array_values( array_unique( $arguments['status'] ) ) : array( $arguments['status'] );
            foreach ( $status as $one ) {
                $this->refuse_unless_one_of( 'status', $one, self::STATUSES, $one, implode( ', ', self::STATUSES ) );
            }
            if ( array() === $status ) {
                $status = self::STATUSES;
            }
        }
        $params = array(
            'status'   => $status,
            'page'     => $paging['page'],
            'per_page' => $paging['per_page'],
        );
        if ( isset( $arguments['search'] ) && is_string( $arguments['search'] ) && '' !== trim( $arguments['search'] ) ) {
            $params['search'] = trim( $arguments['search'] );
        }
        if ( self::sent( $arguments, 'sort_by' ) ) {
            $this->refuse_unless_one_of( 'sort_by', $arguments['sort_by'], array( 'date', 'amount', 'donors', 'donations' ), $arguments['sort_by'], 'date, amount, donors or donations' );
            $params['sortBy'] = $arguments['sort_by'];
        }
        if ( self::sent( $arguments, 'order' ) ) {
            $this->refuse_unless_one_of( 'order', $arguments['order'], array( 'asc', 'desc' ), $arguments['order'], 'asc or desc' );
            $params['orderBy'] = $arguments['order'];
        }
        $list = $this->givewp_list( '/campaigns', $params );
        return array(
            'campaigns'   => $list['items'],
            'statuses'    => $status,
            'total'       => $list['total'],
            'total_pages' => $list['total_pages'],
            'page'        => $paging['page'],
            'per_page'    => $paging['per_page'],
        );
    }
}
