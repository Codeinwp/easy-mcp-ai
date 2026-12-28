<?php
namespace Easy_MCP_AI\Tools\Meta;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Hidden_Post_Types;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Post_Meta extends Base_Tool {

    const ACF_HINT = 'ACF fields: use wp_acf_update_fields, not this tool. ';

    public function get_name() {
        return 'wp_update_post_meta';
    }

    public function get_description() {
        $description = 'Updates meta fields for a post. Pass a JSON object of key-value pairs. A key no plugin or theme registers (a theme\'s page settings, for example) is written too, for any user who can edit the post; a key starting with _, or an array or object value, needs manage_options. Not written, each with its reason: a key a plugin registered without REST access, WordPress\'s own keys (_wp_page_template, _thumbnail_id), WooCommerce and Events Calendar items, GP Premium Elements, a Pods field Pods keeps outside the meta row (a relationship or file field other than a simple list\'s, or any other field of a pod with table storage), and a key with several values. An array or object replaces the whole stored value: read it first' . ( Post_Type_Tool_Hint::may_describe( 'wp_get_post_full' ) ? ' (`wp_get_post_full`)' : '' ) . ' and send every entry. Text over a stored array, an array over stored text, or a type a registered key does not take is refused, naming both types. Optional `post_type` (REST base, default `posts`) lets this tool also operate on pages or any custom post type, not just posts. Returns { post_id, updated_meta } with only the requested keys that were saved; a key whose write a plugin answered as done without storing the value was not saved. If none was saved the call is refused, naming the keys (its details list the keys this post type accepts); if only some were, `ignored_keys` and `notice` come first. SEO plugin keys (Rank Math, Yoast, SEOPress, The SEO Framework) are writable here when that plugin\'s integration is enabled under Easy MCP AI → Tools. Only the meta is written: the post itself is not saved, so its modified date, revisions and content stay as they are, and a refused key or value writes nothing. Send `resave: true` to also save the whole post, as an edit in WordPress does.';
        if ( class_exists( '\\Easy_MCP_AI\\Meta\\Meta_Exposure' ) ) {
            $description .= \Easy_MCP_AI\Meta\Meta_Exposure::describe_writable_keys();
        }
        $reach = class_exists( '\\Easy_MCP_AI\\MCP\\Server' ) ? \Easy_MCP_AI\MCP\Server::current_caller_may_reach( 'wp_acf_update_fields' ) : null;
        if ( null === $reach ? class_exists( '\\Easy_MCP_AI\\Meta\\Meta_Exposure' ) && \Easy_MCP_AI\Meta\Meta_Exposure::is_group_enabled( 'acf' ) : $reach ) {
            $description .= ' ' . self::ACF_HINT;
        }
        return $description;
    }

