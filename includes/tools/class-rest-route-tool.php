<?php

namespace Easy_MCP_AI\Tools;

use Easy_MCP_AI\Approvals\Preview_Values;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Wp_Die_Trap;
use Easy_MCP_AI\Rest_Routes\Application_Password_Hold;
use Easy_MCP_AI\Rest_Routes\Dedicated_Tools;
use Easy_MCP_AI\Rest_Routes\Divi_Template_Routes;
use Easy_MCP_AI\Rest_Routes\Namespace_State;
use Easy_MCP_AI\Rest_Routes\Route_Catalogue;
use Easy_MCP_AI\Rest_Routes\Route_Gate;
use Easy_MCP_AI\Rest_Routes\Route_Nonces;
use Easy_MCP_AI\Rest_Routes\Wordfence_Routes;
use Easy_MCP_AI\Tools\Menus\Menu_Item_Meta_Writes;
use Easy_MCP_AI\Tools\Widgets\Widget_Key_Keeper;
use Easy_MCP_AI\Tools\Widgets\Widget_Layout_Lock;
use Easy_MCP_AI\Tools\Menus\Menu_Item_Stored_Fields;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Rest_Route_Tool extends Base_Tool {

    const MAX_RESPONSE_BYTES = 100000;

    const MAX_RESPONSE_FILTER = 'easy_mcp_ai_rest_max_response_bytes';

    const NAME_PREFIX = 'wp_rest_';

    public function get_category() {
        return 'rest';
    }

    public function get_required_capability() {
        return 'read';
    }

    public function approval_route( array $arguments ): ?string {
        try {
            return Route_Gate::normalize_path( $arguments['route'] ?? null );
        } catch ( \InvalidArgumentException $e ) {
            return null;
        }
    }

    public function redact_for_record( array $arguments ) {
        $path  = strtolower( rtrim( (string) $this->approval_route( $arguments ), '/' ) );
        $names = array();
        if ( '/wp/v2/settings' === $path ) {
            $names = array_keys( \Easy_MCP_AI\Credential_Options::rest_settings() );
        } elseif ( '/akismet/v1/key' === $path ) {
            $names = array( 'key' );
        }
        foreach ( array( 'query', 'body' ) as $part ) {
            if ( ! isset( $arguments[ $part ] ) || ! is_array( $arguments[ $part ] ) ) {
                continue;
            }
            foreach ( $names as $name ) {
                if ( array_key_exists( $name, $arguments[ $part ] ) ) {
                    $arguments[ $part ][ $name ] = \Easy_MCP_AI\Credential_Options::MASK;
                }
            }
        }
        return \Easy_MCP_AI\Credential_Options::mask_values( $arguments, \Easy_MCP_AI\Credential_Options::value_masks() )[0];
    }

    public function describe( array $arguments ) {
        $path = $this->approval_route( $arguments );
        if ( null === $path ) {
            return parent::describe( $arguments );
        }
        try {
            $method = $this->method_for( $arguments );
        } catch ( \InvalidArgumentException $e ) {
            return parent::describe( $arguments );
        }
        $text = $method . ' ' . $path;
        $note = '';
        foreach ( self::sent_parts( $arguments ) as $part => $values ) {
            if ( Preview_Values::is_list( $values ) ) {
                $text .= ' ' . $part . ' ' . Preview_Values::shown( $values );
                continue;
            }
            list( $short, $long ) = Preview_Values::split( $values );
            if ( ! empty( $short ) ) {
                $text .= ' ' . $part . ' ' . Preview_Values::inline( $short );
            }
            foreach ( $long as $key => $value ) {
                $text .= ' ' . $part . '.' . $key . ': ' . Preview_Values::size( $value );
            }
            if ( 'body' === $part ) {
                $note = Preview_Values::risk_note( $values );
            }
        }
        return '' === $note ? $text : $note . ' ' . $text;
    }

    public function approval_details( array $arguments ): ?array {
        $path = $this->approval_route( $arguments );
        if ( null === $path ) {
            return null;
        }
        try {
            $method = $this->method_for( $arguments );
        } catch ( \InvalidArgumentException $e ) {
            return null;
        }
        $details = array();
        $current = array();
        foreach ( self::sent_parts( $arguments ) as $part => $values ) {
            if ( Preview_Values::is_list( $values ) ) {
                if ( Preview_Values::is_long( $values ) ) {
                    $details[] = array( 'label' => $part, 'after' => Preview_Values::full( $values ) );
                }
                continue;
            }
            $details = array_merge( $details, Preview_Values::long_details( $values, $part . '.' ) );
            if ( 'body' === $part ) {
                $current = array_keys( Preview_Values::split( $values )[1] );
            }
        }
        if ( empty( $current ) || 'DELETE' === $method || 0 !== strpos( $path, '/wp/v2/' ) ) {
            return $details;
        }
        $stored = $this->peek( $path, implode( ',', $current ), array( 'context' => 'edit' ) );
        foreach ( $details as $i => $detail ) {
            $field = 0 === strpos( $detail['label'], 'body.' ) ? substr( $detail['label'], 5 ) : null;
            if ( null === $field || ! is_array( $stored ) || ! array_key_exists( $field, $stored ) ) {
                continue;
            }
            $value = $stored[ $field ];
            if ( is_array( $value ) && array_key_exists( 'raw', $value ) ) {
                $value = $value['raw'];
            }
            $details[ $i ] = array_merge( $detail, Preview_Values::before( $value ) );
        }
        return $details;
    }

    private static function sent_parts( array $arguments ): array {
        $parts = array();
        foreach ( array( 'query', 'body' ) as $part ) {
            if ( ! empty( $arguments[ $part ] ) && is_array( $arguments[ $part ] ) ) {
                $parts[ $part ] = Preview_Values::mask( $arguments[ $part ] );
            }
        }
        return $parts;
    }

    abstract protected function method_for( array $arguments ): string;

    protected function sends_body(): bool {
        return false;
    }

    protected function reports_changes(): bool {
        return false;
    }

    protected function around_dispatch( callable $dispatch, array &$notes ): \WP_REST_Response {
        return $dispatch();
    }

    protected function call_route( array $arguments ): array {
        list( $method, $path, $query, $body, $resolved, $json ) = $this->checked_call( $arguments );
        $server = \rest_get_server();

        $request = new \WP_REST_Request( $method, $path );
        if ( ! empty( $query ) ) {
            $request->set_query_params( $query );
        }
        if ( null !== $json ) {
            $request->set_header( 'content-type', 'application/json' );
            $request->set_body( $json );
        }
        $fields = self::fields_argument( $arguments );
        if ( null !== $fields ) {
            $request->set_param( '_fields', $fields );
        }
        Route_Nonces::add_to( $request, $resolved['route'] );

        $notes    = array();
        $before   = self::changes_so_far();
        $writes   = new Menu_Item_Meta_Writes();
        $sent     = array_merge( (array) $query, (array) $body );
        $widget   = Widget_Key_Keeper::save_of_request( $method, $path, (array) $query, (array) $body );
        $response = $this->around_dispatch(
            function () use ( $method, $request, $resolved, $writes, $widget ) {
                return $writes->during(
                    function () use ( $method, $request, $resolved, $widget ) {
                        $send = static function () use ( $request, $resolved ) {
                            return self::dispatch( $request, $resolved );
                        };
                        $save = null === $widget ? $send : static function () use ( $widget, $send ) {
                            return Widget_Key_Keeper::during( $widget['widget'], null, $widget['handed'], $send );
                        };
                        return self::writes_widget_layout( $method, $resolved )
                            ? Widget_Layout_Lock::hold( $this->get_name(), $save )
                            : $save();
                    }
                );
            },
            $notes
        );
        if ( ! $response->is_error() ) {
            $this->refuse_unstored_menu_item( $method, $path, $resolved, $sent, $response, $writes );
        }
        if ( null !== $fields ) {
            $response = self::filter_fields( $response, $server, $request );
        }
        if ( $response->is_error() ) {
            $response->set_data( \Easy_MCP_AI\Credential_Options::mask_values( $response->get_data(), \Easy_MCP_AI\Credential_Options::value_masks() )[0] );
            throw self::error_for( $method, $path, $response );
        }
        return $this->result( $method, $path, $resolved, self::readings( $query, $body, $fields ), $query, $response, $before, $notes );
    }

    private static function writes_widget_layout( string $method, array $resolved ): bool {
        $callback = $resolved['handler']['callback'] ?? null;
        return ! in_array( strtoupper( $method ), array( 'GET', 'HEAD' ), true ) && is_array( $callback ) && isset( $callback[0] )
            && ( $callback[0] instanceof \WP_REST_Widgets_Controller || $callback[0] instanceof \WP_REST_Sidebars_Controller )
            && ! self::core_refuses_layout_write( $resolved );
    }

    private static function core_refuses_layout_write( array $resolved ): bool {
        $callback   = $resolved['handler']['callback'];
        $permission = $resolved['handler']['permission_callback'] ?? null;
        return in_array( get_class( $callback[0] ), array( 'WP_REST_Widgets_Controller', 'WP_REST_Sidebars_Controller' ), true )
            && is_array( $permission ) && isset( $permission[0], $permission[1] ) && $permission[0] === $callback[0]
            && in_array( strtolower( (string) $permission[1] ), array( 'create_item_permissions_check', 'update_item_permissions_check', 'delete_item_permissions_check' ), true )
            && ! \current_user_can( 'edit_theme_options' );
    }

    private function refuse_unstored_menu_item( string $method, string $path, array $resolved, array $sent, \WP_REST_Response $response, Menu_Item_Meta_Writes $writes ): void {
        $callback = $resolved['handler']['callback'] ?? null;
        if ( ! $this->reports_changes() || ! is_array( $callback ) || ! isset( $callback[0], $callback[1] )
            || ! $callback[0] instanceof \WP_REST_Menu_Items_Controller || ! in_array( strtolower( (string) $callback[1] ), array( 'create_item', 'update_item' ), true ) ) {
            return;
        }
        $id = self::menu_item_id( $resolved, $response, $writes );
        if ( $id <= 0 ) {
            return;
        }
        $mismatch = Menu_Item_Stored_Fields::save_mismatch( $id, $sent, $writes );
        if ( null !== $mismatch ) {
            throw new \RuntimeException( sprintf( '%1$s %2$s answered success for menu item %3$d, but %4$s. Any other field sent may have been saved; read the item again before retrying.', $method, $path, $id, $mismatch ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function menu_item_id( array $resolved, \WP_REST_Response $response, Menu_Item_Meta_Writes $writes ): int {
        if ( isset( $resolved['url_params']['id'] ) ) {
            return (int) $resolved['url_params']['id'];
        }
        $data = $response->get_data();
        if ( is_array( $data ) && isset( $data['id'] ) ) {
            return (int) $data['id'];
        }
        $headers  = array_change_key_case( (array) $response->get_headers(), CASE_LOWER );
        $location = isset( $headers['location'] ) && is_string( $headers['location'] ) ? $headers['location'] : '';
        parse_str( (string) wp_parse_url( $location, PHP_URL_QUERY ), $query );
        $route = isset( $query['rest_route'] ) && is_string( $query['rest_route'] ) ? $query['rest_route'] : (string) wp_parse_url( $location, PHP_URL_PATH );
        if ( preg_match( '#/(\d+)/?$#', $route, $m ) ) {
            return (int) $m[1];
        }
        $items = $writes->items();
        return 1 === count( $items ) ? $items[0] : 0;
    }

    private static function filter_fields( \WP_REST_Response $response, $server, \WP_REST_Request $request ): \WP_REST_Response {
        if ( ! function_exists( 'rest_filter_response_fields' ) || $response->is_error() ) {
            return $response;
        }
        if ( ! self::fields_can_filter( $response->get_data() ) ) {
            $json = \wp_json_encode( $response->get_data() );
            $data = is_string( $json ) ? json_decode( $json, true ) : null;
            if ( array() === $data || ! self::fields_can_filter( $data ) ) {
                return $response;
            }
            $response->set_data( $data );
        }
        return \rest_filter_response_fields( $response, $server, $request );
    }

    private static function fields_can_filter( $data ): bool {
        if ( ! is_array( $data ) ) {
            return false;
        }
        if ( ! \wp_is_numeric_array( $data ) ) {
            return true;
        }
        foreach ( $data as $item ) {
            if ( ! is_array( $item ) ) {
                return false;
            }
        }
        return true;
    }

    public function records_database_writes( array $arguments = array() ): bool {
        try {
            $method   = $this->method_for( $arguments );
            $resolved = Route_Gate::resolve_loading( \rest_get_server(), $method, Route_Gate::normalize_path( $arguments['route'] ?? null ) );
        } catch ( \Throwable $e ) {
            return false;
        }
        return null !== Route_Gate::runs_code( $method, $resolved['namespace'], $resolved['route'] );
    }

    public function precheck( array $arguments ): void {
        $this->checked_call( $arguments );
    }

    private function checked_call( array $arguments ): array {
        $method   = $this->method_for( $arguments );
        $path     = Route_Gate::normalize_path( $arguments['route'] ?? null );
        $query    = self::object_argument( $arguments, 'query' );
        $body     = $this->sends_body() ? self::object_argument( $arguments, 'body' ) : array();
        $json     = null;
        if ( array() !== $body ) {
            list( $body, $json ) = self::body_as_sent( $body );
        }
        $resolved = Route_Gate::resolve_loading( \rest_get_server(), $method, $path );
        $path     = Route_Gate::as_registered( $resolved['route'], $path );
        $refusal  = Route_Gate::refusal( $method, $resolved, $body + $query );
        if ( null === $refusal ) {
            $refusal = Route_Gate::parameter_conflict( $resolved['url_params'], $query ) ?? Route_Gate::parameter_conflict( $resolved['url_params'], $body );
        }
        if ( null === $refusal ) {
            $refusal = $this->namespace_refusal( $resolved['namespace'] );
        }
        $params = self::params_as_read( $query, $body );
        if ( null === $refusal ) {
            $switched_off = self::switched_off_tool_refusal( $method, $resolved, self::readings( $query, $body, self::fields_argument( $arguments ) ), $body );
            if ( null !== $switched_off ) {
                throw Detailed_Runtime_Error::for_validation( $switched_off ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( null !== $refusal ) {
            throw new \RuntimeException( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $this->refuse_builder_owned_route_write( $path, $query, $body );
        $this->refuse_broken_vendor_blocks_on_route( $method, $path, $params );
        self::refuse_vendor_save( $method, $resolved );
        $filled = Divi_Template_Routes::refusal( $resolved['route'], $params );
        if ( null !== $filled ) {
            throw Detailed_Runtime_Error::for_validation( $filled ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        self::refuse_duplicate_acf_fields( $method, $params );
        self::refuse_meta_written_twice( $method, $resolved, $params );
        $secret = \Easy_MCP_AI\Tools\Users\Customer_Meta_Filter::write_refusal( $method, $path, $params );
        if ( null !== $secret ) {
            throw Detailed_Runtime_Error::for_validation( $secret ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array( $method, $path, $query, $body, $resolved, $json );
    }

    private function refuse_builder_owned_route_write( string $path, array $query, array $body ): void {
        $copied = self::copied_post_id( $path, $query, $body );
        if ( $copied > 0 ) {
            $source = \get_post( $copied );
            if ( ! is_object( $source ) || ! \current_user_can( 'read_post', $copied ) ) {
                throw new \InvalidArgumentException( sprintf( 'Post %d not found.', $copied ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            self::refuse_builder_copy( $source );
            $refusal = Dedicated_Tools::copy_refusal( $source );
            if ( null !== $refusal ) {
                throw Detailed_Runtime_Error::for_validation( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        $sent = self::as_read( $body, $query );
        $products = '#^/(?:wc/v\d+|wc-analytics)/products(?:/\d+/variations)?';
        if ( 1 === preg_match( $products . '/(\d+)/?$#i', $path, $product ) ) {
            $this->refuse_builder_owned_product_writes( array( array( 'id' => (int) $product[1] ) + $sent ) );
            return;
        }
        if ( 1 === preg_match( $products . '/?$#i', $path ) || 1 === preg_match( '#^/(?:wc/v\d+|wc-analytics)/products/\d+/(?:duplicate|variations/generate)/?$#i', $path ) ) {
            $defaults = isset( $sent['default_values'] ) && is_array( $sent['default_values'] ) ? $sent['default_values'] : array();
            $this->refuse_builder_owned_product_writes( array( array( 'id' => 0 ) + $sent, array( 'id' => 0 ) + $defaults ) );
            return;
        }
        if ( 1 === preg_match( $products . '/batch/?$#i', $path ) ) {
            foreach ( array( 'create', 'update' ) as $branch ) {
                $items = array();
                foreach ( array( $body, $query ) as $part ) {
                    $items = array_merge( $items, isset( $part[ $branch ] ) && is_array( $part[ $branch ] ) ? array_values( $part[ $branch ] ) : array() );
                }
                $this->refuse_builder_owned_product_writes(
                    array_map(
                        static function ( $item ) use ( $query ) {
                            return is_array( $item ) ? self::as_read( $item, $query ) : $item;
                        },
                        $items
                    )
                );
            }
            return;
        }
        if ( isset( $sent['meta'] ) && is_array( $sent['meta'] ) && 1 === preg_match( '#^/(.+)/([^/]+)/?$#', $path, $collection ) && self::is_any_type_route( $collection[1], $collection[2] ) ) {
            self::refuse_new_post_layout_meta( $sent['meta'] );
            return;
        }
        if ( array() === $sent || 1 !== preg_match( '#^/(.+)/([^/]+)/(\d+)(?:/autosaves)?/?$#i', $path, $match ) ) {
            return;
        }
        $post = get_post( (int) $match[3] );
        $type = is_object( $post ) ? get_post_type_object( $post->post_type ) : null;
        if ( ! is_object( $type ) || ! self::is_type_route( $type, $match[1], $match[2] ) ) {
            return;
        }
        $this->refuse_builder_owned_write( (int) $post->ID, array_key_exists( 'content', $sent ), isset( $sent['meta'] ) && is_array( $sent['meta'] ) ? $sent['meta'] : array() );
    }

    private static function copied_post_id( string $path, array $query, array $body ): int {
        if ( 1 === preg_match( '#^/(?:wc/v\d+|wc-analytics)/products/(\d+)/duplicate/?$#i', $path, $product ) ) {
            return (int) $product[1];
        }
        if ( 1 === preg_match( '#^/post-duplicator/v1/duplicate-post/?$#i', $path ) ) {
            $id = $body['original_id'] ?? null;
            return \absint( is_object( $id ) ? (array) $id : $id );
        }
        if ( 1 === preg_match( '#^/elementor/v1/site-navigation/duplicate-post/?$#i', $path ) ) {
            $sent = $body['post_id'] ?? null;
            $read = $sent ?? ( $query['post_id'] ?? null );
            if ( ! \rest_is_integer( $read ) ) {
                return 0;
            }
            $id = \absint( array_key_exists( 'post_id', $body ) ? $sent : $read );
            return 0 === $id && isset( $GLOBALS['post']->ID ) ? \absint( $GLOBALS['post']->ID ) : $id;
        }
        return 0;
    }

    private static function as_read( array $body, array $query ): array {
        return array_filter(
            $body,
            static function ( $value ): bool {
                return null !== $value;
            }
        ) + $query;
    }

    private static function is_any_type_route( string $namespace, string $base ): bool {
        foreach ( get_post_types( array(), 'objects' ) as $type ) {
            if ( self::is_type_route( $type, $namespace, $base ) ) {
                return true;
            }
        }
        return false;
    }

    private static function is_type_route( $type, string $namespace, string $base ): bool {
        list( $own_namespace, $own_base ) = self::type_route( $type );
        return 0 === strcasecmp( $own_namespace, $namespace ) && 0 === strcasecmp( $own_base, $base );
    }

    private static function type_route( $type ): array {
        return array(
            Post_Type_Rest_Base::namespace_of( $type ),
            ! empty( $type->rest_base ) ? (string) $type->rest_base : (string) $type->name,
        );
    }

    private function refuse_broken_vendor_blocks_on_route( string $method, string $path, array $params ): void {
        if ( ! in_array( $method, array( 'POST', 'PUT', 'PATCH' ), true ) ) {
            return;
        }
        $content = $params['content'] ?? null;
        if ( is_array( $content ) ) {
            $content = $content['raw'] ?? null;
        }
        $post_id = is_string( $content ) ? self::post_of_route( $path ) : null;
        if ( null !== $post_id ) {
            $this->refuse_broken_vendor_blocks( $content, $post_id );
        }
    }

    private static function post_of_route( string $path ): ?int {
        $path = '/' . trim( $path, '/' );
        foreach ( get_post_types( array( 'show_in_rest' => true ), 'objects' ) as $type ) {
            $route = '/' . implode( '/', self::type_route( $type ) );
            if ( 0 === strcasecmp( $path, $route ) ) {
                return 0;
            }
            if ( 0 !== strncasecmp( $path, $route . '/', strlen( $route ) + 1 ) || 1 !== preg_match( '#^(\d+)(?:/autosaves)?\z#i', substr( $path, strlen( $route ) + 1 ), $match ) ) {
                continue;
            }
            $post = get_post( (int) $match[1] );
            return is_object( $post ) && $post->post_type === $type->name ? (int) $post->ID : null;
        }
        return null;
    }

    const VENDOR_SAVES = array(
        'POST /tribe/events/v1/events'                 => 'wp_tec_create_event',
        'POST /tribe/events/v1/events/{id}'            => 'wp_tec_update_event',
        'PUT /tribe/events/v1/events/{id}'             => 'wp_tec_update_event',
        'PATCH /tribe/events/v1/events/{id}'           => 'wp_tec_update_event',
        'POST /tribe/events/v1/events/by-slug/{slug}'  => 'wp_tec_update_event',
        'PUT /tribe/events/v1/events/by-slug/{slug}'   => 'wp_tec_update_event',
        'PATCH /tribe/events/v1/events/by-slug/{slug}' => 'wp_tec_update_event',
        'POST /tribe/events/v1/venues'                 => 'wp_tec_create_venue',
        'POST /tribe/events/v1/organizers'             => 'wp_tec_create_organizer',
        'POST /contact-form-7/v1/contact-forms'        => 'wp_cf7_create_form',
        'POST /contact-form-7/v1/contact-forms/{id}'   => 'wp_cf7_update_form',
        'PUT /contact-form-7/v1/contact-forms/{id}'    => 'wp_cf7_update_form',
        'PATCH /contact-form-7/v1/contact-forms/{id}'  => 'wp_cf7_update_form',
    );

    const VENDOR_SAVE_REASONS = array(
        'wp_tec_create_event'     => 'this route reports fields it did not store as saved.',
        'wp_tec_update_event'     => 'this route reports fields it did not store as saved, and drops every field it is not sent.',
        'wp_tec_create_venue'     => 'this route reports fields it did not store as saved, and saves over a venue of the same name.',
        'wp_tec_create_organizer' => 'this route reports fields it did not store as saved, and saves over an organizer of the same name.',
        'wp_cf7_create_form'      => 'this route saves only with context "save", and answers success either way.',
        'wp_cf7_update_form'      => 'this route saves only with context "save", and then erases the mail settings it is not sent.',
    );

    const NAMED_SWITCHES = array( 'off', 'off_locked', 'integration_off', 'integration_off_locked' );

    private static function refuse_vendor_save( string $method, array $resolved ): void {
        $route = self::vendor_save_route( $method, (string) ( $resolved['route'] ?? '' ) );
        if ( null === $route ) {
            return;
        }
        $tool = self::VENDOR_SAVES[ $method . ' ' . $route ];
        if ( Post_Type_Tool_Hint::may_reach( $tool ) ) {
            $message = self::vendor_save_refusal( $method, $route, $tool, true );
        } else {
            $status  = class_exists( '\\Easy_MCP_AI\\MCP\\Server' ) ? \Easy_MCP_AI\MCP\Server::current_call_tool_status( $tool ) : null;
            $message = self::vendor_save_refusal( $method, $route, $tool, false );
            if ( null !== $status && in_array( $status['status'], self::NAMED_SWITCHES, true ) ) {
                $message .= sprintf( ' %1$s saves it safely, and %1$s %2$s', $tool, \Easy_MCP_AI\MCP\Tool_Status::predicate( $status ) );
            }
        }
        throw Detailed_Runtime_Error::for_validation( $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function vendor_save_route( string $method, string $pattern ): ?string {
        $route = strtolower( Route_Catalogue::display( $pattern ) );
        return isset( self::VENDOR_SAVES[ $method . ' ' . $route ] ) ? $route : null;
    }

    private static function vendor_save_refusal( string $method, string $route, string $tool, bool $named ): string {
        return sprintf( '%1$s %2$s is refused and nothing was changed%3$s: %4$s', $method, $route, $named ? '. Use ' . $tool : '', self::VENDOR_SAVE_REASONS[ $tool ] );
    }

    private static function refuse_duplicate_acf_fields( string $method, array $params ): void {
        if ( ! in_array( $method, array( 'POST', 'PUT', 'PATCH' ), true ) || ! isset( $params['acf'] ) || ! is_array( $params['acf'] ) || ! function_exists( 'acf_is_field_key' ) ) {
            return;
        }
        \Easy_MCP_AI\Tools\ACF\Acf_Sent_Fields::refuse_rest_duplicates( $params['acf'] );
    }

    private static function refuse_meta_written_twice( string $method, array $resolved, array $params ): void {
        if ( ! in_array( $method, array( 'POST', 'PUT', 'PATCH' ), true ) ) {
            return;
        }
        if ( isset( $params['meta'] ) && is_array( $params['meta'] ) ) {
            $target = self::meta_target( $resolved['handler'] );
            if ( null !== $target ) {
                \Easy_MCP_AI\Meta\Sent_Meta_Keys::refuse_written_twice( $params['meta'], $target[0], $target[1] );
            }
            $autosaved = self::autosave_target( $resolved['handler'] );
            if ( null !== $autosaved ) {
                \Easy_MCP_AI\Meta\Sent_Meta_Keys::refuse_revisioned_twice( $params['meta'], $autosaved );
            }
        }
        $woocommerce = self::woocommerce_target( $resolved['handler'] );
        if ( null === $woocommerce ) {
            return;
        }
        list( $kind, $lines, $customers, $cast ) = $woocommerce;
        if ( $customers ) {
            $params = self::without_protected_customer_meta( $params );
        }
        if ( 'batch' === $kind ) {
            \Easy_MCP_AI\Tools\WooCommerce\WC_Meta_Data::refuse_in_batch( $params, array() !== $lines );
            return;
        }
        $id     = $resolved['url_params']['id'] ?? '';
        $object = ( '' !== $id ? array( 'id' => (int) $id ) : array() ) + $params;
        if ( array() !== $lines ) {
            \Easy_MCP_AI\Tools\WooCommerce\WC_Meta_Data::refuse_in_order( $object, '', $cast, $lines );
        } else {
            \Easy_MCP_AI\Tools\WooCommerce\WC_Meta_Data::refuse_in_object( $object, '', $cast );
        }
    }

    private static function handler_method( array $handler ): ?array {
        $callback = $handler['callback'] ?? null;
        if ( ! is_array( $callback ) || ! isset( $callback[0], $callback[1] ) || ! is_object( $callback[0] ) || ! is_string( $callback[1] ) ) {
            return null;
        }
        return array( $callback[0], \Easy_MCP_AI\Ascii::lower( $callback[1] ) );
    }

    private static function meta_target( array $handler ): ?array {
        $method = self::handler_method( $handler );
        if ( null === $method ) {
            return null;
        }
        $controller = $method[0];
        $users_me = 'update_current_item' === $method[1] && $controller instanceof \WP_REST_Users_Controller;
        if ( ! $users_me && ! in_array( $method[1], array( 'create_item', 'update_item' ), true ) ) {
            return null;
        }
        $kinds      = array(
            'post'    => array( 'WP_REST_Posts_Controller', 'post_type' ),
            'term'    => array( 'WP_REST_Terms_Controller', 'taxonomy' ),
            'comment' => array( 'WP_REST_Comments_Controller', '' ),
            'user'    => array( 'WP_REST_Users_Controller', '' ),
        );
        foreach ( $kinds as $kind => list( $class, $property ) ) {
            if ( ! $controller instanceof $class || ( '' !== $property && ! property_exists( $class, $property ) ) ) {
                continue;
            }
            $schema = $controller->get_item_schema();
            if ( empty( $schema['properties']['meta'] ) ) {
                return null;
            }
            if ( '' === $property ) {
                return array( $kind, '' );
            }
            $reflected = new \ReflectionProperty( $class, $property );
            if ( PHP_VERSION_ID < 80100 ) {
                $reflected->setAccessible( true );
            }
            return array( $kind, (string) $reflected->getValue( $controller ) );
        }
        return null;
    }

    private static function autosave_target( array $handler ): ?string {
        $method = self::handler_method( $handler );
        if ( null === $method || 'create_item' !== $method[1] || ! $method[0] instanceof \WP_REST_Autosaves_Controller || ! property_exists( \WP_REST_Autosaves_Controller::class, 'parent_post_type' ) ) {
            return null;
        }
        $property = new \ReflectionProperty( \WP_REST_Autosaves_Controller::class, 'parent_post_type' );
        if ( PHP_VERSION_ID < 80100 ) {
            $property->setAccessible( true );
        }
        return (string) $property->getValue( $method[0] );
    }

    private static function woocommerce_target( array $handler ): ?array {
        $method = self::handler_method( $handler );
        if ( null === $method ) {
            return null;
        }
        list( $controller, $name ) = $method;
        $v4_orders  = 'Automattic\\WooCommerce\\Internal\\RestApi\\Routes\\V4\\Orders\\Controller';
        $v4_refunds = 'Automattic\\WooCommerce\\Internal\\RestApi\\Routes\\V4\\Refunds\\Controller';
        if ( $controller instanceof $v4_orders || $controller instanceof $v4_refunds ) {
            if ( ! in_array( $name, array( 'create_item', 'update_item' ), true ) ) {
                return null;
            }
            return array( 'single', $controller instanceof $v4_orders ? \Easy_MCP_AI\Tools\WooCommerce\WC_Meta_Data::V4_ORDER_LINES : array(), false, $controller instanceof $v4_orders );
        }
        $customers = $controller instanceof \WC_REST_Customers_V2_Controller;
        if ( ! $customers && ! $controller instanceof \WC_REST_CRUD_Controller ) {
            return null;
        }
        $kinds = array(
            'create_item' => 'single',
            'update_item' => 'single',
            'batch_items' => 'batch',
        );
        if ( ! isset( $kinds[ $name ] ) ) {
            return null;
        }
        $schema = method_exists( $controller, 'get_item_schema' ) ? $controller->get_item_schema() : array();
        if ( ! isset( $schema['properties']['meta_data'] ) ) {
            return null;
        }
        $orders = $controller instanceof \WC_REST_Orders_V2_Controller && ! $controller instanceof \WC_REST_Order_Refunds_V2_Controller;
        return array( $kinds[ $name ], $orders ? \Easy_MCP_AI\Tools\WooCommerce\WC_Meta_Data::ORDER_LINES : array(), $customers, true );
    }

    private static function without_protected_customer_meta( array $params ): array {
        $strip = static function ( array $object ): array {
            if ( isset( $object['meta_data'] ) && is_array( $object['meta_data'] ) ) {
                $object['meta_data'] = array_filter(
                    $object['meta_data'],
                    static function ( $entry ): bool {
                        return ! is_array( $entry ) || ! isset( $entry['key'] ) || ! is_string( $entry['key'] ) || ! is_protected_meta( $entry['key'], 'user' );
                    }
                );
            }
            return $object;
        };
        $params = $strip( $params );
        foreach ( array( 'create', 'update' ) as $list ) {
            if ( isset( $params[ $list ] ) && is_array( $params[ $list ] ) ) {
                $params[ $list ] = array_map(
                    static function ( $item ) use ( $strip ) {
                        return is_array( $item ) ? $strip( $item ) : $item;
                    },
                    $params[ $list ]
                );
            }
        }
        return $params;
    }

    private static function switched_off_tool_refusal( string $method, array $resolved, array $readings, array $body ): ?string {
        $tools = array();
        foreach ( $readings as $params ) {
            $tools = array_merge( $tools, Dedicated_Tools::tools_for_action( $method, $resolved['route'], $params, $resolved['url_params'], $body ) );
        }
        return Dedicated_Tools::refusal( array_values( array_unique( $tools ) ) );
    }

    private static function readings( array $query, array $body, ?string $fields ): array {
        $lists    = array_intersect_key( array_merge( $query, $body ), Dedicated_Tools::BATCH_ACTIONS );
        $readings = array();
        $seen     = array();
        foreach ( array( self::params_as_read( $query, $body ), array_merge( self::params_as_read( $body, $query ), $lists ), self::params_as_read( $body, $query ) ) as $reading ) {
            if ( null !== $fields ) {
                $reading['_fields'] = $fields;
            }
            $sorted = $reading;
            ksort( $sorted );
            if ( ! in_array( $sorted, $seen, true ) ) {
                $seen[]     = $sorted;
                $readings[] = $reading;
            }
        }
        return $readings;
    }

    private static function body_as_sent( array $body ): array {
        $json = \wp_json_encode( $body );
        $read = false === $json ? null : json_decode( $json, true );
        if ( ! is_array( $read ) ) {
            throw new \InvalidArgumentException( sprintf( 'body cannot be sent as JSON (%s). Nothing was changed.', \json_last_error_msg() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array( $read, $json );
    }

    private static function hint( string $method, array $resolved, array $readings ): ?string {
        $hint = Dedicated_Tools::for_call( $method, $resolved['route'], $readings[0], $resolved['url_params'] );
        foreach ( array_slice( $readings, 1 ) as $params ) {
            if ( null === $hint || Dedicated_Tools::for_call( $method, $resolved['route'], $params, $resolved['url_params'] ) !== $hint ) {
                return null;
            }
        }
        return $hint;
    }

    private static function params_as_read( array $query, array $body ): array {
        $params = array();
        foreach ( array( $query, $body ) as $part ) {
            foreach ( $part as $name => $value ) {
                if ( null !== $value ) {
                    $params[ $name ] = $value;
                }
            }
        }
        return $params;
    }

    protected function namespace_refusal( string $namespace ): ?string {
        if ( ! Namespace_State::is_enabled( $namespace ) ) {
            return 'constant' === Namespace_State::off_by( $namespace )
                ? sprintf( 'The %s namespace is switched off on this site by EASY_MCP_AI_REST_NAMESPACES.', $namespace )
                : sprintf( 'The %s namespace is switched off on this site. An administrator can switch it on under Tools.', $namespace );
        }
        return null;
    }

    private static function dispatch( \WP_REST_Request $request, array $resolved ): \WP_REST_Response {
        $server       = \rest_get_server();
        $switched_off = null;
        $answered     = false;
        $confirm      = static function ( $result, $dispatched, $route ) use ( $request, $resolved, $server, &$switched_off, &$answered ) {
            if ( null !== $result || ! $dispatched instanceof \WP_REST_Request ) {
                return $result;
            }
            $namespace = Route_Gate::namespace_of( $server, (string) $route );
            if ( $dispatched === $request ) {
                if ( $route === $resolved['route'] && Namespace_State::normalize( $namespace ) === Namespace_State::normalize( $resolved['namespace'] ) ) {
                    return null;
                }
                return new \WP_Error( 'easy_mcp_ai_route_changed', 'WordPress matched a different route than the one this call was checked against, so it was not run.', array( 'status' => 409 ) );
            }
            if ( null !== self::vendor_save_route( $dispatched->get_method(), (string) $route ) ) {
                return new \WP_Error( 'easy_mcp_ai_nested_vendor_save', 'The route called a plugin route that answers success for what it does not store; these tools never send one from inside another route.', array( 'status' => 403 ) );
            }
            $refusal = Route_Gate::refusal( $dispatched->get_method(), array( 'route' => (string) $route, 'namespace' => $namespace ), self::request_params( $dispatched ) );
            if ( null !== $refusal ) {
                return new \WP_Error( 'easy_mcp_ai_nested_route_refused', 'The route called another route that these tools never reach. ' . str_replace( \Easy_MCP_AI\Credential_Options::NOTHING_CHANGED, '', $refusal ), array( 'status' => 403 ) );
            }
            $off = self::nested_switched_off_refusal( $dispatched, (string) $route );
            if ( null === $off ) {
                return null;
            }
            $switched_off = $switched_off ?? $off;
            if ( self::reads( $dispatched ) && ! self::reads( $request ) ) {
                return null;
            }
            $answered = true;
            return new \WP_Error( 'easy_mcp_ai_nested_tool_switched_off', $off, array( 'status' => 403 ) );
        };
        $storage   = new Upgrader_Download_Storage();
        $passwords = new Application_Password_Hold();
        $then      = '';
        $response  = null;
        self::prepare_global_styles_request( $request->get_route() );
        \add_filter( 'rest_dispatch_request', $confirm, PHP_INT_MIN, 3 );
        try {
            $response = Wp_Die_Trap::run(
                static function () use ( $request, $storage, $passwords ) {
                    return $storage->watch(
                        static function () use ( $request, $passwords ) {
                            return $passwords->during(
                                static function () use ( $request ) {
                                    return Edit_Context_Posts::during(
                                        static function () use ( $request ) {
                                            return \Easy_MCP_AI\Tools\Users\Customer_Meta_Filter::filter_response( $request->get_route(), \rest_do_request( $request ) );
                                        }
                                    );
                                }
                            );
                        }
                    );
                },
                $request->get_method() . ' ' . $request->get_route()
            );
        } catch ( \Throwable $failure ) {
            if ( ! $answered && ! $passwords->held() ) {
                throw $failure;
            }
            $then = sprintf( ' The route then failed: %s', method_exists( $failure, 'get_details' ) ? $failure->get_details() : get_class( $failure ) . ': ' . $failure->getMessage() );
        } finally {
            \remove_filter( 'rest_dispatch_request', $confirm, PHP_INT_MIN );
        }
        if ( $passwords->held() ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%1$s %2$s is refused: it creates an Application Password, which would outlive this key and bypass its tool list. The password was not created; read back anything else the route changes. A person can create one in the plugin\'s own screen or on their WordPress profile.', $request->get_method(), $request->get_route() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( null !== $switched_off ) {
            $outcome = self::reads( $request ) ? 'is refused' : 'ran but is refused; read back what it changed';
            if ( '' === $then && null !== $response && $response->is_error() ) {
                $error = $response->as_error();
                if ( $storage->caused( $error ) ) {
                    $full = Streamed_Download::refusal( self::storage_outcome( $request ) );
                    $then = sprintf( ' The route then failed: %1$s %2$s', $full->getMessage(), $full->get_details() );
                } elseif ( 'easy_mcp_ai_nested_tool_switched_off' !== $error->get_error_code() ) {
                    $then = sprintf( ' The route then answered %s: %s', $error->get_error_code(), $error->get_error_message() );
                }
            }
            $then = (string) \Easy_MCP_AI\Credential_Options::mask_values( $then, \Easy_MCP_AI\Credential_Options::value_masks() )[0];
            throw Detailed_Runtime_Error::for_validation( sprintf( '%1$s %2$s %3$s: %4$s%5$s', $request->get_method(), $request->get_route(), $outcome, $switched_off, $then ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( $response->is_error() && $storage->caused( $response->as_error() ) ) {
            throw Streamed_Download::refusal( self::storage_outcome( $request ) );
        }
        return $response;
    }

    private static function reads( \WP_REST_Request $request ): bool {
        return in_array( $request->get_method(), array( 'GET', 'HEAD' ), true );
    }

    private static function nested_switched_off_refusal( \WP_REST_Request $dispatched, string $route ): ?string {
        $json  = $dispatched->get_json_params();
        $tools = Dedicated_Tools::tools_for_action( $dispatched->get_method(), $route, self::request_params( $dispatched ), (array) $dispatched->get_url_params(), is_array( $json ) ? $json : array() );
        return Dedicated_Tools::refusal( array_values( array_unique( $tools ) ), sprintf( 'the route sent %s %s, which', $dispatched->get_method(), $dispatched->get_route() ) );
    }

    private static function storage_outcome( \WP_REST_Request $request ): string {
        return 'POST' === $request->get_method() && '/wp/v2/plugins' === untrailingslashit( strtolower( $request->get_route() ) )
            ? 'nothing was installed'
            : 'the route did not finish';
    }

    private static function request_params( \WP_REST_Request $request ): array {
        $json = $request->get_json_params();
        return array_merge( (array) $request->get_query_params(), (array) $request->get_body_params(), is_array( $json ) ? $json : array() );
    }

    private function result( string $method, string $path, array $resolved, array $readings, array $query, \WP_REST_Response $response, ?int $before, array $notes ): array {
        list( $data, $redacted ) = self::without_credentials( $response->get_data(), $resolved['route'] );
        $result                  = array(
            'status'    => (int) $response->get_status(),
            'route'     => $path,
            'namespace' => $resolved['namespace'],
        );
        if ( array() !== $redacted ) {
            $result['redacted'] = $redacted;
        }
        $headers    = array_change_key_case( (array) $response->get_headers(), CASE_LOWER );
        $pagination = self::pagination( $headers, $query );
        if ( null !== $pagination ) {
            $result['pagination'] = $pagination;
        }
        if ( 201 === $result['status'] && isset( $headers['location'] ) && is_string( $headers['location'] ) ) {
            $result['location'] = $headers['location'];
        }
        if ( $this->reports_changes() && null !== $before ) {
            $result['changes_recorded'] = self::changes_so_far() - $before;
            if ( 0 === $result['changes_recorded'] ) {
                $result['changes_note'] = 'The route answered success, but change history recorded no change. Writes to a plugin\'s own tables are only recorded while database capture is on.';
            }
        }
        $result  = array_merge( $result, $notes );
        $hint    = self::hint( $method, $resolved, $readings );
        if ( null !== $hint ) {
            $result['dedicated_tool'] = $hint;
        }
        $encoded = \wp_json_encode( $data );
        $bytes   = is_string( $encoded ) ? strlen( $encoded ) : 0;
        $limit   = (int) \apply_filters( self::MAX_RESPONSE_FILTER, \Easy_MCP_AI\MCP\Reply_Limit::collect( self::MAX_RESPONSE_BYTES ) );
        if ( $limit > 0 && $bytes > $limit ) {
            if ( ! $this->reports_changes() ) {
                throw new Detailed_Tool_Error(
                    sprintf( 'The response is %d KB, over the %d KB limit, so it was not returned.', (int) ceil( $bytes / 1024 ), (int) floor( $limit / 1024 ) ),
                    'Ask for less: a smaller per_page or page in `query`, or only the fields you need in `fields` (e.g. "id,title").'
                );
            }
            $result['data_omitted'] = array(
                'bytes'  => $bytes,
                'reason' => 'The write completed; its response is over the size limit, so it is not returned. Read the result back with wp_rest_read and `fields`.',
            );
            return $result;
        }
        if ( 'GET' === $method && is_string( $encoded ) && ( isset( $query['page'] ) || isset( $query['per_page'] ) ) ) {
            $mismatch = Route_Pagination_Mismatch::of( $query, Route_Pagination_Mismatch::decode( $encoded ), self::read_argument( $resolved['route'], 'per_page' ) );
            if ( null !== $mismatch ) {
                $result = array( 'pagination_mismatch' => $mismatch ) + $result;
            }
        }
        $result['data'] = $data;
        return $result;
    }

    private static function without_credentials( $data, string $route ): array {
        $redacted = array();
        if ( '/wp/v2/settings' === strtolower( $route ) && is_array( $data ) ) {
            foreach ( \Easy_MCP_AI\Credential_Options::rest_settings() as $name => $credential ) {
                if ( ! array_key_exists( $name, $data ) ) {
                    continue;
                }
                $member = $credential['member'];
                if ( null !== $member && is_array( $data[ $name ] ) ) {
                    if ( isset( $data[ $name ][ $member ] ) && '' !== $data[ $name ][ $member ] ) {
                        $data[ $name ][ $member ] = \Easy_MCP_AI\Credential_Options::MASK;
                        $redacted[]               = $name . '.' . $member;
                    }
                } elseif ( '' !== $data[ $name ] && null !== $data[ $name ] ) {
                    $data[ $name ] = \Easy_MCP_AI\Credential_Options::MASK;
                    $redacted[]    = $name;
                }
            }
        }
        list( $data, $count ) = \Easy_MCP_AI\Credential_Options::mask_values( $data, \Easy_MCP_AI\Credential_Options::value_masks() );
        if ( $count > 0 ) {
            $redacted[] = sprintf( '%d %s holding a credential an option stores', $count, 1 === $count ? 'value' : 'values' );
        }
        return array( $data, $redacted );
    }

    private static function error_for( string $method, string $path, \WP_REST_Response $response ): \Exception {
        $wordfence = Wordfence_Routes::refusal( $method, $path, $response );
        if ( null !== $wordfence ) {
            return $wordfence;
        }
        $status  = (int) $response->get_status();
        $data    = $response->get_data();
        $code    = is_array( $data ) && isset( $data['code'] ) && is_string( $data['code'] ) ? $data['code'] : '';
        $message = self::rest_error_message_or_empty( $response );
        if ( '' === $message ) {
            return new \RuntimeException( self::rest_status_message( $method, $path, $response ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $hint  = Route_Nonces::hint( $code, $message );
        $short = sprintf( '%s %s answered HTTP %d%s.', $method, $path, $status, '' === $code ? '' : ' (' . $code . ')' );
        $full  = $short . ' ' . $message;
        $fits  = strlen( $full ) <= Detailed_Tool_Error::MAX_MESSAGE;
        if ( $fits && '' === $hint ) {
            return new \RuntimeException( $full ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $fits ? new Detailed_Tool_Error( $full, ltrim( $hint ) ) : new Detailed_Tool_Error( $short, $message . $hint );
    }

    private static function pagination( array $headers, array $query ): ?array {
        if ( ! isset( $headers['x-wp-total'] ) && ! isset( $headers['x-wp-totalpages'] ) ) {
            return null;
        }
        $total = isset( $headers['x-wp-total'] ) ? (int) $headers['x-wp-total'] : 0;
        $pages = isset( $headers['x-wp-totalpages'] ) ? (int) $headers['x-wp-totalpages'] : 0;
        $page  = isset( $query['page'] ) && is_numeric( $query['page'] ) ? max( 1, (int) $query['page'] ) : 1;
        return array(
            'total'       => $total,
            'total_pages' => $pages,
            'page'        => $page,
            'next_page'   => $page < $pages ? $page + 1 : null,
        );
    }

    private static function read_argument( string $route, string $name ): ?array {
        $routes = (array) \rest_get_server()->get_routes();
        return \Easy_MCP_AI\MCP\Off_Schema_Refusal::served_parameter( (array) ( $routes[ $route ] ?? array() ), 'GET', $name );
    }

    private static function changes_so_far(): ?int {
        if ( ! class_exists( '\\Easy_MCP_AI\\History\\Change_Context' ) || ! \Easy_MCP_AI\History\Change_Context::is_active() ) {
            return null;
        }
        if ( class_exists( '\\Easy_MCP_AI\\Config' ) && ! \Easy_MCP_AI\Config::get( 'easy_mcp_ai_change_log_enabled', true ) ) {
            return null;
        }
        return \Easy_MCP_AI\History\Change_Context::rows_written();
    }

    private static function object_argument( array $arguments, string $name ): array {
        if ( ! isset( $arguments[ $name ] ) || array() === $arguments[ $name ] ) {
            return array();
        }
        if ( ! is_array( $arguments[ $name ] ) || array_values( $arguments[ $name ] ) === $arguments[ $name ] ) {
            throw new \InvalidArgumentException( sprintf( '%s must be an object of parameter names and values.', $name ) );
        }
        return $arguments[ $name ];
    }

    private static function fields_argument( array $arguments ): ?string {
        $fields = $arguments['fields'] ?? null;
        if ( is_array( $fields ) ) {
            $fields = implode( ',', array_filter( $fields, 'is_string' ) );
        }
        if ( ! is_string( $fields ) || '' === trim( $fields ) ) {
            return null;
        }
        return trim( $fields );
    }

    protected static function shared_properties(): array {
        return array(
            'route'  => array(
                'type'        => 'string',
                'description' => 'REST path with its URL parameters filled in, e.g. "/redirection/v1/redirect/12" or "/wc/v3/shipping/zones". No query string; no /wp-json prefix.',
            ),
            'query'  => array(
                'type'        => 'object',
                'description' => 'Query parameters, e.g. {"per_page": 20, "page": 2}. Any keys the route accepts.',
            ),
            'fields' => array(
                'type'        => 'string',
                'description' => 'Comma-separated top-level fields to return (WordPress _fields), e.g. "id,title,status". Keeps large responses small.',
            ),
        );
    }
}
