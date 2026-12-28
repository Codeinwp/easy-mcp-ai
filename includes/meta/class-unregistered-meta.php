<?php

namespace Easy_MCP_AI\Meta;

use Easy_MCP_AI\Tools\Menus\Menu_Item_Meta_Writes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Unregistered_Meta {

    const CORE_KEYS = array(
        '_edit_lock',
        '_edit_last',
        '_thumbnail_id',
        '_encloseme',
        '_pingme',
        ...Menu_Item_Meta_Writes::CORE_KEYS,
        Menu_Item_Meta_Writes::ORPHAN_KEY,
        '_wp_admin_notified',
        '_wp_attached_file',
        '_wp_desired_post_slug',
        '_wp_font_face_file',
        '_wp_ignored_hooked_blocks',
        '_wp_old_date',
        '_wp_old_slug',
        '_wp_page_template',
        '_wp_sideloaded_file',
        '_wp_suggested_privacy_policy_content',
        '_wp_user_notified',
    );

    const CORE_PREFIXES = array( '_wp_attachment_', '_wp_trash_meta_', '_wp_user_request_' );

    const INTEGRATION_POST_TYPES = array(
        'product'           => array( 'WooCommerce', 'wp_wc_update_product', 'meta_data' ),
        'product_variation' => array( 'WooCommerce', 'wp_wc_update_product_variation', 'meta_data' ),
        'tribe_events'      => array( 'The Events Calendar', 'wp_tec_update_event' ),
        'tribe_venue'       => array( 'The Events Calendar', '' ),
        'tribe_organizer'   => array( 'The Events Calendar', '' ),
        'gp_elements'       => array( 'GP Premium', 'wp_gp_update_element' ),
    );

    const CODE_POST_TYPES = array( 'gp_elements' );

    const MSG_EMPTY = 'An empty key was not written: a meta key needs a name.';

    const MSG_BYTES = '"%s" was not written: it holds a control character, a non-ASCII byte, a backslash or a trailing space, and the meta table could match it to another key\'s rows. Send the key in plain ASCII.';

    const MSG_CASE = '"%1$s" was not written: the meta table compares keys without regard to case, accents or trailing spaces, so it would change the rows of "%2$s".';

    const MSG_SEND = ' Send "%s".';

    const MSG_SAME_CALL = '"%1$s" was not written: "%2$s" was sent in the same call, and the meta table would write both to the same rows. Send one of them.';

    const MSG_REGISTERED = '"%s" is registered by a plugin or the theme without REST API access, so Easy MCP AI leaves it to them.';

    const MSG_SANITIZED = '"%s" is sanitized by a plugin or the theme with a filter of its own, so Easy MCP AI leaves it to them.';

    const MSG_ALIAS = '"%1$s" is registered for the REST API as "%2$s". Send "%2$s".';

    const MSG_ACF = '"%s" is an ACF field, saved by ACF with its own rules: write it with wp_acf_update_fields.';

    const MSG_CORE ='"%s" is WordPress\'s own bookkeeping, which this tool does not write. Set the post\'s own fields instead (featured_media, template).';

    const MSG_MENU_ITEM = '"%1$s" is how WordPress stores a menu item\'s own fields, so it is not written as meta%2$s.';

    const MSG_INTEGRATION = '"%1$s" was not written: %2$s keeps more than post meta for this item%3$s.';

    const MSG_NO_CUSTOM_FIELDS = '"%1$s" was not written: post type %2$s does not support custom fields, and it is a WordPress type or its REST controller is not WordPress\'s own, so the REST API carries no meta for it.';

    const ESTATIK_TYPE = 'properties';

    const MSG_PROTECTED = '"%s" starts with an underscore, a protected key nothing registers: only administrators (manage_options) can write it.';

    const MSG_VALUE = '"%1$s" was not written: a key nothing registers takes text, a number, an array or an object, and %2$s was sent.';

    const MSG_ARRAY = '"%s" was not written: only administrators (manage_options) can write an array or object to a key nothing registers.';

    const MSG_ROWS = '"%1$s" was not written: it has %2$d values on this post, and this tool would overwrite them all with one.';

    const MSG_STORED = '"%1$s" was not written: its value on this post is %2$s, not text, and this tool would replace it with text.';

    const MSG_SEND_ARRAY = ' Send the whole value as an array or object, not as text.';

    const MSG_STORED_TEXT = '"%1$s" was not written: its value on this post is %2$s, and an array or object was sent. Send the kind of value it holds.';

    const MSG_STORED_OBJECT = '"%s" was not written: its value on this post holds a PHP object, which this tool cannot write back.';

    public static function plan( int $post_id, array $meta ): array {
        $plan = array(
            'open'    => array(),
            'skipped' => array(),
        );
        $post = get_post( $post_id );
        if ( ! is_object( $post ) || empty( $post->post_type ) || ! current_user_can( 'edit_post', $post_id ) ) {
            return $plan;
        }
        $type       = (string) $post->post_type;
        $rest_names = self::rest_names( $type );
        $registered = self::registered_keys( $type );
        $stored     = array_map( 'strval', array_keys( (array) get_post_meta( $post_id ) ) );
        $filtered   = array_merge( Meta_Key_Rule::filtered_keys( 'post', $type, 'auth' ), Meta_Key_Rule::filtered_keys( 'post', $type, 'sanitize' ) );
        $known      = array_merge( array_keys( $rest_names ), array_keys( $registered ), $filtered, self::provider_field_names(), $stored );
        $context    = array(
            'post_id'    => $post_id,
            'type'       => $type,
            'registered' => $registered,
            'known'      => $known,
        );

        foreach ( $meta as $key => $value ) {
            $key = (string) $key;
            if ( isset( $rest_names[ $key ] ) ) {
                continue;
            }
            $why = self::why_not( $key, $value, $context );
            if ( null === $why ) {
                $plan['open'][ $key ] = is_array( $value ) ? $value : (string) $value;
            } elseif ( '' !== $why ) {
                $plan['skipped'][ $key ] = $why;
            }
        }
        return self::without_same_call_spellings( $plan );
    }

    public static function run( callable $call, int $post_id, array $open ) {
        $post   = array() === $open ? null : get_post( $post_id );
        $type   = is_object( $post ) && ! empty( $post->post_type ) ? (string) $post->post_type : '';
        $opened = array();
        try {
            if ( '' !== $type && function_exists( 'register_post_meta' ) ) {
                foreach ( $open as $key => $value ) {
                    self::open( $type, (string) $key, self::registration( $post_id, is_array( $value ) ), $opened );
                }
            }
            return $call();
        } finally {
            foreach ( $opened as $key => $hooked ) {
                self::close( (string) $key, $hooked );
            }
        }
    }

    private static function open( string $type, string $key, array $args, array &$opened ): void {
        $seen  = null;
        $saved = false;
        $last  = static function ( $args, $defaults, $object_type, $meta_key ) use ( $key, &$seen ) {
            if ( 'post' !== $object_type || $key !== $meta_key ) {
                return $args;
            }
            unset( $defaults['default'] );
            $args = wp_parse_args( $args, (array) $defaults );
            if ( empty( $args['auth_callback'] ) ) {
                $args['auth_callback'] = is_protected_meta( $key, 'post' ) ? '__return_false' : '__return_true';
            }
            $suffix = empty( $args['object_subtype'] ) ? '' : '_for_' . $args['object_subtype'];
            foreach ( array( 'auth' => 'auth_callback', 'sanitize' => 'sanitize_callback' ) as $hook => $field ) {
                if ( is_callable( $args[ $field ] ?? null ) ) {
                    $args[ $field ] = self::own( $args[ $field ], self::hooked_at_10( "{$hook}_post_meta_{$key}{$suffix}", $args[ $field ] ) );
                }
            }
            $seen = $args;
            return $args;
        };
        add_filter( 'register_meta_args', $last, PHP_INT_MAX, 4 );
        try {
            $saved = register_post_meta( $type, $key, $args );
        } finally {
            remove_filter( 'register_meta_args', $last, PHP_INT_MAX );
            if ( is_array( $seen ) ) {
                $subtype        = ! empty( $seen['object_subtype'] ) ? (string) $seen['object_subtype'] : '';
                $opened[ $key ] = array(
                    'subtype' => $subtype,
                    'args'    => $seen,
                    'entry'   => $saved ? self::registered_entry( $key, $subtype ) : null,
                );
            }
        }
    }

    private static function close( string $key, array $hooked ): void {
        $subtype = (string) $hooked['subtype'];
        $entry   = $hooked['entry'];
        if ( null !== $entry && self::registered_entry( $key, $subtype ) === $entry ) {
            unregister_meta_key( 'post', $key, $subtype );
            return;
        }
        $suffix = '' === $subtype ? '' : "_for_{$subtype}";
        foreach ( array( 'auth' => 'auth_callback', 'sanitize' => 'sanitize_callback' ) as $hook => $field ) {
            $ours = $hooked['args'][ $field ] ?? null;
            if ( $ours instanceof \Closure ) {
                remove_filter( "{$hook}_post_meta_{$key}{$suffix}", $ours );
            }
        }
    }

    private static function own( callable $callback, bool $theirs ): \Closure {
        if ( $theirs ) {
            return static function ( ...$params ) {
                return $params[0] ?? null;
            };
        }
        return static function ( ...$params ) use ( $callback ) {
            return call_user_func_array( $callback, $params );
        };
    }

    private static function hooked_at_10( string $hook, callable $callback ): bool {
        $at = has_filter( $hook, $callback, 10 );
        return true === $at || 10 === $at;
    }

    private static function registered_entry( string $key, string $subtype ): ?array {
        $all = get_registered_meta_keys( 'post', $subtype );
        return isset( $all[ $key ] ) && is_array( $all[ $key ] ) ? $all[ $key ] : null;
    }

    private static function why_not( string $key, $value, array $context, bool $hint = true ): ?string {
        $post_id    = $context['post_id'];
        $type       = $context['type'];
        $registered = $context['registered'];
        if ( '' === $key ) {
            return self::MSG_EMPTY;
        }
        if ( \Easy_MCP_AI\Cli_Router\Meta_Command::unsafe_key( $key ) || false !== strpos( $key, '\\' ) ) {
            return sprintf( self::MSG_BYTES, $key );
        }
        $variant = Meta_Key_Fold::folded_onto( $key, $context['known'], Meta_Key_Fold::table( 'post' ) );
        if ( null !== $variant ) {
            return self::case_reason( $key, $variant, $value, $context, $hint );
        }
        if ( isset( $registered[ $key ] ) ) {
            $rest = $registered[ $key ]['show_in_rest'] ?? false;
            return is_array( $rest ) && isset( $rest['name'] ) && is_string( $rest['name'] ) && '' !== $rest['name']
                ? sprintf( self::MSG_ALIAS, $key, $rest['name'] )
                : sprintf( self::MSG_REGISTERED, $key );
        }
        if ( self::has_auth_filter( $key, $type ) ) {
            return sprintf( self::MSG_REGISTERED, $key );
        }
        if ( self::has_sanitize_filter( $key, $type ) ) {
            return sprintf( self::MSG_SANITIZED, $key );
        }
        if ( null !== Meta_Exposure::provider_for_key( $key ) ) {
            return '';
        }
        $lower = \Easy_MCP_AI\Ascii::lower( $key );
        if ( null !== Meta_Exposure::provider_for_key( $lower ) ) {
            return self::case_reason( $key, $lower, $value, $context, $hint );
        }
        if ( self::is_acf_field( $key, $post_id ) ) {
            return \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_use( 'wp_acf_update_fields' ) ? sprintf( self::MSG_ACF, $key ) : '';
        }
        $pods = Pods_Fields::refusal( 'post', $type, $key, false );
        if ( null !== $pods ) {
            return $pods;
        }
        $ase = Ase_Fields::refusal( 'post', $post_id, $key, false );
        if ( null !== $ase ) {
            return $ase;
        }
        if ( self::is_core_key( $lower ) ) {
            return self::core_refusal( $key, $lower );
        }
        $elementor = \Easy_MCP_AI\Builders\Elementor_Template_Meta::refusal( $key, $value );
        if ( null !== $elementor ) {
            return $elementor;
        }
        if ( isset( self::INTEGRATION_POST_TYPES[ $type ] ) ) {
            return self::item_refusal( $type, $key, $post_id );
        }
        if ( self::ESTATIK_TYPE === $type && function_exists( 'es_get_property' ) ) {
            $use = \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_use( 'wp_estatik_update_property' ) ? '; write it with wp_estatik_update_property' : '';
            return sprintf( self::MSG_INTEGRATION, $key, 'Estatik', $use );
        }
        $owned = Wprm_Recipe_Meta::refusal( $type, $key ) ?? \Easy_MCP_AI\Tools\Mailster_Campaigns::meta_refusal( $type, $key );
        if ( null !== $owned ) {
            return $owned;
        }
        if ( ! Custom_Fields_Opening::carries_meta( $type ) ) {
            return sprintf( self::MSG_NO_CUSTOM_FIELDS, $key, $type );
        }
        if ( is_protected_meta( $key, 'post' ) && ! current_user_can( 'manage_options' ) ) {
            return sprintf( self::MSG_PROTECTED, $key );
        }
        if ( ! is_string( $value ) && ! is_int( $value ) && ! is_float( $value ) && ! is_array( $value ) ) {
            return sprintf( self::MSG_VALUE, $key, self::describe( $value ) );
        }
        if ( is_array( $value ) && ! current_user_can( 'manage_options' ) ) {
            return sprintf( self::MSG_ARRAY, $key );
        }
        $stored = self::stored_refusal( $post_id, $key, is_array( $value ) );
        if ( null !== $stored ) {
            return $stored;
        }
        $row = self::row_folded_onto( $post_id, $key );
        if ( null !== $row ) {
            return self::case_reason( $key, $row, $value, $context, $hint );
        }
        return null;
    }

    public static function item_refusal( string $type, string $key, int $post_id ): string {
        list( $plugin, $tool ) = self::INTEGRATION_POST_TYPES[ $type ];
        if ( 'gp_elements' === $type && ! \Easy_MCP_AI\Tools\GeneratePress\GP_Elements::tools_write( $key, $post_id ) ) {
            return sprintf( self::MSG_INTEGRATION, $key, $plugin, '; set it on GP Premium\'s Elements screen' );
        }
        $use = '' !== $tool && \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_use( $tool ) ? '; write it with ' . $tool . ( isset( self::INTEGRATION_POST_TYPES[ $type ][2] ) ? ' (a custom field in its ' . self::INTEGRATION_POST_TYPES[ $type ][2] . ')' : '' ) : '';
        return sprintf( self::MSG_INTEGRATION, $key, $plugin, $use );
    }

    private static function case_reason( string $key, string $target, $value, array $context, bool $hint ): string {
        $reason = sprintf( self::MSG_CASE, $key, $target );
        if ( ! $hint || null !== self::why_not( $target, $value, $context, false ) ) {
            return $reason;
        }
        return $reason . sprintf( self::MSG_SEND, $target );
    }

    private static function stored_refusal( int $post_id, string $key, bool $array_sent ): ?string {
        $values = (array) get_post_meta( $post_id, $key, false );
        if ( count( $values ) > 1 ) {
            return sprintf( self::MSG_ROWS, $key, count( $values ) );
        }
        $stored = array() === $values ? '' : reset( $values );
        if ( '' === $stored ) {
            return null;
        }
        if ( self::holds_object( $stored ) ) {
            return sprintf( self::MSG_STORED_OBJECT, $key );
        }
        if ( $array_sent ) {
            return is_array( $stored ) ? null : sprintf( self::MSG_STORED_TEXT, $key, self::describe( $stored ) );
        }
        if ( is_string( $stored ) ) {
            return null;
        }
        return sprintf( self::MSG_STORED, $key, self::describe( $stored ) )
            . ( is_array( $stored ) && current_user_can( 'manage_options' ) ? self::MSG_SEND_ARRAY : '' );
    }

    public static function holds_object( $value ): bool {
        $leaves = array( $value );
        $found  = false;
        array_walk_recursive(
            $leaves,
            static function ( $leaf ) use ( &$found ): void {
                $found = $found || is_object( $leaf );
            }
        );
        return $found;
    }

    private static function without_same_call_spellings( array $plan ): array {
        $groups = array();
        foreach ( array_keys( $plan['open'] ) as $key ) {
            $groups[ Meta_Key_Fold::fold( (string) $key ) ][] = (string) $key;
        }
        foreach ( $groups as $keys ) {
            if ( count( $keys ) < 2 ) {
                continue;
            }
            foreach ( $keys as $i => $key ) {
                unset( $plan['open'][ $key ] );
                $plan['skipped'][ $key ] = sprintf( self::MSG_SAME_CALL, $key, $keys[ 0 === $i ? 1 : 0 ] );
            }
        }
        return $plan;
    }

    private static function registration( int $post_id, bool $is_array ): array {
        return array(
            'type'          => $is_array ? 'object' : 'string',
            'single'        => true,
            'show_in_rest'  => $is_array ? array( 'schema' => array( 'type' => 'object', 'additionalProperties' => true ) ) : true,
            'auth_callback' => static function ( $allowed, $meta_key, $object_id, $user_id ) use ( $post_id, $is_array ): bool {
                return (int) $object_id === $post_id
                    && user_can( (int) $user_id, 'edit_post', (int) $object_id )
                    && ( ( ! $is_array && ! is_protected_meta( (string) $meta_key, 'post' ) ) || user_can( (int) $user_id, 'manage_options' ) );
            },
        );
    }

    private static function rest_names( string $type ): array {
        if ( ! class_exists( '\\WP_REST_Post_Meta_Fields' ) ) {
            return array();
        }
        $schema = ( new \WP_REST_Post_Meta_Fields( $type ) )->get_field_schema();
        return isset( $schema['properties'] ) && is_array( $schema['properties'] ) ? $schema['properties'] : array();
    }

    private static function registered_keys( string $type ): array {
        if ( ! function_exists( 'get_registered_meta_keys' ) ) {
            return array();
        }
        return (array) get_registered_meta_keys( 'post', $type ) + (array) get_registered_meta_keys( 'post', '' );
    }

    private static function provider_field_names(): array {
        $names = array();
        foreach ( Meta_Exposure::all_providers() as $provider ) {
            foreach ( array_keys( $provider->get_fields() ) as $name ) {
                $names[] = (string) $name;
            }
        }
        return $names;
    }

    private static function row_folded_onto( int $post_id, string $key ): ?string {
        global $wpdb;
        if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'prepare' ) || ! method_exists( $wpdb, 'get_col' ) || empty( $wpdb->postmeta ) ) {
            return null;
        }
        $rows = $wpdb->get_col( $wpdb->prepare( "SELECT meta_key FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s", $post_id, $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the table's own comparison is the point; a cached copy would not have it.
        foreach ( (array) $rows as $row ) {
            if ( (string) $row !== $key ) {
                return (string) $row;
            }
        }
        return null;
    }

    private static function has_auth_filter( string $key, string $type ): bool {
        return (bool) has_filter( "auth_post_meta_{$key}_for_{$type}" ) || (bool) has_filter( "auth_post_meta_{$key}" ) || (bool) has_filter( "auth_post_{$type}_meta_{$key}" );
    }

    private static function has_sanitize_filter( string $key, string $type ): bool {
        return (bool) has_filter( "sanitize_post_meta_{$key}_for_{$type}" ) || (bool) has_filter( "sanitize_post_meta_{$key}" );
    }

    public static function is_acf_field( string $key, int $post_id ): bool {
        if ( ! function_exists( 'acf_get_field' ) ) {
            return false;
        }
        $names = array( $key );
        if ( '_' === substr( $key, 0, 1 ) && '' !== substr( $key, 1 ) ) {
            $names[] = substr( $key, 1 );
        }
        foreach ( $names as $name ) {
            if ( is_array( acf_get_field( $name ) ) ) {
                return true;
            }
            $reference = $post_id > 0 && function_exists( 'acf_get_reference' ) ? acf_get_reference( $name, $post_id ) : null;
            if ( is_string( $reference ) && '' !== $reference && is_array( acf_get_field( $reference ) ) ) {
                return true;
            }
        }
        return false;
    }

    private static function core_refusal( string $key, string $lower ): string {
        if ( 0 !== strpos( $lower, '_menu_item_' ) ) {
            return sprintf( self::MSG_CORE, $key );
        }
        $settable = ! in_array( $lower, array( '_menu_item_xfn', Menu_Item_Meta_Writes::ORPHAN_KEY ), true );
        $use      = $settable && \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_use( 'wp_update_menu_item' ) ? '; wp_update_menu_item sets it with its url, target, classes, parent, object_type, object and object_id arguments' : '';
        return sprintf( self::MSG_MENU_ITEM, $key, $use );
    }

    public static function is_core_key( string $lower ): bool {
        if ( in_array( $lower, self::CORE_KEYS, true ) ) {
            return true;
        }
        foreach ( self::CORE_PREFIXES as $prefix ) {
            if ( 0 === strpos( $lower, $prefix ) ) {
                return true;
            }
        }
        return false;
    }

    public static function describe( $value ): string {
        if ( null === $value ) {
            return 'null';
        }
        if ( is_bool( $value ) ) {
            return $value ? 'true' : 'false';
        }
        if ( is_array( $value ) ) {
            return 'an array or object';
        }
        if ( is_string( $value ) ) {
            return 'text';
        }
        return is_int( $value ) || is_float( $value ) ? 'a number' : 'a ' . gettype( $value );
    }
}
