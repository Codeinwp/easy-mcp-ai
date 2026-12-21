<?php

namespace Easy_MCP_AI\Tools\Link_Whisper;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Autolink_Rules extends Base_Tool {

    use Link_Whisper_Tool;

    const PER_PAGE = 20;

    public function get_name() {
        return 'wp_linkwhisper_list_autolink_rules';
    }

    public function get_description() {
        return 'Lists Link Whisper Premium\'s auto-linking rules (a keyword and the URL Link Whisper links it to in every post), as its Autolinking screen does: newest first, 20 a page. Optional: `search` (text in the keyword or URL), `orderby` (id, keyword, link, links, select_links) with `order` (asc, desc), `page` (from 1), `per_page` (1 to 50). Returns { rules: [ { id, keyword, url, target: { url, internal, found, kind, id, type, title, status }, settings, links_inserted, links_waiting, disabled, keyword_state, auto_imported } ], total, page, per_page, pages }. `target` is the post or term the URL leads to, as Link Whisper finds it; `links_waiting` counts links held for a person to pick; `disabled` and `keyword_state` are Link Whisper\'s own notices.' . ( Post_Type_Tool_Hint::may_describe( 'wp_linkwhisper_get_autolink_rule' ) ? ' Use an id with wp_linkwhisper_get_autolink_rule for the posts a rule linked.' : '' ) . ' Requires the capability Link Whisper requires to open its Autolinking screen (manage_categories by default).';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'search'   => array(
                    'type'        => 'string',
                    'maxLength'   => Link_Whisper_Store::URL_MAX,
                    'description' => 'Only rules whose keyword or URL contains this text.',
                ),
                'orderby'  => array(
                    'type'        => 'string',
                    'enum'        => Link_Whisper_Store::ORDERS,
                    'description' => 'Order by the rule ID, keyword, URL, links inserted, or links waiting to be picked. Default: id. Link Whisper puts rules with the same value in no set order, so to read every rule page by page keep the order by id.',
                ),
                'order'    => array(
                    'type'        => 'string',
                    'enum'        => array( 'asc', 'desc' ),
                    'description' => 'Default: desc.',
                ),
                'page'     => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'description' => 'The page, from 1. Default: 1.',
                ),
                'per_page' => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'maximum'     => Link_Whisper_Store::MAX_PER_PAGE,
                    'description' => 'Rules a page, 1 to 50. Default: 20.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        Link_Whisper_Store::require_access();
        $page     = isset( $arguments['page'] ) ? $this->parse_required_id( $arguments['page'], 'page' ) : 1;
        $per_page = isset( $arguments['per_page'] ) ? $this->parse_required_id( $arguments['per_page'], 'per_page' ) : self::PER_PAGE;
        if ( $per_page > Link_Whisper_Store::MAX_PER_PAGE ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'per_page must be 1 to %d.', Link_Whisper_Store::MAX_PER_PAGE ) );
        }
        $search = $arguments['search'] ?? '';
        if ( ! is_string( $search ) ) {
            throw Detailed_Runtime_Error::for_validation( 'search must be text.' );
        }
        $orderby = $arguments['orderby'] ?? 'id';
        if ( ! in_array( $orderby, Link_Whisper_Store::ORDERS, true ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'orderby must be one of %s.', implode( ', ', Link_Whisper_Store::ORDERS ) ) );
        }
        $order = $arguments['order'] ?? 'desc';
        if ( ! in_array( $order, array( 'asc', 'desc' ), true ) ) {
            throw Detailed_Runtime_Error::for_validation( 'order must be asc or desc.' );
        }
        $data  = Link_Whisper_Store::rules_page( $page, $per_page, trim( $search ), $orderby, $order );
        $rules = array();
        foreach ( $data['rules'] as $rule ) {
            $rules[] = Link_Whisper_Store::view( $rule, (int) ( $rule->link_count ?? 0 ), (int) ( $rule->select_link_count ?? 0 ) );
        }
        return array(
            'rules'    => $rules,
            'total'    => $data['total'],
            'page'     => $page,
            'per_page' => $per_page,
            'pages'    => (int) ceil( $data['total'] / $per_page ),
        );
    }
}
