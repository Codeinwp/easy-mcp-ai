<?php

namespace Easy_MCP_AI\Tools\Translations;

use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Multilingual\Translation_Read;
use Easy_MCP_AI\Multilingual\Translation_Registry;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Translations extends Base_Tool {

    public function get_name() {
        return 'wp_get_translations';
    }

    public function get_description() {
        return 'Gets a post\'s language and its translation group in the site\'s multilingual plugin (WPML or Polylang): every translation with its ID, title and status, and the site languages that have no translation yet. Works for posts, pages and translated custom post types. Required: `post_id`. Returns { post_id, post_type, language, translations: [{ lang, id, title, status }], missing_languages }. Translations this account cannot read are left out.' . ( Translation_Read::term_properties() ? ' For a category, tag or other term send `term_id` and `taxonomy` instead of `post_id`: returns { term_id, taxonomy, language, translations: [{ lang, id, name, slug }], missing_languages }.' : '' );
    }

    public function get_category() {
        return 'translations';
    }

    public function get_required_capability() {
        return 'edit_posts';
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
        $schema = array(
            'type'       => 'object',
            'properties' => array(
                'post_id' => array(
                    'type'        => 'integer',
                    'description' => 'ID of the post, page or custom post type item.',
                ),
            ),
        );
        if ( ! Translation_Read::term_properties() ) {
            $schema['required'] = array( 'post_id' );
            return $schema;
        }
        $schema['properties']['term_id']  = array(
            'type'        => 'integer',
            'description' => 'ID of a term, instead of post_id. Needs taxonomy.',
        );
        $schema['properties']['taxonomy'] = array(
            'type'        => 'string',
            'description' => 'With term_id: the term\'s taxonomy slug (e.g. category, post_tag).',
        );
        return $schema;
    }

    public function execute( array $arguments ) {
        if ( isset( $arguments['term_id'] ) || isset( $arguments['taxonomy'] ) ) {
            return $this->of_term( $arguments );
        }
        $this->validate_required( $arguments, array( 'post_id' ) );
        $post_id = $this->parse_required_id( $arguments['post_id'], 'post_id' );
        $adapter = Translation_Registry::require_active();
        $post = get_post( $post_id );
        if ( ! is_object( $post ) || ! current_user_can( 'read_post', $post_id ) ) {
            throw new \InvalidArgumentException( sprintf( 'There is no post with ID %d that this account can read.', $post_id ) );
        }
        if ( ! $adapter->is_translated_type( (string) $post->post_type ) ) {
            throw new \InvalidArgumentException( sprintf( '%1$s does not translate the post type "%2$s".', $adapter->label(), $post->post_type ) );
        }
        $group = Translation_Read::readable( $adapter->translations_of( $post_id ) );
        $rows  = array();
        foreach ( $group as $code => $id ) {
            $translation = get_post( $id );
            $rows[]      = array(
                'lang'   => (string) $code,
                'id'     => $id,
                'title'  => is_object( $translation ) ? (string) $translation->post_title : '',
                'status' => is_object( $translation ) ? (string) $translation->post_status : '',
            );
        }
        return array(
            'post_id'           => $post_id,
            'post_type'         => (string) $post->post_type,
            'language'          => $adapter->language_of( $post_id ),
            'translations'      => $rows,
            'missing_languages' => array_values( array_diff( $adapter->codes(), array_keys( $adapter->translations_of( $post_id ) ) ) ),
        );
    }

    private function of_term( array $arguments ): array {
        if ( isset( $arguments['post_id'] ) ) {
            throw new \InvalidArgumentException( 'Send post_id, or term_id with taxonomy, not both.' );
        }
        $this->validate_required( $arguments, array( 'term_id', 'taxonomy' ) );
        $term_id  = $this->parse_required_id( $arguments['term_id'], 'term_id' );
        $taxonomy = $this->validate_rest_route_segment( $arguments['taxonomy'], 'taxonomy' );
        $adapter  = Translation_Registry::require_active();
        $tax_obj  = get_taxonomy( $taxonomy );
        if ( ! $tax_obj || ! $adapter->is_translated_taxonomy( $taxonomy ) ) {
            throw new \InvalidArgumentException( Refusal_Text::fit( '%1$s does not translate the taxonomy "%2$s".', array( $adapter->label(), $taxonomy ), 1 ) );
        }
        if ( ! current_user_can( $tax_obj->cap->assign_terms ) ) {
            throw new \RuntimeException( sprintf( 'Insufficient capability for taxonomy %s.', $taxonomy ) );
        }
        $this->refuse_other_taxonomy( $term_id, $taxonomy, 'get' );
        $read = get_term( $term_id, $taxonomy );
        if ( ! is_object( $read ) || is_wp_error( $read ) ) {
            throw new \InvalidArgumentException( sprintf( 'There is no term with ID %1$d in %2$s.', $term_id, $taxonomy ) );
        }
        $fields = Translation_Read::term_fields_for( $term_id, $taxonomy );
        $rows   = array();
        foreach ( $fields['translations'] ?? array() as $code => $id ) {
            $term   = get_term( $id, $taxonomy );
            $found  = is_object( $term ) && ! is_wp_error( $term );
            $rows[] = array(
                'lang' => (string) $code,
                'id'   => $id,
                'name' => $found ? (string) $term->name : '',
                'slug' => $found ? (string) $term->slug : '',
            );
        }
        return array(
            'term_id'           => $term_id,
            'taxonomy'          => $taxonomy,
            'language'          => $fields['language'] ?? null,
            'translations'      => $rows,
            'missing_languages' => array_values( array_diff( $adapter->codes(), array_column( $rows, 'lang' ) ) ),
        );
    }
}
