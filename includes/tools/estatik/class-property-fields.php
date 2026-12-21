<?php

namespace Easy_MCP_AI\Tools\Estatik;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Property_Fields {

    const POST_TYPE = 'properties';

    const LOCATION_TAXONOMY = 'es_location';

    const INTERNAL = array( 'ID', 'address_components', 'keywords', 'is_manual_address', 'date_added' );

    const NUMBER_TYPES = array( 'number', 'price', 'area', 'lot_size', 'incrementer' );

    const CHOICE_TYPES = array( 'select', 'radio', 'radio-bordered', 'radio-boxed', 'radio-text', 'radio-image' );

    const CHOICES_TYPES = array( 'checkboxes', 'checkboxes-bordered', 'checkboxes-boxed' );

    const TEXT_TYPES = array( 'text', 'textarea', 'editor', 'link', 'phone', 'color', 'iris-color-picker' );

    const NAME_BYTES = 80;

    public static function require_available(): void {
        $missing = array();
        foreach ( array( 'es_get_property', 'es_get_the_formatted_field', 'ests' ) as $function ) {
            if ( ! function_exists( $function ) ) {
                $missing[] = $function . '()';
            }
        }
        foreach ( array( 'save_fields', 'get_field_info', 'get_fields' ) as $method ) {
            if ( ! method_exists( 'Es_Property', $method ) ) {
                $missing[] = 'Es_Property::' . $method . '()';
            }
        }
        if ( array() !== $missing ) {
            throw new \RuntimeException( Refusal_Text::fit( 'Estatik is not active, or this Estatik version lacks %s (the tools were built on Estatik 4.3.9). Nothing was changed.', array( implode( ', ', $missing ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function fields(): array {
        $fields = array();
        foreach ( array_keys( (array) \Es_Property::get_fields() ) as $name ) {
            $info = \Es_Property::get_field_info( (string) $name );
            if ( is_array( $info ) && array() !== $info ) {
                $fields[ (string) $name ] = $info;
            }
        }
        return $fields;
    }

    public static function kind( string $name, array $info ): string {
        $type  = isset( $info['type'] ) && is_string( $info['type'] ) ? $info['type'] : '';
        $admin = isset( $info['admin_type'] ) && is_string( $info['admin_type'] ) ? $info['admin_type'] : '';
        if ( ! empty( $info['system'] ) ) {
            return 'system';
        }
        if ( in_array( $name, self::INTERNAL, true ) ) {
            return 'internal';
        }
        if ( ! empty( $info['taxonomy'] ) ) {
            return 'terms';
        }
        if ( ! empty( $info['address_component'] ) && in_array( $name, self::location_fields(), true ) ) {
            return 'location';
        }
        if ( 'media' === $type ) {
            return 'media';
        }
        if ( 'repeater' === $type ) {
            return 'repeater';
        }
        if ( in_array( $type, array( 'date', 'date-time' ), true ) ) {
            return 'date';
        }
        if ( 'checkbox' === $type || 'switcher' === $type || 'switcher' === $admin ) {
            return 'boolean';
        }
        if ( in_array( $type, self::CHOICE_TYPES, true ) && self::options( $info ) ) {
            return 'choice';
        }
        if ( in_array( $type, self::CHOICES_TYPES, true ) && self::options( $info ) ) {
            return 'choices';
        }
        if ( in_array( $type, self::NUMBER_TYPES, true ) || ( '' === $type && 'incrementer' === $admin ) ) {
            return 'number';
        }
        if ( in_array( $type, self::TEXT_TYPES, true ) ) {
            return 'text';
        }
        return 'unknown';
    }

    public static function writable( string $kind ): bool {
        return ! in_array( $kind, array( 'system', 'internal', 'unknown' ), true );
    }

    public static function describe( string $name, array $info ): array {
        $kind  = self::kind( $name, $info );
        $label = isset( $info['label'] ) && is_scalar( $info['label'] ) ? trim( wp_strip_all_tags( (string) $info['label'] ) ) : '';
        $row   = array(
            'name'     => $name,
            'label'    => '' !== $label ? $label : $name,
            'kind'     => $kind,
            'type'     => isset( $info['type'] ) && is_string( $info['type'] ) ? $info['type'] : '',
            'section'  => self::section( $info ),
            'writable' => self::writable( $kind ),
        );
        if ( 'system' === $kind ) {
            $row['note'] = 'A column of the post itself: change it with the custom post type tools (rest_base "properties").';
        } elseif ( 'internal' === $kind ) {
            $row['note'] = 'Estatik computes or keeps this field itself.';
        } elseif ( 'unknown' === $kind ) {
            $row['note'] = 'A field type these tools do not write; edit it in wp-admin.';
        }
        if ( in_array( $kind, array( 'choice', 'choices' ), true ) ) {
            $row['options'] = self::options( $info );
        }
        if ( 'terms' === $kind ) {
            $row['taxonomy'] = $name;
            $row['multiple'] = ! in_array( $row['type'], self::CHOICE_TYPES, true );
            $row['terms']    = self::terms_of( $name );
        }
        if ( 'date' === $kind ) {
            $row['date_format'] = self::date_format( $info );
        }
        if ( 'repeater' === $kind ) {
            $row['row_fields'] = self::repeater_columns( $info );
        }
        return $row;
    }

    public static function shown( $formatted ): string {
        return is_scalar( $formatted ) ? trim( html_entity_decode( wp_strip_all_tags( (string) $formatted ), ENT_QUOTES, 'UTF-8' ) ) : '';
    }

    public static function property( int $post_id ): \WP_Post {
        $post = get_post( $post_id );
        if ( ! $post instanceof \WP_Post || self::POST_TYPE !== $post->post_type ) {
            throw new \InvalidArgumentException( sprintf( 'Post %d is not an Estatik property (post type "%s").', $post_id, self::POST_TYPE ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            throw new \RuntimeException( sprintf( 'You are not allowed to edit property %d (edit_post), so its Estatik fields cannot be read or changed.', $post_id ), 403 ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $post;
    }

    public static function read( int $post_id, array $fields, bool $keep_empty ): array {
        $entity = \es_get_property( $post_id );
        $read   = array();
        foreach ( $fields as $name => $info ) {
            $field = self::read_one( $entity, $post_id, (string) $name, $info );
            if ( $keep_empty || ! self::is_empty( $field['value'] ) ) {
                $read[ (string) $name ] = $field;
            }
        }
        return $read;
    }

    public static function prepare( int $post_id, array $values, array $fields, bool $delete_confirmed ): array {
        if ( array() === $values ) {
            throw new \InvalidArgumentException( 'values must name at least one field. Nothing was changed.' );
        }
        $unknown = array_values( array_diff( array_map( 'strval', array_keys( $values ) ), array_keys( $fields ) ) );
        if ( array() !== $unknown ) {
            throw new Detailed_Tool_Error( Refusal_Text::fit( 'Estatik has no property field named %s. Nothing was changed.', array( implode( ', ', $unknown ) ) ), Post_Type_Tool_Hint::may_reach( 'wp_estatik_list_fields' ) ? 'List the fields with wp_estatik_list_fields.' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $data     = array();
        $location = false;
        foreach ( $values as $name => $value ) {
            $name = (string) $name;
            $info = $fields[ $name ];
            $kind = self::kind( $name, $info );
            if ( ! self::writable( $kind ) ) {
                throw new \InvalidArgumentException( self::refusal( '%1$s cannot be written here: %2$s Nothing was changed.', array( $name, self::describe( $name, $info )['note'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $data[ $name ] = self::value_for( $name, $kind, $info, $value );
            if ( 'location' === $kind ) {
                $location = true;
            }
        }
        $deleted = self::attachments_deleted( $post_id, $data, $fields );
        if ( array() !== $deleted && ! $delete_confirmed ) {
            throw new Detailed_Tool_Error( Refusal_Text::fit( 'This write removes attachment %s from the property, and Estatik deletes a removed attachment for good (file included) when no media field of any post still holds it. Nothing was changed.', array( implode( ', ', $deleted ) ) ), 'Send delete_removed_attachments: true to save it and delete them, or keep them in the list.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        foreach ( $deleted as $attachment_id ) {
            if ( ! current_user_can( 'delete_post', $attachment_id ) ) {
                throw new \RuntimeException( sprintf( 'Estatik would delete attachment %d, which you are not allowed to delete. Nothing was changed.', $attachment_id ), 403 ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( $location ) {
            $data = self::with_location_context( $post_id, $data, $fields );
        }
        $entity = \es_get_property( $post_id );
        foreach ( $fields as $name => $info ) {
            if ( isset( $info['default_value'] ) && ! array_key_exists( $name, $data ) ) {
                $data[ $name ] = self::stored( $entity, $post_id, (string) $name, $info, self::kind( (string) $name, $info ) );
            }
        }
        return array(
            'data'     => $data,
            'deleted'  => $deleted,
            'location' => $location,
        );
    }

    public static function differing( int $post_id, array $sent, array $fields ): array {
        $entity    = \es_get_property( $post_id );
        $differing = array();
        foreach ( $sent as $name => $value ) {
            $kind = self::kind( (string) $name, $fields[ $name ] );
            if ( self::comparable( $kind, $value ) !== self::comparable( $kind, self::stored( $entity, $post_id, (string) $name, $fields[ $name ], $kind ) ) ) {
                $differing[] = (string) $name;
            }
        }
        return $differing;
    }

    public static function stored_values( int $post_id, array $names, array $fields ): array {
        $entity = \es_get_property( $post_id );
        $values = array();
        foreach ( $names as $name ) {
            $kind            = self::kind( (string) $name, $fields[ $name ] );
            $stored          = self::comparable( $kind, self::stored( $entity, $post_id, (string) $name, $fields[ $name ], $kind ) );
            if ( 'media' === $kind ) {
                $stored = array(
                    'shown' => $stored,
                    'rows'  => self::media_rows( $entity, $post_id, (string) $name, $fields[ $name ] ),
                );
            } elseif ( 'location' === $kind ) {
                $stored = array(
                    'shown' => $stored,
                    'filed' => self::location_term_ids( $post_id ),
                    'kept'  => (string) get_post_meta( $post_id, self::meta_key( $entity, (string) $name, $fields[ $name ] ), true ),
                    'parts' => isset( $fields['address_components'] ) ? json_decode( (string) get_post_meta( $post_id, self::meta_key( $entity, 'address_components', $fields['address_components'] ), true ), true ) : null,
                );
            }
            $values[ $name ] = $stored;
        }
        return $values;
    }

    public static function media_note( int $post_id, array $sent, array $fields ): string {
        $entity = \es_get_property( $post_id );
        $listed = array();
        foreach ( $sent as $name => $value ) {
            if ( 'media' !== self::kind( (string) $name, $fields[ $name ] ) ) {
                continue;
            }
            $reads = $entity->{$name};
            $extra = array_diff( array_map( 'intval', is_array( $reads ) ? $reads : array() ), (array) $value );
            if ( array() !== $extra ) {
                $listed[] = sprintf( 'attachment %1$s under %2$s', implode( ', ', $extra ), $name );
            }
        }
        return array() === $listed ? '' : 'Estatik still lists ' . implode( ' and ', $listed ) . ': a media field with no attachments saved shows the attachments attached to the property.';
    }

    public static function save( int $post_id, array $data, bool $location ): void {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Estatik's save_fields() reads $_REQUEST['action'] itself; we only set it for the call and put it back.
        $had    = array_key_exists( 'action', $_REQUEST );
        $before = $had ? $_REQUEST['action'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash
        if ( $location ) {
            unset( $_REQUEST['action'] );
        } else {
            $_REQUEST['action'] = 'inline-save';
        }
        try {
            $slashed = wp_slash( $data );
            foreach ( array_intersect_key( $data, array_flip( self::location_fields() ) ) as $name => $value ) {
                $slashed[ $name ] = $value;
            }
            \es_get_property( $post_id )->save_fields( $slashed );
            do_action( 'es_after_save_property', $post_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Estatik's own action, fired as its meta box fires it.
        } finally {
            if ( $had ) {
                $_REQUEST['action'] = $before;
            } else {
                unset( $_REQUEST['action'] );
            }
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
    }

    private static function stored( $entity, int $post_id, string $name, array $info, string $kind ) {
        if ( 'terms' === $kind ) {
            $ids = wp_get_object_terms( $post_id, $name, array( 'fields' => 'ids' ) );
            return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
        }
        if ( in_array( $kind, array( 'media', 'date' ), true ) ) {
            return $entity->{$name};
        }
        if ( 'location' === $kind ) {
            $term = self::filed_term( $entity, $post_id, $name );
            return null === $term ? '' : (string) $term->name;
        }
        return get_post_meta( $post_id, self::meta_key( $entity, $name, $info ), true );
    }

    private static function comparable( string $kind, $value ) {
        if ( 'boolean' === $kind ) {
            return ! empty( $value );
        }
        if ( 'terms' === $kind || 'choices' === $kind ) {
            $list = array_map( 'strval', is_array( $value ) ? $value : ( self::is_empty( $value ) ? array() : array( $value ) ) );
            sort( $list );
            return $list;
        }
        if ( 'media' === $kind ) {
            return array_map( 'intval', is_array( $value ) ? array_values( $value ) : array() );
        }
        if ( 'repeater' === $kind ) {
            return is_array( $value ) ? array_values( $value ) : array();
        }
        return is_scalar( $value ) || null === $value ? (string) $value : $value;
    }

    private static function read_one( $entity, int $post_id, string $name, array $info ): array {
        $kind = self::kind( $name, $info );
        if ( 'terms' === $kind ) {
            $terms = wp_get_object_terms( $post_id, $name );
            $terms = is_array( $terms ) ? $terms : array();
            return array(
                'value' => array_map(
                    static function ( $term ) {
                        return (int) $term->term_id;
                    },
                    $terms
                ),
                'terms' => array_map(
                    static function ( $term ) {
                        return (string) $term->name;
                    },
                    $terms
                ),
            );
        }
        if ( 'location' === $kind ) {
            $term = self::filed_term( $entity, $post_id, $name );
            if ( null === $term ) {
                return array( 'value' => (string) get_post_meta( $post_id, self::meta_key( $entity, $name, $info ), true ) );
            }
            return array(
                'value'   => (string) $term->name,
                'term_id' => (int) $term->term_id,
            );
        }
        $value = $entity->{$name};
        if ( 'boolean' === $kind ) {
            return array( 'value' => ! empty( $value ) );
        }
        if ( 'media' === $kind ) {
            return array( 'value' => array_map( 'intval', is_array( $value ) ? array_values( $value ) : array() ) );
        }
        $field = array( 'value' => $value );
        if ( in_array( $kind, array( 'text', 'number', 'choice', 'date' ), true ) && ! self::is_empty( $value ) ) {
            $formatted = self::shown( \es_get_the_formatted_field( $name, $post_id ) );
            if ( '' !== $formatted && (string) $value !== $formatted ) {
                $field['formatted'] = $formatted;
            }
        }
        return $field;
    }

    private static function value_for( string $name, string $kind, array $info, $value ) {
        switch ( $kind ) {
            case 'terms':
                return self::term_ids( $name, $info, $value );
            case 'location':
                return self::location_value( $name, $value );
            case 'media':
                return self::attachment_ids( $name, $value );
            case 'repeater':
                return self::repeater_rows( $name, $info, $value );
            case 'date':
                return self::date_value( $name, self::date_format( $info ), $value );
            case 'boolean':
                if ( ! is_bool( $value ) ) {
                    throw new \InvalidArgumentException( self::refusal( '%s must be true or false. Nothing was changed.', array( $name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                return $value ? '1' : ( 'checkbox' === ( $info['admin_type'] ?? $info['type'] ?? '' ) ? '0' : '' );
            case 'choice':
                return self::choice_value( $name, $info, $value );
            case 'choices':
                if ( ! is_array( $value ) ) {
                    throw new \InvalidArgumentException( self::refusal( '%s takes a list of its options. Nothing was changed.', array( $name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                return array_map(
                    static function ( $one ) use ( $name, $info ) {
                        return self::choice_value( $name, $info, $one );
                    },
                    self::listed( $name, $value, 'options' )
                );
            case 'number':
                if ( null === $value || '' === $value ) {
                    return '';
                }
                if ( ( ! is_int( $value ) && ! is_float( $value ) && ! is_string( $value ) ) || ! is_numeric( is_string( $value ) ? trim( $value ) : $value ) ) {
                    throw new \InvalidArgumentException( self::refusal( '%s must be a number. Nothing was changed.', array( $name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                return is_string( $value ) ? trim( $value ) : (string) $value;
            default:
                if ( null === $value ) {
                    return '';
                }
                if ( ! is_string( $value ) && ! is_int( $value ) && ! is_float( $value ) ) {
                    throw new \InvalidArgumentException( self::refusal( '%s must be text. Nothing was changed.', array( $name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                return (string) $value;
        }
    }

    private static function term_ids( string $name, array $info, $value ): array {
        if ( null === $value || '' === $value ) {
            return array();
        }
        $list = is_array( $value ) ? self::listed( $name, $value, 'term IDs or names' ) : array( $value );
        $ids  = array();
        $miss = array();
        foreach ( $list as $one ) {
            $id = self::term_id( $name, $one );
            if ( null === $id ) {
                $miss[] = is_scalar( $one ) ? (string) $one : wp_json_encode( $one );
                continue;
            }
            $ids[] = $id;
        }
        if ( array() !== $miss ) {
            throw new \InvalidArgumentException( self::refusal( '%1$s has no term %2$s (send term IDs or exact names; add a term with the term tools first). Nothing was changed.', array( $name, implode( ', ', $miss ) ), 1 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $ids = array_values( array_unique( $ids ) );
        if ( count( $ids ) > 1 && in_array( $info['type'] ?? '', self::CHOICE_TYPES, true ) ) {
            throw new \InvalidArgumentException( self::refusal( '%s takes one term. Nothing was changed.', array( $name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $ids;
    }

    public static function term_id( string $taxonomy, $one ): ?int {
        if ( is_int( $one ) || ( is_string( $one ) && ctype_digit( $one ) ) ) {
            $term = get_term( (int) $one, $taxonomy );
            return $term instanceof \WP_Term ? (int) $term->term_id : null;
        }
        if ( ! is_string( $one ) || '' === trim( $one ) ) {
            return null;
        }
        foreach ( array( 'name', 'slug' ) as $by ) {
            $term = get_term_by( $by, trim( $one ), $taxonomy );
            if ( $term instanceof \WP_Term ) {
                return (int) $term->term_id;
            }
        }
        return null;
    }

    private static function location_value( string $name, $value ): string {
        if ( is_int( $value ) || ( is_string( $value ) && ctype_digit( trim( $value ) ) ) ) {
            $id   = (int) $value;
            $term = get_term( $id, self::LOCATION_TAXONOMY );
            if ( ! $term instanceof \WP_Term ) {
                throw new \InvalidArgumentException( self::refusal( '%1$s: %2$d is not a location term of Estatik. Send the place name instead. Nothing was changed.', array( $name, (string) $id ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $value = (string) $term->name;
        }
        if ( ! is_string( $value ) || '' === trim( $value ) ) {
            throw new \InvalidArgumentException( self::refusal( '%s must be a place name. Clearing a location field is done in wp-admin, where Estatik also clears it from the address. Nothing was changed.', array( $name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( false !== strpbrk( $value, '\\"' ) ) {
            throw new \InvalidArgumentException( self::refusal( '%s: Estatik cannot store a place name holding \\ or " intact. Nothing was changed.', array( $name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return trim( $value );
    }

    private static function attachment_ids( string $name, $value ): array {
        if ( ! is_array( $value ) ) {
            throw new \InvalidArgumentException( self::refusal( '%s takes a list of attachment IDs. Nothing was changed.', array( $name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $ids = array();
        foreach ( self::listed( $name, $value, 'attachment IDs' ) as $one ) {
            $id = is_int( $one ) || ( is_string( $one ) && ctype_digit( $one ) ) ? (int) $one : 0;
            if ( $id < 1 || 'attachment' !== get_post_type( $id ) ) {
                throw new \InvalidArgumentException( self::refusal( '%1$s: %2$s is not the ID of an attachment. Upload a file with the media tools first and send its ID. Nothing was changed.', array( $name, is_scalar( $one ) ? (string) $one : (string) wp_json_encode( $one ) ), 1 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $ids[] = $id;
        }
        return array_values( array_unique( $ids ) );
    }

    private static function refusal( string $format, array $parts, int $index = 0 ): string {
        $message = vsprintf( $format, $parts );
        if ( Refusal_Text::fits( $message ) ) {
            return $message;
        }
        $parts[0] = Refusal_Text::fit( '%s', array( $parts[0] ), 0, self::NAME_BYTES );
        return Refusal_Text::fit( $format, $parts, $index );
    }

    private static function listed( string $name, array $value, string $what ): array {
        if ( array_values( $value ) !== $value ) {
            throw new \InvalidArgumentException( self::refusal( '%1$s takes a list of %2$s, not an object: the list sent replaces the field\'s whole value. Nothing was changed.', array( $name, $what ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $value;
    }

    private static function attachments_deleted( int $post_id, array $data, array $fields ): array {
        $media = array();
        foreach ( $fields as $field => $info ) {
            if ( 'media' === self::kind( (string) $field, $info ) ) {
                $media[ (string) $field ] = $info;
            }
        }
        $entity = \es_get_property( $post_id );
        $keys   = array();
        $rows   = array();
        foreach ( $media as $field => $info ) {
            $keys[]         = $entity->get_entity_prefix() . $field;
            $rows[ $field ] = array();
            foreach ( get_post_meta( $post_id, self::meta_key( $entity, $field, $info ), false ) as $row ) {
                if ( is_numeric( $row ) ) {
                    $rows[ $field ][] = (int) $row;
                }
            }
        }
        $deleted = array();
        foreach ( $media as $field => $info ) {
            if ( ! array_key_exists( $field, $data ) ) {
                continue;
            }
            $reads   = $entity->{$field};
            $dropped = array_diff( array_unique( array_merge( array_map( 'intval', is_array( $reads ) ? $reads : array() ), self::media_rows( $entity, $post_id, $field, $info ) ) ), $data[ $field ] );
            foreach ( $dropped as $attachment_id ) {
                if ( 'attachment' !== get_post_type( $attachment_id ) ) {
                    continue;
                }
                $rows[ $field ] = array_values( array_diff( $rows[ $field ], array( $attachment_id ) ) );
                if ( ! in_array( $attachment_id, array_merge( ...array_values( $rows ) ), true ) && ! self::held_elsewhere( $post_id, $attachment_id, $keys ) ) {
                    $deleted[] = $attachment_id;
                }
            }
            $rows[ $field ] = $data[ $field ];
        }
        return array_values( array_unique( $deleted ) );
    }

    private static function held_elsewhere( int $post_id, int $attachment_id, array $keys ): bool {
        global $wpdb;
        return 0 < (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- the count Estatik runs before it deletes, read now to predict it.
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_value = %s AND meta_key IN (" . implode( ',', array_fill( 0, count( $keys ), '%s' ) ) . ') AND post_id <> %d', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
                array_merge( array( (string) $attachment_id ), $keys, array( $post_id ) )
            )
        );
    }

    private static function repeater_rows( string $name, array $info, $value ): array {
        $columns = isset( $info['fields'] ) && is_array( $info['fields'] ) ? $info['fields'] : array();
        if ( ! is_array( $value ) || array() === $columns ) {
            throw new \InvalidArgumentException( self::refusal( '%1$s takes a list of rows, each an object with %2$s. Nothing was changed.', array( $name, implode( ', ', array_keys( $columns ) ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $field = Refusal_Text::fit( '%s', array( $name ), 0, self::NAME_BYTES );
        $rows  = array();
        foreach ( self::listed( $name, $value, 'rows' ) as $index => $row ) {
            if ( ! is_array( $row ) || array() !== array_diff( array_keys( $row ), array_keys( $columns ) ) ) {
                throw new \InvalidArgumentException( self::refusal( '%1$s row %2$d must be an object with only %3$s. Nothing was changed.', array( $name, (string) ( $index + 1 ), implode( ', ', array_keys( $columns ) ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $clean = array();
            foreach ( $columns as $column => $column_info ) {
                $label  = sprintf( '%1$s row %2$d %3$s', $field, $index + 1, $column );
                $one    = $row[ $column ] ?? '';
                $type   = is_array( $column_info ) ? (string) ( $column_info['type'] ?? '' ) : '';
                $format = 'date' === $type ? (string) \ests( 'date_format' ) : '';
                if ( 'date' === $type ) {
                    $clean[ $column ] = self::date_value( $label, $format, $one );
                } elseif ( is_array( $column_info ) && self::options( $column_info ) ) {
                    $clean[ $column ] = '' === $one ? '' : self::choice_value( $label, $column_info, $one );
                } elseif ( is_scalar( $one ) ) {
                    $clean[ $column ] = (string) $one;
                } else {
                    throw new \InvalidArgumentException( self::refusal( '%s must be text. Nothing was changed.', array( $label ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
            }
            $rows[] = $clean;
        }
        return $rows;
    }

    private static function date_value( string $name, string $format, $value ): string {
        if ( null === $value || '' === $value ) {
            return '';
        }
        $date = is_string( $value ) && '' !== $format ? \DateTime::createFromFormat( '!' . $format, $value ) : false;
        if ( ! $date instanceof \DateTime || $date->format( $format ) !== $value ) {
            throw new \InvalidArgumentException( self::refusal( '%1$s must be a date written as PHP\'s "%2$s" format writes one (today: %3$s). Nothing was changed.', array( $name, $format, wp_date( '' !== $format ? $format : 'Y-m-d' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $value;
    }

    private static function choice_value( string $name, array $info, $value ): string {
        if ( null === $value || '' === $value ) {
            return '';
        }
        $options = self::options( $info );
        if ( ! is_scalar( $value ) || ! array_key_exists( (string) $value, $options ) ) {
            throw new \InvalidArgumentException( self::refusal( '%1$s must be one of %2$s. Nothing was changed.', array( $name, implode( ', ', array_map( 'strval', array_keys( $options ) ) ) ), 1 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return (string) $value;
    }

    private static function with_location_context( int $post_id, array $data, array $fields ): array {
        $entity     = \es_get_property( $post_id );
        $components = isset( $fields['address_components'] ) ? get_post_meta( $post_id, self::meta_key( $entity, 'address_components', $fields['address_components'] ), true ) : '';
        $decoded    = is_string( $components ) ? json_decode( $components, true ) : null;
        if ( is_array( $decoded ) && array() !== $decoded ) {
            $data['address_components'] = wp_json_encode( self::with_postal_code( $post_id, $data, self::named_places( $data, $fields, $decoded ) ), JSON_UNESCAPED_UNICODE );
            return $data;
        }
        foreach ( self::location_fields() as $name ) {
            if ( ! array_key_exists( $name, $data ) && isset( $fields[ $name ] ) ) {
                $stored = get_post_meta( $post_id, self::meta_key( $entity, $name, $fields[ $name ] ), true );
                if ( is_string( $stored ) && '' !== $stored ) {
                    $data[ $name ] = $stored;
                }
            }
        }
        return $data;
    }

    private static function named_places( array $data, array $fields, array $components ): array {
        $rank = array();
        foreach ( array_reverse( self::location_fields() ) as $name ) {
            $type = $fields[ $name ]['address_component'] ?? null;
            if ( ! is_string( $type ) ) {
                continue;
            }
            $rank[ $type ] = count( $rank );
            if ( array_key_exists( $name, $data ) ) {
                $components = self::place_named( $components, $type, (string) $data[ $name ] );
            }
        }
        $slots  = array();
        $places = array();
        foreach ( $components as $key => $component ) {
            $types = is_array( $component ) ? array_merge( (array) ( $component['types'] ?? array() ), (array) ( $component['type'] ?? array() ) ) : array();
            $ranks = array_intersect_key( $rank, array_flip( array_filter( $types, 'is_string' ) ) );
            if ( array() !== $ranks ) {
                $slots[]  = $key;
                $places[] = array( min( $ranks ), $key, $component );
            }
        }
        usort(
            $places,
            static function ( array $one, array $other ): int {
                return array( $one[0], $one[1] ) <=> array( $other[0], $other[1] );
            }
        );
        foreach ( $slots as $index => $key ) {
            $components[ $key ] = $places[ $index ][2];
        }
        return $components;
    }

    private static function place_named( array $components, string $type, string $place ): array {
        $kept  = array();
        $found = false;
        foreach ( $components as $component ) {
            $types = is_array( $component ) ? (array) ( $component['types'] ?? array() ) : array();
            if ( in_array( $type, $types, true ) ) {
                $found = true;
                if ( isset( $component['term_id'] ) ) {
                    unset( $component['term_id'] );
                    $component['long_name']  = $place;
                    $component['short_name'] = $place;
                }
            } elseif ( is_array( $component ) && in_array( $type, (array) ( $component['type'] ?? array() ), true ) ) {
                continue;
            }
            $kept[] = $component;
        }
        if ( ! $found ) {
            $kept[] = array(
                'long_name'  => $place,
                'short_name' => $place,
                'types'      => array( $type ),
            );
        }
        return $kept;
    }

    private static function with_postal_code( int $post_id, array $data, array $components ): array {
        $code = array_key_exists( 'postal_code', $data ) ? (string) $data['postal_code'] : (string) get_post_meta( $post_id, 'es_property_postal_code', true );
        $kept = array();
        foreach ( $components as $component ) {
            if ( is_array( $component ) && isset( $component['types'][0] ) && 'postal_code' === $component['types'][0] ) {
                if ( '' === $code ) {
                    continue;
                }
                $component['long_name']  = $code;
                $component['short_name'] = $code;
            }
            $kept[] = $component;
        }
        return $kept;
    }

    private static function filed_term( $entity, int $post_id, string $name ): ?\WP_Term {
        $id = $entity->{$name};
        if ( ! is_numeric( $id ) || ! in_array( (int) $id, self::location_term_ids( $post_id ), true ) ) {
            return null;
        }
        $term = get_term( (int) $id, self::LOCATION_TAXONOMY );
        return $term instanceof \WP_Term ? $term : null;
    }

    private static function location_term_ids( int $post_id ): array {
        $ids = wp_get_object_terms( $post_id, self::LOCATION_TAXONOMY, array( 'fields' => 'ids' ) );
        $ids = is_array( $ids ) ? array_map( 'intval', $ids ) : array();
        sort( $ids );
        return $ids;
    }

    private static function media_rows( $entity, int $post_id, string $name, array $info ): array {
        $rows  = get_post_meta( $post_id, self::meta_key( $entity, $name, $info ), false );
        $first = $rows[0] ?? null;
        $first = is_string( $first ) ? json_decode( $first, true ) : $first;
        return array_values( array_map( 'intval', is_array( $first ) ? $first : $rows ) );
    }

    private static function meta_key( $entity, string $name, array $info ): string {
        return ! empty( $info['use_prefix'] ) || ! isset( $info['use_prefix'] ) ? $entity->get_entity_prefix() . $name : $name;
    }

    private static function location_fields(): array {
        return function_exists( 'es_get_location_fields' ) ? array_values( array_map( 'strval', (array) \es_get_location_fields() ) ) : array( 'country', 'state', 'province', 'city' );
    }

    private static function options( array $info ): array {
        $options = array();
        foreach ( isset( $info['options'] ) && is_array( $info['options'] ) ? $info['options'] : array() as $key => $label ) {
            $options[ (string) $key ] = is_scalar( $label ) ? wp_strip_all_tags( (string) $label ) : (string) $key;
        }
        return $options;
    }

    private static function terms_of( string $taxonomy ): array {
        if ( ! taxonomy_exists( $taxonomy ) ) {
            return array();
        }
        $terms = get_terms(
            array(
                'taxonomy'   => $taxonomy,
                'hide_empty' => false,
                'number'     => 200,
            )
        );
        $list  = array();
        foreach ( is_array( $terms ) ? $terms : array() as $term ) {
            $list[] = array(
                'id'   => (int) $term->term_id,
                'name' => (string) $term->name,
            );
        }
        return $list;
    }

    private static function date_format( array $info ): string {
        $format = $info['attributes']['data-date-format'] ?? '';
        return is_string( $format ) ? $format : '';
    }

    private static function repeater_columns( array $info ): array {
        $columns = array();
        foreach ( isset( $info['fields'] ) && is_array( $info['fields'] ) ? $info['fields'] : array() as $column => $column_info ) {
            $type = is_array( $column_info ) ? (string) ( $column_info['type'] ?? '' ) : '';
            if ( 'date' === $type ) {
                $columns[ (string) $column ] = sprintf( 'a date in PHP\'s "%s" format', (string) \ests( 'date_format' ) );
            } elseif ( is_array( $column_info ) && self::options( $column_info ) ) {
                $columns[ (string) $column ] = 'one of ' . implode( ', ', array_keys( self::options( $column_info ) ) );
            } else {
                $columns[ (string) $column ] = 'text';
            }
        }
        return $columns;
    }

    private static function section( array $info ): string {
        foreach ( array( 'section_machine_name', 'tab_machine_name' ) as $key ) {
            if ( isset( $info[ $key ] ) && is_string( $info[ $key ] ) && '' !== $info[ $key ] ) {
                return $info[ $key ];
            }
        }
        return '';
    }

    private static function is_empty( $value ): bool {
        return null === $value || '' === $value || array() === $value || false === $value;
    }
}
