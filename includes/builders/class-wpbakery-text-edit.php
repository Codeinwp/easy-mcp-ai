<?php

namespace Easy_MCP_AI\Builders;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class WPBakery_Text_Edit {

    const PACKED_KEYS = array(
        'font_container' => array( 'tag', 'font_size', 'font_style_italic', 'font_style_bold', 'font_family', 'color', 'line_height', 'text_align' ),
        'google_fonts'   => array( 'font_family', 'font_style', 'font_vendor' ),
    );

    const LINK_KEYS = array( 'url', 'title', 'target', 'rel' );

    private $adapter;

    private $css_changed = false;

    public function __construct( WPBakery_Adapter $adapter ) {
        $this->adapter = $adapter;
    }

    public function runs_here(): bool {
        return $this->adapter->writes_here() || method_exists( 'Vc_Post_Admin', 'is_regular_post_saving' );
    }

    public function refusal( object $post, bool $counted, string $pointer ): ?Detailed_Tool_Error {
        $access = $this->adapter->access_refusal( $post );
        if ( null !== $access ) {
            return self::refused( array( $access ) );
        }
        if ( $counted ) {
            return null;
        }
        return new Detailed_Tool_Error(
            sprintf( 'Post %d is built with %s: to replace text in its layout, send expected_count, the number of matches. Nothing was changed.', (int) $post->ID, $this->adapter->label() ),
            'The edit is then saved only when it changes nothing but text and attribute values: every element, its place and its attributes stay as they are.' . $pointer
        );
    }

    public function check( int $post_id, string $before, string $after ): void {
        $problems = $this->problems( $before, $after );
        if ( array() === $problems ) {
            $problems = $this->adapter->save_problems( $after );
        }
        if ( array() === $problems ) {
            $editing = Layout_Adapter::editing_user( $post_id );
            if ( null !== $editing ) {
                $problems[] = sprintf( '%s has post %d open in the editor, and their next save there would undo this change. Try again once they close it.', $editing, $post_id );
            }
        }
        if ( array() !== $problems ) {
            throw self::refused( $problems );
        }
    }

    private static function refused( array $problems ): Detailed_Tool_Error {
        return Layout_Adapter::refusal( 1 === count( $problems ) ? array( $problems[0] . ' Nothing was changed.' ) : $problems );
    }

    public function problems( string $before, string $after ): array {
        $problems = array();
        $was      = self::shortcodes( $before );
        $now      = self::shortcodes( $after );
        if ( null === $was || null === $now ) {
            return array( 'The page\'s shortcodes could not be read to compare them with the edit; change it in WPBakery.' );
        }
        $difference = self::difference( $was, $now );
        if ( null !== $difference ) {
            return array( $difference );
        }
        if ( ! $this->compare( $this->adapter->layout_items( $before ), $this->adapter->layout_items( $after ), '', $problems ) ) {
            return array( 'The edit would change the page\'s shortcodes, not only text or values.' );
        }
        foreach ( $was as $place => $shortcode ) {
            $unlisted = $shortcode[1] !== $now[ $place ][1] && 0 === strpos( $shortcode[2], 'vc_' ) && null === $this->adapter->element_fields( $shortcode[2] );
            $problem  = $unlisted ? 'WPBakery does not list its fields here, so a change to its attributes cannot be checked; change it in WPBakery.' : self::attributes_problem( $shortcode[1], $now[ $place ][1] );
            if ( null !== $problem ) {
                $problems[] = sprintf( 'Shortcode "%s": %s', $shortcode[2], $problem );
            }
        }
        if ( $this->css_changed && null === self::css_builder() ) {
            $problems[] = 'WPBakery offers no way here to rebuild the CSS of its Design Options, so the page would keep the old one; change it in WPBakery.';
        }
        return $problems;
    }

    public function rebuild_css( int $post_id ): ?string {
        $builder = $this->css_changed ? self::css_builder() : null;
        if ( null === $builder ) {
            return null;
        }
        try {
            $builder( $post_id );
        } catch ( \Throwable $e ) {
            return 'The text was saved, but WPBakery could not rebuild the CSS of its Design Options, so the page still shows the old one. Save the page in WPBakery to update it.';
        }
        return null;
    }

