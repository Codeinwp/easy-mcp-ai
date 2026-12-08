<?php
namespace Easy_MCP_AI\Tools\SEO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Refusal_Text;

class Aioseo_Search_Appearance {

	const OPTION = 'aioseo_options_dynamic';

	const ROUTE_OPTIONS = array( 'aioseo_options', 'aioseo_options_localized', self::OPTION, 'aioseo_options_dynamic_localized' );

	const FIELDS = array(
		'show_in_search'     => array( 'path' => array( 'show' ), 'kind' => 'bool' ),
		'title'              => array( 'path' => array( 'title' ), 'kind' => 'text' ),
		'description'        => array( 'path' => array( 'metaDescription' ), 'kind' => 'text' ),
		'schema_type'        => array( 'path' => array( 'schemaType' ), 'kind' => 'schema_type' ),
		'web_page_type'      => array( 'path' => array( 'webPageType' ), 'kind' => 'web_page_type' ),
		'article_type'       => array( 'path' => array( 'articleType' ), 'kind' => 'article_type' ),
		'use_default_robots' => array( 'path' => array( 'advanced', 'robotsMeta', 'default' ), 'kind' => 'bool' ),
		'noindex'            => array( 'path' => array( 'advanced', 'robotsMeta', 'noindex' ), 'kind' => 'robots_bool' ),
		'nofollow'           => array( 'path' => array( 'advanced', 'robotsMeta', 'nofollow' ), 'kind' => 'robots_bool' ),
		'noarchive'          => array( 'path' => array( 'advanced', 'robotsMeta', 'noarchive' ), 'kind' => 'robots_bool' ),
		'nosnippet'          => array( 'path' => array( 'advanced', 'robotsMeta', 'nosnippet' ), 'kind' => 'robots_bool' ),
		'noimageindex'       => array( 'path' => array( 'advanced', 'robotsMeta', 'noimageindex' ), 'kind' => 'robots_bool' ),
		'notranslate'        => array( 'path' => array( 'advanced', 'robotsMeta', 'notranslate' ), 'kind' => 'robots_bool' ),
		'max_snippet'        => array( 'path' => array( 'advanced', 'robotsMeta', 'maxSnippet' ), 'kind' => 'robots_int' ),
		'max_video_preview'  => array( 'path' => array( 'advanced', 'robotsMeta', 'maxVideoPreview' ), 'kind' => 'robots_int' ),
		'max_image_preview'  => array( 'path' => array( 'advanced', 'robotsMeta', 'maxImagePreview' ), 'kind' => 'robots_image' ),
	);

	const ROBOTS_DEFAULTS = array(
		'noindex'           => false,
		'nofollow'          => false,
		'noarchive'         => false,
		'nosnippet'         => false,
		'noimageindex'      => false,
		'notranslate'       => false,
		'max_snippet'       => -1,
		'max_video_preview' => -1,
		'max_image_preview' => 'large',
	);

	const SCHEMA_TYPES = array( 'none', 'Article', 'WebPage' );

	const PRO_SCHEMA_TYPES = array( 'Book', 'Car', 'Course', 'Dataset', 'Event', 'FAQPage', 'FactCheck', 'HowTo', 'JobPosting', 'Movie', 'Music', 'Person', 'Product', 'ProductReview', 'Recipe', 'Service', 'SoftwareApplication', 'Video' );

	const ARTICLE_TYPES = array( 'Article', 'BlogPosting', 'NewsArticle' );

	const WEB_PAGE_TYPES = array( 'WebPage', 'AboutPage', 'CheckoutPage', 'CollectionPage', 'ContactPage', 'ItemPage', 'MedicalWebPage', 'ProfilePage', 'RealEstateListing', 'SearchResultsPage' );

	const IMAGE_PREVIEWS = array( 'large', 'standard', 'none' );

