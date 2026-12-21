<?php

namespace Easy_MCP_AI\Tools\Link_Whisper;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Link_Whisper_Tool {

    public function get_category() {
        return 'link-whisper';
    }

    public function get_required_capability() {
        return Link_Whisper_Store::capability();
    }

    public function records_database_writes(): bool {
        $annotations = $this->get_annotations();
        return empty( $annotations['readOnlyHint'] );
    }

    private static function settings_schema( string $description ): array {
        $flag       = array( 'type' => 'boolean' );
        $count      = array(
            'type'    => 'integer',
            'minimum' => 0,
        );
        $properties = array(
            'add_same_link'                => $flag + array( 'description' => 'Link the keyword in a post that already links to the URL.' ),
            'link_once'                    => $flag + array( 'description' => 'Link the keyword only once in each post.' ),
            'restrict_to_live'             => $flag + array( 'description' => 'Insert links only while the target post is published.' ),
            'limit_inserts'                => $flag + array( 'description' => 'Limit how many links the rule inserts across the site.' ),
            'insert_limit'                 => $count + array( 'description' => 'The most links the rule inserts across the site. Only with limit_inserts true.' ),
            'select_links'                 => $flag + array( 'description' => 'Hold each link for a person to pick in Link Whisper instead of inserting it.' ),
            'set_priority'                 => $flag + array( 'description' => 'Give the rule a priority over other rules for the same text.' ),
            'priority_setting'             => $count + array( 'description' => 'The rule\'s priority; higher goes first. Only with set_priority true.' ),
            'prioritize_longtail'          => $flag + array( 'description' => 'Rank the rule by the number of words in its keyword.' ),
            'restrict_date'                => $flag + array( 'description' => 'Insert links only into posts published after restricted_date.' ),
            'restricted_date'              => array(
                'type'        => 'string',
                'pattern'     => '^[0-9]{4}-[0-9]{2}-[0-9]{2}$',
                'description' => 'YYYY-MM-DD. Only with restrict_date true.',
            ),
            'restrict_cats'                => $flag + array( 'description' => 'Insert links only into posts in the terms of restricted_cats.' ),
            'restricted_cats'              => array(
                'type'        => 'array',
                'items'       => array(
                    'type'    => 'integer',
                    'minimum' => 1,
                ),
                'description' => 'Term IDs. Only with restrict_cats true.',
            ),
            'restrict_source_post_types'   => $flag + array( 'description' => 'Insert links only into posts of the types in restricted_source_post_types.' ),
            'restricted_source_post_types' => array(
                'type'        => 'array',
                'items'       => array( 'type' => 'string' ),
                'description' => 'Post type names. Only with restrict_source_post_types true.',
            ),
            'restrict_target_post_types'   => $flag + array( 'description' => 'Insert the link only while its target is a post of the types in restricted_target_post_types.' ),
            'restricted_target_post_types' => array(
                'type'        => 'array',
                'items'       => array( 'type' => 'string' ),
                'description' => 'Post type names. Only with restrict_target_post_types true.',
            ),
            'case_sensitive'               => $flag + array( 'description' => 'Match the keyword\'s letter case exactly.' ),
            'force_insert'                 => $flag + array( 'description' => 'Insert the link also in a sentence that already holds another link. Link Whisper never links text inside a link or a heading.' ),
            'same_lang'                    => $flag + array( 'description' => 'Insert links only into posts in the target\'s language (WPML, Polylang).' ),
        );
        return array(
            'type'        => 'object',
            'properties'  => $properties,
            'description' => $description,
        );
    }

    private static function read_settings( $value, string $label ): array {
        if ( null === $value ) {
            return array();
        }
        if ( ! is_array( $value ) || ( array() !== $value && array_keys( $value ) === range( 0, count( $value ) - 1 ) ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%s must be an object of settings. %s', $label, Link_Whisper_Store::NOTHING_CHANGED ) );
        }
        $settings = array();
        foreach ( $value as $name => $setting ) {
            $kind = Link_Whisper_Store::SETTINGS[ $name ] ?? null;
            if ( null === $kind ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( '%s has no setting %s; the settings are %s. %s', $label, $name, implode( ', ', array_keys( Link_Whisper_Store::SETTINGS ) ), Link_Whisper_Store::NOTHING_CHANGED ) );
            }
            $settings[ $name ] = self::read_setting( $kind, $setting, $label . '.' . $name );
        }
        return $settings;
    }

