<?php

namespace Easy_MCP_AI\Tools\Link_Whisper;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Autolink_Rule extends Base_Tool {

    use Link_Whisper_Tool;

    const MAX_LINKS = 1000;

    public function get_name() {
        return 'wp_linkwhisper_get_autolink_rule';
    }

    public function get_description() {
        return 'Reads one Link Whisper Premium auto-linking rule' . ( Post_Type_Tool_Hint::may_describe( 'wp_linkwhisper_list_autolink_rules' ) ? ' (IDs from wp_linkwhisper_list_autolink_rules)' : '' ) . ' and where it inserted its link. Required: `rule_id`. Returns { rule: { id, keyword, url, target, settings, links_inserted, links_waiting, disabled, keyword_state, auto_imported }, links: [ { kind (post or term), id, type, title, status, anchor } ], partial }: each post or term holding a link of the rule and the text the link was put on, at most 1,000 (`partial` says when there are more). A post this account may not read shows its kind and id only. Requires the capability Link Whisper requires to open its Autolinking screen (manage_categories by default).';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'rule_id' => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'description' => 'The rule\'s ID.',
                ),
            ),
            'required'   => array( 'rule_id' ),
        );
    }

    public function execute( array $arguments ) {
        Link_Whisper_Store::require_access();
        $this->validate_required( $arguments, array( 'rule_id' ) );
        $id    = $this->parse_required_id( $arguments['rule_id'], 'rule_id' );
        $rule  = Link_Whisper_Store::require_rules( array( $id ) )[ $id ];
        $links = Link_Whisper_Store::links( $id );
        $shown = array_slice( $links, 0, self::MAX_LINKS );
        return array(
            'rule'    => Link_Whisper_Store::view( $rule, count( $links ), Link_Whisper_Store::waiting_count( $id ) ),
            'links'   => array_map( array( self::class, 'link' ), $shown ),
            'partial' => count( $links ) > count( $shown ) ? sprintf( 'The rule has %d links; the first %d are listed.', count( $links ), count( $shown ) ) : null,
        );
    }

    private static function link( object $link ): array {
        $kind = 'term' === ( $link->post_type ?? '' ) ? 'term' : 'post';
        $id   = (int) ( $link->post_id ?? 0 );
        $row  = array(
            'kind'   => $kind,
            'id'     => $id,
            'type'   => null,
            'title'  => null,
            'status' => null,
            'anchor' => null,
        );
        if ( 'term' === $kind ) {
            $term = \get_term( $id );
            if ( is_object( $term ) && ! \is_wp_error( $term ) ) {
                $row['type']  = (string) $term->taxonomy;
                $row['title'] = (string) $term->name;
            }
            $row['anchor'] = (string) ( $link->anchor ?? '' );
            return $row;
        }
        $post = \get_post( $id );
        if ( is_object( $post ) && \current_user_can( 'read_post', $id ) ) {
            $row['type']   = $post->post_type;
            $row['title']  = html_entity_decode( \get_the_title( $post ), ENT_QUOTES, 'UTF-8' );
            $row['status'] = $post->post_status;
            $row['anchor'] = (string) ( $link->anchor ?? '' );
        }
        return $row;
    }
}
