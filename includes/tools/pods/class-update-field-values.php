<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Field_Values extends Base_Tool {

    use Pods_Tool;

    public function get_name() {
        return 'wp_pods_update_field_values';
    }

    public function get_description() {
        return 'Writes Pods field values of a post, page or custom post type item whose type a pod of the Pods plugin covers, through Pods itself, so each value is stored where Pods reads it (post meta, the pod\'s table, Pods\' relationship table)' . ( Post_Type_Tool_Hint::may_describe( 'wp_update_post_meta' ) ? '; use this rather than wp_update_post_meta for Pods fields' : '' ) . '. Fields not sent keep their values. Required: `post_id`, `values`: field names and values, e.g. { "subtitle": "Part two", "related_pages": [12, 19] } (relationship and file fields take a list of ids, which replaces the current list). The post\'s own columns (title, content, status …) are refused: change them with the post tools. An attachment\'s Pods fields are refused: Pods would save the attachment itself with them. Returns { updated, post_id, pod, fields?, hidden_fields?, stored_differently?, notice? } with every written field read back through Pods (one Pods\' access settings hide from this account named in hidden_fields instead; no fields at all, with a notice, when a save hook took the post out of this account\'s reach); stored_differently lists any field Pods saved as another value. Requires Pods 3.1+ and permission to edit the post.';
    }

    public function get_required_capability() {
        return 'edit_posts';
    }

    public function get_annotations() {
        return $this->pods_annotations( 'write' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'post_id' => array(
                    'type'        => 'integer',
                    'description' => 'The post\'s id.',
                ),
                'values'  => array(
                    'type'        => 'object',
                    'description' => 'Field name => value. Text, numbers, true/false, null, or a list of ids for relationship and file fields.',
                ),
            ),
            'required'   => array( 'post_id', 'values' ),
        );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_available();
        $post_id  = $this->parse_required_id( $arguments['post_id'] ?? null, 'post_id' );
        $pod      = Get_Field_Values::pod_of_post( $post_id );
        $pod_name = (string) $pod->get_arg( 'name' );
        if ( 'media' === (string) $pod->get_arg( 'type' ) ) {
            throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error( sprintf( 'Post %d is an attachment, whose Pods fields are not written here. Nothing was changed.', $post_id ), 'Pods saves the attachment itself when it writes a media pod\'s fields: its modified date moves and WordPress\'s save filters run over its title and description.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $tools    = Post_Type_Tool_Hint::reachable_list( array( 'wp_update_post', 'wp_update_page', 'wp_update_cpt_item' ) );
        $values   = Pods_Api::values( $arguments, $pod, '' === $tools ? 'the post tools change those' : 'change the post\'s own fields with ' . $tools, $post_id );
        $names    = array_map( 'strval', array_keys( $values ) );
        $before   = Pods_Api::read( Get_Field_Values::load( $pod_name, $post_id ), $pod, $names );
        if ( Pods_Api::already_stored( $pod, $values, $before ) ) {
            return self::reply( false, $post_id, $pod, $before, array(), 'Every field sent already holds that value, so nothing was saved.' );
        }
        $saved    = (int) Pods_Api::save(
            static function () use ( $pod_name, $post_id, $values ) {
                return \pods( $pod_name, $post_id )->save( $values );
            },
            'save the fields',
            $pod,
            $values
        );
        if ( $saved !== $post_id ) {
            throw new \RuntimeException( sprintf( 'Pods answered item %1$d for a save of post %2$d%3$s.', $saved, $post_id, Post_Type_Tool_Hint::may_reach( 'wp_pods_get_field_values' ) ? '; check both with wp_pods_get_field_values' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $lost = self::out_of_reach( true, $post_id, $pod_name, 'Pods saved the values, but this account can no longer edit the post (edit_post), so they were not read back: whether Pods kept them as sent is not known, and they are not shown.' );
        if ( null !== $lost ) {
            return $lost;
        }
        if ( get_post_type( $post_id ) !== $pod_name ) {
            return array(
                'updated' => true,
                'post_id' => $post_id,
                'pod'     => $pod_name,
                'notice'  => 'Pods saved the values, but a save hook made the post another type, so they were not read back as this pod\'s fields: whether Pods kept them as sent is not known, and they are not shown.',
            );
        }
        $fields  = Pods_Api::read( Get_Field_Values::load( $pod_name, $post_id ), $pod, $names );
        $answer  = Pods_Api::after_save( $pod, $before, $fields );
        return self::reply( $answer['updated'], $post_id, $pod, $fields, Pods_Api::stored_differently( $values, $fields ), $answer['notice'] );
    }

    private static function reply( bool $changed, int $post_id, $pod, array $fields, array $differ, ?string $notice ): array {
        $lost = self::out_of_reach( $changed, $post_id, (string) $pod->get_arg( 'name' ), trim( $notice . ' This account can no longer edit the post (edit_post), so the values are not shown.' ) );
        if ( null !== $lost ) {
            return $lost;
        }
        $access = Pods_Api::readable( $pod, $post_id );
        $shown  = array_flip( $access['readable'] );
        $result = array(
            'updated' => $changed,
            'post_id' => $post_id,
            'pod'     => (string) $pod->get_arg( 'name' ),
            'fields'  => array_intersect_key( $fields, $shown ),
        );
        $hidden = array_keys( array_diff_key( $fields, $shown ) );
        if ( array() !== $hidden ) {
            $result['hidden_fields'] = $hidden;
        }
        if ( null !== $notice ) {
            $result['notice'] = $notice;
        }
        $differ = array_intersect_key( $differ, $shown );
        if ( array() !== $differ ) {
            $result['stored_differently'] = $differ;
        }
        return Pods_Api::masked( $result, $pod, array( 'fields', 'stored_differently' ) );
    }

    private static function out_of_reach( bool $changed, int $post_id, string $pod_name, string $notice ): ?array {
        if ( current_user_can( 'edit_post', $post_id ) ) {
            return null;
        }
        return array(
            'updated' => $changed,
            'post_id' => $post_id,
            'pod'     => $pod_name,
            'notice'  => $notice,
        );
    }
}
