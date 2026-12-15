<?php

namespace Easy_MCP_AI\Tools\Pods;

use Easy_MCP_AI\Approvals\Preview_Values;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Nested_Secrets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Pods_Api {

    private static int $depth = 0;

    const WITHHELD = 'its message repeated a Password value sent, so it is not shown.';

    const UNCHANGED_AFTER_SAVE = 'Pods saved, but every value sent reads back as it was before (Pods cleans what it saves), so none of them changed.';

    const HOOK_PREFIX = 'pods_';

    const REQUIRED_FUNCTIONS = array( 'pods', 'pods_api', 'pods_is_admin', 'pods_current_user_can_access_object', 'pods_meta' );

    const LINK_NAMES = array( '_link', 'detail_url', 'permalink', 'the_permalink' );

    const POST_ROW_KEYS = array( 'filter', 'ancestors', 'page_template', 'post_category', 'tags_input' );

    const META_TYPES = array( 'post_type', 'media', 'taxonomy', 'user', 'comment' );

    const BOX_CONTEXTS = array( 'side', 'normal', 'advanced' );

    private static array $secrets = array();

    private static array $failed_queries = array();

    const REFUSED_QUERY = "\x1F";

    const LAYERS = 10;

    const REFUSED_POD_OPTIONS = array(
        'update_count_callback'  => 'it names a PHP function WordPress runs whenever a term count is updated, so it cannot be set through a tool',
        'id'                     => 'the pod is named by `pod`',
        'name'                   => 'a pod cannot be renamed here',
        'old_name'               => 'a pod cannot be renamed here',
        'type'                   => 'a pod\'s type is set when it is created',
        'storage'                => 'a pod\'s storage is set when it is created',
        'object'                 => 'the content type a pod extends is set when it is created',
        'groups'                 => 'groups have their own tools',
        'fields'                 => 'fields have their own tools',
        'order'                  => 'groups and fields are ordered with their own tools',
        'overwrite'              => 'it would remove every group and field the call does not send',
        'create_extend'          => 'use `mode` when creating a pod',
        'pod'                    => 'the pod is named by `pod`',
        'delete_all'             => 'it deletes content',
        'bypass_table_schema'    => 'it changes how Pods builds the pod\'s table',
        'overwrite_table_schema' => 'it changes how Pods builds the pod\'s table',
        'method'                 => 'Pods discards it, so it would not be saved',
    );

    public static function unavailable(): ?string {
        if ( ! function_exists( 'pods' ) || ! function_exists( 'pods_api' ) ) {
            return 'Pods is not active on this site.';
        }
        foreach ( self::REQUIRED_FUNCTIONS as $function ) {
            if ( ! function_exists( $function ) ) {
                return sprintf( 'This Pods release lacks %s(), which the Pods tools use to check access; update Pods to 3.1 or later.', $function );
            }
        }
        return null;
    }

    public static function require_available(): void {
        $reason = self::unavailable();
        if ( null !== $reason ) {
            throw new \RuntimeException( $reason ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function admin_capability(): string {
        if ( current_user_can( 'pods' ) ) {
            return 'pods';
        }
        if ( ! is_multisite() && current_user_can( 'delete_users' ) ) {
            return 'delete_users';
        }
        if ( function_exists( 'pods_is_admin' ) && \pods_is_admin( 'pods' ) ) {
            return 'read';
        }
        return is_multisite() ? 'pods' : 'delete_users';
    }

    public static function require_admin(): void {
        self::require_available();
        if ( ! \pods_is_admin( 'pods' ) ) {
            throw new \RuntimeException( 'Pods allows only its administrators to read or change pods, groups and fields (pods_is_admin), and this account is not one. Nothing was changed.' );
        }
    }

    public static function run( callable $call, string $doing ) {
        global $wpdb;
        if ( self::$depth > 0 ) {
            return self::worded( $call, $doing );
        }
        $mode     = static function () {
            return 'exception';
        };
        $fallback = static function () {
            return false;
        };
        $query = static function ( $result, $params ) use ( $wpdb ) {
            if ( false === $result && ! empty( $params->error ) && ! empty( $wpdb->last_error ) ) {
                $text  = "{$params->error}; SQL: {$params->sql}; Response: {$wpdb->last_error}";
                $error = (string) $params->error;
                for ( $pass = 0; $pass < self::LAYERS && ! isset( self::$failed_queries[ $text ] ); ++$pass ) {
                    self::$failed_queries[ $text ] = $error;
                    $text                          = wp_kses_post( $text );
                    $error                         = wp_kses_post( $error );
                }
            }
            return $result;
        };
        $debug = array();
        foreach ( array_keys( $_GET ) as $key ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only the keys are compared.
            if ( 0 === strpos( (string) $key, 'pods_debug' ) ) {
                $debug[ $key ] = $_GET[ $key ]; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- kept to be put back as it was.
                unset( $_GET[ $key ] );
            }
        }
        add_filter( 'pods_error_mode', $mode, PHP_INT_MAX );
        add_filter( 'pods_error_exception_fallback_enabled', $fallback, PHP_INT_MAX );
        add_filter( 'pods_data_query_result', $query, PHP_INT_MAX, 2 );
        $shown = is_object( $wpdb ) && method_exists( $wpdb, 'hide_errors' ) ? $wpdb->hide_errors() : null;
        ++self::$depth;
        try {
            return self::worded( $call, $doing );
        } finally {
            --self::$depth;
            if ( null !== $shown ) {
                $wpdb->show_errors( $shown );
            }
            remove_filter( 'pods_error_mode', $mode, PHP_INT_MAX );
            remove_filter( 'pods_error_exception_fallback_enabled', $fallback, PHP_INT_MAX );
            remove_filter( 'pods_data_query_result', $query, PHP_INT_MAX );
            self::$failed_queries = array();
            $_GET                 = $debug + $_GET;
        }
    }

    public static function save( callable $call, string $doing, $pod, array $values ) {
        $secrets = self::$secrets;
        foreach ( self::fields( $pod ) as $name => $field ) {
            if ( 'password' !== (string) $field->get_arg( 'type' ) || ! isset( $values[ $name ] ) ) {
                continue;
            }
            foreach ( (array) $values[ $name ] as $value ) {
                if ( is_scalar( $value ) && '' !== (string) $value ) {
                    foreach ( array( (string) $value, str_replace( '@wp_', '{prefix}', (string) $value ) ) as $form ) {
                        array_push( $secrets, $form, esc_html( $form ), wp_kses_post( $form ) );
                    }
                }
            }
        }
        $outer         = self::$secrets;
        self::$secrets = array_values( array_unique( array_filter( $secrets, 'strlen' ) ) );
        try {
            return self::run( $call, $doing );
        } finally {
            self::$secrets = $outer;
        }
    }

    private static function worded( callable $call, string $doing ) {
        try {
            $result = $call();
        } catch ( Pods_Error $e ) {
            throw $e;
        } catch ( \Throwable $e ) {
            throw new Pods_Error( sprintf( 'Pods could not %1$s: %2$s', $doing, self::plain( $e->getMessage() ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return self::checked( $result, $doing );
    }

    private static function checked( $result, string $doing ) {
        if ( is_wp_error( $result ) ) {
            throw new Pods_Error( sprintf( 'Pods could not %1$s: %2$s', $doing, self::plain( $result->get_error_message() ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $result;
    }

    private static function plain( string $message ): string {
        foreach ( self::$failed_queries as $text => $error ) {
            $message = str_replace( $text, $error . self::REFUSED_QUERY, $message );
        }
        $forms = self::secret_forms();
        $spans = null === $forms ? null : self::secret_spans( $message, $forms );
        if ( null === $spans ) {
            return self::WITHHELD;
        }
        $masked = '';
        $from   = 0;
        foreach ( $spans as $span ) {
            $masked .= substr( $message, $from, $span[0] - $from ) . Nested_Secrets::MASK;
            $from    = $span[1];
        }
        $masked .= (string) substr( $message, $from );
        $text    = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( str_replace( '</li>', '; ', $masked ) ) ) );
        foreach ( array() === $forms ? array() : explode( Nested_Secrets::MASK, $text ) as $piece ) {
            $piece = self::decoded( $piece );
            if ( null === $piece || self::holds( $piece, $forms ) ) {
                return self::WITHHELD;
            }
        }
        $text = trim( str_replace( self::REFUSED_QUERY, '; the database refused the query', $text ), '; ' );
        return '' === $text ? 'it gave no reason.' : $text;
    }

    private static function decoded( string $text ): ?string {
        for ( $pass = 0; $pass < self::LAYERS; ++$pass ) {
            $next = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
            if ( $next === $text ) {
                return $text;
            }
            $text = $next;
        }
        return null;
    }

    private static function secret_forms(): ?array {
        $forms = array();
        foreach ( self::$secrets as $secret ) {
            for ( $pass = 0, $form = $secret; html_entity_decode( $form, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) !== $form; ++$pass ) {
                if ( self::LAYERS === $pass ) {
                    return null;
                }
                $forms[] = $form;
                $form    = html_entity_decode( $form, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
            }
            $forms[] = $form;
        }
        return array_values( array_unique( array_filter( $forms, 'strlen' ) ) );
    }

    private static function holds( string $text, array $forms ): bool {
        foreach ( $forms as $form ) {
            if ( false !== strpos( $text, $form ) ) {
                return true;
            }
        }
        return false;
    }

    private static function secret_spans( string $message, array $forms ): ?array {
        if ( array() === $forms ) {
            return array();
        }
        $found  = array();
        $layers = array();
        for ( $text = $message; ; $text = $next ) {
            foreach ( $forms as $form ) {
                for ( $at = strpos( $text, $form ); false !== $at; $at = strpos( $text, $form, $at + 1 ) ) {
                    $found[] = self::source_range( $layers, $at, $at + strlen( $form ) );
                }
            }
            list( $next, $runs ) = self::decode_layer( $text );
            if ( $next === $text ) {
                break;
            }
            if ( self::LAYERS === count( $layers ) ) {
                return null;
            }
            $layers[] = $runs;
        }
        sort( $found );
        $spans = array();
        foreach ( $found as $span ) {
            $last = count( $spans ) - 1;
            if ( 0 <= $last && $span[0] <= $spans[ $last ][1] ) {
                $spans[ $last ][1] = max( $spans[ $last ][1], $span[1] );
            } else {
                $spans[] = $span;
            }
        }
        return $spans;
    }

    private static function decode_layer( string $text ): array {
        $decoded = '';
        $runs    = array();
        preg_match_all( '/&(?:#[0-9]+|#x[0-9a-f]+|[a-z][a-z0-9]*);|[^&]+|&/i', $text, $units, PREG_OFFSET_CAPTURE );
        foreach ( $units[0] as $unit ) {
            $read     = '&' === $unit[0][0] ? html_entity_decode( $unit[0], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : $unit[0];
            $runs[]   = array( strlen( $decoded ), $unit[1], $unit[1] + strlen( $unit[0] ), $read !== $unit[0] );
            $decoded .= $read;
        }
        return array( $decoded, $runs );
    }

    private static function source_range( array $layers, int $start, int $end ): array {
        for ( $layer = count( $layers ) - 1; 0 <= $layer; --$layer ) {
            $start = self::source_byte( $layers[ $layer ], $start )[0];
            $end   = self::source_byte( $layers[ $layer ], $end - 1 )[1];
        }
        return array( $start, $end );
    }

    private static function source_byte( array $runs, int $at ): array {
        $low  = 0;
        $high = count( $runs ) - 1;
        while ( $low < $high ) {
            $mid = intdiv( $low + $high + 1, 2 );
            if ( $runs[ $mid ][0] <= $at ) {
                $low = $mid;
            } else {
                $high = $mid - 1;
            }
        }
        $run = $runs[ $low ];
        return $run[3] ? array( $run[1], $run[2] ) : array( $run[1] + $at - $run[0], $run[1] + $at - $run[0] + 1 );
    }

    public static function pod( string $name ) {
        $pod = '' === $name ? null : self::run(
            static function () use ( $name ) {
                return \pods_api()->load_pod( array( 'name' => $name ), false );
            },
            'load the pod'
        );
        if ( ! is_object( $pod ) ) {
            throw new \InvalidArgumentException( Refusal_Text::fit( 'No pod is named "%1$s".%2$s', array( $name, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_pods_list_pods' ) ? ' wp_pods_list_pods lists the pods.' : '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $pod;
    }

    public static function group( $pod, string $name ) {
        foreach ( $pod->get_groups() as $group ) {
            if ( (string) $group->get_arg( 'name' ) === $name ) {
                return $group;
            }
        }
        throw new Detailed_Tool_Error( Refusal_Text::fit( 'The pod has no group named "%s".', array( $name ) ), 'Its groups: ' . self::names_or_none( $pod->get_groups() ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    public static function field( $pod, string $name ) {
        $fields = self::fields( $pod );
        if ( ! isset( $fields[ $name ] ) ) {
            throw new Detailed_Tool_Error( Refusal_Text::fit( 'The pod has no field named "%s".', array( $name ) ), 'Its fields: ' . self::names_or_none( $fields ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $fields[ $name ];
    }

    public static function fields( $pod ): array {
        $fields = array();
        foreach ( $pod->get_fields() as $field ) {
            $fields[ (string) $field->get_arg( 'name' ) ] = $field;
        }
        return $fields;
    }

    public static function masked( array $reply, $pod, array $members ): array {
        $secret = array();
        foreach ( self::fields( $pod ) as $name => $field ) {
            if ( 'password' === $field->get_arg( 'type' ) ) {
                $secret[ $name ] = true;
            }
        }
        if ( array() === $secret ) {
            return $reply;
        }
        $paths = array();
        foreach ( $members as $member ) {
            $reply = self::mask_at( $reply, explode( '.', $member ), $secret, '', $paths );
        }
        if ( array() === $paths ) {
            return $reply;
        }
        $listed            = isset( $reply['redacted'] ) && is_array( $reply['redacted'] ) ? $reply['redacted'] : array();
        $reply['redacted'] = Nested_Secrets::listed( array_merge( $listed, $paths ) );
        return $reply;
    }

    private static function mask_at( array $node, array $steps, array $secret, string $at, array &$paths ): array {
        $step = (string) array_shift( $steps );
        $keys = '*' === $step ? array_keys( $node ) : ( array_key_exists( $step, $node ) ? array( $step ) : array() );
        foreach ( $keys as $key ) {
            if ( ! is_array( $node[ $key ] ) ) {
                continue;
            }
            if ( array() !== $steps ) {
                $node[ $key ] = self::mask_at( $node[ $key ], $steps, $secret, $at . $key . '.', $paths );
                continue;
            }
            foreach ( array_intersect_key( $node[ $key ], $secret ) as $name => $value ) {
                if ( null !== $value && '' !== $value && false !== $value ) {
                    $node[ $key ][ $name ] = Nested_Secrets::MASK;
                    $paths[]               = $at . $key . '.' . $name;
                }
            }
        }
        return $node;
    }

    public static function paired_fields( array $ids, int $skip ): array {
        $out = array();
        foreach ( self::all_pods() as $other ) {
            if ( (int) $other->get_arg( 'id' ) === $skip ) {
                continue;
            }
            foreach ( self::fields( $other ) as $name => $field ) {
                $raw = $field->get_args()['sister_id'] ?? 0;
                if ( is_scalar( $raw ) && in_array( (int) $raw, $ids, true ) ) {
                    $out[ $other->get_arg( 'name' ) . '.' . $name ] = 'pod' === (string) $other->get_arg( 'type' );
                }
            }
        }
        return $out;
    }

    public static function paired_text( array $paired, string $with, bool $rows ): string {
        if ( array() === $paired ) {
            return '';
        }
        $names = array();
        foreach ( $paired as $name => $content_type ) {
            $names[] = $rows && $content_type ? $name . ' (an Advanced Content Type, which keeps no other copy)' : (string) $name;
        }
        return sprintf(
            'Pods unpairs the relationship fields paired with %1$s%2$s: %3$s.',
            $with,
            $rows ? ' and deletes the values they hold in its relationship table' : '',
            implode( ', ', $names )
        );
    }

    public static function all_pods(): array {
        $loaded = self::run(
            static function () {
                return \pods_api()->load_pods( array() );
            },
            'list the pods'
        );
        return array_values( array_filter( is_array( $loaded ) ? $loaded : array(), 'is_object' ) );
    }

    public static function require_deleted( int $id, string $what, string $removed ): void {
        if ( null === get_post( $id ) ) {
            return;
        }
        throw new Detailed_Tool_Error( // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            Refusal_Text::fit( 'Pods answered that %s was deleted, but it is still stored: a site\'s filter kept it.', array( $what ) ),
            'WordPress did not delete it (a pre_delete_post callback can stop the delete), and Pods counts any other answer as done.' . ( '' === $removed ? '' : ' Pods went on as if it were gone: ' . $removed )
        );
    }

    public static function names_or_none( $objects ): string {
        $names = array();
        foreach ( $objects as $object ) {
            $names[] = (string) $object->get_arg( 'name' );
        }
        return array() === $names ? 'none' : implode( ', ', $names );
    }

    public static function options( array $arguments, array $refused ): array {
        if ( ! isset( $arguments['options'] ) ) {
            return array();
        }
        $options = $arguments['options'];
        if ( ! is_array( $options ) || ( array() !== $options && Preview_Values::is_list( $options ) ) ) {
            throw new \InvalidArgumentException( 'options must be an object of Pods option names and values. Nothing was changed.' );
        }
        if ( array_key_exists( 'options', $options ) && ! is_array( $options['options'] ) ) {
            throw new \InvalidArgumentException( 'options.options must be an object of Pods option names and values. Nothing was changed.' );
        }
        $keys = array();
        $why  = array();
        foreach ( $refused as $key => $reason ) {
            if ( self::has_key( $options, $key ) ) {
                $keys[] = $key;
                $why[]  = sprintf( '%1$s: %2$s.', $key, $reason );
            }
        }
        if ( array() !== $keys ) {
            throw new Detailed_Tool_Error( Refusal_Text::fit( 'options may not set %s. Nothing was changed.', array( implode( ', ', $keys ) ) ), implode( ' ', $why ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $options;
    }

    private static function has_key( array $value, string $key ): bool {
        foreach ( $value as $k => $v ) {
            if ( (string) $k === $key || ( is_array( $v ) && self::has_key( $v, $key ) ) ) {
                return true;
            }
        }
        return false;
    }

    public static function require_item_access( string $pod_name, string $access, ?int $item_id ): void {
        $args = array(
            'object_type' => 'pod',
            'object_name' => $pod_name,
        );
        if ( null !== $item_id ) {
            $args['item_id'] = $item_id;
        }
        $allowed = self::run(
            static function () use ( $args, $access ) {
                return \pods_current_user_can_access_object( $args, $access, 'easy-mcp-ai' );
            },
            'check access'
        );
        if ( ! $allowed ) {
            $what = null === $item_id ? 'the items of pod "%3$s"' : sprintf( 'item %d of pod "%%3$s"', $item_id );
            throw new Detailed_Tool_Error( // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                Refusal_Text::fit( 'Pods does not allow this account to %1$s ' . $what . '.%2$s', array( $access, 'read' === $access ? '' : ' Nothing was changed.', $pod_name ), 2 ),
                sprintf(
                    'Pods\' own access check (pods_current_user_can_access_object) refused it. By default it asks for pods_%1$s_%2$s%3$s, unless the account is a Pods administrator or holds pods_content; a site\'s Pods filters can change that.',
                    $access,
                    $pod_name,
                    in_array( $access, array( 'edit', 'delete' ), true ) ? sprintf( ', or pods_%1$s_others_%2$s instead for an item another user authored', $access, $pod_name ) : ''
                )
            );
        }
    }

    public static function may_read_item( string $pod_name, int $item_id ): bool {
        return (bool) self::run(
            static function () use ( $pod_name, $item_id ) {
                return \pods_current_user_can_access_object(
                    array(
                        'object_type' => 'pod',
                        'object_name' => $pod_name,
                        'item_id'     => $item_id,
                    ),
                    'read',
                    'easy-mcp-ai'
                );
            },
            'check access'
        );
    }

    public static function content_type( string $name ) {
        $pod  = self::pod( $name );
        $type = (string) $pod->get_arg( 'type' );
        if ( 'pod' === $type ) {
            return $pod;
        }
        if ( 'post_type' === $type ) {
            $use = 'Its items are posts: use the post, page and CPT tools for the posts' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_pods_get_field_values' ) && \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_pods_update_field_values' ) ? ', and wp_pods_get_field_values / wp_pods_update_field_values for their Pods fields.' : '.' );
        } elseif ( 'media' === $type ) {
            $use = 'Its items are attachments: use the media tools for them' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_pods_get_field_values' ) ? ', and wp_pods_get_field_values to read their Pods fields.' : '.' );
        } else {
            $use = sprintf( 'Its items are WordPress %ss: use the WordPress tools for them.', 'taxonomy' === $type ? 'term' : $type );
        }
        throw new Detailed_Tool_Error( Refusal_Text::fit( 'Pod "%1$s" is a %2$s pod, not an Advanced Content Type, so the item tools do not serve it.', array( $name, $type ) ), $use ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    public static function values( array $arguments, $pod, string $columns, int $id = 0 ): array {
        $values = $arguments['values'] ?? null;
        if ( ! is_array( $values ) || array() === $values || Preview_Values::is_list( $values ) ) {
            throw new \InvalidArgumentException( 'values must be an object of field names and values, with at least one field. Nothing was changed.' );
        }
        if ( 'pod' !== (string) $pod->get_arg( 'type' ) && (bool) apply_filters( 'pods_api_save_pod_item_strict_meta_save', false ) ) {
            throw new \InvalidArgumentException( 'Pods\' strict meta saving is on (pods_api_save_pod_item_strict_meta_save): a save can delete meta keys it is not sent, so the tools write no fields here. Nothing was changed.' );
        }
        $fields  = self::fields( $pod );
        $objects = array_map( 'strval', array_keys( (array) $pod->get_object_fields() ) );
        $row     = self::row_names( $pod, $objects );
        $form    = self::form_item( $pod, $id );
        $held    = self::held( $pod, $id );
        $why     = array();
        foreach ( $values as $name => $value ) {
            $name = (string) $name;
            if ( in_array( $name, $objects, true ) ) {
                $why[ $name ] = sprintf( '%1$s is the object\'s own, not a Pods field: %2$s.', $name, $columns );
            } elseif ( ! isset( $fields[ $name ] ) ) {
                $why[ $name ] = sprintf( 'Pod "%1$s" has no field named %2$s; its fields: %3$s.', $pod->get_arg( 'name' ), $name, self::names_or_none( $fields ) );
            } else {
                $refusal = self::write_refusal( $pod, $fields, $row, $fields[ $name ], $form, $id, $held ) ?? self::value_refusal( $fields[ $name ], $value );
                if ( null !== $refusal ) {
                    $why[ $name ] = sprintf( '%1$s: %2$s.', $name, $refusal );
                } elseif ( self::takes_ids( $fields[ $name ] ) && null !== $value && '' !== $value ) {
                    $values[ $name ] = is_array( $value ) ? array_map( array( self::class, 'whole_number' ), $value ) : self::whole_number( $value );
                }
            }
        }
        if ( array() !== $why ) {
            throw new Detailed_Tool_Error( Refusal_Text::fit( 'values refused for %s. Nothing was changed.', array( implode( ', ', array_map( 'strval', array_keys( $why ) ) ) ) ), implode( ' ', $why ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $values;
    }

    private static function write_refusal( $pod, array $fields, array $row, $field, $form, int $id, ?array $held ): ?string {
        $name = (string) $field->get_arg( 'name' );
        if ( self::is_layout( $field ) ) {
            return 'it is a layout field (a heading or HTML block), which holds no value';
        }
        if ( 'pod' === (string) $pod->get_arg( 'type' ) && in_array( $name, array( 'created', 'modified' ), true ) ) {
            return 'Pods sets it itself, and its form never edits it';
        }
        $other = self::other_value( $pod, $name, $fields, $row );
        if ( null !== $other ) {
            return $other . ', so what is stored could not be read back';
        }
        $box = self::box_refusal( $pod, $field, $held );
        if ( null !== $box ) {
            return $box;
        }
        $access = self::field_access( $field, $form, $id, self::is_title( $pod, $field ) );
        if ( ! $access['granted'] ) {
            return 'its access settings in Pods do not let this account edit it';
        }
        if ( $access['read_only'] ) {
            return 'Pods shows it read-only in every form (its read_only option' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_pods_update_field' ) ? ', which wp_pods_update_field can switch off)' : ')' );
        }
        if ( $access['locked'] ) {
            return 'Pods\' form shows it read-only to this account (a site filter, or read-only-when-restricted on a text field with no access settings)';
        }
        return null;
    }

    public static function readable( $pod, int $id, $form = null ): array {
        $out = array(
            'readable' => array(),
            'hidden'   => array(),
        );
        $fields = self::fields( $pod );
        $row    = self::row_names( $pod, array_map( 'strval', array_keys( (array) $pod->get_object_fields() ) ) );
        $form   = $form ?? self::form_item( $pod, $id );
        $held   = self::held( $pod, $id );
        foreach ( $fields as $name => $field ) {
            if ( self::is_layout( $field ) ) {
                continue;
            }
            $visible = null === self::other_value( $pod, (string) $name, $fields, $row )
                && null === self::box_refusal( $pod, $field, $held )
                && self::field_access( $field, $form, $id, self::is_title( $pod, $field ) )['read'];
            $out[ $visible ? 'readable' : 'hidden' ][] = (string) $name;
        }
        $index = (string) $pod->get_arg( 'pod_index' );
        if ( isset( $fields[ $index ] ) && ( in_array( $index, $out['hidden'], true ) || 'password' === (string) $fields[ $index ]->get_arg( 'type' ) || Nested_Secrets::is_secret_key( $index ) ) ) {
            foreach ( $out['readable'] as $key => $name ) {
                if ( 'slug' === (string) $fields[ $name ]->get_arg( 'type' ) ) {
                    $out['hidden'][] = $name;
                    unset( $out['readable'][ $key ] );
                }
            }
            $out['readable'] = array_values( $out['readable'] );
        }
        return $out;
    }

    private static function value_refusal( $field, $value ): ?string {
        if ( ! self::is_plain_value( $value ) ) {
            return 'the value must be text, a number, true or false, null, or a list of those (relationship and file fields take a list of ids)';
        }
        if ( is_array( $value ) && 'password' === (string) $field->get_arg( 'type' ) && ! $field->is_repeatable() ) {
            return 'a Password field takes one value, not a list';
        }
        if ( ! self::takes_ids( $field ) ) {
            return null;
        }
        foreach ( is_array( $value ) ? $value : array( $value ) as $item ) {
            if ( ( is_array( $value ) || ( null !== $item && '' !== $item ) ) && ! self::is_id( $item ) ) {
                return $field->is_file()
                    ? 'a file field takes attachment ids, whole numbers above 0 (Pods would import other text as a URL)'
                    : 'a relationship takes the ids of the related items, whole numbers above 0 (Pods would look other text up by title, or add it as a new item, and drops a 0)';
            }
        }
        return null;
    }

    public static function takes_ids( $field ): bool {
        return $field->is_relationship() && true !== $field->is_simple_relationship();
    }

    private static function is_id( $item ): bool {
        return 0 < (int) self::whole_number( $item );
    }

    public static function whole_number( $value ): ?int {
        if ( is_int( $value ) ) {
            return 0 <= $value ? $value : null;
        }
        if ( ! is_string( $value ) || ! ctype_digit( $value ) ) {
            return null;
        }
        $digits = ltrim( $value, '0' );
        if ( '' === $digits ) {
            return 0;
        }
        $number = filter_var( $digits, FILTER_VALIDATE_INT );
        return false === $number ? null : $number;
    }

    public static function is_layout( $field ): bool {
        $types = class_exists( 'PodsForm' ) && method_exists( 'PodsForm', 'layout_field_types' ) ? (array) \PodsForm::layout_field_types() : array( 'heading', 'html' );
        return in_array( (string) $field->get_arg( 'type' ), $types, true );
    }

    private static function field_access( $field, $form, int $id, bool $title ): array {
        $row = true === (bool) self::run(
            static function () use ( $field ) {
                return \pods_permission( $field );
            },
            'check field access'
        );
        $hidden = 'hidden' === (string) $field->get_arg( 'type' ) || self::flag( $field, 'hidden' );
        $denied = array(
            'read'      => false,
            'granted'   => false,
            'read_only' => true,
            'locked'    => true,
        );
        if ( ! $row && ( $hidden || ! self::flag( $field, 'read_only_restricted' ) ) ) {
            return $denied;
        }
        $checks = self::run(
            static function () use ( $field, $form, $id, $row, $hidden ) {
                $shown = clone $field;
                $open  = $row && ! \pods_has_permissions( $field );
                if ( ! $row || ( $open && ! $hidden && self::flag( $field, 'read_only' ) ) ) {
                    $shown['readonly'] = true;
                } elseif ( $open && $hidden ) {
                    $shown['type'] = 'hidden';
                }
                $type    = (string) $shown->get_arg( 'type' );
                $name    = (string) $shown->get_arg( 'name' );
                $options = apply_filters( "pods_form_ui_field_{$type}_options", \PodsForm::options( $type, $shown ), null, $name, $form, $id );
                if ( ! is_array( $options ) ) {
                    return null;
                }
                return array(
                    'options' => $options,
                    'passed'  => \PodsForm::permission( $type, $name, $options, null, $form, $id ) && \pods_permission( $options ),
                    'text'    => 'text' === $type && ! \pods_has_permissions( $options ),
                );
            },
            'check field access'
        );
        if ( ! is_array( $checks ) ) {
            return $denied;
        }
        $options = $checks['options'];
        $option  = static function ( string $key ) use ( $options ): bool {
            return (bool) \pods_is_truthy( $options[ $key ] ?? null );
        };
        $passed = true === $checks['passed'];
        return array(
            'read'      => $passed || $option( 'read_only_restricted' ),
            'granted'   => $row && $passed,
            'read_only' => self::flag( $field, 'read_only' ),
            'locked'    => $option( 'read_only' ) || (bool) ( $options['readonly'] ?? false ) || ( $title ? (bool) $field->get_arg( 'readonly' ) : $checks['text'] && $option( 'read_only_restricted' ) ),
        );
    }

    private static function form_item( $pod, int $id ) {
        $name = (string) $pod->get_arg( 'name' );
        $form = self::run(
            static function () use ( $name, $id ) {
                return \pods( $name, 0 === $id ? null : $id );
            },
            'load the item'
        );
        if ( ! $form instanceof \Pods ) {
            throw new \RuntimeException( Refusal_Text::fit( 'Pods gave no item for pod "%s", so field access could not be checked.', array( $name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $form;
    }

    private static function box_refusal( $pod, $field, ?array $held ): ?string {
        $type = (string) $pod->get_arg( 'type' );
        if ( null !== $held ) {
            $name = (string) $field->get_arg( 'name' );
            if ( ! isset( $held[ $name ] ) ) {
                $where = array(
                    'post_type' => 'Pods\' edit screen shows it in no box this account sees (its group\'s access settings, or a group whose fields are all hidden)',
                    'media'     => 'Pods\' attachment form shows it in no group this account sees (its group\'s access settings)',
                );
                return $where[ $type ] ?? 'Pods\' item form shows it in no group';
            }
            foreach ( $held[ $name ] as $member ) {
                if ( ! $member instanceof \Pods\Whatsit || ( $member !== $field && $member->get_args() != $field->get_args() ) ) {
                    return 'a group added in code, or a site\'s filter, holds it with a definition of its own, so the tools leave it alone';
                }
            }
            if ( 'pod' !== $type ) {
                return null;
            }
        }
        $group = self::run(
            static function () use ( $field ) {
                return $field->get_group_object();
            },
            'read the field\'s group'
        );
        $permitted = ! is_object( $group ) || true === (bool) self::run(
            static function () use ( $group ) {
                return \pods_permission( $group );
            },
            'check group access'
        );
        return $permitted ? null : 'its group\'s access settings in Pods do not let this account edit it';
    }

    private static function held( $pod, int $id ): ?array {
        $type = (string) $pod->get_arg( 'type' );
        if ( ! in_array( $type, array( 'post_type', 'pod', 'media' ), true ) ) {
            return null;
        }
        $name = (string) $pod->get_arg( 'name' );
        return self::run(
            static function () use ( $pod, $type, $name, $id ): array {
                if ( 'post_type' === $type ) {
                    return self::boxes( $pod, (array) \pods_meta()->groups_get( $type, $name ) );
                }
                $media  = 'media' === $type;
                $groups = (array) \pods_meta()->groups_get( $type, $name, null, false, $media && 0 < $id ? $id : null );
                $held   = array();
                foreach ( $groups as $group ) {
                    if ( $media && ( empty( $group['fields'] ) || ! \pods_permission( $group ) ) ) {
                        continue;
                    }
                    foreach ( (array) ( $group['fields'] ?? array() ) as $member ) {
                        $held[ (string) ( $member['name'] ?? '' ) ][] = $member;
                    }
                }
                return $held;
            },
            'read the edit screen\'s field groups'
        );
    }

    private static function boxes( $pod, array $groups ): array {
        $post_type = (string) $pod->get_arg( 'name' );
        $screen    = array();
        $added     = false;
        if ( 'comment' === $post_type ) {
            return array();
        }
        foreach ( $groups as $group ) {
            if ( empty( $group['fields'] ) || ! \pods_permission( $group ) ) {
                continue;
            }
            $found  = false;
            $hidden = true;
            foreach ( $group['fields'] as $member ) {
                $found  = $found || \pods_permission( $member );
                $hidden = $hidden && isset( $member['hidden'] ) && 1 === (int) $member['hidden'];
            }
            if ( ! $found || $hidden ) {
                continue;
            }
            $label = $group['label'] ?? '';
            if ( empty( $label ) ) {
                $object = get_post_type_object( $post_type );
                $label  = is_object( $object ) ? ( $object->labels->label ?? '' ) : '';
            }
            $id = 'pods-meta-' . sanitize_key( str_replace( '_', '-', sanitize_title_with_dashes( (string) ( ! empty( $group['name'] ) ? $group['name'] : $label ) ) ) );
            self::add_box( $screen, $id, wp_kses_post( (string) $label ), $group['fields'], (string) ( $group['context'] ?? '' ), (string) ( $group['priority'] ?? '' ) );
            $added = true;
        }
        if ( $added ) {
            $synced = $pod->get_fields(
                array(
                    'type' => 'pick',
                    'args' => array(
                        'pick_object'                         => 'taxonomy',
                        'pick_sync_taxonomy'                  => 1,
                        'pick_sync_taxonomy_hide_taxonomy_ui' => 1,
                    ),
                )
            );
            foreach ( $synced as $field ) {
                $taxonomy = (string) $field->get_related_object_name();
                if ( '' === $taxonomy ) {
                    continue;
                }
                $box = is_taxonomy_hierarchical( $taxonomy ) ? $taxonomy . 'div' : 'tagsdiv-' . $taxonomy;
                foreach ( array( 'high', 'core', 'default', 'low' ) as $priority ) {
                    $screen['side'][ $priority ][ $box ] = false;
                }
            }
        }
        foreach ( (array) get_user_option( 'meta-box-order_' . $post_type ) as $context => $ids ) {
            foreach ( explode( ',', (string) $ids ) as $id ) {
                if ( '' !== $id && 'dashboard_browser_nag' !== $id ) {
                    self::add_box( $screen, $id, '', array(), (string) $context, 'sorted' );
                }
            }
        }
        $held = array();
        foreach ( self::BOX_CONTEXTS as $context ) {
            foreach ( array( 'high', 'sorted', 'core', 'default', 'low' ) as $priority ) {
                foreach ( $screen[ $context ][ $priority ] ?? array() as $box ) {
                    if ( false === $box || ! $box['title'] ) {
                        continue;
                    }
                    foreach ( $box['members'] as $member ) {
                        $held[ (string) ( $member['name'] ?? '' ) ][] = $member;
                    }
                }
            }
        }
        return $held;
    }

    private static function add_box( array &$screen, string $id, string $title, array $members, string $context, string $priority ): void {
        if ( ! isset( $screen[ $context ] ) ) {
            $screen[ $context ] = array();
        }
        foreach ( array_keys( $screen ) as $a_context ) {
            foreach ( array( 'high', 'core', 'default', 'low' ) as $a_priority ) {
                if ( ! isset( $screen[ $a_context ][ $a_priority ][ $id ] ) ) {
                    continue;
                }
                if ( ( 'core' === $priority || 'sorted' === $priority ) && false === $screen[ $a_context ][ $a_priority ][ $id ] ) {
                    return;
                }
                if ( 'core' === $priority ) {
                    if ( 'default' === $a_priority ) {
                        $screen[ $a_context ]['core'][ $id ] = $screen[ $a_context ]['default'][ $id ];
                        unset( $screen[ $a_context ]['default'][ $id ] );
                    }
                    return;
                }
                if ( empty( $priority ) ) {
                    $priority = $a_priority;
                } elseif ( 'sorted' === $priority ) {
                    $title   = $screen[ $a_context ][ $a_priority ][ $id ]['title'];
                    $members = $screen[ $a_context ][ $a_priority ][ $id ]['members'];
                }
                if ( $priority !== $a_priority || $context !== $a_context ) {
                    unset( $screen[ $a_context ][ $a_priority ][ $id ] );
                }
            }
        }
        if ( empty( $priority ) ) {
            $priority = 'low';
        }
        $screen[ $context ][ $priority ][ $id ] = array(
            'title'   => $title,
            'members' => $members,
        );
    }

    private static function row_names( $pod, array $objects ): array {
        return in_array( (string) $pod->get_arg( 'type' ), array( 'post_type', 'media' ), true ) && 'table' !== (string) $pod->get_arg( 'storage' ) ? array_merge( $objects, self::POST_ROW_KEYS ) : $objects;
    }

    private static function other_value( $pod, string $name, array $fields, array $row ): ?string {
        if ( $name === (string) $pod->get_arg( 'field_id' ) ) {
            return 'Pods answers this name with the item\'s id';
        }
        if ( self::reads_as_link( $pod, $name ) ) {
            return 'Pods reads a link under this name in place of the field\'s value';
        }
        if ( in_array( $name, $row, true ) && ! ( isset( $fields[ $name ] ) && self::reads_past_row( $fields[ $name ] ) ) ) {
            return 'Pods reads the object\'s own column of this name in place of the field\'s value';
        }
        if ( false !== strpos( $name, '.' ) ) {
            return 'Pods reads a name with a dot as a path through related items';
        }
        $slots = array( '_ids_' => array( self::class, 'takes_ids' ) );
        if ( in_array( (string) $pod->get_arg( 'type' ), self::META_TYPES, true ) ) {
            $slots['_pods_'] = static function ( $field ): bool {
                return $field->is_relationship();
            };
        }
        foreach ( $slots as $prefix => $uses ) {
            if ( isset( $fields[ $name ], $fields[ $prefix . $name ] ) && $uses( $fields[ $name ] ) ) {
                return sprintf( 'Pods keeps this field\'s ids or list under the name of field %s too', $prefix . $name );
            }
            $owner = 0 === strpos( $name, $prefix ) ? substr( $name, strlen( $prefix ) ) : '';
            if ( isset( $fields[ $owner ] ) && $uses( $fields[ $owner ] ) ) {
                return sprintf( 'Pods keeps the ids or list of field %s under this name', $owner );
            }
        }
        return null;
    }

    private static function reads_past_row( $field ): bool {
        return self::takes_ids( $field ) || ( ! $field->is_relationship() && (bool) $field->get_arg( 'override_object_field', false ) );
    }

    private static function reads_as_link( $pod, string $name ): bool {
        if ( ! in_array( $name, self::LINK_NAMES, true ) ) {
            return false;
        }
        $detail = $pod->get_arg( 'detail_url' );
        if ( is_string( $detail ) && '' !== $detail && false === strpos( $name, 'permalink' ) ) {
            return true;
        }
        return in_array( (string) $pod->get_arg( 'type' ), array( 'post_type', 'media', 'taxonomy', 'user', 'comment' ), true );
    }

    private static function is_title( $pod, $field ): bool {
        $index = (string) $pod->get_arg( 'field_index' );
        return 'pod' === (string) $pod->get_arg( 'type' )
            && 'text' === (string) $field->get_arg( 'type' )
            && $index === (string) $field->get_arg( 'name' )
            && $index !== (string) $pod->get_arg( 'field_id' );
    }

    private static function flag( $field, string $key ): bool {
        return (bool) \pods_is_truthy( $field->get_arg( $key ) );
    }

    private static function is_plain_value( $value ): bool {
        if ( null === $value || is_scalar( $value ) ) {
            return true;
        }
        if ( ! is_array( $value ) || ! Preview_Values::is_list( $value ) ) {
            return false;
        }
        foreach ( $value as $item ) {
            if ( ! is_scalar( $item ) ) {
                return false;
            }
        }
        return true;
    }

    public static function read( $pods, $pod, array $names, ?callable $after = null ): array {
        $fields = self::fields( $pod );
        $out    = array();
        foreach ( $names as $name ) {
            $field        = $fields[ $name ];
            $out[ $name ] = self::run(
                static function () use ( $pods, $field, $name ) {
                    if ( $field->is_relationship() || $field->is_file() ) {
                        return self::id_list(
                            $pods->field(
                                array(
                                    'name'   => $name,
                                    'output' => 'ids',
                                )
                            ),
                            true !== $field->is_simple_relationship()
                        );
                    }
                    return $pods->field( $name );
                },
                'read field ' . $name
            );
            if ( null !== $after ) {
                $after();
            }
        }
        return $out;
    }

    public static function already_stored( $pod, array $values, array $read ): bool {
        return null === self::untrusted_read( $pod, array_map( 'strval', array_keys( $values ) ) ) && array() === self::stored_differently( $values, $read );
    }

    public static function untrusted_read( $pod, array $names ): ?string {
        $hook = self::read_filter();
        if ( null !== $hook ) {
            return sprintf( 'code outside Pods is hooked on %s, a Pods hook, and may change what a read of them shows', $hook );
        }
        $fields = self::fields( $pod );
        foreach ( $names as $name ) {
            if ( isset( $fields[ $name ] ) && $fields[ $name ]->is_relationship() ) {
                return sprintf( 'Pods reads field "%s" only through the related items or choices it can still show, which leaves out a stored one it no longer shows (a trashed or unpublished post, a removed choice)', $name );
            }
        }
        return null;
    }

    public static function after_save( $pod, array $before, array $after ): array {
        if ( array() !== self::stored_differently( $before, $after ) ) {
            return array( 'updated' => true, 'notice' => null );
        }
        $why = self::untrusted_read( $pod, array_map( 'strval', array_keys( $before ) ) );
        if ( null === $why ) {
            return array( 'updated' => false, 'notice' => self::UNCHANGED_AFTER_SAVE );
        }
        return array(
            'updated' => true,
            'notice'  => sprintf( 'Pods saved the values, but %s, so whether any of them changed is not known.', $why ),
        );
    }

    public static function read_filter(): ?string {
        $hooks = $GLOBALS['wp_filter'] ?? array();
        if ( ! is_array( $hooks ) ) {
            return null;
        }
        $own = defined( 'PODS_DIR' ) && is_string( PODS_DIR ) && '' !== PODS_DIR ? self::normal_path( rtrim( (string) PODS_DIR, '/\\' ) . '/' ) : null;
        foreach ( $hooks as $name => $hook ) {
            if ( ! is_string( $name ) || 0 !== strpos( $name, self::HOOK_PREFIX ) ) {
                continue;
            }
            $callbacks = $hook instanceof \WP_Hook ? $hook->callbacks : $hook;
            foreach ( is_array( $callbacks ) ? $callbacks : array() as $at_priority ) {
                foreach ( is_array( $at_priority ) ? $at_priority : array() as $entry ) {
                    $file = is_array( $entry ) && array_key_exists( 'function', $entry ) ? self::callback_file( $entry['function'] ) : null;
                    if ( null === $own || null === $file || 0 !== strpos( self::normal_path( $file ), $own ) ) {
                        return $name;
                    }
                }
            }
        }
        return null;
    }

    private static function callback_file( $callback ): ?string {
        try {
            if ( $callback instanceof \Closure || ( is_string( $callback ) && false === strpos( $callback, '::' ) ) ) {
                $reflection = new \ReflectionFunction( $callback );
            } elseif ( is_string( $callback ) ) {
                $reflection = new \ReflectionMethod( $callback );
            } elseif ( is_array( $callback ) && 2 === count( $callback ) && isset( $callback[0], $callback[1] ) && is_string( $callback[1] ) && ( is_object( $callback[0] ) || is_string( $callback[0] ) ) ) {
                $reflection = new \ReflectionMethod( $callback[0], $callback[1] );
            } elseif ( is_object( $callback ) ) {
                $reflection = new \ReflectionMethod( $callback, '__invoke' );
            } else {
                return null;
            }
        } catch ( \Throwable $e ) {
            return null;
        }
        $file = $reflection->getFileName();
        return is_string( $file ) && '' !== $file ? $file : null;
    }

    private static function normal_path( string $path ): string {
        return str_replace( '\\', '/', $path );
    }

    private static function id_list( $value, bool $objects ): array {
        if ( null === $value || false === $value || '' === $value ) {
            return array();
        }
        $out = array();
        foreach ( is_array( $value ) ? $value : array( $value ) as $id ) {
            if ( $objects && ( is_int( $id ) || ( is_string( $id ) && ctype_digit( $id ) ) ) ) {
                $out[] = (int) $id;
            } elseif ( is_scalar( $id ) && '' !== (string) $id ) {
                $out[] = (string) $id;
            }
        }
        return $out;
    }

    public static function args( $object, array $keys ): array {
        $args = array();
        foreach ( $keys as $key ) {
            $args[ (string) $key ] = $object->get_arg( (string) $key );
        }
        return $args;
    }

    public static function stored_differently( array $sent, array $stored ): array {
        $differ = array();
        foreach ( $sent as $name => $value ) {
            if ( self::normalize( $value ) !== self::normalize( $stored[ $name ] ?? null ) ) {
                $differ[ $name ] = $stored[ $name ] ?? null;
            }
        }
        return $differ;
    }

    private static function normalize( $value ): array {
        if ( is_array( $value ) && ! Preview_Values::is_list( $value ) ) {
            return array( (string) wp_json_encode( $value ) );
        }
        $list = array();
        foreach ( is_array( $value ) ? $value : array( $value ) as $item ) {
            if ( null === $item || '' === $item ) {
                continue;
            }
            $list[] = is_bool( $item ) ? (string) (int) $item : ( is_scalar( $item ) ? (string) $item : (string) wp_json_encode( $item ) );
        }
        return $list;
    }
}
