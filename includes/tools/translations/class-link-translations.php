<?php

namespace Easy_MCP_AI\Tools\Translations;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Multilingual\Post_Subject;
use Easy_MCP_AI\Multilingual\Term_Subject;
use Easy_MCP_AI\Multilingual\Translation_Adapter;
use Easy_MCP_AI\Multilingual\Translation_Read;
use Easy_MCP_AI\Multilingual\Translation_Registry;
use Easy_MCP_AI\Multilingual\Translation_Subject;
use Easy_MCP_AI\Multilingual\Translation_Write;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Link_Translations extends Base_Tool {

    public function get_name() {
        return 'wp_link_translations';
    }

    public function get_description() {
        return 'Links existing posts as translations of each other in the site\'s multilingual plugin (WPML or Polylang). Required: `translations`, the whole group as { language code: post ID }, e.g. { "en": 12, "de": 48 }. Each post takes the language it is listed under; all must be of one post type that the plugin translates, and this account must be able to edit each. A post that was linked with one of them and is not listed is unlinked and named in `unlinked`; if the plugin keeps it in the group, the call is an error naming it. To create a new translation, use wp_create_post (or wp_create_page, wp_create_cpt_item) with `lang` and `translation_of` instead.' . ( Translation_Read::term_properties() ? ' To link terms (categories, tags or a custom taxonomy), send `taxonomy`: the IDs are then terms of it, under the same rules.' : '' ) . ' Returns { post_type (or taxonomy), translations, unlinked, changed }; changed is false when they were already linked exactly so.';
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
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        $properties = array(
            'translations' => array(
                'type'        => 'object',
                'description' => 'The whole translation group as { language code: post ID }, e.g. { "en": 12, "de": 48 }. Codes are those wp_list_languages returns.',
            ),
        );
        if ( Translation_Read::term_properties() ) {
            $properties['taxonomy'] = array(
                'type'        => 'string',
                'description' => 'Link terms instead of posts: the slug of the taxonomy the IDs in `translations` belong to (e.g. category, post_tag).',
            );
        }
        return array(
            'type'       => 'object',
            'properties' => $properties,
            'required'   => array( 'translations' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $lock = Translation_Write::lock();
        try {
            $sent = is_string( $arguments['translations'] ?? null ) ? json_decode( (string) $arguments['translations'], true ) : ( $arguments['translations'] ?? array() );
            $this->subject( Translation_Registry::require_active(), $arguments )->forget( array_values( array_filter( array_map( 'intval', is_array( $sent ) ? $sent : array() ) ) ) );
            return $this->link( $arguments, $lock );
        } finally {
            Option_Lock::release( Translation_Write::LOCK, $lock );
        }
    }

    private function link( array $arguments, string &$lock ): array {
        list( $adapter, $subject, $group, $before ) = $this->plan( $arguments );
        $unlinked = array();
        foreach ( $before as $members ) {
            foreach ( $members as $id ) {
                if ( ! in_array( $id, $group, true ) ) {
                    $unlinked[] = $id;
                }
            }
        }
        $unlinked = array_values( array_unique( $unlinked ) );
        $changed  = array() !== $unlinked || ! $this->already_linked( $subject, $group );
        if ( $changed ) {
            $kept = Translation_Write::keep( $lock, $cause );
            if ( '' === $kept ) {
                throw new \RuntimeException( sprintf( 'The group was not changed: %s. Call again.', $cause ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $lock = $kept;
            $subject->assign( $group );
            $overlap = Translation_Write::overlap( $lock );
            if ( null !== $overlap ) {
                throw Detailed_Runtime_Error::fitted( 'The group was written, but ' . $overlap ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( ! $this->already_linked( $subject, $group ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( '%1$s did not record the group %2$s. Check the %3$ss\' languages in %1$s before trying again.', $adapter->label(), (string) wp_json_encode( (object) $group ), $subject->noun() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $this->require_unlinked( $adapter, $subject, $group, $unlinked );
        ksort( $group );
        sort( $unlinked );
        return array(
            $subject instanceof Term_Subject ? 'taxonomy' : 'post_type' => $subject->type(),
            'translations' => $group,
            'unlinked'     => $unlinked,
            'changed'      => $changed,
        );
    }

    private function plan( array $arguments ): array {
        $this->validate_required( $arguments, array( 'translations' ) );
        $adapter = Translation_Registry::require_active();
        $subject = $this->subject( $adapter, $arguments );
        $group   = $this->group_of( $adapter, $subject, $arguments['translations'] );
        $subject = $this->of_their_type( $adapter, $subject, $group );
        $before  = array();
        $touched = array_values( $group );
        foreach ( $group as $code => $id ) {
            $refusal = $adapter->refusal( $code ) ?? Translation_Write::fixed( $subject, $id, $subject->language_of( $id ), $code );
            if ( null !== $refusal ) {
                throw new \InvalidArgumentException( $refusal . ' Nothing was changed.' );
            }
            $before[ $id ] = $subject->translations_of( $id );
            $touched       = array_merge( $touched, array_values( $before[ $id ] ) );
        }
        Translation_Write::require_editable( $subject, $touched );
        return array( $adapter, $subject, $group, $before );
    }

    private function subject( Translation_Adapter $adapter, array $arguments ): Translation_Subject {
        $taxonomy = $arguments['taxonomy'] ?? '';
        if ( '' === $taxonomy ) {
            return new Post_Subject( $adapter, '' );
        }
        $taxonomy = $this->validate_rest_route_segment( $taxonomy, 'taxonomy' );
        if ( ! get_taxonomy( $taxonomy ) ) {
            throw new \InvalidArgumentException( Refusal_Text::fit( 'There is no taxonomy "%s" on this site. Nothing was changed.', array( $taxonomy ), 0 ) );
        }
        return new Term_Subject( $adapter, $taxonomy );
    }

    private function group_of( Translation_Adapter $adapter, Translation_Subject $subject, $value ): array {
        $noun = $subject->noun();
        if ( is_string( $value ) ) {
            $decoded = json_decode( $value, true );
            $value   = is_array( $decoded ) ? $decoded : $value;
        }
        if ( ! is_array( $value ) || array() === $value ) {
            throw new \InvalidArgumentException( sprintf( 'translations must be an object of language codes to %s IDs, e.g. { "en": 12, "de": 48 }. Nothing was changed.', $noun ) );
        }
        $group = array();
        foreach ( $value as $code => $member ) {
            $code = Translation_Write::code( $adapter, (string) $code );
            $id   = $this->parse_required_id( $member, 'translations.' . $code );
            if ( in_array( $id, $group, true ) ) {
                throw new \InvalidArgumentException( sprintf( '%1$s %2$d is listed under two languages; a %3$s has one language. Nothing was changed.', ucfirst( $noun ), $id, $noun ) );
            }
            $group[ $code ] = $id;
        }
        return $group;
    }

    private function of_their_type( Translation_Adapter $adapter, Translation_Subject $subject, array $group ): Translation_Subject {
        $noun = $subject->noun();
        $type = $subject->type();
        foreach ( $group as $id ) {
            $own = $subject->type_of( $id );
            if ( null === $own ) {
                throw new \InvalidArgumentException( ucfirst( $subject->missing( $id ) ) . '. Nothing was changed.' );
            }
            if ( '' !== $type && $own !== $type ) {
                throw new \InvalidArgumentException( sprintf( '%1$s %2$d is a %3$s and the others are %4$s: translations are of one %5$s. Nothing was changed.', ucfirst( $noun ), $id, $own, $type, $subject->kind() ) );
            }
            $type = $own;
        }
        $subject = $subject->of_type( $type );
        if ( ! $subject->is_translated() ) {
            throw new \InvalidArgumentException( sprintf( '%1$s does not translate the %2$s "%3$s". Nothing was changed.', $adapter->label(), $subject->kind(), $type ) );
        }
        return $subject;
    }

    private function require_unlinked( Translation_Adapter $adapter, Translation_Subject $subject, array $group, array $unlinked ): void {
        if ( array() === $unlinked ) {
            return;
        }
        $kept = array();
        $noun = $subject->noun();
        foreach ( $unlinked as $id ) {
            $reads = $subject->translations_of( $id );
            if ( array() !== array_intersect( array_diff( $reads, array( $id ) ), $group ) ) {
                $kept[] = sprintf( '%1$s %2$d still reads %3$s', $noun, $id, (string) wp_json_encode( (object) $reads ) );
            }
        }
        if ( array() !== $kept ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'The group %1$s was saved, but %2$s did not unlink every %4$s left out of it: %3$s. Removing such a %4$s\'s translations in %2$s\'s editor can unlink the others too, so check the group there and send this call again afterwards.', (string) wp_json_encode( (object) $group ), $adapter->label(), implode( '; ', $kept ), $noun ) );
        }
    }

    private function already_linked( Translation_Subject $subject, array $group ): bool {
        foreach ( $group as $code => $id ) {
            if ( $subject->language_of( $id ) !== $code || ! Translation_Write::same_group( $subject->translations_of( $id ), $group ) ) {
                return false;
            }
        }
        return true;
    }
}
