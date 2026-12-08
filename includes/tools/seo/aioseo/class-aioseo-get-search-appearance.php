<?php
namespace Easy_MCP_AI\Tools\SEO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

class Aioseo_Get_Search_Appearance extends Base_Tool {

	public function get_name() {
		return 'wp_aioseo_get_search_appearance';
	}

	public function get_description() {
		$write = Post_Type_Tool_Hint::may_describe( 'wp_aioseo_update_search_appearance' ) ? ' Change them with wp_aioseo_update_search_appearance.' : '';
		return 'Gets All in One SEO\'s Search Appearance settings for each post type (AIOSEO › Search Appearance › Content Types), or for the one named in `post_type`: show_in_search (false makes AIOSEO print noindex on every item of the type), the title and description templates (AIOSEO tags such as #post_title and #separator_sa), schema_type (the default schema of the type\'s items: none, Article, WebPage, and on AIOSEO Pro its further types), web_page_type (used while schema_type is WebPage), article_type (used while schema_type is Article), use_default_robots (true: the type follows AIOSEO\'s global robots settings and the robots values below are not applied), and noindex, nofollow, noarchive, nosnippet, noimageindex, notranslate, max_snippet, max_video_preview (-1 is no limit) and max_image_preview. Returns { post_types: [ { post_type, label, …settings } ], accepted: { schema_type, web_page_type, article_type, max_image_preview } }, accepted listing the values this site\'s AIOSEO renders.' . $write . ' Requires administrator access (AIOSEO Pro also allows a role given Search Appearance access).';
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
			'readOnlyHint'    => true,
			'destructiveHint' => false,
			'openWorldHint'   => false,
		);
	}

	public function get_input_schema() {
		return array(
			'type'       => 'object',
			'properties' => array(
				'post_type' => array(
					'type'        => 'string',
					'description' => 'One post type to read, e.g. post or page. Omit it for every post type AIOSEO has settings for.',
				),
			),
		);
	}

	public function execute( array $arguments ) {
		$aioseo     = Aioseo_Search_Appearance::require_access( 'read' );
		$post_types = Aioseo_Search_Appearance::stored_post_types( $aioseo );
		if ( array_key_exists( 'post_type', $arguments ) ) {
			$key        = Aioseo_Search_Appearance::checked_post_type( $arguments['post_type'], $post_types );
			$post_types = array( $key => $post_types[ $key ] );
		}
		$out = array();
		foreach ( $post_types as $key => $settings ) {
			$out[] = self::entry( (string) $key, $settings );
		}
		return array(
			'post_types' => $out,
			'accepted'   => array(
				'schema_type'       => Aioseo_Search_Appearance::schema_types( $aioseo ),
				'web_page_type'     => Aioseo_Search_Appearance::WEB_PAGE_TYPES,
				'article_type'      => Aioseo_Search_Appearance::ARTICLE_TYPES,
				'max_image_preview' => Aioseo_Search_Appearance::IMAGE_PREVIEWS,
			),
		);
	}

	public static function entry( string $key, array $settings ): array {
		$post_type = Aioseo_Search_Appearance::post_type_of( $key );
		$object    = get_post_type_object( $post_type );
		$label     = is_object( $object ) && isset( $object->label ) ? (string) $object->label : $post_type;
		return array(
			'post_type' => $post_type,
			'label'     => $label,
		) + Aioseo_Search_Appearance::values( $settings );
	}
}
