<?php

namespace Easy_MCP_AI\Tools\Custom_Post_Type_UI;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Registration_Slug;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Get_Definition extends Base_Tool {

    use Cptui_Tool;

    abstract protected function kind(): string;

    public function get_description() {
        $label = Registration_Slug::label( $this->kind() );
        $extra = 'post_type' === $this->kind()
            ? ' `content_tools` says whether the custom post type item tools reach its items now, and why not.'
            : '';
        return sprintf( 'Reads one %1$s Custom Post Type UI defines, by `slug`: every setting its screen has, as the screen shows them (a post type\'s description as HTML). Settings and labels another plugin added are kept by the update tools but not returned. Returns { slug, settings, code_names, registered%2$s }. `code_names` are the PHP callback and class names an administrator may have set in CPT UI\'s screen; these tools never change them. `registered` is whether WordPress registered it on this request (a change saved by these tools registers from the next request).%3$s Requires Custom Post Type UI and manage_options.', $label, 'post_type' === $this->kind() ? ', content_tools' : '', $extra );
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
            'properties' => array(
                'slug' => array(
                    'type'        => 'string',
                    'description' => sprintf( 'The %s slug: its slug in Custom Post Type UI.', Registration_Slug::label( $this->kind() ) ),
                ),
            ),
            'required'   => array( 'slug' ),
        );
    }

    public function execute( array $arguments ) {
        Cptui_Definitions::require_available();
        $slug = $arguments['slug'] ?? null;
        return Cptui_Definitions::present( $this->kind(), (string) $slug, Cptui_Definitions::require_definition( $this->kind(), $slug ) );
    }
}