    private function acf_hint() {
        return Post_Type_Tool_Hint::may_reach( 'wp_acf_update_fields' ) ? self::ACF_HINT : '';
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
            'readOnlyHint'    => false,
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
                    'description' => 'The ID of the post to update meta for.',
                ),
                'meta'      => array(
                    'type'        => 'object',
                    'description' => 'Object of meta key-value pairs to set or update.',
                ),
                'post_type' => array(
                    'type'        => 'string',
                    'description' => 'The REST base for the post type (e.g. posts, pages). Default: posts. A post_type slug is also accepted, and is how to name a type hidden from the REST API that the CPT tools open. A custom type without "custom-fields" support is written too. `menu-items` with a menu item\'s ID writes the fields a theme or plugin stores on it (mega-menu settings).',
                    'default'     => 'posts',
                ),
                'resave'    => self::resave_property( 'meta' ),
            ),
            'required'   => array( 'post_id', 'meta' ),
        );
    }

    public function precheck( array $arguments ): void {
        Hidden_Post_Types::run_for_post(
            $this->precheck_id( $arguments, 'post_id' ) ?? 0,
            function () use ( $arguments ): void {
                $this->precheck_post_type_route( $arguments, 'post_type', 'posts', 'post_id', 'POST', 'GET' );
            }
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'post_id', 'meta' ) );

        $meta = $this->parse_json_param( $arguments['meta'], 'meta' );

        $post_id = $this->parse_required_id( $arguments['post_id'], 'post_id' );

        list( $meta, $unregistered, $reads ) = Hidden_Post_Types::run_for_post(
            $post_id,
            function () use ( $arguments, $meta, $post_id ): array {
                $post_type = ! empty( $arguments['post_type'] )
                    ? $this->resolve_post_type_rest_base( $arguments['post_type'], 'post_type' )
                    : 'posts';
                $this->refuse_other_post_type_base( $post_id, $post_type, 'post_type' );
                $this->refuse_builder_owned_write( $post_id, false, $meta );
                $route = self::post_type_route( $post_type, $post_id, 'POST', 'GET' );
                return \Easy_MCP_AI\Meta\Custom_Fields_Opening::run(
                    $post_id,
                    $route,
                    function () use ( $arguments, $meta, $post_id, $route ): array {
                        $resave = ! empty( $arguments['resave'] );
                        return self::with_keys_open(
                            $post_id,
                            $meta,
                            function ( array $meta ) use ( $route, $post_id, $resave ): array {
                                return $this->update_and_read( $route, $meta, $post_id, $resave );
                            }
                        );
                    }
                );
            }
        );

        $persisted_meta = isset( $reads['read']['meta'] ) && is_array( $reads['read']['meta'] ) ? $reads['read']['meta'] : array();
        $saved          = array();
        $ignored_keys   = array();
        $kept_keys      = array();
        foreach ( $meta as $key => $value ) {
            $key = (string) $key;
            $found = $reads['watched'][ $key ] ?? '';
            if ( ! array_key_exists( $key, $persisted_meta ) || \Easy_MCP_AI\Meta\Meta_Write_Watch::LATE === $found ) {
                $ignored_keys[] = $key;
            } elseif ( \Easy_MCP_AI\Meta\Meta_Write_Watch::ANSWERED === $found ) {
                $ignored_keys[] = $key;
                $kept_keys[]    = $key;
            } else {
                $saved[ $key ] = $persisted_meta[ $key ];
            }
        }

        if ( empty( $ignored_keys ) ) {
            return array(
                'post_id'      => $post_id,
                'updated_meta' => ! empty( $saved ) ? $saved : new \stdClass(),
            );
        }

        $notice = $this->ignored_keys_notice( $ignored_keys, $unregistered['skipped'], $kept_keys );

        if ( empty( $saved ) ) {
            $accepted = array_diff( array_keys( $persisted_meta ), array_diff( $ignored_keys, $kept_keys ) );
            throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error(
                $this->none_saved_message( $ignored_keys, $kept_keys ),
                $this->acf_hint() . $notice . ' Meta keys this post type accepts: ' . ( empty( $accepted ) ? 'none' : implode( ', ', $accepted ) ) . '.'
            );
        }

        return array(
            'ignored_keys' => $ignored_keys,
            'notice'       => $notice,
            'post_id'      => $post_id,
            'updated_meta' => $saved,
        );
    }

    private static function with_keys_open( int $post_id, array $meta, callable $call ): array {
        $type = (string) get_post_type( $post_id );
        \Easy_MCP_AI\Meta\Sent_Meta_Keys::refuse_one_row_twice( $meta, 'post', $type );
        foreach ( \Easy_MCP_AI\Meta\Sent_Meta_Keys::written_keys( $meta, 'post', $type ) as $key => $name ) {
            \Easy_MCP_AI\Meta\Ase_Fields::refuse( 'post', $post_id, (string) $key, null === $meta[ $name ] );
        }
        $unregistered = \Easy_MCP_AI\Meta\Unregistered_Meta::plan( $post_id, $meta );
        $meta         = array_replace( $meta, $unregistered['open'] );
        return array(
            $meta,
            $unregistered,
            \Easy_MCP_AI\Meta\Unregistered_Meta::run(
                static function () use ( $call, $meta ) {
                    return $call( $meta );
                },
                $post_id,
                $unregistered['open']
            ),
        );
    }

    public function refuse_unsaved_menu_item_meta( int $item_id, array $meta ): void {
        $this->refuse_builder_owned_write( $item_id, false, $meta );
        $route = self::post_type_route( 'menu-items', $item_id, 'POST', 'GET' );
        list( $sent, $unregistered, $kept ) = self::with_keys_open(
            $item_id,
            $meta,
            function ( array $meta ) use ( $route, $item_id ): array {
                $preview = \Easy_MCP_AI\Tools\Narrow_Post_Write::meta_preview( $route, $meta, $item_id );
                if ( null !== $preview && null !== $preview['refusal'] ) {
                    throw \Easy_MCP_AI\MCP\Detailed_Runtime_Error::for_validation( $this->explain_rejected_meta( rest_convert_error_to_response( $preview['refusal'] ), $meta, $item_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                $read = $this->rest_request( 'GET', $route, array( 'context' => 'edit' ) );
                return array_keys( is_array( $read ) && isset( $read['meta'] ) && is_array( $read['meta'] ) ? $read['meta'] : array() );
            }
        );
        $unsaved = array_map( 'strval', array_values( array_diff( array_keys( $sent ), $kept ) ) );
        if ( array() !== $unsaved ) {
            throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error( // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                $this->none_saved_message( $unsaved, array() ),
                $this->acf_hint() . $this->ignored_keys_notice( $unsaved, $unregistered['skipped'], array() ) . ' No field of the item was changed.' // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
    }

    private function update_and_read( string $route, array $meta, int $post_id, bool $resave ): array {
        $request = new \WP_REST_Request( 'POST', $route );
        $request->set_header( 'content-type', 'application/json' );
        $request->set_body( wp_json_encode( array( 'meta' => $meta ) ) );
        list( $response, $watched ) = \Easy_MCP_AI\Meta\Meta_Write_Watch::unstored_names(
            'post',
            $post_id,
            (string) get_post_type( $post_id ),
            $meta,
            function () use ( $request, $post_id, $resave ) {
                return $this->dispatch_post_update( $request, $post_id, $resave );
            }
        );
        if ( $response->is_error() ) {
            $text = $this->explain_rejected_meta( $response, $meta, $post_id );
            $fit  = \Easy_MCP_AI\MCP\Detailed_Runtime_Error::for_validation( $text );
            $data = $response->get_data();
            if ( is_array( $data ) && in_array( $data['code'] ?? '', array( 'rest_invalid_param', 'rest_invalid_type' ), true ) ) {
                throw $fit; // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            throw '' === $fit->get_details() ? new \RuntimeException( $text ) : new \Easy_MCP_AI\MCP\Detailed_Runtime_Error( $fit->getMessage(), $fit->get_details() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $read = $this->rest_request( 'GET', $route, array(
            'context' => 'edit',
        ) );
        return array(
            'read'    => is_array( $read ) ? $read : array(),
            'watched' => $watched,
        );
    }

    private function ignored_keys_notice( array $ignored_keys, array $reasons, array $kept_keys ): string {
        $notice = sprintf( 'The following meta keys were sent but not saved: %s.', implode( ', ', $ignored_keys ) );
        if ( array() !== $kept_keys ) {
            $notice .= sprintf( ' WordPress did not store the value sent for %s: a plugin answered the write as done without storing it.', implode( ', ', $kept_keys ) );
        }
        $left = array();
        foreach ( array_diff( $ignored_keys, $kept_keys ) as $key ) {
            if ( isset( $reasons[ $key ] ) ) {
                $notice .= ' ' . $reasons[ $key ];
            } else {
                $left[] = $key;
            }
        }
        if ( array() !== $left && class_exists( '\\Easy_MCP_AI\\Meta\\Meta_Exposure' ) ) {
            $explained = \Easy_MCP_AI\Meta\Meta_Exposure::explain_ignored_keys( $left );
            if ( ! empty( $explained ) ) {
                $notice .= ' ' . implode( ' ', array_values( $explained ) );
            }
            $left = array_values( array_diff( $left, array_keys( $explained ) ) );
        }
        if ( array() !== $left ) {
            $notice .= sprintf( ' WordPress did not keep %s: the REST API saves only keys registered for it, and a plugin can refuse a key it registered.', implode( ', ', $left ) );
        }
        return $notice;
    }

    private function none_saved_message( array $keys, array $kept_keys ): string {
        if ( array() === $kept_keys ) {
            $head = 'Nothing was saved. Not writable through the REST API for this post: ';
        } elseif ( count( $kept_keys ) === count( $keys ) ) {
            $head = 'No meta key was saved. WordPress did not store the value sent for: ';
        } else {
            $head = 'No meta key was saved: ';
        }
        $tail  = '. Details: why, and the keys it accepts.';
        $room  = \Easy_MCP_AI\MCP\Detailed_Tool_Error::MAX_MESSAGE - strlen( $head ) - strlen( $tail );
        $total = count( $keys );
        $shown = array();
        foreach ( $keys as $key ) {
            $candidate = array_merge( $shown, array( (string) $key ) );
            $left      = $total - count( $candidate );
            if ( strlen( implode( ', ', $candidate ) . ( $left > 0 ? sprintf( ' and %d more', $left ) : '' ) ) > $room ) {
                break;
            }
            $shown = $candidate;
        }
        $left = $total - count( $shown );
        $list = empty( $shown )
            ? sprintf( '%d keys', $total )
            : implode( ', ', $shown ) . ( $left > 0 ? sprintf( ' and %d more', $left ) : '' );
        return $head . $list . $tail;
    }

    private function explain_rejected_meta( $response, array $meta, $post_id ) {
        $error   = $response->as_error();
        $message = $error ? $error->get_error_message() : 'REST error';
        $keys    = $this->rejected_meta_keys( $response, $error );
        if ( array() === $keys ) {
            return $message;
        }

        $post      = get_post( $post_id );
        $post_type = ( $post && ! empty( $post->post_type ) ) ? (string) $post->post_type : '';
        $registered = array();
        if ( function_exists( 'get_registered_meta_keys' ) ) {
            $registered = get_registered_meta_keys( 'post', $post_type ) + get_registered_meta_keys( 'post', '' );
        }

        $parts = array();
        foreach ( $keys as $key ) {
            $sent = array_key_exists( $key, $meta ) ? wp_json_encode( $meta[ $key ] ) : 'nothing';
            if ( ! is_string( $sent ) ) {
                $sent = 'an unencodable value';
            } elseif ( strlen( $sent ) > 200 ) {
                $sent = substr( $sent, 0, 200 ) . '…';
            }
            if ( isset( $registered[ $key ] ) && is_array( $registered[ $key ] ) ) {
                $args = $registered[ $key ];
                $type = isset( $args['show_in_rest']['schema']['type'] ) ? $args['show_in_rest']['schema']['type'] : ( isset( $args['type'] ) ? $args['type'] : 'string' );
                $type = is_array( $type ) ? implode( '|', $type ) : (string) $type;
                if ( empty( $args['single'] ) ) {
                    $type .= ' (multiple values: send an array of them)';
                }
                $parts[] = sprintf( '"%s" is registered for post type "%s" as %s but received %s', $key, $post_type, $type, $sent );
            } else {
                $parts[] = sprintf( '"%s" received %s (no registered type found for post type "%s")', $key, $sent, $post_type );
            }
        }

        return sprintf(
            '%sMeta value rejected: %s %s. Send each value in its registered type.',
            $this->acf_hint(),
            rtrim( $message, '.' ) . '.',
            implode( '; ', $parts )
        );
    }

    private function rejected_meta_keys( $response, $error ) {
        $params = array();

        $payload = $response->get_data();
        if ( is_array( $payload ) ) {
            $this->collect_params_from_data( $params, $payload );
        }

        if ( $error instanceof \WP_Error ) {
            foreach ( $error->get_error_codes() as $code ) {
                $all_data = method_exists( $error, 'get_all_error_data' )
                    ? $error->get_all_error_data( $code )
                    : array( $error->get_error_data( $code ) );
                foreach ( $all_data as $data ) {
                    if ( is_array( $data ) ) {
                        $this->collect_params_from_data( $params, array( 'data' => $data ) );
                    }
                }
            }
        }

        if ( array() === $params && $error instanceof \WP_Error ) {
            foreach ( $error->get_error_messages() as $text ) {
                if ( preg_match_all( '/\bmeta(?:\.[A-Za-z0-9_\-]+|\[[^\]]+\])/', (string) $text, $m ) ) {
                    $params = array_merge( $params, $m[0] );
                }
            }
        }

        $keys = array();
        foreach ( $params as $param ) {
            if ( preg_match( '/^meta(?:\.(.+)|\[(.+)\])$/', $param, $m ) ) {
                $keys[] = isset( $m[2] ) && '' !== $m[2] ? $m[2] : $m[1];
            }
        }
        return array_values( array_unique( $keys ) );
    }

    private function collect_params_from_data( array &$params, array $entry ) {
        $data_entries = array();
        if ( isset( $entry['data'] ) && is_array( $entry['data'] ) ) {
            $data_entries[] = $entry['data'];
        }
        if ( isset( $entry['additional_data'] ) && is_array( $entry['additional_data'] ) ) {
            foreach ( $entry['additional_data'] as $extra ) {
                if ( is_array( $extra ) ) {
                    $data_entries[] = $extra;
                }
            }
        }
        foreach ( $data_entries as $data ) {
            if ( isset( $data['param'] ) && is_string( $data['param'] ) ) {
                $params[] = $data['param'];
            }
            if ( isset( $data['details'] ) && is_array( $data['details'] ) ) {
                foreach ( $data['details'] as $detail ) {
                    if ( isset( $detail['data']['param'] ) && is_string( $detail['data']['param'] ) ) {
                        $params[] = $detail['data']['param'];
                    }
                }
            }
        }
        if ( isset( $entry['additional_errors'] ) && is_array( $entry['additional_errors'] ) ) {
            foreach ( $entry['additional_errors'] as $additional ) {
                if ( is_array( $additional ) ) {
                    unset( $additional['additional_errors'] );
                    $this->collect_params_from_data( $params, $additional );
                }
            }
        }
    }
}
