<?php

namespace Easy_MCP_AI\Tools\WP_Mail_Logging;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Email extends Base_Tool {

    use Mail_Logging_Tool;

    public function get_name() {
        return 'wp_mail_logging_get_email';
    }

    public function get_description() {
        return 'Reads one email WP Mail Logging logged, whole: who it went to, its subject, headers, attachments, body and the error WordPress reported if sending failed. Required: `id`' . ( Post_Type_Tool_Hint::may_describe( 'wp_mail_logging_list_emails' ) ? ' (from wp_mail_logging_list_emails)' : '' ) . '. Returns { id, sent_at (site time, as logged), sent_at_utc, recipients, subject, status ("sent": WordPress reported no error, not proof of delivery; or "failed"), error, host (only while WP Mail Logging\'s "Display host" setting is on), headers, attachments: [{ path (relative to the uploads folder), exists }], message }. `message` is the body as logged, HTML included. Secrets in links (a password reset or confirmation key) are masked; a code or password written as plain text in the body is not. Requires WP Mail Logging active and an account it shows its log to (administrators, or its "Can see submission data" capability).';
    }

    public function get_covers(): string {
        return 'email content, email body, why an email failed';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'id' => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'description' => Post_Type_Tool_Hint::may_describe( 'wp_mail_logging_list_emails' ) ? 'The email\'s id, as wp_mail_logging_list_emails returns it.' : 'The email\'s id in WP Mail Logging\'s log.',
                ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'id' ) );
        $id = self::whole_number_arg( $arguments['id'], 'id', 'the id of a logged email (1 or more)', 1 );

        Mail_Log_Store::require_access();
        $mail = Mail_Log_Store::find( $id );
        if ( null === $mail ) {
            throw new \RuntimeException( sprintf( 'WP Mail Logging has no logged email with id %d.', $id ) . ( Post_Type_Tool_Hint::may_reach( 'wp_mail_logging_list_emails' ) ? ' List them with wp_mail_logging_list_emails.' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        $attachments = array();
        foreach ( Mail_Log_Store::split( $mail['attachments'] ?? '' ) as $path ) {
            $attachments[] = array(
                'path'   => $path,
                'exists' => Mail_Log_Store::attachment_exists( $path ),
            );
        }
        return self::summary( $mail ) + array(
            'headers'     => array_map( array( __CLASS__, 'masked' ), Mail_Log_Store::split( $mail['headers'] ?? '' ) ),
            'attachments' => $attachments,
            'message'     => self::masked( $mail['message'] ?? '' ),
        );
    }
}
