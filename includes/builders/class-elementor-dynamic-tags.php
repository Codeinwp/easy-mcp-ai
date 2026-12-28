<?php
namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Elementor_Dynamic_Tags {

    const VENDOR = 'ElementorPro\\';

    const WRITABLE = array(
        'archive-description',
        'archive-meta',
        'archive-title',
        'archive-url',
        'author-info',
        'author-meta',
        'author-name',
        'author-profile-picture',
        'author-url',
        'comments-number',
        'comments-url',
        'contact-url',
        'current-date-time',
        'featured-image-data',
        'internal-url',
        'lightbox',
        'off-canvas',
        'page-title',
        'popup',
        'post-custom-field',
        'post-date',
        'post-excerpt',
        'post-featured-image',
        'post-gallery',
        'post-id',
        'post-terms',
        'post-time',
        'post-title',
        'post-url',
        'reload-page',
        'site-logo',
        'site-tagline',
        'site-title',
        'site-url',
        'user-info',
        'user-profile-picture',
        'woocommerce-add-to-cart',
        'woocommerce-category-image-tag',
        'woocommerce-product-content-tag',
        'woocommerce-product-gallery-tag',
        'woocommerce-product-image-tag',
        'woocommerce-product-price-tag',
        'woocommerce-product-rating-tag',
        'woocommerce-product-sale-tag',
        'woocommerce-product-short-description-tag',
        'woocommerce-product-sku-tag',
        'woocommerce-product-stock-tag',
        'woocommerce-product-terms-tag',
        'woocommerce-product-title-tag',
    );

    const META_TAGS = array( 'post-custom-field', 'author-meta', 'archive-meta', 'user-info' );

    public static function text( string $id, string $name, array $settings ): string {
        $json = array() === $settings ? '{}' : (string) wp_json_encode( $settings );
        return sprintf( '[elementor-tag id="%s" name="%s" settings="%s"]', $id, $name, rawurlencode( $json ) );
    }

    public static function read( $text ): ?array {
        if ( ! is_string( $text )
            || 1 !== preg_match( '/id="(.*?(?="))"/', $text )
            || 1 !== preg_match( '/name="(.*?(?="))"/', $text, $name )
            || 1 !== preg_match( '/settings="(.*?(?="]))/', $text, $encoded ) ) {
            return null;
        }
        $settings = json_decode( urldecode( $encoded[1] ), true );
        return is_array( $settings ) && array() !== $settings
            ? array(
                'tag'      => $name[1],
                'settings' => $settings,
            )
            : array( 'tag' => $name[1] );
    }

    public static function bound( array $settings ): array {
        $tags = array();
        foreach ( isset( $settings[ Elementor_Editor::DYNAMIC_KEY ] ) && is_array( $settings[ Elementor_Editor::DYNAMIC_KEY ] ) ? $settings[ Elementor_Editor::DYNAMIC_KEY ] : array() as $field => $text ) {
            $tag = self::read( $text );
            if ( null !== $tag ) {
                $tags[ (string) $field ] = $tag;
            }
        }
        return $tags;
    }

    public static function same( ?array $one, ?array $other ): bool {
        return self::by_name( $one ) === self::by_name( $other );
    }

    private static function by_name( $value ) {
        if ( ! is_array( $value ) ) {
            return $value;
        }
        $value = array_map( array( __CLASS__, 'by_name' ), $value );
        ksort( $value, SORT_STRING );
        return $value;
    }

    public static function refusal( string $name, string $class, bool $administrator ): ?string {
        if ( ! in_array( $name, self::WRITABLE, true ) || 0 !== strpos( ltrim( $class, '\\' ), self::VENDOR ) ) {
            return sprintf( 'dynamic tag "%s" is not one this tool sets: it sets Elementor Pro\'s own tags, without "shortcode" and "request-arg". Set it in Elementor.', $name );
        }
        if ( in_array( $name, self::META_TAGS, true ) && ! $administrator ) {
            return sprintf( 'dynamic tag "%s" prints a stored value by a key its settings name, so only an administrator sets it here.', $name );
        }
        return null;
    }
}
