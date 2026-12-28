<?php
namespace Easy_MCP_AI\Tools\SEO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Easy_MCP_AI\Tools\Base_Tool;

class Yoast_Get_Llms_Txt extends Base_Tool {

	public function get_name() {
		return 'wp_yoast_get_llms_txt';
	}

	public function get_description() {
		return 'Gets Yoast SEO\'s llms.txt settings: whether Yoast writes the file (off by default), whether Yoast picks the pages it lists or the site owner does, and the pages picked. Returns { enabled, selection_mode, pages, other_page_ids, other_page_ids_limit, file, notices }. selection_mode is auto (Yoast lists cornerstone and recently changed pages) or manual (only the selected pages). pages lists each selected page as { argument, id, title, url }, in the file\'s order (title and url empty when your account cannot read the page), with a problem when Yoast does not list it (deleted, unpublished, password protected or noindex); argument is the setting that selects it: about_us_page_id, contact_page_id, terms_page_id, privacy_policy_page_id, shop_page_id or other_page_ids. file is { url, status, message }: status is written, not_written (message says why, e.g. a hand-made llms.txt Yoast does not overwrite), pending, off or left_behind. notices names settings that leave the selection without effect. The selection covers pages only: Yoast always picks the posts, other post types and terms of the file itself and has no list of excluded items; an item set to noindex is left out. Not available on a multisite network, where Yoast has no llms.txt. Requires Yoast\'s wpseo_manage_options capability (administrators and SEO managers).';
	}

	public function get_category() {
		return 'yoast-seo';
	}

	public function get_required_capability() {
		return 'wpseo_manage_options';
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
		return Yoast_Llms_Txt::read( Yoast_Llms_Txt::instance() );
	}
}
