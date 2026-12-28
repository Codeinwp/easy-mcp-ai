<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class WPBakery_Rules implements Structure_Rules {

    const SECTION = 'vc_section';

    const ROW = 'vc_row';

    const ROW_INNER = 'vc_row_inner';

    const COLUMN = 'vc_column';

    const COLUMN_INNER = 'vc_column_inner';

    const ROOT_TAGS = array( self::ROW, self::SECTION );

    const PANEL_TAGS = array( 'vc_tta_section', 'vc_tab', 'vc_accordion_tab' );

    const TOGGLE_PANEL = 'vc_tta_toggle_section';

    const OLD_PANELS = array(
        'vc_tabs'      => 'vc_tab',
        'vc_tour'      => 'vc_tab',
        'vc_accordion' => 'vc_accordion_tab',
    );

    private $map;

    public function __construct( array $map ) {
        $this->map = $map;
    }

    public function name(): string {
        return 'WPBakery';
    }

    public function base_tag( string $tag ): string {
        if ( self::ROW_INNER === $tag ) {
            return self::ROW;
        }
        return self::COLUMN_INNER === $tag ? self::COLUMN : $tag;
    }

    public function insertable( string $tag ): bool {
        return isset( $this->map[ $tag ] ) && ( self::COLUMN === $tag || false !== ( $this->map[ $tag ]['content_element'] ?? true ) );
    }

    public function holds_elements( string $tag ): bool {
        $element = $this->map[ $tag ] ?? array();
        return true === ( $element['is_container'] ?? false ) || ! empty( $element['as_parent'] );
    }

    public function placement_refusal( string $child, array $chain, array $descendants ): ?string {
        unset( $descendants );
        if ( 'text' === $child ) {
            return 'WPBakery keeps no text between elements; text goes in an element such as vc_column_text.';
        }
        if ( ! isset( $this->map[ $child ] ) ) {
            return sprintf( 'WPBakery does not register a %s element here, so where it may go is not known.', $child );
        }
        $child  = $this->base_tag( $child );
        $parent = array() === $chain ? '' : (string) $chain[ count( $chain ) - 1 ]['tag'];
        if ( '' === $parent ) {
            return in_array( $child, self::ROOT_TAGS, true ) ? null : sprintf( 'The page holds rows (vc_row) and sections (vc_section) in WPBakery; put the %s in a column of a row. A new vc_row comes with one: with `ref` "$row", its column is "$row.0".', $child );
        }
        if ( ( self::ROW === $this->base_tag( $parent ) ) !== ( self::COLUMN === $child ) ) {
            return self::COLUMN === $child ? 'WPBakery columns go in a row (vc_row).' : sprintf( 'A row holds only columns in WPBakery; put the %s in one of its columns.', $child );
        }
        if ( self::COLUMN === $child ) {
            return null;
        }
        if ( self::ROW === $child && in_array( self::ROW_INNER, array_column( $chain, 'tag' ), true ) ) {
            return 'WPBakery nests rows one level deep, so an inner row holds no other row.';
        }
        return $this->relevance_refusal( $child, $parent );
    }

    public function tag_at( string $tag, array $ancestors ): string {
        $base   = $this->base_tag( $tag );
        $parent = array() === $ancestors ? '' : (string) $ancestors[ count( $ancestors ) - 1 ]['tag'];
        if ( self::ROW === $base ) {
            return in_array( $parent, array( '', self::SECTION ), true ) ? self::ROW : self::ROW_INNER;
        }
        if ( self::COLUMN === $base ) {
            return self::ROW_INNER === $parent ? self::COLUMN_INNER : self::COLUMN;
        }
        return $tag;
    }

    public function markup( string $tag, string $atts ): string {
        if ( self::ROW === $this->base_tag( $tag ) ) {
            $column = self::ROW === $tag ? self::COLUMN : self::COLUMN_INNER;
            return '[' . $tag . $atts . ']' . $this->markup( $column, '' ) . '[/' . $tag . ']';
        }
        if ( ! $this->is_closed( $tag ) ) {
            return '[' . $tag . $atts . ']';
        }
        return '[' . $tag . $atts . ']' . $this->default_content( $tag ) . '[/' . $tag . ']';
    }

    public function trailing_breaks( string $tag ): int {
        unset( $tag );
        return 0;
    }

    public function always_saved( string $tag, string $parent ): array {
        unset( $parent );
        $saved = array();
        foreach ( $this->params( $tag ) as $name => $param ) {
            if ( self::generates_id( $param ) ) {
                $saved[ $name ] = self::generated_id();
            } elseif ( true === ( $param['save_always'] ?? false ) && 'content' !== $name ) {
                $default = self::default_value( $param );
                if ( null !== $default ) {
                    $saved[ $name ] = WPBakery_Adapter::to_safe( $default );
                }
            }
        }
        return $saved;
    }

    public function copy_changes( string $tag ): array {
        $changes = array();
        foreach ( $this->params( $tag ) as $name => $param ) {
            if ( self::generates_id( $param ) ) {
                $changes[ $name ] = self::generated_id();
            } elseif ( 'el_id' === ( $param['type'] ?? '' ) ) {
                $changes[ $name ] = null;
            }
        }
        return $changes;
    }

    public function fixed_refusal( string $tag ): ?string {
        return self::TOGGLE_PANEL === $tag ? 'a WPBakery toggle always has its two panels, so they are not removed, moved or copied on their own. Change what a panel holds, or the whole vc_tta_toggle.' : null;
    }

    public function leave_refusal( array $item, array $chain, ?array $to ): ?string {
        $tag = (string) $item['tag'];
        if ( null !== $to && $this->tag_at( $tag, $to ) !== $tag ) {
            if ( self::COLUMN === $this->base_tag( $tag ) ) {
                return 'WPBakery does not move a column between a full row and an inner row. Insert a new vc_column there and move what it holds into it.';
            }
            return self::ROW === $tag
                ? 'WPBakery does not move a full row into another element. Insert a new vc_row there and move what the columns hold into it.'
                : 'WPBakery does not move an inner row out to the page or a section. Insert a new vc_row there and move what the columns hold into it.';
        }
        if ( array() === $chain || ( self::COLUMN !== $this->base_tag( $tag ) && ! in_array( $tag, self::PANEL_TAGS, true ) ) ) {
            return null;
        }
        $parent = $chain[ count( $chain ) - 1 ];
        $same   = array_filter(
            $parent['children'],
            static function ( array $child ) use ( $tag ): bool {
                return $tag === $child['tag'];
            }
        );
        return count( $same ) > 1 ? null : sprintf( 'it is the only %1$s of its %2$s, which WPBakery does not leave empty. Remove or move the %2$s, or add another %1$s to it first.', $this->base_tag( $tag ), (string) $parent['tag'] );
    }

    private function relevance_refusal( string $child, string $parent ): ?string {
        $holds = $this->rule( isset( self::OLD_PANELS[ $parent ] ) ? array( 'only' => self::OLD_PANELS[ $parent ] ) : ( $this->map[ $parent ]['as_parent'] ?? null ) );
        if ( ! self::permits( $holds, $child ) ) {
            return sprintf( 'A %s cannot hold a %s in WPBakery%s.', $parent, $child, null === $holds['only'] ? '' : '; it holds ' . implode( ', ', $holds['only'] ) );
        }
        $old  = array_keys( self::OLD_PANELS, $child, true );
        $goes = $this->rule( array() === $old ? ( $this->map[ $child ]['as_child'] ?? null ) : array( 'only' => implode( ',', $old ) ) );
        if ( ! self::permits( $goes, $parent ) ) {
            $only = array_filter( (array) $goes['only'] );
            return sprintf( 'A %s cannot go in a %s in WPBakery%s.', $child, $parent, array() === $only ? '' : '; it goes in ' . implode( ', ', $only ) );
        }
        $containers = $this->map[ $parent ]['allowed_container_element'] ?? true;
        if ( $this->holds_elements( $child ) && true !== $containers && $containers !== $child ) {
            return sprintf( 'A %s cannot hold a %s in WPBakery; %s.', $parent, $child, is_string( $containers ) && '' !== $containers ? 'of the elements that hold others it takes only ' . $containers : 'it takes no element that holds others' );
        }
        return null;
    }

    private function rule( $rule ): array {
        $only   = is_array( $rule ) ? $rule['only'] ?? null : null;
        $except = is_array( $rule ) ? $rule['except'] ?? null : null;
        return array(
            'only'   => is_string( $only ) ? array_map( 'trim', explode( ',', $only ) ) : null,
            'except' => is_string( $except ) ? array_map( 'trim', explode( ',', $except ) ) : array(),
        );
    }

    private static function permits( array $rule, string $tag ): bool {
        return ( null === $rule['only'] || in_array( $tag, $rule['only'], true ) ) && ! in_array( $tag, $rule['except'], true );
    }

    private function default_content( string $tag ): string {
        $default = $this->map[ $tag ]['default_content'] ?? '';
        return is_string( $default ) && $this->holds_elements( $tag ) ? $this->rewritten( Shortcode_Tree::parse( $default, array_map( 'strval', array_keys( $this->map ) ) ) ) : '';
    }

    private function rewritten( array $items ): string {
        $written = '';
        foreach ( $items as $item ) {
            if ( Shortcode_Tree::TEXT === $item['tag'] ) {
                continue;
            }
            $atts = array_map( array( WPBakery_Adapter::class, 'to_safe' ), array_filter( $item['atts'], 'is_string', ARRAY_FILTER_USE_KEY ) );
            $ids  = array_filter( $this->params( $item['tag'] ), array( __CLASS__, 'generates_id' ) );
            $atts = Shortcode_Editor::set_attributes( '', array_diff_key( $atts, $ids ) + $this->always_saved( $item['tag'], '' ) );
            $written .= '[' . $item['tag'] . $atts . ']';
            if ( $this->is_closed( $item['tag'] ) ) {
                $written .= ( $this->holds_elements( $item['tag'] ) ? $this->rewritten( $item['children'] ) : (string) $item['content'] ) . '[/' . $item['tag'] . ']';
            }
        }
        return $written;
    }

    private function params( string $tag ): array {
        $params = array();
        foreach ( (array) ( $this->map[ $tag ]['params'] ?? array() ) as $param ) {
            if ( is_array( $param ) && ! empty( $param['param_name'] ) ) {
                $params[ (string) $param['param_name'] ] = $param;
            }
        }
        return $params;
    }

    private function is_closed( string $tag ): bool {
        return $this->holds_elements( $tag ) || isset( $this->params( $tag )['content'] );
    }

    private static function generates_id( array $param ): bool {
        $type = $param['type'] ?? '';
        return 'tab_id' === $type || ( 'el_id' === $type && ! empty( $param['settings']['auto_generate'] ) );
    }

    private static function default_value( array $param ): ?string {
        $value = $param['settings']['default'] ?? $param['std'] ?? $param['value'] ?? null;
        $value = is_array( $value ) ? reset( $value ) : $value;
        $value = is_array( $value ) ? reset( $value ) : $value;
        return is_scalar( $value ) && false !== $value ? (string) $value : null;
    }

    private static function generated_id(): string {
        return sprintf( '%d-%s-%s', (int) floor( microtime( true ) * 1000 ), bin2hex( random_bytes( 4 ) ), bin2hex( random_bytes( 2 ) ) );
    }
}
