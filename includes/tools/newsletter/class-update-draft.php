<?php

namespace Easy_MCP_AI\Tools\Newsletter;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Draft extends Base_Tool {

    use Newsletter_Tool;

    public function get_name() {
        return 'wp_newsletter_update_draft';
    }

    public function get_description() {
        return 'Changes a newsletter draft in The Newsletter Plugin; only what you send changes. Required: `id` and `version`' . ( Post_Type_Tool_Hint::may_describe( 'wp_newsletter_get_newsletter' ) ? ' (from wp_newsletter_get_newsletter)' : '' ) . '. Optional: `subject`, `html`, `text`, `lists`, `lists_match`, `exclude_lists`. A newsletter that was sent, is being sent or is scheduled is refused, and so is `html` for one made in the plugin\'s drag-and-drop composer. Nothing is sent. Returns { updated, changed, id, subject, status, editor, version, edit_url, audience, warnings? }: `changed` names the arguments that changed something, and `updated: false` means the draft already had those values. Requires manage_options.';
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
                'version' => array(
                    'type'        => 'string',
                    'description' => 'The `version` of the draft as you read it. The call is refused when the draft changed since.',
                ),
            ) + self::draft_properties(),
            'required'   => array( 'id', 'version' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $plan  = $this->plan( $arguments );
        $email = array() === $plan['changes'] ? $plan['email'] : Newsletter_Store::save( $plan['email'], $plan['changes'] );
        return array(
            'updated' => array() !== $plan['changes'],
            'changed' => $plan['changed'],
        ) + self::summary( $email ) + array( 'audience' => self::audience( $email ) ) + self::warnings( (string) $email->message );
    }

    private function plan( array $arguments ): array {
        $this->validate_required( $arguments, array( 'id', 'version' ) );
        Newsletter_Store::require_access();
        $email = Newsletter_Store::require_newsletter( $this->parse_required_id( $arguments['id'], 'id' ) );
        Newsletter_Store::require_draft( $email );
        Newsletter_Store::require_version( $email, $arguments['version'] );
        $sent = array_filter(
            array_intersect_key( $arguments, self::draft_properties() ),
            static function ( $value ): bool {
                return null !== $value;
            }
        );
        if ( array() === $sent ) {
            throw Newsletter_Store::refusal( 'Send what to change: `subject`, `html`, `text`, `lists`, `lists_match` or `exclude_lists`.' );
        }
        $bodies = self::changed_text( $email, $sent );
        $lists  = self::changed_audience( $email, $sent );
        return array(
            'email'   => $email,
            'changes' => array_combine( array_map( array( __CLASS__, 'column' ), array_keys( $bodies ) ), $bodies ) + $lists['columns'],
            'changed' => array_merge( array_keys( $bodies ), $lists['changed'] ),
        );
    }

    private static function column( string $argument ): string {
        return array(
            'subject' => 'subject',
            'html'    => 'message',
            'text'    => 'message_text',
        )[ $argument ];
    }

    private static function changed_text( object $email, array $sent ): array {
        $changed = array();
        foreach ( array( 'subject', 'html', 'text' ) as $argument ) {
            if ( ! isset( $sent[ $argument ] ) ) {
                continue;
            }
            $text = 'subject' === $argument ? Newsletter_Store::checked_subject( $sent[ $argument ] ) : Newsletter_Store::checked_body( $sent[ $argument ], $argument );
            if ( (string) $email->{ self::column( $argument ) } === $text ) {
                continue;
            }
            if ( 'html' === $argument ) {
                Newsletter_Store::refuse_empty_html( $text );
            }
            if ( 'html' === $argument && 'composer' === Newsletter_Store::editor( $email ) ) {
                throw Newsletter_Store::refusal( sprintf( 'Newsletter %d was made in The Newsletter Plugin\'s composer, which keeps its blocks in the HTML, so its HTML is changed there.', $email->id ) );
            }
            $changed[ $argument ] = $text;
        }
        return $changed;
    }

    private static function changed_audience( object $email, array $sent ): array {
        $asked   = self::audience_options( $sent, $email->options );
        $options = $asked ?? $email->options;
        $before  = Newsletter_Audience::of( $email->options, '', (string) $email->preferences );
        $after   = Newsletter_Audience::of( $options );
        $changed = array_keys(
            array_filter(
                array(
                    'lists'         => $before->lists() !== $after->lists(),
                    'lists_match'   => $before->match() !== $after->match(),
                    'exclude_lists' => $before->excluded() !== $after->excluded(),
                )
            )
        );
        if ( array() === $changed && ( null === $asked || ! $before->has_legacy_lists() ) ) {
            return array(
                'columns' => array(),
                'changed' => array(),
            );
        }
        if ( array() !== $before->other_conditions() ) {
            throw Newsletter_Store::refusal( sprintf( 'Newsletter %d also narrows its audience by %s, which only The Newsletter Plugin\'s own screen works out, so its lists are changed there.', $email->id, implode( ', ', $before->other_conditions() ) ) );
        }
        return array(
            'columns' => array( 'options' => $options ) + $after->columns(),
            'changed' => $changed,
        );
    }
}
