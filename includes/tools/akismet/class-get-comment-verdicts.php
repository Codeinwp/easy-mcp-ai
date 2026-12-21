<?php

namespace Easy_MCP_AI\Tools\Akismet;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Comment_Verdicts extends Base_Tool {

    use Akismet_Tool;

    const MAX_IDS = 50;

    const RESULTS = array(
        'true'    => 'spam',
        'false'   => 'ham',
        'error'   => 'error',
        'skipped' => 'skipped',
    );

    public function get_name() {
        return 'wp_akismet_get_comment_verdicts';
    }

    public function get_description() {
        return 'Reads what Akismet decided about stored comments and why, as Akismet\'s own Comments screen shows it: use it to answer "why is this comment in spam?". Required: `comment_ids` (1-50 comment IDs' . ( Post_Type_Tool_Hint::may_describe( 'wp_list_comments' ) ? '; wp_list_comments finds them, status "spam" or "hold"' : '' ) . '). Returns { api_key (false: Akismet has no API key, so it checks no new comments), comments: [{ comment_id, status (WordPress\'s), akismet_result ("spam", "ham", "error", "skipped" when something else caught it first, or null: no verdict stored, because Akismet never checked it or got no usable answer when it did, see awaiting_recheck and history), summary (Akismet\'s line on the Comments screen, e.g. "Flagged as spam by Akismet", or null), user_result ("spam" or "ham": a person marked it and Akismet tried to send that report, which it does only with an API key; whether the report arrived is not recorded), user (who), pro_tip ("discard" for blatant spam), awaiting_recheck (Akismet got no usable answer from its servers when checking it; its scheduled retry checks a comment still Pending and under 15 days old), approved_count (the author\'s approved comments), history: [{ time, event, user, response, message }] newest first }], not_found, not_allowed (comments you may not edit, e.g. a product review: nothing of theirs is returned) }. History events are Akismet\'s codes: check-spam / check-ham (checked on arrival), recheck-spam / recheck-ham (Check for Spam), report-spam / report-ham (a person marked it; Akismet records this even without an API key, when nothing is sent), status-<status> (a person changed the status), check-error / recheck-error (Akismet could not answer). Reads what is stored: nothing is sent to Akismet. The commenter\'s IP address, browser and referrer that Akismet stores are never returned.' . ( Post_Type_Tool_Hint::may_describe( 'wp_ability_akismet_comment_check' ) ? ' To check text that is not a stored comment, use Akismet\'s akismet/comment-check ability.' : '' ) . ( Post_Type_Tool_Hint::may_describe( 'wp_akismet_check_pending_comments' ) ? ' To re-check the Pending queue, use wp_akismet_check_pending_comments.' : '' ) . ' Requires Akismet active and moderate_comments.';
    }

    public function get_covers(): string {
        return 'Akismet spam verdict, why a comment is spam, Akismet comment history';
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
                'comment_ids' => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'integer' ),
                    'minItems'    => 1,
                    'maxItems'    => self::MAX_IDS,
                    'description' => 'IDs of the comments to read (1-50). Duplicates are ignored.',
                ),
            ),
            'required'   => array( 'comment_ids' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'comment_ids' ) );
        $ids = $this->parse_comment_ids( $arguments['comment_ids'] );

        self::require_akismet(
            array(
                'Akismet'       => array( 'get_api_key', 'get_comment_history', 'get_user_comments_approved' ),
                'Akismet_Admin' => array( 'comment_row_action' ),
            )
        );

        $comments    = array();
        $not_found   = array();
        $not_allowed = array();
        foreach ( $ids as $id ) {
            $comment = get_comment( $id );
            if ( ! $comment instanceof \WP_Comment ) {
                $not_found[] = $id;
                continue;
            }
            if ( ! current_user_can( 'edit_comment', $id ) ) {
                $not_allowed[] = $id;
                continue;
            }
            $comments[] = self::verdict( $comment );
        }

        return array(
            'api_key'     => (bool) \Akismet::get_api_key(),
            'comments'    => $comments,
            'not_found'   => $not_found,
            'not_allowed' => $not_allowed,
        );
    }

    private function parse_comment_ids( $value ): array {
        $raw = $this->parse_json_param( $value, 'comment_ids' );
        if ( empty( $raw ) ) {
            throw new \InvalidArgumentException( 'comment_ids must contain at least one comment ID.' );
        }
        if ( count( $raw ) > self::MAX_IDS ) {
            throw new \InvalidArgumentException( sprintf( 'comment_ids carries %d IDs; at most %d are read per call. Split the list and call again.', count( $raw ), self::MAX_IDS ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $ids = array();
        foreach ( array_values( $raw ) as $i => $item ) {
            $ids[] = $this->parse_required_id( $item, 'comment_ids[' . $i . ']' );
        }
        return array_values( array_unique( $ids ) );
    }

    private static function verdict( \WP_Comment $comment ): array {
        $id     = (int) $comment->comment_ID;
        $status = wp_get_comment_status( $id );

        return array(
            'comment_id'       => $id,
            'status'           => is_string( $status ) ? $status : null,
            'akismet_result'   => self::result_name( get_comment_meta( $id, 'akismet_result', true ) ),
            'summary'          => self::summary( $comment ),
            'user_result'      => self::result_name( get_comment_meta( $id, 'akismet_user_result', true ) ),
            'user'             => self::text_or_null( get_comment_meta( $id, 'akismet_user', true ) ),
            'pro_tip'          => self::text_or_null( get_comment_meta( $id, 'akismet_pro_tip', true ) ),
            'awaiting_recheck' => '' !== (string) get_comment_meta( $id, 'akismet_error', true ),
            'approved_count'   => (int) \Akismet::get_user_comments_approved( $comment->user_id, $comment->comment_author_email, $comment->comment_author, $comment->comment_author_url ),
            'history'          => self::history( $id ),
        );
    }

    private static function result_name( $stored ): ?string {
        if ( ! is_string( $stored ) || '' === $stored ) {
            return null;
        }
        return self::RESULTS[ $stored ] ?? $stored;
    }

    private static function summary( \WP_Comment $comment ): ?string {
        ob_start();
        try {
            \Akismet_Admin::comment_row_action( array(), $comment );
        } finally {
            $html = (string) ob_get_clean();
        }
        if ( 1 !== preg_match( '#<span class="akismet-status"[^>]*>(.*?)</span>#s', $html, $match ) ) {
            return null;
        }
        $text = trim( html_entity_decode( wp_strip_all_tags( $match[1] ), ENT_QUOTES, 'UTF-8' ) );
        return '' === $text ? null : $text;
    }

    private static function history( int $id ): array {
        $rows = \Akismet::get_comment_history( $id );
        if ( ! is_array( $rows ) ) {
            return array();
        }
        $history = array();
        foreach ( $rows as $row ) {
            $time      = isset( $row['time'] ) && is_numeric( $row['time'] ) ? (int) $row['time'] : 0;
            $history[] = array(
                'time'     => $time > 0 ? gmdate( 'Y-m-d\TH:i:s\Z', $time ) : null,
                'event'    => self::text_or_null( $row['event'] ?? null ),
                'user'     => self::text_or_null( $row['user'] ?? null ),
                'response' => self::text_or_null( $row['meta']['response'] ?? null ),
                'message'  => self::text_or_null( $row['message'] ?? null ),
            );
        }
        return $history;
    }

    private static function text_or_null( $value ): ?string {
        return is_scalar( $value ) && '' !== (string) $value ? (string) $value : null;
    }
}
