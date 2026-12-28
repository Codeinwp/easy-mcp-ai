<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Elementor_Adapter extends Layout_Adapter implements Layout_Starter {

    const EDIT_MODE_KEY = '_elementor_edit_mode';

    const DATA_KEY = '_elementor_data';

    const LIBRARY_TYPE = 'elementor_library';

    const V4_ABILITY = 'elementor/manage-elements';

    const V4_TOOL = 'wp_ability_elementor_manage_elements';

    const V4_INSERT_ABILITY = 'elementor/build-composition';

    const V4_INSERT_TOOL = 'wp_ability_elementor_build_composition';

    const ATOMIC_EDITOR = 'e_atomic_elements';

    const ATOMIC_OFF_REASON = 'Elementor’s Atomic Editor is off, and Elementor runs that ability only while it is on (Elementor › Settings › Atomic Editor)';

    const V4_GATE = 'Elementor\\Modules\\Mcp\\Utils\\Mcp_V4_Gate';

    const JSON_TEXT = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    const ROLES = array(
        'heading'        => array( 'text' => 'title', 'link' => 'link' ),
        'text-editor'    => array( 'text' => 'editor' ),
        'button'         => array( 'text' => 'text', 'link' => 'link' ),
        'image'          => array( 'image' => 'image', 'link' => 'link' ),
        'icon-box'       => array( 'text' => 'title_text', 'link' => 'link' ),
        'image-box'      => array( 'text' => 'title_text', 'image' => 'image', 'link' => 'link' ),
        'call-to-action' => array( 'text' => 'title', 'image' => 'bg_image', 'link' => 'link' ),
        'testimonial'    => array( 'text' => 'testimonial_content', 'image' => 'testimonial_image' ),
        'e-heading'      => array( 'text' => 'title', 'link' => 'link' ),
        'e-paragraph'    => array( 'text' => 'paragraph', 'link' => 'link' ),
        'e-button'       => array( 'text' => 'text', 'link' => 'link' ),
        'e-image'        => array( 'image' => 'image', 'link' => 'link' ),
        'container'      => array( 'image' => 'background_image' ),
        'section'        => array( 'image' => 'background_image' ),
        'column'         => array( 'image' => 'background_image' ),
    );

    const TABS = array( 'content', 'layout', 'style', 'advanced' );

    const CONTENT_KEPT     = 'kept';
    const CONTENT_RESTORED = 'restored';
    const CONTENT_LEFT     = 'left';
    const CONTENT_LOST     = 'lost';
    const CONTENT_UNSURE   = 'unsure';

    const ALL_FIELDS = '*';

    const FRONT_END_REFUSAL = 'Elementor is treating this request as a front-end page view, where it labels every widget control (the CSS ID too) as Content, so the fields cannot be told apart. Nothing was changed.';

    const FALLBACK_TEXT = array( 'title', 'text', 'editor', 'title_text', 'description_text', 'description', 'content', 'caption' );

    const UI_CONTROLS = array( 'section', 'tab', 'tabs', 'heading', 'notice', 'raw_html', 'deprecated_notice', 'alert', 'divider', 'button', 'hidden', 'promotion_control' );

    const CONTROL_KINDS = array(
        'text'     => 'text',
        'textarea' => 'text',
        'wysiwyg'  => 'html',
        'code'     => 'code',
        'url'      => 'link',
        'media'    => 'image',
        'gallery'  => 'gallery',
        'select'   => 'select',
        'select2'  => 'select',
        'choose'   => 'select',
        'number'   => 'number',
        'slider'   => 'size',
        'switcher' => 'boolean',
        'popover_toggle' => 'boolean',
        'dimensions'     => 'spacing',
        'gaps'           => 'gap',
        'font'           => 'text',
        'visual_choice'  => 'select',
        'color'    => 'color',
        'icons'    => 'icon',
        'icon'     => 'icon',
        'box_shadow'  => 'shadow',
        'text_shadow' => 'shadow',
    );

    const ANIMATION_CONTROLS = array( 'animation', 'exit_animation', 'hover_animation' );

    const TOGGLE_CONTROLS = array( 'choose', 'visual_choice' );

    const SHADOW_PARTS = array(
        'box_shadow'  => array( 'horizontal' => 0, 'vertical' => 0, 'blur' => 10, 'spread' => 0, 'color' => 'rgba(0,0,0,0.5)' ),
        'text_shadow' => array( 'horizontal' => 0, 'vertical' => 0, 'blur' => 10, 'color' => 'rgba(0,0,0,0.3)' ),
    );

    const QUERY_CONTROLS = array( 'query', 'template_query' );

    const ADDON_PICKER = 'eael-select2';

    const WOODMART_PICKER = 'wd_autocomplete';

    const ADDON_CHOICES = array( 'wd_buttons', self::SMARTMAG_CHOICE, 'imagechoose' );

    const SMARTMAG_CHOICE = 'bunyad-selectize';

    private $widgets_manager;

    private $documents;

    private $elements_manager;

    private $devices;

    private $tags_manager;

    private $tags = array();

    private $save_rows = null;

    public function __construct( ?callable $widgets_manager = null, ?callable $documents = null, ?callable $elements_manager = null, ?callable $devices = null, ?callable $tags_manager = null ) {
        $this->widgets_manager  = $widgets_manager;
        $this->documents        = $documents;
        $this->elements_manager = $elements_manager;
        $this->devices          = $devices;
        $this->tags_manager     = $tags_manager;
    }

    public function id(): string {
        return 'elementor';
    }

    public function label(): string {
        return 'Elementor';
    }

    public function is_present(): bool {
        return Builder_Presence::of( $this->id() );
    }

    public function version(): string {
        return defined( 'ELEMENTOR_VERSION' ) ? (string) constant( 'ELEMENTOR_VERSION' ) : '';
    }

    public function owns( object $post ): bool {
        return self::LIBRARY_TYPE === $post->post_type
            || 'builder' === get_post_meta( $post->ID, self::EDIT_MODE_KEY, true );
    }

    public function renders_post_content( object $post ): bool {
        try {
            return array() === self::tree( (int) $post->ID );
        } catch ( \RuntimeException $e ) {
            return true;
        }
    }

    public function released_by( array $meta ): bool {
        return array_key_exists( self::EDIT_MODE_KEY, $meta ) && is_scalar( $meta[ self::EDIT_MODE_KEY ] ) && '' === (string) $meta[ self::EDIT_MODE_KEY ];
    }

    public function layout_meta_keys(): array {
        return array( self::DATA_KEY );
    }

    public function source( object $post ): string {
        return self::stored_source( (int) $post->ID );
    }

    private static function stored_source( int $post_id ): string {
        $raw = get_post_meta( $post_id, self::DATA_KEY, true );
        return is_string( $raw ) ? $raw : (string) wp_json_encode( $raw );
    }

    public function nodes( object $post ): array {
        return $this->build( self::tree( (int) $post->ID ) );
    }

    private static function tree( int $post_id ): array {
        $raw = get_post_meta( $post_id, self::DATA_KEY, true );
        if ( '' === $raw || array() === $raw ) {
            return array();
        }
        $tree = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
        if ( ! is_array( $tree ) ) {
            throw new \RuntimeException( sprintf( 'Post %d is built with Elementor, but its layout (%s) is not valid JSON, so it cannot be read.', $post_id, self::DATA_KEY ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $tree;
    }

    private function build( array $elements ): array {
        $nodes = array();
        foreach ( $elements as $element ) {
            if ( ! is_array( $element ) ) {
                continue;
            }
            $el_type  = isset( $element['elType'] ) ? (string) $element['elType'] : '';
            $type     = 'widget' === $el_type && isset( $element['widgetType'] ) ? (string) $element['widgetType'] : $el_type;
            $settings = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
            $atomic   = self::is_v4_element( $type, $settings );
            $roles    = self::ROLES[ $type ] ?? array();
            $flags    = $atomic ? array( 'atomic' ) : array();
            if ( 'html' === $type ) {
                $flags[] = 'code';
            }
            $tags    = Elementor_Dynamic_Tags::bound( $settings );
            $shown   = array_diff_key( $settings, $tags );
            $nodes[] = self::node(
                array(
                    'address'  => isset( $element['id'] ) ? (string) $element['id'] : '',
                    'type'     => $type,
                    'text'     => self::excerpt( self::plain( $shown[ $roles['text'] ?? '' ] ?? self::fallback_text( $shown ) ) ),
                    'image'    => isset( $roles['image'] ) ? self::image( self::plain( $shown[ $roles['image'] ] ?? null ) ) : null,
                    'link'     => isset( $roles['link'] ) ? self::link( self::plain( $shown[ $roles['link'] ] ?? null ) ) : null,
                    'dynamic'  => $tags,
                    'settings' => $settings,
                    'flags'    => $flags,
                    'lists'    => 'widget' === $el_type && ! $atomic ? $this->lists( $type, $settings, isset( $element['elements'] ) && is_array( $element['elements'] ) ? array_values( $element['elements'] ) : array() ) : array(),
                    'children' => isset( $element['elements'] ) && is_array( $element['elements'] ) ? $this->build( $element['elements'] ) : array(),
                )
            );
        }
        return $nodes;
    }

    private static function fallback_text( array $settings ): ?string {
        foreach ( self::FALLBACK_TEXT as $key ) {
            $value = self::plain( $settings[ $key ] ?? null );
            if ( is_string( $value ) && '' !== trim( $value ) ) {
                return $value;
            }
        }
        return null;
    }

    private static function plain( $value ) {
        if ( is_array( $value ) && array_key_exists( '$$type', $value ) && array_key_exists( 'value', $value ) ) {
            return self::plain( $value['value'] );
        }
        if ( is_array( $value ) ) {
            return array_map( array( __CLASS__, 'plain' ), $value );
        }
        return $value;
    }

    public static function is_v4_element( string $type, array $settings ): bool {
        return 0 === strpos( $type, 'e-' ) || self::has_transformables( $settings );
    }

    private static function has_transformables( array $settings ): bool {
        foreach ( $settings as $value ) {
            if ( is_array( $value ) && array_key_exists( '$$type', $value ) ) {
                return true;
            }
        }
        return false;
    }

    private static function image( $media ): ?array {
        if ( ! is_array( $media ) ) {
            return null;
        }
        if ( isset( $media['src'] ) && is_array( $media['src'] ) ) {
            $media = $media['src'];
        }
        $image = array();
        if ( ! empty( $media['id'] ) && is_numeric( $media['id'] ) ) {
            $image['id'] = (int) $media['id'];
        }
        if ( ! empty( $media['url'] ) && is_string( $media['url'] ) ) {
            $image['url'] = $media['url'];
        }
        return array() === $image ? null : $image;
    }

    private static function link( $link ): ?string {
        if ( is_string( $link ) && '' !== $link ) {
            return $link;
        }
        if ( ! is_array( $link ) ) {
            return null;
        }
        foreach ( array( 'url', 'destination', 'href' ) as $key ) {
            if ( ! empty( $link[ $key ] ) && is_string( $link[ $key ] ) ) {
                return $link[ $key ];
            }
        }
        return null;
    }

    public function element_types(): array {
        $types = array();
        foreach ( $this->widgets() as $slug => $widget ) {
            if ( ! is_object( $widget ) ) {
                continue;
            }
            $categories = method_exists( $widget, 'get_categories' ) ? (array) $widget->get_categories() : array();
            $entry      = array(
                'type'     => (string) $slug,
                'label'    => method_exists( $widget, 'get_title' ) ? (string) $widget->get_title() : (string) $slug,
                'category' => isset( $categories[0] ) ? (string) $categories[0] : '',
            );
            if ( method_exists( $widget, 'get_props_schema' ) ) {
                $entry['atomic'] = true;
            }
            $types[] = $entry;
        }
        return $types;
    }

    public function element_fields( string $type ): ?array {
        return $this->tab_fields( $type, self::primary_tab( $type ) );
    }

    public static function primary_tab( string $type ): string {
        return in_array( $type, Elementor_Editor::CONTAINERS, true ) ? 'layout' : 'content';
    }

    public function tab_fields( string $type, string $tab ): ?array {
        $element = $this->element_type( $type );
        if ( null === $element ) {
            return null;
        }
        $controls = (array) $element->get_controls();
        self::refuse_front_end_controls( $controls );
        $devices = $this->active_devices();
        $stack   = self::declared_text( $controls );
        $offered = array();
        $tags    = $this->dynamic_tags();
        foreach ( $tags as $tag ) {
            $offered = array_merge( $offered, $tag['categories'] );
        }
        $fields  = array();
        foreach ( $controls as $control ) {
            if ( ! is_array( $control ) || self::is_device_copy( $control, $devices ) ) {
                continue;
            }
            $on = isset( $control['tab'] ) && is_string( $control['tab'] ) ? $control['tab'] : 'content';
            if ( 'all' !== $tab && $on !== $tab ) {
                continue;
            }
            $field = self::field( $control, true, $devices, $stack );
            if ( null === $field ) {
                continue;
            }
            $field['tab'] = $on;
            $categories   = array_values( array_intersect( self::tag_categories( $control ), $offered ) );
            if ( array() !== $categories ) {
                $field['dynamic'] = $categories;
                $default          = Elementor_Dynamic_Tags::read( $control['dynamic']['default'] ?? null );
                if ( null !== $default && array() !== array_intersect( $tags[ $default['tag'] ]['categories'] ?? array(), $categories ) ) {
                    $field['dynamic_default'] = $default;
                }
            }
            $fields[] = $field;
        }
        return $fields;
    }

    private static function tag_categories( array $control ): array {
        $of_type = self::control_type_settings( $control['type'] ?? null )['dynamic'] ?? array();
        $dynamic = array_merge( is_array( $of_type ) ? $of_type : array(), isset( $control['dynamic'] ) && is_array( $control['dynamic'] ) ? $control['dynamic'] : array() );
        return empty( $dynamic['active'] ) || ! isset( $dynamic['categories'] ) || ! is_array( $dynamic['categories'] ) ? array() : array_values( array_map( 'strval', $dynamic['categories'] ) );
    }

    public function dynamic_tags(): array {
        $administrator = current_user_can( 'manage_options' );
        if ( isset( $this->tags[ (int) $administrator ] ) ) {
            return $this->tags[ (int) $administrator ];
        }
        $manager = $this->tags_manager();
        $tags    = array();
        if ( null !== $manager ) {
            $widgets = $this->widgets();
            $widget  = reset( $widgets );
            self::refuse_front_end_controls( is_object( $widget ) && method_exists( $widget, 'get_controls' ) ? (array) $widget->get_controls() : array() );
        }
        foreach ( null === $manager ? array() : (array) $manager->get_tags() as $name => $info ) {
            $name = (string) $name;
            if ( null !== Elementor_Dynamic_Tags::refusal( $name, self::tag_class( $info ), $administrator ) ) {
                continue;
            }
            $tag = $manager->create_tag( '', $name, array() );
            if ( ! is_object( $tag ) ) {
                continue;
            }
            $group         = $tag->get_group();
            $tags[ $name ] = array(
                'name'       => $name,
                'title'      => (string) $tag->get_title(),
                'group'      => is_array( $group ) ? (string) reset( $group ) : (string) $group,
                'categories' => array_values( array_map( 'strval', (array) $tag->get_categories() ) ),
                'settings'   => self::content_fields( (array) $tag->get_controls(), array() ),
            );
        }
        $this->tags[ (int) $administrator ] = $tags;
        return $tags;
    }

    public function dynamic_tag( string $name ) {
        $tags = $this->dynamic_tags();
        if ( isset( $tags[ $name ] ) ) {
            return $tags[ $name ];
        }
        $manager    = $this->tags_manager();
        $registered = null === $manager ? array() : (array) $manager->get_tags();
        return isset( $registered[ $name ] )
            ? (string) Elementor_Dynamic_Tags::refusal( $name, self::tag_class( $registered[ $name ] ), current_user_can( 'manage_options' ) )
            : sprintf( 'this site registers no dynamic tag "%s"%s.', $name, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' ) ? ' (wp_list_layout_elements with `dynamic_tags: true` lists the tags this tool sets)' : '' );
    }

    private static function tag_class( $info ): string {
        return is_array( $info ) && isset( $info['class'] ) && is_string( $info['class'] ) ? $info['class'] : '';
    }

    private function tags_manager(): ?object {
        if ( null !== $this->tags_manager ) {
            return ( $this->tags_manager )();
        }
        $manager = class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->dynamic_tags ) ? \Elementor\Plugin::$instance->dynamic_tags : null;
        return is_object( $manager ) && method_exists( $manager, 'get_tags' ) && method_exists( $manager, 'create_tag' ) ? $manager : null;
    }

    public function hidden_fields( string $type, array $settings, array $names ): array {
        $element = $this->element_type( $type );
        if ( null === $element || ! method_exists( $element, 'is_control_visible' ) ) {
            return array();
        }
        $controls = (array) $element->get_controls();
        $hidden   = array();
        foreach ( $names as $name ) {
            $control = self::control_of( $controls, $name, $this->active_devices() );
            if ( null === $control || ( empty( $control['condition'] ) && empty( $control['conditions'] ) ) || self::conditioned_on_itself( $control ) ) {
                continue;
            }
            if ( ! self::control_visible( $element, $control, $controls, $settings ) ) {
                $hidden[ $name ] = self::condition_text( $control );
            }
        }
        return $hidden;
    }

    private static function control_of( array $controls, string $name, array $devices ): ?array {
        $named = array();
        foreach ( $controls as $control ) {
            if ( is_array( $control ) && isset( $control['name'] ) && is_string( $control['name'] ) ) {
                $named[ $control['name'] ] = $control;
            }
        }
        if ( isset( $named[ $name ] ) ) {
            return $named[ $name ];
        }
        foreach ( $devices as $device ) {
            $suffix = '_' . $device;
            if ( substr( $name, -strlen( $suffix ) ) === $suffix ) {
                return $named[ substr( $name, 0, -strlen( $suffix ) ) ] ?? null;
            }
        }
        return null;
    }

    private static function conditioned_on_itself( array $control ): bool {
        $own = isset( $control['parent'] ) && is_string( $control['parent'] ) && '' !== $control['parent'] ? $control['parent'] : (string) ( $control['name'] ?? '' );
        foreach ( array_keys( is_array( $control['condition'] ?? null ) ? $control['condition'] : array() ) as $key ) {
            if ( 1 === preg_match( '/^([a-z_\-0-9]+)/i', (string) $key, $match ) && in_array( $match[1], array( $own, (string) ( $control['name'] ?? '' ) ), true ) ) {
                return true;
            }
        }
        return false;
    }

    private static function condition_text( array $control ): string {
        if ( empty( $control['condition'] ) || ! is_array( $control['condition'] ) ) {
            return 'only under the conditions `condition` lists for it' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' ) ? ' in wp_list_layout_elements' : '' );
        }
        $clauses = array();
        foreach ( $control['condition'] as $key => $value ) {
            $key     = (string) $key;
            $not     = '!' === substr( $key, -1 );
            $name    = $not ? substr( $key, 0, -1 ) : $key;
            $values  = array_map(
                static function ( $one ): string {
                    return '"' . ( is_scalar( $one ) ? (string) $one : (string) wp_json_encode( $one ) ) . '"';
                },
                is_array( $value ) ? array_values( $value ) : array( $value )
            );
            $verb      = 1 === count( $values ) ? ( $not ? 'is not' : 'is' ) : ( $not ? 'is none of' : 'is one of' );
            $clauses[] = sprintf( '%s %s %s', $name, $verb, implode( ', ', $values ) );
        }
        return 'only while ' . implode( ' and ', $clauses );
    }

    private static function is_device_copy( array $control, array $devices ): bool {
        if ( empty( $control['parent'] ) || ! is_string( $control['parent'] ) || empty( $control['name'] ) || ! is_string( $control['name'] ) ) {
            return false;
        }
        return self::ends_in_device( $control['name'], $devices );
    }

    private static function ends_in_device( string $name, array $devices ): bool {
        foreach ( $devices as $device ) {
            if ( substr( $name, -strlen( '_' . $device ) ) === '_' . $device ) {
                return true;
            }
        }
        return false;
    }

    private function active_devices(): array {
        $devices = null;
        if ( null !== $this->devices ) {
            $devices = call_user_func( $this->devices );
        } elseif ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->breakpoints ) && method_exists( \Elementor\Plugin::$instance->breakpoints, 'get_active_devices_list' ) ) {
            $devices = \Elementor\Plugin::$instance->breakpoints->get_active_devices_list( array( 'add_desktop' => false ) );
        }
        return is_array( $devices ) ? array_values( array_diff( array_map( 'strval', $devices ), array( 'desktop' ) ) ) : array();
    }

    private static function refuse_front_end_controls( array $controls ): void {
        $performance = 'Elementor\\Core\\Frontend\\Performance';
        if ( is_callable( array( $performance, 'should_optimize_controls' ) ) && true === $performance::should_optimize_controls() ) {
            throw new \RuntimeException( self::FRONT_END_REFUSAL );
        }
        foreach ( $controls as $control ) {
            if ( is_array( $control ) && '_element_id' === ( $control['name'] ?? null ) && 'content' === ( $control['tab'] ?? 'content' ) ) {
                throw new \RuntimeException( self::FRONT_END_REFUSAL );
            }
        }
    }

    private static function content_fields( array $controls, array $devices ): array {
        $stack  = self::declared_text( $controls );
        $fields = array();
        foreach ( $controls as $control ) {
            if ( ! is_array( $control ) || 'content' !== ( $control['tab'] ?? 'content' ) ) {
                continue;
            }
            $field = self::field( $control, false, $devices, $stack );
            if ( null !== $field ) {
                $fields[] = $field;
            }
        }
        return $fields;
    }

    private static function field( $control, bool $lists, array $devices, ?string $stack ): ?array {
        if ( ! is_array( $control ) || empty( $control['name'] ) || empty( $control['type'] ) ) {
            return null;
        }
        if ( in_array( $control['type'], self::UI_CONTROLS, true ) ) {
            return null;
        }
        $repeater   = self::is_repeater( (string) $control['type'] );
        $picker     = self::picker( $control );
        $animations = self::animation_names( (string) $control['type'] );
        $options    = $animations ?? self::option_keys( $control );
        $kind       = self::CONTROL_KINDS[ $control['type'] ] ?? 'other';
        if ( null !== $picker ) {
            $kind = 'ids';
        } elseif ( null !== $animations || ( array() !== $options && in_array( $control['type'], self::ADDON_CHOICES, true ) ) ) {
            $kind = 'select';
        }
        $field = array(
            'name'    => (string) $control['name'],
            'kind'    => $repeater ? 'list' : $kind,
            'label'   => isset( $control['label'] ) && is_string( $control['label'] ) ? $control['label'] : '',
            'control' => (string) $control['type'],
        );
        if ( ! empty( $control['is_responsive'] ) || is_array( $control['responsive'] ?? null ) || ! empty( $control['responsive'] ) ) {
            $only                = $control['responsive']['devices'] ?? null;
            $field['responsive'] = true;
            $field['devices']    = array_values( array_diff( is_array( $only ) ? array_map( 'strval', $only ) : $devices, array( 'desktop' ) ) );
        }
        if ( ! empty( $control['selectors'] ) && ! self::declares_nothing( $control, $stack, $devices ) ) {
            $field['css'] = true;
        }
        if ( ! empty( $control['condition'] ) && is_array( $control['condition'] ) ) {
            $field['condition'] = $control['condition'];
        }
        if ( ! empty( $control['conditions'] ) && is_array( $control['conditions'] ) ) {
            $field['conditions'] = $control['conditions'];
        }
        if ( array() !== $options && self::can_click_off( $control ) && ! in_array( '', $options, true ) ) {
            $options[] = '';
        }
        if ( array() !== $options ) {
            $field['options'] = $options;
        }
        if ( ( in_array( $control['type'], array( 'select2', self::SMARTMAG_CHOICE ), true ) || null !== $picker ) && ! empty( $control['multiple'] ) ) {
            $field['multiple'] = true;
        }
        if ( null !== $picker ) {
            $field['ids'] = $picker;
        }
        if ( 'shadow' === $kind ) {
            $declared       = isset( $control['default'] ) && is_array( $control['default'] ) ? $control['default'] : array();
            $field['parts'] = array_merge( self::SHADOW_PARTS[ $control['type'] ], array_intersect_key( $declared, self::SHADOW_PARTS[ $control['type'] ] ) );
        }
        if ( in_array( $control['type'], array( 'switcher', 'popover_toggle' ), true ) && isset( $control['return_value'] ) && is_scalar( $control['return_value'] ) && 'yes' !== (string) $control['return_value'] ) {
            $field['on_value'] = (string) $control['return_value'];
        }
        if ( in_array( $field['kind'], array( 'size', 'spacing', 'gap' ), true ) ) {
            $field['units'] = ! empty( $control['size_units'] ) && is_array( $control['size_units'] ) ? array_values( array_map( 'strval', $control['size_units'] ) ) : array( 'px' );
        }
        if ( ! empty( $control['groupType'] ) && ! empty( $control['groupPrefix'] ) && is_string( $control['groupType'] ) && is_string( $control['groupPrefix'] ) ) {
            $field['group']        = $control['groupType'];
            $field['group_prefix'] = $control['groupPrefix'];
        }
        if ( isset( $control['default'] ) && is_scalar( $control['default'] ) && '' !== $control['default'] ) {
            $field['default'] = $control['default'];
        }
        if ( 'icons' === $control['type'] && ! empty( $control['fa4compatibility'] ) && is_string( $control['fa4compatibility'] ) ) {
            $field['legacy'] = $control['fa4compatibility'];
        }
        if ( 'icons' === $control['type'] && 'inline' === ( $control['skin'] ?? '' ) && ! empty( $control['exclude_inline_options'] ) && is_array( $control['exclude_inline_options'] ) ) {
            $field['excludes'] = array_values( array_map( 'strval', $control['exclude_inline_options'] ) );
        }
        if ( $lists && $repeater && isset( $control['fields'] ) && is_array( $control['fields'] ) ) {
            $field['item_fields'] = self::content_fields( $control['fields'], $devices );
            $min                  = isset( $control['min_items'] ) && is_int( $control['min_items'] ) && $control['min_items'] > 0 ? $control['min_items'] : 0;
            $field['min_items']   = $min > 0 ? $min : ( false === ( $control['prevent_empty'] ?? true ) ? 0 : 1 );
            if ( isset( $control['max_items'] ) && is_int( $control['max_items'] ) && $control['max_items'] > 0 ) {
                $field['max_items'] = $control['max_items'];
            }
            $defaults = self::default_items( $control );
            if ( array() !== $defaults ) {
                $field['default_items'] = $defaults;
            }
        }
        return $field;
    }

    private static function can_click_off( array $control ): bool {
        if ( 'wd_buttons' === $control['type'] ) {
            return ! empty( $control['allowed_unselect'] );
        }
        return in_array( $control['type'], self::TOGGLE_CONTROLS, true ) && false !== ( $control['toggle'] ?? true );
    }

    private static function declares_nothing( array $control, ?string $stack, array $devices ): bool {
        $name = (string) $control['name'];
        if ( null === $stack || false !== has_filter( 'elementor/files/css/selectors' ) || ! is_array( $control['selectors'] ?? null ) ) {
            return false;
        }
        if ( '_id' === $name || wp_json_encode( $name, self::JSON_TEXT ) !== '"' . $name . '"' ) {
            return false;
        }
        if ( self::ends_in_device( $name, $devices ) ) {
            return false;
        }
        foreach ( array( 'device_args', 'unit_selectors_dictionary', 'responsive', 'is_responsive', 'parent' ) as $key ) {
            if ( array_key_exists( $key, $control ) ) {
                return false;
            }
        }
        foreach ( $control['selectors'] as $declaration ) {
            if ( ! is_string( $declaration ) || '' !== trim( $declaration ) ) {
                return false;
            }
        }
        $type = self::control_type_settings( $control['type'] ?? null );
        return empty( $type['selectors'] ) && empty( $type['unit_selectors_dictionary'] ) && false === strpos( $stack, $name . '.' );
    }

    private static function declared_text( array $controls ): ?string {
        $parts = array();
        $types = array();
        foreach ( $controls as $control ) {
            if ( ! is_array( $control ) ) {
                continue;
            }
            $parts[] = wp_json_encode( $control, self::JSON_TEXT );
            $types[] = $control['type'] ?? null;
            foreach ( (array) ( $control['device_args'] ?? array() ) as $args ) {
                $types[] = is_array( $args ) ? ( $args['type'] ?? null ) : null;
            }
        }
        foreach ( array_unique( array_filter( $types, 'is_string' ) ) as $type ) {
            $parts[] = wp_json_encode( self::control_type_settings( $type ), self::JSON_TEXT );
        }
        if ( in_array( false, $parts, true ) ) {
            return null;
        }
        $text = implode( "\n", $parts );
        return 1 === preg_match( '/[{|]\s*\d+\./', $text ) ? null : $text;
    }

    private static function control_type_settings( $type ): array {
        $manager = class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->controls_manager ) ? \Elementor\Plugin::$instance->controls_manager : null;
        $object  = is_string( $type ) && is_object( $manager ) && method_exists( $manager, 'get_control' ) ? $manager->get_control( $type ) : null;
        return is_a( $object, 'Elementor\\Base_Data_Control' ) ? (array) $object->get_settings() : array();
    }

    private static function default_items( array $control ): array {
        $default = $control['default'] ?? null;
        if ( ! is_array( $default ) || array_values( $default ) !== $default ) {
            return array();
        }
        foreach ( $default as $item ) {
            if ( ! is_array( $item ) ) {
                return array();
            }
        }
        return $default;
    }

    private static function picker( array $control ): ?array {
        $type = $control['type'] ?? '';
        if ( self::ADDON_PICKER === $type ) {
            $source = (string) ( $control['source_name'] ?? 'post_type' );
            $named  = (string) ( $control['source_type'] ?? 'post' );
            $types  = in_array( $named, array( '', 'all', 'any' ), true ) ? array() : array( $named );
            if ( 'taxonomy' === $source ) {
                return array( 'object' => 'term', 'types' => $types, 'by' => 'term_id' );
            }
            return 'post_type' === $source ? array( 'object' => 'post', 'types' => $types, 'status' => array( 'publish' ) ) : null;
        }
        if ( self::WOODMART_PICKER === $type ) {
            return self::woodmart_picker( $control );
        }
        $picks = isset( $control['autocomplete'] ) && is_array( $control['autocomplete'] ) ? $control['autocomplete'] : array();
        if ( ! in_array( $type, self::QUERY_CONTROLS, true ) || ! isset( $picks['object'] ) || ! is_string( $picks['object'] ) ) {
            return null;
        }
        $query = isset( $picks['query'] ) && is_array( $picks['query'] ) ? $picks['query'] : array();
        if ( in_array( $picks['object'], array( 'tax', 'cpt_tax' ), true ) ) {
            return array() !== array_diff_key( $query, array( 'taxonomy' => true ) ) ? null : array(
                'object' => 'term',
                'types'  => self::named_types( $query['taxonomy'] ?? null ),
                'by'     => 'term_id' === ( $picks['by_field'] ?? '' ) ? 'term_id' : 'term_taxonomy_id',
            );
        }
        $limits = self::post_limits( $query );
        if ( null === $limits ) {
            return null;
        }
        switch ( $picks['object'] ) {
            case 'post':
                return array( 'object' => 'post', 'types' => self::named_types( $query['post_type'] ?? null ) ) + $limits;
            case 'library_template':
                return array( 'object' => 'post', 'types' => array( self::LIBRARY_TYPE ) ) + $limits;
            case 'attachment':
                return array( 'object' => 'post', 'types' => array( 'attachment' ) ) + $limits;
        }
        return null;
    }

    private static function woodmart_picker( array $control ): ?array {
        if ( ! empty( $control['query_type'] ) ) {
            return null;
        }
        switch ( $control['search'] ?? '' ) {
            case 'woodmart_get_posts_by_query':
                return array( 'object' => 'post', 'types' => self::named_types( $control['post_type'] ?? null ), 'status' => array( 'publish' ) );
            case 'woodmart_get_taxonomies_by_query':
                return array( 'object' => 'term', 'types' => self::named_types( $control['taxonomy'] ?? null ), 'by' => 'term_id' );
        }
        return null;
    }

    private static function post_limits( array $query ): ?array {
        $limits = array();
        foreach ( $query as $key => $value ) {
            if ( 'post_type' === $key || 'posts_per_page' === $key ) {
                continue;
            }
            if ( 'post_status' === $key && self::is_text_or_texts( $value ) ) {
                $limits['status'] = array_values( array_map( 'strval', (array) $value ) );
                continue;
            }
            if ( 'meta_query' !== $key || ! is_array( $value ) ) {
                return null;
            }
            foreach ( $value as $clause ) {
                $meta_key = is_array( $clause ) && isset( $clause['key'] ) && is_string( $clause['key'] ) ? $clause['key'] : '';
                if ( '' === $meta_key || isset( $limits['meta'][ $meta_key ] ) || ! in_array( $clause['compare'] ?? '=', array( '=', 'IN' ), true ) || ! self::is_text_or_texts( $clause['value'] ?? null ) ) {
                    return null;
                }
                $limits['meta'][ $meta_key ] = array_values( array_map( 'strval', (array) $clause['value'] ) );
            }
        }
        return $limits;
    }

    private static function is_text_or_texts( $value ): bool {
        foreach ( is_array( $value ) ? $value : array( $value ) as $one ) {
            if ( ! is_string( $one ) && ! is_int( $one ) ) {
                return false;
            }
        }
        return true;
    }

    private static function named_types( $named ): array {
        $types = array();
        foreach ( is_array( $named ) ? $named : array( $named ) as $name ) {
            if ( is_string( $name ) && '' !== $name && 'any' !== $name ) {
                $types[] = $name;
            }
        }
        return $types;
    }

    public static function picked( array $picker, int $id ): ?int {
        if ( 'term' === $picker['object'] ) {
            $term = get_term( $id );
            if ( ! is_object( $term ) || ! isset( $term->term_id, $term->taxonomy, $term->term_taxonomy_id ) || ( array() !== $picker['types'] && ! in_array( $term->taxonomy, $picker['types'], true ) ) ) {
                return null;
            }
            return 'term_id' === ( $picker['by'] ?? '' ) ? (int) $term->term_id : (int) $term->term_taxonomy_id;
        }
        $post = get_post( $id );
        if ( ! is_object( $post ) || ! isset( $post->post_type ) || ( array() !== $picker['types'] && ! in_array( $post->post_type, $picker['types'], true ) ) ) {
            return null;
        }
        if ( isset( $picker['status'] ) && ! in_array( (string) ( $post->post_status ?? '' ), $picker['status'], true ) ) {
            return null;
        }
        foreach ( $picker['meta'] ?? array() as $key => $values ) {
            $stored = get_post_meta( $id, $key, true );
            if ( ! is_scalar( $stored ) || ! in_array( (string) $stored, $values, true ) ) {
                return null;
            }
        }
        if ( ! current_user_can( 'read_post', $id ) ) {
            return null;
        }
        return '' === (string) ( $post->post_password ?? '' ) || current_user_can( 'edit_post', $id ) ? $id : null;
    }

    private static function animation_names( string $type ): ?array {
        if ( ! in_array( $type, self::ANIMATION_CONTROLS, true ) ) {
            return null;
        }
        $manager = class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->controls_manager ) ? \Elementor\Plugin::$instance->controls_manager : null;
        $control = is_object( $manager ) && method_exists( $manager, 'get_control' ) ? $manager->get_control( $type ) : null;
        $listed  = is_object( $control ) && method_exists( $control, 'get_animations' ) ? $control::get_animations() : null;
        if ( ! is_array( $listed ) || array() === $listed ) {
            return null;
        }
        $names = 'hover_animation' === $type ? array( '' ) : array( '', 'none' );
        foreach ( $listed as $name => $family ) {
            $names = array_merge( $names, is_array( $family ) ? array_keys( $family ) : array( $name ) );
        }
        return array_values( array_unique( array_map( 'strval', $names ) ) );
    }

    private static function option_keys( array $control ): array {
        $options = ! empty( $control['options'] ) && is_array( $control['options'] ) ? array_keys( $control['options'] ) : array();
        foreach ( ! empty( $control['groups'] ) && is_array( $control['groups'] ) ? $control['groups'] : array() as $group ) {
            if ( is_array( $group ) && ! empty( $group['options'] ) && is_array( $group['options'] ) ) {
                $options = array_merge( $options, array_keys( $group['options'] ) );
            }
        }
        return array_values( array_unique( array_map( 'strval', $options ) ) );
    }

    private static function is_repeater( string $type ): bool {
        if ( in_array( $type, array( 'repeater', 'nested-elements-repeater' ), true ) ) {
            return true;
        }
        $controls = class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->controls_manager ) ? \Elementor\Plugin::$instance->controls_manager : null;
        return is_object( $controls ) && method_exists( $controls, 'get_control' ) && is_a( $controls->get_control( $type ), 'Elementor\\Control_Repeater' );
    }

    public function nested_widget( string $type ): ?array {
        $widget = $this->widget( $type );
        if ( null === $widget || ! is_a( $widget, 'Elementor\\Modules\\NestedElements\\Base\\Widget_Nested_Base' ) ) {
            return null;
        }
        $config     = method_exists( $widget, 'get_config' ) ? $widget->get_config() : array();
        $defaults   = isset( $config['defaults'] ) && is_array( $config['defaults'] ) ? $config['defaults'] : array();
        $containers = array();
        foreach ( isset( $defaults['elements'] ) && is_array( $defaults['elements'] ) ? $defaults['elements'] : array() as $child ) {
            if ( ! is_array( $child ) || 'container' !== ( $child['elType'] ?? '' ) ) {
                $containers = array();
                break;
            }
            $containers[] = array( 'settings' => isset( $child['settings'] ) && is_array( $child['settings'] ) ? $child['settings'] : array() );
        }
        $list = array_search( 'nested-elements-repeater', array_column( (array) $widget->get_controls(), 'type', 'name' ), true );
        return array(
            'list'        => false === $list ? '' : (string) $list,
            'title_field' => (string) ( $defaults['repeater_title_setting'] ?? '' ),
            'title'       => (string) ( $defaults['elements_title'] ?? '' ),
            'containers'  => $containers,
        );
    }

    private function element_type( string $type ): ?object {
        if ( ! in_array( $type, Elementor_Editor::CONTAINERS, true ) ) {
            return $this->widget( $type );
        }
        $element = $this->registered_element( $type );
        return null !== $element && method_exists( $element, 'get_controls' ) ? $element : null;
    }

    private function registered_element( string $type ): ?object {
        $manager = null;
        if ( null !== $this->elements_manager ) {
            $manager = call_user_func( $this->elements_manager );
        } elseif ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->elements_manager ) ) {
            $manager = \Elementor\Plugin::$instance->elements_manager;
        }
        $element = is_object( $manager ) && method_exists( $manager, 'get_element_types' ) ? $manager->get_element_types( $type ) : null;
        return is_object( $element ) ? $element : null;
    }

    private function widget( string $type ): ?object {
        $widgets = $this->widgets();
        return isset( $widgets[ $type ] ) && is_object( $widgets[ $type ] ) && method_exists( $widgets[ $type ], 'get_controls' ) ? $widgets[ $type ] : null;
    }

    private function lists( string $type, array $settings, array $children = array() ): array {
        $widget = $this->widget( $type );
        if ( null === $widget ) {
            return array();
        }
        $controls = (array) $widget->get_controls();
        $devices  = $this->active_devices();
        $stack    = self::declared_text( $controls );
        $lists    = array();
        $paired   = array() === $children ? '' : ( $this->nested_widget( $type )['list'] ?? '' );
        $containers = count( $children ) === count( array_keys( array_column( $children, 'elType' ), 'container', true ) ) ? $children : array();
        foreach ( $controls as $control ) {
            if ( ! is_array( $control ) || 'content' !== ( $control['tab'] ?? 'content' ) ) {
                continue;
            }
            $field = self::field( $control, true, $devices, $stack );
            if ( null === $field || ! isset( $field['item_fields'] ) ) {
                continue;
            }
            $entry = array(
                'list'  => $field['name'],
                'label' => $field['label'],
                'items' => array(),
            );
            $flags  = array();
            $stored = $settings[ $field['name'] ] ?? null;
            if ( ! is_array( $stored ) ) {
                $flags[] = 'not_stored';
            } else {
                $ids = array();
                foreach ( $stored as $row ) {
                    $row = is_array( $row ) ? $row : array();
                    $id  = isset( $row[ Elementor_Editor::ITEM_ID ] ) && is_scalar( $row[ Elementor_Editor::ITEM_ID ] ) ? (string) $row[ Elementor_Editor::ITEM_ID ] : '';
                    if ( '' === $id || isset( $ids[ $id ] ) ) {
                        $flags[] = 'no_ids';
                    }
                    $ids[ $id ]       = true;
                    $entry['items'][] = array(
                        'item'  => $id,
                        'label' => self::row_label( $row, isset( $control['title_field'] ) && is_string( $control['title_field'] ) ? $control['title_field'] : '', $field['item_fields'] ),
                    );
                }
                if ( $paired === $field['name'] && count( $containers ) === count( $entry['items'] ) ) {
                    foreach ( $containers as $index => $container ) {
                        if ( isset( $container['id'] ) && is_scalar( $container['id'] ) ) {
                            $entry['items'][ $index ]['container'] = (string) $container['id'];
                        }
                    }
                }
            }
            if ( ! self::control_visible( $widget, $control, $controls, $settings ) ) {
                $flags[] = 'hidden';
            }
            if ( array() !== $flags ) {
                $entry['flags'] = array_values( array_unique( $flags ) );
            }
            $lists[] = $entry;
        }
        return $lists;
    }

    private static function row_label( array $row, string $template, array $item_fields ): string {
        $text = array();
        foreach ( $item_fields as $spec ) {
            if ( in_array( $spec['kind'], Elementor_Editor::TEXT_KINDS, true ) && isset( $row[ $spec['name'] ] ) && is_string( $row[ $spec['name'] ] ) && '' !== trim( $row[ $spec['name'] ] ) ) {
                $text[ $spec['name'] ] = $row[ $spec['name'] ];
            }
        }
        $named = array();
        preg_match_all( '/\{\{\{?\s*([A-Za-z0-9_]+)\s*\}?\}\}/', $template, $matches );
        foreach ( $matches[1] as $name ) {
            if ( isset( $text[ $name ] ) ) {
                $named[] = $text[ $name ];
            }
        }
        $label = self::excerpt( array() !== $named ? implode( ' ', $named ) : reset( $text ) );
        return null === $label ? '' : $label;
    }

    private static function control_visible( object $widget, array $control, array $controls, array $settings ): bool {
        if ( ! method_exists( $widget, 'is_control_visible' ) ) {
            return true;
        }
        $values = $settings;
        foreach ( $controls as $other ) {
            if ( is_array( $other ) && isset( $other['name'] ) && ! array_key_exists( $other['name'], $values ) && array_key_exists( 'default', $other ) ) {
                $values[ $other['name'] ] = $other['default'];
            }
        }
        foreach ( isset( $settings[ Elementor_Editor::DYNAMIC_KEY ] ) && is_array( $settings[ Elementor_Editor::DYNAMIC_KEY ] ) ? $settings[ Elementor_Editor::DYNAMIC_KEY ] : array() as $name => $tag ) {
            if ( is_string( $tag ) && '' !== $tag ) {
                $values[ $name ] = isset( $values[ $name ] ) && is_array( $values[ $name ] ) ? array_fill_keys( array_keys( $values[ $name ] ), $tag ) : $tag;
            }
        }
        try {
            return (bool) $widget->is_control_visible( $control, $values, $controls );
        } catch ( \Throwable $e ) {
            return true;
        }
    }

    public function edit_refusal( object $post ): ?string {
        if ( ! $this->is_present() ) {
            return 'Elementor is not active, so this layout can be read but not saved.';
        }
        $document = $this->document( (int) $post->ID );
        if ( null === $document ) {
            return sprintf( 'Elementor cannot open post %d as an Elementor document, so its layout cannot be saved.', (int) $post->ID );
        }
        $refusal = $this->access_refusal( $post );
        if ( null !== $refusal ) {
            return $refusal;
        }
        $repeated = Elementor_Editor::repeated_ids( self::tree( (int) $post->ID ) );
        return array() === $repeated ? null : Elementor_Editor::repeated_message( $repeated );
    }

    public function restores_with_revision(): bool {
        return true;
    }

    public function access_refusal( object $post ): ?string {
        $document = $this->document( (int) $post->ID );
        if ( null === $document || $document->is_editable_by_current_user() ) {
            return null;
        }
        return 'Elementor does not let this account edit this item. Elementor refuses a trashed item, the Posts page, the WooCommerce Shop page, a post type not enabled under Elementor › Settings, and a role excluded under Elementor › Role Manager.';
    }

    public function edit( object $post, array $ops, bool $dry_run, ?callable $fence = null ): array {
        $this->save_rows = null;
        $post_id         = (int) $post->ID;
        $refusal = $this->edit_refusal( $post );
        if ( null !== $refusal ) {
            throw self::refusal( array( $refusal ) );
        }
        $document = $this->document( $post_id );
        if ( null === $document ) {
            throw self::refusal( array( sprintf( 'Elementor cannot open post %d as an Elementor document.', $post_id ) ) );
        }
        $original = array_values( self::tree( $post_id ) );
        $encoded  = wp_json_encode( $original );
        $kept     = 0;
        list( $keep_copy, $release ) = self::copy_before_save( $post_id, (string) $post->post_type, $kept );
        try {
            $outcome = $this->save_plan(
                $post_id,
                $document,
                $original,
                $ops,
                $dry_run,
                $fence,
                false,
                static function ( bool $before_save = false ) use ( $post_id, $encoded ): bool {
                    unset( $before_save );
                    wp_cache_delete( $post_id, 'post_meta' );
                    return wp_json_encode( array_values( self::tree( $post_id ) ) ) === $encoded;
                },
                $keep_copy
            );
            $outcome['kept_revision'] = $kept;
            return $outcome;
        } catch ( \Throwable $e ) {
            $content = $this->content_after_save();
            if ( self::CONTENT_KEPT === $content ) {
                throw $e;
            }
            throw self::failed_save( sprintf( 'The layout of post %d was not saved.', $post_id ), $post_id, $content, $kept, (string) ( $this->save_rows['before']['content'] ?? '' ), $e->getMessage() );
        } finally {
            $release();
        }
    }

    public function start_refusal( object $post ): ?string {
        $post_id = (int) $post->ID;
        if ( ! $this->is_present() ) {
            return 'Elementor is not active, so no Elementor layout can be started.';
        }
        if ( $this->owns( $post ) ) {
            return sprintf( 'Post %d is already built with Elementor; send the call without `start`.', $post_id );
        }
        $type = (string) $post->post_type;
        if ( ! post_type_supports( $type, 'elementor' ) ) {
            return sprintf( 'Elementor is not enabled for the post type "%1$s" (Elementor › Settings › Post Types), so no Elementor layout can be started on post %2$d.', $type, $post_id );
        }
        $status = (string) ( $post->post_status ?? '' );
        if ( ! in_array( $status, self::START_STATUSES, true ) ) {
            $route = \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_duplicate_post' ) && \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_republish_post' )
                ? ' Copy it with wp_duplicate_post, start the layout on the copy, then put it live with wp_republish_post.'
                : '';
            return sprintf( 'Post %1$d is %2$s; an Elementor layout is started only on a draft, an auto-draft or a pending post, so visitors never see the page change in one call.%3$s', $post_id, '' === $status ? 'of no status' : $status, $route );
        }
        $document = $this->document( $post_id );
        if ( null === $document ) {
            return sprintf( 'Elementor cannot open post %d as an Elementor document, so no layout can be started on it.', $post_id );
        }
        if ( ! $document->is_editable_by_current_user() ) {
            return 'Elementor does not let this account edit this item. Elementor refuses a trashed item, the Posts page, the WooCommerce Shop page, a post type not enabled under Elementor › Settings, and a role excluded under Elementor › Role Manager.';
        }
        $seed = Elementor_Tree::elements( $this->seed( $post ) );
        foreach ( $seed as $element ) {
            if ( 'widget' === $element['elType'] && null === $this->widget( (string) $element['widgetType'] ) ) {
                return sprintf( 'Elementor has no %s widget registered, which would hold the post content in the new layout.', (string) $element['widgetType'] );
            }
        }
        return null;
    }

    public function seed( object $post ): array {
        $content = (string) $post->post_content;
        if ( '' === $content || '0' === $content ) {
            return array();
        }
        $widget = array(
            'elType'     => 'widget',
            'widgetType' => 'text-editor',
            'settings'   => array( 'editor' => $content ),
            'elements'   => array(),
        );
        if ( null !== $this->widget( 'shortcode' ) && preg_match_all( '/' . get_shortcode_regex() . '/', $content, $matches, PREG_SET_ORDER ) ) {
            foreach ( $matches as $shortcode ) {
                if ( trim( $content ) === $shortcode[0] ) {
                    $widget['widgetType'] = 'shortcode';
                    $widget['settings']   = array( 'shortcode' => $content );
                    break;
                }
            }
        }
        $containers = self::feature_active( 'container' );
        $ids        = self::seed_ids( $post, $containers ? 2 : 3 );
        $widget     = array( 'id' => $ids[0] ) + $widget;
        if ( $containers ) {
            return array(
                array( 'id' => $ids[1], 'elType' => 'container', 'settings' => array(), 'elements' => array( $widget ), 'isInner' => false ),
            );
        }
        $column = array( 'id' => $ids[2], 'elType' => 'column', 'settings' => array(), 'elements' => array( $widget ) );
        return array(
            array( 'id' => $ids[1], 'elType' => 'section', 'settings' => array(), 'elements' => array( $column ), 'isInner' => false ),
        );
    }

    public function start_version( object $post ): string {
        return self::unbuilt_version( $post, (string) wp_json_encode( self::shape( $this->seed( $post ) ) ) );
    }

    private static function shape( array $elements ): array {
        $shape = array();
        foreach ( $elements as $element ) {
            $shape[] = array(
                'type'     => (string) ( $element['widgetType'] ?? $element['elType'] ),
                'children' => self::shape( $element['elements'] ),
            );
        }
        return $shape;
    }

    public function seed_nodes( object $post ): array {
        return $this->build( $this->seed( $post ) );
    }

    public function start_note(): string {
        return 'an Elementor page. The ops apply to `elements`, the layout Elementor\'s editor makes from the post content when it first opens the item (empty when there is no content), so they may edit, remove or add beside it by these addresses. As in Elementor\'s own first open, block markup, dynamic blocks and synced patterns included, is stored as saved in a Text Editor widget, and Elementor renders those blocks when it prints the page. Elementor then replaces the post content with the layout\'s plain text.';
    }

    private static function seed_ids( object $post, int $count ): array {
        $seed = 'elementor-start|' . (int) $post->ID . '|' . self::unbuilt_version( $post ) . '|';
        $ids  = array();
        for ( $n = 0; count( $ids ) < $count; ++$n ) {
            $id = substr( sha1( $seed . $n ), 0, 7 );
            if ( 1 === preg_match( '/[a-f]/', $id ) && ! in_array( $id, $ids, true ) ) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    public function start( object $post, array $ops, bool $dry_run, ?callable $fence = null ): array {
        $this->save_rows = null;
        $post_id         = (int) $post->ID;
        $refusal = $this->start_refusal( $post );
        if ( null !== $refusal ) {
            throw self::refusal( array( $refusal ) );
        }
        $document = $this->document( $post_id );
        if ( null === $document ) {
            throw self::refusal( array( sprintf( 'Elementor cannot open post %d as an Elementor document.', $post_id ) ) );
        }
        $before   = self::stored_source( $post_id );
        $content  = (string) $post->post_content;
        $modified = (string) $post->post_modified_gmt;
        $kept     = 0;
        list( $keep_copy, $release ) = self::copy_before_save( $post_id, (string) $post->post_type, $kept );
        try {
            try {
                $outcome = $this->save_plan(
                    $post_id,
                    $document,
                    $this->seed( $post ),
                    $ops,
                    $dry_run,
                    $fence,
                    true,
                    static function ( bool $before_save = false ) use ( $post_id, $before, $content, $modified ): bool {
                        wp_cache_delete( $post_id, 'post_meta' );
                        return self::stored_source( $post_id ) === $before
                            && ( ! $before_save || self::post_row( $post_id ) === array( 'content' => $content, 'modified' => $modified ) );
                    },
                    $keep_copy
                );
            } catch ( \Throwable $e ) {
                $state = $this->content_after_save();
                if ( null === $this->save_rows ) {
                    throw $e;
                }
                throw self::failed_start( $post_id, $state, $kept, $content, $e->getMessage() );
            }
            if ( '' !== $before && '[]' !== $before ) {
                $outcome['warnings'][] = sprintf( 'Post %d still held an earlier Elementor layout, which Elementor keeps when a page is switched back to the WordPress editor; the new layout %s it.', $post_id, $outcome['saved'] ? 'replaced' : 'would replace' );
            }
            $outcome['kept_revision'] = $kept;
            if ( ! $outcome['saved'] ) {
                return $outcome;
            }
            if ( null !== $fence ) {
                try {
                    $fence();
                } catch ( \RuntimeException $e ) {
                    throw self::failed_start( $post_id, $this->content_after_save(), $kept, $content, sprintf( 'Elementor saved the new layout, but this call then ran longer than %d seconds and another edit took the post over, so the post was not marked as built with Elementor. Read it again%2$s.', Layout_Lock::TTL, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? ' with wp_get_page_layout' : '' ) );
                }
            }
            try {
                $document->set_is_built_with_elementor( true );
            } catch ( \Throwable $e ) {
                throw self::failed_start( $post_id, $this->content_after_save(), $kept, $content, 'Elementor saved the new layout, but marking the post as built with Elementor failed: ' . $e->getMessage() );
            }
            wp_cache_delete( $post_id, 'post_meta' );
            if ( 'builder' !== get_post_meta( $post_id, self::EDIT_MODE_KEY, true ) ) {
                throw self::failed_start( $post_id, $this->content_after_save(), $kept, $content, sprintf( 'Elementor saved the new layout, but the post is not marked as built with Elementor: something stopped the write of %s (a plugin filter or a database error), so the page shows its post content.', self::EDIT_MODE_KEY ) );
            }
            return $outcome;
        } finally {
            $release();
        }
    }

    private static function copy_before_save( int $post_id, string $type, int &$kept ): array {
        $limit = static function ( $count, $revised ) use ( $post_id ) {
            return is_object( $revised ) && (int) $revised->ID === $post_id && (int) $count > 0 ? (int) $count + 1 : $count;
        };
        $hook  = 'wp_' . $type . '_revisions_to_keep';
        return array(
            static function () use ( $post_id, &$kept, $limit, $hook ): void {
                $kept = self::keep_revision( $post_id, self::post_row( $post_id )['content'] );
                add_filter( $hook, $limit, PHP_INT_MAX, 2 );
            },
            static function () use ( $limit, $hook ): void {
                remove_filter( $hook, $limit, PHP_INT_MAX );
            },
        );
    }

    public static function revision_holding( int $post_id, string $content ): int {
        foreach ( wp_get_post_revisions( $post_id, array( 'check_enabled' => false ) ) as $revision ) {
            if ( is_object( $revision ) && isset( $revision->ID ) && self::holds( (int) $revision->ID, $content ) ) {
                return (int) $revision->ID;
            }
        }
        return 0;
    }

    private static function holds( int $revision_id, string $content ): bool {
        $revision = $revision_id > 0 ? get_post( $revision_id ) : null;
        return is_object( $revision ) && isset( $revision->post_content ) && (string) $revision->post_content === $content;
    }

    public static function keep_revision( int $post_id, string $content ): int {
        $kept = self::revision_holding( $post_id, $content );
        return $kept > 0 ? $kept : self::put_revision( $post_id, $content );
    }

    public static function put_revision( int $post_id, string $content ): int {
        $made = _wp_put_post_revision( get_post( $post_id ) );
        if ( is_wp_error( $made ) || ! is_numeric( $made ) || ! self::holds( (int) $made, $content ) ) {
            throw self::refusal( array( sprintf( 'WordPress did not save a revision of post %d to keep its content before Elementor replaces it, so nothing was changed.', $post_id ) ) );
        }
        return (int) $made;
    }

    private static function revision_of( int $post_id, string $content ): int {
        $post = get_post( $post_id );
        if ( ! is_object( $post ) ) {
            return 0;
        }
        $copy               = clone $post;
        $copy->post_content = $content;
        $made               = _wp_put_post_revision( $copy );
        return is_numeric( $made ) && self::holds( (int) $made, $content ) ? (int) $made : 0;
    }

    private static function post_row( int $post_id ): array {
        wp_cache_delete( $post_id, 'posts' );
        return self::row_of( get_post( $post_id ) );
    }

    private static function row_of( $post ): array {
        return array(
            'content'  => is_object( $post ) && isset( $post->post_content ) ? (string) $post->post_content : '',
            'modified' => is_object( $post ) && isset( $post->post_modified_gmt ) ? (string) $post->post_modified_gmt : '',
        );
    }

    private function content_after_save(): string {
        if ( null === $this->save_rows ) {
            return self::CONTENT_KEPT;
        }
        return self::put_content_back( $this->save_rows['before'], $this->save_rows['written'], $this->save_rows['known'], (int) $this->save_rows['post_id'] );
    }

    private static function recording_writes( int $post_id, callable $save, array $before, ?array &$written, bool &$known ) {
        $written = null;
        $known   = true;
        $staged  = array();
        $stage   = static function ( $data, $postarr ) use ( $post_id, &$staged ) {
            if ( is_array( $data ) && is_array( $postarr ) && (int) ( $postarr['ID'] ?? 0 ) === $post_id ) {
                $staged[] = array(
                    'content'  => isset( $data['post_content'] ) ? (string) wp_unslash( $data['post_content'] ) : '',
                    'modified' => isset( $data['post_modified_gmt'] ) ? (string) $data['post_modified_gmt'] : '',
                );
            }
            return $data;
        };
        $confirm = static function ( $updated, $after ) use ( $post_id, &$staged, &$written, &$known ): void {
            if ( (int) $updated !== $post_id ) {
                return;
            }
            $row     = array_pop( $staged );
            $written = self::row_of( $after );
            $known   = null !== $row && $row === $written;
        };
        add_filter( 'wp_insert_post_data', $stage, PHP_INT_MAX, 2 );
        add_action( 'post_updated', $confirm, PHP_INT_MIN, 2 );
        try {
            return $save();
        } finally {
            remove_filter( 'wp_insert_post_data', $stage, PHP_INT_MAX );
            remove_action( 'post_updated', $confirm, PHP_INT_MIN );
            if ( array() !== $staged ) {
                $now = self::post_row( $post_id );
                if ( $now !== ( $written ?? $before ) ) {
                    $written = $now;
                    $known   = false;
                }
            }
        }
    }

    private static function put_content_back( array $before, ?array $written, bool $known, int $post_id ): string {
        if ( null === $written ) {
            return self::post_row( $post_id ) === $before ? self::CONTENT_KEPT : self::CONTENT_LEFT;
        }
        if ( ! $known ) {
            return self::CONTENT_UNSURE;
        }
        if ( $written['content'] === $before['content'] ) {
            return self::post_row( $post_id ) === $written ? self::CONTENT_KEPT : self::CONTENT_LEFT;
        }
        global $wpdb;
        $rows = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} SET post_content = %s WHERE ID = %d AND post_modified_gmt = %s AND MD5( post_content ) = %s", $before['content'], $post_id, $written['modified'], md5( $written['content'] ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one conditional write, then the post's caches are cleaned.
        clean_post_cache( $post_id );
        if ( false === $rows ) {
            return self::CONTENT_LOST;
        }
        if ( 1 === (int) $rows ) {
            return self::CONTENT_RESTORED;
        }
        return self::post_row( $post_id ) === $written ? self::CONTENT_LOST : self::CONTENT_LEFT;
    }

    private static function content_state( string $content, int $revision ): string {
        $kept = $revision > 0 ? sprintf( '; revision %d holds the content before', $revision ) : '';
        $copy = $revision > 0 ? sprintf( ', and revision %d holds a copy', $revision ) : '';
        $text = array(
            self::CONTENT_KEPT     => 'Its content is as it was' . $copy . '.',
            self::CONTENT_RESTORED => 'Elementor had replaced its content with the layout\'s plain text; it was put back as it was' . $copy . '.',
            self::CONTENT_LEFT     => 'Another edit saved it during this call, so its content was left as that edit saved it' . $kept . '.',
            self::CONTENT_LOST     => 'Elementor replaced its content with the layout\'s plain text and it could not be put back' . $kept . '.',
            self::CONTENT_UNSURE   => 'Its content changed during the save in a way this call cannot tell apart from another edit, so it was not put back' . $kept . '.',
        );
        return $text[ $content ];
    }

    private static function failed_save( string $lead, int $post_id, string $state, int $revision, string $content, string $why ): \Easy_MCP_AI\MCP\Detailed_Tool_Error {
        $at_risk = in_array( $state, array( self::CONTENT_LEFT, self::CONTENT_LOST, self::CONTENT_UNSURE ), true );
        $kept    = self::holds( $revision, $content ) ? $revision : ( $at_risk || $revision > 0 ? self::revision_of( $post_id, $content ) : 0 );
        if ( 0 === $kept && $at_risk ) {
            $why .= ' No revision holds the content before, and none could be saved; it was (possibly cut at the reply limit): ' . $content;
        }
        return new \Easy_MCP_AI\MCP\Detailed_Tool_Error( $lead . ' ' . self::content_state( $state, $kept ), $why );
    }

    private static function failed_start( int $post_id, string $state, int $revision, string $content, string $why ): \Easy_MCP_AI\MCP\Detailed_Tool_Error {
        return self::failed_save( sprintf( 'Post %d was not made an Elementor page.', $post_id ), $post_id, $state, $revision, $content, $why );
    }

    private function save_plan( int $post_id, object $document, array $base, array $ops, bool $dry_run, ?callable $fence, bool $starting, callable $unchanged, ?callable $before_save = null ): array {
        $this->save_rows = null;
        $editor = new Elementor_Editor(
            function ( string $type ): ?array {
                return $this->tab_fields( $type, 'all' );
            },
            array( __CLASS__, 'library_image' ),
            array( $this, 'nested_widget' ),
            current_user_can( 'unfiltered_html' ),
            self::feature_active( 'container' ),
            null,
            array( $this, 'hidden_fields' ),
            array( __CLASS__, 'v4_unavailable' ),
            array( __CLASS__, 'icon_libraries' ),
            array( __CLASS__, 'library_svg' ),
            array( $this, 'v4_unloaded' ),
            array( __CLASS__, 'picked' ),
            array( $this, 'dynamic_tag' ),
            array( $this, 'v4_children' )
        );
        $plan   = $editor->plan( $base, $ops );
        if ( array() !== array_intersect( array( 'insert', 'move', 'duplicate' ), array_column( $ops, 'op' ) ) && self::is_component( $post_id ) ) {
            throw self::refusal( array_merge( array( sprintf( 'Post %d is an Elementor component, which holds Elementor V4 elements only, so this tool inserts, moves and copies nothing in it. Put a classic widget on the page, beside the component.', $post_id ) ), $plan['errors'] ) );
        }
        if ( array() !== $plan['errors'] ) {
            throw self::refusal( $plan['errors'] );
        }
        $encoded = wp_json_encode( $plan['data'] );
        if ( false === $encoded ) {
            throw self::refusal( array( 'The edited layout cannot be stored as JSON (a value is not a finite number or not valid UTF-8), so nothing was saved.' ) );
        }
        $warnings = array();
        $problems = self::save_problems( $document, $base, $plan['data'], $plan['results'], current_user_can( 'unfiltered_html' ), $warnings );
        if ( array() !== $problems ) {
            throw self::refusal( $problems );
        }

        $warnings = array_merge( $warnings, $plan['warnings'] ?? array(), $this->hidden_list_warnings( $plan['data'], $plan['results'] ), self::shared_css_id_warnings( $plan['data'], $plan['results'] ) );
        $editing  = self::editing_user( $post_id );
        if ( null !== $editing ) {
            $open = sprintf( '%s has post %d open in the editor; their next save there replaces the whole layout, this change included.', $editing, $post_id );
            if ( ! $dry_run ) {
                throw self::refusal( array( $open . ' Try again once they close it.' ) );
            }
            $warnings[] = $open;
        }

        $changed = $starting || wp_json_encode( $base ) !== $encoded;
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
        $changed_meanwhile = sprintf( 'The layout of post %d changed while this edit was being prepared, so nothing was saved. Read it again%s and redo the edit.', $post_id, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? ' with wp_get_page_layout' : '' );
        if ( ! $unchanged( true ) ) {
            throw new \RuntimeException( $changed_meanwhile ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( null !== $before_save ) {
            $before_save();
            if ( ! $unchanged( true ) ) {
                throw new \RuntimeException( $changed_meanwhile ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $this->save_rows = array(
            'post_id' => $post_id,
            'before'  => self::post_row( $post_id ),
            'written' => null,
            'known'   => true,
        );
        $written = &$this->save_rows['written'];
        $known   = &$this->save_rows['known'];
        $began   = false;
        try {
            $saved = self::recording_writes(
                $post_id,
                static function () use ( $document, $plan, &$began ) {
                    return self::watched_save( $document, array( 'elements' => $plan['data'] ), $began );
                },
                $this->save_rows['before'],
                $written,
                $known
            );
            if ( ! self::saved( $saved, $began ) ) {
                throw new \RuntimeException( sprintf( 'Elementor did not save post %d: Document::save() refused it.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( $unchanged( false ) ) {
                throw new \RuntimeException( sprintf( 'Elementor reported post %d saved, but its stored layout did not change: something stopped the write of %s (a plugin filter or a database error).', $post_id, self::DATA_KEY ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $stored = array_values( self::tree( $post_id ) );
            if ( $starting && array() === $stored ) {
                throw new \RuntimeException( sprintf( 'Elementor reported post %d saved, but its stored layout is empty: something emptied the write of %s (a plugin filter or a database error), so the post was not marked as built with Elementor.', $post_id, self::DATA_KEY ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        } finally {
            unset( $written, $known );
        }
        $results = self::read_back( $plan['results'], $stored, $plan['data'], $warnings );
        return array(
            'changed'  => true,
            'saved'    => true,
            'results'  => Text_Replacement::shown( $results, $plan['results'] ),
            'warnings' => $warnings,
        );
    }

    public function replace_problems( object $original, object $copy, array &$warnings ): array {
        if ( ! $this->is_present() ) {
            return array( sprintf( 'Post %1$d is built with Elementor, which is not active, so its layout cannot be saved onto post %2$d.', (int) $copy->ID, (int) $original->ID ) );
        }
        $document = $this->document( (int) $original->ID );
        if ( null === $document ) {
            return array( sprintf( 'Elementor cannot open post %d as an Elementor document, so the copy\'s layout cannot be saved onto it.', (int) $original->ID ) );
        }
        if ( ! $document->is_editable_by_current_user() ) {
            return array( sprintf( 'Elementor does not let this account edit post %d. Elementor refuses a trashed item, the Posts page, the WooCommerce Shop page, a post type not enabled under Elementor › Settings, and a role excluded under Elementor › Role Manager.', (int) $original->ID ) );
        }
        try {
            $layout = array_values( self::tree( (int) $copy->ID ) );
        } catch ( \RuntimeException $e ) {
            return array( $e->getMessage() );
        }
        $repeated = Elementor_Editor::repeated_ids( $layout );
        if ( array() !== $repeated ) {
            return array( Elementor_Editor::repeated_message( $repeated ) );
        }
        return self::save_problems( $document, $layout, $layout, array(), current_user_can( 'unfiltered_html' ), $warnings );
    }

    public function replace_layout( object $original, object $copy ): void {
        $original_id = (int) $original->ID;
        $document    = $this->document( $original_id );
        if ( null === $document ) {
            throw new \RuntimeException( sprintf( 'Elementor cannot open post %d as an Elementor document, so the copy\'s layout was not saved onto it.', $original_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $layout   = array_values( self::tree( (int) $copy->ID ) );
        $expected = self::predicted_save( $document, $layout, current_user_can( 'unfiltered_html' ) );
        $before   = wp_json_encode( array_values( self::tree( $original_id ) ) );
        $row      = self::post_row( $original_id );
        $written  = null;
        $known    = true;
        $began    = false;
        try {
            $saved = self::recording_writes(
                $original_id,
                static function () use ( $document, $layout, &$began ) {
                    return self::watched_save( $document, array( 'elements' => $layout ), $began );
                },
                $row,
                $written,
                $known
            );
        } catch ( \Throwable $e ) {
            throw new \RuntimeException( sprintf( 'Elementor\'s save of the copy\'s layout onto post %d failed: %s', $original_id, $e->getMessage() ) . self::replaced_content( $original_id, $row, $written, $known ), 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! self::saved( $saved, $began ) ) {
            throw new \RuntimeException( sprintf( 'Elementor did not save the copy\'s layout onto post %d: Document::save() refused it.', $original_id ) . self::replaced_content( $original_id, $row, $written, $known ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        wp_cache_delete( $original_id, 'post_meta' );
        $after = wp_json_encode( array_values( self::tree( $original_id ) ) );
        $emptied = array() !== $layout && '[]' === $after;
        if ( $emptied || ( $after === $before && ( ! is_array( $expected ) || wp_json_encode( array_values( $expected['stored'] ) ) !== $before ) ) ) {
            throw new \RuntimeException( sprintf( 'Elementor reported post %1$d saved, but its stored layout %2$s: something stopped the write of %3$s (a plugin filter or a database error).', $original_id, $emptied ? 'is empty' : 'did not change', self::DATA_KEY ) . self::replaced_content( $original_id, $row, $written, $known ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function watched_save( object $document, array $data, bool &$began ) {
        $began = false;
        $watch = static function ( $saving ) use ( $document, &$began ): void {
            if ( $saving === $document ) {
                $began = true;
            }
        };
        add_action( 'elementor/document/before_save', $watch, PHP_INT_MIN );
        try {
            return $document->save( $data );
        } finally {
            remove_action( 'elementor/document/before_save', $watch, PHP_INT_MIN );
        }
    }

    private static function saved( $saved, bool $began ): bool {
        return true === $saved || ( null === $saved && $began );
    }

    private static function replaced_content( int $post_id, array $before, ?array $written, bool $known ): string {
        $sentences = array(
            self::CONTENT_KEPT     => '',
            self::CONTENT_RESTORED => ' Elementor had replaced the post content with the layout\'s plain text; it was put back as it was.',
            self::CONTENT_LEFT     => ' Another edit saved the post during this call, so its content was left as that edit saved it.',
            self::CONTENT_LOST     => ' Elementor replaced the post content with the layout\'s plain text, and it could not be put back.',
            self::CONTENT_UNSURE   => ' The post content changed during the save in a way this call cannot tell apart from another edit, so it was not put back.',
        );
        return $sentences[ self::put_content_back( $before, $written, $known, $post_id ) ];
    }

    public function release( object $post ): void {
        $post_id  = (int) $post->ID;
        $document = $this->is_present() ? $this->document( $post_id ) : null;
        if ( null === $document || ! method_exists( $document, 'set_is_built_with_elementor' ) ) {
            delete_post_meta( $post_id, self::EDIT_MODE_KEY );
        } else {
            $document->set_is_built_with_elementor( false );
            if ( class_exists( '\\Elementor\\Core\\Files\\CSS\\Post' ) ) {
                \Elementor\Core\Files\CSS\Post::create( $post_id )->delete();
            }
        }
        wp_cache_delete( $post_id, 'post_meta' );
        if ( 'builder' === get_post_meta( $post_id, self::EDIT_MODE_KEY, true ) ) {
            throw new \RuntimeException( sprintf( 'Post %1$d is still marked as built with Elementor: something stopped the delete of %2$s (a plugin filter or a database error).', $post_id, self::EDIT_MODE_KEY ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function feature_active( string $feature ): bool {
        $experiments = class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->experiments ) ? \Elementor\Plugin::$instance->experiments : null;
        return is_object( $experiments ) && method_exists( $experiments, 'is_feature_active' ) && (bool) $experiments->is_feature_active( $feature );
    }

    private static function shared_css_id_warnings( array $data, array $results ): array {
        $holders = array();
        $walk    = static function ( array $elements ) use ( &$walk, &$holders ): void {
            foreach ( $elements as $element ) {
                if ( ! is_array( $element ) ) {
                    continue;
                }
                $id = $element['settings']['_element_id'] ?? '';
                if ( is_string( $id ) && '' !== trim( $id ) ) {
                    $holders[ trim( $id ) ][] = (string) ( $element['id'] ?? '' );
                }
                $walk( isset( $element['elements'] ) && is_array( $element['elements'] ) ? $element['elements'] : array() );
            }
        };
        $walk( $data );
        $written = array();
        foreach ( $results as $result ) {
            $after = $result['after'];
            if ( in_array( $result['op'], array( 'set_fields', 'set_text', 'replace_text', Elementor_Editor::LAYOUT_OP ), true ) && ! isset( $result['list'] ) && ( is_array( $after ) ? array_key_exists( '_element_id', $after ) : '_element_id' === $result['field'] ) ) {
                $written[] = $result['element'];
            }
            $written = array_merge( $written, $result['created'] ?? array() );
        }
        $warnings = array();
        foreach ( $holders as $css_id => $elements ) {
            if ( count( $elements ) > 1 && array() !== array_intersect( $elements, $written ) ) {
                $warnings[] = sprintf( 'CSS ID "%s" is now on %d elements of this page (%s); an HTML id should be unique.', $css_id, count( $elements ), implode( ', ', $elements ) );
            }
        }
        return $warnings;
    }

    private function hidden_list_warnings( array $data, array $results ): array {
        $warnings = array();
        foreach ( $results as $result ) {
            if ( ! isset( $result['list'] ) ) {
                continue;
            }
            $path = Elementor_Tree::path( $data, (string) $result['element'] );
            if ( null === $path ) {
                continue;
            }
            $element = Elementor_Tree::at( $data, $path );
            foreach ( $this->lists( (string) $result['type'], $element['settings'] ) as $entry ) {
                if ( $entry['list'] === $result['list'] && in_array( 'hidden', $entry['flags'] ?? array(), true ) ) {
                    $warnings[] = sprintf( 'Elementor does not show list "%s" of "%s" while the widget\'s own settings hide it, so the page will not show this change until they do.', $result['list'], $result['element'] );
                }
            }
        }
        return array_values( array_unique( $warnings ) );
    }

    private static function read_back( array $results, array $stored, array $planned, array &$warnings ): array {
        $settings = self::settings_by_id( $stored );
        $intended = self::settings_by_id( $planned );
        $last = array();
        foreach ( $results as $index => $result ) {
            foreach ( self::read_keys( $result ) as $key ) {
                $last[ $key ] = $index;
            }
        }
        foreach ( $results as $index => $result ) {
            if ( 'add_item' !== $result['op'] && ! in_array( $result['op'], array_merge( Elementor_Editor::SET_OPS, Elementor_Editor::TAG_OPS ), true ) ) {
                continue;
            }
            $address = (string) $result['element'];
            $source  = self::target( $settings, $result );
            if ( null === $source ) {
                if ( null === self::target( $intended, $result ) ) {
                    continue;
                }
                $source = array();
            }
            if ( in_array( $result['op'], Elementor_Editor::TAG_OPS, true ) ) {
                if ( $last[ self::tag_key( $result ) ] === $index ) {
                    $tag = Elementor_Dynamic_Tags::bound( $source )[ $result['field'] ] ?? null;
                    self::compare( $result['after'], $tag, sprintf( 'the dynamic tag of field "%s" of "%s"', $result['field'], $address ), $warnings );
                    $results[ $index ]['after']   = $tag;
                    $results[ $index ]['changed'] = ! Elementor_Dynamic_Tags::same( $result['before'], $tag );
                }
                continue;
            }
            if ( 'add_item' === $result['op'] ) {
                if ( $last[ self::item_key( $result ) ] === $index ) {
                    $row = array() === $source ? null : $source;
                    self::compare( $result['after'], $row, sprintf( 'item "%s" of list "%s" in "%s"', $result['item'], $result['list'], $address ), $warnings );
                    $results[ $index ]['after']   = $row;
                    $results[ $index ]['changed'] = null !== $row;
                }
                continue;
            }
            $values = self::asked( $result );
            foreach ( $values as $field => $value ) {
                if ( $last[ self::field_key( $result, (string) $field ) ] !== $index ) {
                    continue;
                }
                $values[ $field ] = $source[ $field ] ?? null;
                self::compare( $value, $values[ $field ], sprintf( 'field "%s" of %s', $field, isset( $result['item'] ) ? sprintf( 'item "%s" in "%s"', $result['item'], $address ) : '"' . $address . '"' ), $warnings );
            }
            $results[ $index ]['after']   = 'set_fields' === $result['op'] ? $values : reset( $values );
            $results[ $index ]['changed'] = wp_json_encode( $result['before'] ) !== wp_json_encode( $results[ $index ]['after'] );
        }
        return $results;
    }

    private static function compare( $sent, $stored, string $what, array &$warnings ): void {
        if ( json_decode( (string) wp_json_encode( $sent ), true ) !== $stored ) {
            $warnings[] = sprintf( 'Elementor stored a different value for %s than was sent; `after` shows what it stored.', $what );
        }
    }

    private static function settings_by_id( array $elements ): array {
        $settings = array();
        foreach ( self::flatten( $elements ) as $element ) {
            if ( isset( $element['id'] ) && is_scalar( $element['id'] ) ) {
                $settings[ (string) $element['id'] ] = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
            }
        }
        return $settings;
    }

    private static function target( array $settings, array $result ): ?array {
        $source = $settings[ (string) $result['element'] ] ?? null;
        if ( null !== $source && isset( $result['item'] ) ) {
            return self::stored_row( $source, (string) $result['list'], (string) $result['item'] );
        }
        return $source;
    }

    private static function stored_row( array $settings, string $list, string $item ): ?array {
        foreach ( is_array( $settings[ $list ] ?? null ) ? $settings[ $list ] : array() as $row ) {
            if ( is_array( $row ) && isset( $row[ Elementor_Editor::ITEM_ID ] ) && is_scalar( $row[ Elementor_Editor::ITEM_ID ] ) && (string) $row[ Elementor_Editor::ITEM_ID ] === $item ) {
                return $row;
            }
        }
        return null;
    }

    private static function read_keys( array $result ): array {
        $keys = isset( $result['item'] ) ? array( self::item_key( $result ) ) : array();
        if ( in_array( $result['op'], Elementor_Editor::SET_OPS, true ) ) {
            foreach ( array_keys( self::asked( $result ) ) as $field ) {
                $keys[] = self::field_key( $result, (string) $field );
            }
        }
        if ( in_array( $result['op'], Elementor_Editor::TAG_OPS, true ) ) {
            $keys[] = self::tag_key( $result );
        }
        return $keys;
    }

    private static function tag_key( array $result ): string {
        return self::field_key( $result, Elementor_Editor::DYNAMIC_KEY . '.' . $result['field'] );
    }

    private static function item_key( array $result ): string {
        return $result['element'] . '|' . ( $result['list'] ?? '' ) . '|' . ( $result['item'] ?? '' );
    }

    private static function field_key( array $result, string $field ): string {
        return ( isset( $result['item'] ) ? self::item_key( $result ) : $result['element'] ) . '|' . $field;
    }

    private static function asked( array $result ): array {
        return 'set_fields' === $result['op'] ? (array) $result['after'] : array( (string) $result['field'] => $result['after'] );
    }

    private static function save_problems( object $document, array $original, array $data, array $results, bool $unfiltered, array &$warnings ): array {
        $predicted = self::predicted_save( $document, $data, $unfiltered );
        if ( is_string( $predicted ) ) {
            return array( $predicted );
        }
        $planned   = self::inventory( $data );
        $kept      = self::inventory( $predicted['stored'] );
        $written   = self::written_fields( $results );
        $items     = self::item_writes( $results );
        $problems  = array();
        $untouched = array();
        $lists     = array();
        foreach ( $planned as $id => $entry ) {
            if ( ! isset( $kept[ $id ] ) ) {
                if ( '' === $entry['parent'] || isset( $kept[ $entry['parent'] ] ) ) {
                    $problems[] = $entry['v4'] ? self::dropped_v4_problem( (string) $id, $entry['type'] ) : sprintf( 'Element "%s" (%s) needs a plugin that is not active; Elementor\'s save would remove it. Remove it in the same call to save the page without it, or activate the plugin.', $id, $entry['type'] );
                }
                continue;
            }
            if ( $kept[ $id ]['parent'] !== $entry['parent'] || $kept[ $id ]['type'] !== $entry['type'] ) {
                $problems[] = sprintf( 'Elementor\'s save would move element "%s" or change its type.', $id );
                continue;
            }
            $differences = self::differences( $entry['leaves'], $kept[ $id ]['leaves'] );
            if ( array() !== $differences['tags'] ) {
                $problems[] = sprintf( 'Element "%s" uses a dynamic tag from a plugin that is not active (on %s); Elementor\'s save would remove it.', $id, implode( ', ', $differences['tags'] ) );
            }
            foreach ( $differences['fields'] as $field => $path ) {
                if ( array() !== array_intersect( array( (string) $field, self::ALL_FIELDS ), $written[ $id ] ?? array() ) ) {
                    if ( isset( $items[ $id ][ $field ] ) && ! in_array( self::ALL_FIELDS, $written[ $id ], true ) ) {
                        $lists[ $id ][] = (string) $field;
                        continue;
                    }
                    $stored     = $kept[ $id ]['leaves'][ $path ] ?? null;
                    $problems[] = sprintf( 'Elementor would not store field "%s" of "%s" as sent; it would store %s.', $field, $id, is_string( $stored ) ? '"' . $stored . '"' : (string) wp_json_encode( $stored ) );
                } else {
                    $untouched[ $id ][] = (string) $field;
                }
            }
        }
        foreach ( array_diff_key( $kept, $planned ) as $id => $entry ) {
            $problems[] = sprintf( 'Elementor\'s save would add element "%s" (%s).', $id, $entry['type'] );
        }
        foreach ( self::reordered( $data, $predicted['stored'], array_map( 'strval', array_keys( $planned ) ) ) as $parent ) {
            $problems[] = '' === $parent ? 'Elementor\'s save would reorder the top-level elements.' : sprintf( 'Elementor\'s save would reorder the elements inside "%s".', $parent );
        }
        $rows = array();
        if ( array() !== $lists ) {
            $sent  = self::settings_by_id( $data );
            $saved = self::settings_by_id( $predicted['stored'] );
            foreach ( $lists as $id => $names ) {
                foreach ( $names as $list ) {
                    $problems = array_merge( $problems, self::item_problems( (string) $id, $list, $sent[ $id ][ $list ] ?? null, $saved[ $id ][ $list ] ?? null, $items[ $id ][ $list ], $rows ) );
                }
            }
        }
        if ( array() !== $untouched || array() !== $rows ) {
            $untouched = self::every_save_changes( $document, $original, $unfiltered, $untouched, $rows, $data, $predicted, $written, $warnings );
        }
        if ( array() !== $untouched ) {
            $problems[] = self::untouched_problem( $untouched, $kept, $unfiltered );
        }
        return $problems;
    }

    private static function every_save_changes( object $document, array $original, bool $unfiltered, array $untouched, array $rows, array $data, array $predicted, array $written, array &$warnings ): array {
        $resaved = self::predicted_save( $document, $original, $unfiltered );
        if ( is_string( $resaved ) ) {
            foreach ( $rows as $row ) {
                $untouched[ $row['element'] ][] = self::item_field_name( $row );
            }
            return $untouched;
        }
        $planned   = self::settings_by_id( $data );
        $filtered  = self::settings_by_id( $predicted['filtered'] );
        $kept      = self::settings_by_id( $predicted['stored'] );
        $resaved   = self::settings_by_id( $resaved['stored'] );
        $removed   = array();
        $rewritten = array();
        foreach ( $untouched as $id => $fields ) {
            $left = array();
            foreach ( $fields as $field ) {
                $sent   = self::field_values( $planned[ $id ] ?? array(), $field );
                $stored = self::field_values( $kept[ $id ] ?? array(), $field );
                $writes = array_intersect( array_keys( $sent + $stored ), $written[ $id ] ?? array() );
                if ( array() !== $writes || ! isset( $resaved[ $id ] ) || self::field_values( $resaved[ $id ], $field ) !== $stored ) {
                    $left[] = $field;
                } elseif ( array() === $stored ) {
                    $removed[ $field ] = ( $removed[ $field ] ?? 0 ) + 1;
                } elseif ( isset( $filtered[ $id ] ) && self::field_values( $filtered[ $id ], $field ) === $sent ) {
                    $rewritten[] = sprintf( '%s (%s)', $id, $field );
                } else {
                    $left[] = $field;
                }
            }
            if ( array() === $left ) {
                unset( $untouched[ $id ] );
            } else {
                $untouched[ $id ] = $left;
            }
        }
        foreach ( $rows as $row ) {
            $id    = $row['element'];
            $pick  = static function ( ?array $settings ) use ( $row ): ?array {
                $item = null === $settings ? null : self::stored_row( $settings, $row['list'], $row['item'] );
                return null === $item ? null : array_intersect_key( $item, array( $row['field'] => true ) );
            };
            $stored = $pick( $kept[ $id ] ?? null );
            $again  = $pick( $resaved[ $id ] ?? null );
            if ( null !== $stored && null !== $again && $again === $stored && null !== $pick( $filtered[ $id ] ?? null ) && $pick( $filtered[ $id ] ?? null ) === $pick( $planned[ $id ] ?? null ) ) {
                $rewritten[] = sprintf( '%s (%s)', $id, self::item_field_name( $row ) );
            } else {
                $untouched[ $id ][] = self::item_field_name( $row );
            }
        }
        if ( array() !== $removed ) {
            $counts = array();
            foreach ( $removed as $field => $count ) {
                $counts[] = sprintf( '%s (%d %s)', $field, $count, 1 === $count ? 'element' : 'elements' );
            }
            $warnings[] = sprintf( 'Elementor\'s save also removes fields this call does not write, as every save of this page does (Elementor\'s editor included): %s.', implode( ', ', $counts ) );
        }
        if ( array() !== $rewritten ) {
            $warnings[] = sprintf( 'Elementor\'s save also changes fields this call does not write, in each element\'s own save step, as every save of this page does (Elementor\'s editor included): %s.', implode( ', ', $rewritten ) );
        }
        return $untouched;
    }

    private static function item_problems( string $id, string $list, $planned, $kept, array $writes, array &$untouched ): array {
        $sent_ids = self::item_ids( $planned );
        if ( null === $sent_ids || $sent_ids !== self::item_ids( $kept ) ) {
            return array( sprintf( 'Elementor\'s save would change which items list "%s" of "%s" holds, or their order.', $list, $id ) );
        }
        $sent     = array_values( (array) $planned );
        $stored   = array_values( (array) $kept );
        $problems = array();
        foreach ( $sent_ids as $index => $item ) {
            $written = $writes[ $item ] ?? array();
            foreach ( array_keys( $sent[ $index ] + $stored[ $index ] ) as $field ) {
                if ( array_key_exists( $field, $sent[ $index ] ) && array_key_exists( $field, $stored[ $index ] ) && self::same_field( $sent[ $index ][ $field ], $stored[ $index ][ $field ] ) ) {
                    continue;
                }
                if ( array() === array_intersect( array( (string) $field, self::ALL_FIELDS ), $written ) ) {
                    $untouched[] = array(
                        'element' => $id,
                        'list'    => $list,
                        'item'    => $item,
                        'field'   => (string) $field,
                    );
                    continue;
                }
                $value      = $stored[ $index ][ $field ] ?? null;
                $problems[] = sprintf( 'Elementor would not store field "%s" of item "%s" in list "%s" of "%s" as sent; it would store %s.', $field, $item, $list, $id, is_string( $value ) ? '"' . $value . '"' : (string) wp_json_encode( $value ) );
            }
        }
        return $problems;
    }

    private static function same_field( $planned, $stored ): bool {
        if ( ! is_array( $planned ) || ! is_array( $stored ) ) {
            return self::same_value( $planned, $stored );
        }
        $sent = self::leaves( $planned, '' );
        $kept = self::leaves( $stored, '' );
        if ( count( $sent ) !== count( $kept ) ) {
            return false;
        }
        foreach ( $sent as $path => $value ) {
            if ( ! array_key_exists( $path, $kept ) || ! self::same_value( $value, $kept[ $path ] ) ) {
                return false;
            }
        }
        return true;
    }

    private static function item_ids( $list ): ?array {
        if ( ! is_array( $list ) ) {
            return null;
        }
        $ids = array();
        foreach ( $list as $item ) {
            if ( ! is_array( $item ) || ! isset( $item[ Elementor_Editor::ITEM_ID ] ) || ! is_scalar( $item[ Elementor_Editor::ITEM_ID ] ) ) {
                return null;
            }
            $ids[] = (string) $item[ Elementor_Editor::ITEM_ID ];
        }
        return $ids;
    }

    private static function item_field_name( array $row ): string {
        return sprintf( '%s item "%s": %s', $row['list'], $row['item'], $row['field'] );
    }

    private static function field_values( array $settings, string $field ): array {
        $held = array();
        foreach ( $settings as $name => $value ) {
            if ( (string) $name === $field || 0 === strpos( (string) $name, $field . '.' ) ) {
                $held[ $name ] = $value;
            }
        }
        return $held;
    }

    private static function untouched_problem( array $untouched, array $kept, bool $unfiltered ): string {
        $named   = array();
        $heading = false;
        foreach ( $untouched as $id => $fields ) {
            foreach ( $fields as $field ) {
                $named[] = sprintf( '%s (%s)', $id, $field );
                $heading = $heading || ( 'title' === $field && 'heading' === $kept[ $id ]['type'] );
            }
        }
        $problem   = sprintf( 'Elementor\'s save would also change fields this call does not write: %s.', implode( ', ', $named ) );
        $admin     = current_user_can( 'manage_options' );
        $sanitized = $heading && ! $admin;
        if ( $unfiltered && ! $sanitized ) {
            $problem .= ' Elementor\'s own filters do not run on these fields for this account, so a plugin hooked into Elementor\'s save, or the element\'s own save step, makes this change.';
            return $admin ? $problem : $problem . ' Some plugins filter what an account that is not an administrator saves, so an administrator may be able to make this change.';
        }
        $filters = array_merge(
            $unfiltered ? array() : array( 'its HTML filter over the whole layout' ),
            $sanitized ? array( 'its sanitizer over heading titles' ) : array()
        );
        $problem .= sprintf( ' For this account Elementor\'s save runs %s, and a plugin hooked into the save can change fields too.', implode( ' and ', $filters ) );
        if ( defined( 'DISALLOW_UNFILTERED_HTML' ) && DISALLOW_UNFILTERED_HTML ) {
            return $problem . ' No account on this site may post unfiltered HTML (DISALLOW_UNFILTERED_HTML), so if the HTML filter makes the change, every save of this page makes it, Elementor\'s editor included.';
        }
        return $problem . sprintf( ' Elementor\'s save runs neither of its filters on these fields for %s.', $heading ? 'an administrator who may post unfiltered HTML' : 'an account that may post unfiltered HTML' );
    }

    private static function differences( array $planned, array $stored ): array {
        $tags   = array();
        $fields = array();
        foreach ( $planned + $stored as $path => $unused ) {
            $in_plan  = array_key_exists( $path, $planned );
            $in_store = array_key_exists( $path, $stored );
            if ( $in_plan && $in_store && self::same_value( $planned[ $path ], $stored[ $path ] ) ) {
                continue;
            }
            $segments = explode( '.', (string) $path );
            if ( $in_plan && ! $in_store && in_array( Elementor_Editor::DYNAMIC_KEY, $segments, true ) ) {
                $tags[] = implode( '.', array_diff( $segments, array( Elementor_Editor::DYNAMIC_KEY ) ) );
                continue;
            }
            if ( ! isset( $fields[ $segments[0] ] ) ) {
                $fields[ $segments[0] ] = (string) $path;
            }
        }
        return array(
            'tags'   => $tags,
            'fields' => $fields,
        );
    }

    private static function reordered( array $planned, array $predicted, array $ids ): array {
        $before = self::child_order( $planned );
        $after  = self::child_order( $predicted );
        $moved  = array();
        foreach ( $before as $parent => $children ) {
            $common_before = array_values( array_intersect( $children, $after[ $parent ] ?? array() ) );
            $common_after  = array_values( array_intersect( $after[ $parent ] ?? array(), $children ) );
            if ( $common_before !== $common_after && ( '' === $parent || in_array( (string) $parent, $ids, true ) ) ) {
                $moved[] = (string) $parent;
            }
        }
        return $moved;
    }

    private static function child_order( array $elements, string $parent = '' ): array {
        $order = array( $parent => array() );
        foreach ( $elements as $element ) {
            if ( ! is_array( $element ) || ! isset( $element['id'] ) || ! is_scalar( $element['id'] ) ) {
                continue;
            }
            $id               = (string) $element['id'];
            $order[ $parent ][] = $id;
            if ( isset( $element['elements'] ) && is_array( $element['elements'] ) ) {
                $order += self::child_order( $element['elements'], $id );
            }
        }
        return $order;
    }

    private static function predicted_save( object $document, array $data, bool $unfiltered ) {
        if ( ! method_exists( $document, 'get_elements_raw_data' ) || ! method_exists( $document, 'set_is_saving' ) ) {
            return 'This Elementor version cannot report what its save keeps (Document::get_elements_raw_data() is missing), so nothing was saved.';
        }
        try {
            $filtered = apply_filters( 'elementor/document/save/data', array( 'elements' => $data ), $document );
            $filtered = is_array( $filtered ) ? $filtered : array();
            if ( ! $unfiltered ) {
                $filtered = self::kses_deep( $filtered );
            }
            $elements = isset( $filtered['elements'] ) && is_array( $filtered['elements'] ) ? $filtered['elements'] : array();
            $document->set_is_saving( true );
            try {
                $kept = $document->get_elements_raw_data( $elements );
            } finally {
                $document->set_is_saving( false );
            }
        } catch ( \Throwable $e ) {
            return 'Elementor refused this layout before saving it: ' . $e->getMessage();
        }
        return array(
            'filtered' => $elements,
            'stored'   => is_array( $kept ) ? $kept : array(),
        );
    }

    private static function kses_deep( array $data ): array {
        if ( is_callable( array( 'Elementor\\Utils', 'kses_post_deep' ) ) ) {
            $filtered = \Elementor\Utils::kses_post_deep( $data );
            return is_array( $filtered ) ? $filtered : array();
        }
        array_walk_recursive(
            $data,
            static function ( &$value ): void {
                if ( is_string( $value ) ) {
                    $value = wp_kses_post( $value );
                }
            }
        );
        return $data;
    }

    private static function same_value( $planned, $stored ): bool {
        if ( is_string( $planned ) && is_string( $stored ) ) {
            return html_entity_decode( $planned, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) === html_entity_decode( $stored, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        }
        return wp_json_encode( $planned ) === wp_json_encode( $stored );
    }

    private static function written_fields( array $results ): array {
        $written = array();
        foreach ( $results as $result ) {
            foreach ( $result['created'] ?? array() as $id ) {
                $written[ $id ] = array( self::ALL_FIELDS );
            }
            if ( isset( $result['list'] ) ) {
                $fields = array( (string) $result['list'] );
            } elseif ( in_array( $result['op'], Elementor_Editor::SET_OPS, true ) ) {
                $fields = 'set_fields' === $result['op'] && is_array( $result['after'] ) ? array_map( 'strval', array_keys( $result['after'] ) ) : array( (string) $result['field'] );
            } elseif ( in_array( $result['op'], Elementor_Editor::TAG_OPS, true ) ) {
                $fields = array( Elementor_Editor::DYNAMIC_KEY );
            } else {
                continue;
            }
            $id             = (string) $result['element'];
            $written[ $id ] = array_merge( $written[ $id ] ?? array(), $fields );
        }
        return $written;
    }

    private static function item_writes( array $results ): array {
        $items = array();
        $whole = array();
        foreach ( $results as $result ) {
            $id = (string) $result['element'];
            if ( ! isset( $result['list'] ) ) {
                if ( 'set_fields' === $result['op'] && is_array( $result['after'] ) ) {
                    $whole[ $id ] = array_merge( $whole[ $id ] ?? array(), array_map( 'strval', array_keys( $result['after'] ) ) );
                }
                continue;
            }
            $list                  = (string) $result['list'];
            $items[ $id ][ $list ] = $items[ $id ][ $list ] ?? array();
            $fields                = in_array( $result['op'], Elementor_Editor::SET_OPS, true ) ? array_map( 'strval', array_keys( self::asked( $result ) ) ) : ( 'add_item' === $result['op'] ? array( self::ALL_FIELDS ) : array() );
            foreach ( array_merge( isset( $result['item'] ) ? array( (string) $result['item'] ) : array(), $result['defaults'] ?? array() ) as $item ) {
                $items[ $id ][ $list ][ $item ] = array_merge( $items[ $id ][ $list ][ $item ] ?? array(), $fields );
            }
        }
        foreach ( $whole as $id => $fields ) {
            foreach ( $fields as $field ) {
                unset( $items[ $id ][ $field ] );
            }
        }
        return $items;
    }

    private static function dropped_v4_problem( string $id, string $type ): string {
        list( $cause, $step ) = self::unloaded_v4_cause();
        return sprintf(
            'Element "%1$s" (%2$s) is an Elementor V4 element that %3$s; Elementor\'s save would remove it, and this tool does not remove V4 elements. %4$s and repeat the call to keep it, or make the edit in Elementor\'s editor, which does not load the element, and publish the page there to save it without it.',
            $id,
            $type,
            $cause,
            $step
        );
    }

    public static function unloaded_v4_cause(): array {
        if ( self::feature_active( self::ATOMIC_EDITOR ) ) {
            return array( 'Elementor does not load now: its plugin is not active, or Elementor\'s Element Manager or one of its experiments switches it off', 'Switch that back on' );
        }
        return array( 'Elementor loads only while its Atomic Editor is on, and it is off', 'Turn the Atomic Editor on (Elementor › Settings › Atomic Editor)' );
    }

    public function v4_unloaded( string $type ): ?array {
        $widgets = $this->widgets();
        if ( array() === $widgets || isset( $widgets[ $type ] ) ) {
            return null;
        }
        return null === $this->registered_element( $type ) ? self::unloaded_v4_cause() : null;
    }

    public function v4_children( string $type ): ?array {
        $element = $this->registered_element( $type );
        $config  = null !== $element && method_exists( $element, 'get_config' ) ? $element->get_config() : null;
        $types   = is_array( $config ) ? ( $config['allowed_child_types'] ?? null ) : null;
        return is_array( $types ) ? array_values( array_filter( $types, 'is_string' ) ) : null;
    }

    public static function is_component( int $post_id ): bool {
        return 'elementor_component' === get_post_type( $post_id );
    }

    public function classic_elements( int $post_id, array $ids ): array {
        try {
            $elements = self::inventory( self::tree( $post_id ) );
        } catch ( \RuntimeException $e ) {
            return array();
        }
        $classic = array();
        foreach ( array_unique( $ids ) as $id ) {
            if ( isset( $elements[ $id ] ) && ! $elements[ $id ]['v4'] && null !== $this->element_type( $elements[ $id ]['type'] ) ) {
                $classic[] = $id;
            }
        }
        return $classic;
    }

    private static function inventory( array $elements, string $parent = '' ): array {
        $all = array();
        foreach ( $elements as $element ) {
            if ( ! is_array( $element ) || ! isset( $element['id'] ) || ! is_scalar( $element['id'] ) ) {
                continue;
            }
            $id         = (string) $element['id'];
            $el_type    = isset( $element['elType'] ) ? (string) $element['elType'] : '';
            $type       = 'widget' === $el_type && isset( $element['widgetType'] ) ? (string) $element['widgetType'] : $el_type;
            $settings   = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
            $all[ $id ] = array(
                'type'   => $type,
                'parent' => $parent,
                'leaves' => self::leaves( $settings, '' ),
                'v4'     => self::is_v4_element( $type, $settings ),
            );
            if ( isset( $element['elements'] ) && is_array( $element['elements'] ) ) {
                $all += self::inventory( $element['elements'], $id );
            }
        }
        return $all;
    }

    private static function leaves( array $settings, string $prefix ): array {
        $leaves = array();
        foreach ( $settings as $key => $value ) {
            $path = $prefix . $key;
            if ( is_array( $value ) && array() !== $value ) {
                $leaves += self::leaves( $value, $path . '.' );
            } else {
                $leaves[ $path ] = $value;
            }
        }
        return $leaves;
    }

    private static function flatten( array $elements ): array {
        $all = array();
        foreach ( $elements as $element ) {
            if ( ! is_array( $element ) ) {
                continue;
            }
            $all[] = $element;
            if ( isset( $element['elements'] ) && is_array( $element['elements'] ) ) {
                $all = array_merge( $all, self::flatten( $element['elements'] ) );
            }
        }
        return $all;
    }

    private function document( int $post_id ): ?object {
        $manager = null;
        if ( null !== $this->documents ) {
            $manager = call_user_func( $this->documents );
        } elseif ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->documents ) ) {
            $manager = \Elementor\Plugin::$instance->documents;
        }
        if ( ! is_object( $manager ) || ! method_exists( $manager, 'get' ) ) {
            return null;
        }
        $document = $manager->get( $post_id, false );
        if ( ! is_object( $document ) || ! method_exists( $document, 'is_editable_by_current_user' ) || ! method_exists( $document, 'save' ) ) {
            return null;
        }
        $opened = method_exists( $document, 'get_post' ) ? $document->get_post() : null;
        return is_object( $opened ) && isset( $opened->ID ) && (int) $opened->ID === $post_id ? $document : null;
    }

    public function vendor_route( object $post, array $nodes ): ?array {
        if ( ! self::any_atomic( $nodes ) ) {
            return null;
        }
        $off = self::v4_unavailable();
        return array(
            'elements'  => 'atomic',
            'tool'      => self::V4_TOOL,
            'ability'   => self::V4_ABILITY,
            'available' => array() === $off,
            'switch_on' => $off,
            'note'      => 'Elements flagged `atomic` are Elementor V4 elements; Elementor’s own abilities read and edit them.'
                . ( ! self::is_component( (int) $post->ID ) && \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_update_page_layout' ) ? ' wp_update_page_layout places classic widgets, add-on ones included, in V4 containers.' : '' ),
        );
    }

    const NATIVE_ICON_LIBRARIES = array(
        'fa-regular' => array( 'far', 'regular' ),
        'fa-solid'   => array( 'fas', 'solid' ),
        'fa-brands'  => array( 'fab', 'brands' ),
    );

    public static function icon_libraries() {
        if ( ! class_exists( '\\Elementor\\Icons_Manager' ) || ! is_callable( array( '\\Elementor\\Icons_Manager', 'get_icon_manager_tabs' ) ) ) {
            return 'Elementor\'s icon manager is not loaded.';
        }
        if ( is_callable( array( '\\Elementor\\Icons_Manager', 'is_migration_allowed' ) ) && ! \Elementor\Icons_Manager::is_migration_allowed() ) {
            return 'Elementor\'s Font Awesome 4 to 5 upgrade has not run on this site, and until it does Elementor\'s own editor changes no icon either. An administrator runs it under Elementor › Tools › Font Awesome Upgrade.';
        }
        $native = array();
        foreach ( self::NATIVE_ICON_LIBRARIES as $name => $library ) {
            $native[ $name ] = array(
                'name'          => $name,
                'prefix'        => 'fa-',
                'displayPrefix' => $library[0],
                'fetchJson'     => defined( 'ELEMENTOR_ASSETS_URL' ) ? ELEMENTOR_ASSETS_URL . 'lib/font-awesome/js/' . $library[1] . '.js' : '',
            );
        }
        $native    = apply_filters( 'elementor/icons_manager/native', $native );
        $tabs      = array_replace( is_array( $native ) ? $native : array(), (array) \Elementor\Icons_Manager::get_icon_manager_tabs() );
        $libraries = array();
        foreach ( $tabs as $name => $tab ) {
            if ( ! is_array( $tab ) || '' === (string) $name ) {
                continue;
            }
            $libraries[ (string) $name ] = array(
                'prefix'         => isset( $tab['prefix'] ) && is_string( $tab['prefix'] ) ? $tab['prefix'] : '',
                'display_prefix' => isset( $tab['displayPrefix'] ) && is_string( $tab['displayPrefix'] ) ? $tab['displayPrefix'] : '',
                'names'          => self::icon_names( isset( $tab['fetchJson'] ) && is_string( $tab['fetchJson'] ) ? $tab['fetchJson'] : '' ),
            );
        }
        return $libraries;
    }

    private static function icon_names( string $url ): ?array {
        if ( ! defined( 'ELEMENTOR_ASSETS_URL' ) || ! defined( 'ELEMENTOR_ASSETS_PATH' ) || '' === $url || 0 !== strpos( $url, ELEMENTOR_ASSETS_URL ) ) {
            return null;
        }
        $file = ELEMENTOR_ASSETS_PATH . substr( $url, strlen( ELEMENTOR_ASSETS_URL ) );
        $json = is_readable( $file ) ? file_get_contents( $file ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file of Elementor's own assets.
        $list = is_string( $json ) ? json_decode( $json, true ) : null;
        if ( ! is_array( $list ) || ! isset( $list['icons'] ) || ! is_array( $list['icons'] ) ) {
            return null;
        }
        return array_values( array_filter( $list['icons'], 'is_string' ) );
    }

    public static function library_svg( int $attachment_id ): ?array {
        if ( 'attachment' !== get_post_type( $attachment_id ) || 'image/svg+xml' !== get_post_mime_type( $attachment_id ) || ! current_user_can( 'read_post', $attachment_id ) ) {
            return null;
        }
        $url = esc_url_raw( (string) wp_get_attachment_url( $attachment_id ) );
        return '' === $url ? null : array( 'id' => $attachment_id, 'url' => $url );
    }

    public static function v4_unavailable( string $ability = self::V4_ABILITY ): array {
        $ability = self::V4_INSERT_ABILITY === $ability ? self::V4_INSERT_ABILITY : self::V4_ABILITY;
        $tool    = self::V4_INSERT_ABILITY === $ability ? self::V4_INSERT_TOOL : self::V4_TOOL;
        $off     = array();
        if ( ! self::ability_registered( $ability ) ) {
            $off[] = 'Elementor’s abilities are not registered: they need Elementor 4.3 or later on WordPress 6.9 or later, and a change in Elementor’s code or an error while registering them also stops them (an error is written to the PHP error log)';
        }
        if ( class_exists( self::V4_GATE ) && method_exists( self::V4_GATE, 'is_available' ) && is_wp_error( call_user_func( array( self::V4_GATE, 'is_available' ), $ability ) ) ) {
            $off[] = self::ATOMIC_OFF_REASON;
        }
        $enabled = array_map( 'strval', array_filter( (array) get_option( 'easy_mcp_ai_enabled_abilities', array() ), 'is_scalar' ) );
        if ( ! in_array( $ability, $enabled, true ) ) {
            $off[] = self::V4_ABILITY === $ability ? 'Elementor’s abilities are not switched on in Easy MCP AI › Tools' : 'it is not switched on in Easy MCP AI › Tools';
        }
        if ( array() === $off ) {
            $caller = self::caller_reason( $tool );
            if ( null !== $caller ) {
                $off[] = $caller;
            }
        }
        return $off;
    }

    private static function ability_registered( string $name ): bool {
        return function_exists( 'wp_get_abilities' ) && isset( ( (array) wp_get_abilities() )[ $name ] );
    }

    private static function any_atomic( array $nodes ): bool {
        foreach ( $nodes as $node ) {
            if ( in_array( 'atomic', $node['flags'], true ) || self::any_atomic( $node['children'] ) ) {
                return true;
            }
        }
        return false;
    }

    private function widgets(): array {
        $manager = null;
        if ( null !== $this->widgets_manager ) {
            $manager = call_user_func( $this->widgets_manager );
        } elseif ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->widgets_manager ) ) {
            $manager = \Elementor\Plugin::$instance->widgets_manager;
        }
        if ( ! is_object( $manager ) || ! method_exists( $manager, 'get_widget_types' ) ) {
            return array();
        }
        $types = $manager->get_widget_types();
        return is_array( $types ) ? $types : array();
    }
}
