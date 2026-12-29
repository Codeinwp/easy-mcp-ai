<?php

namespace Easy_MCP_AI\Tools\ACF;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Acf_Rest_Call {

    const EDIT_CAPS = array(
        'post' => 'edit_post',
        'term' => 'edit_term',
        'user' => 'edit_user',
    );

    const NAMED_BASE = 'easy-mcp-ai-acf-target';

    public static function run( callable $call, $type, $id, $route, $write ) {
        $id     = (int) $id;
        $route  = (string) $route;
        $own    = self::object_route( $type, $id );
        $opened = '' !== $own && $own === $route
            && isset( self::EDIT_CAPS[ $type ] ) && current_user_can( self::EDIT_CAPS[ $type ], $id );
        $acf_id = 'post' === $type ? (string) $id : $type . '_' . $id;
        $saved  = array();
        $fields = array();

        $record = static function ( $check, $value = null, $post_id = null, $field = null ) use ( $acf_id, &$saved ) {
            if ( (string) $post_id === $acf_id && is_array( $field ) && ! self::is_sub_field( $field ) ) {
                foreach ( array( 'key', 'name' ) as $k ) {
                    if ( isset( $field[ $k ] ) && '' !== (string) $field[ $k ] ) {
                        $saved[ (string) $field[ $k ] ] = $field;
                    }
                }
            }
            return $check;
        };

        $shown = static function ( $listed ) use ( &$fields ) {
            foreach ( is_array( $listed ) ? $listed : array() as $field ) {
                if ( is_array( $field ) ) {
                    $fields[] = $field;
                }
            }
            return $listed;
        };

        $hooks = array(
            array( 'acf/pre_update_value', $record, 10, 4 ),
            array( 'acf/rest/get_fields', $shown, PHP_INT_MAX, 1 ),
        );
        if ( $write ) {
            $hooks[] = array(
                'rest_endpoints',
                static function ( $endpoints ) use ( $route ) {
                    return self::add_acf_argument( $endpoints, $route );
                },
                10,
                1,
            );
            $empty_nulls = static function ( $value, $post_id = null, $field = array() ) use ( $acf_id ) {
                return (string) $post_id === $acf_id && is_array( $field ) ? self::empty_null_sub_fields( Acf_Sent_Fields::emptied( $value, $field ) ) : $value;
            };
            $hooks[] = array( 'acf/update_value/type=group', $empty_nulls, 9, 3 );
            $hooks[] = array( 'acf/update_value/type=clone', $empty_nulls, 9, 3 );
        }
        if ( $opened ) {
            $hooks[] = array( 'acf/settings/rest_api_enabled', array( __CLASS__, 'rest_on' ), PHP_INT_MAX, 1 );
            $hooks[] = array( 'acf/load_field_groups', array( __CLASS__, 'expose_groups' ), 30, 1 );
        }

        $object = self::rest_object( $type, $id );
        $base   = null === $object ? '' : (string) ( ! empty( $object->rest_base ) ? $object->rest_base : $object->name );
        if ( null !== $object && '' !== $own && $own === $route && '/wp/v2/' . $base . '/' . $id !== $route ) {
            $hooks[] = array(
                'rest_pre_dispatch',
                static function ( $result, $server, $request ) use ( $route, $object, $id ) {
                    if ( $request->get_route() === $route ) {
                        self::name_object( $object, $id, $server, $request->get_method() );
                    }
                    return $result;
                },
                10,
                3,
            );
        }

        $set_aside = self::set_aside_acf_fields();
        foreach ( $hooks as $hook ) {
            add_filter( $hook[0], $hook[1], $hook[2], $hook[3] );
        }
        try {
            $data = $call();
        } finally {
            foreach ( $hooks as $hook ) {
                remove_filter( $hook[0], $hook[1], $hook[2] );
            }
            self::restore_acf_fields( $set_aside );
        }
        return array(
            'data'   => $data,
            'saved'  => $saved,
            'opened' => $opened,
            'fields' => $fields,
        );
    }

    private static function empty_null_sub_fields( $value ) {
        if ( ! is_array( $value ) ) {
            return $value;
        }
        foreach ( $value as $name => $sub_value ) {
            if ( null === $sub_value ) {
                $value[ $name ] = '';
            }
        }
        return $value;
    }

    private static function name_object( object $object, int $id, $server, string $method ): void {
        $reader = function_exists( 'acf_get_instance' ) && class_exists( 'ACF_Rest_Api' ) ? \acf_get_instance( 'ACF_Rest_Api' ) : null;
        if ( ! is_object( $reader ) || ! method_exists( $reader, 'initialize' ) ) {
            return;
        }
        $base              = $object->rest_base;
        $object->rest_base = self::NAMED_BASE;
        try {
            $reader->initialize( null, $server, new \WP_REST_Request( $method, '/wp/v2/' . self::NAMED_BASE . '/' . $id ) );
        } finally {
            $object->rest_base = $base;
        }
    }

