<?php
namespace Easy_MCP_AI\Tools\SEO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Easy_MCP_AI\Tools\Base_Tool;

class Rankmath_Update_Post_Schema extends Base_Tool {

	use Rank_Math_Setup;

	const SCHEMAS_ROUTE = '/rankmath/v1/updateSchemas';

	const META_ROUTE = '/rankmath/v1/updateMeta';

	public function get_name() {
		return 'wp_rm_update_post_schema';
	}

	public function get_description() {
		return 'Sets the schema (structured data) Rank Math SEO prints for one post, as the Schema tab of Rank Math\'s editor saves it. schema_type is the type to print (Article, Service, Product, Recipe, Event, JobPosting, …), "none" for no schema, or "default" for the post type\'s default. properties are that type\'s schema.org fields. While the post already has a schema of the same kind, only the fields sent change: objects such as offers are merged, lists are replaced, and "" removes a field or puts Rank Math\'s default back. Another type replaces the stored schema; fields left out then get Rank Math\'s editor defaults, such as %seo_title% for the headline. Rank Math variables (%title%, %excerpt%, %customfield(name)%) are kept and filled in when the page is printed. A value the type\'s form would not take is refused and nothing is changed. A post holding several schemas (Rank Math PRO) is refused a type; "none" and "default" remove them all. Returns { post_id, changed, schema, removed, stored_differently, warnings }: changed is false when the post already had it; schema is what is stored now, { source, types, schemas }, where source "default" means the post type\'s default applies and empty types means nothing is printed; removed holds the schemas this call deleted; stored_differently lists fields not stored as sent (Rank Math\'s sanitiser strips HTML, collapses whitespace, writes & as &amp; and drops % plus two digits). Needs Rank Math\'s Schema module on and its rank_math_onpage_snippet capability.';
	}

	public function get_category() {
		return 'rank-math';
	}

	public function get_required_capability() {
		return 'edit_posts';
	}

	public function get_annotations() {
		return array(
			'title'           => $this->get_title(),
			'readOnlyHint'    => false,
			'destructiveHint' => false,
			'openWorldHint'   => false,
		);
	}

	public function get_input_schema() {
		return array(
			'type'       => 'object',
			'properties' => array(
				'post_id'     => array(
					'type'        => 'integer',
					'description' => 'The ID of the post.',
				),
				'schema_type' => array(
					'type'        => 'string',
					'enum'        => array_merge( array( 'none', 'default' ), Rankmath_Post_Schema::types() ),
					'description' => 'The schema.org type to print, "none" for no schema, or "default" to go back to the post type\'s default (Rank Math prints a default for existing posts only when it is an Article type or a shop product). WooCommerceProduct and EDDProduct are built from the shop\'s product data and take no properties.',
				),
				'properties'  => array(
					'type'        => 'object',
					'description' => self::describe_fields(),
				),
			),
			'required'   => array( 'post_id', 'schema_type' ),
		);
	}

	private static function describe_fields(): string {
		$families = array();
		foreach ( Rankmath_Post_Schema::FAMILIES as $family => $definition ) {
			$families[] = $family . ': ' . implode( ', ', Rankmath_Post_Schema::fields_of( $family ) ) . ( $definition['required'] ? ' (' . implode( ', ', $definition['required'] ) . ' required)' : '' );
		}
		$groups = array();
		foreach ( Rankmath_Post_Schema::GROUPS as $name => $group ) {
			$groups[] = $name . ' { ' . implode( ', ', $group[1] ) . ' }';
		}
		return 'The type\'s schema.org fields by name, without @type, for example { "name": "Dog walking", "serviceType": "Pet care", "offers": { "price": "20", "priceCurrency": "EUR" } }. Fields by type. ' . implode( '. ', $families ) . '. Object fields: ' . implode( ', ', $groups ) . '. Lists of text: ' . implode( ', ', Rankmath_Post_Schema::TEXT_LISTS ) . '. recipeInstructions is one text or sections; an online event\'s location is { "@type": "VirtualLocation", "url": "…" }, a mixed event\'s a list of one VirtualLocation and one Place. Durations are ISO 8601, such as PT30M.';
	}

	public function precheck( array $arguments ): void {
		$request = self::request( $arguments );
		$post_id = $this->precheck_id( $arguments, 'post_id' );
		$post    = null === $post_id ? null : get_post( $post_id );
		if ( $post && function_exists( 'rank_math' ) && current_user_can( 'edit_post', $post_id ) ) {
			self::plan( $post, $request );
		}
	}

