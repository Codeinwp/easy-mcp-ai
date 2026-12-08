<?php

namespace Easy_MCP_AI\Tools\SEO\Squirrly;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait Squirrly_Tool {

	public function get_category() {
		return 'squirrly-seo';
	}

	public function get_required_capability() {
		return 'manage_options';
	}
}
