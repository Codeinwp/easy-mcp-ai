<?php
namespace Easy_MCP_AI\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Abilities_Page {

	public static function ability_annotations( $ability ) {
		return \Easy_MCP_AI\Tools\Dynamic_Tool_Registrar::annotations_meta( $ability );
	}

	public static function compute_enabled( array $current_enabled, array $rendered, array $checked ) {
		$new = array_diff( $current_enabled, $rendered );
		$new = array_merge( $new, $checked );
		return array_values( array_unique( $new ) );
	}
}
