<?php
namespace Easy_MCP_AI\Tools\SEO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

class Aioseo_Update_Search_Appearance extends Base_Tool {

	const LOCK = 'easy_mcp_ai_aioseo_settings_lock';

	const LOCK_TTL = 30;

	const LOCK_WAIT = 10;

	const ROUTE = '/aioseo/v1/options';

	public function get_name() {
		return 'wp_aioseo_update_search_appearance';
	}

	public function get_description() {
		$read  = Post_Type_Tool_Hint::may_describe( 'wp_aioseo_get_search_appearance' ) ? ' wp_aioseo_get_search_appearance shows the current values and the accepted schema types.' : '';
		$clear = Post_Type_Tool_Hint::may_describe( 'wp_clear_cache' ) ? ': use wp_clear_cache with scope "site"' : '';
		return 'Updates All in One SEO\'s Search Appearance settings for one post type (AIOSEO › Search Appearance › Content Types), as AIOSEO\'s settings screen saves them. Send `post_type` and only what changes.' . $read . ' show_in_search false makes AIOSEO print noindex on every item of the type. schema_type sets the default schema of the type\'s items (none, Article or WebPage; on AIOSEO Pro also the further types its schema generator offers); web_page_type is accepted only while schema_type is WebPage, and article_type only while it is Article. The robots values (noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate, max_snippet, max_video_preview with -1 for no limit, max_image_preview) are applied by AIOSEO only while use_default_robots is false, so they are refused while the type uses the default robots settings: send use_default_robots: false with them. A call with show_in_search false or noindex true asks for approval while approvals are on. An unknown post type or a value AIOSEO would not use is refused and nothing is changed. Returns { post_type, updated, changed_fields, unchanged_fields, stored_differently, not_saved, previous, warnings, settings }: updated is false when every value was already stored; stored_differently lists settings AIOSEO\'s sanitiser changed (it strips HTML from the templates); not_saved lists settings nothing was stored for; previous holds the old value of each changed setting. Calls made at the same moment are saved one after another. Pages already in a page cache keep the old output until it is cleared' . $clear . '. Requires administrator access (AIOSEO Pro also allows a role given Search Appearance access).';
	}

	public function get_category() {
		return 'aioseo';
	}

	public function get_required_capability() {
		return 'manage_options';
	}

	public function get_annotations() {
		return array(
			'title'           => $this->get_title(),
			'readOnlyHint'    => false,
			'destructiveHint' => false,
			'openWorldHint'   => false,
		);
	}

	public function get_approval_policy( array $arguments ) {
		$hides = false === ( $arguments['show_in_search'] ?? null ) || true === ( $arguments['noindex'] ?? null );
		if ( ! $hides && array_key_exists( 'use_default_robots', $arguments ) ) {
			$hides = ! ( false === $arguments['use_default_robots'] && false === ( $arguments['noindex'] ?? null ) );
		}
		return $hides ? 'always' : 'inherit';
	}