    private static function set_aside_acf_fields() {
        global $wp_rest_additional_fields;
        $taken = array(
            'entries' => array(),
            'bases'   => is_array( $wp_rest_additional_fields ) ? array_map( 'strval', array_keys( $wp_rest_additional_fields ) ) : array(),
        );
        if ( ! is_array( $wp_rest_additional_fields ) ) {
            return $taken;
        }
        foreach ( $wp_rest_additional_fields as $base => $fields ) {
            if ( is_array( $fields ) && array_key_exists( 'acf', $fields ) ) {
                $taken['entries'][ (string) $base ] = $fields['acf'];
                unset( $wp_rest_additional_fields[ $base ]['acf'] );
            }
        }
        return $taken;
    }

    private static function restore_acf_fields( array $taken ) {
        global $wp_rest_additional_fields;
        if ( is_array( $wp_rest_additional_fields ) ) {
            foreach ( array_keys( $wp_rest_additional_fields ) as $base ) {
                if ( ! is_array( $wp_rest_additional_fields[ $base ] ) ) {
                    continue;
                }
                unset( $wp_rest_additional_fields[ $base ]['acf'] );
                if ( empty( $wp_rest_additional_fields[ $base ] ) && ! in_array( (string) $base, $taken['bases'], true ) ) {
                    unset( $wp_rest_additional_fields[ $base ] );
                }
            }
        }
        foreach ( $taken['entries'] as $base => $entry ) {
            $wp_rest_additional_fields[ $base ]['acf'] = $entry;
        }
    }

    public static function add_acf_argument( $endpoints, $route ) {
        if ( ! is_array( $endpoints ) || ! class_exists( 'WP_REST_Server' ) ) {
            return $endpoints;
        }
        foreach ( $endpoints as $pattern => $handlers ) {
            if ( ! is_array( $handlers ) || ! preg_match( '@^' . $pattern . '$@i', $route ) ) {
                continue;
            }
            $schema = isset( $handlers['schema'] ) ? $handlers['schema'] : null;
            if ( ! is_array( $schema ) || ! isset( $schema[0] ) || ! is_object( $schema[0] ) || ! method_exists( $schema[0], 'get_endpoint_args_for_item_schema' ) ) {
                continue;
            }
            $args = $schema[0]->get_endpoint_args_for_item_schema( \WP_REST_Server::EDITABLE );
            if ( empty( $args['acf'] ) ) {
                continue;
            }
            foreach ( $handlers as $key => $handler ) {
                if ( ! is_numeric( $key ) || ! is_array( $handler ) || isset( $handler['args']['acf'] ) ) {
                    continue;
                }
                $methods = isset( $handler['methods'] ) ? $handler['methods'] : '';
                $methods = is_array( $methods ) ? implode( ',', array_merge( array_keys( $methods ), array_values( array_filter( $methods, 'is_string' ) ) ) ) : (string) $methods;
                if ( false === stripos( $methods, 'POST' ) && false === stripos( $methods, 'PUT' ) && false === stripos( $methods, 'PATCH' ) ) {
                    continue;
                }
                $endpoints[ $pattern ][ $key ]['args']['acf'] = self::partial_update_argument( $args['acf'] );
            }
        }
        return $endpoints;
    }

    private static function partial_update_argument( $arg ) {
        if ( ! is_array( $arg ) || ! isset( $arg['properties'] ) || ! is_array( $arg['properties'] ) ) {
            return $arg;
        }
        foreach ( $arg['properties'] as $name => $property ) {
            if ( is_array( $property ) ) {
                unset( $arg['properties'][ $name ]['required'] );
            }
        }
        return $arg;
    }

    private static function unpad_namespace( string $route, $object ): string {
        $registered = is_object( $object ) && ! empty( $object->rest_namespace ) && is_string( $object->rest_namespace ) ? $object->rest_namespace : '';
        $trimmed    = trim( $registered, '/' );
        $prefix     = '/' . $registered . '/';
        if ( $registered === $trimmed || '' === $trimmed || 0 !== strpos( $route, $prefix ) ) {
            return $route;
        }
        return '/' . $trimmed . '/' . substr( $route, strlen( $prefix ) );
    }

    private static function rest_object( $type, int $id ): ?object {
        $object = null;
        if ( 'post' === $type ) {
            $object = \get_post_type_object( (string) \get_post_type( $id ) );
        } elseif ( 'term' === $type ) {
            $term   = \get_term( $id );
            $object = \get_taxonomy( (string) ( $term->taxonomy ?? '' ) );
        }
        return is_object( $object ) ? $object : null;
    }

    public static function object_route( $type, $id ) {
        if ( 'post' === $type && function_exists( 'rest_get_route_for_post' ) ) {
            return self::unpad_namespace( (string) rest_get_route_for_post( $id ), self::rest_object( $type, $id ) );
        }
        if ( 'term' === $type && function_exists( 'rest_get_route_for_term' ) ) {
            return self::unpad_namespace( (string) rest_get_route_for_term( $id ), self::rest_object( $type, $id ) );
        }
        if ( 'user' === $type ) {
            return '/wp/v2/users/' . $id;
        }
        return '';
    }

