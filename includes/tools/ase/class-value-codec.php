<?php

namespace Easy_MCP_AI\Tools\Ase;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Value_Codec {

    const WRITTEN = array( 'text', 'textarea', 'wysiwyg', 'color', 'number', 'date', 'time', 'datetime', 'true_false', 'select', 'radio', 'checkbox', 'relationship', 'term', 'user', 'file', 'gallery', 'hyperlink', 'map', 'repeater' );

    const MOMENTS = array(
        'date'     => array( 'Y-m-d', 'YYYY-MM-DD' ),
        'time'     => array( 'H:i', 'HH:MM' ),
        'datetime' => array( 'Y-m-d H:i', 'YYYY-MM-DD HH:MM' ),
    );

    const LINK_KEYS = array( 'url', 'text', 'target' );

    const MAP_KEYS = array( 'address', 'latitude', 'longitude', 'zoom', 'custom_address', 'place_name', 'street_number', 'street_name', 'city_block', 'sublocality', 'city', 'state', 'post_code', 'country' );

    public static function is_list( array $field ): bool {
        return in_array( $field['type'], array( 'checkbox', 'relationship', 'term', 'user', 'gallery' ), true )
            || ( 'select' === $field['type'] && ! empty( $field['options']['multiple'] ) );
    }

    public static function shown( array $field, $raw, array $all ) {
        if ( 'repeater' === $field['type'] ) {
            $rows = array();
            foreach ( is_array( $raw ) ? $raw : array() as $stored ) {
                $row = array();
                foreach ( self::children( $field, $all ) as $sub ) {
                    $value = is_array( $stored ) && array_key_exists( $sub['name'], $stored ) ? self::shown( $sub, $stored[ $sub['name'] ], $all ) : array();
                    if ( array() !== $value ) {
                        $row[ $sub['name'] ] = $value;
                    }
                }
                $rows[] = $row;
            }
            return $rows;
        }
        if ( 'gallery' === $field['type'] ) {
            $raw = is_string( $raw ) ? explode( ',', $raw ) : $raw;
        }
        if ( self::is_list( $field ) ) {
            $items = array_values( array_filter( (array) $raw, 'strlen' ) );
            return in_array( $field['type'], array( 'select', 'checkbox' ), true ) ? array_map( 'strval', $items ) : array_map( 'intval', $items );
        }
        if ( 'hyperlink' === $field['type'] || 'map' === $field['type'] ) {
            $parts = array();
            foreach ( 'map' === $field['type'] ? self::MAP_KEYS : self::LINK_KEYS as $key ) {
                if ( is_array( $raw ) && isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ) {
                    $parts[ $key ] = (string) $raw[ $key ];
                }
            }
            return '' === implode( '', $parts ) ? null : $parts;
        }
        $raw = is_array( $raw ) ? reset( $raw ) : $raw;
        if ( null === $raw || false === $raw || '' === $raw ) {
            return null;
        }
        if ( 'true_false' === $field['type'] ) {
            return (bool) (int) $raw;
        }
        if ( 'number' === $field['type'] || 'file' === $field['type'] ) {
            return is_numeric( $raw ) ? $raw + 0 : $raw;
        }
        return $raw;
    }

    public static function raw( array $field, $value, array $all, string $path ) {
        $type = (string) $field['type'];
        if ( ! in_array( $type, self::WRITTEN, true ) ) {
            throw self::refused( $path, sprintf( 'is of type %s, which these tools do not write', $type ) );
        }
        $blank = null === $value || '' === $value || array() === $value;
        if ( $blank && ! empty( $field['options']['required'] ) ) {
            throw self::refused( $path, 'is a required field, so it cannot be cleared' );
        }
        if ( 'repeater' === $type ) {
            return self::raw_rows( $field, $blank ? array() : $value, $all, $path );
        }
        if ( self::is_list( $field ) ) {
            return self::raw_list( $field, $blank ? array() : $value, $path );
        }
        if ( 'hyperlink' === $type ) {
            return self::raw_link( $blank ? array() : $value, $path );
        }
        if ( 'map' === $type ) {
            return self::raw_map( $blank ? array() : $value, $path );
        }
        if ( $blank ) {
            return 'select' === $type ? array() : '';
        }
        return self::raw_single( $field, $value, $path );
    }

    public static function children( array $repeater, array $all ): array {
        $children = array();
        foreach ( $all as $field ) {
            if ( (int) $field['parent_id'] === (int) $repeater['id'] && ! \cfgroup_conditional_logic::is_layout_type( $field['type'] ) ) {
                $children[] = $field;
            }
        }
        return $children;
    }

