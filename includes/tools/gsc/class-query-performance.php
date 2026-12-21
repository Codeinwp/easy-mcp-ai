<?php
namespace Easy_MCP_AI\Tools\GSC;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\GSC\GSC_Client;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Query_Performance extends Base_Tool {

    const GENERATIVE_AI_TYPES = array( 'web', 'webmultimodal', 'discover' );

    public function get_name() { return 'wp_gsc_query_performance'; }

    public function get_description() {
        return 'Queries Google Search Console performance data. Returns clicks, impressions, CTR, and average position (no position for discover and googleNews). Supports grouping by one or more dimensions (query, page, country, device, date, hour, searchAppearance, brandedClassification). Filtering supports only query, page, country, device, searchAppearance, and brandedClassification — date and hour are group-by dimensions only and cannot be used in `filters`. Covers web, news, image, video, discover, googleNews, and webMultimodal (Google Lens, Circle to Search, image uploads) search types. `scope: generativeAi` limits the data to AI Overviews, AI Mode and other generative AI features (web, webMultimodal and discover only; data from 2026-05-18; rows carry no position). Requires a Google service-account credential configured under Easy MCP AI → Tools → Connections.';
    }

    public function get_category() { return 'gsc'; }

    public function get_required_capability() { return 'manage_options'; }

