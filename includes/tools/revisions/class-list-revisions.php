<?php
namespace Easy_MCP_AI\Tools\Revisions;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Hidden_Post_Types;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Revisions extends Base_Tool {

    public function get_name() {
        return 'wp_list_revisions';
    }

    public function get_description() {
        return 'Lists all saved revisions of a WordPress post. Required: `post_id`. Optional: `per_page` (default 10, max 100), `page`. Returns { revisions: [{ id, author, date, title, excerpt, content_length }], post_id, total, total_pages, page, per_page } and, for a post WordPress keeps no revisions of, a `notice` saying so — `content_length` is the character count of the revision content (full content is omitted for performance; use `wp_get_revision` with both `post_id` + `revision_id` to read full content). To restore a revision, use `wp_restore_revision` (preferred) rather than manually copying its `title`, `content`, and `excerpt` into `wp_update_post`. This tool is listed as `read` regardless of the parent post\'s type, but WordPress requires edit-level access on that specific parent (edit_posts for posts, edit_pages for pages, or a CPT\'s own capability) — a low-privilege caller may still see a permission error depending on which post_id is targeted.';
    }

    public function get_category() {
        return 'revisions';
    }

    public function get_required_capability() {
        return 'read';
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
            'properties' => array(
                'post_id'  => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the post to retrieve revisions for.',
                ),
                'per_page' => array(
                    'type'        => 'integer',
                    'description' => 'Number of revisions to return (1-100).',
                    'default'     => 10,
                    'minimum'     => 1,
                    'maximum'     => 100,
                ),
                'page'     => array(
                    'type'        => 'integer',
                    'description' => 'Page number for pagination.',
                    'default'     => 1,
                ),
            ),
            'required'   => array( 'post_id' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'post_id' ) );

        $post_id = $this->parse_required_id( $arguments['post_id'], 'post_id' );
        return Hidden_Post_Types::run_for_post(
            $post_id,
            function () use ( $arguments, $post_id ): array {
                Hidden_Post_Types::refuse_unreadable_post( $post_id );
                return $this->list_revisions( $arguments, $post_id );
            }
        );
    }

    private function list_revisions( array $arguments, int $post_id ): array {
        $per_page = isset( $arguments['per_page'] ) ? min( 100, max( 1, absint( $arguments['per_page'] ) ) ) : 10;
        $page     = isset( $arguments['page'] ) ? absint( $arguments['page'] ) : 1;

        $route  = $this->post_rest_route( $post_id ) . '/revisions';
        $post   = get_post( $post_id );
        $notice = Unrevisioned_Post::notice( $post );
        $notice = null === $notice ? array() : array( 'notice' => $notice );
        if ( Unrevisioned_Post::has_no_route( $post ) ) {
            Unrevisioned_Post::require_edit( $post );
            return $notice + $this->no_revisions( $post_id, $page, $per_page );
        }

        $request = new \WP_REST_Request( 'GET', $route );
        $request->set_param( 'per_page', $per_page );
        $request->set_param( 'page', $page );
        $request->set_param( 'context', 'edit' );

        $response = rest_do_request( $request );

        if ( $response->is_error() ) {
            $error = $response->as_error();
            if ( $this->is_invalid_page_error( $error ) ) {
                return $notice + $this->no_revisions( $post_id, $page, $per_page );
            }
            throw new \RuntimeException( $error->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        $revisions = $response->get_data();

        $result = array();
        foreach ( $revisions as $rev ) {
            $result[] = array(
                'id'             => $rev['id'],
                'author'         => $rev['author'],
                'date'           => $rev['date'],
                'title'          => $rev['title']['raw'] ?? wp_strip_all_tags( $rev['title']['rendered'] ?? '' ),
                'excerpt'        => $rev['excerpt']['raw'] ?? wp_strip_all_tags( $rev['excerpt']['rendered'] ?? '' ),
                'content_length' => mb_strlen( $rev['content']['raw'] ?? wp_strip_all_tags( $rev['content']['rendered'] ?? '' ) ),
            );
        }

        return array_merge(
            $notice,
            array( 'revisions' => $result ),
            $this->pagination_meta( $response, $page, $per_page, count( $revisions ) ),
            array( 'post_id' => $post_id )
        );
    }

    private function no_revisions( int $post_id, int $page, int $per_page ): array {
        return array_merge(
            array( 'revisions' => array() ),
            $this->pagination_meta( null, $page, $per_page, 0 ),
            array( 'post_id' => $post_id )
        );
    }
}
