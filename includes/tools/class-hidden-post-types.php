<?php
namespace Easy_MCP_AI\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Hidden_Post_Types {

    const POST_TYPE_NAMESPACE = 'easy-mcp-ai-post-types/v1';

    const TAXONOMY_NAMESPACE = 'easy-mcp-ai-taxonomies/v1';

    const FILTER = 'easy_mcp_ai_open_hidden_post_type';

    const CLOSED_TYPES = array(
        'wpforms',
        'wpforms-template',
        'mb-post-type',
        'mb-taxonomy',
        'acf-field-group',
        'acf-field',
        'acf-post-type',
        'acf-taxonomy',
        'acf-ui-options-page',
        'asenha_cpt',
        'asenha_ctax',
        'options_page_config',
        'asenha_cfgroup',
        'shop_coupon',
        'lp_order',
        'cartflows_flow',
        'us_header',
        'us_grid_layout',
        'custom-css-js',
        'asenha_code_snippet',
    );

    const NAMESPACES = array(
        'post_type' => self::POST_TYPE_NAMESPACE,
        'taxonomy'  => self::TAXONOMY_NAMESPACE,
    );

    const PROPERTIES = array( 'show_in_rest', 'rest_base', 'rest_namespace', 'rest_controller' );

    const RESERVED_FIELDS = array( '_fields', 'author', 'author_exclude', 'class_list', 'comment_status', 'content', 'excerpt', 'featured_media', 'format', 'generated_slug', 'ignore_sticky', 'menu_order', 'meta', 'parent', 'parent_exclude', 'permalink_template', 'ping_status', 'search_semantics', 'sticky', 'title' );

    private static array $open = array();

    private static array $routed = array();

    private static array $left_out = array();

    public static function reaches( string $post_type, object $object ): bool {
        return ! Events_Manager_Posts::owns( $post_type ) && self::opens_for_posts( $post_type, $object );
    }

    private static function opens_for_posts( string $post_type, object $object, bool $repeating = false ): bool {
        if ( ! self::may_open( $post_type, $object ) ) {
            return false;
        }
        $default = Events_Manager_Posts::owns( $post_type ) && ! \is_post_type_viewable( $post_type )
            ? $repeating && Events_Manager_Posts::is_repeating_type( $post_type )
            : self::opens_by_default( $post_type, $object );
        return true === \apply_filters( self::FILTER, $default, $post_type, $object );
    }

    public static function closed_reason( string $post_type, object $object ): string {
        if ( ! empty( $object->show_in_rest ) || Post_Type_Rest_Base::is_builtin( $post_type ) || self::reaches( $post_type, $object ) ) {
            return '';
        }
        $served = Post_Type_Rest_Base::served_type( $post_type );
        if ( null !== $served ) {
            return sprintf( 'its slug is the REST base of post type "%s", which WordPress serves first', $served[0] );
        }
        if ( ! self::may_open( $post_type, $object ) ) {
            return 'it names a REST controller class of its own';
        }
        if ( Events_Manager_Posts::owns( $post_type ) ) {
            return Events_Manager_Posts::has_abilities()
                ? 'Events Manager keeps them in its own tables; use ' . Events_Manager_Posts::TOOLS
                : 'Events Manager keeps them in its own tables too';
        }
        if ( self::opens_by_default( $post_type, $object ) ) {
            return sprintf( 'the %s filter keeps it closed', self::FILTER );
        }
        return sprintf( '%1$s (the %2$s filter can open it)', empty( $object->show_ui ) ? 'it has no admin screen' : 'its plugin must save it', self::FILTER );
    }

    public static function reachable_types(): array {
        $types = array();
        foreach ( (array) \get_post_types( array(), 'objects' ) as $slug => $object ) {
            if ( is_object( $object ) && self::reaches( (string) $slug, $object ) && self::may_read( (string) $slug, $object ) ) {
                $types[ (string) $slug ] = $object;
            }
        }
        return $types;
    }

    private static function may_read( string $post_type, object $object ): bool {
        return \is_post_type_viewable( $post_type ) || \current_user_can( (string) $object->cap->edit_posts );
    }