	public function execute( array $arguments ) {
		$this->require_rank_math_ready( 'change a post\'s schema' );
		$post_id = $this->parse_required_id( $arguments['post_id'] ?? null, 'post_id' );
		$request = self::request( $arguments );
		$post    = get_post( $post_id );
		if ( ! $post ) {
			throw new \InvalidArgumentException( 'Post not found. Nothing was changed.' );
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			throw new \RuntimeException( 'You do not have permission to edit this post. Nothing was changed.' );
		}
		$plan   = self::plan( $post, $request );
		$before = Rankmath_Post_Schema::state( $post_id );
		if ( 'none' === $plan['type'] || 'default' === $plan['type'] ) {
			$this->clear( $post_id, $plan, $before );
		} elseif ( $plan['update'] ) {
			$this->update( $post_id, $plan );
		} else {
			$this->replace( $post_id, $plan );
		}
		$after = Rankmath_Post_Schema::state( $post_id );
		self::confirm( $plan, $after );

		$stored  = Rankmath_Post_Schema::stored( $post_id );
		$changed = $before['source'] !== $after['source'] || $plan['stored'] !== $stored;
		if ( $changed ) {
			$this->clear_page_cache( array( $post_id ) );
		}
		return array(
			'post_id'            => $post_id,
			'changed'            => $changed,
			'schema'             => $after,
			'removed'            => array_values(
				array_filter(
					$before['schemas'],
					static function ( array $schema ) use ( $stored ): bool {
						return ! isset( $stored[ $schema['id'] ] );
					}
				)
			),
			'stored_differently' => self::stored_differently( $plan['schema'], $stored ),
			'warnings'           => self::warnings( $post, $plan, $after ),
		);
	}

	private static function request( array $arguments ): array {
		$type  = $arguments['schema_type'] ?? null;
		$types = array_merge( array( 'none', 'default' ), Rankmath_Post_Schema::types() );
		if ( ! is_string( $type ) || ! in_array( $type, $types, true ) ) {
			throw Rankmath_Post_Schema::refusal( sprintf( 'schema_type must be one of: %s.', implode( ', ', $types ) ) );
		}
		$properties = Rankmath_Post_Schema::shaped( $arguments['properties'] ?? array() );
		if ( $properties && '' === Rankmath_Post_Schema::family_of( $type ) ) {
			throw Rankmath_Post_Schema::refusal( sprintf( 'schema_type "%s" takes no properties.', $type ) );
		}
		return array(
			'type'       => $type,
			'properties' => $properties,
		);
	}

	private static function plan( \WP_Post $post, array $request ): array {
		$unavailable = Rankmath_Post_Schema::why_unavailable( $post->post_type );
		if ( '' !== $unavailable ) {
			throw Rankmath_Post_Schema::refusal( $unavailable );
		}
		if ( ! \RankMath\Helper::is_post_type_accessible( $post->post_type ) ) {
			$fix = Rankmath_Site_Settings::is_web_story( $post->post_type ) ? 'It has no switch for web stories.' : 'Switch them on under Rank Math › Titles & Meta in wp-admin.';
			throw Rankmath_Post_Schema::refusal( sprintf( 'Rank Math\'s SEO Controls are off for the post type %s, so it saves no schema for its posts. %s', $post->post_type, $fix ) );
		}
		$type = $request['type'];
		$plan = array(
			'type'    => $type,
			'stored'  => Rankmath_Post_Schema::stored( $post->ID ),
			'update'  => 0,
			'schema'  => array(),
			'unknown' => array(),
		);
		if ( 'none' === $type || 'default' === $type ) {
			return $plan;
		}
		if ( count( $plan['stored'] ) > 1 ) {
			throw Rankmath_Post_Schema::refusal( sprintf( 'This post holds %d schemas (%s), as Rank Math PRO stores them. This tool sets a single one: edit them in Rank Math\'s editor, or send "none" or "default" to remove them all.', count( $plan['stored'] ), implode( ', ', array_map( array( Rankmath_Post_Schema::class, 'type_of' ), $plan['stored'] ) ) ) );
		}
		$family = Rankmath_Post_Schema::family_of( $type );
		$stored = $plan['stored'] ? (array) reset( $plan['stored'] ) : array();
		$same   = $stored && ( '' === $family ? Rankmath_Post_Schema::type_of( $stored ) === $type : Rankmath_Post_Schema::family_of( Rankmath_Post_Schema::type_of( $stored ) ) === $family );
		if ( $same ) {
			$plan['update'] = (int) key( $plan['stored'] );
		}
		$properties = '' === $family ? self::shop_properties( $post, $type ) : self::properties( $post, $family, $request['properties'], $same ? $stored : null );
		if ( $same ) {
			$own            = array_diff_key( $stored, Rankmath_Post_Schema::properties_of( $stored ) );
			$plan['schema'] = array_replace( array_intersect_key( $stored, $own + $properties ), array( '@type' => $type ), $properties );
		} else {
			$plan['schema'] = array(
				'@type'    => $type,
				'metadata' => array(
					'title'     => \RankMath\Helper::sanitize_schema_title( $type, false ),
					'type'      => 'template',
					'shortcode' => uniqid( 's-' ),
					'isPrimary' => true,
				) + ( 'JobPosting' === $type ? array( 'unpublish' => 'on' ) : array() ),
			) + $properties;
		}
		self::refuse_ended_job( $plan['schema'] );

		$plan['unknown'] = '' === $family ? array() : Rankmath_Post_Schema::unknown_fields( $family, Rankmath_Post_Schema::completed( $request['properties'] ) );
		return $plan;
	}

