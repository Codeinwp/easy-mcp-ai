<?php

namespace Easy_MCP_AI\Tools\Mailster;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Duplicate_Campaign extends Base_Tool {

    use Mailster_Tool;

    public function get_name() {
        return 'wp_mailster_duplicate_campaign';
    }

    public function get_description() {
        return 'Copies a campaign of Mailster, sent or not, to a new draft with its HTML, sender, lists, conditions and attachments. Required: `id`. Optional: `subject` and `title` for the copy; without `title` the original\'s with a number, as in "March (2)". Nothing is sent. Returns { created, copied_from, id, title, subject, preheader, status, version, edit_url, from_name, from_email, reply_to, audience, warnings? }. Requires edit_newsletters and duplicate_newsletters, or duplicate_others_newsletters for a campaign of someone else.';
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
            'properties' => array( 'id' => self::id_property() ) + array_intersect_key( self::draft_properties(), array_flip( array( 'subject', 'title' ) ) ),
            'required'   => array( 'id' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        list( $original, $values ) = $this->plan( $arguments );
        $copy = Mailster_Store::duplicate( $original, $values );
        return array(
            'created'     => true,
            'copied_from' => (int) $original['post']->ID,
        ) + self::summary( $copy ) + self::warnings( $copy );
    }

    private function plan( array $arguments ): array {
        $this->validate_required( $arguments, array( 'id' ) );
        $campaign = Mailster_Store::require_campaign( $this->parse_required_id( $arguments['id'], 'id' ) );
        $own      = \get_current_user_id() === (int) $campaign['post']->post_author && \current_user_can( 'duplicate_newsletters' );
        if ( ! $own && ! \current_user_can( 'duplicate_others_newsletters' ) ) {
            throw Mailster_Store::refusal( sprintf( 'Mailster does not let your account copy campaign %d.', $campaign['post']->ID ) );
        }
        return array( $campaign, self::sent_values( array_intersect_key( $arguments, array_flip( array( 'subject', 'title' ) ) ) ) );
    }
}