    public static function reaches_taxonomy( string $taxonomy, object $object ): bool {
        if ( ! empty( $object->show_in_rest ) || ! empty( $object->_builtin ) || empty( $object->show_ui )
            || ! self::uses_own_controller( $object, 'WP_REST_Terms_Controller' ) ) {
            return false;
        }
        $post_types = array_map( 'strval', (array) $object->object_type );
        if ( 0 === strpos( $taxonomy, 'pa_' ) && in_array( 'product', $post_types, true ) ) {
            return false;
        }
        foreach ( $post_types as $post_type ) {
            $type = Events_Manager_Posts::owns( $post_type ) ? null : \get_post_type_object( $post_type );
            if ( is_object( $type ) && ( ! empty( $type->show_in_rest ) || self::reaches( $post_type, $type ) ) ) {
                return true;
            }
        }
        return false;
    }

    public static function may_read_taxonomy( string $taxonomy, object $object ): bool {
        return \is_taxonomy_viewable( $taxonomy ) || \current_user_can( (string) $object->cap->assign_terms );
    }

    public static function reachable_taxonomies(): array {
        $taxonomies = array();
        foreach ( array_keys( (array) \get_post_types( array(), 'objects' ) ) as $post_type ) {
            foreach ( self::hidden_taxonomies_of( (string) $post_type ) as $name => $object ) {
                if ( self::may_read_taxonomy( (string) $name, $object ) ) {
                    $taxonomies[ $name ] = $object;
                }
            }
        }
        return $taxonomies;
    }

    public static function taxonomy_field( string $taxonomy, object $object ): string {
        return empty( $object->rest_base ) ? $taxonomy : (string) $object->rest_base;
    }

    public static function run_for( $value, callable $call ) {
        $object = is_string( $value ) ? \get_post_type_object( $value ) : null;
        if ( ! is_object( $object ) || ! self::reaches( $value, $object ) ) {
            return $call();
        }
        return self::open_type_for( $value, $object, $call );
    }

    private static function open_type_for( string $value, object $object, callable $call ) {
        $taxonomies = self::hidden_taxonomies_of( $value );
        return self::run(
            array( array( 'post_type', $value, $object, false ) ),
            static function () use ( $value, $object, $taxonomies, $call ) {
                $taken    = self::rest_taxonomy_fields( $value ) + array_fill_keys( array_merge( self::RESERVED_FIELDS, self::post_fields( $object ) ), '' );
                $openings = array();
                $left_out = array();
                foreach ( $taxonomies as $name => $taxonomy ) {
                    $field = self::taxonomy_field( $name, $taxonomy );
                    if ( array_key_exists( $field, $taken ) ) {
                        $left_out[ $name ] = array(
                            'field' => $field,
                            'by'    => $taken[ $field ],
                        );
                        continue;
                    }
                    $taken[ $field ] = (string) $name;
                    $openings[]      = array( 'taxonomy', (string) $name, $taxonomy, false );
                }
                $outer          = self::$left_out;
                self::$left_out = $left_out;
                try {
                    return self::run(
                        $openings,
                        static function () use ( $value, $object, $call ) {
                            self::register_routes( 'post_type', $value, $object );
                            return $call();
                        }
                    );
                } finally {
                    self::$left_out = $outer;
                }
            }
        );
    }

    public static function run_for_post( int $post_id, callable $call, bool $repeating = false ) {
        return self::run_for_posts( array( $post_id ), $call, $repeating );
    }

    public static function run_for_posts( array $post_ids, callable $call, bool $repeating = false ) {
        $types = array();
        foreach ( $post_ids as $post_id ) {
            $post = $post_id > 0 ? \get_post( $post_id ) : null;
            if ( is_object( $post ) ) {
                $types[ (string) $post->post_type ] = true;
            }
        }
        foreach ( array_keys( $types ) as $post_type ) {
            $post_type = (string) $post_type;
            $object = \get_post_type_object( $post_type );
            if ( ! is_object( $object ) || ! self::opens_for_posts( $post_type, $object, $repeating ) ) {
                continue;
            }
            $call = static function () use ( $post_type, $object, $call ) {
                return self::open_type_for( $post_type, $object, $call );
            };
        }
        return $call();
    }