	private static function shop_properties( \WP_Post $post, string $type ): array {
		$shop = Rankmath_Post_Schema::SHOP_TYPES[ $type ];
		if ( $shop['post_type'] !== $post->post_type || ! class_exists( $shop['class'] ) ) {
			throw Rankmath_Post_Schema::refusal( sprintf( 'schema_type %s is only for a %s of %s; for any other post use Product.', $type, $shop['post_type'], str_replace( '_', ' ', $shop['class'] ) ) );
		}
		return array();
	}

	private static function properties( \WP_Post $post, string $family, array $sent, ?array $stored ): array {
		$properties = null === $stored ? $sent : Rankmath_Post_Schema::merged( Rankmath_Post_Schema::properties_of( $stored ), $sent );
		$defaults   = Rankmath_Post_Schema::defaults( $family, $post->post_type );
		if ( null !== $stored ) {
			$defaults = array_intersect_key( $defaults, $sent );
		}
		if ( isset( $sent['location'] ) && is_array( $sent['location'] ) ) {
			$mode = $properties['eventAttendanceMode'] ?? '';
			if ( 'OnlineEventAttendanceMode' === $mode && ! isset( $properties['location'][0] ) ) {
				$properties['location'] += array( '@type' => 'VirtualLocation' );
			}
		}
		$properties  = Rankmath_Post_Schema::completed( $properties );
		$properties += $defaults;
		$missing     = array_diff( Rankmath_Post_Schema::FAMILIES[ $family ]['required'], array_keys( $properties ) );
		if ( $missing ) {
			throw Rankmath_Post_Schema::refusal( sprintf( 'A schema of type %s needs %s in properties: Rank Math has no default for it.', $family, implode( ', ', $missing ) ) );
		}
		self::refuse_wrong_location( $properties );
		return $properties;
	}

	private static function refuse_wrong_location( array $properties ): void {
		$mode = $properties['eventAttendanceMode'] ?? '';
		if ( ! isset( $properties['location'] ) || ! is_string( $mode ) || ! isset( Rankmath_Post_Schema::LOCATION_TYPES[ $mode ] ) ) {
			return;
		}
		$location = (array) $properties['location'];
		$types    = array_column( isset( $location[0] ) ? $location : array( $location ), '@type' );
		sort( $types );
		if ( Rankmath_Post_Schema::LOCATION_TYPES[ $mode ] !== $types ) {
			throw Rankmath_Post_Schema::refusal( sprintf( 'An event with eventAttendanceMode %s needs a location of @type %s; this one has %s. Send location too: a VirtualLocation has { url }, a Place { name, url, address }, and a mixed event a list of both, each with its @type.', $mode, implode( ' and ', Rankmath_Post_Schema::LOCATION_TYPES[ $mode ] ), $types ? implode( ', ', array_map( 'strval', $types ) ) : 'no @type' ) );
		}
	}

	private static function refuse_ended_job( array $schema ): void {
		$end = self::job_end( $schema );
		if ( '' === $end ) {
			return;
		}
		$time = strtotime( $end );
		if ( false === $time ) {
			throw Rankmath_Post_Schema::refusal( sprintf( 'validThrough must be a date such as 2027-01-31, not "%s": Rank Math fills in no variable there and would turn this post into a draft at the next visit.', $end ) );
		}
		if ( $time <= time() ) {
			throw Rankmath_Post_Schema::refusal( sprintf( 'validThrough %s is in the past, so Rank Math would turn this post into a draft at the next visit. Send a later date.', $end ) );
		}
	}

