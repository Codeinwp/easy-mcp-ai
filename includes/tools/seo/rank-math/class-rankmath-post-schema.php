<?php
namespace Easy_MCP_AI\Tools\SEO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Refusal_Text;

final class Rankmath_Post_Schema {

	const FAMILIES = array(
		'Article'             => array(
			'slug'     => 'article',
			'types'    => Rankmath_Site_Settings::ARTICLE_TYPES,
			'defaults' => array(
				'headline'       => '%seo_title%',
				'description'    => '%seo_description%',
				'keywords'       => '%keywords%',
				'author'         => array( '@type' => 'Person', 'name' => '%name%' ),
				'datePublished'  => '%date(Y-m-d\TH:i:sP)%',
				'dateModified'   => '%modified(Y-m-d\TH:i:sP)%',
				'image'          => self::POST_IMAGE,
				'articleSection' => '%primary_taxonomy_terms%',
			),
			'required' => array(),
			'fields'   => array(),
		),
		'Book'                => array(
			'slug'     => 'book',
			'types'    => array( 'Book' ),
			'defaults' => array( 'name' => '%seo_title%', 'image' => self::POST_IMAGE ),
			'required' => array( 'url' ),
			'fields'   => array( 'author', 'hasPart', 'review' ),
		),
		'Course'              => array(
			'slug'     => 'course',
			'types'    => array( 'Course' ),
			'defaults' => self::NAMED,
			'required' => array(),
			'fields'   => array( 'provider', 'hasCourseInstance', 'offers', 'review' ),
		),
		'Event'               => array(
			'slug'     => 'event',
			'types'    => array( 'Event', 'BusinessEvent', 'ChildrensEvent', 'ComedyEvent', 'DanceEvent', 'DeliveryEvent', 'EducationEvent', 'ExhibitionEvent', 'Festival', 'FoodEvent', 'LiteraryEvent', 'MusicEvent', 'PublicationEvent', 'SaleEvent', 'ScreeningEvent', 'SocialEvent', 'SportsEvent', 'TheaterEvent', 'VisualArtsEvent' ),
			'defaults' => self::NAMED + array( 'eventStatus' => 'EventScheduled', 'eventAttendanceMode' => 'OfflineEventAttendanceMode' ),
			'required' => array( 'startDate' ),
			'fields'   => array( 'endDate', 'location', 'performer', 'offers', 'review' ),
		),
		'JobPosting'          => array(
			'slug'     => 'jobposting',
			'types'    => array( 'JobPosting' ),
			'defaults' => array(
				'title'              => '%seo_title%',
				'description'        => '%seo_description%',
				'datePosted'         => '%date(Y-m-d)%',
				'hiringOrganization' => array( '@type' => 'Organization', 'name' => '%org_name%', 'sameAs' => '%org_url%', 'logo' => '%org_logo%' ),
				'image'              => self::POST_IMAGE,
			),
			'required' => array(),
			'fields'   => array( 'baseSalary', 'validThrough', 'employmentType', 'id', 'jobLocation' ),
		),
		'Music'               => array(
			'slug'     => 'music',
			'types'    => array( 'MusicGroup', 'MusicAlbum' ),
			'defaults' => self::NAMED + array( 'url' => '%url%' ),
			'required' => array(),
			'fields'   => array(),
		),
		'Person'              => array(
			'slug'     => 'person',
			'types'    => array( 'Person' ),
			'defaults' => array( 'name' => '%seo_title%', 'description' => '%seo_description%' ),
			'required' => array(),
			'fields'   => array( 'email', 'address', 'gender', 'jobTitle' ),
		),
		'Product'             => array(
			'slug'     => 'product',
			'types'    => array( 'Product' ),
			'defaults' => self::NAMED,
			'required' => array(),
			'fields'   => array( 'sku', 'brand', 'gtin8', 'mpn', 'isbn', 'offers', 'review' ),
		),
		'Recipe'              => array(
			'slug'     => 'recipe',
			'types'    => array( 'Recipe' ),
			'defaults' => self::NAMED + array(
				'datePublished' => '%date(Y-m-d\TH:i:sP)%',
				'author'        => array( '@type' => 'Person', 'name' => '%name%' ),
			),
			'required' => array(),
			'fields'   => array( 'prepTime', 'cookTime', 'totalTime', 'recipeCategory', 'recipeCuisine', 'keywords', 'recipeYield', 'nutrition', 'recipeIngredient', 'recipeInstructions', 'video', 'review' ),
		),
		'Restaurant'          => array(
			'slug'     => 'restaurant',
			'types'    => array( 'Restaurant' ),
			'defaults' => self::NAMED,
			'required' => array(),
			'fields'   => array( 'telephone', 'priceRange', 'address', 'geo', 'openingHoursSpecification', 'servesCuisine', 'hasMenu' ),
		),
		'Service'             => array(
			'slug'     => 'service',
			'types'    => array( 'Service' ),
			'defaults' => self::NAMED,
			'required' => array(),
			'fields'   => array( 'serviceType', 'offers' ),
		),
		'SoftwareApplication' => array(
			'slug'     => 'software',
			'types'    => array( 'SoftwareApplication' ),
			'defaults' => self::NAMED,
			'required' => array(),
			'fields'   => array( 'operatingSystem', 'applicationCategory', 'offers', 'review' ),
		),
		'VideoObject'         => array(
			'slug'     => 'video',
			'types'    => array( 'VideoObject' ),
			'defaults' => array(
				'name'         => '%seo_title%',
				'description'  => '%seo_description%',
				'uploadDate'   => '%date(Y-m-d\TH:i:sP)%',
				'thumbnailUrl' => '%post_thumbnail%',
			),
			'required' => array(),
			'fields'   => array( 'embedUrl', 'contentUrl', 'duration' ),
		),
	);

