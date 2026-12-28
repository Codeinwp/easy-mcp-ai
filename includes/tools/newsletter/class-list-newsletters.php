<?php

namespace Easy_MCP_AI\Tools\Newsletter;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Newsletters extends Base_Tool {

    use Newsletter_Tool;

    const MAX_PER_PAGE = 100;

    const STATUSES = array(
        'draft'     => "status = 'new'",
        'scheduled' => "status = 'sending' AND send_on > %d",
        'sending'   => "status = 'sending' AND send_on <= %d",
        'sent'      => "status = 'sent'",
        'paused'    => "status = 'paused'",
        'error'     => "status = 'error'",
    );

    public function get_name() {
        return 'wp_newsletter_list_newsletters';
    }

    public function get_description() {
        return 'Lists the newsletters of The Newsletter Plugin, newest first. Optional: `status`, `search` (text in the subject), `page`, `per_page`. Returns { newsletters: [{ id, subject, status, created, send_on?, recipients?, sent? }], total, page, per_page }: `send_on` is when it is or was due, `sent` how many emails went out so far. Its automated emails are not listed.' . ( Post_Type_Tool_Hint::may_describe( 'wp_newsletter_get_newsletter' ) ? ' Read one with wp_newsletter_get_newsletter.' : '' ) . ' Requires manage_options.';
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
                'status'   => array(
                    'type'        => 'string',
                    'enum'        => array_keys( self::STATUSES ),
                    'description' => 'Only newsletters in this status.',
                ),
                'search'   => array(
                    'type'        => 'string',
                    'description' => 'Text the subject contains.',
                ),
                'page'     => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'description' => 'Page of results, from 1.',
                ),
                'per_page' => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'maximum'     => self::MAX_PER_PAGE,
                    'description' => 'Newsletters a page. Default 20.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        Newsletter_Store::require_access();
        $page     = isset( $arguments['page'] ) ? $this->parse_required_id( $arguments['page'], 'page' ) : 1;
        $per_page = isset( $arguments['per_page'] ) ? min( self::MAX_PER_PAGE, $this->parse_required_id( $arguments['per_page'], 'per_page' ) ) : 20;
        $where    = 'type = %s';
        $values   = array( Newsletter_Store::TYPE );
        if ( isset( $arguments['status'] ) ) {
            if ( ! is_string( $arguments['status'] ) || ! isset( self::STATUSES[ $arguments['status'] ] ) ) {
                throw Newsletter_Store::refusal( '`status` must be one of ' . implode( ', ', array_keys( self::STATUSES ) ) . '.' );
            }
            $where .= ' AND ' . self::STATUSES[ $arguments['status'] ];
            if ( false !== strpos( self::STATUSES[ $arguments['status'] ], '%d' ) ) {
                $values[] = time();
            }
        }
        $search = self::text_arg( $arguments, 'search' );
        if ( '' !== $search ) {
            global $wpdb;
            $where   .= ' AND subject LIKE %s';
            $values[] = '%' . $wpdb->esc_like( $search ) . '%';
        }
        $total = (int) ( Newsletter_Store::read( 'SELECT COUNT(*) AS newsletters FROM ' . NEWSLETTER_EMAILS_TABLE . ' WHERE ' . $where, $values )[0]->newsletters ?? 0 );
        $rows  = Newsletter_Store::read( 'SELECT id, subject, status, send_on, total, sent, UNIX_TIMESTAMP(created) AS created_at FROM ' . NEWSLETTER_EMAILS_TABLE . ' WHERE ' . $where . ' ORDER BY id DESC LIMIT %d OFFSET %d', array_merge( $values, array( $per_page, ( $page - 1 ) * $per_page ) ) );
        return array(
            'newsletters' => array_map( array( __CLASS__, 'row' ), $rows ),
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $per_page,
        );
    }

    private static function row( \stdClass $row ): array {
        $status = Newsletter_Store::status( $row );
        $shown  = array(
            'id'      => (int) $row->id,
            'subject' => (string) $row->subject,
            'status'  => $status,
            'created' => gmdate( 'c', (int) $row->created_at ),
        );
        return 'draft' === $status ? $shown : $shown + array(
            'send_on'    => gmdate( 'c', (int) $row->send_on ),
            'recipients' => (int) $row->total,
            'sent'       => (int) $row->sent,
        );
    }
}
