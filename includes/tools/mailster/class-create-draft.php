<?php

namespace Easy_MCP_AI\Tools\Mailster;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Draft extends Base_Tool {

    use Mailster_Tool;

    public function get_name() {
        return 'wp_mailster_create_draft';
    }

    public function get_description() {
        return 'Creates a newsletter campaign draft in Mailster. Required: `subject`, and either `html` or `template`. Optional: `template_file`, `preheader`, `from_name`, `from_email`, `reply_to`, `lists`, `title` (default: the subject). What is not sent has Mailster\'s own defaults. Nothing is sent or scheduled: a person opens `edit_url`, checks it and sends it.' . ( Post_Type_Tool_Hint::may_describe( 'wp_mailster_send_test' ) ? ' Send a test with wp_mailster_send_test.' : '' ) . ' Returns { created, id, title, subject, preheader, status, version, edit_url, from_name, from_email, reply_to, audience, warnings? }. Requires edit_newsletters, and mailster_see_codeview for `html`.';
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
            'properties' => self::draft_properties() + array(
                'template'      => array(
                    'type'        => 'string',
                    'description' => 'The template to start from instead of `html`' . ( Post_Type_Tool_Hint::may_describe( 'wp_mailster_list_templates' ) ? ': a `slug` from wp_mailster_list_templates' : ', by its slug' ) . '.',
                ),
                'template_file' => array(
                    'type'        => 'string',
                    'description' => 'The layout of `template`, by its file name. Default index.html.',
                ),
            ),
            'required'   => array( 'subject' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $campaign = Mailster_Store::add( $this->plan( $arguments ) );
        return array( 'created' => true ) + self::summary( $campaign ) + self::warnings( $campaign );
    }

    private function plan( array $arguments ): array {
        $this->validate_required( $arguments, array( 'subject' ) );
        Mailster_Store::require_available();
        $template = self::text_arg( $arguments, 'template' );
        if ( ( '' === $template ) === ! isset( $arguments['html'] ) ) {
            throw Mailster_Store::refusal( 'Send either `html` or `template`.' );
        }
        if ( '' === $template && isset( $arguments['template_file'] ) ) {
            throw Mailster_Store::refusal( '`template_file` goes with `template`.' );
        }
        $values = self::sent_values( $arguments );
        if ( '' === $template ) {
            $values['template'] = (string) \mailster_option( 'default_template' );
            $values['file']     = 'index.html';
        } else {
            $file   = self::text_arg( $arguments, 'template_file' );
            $values = Mailster_Store::template_values( $template, '' === $file ? 'index.html' : $file ) + $values;
        }
        return $values + array( 'title' => \wp_strip_all_tags( $values['subject'] ) );
    }
}
