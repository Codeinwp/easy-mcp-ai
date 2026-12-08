<?php

namespace Easy_MCP_AI\Tools\SEO\Squirrly;

use Easy_MCP_AI\Database_Read;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\Option_Lock;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Squirrly_Site_Settings {

	const OPTION = 'sq_options';

	const TOOLS = '\\SQ_Classes_Helpers_Tools';

	const SANITIZE = '\\SQ_Classes_Helpers_Sanitize';

	const LOCK = 'easy_mcp_ai_squirrly_settings_lock';

	const LOCK_TTL = 30;

	const LOCK_WAIT = 10;

	const SAVE_ATTEMPTS = 3;

	const SCHEMA_TYPES = array( 'Organization', 'Person' );

	const CONTACT_TYPES = array( 'customer service', 'technical support', 'billing support', 'bill payment', 'sales', 'reservations', 'credit card support', 'emergency', 'baggage tracking', 'roadside assistance', 'package tracking' );

	const PRICE_RANGES = array( '$', '$$', '$$$' );

	const RESERVATIONS = array( 'True', 'False' );

	const DAYS = array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );

	const AREAS = array(
		'organization'   => array(
			'name'           => array( array( 'sq_jsonld', 'Organization', 'name' ), 'text' ),
			'url'            => array( array( 'sq_jsonld', 'Organization', 'url' ), 'url' ),
			'description'    => array( array( 'sq_jsonld', 'Organization', 'description' ), 'text' ),
			'logo'           => array( array( 'sq_jsonld', 'Organization', 'logo', 'url' ), 'url' ),
			'telephone'      => array( array( 'sq_jsonld', 'Organization', 'contactPoint', 'telephone' ), 'phone' ),
			'contact_type'   => array( array( 'sq_jsonld', 'Organization', 'contactPoint', 'contactType' ), 'contact_type' ),
			'street_address' => array( array( 'sq_jsonld', 'Organization', 'address', 'streetAddress' ), 'text' ),
			'locality'       => array( array( 'sq_jsonld', 'Organization', 'address', 'addressLocality' ), 'text' ),
			'region'         => array( array( 'sq_jsonld', 'Organization', 'address', 'addressRegion' ), 'text' ),
			'postal_code'    => array( array( 'sq_jsonld', 'Organization', 'address', 'postalCode' ), 'text' ),
			'country'        => array( array( 'sq_jsonld', 'Organization', 'address', 'addressCountry' ), 'text' ),
			'latitude'       => array( array( 'sq_jsonld', 'Organization', 'place', 'geo', 'latitude' ), 'latitude' ),
			'longitude'      => array( array( 'sq_jsonld', 'Organization', 'place', 'geo', 'longitude' ), 'longitude' ),
		),
		'person'         => array(
			'name'        => array( array( 'sq_jsonld', 'Person', 'name' ), 'text' ),
			'job_title'   => array( array( 'sq_jsonld', 'Person', 'jobTitle' ), 'text' ),
			'description' => array( array( 'sq_jsonld', 'Person', 'description' ), 'text' ),
			'image'       => array( array( 'sq_jsonld', 'Person', 'image', 'url' ), 'url' ),
			'telephone'   => array( array( 'sq_jsonld', 'Person', 'telephone' ), 'phone' ),
		),
		'local_business' => array(
			'price_range'          => array( array( 'sq_jsonld_local', 'priceRange' ), 'price_range' ),
			'serves_cuisine'       => array( array( 'sq_jsonld_local', 'servesCuisine' ), 'text' ),
			'menu'                 => array( array( 'sq_jsonld_local', 'menu' ), 'url' ),
			'accepts_reservations' => array( array( 'sq_jsonld_local', 'acceptsReservations' ), 'reservations' ),
		),
	);

	const ATTACHMENT_FIELDS = array(
		'organization' => array( 'logo_attachment_id' => 'logo' ),
		'person'       => array( 'image_attachment_id' => 'image' ),
	);

	const OPENING_HOURS = 'opening_hours';

	public static function unavailable(): ?string {
		if ( ! class_exists( self::TOOLS, false ) || ! class_exists( self::SANITIZE, false ) ) {
			return 'Squirrly SEO is not active on this site.';
		}
		$missing = array();
		foreach ( array( 'getOptions', 'saveOptions' ) as $method ) {
			if ( ! method_exists( self::TOOLS, $method ) ) {
				$missing[] = 'SQ_Classes_Helpers_Tools::' . $method . '()';
			}
		}
		if ( ! property_exists( self::TOOLS, 'options' ) ) {
			$missing[] = 'SQ_Classes_Helpers_Tools::$options';
		}
		foreach ( array( 'sanitizeField', 'checkTelephone' ) as $method ) {
			if ( ! method_exists( self::SANITIZE, $method ) ) {
				$missing[] = 'SQ_Classes_Helpers_Sanitize::' . $method . '()';
			}
		}
		if ( array() !== $missing ) {
			return sprintf( 'This version of Squirrly SEO does not have what these tools use (%s); they were written for Squirrly SEO 14.2.', implode( ', ', $missing ) );
		}
		return null;
	}

	public static function require_available(): void {
		$reason = self::unavailable();
		if ( null !== $reason ) {
			throw new \RuntimeException( $reason . ' Nothing was read or changed.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
	}

	public static function read(): array {
		$options  = self::fresh();
		$settings = array(
			'squirrly_version' => defined( 'SQ_VERSION' ) ? (string) constant( 'SQ_VERSION' ) : '',
			'schema_type'      => self::text( $options['sq_jsonld_type'] ?? '' ),
		);
		foreach ( self::AREAS as $area => $fields ) {
			foreach ( $fields as $field => $spec ) {
				$settings[ $area ][ $field ] = self::text( self::at( $options, $spec[0] ) );
			}
		}
		$settings['local_business'][ self::OPENING_HOURS ] = self::hours( $options );
		$settings['json_ld_enabled']                       = ! empty( $options['sq_auto_jsonld'] );
		$settings['notes']                                 = self::notes( $settings, $options );
		return $settings;
	}

	public static function plan( array $arguments ): array {
		$plan     = array();
		$problems = array();
		if ( array_key_exists( 'schema_type', $arguments ) ) {
			if ( in_array( $arguments['schema_type'], self::SCHEMA_TYPES, true ) ) {
				$plan['schema_type'] = array(
					'path'  => array( 'sq_jsonld_type' ),
					'value' => $arguments['schema_type'],
				);
			} else {
				$problems[] = sprintf( 'schema_type must be Organization or Person, not %s.', self::quoted( $arguments['schema_type'] ) );
			}
		}
		foreach ( array_keys( self::AREAS ) as $area ) {
			if ( ! array_key_exists( $area, $arguments ) ) {
				continue;
			}
			$values = self::object_of( $arguments[ $area ] );
			if ( null === $values ) {
				$problems[] = sprintf( '%s must be an object of fields, e.g. { "name": "Example" }.', $area );
				continue;
			}
			self::plan_area( $area, $values, $plan, $problems );
		}
		if ( array() !== $problems ) {
			$message = $problems[0] . ' Nothing was changed.';
			if ( count( $problems ) > 1 || strlen( $message ) > Detailed_Tool_Error::MAX_MESSAGE ) {
				$message = 1 === count( $problems ) ? 'A value sent was refused; the reason follows. Nothing was changed.' : sprintf( '%d of the values sent were refused; the reasons follow. Nothing was changed.', count( $problems ) );
			}
			throw new Detailed_Tool_Error( $message, implode( "\n", $problems ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		if ( array() === $plan ) {
			throw new \InvalidArgumentException( 'Send at least one field to change, e.g. { "organization": { "description": "What we do." } }. Nothing was changed.' );
		}
		return $plan;
	}

	public static function undeclared_members( array $arguments ): array {
		$undeclared = array();
		foreach ( self::AREAS as $area => $fields ) {
			if ( ! array_key_exists( $area, $arguments ) ) {
				continue;
			}
			$shape = array_fill_keys( array_merge( array_keys( $fields ), array_keys( self::ATTACHMENT_FIELDS[ $area ] ?? array() ) ), null );
			if ( 'local_business' === $area ) {
				$shape[ self::OPENING_HOURS ] = array_fill_keys( self::DAYS, array( 'opens' => null, 'closes' => null ) );
			}
			self::off_shape( $arguments[ $area ], $shape, $area, $undeclared );
		}
		return $undeclared;
	}

	private static function off_shape( $value, ?array $shape, string $path, array &$undeclared ): void {
		if ( null !== $shape && is_string( $value ) ) {
			$value = json_decode( $value, true );
		}
		if ( ! is_array( $value ) ) {
			return;
		}
		foreach ( $value as $key => $member ) {
			$key = (string) $key;
			if ( null === $shape || ! array_key_exists( $key, $shape ) ) {
				$undeclared[] = $path . '.' . $key;
				continue;
			}
			self::off_shape( $member, $shape[ $key ], $path . '.' . $key, $undeclared );
		}
	}

	public static function write( array $plan ): array {
		$lock = Option_Lock::acquire_waiting( self::LOCK, self::LOCK_TTL, self::LOCK_WAIT, 'wp_squirrly_update_site_settings' );
		try {
			$attempt = 0;
			while ( true ) {
				++$attempt;
				$current = self::raw();
				$row     = self::row();
				$before  = null === $row ? $current : self::as_read( $row['text'] );
				$options = self::options_of( $before );
				$changed   = array();
				$unchanged = array();
				foreach ( $plan as $label => $change ) {
					if ( self::text( self::at( $options, $change['path'] ) ) === $change['value'] ) {
						$unchanged[] = $label;
						continue;
					}
					$options   = self::put( $options, $change['path'], $change['value'] );
					$changed[] = $label;
				}
				if ( array() === $changed ) {
					return array(
						'changed'   => array(),
						'unchanged' => $unchanged,
						'settings'  => self::read(),
					);
				}
				$renewed = Option_Lock::renew( self::LOCK, $lock );
				if ( '' !== $renewed ) {
					$lock = $renewed;
				} else {
					throw new \RuntimeException( Option_Lock::lost_cause( 'wp_squirrly_update_site_settings', self::LOCK_TTL ) . ', so nothing was saved. Read the settings again and send the change again.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				}
				$now   = null === $row ? null : self::row();
				$still = null === $row ? self::raw() === $before : ( null !== $now && $now['text'] === $row['text'] && $now['hash'] === $row['hash'] );
				if ( $still ) {
					$tools           = self::TOOLS;
					$tools::$options = $options;
					if ( false !== self::save_if_unchanged( null === $row ? null : $row['hash'] ) ) {
						break;
					}
				}
				if ( $attempt >= self::SAVE_ATTEMPTS ) {
					throw new \RuntimeException( sprintf( 'Squirrly SEO\'s settings changed while this call was preparing its save, %d times in a row, so nothing was saved. Send the change again.', self::SAVE_ATTEMPTS ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
				}
			}
			$stored   = self::fresh();
			$settings = self::read();
		} finally {
			Option_Lock::release( self::LOCK, $lock );
		}
		$wrong = array();
		foreach ( $changed as $label ) {
			if ( self::text( self::at( $stored, $plan[ $label ]['path'] ) ) !== $plan[ $label ]['value'] ) {
				$wrong[] = $label;
			}
		}
		if ( array() !== $wrong ) {
			throw new \RuntimeException( sprintf( 'Squirrly SEO saved its settings, but these read back differently: %s. Read them again before sending them.', implode( ', ', $wrong ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		return array(
			'changed'   => $changed,
			'unchanged' => $unchanged,
			'settings'  => $settings,
		);
	}

	private static function plan_area( string $area, array $values, array &$plan, array &$problems ): void {
		$fields      = self::AREAS[ $area ];
		$attachments = self::ATTACHMENT_FIELDS[ $area ] ?? array();
		foreach ( $values as $field => $value ) {
			$field = (string) $field;
			$label = $area . '.' . $field;
			if ( isset( $attachments[ $field ] ) ) {
				$target = $attachments[ $field ];
				if ( array_key_exists( $target, $values ) ) {
					$problems[] = sprintf( 'Send %s or %s.%s, not both.', $label, $area, $target );
					continue;
				}
				$url = self::image_url( $value );
				if ( null === $url ) {
					$problems[] = sprintf( '%s must be the ID of an image in the media library, not %s.', $label, self::quoted( $value ) );
					continue;
				}
				$plan[ $area . '.' . $target ] = array(
					'path'  => $fields[ $target ][0],
					'value' => $url,
				);
				continue;
			}
			if ( 'local_business' === $area && self::OPENING_HOURS === $field ) {
				self::plan_hours( $value, $plan, $problems );
				continue;
			}
			if ( ! isset( $fields[ $field ] ) ) {
				$problems[] = sprintf( '%s is not a field of %s; it takes %s.', $label, $area, implode( ', ', array_merge( array_keys( $fields ), array_keys( $attachments ), 'local_business' === $area ? array( self::OPENING_HOURS ) : array() ) ) );
				continue;
			}
			$problem = null;
			$stored  = self::stored_form( $fields[ $field ][1], $value, $problem );
			if ( null === $stored ) {
				$problems[] = $label . ' ' . $problem;
				continue;
			}
			$plan[ $label ] = array(
				'path'  => $fields[ $field ][0],
				'value' => $stored,
			);
		}
	}

	private static function plan_hours( $value, array &$plan, array &$problems ): void {
		$days = self::object_of( $value );
		if ( null === $days ) {
			$problems[] = 'local_business.opening_hours must be an object of days, e.g. { "Monday": { "opens": "08:00", "closes": "17:00" } }.';
			return;
		}
		foreach ( $days as $day => $times ) {
			$day   = (string) $day;
			$label = 'local_business.opening_hours.' . $day;
			if ( ! in_array( $day, self::DAYS, true ) ) {
				$problems[] = sprintf( '%s is not a day; send %s.', $label, implode( ', ', self::DAYS ) );
				continue;
			}
			$times = self::object_of( $times );
			if ( null === $times ) {
				$problems[] = sprintf( '%s must be an object, e.g. { "opens": "08:00", "closes": "17:00" }.', $label );
				continue;
			}
			foreach ( $times as $which => $time ) {
				$which = (string) $which;
				if ( 'opens' !== $which && 'closes' !== $which ) {
					$problems[] = sprintf( '%s.%s is not a field; send opens and closes.', $label, $which );
					continue;
				}
				if ( ! is_string( $time ) || ( '' !== $time && 1 !== preg_match( '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]\z/', $time ) ) ) {
					$problems[] = sprintf( '%s.%s must be a time as HH:MM in 24-hour time, or "" to clear it, not %s.', $label, $which, self::quoted( $time ) );
					continue;
				}
				$plan[ $label . '.' . $which ] = array(
					'path'  => array( 'sq_jsonld_local', 'openingHoursSpecification', $day, $which ),
					'value' => $time,
				);
			}
		}
	}

	private static function stored_form( string $kind, $value, ?string &$problem ): ?string {
		if ( is_int( $value ) || ( is_float( $value ) && is_finite( $value ) ) ) {
			$value = (string) $value;
		}
		if ( ! is_string( $value ) ) {
			$problem = sprintf( 'must be text, not %s.', self::quoted( $value ) );
			return null;
		}
		if ( '' === $value ) {
			return '';
		}
		$choices = array(
			'contact_type' => self::CONTACT_TYPES,
			'price_range'  => self::PRICE_RANGES,
			'reservations' => self::RESERVATIONS,
		);
		if ( isset( $choices[ $kind ] ) ) {
			if ( in_array( $value, $choices[ $kind ], true ) ) {
				return $value;
			}
			$problem = sprintf( 'must be one of %s, or "" to clear it, not %s.', implode( ', ', $choices[ $kind ] ), self::quoted( $value ) );
			return null;
		}
		$sanitize = self::SANITIZE;
		$clean    = 'phone' === $kind ? $sanitize::checkTelephone( $value ) : $sanitize::sanitizeField( $value );
		if ( $clean !== $value ) {
			$problem = sprintf( 'would be stored by Squirrly SEO as %s, not %s; send it as Squirrly stores it.', self::quoted( $clean ), self::quoted( $value ) );
			return null;
		}
		if ( 'url' === $kind && ( 1 !== preg_match( '#^https?://#i', $value ) || esc_url_raw( $value, array( 'http', 'https' ) ) !== $value || '' === (string) wp_parse_url( $value, PHP_URL_HOST ) ) ) {
			$problem = sprintf( 'must be an http or https address, or "" to clear it, not %s.', self::quoted( $value ) );
			return null;
		}
		$limits = array(
			'latitude'  => 90,
			'longitude' => 180,
		);
		if ( isset( $limits[ $kind ] ) && ( ! is_numeric( $value ) || abs( (float) $value ) > $limits[ $kind ] ) ) {
			$problem = sprintf( 'must be a number from -%1$d to %1$d, or "" to clear it, not %2$s.', $limits[ $kind ], self::quoted( $value ) );
			return null;
		}
		return $value;
	}

	private static function image_url( $id ): ?string {
		if ( is_string( $id ) && 1 === preg_match( '/^[1-9][0-9]*\z/', $id ) ) {
			$id = (int) $id;
		}
		if ( ! is_int( $id ) || $id < 1 || ! wp_attachment_is_image( $id ) ) {
			return null;
		}
		$url = wp_get_attachment_url( $id );
		return is_string( $url ) && '' !== $url ? $url : null;
	}

	private static function options_of( string $raw ): array {
		$option = self::OPTION;
		$pin    = static function ( $pre, $name ) use ( $raw, $option ) {
			return $option === $name ? $raw : $pre;
		};
		add_filter( 'pre_option', $pin, PHP_INT_MAX, 2 );
		try {
			$tools   = self::TOOLS;
			$options = $tools::getOptions();
		} finally {
			remove_filter( 'pre_option', $pin, PHP_INT_MAX );
		}
		return is_array( $options ) ? $options : array();
	}

	private static function raw(): string {
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( self::OPTION, 'options' );
		return self::readable_text( get_option( self::OPTION, '' ) );
	}

	private static function as_read( string $text ): string {
		return self::readable_text( maybe_unserialize( $text ) );
	}

	private static function readable_text( $value ): string {
		if ( is_array( $value ) || ( is_object( $value ) && ! method_exists( $value, '__toString' ) ) ) {
			throw new \RuntimeException( 'Squirrly SEO\'s settings are not stored as the JSON text Squirrly reads (a plugin or filter supplies them in another form), so nothing was saved.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
		return (string) $value;
	}

	private static function row(): ?array {
		global $wpdb;
		if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'get_row' ) || ! isset( $wpdb->options ) ) {
			return null;
		}
		$read  = new Database_Read( $wpdb );
		$found = $wpdb->get_row( $wpdb->prepare( "SELECT option_value, MD5(option_value) AS easy_mcp_ai_hash FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", self::OPTION ), defined( 'ARRAY_A' ) ? ARRAY_A : 'ARRAY_A' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $read->failed() ) {
			throw new \RuntimeException( 'Squirrly SEO\'s settings could not be read from the database, so nothing was saved. Try again; if it keeps failing, check the database.' );
		}
		if ( ! is_array( $found ) || ! isset( $found['option_value'] ) ) {
			return null;
		}
		$hash = isset( $found['easy_mcp_ai_hash'] ) ? strtolower( (string) $found['easy_mcp_ai_hash'] ) : '';
		return array(
			'text' => (string) $found['option_value'],
			'hash' => 1 === preg_match( '/^[0-9a-f]{32}\z/', $hash ) ? $hash : null,
		);
	}

	private static function save_if_unchanged( ?string $hash ): ?bool {
		$tools = self::TOOLS;
		if ( null === $hash ) {
			$tools::saveOptions();
			return null;
		}
		global $wpdb;
		$table = $wpdb->options;
		$depth    = self::update_option_depth() + 1;
		$expected = null;
		$guarded  = false;
		$saved    = false;
		$arm   = static function ( $option, $old, $value ) use ( $depth, &$expected ) {
			if ( self::OPTION === $option && null === $expected && $depth === self::update_option_depth() ) {
				$expected = maybe_serialize( $value );
			}
		};
		$guard = static function ( $query ) use ( $wpdb, $table, $hash, $depth, &$expected, &$guarded, &$saved ) {
			if ( null === $expected || $saved || ! is_string( $query ) || $depth !== self::update_option_depth() ) {
				return $query;
			}
			$own = $wpdb->remove_placeholder_escape( (string) $wpdb->prepare( "UPDATE `{$table}` SET `option_value` = %s", $expected ) );
			if ( 0 !== strpos( $query, $own ) || ! in_array( substr( $query, strlen( $own ), 1 ), array( ',', ' ' ), true ) ) {
				return $query;
			}
			$conditional = self::conditional_update( $query, $table, $hash );
			if ( null === $conditional ) {
				return $query;
			}
			$guarded = true;
			return $conditional;
		};
		$done  = static function ( $old, $value ) use ( $depth, &$expected, &$saved ) {
			if ( $depth === self::update_option_depth() && null !== $expected && maybe_serialize( $value ) === $expected ) {
				$saved = true;
			}
		};
		add_action( 'update_option', $arm, PHP_INT_MAX, 3 );
		add_filter( 'query', $guard, PHP_INT_MAX );
		add_action( 'update_option_' . self::OPTION, $done, PHP_INT_MIN, 2 );
		$wpdb->last_error = '';
		try {
			$tools::saveOptions();
		} finally {
			remove_action( 'update_option', $arm, PHP_INT_MAX );
			remove_filter( 'query', $guard, PHP_INT_MAX );
			remove_action( 'update_option_' . self::OPTION, $done, PHP_INT_MIN );
		}
		if ( $guarded && ! $saved && '' !== (string) $wpdb->last_error ) {
			throw new \RuntimeException( 'The database refused the save of Squirrly SEO\'s settings, so nothing was saved. Try again; if it keeps failing, check the database.' );
		}
		return $guarded ? $saved : null;
	}

	private static function update_option_depth(): int {
		$depth = 0;
		foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS ) as $frame ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace
			if ( 'update_option' === ( $frame['function'] ?? '' ) && ! isset( $frame['class'] ) ) {
				++$depth;
			}
		}
		return $depth;
	}

	public static function conditional_update( string $query, string $table, string $hash ): ?string {
		$where = " WHERE `option_name` = '" . self::OPTION . "'";
		if ( 1 !== preg_match( '/^[0-9a-f]{32}\z/', $hash ) || 0 !== strpos( $query, 'UPDATE `' . $table . '` SET ' ) || substr( $query, -strlen( $where ) ) !== $where ) {
			return null;
		}
		return $query . " AND MD5(`option_value`) = '" . $hash . "'";
	}

	private static function fresh(): array {
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( self::OPTION, 'options' );
		$tools   = self::TOOLS;
		$options = $tools::getOptions();
		return is_array( $options ) ? $options : array();
	}

	private static function at( array $options, array $path ) {
		$node = $options;
		foreach ( self::concrete( $options, $path ) as $key ) {
			if ( ! is_array( $node ) || ! array_key_exists( $key, $node ) ) {
				return null;
			}
			$node = $node[ $key ];
		}
		return $node;
	}

	private static function put( array $options, array $path, string $value ): array {
		if ( 'openingHoursSpecification' === ( $path[1] ?? '' ) && null === self::day_index( $options, $path[2] ) ) {
			$hours   = is_array( $options['sq_jsonld_local']['openingHoursSpecification'] ?? null ) ? $options['sq_jsonld_local']['openingHoursSpecification'] : array();
			$hours[] = array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => array( $path[2] ),
				'opens'     => '',
				'closes'    => '',
			);
			$options['sq_jsonld_local']['openingHoursSpecification'] = $hours;
		}
		$node = &$options;
		foreach ( self::concrete( $options, $path ) as $key ) {
			if ( ! isset( $node[ $key ] ) || ! is_array( $node[ $key ] ) ) {
				$node[ $key ] = array();
			}
			$node = &$node[ $key ];
		}
		$node = $value;
		unset( $node );
		return $options;
	}

	private static function concrete( array $options, array $path ): array {
		if ( 'openingHoursSpecification' !== ( $path[1] ?? '' ) ) {
			return $path;
		}
		$index = self::day_index( $options, $path[2] );
		return null === $index ? array( '-' ) : array( 'sq_jsonld_local', 'openingHoursSpecification', $index, $path[3] );
	}

	private static function day_index( array $options, string $day ) {
		$hours = $options['sq_jsonld_local']['openingHoursSpecification'] ?? null;
		if ( ! is_array( $hours ) ) {
			return null;
		}
		foreach ( $hours as $index => $entry ) {
			$days = is_array( $entry ) ? ( $entry['dayOfWeek'] ?? null ) : null;
			if ( $day === $days || ( is_array( $days ) && in_array( $day, $days, true ) ) ) {
				return $index;
			}
		}
		return null;
	}

	private static function hours( array $options ): array {
		$hours = array();
		foreach ( self::DAYS as $day ) {
			$hours[ $day ] = array(
				'opens'  => self::text( self::at( $options, array( 'sq_jsonld_local', 'openingHoursSpecification', $day, 'opens' ) ) ),
				'closes' => self::text( self::at( $options, array( 'sq_jsonld_local', 'openingHoursSpecification', $day, 'closes' ) ) ),
			);
		}
		return $hours;
	}

	private static function notes( array $settings, array $options ): array {
		$notes = array();
		if ( ! $settings['json_ld_enabled'] ) {
			$notes[] = 'Squirrly prints no JSON-LD while its JSON-LD switch (sq_auto_jsonld) is off; ' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_ability_squirrly_update_settings' ) ? 'Squirrly\'s own squirrly/update-settings ability switches it on.' : 'an administrator switches on "JSON-LD Structured Data" on Squirrly\'s All Features screen in wp-admin.' );
		}
		$notes[] = sprintf( 'The home page prints the %s block (schema_type). The Organization block is also the publisher of every article, whatever schema_type says.', 'Person' === $settings['schema_type'] ? 'Person' : 'Organization' );
		if ( ! empty( $options['sq_jsonld_global_person'] ) ) {
			$notes[] = 'The Person block is printed on every page (Squirrly\'s sq_jsonld_global_person is on).';
		}
		if ( '' === $settings['organization']['name'] ) {
			$notes[] = 'organization.name is empty, so Squirrly prints the site title as the Organization\'s name.';
		}
		$notes[] = 'The local_business details are printed only on pages whose JSON-LD types include "local store" or "local restaurant" (Squirrly\'s squirrly/update-seo jsonld_types, or the page type\'s Automation pattern).';
		foreach ( $settings['local_business'][ self::OPENING_HOURS ] as $day => $times ) {
			if ( ( '' === $times['opens'] ) !== ( '' === $times['closes'] ) ) {
				$notes[] = sprintf( 'opening_hours.%s is not printed: Squirrly prints a day only when both opens and closes are set.', $day );
			}
		}
		return $notes;
	}

	private static function object_of( $value ): ?array {
		if ( is_string( $value ) ) {
			$value = json_decode( $value, true );
		}
		if ( ! is_array( $value ) || ( array() !== $value && array_values( $value ) === $value ) ) {
			return null;
		}
		return $value;
	}

	private static function text( $value ): string {
		return is_string( $value ) || is_int( $value ) || is_float( $value ) ? (string) $value : '';
	}

	private static function quoted( $value ): string {
		$json = wp_json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		$json = is_string( $json ) ? $json : 'that value';
		return strlen( $json ) > 120 ? substr( $json, 0, 117 ) . '...' : $json;
	}
}
