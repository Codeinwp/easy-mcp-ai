<?php

namespace Easy_MCP_AI\Tools\TranslatePress;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;
use Easy_MCP_AI\TranslatePress\TranslatePress_Store;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Strings extends Base_Tool {

    public function get_name() {
        return 'wp_translatepress_list_strings';
    }

    public function get_description() {
        return 'Lists TranslatePress strings with their translations. Required: `type`: content (text of pages and posts, which TranslatePress records when a page is viewed in a translation language) or interface (theme and plugin strings). Optional: `language_code` (one translation language; default all of them), `search` (text in the original or a translation; in double quotes for an exact match), `status` (untranslated, machine_translated or reviewed, in any listed language), `domain` (interface only, e.g. a theme\'s text domain), `post_id` (content only: the strings of that post\'s title and content), `page` and `per_page` (default 20, at most 100). Each string has `original_id`, `original`, for interface strings `plural_original`, `domain` and `context`, and `translations` by language code, each { translation, status } where status is untranslated, machine_translated, reviewed, similar_translated, language_file or not_stored (no row yet: saving creates it), with `plurals` for a plural string.' . ( Post_Type_Tool_Hint::may_describe( 'wp_translatepress_update_translations' ) ? ' Send `original_id` to wp_translatepress_update_translations.' : '' ) . ' Returns { type, default_language, translation_languages, total, strings, page, per_page, total_pages }.';
    }

    public function get_category() {
        return 'translatepress';
    }

    public function get_required_capability() {
        return TranslatePress_Store::capability();
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'type'          => array(
                    'type'        => 'string',
                    'enum'        => TranslatePress_Store::TYPES,
                    'description' => 'content (text of pages and posts) or interface (theme and plugin strings).',
                ),
                'language_code' => array(
                    'type'        => 'string',
                    'description' => 'One translation language, e.g. de_DE. Default: every translation language.',
                ),
                'search'        => array(
                    'type'        => 'string',
                    'description' => 'Only strings whose original or translation contains this text; in double quotes for an exact match.',
                ),
                'status'        => array(
                    'type'        => 'string',
                    'enum'        => TranslatePress_Store::STATUS_FILTERS,
                    'description' => 'Only strings with this status in a listed language. untranslated includes strings with no row yet.',
                ),
                'domain'        => array(
                    'type'        => 'string',
                    'description' => 'Interface strings only: the text domain, exactly.',
                ),
                'post_id'       => array(
                    'type'        => 'integer',
                    'description' => 'Content strings only: the strings TranslatePress links to this post (its title and content).',
                ),
                'page'          => array(
                    'type'        => 'integer',
                    'description' => 'Page number, from 1.',
                ),
                'per_page'      => array(
                    'type'        => 'integer',
                    'description' => 'Strings per page, 1 to 100 (default 20).',
                ),
            ),
            'required'   => array( 'type' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'type' ) );
        TranslatePress_Store::require_translatepress();
        $type     = TranslatePress_Store::require_type( $arguments['type'] );
        $language = isset( $arguments['language_code'] ) && '' !== $arguments['language_code'] ? TranslatePress_Store::require_language( $arguments['language_code'] ) : null;
        $filters  = array(
            'search'   => isset( $arguments['search'] ) ? (string) $arguments['search'] : '',
            'statuses' => isset( $arguments['status'] ) && '' !== $arguments['status'] ? array( (string) $arguments['status'] ) : array(),
            'domain'   => isset( $arguments['domain'] ) ? (string) $arguments['domain'] : '',
            'post_id'  => 0,
        );
        if ( isset( $arguments['post_id'] ) ) {
            $post_id = TranslatePress_Store::positive_id( $arguments['post_id'] );
            if ( null === $post_id ) {
                throw new \InvalidArgumentException( 'post_id must be a post ID, a whole number from 1. Leave it out to list every string.' );
            }
            $filters['post_id'] = $post_id;
        }
        if ( 'content' === $type && '' !== $filters['domain'] ) {
            throw new \InvalidArgumentException( '`domain` filters interface strings; page content has no text domain. Use `post_id` to narrow page content.' );
        }
        if ( 'interface' === $type && 0 !== $filters['post_id'] ) {
            throw new \InvalidArgumentException( '`post_id` filters page content; interface strings belong to no post. Use `domain` to narrow interface strings.' );
        }
        if ( 0 !== $filters['post_id'] && ( null === get_post( $filters['post_id'] ) || ! current_user_can( 'read_post', $filters['post_id'] ) ) ) {
            throw new \InvalidArgumentException( sprintf( 'post_id %d names no post you can read.', $filters['post_id'] ) );
        }
        $page      = max( 1, isset( $arguments['page'] ) ? (int) $arguments['page'] : 1 );
        $per_page  = min( 100, max( 1, isset( $arguments['per_page'] ) ? (int) $arguments['per_page'] : 20 ) );
        $found     = TranslatePress_Store::strings( $type, $language, $filters, $page, $per_page );
        $languages = TranslatePress_Store::languages();
        return array(
            'type'                  => $type,
            'default_language'      => $languages['default'],
            'translation_languages' => $languages['translation_languages'],
            'total'                 => $found['total'],
            'strings'               => $found['strings'],
            'page'                  => $page,
            'per_page'              => $per_page,
            'total_pages'           => (int) ceil( $found['total'] / $per_page ),
        );
    }
}