	private static function job_end( array $schema ): string {
		$end = $schema['validThrough'] ?? '';
		return 'JobPosting' === ( $schema['@type'] ?? '' ) && 'on' === ( $schema['metadata']['unpublish'] ?? '' ) && is_string( $end ) ? $end : '';
	}

	private function clear( int $post_id, array $plan, array $before ): void {
		$is_none = 'none' === $plan['type'];
		if ( ! $plan['stored'] && ( $is_none ? 'post' : 'default' ) === $before['source'] ) {
			return;
		}
		$this->save_meta( $post_id, array_keys( $plan['stored'] ), array( 'rank_math_rich_snippet' => $is_none ? 'off' : '' ) );
	}

	private function update( int $post_id, array $plan ): void {
		if ( $plan['stored'][ $plan['update'] ] !== $plan['schema'] ) {
			$this->save_schema( $post_id, 'schema-' . $plan['update'], $plan['schema'] );
		}
	}

	private function replace( int $post_id, array $plan ): void {
		$ids = $this->save_schema( $post_id, 'new-1', wp_slash( $plan['schema'] ) );
		if ( empty( $ids['new-1'] ) ) {
			throw new \RuntimeException( 'Rank Math did not store the new schema. The post keeps the schema it had.' );
		}
		if ( $plan['stored'] ) {
			$this->save_meta( $post_id, array_keys( $plan['stored'] ), array() );
		}
	}

	private function save_schema( int $post_id, string $id, array $schema ): array {
		return (array) $this->rest_request(
			'POST',
			self::SCHEMAS_ROUTE,
			array(
				'objectType' => 'post',
				'objectID'   => $post_id,
				'schemas'    => array( $id => $schema ),
			)
		);
	}

	private function save_meta( int $post_id, array $delete, array $meta ): void {
		$deletions = array();
		foreach ( $delete as $id ) {
			$deletions[ 'rank_math_delete_schema-' . $id ] = '';
		}
		global $wp_filter;
		$filters = isset( $wp_filter['is_protected_meta'] ) ? clone $wp_filter['is_protected_meta'] : null;
		try {
			$this->rest_request(
				'POST',
				self::META_ROUTE,
				array(
					'objectType' => 'post',
					'objectID'   => $post_id,
					'meta'       => $deletions + $meta,
				)
			);
		} finally {
			if ( null === $filters ) {
				unset( $wp_filter['is_protected_meta'] );
			} else {
				$wp_filter['is_protected_meta'] = $filters; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the filters Rank Math's route removed.
			}
		}
	}

	private static function confirm( array $plan, array $after ): void {
		if ( 'default' === $plan['type'] ) {
			$done = 'default' === $after['source'];
		} else {
			$done = 'post' === $after['source'] && ( 'none' === $plan['type'] ? array() : array( $plan['type'] ) ) === $after['types'];
		}
		if ( ! $done ) {
			throw new \RuntimeException( sprintf( 'Rank Math answered the save, but the post does not have the schema asked for. It now has: %s.', $after['types'] ? implode( ', ', $after['types'] ) : 'none' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
	}

	private static function stored_differently( array $schema, array $stored ): array {
		$planned = Rankmath_Post_Schema::properties_of( $schema );
		$now     = $stored ? Rankmath_Post_Schema::properties_of( (array) reset( $stored ) ) : array();
		$out     = array();
		foreach ( array_keys( $planned + $now ) as $name ) {
			if ( ( $now[ $name ] ?? null ) !== ( $planned[ $name ] ?? null ) ) {
				$out[] = (string) $name;
			}
		}
		return $out;
	}

	private static function warnings( \WP_Post $post, array $plan, array $after ): array {
		$warnings = array();
		if ( $plan['unknown'] ) {
			$warnings[] = sprintf( 'Rank Math\'s %s form has no %s; it is printed as sent.', $plan['type'], implode( ', ', $plan['unknown'] ) );
		}
		if ( 'default' === $plan['type'] && ! $after['types'] ) {
			$warnings[] = sprintf( 'The default schema of the post type %s prints nothing on this post: Rank Math prints a default only when it is an Article type or a shop product.', $post->post_type );
		}
		if ( 'product' === $post->post_type && class_exists( 'WooCommerce' ) && ! in_array( 'WooCommerceProduct', $after['types'], true ) ) {
			$warnings[] = 'WooCommerce prints its own Product schema on a priced product\'s page while Rank Math prints no WooCommerceProduct.';
		}
		$end = self::job_end( $plan['schema'] );
		if ( $end ) {
			$warnings[] = sprintf( 'Rank Math turns this post into a draft at the first visit after %s (validThrough), unless its editor\'s Unpublish switch is off.', $end );
		}
		return $warnings;
	}
}
