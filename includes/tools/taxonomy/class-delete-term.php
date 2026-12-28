<?php
namespace Easy_MCP_AI\Tools\Taxonomy;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Hidden_Post_Types;
use Easy_MCP_AI\Tools\Delete_Outcome;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Term extends Base_Tool {

    public function get_name() {
        return 'wp_delete_term';
    }

    public function get_description() {
        return 'Deletes a term from any taxonomy exposed in the REST API (show_in_rest), or one hidden from it that has an admin screen (`wp_get_taxonomies` marks it `rest_api: false`); WooCommerce attribute taxonomies (pa_*) are not. Required: `term_id`, `taxonomy`. Returns { deleted: true, term_id, taxonomy }. Capability resolved dynamically via taxonomy cap->delete_terms. Note: deleting a term removes the term-object relationships but does not delete the related posts. Deletes through the taxonomy\'s own REST route, so a taxonomy registered under a custom `rest_namespace` works too. If the term still exists after WordPress answers (a plugin or theme answered the request in its place), the call is an error.';
    }

    public function get_category() {
        return 'taxonomy';
    }

    public function get_required_capability() {
        return 'read';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'term_id'  => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the term to delete.',
                ),
                'taxonomy' => array(
                    'type'        => 'string',
                    'description' => 'The taxonomy slug.',
                ),
            ),
            'required'   => array( 'term_id', 'taxonomy' ),
        );
    }

    public function describe( array $arguments ) {
        return Hidden_Post_Types::run_for_taxonomy(
            $arguments['taxonomy'] ?? null,
            function () use ( $arguments ): string {
                return $this->preview( $arguments );
            }
        );
    }

    private function preview( array $arguments ): string {
        $id       = isset( $arguments['term_id'] ) ? (int) $arguments['term_id'] : 0;
        $taxonomy = isset( $arguments['taxonomy'] ) ? (string) $arguments['taxonomy'] : '';
        $route    = $id > 0 ? $this->preview_collection_route( $taxonomy ) : null;
        if ( null === $route ) {
            return '';
        }
        $term = $this->peek( $route . '/' . $id, 'id,name,count' );
        if ( ! $term ) {
            return '';
        }
        return sprintf(
            /* translators: 1: term name, 2: taxonomy, 3: term id, 4: number of posts */
            __( "Permanently delete the %2\$s '%1\$s' (ID %3\$d), currently on %4\$d post(s); this cannot be undone.", 'easy-mcp-ai' ),
            self::rest_title( $term, 'name' ), $taxonomy, $id, isset( $term['count'] ) ? (int) $term['count'] : 0
        );
    }

    private function preview_collection_route( string $taxonomy ): ?string {
        $tax_obj = '' !== $taxonomy && function_exists( 'get_taxonomy' ) ? \get_taxonomy( $taxonomy ) : null;
        if ( ! $tax_obj || ! Hidden_Post_Types::may_read_taxonomy( $taxonomy, $tax_obj ) ) {
            return null;
        }
        $rest_base = ! empty( $tax_obj->rest_base ) ? $tax_obj->rest_base : $taxonomy;
        if ( ! preg_match( '/^[A-Za-z0-9_-]+$/', $rest_base ) ) {
            return null;
        }
        try {
            $namespace = List_Terms::taxonomy_rest_namespace( $tax_obj, $taxonomy );
        } catch ( \Throwable $e ) {
            return null;
        }
        return '/' . $namespace . '/' . $rest_base;
    }

    public function precheck( array $arguments ): void {
        $this->precheck_other_taxonomy( $arguments, 'term_id', is_string( $arguments['taxonomy'] ?? null ) ? $arguments['taxonomy'] : '', 'delete' );
        $this->refuse_switched_off_term_route( 'DELETE', $arguments['taxonomy'] ?? null, true );
    }

    public function execute( array $arguments ) {
        return Hidden_Post_Types::run_for_taxonomy(
            $arguments['taxonomy'] ?? null,
            function () use ( $arguments ): array {
                return $this->delete_term( $arguments );
            }
        );
    }

    private function delete_term( array $arguments ): array {
        $this->validate_required( $arguments, array( 'term_id', 'taxonomy' ) );
        $term_id  = $this->parse_required_id( $arguments['term_id'], 'term_id' );
        $taxonomy = $this->validate_rest_route_segment( $arguments['taxonomy'], 'taxonomy' );

        $tax_obj = get_taxonomy( $taxonomy );
        if ( ! $tax_obj ) {
            throw new \InvalidArgumentException(
                sprintf( 'Unknown taxonomy: %s', $taxonomy ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
        $this->refuse_non_rest_taxonomy( $taxonomy, $tax_obj );
        $rest_base = ! empty( $tax_obj->rest_base ) ? $tax_obj->rest_base : $taxonomy;
        $rest_base = $this->validate_rest_route_segment( $rest_base, 'rest_base' );

        $namespace = List_Terms::taxonomy_rest_namespace( $tax_obj, $taxonomy );

        $this->refuse_other_taxonomy( $term_id, $taxonomy, 'delete' );

        $this->refuse_switched_off_term_route( 'DELETE', $taxonomy, true );
        $this->rest_request( 'DELETE', '/' . $namespace . '/' . $rest_base . '/' . $term_id, array( 'force' => true ) );
        Delete_Outcome::require_term_gone( $term_id, $taxonomy, 'term ' . $term_id );

        return array(
            'deleted'  => true,
            'term_id'  => $term_id,
            'taxonomy' => $taxonomy,
        );
    }
}
