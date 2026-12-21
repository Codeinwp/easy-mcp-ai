<?php

namespace Easy_MCP_AI\Tools\Avada_Forms;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\CPT\Id_Tiebreak;
use Easy_MCP_AI\Tools\CPT\Readable_Rows;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Forms extends Base_Tool {

    use Avada_Forms_Tool;

    const MAX_PER_PAGE = 100;

    public function get_name() {
        return 'wp_avada_list_forms';
    }

    public function get_description() {
        return 'Lists the forms of Avada Forms (Avada › Forms) this account may edit, newest first. Optional: `page` (from 1) and `per_page` (1 to 100, default 20). Returns { forms, total, page, pages }, each form { id, title, status, fields, shortcode }: fields is the number of fields with a name, and the shortcode is the Avada Form element a page embeds it with. Requires Avada\'s permission to edit forms.';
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
        Avada_Forms_Store::require_allowed();
        $page     = isset( $arguments['page'] ) ? max( 1, (int) $arguments['page'] ) : 1;
        $per_page = isset( $arguments['per_page'] ) ? min( self::MAX_PER_PAGE, max( 1, (int) $arguments['per_page'] ) ) : 20;
        $query    = self::query( $page, $per_page );
        $total    = array() === $query->posts && $page > 1 ? (int) self::query( 1, 1 )->found_posts : (int) $query->found_posts;
        $elements = Avada_Forms_Store::elements();
        $forms    = array();
        foreach ( $query->posts as $post ) {
            if ( ! is_object( $post ) || ! current_user_can( 'edit_post', $post->ID ) ) {
                continue;
            }
            $named   = array_filter(
                Avada_Forms_Store::entries( (string) $post->post_content, $elements ),
                static function ( array $entry ): bool {
                    return '' !== $entry['name'];
                }
            );
            $forms[] = array(
                'id'        => (int) $post->ID,
                'title'     => (string) $post->post_title,
                'status'    => (string) $post->post_status,
                'fields'    => count( $named ),
                'shortcode' => sprintf( '[fusion_form form_post_id="%d" /]', $post->ID ),
            );
        }
        return array(
            'forms' => $forms,
            'total' => $total,
            'page'  => $page,
            'pages' => (int) ceil( $total / $per_page ),
        );
    }

    private static function query( int $page, int $per_page ): \WP_Query {
        $editable = Readable_Rows::filter( 'edit' );
        add_filter( 'posts_clauses_request', array( Id_Tiebreak::class, 'clauses' ), PHP_INT_MAX, 2 );
        add_filter( 'posts_clauses_request', $editable, PHP_INT_MAX, 2 );
        try {
            return new \WP_Query(
                Id_Tiebreak::mark(
                    array(
                        'post_type'      => Avada_Forms_Store::POST_TYPE,
                        'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
                        'orderby'        => 'date',
                        'order'          => 'DESC',
                        'posts_per_page' => $per_page,
                        'paged'          => $page,
                    )
                )
            );
        } finally {
            remove_filter( 'posts_clauses_request', $editable, PHP_INT_MAX );
            remove_filter( 'posts_clauses_request', array( Id_Tiebreak::class, 'clauses' ), PHP_INT_MAX );
        }
    }
}
