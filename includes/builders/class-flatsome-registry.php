<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Flatsome_Registry implements Structure_Rules {

    const ROOT = '_root';

    const COPY_CHANGES = array( '_id' => null );

    const BOOT_FILES = array(
        'server/helpers/components.php',
        'server/helpers/shortcodes.php',
        'server/helpers/templates.php',
        'server/helpers/misc.php',
        'server/helpers/modules.php',
        'server/helpers/options.php',
        'server/helpers/page.php',
        'server/helpers/paths.php',
        'server/helpers/strings.php',
        'server/helpers/templating.php',
        'server/helpers/transformers.php',
        'server/src/Application.php',
        'shortcodes/shortcodes.php',
        'server/setup.php',
    );

    const ALWAYS_SAVED = array(
        'text_box'   => array(
            'position_x' => '50',
            'position_y' => '50',
        ),
        'ux_image'   => array(
            'position_x' => '50',
            'position_y' => '50',
        ),
        'ux_hotspot' => array(
            'position_x' => '50',
            'position_y' => '50',
        ),
    );

    private $elements = array();

    public function __construct( array $registered ) {
        foreach ( $registered as $tag => $element ) {
            $this->elements[ $tag ] = array(
                'kind'    => (string) ( $element['type'] ?? 'normal' ),
                'hidden'  => ! empty( $element['hidden'] ),
                'nested'  => ! empty( $element['nested'] ),
                'text'    => empty( $element['compile'] ),
                'allow'   => array_values( (array) ( $element['allow'] ?? array() ) ),
                'require' => array_values( (array) ( $element['require'] ?? array() ) ),
                'options' => (array) ( $element['options'] ?? array() ),
            );
        }
        foreach ( $registered as $tag => $element ) {
            foreach ( (array) ( $element['allow_in'] ?? array() ) as $parent ) {
                if ( isset( $this->elements[ $parent ] ) ) {
                    $this->elements[ $parent ]['allow'][] = $tag;
                }
            }
        }
        ksort( $this->elements );
    }

    public static function load(): array {
        global $shortcode_tags;
        if ( ! defined( 'UX_BUILDER_PATH' ) || ! function_exists( 'ux_builder' ) ) {
            return array();
        }
        $shortcodes = $shortcode_tags;
        ob_start();
        try {
            if ( ! did_action( 'ux_builder_setup' ) ) {
                $path = constant( 'UX_BUILDER_PATH' ) . '/';
                foreach ( self::BOOT_FILES as $file ) {
                    if ( ! is_readable( $path . $file ) ) {
                        return array();
                    }
                }
                spl_autoload_register(
                    static function ( string $name ) use ( $path ): void {
                        $file = $path . 'server/src/' . str_replace( '\\', '/', substr( $name, 10 ) ) . '.php';
                        if ( 0 === strpos( $name, 'UxBuilder\\' ) && is_readable( $file ) ) {
                            require_once $file;
                        }
                    }
                );
                foreach ( self::BOOT_FILES as $file ) {
                    require_once $path . $file;
                }
                do_action( 'ux_builder_setup' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- UX Builder's own hook.
            }
            return array_filter( (array) \ux_builder( 'elements' )->all(), 'is_array' );
        } catch ( \Throwable $e ) {
            return array();
        } finally {
            ob_end_clean();
            $shortcode_tags = $shortcodes; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Takes back only what UX Builder's registry added above.
        }
    }

    public function is_empty(): bool {
        return array() === $this->elements;
    }

    public function has( string $tag ): bool {
        return isset( $this->elements[ self::element_of( $tag ) ] );
    }

    public function options( string $tag ): array {
        return self::flatten( $this->elements[ self::element_of( $tag ) ]['options'] ?? array() );
    }

    private static function flatten( array $options ): array {
        $flat = array();
        foreach ( $options as $name => $option ) {
            if ( ! is_array( $option ) || '$' === substr( (string) $name, 0, 1 ) ) {
                continue;
            }
            $inner = 'group' === ( $option['type'] ?? '' ) ? self::flatten( (array) ( $option['options'] ?? array() ) ) : array( $name => $option );
            foreach ( $inner as $key => $found ) {
                if ( 'group' === ( $option['type'] ?? '' ) && ! empty( $option['conditions'] ) ) {
                    $found['conditions'] = empty( $found['conditions'] ) ? $option['conditions'] : $found['conditions'] . ' && ' . $option['conditions'];
                }
                if ( isset( $flat[ $key ]['options'], $found['options'] ) ) {
                    $found['options'] += $flat[ $key ]['options'];
                }
                $flat[ $key ] = $found;
            }
        }
        return $flat;
    }

    public function name(): string {
        return 'UX Builder';
    }

    public function base_tag( string $tag ): string {
        return Flatsome_Adapter::base_tag( $tag );
    }

    public function tag_at( string $tag, array $ancestors ): string {
        $base = Flatsome_Adapter::base_tag( $tag );
        $same = 0;
        foreach ( $ancestors as $ancestor ) {
            $same += Flatsome_Adapter::base_tag( $ancestor['tag'] ) === $base ? 1 : 0;
        }
        return self::nested_name( $tag, $same );
    }

    public function copy_changes( string $tag ): array {
        unset( $tag );
        return self::COPY_CHANGES;
    }

    public function leave_refusal( array $item, array $chain, ?array $to ): ?string {
        unset( $item, $chain, $to );
        return null;
    }

    public function fixed_refusal( string $tag ): ?string {
        unset( $tag );
        return null;
    }

    public static function element_of( string $tag ): string {
        $base = Flatsome_Adapter::base_tag( $tag );
        return 'ux_text' === $base ? 'text' : $base;
    }

    public function insertable( string $tag ): bool {
        return $this->has( $tag ) && 'text' !== self::element_of( $tag );
    }

    public function holds_elements( string $tag ): bool {
        $element = $this->elements[ self::element_of( $tag ) ] ?? null;
        return null !== $element && 'container' === $element['kind'] && ! $element['text'];
    }

    public function placement_refusal( string $child, array $chain, array $descendants ): ?string {
        $chain  = array_values( array_map( 'strval', array_column( $chain, 'tag' ) ) );
        $parent = array() === $chain ? self::ROOT : self::element_of( (string) end( $chain ) );
        $name   = self::element_of( $child );
        if ( ! isset( $this->elements[ $name ] ) ) {
            return sprintf( 'UX Builder does not register a %s element, so where it may go is not known here.', $child );
        }
        if ( ! isset( $this->elements[ $parent ] ) ) {
            return sprintf( 'UX Builder does not register a %s element, so what it may hold is not known here.', (string) end( $chain ) );
        }
        $accepted = $this->accepted( $parent, array_map( array( __CLASS__, 'element_of' ), $chain ) );
        if ( 'text' === $child && ! in_array( $name, $accepted, true ) ) {
            return sprintf( 'UX Builder would turn it into a Text element, which %s does not take (in a slider, an extra slide).', self::ROOT === $parent ? 'the page' : 'a ' . $parent );
        }
        if ( ! in_array( $name, $accepted, true ) ) {
            return sprintf( '%s cannot hold a %s in UX Builder; it holds %s.', self::ROOT === $parent ? 'The page' : 'A ' . $parent, $name, array() === $accepted ? 'no elements' : implode( ', ', $accepted ) );
        }
        foreach ( $descendants as $inner ) {
            $inner = self::element_of( $inner );
            if ( $inner === $parent && ! $this->elements[ $inner ]['nested'] ) {
                return sprintf( 'The %s holds a %s, which may not sit inside another %s in UX Builder.', $name, $inner, $parent );
            }
        }
        return null;
    }

    private function is_container( string $tag ): bool {
        return 'container' === ( $this->elements[ self::element_of( $tag ) ]['kind'] ?? '' );
    }

    public static function nested_name( string $tag, int $same ): string {
        $base = Flatsome_Adapter::base_tag( $tag );
        if ( $same < 1 ) {
            return $base;
        }
        return $base . '_inner' . ( $same > 1 ? '_' . ( $same - 1 ) : '' );
    }

    public function markup( string $tag, string $atts ): string {
        return $this->is_container( $tag ) ? '[' . $tag . $atts . "]\n\n\n[/" . $tag . "]\n" : '[' . $tag . $atts . "]\n\n";
    }

    public function trailing_breaks( string $tag ): int {
        return Shortcode_Tree::TEXT !== $tag && ! $this->is_container( $tag ) ? 2 : 1;
    }

    public function always_saved( string $tag, string $parent ): array {
        if ( 'ux_banner' !== Flatsome_Adapter::base_tag( $parent ) ) {
            return array();
        }
        return self::ALWAYS_SAVED[ Flatsome_Adapter::base_tag( $tag ) ] ?? array();
    }

    private function accepted( string $parent, array $chain ): array {
        $allow = $this->elements[ $parent ]['allow'];
        if ( array() !== $allow ) {
            return array_values( array_filter( $allow, array( $this, 'is_registered' ) ) );
        }
        $accepted = array();
        foreach ( $this->elements as $tag => $element ) {
            if ( $element['hidden'] || ( array() !== $element['require'] && ! in_array( $parent, $element['require'], true ) ) ) {
                continue;
            }
            if ( ! $element['nested'] && in_array( $tag, $chain, true ) ) {
                continue;
            }
            $accepted[] = $tag;
        }
        return $accepted;
    }

    private function is_registered( string $tag ): bool {
        return isset( $this->elements[ $tag ] );
    }
}
