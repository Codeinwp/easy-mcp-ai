<?php

namespace Easy_MCP_AI\Tools\Newsletter;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Newsletter extends Base_Tool {

    use Newsletter_Tool;

    public function get_name() {
        return 'wp_newsletter_get_newsletter';
    }

    public function get_description() {
        return 'Reads one newsletter of The Newsletter Plugin. Required: `id`. Returns { id, subject, status, editor, version, edit_url, audience: { lists, lists_match, exclude_lists, subscribers_now, other_conditions? }, results?, text, html }. `editor` is html, visual or composer (the plugin\'s drag-and-drop editor; its HTML is shown without the editor\'s own data). An empty `lists` means every confirmed subscriber; `other_conditions` names what else narrows the audience, set in the plugin\'s own screen (`preferences`: lists an older version of it stored, which that screen does not show and drops when saved, so they must be picked there again before sending). `results` (sent, failed, opened, clicked) is there for every newsletter that is not a draft. Requires manage_options.';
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
            'properties' => array( 'id' => self::id_property() ),
            'required'   => array( 'id' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'id' ) );
        Newsletter_Store::require_access();
        $email = Newsletter_Store::require_newsletter( $this->parse_required_id( $arguments['id'], 'id' ) );
        $reply = self::summary( $email ) + array( 'audience' => self::audience( $email ) );
        if ( Newsletter_Store::DRAFT !== $email->status ) {
            $reply['results'] = self::results( (int) $email->id );
        }
        $html = (string) $email->message;
        if ( 'composer' === $reply['editor'] ) {
            $html = (string) preg_replace( '/data-json=".*?"/is', '', $html );
        }
        return $reply + array(
            'text' => (string) $email->message_text,
            'html' => $html,
        );
    }

    private static function results( int $id ): array {
        $sent      = Newsletter_Store::read( 'SELECT COUNT(*) AS sent, COUNT(CASE WHEN status > 0 THEN 1 END) AS failed, COUNT(CASE WHEN open > 0 THEN 1 END) AS opened, COUNT(CASE WHEN open > 1 THEN 1 END) AS clicked FROM ' . NEWSLETTER_SENT_TABLE . ' WHERE email_id = %d', array( $id ) )[0];
        $anonymous = Newsletter_Store::read( "SELECT COUNT(DISTINCT CASE WHEN url = '' THEN message_id END) AS opened, COUNT(DISTINCT CASE WHEN url <> '' THEN message_id END) AS clicked FROM " . NEWSLETTER_STATS_TABLE . ' WHERE message_id > 0 AND email_id = %d', array( $id ) )[0];
        return array(
            'sent'    => (int) $sent->sent,
            'failed'  => (int) $sent->failed,
            'opened'  => (int) $sent->opened + (int) $anonymous->opened,
            'clicked' => (int) $sent->clicked + (int) $anonymous->clicked,
        );
    }
}
