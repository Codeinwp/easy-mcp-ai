<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Shortcode_Adapter extends Layout_Adapter {

    const BRACKET = '/\\[|\\\\u005b|&#0*91(?![0-9])|&#x0*5b(?![0-9a-f])|&(?:lbrack|lsqb);|%5b/i';

    private $save_filter;

    public function __construct( ?callable $save_filter = null ) {
        $this->save_filter = $save_filter ?? array( __CLASS__, 'saved_content' );
    }

    public static function saved_content( string $content ): string {
        $filtered = apply_filters( 'pre_post_content', wp_slash( $content ) );
        return wp_unslash( (string) apply_filters( 'content_save_pre', $filtered ) );
    }

    abstract public function tested_versions(): array;

    abstract public function encode_attribute( string $tag, string $name, array $spec, string $value ): string;

    abstract public function link_attributes( string $tag, string $field, array $spec, array $decoded, string $url, ?bool $new_tab, ?bool $nofollow, array $fields );

    abstract public function field_kinds(): array;

    public function encode_content( string $tag, string $value ): string {
        unset( $tag );
        return str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), $value );
    }

    public function ops(): array {
        return Shortcode_Editor::OPS;
    }

    public function writes_code( string $tag ): bool {
        unset( $tag );
        return false;
    }

    public function is_unwritten_code( string $tag ): bool {
        return in_array( $tag, $this->code_tags(), true ) && ! $this->writes_code( $tag );
    }

    public function element_refusal( string $tag ): ?string {
        if ( $this->is_unwritten_code( $tag ) ) {
            return 'it holds code (HTML or script), which these operations do not write; change it in the builder.';
        }
        return null;
    }

    public function element_access_refusal( string $tag ): ?string {
        unset( $tag );
        return null;
    }

    public function layout_refusal( array $item, string $role ): ?string {
        unset( $item, $role );
        return null;
    }

    public function op_refusal( string $op, string $type ): ?string {
        unset( $op, $type );
        return null;
    }

    public function structure_access_refusal( string $op, string $tag ): ?string {
        unset( $op, $tag );
        return null;
    }

    public function value_refusal( string $tag, string $name, string $value ): ?string {
        unset( $tag, $name, $value );
        return null;
    }

    public function field_warning( array $item, string $field ): ?string {
        unset( $item, $field );
        return null;
    }

    public function field_refusal( array $item, string $field ): ?string {
        unset( $item, $field );
        return null;
    }

    public function image_attributes( string $tag, string $field, array $spec, array $media ): array {
        unset( $tag, $spec );
        return array( $field => (string) $media['id'] );
    }

    public function registers( string $tag ): bool {
        return shortcode_exists( $tag );
    }

    public function structure_rules(): ?Structure_Rules {
        return null;
    }

    public function masked( string $source ): string {
        return $this->mask( $source );
    }

    public function link_view( string $tag, string $field, array $decoded ) {
        unset( $tag );
        return $decoded[ $field ] ?? null;
    }

    public function content_holds_layout( object $post ): bool {
        if ( ! parent::content_holds_layout( $post ) ) {
            return false;
        }
        return 0 !== preg_match( self::BRACKET, $this->source( $post ) );
    }

    public function layout_items( string $source ): array {
        return Shortcode_Tree::parse( $this->mask( $source ), $this->tags() );
    }

    protected function mask( string $source ): string {
        return $source;
    }

    public function element_roles( string $tag ): array {
        return $this->roles( $tag );
    }

    public function decoded_atts( string $tag, array $atts ): array {
        return $this->decode_atts( $tag, $atts );
    }

    public function decoded_content( string $tag, string $content ): string {
        return $this->decode_content( $tag, $content );
    }

    public function writes_here(): bool {
        return null === $this->version_refusal( $this->tested_versions() );
    }

    public function edit_refusal( object $post ): ?string {
        if ( ! $this->is_present() ) {
            return sprintf( '%s is not active, so this layout can be read but not saved.', $this->label() );
        }
        return $this->version_refusal( $this->tested_versions() ) ?? $this->access_refusal( $post );
    }

    public function edit( object $post, array $ops, bool $dry_run, ?callable $fence = null ): array {
        $post_id = (int) $post->ID;
        $refusal = $this->edit_refusal( $post );
        if ( null !== $refusal ) {
            throw self::refusal( array( $refusal ) );
        }
        $original   = (string) $post->post_content;
        $unfiltered = current_user_can( 'unfiltered_html' );
        $editor     = new Shortcode_Editor( $this, array( __CLASS__, 'library_image' ), $unfiltered );
        $plan       = $editor->plan( $original, $ops );
        if ( array() !== $plan['errors'] ) {
            throw self::refusal( $plan['errors'] );
        }
        $problems = $this->save_problems( $plan['content'] );
        if ( array() !== $problems ) {
            throw self::refusal( $problems );
        }

        $warnings = $plan['warnings'] ?? array();
        $editing  = self::editing_user( $post_id );
        if ( null !== $editing ) {
            $open = sprintf( '%s has post %d open in the editor; their next save there replaces the whole layout, this change included.', $editing, $post_id );
            if ( ! $dry_run ) {
                throw self::refusal( array( $open . ' Try again once they close it.' ) );
            }
            $warnings[] = $open;
        }

        $changed = $plan['content'] !== $original;
        $parents = isset( $plan['parents'] ) ? array( 'parents' => $plan['parents'] ) : array();
        if ( $dry_run || ! $changed ) {
            $conversion = $changed ? $this->save_conversion( $plan['content'] ) : null;
            if ( null !== $conversion ) {
                $warnings[] = $conversion['note'];
            }
            return array(
                'changed'  => $changed,
                'saved'    => false,
                'results'  => self::public_results( $plan['results'], $plan['results'] ),
                'warnings' => $warnings,
            ) + $parents;
        }

        if ( null !== $fence ) {
            $fence();
        }
        if ( self::stored_content( $post_id ) !== $original ) {
            throw new \RuntimeException( sprintf( 'The layout of post %d changed while this edit was being prepared, so nothing was saved. Read it again%s and redo the edit.', $post_id, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? ' with wp_get_page_layout' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $saved = wp_update_post(
            wp_slash(
                array(
                    'ID'            => $post_id,
                    'post_content'  => $plan['content'],
                    'page_template' => null,
                )
            ),
            true
        );
        if ( is_wp_error( $saved ) || ! $saved ) {
            throw new \RuntimeException( sprintf( 'WordPress did not save post %d: %s', $post_id, is_wp_error( $saved ) ? $saved->get_error_message() : 'wp_update_post() returned 0.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $this->after_save( $post_id );
        $stored = self::stored_content( $post_id );
        if ( $stored === $original ) {
            throw new \RuntimeException( sprintf( 'WordPress reported post %d saved, but its content did not change: something stopped the write (a plugin filter or a database error).', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'changed'  => true,
            'saved'    => true,
            'results'  => self::public_results( $this->read_back( $plan['results'], $plan['content'], $stored, $warnings ), $plan['results'] ),
            'warnings' => $warnings,
        ) + $parents;
    }

    public function save_conversion( string $content ): ?array {
        unset( $content );
        return null;
    }

    public function conversion_note( string $saved, string $stored ): ?string {
        $conversion = $saved === $stored ? null : $this->save_conversion( $saved );
        return null !== $conversion && $conversion['content'] === $stored ? $conversion['note'] : null;
    }

    protected function after_save( int $post_id ): void {
        unset( $post_id );
    }

    private static function fields_of( array $result ): array {
        $named = self::named_fields( $result );
        return isset( $result['written'] ) && is_array( $result['written'] ) ? array_values( array_unique( array_merge( $named, $result['written'] ) ) ) : $named;
    }

    private static function named_fields( array $result ): array {
        return 'set_fields' === $result['op'] ? array_map( 'trim', explode( ',', $result['field'] ) ) : array( $result['field'] );
    }

    private static function public_results( array $results, array $planned ): array {
        foreach ( $results as $index => $result ) {
            unset( $results[ $index ]['written'] );
            if ( ! self::is_structural( $result ) && ( $result['address'] ?? null ) === $result['element'] ) {
                unset( $results[ $index ]['address'] );
            }
        }
        return Text_Replacement::shown( $results, $planned );
    }

    private static function is_structural( array $result ): bool {
        return in_array( $result['op'], Shortcode_Structure::OPS, true );
    }

    private static function stored_content( int $post_id ): string {
        wp_cache_delete( $post_id, 'posts' );
        $post = get_post( $post_id );
        return is_object( $post ) ? (string) $post->post_content : '';
    }

    public function save_problems( string $content ): array {
        if ( Shortcode_Editor::same_text( (string) ( $this->save_filter )( $content ), $content ) ) {
            return array();
        }
        $affected = array();
        $this->filter_losses( $this->layout_items( $content ), $content, '', $affected );
        $where = array() === $affected ? 'the page' : implode( ', ', array_slice( $affected, 0, 10 ) );
        $more = count( $affected ) - 10;
        if ( $more > 0 ) {
            $where .= sprintf( ' and %d more %s', $more, 1 === $more ? 'element' : 'elements' );
        }
        return array( sprintf( 'When this account saves, WordPress\'s save filters also change the rest of the page: this save would change %s too (HTML the account may not post is removed or switched off, by WordPress or by the page builder). Ask someone whose account may post that HTML to make this edit, or change those elements in the builder first.', $where ) );
    }

    private function filter_losses( array $items, string $content, string $prefix, array &$affected ): void {
        foreach ( array_values( $items ) as $index => $item ) {
            $address = '' === $prefix ? (string) $index : $prefix . '.' . $index;
            $parent  = array() !== Shortcode_Editor::shape( $item['children'] );
            $end     = $parent && $item['content_at'] >= 0 ? $item['content_at'] : $item['end'];
            $own     = substr( $content, $item['start'], $end - $item['start'] );
            if ( ! Shortcode_Editor::same_text( (string) ( $this->save_filter )( $own ), $own ) ) {
                $affected[] = sprintf( 'element %s (%s)', $address, $item['tag'] );
            }
            if ( $parent ) {
                $this->filter_losses( $item['children'], $content, $address, $affected );
            }
        }
    }

    private function read_back( array $results, string $planned, string $stored, array &$warnings ): array {
        if ( $planned === $stored ) {
            return $results;
        }
        $before        = count( $warnings );
        $planned_items = $this->layout_items( $planned );
        $stored_items  = $this->layout_items( $stored );
        if ( Shortcode_Structure::skeleton( $planned_items ) !== Shortcode_Structure::skeleton( $stored_items ) ) {
            $warnings[] = 'WordPress stored a layout holding different elements than planned (a plugin filter changed it on save)' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? '; read it again with wp_get_page_layout.' : '.' );
        }
        $last = array();
        foreach ( $results as $index => $result ) {
            if ( self::is_structural( $result ) || null === ( $result['address'] ?? null ) ) {
                continue;
            }
            foreach ( self::fields_of( $result ) as $field ) {
                $last[ $result['element'] . '|' . $field ] = $index;
            }
        }
        foreach ( $results as $index => $result ) {
            if ( self::is_structural( $result ) || null === ( $result['address'] ?? null ) ) {
                continue;
            }
            $was   = Shortcode_Editor::find( $planned_items, (string) $result['address'] );
            $now   = Shortcode_Editor::find( $stored_items, (string) $result['address'] );
            $after = 'set_fields' === $result['op'] && is_array( $result['after'] ) ? $result['after'] : array( $result['field'] => $result['after'] );
            foreach ( self::named_fields( $result ) as $field ) {
                if ( $last[ $result['element'] . '|' . $field ] !== $index ) {
                    continue;
                }
                $planned_value = null === $was ? null : Shortcode_Editor::value( $this, $was, $result['op'], $field );
                $stored_value  = null === $now ? null : Shortcode_Editor::value( $this, $now, $result['op'], $field );
                if ( $planned_value !== $stored_value ) {
                    $warnings[] = sprintf( 'WordPress stored a different value for field "%s" of element %s than was sent; `after` shows what it stored.', $field, $result['element'] );
                }
                $after[ $field ] = $stored_value;
            }
            $results[ $index ]['after']   = 'set_fields' === $result['op'] ? $after : reset( $after );
            $results[ $index ]['changed'] = wp_json_encode( $result['before'] ) !== wp_json_encode( $results[ $index ]['after'] );
        }
        $conversion = $this->conversion_note( $planned, $stored );
        if ( null !== $conversion ) {
            $warnings[] = $conversion;
        } elseif ( count( $warnings ) === $before ) {
            $warnings[] = 'WordPress stored the content differently from the plan outside the fields written (a plugin filter changed it on save).';
        }
        return $results;
    }

    abstract protected function tags(): array;

    abstract protected function decode_atts( string $tag, array $atts ): array;

    protected function decode_content( string $tag, string $content ): string {
        unset( $tag );
        return $content;
    }

    abstract protected function roles( string $tag ): array;

    abstract protected function tag_label( string $tag ): string;

    protected function code_tags(): array {
        return array();
    }

    public function source( object $post ): string {
        return (string) $post->post_content;
    }

    public function nodes( object $post ): array {
        return $this->build( $this->layout_items( $this->source( $post ) ), '' );
    }

    private function build( array $items, string $prefix ): array {
        $nodes = array();
        foreach ( array_values( $items ) as $index => $item ) {
            $address = '' === $prefix ? (string) $index : $prefix . '.' . $index;
            if ( Shortcode_Tree::TEXT === $item['tag'] ) {
                $nodes[] = self::node(
                    array(
                        'address'  => $address,
                        'type'     => Shortcode_Tree::TEXT,
                        'label'    => 'Text',
                        'text'     => self::excerpt( $item['content'] ),
                        'settings' => array( 'content' => $item['content'] ),
                    )
                );
                continue;
            }
            $tag      = (string) $item['tag'];
            $atts     = $this->decode_atts( $tag, $item['atts'] );
            if ( null !== $item['content'] ) {
                $decoded = $this->decode_content( $tag, $item['content'] );
                if ( $decoded !== $item['content'] ) {
                    $item['content']  = $decoded;
                    $item['children'] = Shortcode_Tree::parse( $decoded, array() );
                }
            }
            $roles    = $this->roles( $tag );
            $children = $this->build( $item['children'], $address );
            if ( null !== $item['content'] && ! self::has_elements( $item['children'] ) ) {
                $atts['content'] = $item['content'];
            }
            $nodes[]  = self::node(
                array(
                    'address'  => $address,
                    'type'     => $tag,
                    'label'    => $this->tag_label( $tag ),
                    'text'     => $this->role_text( $roles, $atts, $item, $children ),
                    'image'    => isset( $roles['image'] ) ? self::image( $atts[ $roles['image'] ] ?? null ) : null,
                    'link'     => isset( $roles['link'] ) ? self::link( $atts[ $roles['link'] ] ?? null ) : null,
                    'settings' => $atts,
                    'flags'    => in_array( $tag, $this->code_tags(), true ) ? array( 'code' ) : array(),
                    'children' => $children,
                )
            );
        }
        return $nodes;
    }

    private static function has_elements( array $items ): bool {
        foreach ( $items as $item ) {
            if ( Shortcode_Tree::TEXT !== $item['tag'] ) {
                return true;
            }
        }
        return false;
    }

    private function role_text( array $roles, array $atts, array $item, array $children ): ?string {
        if ( ! isset( $roles['text'] ) ) {
            return null;
        }
        if ( 'content' !== $roles['text'] ) {
            return self::excerpt( $atts[ $roles['text'] ] ?? null );
        }
        if ( array() === $children ) {
            return self::excerpt( $item['content'] );
        }
        $own = array();
        foreach ( $item['children'] as $child ) {
            if ( Shortcode_Tree::TEXT === $child['tag'] ) {
                $own[] = $child['content'];
            }
        }
        return self::excerpt( implode( ' ', $own ) );
    }

    private static function link( $value ): ?string {
        if ( is_array( $value ) ) {
            $value = $value['url'] ?? null;
        }
        return is_string( $value ) && '' !== $value ? $value : null;
    }

    private static function image( $value ): ?array {
        if ( is_numeric( $value ) && (int) $value > 0 ) {
            return array( 'id' => (int) $value );
        }
        if ( is_string( $value ) && preg_match( '#^(https?:)?//|^/#', $value ) ) {
            return array( 'url' => $value );
        }
        return null;
    }
}
