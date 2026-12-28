<?php

namespace Easy_MCP_AI\Tools\Newsletter;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Recording_Mailer {

    private $mailer;

    private $answer = null;

    public function __construct( object $mailer ) {
        $this->mailer = $mailer;
    }

    public function __call( string $method, array $arguments ) {
        $answer = $this->mailer->$method( ...$arguments );
        if ( 'send' === $method || 'send_batch' === $method ) {
            $this->answer = $answer;
        }
        return $answer;
    }

    public function failure(): ?string {
        if ( \is_wp_error( $this->answer ) ) {
            return '' === $this->answer->get_error_message() ? 'the mailer gave no reason' : $this->answer->get_error_message();
        }
        return $this->answer ? null : 'the mailer was given no message, or refused it without a reason';
    }
}