	public function get_input_schema() {
		$pro_types = Post_Type_Tool_Hint::may_describe( 'wp_aioseo_get_search_appearance' ) ? 'the types wp_aioseo_get_search_appearance lists under accepted.schema_type' : 'the further types its schema generator offers';
		$boolean = static function ( string $description ): array {
			return array(
				'type'        => 'boolean',
				'description' => $description,
			);
		};
		$limit   = static function ( string $description ): array {
			return array(
				'type'        => 'integer',
				'minimum'     => -1,
				'description' => $description,
			);
		};
		return array(
			'type'       => 'object',
			'properties' => array(
				'post_type'          => array(
					'type'        => 'string',
					'description' => 'The post type whose settings change, e.g. post, page or product.',
				),
				'show_in_search'     => $boolean( 'false makes AIOSEO print noindex on every item of the type (AIOSEO\'s "Show in Search Results").' ),
				'title'              => array(
					'type'        => 'string',
					'description' => 'Title template, with AIOSEO tags, e.g. "#post_title #separator_sa #site_title".',
				),
				'description'        => array(
					'type'        => 'string',
					'description' => 'Meta description template, with AIOSEO tags, e.g. "#post_excerpt".',
				),
				'schema_type'        => array(
					'type'        => 'string',
					'description' => 'Default schema of the type\'s items: none, Article or WebPage; on AIOSEO Pro also ' . $pro_types . '.',
				),
				'web_page_type'      => array(
					'type'        => 'string',
					'enum'        => Aioseo_Search_Appearance::WEB_PAGE_TYPES,
					'description' => 'Web page type, used while schema_type is WebPage.',
				),
				'article_type'       => array(
					'type'        => 'string',
					'enum'        => Aioseo_Search_Appearance::ARTICLE_TYPES,
					'description' => 'Article type, used while schema_type is Article.',
				),
				'use_default_robots' => $boolean( 'true: the type follows AIOSEO\'s global robots settings; false: the robots values below apply.' ),
				'noindex'            => $boolean( 'Robots noindex for every item of the type. Needs use_default_robots false.' ),
				'nofollow'           => $boolean( 'Robots nofollow. Needs use_default_robots false.' ),
				'noarchive'          => $boolean( 'Robots noarchive. Needs use_default_robots false.' ),
				'nosnippet'          => $boolean( 'Robots nosnippet. Needs use_default_robots false.' ),
				'noimageindex'       => $boolean( 'Robots noimageindex. Needs use_default_robots false.' ),
				'notranslate'        => $boolean( 'Robots notranslate. Needs use_default_robots false.' ),
				'max_snippet'        => $limit( 'Robots max-snippet in characters, -1 for no limit. Needs use_default_robots false.' ),
				'max_video_preview'  => $limit( 'Robots max-video-preview in seconds, -1 for no limit. Needs use_default_robots false.' ),
				'max_image_preview'  => array(
					'type'        => 'string',
					'enum'        => Aioseo_Search_Appearance::IMAGE_PREVIEWS,
					'description' => 'Robots max-image-preview. Needs use_default_robots false.',
				),
			),
			'required'   => array( 'post_type' ),
		);
	}

	public function execute( array $arguments ) {
		$aioseo = Aioseo_Search_Appearance::require_access( 'change' );
		$wanted = self::planned( $arguments, $aioseo );
		$key    = Aioseo_Search_Appearance::checked_post_type( $arguments['post_type'] ?? null, Aioseo_Search_Appearance::stored_post_types( $aioseo ) );

		$lock = Option_Lock::acquire_waiting( self::LOCK, static::LOCK_TTL, static::LOCK_WAIT, 'wp_aioseo_update_search_appearance' );
		try {
			self::reload( $aioseo );
			$before_tree = Aioseo_Search_Appearance::stored_post_types( $aioseo )[ $key ] ?? array();
			$before      = Aioseo_Search_Appearance::values( $before_tree );
			self::refuse_not_applied( $wanted, $before, Aioseo_Search_Appearance::post_type_of( $key ) );
			$expected   = self::expected( $wanted );
			$changes    = array_diff_key( $expected, self::matching( $expected, $before ) );
			$after_tree = $before_tree;
			if ( $changes ) {
				$lock       = self::renewed( $lock );
				$after_tree = $this->saved( $aioseo, $key, $changes, $before );
			}
		} finally {
			Option_Lock::release( self::LOCK, $lock );
		}
		return self::report( $key, $wanted, $changes, $before, $after_tree );
	}