    private static function is_sub_field( array $field ) {
        $parent = isset( $field['parent'] ) ? $field['parent'] : 0;
        if ( is_numeric( $parent ) ) {
            return (int) $parent > 0 && 'acf-field' === get_post_type( (int) $parent );
        }
        return 0 === strpos( (string) $parent, 'field_' );
    }

    public static function rest_on() {
        return true;
    }

    public static function expose_groups( $groups ) {
        if ( ! is_array( $groups ) ) {
            return $groups;
        }
        foreach ( $groups as $i => $group ) {
            if ( is_array( $group ) ) {
                $groups[ $i ]['show_in_rest'] = 1;
            }
        }
        return $groups;
    }

    public static function read_report( $response, $opened, $object ) {
        if ( is_array( $response ) && array_key_exists( 'acf', $response ) ) {
            return array();
        }
        return array( 'notice' => sprintf( 'ACF did not add its "acf" field to the REST response for this %s, so no ACF value could be read. %s', $object, self::missing_acf_cause( $opened, $object ) ) );
    }

    public static function write_report( array $sent, array $saved, $response, $opened, $object ) {
        $key_map = ( isset( $sent['_acf_field_key_map'] ) && is_array( $sent['_acf_field_key_map'] ) ) ? $sent['_acf_field_key_map'] : array();

        $ignored = array();
        $unknown = array();
        $nested  = array();
        $sub     = array();
        foreach ( $sent as $submitted => $value ) {
            $submitted = (string) $submitted;
            if ( in_array( $submitted, Acf_Sent_Fields::CONTROL_KEYS, true ) ) {
                continue;
            }
            $lookup = isset( $key_map[ $submitted ] ) ? (string) $key_map[ $submitted ] : $submitted;
            if ( isset( $saved[ $lookup ] ) ) {
                $sub += Acf_Sent_Fields::unmatched( $value, $saved[ $lookup ], $submitted );
                continue;
            }
            $ignored[] = $submitted;
            $field     = function_exists( 'acf_get_field' ) ? acf_get_field( $lookup ) : null;
            if ( function_exists( 'acf_get_field' ) && ! is_array( $field ) ) {
                $unknown[] = $submitted;
            } elseif ( is_array( $field ) && self::is_sub_field( $field ) ) {
                $nested[] = $submitted;
            }
        }
        $all = array_merge( $ignored, array_keys( $sub ) );
        if ( empty( $all ) ) {
            return array();
        }

        $listing = \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_acf_list_field_groups' ) ? ' with wp_acf_list_field_groups' : '';
        $parts   = array( sprintf( 'These ACF fields were sent but not saved: %s.', implode( ', ', $all ) ) );
        if ( ! is_array( $response ) || ! array_key_exists( 'acf', $response ) ) {
            $parts[] = sprintf( 'ACF did not add its "acf" field to the REST response for this %s, so it did not process the fields. %s', $object, self::missing_acf_cause( $opened, $object ) );
        } else {
            if ( ! empty( $unknown ) ) {
                $parts[] = sprintf( 'No ACF field has the name or key %s — check the spelling%s.', implode( ', ', $unknown ), $listing );
            }
            if ( ! empty( $nested ) ) {
                $parts[] = sprintf( '%s belong%s to a Group, Repeater or Flexible Content field — send %s inside that field\'s value instead.', implode( ', ', $nested ), count( $nested ) > 1 ? '' : 's', count( $nested ) > 1 ? 'them' : 'it' );
            }
            if ( count( $unknown ) + count( $nested ) < count( $ignored ) ) {
                $parts[] = sprintf( 'ACF saves a field only when its field group is active and assigned to this %s by its location rules, and its field type is exposed to the REST API.', $object );
            }
        }
        $misspelled = array_keys( $sub, '', true );
        if ( ! empty( $misspelled ) ) {
            $parts[] = sprintf( 'No sub field or layout matches %s — check the spelling%s.', implode( ', ', $misspelled ), $listing );
        }
        $parts = array_merge( $parts, Acf_Sent_Fields::respelling_notices( $sub ) );

        return array(
            'fields_ignored' => $all,
            'notice'         => implode( ' ', $parts ),
        );
    }

    private static function missing_acf_cause( $opened, $object ) {
        if ( $opened ) {
            return 'Easy MCP AI turns ACF\'s REST support on for this call, so the likely causes are code that turns it off again after that (a late acf/settings/rest_api_enabled filter), or an endpoint ACF does not recognise.';
        }
        return sprintf( 'Most likely this site has ACF\'s REST support turned off; Easy MCP AI turns it on only for users who can edit the %s.', $object );
    }
}
