<?php
namespace Easy_MCP_AI\Tools\DFS;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\DFS\DataforSEO_Client;
use Easy_MCP_AI\DFS\Task_Arguments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Backlinks_Live extends Base_Tool {

	const BROKEN_CONDITION = array( 'is_broken', '=', true );

	public function get_name() {
		return 'wp_dfs_backlinks_live';
	}

	public function get_description() {
		return 'Returns a paginated list of the individual backlinks pointing at a domain, subdomain or page: the linking page (`url_from`, `domain_from`, `anchor`, `dofollow`, `rank`), the target URL (`url_to`) with its `url_to_status_code` and `url_to_redirect_target`, and `first_seen` / `last_seen`. Set `broken_only` to list only links to a page responding with a 4xx or 5xx code (`is_broken`): who links to each broken page, to redirect it or ask the linking site to fix the link. For the broken pages themselves, each once with its backlink count, use the DataForSEO domain pages list. (meter: varies by plan; Backlinks is the most expensive API family)';
	}

	public function get_category() {
		return 'dfs';
	}

	public function get_required_capability() {
		return 'manage_options';
	}

	public function get_annotations() {
		return array(
			'title'           => 'Backlinks list',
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
					'description' => 'A domain or subdomain without https:// and www. (for example example.com), or a page as an absolute URL starting with http:// or https://.',
				),
				'broken_only'                => array(
					'type'        => 'boolean',
					'description' => 'List only backlinks to a page responding with a 4xx or 5xx status code (adds ["is_broken", "=", true] to filters, joined with "and").',
				),
				'mode'                       => array(
					'type'        => 'string',
					'enum'        => array( 'as_is', 'one_per_domain', 'one_per_anchor' ),
					'description' => 'as_is (every backlink, DataForSEO\'s default), one_per_domain or one_per_anchor.',
				),
				'limit'                      => array(
					'type'        => 'integer',
					'minimum'     => 1,
					'maximum'     => 1000,
					'default'     => 100,
					'description' => 'Maximum number of backlinks (1-1000, default 100).',
				),
				'offset'                     => array(
					'type'        => 'integer',
					'minimum'     => 0,
					'maximum'     => 20000,
					'description' => 'Pagination offset (0-20000); past that, use search_after_token.',
				),
				'search_after_token'         => array(
					'type'        => 'string',
					'description' => 'The search_after_token of the previous reply, to read past 20,000 rows; send every other argument as before.',
				),
				'filters'                    => array(
					'type'        => 'array',
					'items'       => (object) array(),
					'description' => 'DataForSEO filter conditions on the backlink fields, at most 8 (7 with broken_only), for example [["dofollow", "=", true], "and", ["rank", ">", 100]].',
				),
				'order_by'                   => array(
					'type'        => 'array',
					'items'       => array( 'type' => 'string' ),
					'maxItems'    => 3,
					'description' => 'Up to 3 sorting rules, for example ["rank,desc"].',
				),
				'backlinks_status_type'      => array(
					'type'        => 'string',
					'enum'        => array( 'all', 'live', 'lost' ),
					'description' => 'Which backlinks: all, live (DataForSEO\'s default) or lost.',
				),
				'include_subdomains'         => array(
					'type'        => 'boolean',
					'description' => 'Include the target\'s subdomains (DataForSEO\'s default true).',
				),
				'exclude_internal_backlinks' => array(
					'type'        => 'boolean',
					'description' => 'Leave out backlinks from the target\'s own subdomains (DataForSEO\'s default true).',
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
		if ( isset( $arguments['mode'] ) ) {
			$task['mode'] = Task_Arguments::one_of( 'mode', $arguments['mode'], array( 'as_is', 'one_per_domain', 'one_per_anchor' ) );
		}
		if ( isset( $arguments['offset'] ) ) {
			$task['offset'] = Task_Arguments::whole( 'offset', $arguments['offset'], 0, 20000 );
		}
		if ( isset( $arguments['search_after_token'] ) ) {
			$token = Task_Arguments::text( 'search_after_token', $arguments['search_after_token'] );
			if ( '' !== $token ) {
				$task['search_after_token'] = $token;
			}
		}

		$client = new DataforSEO_Client();
		$result = $client->post(
			DataforSEO_Client::BASE_URL . '/v3/backlinks/backlinks/live',
			$task
		);

		return array_merge(
			$result['tasks'][0]['result'][0] ?? array(),
			array( '_cost_usd' => $result['cost'] ?? 0 )
		);
	}
}
