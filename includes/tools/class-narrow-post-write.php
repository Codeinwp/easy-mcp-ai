<?php
namespace Easy_MCP_AI\Tools;

use Easy_MCP_AI\MCP\Status_Field_Guard;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Narrow_Post_Write {

    const STOPPED = 'easy_mcp_ai_narrow_write_stopped';

    const NOT_FIELDS = array( '_fields', 'context' );

    const BEFORE_META = array( 'format', 'featured_media', 'sticky', 'template' );

    public static function dispatch( \WP_REST_Request $request, int $post_id, bool $resave = false, ?callable $before_full_save = null ): ?array {
        $controller = self::controller( $request, $post_id );
        if ( null === $controller ) {
            return null;
        }
        $post_type = (string) get_post_type( $post_id );
        $writer    = $resave || ! self::served_by( $request, $controller ) ? null : self::writer( $controller, $post_type );
        $refusal = null === $writer && null !== $before_full_save ? $before_full_save() : null;
        if ( $refusal instanceof \WP_Error ) {
            return array( 'response' => new \WP_REST_Response( array( 'code' => $refusal->get_error_code(), 'message' => $refusal->get_error_message() ), 403 ), 'wrote' => false );
        }

        $menu_item = 'nav_menu_item' === $post_type;
        $lent      = $menu_item ? self::lend_to_menu_item( $request ) : array();
        $matched   = false;
        $stopped   = false;
        $full      = static function ( $prepared ) use ( $before_full_save ) {
            $refusal = null === $before_full_save ? null : $before_full_save();
            return $refusal instanceof \WP_Error ? $refusal : $prepared;
        };
        $stop      = static function ( $prepared, $current ) use ( $request, $post_id, $post_type, $controller, $writer, $full, $menu_item, $lent, &$matched, &$stopped ) {
            if ( $matched || $current !== $request ) {
                return $prepared;
            }
            $matched = true;
            $given = array_merge( (array) $request->get_query_params(), (array) $request->get_body_params(), (array) $request->get_json_params() );
            $sent = array_values( array_unique( array_merge( array_diff( array_keys( $given ), self::NOT_FIELDS, $lent ), Status_Field_Guard::taken_fields( $request ) ) ) );
            $changes_nothing = $menu_item ? $prepared instanceof \stdClass && array( 'meta' ) === $sent : self::changes_no_column( $prepared, $post_id );
            if ( ! $changes_nothing ) {
                return $full( $prepared );
            }
            $before_meta = array_merge( self::BEFORE_META, self::taxonomy_fields( $post_type ) );
            $refusal     = array() === array_intersect( $sent, $before_meta ) ? self::meta_refusal( $controller, $request, $post_id ) : null;
            if ( null !== $refusal ) {
                return $refusal;
            }
            if ( null === $writer || ! $writer->writes_only_beside( $sent ) ) {
                return $full( $prepared );
            }
            $stopped = true;
            return new \WP_Error( self::STOPPED, 'Stopped before the post save.' );
        };
        $menu_order = $menu_item && ! isset( $request['menu_order'] ) ? Menus\Menu_Item_Stored_Fields::stored_order( $post_id ) : null;
        $hook       = 'rest_pre_insert_' . $post_type;
        add_filter( $hook, $stop, PHP_INT_MAX, 2 );
        try {
            $response = $menu_item
                ? Menus\Menu_Item_Stored_Fields::around(
                    static function () use ( $request ) {
                        return rest_do_request( $request );
                    },
                    $request,
                    $lent
                )
                : rest_do_request( $request );
        } finally {
            remove_filter( $hook, $stop, PHP_INT_MAX );
            foreach ( $lent as $field ) {
                unset( $request[ $field ] );
            }
        }

        if ( ! $stopped ) {
            return array( 'response' => self::menu_order_kept( $response, $post_id, $menu_order ), 'wrote' => false );
        }

        Status_Field_Guard::give_back( $request );
        $written = $writer->write( $request, $post_id );
        if ( is_wp_error( $written ) ) {
            return array( 'response' => rest_convert_error_to_response( $written ), 'wrote' => true );
        }
        return array( 'response' => $writer->respond( $request, $post_id ), 'wrote' => true );
    }

    private static function lend_to_menu_item( \WP_REST_Request $request ): array {
        $given = array_merge( (array) $request->get_query_params(), (array) $request->get_body_params(), (array) $request->get_json_params() );
        if ( array( 'meta' ) !== array_values( array_diff( array_keys( $given ), self::NOT_FIELDS ) ) ) {
            return array();
        }
        foreach ( Menus\Menu_Item_Stored_Fields::LENT as $field => $value ) {
            $request->set_param( $field, $value );
        }
        return array_keys( Menus\Menu_Item_Stored_Fields::LENT );
    }

    private static function menu_order_kept( \WP_REST_Response $response, int $post_id, ?int $menu_order ): \WP_REST_Response {
        if ( null === $menu_order || $response->is_error() ) {
            return $response;
        }
        try {
            $mismatch = Menus\Menu_Item_Stored_Fields::position_mismatch( $post_id, array( 'menu_order' => $menu_order ) );
        } catch ( \RuntimeException $e ) {
            $mismatch = 'its menu_order could not be read back';
        }
        if ( null === $mismatch ) {
            return $response;
        }
        $read_it = Post_Type_Tool_Hint::may_reach( 'wp_list_menu_items' ) ? 'Read the item again with wp_list_menu_items before retrying.' : 'Read the item again before retrying.';
        return rest_convert_error_to_response( new \WP_Error( 'easy_mcp_ai_menu_order_not_kept', sprintf( 'WordPress saved menu item %1$d, but %2$s. %3$s', $post_id, $mismatch, $read_it ), array( 'status' => 500 ) ) );
    }

    private static function served_by( \WP_REST_Request $request, \WP_REST_Posts_Controller $controller ): bool {
        $server = function_exists( 'rest_get_server' ) ? rest_get_server() : null;
        if ( ! is_object( $server ) ) {
            return false;
        }
        try {
            $handler = \Easy_MCP_AI\Rest_Routes\Route_Gate::resolve( $server, $request->get_method(), untrailingslashit( $request->get_route() ) )['handler'];
        } catch ( \RuntimeException $e ) {
            return false;
        }
        $callback = $handler['callback'] ?? null;
        return is_array( $callback ) && isset( $callback[0], $callback[1] ) && is_object( $callback[0] ) && get_class( $callback[0] ) === get_class( $controller ) && 'update_item' === $callback[1];
    }

    public static function meta_preview( string $route, array $meta, int $post_id ): ?array {
        $request = new \WP_REST_Request( 'POST', $route );
        $request->set_param( 'meta', $meta );
        $controller = self::controller( $request, $post_id );
        $checks     = null === $controller ? null : self::meta_checks( $controller, $request, $post_id );
        if ( null === $checks ) {
            return null;
        }
        $refusal = $checks->refusal( $meta, $post_id );
        return array(
            'refusal' => $refusal,
            'kept'    => null === $refusal ? $checks->kept( $meta, $post_id ) : array(),
        );
    }

    private static function meta_refusal( \WP_REST_Posts_Controller $controller, \WP_REST_Request $request, int $post_id ): ?\WP_Error {
        $checks = self::meta_checks( $controller, $request, $post_id );
        return null === $checks ? null : $checks->refusal( $request['meta'], $post_id );
    }

    private static function meta_checks( \WP_REST_Posts_Controller $controller, \WP_REST_Request $request, int $post_id ) {
        if ( ! isset( $request['meta'] ) || ! is_array( $request['meta'] ) || empty( $controller->get_item_schema()['properties']['meta'] ) ) {
            return null;
        }
        $handler = ( function () {
            return $this->meta;
        } )->call( $controller );
        if ( ! is_object( $handler ) || 'WP_REST_Post_Meta_Fields' !== get_class( $handler ) ) {
            return null;
        }
        return new class( (string) get_post_type( $post_id ) ) extends \WP_REST_Post_Meta_Fields {
            use Narrow_Meta_Checks;
        };
    }

    private static function changes_no_column( $prepared, int $post_id ): bool {
        if ( ! $prepared instanceof \stdClass ) {
            return false;
        }
        $expected = array(
            'ID'            => $post_id,
            'post_type'     => get_post_type( $post_id ),
            'page_template' => null,
        );
        foreach ( get_object_vars( $prepared ) as $name => $value ) {
            if ( ! array_key_exists( $name, $expected ) || ( 'ID' === $name ? (int) $value !== $post_id : $value !== $expected[ $name ] ) ) {
                return false;
            }
        }
        return true;
    }

    public static function taxonomy_fields( string $post_type ): array {
        $fields = array();
        foreach ( wp_list_filter( get_object_taxonomies( $post_type, 'objects' ), array( 'show_in_rest' => true ) ) as $taxonomy ) {
            $fields[] = ! empty( $taxonomy->rest_base ) ? $taxonomy->rest_base : $taxonomy->name;
        }
        return $fields;
    }

    private static function controller( \WP_REST_Request $request, int $post_id ): ?\WP_REST_Posts_Controller {
        $type = get_post_type_object( (string) get_post_type( $post_id ) );
        if ( ! $type instanceof \WP_Post_Type ) {
            return null;
        }
        $controller = $type->get_rest_controller();
        if ( ! $controller instanceof \WP_REST_Posts_Controller ) {
            return null;
        }
        $base = is_string( $type->rest_base ) && '' !== $type->rest_base ? $type->rest_base : $type->name;
        if ( untrailingslashit( $request->get_route() ) !== '/' . Post_Type_Rest_Base::namespace_of( $type ) . '/' . $base . '/' . $post_id ) {
            return null;
        }
        return $controller;
    }

    private static function writer( \WP_REST_Posts_Controller $controller, string $post_type ) {
        switch ( get_class( $controller ) ) {
            case 'WP_REST_Posts_Controller':
                return self::post_writer( $post_type );
            case 'WP_REST_Attachments_Controller':
                return self::attachment_writer( $post_type );
            case 'WP_REST_Menu_Items_Controller':
                return self::menu_item_writer( $post_type );
            default:
                return null;
        }
    }

    private static function post_writer( string $post_type ): \WP_REST_Posts_Controller {
        return new class( $post_type ) extends \WP_REST_Posts_Controller {
            use Narrow_Post_Steps;

            protected function beside_post_fields(): array {
                $properties = $this->get_item_schema()['properties'];
                $fields     = array_values( array_intersect( array_merge( array( 'meta' ), Narrow_Post_Write::BEFORE_META ), array_keys( $properties ) ) );
                $fields     = array_merge( $fields, Narrow_Post_Write::taxonomy_fields( $this->post_type ) );
                foreach ( $this->get_additional_fields() as $name => $options ) {
                    if ( ! empty( $options['update_callback'] ) ) {
                        $fields[] = (string) $name;
                    }
                }
                return $fields;
            }
        };
    }

    private static function menu_item_writer( string $post_type ): \WP_REST_Menu_Items_Controller {
        return new class( $post_type ) extends \WP_REST_Menu_Items_Controller {
            use Narrow_Post_Steps;

            protected function beside_post_fields(): array {
                return array( 'meta' );
            }
        };
    }

    private static function attachment_writer( string $post_type ): \WP_REST_Attachments_Controller {
        return new class( $post_type ) extends \WP_REST_Attachments_Controller {
            use Narrow_Post_Steps {
                write as private write_post_steps;
            }

            protected function beside_post_fields(): array {
                return array_values( array_intersect( array( 'alt_text', 'meta' ), array_keys( $this->get_item_schema()['properties'] ) ) );
            }

            public function write( \WP_REST_Request $request, int $post_id ) {
                $written = $this->write_post_steps( $request, $post_id );
                if ( true === $written && isset( $request['alt_text'] ) ) {
                    update_post_meta( $post_id, '_wp_attachment_image_alt', $request['alt_text'] );
                }
                return $written;
            }
        };
    }
}