	public static function require_access( string $doing ): object {
		$aioseo = function_exists( 'aioseo' ) ? aioseo() : null;
		if ( ! is_object( $aioseo ) || ! isset( $aioseo->dynamicOptions ) ) {
			throw new \RuntimeException( 'All in One SEO (AIOSEO) is not active on this site. Install and activate it to use this tool.' );
		}
		$access = $aioseo->access ?? null;
		if ( ! is_object( $access ) || ! is_callable( array( $access, 'hasAccess' ) ) || ! $access->hasAccess( 'aioseo_search_appearance_settings' ) ) {
			throw new \RuntimeException( sprintf( 'AIOSEO does not let this user %s its Search Appearance settings: the free plugin allows administrators only; AIOSEO Pro also allows a role given Search Appearance access under AIOSEO › Settings › Access Control.', $doing ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		return $aioseo;
	}

	public static function stored_post_types( object $aioseo ): array {
		$view   = $aioseo->dynamicOptions->searchAppearance->postTypes->all();
		$stored = self::stored_option()['searchAppearance']['postTypes'] ?? array();
		$out    = array();
		foreach ( is_array( $view ) ? $view : array() as $key => $settings ) {
			$out[ (string) $key ] = array_replace_recursive(
				is_array( $settings ) ? $settings : array(),
				isset( $stored[ $key ] ) && is_array( $stored[ $key ] ) ? $stored[ $key ] : array()
			);
		}
		return $out;
	}

	public static function stored_option(): array {
		self::forget_cached_option();
		$raw     = get_option( self::OPTION );
		$decoded = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
		return is_array( $decoded ) ? $decoded : array();
	}

	public static function forget_cached_option(): void {
		wp_cache_delete( 'alloptions', 'options' );
		foreach ( self::ROUTE_OPTIONS as $option ) {
			wp_cache_delete( $option, 'options' );
		}
	}

	public static function storage_key( string $post_type ): string {
		return 'type' === $post_type ? '_aioseo_type' : $post_type;
	}

	public static function post_type_of( string $key ): string {
		return '_aioseo_type' === $key ? 'type' : $key;
	}

	public static function checked_post_type( $post_type, array $post_types ): string {
		$names = array_map( array( self::class, 'post_type_of' ), array_map( 'strval', array_keys( $post_types ) ) );
		if ( ! is_string( $post_type ) || '' === $post_type ) {
			throw new \InvalidArgumentException( 'post_type must be the name of a post type, e.g. post or page. Nothing was changed.' );
		}
		if ( ! isset( $post_types[ self::storage_key( $post_type ) ] ) ) {
			$list  = implode( ', ', $names );
			$whole = sprintf( 'AIOSEO has no search appearance settings for post type "%1$s". It has them for: %2$s. Nothing was changed.', $post_type, $list );
			if ( Refusal_Text::fits( $whole ) ) {
				throw new Detailed_Tool_Error( $whole ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
			throw new Detailed_Tool_Error( // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				Refusal_Text::fit( 'AIOSEO has no search appearance settings for post type "%1$s" (the ones it has are listed below). Nothing was changed.', array( $post_type ), 0 ),
				'Post types AIOSEO has search appearance settings for: ' . $list . '.'
			);
		}
		return self::storage_key( $post_type );
	}

	public static function values( array $settings ): array {
		$out = array();
		foreach ( self::FIELDS as $field => $definition ) {
			$value = $settings;
			foreach ( $definition['path'] as $step ) {
				$value = is_array( $value ) && array_key_exists( $step, $value ) ? $value[ $step ] : null;
			}
			$out[ $field ] = self::typed( $definition['kind'], $value );
		}
		return $out;
	}

	private static function typed( string $kind, $value ) {
		switch ( $kind ) {
			case 'bool':
			case 'robots_bool':
				return (bool) $value;
			case 'robots_int':
				return is_numeric( $value ) ? (int) $value : -1;
		}
		return is_scalar( $value ) ? (string) $value : '';
	}

	public static function schema_types( object $aioseo ): array {
		$types = self::SCHEMA_TYPES;
		if ( empty( $aioseo->pro ) ) {
			return $types;
		}
		foreach ( self::PRO_SCHEMA_TYPES as $type ) {
			if ( self::graph_exists( $aioseo, $type ) ) {
				$types[] = $type;
			}
		}
		return $types;
	}

	private static function graph_exists( object $aioseo, string $type ): bool {
		$schema = $aioseo->schema ?? null;
		if ( ! is_object( $schema ) || ! method_exists( $schema, 'getGraphNamespace' ) ) {
			return false;
		}
		try {
			$method = new \ReflectionMethod( $schema, 'getGraphNamespace' );
			if ( PHP_VERSION_ID < 80100 ) {
				$method->setAccessible( true );
			}
			return '' !== (string) $method->invoke( $schema, $type );
		} catch ( \ReflectionException $e ) {
			return false;
		}
	}
}
