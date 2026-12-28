<?php
namespace Easy_MCP_AI\Tools\Meta;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Hidden_Post_Types;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Post_Meta extends Base_Tool {

    public function get_name() {
        return 'wp_get_post_meta';
    }

    public function get_description() {
        return 'Gets REST-API-visible meta fields for a post. Only meta fields registered with show_in_rest are returned. Optional `key` parameter filters to a single meta key and returns { post_id, key, value }, with a `notice` when the key is not in the REST meta; omit it to receive all meta. Optional `post_type` (REST base, default `posts`) lets this tool also operate on pages or any custom post type, not just posts, including one without "custom-fields" support and one hidden from the REST API that the CPT tools open (by its slug).';
    }

    public function get_category() {
        return 'meta';
    }

    public function get_required_capability() {
        return 'edit_posts';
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
                'post_id'   => array(
                    'type'        => 'integer',
                    'description' => 'The ID of the post to retrieve meta for.',
                ),
                'post_type' => array(
                    'type'        => 'string',
                    'description' => 'The REST base for the post type (e.g. posts, pages). Default: posts. A post_type slug is also accepted.',
                    'default'     => 'posts',
                ),
                'key'       => array(
                    'type'        => 'string',
                    'description' => 'Optional single meta key to retrieve. Omit to return all meta.',
                ),
            ),
            'required'   => array( 'post_id' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'post_id' ) );

        $post_id = $this->parse_required_id( $arguments['post_id'], 'post_id' );

        $key = isset( $arguments['key'] ) ? sanitize_text_field( (string) $arguments['key'] ) : '';
        if ( '' !== $key && \Easy_MCP_AI\Meta\Meta_Key::reads_every_row( $key ) ) {
            throw new \InvalidArgumentException( \Easy_MCP_AI\Meta\Meta_Key::READS_EVERY_ROW );
        }

        $data = Hidden_Post_Types::run_for_post(
            $post_id,
            function () use ( $arguments, $post_id ) {
                Hidden_Post_Types::refuse_unreadable_post( $post_id );
                $post_type = ! empty( $arguments['post_type'] )
                    ? $this->resolve_post_type_rest_base( $arguments['post_type'], 'post_type' )
                    : 'posts';
                $this->refuse_other_post_type_base( $post_id, $post_type, 'post_type' );
                $route = self::post_type_route( $post_type, $post_id, 'GET' );
                return \Easy_MCP_AI\Meta\Custom_Fields_Opening::run(
                    $post_id,
                    $route,
                    function () use ( $route ) {
                        return $this->rest_request( 'GET', $route, array( 'context' => 'edit' ) );
                    }
                );
            }
        );

        $meta = isset( $data['meta'] ) ? $data['meta'] : array();
        if ( is_array( $meta ) ) {
            unset( $meta['0'] );
        }

        if ( '' !== $key ) {
            if ( is_array( $meta ) && array_key_exists( $key, $meta ) ) {
                return array(
                    'post_id' => $post_id,
                    'key'     => $key,
                    'value'   => $meta[ $key ],
                );
            }
            return array(
                'post_id' => $post_id,
                'key'     => $key,
                'value'   => null,
                'notice'  => sprintf( '"%s" is not in the meta the REST API returns for this post, so no value is returned. The REST API returns only keys registered for it, each under its REST name, which a plugin may set to something other than the key.', $key ) . self::integration_read_hint( $key ) . self::full_read_hint(),
            );
        }

        $result = array(
            'post_id' => $post_id,
            'meta'    => ! empty( $meta ) ? $meta : new \stdClass(),
        );

        if ( empty( $meta ) || ( is_array( $meta ) && count( $meta ) === 0 ) ) {
            $result['notice'] = 'No meta fields returned. This usually means no custom fields are registered with show_in_rest=true for this post type. Meta fields must be explicitly registered by the theme or a plugin (e.g., ACF with "Show in REST" enabled) to be visible via the REST API.' . self::full_read_hint();
        }

        return $result;
    }

    private static function integration_read_hint( string $key ): string {
        $tool = class_exists( '\\Easy_MCP_AI\\Meta\\Meta_Exposure' ) ? \Easy_MCP_AI\Meta\Meta_Exposure::reachable_read_tool( $key ) : '';
        return '' !== $tool ? sprintf( ' %s returns what the post has under this key.', $tool ) : '';
    }

    private static function full_read_hint(): string {
        return Post_Type_Tool_Hint::may_reach( 'wp_get_post_full' ) ? ' wp_get_post_full returns the meta stored for the post, keys nothing registers included.' : '';
    }
}
