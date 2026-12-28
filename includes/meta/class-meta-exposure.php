<?php

namespace Easy_MCP_AI\Meta;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Meta_Exposure {

    const OPTION_ENABLED_GROUPS = 'easy_mcp_ai_enabled_plugin_groups';

    const PROVIDERS = array(
        'rank-math'         => 'Easy_MCP_AI\\Meta\\Providers\\Rank_Math_Meta_Provider',
        'yoast-seo'         => 'Easy_MCP_AI\\Meta\\Providers\\Yoast_Meta_Provider',
        'seopress'          => 'Easy_MCP_AI\\Meta\\Providers\\Seopress_Meta_Provider',
        'the-seo-framework' => 'Easy_MCP_AI\\Meta\\Providers\\Tsf_Meta_Provider',
        'aioseo'            => 'Easy_MCP_AI\\Meta\\Providers\\Aioseo_Meta_Provider',
        'divi'              => 'Easy_MCP_AI\\Meta\\Providers\\Divi_Meta_Provider',
        'wpbakery'          => 'Easy_MCP_AI\\Meta\\Providers\\WPBakery_Meta_Provider',
    );

    private static $registered = false;

    private static $report = array();

    const WITHOUT_GROUP = array( 'wpbakery' );

    private static $providers = array();

    private static $replaced = null;

    private static $exposed = array();

    private static $yielded = array();

    private static $hooked_types = array();

    private static $copying = 0;

    private static $creating_type = null;

    private static $hooked_meta_writes = false;

    public static function all_providers() {
        if ( null !== self::$replaced ) {
            return self::$replaced;
        }
        $out = array();
        foreach ( array_keys( self::PROVIDERS ) as $slug ) {
            $provider = self::provider( $slug );
            if ( null !== $provider ) {
                $out[ $slug ] = $provider;
            }
        }
        return $out;
    }

    private static function provider( string $slug ): ?Meta_Field_Provider {
        if ( null !== self::$replaced ) {
            return self::$replaced[ $slug ] ?? null;
        }
        if ( ! array_key_exists( $slug, self::$providers ) ) {
            self::$providers[ $slug ] = \Easy_MCP_AI\Class_Map_Loader::load( array( $slug => self::PROVIDERS[ $slug ] ), Meta_Field_Provider::class )[ $slug ] ?? null;
        }
        return self::$providers[ $slug ];
    }

    public static function is_group_enabled( $slug ) {
        $enabled = get_option( self::OPTION_ENABLED_GROUPS, array() );
        return is_array( $enabled ) && in_array( $slug, $enabled, true );
    }

    private static function is_switched_on( $slug, Meta_Field_Provider $provider ) {
        return ! $provider->needs_group() || self::is_group_enabled( $slug );
    }

    public static function enabled_providers() {
        $out = array();
        foreach ( array_keys( null === self::$replaced ? self::PROVIDERS : self::$replaced ) as $slug ) {
            if ( null === self::$replaced && ! in_array( $slug, self::WITHOUT_GROUP, true ) && ! self::is_group_enabled( $slug ) ) {
                continue;
            }
            $provider = self::provider( $slug );
            if ( null !== $provider && self::is_switched_on( $slug, $provider ) && $provider->is_active() ) {
                $out[ $slug ] = $provider;
            }
        }
        return $out;
    }

    public static function register_for_request( $providers = null ) {
        if ( null === $providers ) {
            if ( self::$registered ) {
                return self::$report;
            }
            self::$registered = true;
            $providers        = self::enabled_providers();
        }
        $providers = array_filter( (array) $providers, static function ( $p ) {
            return $p instanceof Meta_Field_Provider;
        } );
        if ( ! function_exists( 'register_post_meta' ) || ! function_exists( 'get_registered_meta_keys' ) ) {
            return self::$report;
        }
        foreach ( $providers as $provider ) {
            self::$report = array_merge( self::$report, self::register_provider( $provider ) );
        }
        self::hook_rest_filters();
        return self::$report;
    }

    public static function while_registered( callable $run ) {
        if ( self::$registered ) {
            return $run();
        }
        try {
            self::register_for_request();
            return $run();
        } finally {
            self::unregister_for_request();
        }
    }

