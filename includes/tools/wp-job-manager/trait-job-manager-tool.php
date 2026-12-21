<?php

namespace Easy_MCP_AI\Tools\WP_Job_Manager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Job_Manager_Tool {

    public function get_category() {
        return 'wp-job-manager';
    }

    protected function job_annotations( bool $read_only, bool $idempotent, bool $open_world = false ): array {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => $read_only,
            'destructiveHint' => false,
            'idempotentHint'  => $idempotent,
            'openWorldHint'   => $open_world,
        );
    }

    public function describe( array $arguments ) {
        $post = is_numeric( $arguments['id'] ?? null ) ? get_post( (int) $arguments['id'] ) : null;
        return self::generic_description( $this, $arguments ) . ( is_object( $post ) && Job_Listings::POST_TYPE === $post->post_type ? sprintf( '. Listing #%1$d is "%2$s".', (int) $post->ID, (string) $post->post_title ) : '' );
    }

    public function approval_details( array $arguments ): ?array {
        return self::generic_details( $this, $arguments );
    }
}
