<?php
namespace Easy_MCP_AI\Tools\Taxonomy;

use Easy_MCP_AI\Multilingual\Translation_Write;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Posts\Update_Post;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Category extends Base_Tool {

    public function get_name() {
        return 'wp_update_category';
    }

    public function get_description() {
        return 'Updates an existing WordPress category (PATCH semantics). Required: `category_id`. Optional: `name`, `slug`, `description`, `parent` (set to 0 to make top-level, or another category ID to re-nest). Returns { id, name, slug }. Changing `parent` restructures the category tree immediately. Passing an empty string for `description` preserves the existing value (it is not cleared) — omit the field, or edit in wp-admin, to blank it. An empty string for `slug` is also silently ignored (the existing slug is preserved), unlike `wp_update_term`, which rejects an empty slug with an error. A call that sends no field to change (only empty values) is refused, with nothing saved.' . Translation_Write::term_description();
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
                'category_id' => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the category to update.',
                ),
                'name'        => array(
                    'type'        => 'string',
                    'description' => 'The new name for the category.',
                ),
                'slug'        => array(
                    'type'        => 'string',
                    'description' => 'The new slug for the category.',
                ),
                'description' => array(
                    'type'        => 'string',
                    'description' => 'The new description for the category. WordPress keeps the HTML it allows in a term description, such as links and bold text.',
                ),
                'parent'      => array(
                    'type'        => 'integer',
                    'description' => 'The new parent category ID.',
                ),
            ) + Translation_Write::term_properties(),
            'required'   => array( 'category_id' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->precheck_other_taxonomy( $arguments, 'category_id', 'category', 'update' );
        self::parent_param( $arguments );
        try {
            $category_id = $this->parse_required_id( $arguments['category_id'] ?? null, 'category_id' );
        } catch ( \InvalidArgumentException $e ) {
            return;
        }
        $this->update_params( $arguments );
        Translation_Write::plan_term( $arguments, 'category', $category_id );
    }

    private static function parent_param( array $arguments ): ?int {
        if ( ! isset( $arguments['parent'] ) ) {
            return null;
        }
        if ( ! Update_Post::is_whole_number( $arguments['parent'] ) || (int) $arguments['parent'] < 0 ) {
            throw new \InvalidArgumentException( \Easy_MCP_AI\MCP\Refusal_Text::fit( 'parent must be the ID of a category (an integer), or 0 for the top level; got %s. Nothing was saved.', array( Update_Post::shown( $arguments['parent'] ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return (int) $arguments['parent'];
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'category_id' ) );

        $category_id = $this->parse_required_id( $arguments['category_id'], 'category_id' );
        $this->refuse_other_taxonomy( $category_id, 'category', 'update' );
        $params = $this->update_params( $arguments );

        $translation = Translation_Write::plan_term( $arguments, 'category', $category_id, true );
        $data        = $this->rest_request( $translation->alone( $params, $arguments ) ? 'GET' : 'POST', '/wp/v2/categories/' . $category_id, $params );

        return array(
            'id'   => $data['id'],
            'name' => $data['name'],
            'slug' => $data['slug'],
        ) + $translation->finish( $category_id );
    }

    private function update_params( array $arguments ): array {
        $parent = self::parent_param( $arguments );
        $params = array();

        if ( isset( $arguments['name'] ) ) {
            $params['name'] = sanitize_text_field( $arguments['name'] );
        }

        if ( ! empty( $arguments['slug'] ) ) {
            $params['slug'] = sanitize_title( $arguments['slug'] );
        }

        if ( isset( $arguments['description'] ) && '' !== $arguments['description'] ) {
            $params['description'] = self::markup_arg( $arguments, 'description' );
        }

        if ( null !== $parent ) {
            $params['parent'] = $parent;
        }

        if ( array() === $params && ! Translation_Write::asked( $arguments ) ) {
            throw new \InvalidArgumentException( 'At least one updateable field (name, slug, description, parent) must be provided; an empty slug or description is ignored. Nothing was changed.' );
        }
        return $params;
    }
}
