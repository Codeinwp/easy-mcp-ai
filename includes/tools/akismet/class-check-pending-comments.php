<?php

namespace Easy_MCP_AI\Tools\Akismet;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Check_Pending_Comments extends Base_Tool {

    use Akismet_Tool;

    const MAX_LIMIT = 100;

    public function get_name() {
        return 'wp_akismet_check_pending_comments';
    }

    public function get_description() {
        return 'Re-checks the Pending comments (awaiting moderation) with Akismet, as the Check for Spam button on the Comments screen does: each comment is sent to Akismet\'s servers, and the ones Akismet calls spam are moved to Spam (one whose move fails stays Pending, counted in spam but not in moved_to_spam). Optional: `limit` (1-100, default 100, Akismet\'s own batch), `offset` (default 0). Returns { processed, spam, ham, error (Akismet could not answer), moved_to_spam (IDs moved to Spam by this call), changed (false when no comment moved), next_offset (send it as `offset` to check the next batch; null when the queue is done) }. Paging is Akismet\'s own, by position: a Pending comment someone else approves, trashes or spams in another request (during or between calls) shifts the queue, so the next batch may skip one comment. Comments Akismet calls ham stay Pending for a person to approve.' . ( Post_Type_Tool_Hint::may_describe( 'wp_unspam_comment' ) ? ' A moved comment is restored with wp_unspam_comment.' : '' ) . ( Post_Type_Tool_Hint::may_describe( 'wp_akismet_get_comment_verdicts' ) ? ' wp_akismet_get_comment_verdicts shows why each was moved.' : '' ) . ' Refused when Akismet has no API key. Requires Akismet active and moderate_comments.';
    }

    public function get_covers(): string {
        return 'Akismet Check for Spam, recheck pending comments for spam';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => false,
            'openWorldHint'   => true,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'limit'  => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'maximum'     => self::MAX_LIMIT,
                    'default'     => self::MAX_LIMIT,
                    'description' => 'Pending comments to check, 1-100.',
                ),
                'offset' => array(
                    'type'        => 'integer',
                    'minimum'     => 0,
                    'default'     => 0,
                    'description' => 'Pending comments to skip: send the previous reply\'s next_offset.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        $limit  = self::limit_arg( $arguments['limit'] ?? null );
        $offset = self::optional_id_arg( $arguments['offset'] ?? null, 'offset', 'a whole number of 0 or more' );

        self::require_akismet(
            array(
                'Akismet'       => array( 'get_api_key' ),
                'Akismet_Admin' => array( 'recheck_queue_portion' ),
            )
        );
        if ( ! \Akismet::get_api_key() ) {
            throw new \RuntimeException( sprintf( 'Akismet has no API key, so it cannot check comments. An administrator adds one under %s. Nothing was changed.', function_exists( 'wp_get_connectors' ) ? 'Settings › Connectors (or Settings › Akismet Anti-spam)' : 'Settings › Akismet Anti-spam' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        $moved   = array();
        $left    = 0;
        $observe = static function ( $new_status, $old_status, $comment ) use ( &$moved, &$left ) {
            if ( 'unapproved' !== $old_status || 'unapproved' === $new_status || ! $comment instanceof \WP_Comment ) {
                return;
            }
            ++$left;
            if ( 'spam' === $new_status && get_comment_meta( (int) $comment->comment_ID, 'akismet_rechecking', true ) ) {
                $moved[] = (int) $comment->comment_ID;
            }
        };
        add_action( 'transition_comment_status', $observe, 10, 3 );
        try {
            $counts = (array) \Akismet_Admin::recheck_queue_portion( $offset, $limit );
        } finally {
            remove_action( 'transition_comment_status', $observe, 10 );
        }

        $processed = (int) ( $counts['processed'] ?? 0 );
        return array(
            'processed'     => $processed,
            'spam'          => (int) ( $counts['spam'] ?? 0 ),
            'ham'           => (int) ( $counts['ham'] ?? 0 ),
            'error'         => (int) ( $counts['error'] ?? 0 ),
            'moved_to_spam' => $moved,
            'changed'       => array() !== $moved,
            'next_offset'   => $processed < $limit ? null : max( 0, $offset + $limit - $left ),
        );
    }

    private static function limit_arg( $value ): int {
        if ( self::is_empty_arg( $value ) ) {
            return self::MAX_LIMIT;
        }
        $limit = self::whole_number_arg( $value, 'limit', 'a whole number from 1 to 100', 1 );
        if ( $limit > self::MAX_LIMIT ) {
            throw new \InvalidArgumentException( 'limit must be a whole number from 1 to 100; Akismet checks at most 100 comments in one batch. Nothing was changed.' );
        }
        return $limit;
    }
}