    private static function css_builder(): ?callable {
        $accessor = function_exists( 'wpbakery' ) ? 'wpbakery' : 'visual_composer';
        $builder  = function_exists( $accessor ) ? $accessor() : null;
        if ( ! is_object( $builder ) ) {
            return null;
        }
        if ( method_exists( $builder, 'buildShortcodesCss' ) ) {
            return static function ( int $post_id ) use ( $builder ): void {
                $builder->buildShortcodesCss( $post_id, 'custom' );
            };
        }
        if ( method_exists( $builder, 'buildShortcodesCustomCss' ) ) {
            return static function ( int $post_id ) use ( $builder ): void {
                $builder->buildShortcodesCustomCss( $post_id );
            };
        }
        return null;
    }

    private static function shortcodes( string $content ): ?array {
        $found = preg_match_all( '/(\[?)\[(\/?)([^\s\[\]\/<>&=]+)([^\[\]]*+)(\]?)(\]?)|[\[\]]/', $content, $matches, PREG_SET_ORDER );
        $parts = wp_html_split( $content );
        if ( false === $found || ! is_array( $parts ) ) {
            return null;
        }
        $list = array();
        foreach ( $matches as $match ) {
            if ( ! isset( $match[3] ) ) {
                $list[] = array( $match[0], '', '' );
                continue;
            }
            $closes = '/' === substr( $match[4], -1 ) ? '/' : '';
            $atts   = '' === $closes ? $match[4] : (string) substr( $match[4], 0, -1 );
            $names  = implode( ' ', array_merge( array( $match[3] ), array_column( self::attributes( $atts ), 0 ) ) );
            $list[] = array( $match[1] . '[' . $match[2] . $names . $closes . $match[5] . $match[6], $atts, $match[3] );
        }
        $in_tags = array();
        foreach ( $parts as $part ) {
            if ( '<' === substr( $part, 0, 1 ) ) {
                preg_match_all( '/\[[^\s\[\]<>&=]*/', $part, $opened );
                $in_tags = array_merge( $in_tags, $opened[0] );
            }
        }
        $list[] = array( (string) count( $in_tags ), '', '', $in_tags );
        return $list;
    }

    private static function difference( array $was, array $now ): ?string {
        $signatures = array_column( $was, 0 );
        $edited     = array_column( $now, 0 );
        if ( $signatures === $edited ) {
            return null;
        }
        $place = 0;
        while ( $signatures[ $place ] === $edited[ $place ] ) {
            ++$place;
        }
        $old   = self::label( $was[ $place ] );
        $new   = self::label( $now[ $place ] );
        $after = 0 === $place ? '' : ' after ' . self::label( $was[ $place - 1 ] );
        $grown = count( $now ) - count( $was );
        if ( isset( $was[ $place ][3], $now[ $place ][3] ) ) {
            foreach ( $was as $index => $shortcode ) {
                $problem = self::attributes_problem( $shortcode[1], $now[ $index ][1] );
                if ( null !== $problem ) {
                    return sprintf( 'Shortcode "%s": %s', $shortcode[2], $problem );
                }
            }
            $covered = self::without( $now[ $place ][3], $was[ $place ][3] )[0] ?? self::without( $was[ $place ][3], $now[ $place ][3] )[0];
            $what    = 'an HTML tag or comment would start or stop around ' . $covered . ']. Write a lone < as &lt;.';
        } elseif ( $grown > 0 && ( $edited[ $place + 1 ] ?? null ) === $signatures[ $place ] ) {
            $what = 'it adds ' . $new . $after . '. In text, write [ as &#91; and ] as &#93;.';
        } elseif ( $grown < 0 && ( $signatures[ $place + 1 ] ?? null ) === $edited[ $place ] ) {
            $what = 'it removes ' . $old . $after . '.';
        } elseif ( $old === $new ) {
            $what = $old . ' would ' . self::attributes_change( $was[ $place ][1], $now[ $place ][1] ) . '.';
        } else {
            $what = 'it has ' . $new . ' where the page has ' . $old . $after . '.';
        }
        return 'The edit would change the page\'s shortcodes, not only text or values: ' . $what;
    }

    private static function label( array $entry ): string {
        if ( isset( $entry[3] ) ) {
            return 'the end of the content';
        }
        if ( '' === $entry[2] ) {
            return 'a lone "' . $entry[0] . '"';
        }
        return ( '/' === substr( ltrim( $entry[0], '[' ), 0, 1 ) ? '[/' : '[' ) . $entry[2] . ']';
    }

