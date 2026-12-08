<?php

namespace Easy_MCP_AI\Tools\SEO\Squirrly;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Get_Site_Settings extends Base_Tool {

	use Squirrly_Tool;

	public function get_name() {
		return 'wp_squirrly_get_site_settings';
	}

	public function get_description() {
		return 'Reads Squirrly SEO\'s site-wide JSON-LD identity and local-business details, the ones its JSON-LD settings screen edits. Returns { squirrly_version, schema_type, organization: { name, url, description, logo, telephone, contact_type, street_address, locality, region, postal_code, country, latitude, longitude }, person: { name, job_title, description, image, telephone }, local_business: { price_range, serves_cuisine, menu, accepts_reservations, opening_hours: { Monday: { opens, closes }, ... } }, json_ld_enabled, notes }. schema_type is Organization or Person: the block the home page prints. "" means not set. notes says what Squirrly prints differently from what is stored: no JSON-LD while json_ld_enabled is false, the site title for an empty Organization name, the Organization block as every article\'s publisher, and local-business details only on pages typed "local store" or "local restaurant".' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_describe( 'wp_squirrly_update_site_settings' ) ? ' Change them with wp_squirrly_update_site_settings.' : '' ) . ' Per-page SEO and the feature switches are Squirrly\'s own abilities. Requires manage_options.';
	}

	public function get_annotations() {
		return array(
			'title'           => $this->get_title(),
			'readOnlyHint'    => true,
			'destructiveHint' => false,
			'openWorldHint'   => false,
		);
	}

	public function get_input_schema() {
		return array(
			'type'       => 'object',
			'properties' => new \stdClass(),
		);
	}

	public function execute( array $arguments ) {
		Squirrly_Site_Settings::require_available();
		return Squirrly_Site_Settings::read();
	}
}
