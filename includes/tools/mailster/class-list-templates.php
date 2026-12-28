<?php

namespace Easy_MCP_AI\Tools\Mailster;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Templates extends Base_Tool {

    use Mailster_Tool;

    public function get_name() {
        return 'wp_mailster_list_templates';
    }

    public function get_description() {
        return 'Lists the email templates installed in Mailster. Returns { templates: [{ slug, name, default, files: [{ file, name }] }] }: `files` are the layouts of a template.' . ( Post_Type_Tool_Hint::may_describe( 'wp_mailster_create_draft' ) ? ' Start a draft from one with `template` and `template_file` of wp_mailster_create_draft.' : '' ) . ' Requires edit_newsletters.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => new \stdClass(),
            'required'   => array(),
        );
    }

    public function execute( array $arguments ) {
        Mailster_Store::require_available();
        $templates = array();
        foreach ( Mailster_Store::templates() as $slug => $files ) {
            $templates[] = array(
                'slug'    => $slug,
                'name'    => self::name_in( $files['index.html'] ?? null, 'name', $slug ),
                'default' => \mailster_option( 'default_template' ) === $slug,
                'files'   => array_map(
                    static function ( string $file, $data ): array {
                        return array(
                            'file' => $file,
                            'name' => self::name_in( $data, 'label', $file ),
                        );
                    },
                    array_keys( $files ),
                    $files
                ),
            );
        }
        return array( 'templates' => $templates );
    }

    private static function name_in( $data, string $field, string $fallback ): string {
        return is_array( $data ) && ! empty( $data[ $field ] ) ? (string) $data[ $field ] : $fallback;
    }
}