    private static function attributes_change( string $before, string $after ): string {
        $was     = array_column( self::attributes( $before ), 0 );
        $now     = array_column( self::attributes( $after ), 0 );
        $changes = array();
        foreach ( array( 'lose' => self::without( $was, $now ), 'gain' => self::without( $now, $was ) ) as $verb => $names ) {
            if ( array() !== $names ) {
                $changes[] = $verb . ( '' === $names[0] ? ' a value without a name' : ' attribute "' . $names[0] . '"' );
            }
        }
        return array() === $changes ? 'change its brackets, its closing slash or the order of its attributes' : implode( ' and ', $changes );
    }

    private static function without( array $from, array $other ): array {
        foreach ( $other as $entry ) {
            $found = array_search( $entry, $from, true );
            if ( false !== $found ) {
                unset( $from[ $found ] );
            }
        }
        return array_values( $from );
    }

    private static function attributes( string $atts ): array {
        $atts = (string) preg_replace( "/[\x{00a0}\x{200b}]+/u", ' ', $atts );
        preg_match_all( get_shortcode_atts_regex(), $atts, $matches, PREG_SET_ORDER );
        $list = array();
        foreach ( $matches as $match ) {
            $name = $match[1] . ( $match[3] ?? '' ) . ( $match[5] ?? '' );
            $read = (array) shortcode_parse_atts( $match[0] );
            if ( array() !== $read ) {
                $list[] = array( $name, (string) end( $match ), (string) current( $read ) );
            }
        }
        return $list;
    }

    private static function attributes_problem( string $before, string $after ): ?string {
        if ( $before === $after ) {
            return null;
        }
        if ( substr_count( $after, '\\' ) > substr_count( $before, '\\' ) ) {
            return 'WordPress drops a backslash in an attribute value; leave it out.';
        }
        $was = self::attributes( $before );
        foreach ( self::attributes( $after ) as $place => $attribute ) {
            list( $name, $stored, $read ) = $attribute;
            if ( '' !== $stored && '' === $read && $stored !== $was[ $place ][1] ) {
                return sprintf( 'WordPress reads %s as empty when it holds a "<" that opens no closed HTML tag; write &lt;.', '' === $name ? 'a value without a name' : 'attribute "' . $name . '"' );
            }
        }
        return null;
    }

    private function compare( array $before, array $after, string $prefix, array &$problems ): bool {
        $was = array_filter( $before, array( __CLASS__, 'is_element' ) );
        $now = array_values( array_filter( $after, array( __CLASS__, 'is_element' ) ) );
        if ( array_column( $was, 'tag' ) !== array_column( $now, 'tag' ) ) {
            return false;
        }
        foreach ( array_keys( $was ) as $place => $index ) {
            $address = $prefix . $index;
            foreach ( $this->element_problems( $was[ $index ], $now[ $place ] ) as $problem ) {
                $problems[] = sprintf( 'Element %s (%s): %s', $address, $was[ $index ]['tag'], $problem );
            }
            if ( ! $this->compare( $was[ $index ]['children'], $now[ $place ]['children'], $address . '.', $problems ) ) {
                return false;
            }
        }
        return true;
    }

    private static function is_element( array $item ): bool {
        return Shortcode_Tree::TEXT !== $item['tag'];
    }

    private function element_problems( array $was, array $now ): array {
        $text = self::own_text( $was ) !== self::own_text( $now );
        if ( ! $text && $was['atts_raw'] === $now['atts_raw'] ) {
            return array();
        }
        $tag     = $was['tag'];
        $refusal = $this->adapter->element_refusal( $tag ) ?? $this->adapter->element_access_refusal( $tag );
        if ( null !== $refusal ) {
            return array( $refusal );
        }
        $problems = array();
        if ( $text && $this->adapter->writes_code( $tag ) ) {
            $problems[] = 'WPBakery stores its code encoded, and a text replacement would break it; change it in WPBakery.';
        }
        $specs = array_column( $this->adapter->element_fields( $tag ) ?? array(), null, 'name' );
        foreach ( $was['atts'] as $name => $value ) {
            $new = $now['atts'][ $name ] ?? '';
            if ( $new === $value ) {
                continue;
            }
            $problem = is_int( $name ) ? 'text outside its named attributes would change.' : $this->value_problem( $specs[ $name ] ?? array(), $value, $new );
            if ( null !== $problem ) {
                $problems[] = is_int( $name ) ? $problem : sprintf( 'attribute "%s": %s', $name, $problem );
            }
        }
        return $problems;
    }

