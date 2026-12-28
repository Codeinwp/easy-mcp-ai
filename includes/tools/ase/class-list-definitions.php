<?php

namespace Easy_MCP_AI\Tools\Ase;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class List_Definitions extends Base_Tool {

    use Ase_Tool;

    public function get_name() {
        return 'wp_ase_list_definitions';
    }

    public function get_description() {
        return 'Lists what Admin and Site Enhancements (ASE) Pro\'s Custom Content Types define: field groups, custom post types, custom taxonomies and options pages, published and draft. Optional: `kind`, for one of them. Returns { definitions: [{ id, kind, title, status, key?, fields? }] }: id is what the tools that read, change or delete one definition take, key is the registered slug (an options page\'s menu slug), fields is how many a field group has. Requires ASE Pro with Custom Content Types on, and manage_options.';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    public function get_annotations() {
        return $this->ase_annotations( 'read' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'kind' => array(
                    'type'        => 'string',
                    'enum'        => array( 'field_group', 'post_type', 'taxonomy', 'options_page' ),
                    'description' => 'Only this kind. Default all.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        Ase::require_available();
        $kinds = array_keys( Definitions::KINDS );
        $kind  = $arguments['kind'] ?? null;
        if ( null !== $kind ) {
            $this->refuse_unless_one_of( 'kind', $kind, $kinds, $kind, implode( ', ', $kinds ) );
            $kinds = array( $kind );
        }
        $definitions = array();
        foreach ( $kinds as $kind ) {
            foreach ( Definitions::posts( $kind ) as $post ) {
                $row = array(
                    'id'     => (int) $post->ID,
                    'kind'   => $kind,
                    'title'  => (string) $post->post_title,
                    'status' => (string) $post->post_status,
                );
                if ( 'field_group' === $kind ) {
                    $row['fields'] = count( Field_Groups::meta( $post->ID, 'fields' ) );
                } else {
                    $row['key'] = Definitions::key( $kind, $post );
                }
                $definitions[] = $row;
            }
        }
        return array( 'definitions' => $definitions );
    }
}
