<?php

namespace Easy_MCP_AI\Builders;

use Easy_MCP_AI\MCP\Html_Loss_Guard;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Themify_Adapter extends Layout_Adapter implements Layout_Starter {

    const DATA_KEY = '_themify_builder_settings_json';

    const LEGACY_KEY = '_themify_builder_settings';

    const TEXT_COPY = '/<!--themify_builder_static-->.*?<!--\/themify_builder_static-->/s';

    const TESTED_VERSIONS = array( '7.8.8', '8.5.8', '8.7.5' );

    const CODE_TYPES = array( 'code', 'gutenberg' );

    const NOT_FIELDS = array( 'onclick', 'btn_class' );

    const OWN_SETTINGS = array( 'btn_uid', 'onclick_trusted', 'background_image-css' );

    const IMAGE_FIELDS = '/^(?:o_i|url_image|img_url_slider|person_picture_testimonial|image|image_.*|.*_image_.*)\z/';

    const NESTED_FIELDS = array(
        'accordion' => array(
            'text'       => array( 'mod_title_accordion' ),
            'repeatable' => array(
                'content_accordion' => array(
                    'title_accordion' => 'LINE',
                    'text_accordion'  => 'TEXTAREA',
                ),
            ),
        ),
        'tab'       => array(
            'text'       => array( 'mod_title_tab' ),
            'repeatable' => array(
                'tab_content_tab' => array(
                    'title_tab' => 'LINE',
                    'text_tab'  => 'TEXTAREA',
                ),
            ),
        ),
    );

    const SELECTS = array(
        'image'         => array(
            'style_image' => array( 'image-top', 'image-left', 'image-center', 'image-right', 'image-overlay', 'image-card-layout', 'image-full-overlay' ),
            'title_tag'   => array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ),
            'param_image' => array( 'regular', 'newtab', 'lightbox' ),
        ),
        'buttons'       => array(
            'buttons_size'                  => array( 'normal', 'small', 'large', 'xlarge' ),
            'buttons_shape'                 => array( 'normal', 'squared', 'circle', 'rounded' ),
            'buttons_style'                 => array( 'solid', 'outline', 'transparent' ),
            'display'                       => array( 'buttons-horizontal', 'buttons-vertical' ),
            'content_button.N.link_options' => array( 'regular', 'newtab', 'lightbox' ),
            'nofollow_link'                 => array( 'yes' ),
        ),
        'fancy-heading' => array(
            'heading_tag'    => array( 'h1', 'h2', 'h3' ),
            'text_alignment' => array( 'themify-text-left', 'themify-text-center', 'themify-text-right' ),
            'divider'        => array( 'yes', 'no' ),
        ),
        'link-block'    => array(
            'nofollow_link' => array( 'yes' ),
        ),
    );

    private $fields = array();

    private $names = null;

    public function id(): string {
        return 'themify';
    }

    public function label(): string {
        return 'Themify Builder';
    }

    public function is_present(): bool {
        return Builder_Presence::of( $this->id() );
    }

    public function version(): string {
        return defined( 'THEMIFY_VERSION' ) ? (string) constant( 'THEMIFY_VERSION' ) : '';
    }

    public function owns( object $post ): bool {
        return array() !== $this->stored( (int) $post->ID ) && $this->is_on( (string) $post->post_type );
    }

    public function layout_meta_keys(): array {
        return array( self::DATA_KEY, self::LEGACY_KEY );
    }

    public function source( object $post ): string {
        return self::raw( (int) $post->ID );
    }

    public function nodes( object $post ): array {
        $nodes = array();
        foreach ( $this->stored( (int) $post->ID ) as $row ) {
            $nodes[] = $this->build( $row, 'row' );
        }
        return $nodes;
    }

    public function element_types(): array {
        $types = array(
            array(
                'type'     => 'row',
                'label'    => 'Row',
                'category' => 'layout',
            ),
            array(
                'type'     => 'subrow',
                'label'    => 'Subrow (a row inside a column)',
                'category' => 'layout',
            ),
            array(
                'type'     => 'column',
                'label'    => 'Column',
                'category' => 'layout',
            ),
        );
        foreach ( $this->modules() as $slug => $label ) {
            $item = array(
                'type'     => (string) $slug,
                'label'    => $label,
                'category' => 'content',
            );
            if ( $this->holds_code( (string) $slug ) ) {
                $item['code'] = true;
            }
            $types[] = $item;
        }
        return $types;
    }

    public function element_fields( string $type ): ?array {
        if ( in_array( $type, Themify_Editor::STRUCTURE, true ) ) {
            return array();
        }
        if ( ! array_key_exists( $type, $this->fields ) ) {
            $lists                 = $this->field_lists( $type );
            $this->fields[ $type ] = null === $lists ? null : self::listed_fields( $type, $lists );
        }
        return $this->fields[ $type ];
    }

    public function holds_code( string $type ): bool {
        return in_array( $type, self::CODE_TYPES, true );
    }

    public function references( array $nodes ): array {
        $references = array();
        foreach ( $nodes as $node ) {
            $slug = $node['settings']['selected_layout_part'] ?? '';
            $id   = is_string( $slug ) && '' !== $slug ? $this->layout_part( $slug ) : null;
            if ( null !== $id ) {
                $references[] = array(
                    'address' => $node['address'],
                    'type'    => $node['type'],
                    'ref'     => 'post:' . $id,
                    'note'    => 'A Themify layout part, shown on every page that uses it.',
                );
            }
            $references = array_merge( $references, $this->references( $node['children'] ) );
        }
        return $references;
    }

    public function writes_here(): bool {
        return null === $this->version_refusal( self::TESTED_VERSIONS );
    }

    public function edit_refusal( object $post ): ?string {
        return $this->save_refusal( $post ) ?? self::address_refusal( $this->stored( (int) $post->ID ) );
    }

    public function access_refusal( object $post ): ?string {
        return $this->user_allowed( (int) $post->ID ) ? null : 'Themify Builder does not let this account edit this item: Themify\'s Role Access settings give this role no frontend editing, or the account cannot edit this item.';
    }

    public function content_edit_refusal( object $post, string $content ): ?string {
        preg_match_all( self::TEXT_COPY, (string) $post->post_content, $stored );
        preg_match_all( self::TEXT_COPY, $content, $sent );
        if ( $sent[0] === $stored[0] ) {
            return null;
        }
        return sprintf(
            'Post %1$d is built with Themify Builder. The part of its content between <!--themify_builder_static--> and <!--/themify_builder_static--> is only a text copy of the layout, which the page does not show and Themify writes again, so this edit of it would not appear.%2$s To change the content around the layout, send that part back exactly as it is stored.',
            (int) $post->ID,
            \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_update_page_layout' ) ? ' Edit the layout with wp_update_page_layout.' : ''
        );
    }

    public function edit( object $post, array $ops, bool $dry_run, ?callable $fence = null ): array {
        $refusal = $this->edit_refusal( $post );
        if ( null !== $refusal ) {
            throw self::refusal( array( $refusal ) );
        }
        $rows = $this->stored( (int) $post->ID );
        if ( array() === $rows ) {
            throw self::refusal( array( sprintf( 'Post %d has no Themify Builder layout to edit.', (int) $post->ID ) ) );
        }
        return $this->save_plan( $post, $rows, $ops, $dry_run, $fence );
    }

    public function start_refusal( object $post ): ?string {
        $post_id = (int) $post->ID;
        if ( $this->is_present() && array() !== $this->stored( $post_id ) && $this->is_on( (string) $post->post_type ) ) {
            return sprintf( 'Post %d is already built with Themify Builder; send the call without `start`.', $post_id );
        }
        $type = (string) $post->post_type;
        if ( $this->is_present() && ! $this->is_on( $type ) ) {
            return sprintf( 'Themify Builder is switched off for the post type "%1$s" or for the site (Themify\'s Builder settings), so no layout can be started on post %2$d.', $type, $post_id );
        }
        $status = (string) ( $post->post_status ?? '' );
        if ( ! in_array( $status, self::START_STATUSES, true ) ) {
            return sprintf( 'Post %1$d is %2$s; a Themify layout is started only on a draft, an auto-draft or a pending post, so visitors never see the page change in one call.', $post_id, '' === $status ? 'of no status' : $status );
        }
        return $this->save_refusal( $post );
    }

    public function start_version( object $post ): string {
        return self::unbuilt_version( $post );
    }

    public function seed_nodes( object $post ): array {
        unset( $post );
        return array();
    }

    public function start_note(): string {
        return 'a Themify Builder page. The layout starts empty, so the first op is an `insert` of a "row". The post content stays and shows above the layout; empty it with the post tools when the layout replaces it.';
    }

    public function start( object $post, array $ops, bool $dry_run, ?callable $fence = null ): array {
        $refusal = $this->start_refusal( $post );
        if ( null !== $refusal ) {
            throw self::refusal( array( $refusal ) );
        }
        $outcome = $this->save_plan( $post, array(), $ops, $dry_run, $fence );
        if ( '' !== trim( (string) preg_replace( self::TEXT_COPY, '', (string) $post->post_content ) ) ) {
            $outcome['warnings'][] = 'The post content stays as it is: the page shows it above the layout.';
        }
        return $outcome;
    }

    public function restore_refusal( object $post, int $revision_id ): ?string {
        $layout = $this->stored( $revision_id );
        if ( ! $this->is_present() || array() === $layout || self::raw( $revision_id ) === self::raw( (int) $post->ID ) ) {
            return null;
        }
        $refusal = $this->save_refusal( $post );
        if ( null !== $refusal ) {
            return 'The revision holds another Themify Builder layout, which cannot be put back: ' . $refusal;
        }
        $editing = $this->open_editor( (int) $post->ID );
        if ( null !== $editing ) {
            return sprintf( '%s has post %d open in an editor; their next save there would replace the restored layout. Try again once they close it.', $editing, (int) $post->ID );
        }
        $cut      = null;
        $filtered = $this->filtered( $layout, '', $cut );
        if ( null !== $cut ) {
            return self::cut_refusal( $cut );
        }
        $script = $this->lost_script( $filtered, (int) $post->ID );
        return null === $script ? null : sprintf( 'Element %1$s of the revision\'s layout holds a button with a script. Your account may not save scripts in Themify Builder, and Themify would not keep this one, so the restore would lose it: %2$s.', $script, self::script_reason() );
    }

    private function lost_script( array $layout, int $post_id ): ?string {
        if ( $this->saves_scripts() || ! Themify_Editor::holds_script( $layout ) ) {
            return null;
        }
        $kept = $this->kept_scripts( $layout, $post_id );
        foreach ( Themify_Tree::entries( $layout ) as $entry ) {
            $path    = array_merge( $entry['path'], array( 'mod_settings', 'content_button' ) );
            $buttons = Themify_Tree::value( $layout, $path );
            $buttons = is_string( $buttons ) ? Themify_Tree::json( $buttons ) : $buttons;
            foreach ( is_array( $buttons ) ? $buttons : array() as $index => $button ) {
                $scripts = is_array( $button ) ? Themify_Editor::scripts( $button ) : array();
                $after   = '' === $entry['id'] ? null : Themify_Tree::value( $kept, array_merge( $path, array( $index ) ) );
                if ( array() !== $scripts && ( ! is_array( $after ) || Themify_Editor::scripts( $after ) !== $scripts ) ) {
                    return '' === $entry['id'] ? '(without an id)' : $entry['id'];
                }
            }
        }
        return null;
    }

    public function restore_layout( object $post, int $revision_id, ?callable $still_held = null ): ?array {
        $post_id = (int) $post->ID;
        $layout  = $this->stored( $revision_id );
        if ( array() === $layout ) {
            return array(
                'restored' => false,
                'note'     => 'This revision holds no Themify Builder layout, so the page keeps showing its current layout.',
            );
        }
        if ( self::raw( $revision_id ) === self::raw( $post_id ) ) {
            return array(
                'restored' => true,
                'changed'  => false,
                'note'     => 'The revision holds the layout the page already shows.',
            );
        }
        if ( null !== $still_held && ! $still_held() ) {
            return array(
                'restored' => false,
                'note'     => sprintf( 'This restore ran longer than %d seconds and another edit took the post over, so the revision\'s layout was not put back.', Layout_Lock::TTL ),
            );
        }
        try {
            $warnings = $this->save_layout( $post_id, $layout, array(), true );
        } catch ( \RuntimeException $e ) {
            return array(
                'restored' => false,
                'note'     => $e->getMessage(),
            );
        }
        return array(
            'restored' => true,
            'changed'  => true,
        ) + ( array() === $warnings ? array() : array( 'note' => implode( ' ', $warnings ) ) );
    }

    private function save_plan( object $post, array $rows, array $ops, bool $dry_run, ?callable $fence ): array {
        $post_id = (int) $post->ID;
        $raw     = self::raw( $post_id );
        $plan    = $this->editor()->plan( $rows, $ops );
        if ( array() !== $plan['errors'] ) {
            throw self::refusal( $plan['errors'] );
        }
        if ( false === wp_json_encode( $plan['data'] ) ) {
            throw self::refusal( array( 'The edited layout cannot be stored as JSON (a value is not valid UTF-8), so nothing was saved.' ) );
        }
        $cut = null;
        $this->filtered( $plan['data'], '', $cut );
        if ( null !== $cut ) {
            throw self::refusal( array( self::cut_refusal( $cut ) ) );
        }
        $warnings = array();
        $editing  = $this->open_editor( $post_id );
        if ( null !== $editing ) {
            $open = sprintf( '%s has post %d open in an editor; their next save there may replace this change.', $editing, $post_id );
            if ( ! $dry_run ) {
                throw self::refusal( array( $open . ' Try again once they close it.' ) );
            }
            $warnings[] = $open;
        }
        $outcome = array(
            'changed'  => $plan['data'] !== $rows,
            'saved'    => false,
            'results'  => Text_Replacement::shown( $plan['results'], $plan['results'] ),
            'warnings' => $warnings,
        );
        if ( $dry_run || ! $outcome['changed'] ) {
            return $outcome;
        }
        if ( null !== $fence ) {
            $fence();
        }
        wp_cache_delete( $post_id, 'post_meta' );
        if ( self::raw( $post_id ) !== $raw ) {
            throw new \RuntimeException( sprintf( 'The layout of post %d changed while this edit was being prepared, so nothing was saved. Read it again%s and redo the edit.', $post_id, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? ' with wp_get_page_layout' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $written = array();
        foreach ( $plan['results'] as $result ) {
            $written = array_merge( $written, array( $result['element'] ), $result['created'] ?? array() );
        }
        $restructured        = array_column( Themify_Tree::entries( $rows ), 'id' ) !== array_column( Themify_Tree::entries( $plan['data'] ), 'id' );
        $outcome['warnings'] = $this->save_layout( $post_id, $plan['data'], $written, $restructured );
        $outcome['saved']    = true;
        return $outcome;
    }

    private function save_layout( int $post_id, array $rows, array $written, bool $restructured ): array {
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            throw new \RuntimeException( sprintf( 'This account cannot save post %d, so nothing was changed.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $cut     = null;
        $planned = self::with_modules( $this->filtered( $rows, '', $cut ) );
        if ( ! current_user_can( 'unfiltered_html' ) ) {
            Html_Loss_Guard::copied( $this->text_copy( $planned ), $this->text_copy( $this->stored( $post_id ) ) );
        }
        if ( ! $this->save_data( $post_id, $planned ) ) {
            throw new \RuntimeException( sprintf( 'Themify Builder could not save the layout of post %d (its save failed, or a plugin stopped it), so the layout was not changed.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        wp_cache_delete( $post_id, 'post_meta' );
        $stored = $this->stored( $post_id );
        if ( null !== self::address_refusal( $planned ) ) {
            if ( count( Themify_Tree::entries( $planned ) ) !== count( Themify_Tree::entries( $stored ) ) ) {
                throw self::stored_differently( $post_id );
            }
            $this->remove_css( $post_id );
            return self::comparable( self::without_ids( $planned ) ) === self::comparable( self::without_ids( $stored ) ) ? array() : array( 'Themify Builder\'s save also tidied settings of this layout, as a save in its editor does.' );
        }
        $expects = self::own_values( $planned );
        $holds   = self::own_values( $stored );
        $other   = array();
        foreach ( $expects as $id => $value ) {
            if ( ! array_key_exists( $id, $holds ) || $holds[ $id ] !== $value ) {
                $other[] = (string) $id;
            }
        }
        if ( array_keys( $expects ) !== array_keys( $holds ) || array() !== array_intersect( $other, $written ) ) {
            throw self::stored_differently( $post_id );
        }
        if ( $restructured ) {
            $this->remove_css( $post_id );
        }
        return array() === $other ? array() : array( sprintf( 'Themify Builder\'s save also tidied settings of %s, as a save in its editor does.', implode( ', ', $other ) ) );
    }

    private static function stored_differently( int $post_id ): \RuntimeException {
        return new \RuntimeException( sprintf( 'Themify Builder stored the layout of post %d differently from this edit (a plugin changed it on its way); read the layout again before another edit.', $post_id ) );
    }

    private static function with_modules( array $rows ): array {
        if ( false !== strpos( (string) wp_json_encode( $rows ), '"modules":' ) ) {
            return $rows;
        }
        $row = (int) array_key_first( $rows );
        $col = array_key_first( (array) ( $rows[ $row ]['cols'] ?? array() ) ) ?? 0;
        return Themify_Tree::put( $rows, array( $row, 'cols', $col, 'modules' ), array() );
    }

    private static function without_ids( array $data ): array {
        unset( $data['element_id'] );
        foreach ( $data as $key => $value ) {
            $data[ $key ] = is_array( $value ) ? self::without_ids( $value ) : $value;
        }
        return $data;
    }

    private function editor(): Themify_Editor {
        return new Themify_Editor(
            array(
                'fields_of'  => array( $this, 'element_fields' ),
                'holds_code' => array( $this, 'holds_code' ),
                'media'      => array( self::class, 'library_image' ),
                'new_id'     => array( $this, 'new_id' ),
                'kses'       => 'wp_kses_post',
            ),
            current_user_can( 'unfiltered_html' ),
            $this->saves_scripts()
        );
    }

    private function save_refusal( object $post ): ?string {
        if ( ! $this->is_present() ) {
            return 'Themify Builder is not active, so its layouts can be read but not saved.';
        }
        return $this->version_refusal( self::TESTED_VERSIONS ) ?? $this->access_refusal( $post );
    }

    private static function address_refusal( array $rows ): ?string {
        $ids = array_column( Themify_Tree::entries( $rows ), 'id' );
        if ( $ids === array_unique( $ids ) && array() === preg_grep( '/^[A-Za-z0-9_-]+\z/', $ids, PREG_GREP_INVERT ) ) {
            return null;
        }
        return 'This layout was saved by an old version of Themify Builder: some of its elements have no id, or share one, so no element can be addressed safely. Open the page in Themify\'s editor and save it once, which gives every element its own.';
    }

    private static function script_reason(): string {
        return is_multisite() && ! ( defined( 'DISALLOW_UNFILTERED_HTML' ) && DISALLOW_UNFILTERED_HTML )
            ? 'on this network Themify saves scripts only for super admins and the site\'s administrators and editors'
            : \Easy_MCP_AI\Html_Loss::short_reason();
    }

    private static function cut_refusal( string $id ): string {
        return sprintf( 'Element %1$s of this layout holds HTML that WordPress would remove, and Themify Builder saves the whole layout at once, so this account cannot save it without losing that part: %2$s.', $id, \Easy_MCP_AI\Html_Loss::short_reason() );
    }

    private function filtered( array $data, string $id, ?string &$cut ): array {
        if ( current_user_can( 'unfiltered_html' ) ) {
            return $data;
        }
        $id = '' === Themify_Tree::id( $data ) ? $id : Themify_Tree::id( $data );
        foreach ( $data as $key => $value ) {
            $value = is_string( $value ) ? Themify_Tree::json( $value ) ?? $value : $value;
            if ( is_array( $value ) ) {
                $data[ $key ] = $this->filtered( $value, $id, $cut );
            } elseif ( is_string( $value ) && ! in_array( $key, array( 'onclick', 'onclick_trusted' ), true ) ) {
                $clean = wp_kses_post( $value );
                if ( null === $cut && ! Shortcode_Editor::same_text( $clean, $value ) ) {
                    $cut = $id;
                }
                $data[ $key ] = $clean;
            }
        }
        return $data;
    }

    private static function own_values( array $rows ): array {
        $values = array();
        foreach ( Themify_Tree::entries( $rows ) as $entry ) {
            $values[ $entry['id'] ] = self::comparable( (array) Themify_Tree::value( $rows, $entry['path'] ) );
        }
        return $values;
    }

    private static function comparable( array $data ): array {
        foreach ( $data as $key => $value ) {
            $value = is_string( $value ) ? Themify_Tree::json( $value ) ?? $value : $value;
            if ( is_string( $key ) && ( null === $value || ( is_string( $value ) && '' === trim( $value ) ) || in_array( $key, self::OWN_SETTINGS, true ) ) ) {
                unset( $data[ $key ] );
            } elseif ( is_array( $value ) ) {
                $id           = Themify_Tree::id( $value );
                $data[ $key ] = '' === $id ? self::comparable( $value ) : $id;
            }
        }
        ksort( $data );
        return $data;
    }

    private function stored( int $post_id ): array {
        $data = get_metadata( 'post', $post_id, self::DATA_KEY, true );
        if ( empty( $data ) ) {
            $data = stripslashes_deep( get_metadata( 'post', $post_id, self::LEGACY_KEY, true ) );
        }
        $data = is_string( $data ) ? json_decode( $data, true ) : $data;
        return array_values( array_filter( is_array( $data ) ? $data : array(), 'is_array' ) );
    }

    private static function raw( int $post_id ): string {
        $data = get_metadata( 'post', $post_id, self::DATA_KEY, true );
        $data = empty( $data ) ? get_metadata( 'post', $post_id, self::LEGACY_KEY, true ) : $data;
        return is_string( $data ) ? $data : (string) wp_json_encode( $data );
    }

    private function open_editor( int $post_id ): ?string {
        $name = self::editing_user( $post_id );
        $id   = null === $name ? $this->themify_editor( $post_id ) : 0;
        if ( 0 === $id || get_current_user_id() === $id ) {
            return $name;
        }
        $user = get_userdata( $id );
        return is_object( $user ) && ! empty( $user->display_name ) ? (string) $user->display_name : sprintf( 'User %d', $id );
    }

    private function build( array $element, string $kind ): array {
        $type     = Themify_Tree::type( $element, $kind );
        $settings = 'module' === $kind ? Themify_Editor::settings( $element ) : ( is_array( $element['styling'] ?? null ) ? $element['styling'] : array() );
        $children = array();
        foreach ( Themify_Tree::children( $element, $kind ) as list( $child_kind, $child ) ) {
            $children[] = $this->build( $child, $child_kind );
        }
        $modules = $this->modules();
        $image   = $this->shown( $type, $settings, array( 'image' ) );
        return self::node(
            array(
                'address'  => Themify_Tree::id( $element ),
                'type'     => $type,
                'label'    => 'module' === $kind ? ( $modules[ $type ] ?? $type ) : ucfirst( $kind ),
                'text'     => self::excerpt( $this->shown( $type, $settings, Themify_Editor::TEXT_KINDS ) ),
                'image'    => null === $image ? null : array( 'url' => $image ),
                'link'     => $this->shown( $type, $settings, array( 'link' ) ),
                'dynamic'  => self::dynamic_fields( Themify_Editor::dynamic( $settings ) ),
                'settings' => self::without_elements( $settings ),
                'flags'    => $this->holds_code( $type ) ? array( 'code' ) : array(),
                'children' => $children,
            )
        );
    }

    private static function dynamic_fields( array $stored, string $prefix = '' ): array {
        $fields = array();
        foreach ( $stored as $name => $tag ) {
            if ( ! is_array( $tag ) ) {
                continue;
            }
            if ( is_string( $tag['item'] ?? null ) ) {
                $fields[ $prefix . $name ] = array( 'tag' => $tag['item'] );
            } else {
                $fields += self::dynamic_fields( $tag, $prefix . $name . '.' );
            }
        }
        return $fields;
    }

    private function shown( string $type, array $settings, array $kinds ): ?string {
        foreach ( (array) $this->element_fields( $type ) as $field ) {
            $value = in_array( $field['kind'], $kinds, true ) ? Themify_Tree::value( $settings, explode( '.', str_replace( '.' . Themify_Editor::ITEM . '.', '.0.', $field['name'] ) ) ) : null;
            if ( is_string( $value ) && '' !== $value ) {
                return $value;
            }
        }
        return null;
    }

    private static function without_elements( array $settings ): array {
        foreach ( $settings as $key => $value ) {
            if ( is_array( $value ) ) {
                $id               = Themify_Tree::id( $value );
                $settings[ $key ] = '' === $id ? self::without_elements( $value ) : $id;
            }
        }
        return $settings;
    }

    private static function listed_fields( string $type, array $lists ): array {
        $lists += self::NESTED_FIELDS[ $type ] ?? array();
        $kinds  = array();
        foreach ( array(
            'text'     => 'LINE',
            'textarea' => 'TEXTAREA',
            'link'     => 'LINK',
        ) as $list => $editor ) {
            foreach ( $lists[ $list ] ?? array() as $name ) {
                $kinds[ $name ] = self::kind( $name, $editor );
            }
        }
        foreach ( $lists['repeatable'] ?? array() as $items => $item_fields ) {
            foreach ( $item_fields as $name => $editor ) {
                $kinds[ $items . '.' . Themify_Editor::ITEM . '.' . $name ] = self::kind( $name, $editor );
            }
        }
        $fields = array();
        foreach ( $kinds as $name => $kind ) {
            if ( ! in_array( substr( (string) strrchr( '.' . $name, '.' ), 1 ), self::NOT_FIELDS, true ) ) {
                $fields[] = array(
                    'name'  => (string) $name,
                    'kind'  => $kind,
                    'label' => self::field_label( (string) $name ),
                );
            }
        }
        foreach ( self::SELECTS[ $type ] ?? array() as $name => $options ) {
            $fields[] = array(
                'name'    => $name,
                'kind'    => 'select',
                'label'   => self::field_label( $name ),
                'options' => $options,
            );
        }
        return $fields;
    }

    private static function kind( string $name, string $editor ): string {
        if ( 'LINK' === $editor ) {
            return 1 === preg_match( self::IMAGE_FIELDS, $name ) ? 'image' : 'link';
        }
        return 'LINE' === $editor && 'plain_text' !== $name ? 'text' : 'html';
    }

    private static function field_label( string $name ): string {
        return ucfirst( str_replace( array( '_', '.' ), ' ', $name ) );
    }

    protected function is_on( string $type ): bool {
        return \Themify_Builder_Model::builder_check() && ! \Themify_Builder_Model::is_builder_disabled_for_post_type( $type );
    }

    protected function user_allowed( int $post_id ): bool {
        return class_exists( '\\Themify_Builder_Model' ) && \Themify_Builder_Model::is_frontend_editor_page( $post_id );
    }

    protected function saves_scripts(): bool {
        return ! function_exists( 'themify_builder_can_edit_custom_js' ) || (bool) themify_builder_can_edit_custom_js();
    }

    protected function kept_scripts( array $layout, int $post_id ): array {
        $manager = 'ThemifyBuilder_Data_Manager';
        if ( ! method_exists( $manager, 'collect_button_scripts' ) || ! method_exists( $manager, 'restore_button_scripts' ) ) {
            return array();
        }
        $page  = get_post_meta( $post_id, self::DATA_KEY, true );
        $match = \Closure::bind(
            static function ( array $layout, $page ): array {
                $scripts = array();
                self::collect_button_scripts( $page, $scripts );
                self::restore_button_scripts( $layout, $scripts );
                return $layout;
            },
            null,
            $manager
        );
        return $match( $layout, is_array( $page ) ? $page : json_decode( (string) $page, true ) );
    }

    protected function themify_editor( int $post_id ): int {
        return (int) \Themify_Builder_Model::get_edit_transient( $post_id );
    }

    public function new_id(): string {
        return \Themify_Builder_Model::generateID();
    }

    protected function modules(): array {
        if ( null === $this->names ) {
            $this->names = array();
            foreach ( \Themify_Builder_Component_Module::load_modules() as $slug => $module ) {
                $this->names[ $slug ] = is_string( $module ) ? $module::get_module_name() : $module->get_name();
            }
        }
        return $this->names;
    }

    protected function field_lists( string $type ): ?array {
        if ( ! isset( $this->modules()[ $type ] ) ) {
            return null;
        }
        $module = \Themify_Builder_Component_Module::load_modules( $type );
        $sample = array(
            'mod_name'     => $type,
            'mod_settings' => array(),
        );
        return array_filter(
            array(
                'text'       => $module::get_translatable_text_fields( $sample ),
                'textarea'   => $module::get_translatable_textarea_fields( $sample ),
                'link'       => $module::get_translatable_link_fields( $sample ),
                'repeatable' => $module::get_translatable_repeatable_fields( $sample ),
            )
        );
    }

    protected function layout_part( string $slug ): ?int {
        $part = get_page_by_path( $slug, OBJECT, 'tbuilder_layout_part' );
        return is_object( $part ) ? (int) $part->ID : null;
    }

    protected function text_copy( array $rows ): string {
        return \ThemifyBuilder_Data_Manager::_get_all_builder_text_content( $rows );
    }

    protected function save_data( int $post_id, array $rows ): bool {
        $revisions = defined( 'THEMIFY_BUILDER_CLASSES_DIR' ) ? constant( 'THEMIFY_BUILDER_CLASSES_DIR' ) . '/class-themify-builder-revisions.php' : '';
        if ( ! class_exists( '\\Themify_Builder_Revisions', false ) && is_readable( $revisions ) ) {
            require_once $revisions;
        }
        $saved = \ThemifyBuilder_Data_Manager::save_data( $rows, $post_id, 'frontend' );
        return ! empty( $saved['mid'] ) && -1 !== $saved['mid'];
    }

    protected function remove_css( int $post_id ): void {
        \Themify_Builder_Stylesheet::remove_css_files( $post_id );
    }
}
