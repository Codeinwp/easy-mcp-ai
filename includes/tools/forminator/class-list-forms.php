<?php

namespace Easy_MCP_AI\Tools\Forminator;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Forms extends Base_Tool {

    use Forminator_Tool;

    const MAX_PER_PAGE = 100;

    public function get_name() {
        return 'wp_forminator_list_forms';
    }

    public function get_description() {
        return 'Lists Forminator forms (not polls or quizzes), newest first, as Forminator › Forms lists them. Optional: `status` (publish or draft; default both), `page` (from 1) and `per_page` (1 to 100, default 20). Returns { forms, total, page, pages }, each form { id, title, status, fields, shortcode }: fields is the number of fields, and the shortcode is what a page embeds. Requires Forminator\'s permission to edit forms.';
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
                    'enum'        => array( 'publish', 'draft' ),
                    'description' => 'Only forms with this status. Default: both.',
                ),
                'page'     => array(
                    'type'        => 'integer',
                    'description' => 'The page, from 1. Default 1.',
                ),
                'per_page' => array(
                    'type'        => 'integer',
                    'description' => 'Forms per page, 1 to 100. Default 20.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        Forminator_Store::require_allowed();
        $status   = isset( $arguments['status'] ) && in_array( $arguments['status'], array( 'publish', 'draft' ), true ) ? $arguments['status'] : '';
        $page     = isset( $arguments['page'] ) ? max( 1, (int) $arguments['page'] ) : 1;
        $per_page = isset( $arguments['per_page'] ) ? min( self::MAX_PER_PAGE, max( 1, (int) $arguments['per_page'] ) ) : 20;
        try {
            $listed = call_user_func( array( Forminator_Store::FORM_MODEL, 'model' ) )->get_all_paged( $page, $per_page, '' === $status ? array( 'publish', 'draft' ) : $status );
        } catch ( \Throwable $e ) {
            throw Forminator_Store::refusal( 'Forminator could not load the forms of page ' . $page . ': %s', array( rtrim( wp_strip_all_tags( $e->getMessage() ), '.' ) . '.' ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $forms = array();
        foreach ( isset( $listed['models'] ) && is_array( $listed['models'] ) ? $listed['models'] : array() as $model ) {
            if ( ! is_object( $model ) ) {
                continue;
            }
            $id      = (int) $model->id;
            $meta    = get_post_meta( $id, Forminator_Store::META_KEY, true );
            $forms[] = array(
                'id'        => $id,
                'title'     => Forminator_Store::title_of( is_array( $model->settings ) ? $model->settings : array(), (string) $model->name ),
                'status'    => (string) $model->status,
                'fields'    => isset( $meta['fields'] ) && is_array( $meta['fields'] ) ? count( $meta['fields'] ) : 0,
                'shortcode' => sprintf( '[forminator_form id="%d"]', $id ),
            );
        }
        return array(
            'forms' => $forms,
            'total' => (int) ( $listed['foundPosts'] ?? count( $forms ) ),
            'page'  => $page,
            'pages' => (int) ( $listed['totalPages'] ?? 1 ),
        );
    }
}