    private static function raw_single( array $field, $value, string $path ) {
        $type = $field['type'];
        if ( 'true_false' === $type ) {
            if ( ! is_bool( $value ) ) {
                throw self::refused( $path, 'takes true or false' );
            }
            return $value ? '1' : '0';
        }
        if ( ! is_scalar( $value ) || is_bool( $value ) ) {
            throw self::refused( $path, 'takes one value, not a list, an object or true or false' );
        }
        $value = (string) $value;
        if ( 'number' === $type ) {
            $value = trim( $value );
            $min = $field['options']['min'] ?? '';
            $max = $field['options']['max'] ?? '';
            if ( ! is_numeric( $value ) || ( is_numeric( $min ) && $value < $min ) || ( is_numeric( $max ) && $value > $max ) ) {
                throw self::refused( $path, 'takes a number' . ( is_numeric( $min ) ? ' of at least ' . $min : '' ) . ( is_numeric( $max ) ? ( is_numeric( $min ) ? ' and' : ' of' ) . ' at most ' . $max : '' ) );
            }
            return $value;
        }
        if ( isset( self::MOMENTS[ $type ] ) ) {
            list( $format, $words ) = self::MOMENTS[ $type ];
            if ( 'date' === $type && ! empty( $field['options']['year_only'] ) ) {
                $words = 'YYYY';
                $value = preg_match( '/^\d{4}(-\d{2}-\d{2})?\z/', $value ) ? substr( $value, 0, 4 ) . '-01-01' : '';
            }
            $moment = \DateTime::createFromFormat( '!' . $format, $value );
            if ( false === $moment || $moment->format( $format ) !== $value ) {
                throw self::refused( $path, sprintf( 'takes a %1$s as %2$s', $type, $words ) );
            }
            return $value;
        }
        if ( 'select' === $type || 'radio' === $type ) {
            self::require_choice( $field, $value, $path );
            return 'select' === $type ? array( $value ) : $value;
        }
        if ( 'file' === $type ) {
            self::require_file( $field, $value, $path );
            return $value;
        }
        return self::text( $value, $path );
    }

    private static function text( string $value, string $path ): string {
        if ( \is_serialized( $value ) ) {
            throw self::refused( $path, 'does not take serialized PHP' );
        }
        return \current_user_can( 'unfiltered_html' ) ? $value : \wp_kses_post( $value );
    }

    private static function raw_list( array $field, $value, string $path ) {
        if ( ! is_array( $value ) || array_values( $value ) !== $value ) {
            throw self::refused( $path, 'takes a list' );
        }
        $items = array();
        foreach ( $value as $item ) {
            if ( ! is_string( $item ) && ! is_int( $item ) ) {
                throw self::refused( $path, 'takes a list of texts or whole numbers' );
            }
            $item = (string) $item;
            if ( in_array( $field['type'], array( 'select', 'checkbox' ), true ) ) {
                self::require_choice( $field, $item, $path );
            } elseif ( 'gallery' === $field['type'] ) {
                if ( ! ctype_digit( $item ) || ! \wp_attachment_is_image( (int) $item ) ) {
                    throw self::refused( $path, sprintf( 'takes the attachment IDs of images, and "%s" is none', $item ) );
                }
            } else {
                self::require_linked( $field, $item, $path );
            }
            $items[] = $item;
        }
        if ( 'gallery' !== $field['type'] ) {
            $items = array_values( array_unique( $items ) );
        }
        self::require_within_limits( $field, count( $items ), $path );
        return 'gallery' === $field['type'] ? implode( ',', $items ) : $items;
    }

    private static function require_within_limits( array $field, int $count, string $path ): void {
        $min = (int) ( $field['options']['limit_min'] ?? 0 );
        $max = (int) ( $field['options']['limit_max'] ?? 0 );
        if ( $count > 0 && ( $count < $min || ( $max > 0 && $count > $max ) ) ) {
            throw self::refused( $path, sprintf( 'takes %1$s, and %2$d were sent', $max > 0 ? sprintf( '%1$d to %2$d items', $min, $max ) : sprintf( 'at least %d items', $min ), $count ) );
        }
    }

    private static function require_choice( array $field, string $value, string $path ): void {
        $choices = array_map( 'strval', array_keys( (array) ( $field['options']['choices'] ?? array() ) ) );
        if ( '{empty}' === $value || ! in_array( $value, $choices, true ) ) {
            throw self::refused( $path, sprintf( 'takes the choices %1$s, not "%2$s"', implode( ', ', array_diff( $choices, array( '{empty}' ) ) ), $value ) );
        }
    }

    private static function require_file( array $field, string $value, string $path ): void {
        if ( ! ctype_digit( $value ) || 'attachment' !== \get_post_type( (int) $value ) ) {
            throw self::refused( $path, sprintf( 'takes the ID of an attachment, and "%s" is none', $value ) );
        }
        if ( ! \cfg_file_field_attachment_mime_is_allowed( (int) $value, (object) $field ) ) {
            throw self::refused( $path, sprintf( 'does not take attachment %1$s: files of type %2$s are not allowed in it', $value, (string) \get_post_mime_type( (int) $value ) ) );
        }
    }

