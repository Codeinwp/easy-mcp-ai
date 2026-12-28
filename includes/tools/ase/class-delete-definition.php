<?php

namespace Easy_MCP_AI\Tools\Ase;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Definition extends Base_Tool {

    use Ase_Tool;

    public function get_name() {
        return 'wp_ase_delete_definition';
    }

    public function get_description() {
        return 'Moves a field group, custom post type, custom taxonomy or options page of Admin and Site Enhancements (ASE) Pro to the trash, so ASE no longer registers it. Its content stays in the database: a post type\'s posts, a taxonomy\'s terms, the values of a field group or options page; restoring the definition in wp-admin brings them back. Required: `id`. Returns { deleted, id, kind, title, status, settings, left_behind, notice }: settings is the definition as it was, left_behind how many items or values stay. Refused on a site without a trash (EMPTY_TRASH_DAYS 0). Requires ASE Pro 9.5 with Custom Content Types on, and manage_options.';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    public function get_annotations() {
        return $this->ase_annotations( 'delete' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'id' => array(
                    'type'        => 'integer',
                    'description' => 'The definition\'s ID.',
                ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function execute( array $arguments ) {
        Ase::require_writable();
        $id = $this->parse_required_id( $arguments['id'] ?? null, 'id' );
        if ( ! constant( 'EMPTY_TRASH_DAYS' ) ) {
            throw Definitions::refused( 'This site has no trash (EMPTY_TRASH_DAYS is 0), so the definition would be deleted for good.' );
        }
        return $this->while_locked(
            static function ( callable $keep ) use ( $id ): array {
                list( $kind, $post ) = Definitions::find( $id );
                $before              = Definitions::read( $kind, $post );
                $left                = self::left_behind( $kind, $post );
                Definitions::require_strict_allows( $kind, $before['settings'], 'trash' );
                $keep();
                if ( ! \wp_trash_post( $id ) || 'trash' !== \get_post_status( $id ) ) {
                    throw \Easy_MCP_AI\MCP\Detailed_Runtime_Error::fitted( sprintf( 'WordPress did not move definition %d to the trash.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                return array( 'deleted' => true ) + array( 'status' => 'trash' ) + $before + array(
                    'left_behind' => $left,
                    'notice'      => null === $left
                        ? 'What it holds stays in the database; it could not be counted.'
                        : sprintf( '%d item(s) or value(s) it holds stay in the database. Restore the definition from the trash in wp-admin to use them again.', $left ),
                );
            }
        );
    }

    private static function left_behind( string $kind, \WP_Post $post ): ?int {
        global $wpdb;
        if ( 'field_group' === $kind ) {
            return Ase::values_held( array_map( 'intval', array_column( Field_Groups::meta( $post->ID, 'fields' ), 'id' ) ) );
        }
        $key = Definitions::key( $kind, $post );
        if ( 'options_page' === $kind ) {
            return Definitions::options_page_values( $key, (string) \get_post_meta( $post->ID, 'options_page_title', true ) );
        }
        // phpcs:disable WordPress.DB.DirectDatabaseQuery
        $count = 'post_type' === $kind
            ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s", $key ) )
            : $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", $key ) );
        // phpcs:enable
        return null === $count ? null : (int) $count;
    }
}
