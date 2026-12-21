<?php

namespace Easy_MCP_AI\Tools\Link_Whisper;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Autolink_Rules extends Base_Tool {

    use Link_Whisper_Tool;

    public function get_name() {
        return 'wp_linkwhisper_update_autolink_rules';
    }

    public function get_description() {
        $delete = Post_Type_Tool_Hint::may_describe( 'wp_linkwhisper_delete_autolink_rules' ) && Post_Type_Tool_Hint::may_describe( 'wp_linkwhisper_create_autolink_rules' ) ? ' To change a keyword or URL, delete the rule with wp_linkwhisper_delete_autolink_rules and create it again, as Link Whisper\'s screen does.' : '';
        $run    = Post_Type_Tool_Hint::may_describe( 'wp_linkwhisper_run_autolink_rules' ) ? ' Run the rules in `unfinished_rule_ids` with wp_linkwhisper_run_autolink_rules.' : '';
        return 'Changes the settings of up to 50 Link Whisper Premium auto-linking rules at once, as each rule\'s settings panel on Link Whisper\'s Autolinking screen saves them. Required: `rule_ids`, `settings` (only those to change; the others keep their values). Link Whisper then removes the links a narrowed rule no longer allows (for example after link_once or restrict_to_live is switched on) and inserts the rule\'s links for as long as its time limit allows, unless its "disable the insert run" setting is on. A rule whose settings already hold the values is left alone and reported as changed false. A change of restrict_to_live is checked against the rule\'s link as a new rule\'s is: restrict_to_live false is refused for a link to an unpublished post, true for a page of this site where Link Whisper finds no post or term.' . $delete . ' Returns { rules: [ { id, keyword, changed, changed_settings, settings, links_before, links_after, finished } ], changed_count, unfinished_rule_ids, warnings, insert_run_disabled, cache_notice (only when the caches of posts linked during the call could not all be found) }.' . $run . ' Refused while Draft mode is Strict. Requires the capability Link Whisper requires to open its Autolinking screen (manage_categories by default).';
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
                    'description' => 'The rules to change.',
                ),
                'settings' => self::settings_schema( 'The settings to change on every rule named; the others keep their values.' ),
            ),
            'required'   => array( 'rule_ids', 'settings' ),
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
        $changing = array_filter(
            $plan,
            static function ( array $change ): bool {
                return array() !== $change['changes'];
            }
        );
        return sprintf( 'Change %s on %d Link Whisper auto-linking rule(s) (IDs %s); Link Whisper removes the links they no longer allow and inserts their links', implode( ', ', array_keys( (array) ( $arguments['settings'] ?? array() ) ) ), count( $changing ), implode( ', ', array_keys( $changing ) ) );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        Link_Whisper_Store::require_access();
        Link_Whisper_Store::refuse_under_strict();
        $locks = Link_Whisper_Store::lock_rules( $this->rule_ids( $arguments ) );
        try {
            return $this->save( $this->plan( $arguments ), $locks );
        } finally {
            Link_Whisper_Store::unlock_rules( $locks );
        }
    }

    private function save( array $plan, array &$locks ): array {
        $ids        = array_keys( $plan );
        $items      = Link_Whisper_Store::linked_items( $ids );
        $results    = array();
        $unfinished = array();
        $saved_ids  = array();
        try {
            foreach ( $plan as $id => $change ) {
                $before = count( Link_Whisper_Store::links( $id ) );
                if ( array() === $change['changes'] ) {
                    $results[] = self::result( $change['rule'], array(), $before, $before, true );
                    continue;
                }
                $locks[ $id ] = Link_Whisper_Store::renew_rule_lock( $id, $locks[ $id ] );
                self::refuse_changed_since_read( $id, $change['rule'] );
                try {
                    $saved = Link_Whisper_Store::save_settings( $change['rule'], $change['settings'] );
                } catch ( \RuntimeException $e ) {
                    throw Detailed_Runtime_Error::fitted( sprintf( 'Rule %d: %s', $id, self::whole_text( $e ) ), $e );
                }
                $saved_ids[] = $id;
                $after       = Link_Whisper_Store::rule( $id );
                if ( null === $after ) {
                    throw Detailed_Runtime_Error::fitted( sprintf( 'Link Whisper\'s rule %d was gone after Link Whisper answered its save.', $id ) );
                }
                if ( ! $saved['finished'] ) {
                    $unfinished[] = $id;
                }
                $results[] = self::result( $after, Link_Whisper_Store::settings_of( $change['rule'] ), $before, count( Link_Whisper_Store::links( $id ) ), $saved['finished'] );
            }
            $reply = array(
                'rules'               => $results,
                'changed_count'       => count( array_filter( array_column( $results, 'changed' ) ) ),
                'unfinished_rule_ids' => $unfinished,
                'warnings'            => array_merge( array(), ...array_column( $plan, 'warnings' ) ),
                'insert_run_disabled' => Link_Whisper_Store::insert_run_disabled(),
            );
        } catch ( \Throwable $e ) {
            $done = array() === $saved_ids ? 'Link Whisper answered no save of this call before it.' : sprintf( 'Link Whisper answered the save of rules %s of this call before it.', implode( ', ', $saved_ids ) );
            throw self::with_notes( $e, $done, $this->clear_caches_after( $items, $ids ) );
        }
        $notice = $this->clear_caches_after( $items, $ids );
        if ( '' !== $notice ) {
            $reply['cache_notice'] = $notice;
        }
        return $reply;
    }

    private static function refuse_changed_since_read( int $id, object $read ): void {
        $now = Link_Whisper_Store::rule( $id );
        if ( null === $now ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'Rule %d was deleted after this call read it, so its settings were not saved.', $id ) );
        }
        if ( Link_Whisper_Store::settings_of( $now ) !== Link_Whisper_Store::settings_of( $read ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'Rule %d was changed after this call read it (Link Whisper\'s Autolinking screen saves without a lock), so its settings were not saved over that change. Read the rule again and send the change once more.', $id ) );
        }
    }

    private function plan( array $arguments ): array {
        Link_Whisper_Store::require_access();
        Link_Whisper_Store::refuse_under_strict();
        $ids = $this->rule_ids( $arguments );
        $this->validate_required( $arguments, array( 'settings' ) );
        $sent = self::read_settings( $arguments['settings'], 'settings' );
        if ( array() === $sent ) {
            throw Detailed_Runtime_Error::for_validation( 'settings must name at least one setting to change. ' . Link_Whisper_Store::NOTHING_CHANGED );
        }
        $plan = array();
        foreach ( Link_Whisper_Store::require_rules( $ids ) as $id => $rule ) {
            $current     = Link_Whisper_Store::settings_of( $rule );
            $labels      = array();
            foreach ( array_keys( $sent ) as $name ) {
                $labels[ $name ] = sprintf( 'settings.%s (for rule %d)', $name, $id );
            }
            $settings    = self::merge_settings( $current, $sent, $labels );
            $changes     = array();
            foreach ( $settings as $name => $value ) {
                if ( $value !== $current[ $name ] ) {
                    $changes[] = $name;
                }
            }
            $plan[ $id ] = array(
                'rule'     => $rule,
                'settings' => $settings,
                'changes'  => $changes,
                'warnings' => in_array( 'restrict_to_live', $changes, true ) ? Link_Whisper_Store::check_target( Link_Whisper_Store::target( (string) $rule->link ), $settings['restrict_to_live'], sprintf( 'Rule %d', $id ), (string) $rule->keyword ) : array(),
            );
        }
        return $plan;
    }

    private static function result( object $rule, array $previous, int $before, int $after, bool $finished ): array {
        $settings = Link_Whisper_Store::settings_of( $rule );
        $changed  = array();
        foreach ( $previous as $name => $value ) {
            if ( $settings[ $name ] !== $value ) {
                $changed[] = $name;
            }
        }
        return array(
            'id'               => (int) $rule->id,
            'keyword'          => (string) $rule->keyword,
            'changed'          => array() !== $changed,
            'changed_settings' => $changed,
            'settings'         => $settings,
            'links_before'     => $before,
            'links_after'      => $after,
            'finished'         => $finished,
        );
    }
}
