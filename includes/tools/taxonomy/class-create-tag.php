<?php
namespace Easy_MCP_AI\Tools\Taxonomy;

use Easy_MCP_AI\Multilingual\Translation_Write;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Tag extends Base_Tool {

    public function get_name() {
        return 'wp_create_tag';
    }

    public function get_description() {
        return 'Creates a new WordPress tag (flat taxonomy — no hierarchy, no `parent`). Required: `name`. Optional: `slug` (auto-derived from name if omitted), `description`. Returns { id, name, slug }. Tags are unique by slug; a duplicate slug triggers an error. For hierarchical terms use `wp_create_category` instead.' . Translation_Write::term_description();
    }

    public function get_category() {
        return 'taxonomy';
    }

    public function get_required_capability() {
        return 'manage_categories';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'name'        => array(
                    'type'        => 'string',
                    'description' => 'The name for the tag.',
                ),
                'slug'        => array(
                    'type'        => 'string',
                    'description' => 'The slug for the tag.',
                ),
                'description' => array(
                    'type'        => 'string',
                    'description' => 'The description for the tag. WordPress keeps the HTML it allows in a term description, such as links and bold text.',
                ),
            ) + Translation_Write::term_properties(),
            'required'   => array( 'name' ),
        );
    }

    public function precheck( array $arguments ): void {
        Translation_Write::plan_term( $arguments, 'post_tag', null );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'name' ) );

        $params = array(
            'name' => sanitize_text_field( $arguments['name'] ),
        );

        if ( ! empty( $arguments['slug'] ) ) {
            $params['slug'] = sanitize_title( $arguments['slug'] );
        }

        if ( isset( $arguments['description'] ) ) {
            $params['description'] = self::markup_arg( $arguments, 'description' );
        }

        $translation = Translation_Write::plan_term( $arguments, 'post_tag', null, true );
        $params     += $translation->create_params();
        $data        = $translation->save(
            function () use ( $params ) {
                return $this->rest_request( 'POST', '/wp/v2/tags', $params );
            }
        );

        return array(
            'id'   => $data['id'],
            'name' => $data['name'],
            'slug' => $data['slug'],
        ) + $translation->finish( (int) $data['id'] );
    }
}
