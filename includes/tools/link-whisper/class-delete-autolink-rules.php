<?php

namespace Easy_MCP_AI\Tools\Link_Whisper;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Autolink_Rules extends Base_Tool {

    use Link_Whisper_Tool;

    public function get_name() {
        return 'wp_linkwhisper_delete_autolink_rules';
    }

    public function get_description() {
        return 'Deletes up to 50 Link Whisper Premium auto-linking rules, as Delete on Link Whisper\'s Autolinking screen does. Required: `rule_ids`, `remove_links` (true takes each rule\'s links out of every post and term, leaving the text; false keeps them in the content as ordinary links Link Whisper no longer manages). Link Whisper stops near its time limit: a rule it did not reach is left as it was and listed in `remaining_rule_ids`, as is one whose row the database kept; call again with those. Returns { deleted, deleted_rule_ids, remaining_rule_ids, links_removed, links_kept }. Refused while Draft mode is Strict. Requires the capability Link Whisper requires to open its Autolinking screen (manage_categories by default).';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'rule_ids'     => array(
                    'type'        => 'array',
                    'minItems'    => 1,
                    'maxItems'    => Link_Whisper_Store::MAX_RULES,
                    'items'       => array(
                        'type'    => 'integer',
                        'minimum' => 1,
                    ),
                    'description' => 'The rules to delete.',
                ),
                'remove_links' => array(
                    'type'        => 'boolean',
                    'description' => 'true: take the rules\' links out of the content, leaving the text. false: keep them as ordinary links.',
                ),
            ),
            'required'   => array( 'rule_ids', 'remove_links' ),
        );
    }

    public function throttle_units( array $arguments ) {
        return self::count_items( $arguments, array( 'rule_ids' ) );
    }

    public function describe( array $arguments ) {
        try {
            $plan = $this->plan( $arguments );
        } catch ( \RuntimeException | \InvalidArgumentException $e ) {
            return self::generic_description( $this, $arguments );
        }
        $named = array();
        foreach ( $plan['rules'] as $id => $rule ) {
            $named[] = sprintf( '#%d "%s"', $id, (string) $rule->keyword );
        }
        return sprintf( 'Delete %d Link Whisper auto-linking rule(s) (%s) and %s their links in %d post(s) and term(s)', count( $named ), implode( ', ', $named ), $plan['remove_links'] ? 'take out' : 'keep as ordinary links', count( $plan['items'] ) );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $plan = $this->plan( $arguments );
        $ids  = array_keys( $plan['rules'] );
        try {
            $reply = Link_Whisper_Store::delete( $ids, ! $plan['remove_links'] );
        } finally {
            $this->clear_link_caches( $plan['items'] );
        }
        $deleted = $this->confirmed( array_values( array_intersect( $ids, $reply['deleted'] ) ) );
        return array(
            'deleted'            => array() !== $deleted,
            'deleted_rule_ids'   => $deleted,
            'remaining_rule_ids' => array_values( array_diff( $ids, $deleted ) ),
            'links_removed'      => $plan['remove_links'] ? $reply['links'] : 0,
            'links_kept'         => $plan['remove_links'] ? 0 : $reply['links'],
        );
    }

    private function confirmed( array $claimed ): array {
        try {
            return array_values(
                array_filter(
                    $claimed,
                    static function ( int $id ): bool {
                        return null === Link_Whisper_Store::rule( $id );
                    }
                )
            );
        } catch ( \Exception $e ) {
            throw self::with_notes( $e, sprintf( 'Link Whisper answered that it deleted rules %s before this read.', implode( ', ', $claimed ) ) );
        }
    }

    private function plan( array $arguments ): array {
        Link_Whisper_Store::require_access();
        Link_Whisper_Store::refuse_under_strict();
        $ids = $this->rule_ids( $arguments );
        $this->validate_required( $arguments, array( 'remove_links' ) );
        if ( ! is_bool( $arguments['remove_links'] ) ) {
            throw Detailed_Runtime_Error::for_validation( 'remove_links must be true or false. ' . Link_Whisper_Store::NOTHING_CHANGED );
        }
        return array(
            'rules'        => Link_Whisper_Store::require_rules( $ids ),
            'items'        => Link_Whisper_Store::linked_items( $ids ),
            'remove_links' => $arguments['remove_links'],
        );
    }
}
