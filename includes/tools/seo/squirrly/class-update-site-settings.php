<?php

namespace Easy_MCP_AI\Tools\SEO\Squirrly;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Update_Site_Settings extends Base_Tool {

	use Squirrly_Tool;

	const KIND_DESCRIPTIONS = array(
		'text'         => 'Text, stored as Squirrly SEO stores it: no tags, single spaces.',
		'url'          => 'An http or https address.',
		'phone'        => 'A telephone number starting with +, e.g. +1-401-555-1212.',
		'contact_type' => 'One of: customer service, technical support, billing support, bill payment, sales, reservations, credit card support, emergency, baggage tracking, roadside assistance, package tracking.',
		'latitude'     => 'Latitude, a number from -90 to 90, as text.',
		'longitude'    => 'Longitude, a number from -180 to 180, as text.',
		'price_range'  => 'One of: $, $$, $$$.',
		'reservations' => 'True or False, as Squirrly SEO stores it.',
	);

	public function get_name() {
		return 'wp_squirrly_update_site_settings';
	}

	public function get_description() {
		return 'Changes Squirrly SEO\'s site-wide JSON-LD identity and local-business details, as its JSON-LD settings screen saves them. Send only what changes: schema_type (Organization or Person: the block the home page prints), organization { name, url, description, logo or logo_attachment_id, telephone, contact_type, street_address, locality, region, postal_code, country, latitude, longitude }, person { name, job_title, description, image or image_attachment_id, telephone } and local_business { price_range, serves_cuisine, menu, accepts_reservations, opening_hours: { Monday: { opens: "08:00", closes: "17:00" }, ... } }. "" clears a field. Every value is checked first and a call with one refused changes nothing: an unknown field, a value outside its choices, an address that is not http or https, an attachment that is not an image, or text Squirrly would store differently (it strips tags, joins white space and adds a leading + to a phone): send it as it would be stored. Returns { updated, changed, unchanged, notice?, settings }' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_squirrly_get_site_settings' ) ? ' where settings is what wp_squirrly_get_site_settings returns' : ', settings being every field as now stored' ) . '; updated is false, with a notice, when every value was already stored. Pages already in a page cache keep the old JSON-LD until it is cleared. Requires manage_options.';
	}

	public function get_annotations() {
		return array(
			'title'           => $this->get_title(),
			'readOnlyHint'    => false,
			'destructiveHint' => false,
			'idempotentHint'  => true,
			'openWorldHint'   => false,
		);
	}

	public function get_input_schema() {
		$properties = array(
			'schema_type' => array(
				'type'        => 'string',
				'enum'        => Squirrly_Site_Settings::SCHEMA_TYPES,
				'description' => 'Which block the home page prints. The Organization block is also every article\'s publisher.',
			),
		);
		$area_descriptions = array(
			'organization'   => 'The Organization (company) block. Send only the fields that change.',
			'person'         => 'The Person block, for a site about one person. Send only the fields that change.',
			'local_business' => 'Local-business details, printed on pages typed "local store" or "local restaurant". Send only the fields that change.',
		);
		foreach ( Squirrly_Site_Settings::AREAS as $area => $fields ) {
			$area_properties = array();
			foreach ( $fields as $field => $spec ) {
				$area_properties[ $field ] = array(
					'type'        => 'string',
					'description' => self::KIND_DESCRIPTIONS[ $spec[1] ] . ' "" clears it.',
				);
			}
			foreach ( Squirrly_Site_Settings::ATTACHMENT_FIELDS[ $area ] ?? array() as $argument => $target ) {
				$area_properties[ $argument ] = array(
					'type'        => 'integer',
					'description' => sprintf( 'An image in the media library, stored as its address in %s. Not with %s.', $target, $target ),
				);
			}
			if ( 'local_business' === $area ) {
				$day_properties = array();
				foreach ( Squirrly_Site_Settings::DAYS as $day ) {
					$day_properties[ $day ] = array(
						'type'       => 'object',
						'properties' => array(
							'opens'  => array(
								'type'        => 'string',
								'description' => 'HH:MM, 24-hour time. "" clears it.',
							),
							'closes' => array(
								'type'        => 'string',
								'description' => 'HH:MM, 24-hour time. "" clears it.',
							),
						),
					);
				}
				$area_properties[ Squirrly_Site_Settings::OPENING_HOURS ] = array(
					'type'        => 'object',
					'description' => 'Opening hours by day. Squirrly prints a day only when both opens and closes are set.',
					'properties'  => $day_properties,
				);
			}
			$properties[ $area ] = array(
				'type'        => 'object',
				'description' => $area_descriptions[ $area ],
				'properties'  => $area_properties,
			);
		}
		return array(
			'type'       => 'object',
			'properties' => $properties,
		);
	}

	public function refuse_undeclared_arguments( array $arguments ): void {
		parent::refuse_undeclared_arguments( $arguments );
		$undeclared = Squirrly_Site_Settings::undeclared_members( $arguments );
		if ( array() === $undeclared ) {
			return;
		}
		$shown = array();
		foreach ( array_slice( $undeclared, 0, 3 ) as $path ) {
			$path    = (string) preg_replace( '/[^A-Za-z0-9_.\-]/', '', $path );
			$shown[] = strlen( $path ) > 36 ? substr( $path, 0, 33 ) . '...' : $path;
		}
		$more = count( $undeclared ) - count( $shown );
		throw new Detailed_Tool_Error( // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			sprintf( 'Nothing was changed: %1$s has no field%2$s %3$s%4$s.', $this->get_name(), 1 === count( $undeclared ) ? '' : 's', implode( ', ', $shown ), $more > 0 ? sprintf( ' and %d more', $more ) : '' ),
			'Each area takes only the fields its schema lists; opening_hours takes the days Monday to Sunday, each with opens and closes. Call it again with only these.'
		);
	}

	public function execute( array $arguments ) {
		Squirrly_Site_Settings::require_available();
		$result = Squirrly_Site_Settings::write( Squirrly_Site_Settings::plan( $arguments ) );
		$reply  = array(
			'updated'   => array() !== $result['changed'],
			'changed'   => $result['changed'],
			'unchanged' => $result['unchanged'],
		);
		if ( ! $reply['updated'] ) {
			$reply['notice'] = 'Every value sent was already stored. Nothing was changed.';
		}
		$reply['settings'] = $result['settings'];
		return $reply;
	}
}
