<?php
namespace Easy_MCP_AI\Tools\Taxonomy;

use Easy_MCP_AI\Multilingual\Translation_Write;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Create_Category extends Base_Tool {

    public function get_name() {
        return 'wp_create_category';
    }

    public function get_description() {
        return 'Creates a new WordPress category (hierarchical taxonomy). Required: `name`. Optional: `slug` (auto-derived from name if omitted), `description`, `parent` (ID of parent category — 0 = top-level; categories support nesting unlike tags). Returns { id, name, slug }. A duplicate name under the same parent is rejected with a term_exists error; a same-named category under a different parent is allowed and its slug gets a numeric suffix (e.g. news-2) to stay unique.' . Translation_Write::term_description();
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
                    'description' => 'The name for the category.',
                ),
                'slug'        => array(
                    'type'        => 'string',
                    'description' => 'The slug for the category.',
                ),
                'description' => array(
                    'type'        => 'string',
                    'description' => 'The description for the category. WordPress keeps the HTML it allows in a term description, such as links and bold text.',
                ),
                'parent'      => array(
                    'type'        => 'integer',
                    'description' => 'The parent category ID.',
                ),
            ) + Translation_Write::term_properties(),
            'required'   => array( 'name' ),
        );
    }

    public function precheck( array $arguments ): void {
        Translation_Write::plan_term( $arguments, 'category', null );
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

        if ( isset( $arguments['parent'] ) ) {
            $params['parent'] = self::optional_id_arg( $arguments['parent'], 'parent', 'the ID of a category, or 0 for none' );
        }

        $translation = Translation_Write::plan_term( $arguments, 'category', null, true );
        $params     += $translation->create_params();
        $data        = $translation->save(
            function () use ( $params ) {
                return $this->rest_request( 'POST', '/wp/v2/categories', $params );
            },
            (int) ( $params['parent'] ?? 0 )
        );

        return array(
            'id'   => $data['id'],
            'name' => $data['name'],
            'slug' => $data['slug'],
        ) + $translation->finish( (int) $data['id'] );
    }
}
