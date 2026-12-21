<?php

namespace Easy_MCP_AI\Tools\Link_Whisper;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Autolink_Rules extends Base_Tool {

    use Link_Whisper_Tool;

    public function get_name() {
        return 'wp_linkwhisper_create_autolink_rules';
    }

    public function get_description() {
        $run = Post_Type_Tool_Hint::may_describe( 'wp_linkwhisper_run_autolink_rules' ) ? ' Storing a rule inserts no link by itself: wp_linkwhisper_run_autolink_rules inserts them, and Link Whisper also adds them to a matching post when that post is saved.' : ' Storing a rule inserts no link by itself; Link Whisper adds them to a matching post when that post is saved.';
        return 'Creates Link Whisper Premium auto-linking rules, up to 50 a call: Link Whisper turns the keyword, wherever a post\'s text has it, into a link to the URL. Required: `rules`, each { keyword, and url or post_id (the post to link to), optional settings }. Optional: `settings` for every rule of the call (a rule\'s own win; any left out take the defaults of Link Whisper\'s Autolinking screen), `on_duplicate` (skip, the default, leaves out a rule whose keyword and URL Link Whisper already has, and lists it; refuse refuses the call), `dry_run`. A link to an unpublished post is refused unless `restrict_to_live` is true (Link Whisper then waits for it to be published); a link to a page of this site where Link Whisper finds no post or term is stored with a warning, or refused with `restrict_to_live` true, since Link Whisper then never inserts it. A refused call stores nothing.' . $run . ' Returns { created: [ rule ], created_count, skipped: [ { keyword, url, reason, rule_id } ], warnings, dry_run }. Refused while Draft mode is Strict. Requires the capability Link Whisper requires to open its Autolinking screen (manage_categories by default).';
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
                'rules'        => array(
                    'type'        => 'array',
                    'minItems'    => 1,
                    'maxItems'    => Link_Whisper_Store::MAX_RULES,
                    'items'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'keyword'  => array(
                                'type'        => 'string',
                                'maxLength'   => Link_Whisper_Store::KEYWORD_MAX,
                                'description' => 'The text to link. A comma is part of the keyword.',
                            ),
                            'url'      => array(
                                'type'        => 'string',
                                'maxLength'   => Link_Whisper_Store::URL_MAX,
                                'description' => 'The URL to link to. Send this or post_id.',
                            ),
                            'post_id'  => array(
                                'type'        => 'integer',
                                'minimum'     => 1,
                                'description' => 'The post to link to, by its permalink. Send this or url.',
                            ),
                            'settings' => self::settings_schema( 'This rule\'s settings, over the call\'s.' ),
                        ),
                        'required'   => array( 'keyword' ),
                    ),
                    'description' => 'The rules to create.',
                ),
                'settings'     => self::settings_schema( 'Settings for every rule of the call. Any left out take the defaults of Link Whisper\'s Autolinking screen.' ),
                'on_duplicate' => array(
                    'type'        => 'string',
                    'enum'        => array( 'skip', 'refuse' ),
                    'description' => 'What to do with a rule whose keyword and URL Link Whisper already has, or the call sends twice: skip leaves it out and lists it; refuse refuses the call. Default: skip.',
                ),
                'dry_run'      => array(
                    'type'        => 'boolean',
                    'description' => 'Check every rule and return what would be created, storing nothing. Default: false.',
                ),
            ),
            'required'   => array( 'rules' ),
        );
    }

    public function throttle_units( array $arguments ) {
        return self::count_items( $arguments, array( 'rules' ) );
    }

    public function describe( array $arguments ) {
        try {
            $plan = $this->plan( $arguments );
        } catch ( \RuntimeException | \InvalidArgumentException $e ) {
            return self::generic_description( $this, $arguments );
        }
        $named = array();
        foreach ( array_slice( $plan['rules'], 0, 5 ) as $rule ) {
            $named[] = sprintf( '"%s" to %s', $rule['keyword'], $rule['url'] );
        }
        $more = count( $plan['rules'] ) > 5 ? sprintf( ' and %d more', count( $plan['rules'] ) - 5 ) : '';
        return sprintf( 'Create %d Link Whisper auto-linking rule(s): %s%s', count( $plan['rules'] ), implode( ', ', $named ), $more );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $plan    = $this->plan( $arguments );
        $dry_run = ! empty( $arguments['dry_run'] );
        $created = array();
        $stored  = array();
        foreach ( $plan['rules'] as $rule ) {
            if ( $dry_run ) {
                $created[] = array(
                    'id'       => null,
                    'keyword'  => $rule['keyword'],
                    'url'      => $rule['url'],
                    'target'   => $rule['target'],
                    'settings' => $rule['settings'],
                );
                continue;
            }
            try {
                $row = Link_Whisper_Store::create( $rule['keyword'], $rule['url'], $rule['settings'] );
            } catch ( \Exception $e ) {
                throw self::with_notes( $e, array() === $stored ? '' : sprintf( 'The rules stored before it have IDs %s.', implode( ', ', $stored ) ) );
            }
            $stored[]  = (int) $row->id;
            $created[] = Link_Whisper_Store::view( $row, 0, 0 );
        }
        return array(
            'created'       => $created,
            'created_count' => $dry_run ? 0 : count( $created ),
            'skipped'       => $plan['skipped'],
            'warnings'      => $plan['warnings'],
            'dry_run'       => $dry_run,
        );
    }

    private function plan( array $arguments ): array {
        Link_Whisper_Store::require_access();
        Link_Whisper_Store::refuse_under_strict();
        $this->validate_required( $arguments, array( 'rules' ) );
        $rules = $arguments['rules'];
        if ( ! is_array( $rules ) || array() === $rules || count( $rules ) > Link_Whisper_Store::MAX_RULES ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'rules must list 1 to %d rules. %s', Link_Whisper_Store::MAX_RULES, Link_Whisper_Store::NOTHING_CHANGED ) );
        }
        $on_duplicate = $arguments['on_duplicate'] ?? 'skip';
        if ( ! in_array( $on_duplicate, array( 'skip', 'refuse' ), true ) ) {
            throw Detailed_Runtime_Error::for_validation( 'on_duplicate must be skip or refuse. ' . Link_Whisper_Store::NOTHING_CHANGED );
        }
        $refuse   = 'refuse' === $on_duplicate;
        $shared   = self::read_settings( $arguments['settings'] ?? null, 'settings' );
        $defaults = Link_Whisper_Store::site_defaults();
        $existing = self::existing_rules();
        $planned  = array();
        $skipped  = array();
        $warnings = array();
        $seen     = array();
        $sent     = array();
        foreach ( array_values( $rules ) as $index => $rule ) {
            $label = sprintf( 'rules[%d]', $index );
            if ( ! is_array( $rule ) ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( '%s must be an object with a keyword and a url or post_id. %s', $label, Link_Whisper_Store::NOTHING_CHANGED ) );
            }
            $keyword  = self::keyword( $rule['keyword'] ?? null, $label );
            $url      = self::url( $rule, $label );
            $own      = self::read_settings( $rule['settings'] ?? null, $label . '.settings' );
            $labels   = array();
            foreach ( array_keys( $shared ) as $name ) {
                $labels[ $name ] = sprintf( 'settings.%s (for %s)', $name, $label );
            }
            foreach ( array_keys( $own ) as $name ) {
                $labels[ $name ] = sprintf( '%s.settings.%s', $label, $name );
            }
            $settings = self::merge_settings( $defaults, array_merge( $shared, $own ), $labels );
            $pair     = $keyword . "\0" . $url;
            $same     = $existing['pairs'][ $pair ] ?? null;
            if ( null !== $same || isset( $seen[ $pair ] ) ) {
                $reason = null !== $same ? sprintf( 'Link Whisper already has rule %d with this keyword and URL.', $same ) : 'The call sends this keyword and URL twice.';
                if ( $refuse ) {
                    throw Detailed_Runtime_Error::for_validation( sprintf( '%s ("%s" to %s): %s on_duplicate is refuse. %s', $label, $keyword, $url, $reason, Link_Whisper_Store::NOTHING_CHANGED ) );
                }
                $skipped[] = array(
                    'keyword' => $keyword,
                    'url'     => $url,
                    'reason'  => $reason,
                    'rule_id' => $same,
                );
                continue;
            }
            $seen[ $pair ] = true;
            $target        = Link_Whisper_Store::target( $url );
            $rule_warnings = Link_Whisper_Store::check_target( $target, $settings['restrict_to_live'], $label, $keyword );
            if ( isset( $existing['keywords'][ $keyword ] ) ) {
                $rule_warnings[] = sprintf( '"%s" is already the keyword of rule(s) %s, which link it to another URL; Link Whisper links the text once, by the rules\' priority.', $keyword, implode( ', ', $existing['keywords'][ $keyword ] ) );
            }
            if ( isset( $sent[ $keyword ] ) ) {
                $rule_warnings[] = sprintf( '"%s" is also the keyword of %s in this call, which links it to another URL; Link Whisper links the text once, by the rules\' priority.', $keyword, $sent[ $keyword ] );
            }
            $sent[ $keyword ] = $sent[ $keyword ] ?? $label;
            $warnings         = array_merge( $warnings, $rule_warnings );
            $planned[]        = array(
                'keyword'  => $keyword,
                'url'      => $url,
                'settings' => $settings,
                'target'   => $target,
            );
        }
        return array(
            'rules'    => $planned,
            'skipped'  => $skipped,
            'warnings' => $warnings,
        );
    }

    private static function existing_rules(): array {
        $pairs    = array();
        $keywords = array();
        foreach ( Link_Whisper_Store::all_rules() as $row ) {
            $keyword = (string) ( $row->keyword ?? '' );
            $pairs[ $keyword . "\0" . (string) ( $row->link ?? '' ) ] = (int) $row->id;
            $keywords[ $keyword ][] = (int) $row->id;
        }
        return array(
            'pairs'    => $pairs,
            'keywords' => $keywords,
        );
    }

    private static function keyword( $value, string $label ): string {
        $keyword = is_string( $value ) ? trim( \sanitize_text_field( $value ) ) : '';
        if ( '' === $keyword || mb_strlen( $keyword ) > Link_Whisper_Store::KEYWORD_MAX ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%s.keyword must be text of 1 to %d characters once HTML and line breaks are removed. %s', $label, Link_Whisper_Store::KEYWORD_MAX, Link_Whisper_Store::NOTHING_CHANGED ) );
        }
        return $keyword;
    }

    private static function url( array $rule, string $label ): string {
        $has_url  = isset( $rule['url'] );
        $has_post = isset( $rule['post_id'] );
        if ( $has_url === $has_post ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%s needs a url or a post_id, not both. %s', $label, Link_Whisper_Store::NOTHING_CHANGED ) );
        }
        if ( $has_post ) {
            $id   = is_int( $rule['post_id'] ) ? $rule['post_id'] : 0;
            $post = $id > 0 ? \get_post( $id ) : null;
            $link = is_object( $post ) && \current_user_can( 'read_post', $id ) ? \get_permalink( $post ) : false;
            if ( ! is_string( $link ) || '' === $link ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( '%s.post_id names no post this account can read. %s', $label, Link_Whisper_Store::NOTHING_CHANGED ) );
            }
            $value = $link;
        } else {
            $value = $rule['url'];
        }
        $url = is_string( $value ) ? trim( \esc_url_raw( $value ) ) : '';
        if ( '' === $url || strlen( $url ) > Link_Whisper_Store::URL_MAX ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%s.url must be a URL of at most %d characters. %s', $label, Link_Whisper_Store::URL_MAX, Link_Whisper_Store::NOTHING_CHANGED ) );
        }
        return $url;
    }
}
