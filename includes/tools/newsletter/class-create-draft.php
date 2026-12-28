<?php

namespace Easy_MCP_AI\Tools\Newsletter;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Draft extends Base_Tool {

    use Newsletter_Tool;

    public function get_name() {
        return 'wp_newsletter_create_draft';
    }

    public function get_description() {
        return 'Creates a newsletter draft in The Newsletter Plugin from HTML. Required: `subject`, `html`. Optional: `text`, `lists`, `lists_match`, `exclude_lists`. Nothing is sent: a person opens `edit_url`, checks it and sends it.' . ( Post_Type_Tool_Hint::may_describe( 'wp_newsletter_send_test' ) ? ' Send a test with wp_newsletter_send_test.' : '' ) . ' Returns { created, id, subject, status, editor, version, edit_url, audience, warnings? }; without `lists` the audience is every confirmed subscriber. Requires manage_options.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => self::draft_properties(),
            'required'   => array( 'subject', 'html' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $email = Newsletter_Store::add( $this->plan( $arguments ) );
        return array( 'created' => true ) + self::summary( $email ) + array( 'audience' => self::audience( $email ) ) + self::warnings( (string) $email->message );
    }

    private function plan( array $arguments ): array {
        Newsletter_Store::require_access();
        $this->validate_required( $arguments, array( 'subject', 'html' ) );
        $html = Newsletter_Store::checked_body( $arguments['html'], 'html' );
        Newsletter_Store::refuse_empty_html( $html );
        return array(
            'subject'      => Newsletter_Store::checked_subject( $arguments['subject'] ),
            'message'      => $html,
            'message_text' => Newsletter_Store::checked_body( $arguments['text'] ?? '', 'text' ),
            'editor'       => (int) array_search( 'html', Newsletter_Store::EDITORS, true ),
            'track'        => (int) Newsletter_Store::plugin()->get_option( 'track' ),
            'options'      => self::audience_options( $arguments, array() ) ?? Newsletter_Audience::options( array(), array(), 'any', array() ),
        );
    }
}