    private static function read_setting( string $kind, $value, string $label ) {
        switch ( $kind ) {
            case 'flag':
                if ( ! is_bool( $value ) ) {
                    throw Detailed_Runtime_Error::for_validation( sprintf( '%s must be true or false. %s', $label, Link_Whisper_Store::NOTHING_CHANGED ) );
                }
                return $value;
            case 'count':
                if ( ! is_int( $value ) || $value < 0 ) {
                    throw Detailed_Runtime_Error::for_validation( sprintf( '%s must be a whole number from 0. %s', $label, Link_Whisper_Store::NOTHING_CHANGED ) );
                }
                return $value;
            case 'date':
                if ( ! is_string( $value ) || 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts ) || ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) {
                    throw Detailed_Runtime_Error::for_validation( sprintf( '%s must be a date as YYYY-MM-DD. %s', $label, Link_Whisper_Store::NOTHING_CHANGED ) );
                }
                return $value;
            case 'ids':
                return self::read_term_ids( $value, $label );
            default:
                return self::read_post_types( $value, $label );
        }
    }

    private static function read_term_ids( $value, string $label ): array {
        if ( ! is_array( $value ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%s must be a list of term IDs. %s', $label, Link_Whisper_Store::NOTHING_CHANGED ) );
        }
        $ids = array();
        foreach ( $value as $id ) {
            if ( ! is_int( $id ) || $id < 1 ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( '%s must be a list of term IDs. %s', $label, Link_Whisper_Store::NOTHING_CHANGED ) );
            }
            $term = \get_term( $id );
            if ( ! is_object( $term ) || \is_wp_error( $term ) ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( '%s names %d, which is no term. %s', $label, $id, Link_Whisper_Store::NOTHING_CHANGED ) );
            }
            $ids[] = $id;
        }
        return array_values( array_unique( $ids ) );
    }

    private static function read_post_types( $value, string $label ): array {
        if ( ! is_array( $value ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%s must be a list of post type names. %s', $label, Link_Whisper_Store::NOTHING_CHANGED ) );
        }
        $types = array();
        foreach ( $value as $type ) {
            if ( ! is_string( $type ) || \sanitize_key( $type ) !== $type || ! \post_type_exists( $type ) ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( '%s names %s, which is no registered post type. %s', $label, is_string( $type ) ? $type : (string) \wp_json_encode( $type ), Link_Whisper_Store::NOTHING_CHANGED ) );
            }
            $types[] = $type;
        }
        return array_values( array_unique( $types ) );
    }

    private static function merge_settings( array $base, array $sent, array $labels ): array {
        $merged = array_merge( $base, $sent );
        foreach ( Link_Whisper_Store::DEPENDS_ON as $name => $switch ) {
            if ( array_key_exists( $name, $sent ) && ! $merged[ $switch ] ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( '%1$s counts only while %2$s is true, and %2$s would be false, so Link Whisper would not store it. Send %2$s: true with it. %3$s', $labels[ $name ], $switch, Link_Whisper_Store::NOTHING_CHANGED ) );
            }
        }
        if ( ! $merged['limit_inserts'] ) {
            $merged['insert_limit'] = 0;
        }
        if ( ! $merged['restrict_date'] ) {
            $merged['restricted_date'] = null;
        }
        if ( ! $merged['restrict_cats'] ) {
            $merged['restricted_cats'] = array();
        }
        if ( ! $merged['restrict_source_post_types'] ) {
            $merged['restricted_source_post_types'] = array();
        }
        if ( ! $merged['restrict_target_post_types'] ) {
            $merged['restricted_target_post_types'] = array();
        }
        return $merged;
    }

    private function rule_ids( array $arguments ): array {
        $this->validate_required( $arguments, array( 'rule_ids' ) );
        $ids = $arguments['rule_ids'];
        if ( ! is_array( $ids ) || array() === $ids || count( $ids ) > Link_Whisper_Store::MAX_RULES ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'rule_ids must list 1 to %d rule IDs. %s', Link_Whisper_Store::MAX_RULES, Link_Whisper_Store::NOTHING_CHANGED ) );
        }
        $read = array();
        foreach ( $ids as $id ) {
            $read[] = $this->parse_required_id( $id, 'rule_ids item' );
        }
        return array_values( array_unique( $read ) );
    }

    private function clear_caches_after( array $before, array $ids ): string {
        $notice = '';
        try {
            $before += Link_Whisper_Store::linked_items( $ids );
        } catch ( \Exception $e ) {
            $notice = sprintf( 'The posts and terms rules %s link could not be read after the call, so only the caches of those they linked before it were cleared: a post or term Link Whisper linked during the call may show its old content until its cache expires.', implode( ', ', $ids ) );
        }
        $this->clear_link_caches( $before );
        return $notice;
    }

    private static function with_notes( \Throwable $e, string ...$notes ): \Throwable {
        $notes = array_filter( $notes );
        if ( array() === $notes || ! $e instanceof \Exception ) {
            return $e;
        }
        return Detailed_Runtime_Error::fitted( self::whole_text( $e ) . ' ' . implode( ' ', $notes ), $e );
    }

    private static function whole_text( \Throwable $e ): string {
        return $e instanceof Detailed_Runtime_Error && '' !== $e->get_details() ? $e->get_details() : $e->getMessage();
    }

    private function clear_link_caches( array $items ): void {
        $posts = array();
        $urls  = array();
        foreach ( $items as $item ) {
            if ( 'term' === $item['kind'] ) {
                $term = \get_term( $item['id'] );
                if ( is_object( $term ) && isset( $term->taxonomy ) ) {
                    \clean_term_cache( $item['id'], (string) $term->taxonomy );
                    $url = \get_term_link( $term );
                    if ( is_string( $url ) ) {
                        $urls[] = $url;
                    }
                }
                continue;
            }
            $this->invalidate_post_cache( $item['id'], array( 'tool' => $this->get_name() ) );
            $posts[] = $item['id'];
        }
        if ( array() !== $items ) {
            $this->clear_page_cache( $posts, $urls );
        }
    }
}