	private static function renewed( string $lock ): string {
		$renewed = Option_Lock::renew( self::LOCK, $lock );
		if ( '' === $renewed ) {
			throw new \RuntimeException( Option_Lock::lost_cause( 'wp_aioseo_update_search_appearance', static::LOCK_TTL ) . '. Nothing was changed.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		return $renewed;
	}

	private function saved( object $aioseo, string $key, array $changes, array $before ): array {
		try {
			$this->save( $key, $changes );
		} catch ( \RuntimeException $e ) {
			self::settle( $aioseo );
			$after = Aioseo_Search_Appearance::values( Aioseo_Search_Appearance::stored_post_types( $aioseo )[ $key ] ?? array() );
			throw self::failed( $e->getMessage(), $changes, $before, $after );
		}
		self::settle( $aioseo );
		return Aioseo_Search_Appearance::stored_post_types( $aioseo )[ $key ] ?? array();
	}

	private static function settle( object $aioseo ): void {
		foreach ( array( 'dynamicOptions', 'options' ) as $instance ) {
			$options = $aioseo->{$instance} ?? null;
			if ( is_object( $options ) && property_exists( $options, 'shouldSave' ) ) {
				$options->shouldSave = false;
			}
		}
		self::reload( $aioseo );
	}

	private static function planned( array $arguments, object $aioseo ): array {
		$wanted = array();
		foreach ( Aioseo_Search_Appearance::FIELDS as $field => $definition ) {
			if ( array_key_exists( $field, $arguments ) ) {
				$wanted[ $field ] = self::checked( $field, $definition['kind'], $arguments[ $field ], $aioseo );
			}
		}
		if ( ! $wanted ) {
			$read = Post_Type_Tool_Hint::may_reach( 'wp_aioseo_get_search_appearance' ) ? ' wp_aioseo_get_search_appearance shows the current ones.' : '';
			throw new \InvalidArgumentException( 'Nothing to update: send at least one setting besides post_type.' . $read ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		return $wanted;
	}

	private static function checked( string $field, string $kind, $value, object $aioseo ) {
		switch ( $kind ) {
			case 'bool':
			case 'robots_bool':
				if ( ! is_bool( $value ) ) {
					throw new \InvalidArgumentException( sprintf( '%s must be true or false. Nothing was changed.', $field ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				}
				return $value;
			case 'robots_int':
				if ( ! is_int( $value ) || $value < -1 ) {
					throw new \InvalidArgumentException( sprintf( '%s must be a whole number, -1 for no limit. Nothing was changed.', $field ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				}
				return $value;
			case 'text':
				if ( ! is_string( $value ) ) {
					throw new \InvalidArgumentException( sprintf( '%s must be a string. Nothing was changed.', $field ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				}
				return $value;
		}
		$accepted = self::choices( $kind, $aioseo );
		if ( ! is_string( $value ) || ! in_array( $value, $accepted, true ) ) {
			$pro = 'schema_type' === $kind && empty( $aioseo->pro ) ? ' The further schema types come with AIOSEO Pro.' : '';
			throw new \InvalidArgumentException( sprintf( '%1$s must be one of %2$s.%3$s Nothing was changed.', $field, implode( ', ', $accepted ), $pro ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		return $value;
	}

	private static function choices( string $kind, object $aioseo ): array {
		switch ( $kind ) {
			case 'schema_type':
				return Aioseo_Search_Appearance::schema_types( $aioseo );
			case 'web_page_type':
				return Aioseo_Search_Appearance::WEB_PAGE_TYPES;
			case 'article_type':
				return Aioseo_Search_Appearance::ARTICLE_TYPES;
		}
		return Aioseo_Search_Appearance::IMAGE_PREVIEWS;
	}

	private static function reload( object $aioseo ): void {
		$cache = $aioseo->core->optionsCache ?? null;
		if ( ! is_object( $cache ) || ! is_callable( array( $cache, 'resetDb' ) ) ) {
			throw new \RuntimeException( 'This version of AIOSEO has no options cache reset (aioseo()->core->optionsCache->resetDb()), so a save could undo another request\'s change. Nothing was changed.' );
		}
		Aioseo_Search_Appearance::forget_cached_option();
		$cache->resetDb();
	}

	private static function refuse_not_applied( array $wanted, array $before, string $post_type ): void {
		$schema = $wanted['schema_type'] ?? $before['schema_type'];
		foreach ( array( 'web_page_type' => 'WebPage', 'article_type' => 'Article' ) as $field => $needs ) {
			if ( array_key_exists( $field, $wanted ) && $needs !== $schema ) {
				throw new \InvalidArgumentException( sprintf( '%1$s is used only while schema_type is %2$s, and post type %3$s\'s schema_type is %4$s. Send schema_type "%2$s" with it. Nothing was changed.', $field, $needs, $post_type, $schema ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
		}
		$robots = array_keys( array_intersect_key( $wanted, Aioseo_Search_Appearance::ROBOTS_DEFAULTS ) );
		if ( ! $robots || false === ( $wanted['use_default_robots'] ?? $before['use_default_robots'] ) ) {
			return;
		}
		$others = self::set_robots( array_diff_key( $before, $wanted ) );
		throw new Detailed_Tool_Error( // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			Refusal_Text::fit( '%1$s: applied only while use_default_robots is false, and post type %2$s uses the global robots. Send use_default_robots: false too. Nothing was changed.', array( implode( ', ', $robots ), $post_type ), 0 ),
			$others
				? sprintf( 'With use_default_robots false, these robots values stored for post type %1$s apply too: %2$s.', $post_type, implode( ', ', $others ) )
				: sprintf( 'No other robots value is stored for post type %s.', $post_type )
		);
	}

	private static function set_robots( array $values ): array {
		$out = array();
		foreach ( Aioseo_Search_Appearance::ROBOTS_DEFAULTS as $field => $default ) {
			if ( array_key_exists( $field, $values ) && $values[ $field ] !== $default ) {
				$out[] = $field . ' ' . ( is_bool( $values[ $field ] ) ? ( $values[ $field ] ? 'true' : 'false' ) : (string) $values[ $field ] );
			}
		}
		return $out;
	}

	private static function expected( array $wanted ): array {
		foreach ( $wanted as $field => $value ) {
			if ( 'text' === Aioseo_Search_Appearance::FIELDS[ $field ]['kind'] ) {
				$wanted[ $field ] = sanitize_text_field( (string) $value );
			}
		}
		return $wanted;
	}

	private static function matching( array $values, array $other ): array {
		return array_filter(
			$values,
			static function ( $value, string $field ) use ( $other ): bool {
				return array_key_exists( $field, $other ) && $other[ $field ] === $value;
			},
			ARRAY_FILTER_USE_BOTH
		);
	}

	private function save( string $key, array $changes ): void {
		$tree = array();
		foreach ( $changes as $field => $value ) {
			$node = &$tree;
			foreach ( Aioseo_Search_Appearance::FIELDS[ $field ]['path'] as $step ) {
				$node = &$node[ $step ];
			}
			$node = $value;
			unset( $node );
		}
		$data = $this->rest_request(
			'POST',
			self::ROUTE,
			array( 'dynamicOptions' => array( 'searchAppearance' => array( 'postTypes' => array( $key => $tree ) ) ) )
		);
		if ( ! is_array( $data ) || true !== ( $data['success'] ?? null ) ) {
			throw new \RuntimeException( sprintf( 'AIOSEO answered %s', (string) wp_json_encode( $data ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
	}

	private static function failed( string $cause, array $changes, array $before, array $after ): \RuntimeException {
		$saved     = array();
		$not_saved = array();
		foreach ( array_keys( $changes ) as $field ) {
			if ( $after[ $field ] !== $before[ $field ] ) {
				$saved[] = $field;
			} else {
				$not_saved[] = $field;
			}
		}
		$cause = rtrim( $cause, '.' );
		if ( ! $saved ) {
			return new \RuntimeException( Refusal_Text::fit( 'Saving AIOSEO\'s search appearance settings failed (%s). Nothing was changed.', array( $cause ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		$read = Post_Type_Tool_Hint::may_reach( 'wp_aioseo_get_search_appearance' ) ? 'with wp_aioseo_get_search_appearance' : 'under AIOSEO › Search Appearance in wp-admin';
		return new Detailed_Runtime_Error( // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			Refusal_Text::fit( 'Saving AIOSEO\'s search appearance settings failed (%1$s), although %2$s of the %3$s changed fields were saved: the details name them.', array( $cause, (string) count( $saved ), (string) count( $changes ) ) ),
			sprintf( 'Saved: %1$s.%2$s Read the settings %3$s to check them.', implode( ', ', $saved ), $not_saved ? ' Not saved: ' . implode( ', ', $not_saved ) . '.' : '', $read )
		);
	}

	private static function report( string $key, array $wanted, array $changes, array $before, array $after_tree ): array {
		$after       = Aioseo_Search_Appearance::values( $after_tree );
		$changed     = array();
		$unchanged   = array();
		$differently = array();
		$not_saved   = array();
		$previous    = array();
		foreach ( $wanted as $field => $sent ) {
			if ( $after[ $field ] !== $before[ $field ] ) {
				$changed[]          = $field;
				$previous[ $field ] = $before[ $field ];
			} elseif ( ! array_key_exists( $field, $changes ) ) {
				$unchanged[] = $field;
			} else {
				$not_saved[] = $field;
				continue;
			}
			if ( $after[ $field ] !== $sent ) {
				$differently[] = $field;
			}
		}
		$warnings = array();
		if ( in_array( 'use_default_robots', $changed, true ) && false === $after['use_default_robots'] ) {
			$applied    = self::set_robots( $after );
			$warnings[] = $applied
				? 'use_default_robots is now false, so AIOSEO applies these robots values stored for this post type: ' . implode( ', ', $applied ) . '.'
				: 'use_default_robots is now false; every robots value of this post type is AIOSEO\'s default, so its robots meta is unchanged.';
		}
		return array(
			'post_type'          => Aioseo_Search_Appearance::post_type_of( $key ),
			'updated'            => (bool) $changed,
			'changed_fields'     => $changed,
			'unchanged_fields'   => $unchanged,
			'stored_differently' => $differently,
			'not_saved'          => $not_saved,
			'previous'           => $previous,
			'warnings'           => $warnings,
			'settings'           => Aioseo_Get_Search_Appearance::entry( $key, $after_tree ),
		);
	}
}
