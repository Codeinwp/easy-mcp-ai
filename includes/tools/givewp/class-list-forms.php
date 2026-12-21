<?php
namespace Easy_MCP_AI\Tools\Givewp;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Forms extends Base_Tool {

    use Givewp_Rest;

    const STATUSES = array( 'publish', 'future', 'draft', 'pending', 'private', 'trash', 'upgraded', 'orphaned' );

    const DEFAULT_STATUSES = array( 'publish', 'future', 'draft', 'pending', 'private' );

    public function get_name() {
        return 'wp_givewp_list_forms';
    }

    public function get_description() {
        return 'Lists GiveWP donation forms with the campaign each belongs to. Optional: `status` (list; default every status but trash and upgraded; "orphaned" alone lists the forms no campaign holds), `page` (1-based), `per_page` (1-100, default 30). Returns { forms: [{ id, title, status, campaign_id, createdAt, updatedAt, settings }], statuses, total, total_pages, page, per_page }. A form\'s layout (`blocks`) is left out. Requires GiveWP active.';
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
                    'status' => array(
                        'type'        => 'array',
                        'items'       => array(
                            'type' => 'string',
                            'enum' => self::STATUSES,
                        ),
                        'description' => 'Form statuses to list. Default: publish, future, draft, pending and private. "orphaned" lists the forms no campaign holds and cannot be combined with another status.',
                    ),
                ),
                self::paging_properties()
            ),
        );
    }

    public function execute( array $arguments ) {
        $this->require_givewp();
        $statuses = self::DEFAULT_STATUSES;
        if ( self::sent( $arguments, 'status' ) && is_array( $arguments['status'] ) && array() !== $arguments['status'] ) {
            foreach ( $arguments['status'] as $status ) {
                $this->refuse_unless_one_of( 'status', $status, self::STATUSES, $status, implode( ', ', self::STATUSES ) );
            }
            $statuses = array_values( array_unique( $arguments['status'] ) );
            if ( in_array( 'orphaned', $statuses, true ) && count( $statuses ) > 1 ) {
                throw new \InvalidArgumentException( 'status "orphaned" lists only the forms no campaign holds and cannot be combined with another status. Nothing was read.' );
            }
        }
        $paging = self::paging( $arguments );
        $list   = $this->givewp_list(
            '/forms',
            array(
                'status'   => $statuses,
                'page'     => $paging['page'],
                'per_page' => $paging['per_page'],
            )
        );
        $forms = array();
        foreach ( $list['items'] as $form ) {
            $id      = (int) ( $form['id'] ?? 0 );
            $forms[] = array(
                'id'          => $id,
                'title'       => $form['title'] ?? '',
                'status'      => $form['status'] ?? '',
                'campaign_id' => $id > 0 ? Givewp_Campaign_Forms::campaign_of( $id ) : null,
                'createdAt'   => $form['createdAt'] ?? null,
                'updatedAt'   => $form['updatedAt'] ?? null,
                'settings'    => $form['settings'] ?? null,
            );
        }
        return array(
            'forms'       => $forms,
            'statuses'    => $statuses,
            'total'       => $list['total'],
            'total_pages' => $list['total_pages'],
            'page'        => $paging['page'],
            'per_page'    => $paging['per_page'],
        );
    }
}
