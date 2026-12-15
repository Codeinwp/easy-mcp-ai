<?php
namespace Easy_MCP_AI\Tools\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Block_Root_Tag {

    const WHITESPACE = " \t\n\f\r";

    const TEXT_ELEMENTS = array( 'iframe', 'noembed', 'noframes', 'script', 'style', 'textarea', 'title', 'xmp' );

    public static function classes( string $html ): ?array {
        $tag = self::first_tag( $html );
        return null === $tag ? null : self::class_names( $tag );
    }

    public static function with_class( string $html, string $class, string $instead = '' ): ?string {
        $tag = self::first_tag( $html );
        if ( null === $tag ) {
            return null;
        }
        $before  = self::class_names( $tag );
        $classes = array_map(
            static function ( string $name ) use ( $class, $instead ): string {
                return $name === $instead ? $class : $name;
            },
            $before
        );
        if ( ! in_array( $class, $classes, true ) ) {
            $classes[] = $class;
        }
        if ( $classes === $before ) {
            return $html;
        }
        $tag->set_attribute( 'class', implode( ' ', array_unique( $classes ) ) );
        return $tag->get_updated_html();
    }

    private static function first_tag( string $html ): ?\WP_HTML_Tag_Processor {
        $begins = '/^[' . self::WHITESPACE . ']*<(?!(?:' . implode( '|', self::TEXT_ELEMENTS ) . ')[' . self::WHITESPACE . '\/>])[a-z][a-z0-9:-]*[' . self::WHITESPACE . '\/>]/i';
        if ( 1 !== preg_match( $begins, $html ) ) {
            return null;
        }
        $tag = self::read( $html );
        if ( null === $tag ) {
            return null;
        }
        $classes = self::class_names( $tag );
        return array() === $classes || self::writes_back( $html, $classes ) ? $tag : null;
    }

    private static function read( string $html ): ?\WP_HTML_Tag_Processor {
        $tag = new \WP_HTML_Tag_Processor( $html );
        try {
            return $tag->next_tag() ? $tag : null;
        } catch ( \Throwable $error ) {
            return null;
        }
    }

    private static function writes_back( string $html, array $classes ): bool {
        $classes[] = 'added';
        $written   = new \WP_HTML_Tag_Processor( $html );
        $written->next_tag();
        $written->set_attribute( 'class', implode( ' ', $classes ) );
        $read = self::read( $written->get_updated_html() );
        return null !== $read && self::class_names( $read ) === $classes;
    }

    private static function class_names( \WP_HTML_Tag_Processor $tag ): array {
        $value = $tag->get_attribute( 'class' );
        return is_string( $value ) ? preg_split( '/[' . self::WHITESPACE . ']+/', $value, -1, PREG_SPLIT_NO_EMPTY ) : array();
    }
}