    private static function require_linked( array $field, string $id, string $path ): void {
        $kinds = array_filter( (array) ( $field['options'][ 'term' === $field['type'] ? 'taxonomies' : 'post_types' ] ?? array() ) );
        $found = false;
        if ( ctype_digit( $id ) && 'user' === $field['type'] ) {
            $found = false !== \get_userdata( (int) $id );
        } elseif ( ctype_digit( $id ) && 'term' === $field['type'] ) {
            $term  = \get_term( (int) $id );
            $found = $term instanceof \WP_Term && ( array() === $kinds || in_array( $term->taxonomy, $kinds, true ) );
        } elseif ( ctype_digit( $id ) ) {
            $post_type = \get_post_type( (int) $id );
            $found     = false !== $post_type && ( array() === $kinds || in_array( $post_type, $kinds, true ) );
        }
        if ( ! $found ) {
            $what = 'relationship' === $field['type'] ? 'post' : $field['type'];
            throw self::refused( $path, sprintf( 'takes the IDs of %1$ss%2$s, and "%3$s" is none', $what, array() === $kinds || 'user' === $what ? '' : ' of ' . implode( ', ', $kinds ), $id ) );
        }
    }

    private static function raw_link( $value, string $path ): array {
        $value = is_string( $value ) ? array( 'url' => $value ) : $value;
        $link  = array_fill_keys( self::LINK_KEYS, '' );
        if ( ! is_array( $value ) || array_diff_key( $value, $link ) || array_filter( $value, 'is_string' ) !== $value ) {
            throw self::refused( $path, 'takes {"url": "...", "text": "...", "target": "_blank"}' );
        }
        $link         = array_merge( $link, $value );
        $url          = \esc_url_raw( $link['url'] );
        $link['text'] = self::text( $link['text'], $path );
        if ( '' === $url && '' !== $link['url'] ) {
            throw self::refused( $path, sprintf( 'does not take the URL "%s"', $link['url'] ) );
        }
        if ( ! in_array( $link['target'], array( '', 'none', '_blank', '_self', '_parent', '_top' ), true ) ) {
            throw self::refused( $path, 'takes the targets _blank, _self, _parent, _top or none' );
        }
        $link['url'] = $url;
        return $link;
    }

    private static function raw_map( $value, string $path ): array {
        if ( ! is_array( $value ) || array_diff( array_keys( $value ), self::MAP_KEYS ) || array_filter( $value, 'is_scalar' ) !== $value ) {
            throw self::refused( $path, sprintf( 'takes an object of %s', implode( ', ', self::MAP_KEYS ) ) );
        }
        $map    = array_map( 'sanitize_text_field', array_map( 'strval', $value ) ) + array_fill_keys( array( 'address', 'latitude', 'longitude', 'zoom' ), '' );
        $limits = array(
            'latitude'  => array( -90, 90 ),
            'longitude' => array( -180, 180 ),
            'zoom'      => array( 1, 21 ),
        );
        foreach ( $limits as $key => list( $min, $max ) ) {
            if ( '' !== $map[ $key ] && ( ! is_numeric( $map[ $key ] ) || $map[ $key ] < $min || $map[ $key ] > $max ) ) {
                throw self::refused( $path, sprintf( 'takes a %1$s from %2$d to %3$d', $key, $min, $max ) );
            }
            if ( '' !== $map[ $key ] ) {
                $map[ $key ] = (string) ( 'zoom' === $key ? (int) $map[ $key ] : (float) $map[ $key ] );
            }
        }
        return $map;
    }

    private static function raw_rows( array $field, $value, array $all, string $path ): array {
        if ( ! is_array( $value ) || array_values( $value ) !== $value ) {
            throw self::refused( $path, 'takes a list of rows' );
        }
        $subs = array_column( self::children( $field, $all ), null, 'name' );
        $rows = array();
        foreach ( $value as $index => $sent ) {
            $at = $path . '[' . $index . ']';
            if ( ! is_array( $sent ) || array() === $sent ) {
                throw self::refused( $at, 'must be an object of sub-field names and values: ASE keeps no empty row' );
            }
            $row = array();
            foreach ( $sent as $name => $item ) {
                if ( ! isset( $subs[ $name ] ) ) {
                    throw self::refused( $at, sprintf( 'has no sub-field "%1$s". It has %2$s', $name, implode( ', ', array_keys( $subs ) ) ) );
                }
                if ( 'value' === $name ) {
                    throw self::refused( $at, 'cannot be saved: ASE\'s save reads a sub-field named "value" as the row itself' );
                }
                $row[ $name ] = self::raw( $subs[ $name ], $item, $all, $at . '.' . $name );
            }
            foreach ( array_diff_key( $subs, $sent ) as $name => $sub ) {
                if ( ! empty( $sub['options']['required'] ) ) {
                    throw self::refused( $at, sprintf( 'leaves out the required sub-field "%s"', $name ) );
                }
            }
            $rows[] = $row;
        }
        self::require_within_limits( $field, count( $rows ), $path );
        return $rows;
    }

    private static function refused( string $path, string $why ): Detailed_Runtime_Error {
        return Definitions::refused( sprintf( 'Field "%1$s" %2$s.', $path, $why ) );
    }
}
