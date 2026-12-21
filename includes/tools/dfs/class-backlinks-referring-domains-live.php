<?php
namespace Easy_MCP_AI\Tools\DFS;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\DFS\DataforSEO_Client;
use Easy_MCP_AI\DFS\Task_Arguments;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;
use Easy_MCP_AI\External_Data_Flag;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Backlinks_Referring_Domains_Live extends Base_Tool {

	public function get_name() {
		return 'wp_dfs_backlinks_referring_domains_live';
	}

	public function get_description() {
		return 'Returns a paginated list of individual referring domains pointing at a target domain, subdomain, or page. Each domain entry includes rank, backlink count, TLD distribution, and link types. (meter: varies by plan; Backlinks is the most expensive API family)';
	}

	public function get_category() {
		return 'dfs';
	}

	public function get_required_capability() {
		return 'manage_options';
	}

	public function get_annotations() {
		return array(
			'title'           => 'Backlinks referring domains list',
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
				'target'                => array(
					'type'        => 'string',
					'description' => 'The target domain, subdomain, or page URL (required).',
				),
				'limit'                 => array(
					'type'        => 'integer',
					'minimum'     => 1,
					'maximum'     => 1000,
					'default'     => 100,
					'description' => 'Maximum number of results (1-1000, default 100).',
				),
				'offset'                => array(
					'type'        => 'integer',
					'minimum'     => 0,
					'description' => 'Pagination offset.',
				),
				'order_by'              => array(
					'type'        => 'array',
					'items'       => (object) array(),
					'description' => 'Ordering for results.',
				),
				'filters'               => array(
					'type'        => 'array',
					'items'       => (object) array(),
					'description' => 'Filter conditions.',
				),
				'backlinks_filters'     => array(
					'type'        => 'array',
					'items'       => (object) array(),
					'description' => 'Backlink-specific filter conditions.',
				),
				'backlinks_status_type' => array(
					'type'        => 'string',
					'enum'        => array( 'all', 'live', 'lost' ),
					'description' => 'Backlink status filter: all, live, or lost.',
				),
				'include_subdomains'    => array(
					'type'        => 'boolean',
					'description' => 'Include subdomains in results.',
				),
				'include_indirect_links' => array(
					'type'        => 'boolean',
					'description' => 'Include links that reach the target through a redirect or a canonical page (DataForSEO\'s default true).',
				),
				'internal_list_limit'   => array(
					'type'        => 'integer',
					'minimum'     => 1,
					'maximum'     => 1000,
					'description' => 'Limit for internal lists (1-1000).',
				),
			),
		);
	}

	public function execute( array $arguments ) {
		if ( ! isset( $arguments['target'] ) || empty( $arguments['target'] ) ) {
			throw new \InvalidArgumentException(
				'target is required.'
			);
		}

		if ( isset( $arguments['mode'] ) ) {
			throw new \InvalidArgumentException(
				'mode is not an option of the referring domains list.' . ( Post_Type_Tool_Hint::may_reach( 'wp_dfs_backlinks_live' ) ? ' For one backlink per domain or per anchor, use wp_dfs_backlinks_live with mode.' : '' )
			);
		}

		$task = array( 'target' => (string) $arguments['target'] );
		if ( isset( $arguments['limit'] ) ) {
			$task['limit'] = Task_Arguments::whole( 'limit', $arguments['limit'], 1, 1000 );
		}
		if ( isset( $arguments['offset'] ) ) {
			$task['offset'] = Task_Arguments::whole( 'offset', $arguments['offset'], 0 );
		}
		if ( isset( $arguments['order_by'] ) ) {
			$task['order_by'] = Task_Arguments::order_by( $arguments['order_by'] );
		}
		if ( isset( $arguments['filters'] ) ) {
			$task['filters'] = Task_Arguments::filters( $arguments['filters'], null );
		}
		if ( isset( $arguments['backlinks_filters'] ) ) {
			$task['backlinks_filters'] = Task_Arguments::items( 'backlinks_filters', $arguments['backlinks_filters'] );
		}
		if ( isset( $arguments['backlinks_status_type'] ) ) {
			$task['backlinks_status_type'] = Task_Arguments::one_of( 'backlinks_status_type', $arguments['backlinks_status_type'], array( 'all', 'live', 'lost' ) );
		}
		if ( isset( $arguments['include_subdomains'] ) ) {
			$task['include_subdomains'] = External_Data_Flag::read( 'include_subdomains', $arguments['include_subdomains'] );
		}
		if ( isset( $arguments['include_indirect_links'] ) ) {
			$task['include_indirect_links'] = External_Data_Flag::read( 'include_indirect_links', $arguments['include_indirect_links'] );
		}
		if ( isset( $arguments['internal_list_limit'] ) ) {
			$task['internal_list_limit'] = Task_Arguments::whole( 'internal_list_limit', $arguments['internal_list_limit'], 1, 1000 );
		}

		$client = new DataforSEO_Client();
		$result = $client->post(
			DataforSEO_Client::BASE_URL . '/v3/backlinks/referring_domains/live',
			$task
		);

		return array_merge(
			$result['tasks'][0]['result'][0] ?? array(),
			array( '_cost_usd' => $result['cost'] ?? 0 )
		);

	}
}
