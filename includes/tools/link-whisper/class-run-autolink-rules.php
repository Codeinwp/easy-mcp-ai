<?php

namespace Easy_MCP_AI\Tools\Link_Whisper;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Run_Autolink_Rules extends Base_Tool {

    use Link_Whisper_Tool;

    public function get_name() {
        return 'wp_linkwhisper_run_autolink_rules';
    }

    public function get_description() {
        return 'Inserts the links of up to 50 Link Whisper Premium auto-linking rules into the site\'s posts and terms, as the insert run on Link Whisper\'s Autolinking screen does: wherever a post\'s text has a rule\'s keyword and the rule\'s settings allow, Link Whisper turns it into a link (or, for a rule with select_links, holds it for a person to pick). Link Whisper writes the content itself and stops near its time limit: call again with `remaining_rule_ids` until it is empty. Required: `rule_ids`. Returns { rules: [ { id, keyword, links_before, links_after, waiting_before, waiting_after } ], links_inserted, finished, remaining_rule_ids, cache_notice (only when the caches of posts linked during the run could not all be found) }. Refused while Draft mode is Strict. Requires the capability Link Whisper requires to open its Autolinking screen (manage_categories by default).';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'rule_ids' => array(
                    'type'        => 'array',
                    'minItems'    => 1,
                    'maxItems'    => Link_Whisper_Store::MAX_RULES,
                    'items'       => array(
                        'type'    => 'integer',
                        'minimum' => 1,
                    ),
                    'description' => 'The rules to run.',
                ),
            ),
            'required'   => array( 'rule_ids' ),
        );
    }

    public function throttle_units( array $arguments ) {
        return self::count_items( $arguments, array( 'rule_ids' ) );
    }

    public function describe( array $arguments ) {
        try {
            $rules = $this->plan( $arguments );
        } catch ( \RuntimeException | \InvalidArgumentException $e ) {
            return self::generic_description( $this, $arguments );
        }
        $named = array();
        foreach ( $rules as $id => $rule ) {
            $named[] = sprintf( '#%d "%s"', $id, (string) $rule->keyword );
        }
        return sprintf( 'Insert the links of %d Link Whisper auto-linking rule(s) into the site\'s posts and terms: %s', count( $named ), implode( ', ', $named ) );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $rules  = $this->plan( $arguments );
        $ids    = array_keys( $rules );
        $before = array();
        foreach ( $ids as $id ) {
            $before[ $id ] = array( count( Link_Whisper_Store::links( $id ) ), Link_Whisper_Store::waiting_count( $id ) );
        }
        $items = Link_Whisper_Store::linked_items( $ids );
        try {
            $run = Link_Whisper_Store::run( $ids );
        } catch ( \Throwable $e ) {
            throw self::with_notes( $e, $this->clear_caches_after( $items, $ids ) );
        }
        $notice = $this->clear_caches_after( $items, $ids );
        try {
            $reply = self::counts( $rules, $before, $run['remaining'] );
        } catch ( \Exception $e ) {
            throw self::with_notes( $e, self::ran( $ids, $run['remaining'] ), $notice );
        }
        if ( '' !== $notice ) {
            $reply['cache_notice'] = $notice;
        }
        return $reply;
    }

    private static function ran( array $ids, array $remaining ): string {
        $finished = array_values( array_diff( $ids, $remaining ) );
        $left     = array_values( array_intersect( $ids, $remaining ) );
        if ( array() === $left ) {
            return sprintf( 'Link Whisper finished rules %s before this read.', implode( ', ', $finished ) );
        }
        return sprintf( 'Link Whisper finished %s before this read and did not finish rules %s.', array() === $finished ? 'no rule' : 'rules ' . implode( ', ', $finished ), implode( ', ', $left ) );
    }

    private static function counts( array $rules, array $before, array $remaining ): array {
        $lines    = array();
        $inserted = 0;
        foreach ( $rules as $id => $rule ) {
            $after     = count( Link_Whisper_Store::links( $id ) );
            $inserted += max( 0, $after - $before[ $id ][0] );
            $lines[]   = array(
                'id'             => $id,
                'keyword'        => (string) $rule->keyword,
                'links_before'   => $before[ $id ][0],
                'links_after'    => $after,
                'waiting_before' => $before[ $id ][1],
                'waiting_after'  => Link_Whisper_Store::waiting_count( $id ),
            );
        }
        $remaining = array_values( array_intersect( array_keys( $rules ), $remaining ) );
        return array(
            'rules'              => $lines,
            'links_inserted'     => $inserted,
            'finished'           => array() === $remaining,
            'remaining_rule_ids' => $remaining,
        );
    }

    private function plan( array $arguments ): array {
        Link_Whisper_Store::require_access();
        Link_Whisper_Store::refuse_under_strict();
        return Link_Whisper_Store::require_rules( $this->rule_ids( $arguments ) );
    }
}