	const POST_IMAGE = array( '@type' => 'ImageObject', 'url' => '%post_thumbnail%' );

	const NAMED = array(
		'name'        => '%seo_title%',
		'description' => '%seo_description%',
		'image'       => self::POST_IMAGE,
	);

	const SHOP_TYPES = array(
		'WooCommerceProduct' => array( 'post_type' => 'product', 'class' => 'WooCommerce' ),
		'EDDProduct'         => array( 'post_type' => 'download', 'class' => 'Easy_Digital_Downloads' ),
	);

	const GROUPS = array(
		'address'                   => array( 'PostalAddress', array( 'streetAddress', 'addressLocality', 'addressRegion', 'postalCode', 'addressCountry' ) ),
		'author'                    => array( 'Person', array( 'name' ) ),
		'baseSalary'                => array( 'MonetaryAmount', array( 'currency', 'value' ) ),
		'baseSalary.value'          => array( 'QuantitativeValue', array( 'value', 'unitText' ) ),
		'brand'                     => array( 'Brand', array( 'name' ) ),
		'courseSchedule'            => array( 'Schedule', array( 'duration', 'repeatCount', 'repeatFrequency', 'startDate', 'endDate' ) ),
		'geo'                       => array( 'GeoCoordinates', array( 'latitude', 'longitude' ) ),
		'hasCourseInstance'         => array( 'CourseInstance', array( 'courseMode', 'courseWorkload', 'courseSchedule' ) ),
		'hasPart'                   => array( 'Book', array( 'name', 'bookEdition', 'isbn', 'url', 'author', 'datePublished', 'bookFormat' ) ),
		'hiringOrganization'        => array( 'Organization', array( 'name', 'sameAs', 'logo' ) ),
		'image'                     => array( 'ImageObject', array( 'url' ) ),
		'itemListElement'           => array( 'HowToStep', array( 'text' ) ),
		'jobLocation'               => array( 'Place', array( 'name', 'url', 'address' ) ),
		'location'                  => array( 'Place', array( 'name', 'url', 'address' ) ),
		'nutrition'                 => array( 'NutritionInformation', array( 'calories' ) ),
		'offers'                    => array( 'Offer', array( 'name', 'category', 'url', 'price', 'priceCurrency', 'availability', 'validFrom', 'priceValidUntil', 'inventoryLevel' ) ),
		'openingHoursSpecification' => array( 'OpeningHoursSpecification', array( 'dayOfWeek', 'opens', 'closes' ) ),
		'performer'                 => array( 'Person', array( 'name', 'sameAs' ) ),
		'provider'                  => array( 'Organization', array( 'name', 'sameAs' ) ),
		'recipeInstructions'        => array( 'HowToSection', array( 'name', 'itemListElement' ) ),
		'review'                    => array( 'Review', array( 'datePublished', 'dateModified', 'author', 'reviewRating' ) ),
		'reviewRating'              => array( 'Rating', array( 'ratingValue', 'worstRating', 'bestRating' ) ),
		'video'                     => array( 'VideoObject', array( 'name', 'description', 'embedUrl', 'contentUrl', 'thumbnailUrl', 'duration', 'uploadDate' ) ),
	);

	const REPEATED_GROUPS = array( 'hasPart', 'location', 'recipeInstructions', 'itemListElement' );

	const TEXT_LISTS = array( 'recipeIngredient', 'servesCuisine', 'dayOfWeek', 'employmentType' );

