<?php

namespace Easy_MCP_AI\Tools\Mailster;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Draft extends Base_Tool {

    use Mailster_Tool;

    public function get_name() {
        return 'wp_mailster_update_draft';
    }

    public function get_description() {
        return 'Changes a newsletter campaign draft in Mailster; only what you send changes. Required: `id` and `version`' . ( Post_Type_Tool_Hint::may_describe( 'wp_mailster_get_campaign' ) ? ' (from wp_mailster_get_campaign)' : '' ) . '. Optional: `subject`, `html`, `preheader`, `from_name`, `from_email`, `reply_to`, `lists`, `title`. A campaign that is scheduled, sending, paused or sent is refused. Nothing is sent. Returns { updated, changed, id, title, subject, preheader, status, version, edit_url, from_name, from_email, reply_to, audience, warnings? }: `changed` names the arguments that changed something, and `updated: false` means the draft already had those values. Requires edit_newsletters, mailster_see_codeview for `html`, and edit_others_newsletters for a campaign of someone else.';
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
        list( $campaign, $changes ) = $this->plan( $arguments );
        if ( array() !== $changes ) {
            $campaign = Mailster_Store::save( $campaign, $changes );
        }
        return array(
            'updated' => array() !== $changes,
            'changed' => array_values( array_intersect( array_keys( self::draft_properties() ), array_keys( $changes ) ) ),
        ) + self::summary( $campaign ) + self::warnings( $campaign );
    }

    private function plan( array $arguments ): array {
        $this->validate_required( $arguments, array( 'id', 'version' ) );
        $campaign = Mailster_Store::require_campaign( $this->parse_required_id( $arguments['id'], 'id' ) );
        Mailster_Store::require_draft( $campaign );
        Mailster_Store::require_version( $campaign, $arguments['version'] );
        $sent = self::sent_values( $arguments );
        if ( array() === $sent ) {
            throw Mailster_Store::refusal( 'Send what to change: `subject`, `html`, `preheader`, `from_name`, `from_email`, `reply_to`, `lists` or `title`.' );
        }
        $changes = array();
        foreach ( $sent as $name => $value ) {
            if ( ! self::is_stored( $campaign, $name, $value ) ) {
                $changes[ $name ] = $value;
            }
        }
        if ( isset( $changes['lists'] ) ) {
            $changes['ignore_lists'] = '';
        }
        return array( $campaign, $changes );
    }

    private static function is_stored( array $campaign, string $name, $value ): bool {
        switch ( $name ) {
            case 'title':
                return $campaign['post']->post_title === $value;
            case 'html':
                return $campaign['post']->post_content === $value || Mailster_Store::prepared_html( $value ) === $campaign['post']->post_content;
            case 'lists':
                return empty( $campaign['meta']['ignore_lists'] ) && Mailster_Store::list_ids( $campaign['meta'] ) === $value;
            default:
                return (string) $campaign['meta'][ $name ] === $value;
        }
    }
}