    private static function unregister_for_request() {
        if ( function_exists( 'unregister_post_meta' ) ) {
            foreach ( self::$exposed as $post_type => $keys ) {
                foreach ( array_keys( $keys ) as $key ) {
                    unregister_post_meta( $post_type, $key );
                }
            }
        }
        foreach ( self::$hooked_types as $post_type => $guard ) {
            remove_filter( "rest_pre_insert_{$post_type}", $guard, 10 );
            remove_filter( "rest_prepare_{$post_type}", array( __CLASS__, 'hide_meta_from_readers' ), 10 );
        }
        if ( self::$hooked_meta_writes ) {
            foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $action ) {
                remove_action( $action, array( __CLASS__, 'after_meta_write' ), 10 );
            }
        }
        self::$registered         = false;
        self::$report             = array();
        self::$exposed            = array();
        self::$yielded            = array();
        self::$hooked_types       = array();
        self::$hooked_meta_writes = false;
    }

    private static function hook_rest_filters() {
        foreach ( array_keys( self::$exposed ) as $post_type ) {
            if ( isset( self::$hooked_types[ $post_type ] ) ) {
                continue;
            }
            $guard                            = static function ( $prepared_post, $request ) use ( $post_type ) {
                return self::guard_meta_write( $prepared_post, $request, $post_type );
            };
            self::$hooked_types[ $post_type ] = $guard;
            add_filter( "rest_pre_insert_{$post_type}", $guard, 10, 2 );
            add_filter( "rest_prepare_{$post_type}", array( __CLASS__, 'hide_meta_from_readers' ), 10, 2 );
        }
        if ( ( ! empty( self::$exposed ) || ! empty( self::$yielded ) ) && ! self::$hooked_meta_writes ) {
            self::$hooked_meta_writes = true;
            foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $action ) {
                add_action( $action, array( __CLASS__, 'after_meta_write' ), 10, 3 );
            }
        }
    }

    public static function after_meta_write( $meta_ids, $post_id, $meta_key ) {
        $post_type = get_post_type( (int) $post_id );
        if ( ! is_string( $post_type ) ) {
            return;
        }
        $provider = self::$exposed[ $post_type ][ (string) $meta_key ] ?? self::$yielded[ $post_type ][ (string) $meta_key ] ?? null;
        if ( null !== $provider ) {
            $provider->after_write( (int) $post_id, array( (string) $meta_key ) );
        }
    }

    public static function copies_as_stored( callable $run ) {
        ++self::$copying;
        try {
            return $run();
        } finally {
            --self::$copying;
        }
    }

    public static function creating_post_type(): ?string {
        return self::$creating_type;
    }

    public static function guard_meta_write( $prepared_post, $request, $post_type ) {
        if ( is_wp_error( $prepared_post ) || empty( self::$exposed[ $post_type ] ) ) {
            return $prepared_post;
        }
        $meta = is_object( $request ) && method_exists( $request, 'get_param' ) ? $request->get_param( 'meta' ) : null;
        if ( ! is_array( $meta ) || empty( $meta ) ) {
            return $prepared_post;
        }
        $user_id = get_current_user_id();
        $post_id = isset( $prepared_post->ID ) ? (int) $prepared_post->ID : 0;
        $refused = array();
        self::$creating_type = 0 === $post_id ? (string) $post_type : null;
        try {
            foreach ( array_keys( $meta ) as $key ) {
                $key = (string) $key;
                if ( ! isset( self::$exposed[ $post_type ][ $key ] ) ) {
                    continue;
                }
                $provider = self::$exposed[ $post_type ][ $key ];
                if ( ! $provider->can_edit_field( $key, $user_id, $post_id ) ) {
                    $refused[ $key ] = (string) $provider->edit_refusal( $key, $user_id, $post_id );
                }
            }
        } finally {
            self::$creating_type = null;
        }
        if ( ! empty( $refused ) ) {
            $parts = array();
            foreach ( $refused as $key => $reason ) {
                $parts[] = sprintf( '"%s" (%s)', $key, $reason );
            }
            return new \WP_Error(
                'easy_mcp_ai_meta_forbidden',
                sprintf( 'You are not allowed to set %s. Nothing was saved.', implode( ', ', $parts ) ),
                array( 'status' => 403 )
            );
        }
        $invalid = array();
        foreach ( $meta as $key => $value ) {
            $key = (string) $key;
            if ( isset( self::$exposed[ $post_type ][ $key ] ) ) {
                $invalid[] = (string) self::$exposed[ $post_type ][ $key ]->value_refusal( $key, $value, $post_id );
            }
        }
        $invalid = array_values( array_filter( $invalid ) );
        if ( empty( $invalid ) ) {
            return $prepared_post;
        }
        $message = implode( ' ', $invalid ) . ' Nothing was saved.';
        return new \WP_Error(
            'rest_invalid_param',
            $message,
            array(
                'status' => 400,
                'params' => array( 'meta' => $message ),
            )
        );
    }

    public static function hide_meta_from_readers( $response, $post ) {
        if ( ! is_object( $post ) || empty( $post->post_type ) || empty( self::$exposed[ $post->post_type ] ) ) {
            return $response;
        }
        if ( ! is_object( $response ) || ! method_exists( $response, 'get_data' ) || ! method_exists( $response, 'set_data' ) ) {
            return $response;
        }
        if ( current_user_can( 'edit_post', (int) $post->ID ) ) {
            return $response;
        }
        $data = $response->get_data();
        if ( ! is_array( $data ) || empty( $data['meta'] ) || ! is_array( $data['meta'] ) ) {
            return $response;
        }
        $changed = false;
        foreach ( array_keys( self::$exposed[ $post->post_type ] ) as $key ) {
            if ( array_key_exists( $key, $data['meta'] ) ) {
                unset( $data['meta'][ $key ] );
                $changed = true;
            }
        }
        if ( $changed ) {
            $response->set_data( $data );
        }
        return $response;
    }

    public static function exposing_provider( $post_type, $key ) {
        return self::$exposed[ (string) $post_type ][ (string) $key ] ?? null;
    }

    public static function exposed_keys() {
        $out = array();
        foreach ( self::$exposed as $type => $keys ) {
            $out[ $type ] = array_keys( $keys );
        }
        return $out;
    }

    public static function set_providers( array $providers ) {
        self::$replaced = array();
        foreach ( $providers as $slug => $provider ) {
            if ( $provider instanceof Meta_Field_Provider ) {
                self::$replaced[ (string) $slug ] = $provider;
            }
        }
    }

    public static function reset() {
        self::$registered   = false;
        self::$report       = array();
        self::$providers    = array();
        self::$replaced     = null;
        self::$exposed      = array();
        self::$yielded      = array();
        self::$hooked_types = array();
        self::$hooked_meta_writes = false;
    }

    public static function register_provider( Meta_Field_Provider $provider ) {
        $report = array();
        $global = get_registered_meta_keys( 'post', '' );
        $fields = $provider->get_fields();

        foreach ( $provider->get_post_types() as $post_type ) {
            $post_type = (string) $post_type;
            if ( '' === $post_type ) {
                continue;
            }
            $subtype = get_registered_meta_keys( 'post', $post_type );

            foreach ( $fields as $key => $field ) {
                $slot = $post_type . ':' . $key;

                if ( isset( $subtype[ $key ] ) ) {
                    $report[ $slot ]                     = 'vendor';
                    self::$yielded[ $post_type ][ $key ] = $provider;
                    continue;
                }
                if ( isset( $global[ $key ] ) && ! empty( $global[ $key ]['show_in_rest'] ) ) {
                    $report[ $slot ]                     = 'vendor';
                    self::$yielded[ $post_type ][ $key ] = $provider;
                    continue;
                }

                $vendor_sanitize = isset( $global[ $key ]['sanitize_callback'] ) && is_callable( $global[ $key ]['sanitize_callback'] )
                    ? $global[ $key ]['sanitize_callback']
                    : null;
                $vendor_auth = null;
                if ( isset( $global[ $key ]['auth_callback'] ) && is_callable( $global[ $key ]['auth_callback'] )
                    && ! in_array( $global[ $key ]['auth_callback'], array( '__return_true', '__return_false' ), true ) ) {
                    $vendor_auth = $global[ $key ]['auth_callback'];
                }
                $subtype_filter_exists = (bool) has_filter( "auth_post_meta_{$key}_for_{$post_type}" );

                $registered = register_post_meta( $post_type, $key, self::registration_args( $provider, $key, $field, $vendor_sanitize, $vendor_auth, $subtype_filter_exists ) );

                $report[ $slot ] = $registered ? 'registered' : 'failed';
                if ( $registered ) {
                    self::$exposed[ $post_type ][ $key ] = $provider;
                }
            }
        }
        return $report;
    }

    public static function registration_args( Meta_Field_Provider $provider, $key, array $field, $vendor_sanitize = null, $vendor_auth = null, $respect_allowed = false ) {
        $type   = isset( $field['type'] ) ? (string) $field['type'] : 'string';
        $schema = array();
        if ( 'array' === $type ) {
            $schema['items'] = isset( $field['items'] ) ? $field['items'] : array( 'type' => 'string' );
        } elseif ( 'object' === $type ) {
            $schema['properties']           = isset( $field['properties'] ) ? $field['properties'] : array();
            $schema['additionalProperties'] = false;
        } elseif ( 'string' === $type && ! empty( $field['enum'] ) && empty( $field['enum_is_hint'] ) ) {
            $schema['enum'] = array_values( (array) $field['enum'] );
        }

        return array(
            'type'              => $type,
            'single'            => true,
            'description'       => isset( $field['description'] ) ? (string) $field['description'] : '',
            'show_in_rest'      => empty( $schema ) ? true : array( 'schema' => $schema ),
            'sanitize_callback' => static function ( $value, $meta_key, $object_type = 'post', $object_subtype = '' ) use ( $provider, $key, $vendor_sanitize ) {
                if ( 0 === self::$copying ) {
                    $value = $provider->sanitize( $key, $value );
                }
                if ( null !== $vendor_sanitize ) {
                    $value = call_user_func( $vendor_sanitize, $value, $meta_key, $object_type, $object_subtype );
                }
                return $value;
            },
            'auth_callback'     => static function ( $allowed, $meta_key, $object_id, $user_id = 0, $cap = '', $caps = array() ) use ( $provider, $key, $vendor_auth, $respect_allowed ) {
                $user_id   = (int) $user_id;
                $object_id = (int) $object_id;
                if ( ! user_can( $user_id, 'edit_post', $object_id ) ) {
                    return false;
                }
                if ( ! $provider->can_edit_field( $key, $user_id, $object_id ) ) {
                    return false;
                }
                if ( $respect_allowed && ! $allowed ) {
                    return false;
                }
                if ( null !== $vendor_auth && ! call_user_func( $vendor_auth, $allowed, $meta_key, $object_id, $user_id, $cap, $caps ) ) {
                    return false;
                }
                return true;
            },
        );
    }

    public static function writable_keys() {
        $out = array();
        foreach ( self::enabled_providers() as $provider ) {
            foreach ( array_keys( $provider->get_fields() ) as $key ) {
                $out[ $key ] = $provider->get_label();
            }
        }
        return $out;
    }

    public static function describe_writable_keys() {
        $parts = array();
        foreach ( self::enabled_providers() as $provider ) {
            $keys = array_keys( $provider->get_fields() );
            if ( array() !== $keys ) {
                $parts[] = $provider->get_label() . ' (' . implode( ', ', $keys ) . ')';
            }
        }
        if ( empty( $parts ) ) {
            return '';
        }
        return ' Plugin integration keys writable on this site: ' . implode( '; ', $parts ) . '.';
    }

    public static function provider_for_key( $key ) {
        $providers = self::all_providers();
        foreach ( $providers as $provider ) {
            if ( array_key_exists( (string) $key, $provider->get_fields() ) ) {
                return $provider;
            }
        }
        foreach ( $providers as $provider ) {
            if ( $provider->owns_key( $key ) ) {
                return $provider;
            }
        }
        return null;
    }

    public static function explain_ignored_keys( array $keys ) {
        $out = array();
        foreach ( $keys as $key ) {
            $key      = (string) $key;
            $provider = self::provider_for_key( $key );
            if ( null === $provider ) {
                continue;
            }
            if ( array() === $provider->get_fields() ) {
                $out[ $key ] = self::explain_unexposed_key( $provider, $key );
                continue;
            }
            $label = $provider->get_label();
            $slug  = $provider->get_group_slug();
            $tool  = $provider->write_tool_for( $key );

            if ( ! $provider->is_active() ) {
                $out[ $key ] = sprintf( '"%s" is a %s meta key, but %s is not active on this site.', $key, $label, $label );
                continue;
            }
            $exposed = array_key_exists( $key, $provider->get_fields() );
            if ( ! self::is_switched_on( $slug, $provider ) ) {
                if ( ! $exposed ) {
                    $out[ $key ] = sprintf(
                        '"%1$s" is a %2$s meta key. %2$s is installed but its integration is not enabled under Easy MCP AI → Tools%3$s.',
                        $key,
                        $label,
                        '' !== $tool ? '; once an administrator enables it, one of its tools writes this key' : ''
                    );
                    continue;
                }
                $out[ $key ] = sprintf(
                    '"%s" is a %s meta key. %s is installed but its integration is not enabled under Easy MCP AI → Tools; once an administrator enables it, this key can be written here%s.',
                    $key,
                    $label,
                    $label,
                    self::off_tool_follows( $provider ) ? ' and ' . $provider->get_dedicated_tool() . ' becomes available' : ''
                );
                continue;
            }
            $reached = '' !== $tool && \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( $tool );
            if ( ! $exposed && $reached ) {
                $out[ $key ] = sprintf( '"%1$s" is a %2$s meta key that Easy MCP AI does not write as post meta: use %3$s.', $key, $label, $tool );
                continue;
            }
            if ( ! $exposed ) {
                $out[ $key ] = sprintf(
                    '"%s" is a %s meta key that Easy MCP AI does not expose. Writable %s keys: %s.',
                    $key,
                    $label,
                    $label,
                    implode( ', ', array_keys( $provider->get_fields() ) )
                );
                continue;
            }
            $out[ $key ] = sprintf(
                '"%s" is exposed for %s on public, REST-enabled post types; %s may have registered it for this post type itself without REST exposure, in which case Easy MCP AI defers to it%s.',
                $key,
                $label,
                $label,
                $reached ? ' — use ' . $tool : ''
            );
        }
        return $out;
    }

    public static function reachable_read_tool( string $key ): string {
        $provider = self::provider_for_key( $key );
        if ( null === $provider || ! $provider->is_active() ) {
            return '';
        }
        $tool = (string) $provider->read_tool_for( $key );
        return '' !== $tool && \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( $tool ) ? $tool : '';
    }

    private static function explain_unexposed_key( Meta_Field_Provider $provider, string $key ): string {
        $label = $provider->get_label();
        if ( ! $provider->is_active() ) {
            return sprintf( '"%1$s" belongs to %2$s, which is not active on this site.', $key, $label );
        }
        $field = $provider->mirrored_field( $key );
        if ( '' === $field ) {
            return sprintf( '"%1$s" belongs to %2$s, and Easy MCP AI does not write it.', $key, $label );
        }
        return sprintf( '"%1$s" is only a copy of the %2$s field %3$s keeps in its own storage: %3$s does not read it back, so writing it changes nothing on the site.', $key, $field, $label )
            . ( $provider->hands_off_to_tool( $field ) ? self::mirror_handoff( $provider, $field ) : '' );
    }

    private static function mirror_handoff( Meta_Field_Provider $provider, string $field ): string {
        if ( ! class_exists( '\\Easy_MCP_AI\\MCP\\Server' ) ) {
            return '';
        }
        $tool = $provider->get_dedicated_tool();
        if ( ! self::is_switched_on( $provider->get_group_slug(), $provider ) ) {
            if ( ! self::off_tool_follows( $provider ) ) {
                return '';
            }
            $lacking = \Easy_MCP_AI\Tools\Tool_Directories::lacking_prerequisite( $tool );
            return null !== $lacking
                ? ' ' . $tool . ' ' . \Easy_MCP_AI\MCP\Tool_Status::predicate( array( 'status' => \Easy_MCP_AI\Tools\Tool_Directories::requirement_status( $lacking ) ) )
                : sprintf( ' Once an administrator enables the %1$s integration under Easy MCP AI → Tools, %3$s writes it through its %2$s field.', $provider->get_label(), $field, $tool );
        }
        $status = \Easy_MCP_AI\MCP\Server::current_call_tool_status( $tool );
        if ( null !== $status && 0 === strpos( $status['status'], 'needs_' ) ) {
            return ' ' . $tool . ' ' . \Easy_MCP_AI\MCP\Tool_Status::predicate( $status );
        }
        return \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( $tool ) ? sprintf( ' Write it through the %1$s field of %2$s instead.', $field, $tool ) : '';
    }

    private static function off_tool_follows( Meta_Field_Provider $provider ): bool {
        $tool = $provider->get_dedicated_tool();
        if ( '' === $tool || ! class_exists( '\\Easy_MCP_AI\\MCP\\Server' ) ) {
            return false;
        }
        $status = \Easy_MCP_AI\MCP\Server::current_call_tool_status( $tool );
        return null !== $status && 'integration_off' === $status['status']
            && \Easy_MCP_AI\Tools\Tool_State::resolve( $tool, false )[0]
            && \Easy_MCP_AI\MCP\Server::matches_tool_patterns( $tool, (array) \Easy_MCP_AI\Config::get( 'allowed_tool_patterns' ) )
            && self::holds_capability_of( $provider->get_dedicated_tool_class() );
    }

    private static function holds_capability_of( string $class ): bool {
        $indexed = '' !== $class && null !== \Easy_MCP_AI\Tools\Tool_Index::record( $class );
        if ( ! $indexed && ( '' === $class || ! class_exists( $class ) || ! is_subclass_of( $class, 'Easy_MCP_AI\\Tools\\Base_Tool' ) ) ) {
            return false;
        }
        $cap = \Easy_MCP_AI\MCP\Server::effective_required_capability(
            \Easy_MCP_AI\Tools\Tool_Registry::record_of_class( $class )['category'],
            \Easy_MCP_AI\Tools\Tool_Registry::access_of_class( $class )['capability']
        );
        return '' === (string) $cap || \current_user_can( $cap );
    }
}
