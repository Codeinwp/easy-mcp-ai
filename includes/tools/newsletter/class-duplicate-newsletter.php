<?php

namespace Easy_MCP_AI\Tools\Newsletter;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Duplicate_Newsletter extends Base_Tool {

    use Newsletter_Tool;

    public function get_name() {
        return 'wp_newsletter_duplicate_newsletter';
    }

    public function get_description() {
        return 'Copies a newsletter of The Newsletter Plugin, sent or not, to a new draft with its HTML, editor, audience and settings. Required: `id`. Optional: `subject` for the copy. A newsletter made in the plugin\'s drag-and-drop composer stays editable there. Nothing is sent. Returns { created, copied_from, id, subject, status, editor, version, edit_url, audience, warnings? }. Requires manage_options.';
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
            'properties' => array(
                'id'      => self::id_property(),
                'subject' => array(
                    'type'        => 'string',
                    'description' => 'The copy\'s subject, plain text. Default: the same.',
                ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $email = Newsletter_Store::add( $this->plan( $arguments ) );
        return array(
            'created'     => true,
            'copied_from' => (int) $arguments['id'],
        ) + self::summary( $email ) + array( 'audience' => self::audience( $email ) ) + self::warnings( (string) $email->message );
    }

    private function plan( array $arguments ): array {
        $this->validate_required( $arguments, array( 'id' ) );
        Newsletter_Store::require_access();
        $original = Newsletter_Store::require_newsletter( $this->parse_required_id( $arguments['id'], 'id' ) );
        return array(
            'subject'      => isset( $arguments['subject'] ) ? Newsletter_Store::checked_subject( $arguments['subject'] ) : (string) $original->subject,
            'message'      => (string) $original->message,
            'message_text' => (string) $original->message_text,
            'editor'       => (int) $original->editor,
            'track'        => (int) $original->track,
            'private'      => (int) $original->private,
            'options'      => $original->options,
            'query'        => (string) $original->query,
            'preferences'  => (string) $original->preferences,
        );
    }
}
