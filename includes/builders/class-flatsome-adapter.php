<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Flatsome_Adapter extends Shortcode_Adapter {

    const TESTED_VERSIONS = array( '3.16.1', '3.20.11', '3.20.13' );

    const OPTION_KINDS = array(
        'checkbox'      => 'boolean',
        'col-slider'    => 'number',
        'colorpicker'   => 'color',
        'gallery'       => 'gallery',
        'image'         => 'image',
        'margins'       => 'spacing',
        'radio-buttons' => 'select',
        'radio-images'  => 'select',
        'scrubfield'    => 'size',
        'select'        => 'select',
        'slider'        => 'number',
        'textarea'      => 'text',
        'textfield'     => 'text',
    );

    const FIELD_KINDS = array( 'text', 'select', 'number', 'color', 'size', 'spacing', 'boolean', 'gallery' );

    const NO_REGISTRY = 'UX Builder\'s own list of its elements and their fields could not be loaded on this site';

    const BLOCKS_TYPE = 'blocks';

    const MAX_INNER = 9;

    const ELEMENTS = array(
        'section'               => array( 'label' => 'Section', 'roles' => array( 'image' => 'bg' ) ),
        'row'                   => array( 'label' => 'Row' ),
        'col'                   => array( 'label' => 'Column' ),
        'ux_banner'             => array( 'label' => 'Banner', 'roles' => array( 'image' => 'bg', 'link' => 'link' ) ),
        'text_box'              => array( 'label' => 'Text Box', 'roles' => array( 'text' => 'content' ) ),
        'ux_slider'             => array( 'label' => 'Slider' ),
        'ux_image'              => array( 'label' => 'Image', 'roles' => array( 'image' => 'id', 'link' => 'link' ) ),
        'button'                => array( 'label' => 'Button', 'roles' => array( 'text' => 'text', 'link' => 'link' ) ),
        'title'                 => array( 'label' => 'Title', 'roles' => array( 'text' => 'text', 'link' => 'link' ) ),
        'ux_text'               => array( 'label' => 'Text', 'roles' => array( 'text' => 'content' ) ),
        'block'                 => array( 'label' => 'UX Block' ),
        'ux_html'               => array( 'label' => 'HTML', 'code' => true ),
        'message_box'           => array( 'label' => 'Message Box', 'roles' => array( 'text' => 'content', 'image' => 'bg' ) ),
        'featured_box'          => array( 'label' => 'Icon Box', 'roles' => array( 'text' => 'content', 'image' => 'img', 'link' => 'link' ) ),
        'accordion'             => array( 'label' => 'Accordion', 'roles' => array( 'text' => 'title' ) ),
        'accordion-item'        => array( 'label' => 'Accordion Panel', 'roles' => array( 'text' => 'title' ), 'body' => true ),
        'tabgroup'              => array( 'label' => 'Tabs', 'roles' => array( 'text' => 'title' ) ),
        'tab'                   => array( 'label' => 'Tab Panel', 'roles' => array( 'text' => 'title' ), 'body' => true ),
        'blog_posts'            => array( 'label' => 'Blog Posts' ),
        'bullet_item'           => array( 'label' => 'Bullet Item', 'roles' => array( 'text' => 'text' ) ),
        'col_grid'              => array( 'label' => 'Grid Item' ),
        'divider'               => array( 'label' => 'Divider' ),
        'follow'                => array( 'label' => 'Follow Icons', 'roles' => array( 'text' => 'title' ) ),
        'gap'                   => array( 'label' => 'Gap' ),
        'logo'                  => array( 'label' => 'Logo', 'roles' => array( 'image' => 'img', 'link' => 'link' ) ),
        'map'                   => array( 'label' => 'Map', 'roles' => array( 'text' => 'content' ) ),
        'page_header'           => array( 'label' => 'Page Header', 'roles' => array( 'text' => 'title', 'image' => 'bg' ) ),
        'scroll_to'             => array( 'label' => 'Scroll To', 'roles' => array( 'text' => 'title' ) ),
        'search'                => array( 'label' => 'Search Box' ),
        'share'                 => array( 'label' => 'Share Icons', 'roles' => array( 'text' => 'title' ) ),
        'team_member'           => array( 'label' => 'Team Member', 'roles' => array( 'text' => 'content', 'image' => 'img', 'link' => 'link' ) ),
        'testimonial'           => array( 'label' => 'Testimonial', 'roles' => array( 'text' => 'content', 'image' => 'image' ) ),
        'ux_banner_grid'        => array( 'label' => 'Banner Grid' ),
        'ux_countdown'          => array( 'label' => 'Countdown' ),
        'ux_gallery'            => array( 'label' => 'Gallery' ),
        'ux_hotspot'            => array( 'label' => 'Hotspot', 'roles' => array( 'text' => 'text', 'link' => 'link' ) ),
        'ux_image_box'          => array( 'label' => 'Image Box', 'roles' => array( 'text' => 'content', 'image' => 'img', 'link' => 'link' ) ),
        'ux_instagram_feed'     => array( 'label' => 'Instagram Feed' ),
        'ux_lottie'             => array( 'label' => 'Lottie', 'roles' => array( 'link' => 'link' ) ),
        'ux_menu'               => array( 'label' => 'Menu' ),
        'ux_menu_link'          => array( 'label' => 'Menu Link', 'roles' => array( 'text' => 'text', 'link' => 'link' ) ),
        'ux_menu_title'         => array( 'label' => 'Menu Title', 'roles' => array( 'text' => 'text' ) ),
        'ux_nav'                => array( 'label' => 'Navigation' ),
        'ux_pages'              => array( 'label' => 'Pages' ),
        'ux_payment_icons'      => array( 'label' => 'Payment Icons', 'roles' => array( 'link' => 'link' ) ),
        'ux_portfolio'          => array( 'label' => 'Portfolio' ),
        'ux_price_table'        => array( 'label' => 'Price Table', 'roles' => array( 'text' => 'title' ) ),
        'ux_product_categories' => array( 'label' => 'Product Categories' ),
        'ux_product_flip'       => array( 'label' => 'Product Flip Book' ),
        'ux_products'           => array( 'label' => 'Products' ),
        'ux_products_list'      => array( 'label' => 'Products List' ),
        'ux_sidebar'            => array( 'label' => 'Widget Area' ),
        'ux_stack'              => array( 'label' => 'Stack' ),
        'ux_video'              => array( 'label' => 'Video' ),
        'video_button'          => array( 'label' => 'Video Button' ),
    );

    const OTHER_TAGS = array( 'ux_gutenberg', 'ux_shortcode' );

    private $element_reader;

    private ?Flatsome_Registry $registry = null;

    public function __construct( ?callable $element_reader = null, ?callable $save_filter = null ) {
        parent::__construct( $save_filter );
        $this->element_reader = $element_reader ?? array( Flatsome_Registry::class, 'load' );
    }

    public function id(): string {
        return 'flatsome';
    }

    public function label(): string {
        return 'Flatsome UX Builder';
    }

    public function is_present(): bool {
        return Builder_Presence::of( $this->id() );
    }

    public function version(): string {
        if ( defined( 'UX_BUILDER_VERSION' ) ) {
            return (string) constant( 'UX_BUILDER_VERSION' );
        }
        $theme = function_exists( 'wp_get_theme' ) ? wp_get_theme( 'flatsome' ) : null;
        return is_object( $theme ) && method_exists( $theme, 'get' ) ? (string) $theme->get( 'Version' ) : '';
    }

    public function owns( object $post ): bool {
        if ( self::BLOCKS_TYPE === $post->post_type ) {
            return true;
        }
        foreach ( $this->layout_items( $this->source( $post ) ) as $item ) {
            if ( Shortcode_Tree::TEXT !== $item['tag'] ) {
                return true;
            }
        }
        return false;
    }

    protected function mask( string $source ): string {
        return (string) preg_replace_callback(
            '#<!--\s*/?wp:flatsome/uxbuilder\b[^>]*-->#',
            static function ( array $match ): string {
                return str_repeat( ' ', strlen( $match[0] ) );
            },
            $source
        );
    }

    protected function tags(): array {
        $tags = array();
        foreach ( array_merge( array_keys( self::ELEMENTS ), self::OTHER_TAGS ) as $tag ) {
            $tags[] = $tag;
            $tags[] = $tag . '_inner';
            for ( $i = 1; $i <= self::MAX_INNER; $i++ ) {
                $tags[] = $tag . '_inner_' . $i;
            }
        }
        return $tags;
    }

    public function tested_versions(): array {
        return self::TESTED_VERSIONS;
    }

    public function structure_rules(): ?Flatsome_Registry {
        return $this->registry();
    }

    private function registry(): Flatsome_Registry {
        if ( null === $this->registry ) {
            $this->registry = new Flatsome_Registry( ( $this->element_reader )() );
        }
        return $this->registry;
    }

    public function edit_refusal( object $post ): ?string {
        return parent::edit_refusal( $post ) ?? ( $this->registry()->is_empty() ? self::NO_REGISTRY . ', so this layout can be read but not saved.' : null );
    }

    public function field_kinds(): array {
        return self::FIELD_KINDS;
    }

    public function encode_attribute( string $tag, string $name, array $spec, string $value ): string {
        unset( $tag, $name, $spec );
        return str_replace( array( '"', '[', ']' ), array( '&quot;', '&#91;', '&#93;' ), $value );
    }

    public function link_attributes( string $tag, string $field, array $spec, array $decoded, string $url, ?bool $new_tab, ?bool $nofollow, array $fields ) {
        $names   = array_column( $fields, 'name' );
        $changes = array( $field => '' === $url ? null : $this->encode_attribute( $tag, $field, $spec, $url ) );
        if ( null !== $new_tab ) {
            if ( ! in_array( 'target', $names, true ) ) {
                return sprintf( '%s elements have no target field, so new_tab cannot be set.', $tag );
            }
            $changes['target'] = $new_tab ? '_blank' : null;
        }
        if ( null !== $nofollow ) {
            if ( ! in_array( 'rel', $names, true ) ) {
                return sprintf( '%s elements have no rel field, so nofollow cannot be set.', $tag );
            }
            $rel = preg_split( '/\s+/', (string) ( $decoded['rel'] ?? '' ), -1, PREG_SPLIT_NO_EMPTY );
            $rel = array_values( array_diff( is_array( $rel ) ? $rel : array(), array( 'nofollow' ) ) );
            if ( $nofollow ) {
                $rel[] = 'nofollow';
            }
            $changes['rel'] = array() === $rel ? null : implode( ' ', $rel );
        }
        return $changes;
    }

    public function link_view( string $tag, string $field, array $decoded ) {
        unset( $tag );
        return array(
            'url'    => (string) ( $decoded[ $field ] ?? '' ),
            'target' => (string) ( $decoded['target'] ?? '' ),
            'rel'    => (string) ( $decoded['rel'] ?? '' ),
        );
    }

    protected function code_tags(): array {
        $tags = array();
        foreach ( self::ELEMENTS as $tag => $element ) {
            if ( ! empty( $element['code'] ) ) {
                $tags[] = $tag;
            }
        }
        return $tags;
    }

    protected function roles( string $tag ): array {
        return self::ELEMENTS[ self::base_tag( $tag ) ]['roles'] ?? array();
    }

    protected function tag_label( string $tag ): string {
        return self::ELEMENTS[ self::base_tag( $tag ) ]['label'] ?? $tag;
    }

    protected function decode_atts( string $tag, array $atts ): array {
        unset( $tag );
        return $atts;
    }

    public function references( array $nodes ): array {
        $refs = array();
        foreach ( $nodes as $node ) {
            if ( 'block' === self::base_tag( $node['type'] ) && isset( $node['settings']['id'] ) && '' !== $node['settings']['id'] ) {
                $refs[] = array(
                    'address' => $node['address'],
                    'type'    => 'block',
                    'ref'     => (string) $node['settings']['id'],
                    'note'    => 'A UX Block (post type `blocks`), referenced by ID or slug' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? '; read it with wp_get_page_layout on that post.' : '.' ),
                );
            }
            $refs = array_merge( $refs, $this->references( $node['children'] ) );
        }
        return $refs;
    }

    public function element_types(): array {
        $this->require_registry();
        $types = array();
        foreach ( self::ELEMENTS as $tag => $element ) {
            if ( ! $this->registry()->has( $tag ) ) {
                continue;
            }
            $entry = array(
                'type'     => $tag,
                'label'    => $element['label'],
                'category' => '',
            );
            if ( ! empty( $element['code'] ) ) {
                $entry['code'] = true;
            }
            $types[] = $entry;
        }
        return $types;
    }

    public function element_fields( string $type ): ?array {
        $this->require_registry();
        $element = self::ELEMENTS[ self::base_tag( $type ) ] ?? null;
        if ( null === $element || ! $this->registry()->has( $type ) ) {
            return null;
        }
        $roles  = $element['roles'] ?? array();
        $fields = array();
        if ( 'content' === ( $roles['text'] ?? '' ) || ! empty( $element['body'] ) ) {
            $fields[] = array(
                'name'  => 'content',
                'kind'  => 'html',
                'label' => 'Enclosed content',
            );
        }
        foreach ( $this->registry()->options( $type ) as $name => $option ) {
            $fields[] = self::field( $name, $option, ( $roles['link'] ?? '' ) === $name );
        }
        return $fields;
    }

    private static function field( string $name, array $option, bool $is_link ): array {
        $config  = isset( $option['config'] ) && is_array( $option['config'] ) ? $option['config'] : array();
        $values  = (array) ( empty( $option['options'] ) ? ( $config['options'] ?? array() ) : $option['options'] );
        $default = $option['default'] ?? '';
        $default = is_array( $default ) ? implode( ',', $default ) : (string) $default;
        $field   = array(
            'name'  => $name,
            'kind'  => $is_link ? 'link' : ( self::OPTION_KINDS[ $option['type'] ?? '' ] ?? 'other' ),
            'label' => isset( $option['heading'] ) && is_string( $option['heading'] ) ? $option['heading'] : '',
        );
        if ( 'select' === $field['kind'] && array() !== $values ) {
            $field['options'] = array_values( array_diff( array_map( 'strval', array_keys( $values ) ), '' === $default ? array() : array( '' ) ) );
        }
        if ( 'gallery' === $field['kind'] || ! empty( $config['multiple'] ) ) {
            $field['multiple'] = true;
        }
        if ( 'boolean' === $field['kind'] ) {
            $field['on_value']  = 'true';
            $field['off_value'] = 'true' === $default ? '0' : $default;
        }
        if ( '' !== $default ) {
            $field['default'] = $default;
        }
        if ( ! empty( $option['conditions'] ) ) {
            $field['condition'] = (string) $option['conditions'];
        }
        if ( ! empty( $option['responsive'] ) ) {
            $field['responsive'] = true;
            $field['devices']    = array( $name, $name . '__md', $name . '__sm' );
        }
        return $field;
    }

    public function field_refusal( array $item, string $field ): ?string {
        $atts = $this->decoded_atts( $item['tag'], $item['atts'] );
        if ( '' === ( $atts[ $field ] ?? '' ) ) {
            return null;
        }
        if ( 'ux_menu_link' === $item['tag'] ) {
            foreach ( array( 'link' => array( 'post', 'term' ), 'term' => array( 'post' ) )[ $field ] ?? array() as $source ) {
                if ( ! empty( $atts[ $source ] ) ) {
                    return sprintf( 'this menu link goes to its `%1$s` (%2$s), so its `%3$s` would not be used; set `%1$s` to "" with set_fields first.', $source, $atts[ $source ], $field );
                }
            }
        }
        if ( 'ux_hotspot' === $item['tag'] && 'product' === ( $atts['type'] ?? '' ) && in_array( $field, array( 'text', 'link' ), true ) ) {
            return sprintf( 'this hotspot shows a product, so its `%s` would not be used; set `prod_id`, or `type` to "text" first.', $field );
        }
        return null;
    }

    private function require_registry(): void {
        if ( $this->registry()->is_empty() ) {
            throw new \RuntimeException( self::NO_REGISTRY . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function base_tag( string $tag ): string {
        return (string) preg_replace( '/_inner(?:_\d+)?$/', '', $tag );
    }
}
