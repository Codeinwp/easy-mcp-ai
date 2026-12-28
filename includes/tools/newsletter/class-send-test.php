<?php

namespace Easy_MCP_AI\Tools\Newsletter;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Send_Test extends Base_Tool {

    use Newsletter_Tool;

    public function get_name() {
        return 'wp_newsletter_send_test';
    }

    public function get_description() {
        return 'Emails a test of a newsletter of The Newsletter Plugin, with [PREVIEW] after its subject. Required: `id`. Optional: `to`, one email address; without it the test goes to the subscribers marked as test subscribers in the plugin. The newsletter and its results stay as they are: the test is not recorded and its links are not tracked. Returns { sent, failed, errors? }: `sent` counts the emails the site\'s mail system accepted, which is not proof of delivery. A test that reached no one is an error. Requires manage_options.';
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
                    'description' => 'One email address. Default: the plugin\'s test subscribers.',
                ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $plan   = $this->plan( $arguments );
        $errors = array();
        foreach ( $plan['users'] as $user ) {
            $error = self::send( clone $plan['email'], $user );
            if ( null !== $error ) {
                $errors[] = isset( $arguments['to'] ) ? $error : (string) preg_replace( '/[^\s<>"\'(),;:]+@[^\s<>"\'(),;:]+/', '(address)', $error );
            }
        }
        $sent = count( $plan['users'] ) - count( $errors );
        if ( 0 === $sent ) {
            throw new \RuntimeException( 'The test was not sent: ' . rtrim( $errors[0], '.' ) . '.' );
        }
        return array(
            'sent'   => $sent,
            'failed' => count( $errors ),
        ) + array_filter( array( 'errors' => array_values( array_unique( $errors ) ) ) );
    }

    private function plan( array $arguments ): array {
        $this->validate_required( $arguments, array( 'id' ) );
        Newsletter_Store::require_access();
        $email = Newsletter_Store::require_newsletter( $this->parse_required_id( $arguments['id'], 'id' ) );
        if ( '' === trim( (string) $email->message ) ) {
            throw Newsletter_Store::refusal( sprintf( 'Newsletter %d has no content to send.', $email->id ) );
        }
        $users = isset( $arguments['to'] ) ? array( self::recipient( $arguments['to'] ) ) : Newsletter_Store::test_users();
        if ( array() === $users ) {
            throw Newsletter_Store::refusal( 'The Newsletter Plugin has no test subscribers. Send `to`, or mark a subscriber as a test subscriber in the plugin.' );
        }
        return array(
            'email' => $email,
            'users' => $users,
        );
    }

    private static function recipient( $to ): object {
        $address = is_string( $to ) ? trim( $to ) : '';
        if ( ! \is_email( $address ) ) {
            throw Newsletter_Store::refusal( '`to` must be one email address.' );
        }
        $user = Newsletter_Store::asked(
            static function () use ( $address ) {
                return Newsletter_Store::plugin()->get_user( $address );
            }
        );
        if ( ! is_object( $user ) ) {
            $user        = Newsletter_Store::plugin()->get_dummy_user();
            $user->email = $address;
        }
        return $user;
    }

    private static function send( object $email, object $user ): ?string {
        $email->subject .= defined( 'NEWSLETTER_TEST_SUBJECT_POSTFIX' ) ? NEWSLETTER_TEST_SUBJECT_POSTFIX : ' [PREVIEW]';
        $email->track    = 0;
        $plugin          = Newsletter_Store::plugin();
        $mailer          = $plugin->get_mailer();
        $recording       = new Recording_Mailer( $mailer );
        $plugin->mailer  = $recording;
        $unrecorded      = static function ( object $message, object $sent ) use ( $email ): object {
            if ( $sent === $email ) {
                $message->user_id = 0;
            }
            return $message;
        };
        \add_filter( 'newsletter_message', $unrecorded, PHP_INT_MAX, 2 );
        try {
            $plugin->send( $email, array( $user ), true );
        } catch ( \Throwable $thrown ) {
            return '' === $thrown->getMessage() ? 'the mailer gave no reason' : $thrown->getMessage();
        } finally {
            \remove_filter( 'newsletter_message', $unrecorded, PHP_INT_MAX );
            $plugin->mailer = $mailer;
        }
        return $recording->failure();
    }
}
