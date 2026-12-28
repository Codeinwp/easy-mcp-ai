<?php

namespace Easy_MCP_AI\Tools\Mailster;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Mailster_Campaigns;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Campaigns extends Base_Tool {

    use Mailster_Tool;

    const MAX_PER_PAGE = 100;

    public function get_name() {
        return 'wp_mailster_list_campaigns';
    }

    public function get_description() {
        return 'Lists the newsletter campaigns of Mailster, newest first. Optional: `status`, `search` (words in the title), `page`, `per_page`. Returns { campaigns: [{ id, title, subject, status, modified, send_on?, sent? }], total, page, per_page }: `send_on` is when a scheduled one is due, `sent` how many emails of one that is sending, paused or sent went out so far. Autoresponders and other automated emails are not listed. An account without edit_others_newsletters sees its own.' . ( Post_Type_Tool_Hint::may_describe( 'wp_mailster_get_campaign' ) ? ' Read one with wp_mailster_get_campaign.' : '' ) . ' Requires edit_newsletters.';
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
                    'enum'        => array( 'draft', 'pending', 'paused', 'scheduled', 'sending', 'sent' ),
                    'description' => 'Only campaigns in this status.',
                ),
                'search'   => array(
                    'type'        => 'string',
                    'description' => 'Words the title contains.',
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
                    'description' => 'Campaigns a page. Default 20.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        Mailster_Store::require_available();
        $page     = isset( $arguments['page'] ) ? $this->parse_required_id( $arguments['page'], 'page' ) : 1;
        $per_page = isset( $arguments['per_page'] ) ? min( self::MAX_PER_PAGE, $this->parse_required_id( $arguments['per_page'], 'per_page' ) ) : 20;
        $asked    = array(
            'post_type'              => Mailster_Campaigns::POST_TYPE,
            'post_status'            => self::stored_statuses( $arguments['status'] ?? null ),
            'posts_per_page'         => $per_page,
            'paged'                  => $page,
            'orderby'                => 'ID',
            'order'                  => 'DESC',
            'ignore_sticky_posts'    => true,
            'update_post_term_cache' => false,
            'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
                array(
                    'key'     => '_mailster_autoresponder',
                    'compare' => 'NOT EXISTS',
                ),
            ),
        );
        $search   = self::text_arg( $arguments, 'search' );
        if ( '' !== $search ) {
            $asked['s']              = $search;
            $asked['search_columns'] = array( 'post_title' );
        }
        if ( ! Mailster_Store::sees_others() ) {
            $asked['author'] = \get_current_user_id();
        }
        $found = new \WP_Query( $asked );
        $total = (int) $found->found_posts;
        if ( array() === $found->posts ) {
            $total = $page > 1 ? (int) ( new \WP_Query( array( 'paged' => 1, 'posts_per_page' => 1, 'fields' => 'ids' ) + $asked ) )->found_posts : 0;
        } else {
            \mailster( 'campaigns' )->meta( array_column( $found->posts, 'ID' ) );
        }
        return array(
            'campaigns' => array_map( array( __CLASS__, 'row' ), $found->posts ),
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $per_page,
        );
    }

    private static function stored_statuses( $sent ): array {
        if ( null === $sent ) {
            return array_keys( Mailster_Store::STATUSES );
        }
        $stored = array_search( $sent, Mailster_Store::STATUSES, true );
        if ( false === $stored ) {
            throw Mailster_Store::refusal( '`status` must be one of ' . implode( ', ', Mailster_Store::STATUSES ) . '.' );
        }
        return array( $stored );
    }

    private static function row( object $post ): array {
        $id    = (int) $post->ID;
        $shown = array(
            'id'       => $id,
            'title'    => (string) $post->post_title,
            'subject'  => (string) \mailster( 'campaigns' )->meta( $id, 'subject' ),
            'status'   => Mailster_Store::status( $post ),
            'modified' => (string) \mysql_to_rfc3339( $post->post_modified_gmt ),
        );
        $due   = (int) \mailster( 'campaigns' )->meta( $id, 'timestamp' );
        if ( 'queued' === $post->post_status && $due > 0 ) {
            $shown['send_on'] = gmdate( 'c', $due );
        }
        if ( in_array( $post->post_status, array( 'paused', 'active', 'finished' ), true ) ) {
            $shown['sent'] = (int) \mailster( 'campaigns' )->get_sent( $id );
        }
        return $shown;
    }
}
