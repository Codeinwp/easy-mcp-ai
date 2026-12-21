<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Bricks_Adapter extends Layout_Adapter {

    const AREA_KEYS = array(
        'content' => '_bricks_page_content_2',
        'header'  => '_bricks_page_header_2',
        'footer'  => '_bricks_page_footer_2',
    );

    const SETTINGS_KEY = '_bricks_page_settings';

    const EDITOR_MODE_KEY = '_bricks_editor_mode';

    const TEMPLATE_TYPE     = 'bricks_template';
    const TEMPLATE_TYPE_KEY = '_bricks_template_type';

    const TESTED_VERSIONS = array( '2.4.6' );

    const PIPELINE_CLASS = 'Bricks\\Abilities\\Save_Pipeline';

    const UI_CONTROLS = array( 'info', 'separator', 'apply' );

    const CONTROL_KINDS = array(
        'text'          => 'text',
        'textarea'      => 'text',
        'editor'        => 'html',
        'link'          => 'link',
        'image'         => 'image',
        'image-gallery' => 'gallery',
        'select'        => 'select',
        'number'        => 'number',
        'checkbox'      => 'boolean',
        'color'         => 'color',
        'icon'          => 'icon',
        'repeater'      => 'list',
        'code'          => 'code',
    );

    private $fields = array();

    public function id(): string {
        return 'bricks';
    }

    public function label(): string {
        return 'Bricks';
    }

    public function is_present(): bool {
        return Builder_Presence::of( $this->id() );
    }

    public function version(): string {
        return defined( 'BRICKS_VERSION' ) ? (string) constant( 'BRICKS_VERSION' ) : '';
    }

    public function owns( object $post ): bool {
        if ( 'wordpress' === get_post_meta( (int) $post->ID, self::EDITOR_MODE_KEY, true ) ) {
            return false;
        }
        return array() !== (array) $this->stored_elements( (int) $post->ID, $this->area( $post ) );
    }

    public function renders_post_content( object $post ): bool {
        unset( $post );
        return false;
    }

    public function released_by( array $meta ): bool {
        return array_key_exists( self::EDITOR_MODE_KEY, $meta ) && is_scalar( $meta[ self::EDITOR_MODE_KEY ] ) && 'wordpress' === (string) $meta[ self::EDITOR_MODE_KEY ];
    }

    public function layout_meta_keys(): array {
        return array_merge( array_values( self::AREA_KEYS ), array( self::SETTINGS_KEY ) );
    }

    public function source( object $post ): string {
        return (string) wp_json_encode( $this->stored_elements( (int) $post->ID, $this->area( $post ) ) );
    }

    public function nodes( object $post ): array {
        $elements = $this->stored_elements( (int) $post->ID, $this->area( $post ) );
        if ( null === $elements ) {
            throw new \RuntimeException( sprintf( 'The Bricks layout of post %d cannot be read.', (int) $post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $by_id = array();
        foreach ( $elements as $element ) {
            if ( isset( $element['id'] ) && is_scalar( $element['id'] ) && '' !== (string) $element['id'] && ! isset( $by_id[ (string) $element['id'] ] ) ) {
                $by_id[ (string) $element['id'] ] = $element;
            }
        }
        $roots = array();
        foreach ( $by_id as $id => $element ) {
            $parent = isset( $element['parent'] ) && is_scalar( $element['parent'] ) ? (string) $element['parent'] : '';
            if ( ! isset( $by_id[ $parent ] ) || $parent === $id ) {
                $roots[] = $id;
            }
        }
        $seen = array();
        return $this->build( $roots, $by_id, $seen );
    }

    public function element_types(): array {
        $types = array();
        foreach ( $this->element_names() as $type ) {
            $fields = $this->element_fields( $type );
            if ( null === $fields ) {
                continue;
            }
            $entry = $this->registry_entry( $type );
            $item  = array(
                'type'     => $type,
                'label'    => isset( $entry['label'] ) && is_string( $entry['label'] ) && '' !== $entry['label'] ? $entry['label'] : $type,
                'category' => isset( $entry['category'] ) && is_string( $entry['category'] ) ? $entry['category'] : '',
            );
            if ( Bricks_Editor::runs_code( $type, $fields ) ) {
                $item['code'] = true;
            }
            $types[] = $item;
        }
        return $types;
    }

    public function element_fields( string $type ): ?array {
        if ( ! array_key_exists( $type, $this->fields ) ) {
            $controls              = in_array( $type, $this->element_names(), true ) ? $this->controls( $type ) : null;
            $this->fields[ $type ] = null === $controls ? null : self::fields_of( $controls, $this->control_groups( $type ) );
        }
        return $this->fields[ $type ];
    }

    public function writes_here(): bool {
        return null === $this->version_refusal( self::TESTED_VERSIONS );
    }

    public function edit_refusal( object $post ): ?string {
        if ( ! $this->is_present() ) {
            return 'Bricks is not active, so this layout can be read but not saved.';
        }
        $refusal = $this->version_refusal( self::TESTED_VERSIONS );
        if ( null !== $refusal ) {
            return $refusal;
        }
        if ( ! $this->has_pipeline() ) {
            return 'Bricks\' save pipeline is not available on this site, so this layout can be read but not saved. Make the change in Bricks itself, or check for an Easy MCP AI update.';
        }
        return $this->access_refusal( $post );
    }

    public function access_refusal( object $post ): ?string {
        if ( ! $this->can_edit( $post ) ) {
            return 'Bricks does not let this account edit this item with its builder (Bricks › Settings › Builder access, or the post type is not enabled for Bricks).';
        }
        return null;
    }

    public function edit( object $post, array $ops, bool $dry_run, ?callable $fence = null ): array {
        $post_id = (int) $post->ID;
        $refusal = $this->edit_refusal( $post );
        if ( null !== $refusal ) {
            throw self::refusal( array( $refusal ) );
        }
        $area   = $this->area( $post );
        $stored = $this->stored_elements( $post_id, $area );
        if ( null === $stored || array() === $stored ) {
            throw self::refusal( array( sprintf( 'Post %d has no Bricks layout to edit.', $post_id ) ) );
        }
        $editor = new Bricks_Editor( array( $this, 'element_fields' ), array( $this, 'image_value' ), current_user_can( 'unfiltered_html' ), array( $this, 'kses' ) );
        $plan   = $editor->plan( $stored, $ops );
        if ( array() !== $plan['errors'] ) {
            throw self::refusal( $plan['errors'] );
        }
        $denied = $this->denied_permissions( $stored, $plan['elements'], $plan['results'] );
        if ( array() !== $denied ) {
            throw self::refusal( array( sprintf( 'Bricks\' builder permissions of your account do not include %s, which Bricks requires to change these elements; nothing was saved.', implode( ' and ', $denied ) ) ) );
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
        if ( $changed ) {
            $check = $this->compare_saves( $post_id, $area, $stored, $plan['elements'], self::written( $plan['results'] ) );
            if ( array() !== $check['refusals'] ) {
                throw self::refusal( $check['refusals'] );
            }
            $warnings = array_merge( $warnings, $check['warnings'] );
        }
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
        $saved = $this->save( $post_id, $plan['elements'], $area, $this->digest( $stored ) );
        if ( is_wp_error( $saved ) ) {
            if ( in_array( $saved->get_error_code(), array( 'document_digest_mismatch', 'document_write_conflict' ), true ) ) {
                throw new \RuntimeException( sprintf( 'The layout of post %d changed while this edit was being prepared, so nothing was saved. Read it again%s and redo the edit.', $post_id, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? ' with wp_get_page_layout' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            throw new \RuntimeException( sprintf( 'Bricks refused to save the layout of post %d: %s', $post_id, $saved->get_error_message() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $after = $this->stored_elements( $post_id, $area );
        if ( null === $after || self::same( $after, $stored ) ) {
            throw new \RuntimeException( sprintf( 'Bricks did not store the edit of post %d: its layout is unchanged, so something stopped the write of %s (a plugin filter or a database error).', $post_id, self::AREA_KEYS[ $area ] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'changed'  => true,
            'saved'    => true,
            'results'  => Text_Replacement::shown( self::read_back( $plan['results'], $after, $warnings ), $plan['results'] ),
            'warnings' => $warnings,
        );
    }

    private function compare_saves( int $post_id, string $area, array $stored, array $planned, array $written ): array {
        $planned_run = $this->dry_run( $post_id, $planned, $area );
        if ( is_wp_error( $planned_run ) ) {
            return array(
                'refusals' => array( sprintf( 'Bricks refuses this layout: %s', $planned_run->get_error_message() ) ),
                'warnings' => array(),
            );
        }
        $stored_run = $this->dry_run( $post_id, $stored, $area );
        if ( is_wp_error( $stored_run ) ) {
            return array(
                'refusals' => array( sprintf( 'Bricks refuses the layout as it is stored now, so no edit of it can be saved here: %s', $stored_run->get_error_message() ) ),
                'warnings' => array(),
            );
        }
        $now      = self::by_id( $stored );
        $wanted   = self::by_id( $planned );
        $as_saved = self::by_id( $planned_run['elements'] ?? array() );
        $as_is    = self::by_id( $stored_run['elements'] ?? array() );
        if ( array_keys( $as_saved ) !== array_keys( $as_is ) ) {
            return array(
                'refusals' => array( 'Bricks would add, remove or reorder elements on this save, so nothing was saved.' ),
                'warnings' => array(),
            );
        }
        $refusals = array();
        $warnings = array();
        foreach ( $as_saved as $id => $element ) {
            $keep     = $as_is[ $id ];
            $settings = self::settings( $element );
            $kept     = self::settings( $keep );
            $planned_settings = self::settings( $wanted[ $id ] ?? array() );
            $own      = $written[ $id ] ?? array();
            foreach ( $own as $name ) {
                if ( ! self::same( $settings[ $name ] ?? null, $planned_settings[ $name ] ?? null ) ) {
                    $refusals[] = sprintf( 'Bricks would store %s of element %s differently from what was sent (%s), so nothing was saved.', $name, $id, self::shown( $settings[ $name ] ?? null ) );
                }
            }
            $others = array();
            foreach ( array_unique( array_merge( array_keys( $settings ), array_keys( $kept ) ) ) as $name ) {
                if ( ! in_array( (string) $name, $own, true ) && ! self::same( $settings[ $name ] ?? null, $kept[ $name ] ?? null ) ) {
                    $others[] = (string) $name;
                }
            }
            if ( ! self::same( self::outside_settings( $element ), self::outside_settings( $keep ) ) ) {
                $others[] = 'its place or label';
            }
            if ( array() !== $others ) {
                $refusals[] = sprintf( 'Bricks would also change %s of element %s, which this call does not write, so nothing was saved.', implode( ', ', $others ), $id );
                continue;
            }
            $before = $now[ $id ] ?? array();
            $moved  = array();
            foreach ( array_unique( array_merge( array_keys( $kept ), array_keys( self::settings( $before ) ) ) ) as $name ) {
                if ( ! in_array( (string) $name, $own, true ) && ! self::same( $kept[ $name ] ?? null, self::settings( $before )[ $name ] ?? null ) ) {
                    $moved[] = (string) $name;
                }
            }
            if ( ! self::same( self::outside_settings( $keep ), self::outside_settings( $before ) ) ) {
                $moved[] = 'its place or label';
            }
            if ( array() !== $moved ) {
                $warnings[] = sprintf( 'Bricks\' save also rewrites %s of element %s, as any save of this layout in Bricks would.', implode( ', ', $moved ), $id );
            }
        }
        return array(
            'refusals' => $refusals,
            'warnings' => $warnings,
        );
    }

    public function vendor_route( object $post, array $nodes ): ?array {
        unset( $post, $nodes );
        $off = array();
        if ( ! function_exists( 'wp_get_abilities' ) || ! isset( ( (array) wp_get_abilities() )['bricks/add-element'] ) ) {
            $off[] = 'Bricks\' abilities are not registered: they need Bricks 2.4 or later on WordPress 6.9 or later, and BRICKS_DISABLE_MCP, a change in Bricks\' code or an error while loading them also stops them (an error is written to the PHP error log)';
        }
        $enabled = array_map( 'strval', array_filter( (array) get_option( 'easy_mcp_ai_enabled_abilities', array() ), 'is_scalar' ) );
        if ( ! in_array( 'bricks/add-element', $enabled, true ) ) {
            $off[] = 'Bricks\' add-element ability is not switched on in Easy MCP AI › Tools';
        }
        if ( array() === $off ) {
            $caller = self::caller_reason( 'wp_ability_bricks_add_element' );
            if ( null !== $caller ) {
                $off[] = $caller;
            }
        }
        return array(
            'elements'  => 'structure',
            'tool'      => 'wp_ability_bricks_add_element',
            'ability'   => 'bricks/add-element',
            'available' => array() === $off,
            'switch_on' => $off,
            'note'      => 'Adding, moving and removing elements (bricks/add-element, bricks/remove-element, bricks/set-page-elements), styles, classes, components, templates and page settings are Bricks\' own abilities.',
        );
    }

    public function restore_refusal( object $post, int $revision_id ): ?string {
        $post_id = (int) $post->ID;
        foreach ( array_merge( array_values( self::AREA_KEYS ), array( self::SETTINGS_KEY ) ) as $key ) {
            $kept = get_post_meta( $revision_id, $key, true );
            if ( ! empty( $kept ) && ! self::same( $kept, get_post_meta( $post_id, $key, true ) ) ) {
                $tool = \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_ability_bricks_restore_revision' ) ? 'wp_ability_bricks_restore_revision (' : '';
                return sprintf( 'revision %d holds a Bricks layout or page settings other than the page\'s, and WordPress\'s restore does not copy them back, so the page would stay as it is. Bricks\' own restore copies them: %sBricks\' restore-revision ability%s.', $revision_id, $tool, '' === $tool ? '' : ')' );
            }
        }
        return null;
    }

    public function kses( string $html ): string {
        return wp_kses_post( $html );
    }

    public function image_value( int $attachment_id, string $size ): ?array {
        $image = self::library_image( $attachment_id );
        if ( null === $image ) {
            return null;
        }
        $sized = function_exists( 'wp_get_attachment_image_src' ) ? wp_get_attachment_image_src( $attachment_id, $size ) : false;
        $file  = get_attached_file( $attachment_id );
        return array(
            'id'       => $attachment_id,
            'filename' => is_string( $file ) ? wp_basename( $file ) : '',
            'size'     => $size,
            'full'     => $image['url'],
            'url'      => is_array( $sized ) && isset( $sized[0] ) && is_string( $sized[0] ) && '' !== $sized[0] ? $sized[0] : $image['url'],
        );
    }

    protected function area( object $post ): string {
        if ( self::TEMPLATE_TYPE !== ( $post->post_type ?? '' ) ) {
            return 'content';
        }
        $type = get_post_meta( (int) $post->ID, self::TEMPLATE_TYPE_KEY, true );
        return 'header' === $type || 'footer' === $type ? $type : 'content';
    }

    protected function stored_elements( int $post_id, string $area ): ?array {
        wp_cache_delete( $post_id, 'post_meta' );
        $elements = get_post_meta( $post_id, self::AREA_KEYS[ $area ], true );
        return is_array( $elements ) ? array_values( $elements ) : null;
    }

    protected function has_pipeline(): bool {
        foreach ( array( 'dry_run_partial', 'execute_partial', 'document_digest' ) as $method ) {
            if ( ! is_callable( array( self::PIPELINE_CLASS, $method ) ) ) {
                return false;
            }
        }
        return true;
    }

    protected function dry_run( int $post_id, array $elements, string $area ) {
        return call_user_func( array( self::PIPELINE_CLASS, 'dry_run_partial' ), $post_id, $elements, $area );
    }

    protected function save( int $post_id, array $elements, string $area, string $digest ) {
        return call_user_func( array( self::PIPELINE_CLASS, 'execute_partial' ), $post_id, $elements, $area, $digest );
    }

    protected function digest( array $elements ): string {
        return (string) call_user_func( array( self::PIPELINE_CLASS, 'document_digest' ), $elements );
    }

    protected function element_names(): array {
        if ( ! class_exists( '\\Bricks\\Elements' ) || ! isset( \Bricks\Elements::$elements ) || ! is_array( \Bricks\Elements::$elements ) ) {
            return array();
        }
        return array_map( 'strval', array_keys( \Bricks\Elements::$elements ) );
    }

    protected function registry_entry( string $type ): array {
        $entry = class_exists( '\\Bricks\\Elements' ) && is_array( \Bricks\Elements::$elements ) ? ( \Bricks\Elements::$elements[ $type ] ?? array() ) : array();
        return is_array( $entry ) ? $entry : array();
    }

    protected function controls( string $type ): ?array {
        if ( ! is_callable( array( '\\Bricks\\Elements', 'get_element' ) ) ) {
            return null;
        }
        try {
            $controls = \Bricks\Elements::get_element( array( 'name' => $type ), 'controls' );
        } catch ( \Throwable $e ) {
            return null;
        }
        return is_array( $controls ) ? $controls : null;
    }

    protected function control_groups( string $type ): array {
        $groups = $this->registry_entry( $type )['controlGroups'] ?? array();
        return is_array( $groups ) ? $groups : array();
    }

    private function denied_permissions( array $stored, array $planned, array $results ): array {
        $needed = array();
        foreach ( $results as $result ) {
            $needed[] = 'edit_element_' . $result['type'];
            $before   = (array) Bricks_Editor::settings_of( $stored, $result['element'] );
            $after    = (array) Bricks_Editor::settings_of( $planned, $result['element'] );
            foreach ( array_keys( $before + $after ) as $key ) {
                if ( ! self::same( $before[ $key ] ?? null, $after[ $key ] ?? null ) ) {
                    $needed[] = 'hasLoop' === $key ? 'access_query_loop_builder' : 'access_element_content';
                }
            }
        }
        $denied = array();
        foreach ( array_unique( $needed ) as $permission ) {
            if ( ! $this->has_permission( $permission ) ) {
                $denied[] = $permission;
            }
        }
        return $denied;
    }

    protected function has_permission( string $permission ): bool {
        if ( ! is_callable( array( '\\Bricks\\Builder_Permissions', 'user_has_permission' ) ) ) {
            return false;
        }
        try {
            return (bool) \Bricks\Builder_Permissions::user_has_permission( $permission );
        } catch ( \Throwable $e ) {
            return false;
        }
    }

    protected function can_edit( object $post ): bool {
        if ( ! is_callable( array( '\\Bricks\\Capabilities', 'current_user_can_use_builder' ) ) ) {
            return false;
        }
        try {
            return (bool) \Bricks\Capabilities::current_user_can_use_builder( (int) $post->ID );
        } catch ( \Throwable $e ) {
            return false;
        }
    }

    private function build( array $ids, array $by_id, array &$seen ): array {
        $nodes = array();
        foreach ( $ids as $id ) {
            if ( isset( $seen[ $id ] ) || ! isset( $by_id[ $id ] ) ) {
                continue;
            }
            $seen[ $id ] = true;
            $element     = $by_id[ $id ];
            $type        = isset( $element['name'] ) && is_string( $element['name'] ) ? $element['name'] : '';
            $settings    = self::settings( $element );
            $fields      = (array) $this->element_fields( $type );
            $entry       = $this->registry_entry( $type );
            $label       = isset( $element['label'] ) && is_string( $element['label'] ) && '' !== $element['label'] ? $element['label'] : ( isset( $entry['label'] ) && is_string( $entry['label'] ) && '' !== $entry['label'] ? $entry['label'] : $type );
            $nodes[]     = self::node(
                array(
                    'address'  => $id,
                    'type'     => $type,
                    'label'    => $label,
                    'text'     => self::excerpt( self::first( $fields, $settings, array( 'text', 'html' ) ) ),
                    'image'    => self::image( self::first( $fields, $settings, array( 'image' ) ) ),
                    'link'     => self::link( self::first( $fields, $settings, array( 'link' ) ) ),
                    'settings' => $settings,
                    'flags'    => Bricks_Editor::runs_code( $type, $fields ) ? array( 'code' ) : array(),
                    'children' => $this->build( self::children_of( $id, $element, $by_id ), $by_id, $seen ),
                )
            );
        }
        return $nodes;
    }

    private static function children_of( string $id, array $element, array $by_id ): array {
        $children = array();
        foreach ( isset( $element['children'] ) && is_array( $element['children'] ) ? $element['children'] : array() as $child ) {
            if ( is_scalar( $child ) && isset( $by_id[ (string) $child ] ) ) {
                $children[] = (string) $child;
            }
        }
        foreach ( $by_id as $child => $candidate ) {
            $parent = isset( $candidate['parent'] ) && is_scalar( $candidate['parent'] ) ? (string) $candidate['parent'] : '';
            if ( $parent === $id && (string) $child !== $id && ! in_array( (string) $child, $children, true ) ) {
                $children[] = (string) $child;
            }
        }
        return $children;
    }

    private static function fields_of( array $controls, array $groups ): array {
        $fields = array();
        foreach ( $controls as $name => $control ) {
            $name = (string) $name;
            if ( ! is_array( $control ) || '' === $name || '_' === $name[0] || isset( $control['css'] ) ) {
                continue;
            }
            $tab  = isset( $control['tab'] ) && is_string( $control['tab'] ) && '' !== $control['tab'] ? $control['tab'] : 'content';
            $type = isset( $control['type'] ) && is_string( $control['type'] ) ? $control['type'] : '';
            if ( 'content' !== $tab || in_array( $type, self::UI_CONTROLS, true ) ) {
                continue;
            }
            $kind = self::CONTROL_KINDS[ $type ] ?? 'other';
            if ( 'number' === $kind && ! empty( $control['units'] ) ) {
                $kind = 'size';
            }
            $options = isset( $control['options'] ) && is_array( $control['options'] ) ? array_map( 'strval', array_keys( $control['options'] ) ) : array();
            if ( 'select' === $kind && array() === $options ) {
                $kind = 'other';
            }
            $field = array(
                'name'    => $name,
                'kind'    => $kind,
                'label'   => isset( $control['label'] ) && is_string( $control['label'] ) ? $control['label'] : '',
                'control' => $type,
            );
            if ( 'select' === $kind ) {
                $field['options'] = $options;
                if ( ! empty( $control['multiple'] ) ) {
                    $field['multiple'] = true;
                }
            }
            if ( isset( $control['default'] ) && is_scalar( $control['default'] ) ) {
                $field['default'] = $control['default'];
            }
            $group     = isset( $control['group'] ) && is_scalar( $control['group'] ) ? ( $groups[ (string) $control['group'] ] ?? null ) : null;
            $condition = array_merge(
                self::condition( $control['required'] ?? null )[0] ?? array(),
                self::condition( is_array( $group ) ? ( $group['required'] ?? null ) : null )[0] ?? array()
            );
            if ( array() !== $condition ) {
                $field['condition'] = array( $condition );
            }
            $fields[] = $field;
        }
        return $fields;
    }

    private static function condition( $required ): array {
        if ( ! is_array( $required ) || array() === $required ) {
            return array();
        }
        if ( ! is_array( reset( $required ) ) ) {
            $required = array( $required );
        }
        $clauses = array();
        foreach ( $required as $clause ) {
            if ( ! is_array( $clause ) || ! isset( $clause[0] ) || ! is_string( $clause[0] ) || '' === $clause[0] || isset( $clause[3] ) ) {
                continue;
            }
            $clauses[] = array(
                'path'    => $clause[0],
                'operand' => isset( $clause[1] ) && is_string( $clause[1] ) && '' !== $clause[1] ? $clause[1] : '!=',
                'value'   => $clause[2] ?? '',
            );
        }
        return array() === $clauses ? array() : array( $clauses );
    }

    private static function first( array $fields, array $settings, array $kinds ) {
        foreach ( $fields as $field ) {
            if ( in_array( $field['kind'], $kinds, true ) ) {
                $value = $settings[ $field['name'] ] ?? null;
                if ( null !== $value && '' !== $value ) {
                    return $value;
                }
            }
        }
        return null;
    }

    private static function image( $image ): ?array {
        if ( ! is_array( $image ) || empty( $image['url'] ) || ! is_string( $image['url'] ) ) {
            return null;
        }
        $outline = array( 'url' => $image['url'] );
        if ( isset( $image['id'] ) && is_numeric( $image['id'] ) && (int) $image['id'] > 0 ) {
            $outline = array( 'id' => (int) $image['id'] ) + $outline;
        }
        return $outline;
    }

    private static function link( $link ): ?string {
        $url = is_array( $link ) ? ( $link['url'] ?? null ) : null;
        return is_string( $url ) && '' !== $url ? $url : null;
    }

    private static function written( array $results ): array {
        $written = array();
        foreach ( $results as $result ) {
            $names = 'set_fields' === $result['op'] ? array_keys( (array) $result['after'] ) : array( $result['field'] );
            foreach ( $names as $name ) {
                $written[ $result['element'] ][] = (string) $name;
            }
        }
        return $written;
    }

    private static function read_back( array $results, array $stored, array &$warnings ): array {
        $later = array();
        $found = array();
        for ( $index = count( $results ) - 1; $index >= 0; $index-- ) {
            $result   = $results[ $index ];
            $settings = (array) Bricks_Editor::settings_of( $stored, $result['element'] );
            $several  = 'set_fields' === $result['op'];
            $planned  = $several ? (array) $result['after'] : array( $result['field'] => $result['after'] );
            $after    = $planned;
            foreach ( $planned as $name => $value ) {
                $key = $result['element'] . "\0" . $name;
                if ( isset( $later[ $key ] ) ) {
                    continue;
                }
                $later[ $key ] = true;
                $kept          = $settings[ $name ] ?? null;
                if ( Bricks_Editor::reads_back( $value, $kept ) ) {
                    continue;
                }
                $after[ $name ]    = $kept;
                $found[ $index ][] = sprintf( 'Bricks stored %s of element %s differently from what was sent; `after` shows what it stored.', $name, $result['element'] );
            }
            $results[ $index ]['after'] = $several ? $after : $after[ $result['field'] ];
        }
        ksort( $found );
        foreach ( $found as $messages ) {
            array_push( $warnings, ...$messages );
        }
        return $results;
    }

    private static function by_id( array $elements ): array {
        $by_id = array();
        foreach ( $elements as $element ) {
            if ( is_array( $element ) && isset( $element['id'] ) && is_scalar( $element['id'] ) ) {
                $by_id[ (string) $element['id'] ] = $element;
            }
        }
        return $by_id;
    }

    private static function settings( array $element ): array {
        return isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
    }

    private static function outside_settings( array $element ): array {
        unset( $element['settings'] );
        return $element;
    }

    private static function shown( $value ): string {
        return null === $value ? 'it would remove it' : 'it would store ' . (string) wp_json_encode( $value );
    }

    private static function same( $a, $b ): bool {
        return serialize( self::sorted( $a ) ) === serialize( self::sorted( $b ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- a comparison key, never stored or read back.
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