    public static function run_for_comment( int $comment_id, callable $call ) {
        $comment = $comment_id > 0 ? \get_comment( $comment_id ) : null;
        return self::run_for_post( is_object( $comment ) ? (int) $comment->comment_post_ID : 0, $call );
    }

    public static function refuse_unreadable_post( int $post_id ): void {
        $post_type = $post_id > 0 ? \get_post_type( $post_id ) : false;
        if ( is_string( $post_type ) ) {
            self::refuse_unreadable( $post_type );
        }
    }

    public static function left_out( string $taxonomy ): ?array {
        return self::$left_out[ $taxonomy ] ?? null;
    }

    public static function run_for_taxonomy( $value, callable $call ) {
        $object = is_string( $value ) ? \get_taxonomy( $value ) : null;
        if ( ! is_object( $object ) || ! self::reaches_taxonomy( $value, $object ) ) {
            return $call();
        }
        return self::run( array( array( 'taxonomy', $value, $object, true ) ), $call );
    }

    public static function open_type( string $base ): ?array {
        $key = 'post_type:' . $base;
        return isset( self::$open[ $key ] ) ? array( $base, self::$open[ $key ]['object'] ) : null;
    }

    public static function refuse_unreadable( string $base ): void {
        $open = self::open_type( $base );
        if ( null === $open || self::may_read( $base, $open[1] ) ) {
            return;
        }
        throw new \RuntimeException( sprintf( 'Reading post type "%1$s" needs the %2$s capability: the type is not public, so its items are shown only to users who can edit them.', $base, (string) $open[1]->cap->edit_posts ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    public static function drop_closed_routes( $endpoints ) {
        if ( ! is_array( $endpoints ) ) {
            return $endpoints;
        }
        foreach ( array_keys( $endpoints ) as $route ) {
            $key = self::route_key( (string) $route );
            if ( null !== $key && ! isset( self::$open[ $key ] ) ) {
                unset( $endpoints[ $route ] );
            }
        }
        return $endpoints;
    }

    private static function hidden_taxonomies_of( string $post_type ): array {
        $taxonomies = array();
        foreach ( (array) \get_object_taxonomies( $post_type, 'objects' ) as $name => $taxonomy ) {
            if ( is_object( $taxonomy ) && self::reaches_taxonomy( (string) $name, $taxonomy ) ) {
                $taxonomies[ (string) $name ] = $taxonomy;
            }
        }
        return $taxonomies;
    }

    private static function rest_taxonomy_fields( string $post_type ): array {
        $fields = array();
        foreach ( (array) \get_object_taxonomies( $post_type, 'objects' ) as $name => $taxonomy ) {
            if ( is_object( $taxonomy ) && ! empty( $taxonomy->show_in_rest ) ) {
                $field                         = self::taxonomy_field( (string) $name, $taxonomy );
                $fields[ $field ]              = (string) $name;
                $fields[ $field . '_exclude' ] = (string) $name;
            }
        }
        return $fields;
    }

    private static function post_fields( object $object ): array {
        $controller              = method_exists( $object, 'get_rest_controller' ) ? $object->get_rest_controller() : null;
        $object->rest_controller = null;
        if ( ! is_object( $controller ) ) {
            return array();
        }
        $schema = $controller->get_item_schema();
        return array_map( 'strval', array_merge( array_keys( (array) ( $schema['properties'] ?? array() ) ), array_keys( (array) $controller->get_collection_params() ) ) );
    }

    private static function may_open( string $post_type, object $object ): bool {
        return empty( $object->show_in_rest ) && ! Post_Type_Rest_Base::is_builtin( $post_type )
            && self::uses_own_controller( $object, 'WP_REST_Posts_Controller' ) && null === Post_Type_Rest_Base::served_type( $post_type );
    }

    private static function opens_by_default( string $post_type, object $object ): bool {
        return ! empty( $object->show_ui ) && ! self::kept_closed( $post_type );
    }

    private static function kept_closed( string $post_type ): bool {
        return in_array( $post_type, self::CLOSED_TYPES, true )
            || ( function_exists( 'wc_get_order_types' ) && in_array( $post_type, (array) \wc_get_order_types(), true ) );
    }

    private static function uses_own_controller( object $object, string $class, string $property = 'rest_controller_class' ): bool {
        $named = isset( $object->$property ) && is_string( $object->$property ) ? ltrim( $object->$property, '\\' ) : '';
        return '' === $named || $class === $named;
    }

    private static function run( array $openings, callable $call ) {
        $opened = array();
        try {
            foreach ( $openings as $opening ) {
                list( $kind, $name, $object, $routes ) = $opening;
                $opened[] = self::open( $kind, $name, $object, $routes );
                if ( $routes ) {
                    self::register_routes( $kind, $name, $object );
                }
            }
            return $call();
        } finally {
            foreach ( array_reverse( $opened ) as $key ) {
                self::close( $key );
            }
        }
    }

    private static function open( string $kind, string $name, object $object, bool $routes ): string {
        $key   = $kind . ':' . $name;
        $saved = array();
        foreach ( self::PROPERTIES as $property ) {
            $saved[ $property ] = $object->$property ?? null;
        }
        self::$open[ $key ] = array(
            'object' => $object,
            'saved'  => $saved,
        );
        $object->show_in_rest   = true;
        $object->rest_namespace = self::NAMESPACES[ $kind ];
        if ( 'post_type' === $kind || $routes ) {
            $object->rest_base = $name;
        }
        return $key;
    }

    public static function has_open( string $post_type ): bool {
        return isset( self::$open[ 'post_type:' . $post_type ] );
    }

    private static function close( string $key ): void {
        $object = self::$open[ $key ]['object'];
        foreach ( self::$open[ $key ]['saved'] as $property => $value ) {
            $object->$property = $value;
        }
        unset( self::$open[ $key ] );
    }

    private static function register_routes( string $kind, string $name, object $object ): void {
        $key    = $kind . ':' . $name;
        $server = \rest_get_server();
        if ( isset( self::$routed[ $key ] ) && self::$routed[ $key ] === $server ) {
            return;
        }
        \add_filter( 'rest_endpoints', array( __CLASS__, 'drop_closed_routes' ), PHP_INT_MAX );
        $controller = method_exists( $object, 'get_rest_controller' ) ? $object->get_rest_controller() : null;
        if ( ! is_object( $controller ) || ! method_exists( $controller, 'register_routes' ) ) {
            throw new \RuntimeException( sprintf( 'WordPress built no REST controller for %1$s "%2$s", so the tools cannot reach it.', 'taxonomy' === $kind ? 'taxonomy' : 'post type', $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $controller->register_routes();
        if ( 'post_type' === $kind && self::serves_revisions( $name, $object ) ) {
            ( new \WP_REST_Revisions_Controller( $name ) )->register_routes();
        }
        self::$routed[ $key ] = $server;
    }

    public static function reaches_revisions( string $post_type, object $object ): bool {
        return self::opens_for_posts( $post_type, $object ) && self::serves_revisions( $post_type, $object );
    }

    private static function serves_revisions( string $post_type, object $object ): bool {
        return \post_type_supports( $post_type, 'revisions' ) && self::uses_own_controller( $object, 'WP_REST_Revisions_Controller', 'revisions_rest_controller_class' );
    }

    private static function route_key( string $route ): ?string {
        foreach ( self::NAMESPACES as $kind => $namespace ) {
            $prefix = '/' . $namespace;
            if ( $route === $prefix ) {
                return '';
            }
            if ( 0 === strpos( $route, $prefix . '/' ) ) {
                return $kind . ':' . explode( '/', substr( $route, strlen( $prefix ) + 1 ), 2 )[0];
            }
        }
        return null;
    }
}
