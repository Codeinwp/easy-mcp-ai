<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Field_Values extends Base_Tool {

    use Pods_Tool;

    public function get_name() {
        return 'wp_pods_get_field_values';
    }

    public function get_description() {
        return 'Reads the Pods field values of a post, page, custom post type item or media item whose type a pod of the Pods plugin covers (created or extended), as Pods reads them: from post meta, the pod\'s own table or Pods\' relationship table. Relationship and file fields come back as ids. Required: `post_id`. Optional: `fields` (names; default every field of the pod). Returns { post_id, pod, fields: { name: value } }. Requires Pods 3.1+ and permission to edit the post.';
    }

    public function get_required_capability() {
        return 'edit_posts';
    }

    public function get_annotations() {
        return $this->pods_annotations( 'read' );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'post_id' => array(
                    'type'        => 'integer',
                    'description' => 'The post\'s id.',
                ),
                'fields'  => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'string' ),
                    'description' => 'Field names to read; default every field of the pod.',
                ),
            ),
            'required'   => array( 'post_id' ),
        );
    }

    public function execute( array $arguments ) {
        Pods_Api::require_available();
        $post_id = $this->parse_required_id( $arguments['post_id'] ?? null, 'post_id' );
        $pod     = self::pod_of_post( $post_id );
        $access  = Pods_Api::readable( $pod, $post_id );
        $names   = $access['readable'];
        if ( isset( $arguments['fields'] ) ) {
            $names = self::requested( $arguments['fields'], $pod, $access );
        }
        $pod_name = (string) $pod->get_arg( 'name' );
        $result   = array(
            'post_id' => $post_id,
            'pod'     => $pod_name,
            'fields'  => Pods_Api::read( self::load( $pod_name, $post_id ), $pod, $names ),
        );
        if ( ! isset( $arguments['fields'] ) && array() !== $access['hidden'] ) {
            $result['hidden_fields'] = $access['hidden'];
        }
        return Pods_Api::masked( $result, $pod, array( 'fields' ) );
    }

    public static function load( string $pod_name, int $post_id ) {
        $item = Pods_Api::run(
            static function () use ( $pod_name, $post_id ) {
                return \pods( $pod_name, $post_id );
            },
            'read the fields'
        );
        if ( ! is_object( $item ) ) {
            throw new \RuntimeException( sprintf( 'Pods gave no item for post %1$d of pod "%2$s".', $post_id, $pod_name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $item;
    }

    public static function pod_of_post( int $post_id ) {
        $post = get_post( $post_id );
        if ( ! $post ) {
            throw new \InvalidArgumentException( sprintf( 'Post %d not found.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            throw new \RuntimeException( sprintf( 'You are not allowed to edit post %d (edit_post), so its Pods fields cannot be read or changed.', $post_id ), 403 ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $type     = (string) $post->post_type;
        $pod_name = 'attachment' === $type ? 'media' : $type;
        $pod      = Pods_Api::run(
            static function () use ( $pod_name ) {
                return \pods_api()->load_pod( array( 'name' => $pod_name ), false );
            },
            'load the pod'
        );
        if ( ! is_object( $pod ) || ! in_array( (string) $pod->get_arg( 'type' ), array( 'post_type', 'media' ), true ) ) {
            throw new \InvalidArgumentException( sprintf( 'No pod covers post type "%1$s", so post %2$d has no Pods fields.%3$s', $type, $post_id, Post_Type_Tool_Hint::may_reach( 'wp_pods_create_pod' ) ? ' Extend the type with wp_pods_create_pod (mode "extend") to add some.' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $pod;
    }

    private static function requested( $fields, $pod, array $access ): array {
        if ( ! is_array( $fields ) || array() === $fields ) {
            throw new \InvalidArgumentException( 'fields must be a list of field names.' );
        }
        $names   = array();
        $unknown = array();
        $hidden  = array();
        foreach ( $fields as $name ) {
            if ( ! is_string( $name ) ) {
                throw new \InvalidArgumentException( 'fields must be a list of field names.' );
            }
            if ( in_array( $name, $access['readable'], true ) ) {
                $names[] = $name;
            } elseif ( in_array( $name, $access['hidden'], true ) ) {
                $hidden[] = $name;
            } else {
                $unknown[] = $name;
            }
        }
        if ( array() !== $hidden ) {
            throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error( Refusal_Text::fit( 'Pods does not show this account %s as stored.', array( implode( ', ', $hidden ) ) ), 'Pods\' own forms hide them from this account (their access settings, or a group or box it does not see), or Pods reads another value under the name (a link, a path, the item\'s id, another field\'s ids).' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( array() !== $unknown ) {
            throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error( Refusal_Text::fit( 'Pod "%1$s" has no field named %2$s.', array( (string) $pod->get_arg( 'name' ), implode( ', ', $unknown ) ), 1 ), 'Its fields: ' . implode( ', ', $access['readable'] ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array_values( array_unique( $names ) );
    }
}
