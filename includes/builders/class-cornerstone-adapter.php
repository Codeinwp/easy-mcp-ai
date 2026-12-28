<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Cornerstone_Adapter extends Layout_Adapter {

    const DATA_KEY     = '_cornerstone_data';
    const SETTINGS_KEY = '_cornerstone_settings';

    const CSS_KEY = '_cs_generated_tss';

    const MARK = '/<!-- cs-content -->|\[cs_(?:content|section)[\s\]]/';

    const DOCUMENT_TYPES = array( 'cs_header', 'cs_footer', 'cs_layout', 'cs_layout_single', 'cs_layout_archive', 'cs_layout_single_wc', 'cs_layout_archive_wc', 'cs_global_block', 'cs_template', 'cs_user_templates' );

    const TESTED_VERSIONS = array( '11.0.4' );

    const DOCUMENT_CLASS = '\\Themeco\\Cornerstone\\Documents\\Document';
    const FACTORY_CLASS  = '\\Themeco\\Cornerstone\\Util\\Factory';
    const BUILDER_CLASS  = '\\Themeco\\Cornerstone\\Elements\\ShortcodeContentBuilder';

    const INTERNAL_TYPES = array( 'undefined', 'root', 'region' );

    const NUMBER_KEYS = array( '_id', '_region' );

    const CLASSIC_LINKS = array( 'href', 'back_button_link', 'link', 'link_url' );

    const CLASSIC_KINDS = array(
        'classic:text'     => 'text',
        'classic:title'    => 'text',
        'classic:textarea' => 'html',
        'classic:editor'   => 'html',
        'classic:image'    => 'image',
    );

    const CLASSIC_SHARED = array( 'id', 'class', 'style' );

    const TEXT_CONTROLS = array( 'text', 'textarea', 'text-editor', 'image' );

    private $fields = array();

    public function id(): string {
        return 'cornerstone';
    }

    public function label(): string {
        return 'Cornerstone';
    }

    public function is_present(): bool {
        return Builder_Presence::of( $this->id() );
    }

    public function version(): string {
        return defined( 'CS_VERSION' ) ? (string) constant( 'CS_VERSION' ) : '';
    }

    public function owns( object $post ): bool {
        return self::is_marked( (string) ( $post->post_content ?? '' ) ) && array() !== self::decoded( self::raw( (int) $post->ID ) );
    }

    public function renders_post_content( object $post ): bool {
        unset( $post );
        return false;
    }

    public function content_holds_layout( object $post ): bool {
        return in_array( (string) ( $post->post_type ?? '' ), self::DOCUMENT_TYPES, true );
    }

    public function layout_meta_keys(): array {
        return array( self::DATA_KEY, self::SETTINGS_KEY );
    }

    public function source( object $post ): string {
        return self::raw( (int) $post->ID );
    }

    public function nodes( object $post ): array {
        $document = $this->document( (int) $post->ID );
        return $this->build( null === $document ? self::decoded( self::raw( (int) $post->ID ) ) : self::elements_of( $document ), '' );
    }

    public function element_types(): array {
        $types = array();
        foreach ( cornerstone( 'Elements' )->get_element_names() as $type ) {
            if ( in_array( $type, self::INTERNAL_TYPES, true ) ) {
                continue;
            }
            $definition = cs_get_element( $type );
            $group      = $definition->get_group();
            $item       = array(
                'type'     => (string) $type,
                'label'    => (string) $definition->get_title(),
                'category' => is_string( $group ) ? $group : '',
            );
            if ( in_array( $type, Cornerstone_Editor::CODE_TYPES, true ) ) {
                $item['code'] = true;
            }
            $types[] = $item;
        }
        return $types;
    }

    public function element_fields( string $type ): ?array {
        if ( ! array_key_exists( $type, $this->fields ) ) {
            $definition            = self::definition( $type );
            $this->fields[ $type ] = null === $definition ? null : self::fields_of( $definition->get_designations(), $definition->get_defaults(), self::controls_of( self::inspector_controls( $definition ) ) );
        }
        return $this->fields[ $type ];
    }

    public function writes_here(): bool {
        return null === $this->version_refusal( self::TESTED_VERSIONS );
    }

    public function edit_refusal( object $post ): ?string {
        if ( ! $this->is_present() ) {
            return 'Cornerstone is not active, so this layout can be read but not saved.';
        }
        $refusal = $this->version_refusal( self::TESTED_VERSIONS );
        if ( null !== $refusal ) {
            return $refusal;
        }
        if ( ! is_callable( array( self::FACTORY_CLASS, 'create' ) ) || ! class_exists( self::BUILDER_CLASS ) || ! function_exists( 'cs_sanitize' ) ) {
            return 'Cornerstone\'s own save is not available on this site, so this layout can be read but not saved. Make the change in Cornerstone itself, or check for an Easy MCP AI update.';
        }
        return $this->access_refusal( $post );
    }

    public function access_refusal( object $post ): ?string {
        $document = $this->document( (int) $post->ID );
        if ( null === $document || ! $document->isAllowed() ) {
            return 'Cornerstone does not let this account edit this item with its builder (Cornerstone\'s permissions for the account\'s role and this post type, or a page another plugin fills, such as the posts page or the shop).';
        }
        return null;
    }

    public function edit( object $post, array $ops, bool $dry_run, ?callable $fence = null ): array {
        $post_id  = (int) $post->ID;
        $refusal  = $this->edit_refusal( $post );
        $document = null === $refusal ? $this->document( $post_id ) : null;
        if ( null === $document ) {
            throw self::refusal( array( $refusal ?? sprintf( 'Cornerstone cannot load post %d.', $post_id ) ) );
        }
        $raw    = self::raw( $post_id );
        $stored = self::elements_of( $document );
        $loss   = $this->save_loss( $stored );
        if ( null !== $loss ) {
            throw self::refusal( array( $loss ) );
        }
        $editor = new Cornerstone_Editor( array( $this, 'element_fields' ), array( $this, 'defaults' ), array( $this, 'image_value' ), array( $this, 'sanitize' ) );
        $plan   = $editor->plan( $stored, $ops );
        if ( array() !== $plan['errors'] ) {
            throw self::refusal( $plan['errors'] );
        }
        $denied = self::denied_types( $plan['results'] );
        if ( array() !== $denied ) {
            throw self::refusal( array( sprintf( 'Cornerstone\'s permissions of your account do not let you edit %s elements; nothing was saved.', implode( ' and ', $denied ) ) ) );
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

        $changed = ! self::same( $stored, $plan['elements'] );
        $results = $plan['results'];
        if ( $changed ) {
            $check = self::compare_saves( $document, $stored, $plan['elements'] );
            if ( array() !== $check['refusals'] ) {
                throw self::refusal( $check['refusals'] );
            }
            $warnings = array_merge( $warnings, $check['warnings'] );
            $results  = self::read_back( $results, $plan['elements'], $check['stores'] );
        }
        if ( $dry_run || ! $changed ) {
            return array(
                'changed'  => $changed,
                'saved'    => false,
                'results'  => Text_Replacement::shown( $results, $plan['results'] ),
                'warnings' => $warnings,
            );
        }

        if ( null !== $fence ) {
            $fence();
        }
        if ( self::raw( $post_id ) !== $raw ) {
            throw new \RuntimeException( sprintf( 'The layout of post %d changed while this edit was being prepared, so nothing was saved. Read it again%s and redo the edit.', $post_id, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? ' with wp_get_page_layout' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        self::save( $document, $post, $plan['elements'] );
        if ( self::raw( $post_id ) === $raw ) {
            throw new \RuntimeException( sprintf( 'Cornerstone did not store the edit of post %d: its layout is unchanged, so something stopped the write of %s (a plugin filter or a database error).', $post_id, self::DATA_KEY ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $holds   = self::decoded( self::raw( $post_id ) );
        $results = self::read_back( $results, $check['stores'], $holds );
        if ( ! self::same( self::numberless( $holds ), self::numberless( $check['stores'] ) ) ) {
            $warnings[] = 'Cornerstone stored the layout differently from what its save reported beforehand (a plugin changed it); `after` shows what the fields of this call hold now; read the layout again for the rest.';
        }
        return array(
            'changed'  => true,
            'saved'    => true,
            'results'  => Text_Replacement::shown( $results, $plan['results'] ),
            'warnings' => $warnings,
        );
    }

    private static function read_back( array $results, array $planned, array $stored ): array {
        foreach ( $results as $index => $result ) {
            $wanted = (array) Cornerstone_Tree::at( $planned, $result['element'] );
            $holds  = (array) Cornerstone_Tree::at( $stored, $result['element'] );
            $names  = explode( ', ', $result['field'] );
            foreach ( $names as $name ) {
                $value = $holds[ $name ] ?? null;
                if ( self::same( $wanted[ $name ] ?? null, $value ) ) {
                    continue;
                }
                if ( 1 === count( $names ) && 'set_fields' !== $result['op'] ) {
                    $results[ $index ]['after'] = $value;
                } else {
                    $results[ $index ]['after'][ $name ] = $value;
                }
            }
        }
        return $results;
    }

    public function references( array $nodes ): array {
        $references = array();
        foreach ( $nodes as $node ) {
            if ( in_array( $node['type'], Cornerstone_Editor::REFERENCE_TYPES, true ) ) {
                $id = $node['settings']['global_block_id'] ?? $node['settings']['component_id'] ?? '';
                if ( is_scalar( $id ) && '' !== (string) $id ) {
                    $references[] = array(
                        'address' => $node['address'],
                        'type'    => $node['type'],
                        'ref'     => (string) $id,
                        'note'    => 'A Cornerstone component or global block; edit it in Cornerstone.',
                    );
                }
            }
            $references = array_merge( $references, $this->references( $node['children'] ) );
        }
        return $references;
    }

    public function restores_with_revision(): bool {
        return true;
    }

    public function restore_refusal( object $post, int $revision_id ): ?string {
        $revision = get_post( $revision_id );
        $layout   = self::decoded( self::raw( $revision_id ) );
        if ( array() === $layout && $this->owns( $post ) && is_object( $revision ) && self::is_marked( (string) $revision->post_content ) ) {
            return sprintf( 'revision %d holds no copy of the page\'s Cornerstone layout, so restoring it would empty the layout.', $revision_id );
        }
        if ( current_user_can( 'unfiltered_html' ) ) {
            return null;
        }
        $script = self::page_script( $revision_id );
        if ( null === $this->filtered_value( $layout ) && ( '' === $script || self::page_script( (int) $post->ID ) === $script ) ) {
            return null;
        }
        return sprintf( 'revision %d holds HTML or page JavaScript your account may not save, and Cornerstone would put it back unfiltered. An account with the unfiltered_html capability can restore it.', $revision_id );
    }

    public function restore_layout( object $post, int $revision_id, ?callable $still_held = null ): ?array {
        unset( $still_held );
        $post_id = (int) $post->ID;
        if ( ! $this->owns( $post ) && '' === self::raw( $revision_id ) . self::raw( $revision_id, self::SETTINGS_KEY ) ) {
            return null;
        }
        delete_post_meta( $post_id, self::CSS_KEY );
        foreach ( $this->layout_meta_keys() as $key ) {
            if ( ! self::same( self::decoded( self::raw( $post_id, $key ) ), self::decoded( self::raw( $revision_id, $key ) ) ) ) {
                return array(
                    'restored' => false,
                    'note'     => sprintf( 'Cornerstone did not put the revision\'s %s back (its revisions may be switched off), so the page keeps the one it had. Restore it in Cornerstone.', self::DATA_KEY === $key ? 'layout' : 'page settings' ),
                );
            }
        }
        return array( 'restored' => true );
    }

    public function defaults( string $type ): array {
        $definition = self::definition( $type );
        return null === $definition ? array() : (array) $definition->get_defaults();
    }

    public function sanitize( string $value ): string {
        return (string) cs_sanitize( $value );
    }

    public function image_value( int $attachment_id, string $size ): ?array {
        if ( null === self::library_image( $attachment_id ) ) {
            return null;
        }
        $sized = wp_get_attachment_image_src( $attachment_id, $size );
        return array(
            'value'  => $attachment_id . ':' . $size,
            'width'  => is_array( $sized ) ? (int) $sized[1] : 0,
            'height' => is_array( $sized ) ? (int) $sized[2] : 0,
        );
    }

    private function document( int $post_id ): ?object {
        if ( ! $this->is_present() ) {
            return null;
        }
        wp_cache_delete( $post_id, 'post_meta' );
        try {
            $document = call_user_func( array( self::DOCUMENT_CLASS, 'locate' ), $post_id );
        } catch ( \Throwable $e ) {
            return null;
        }
        return is_object( $document ) ? $document : null;
    }

    private function save_loss( array $elements ): ?string {
        foreach ( Cornerstone_Tree::entries( $elements ) as $entry ) {
            $type = Cornerstone_Tree::type( $entry['element'] );
            if ( null === self::definition( $type ) ) {
                return sprintf( 'Element %s is of type "%s", which Cornerstone does not register here (the plugin or theme that adds it may be off). Cornerstone\'s save would not keep it, so nothing in this layout is edited here.', $entry['address'], $type );
            }
        }
        $filtered = $this->filtered_value( $elements );
        return null === $filtered ? null : sprintf( 'Cornerstone\'s save would remove or rewrite HTML or code your account may not save in %s, which this call does not change. An account with the unfiltered_html capability can edit this layout.', $filtered );
    }

    private function filtered_value( array $elements, string $parent = '' ): ?string {
        foreach ( array_values( $elements ) as $index => $element ) {
            $address = '' === $parent ? (string) $index : $parent . '.' . $index;
            $values  = is_array( $element ) ? $element : array( 'the value' => $element );
            $type    = is_array( $element ) ? Cornerstone_Tree::type( $element ) : '';
            $kinds   = '' === $type || in_array( $type, Cornerstone_Editor::CODE_TYPES, true ) ? array() : array_column( (array) $this->element_fields( $type ), 'kind', 'name' );
            $content = array_merge( array( '_label' ), array_keys( array_intersect( $kinds, array( 'text', 'html', 'link', 'image' ) ) ) );
            foreach ( $values as $name => $value ) {
                if ( Cornerstone_Tree::CHILDREN === $name && is_array( $value ) ) {
                    $filtered = $this->filtered_value( $value, $address );
                    if ( null !== $filtered ) {
                        return $filtered;
                    }
                    continue;
                }
                $clean = cs_sanitize( array( $name => $value ) );
                if ( array( $name => $value ) !== $clean && ! ( in_array( $name, $content, true ) && Cornerstone_Editor::only_escaped( $clean[ $name ] ?? null, $value ) ) ) {
                    return $name . ' of element ' . $address;
                }
            }
        }
        return null;
    }

    private static function compare_saves( object $document, array $stored, array $planned ): array {
        $stores = self::dry_run( $document, $planned );
        $as_is  = self::dry_run( $document, $stored );
        if ( null === $stores || null === $as_is ) {
            return array(
                'refusals' => array( 'Cornerstone cannot build this layout, so nothing was saved.' ),
                'warnings' => array(),
                'stores'   => array(),
            );
        }
        $own   = self::differences( $stored, $planned );
        $usual = array_diff( self::differences( cs_sanitize( $stored ), $as_is ), $own );
        $new   = array_merge( array_intersect( self::differences( $planned, $stores ), $own ), array_diff( self::differences( $as_is, $stores ), $own ) );
        return array(
            'refusals' => array() === $new ? array() : array( sprintf( 'Cornerstone would store %s differently from what this call plans, so nothing was saved.', implode( ', ', $new ) ) ),
            'warnings' => array() === $usual ? array() : array( sprintf( 'Cornerstone\'s save also rewrites %s, as any save of this layout in Cornerstone would.', implode( ', ', $usual ) ) ),
            'stores'   => $stores,
        );
    }

    private static function dry_run( object $document, array $elements ): ?array {
        $output = call_user_func( array( self::FACTORY_CLASS, 'create' ), ltrim( self::BUILDER_CLASS, '\\' ) )->build_output( cs_sanitize( $elements ), $document->settings() );
        return is_array( $output ) && is_array( $output['data'] ?? null ) ? $output['data'] : null;
    }

    private static function differences( array $from, array $to ): array {
        $sides = array();
        foreach ( array( $from, $to ) as $side => $elements ) {
            $sides[ $side ] = array();
            foreach ( Cornerstone_Tree::entries( $elements ) as $entry ) {
                foreach ( self::own_values( $entry['element'] ) as $name => $value ) {
                    $sides[ $side ][ $name . ' of element ' . $entry['address'] ] = $value;
                }
            }
        }
        $places = array();
        foreach ( array_keys( $sides[0] + $sides[1] ) as $place ) {
            if ( ! self::same( $sides[0][ $place ] ?? null, $sides[1][ $place ] ?? null ) ) {
                $places[] = (string) $place;
            }
        }
        return $places;
    }

    private static function own_values( array $element ): array {
        return array_diff_key( $element, array_flip( array_merge( self::NUMBER_KEYS, array( Cornerstone_Tree::CHILDREN ) ) ) );
    }

    private static function numberless( array $elements ): array {
        foreach ( $elements as $index => $element ) {
            if ( is_array( $element ) ) {
                $children = Cornerstone_Tree::children( $element );
                $element  = array_diff_key( $element, array_flip( self::NUMBER_KEYS ) );
                if ( array() !== $children ) {
                    $element[ Cornerstone_Tree::CHILDREN ] = self::numberless( $children );
                }
                $elements[ $index ] = $element;
            }
        }
        return $elements;
    }

    private static function save( object $document, object $post, array $elements ): void {
        $keep_text = static function ( $data, $postarr ) use ( $post ) {
            if ( is_array( $data ) && (int) ( $postarr['ID'] ?? 0 ) === (int) $post->ID ) {
                $data['post_title']   = wp_slash( (string) $post->post_title );
                $data['post_excerpt'] = wp_slash( (string) $post->post_excerpt );
            }
            return $data;
        };
        $global    = $GLOBALS['post'] ?? null;
        add_filter( 'wp_insert_post_data', $keep_text, PHP_INT_MAX, 2 );
        try {
            $saved = $document->update( array( 'elements' => $elements ) )->save();
        } finally {
            remove_filter( 'wp_insert_post_data', $keep_text, PHP_INT_MAX );
            $GLOBALS['post'] = $global; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back as it was before Cornerstone's save replaced it.
        }
        if ( is_wp_error( $saved ) ) {
            throw new \RuntimeException( sprintf( 'Cornerstone refused to save the layout of post %d: %s', (int) $post->ID, $saved->get_error_message() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function denied_types( array $results ): array {
        $permissions = cornerstone( 'Permissions' );
        $denied      = array();
        foreach ( array_unique( array_column( $results, 'type' ) ) as $type ) {
            if ( ! $permissions->userCan( 'element-library.' . $type . '.inspect' ) ) {
                $denied[] = (string) $type;
            }
        }
        return $denied;
    }

    private function build( array $elements, string $parent ): array {
        $nodes = array();
        foreach ( array_values( $elements ) as $index => $element ) {
            if ( ! is_array( $element ) ) {
                continue;
            }
            $address    = '' === $parent ? (string) $index : $parent . '.' . $index;
            $type       = Cornerstone_Tree::type( $element );
            $definition = $this->is_present() ? self::definition( $type ) : null;
            $values     = Cornerstone_Editor::values( $element, null === $definition ? array() : (array) $definition->get_defaults() );
            $shown      = null === $definition ? array() : self::shown_values( (array) $this->element_fields( $type ), $values );
            $label      = isset( $element['_label'] ) && is_string( $element['_label'] ) ? $element['_label'] : '';
            $node       = array(
                'address'  => $address,
                'type'     => $type,
                'label'    => '' !== $label ? $label : ( null === $definition ? $type : (string) $definition->get_title() ),
                'text'     => self::excerpt( $shown['html'] ?? $shown['text'] ?? null ),
                'image'    => self::outline_image( $shown['image'] ?? null ),
                'link'     => $shown['link'] ?? null,
                'dynamic'  => $shown['dynamic'] ?? array(),
                'settings' => array_diff_key( $element, array( Cornerstone_Tree::CHILDREN => true ) ),
                'flags'    => in_array( $type, Cornerstone_Editor::CODE_TYPES, true ) ? array( 'code' ) : array(),
                'children' => $this->build( Cornerstone_Tree::children( $element ), $address ),
            );
            $nodes[]    = self::node( $node );
        }
        return $nodes;
    }

    private static function shown_values( array $fields, array $values ): array {
        $shown = array();
        foreach ( $fields as $field ) {
            $value = $values[ $field['name'] ] ?? null;
            if ( ! is_string( $value ) || '' === $value || ! Cornerstone_Editor::is_shown( $field, $values ) ) {
                continue;
            }
            $toggle = $field['link']['toggle'] ?? null;
            if ( null !== $toggle && empty( $values[ $toggle ] ) ) {
                continue;
            }
            $expressions = Cornerstone_Editor::expressions( $value );
            if ( array() !== $expressions ) {
                $shown['dynamic'][ $field['name'] ] = array( 'tag' => implode( ' ', $expressions ) );
            }
            if ( in_array( $field['kind'], array( 'html', 'text', 'image', 'link' ), true ) && ! isset( $shown[ $field['kind'] ] ) ) {
                $shown[ $field['kind'] ] = $value;
            }
        }
        return $shown;
    }

    private static function outline_image( ?string $value ): ?array {
        if ( null === $value || array() !== Cornerstone_Editor::expressions( $value ) ) {
            return null;
        }
        if ( 1 !== preg_match( '/^(\d+)(?::|\z)/', $value, $parts ) ) {
            return array( 'url' => $value );
        }
        $url = wp_get_attachment_url( (int) $parts[1] );
        return array( 'id' => (int) $parts[1] ) + ( is_string( $url ) && '' !== $url ? array( 'url' => $url ) : array() );
    }

    private static function definition( string $type ): ?object {
        $definition = in_array( $type, self::INTERNAL_TYPES, true ) ? null : cs_get_element( $type );
        return is_object( $definition ) && $type === $definition->get_type() ? $definition : null;
    }

    private static function inspector_controls( object $definition ): array {
        $previous = null;
        $previous = set_error_handler( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- one known warning, for one call.
            static function ( int $level, string $message, string $file = '', int $line = 0 ) use ( &$previous ) {
                if ( 0 === strpos( $message, 'cs_remember/cs_recall used outside of builder context' ) ) {
                    return true;
                }
                return is_callable( $previous ) ? call_user_func( $previous, $level, $message, $file, $line ) : false;
            }
        );
        try {
            return (array) ( $definition->get_inspector()['controls'] ?? array() );
        } finally {
            restore_error_handler();
        }
    }

    private static function controls_of( array $controls, string $group = '', array $condition = array() ): array {
        $found = array();
        foreach ( $controls as $control ) {
            if ( ! is_array( $control ) ) {
                continue;
            }
            $own   = isset( $control['group'] ) && is_string( $control['group'] ) ? $control['group'] : $group;
            $holds = $condition;
            foreach ( array_merge( self::clauses( $control['condition'] ?? null ), self::clauses( $control['conditions'] ?? null ) ) as $clause ) {
                if ( ! in_array( $clause, $holds, true ) ) {
                    $holds[] = $clause;
                }
            }
            $keys  = array_filter( ( isset( $control['keys'] ) && is_array( $control['keys'] ) ? $control['keys'] : array() ) + array( 'value' => $control['key'] ?? null ), 'is_string' );
            $edits = array();
            foreach ( $keys as $role => $name ) {
                $edits[ $name ] = array(
                    'type'      => isset( $control['type'] ) && is_string( $control['type'] ) ? $control['type'] : '',
                    'role'      => (string) $role,
                    'group'     => $own,
                    'label'     => self::control_label( $control, (string) $role, $name, count( $keys ) > 1 ),
                    'options'   => isset( $control['options'] ) && is_array( $control['options'] ) ? $control['options'] : array(),
                    'condition' => $holds,
                    'keys'      => $keys,
                );
            }
            if ( isset( $control['controls'] ) && is_array( $control['controls'] ) ) {
                $edits += self::controls_of( $control['controls'], $own, $holds );
            }
            foreach ( $edits as $name => $edit ) {
                $first          = $found[ $name ] ?? $edit;
                $found[ $name ] = array(
                    'condition' => array_values(
                        array_filter(
                            $first['condition'],
                            static function ( array $clause ) use ( $edit ): bool {
                                return in_array( $clause, $edit['condition'], true );
                            }
                        )
                    ),
                ) + $first;
            }
        }
        return $found;
    }

    private static function control_label( array $control, string $role, string $name, bool $shared ): string {
        foreach ( (array) ( $control['options']['list'] ?? array() ) as $item ) {
            if ( is_array( $item ) && ( $item['key'] ?? null ) === $name && isset( $item['label'] ) && is_string( $item['label'] ) ) {
                return $item['label'];
            }
        }
        $label  = isset( $control['label'] ) && is_string( $control['label'] ) ? $control['label'] : '';
        $prefix = $control['label_vars']['prefix'] ?? '';
        $label  = trim( str_replace( '{{prefix}}', is_string( $prefix ) ? $prefix : '', $label ) );
        return $shared ? trim( $label . ' (' . str_replace( '_', ' ', $role ) . ')' ) : $label;
    }

    private static function clauses( $condition ): array {
        if ( ! is_array( $condition ) || array() === $condition ) {
            return array();
        }
        $clauses = array();
        foreach ( isset( $condition[0] ) ? $condition : array( $condition ) as $clause ) {
            if ( ! is_array( $clause ) || ! empty( $clause['or'] ) ) {
                return array();
            }
            if ( array() === $clause ) {
                continue;
            }
            $long    = isset( $clause['key'] ) && array_key_exists( 'value', $clause );
            $operand = $long ? ( $clause['op'] ?? '==' ) : '==';
            if ( ! in_array( $operand, array( '==', '!=', 'IN', 'NOT IN' ), true ) ) {
                return array();
            }
            foreach ( $long ? array( $clause['key'] => $clause['value'] ) : $clause as $path => $value ) {
                $clauses[] = array(
                    'path'    => (string) $path,
                    'operand' => $operand,
                    'value'   => $value,
                );
            }
        }
        return $clauses;
    }

    private static function fields_of( array $designations, array $defaults, array $controls ): array {
        $fields = array();
        foreach ( $designations as $name => $designation ) {
            $name    = (string) $name;
            $control = $controls[ $name ] ?? null;
            if ( null === $control || 0 === strpos( (string) $designation, 'style' ) || 1 === preg_match( '/^(?:looper|effects)_/', $name ) || 1 === preg_match( '/^(?:omega|effects)/', $control['group'] ) || ( in_array( $name, self::CLASSIC_SHARED, true ) && 0 === strpos( $control['type'], 'classic:' ) ) ) {
                continue;
            }
            $default = $defaults[ $name ] ?? null;
            $options = self::choices( $control['options']['choices'] ?? null );
            $kind    = self::kind( $name, (string) $designation, $control, $default, $options );
            $field   = array(
                'name'    => $name,
                'kind'    => $kind,
                'label'   => $control['label'],
                'control' => $control['type'],
            );
            if ( 'select' === $kind ) {
                $field['options'] = $options;
            }
            if ( is_scalar( $default ) ) {
                $field['default'] = $default;
            }
            $condition = array_values(
                array_filter(
                    $control['condition'],
                    static function ( array $clause ) use ( $defaults ): bool {
                        return array_key_exists( $clause['path'], $defaults );
                    }
                )
            );
            if ( array() !== $condition ) {
                $field['condition'] = $condition;
            }
            $beside = array(
                'link'  => 'link' !== $kind ? array() : ( 'link' === $control['type'] ? array_intersect_key( $control['keys'], array_flip( array( 'new_tab', 'nofollow', 'toggle' ) ) ) : ( 'href' === $name && isset( $designations['href_target'] ) ? array( 'new_tab' => 'href_target' ) : array() ) ),
                'image' => 'image' !== $kind ? array() : array_intersect_key( $control['keys'], array_flip( array( 'width', 'height' ) ) ),
            );
            if ( array() !== $beside['link'] ) {
                $field['link'] = $beside['link'];
            }
            if ( array() !== $beside['image'] ) {
                $field['size'] = $beside['image'];
            }
            $fields[] = $field;
        }
        return $fields;
    }

    private static function kind( string $name, string $designation, array $control, $fallback, array $options ): string {
        if ( 'link' === $control['type'] && 'url' === $control['role'] ) {
            return 'link';
        }
        if ( 'markup:img' === $designation ) {
            return 'image';
        }
        if ( is_bool( $fallback ) ) {
            return 'boolean';
        }
        if ( array() !== $options ) {
            return 'select';
        }
        if ( in_array( $designation, array( 'markup:seo', 'markup:content' ), true ) ) {
            return 'html';
        }
        if ( 'markup:text' === $designation && in_array( $control['type'], self::TEXT_CONTROLS, true ) ) {
            return 'text';
        }
        if ( 'classic:text' === $control['type'] && in_array( $name, self::CLASSIC_LINKS, true ) ) {
            return 'link';
        }
        return in_array( $name, array( 'src', 'bg_video' ), true ) && 'classic:text' === $control['type'] ? 'other' : ( self::CLASSIC_KINDS[ $control['type'] ] ?? 'other' );
    }

    private static function choices( $choices ): array {
        $values = array();
        foreach ( is_array( $choices ) ? $choices : array() as $choice ) {
            if ( ! is_array( $choice ) || ! isset( $choice['value'] ) || ! is_string( $choice['value'] ) ) {
                return array();
            }
            $values[] = $choice['value'];
        }
        return $values;
    }

    private static function elements_of( object $document ): array {
        $elements = $document->data()['elements'] ?? null;
        return is_array( $elements ) ? $elements : array();
    }

    private static function is_marked( string $content ): bool {
        return 1 === preg_match( self::MARK, $content );
    }

    private static function raw( int $post_id, string $key = self::DATA_KEY ): string {
        wp_cache_delete( $post_id, 'post_meta' );
        $raw = get_metadata( 'post', $post_id, $key, true );
        return is_string( $raw ) ? $raw : (string) wp_json_encode( $raw );
    }

    private static function page_script( int $post_id ): string {
        $settings = self::decoded( self::raw( $post_id, self::SETTINGS_KEY ) );
        $script   = $settings['customJS'] ?? $settings['custom_js'] ?? '';
        return is_string( $script ) ? $script : '';
    }

    private static function decoded( string $raw ): array {
        $elements = json_decode( $raw, true );
        $elements = null === $elements ? json_decode( wp_unslash( $raw ), true ) : $elements;
        $elements = is_array( $elements ) ? ( $elements['data'] ?? $elements ) : array();
        return is_array( $elements ) ? $elements : array();
    }

    private static function same( $a, $b ): bool {
        return self::sorted( $a ) === self::sorted( $b );
    }

    private static function sorted( $value ) {
        if ( ! is_array( $value ) ) {
            return $value;
        }
        if ( array() !== $value && array_keys( $value ) !== range( 0, count( $value ) - 1 ) ) {
            ksort( $value, SORT_STRING );
        }
        return array_map( array( self::class, 'sorted' ), $value );
    }
}
