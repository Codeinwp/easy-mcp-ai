<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Oxygen_Classic_Adapter extends Layout_Adapter {

    const JSON_KEY = '_ct_builder_json';

    const SHORTCODES_KEY = '_ct_builder_shortcodes';

    const TESTED_VERSIONS = array( '4.9.8' );

    const SAVE_FUNCTIONS = array( 'ct_base64_encode_decode_tree', 'components_json_to_shortcodes', 'oxy_update_post_meta', 'oxygen_vsb_cache_page_css', 'oxygen_vsb_current_user_can_access' );

    const EDIT_ONLY = 'edit_only';

    const FIELDS = array(
        'ct_headline'    => array( self::CONTENT ),
        'ct_text_block'  => array( self::CONTENT ),
        'ct_span'        => array( self::CONTENT ),
        'oxy_rich_text'  => array( self::CONTENT ),
        'ct_link_text'   => array( self::CONTENT, self::URL, self::TARGET ),
        'ct_link_button' => array( self::CONTENT, self::URL, self::TARGET ),
        'ct_link'        => array( self::URL, self::TARGET ),
        'ct_image'       => array(
            array(
                'name'  => 'attachment_id',
                'kind'  => 'image',
                'label' => 'Image',
            ),
            array(
                'name'  => 'alt',
                'kind'  => 'text',
                'label' => 'Alt text',
            ),
        ),
    );

    const CONTENT = array(
        'name'  => 'ct_content',
        'kind'  => 'html',
        'label' => 'Text',
    );

    const URL = array(
        'name'  => 'url',
        'kind'  => 'link',
        'label' => 'URL',
    );

    const TARGET = array(
        'name'    => 'target',
        'kind'    => 'select',
        'label'   => 'Target',
        'options' => array( '', '_self', '_blank', '_parent', '_top' ),
    );

    const CODE_TYPES = array( 'ct_code_block', 'ct_shortcode', 'ct_nestable_shortcode', 'ct_widget', 'ct_video' );

    public function id(): string {
        return 'oxygen_classic';
    }

    public function label(): string {
        return 'Oxygen Classic';
    }

    public function is_present(): bool {
        return Builder_Presence::of( $this->id() );
    }

    public function version(): string {
        return defined( 'CT_VERSION' ) ? (string) constant( 'CT_VERSION' ) : '';
    }

    public function owns( object $post ): bool {
        $tree = $this->stored_tree( (int) $post->ID );
        return null !== $tree && array() !== $tree['children'];
    }

    public function renders_post_content( object $post ): bool {
        unset( $post );
        return false;
    }

    public function layout_meta_keys(): array {
        return array( self::JSON_KEY, self::SHORTCODES_KEY );
    }

    public function source( object $post ): string {
        $raw = get_post_meta( $post->ID, self::JSON_KEY, true );
        return is_string( $raw ) ? $raw : '';
    }

    public function nodes( object $post ): array {
        $tree = $this->stored_tree( (int) $post->ID );
        if ( null === $tree ) {
            throw new \RuntimeException( sprintf( 'The Oxygen Classic layout of post %d cannot be read.', (int) $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $this->build( $tree['children'] );
    }

    public function element_types(): array {
        $types = array();
        foreach ( $this->registry() as $tag => $name ) {
            $entry = array(
                'type'     => $tag,
                'label'    => $name,
                'category' => '',
            );
            if ( in_array( $tag, self::CODE_TYPES, true ) ) {
                $entry['code'] = true;
            }
            $types[] = $entry;
        }
        return $types;
    }

    public function element_fields( string $type ): ?array {
        return self::FIELDS[ $type ] ?? null;
    }

    public function writes_here(): bool {
        return null === $this->version_refusal( self::TESTED_VERSIONS );
    }

    public function edit_refusal( object $post ): ?string {
        if ( ! $this->is_present() ) {
            return 'Oxygen Classic is not active, so this layout can be read but not saved.';
        }
        $refusal = $this->version_refusal( self::TESTED_VERSIONS );
        if ( null !== $refusal ) {
            return $refusal;
        }
        $missing = array_values( array_filter( self::SAVE_FUNCTIONS, static function ( string $name ): bool {
            return ! function_exists( $name );
        } ) );
        if ( ! class_exists( 'Oxygen_Revisions', false ) ) {
            $missing[] = 'Oxygen_Revisions';
        }
        if ( array() !== $missing ) {
            return sprintf( 'Oxygen Classic\'s save is not all here (%s is missing), so this layout can be read but not saved.', implode( ', ', $missing ) );
        }
        return $this->access_refusal( $post );
    }

    public function access_refusal( object $post ): ?string {
        if ( ! function_exists( 'oxygen_vsb_current_user_can_access' ) ) {
            return null;
        }
        if ( ! oxygen_vsb_current_user_can_access() ) {
            return 'Oxygen Classic does not let this account use its builder (Oxygen › Roles Manager gives this role, or this user, no access).';
        }
        if ( self::EDIT_ONLY === ( function_exists( 'oxygen_vsb_get_user_edit_mode' ) ? oxygen_vsb_get_user_edit_mode() : '' ) && 'true' === get_post_meta( (int) $post->ID, '_oxygen_lock_post_edit_mode', true ) ) {
            return 'This post is locked in Oxygen\'s edit mode, which keeps Edit Only users out of it (the "Lock Post In Edit Mode" box on its edit screen).';
        }
        return null;
    }

    public function edit( object $post, array $ops, bool $dry_run, ?callable $fence = null ): array {
        $post_id = (int) $post->ID;
        $refusal = $this->edit_refusal( $post );
        if ( null !== $refusal ) {
            throw self::refusal( array( $refusal ) );
        }
        $original = $this->stored_tree( $post_id );
        if ( null === $original ) {
            throw self::refusal( array( sprintf( 'Post %d has no Oxygen Classic layout to edit.', $post_id ) ) );
        }
        $plan = ( new Oxygen_Classic_Editor( array( $this, 'element_fields' ), current_user_can( 'unfiltered_html' ) ) )->plan( $original, $ops );
        if ( array() !== $plan['errors'] ) {
            throw self::refusal( $plan['errors'] );
        }
        $json = wp_json_encode( $plan['tree'], JSON_UNESCAPED_UNICODE );
        if ( false === $json ) {
            throw self::refusal( array( 'The edited layout cannot be stored as JSON (a value is not valid UTF-8), so nothing was saved.' ) );
        }

        $warnings = array();
        $editing  = self::editing_user( $post_id );
        if ( null !== $editing ) {
            $open = sprintf( '%s has post %d open in an editor; their next save there may replace this change.', $editing, $post_id );
            if ( ! $dry_run ) {
                throw self::refusal( array( $open . ' Try again once they close it.' ) );
            }
            $warnings[] = $open;
        }

        $changed = $plan['tree'] !== $original;
        if ( $dry_run || ! $changed ) {
            return array(
                'changed'  => $changed,
                'saved'    => false,
                'results'  => Text_Replacement::shown( $plan['results'], $plan['results'] ),
                'warnings' => $warnings,
            );
        }

        if ( null !== $fence ) {
            $fence();
        }
        wp_cache_delete( $post_id, 'post_meta' );
        if ( $this->stored_tree( $post_id ) !== $original ) {
            throw new \RuntimeException( sprintf( 'The layout of post %d changed while this edit was being prepared, so nothing was saved. Read it again%s and redo the edit.', $post_id, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? ' with wp_get_page_layout' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $before = $this->stored_rows( $post_id );
        try {
            $shortcodes = $this->save( $post_id, $plan['tree'], $json );
        } catch ( \Throwable $e ) {
            $left = $this->put_back( $post_id, $before );
            if ( null === $left ) {
                throw $e;
            }
            throw new \RuntimeException( sprintf( 'Saving the layout of post %d failed (%s), and %s', $post_id, $e->getMessage(), $left ), 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        wp_cache_delete( $post_id, 'post_meta' );
        $unstored = array();
        if ( $this->stored_tree( $post_id ) !== $plan['tree'] ) {
            $unstored[] = self::JSON_KEY;
        }
        if ( get_post_meta( $post_id, self::SHORTCODES_KEY, true ) !== wp_unslash( $shortcodes ) ) {
            $unstored[] = self::SHORTCODES_KEY;
        }
        if ( array() !== $unstored ) {
            $left = $this->put_back( $post_id, $before );
            throw new \RuntimeException( sprintf( 'Oxygen Classic did not store the edit of post %d as planned, so something changed the write of %s (a plugin filter or a database error). %s', $post_id, implode( ' and ', $unstored ), null === $left ? 'Both layout rows were put back as they were, so the page is unchanged.' : ucfirst( $left ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'changed'  => true,
            'saved'    => true,
            'results'  => Text_Replacement::shown( $plan['results'], $plan['results'] ),
            'warnings' => $warnings,
        );
    }

    public function restore_layout( object $post, int $revision_id, ?callable $still_held = null ): ?array {
        unset( $post, $revision_id, $still_held );
        return array(
            'restored' => false,
            'changed'  => false,
            'note'     => 'Oxygen Classic keeps its layouts in its own revision history, not in WordPress revisions, so the page keeps showing its current Oxygen layout; WordPress restored the title, content and excerpt. Classic\'s own revisions are restored from its builder.',
        );
    }

    protected function stored_tree( int $post_id ): ?array {
        $raw  = get_post_meta( $post_id, self::JSON_KEY, true );
        $tree = is_string( $raw ) && '' !== $raw ? json_decode( $raw, true ) : null;
        if ( ! is_array( $tree ) || ! isset( $tree['children'] ) || ! is_array( $tree['children'] ) ) {
            return null;
        }
        $tree['children'] = array_values( $tree['children'] );
        return $tree;
    }

    private function stored_rows( int $post_id ): array {
        $rows = array();
        foreach ( array( self::SHORTCODES_KEY, self::JSON_KEY ) as $key ) {
            $rows[ $key ] = metadata_exists( 'post', $post_id, $key ) ? (string) get_post_meta( $post_id, $key, true ) : null;
        }
        return $rows;
    }

    private function put_back( int $post_id, array $rows ): ?string {
        foreach ( $rows as $key => $value ) {
            try {
                if ( null === $value ) {
                    delete_post_meta( $post_id, $key );
                } else {
                    update_post_meta( $post_id, $key, wp_slash( $value ) );
                }
            } catch ( \Throwable $e ) {
                unset( $e );
            }
        }
        wp_cache_delete( $post_id, 'post_meta' );
        $css = null;
        if ( function_exists( 'oxygen_vsb_cache_page_css' ) ) {
            try {
                $css = oxygen_vsb_cache_page_css( $post_id );
            } catch ( \Throwable $e ) {
                $css = false;
            }
        }
        try {
            $held = $this->stored_rows( $post_id ) === $rows;
        } catch ( \Throwable $e ) {
            $held = false;
        }
        if ( ! $held ) {
            return 'putting the layout rows back failed too, so they may disagree: open the post in Oxygen and save it.';
        }
        if ( false === $css ) {
            return 'both layout rows were put back as they were, but Oxygen did not rebuild the page\'s CSS file from them: open the post in Oxygen and save it.';
        }
        return null;
    }

    protected function save( int $post_id, array $tree, string $json ): string {
        $for_shortcodes             = $tree;
        $for_shortcodes['children'] = ct_base64_encode_decode_tree( $tree['children'] );
        $shortcodes                 = components_json_to_shortcodes( (string) wp_json_encode( $for_shortcodes ) );

        \Oxygen_Revisions::create_revision( $post_id );
        oxy_update_post_meta( $post_id, 'ct_builder_shortcodes', $shortcodes );
        oxy_update_post_meta( $post_id, 'ct_builder_json', addslashes( $json ) );
        do_action( 'save_post', $post_id, get_post( $post_id ), true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core's hook, fired as Classic's save fires it.
        oxygen_vsb_cache_page_css( $post_id );
        return (string) $shortcodes;
    }

    private function registry(): array {
        $names = array();
        foreach ( (array) ( $GLOBALS['oxygen_vsb_components'] ?? array() ) as $component ) {
            $options = is_object( $component ) && isset( $component->options ) && is_array( $component->options ) ? $component->options : array();
            if ( isset( $options['tag'] ) && is_string( $options['tag'] ) ) {
                $names[ $options['tag'] ] = isset( $options['name'] ) && is_string( $options['name'] ) ? $options['name'] : $options['tag'];
            }
        }
        return $names;
    }

    private function build( $elements ): array {
        $nodes    = array();
        $registry = $this->registry();
        foreach ( is_array( $elements ) ? $elements : array() as $element ) {
            if ( ! is_array( $element ) || ! isset( $element['id'] ) || ! is_scalar( $element['id'] ) ) {
                continue;
            }
            $type    = isset( $element['name'] ) && is_string( $element['name'] ) ? $element['name'] : '';
            $options = isset( $element['options'] ) && is_array( $element['options'] ) ? $element['options'] : array();
            $url     = Oxygen_Classic_Editor::value_of( $options, 'url' );
            $nodes[] = self::node(
                array(
                    'address'  => (string) $element['id'],
                    'type'     => $type,
                    'label'    => isset( $options['nicename'] ) && is_string( $options['nicename'] ) ? $options['nicename'] : ( $registry[ $type ] ?? $type ),
                    'text'     => self::excerpt( $options['ct_content'] ?? null ),
                    'image'    => 'ct_image' === $type ? self::image( $options ) : null,
                    'link'     => is_string( $url ) && '' !== $url ? $url : null,
                    'settings' => $options,
                    'flags'    => in_array( $type, self::CODE_TYPES, true ) ? array( 'code' ) : array(),
                    'children' => $this->build( $element['children'] ?? array() ),
                )
            );
        }
        return $nodes;
    }

    private static function image( array $options ): ?array {
        $id  = Oxygen_Classic_Editor::value_of( $options, 'attachment_id' );
        $src = Oxygen_Classic_Editor::value_of( $options, 'src' );
        if ( '2' === (string) Oxygen_Classic_Editor::value_of( $options, 'image_type' ) && is_numeric( $id ) && (int) $id > 0 ) {
            return array( 'id' => (int) $id );
        }
        return is_string( $src ) && '' !== $src ? array( 'url' => $src ) : null;
    }
}