    private static function own_text( array $item ): string {
        $text = '';
        $from = 0;
        foreach ( array_filter( $item['children'], array( __CLASS__, 'is_element' ) ) as $child ) {
            $text .= substr( $item['content'], $from, $child['start'] - $item['content_at'] - $from ) . "\0";
            $from  = $child['end'] - $item['content_at'];
        }
        return $text . substr( (string) $item['content'], $from );
    }

    private function value_problem( array $spec, string $before, string $after ): ?string {
        if ( 'code' === ( $spec['kind'] ?? '' ) ) {
            return 'it holds code, which a text replacement does not change; change it in WPBakery.';
        }
        if ( 0 === strpos( $before, '#E-8_' ) || 0 === strpos( $after, '#E-8_' ) ) {
            return 'WPBakery stores this value encoded; change it in WPBakery.';
        }
        $param = $spec['param'] ?? '';
        if ( 'css_editor' === $param ) {
            $this->css_changed = true;
        }
        if ( '' === $after ) {
            return null;
        }
        if ( 'css_editor' === $param ) {
            return false === strpos( $after, '<' ) && self::outside_braces( $before ) === self::outside_braces( $after ) ? null : 'only the values between { and } can change.';
        }
        if ( 'param_group' === $param ) {
            $was = WPBakery_Adapter::parse_group( WPBakery_Adapter::from_safe( $before ) );
            $now = WPBakery_Adapter::parse_group( WPBakery_Adapter::from_safe( $after ) );
            return is_array( $now ) && ( ! is_array( $was ) || self::outline( $was ) === self::outline( $now ) ) && substr_count( $after, '+' ) <= substr_count( $before, '+' ) ? null : 'it holds a list as percent-encoded JSON, which this text would break. Send the replacement percent-encoded (rawurlencode()).';
        }
        if ( in_array( $param, WPBakery_Adapter::LINK_TYPES, true ) || ( '' === $param && 0 === strpos( $before, 'url:' ) ) ) {
            return ! self::is_packed( $before, self::LINK_KEYS ) || self::is_packed( $after, self::LINK_KEYS ) ? null : 'it holds a link as url:…|title:…|target:…|rel:…, each part percent-encoded. Send the replacement percent-encoded (https%3A%2F%2Fexample.com%2F).';
        }
        if ( isset( self::PACKED_KEYS[ $param ] ) ) {
            $keys = self::PACKED_KEYS[ $param ];
            if ( self::is_packed( $before, $keys ) && ! self::is_packed( $after, $keys ) ) {
                return 'it holds parts as key:value|key:value, each value percent-encoded, with the keys ' . implode( ', ', $keys ) . '.';
            }
            if ( 'google_fonts' === $param && self::has_font_style( $before ) && ! self::has_font_style( $after ) ) {
                return 'its font_style needs a name, a weight and a style, percent-encoded (400%20regular%3A400%3Anormal).';
            }
        }
        return null;
    }

    private static function outside_braces( string $css ): string {
        return (string) preg_replace( '/\{[^{}]*\}/', '{}', $css );
    }

    private static function outline( $value ) {
        if ( is_array( $value ) ) {
            return array_map( array( __CLASS__, 'outline' ), $value );
        }
        return ! is_string( $value ) || 0 !== strpos( $value, 'url:' ) || self::is_packed( $value, self::LINK_KEYS );
    }

    private static function has_font_style( string $value ): bool {
        return '' === $value || 1 === preg_match( '/(?:^|\|)font_style:[^|]*%3A(?!%3A)[^|]+%3A[^|]/i', $value );
    }

    private static function is_packed( string $value, array $keys ): bool {
        foreach ( array_filter( explode( '|', $value ), 'strlen' ) as $part ) {
            $pair = explode( ':', $part );
            if ( 2 !== count( $pair ) || ! in_array( $pair[0], $keys, true ) ) {
                return false;
            }
        }
        return true;
    }
}
