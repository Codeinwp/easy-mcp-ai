<?php
namespace Easy_MCP_AI\Tools\DFS;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\DFS\DataforSEO_Client;
use Easy_MCP_AI\DFS\Task_Arguments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Backlinks_Domain_Pages_Live extends Base_Tool {

	const BROKEN_CONDITION = array( 'status_code', '>=', 400 );

	public function get_name() {
		return 'wp_dfs_backlinks_domain_pages_live';
	}

	public function get_description() {
		return 'Returns a paginated list of a domain\'s pages that DataForSEO has seen, each with its URL (`page`), HTTP `status_code` and backlink counts (`page_summary.backlinks`, `page_summary.referring_domains`, `page_summary.broken_backlinks`). Set `broken_only` to list only pages responding with a 4xx or 5xx code: the broken pages the backlinks summary counts, each listed once, for setting up 301 redirects; sort them with `order_by: ["page_summary.backlinks,desc"]`. For the individual links pointing at a page, use the DataForSEO backlinks list. (meter: varies by plan; Backlinks is the most expensive API family)';
	}

	public function get_category() {
		return 'dfs';
	}

	public function get_required_capability() {
		return 'manage_options';
	}

	public function get_annotations() {
		return array(
			'title'           => 'Backlinks domain pages list',
			'readOnlyHint'    => true,
			'destructiveHint' => false,
			'openWorldHint'   => true,
		);
	}

	public function get_input_schema() {
		return array(
			'type'       => 'object',
			'required'   => array( 'target' ),
			'properties' => array(
				'target'                     => array(
					'type'        => 'string',
					'description' => 'The domain or subdomain, without https:// and www. (for example example.com).',
				),
				'broken_only'                => array(
					'type'        => 'boolean',
					'description' => 'List only pages responding with a 4xx or 5xx status code (adds ["status_code", ">=", 400] to filters, joined with "and").',
				),
				'limit'                      => array(
					'type'        => 'integer',
					'minimum'     => 1,
					'maximum'     => 1000,
					'default'     => 100,
					'description' => 'Maximum number of pages (1-1000, default 100).',
				),
				'offset'                     => array(
					'type'        => 'integer',
					'minimum'     => 0,
					'description' => 'Pagination offset.',
				),
				'filters'                    => array(
					'type'        => 'array',
					'items'       => (object) array(),
					'description' => 'DataForSEO filter conditions on the page fields, at most 8 (7 with broken_only), for example ["page_summary.backlinks", ">", 0].',
				),
				'order_by'                   => array(
					'type'        => 'array',
					'items'       => array( 'type' => 'string' ),
					'maxItems'    => 3,
					'description' => 'Up to 3 sorting rules, for example ["page_summary.backlinks,desc"].',
				),
				'backlinks_filters'          => array(
					'type'        => 'array',
					'items'       => (object) array(),
					'description' => 'Filter conditions on the backlinks counted for each page, for example ["dofollow", "=", true].',
				),
				'backlinks_status_type'      => array(
					'type'        => 'string',
					'enum'        => array( 'all', 'live', 'lost' ),
					'description' => 'Which backlinks are counted: all, live (DataForSEO\'s default) or lost.',
				),
				'include_subdomains'         => array(
					'type'        => 'boolean',
					'description' => 'Include the target\'s subdomains (DataForSEO\'s default true).',
				),
				'exclude_internal_backlinks' => array(
					'type'        => 'boolean',
					'description' => 'Leave out backlinks from the target\'s own subdomains (DataForSEO\'s default true).',
				),
				'internal_list_limit'        => array(
					'type'        => 'integer',
					'minimum'     => 1,
					'maximum'     => 1000,
					'description' => 'Limit for the lists inside each page summary (1-1000).',
				),
				'rank_scale'                 => array(
					'type'        => 'string',
					'enum'        => array( 'one_hundred', 'one_thousand' ),
					'description' => 'Scale of the rank fields: one_hundred (0-100) or one_thousand (0-1000, DataForSEO\'s default).',
				),
			),
		);
	}

	public function execute( array $arguments ) {
		$target = isset( $arguments['target'] ) ? Task_Arguments::text( 'target', $arguments['target'] ) : '';
		if ( '' === trim( $target ) ) {
			throw new \InvalidArgumentException( 'target is required.' );
		}
		$task = array( 'target' => $target );

		$task += Task_Arguments::backlinks_list( $arguments, self::BROKEN_CONDITION );
		if ( isset( $arguments['offset'] ) ) {
			$task['offset'] = Task_Arguments::whole( 'offset', $arguments['offset'], 0 );
		}
		if ( isset( $arguments['internal_list_limit'] ) ) {
			$task['internal_list_limit'] = Task_Arguments::whole( 'internal_list_limit', $arguments['internal_list_limit'], 1, 1000 );
		}
		if ( isset( $arguments['backlinks_filters'] ) ) {
			$task['backlinks_filters'] = Task_Arguments::items( 'backlinks_filters', $arguments['backlinks_filters'] );
		}

		$client = new DataforSEO_Client();
		$result = $client->post(
			DataforSEO_Client::BASE_URL . '/v3/backlinks/domain_pages/live',
			$task
		);

		return array_merge(
			$result['tasks'][0]['result'][0] ?? array(),
			array( '_cost_usd' => $result['cost'] ?? 0 )
		);
	}
}
