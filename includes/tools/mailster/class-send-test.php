<?php

namespace Easy_MCP_AI\Tools\Mailster;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Send_Test extends Base_Tool {

    use Mailster_Tool;

    public function get_name() {
        return 'wp_mailster_send_test';
    }

    public function get_description() {
        return 'Emails a test of a Mailster campaign as it is stored to one address. Required: `id`. Optional: `to`; default your account\'s own address. Mailster fills in its tags with the data of the subscriber who has that address, or of your account. The campaign stays as it is and its subscribers get nothing. Returns { sent: true, to }: the site\'s mail system accepted the email, which is not proof of delivery. A test that was not sent is an error. Requires edit_newsletters, and edit_others_newsletters for a campaign of someone else.';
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
                'id' => self::id_property(),
                'to' => array(
                    'type'        => 'string',
                    'description' => 'One email address. Default: your account\'s.',
                ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        list( $campaign, $to ) = $this->plan( $arguments );
        Mailster_Store::send_test( $campaign, $to );
        return array(
            'sent' => true,
            'to'   => $to,
        );
    }

    private function plan( array $arguments ): array {
        $this->validate_required( $arguments, array( 'id' ) );
        $campaign = Mailster_Store::require_campaign( $this->parse_required_id( $arguments['id'], 'id' ) );
        if ( ! \current_user_can( 'edit_newsletter', $campaign['post']->ID ) ) {
            throw Mailster_Store::refusal( 'Mailster does not let your account send a test (edit_newsletter).' );
        }
        if ( '' === trim( $campaign['post']->post_content ) ) {
            throw Mailster_Store::refusal( sprintf( 'Mailster campaign %d has no content to send.', $campaign['post']->ID ) );
        }
        $to = isset( $arguments['to'] ) ? self::text_arg( $arguments, 'to' ) : (string) \wp_get_current_user()->user_email;
        if ( ! \is_email( $to ) ) {
            throw Mailster_Store::refusal( isset( $arguments['to'] ) ? '`to` must be one email address.' : 'Your account has no email address. Send `to`.' );
        }
        return array( $campaign, $to );
    }
}