	const CHOICES = array(
		'eventStatus'         => array( 'EventScheduled', 'EventCancelled', 'EventPostponed', 'EventRescheduled', 'EventMovedOnline' ),
		'eventAttendanceMode' => array( 'OfflineEventAttendanceMode', 'OnlineEventAttendanceMode', 'MixedEventAttendanceMode' ),
		'courseMode'          => array( 'Online', 'Onsite', 'Blended' ),
		'repeatFrequency'     => array( 'Daily', 'Weekly', 'Monthly', 'Yearly' ),
		'availability'        => array( 'InStock', 'SoldOut', 'PreOrder' ),
		'unitText'            => array( 'YEAR', 'MONTH', 'WEEK', 'DAY', 'HOUR' ),
		'employmentType'      => array( 'FULL_TIME', 'PART_TIME', 'CONTRACTOR', 'TEMPORARY', 'INTERN', 'VOLUNTEER', 'PER_DIEM', 'OTHER' ),
		'bookFormat'          => array( 'https://schema.org/EBook', 'https://schema.org/Hardcover', 'https://schema.org/Paperback', 'https://schema.org/AudioBook' ),
		'dayOfWeek'           => array( 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday' ),
	);

	const DATES = array( 'startDate', 'endDate', 'datePublished', 'dateModified', 'datePosted', 'validThrough', 'uploadDate', 'validFrom', 'priceValidUntil' );

	const VARIABLE = '/%(?:[a-z0-9_-]+\([^)]*\)|[^\s]+)%/iu';

	const LOCATION_TYPES = array(
		'OfflineEventAttendanceMode' => array( 'Place' ),
		'OnlineEventAttendanceMode'  => array( 'VirtualLocation' ),
		'MixedEventAttendanceMode'   => array( 'Place', 'VirtualLocation' ),
	);

	const RESERVED = array( '@type', '@context', '@id', '@graph', 'metadata', 'isPrimary', 'isCustom' );

	public static function why_unavailable( string $post_type ): string {
		if ( \Easy_MCP_AI\Tools\Integration_State::rank_math_unloaded() || ! class_exists( '\\RankMath\\Schema\\DB' ) ) {
			return 'This version of Rank Math has no schema storage this tool can read.';
		}
		if ( \Easy_MCP_AI\Tools\Integration_State::rank_math_setup_unfinished() ) {
			return 'Rank Math\'s setup is not finished, so it prints no schema.';
		}
		if ( ! \RankMath\Helper::is_module_active( 'rich-snippet' ) ) {
			return 'Rank Math\'s Schema (Structured Data) module is off, so it prints no schema. Switch it on under Rank Math › Dashboard › Modules in wp-admin.';
		}
		if ( ! in_array( $post_type, (array) \RankMath\Helper::get_accessible_post_types(), true ) ) {
			return sprintf( 'Rank Math does not cover the post type %s.', $post_type );
		}
		if ( ! current_user_can( 'rank_math_onpage_snippet' ) ) {
			return 'This account lacks Rank Math\'s Schema capability (rank_math_onpage_snippet), given under Rank Math › Role Manager.';
		}
		return '';
	}

	public static function stored( int $post_id ): array {
		$out = array();
		foreach ( (array) \RankMath\Schema\DB::get_schemas( $post_id, 'postmeta', true ) as $id => $schema ) {
			if ( is_array( $schema ) ) {
				$out[ (int) str_replace( 'schema-', '', (string) $id ) ] = $schema;
			}
		}
		return $out;
	}

	public static function state( int $post_id ): array {
		$schemas = array();
		foreach ( self::stored( $post_id ) as $id => $schema ) {
			$schemas[] = array(
				'id'         => $id,
				'type'       => self::type_of( $schema ),
				'properties' => (object) self::properties_of( $schema ),
			);
		}
		if ( $schemas || metadata_exists( 'post', $post_id, 'rank_math_rich_snippet' ) ) {
			return array(
				'source'  => 'post',
				'types'   => array_column( $schemas, 'type' ),
				'schemas' => $schemas,
			);
		}
		$default = \RankMath\Helper::get_default_schema_type( $post_id, true );
		return array(
			'source'  => 'default',
			'types'   => $default ? array( (string) $default ) : array(),
			'schemas' => array(),
		);
	}

	public static function type_of( array $schema ): string {
		return implode( ', ', array_map( 'strval', (array) ( $schema['@type'] ?? '' ) ) );
	}

	public static function properties_of( array $schema ): array {
		return array_diff_key( $schema, array_flip( self::RESERVED ) );
	}

	public static function types(): array {
		return array_merge( array_merge( ...array_values( array_column( self::FAMILIES, 'types' ) ) ), array_keys( self::SHOP_TYPES ) );
	}

	public static function family_of( string $type ): string {
		foreach ( self::FAMILIES as $family => $definition ) {
			if ( in_array( $type, $definition['types'], true ) ) {
				return $family;
			}
		}
		return '';
	}

	public static function defaults( string $family, string $post_type ): array {
		$defaults = self::FAMILIES[ $family ]['defaults'];
		if ( \RankMath\Helper::get_settings( "titles.pt_{$post_type}_default_rich_snippet" ) !== self::FAMILIES[ $family ]['slug'] ) {
			return $defaults;
		}
		$templates = array(
			(string) array_key_first( $defaults ) => 'default_snippet_name',
			'description'                         => 'default_snippet_desc',
		);
		foreach ( $templates as $field => $setting ) {
			$template = \RankMath\Helper::get_settings( "titles.pt_{$post_type}_{$setting}" );
			if ( isset( $defaults[ $field ] ) && is_string( $template ) && '' !== $template ) {
				$defaults[ $field ] = $template;
			}
		}
		return $defaults;
	}

	public static function unknown_fields( string $family, array $properties ): array {
		return array_values( array_unique( self::fields_outside( self::fields_of( $family ), $properties, '', '' ) ) );
	}

	private static function fields_outside( array $form, array $fields, string $parent, string $path ): array {
		$out = array();
		foreach ( $fields as $name => $value ) {
			$name = (string) $name;
			if ( '@type' === $name ) {
				continue;
			}
			if ( ! in_array( $name, $form, true ) ) {
				$out[] = $path . $name;
				continue;
			}
			$group = self::group( $name, $parent );
			if ( null === $group || ! is_array( $value ) ) {
				continue;
			}
			foreach ( self::is_list( $value ) ? $value : array( $value ) as $item ) {
				$out = array_merge( $out, self::fields_outside( $group[1], (array) $item, $name, $path . $name . '.' ) );
			}
		}
		return $out;
	}

	public static function fields_of( string $family ): array {
		$definition = self::FAMILIES[ $family ];
		return array_merge( array_keys( $definition['defaults'] ), $definition['required'], $definition['fields'] );
	}

	public static function shaped( $properties ): array {
		if ( ! is_array( $properties ) || ( array() !== $properties && self::is_list( $properties ) ) ) {
			throw self::refusal( 'properties must be an object of schema.org properties, such as { "name": "…" }.' );
		}
		$reserved = array_intersect( array_map( 'strval', array_keys( $properties ) ), self::RESERVED );
		if ( $reserved ) {
			throw self::refusal( sprintf( 'properties cannot hold %s: schema_type sets the type and Rank Math keeps the rest.', implode( ', ', $reserved ) ) );
		}
		$out = array();
		foreach ( $properties as $name => $value ) {
			$out[ $name ] = self::shaped_value( (string) $name, '', 'properties.' . $name, $value );
		}
		return $out;
	}

	private static function shaped_value( string $name, string $parent, string $path, $value ) {
		if ( ! preg_match( '/^(?:@?[A-Za-z][\w:-]*|\d+)\z/', $name ) ) {
			throw self::refusal( sprintf( '%s is not a schema.org property name.', $path ) );
		}
		if ( null === $value || array() === $value || ( is_string( $value ) && '' === trim( $value ) ) ) {
			return '';
		}
		$group = self::group( $name, $parent );
		if ( null !== $group ) {
			return self::shaped_group( $name, $group, $path, $value );
		}
		if ( in_array( $name, self::TEXT_LISTS, true ) ) {
			$items = (array) $value;
			if ( ! self::is_list( $items ) || array_filter( $items, 'is_array' ) ) {
				throw self::refusal( sprintf( '%s must be a list of texts.', $path ) );
			}
			return array_map(
				static function ( $item ) use ( $name, $path ): string {
					return self::shaped_text( $name, $path, $item );
				},
				$items
			);
		}
		if ( ! is_array( $value ) ) {
			return self::shaped_text( $name, $path, $value );
		}
		if ( self::is_text_field( $name, $parent ) ) {
			throw self::refusal( sprintf( '%s must be text.', $path ) );
		}
		$out = array();
		foreach ( $value as $key => $item ) {
			$out[ $key ] = self::shaped_value( (string) $key, $name, $path . '.' . $key, $item );
		}
		return $out;
	}

	private static function shaped_group( string $name, array $group, string $path, $value ) {
		if ( 'recipeInstructions' === $name && is_scalar( $value ) ) {
			return self::shaped_text( $name, $path, $value );
		}
		$repeated = in_array( $name, self::REPEATED_GROUPS, true );
		if ( is_array( $value ) && self::is_list( $value ) && $repeated ) {
			$items = $value;
		} else {
			$items = array( $value );
		}
		$out = array();
		foreach ( $items as $i => $item ) {
			if ( ! is_array( $item ) || self::is_list( $item ) ) {
				throw self::refusal(
					sprintf(
						'%s must be an object { %s }%s%s, as Rank Math\'s editor stores it.',
						$path,
						implode( ', ', $group[1] ),
						$repeated ? ' or a list of them' : '',
						'recipeInstructions' === $name ? ' (itemListElement a list of { text }), or one text' : ''
					)
				);
			}
			$out[ $i ] = array();
			foreach ( $item as $key => $sub ) {
				$out[ $i ][ $key ] = self::shaped_value( (string) $key, $name, $path . '.' . $key, $sub );
			}
			if ( 'recipeInstructions' === $name && empty( $out[ $i ]['itemListElement'] ) ) {
				throw self::refusal( sprintf( '%s: each section needs itemListElement, a list of { text }; or send the instructions as one text.', $path ) );
			}
		}
		return $items === $value ? $out : $out[0];
	}

	private static function shaped_text( string $name, string $path, $value ): string {
		$text = is_bool( $value ) ? ( $value ? 'true' : 'false' ) : trim( (string) $value );
		if ( isset( self::CHOICES[ $name ] ) && ! in_array( $text, self::CHOICES[ $name ], true ) ) {
			throw self::refusal( sprintf( '%s must be one of: %s.', $path, implode( ', ', self::CHOICES[ $name ] ) ) );
		}
		if ( in_array( $name, self::DATES, true ) && ! preg_match( self::VARIABLE, $text ) && false === strtotime( $text ) ) {
			throw self::refusal( sprintf( '%s must be a date such as 2027-01-31 or 2027-01-31T19:00:00+02:00.', $path ) );
		}
		return $text;
	}

	public static function merged( array $stored, array $sent ): array {
		foreach ( $sent as $name => $value ) {
			if ( ! isset( $stored[ $name ] ) && array() === self::completed( array( $name => $value ) ) ) {
				continue;
			}
			$both = is_array( $value ) && ! self::is_list( $value ) && isset( $stored[ $name ] ) && is_array( $stored[ $name ] ) && ! self::is_list( $stored[ $name ] );
			$stored[ $name ] = $both && 'location' !== $name ? self::merged( $stored[ $name ], $value ) : $value;
		}
		return $stored;
	}

	public static function completed( array $node, string $parent = '' ): array {
		$is_list = self::is_list( $node );
		$out     = array();
		foreach ( $node as $name => $value ) {
			if ( is_array( $value ) ) {
				$field     = $is_list ? $parent : (string) $name;
				$only_type = array( '@type' ) === array_keys( $value ) && '' !== $value['@type'];
				$value     = self::completed( $value, $field );
				$group     = self::group( $field, $is_list ? '' : $parent );
				if ( null !== $group && ! self::is_list( $value ) && ! isset( $value['@type'] ) ) {
					$value = array( '@type' => $group[0] ) + $value;
				}
				if ( ! $only_type && array() === array_diff_key( $value, array( '@type' => 0 ) ) ) {
					continue;
				}
			} elseif ( '' === $value || null === $value ) {
				continue;
			}
			$out[ $name ] = $value;
		}
		return $is_list ? array_values( $out ) : $out;
	}

	public static function refusal( string $reason ): \InvalidArgumentException {
		$whole = $reason . ' Nothing was changed.';
		if ( Refusal_Text::fits( $whole ) ) {
			return new \InvalidArgumentException( $whole ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		return new Detailed_Tool_Error( Refusal_Text::fit( '%s Nothing was changed; the whole reason is below.', array( $reason ) ), $reason ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
	}

	private static function group( string $name, string $parent ): ?array {
		return self::GROUPS[ $parent . '.' . $name ] ?? self::GROUPS[ $name ] ?? null;
	}

	private static function is_text_field( string $name, string $parent ): bool {
		if ( '' !== $parent ) {
			return '@type' === $name || in_array( $name, self::GROUPS[ $parent ][1] ?? array(), true );
		}
		foreach ( array_keys( self::FAMILIES ) as $family ) {
			if ( in_array( $name, self::fields_of( $family ), true ) ) {
				return true;
			}
		}
		return false;
	}

	private static function is_list( array $value ): bool {
		return array_values( $value ) === $value;
	}
}
