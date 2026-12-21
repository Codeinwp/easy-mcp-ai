<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Notes extends Base_Tool {

    use Givewp_Rest;
    use Givewp_Notes;

    public function get_name() {
        return 'wp_givewp_list_notes';
    }

    public function get_description() {
        return 'Lists the notes of one GiveWP donation, donor or subscription, newest first. Required: `of` ("donation", "donor" or "subscription") and `id`. Optional: `page` (1-based), `per_page` (1-100, default 30). Returns { notes: [{ id, content, type, createdAt }], total, total_pages, page, per_page }. `type` is "admin" (private) or "donor" (shown to the donor). Requires GiveWP active.';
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
            'properties' => array_merge( self::note_parent_properties(), self::paging_properties() ),
            'required'   => array( 'of', 'id' ),
        );
    }

    public function execute( array $arguments ) {
        $this->require_givewp();
        $this->validate_required( $arguments, array( 'of', 'id' ) );
        $of        = $this->note_of( $arguments );
        $parent_id = self::parse_givewp_id( $arguments['id'], 'id' );
        if ( 'donation' === $of ) {
            $record = '/donations/' . $parent_id;
        } elseif ( 'donor' === $of ) {
            $record = '/donors/' . $parent_id;
        } else {
            $record = '/subscriptions/' . $parent_id;
        }
        if ( null === $this->givewp_find( $record, self::read_params( false, self::note_parents()[ $of ]['kind'] ) ) ) {
            throw self::missing_record( $of, $parent_id, 'Nothing was read.' );
        }
        $paging = self::paging( $arguments );
        $list   = $this->givewp_list(
            $record . '/notes',
            array(
                'page'     => $paging['page'],
                'per_page' => $paging['per_page'],
            )
        );
        return array(
            'of'          => $of,
            'id'          => $parent_id,
            'notes'       => $list['items'],
            'total'       => $list['total'],
            'total_pages' => $list['total_pages'],
            'page'        => $paging['page'],
            'per_page'    => $paging['per_page'],
        );
    }
}