    public function get_annotations() {
        return array(
            'title'           => 'Query Search Console performance',
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => true,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'site_url'         => array( 'type' => 'string', 'description' => 'Property URL. Uses configured default if omitted.' ),
                'start_date'       => array( 'type' => 'string', 'description' => 'Start date in YYYY-MM-DD format.' ),
                'end_date'         => array( 'type' => 'string', 'description' => 'End date in YYYY-MM-DD format.' ),
                'dimensions'       => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'string', 'enum' => array( 'query', 'page', 'country', 'device', 'date', 'hour', 'searchAppearance', 'brandedClassification' ) ),
                    'description' => 'Dimensions to group results by. Omit for site totals.',
                    'default'     => array(),
                ),
                'search_type'      => array( 'type' => 'string', 'enum' => array( 'web', 'news', 'image', 'video', 'discover', 'googleNews', 'webMultimodal' ), 'default' => 'web', 'description' => 'Search type to filter by (case-sensitive).' ),
                'scope'            => array( 'type' => 'string', 'enum' => array( 'overall', 'generativeAi' ), 'description' => 'overall (Google\'s default): all results, generative AI features included. generativeAi: only AI Overviews, AI Mode and other generative AI features; only with search_type web, webMultimodal or discover.' ),
                'filters'          => array(
                    'type'        => 'array',
                    'description' => 'Dimension filters. Each filter: {dimension, operator, expression}. Operators: equals, notEquals, contains, notContains, includingRegex, excludingRegex. `dimension` must be one of query, page, country, device, searchAppearance, brandedClassification — date and hour are not filterable (group-by only) and are rejected. brandedClassification takes equals only, with BRANDED or NON_BRANDED, and neither it nor a brandedClassification grouping can be combined with a query filter.',
                    'items'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'dimension'  => array( 'type' => 'string', 'enum' => array( 'query', 'page', 'country', 'device', 'searchAppearance', 'brandedClassification' ) ),
                            'operator'   => array( 'type' => 'string' ),
                            'expression' => array( 'type' => 'string' ),
                        ),
                        'required' => array( 'dimension', 'operator', 'expression' ),
                    ),
                    'default' => array(),
                ),
                'aggregation_type' => array( 'type' => 'string', 'enum' => array( 'auto', 'byPage', 'byProperty', 'byNewsShowcasePanel' ), 'default' => 'auto', 'description' => 'How data is aggregated.' ),
                'data_state'       => array( 'type' => 'string', 'enum' => array( 'final', 'all', 'hourly_all' ), 'default' => 'final', 'description' => 'Data freshness. hourly_all requires the "hour" dimension to be included.' ),
                'row_limit'        => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 25000, 'default' => 1000, 'description' => 'Maximum rows to return.' ),
                'start_row'        => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0, 'description' => 'Pagination offset.' ),
            ),
            'required' => array( 'start_date', 'end_date' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'start_date', 'end_date' ) );
        foreach ( array( 'start_date', 'end_date' ) as $field ) {
            if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $arguments[ $field ] ) ) {
                throw new \InvalidArgumentException( "{$field} must be in YYYY-MM-DD format." ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( strcmp( $arguments['end_date'], $arguments['start_date'] ) < 0 ) {
            throw new \InvalidArgumentException( "end_date ({$arguments['end_date']}) must be on or after start_date ({$arguments['start_date']})." ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        $data_state = $arguments['data_state'] ?? 'final';
        $dimensions = isset( $arguments['dimensions'] ) ? array_map( 'strval', (array) $arguments['dimensions'] ) : array();
        if ( 'hourly_all' === $data_state && ! in_array( 'hour', $dimensions, true ) ) {
            throw new \InvalidArgumentException( 'data_state=hourly_all requires the "hour" dimension to be included.' );
        }
        if ( isset( $arguments['filters'] ) && ! is_array( $arguments['filters'] ) ) {
            throw new \InvalidArgumentException( 'filters must be an array of {dimension, operator, expression} objects, e.g. [{"dimension": "query", "operator": "contains", "expression": "seo"}].' );
        }

        $search_type = $arguments['search_type'] ?? 'web';
        if ( isset( $arguments['scope'] ) && 'generativeai' === self::compact( $arguments['scope'] ) && ! in_array( self::compact( $search_type ), self::GENERATIVE_AI_TYPES, true ) ) {
            throw new \InvalidArgumentException( sprintf( 'scope generativeAi works only with search_type web, webMultimodal or discover, not "%s". Nothing was sent to Google.', is_scalar( $search_type ) ? (string) $search_type : gettype( $search_type ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        $site_url = ! empty( $arguments['site_url'] )
            ? GSC_Client::validate_site_url( (string) $arguments['site_url'] )
            : GSC_Client::default_site_url();

        $body = array(
            'startDate'       => $arguments['start_date'],
            'endDate'         => $arguments['end_date'],
            'type'            => $search_type,
            'aggregationType' => $arguments['aggregation_type'] ?? 'auto',
            'dataState'       => $data_state,
            'rowLimit'        => (int) ( $arguments['row_limit'] ?? 1000 ),
            'startRow'        => (int) ( $arguments['start_row'] ?? 0 ),
        );

        if ( isset( $arguments['scope'] ) ) {
            $body['scope'] = $arguments['scope'];
        }

        if ( ! empty( $dimensions ) ) {
            $body['dimensions'] = $dimensions;
        }

        if ( ! empty( $arguments['filters'] ) ) {
            $allowed_ops  = array( 'equals', 'notEquals', 'contains', 'notContains', 'includingRegex', 'excludingRegex' );
            $allowed_dims = array( 'query', 'page', 'country', 'device', 'searchAppearance', 'brandedClassification' );
            $filters      = array();
            foreach ( $arguments['filters'] as $f ) {
                $dim  = (string) ( $f['dimension'] ?? '' );
                $op   = $f['operator'] ?? '';
                $expr = (string) ( $f['expression'] ?? '' );
                if ( ! in_array( $dim, $allowed_dims, true ) ) {
                    throw new \InvalidArgumentException( 'Invalid filter dimension "' . $dim . '". Must be one of: ' . implode( ', ', $allowed_dims ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                if ( ! in_array( $op, $allowed_ops, true ) ) {
                    throw new \InvalidArgumentException( 'Invalid filter operator.' );
                }
                if ( 'brandedClassification' === $dim && 'equals' !== $op ) {
                    throw new \InvalidArgumentException( 'A brandedClassification filter takes the equals operator only. Nothing was sent to Google.' );
                }
                if ( strlen( $expr ) > 4096 ) {
                    throw new \InvalidArgumentException( 'Filter expression exceeds 4096 characters.' );
                }
                $filters[] = array(
                    'dimension'  => $dim,
                    'operator'   => $op,
                    'expression' => $expr,
                );
            }
            $branded = in_array( 'brandedclassification', array_map( array( self::class, 'compact' ), $dimensions ), true ) || in_array( 'brandedClassification', array_column( $filters, 'dimension' ), true );
            if ( $branded && in_array( 'query', array_column( $filters, 'dimension' ), true ) ) {
                throw new \InvalidArgumentException( 'Filtering or grouping by brandedClassification cannot be combined with a query filter. Nothing was sent to Google.' );
            }
            $body['dimensionFilterGroups'] = array(
                array(
                    'groupType' => 'and',
                    'filters'   => $filters,
                ),
            );
        }

        $encoded_site = rawurlencode( $site_url );
        $url          = "https://www.googleapis.com/webmasters/v3/sites/{$encoded_site}/searchAnalytics/query";

        $data = GSC_Client::post( $url, $body );

        $result = array(
            'rows'                    => $data['rows'] ?? array(),
            'responseAggregationType' => $data['responseAggregationType'] ?? null,
            'row_count'               => count( $data['rows'] ?? array() ),
        );
        return $result;
    }

    private static function compact( $value ): ?string {
        return is_string( $value ) ? strtolower( str_replace( '_', '', $value ) ) : null;
    }
}
