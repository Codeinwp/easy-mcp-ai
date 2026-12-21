<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Brizy_Adapter extends Layout_Adapter {

    const DATA_KEY = 'brizy';

    const ENABLED_KEY = 'brizy_enabled';

    const COMPILED_KEY = 'brizy-compiled-sections';

    const VERSION_KEY = 'brizy_data_version';

    const ROOT_MARKER = 'brz-root__container';

    const TESTED_VERSIONS = array( '2.8.27' );

    const OWN_TYPES = array( 'brizy-global-block', 'brizy-saved-block', 'editor-popup', 'editor-template', 'editor-story' );

    const CODE_TYPES = array( 'EmbedCode', 'WPCustomShortcode' );

    const LINK_FIELDS = array(
        array(
            'name'  => 'linkExternal',
            'kind'  => 'link',
            'label' => 'Link',
        ),
        array(
            'name'  => 'linkExternalBlank',
            'kind'  => 'boolean',
            'label' => 'Open in new tab',
        ),
        array(
            'name'  => 'linkExternalRel',
            'kind'  => 'boolean',
            'label' => 'Nofollow',
        ),
    );

    const TYPES = array(
        'Section'           => array( 'label' => 'Section', 'fields' => array() ),
        'SectionItem'       => array( 'label' => 'Section item', 'fields' => array() ),
        'SectionHeader'     => array( 'label' => 'Header', 'fields' => array() ),
        'SectionFooter'     => array( 'label' => 'Footer', 'fields' => array() ),
        'Row'               => array( 'label' => 'Row', 'fields' => array() ),
        'Column'            => array( 'label' => 'Column', 'fields' => array() ),
        'Wrapper'           => array( 'label' => 'Wrapper', 'fields' => array() ),
        'Cloneable'         => array( 'label' => 'Group', 'fields' => array() ),
        'Spacer'            => array( 'label' => 'Spacer', 'fields' => array() ),
        'Line'              => array( 'label' => 'Line', 'fields' => array() ),
        'IconText'          => array( 'label' => 'Icon box', 'fields' => array() ),
        'RichText'          => array(
            'label'  => 'Text',
            'fields' => array(
                array(
                    'name'  => 'text',
                    'kind'  => 'html',
                    'label' => 'Text',
                ),
            ),
        ),
        'Button'            => array(
            'label'  => 'Button',
            'link'   => true,
            'fields' => array(
                array(
                    'name'  => 'text',
                    'kind'  => 'text',
                    'label' => 'Text',
                ),
            ),
        ),
        'ProgressBar'       => array(
            'label'  => 'Progress bar',
            'fields' => array(
                array(
                    'name'  => 'text',
                    'kind'  => 'text',
                    'label' => 'Title',
                ),
            ),
        ),
        'Image'             => array(
            'label'  => 'Image',
            'link'   => true,
            'fields' => array(
                array(
                    'name'  => 'imageSrc',
                    'kind'  => 'image',
                    'label' => 'Image',
                ),
            ),
        ),
        'Icon'              => array(
            'label'  => 'Icon',
            'link'   => true,
            'fields' => array(),
        ),
        'EmbedCode'         => array( 'label' => 'Embed', 'fields' => array() ),
        'WPCustomShortcode' => array( 'label' => 'Shortcode', 'fields' => array() ),
        'GlobalBlock'       => array( 'label' => 'Global block', 'fields' => array() ),
    );

    public function id(): string {
        return 'brizy';
    }

    public function label(): string {
        return 'Brizy';
    }

    public function is_present(): bool {
        return Builder_Presence::of( $this->id() );
    }

    public function version(): string {
        return defined( 'BRIZY_VERSION' ) ? (string) constant( 'BRIZY_VERSION' ) : '';
    }

    public function owns( object $post ): bool {
        return (bool) get_post_meta( (int) $post->ID, self::ENABLED_KEY, true ) && null !== $this->stored_data( (int) $post->ID );
    }

    public function renders_post_content( object $post ): bool {
        unset( $post );
        return false;
    }

    public function layout_meta_keys(): array {
        return array( self::DATA_KEY, self::COMPILED_KEY, self::VERSION_KEY );
    }

    public function source( object $post ): string {
        return (string) $this->stored_json( (int) $post->ID ) . '|' . $this->data_version( (int) $post->ID );
    }

    public function nodes( object $post ): array {
        $data = $this->stored_data( (int) $post->ID );
        if ( null === $data ) {
            throw new \RuntimeException( sprintf( 'The Brizy layout of post %d cannot be read.', (int) $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $this->build( Brizy_Editor::items( $data ) );
    }

    public function element_types(): array {
        $types = array();
        foreach ( self::TYPES as $type => $entry ) {
            $item = array(
                'type'     => $type,
                'label'    => $entry['label'],
                'category' => 'GlobalBlock' === $type ? 'global' : ( array() === $entry['fields'] && empty( $entry['link'] ) ? 'layout' : 'content' ),
            );
            if ( $this->runs_code( $type ) ) {
                $item['code'] = true;
            }
            $types[] = $item;
        }
        return $types;
    }

    public function element_fields( string $type ): ?array {
        if ( ! isset( self::TYPES[ $type ] ) ) {
            return null;
        }
        $entry = self::TYPES[ $type ];
        return empty( $entry['link'] ) ? $entry['fields'] : array_merge( $entry['fields'], self::LINK_FIELDS );
    }

    public function runs_code( string $type ): bool {
        return in_array( $type, self::CODE_TYPES, true );
    }

    public function references( array $nodes ): array {
        $references = array();
        foreach ( $nodes as $node ) {
            if ( Brizy_Editor::GLOBAL_BLOCK === $node['type'] ) {
                $id = $this->global_block_post( $node['address'] );
                if ( null !== $id ) {
                    $references[] = array(
                        'address' => $node['address'],
                        'type'    => $node['type'],
                        'ref'     => 'post:' . $id,
                        'note'    => sprintf( 'A Brizy global block: the page shows Brizy\'s global block %d, which is changed in Brizy\'s editor%s.', $id, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? ' and read with wp_get_page_layout' : '' ),
                    );
                }
                continue;
            }
            $references = array_merge( $references, $this->references( $node['children'] ) );
        }
        return $references;
    }

    public function writes_here(): bool {
        return null === $this->version_refusal( self::TESTED_VERSIONS );
    }

    public function edit_refusal( object $post ): ?string {
        if ( ! $this->is_present() ) {
            return 'Brizy is not active, so this layout can be read but not saved.';
        }
        $refusal = $this->version_refusal( self::TESTED_VERSIONS );
        if ( null !== $refusal ) {
            return $refusal;
        }
        if ( in_array( (string) $post->post_type, self::OWN_TYPES, true ) ) {
            return 'This is one of Brizy\'s own items (a global or saved block, a popup, a template or a story); it can be read here and is changed in Brizy\'s editor.';
        }
        return $this->access_refusal( $post );
    }

    public function access_refusal( object $post ): ?string {
        if ( ! $this->user_allowed( (int) $post->ID ) ) {
            return 'Brizy does not let this account edit this item: Brizy\'s role settings (Brizy › Settings › Role Manager) give this role no access, or the account cannot edit this item.';
        }
        return null;
    }

    public function edit( object $post, array $ops, bool $dry_run, ?callable $fence = null ): array {
        $post_id = (int) $post->ID;
        $refusal = $this->edit_refusal( $post );
        if ( null !== $refusal ) {
            throw self::refusal( array( $refusal ) );
        }
        $raw      = $this->stored_json( $post_id );
        $original = self::decoded( $raw );
        if ( null === $original ) {
            throw self::refusal( array( sprintf( 'Post %d has no Brizy layout to edit.', $post_id ) ) );
        }
        $read_version = $this->data_version( $post_id );
        if ( wp_json_encode( json_decode( (string) $raw ) ) !== wp_json_encode( $original ) ) {
            throw self::refusal( array( sprintf( 'The Brizy layout of post %d holds an empty object or an object keyed by numbers, which this tool cannot store back unchanged, so it is not edited here; edit it in Brizy\'s editor.', $post_id ) ) );
        }
        $editor = new Brizy_Editor( array( $this, 'element_fields' ), array( $this, 'runs_code' ), current_user_can( 'unfiltered_html' ), array( $this, 'kses' ) );
        $plan   = $editor->plan( $original, $ops );
        if ( array() !== $plan['errors'] ) {
            throw self::refusal( $plan['errors'] );
        }
        $encoded = wp_json_encode( $plan['data'] );
        if ( false === $encoded ) {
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

        $changed = wp_json_encode( $original ) !== $encoded;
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
        $version = $this->data_version( $post_id );
        if ( $version !== $read_version || $this->stored_json( $post_id ) !== $raw ) {
            throw new \RuntimeException( sprintf( 'The layout of post %d changed while this edit was being prepared, so nothing was saved. Read it again%s and redo the edit.', $post_id, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? ' with wp_get_page_layout' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $warnings = array_merge( $warnings, $this->save_data( $post_id, $encoded, $version ) );
        wp_cache_delete( $post_id, 'post_meta' );
        if ( $this->stored_json( $post_id ) !== $encoded ) {
            throw new \RuntimeException( sprintf( 'Brizy did not store the edit of post %d as planned (a plugin filter or a database error stopped the write); read the layout again before another edit.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! $this->shows_compiled( $post_id ) ) {
            $warnings[] = sprintf( 'Brizy compiled the edit, but the content of post %d does not hold Brizy\'s page marker, so the page may not show it until the post is saved once in Brizy\'s editor.', $post_id );
        }
        return array(
            'changed'  => true,
            'saved'    => true,
            'results'  => Text_Replacement::shown( $plan['results'], $plan['results'] ),
            'warnings' => $warnings,
        );
    }

    public function restore_refusal( object $post, int $revision_id ): ?string {
        if ( ! $this->is_present() ) {
            return null;
        }
        $layout = $this->stored_data( $revision_id );
        if ( null === $layout || $this->stored_json( $revision_id ) === $this->stored_json( (int) $post->ID ) ) {
            return null;
        }
        $refusal = $this->edit_refusal( $post );
        if ( null !== $refusal ) {
            return 'The revision holds another Brizy layout, which Brizy would put back without compiling it, so the page would not show it: ' . lcfirst( $refusal );
        }
        $brought = self::brought_back( $layout, (array) $this->stored_data( (int) $post->ID ) );
        if ( array() !== $brought && ! current_user_can( 'unfiltered_html' ) ) {
            if ( ! self::sanitizer_keeps( json_decode( $this->sanitized( (int) $post->ID, (string) wp_json_encode( $brought ) ), true ), $brought ) ) {
                return 'The revision\'s Brizy layout holds markup Brizy removes from a save by an account without the unfiltered_html capability, so this account cannot put it back. An administrator can restore it, or restore it in Brizy\'s editor.';
            }
        }
        return null;
    }

    public function restore_layout( object $post, int $revision_id, ?callable $still_held = null ): ?array {
        $post_id = (int) $post->ID;
        $layout  = $this->stored_data( $revision_id );
        if ( null === $layout ) {
            return array(
                'restored' => false,
                'note'     => 'This revision holds no Brizy layout, so the page keeps showing its current Brizy layout.',
            );
        }
        wp_cache_delete( $post_id, 'post_meta' );
        $json = (string) $this->stored_json( $revision_id );
        if ( $this->stored_json( $post_id ) !== $json ) {
            return array(
                'restored' => false,
                'note'     => 'Brizy did not put the revision\'s layout back (its restore hook did not run or failed), so the page keeps showing its current Brizy layout.',
            );
        }
        if ( null !== $this->edit_refusal( $post ) ) {
            return array(
                'restored' => true,
                'changed'  => false,
                'note'     => 'The revision holds the Brizy layout the page already shows, so it was not compiled again.',
            );
        }
        if ( null !== $still_held && ! $still_held() ) {
            return array(
                'restored' => false,
                'changed'  => true,
                'note'     => sprintf( 'This restore ran longer than %d seconds and another edit took the post over, so the revision\'s Brizy layout was put back but not compiled; the page shows it once the post is saved in Brizy\'s editor.', Layout_Lock::TTL ),
            );
        }
        try {
            $warnings = $this->save_data( $post_id, $json, $this->data_version( $post_id ) );
        } catch ( \Throwable $e ) {
            $why = null !== $e->getPrevious() ? $e->getPrevious()->getMessage() : $e->getMessage();
            return array(
                'restored' => false,
                'changed'  => true,
                'note'     => 'Brizy put the revision\'s layout back but its compile did not finish (' . $why . '), so the page may keep showing the earlier version until the post is saved in Brizy\'s editor.',
            );
        }
        return array(
            'restored' => true,
            'changed'  => true,
        ) + ( array() === $warnings ? array() : array( 'note' => implode( ' ', $warnings ) ) );
    }

    public function kses( string $html ): string {
        return wp_kses_post( $html );
    }

    protected function stored_data( int $post_id ): ?array {
        return self::decoded( $this->stored_json( $post_id ) );
    }

    protected function stored_json( int $post_id ): ?string {
        $storage = get_metadata( 'post', $post_id, self::DATA_KEY, true );
        $encoded = is_array( $storage ) && isset( $storage['brizy-post']['editor_data'] ) && is_string( $storage['brizy-post']['editor_data'] ) ? $storage['brizy-post']['editor_data'] : null;
        if ( null === $encoded ) {
            return null;
        }
        $decoded = base64_decode( $encoded, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Brizy's own storage format.
        return false === $decoded ? $encoded : $decoded;
    }

    private static function decoded( ?string $json ): ?array {
        $data = null === $json ? null : json_decode( $json, true );
        return is_array( $data ) ? $data : null;
    }

    protected function data_version( int $post_id ): int {
        return (int) get_post_meta( $post_id, self::VERSION_KEY, true );
    }

    protected function shows_compiled( int $post_id ): bool {
        $post = get_post( $post_id );
        return is_object( $post ) && false !== strpos( (string) $post->post_content, self::ROOT_MARKER );
    }

    protected function save_data( int $post_id, string $json, int $version ): array {
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            throw new \RuntimeException( sprintf( 'This account cannot save post %d, so nothing was changed.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        \Brizy_Editor_Post::cleanClassCache();
        $entity = \Brizy_Editor_Post::get( $post_id );
        try {
            $entity->setDataVersion( $version + 1 );
            $entity->save( 0 );
        } catch ( \Brizy_Editor_Exceptions_DataVersionMismatch $e ) {
            throw new \RuntimeException( sprintf( 'Post %d was saved in Brizy while this edit was being prepared, so nothing was saved. Read it again and redo the edit.', $post_id ), 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $entity->setEditorData( $json );
        $entity->set_editor_version( (string) constant( 'BRIZY_EDITOR_VERSION' ) );
        $entity->setLastUserEdited( get_current_user_id() );
        $config = \Brizy_Editor_Editor_Editor::get( \Brizy_Editor_Project::get(), $entity )->config( \Brizy_Editor_Editor_Editor::COMPILE_CONTEXT );
        if ( ! is_array( $config ) || ( $config['pageData']['data'] ?? null ) !== $json ) {
            throw new \RuntimeException( sprintf( 'Brizy had already prepared the compile of post %d earlier in this request, from its earlier layout, so the layout was not changed; Brizy counted the attempt as a save, so read the layout again and send the edit in a call of its own.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( isset( $config['project']['status'] ) && is_array( $config['project']['status'] ) ) {
            $config['project']['status']['lockedBy'] = false;
        }
        $compiler = new \Brizy_Editor_Compiler(
            \Brizy_Editor_Project::get(),
            new \Brizy_Admin_Blocks_Manager( \Brizy_Admin_Blocks_Main::CP_GLOBAL ),
            new \Brizy_Editor_UrlBuilder( \Brizy_Editor_Project::get(), $entity ),
            \Brizy_Config::getCompilerUrls(),
            \Brizy_Config::getCompilerDownloadUrl()
        );
        $warnings  = array();
        $revisions = has_action( 'post_updated', 'wp_save_post_revision' );
        $sections = false;
        $compiled = false;
        $written  = static function ( $check, $id, $key ) use ( $post_id, &$sections ) {
            $sections = $sections || ( (int) $id === $post_id && self::COMPILED_KEY === $key );
            return $check;
        };
        $watch    = static function ( $id ) use ( $post_id, &$sections, &$compiled ): void {
            $compiled = $compiled || ( $sections && (int) $id === $post_id );
        };
        add_filter( 'update_post_metadata', $written, PHP_INT_MAX, 3 );
        add_action( 'save_post', $watch, PHP_INT_MAX, 1 );
        try {
            $compiler->compilePost( $entity, $config );
        } catch ( \Throwable $e ) {
            wp_cache_delete( $post_id, 'post_meta' );
            if ( ! $compiled || $this->stored_json( $post_id ) !== $json ) {
                if ( $sections ) {
                    throw new \RuntimeException( sprintf( 'Brizy began storing the compiled page of post %1$d, then failed (%2$s) before it finished saving the post and its layout, so the page and Brizy\'s layout may not match; read the layout again and redo the edit, which compiles the page again. Brizy counted the attempt as a save.', $post_id, $e->getMessage() ), 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                throw new \RuntimeException( sprintf( 'Brizy could not compile the edited layout of post %d on its compile server (%s), so the layout was not changed; Brizy counted the attempt as a save, so read the layout again before another edit.', $post_id, $e->getMessage() ), 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $warnings[] = sprintf( 'Brizy compiled post %1$d and saved it, then failed (%2$s) while storing the rest of its compile (the post\'s compile record, the site\'s styles or global blocks); saving post %1$d in Brizy\'s editor stores them again.', $post_id, $e->getMessage() );
        } finally {
            remove_filter( 'update_post_metadata', $written, PHP_INT_MAX );
            remove_action( 'save_post', $watch, PHP_INT_MAX );
            if ( false !== $revisions && false === has_action( 'post_updated', 'wp_save_post_revision' ) ) {
                add_action( 'post_updated', 'wp_save_post_revision', (int) $revisions, 1 );
            }
        }
        try {
            $entity->savePost( true );
        } catch ( \Throwable $e ) {
            $warnings[] = sprintf( 'Brizy compiled and stored post %1$d, then saving the post failed (%2$s), so WordPress may not have kept a revision of this save.', $post_id, $e->getMessage() );
        }
        return $warnings;
    }

    protected function user_allowed( int $post_id ): bool {
        if ( ! class_exists( '\\Brizy_Editor_User' ) ) {
            return false;
        }
        return \Brizy_Editor_User::is_user_allowed() && \Brizy_Editor_User::is_user_allowed( $post_id );
    }

    protected function sanitized( int $post_id, string $json ): string {
        return (string) \Brizy_Editor_Post::get( $post_id )->sanitizeJson( $json );
    }

    protected function global_block_post( string $uid ): ?int {
        if ( ! class_exists( '\\Brizy_Admin_Blocks_Main' ) || ! $uid ) {
            return null;
        }
        try {
            $ids = get_posts(
                array(
                    'post_type'   => \Brizy_Admin_Blocks_Main::CP_GLOBAL,
                    'post_status' => 'any',
                    'orderby'     => 'ID',
                    'order'       => 'DESC',
                    'meta_key'    => 'brizy_post_uid', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Brizy's own lookup of a block by its id.
                    'meta_value'  => $uid, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Brizy's own lookup of a block by its id.
                    'numberposts' => 1,
                    'fields'      => 'ids',
                )
            );
        } catch ( \Throwable $e ) {
            return null;
        }
        return array() === $ids ? null : (int) $ids[0];
    }

    private static function sanitizer_keeps( $kept, array $sent ): bool {
        if ( ! is_array( $kept ) || array_keys( $kept ) !== array_keys( $sent ) ) {
            return false;
        }
        foreach ( $sent as $index => $text ) {
            if ( ! is_string( $kept[ $index ] ) || ! Shortcode_Editor::same_text( $kept[ $index ], $text ) ) {
                return false;
            }
        }
        return true;
    }

    private static function brought_back( array $revision, array $current ): array {
        $now = array();
        self::by_id( $current, '', $now );
        $then = array();
        self::by_id( $revision, '', $then );
        $brought = array();
        foreach ( $then as $id => $value ) {
            self::differing_strings( $value, array_key_exists( $id, $now ), $now[ $id ] ?? null, $brought );
        }
        return $brought;
    }

    private static function by_id( array $holder, string $where, array &$values ): void {
        $own = $holder;
        unset( $own['items'] );
        $key = isset( $holder['_id'] ) && is_scalar( $holder['_id'] ) ? 'id:' . $holder['_id'] : '';
        $values[ '' === $key || array_key_exists( $key, $values ) ? 'at:' . $where : $key ] = $own;
        foreach ( Brizy_Editor::items( $holder ) as $index => $element ) {
            if ( is_array( $element ) && isset( $element['value'] ) && is_array( $element['value'] ) ) {
                self::by_id( $element['value'], $where . '/' . $index, $values );
            }
        }
    }

    private static function differing_strings( $value, bool $has_kept, $kept, array &$strings ): void {
        if ( is_array( $value ) ) {
            foreach ( $value as $key => $item ) {
                $here = $has_kept && is_array( $kept ) && array_key_exists( $key, $kept );
                self::differing_strings( $item, $here, $here ? $kept[ $key ] : null, $strings );
            }
            return;
        }
        if ( is_string( $value ) && ( ! $has_kept || $kept !== $value ) ) {
            $strings[] = $value;
        }
    }

    private function build( array $elements ): array {
        $nodes = array();
        foreach ( $elements as $element ) {
            $value = is_array( $element ) && isset( $element['value'] ) && is_array( $element['value'] ) ? $element['value'] : array();
            if ( ! isset( $value['_id'] ) || ! is_scalar( $value['_id'] ) ) {
                continue;
            }
            $type     = isset( $element['type'] ) && is_string( $element['type'] ) ? $element['type'] : '';
            $settings = $value;
            unset( $settings['items'] );
            $nodes[] = self::node(
                array(
                    'address'  => (string) $value['_id'],
                    'type'     => $type,
                    'label'    => self::TYPES[ $type ]['label'] ?? $type,
                    'text'     => self::excerpt( self::first_text( (array) $this->element_fields( $type ), $value ) ),
                    'link'     => self::link( $value ),
                    'settings' => $settings,
                    'flags'    => $this->runs_code( $type ) ? array( 'code' ) : array(),
                    'children' => $this->build( Brizy_Editor::items( $value ) ),
                )
            );
        }
        return $nodes;
    }

    private static function first_text( array $fields, array $value ): ?string {
        foreach ( $fields as $field ) {
            if ( in_array( $field['kind'], Brizy_Editor::TEXT_KINDS, true ) && is_string( $value[ $field['name'] ] ?? null ) && '' !== $value[ $field['name'] ] ) {
                return $value[ $field['name'] ];
            }
        }
        return null;
    }

    private static function link( array $value ): ?string {
        if ( Brizy_Editor::EXTERNAL !== ( $value['linkType'] ?? null ) || ! is_string( $value['linkExternal'] ?? null ) || '' === $value['linkExternal'] ) {
            return null;
        }
        return $value['linkExternal'];
    }
}
