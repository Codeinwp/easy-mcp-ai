<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Oxygen_Classic_Editor {

    const OPS = array( 'set_text', 'set_link', 'set_image', 'set_fields', 'replace_text' );

    const MAX_OPS = 50;

    const TEXT_KINDS = array( 'text', 'html' );

    const FIELD_KINDS = array( 'text', 'html', 'select' );

    private const RESERVED_PATTERN = '/\[\s*\/?\s*(?:oxygen|ct_|oxy_)|\+oxygen/';

    private const PLACEHOLDER_PATTERN = '/<span id="ct-placeholder-\d+"><\/span>/';

    private $fields_of;

    private $unfiltered;

    private $kses;

    public function __construct( callable $fields_of, bool $unfiltered, ?callable $kses = null ) {
        $this->fields_of  = $fields_of;
        $this->unfiltered = $unfiltered;
        $this->kses       = $kses ?? 'wp_kses_post';
    }

    public function plan( array $tree, array $ops ): array {
        $errors = array();
        if ( array() === $ops ) {
            $errors[] = '`ops` is empty: give at least one operation.';
        }
        if ( count( $ops ) > self::MAX_OPS ) {
            $errors[] = sprintf( 'At most %d operations per call; this call has %d.', self::MAX_OPS, count( $ops ) );
        }
        $next    = $tree;
        $results = array();
        if ( array() === $errors ) {
            foreach ( array_values( $ops ) as $index => $op ) {
                $applied = is_array( $op ) ? $this->apply( $next, $op ) : 'must be an object.';
                if ( is_string( $applied ) ) {
                    $errors[] = sprintf( 'Operation %d: %s', $index + 1, $applied );
                    continue;
                }
                $next      = $applied['tree'];
                $results[] = $applied['result'];
            }
        }
        if ( array() !== $errors ) {
            return array(
                'tree'    => $tree,
                'results' => array(),
                'errors'  => $errors,
            );
        }
        return array(
            'tree'    => $next,
            'results' => $results,
            'errors'  => array(),
        );
    }

    public static function runs_shortcode( string $value ): bool {
        if ( \Easy_MCP_AI\Ascii::matches( self::RESERVED_PATTERN, $value ) ) {
            return true;
        }
        if ( ! preg_match_all( '/\[\s*\/?\s*([^\s\[\]\/"\'<>=]+)/', $value, $tags ) ) {
            return false;
        }
        foreach ( $tags[1] as $tag ) {
            if ( shortcode_exists( $tag ) ) {
                return true;
            }
        }
        return false;
    }

    private function apply( array $tree, array $op ) {
        $name = isset( $op['op'] ) && is_string( $op['op'] ) ? $op['op'] : '';
        if ( ! in_array( $name, self::OPS, true ) ) {
            return sprintf( '`op` must be one of %s.', implode( ', ', self::OPS ) );
        }
        $address = isset( $op['element'] ) && is_scalar( $op['element'] ) ? trim( (string) $op['element'] ) : '';
        $path    = '' === $address ? null : self::find( $tree['children'] ?? array(), $address );
        if ( null === $path ) {
            return sprintf( 'no element "%s" in this layout%s.', $address, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? '; use an address from wp_get_page_layout' : '' );
        }
        $element = self::element_at( $tree, $path );
        $type    = isset( $element['name'] ) && is_string( $element['name'] ) ? $element['name'] : '';
        if ( isset( $op['expect'] ) && is_scalar( $op['expect'] ) && '' !== (string) $op['expect'] && (string) $op['expect'] !== $type ) {
            return sprintf( 'element %s is a %s, not the %s the call expects.', $address, $type, (string) $op['expect'] );
        }
        $fields = ( $this->fields_of )( $type );
        if ( null === $fields ) {
            return sprintf( 'element %s is a %s, which is not edited here: only text, link, button and image elements are%s.', $address, $type, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' ) ? ' (wp_list_layout_elements lists their fields)' : '' );
        }
        $options = isset( $element['options'] ) && is_array( $element['options'] ) ? $element['options'] : array();
        $writes  = $this->writes( $name, $op, $fields, $options, $address );
        if ( is_string( $writes ) ) {
            return $writes;
        }
        $before = array();
        foreach ( $writes as $field_name => $value ) {
            $before[ $field_name ] = self::value_of( $options, $field_name );
            $options               = self::with_value( $options, $field_name, $value );
        }
        $element['options'] = $options;
        $single             = 1 === count( $writes ) && 'set_fields' !== $name;
        $field              = (string) array_key_first( $writes );
        $result             = array(
            'op'      => $name,
            'element' => $address,
            'type'    => $type,
            'field'   => $single ? $field : implode( ', ', array_keys( $writes ) ),
            'before'  => $single ? $before[ $field ] : $before,
            'after'   => $single ? $writes[ $field ] : $writes,
            'changed' => $before !== $writes,
        );
        if ( 'replace_text' === $name ) {
            $result += Text_Replacement::result( (string) $before[ $field ], (string) $writes[ $field ], (string) $op['search'], (string) $op['replace'] );
        }
        return array(
            'tree'   => self::put( $tree, $path, $element ),
            'result' => $result,
        );
    }

    private function writes( string $name, array $op, array $fields, array $options, string $address ) {
        switch ( $name ) {
            case 'set_text':
                $field = self::field( $op, $fields, self::TEXT_KINDS, $address, 'text' );
                if ( is_string( $field ) ) {
                    return $field;
                }
                if ( ! isset( $op['value'] ) || ! is_string( $op['value'] ) ) {
                    return 'set_text needs `value`, a string.';
                }
                return $this->checked( $field, $options, $op['value'] );

            case 'replace_text':
                return $this->replace_writes( $op, $fields, $options, $address );

            case 'set_link':
                return $this->link_writes( $op, $fields, $options, $address );

            case 'set_image':
                $field = self::field( $op, $fields, array( 'image' ), $address, 'image' );
                if ( is_string( $field ) ) {
                    return $field;
                }
                $id    = isset( $op['attachment_id'] ) && is_numeric( $op['attachment_id'] ) ? (int) $op['attachment_id'] : 0;
                $image = $id > 0 ? Layout_Adapter::library_image( $id ) : null;
                if ( null === $image ) {
                    return sprintf( 'set_image needs `attachment_id`, an image in the media library you can use; %s is not one.', isset( $op['attachment_id'] ) && is_scalar( $op['attachment_id'] ) ? (string) $op['attachment_id'] : 'nothing was given' );
                }
                return array(
                    'image_type'    => '2',
                    'attachment_id' => (string) $image['id'],
                );

            default:
                return $this->field_writes( $op, $fields, $options );
        }
    }

    private function link_writes( array $op, array $fields, array $options, string $address ) {
        $field = self::field( $op, $fields, array( 'link' ), $address, 'link' );
        if ( is_string( $field ) ) {
            return $field;
        }
        if ( ! isset( $op['url'] ) || ! is_string( $op['url'] ) ) {
            return 'set_link needs `url`, a string ("" removes the link).';
        }
        if ( array_key_exists( 'nofollow', $op ) ) {
            return 'Oxygen Classic links have no nofollow setting here; leave `nofollow` out.';
        }
        $url = trim( $op['url'] );
        if ( '' !== $url && esc_url_raw( $url, wp_allowed_protocols() ) !== $url ) {
            return sprintf( '"%s" is not a URL WordPress would keep as it is; send a full http(s) address, a relative path, mailto: or tel:.', $url );
        }
        $writes = $this->checked( $field, $options, $url );
        if ( is_string( $writes ) || ! array_key_exists( 'new_tab', $op ) ) {
            return $writes;
        }
        $writes['target'] = rest_sanitize_boolean( $op['new_tab'] ) ? '_blank' : '_self';
        return $writes;
    }

    private function replace_writes( array $op, array $fields, array $options, string $address ) {
        $args = Text_Replacement::arguments( $op );
        if ( is_string( $args ) ) {
            return $args;
        }
        $where = 'element ' . $address;
        if ( isset( $op['field'] ) && is_string( $op['field'] ) && '' !== $op['field'] ) {
            $field = self::field( $op, $fields, self::TEXT_KINDS, $address, 'text' );
            if ( is_string( $field ) ) {
                return $field;
            }
        } else {
            $candidates = array();
            $values     = array();
            foreach ( $fields as $candidate ) {
                if ( in_array( $candidate['kind'], self::TEXT_KINDS, true ) ) {
                    $candidates[ $candidate['name'] ] = $candidate;
                    $values[ $candidate['name'] ]     = self::text_of( $options, $candidate['name'] );
                }
            }
            if ( array() === $candidates ) {
                return sprintf( 'element %s has no text field.', $address );
            }
            $holder = Text_Replacement::holder( $values, $args['search'], $where );
            if ( is_string( $holder ) ) {
                return $holder;
            }
            $field = $candidates[ $holder['field'] ];
        }
        $replaced = Text_Replacement::replaced( self::text_of( $options, $field['name'] ), $args, $field['name'], $where );
        return is_string( $replaced ) ? $replaced : $this->checked( $field, $options, $replaced['value'] );
    }

    private function field_writes( array $op, array $fields, array $options ) {
        if ( empty( $op['fields'] ) || ! is_array( $op['fields'] ) ) {
            return 'set_fields needs `fields`, an object of field name to value.';
        }
        $writes = array();
        foreach ( $op['fields'] as $name => $value ) {
            $field = self::named( $fields, (string) $name );
            if ( null === $field ) {
                return sprintf( '%s is not a content field of this element%s.', (string) $name, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' ) ? '; wp_list_layout_elements lists them' : '' );
            }
            if ( ! in_array( $field['kind'], self::FIELD_KINDS, true ) ) {
                return sprintf( '%s is a %s field, which set_fields does not write; use %s.', $field['name'], $field['kind'], 'link' === $field['kind'] ? 'set_link' : 'set_image' );
            }
            if ( ! is_string( $value ) ) {
                return sprintf( '%s takes a string.', $field['name'] );
            }
            $checked = $this->checked( $field, $options, $value );
            if ( is_string( $checked ) ) {
                return $checked;
            }
            $writes += $checked;
        }
        return $writes;
    }

    private function checked( array $field, array $options, string $value ) {
        if ( self::runs_shortcode( $value ) ) {
            return sprintf( 'the value for %s holds a shortcode or Oxygen dynamic data, which Oxygen runs when the page renders; it is never written here.', $field['name'] );
        }
        if ( 'select' === $field['kind'] && ! in_array( $value, $field['options'] ?? array(), true ) ) {
            return sprintf( '%s must be one of "%s".', $field['name'], implode( '", "', $field['options'] ?? array() ) );
        }
        if ( 'alt' === $field['name'] && self::from_library( $options ) ) {
            if ( self::has_custom_alt( $options ) ) {
                return 'alt is not shown on this image: Oxygen prints its custom alt attribute (Advanced › Attributes), which is not edited here.';
            }
            return sprintf( 'alt is not shown on an image from the media library: Oxygen prints the attachment\'s own alt text%s.', \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_update_media' ) ? ', which wp_update_media changes' : '' );
        }
        if ( 'alt' === $field['name'] && 1 === preg_match( '/["<>]/', $value ) ) {
            return 'alt text may not hold ", < or >: Oxygen prints it unescaped on an image from a URL.';
        }
        if ( ! $this->unfiltered && in_array( $field['kind'], self::TEXT_KINDS, true ) && ( $this->kses )( $value ) !== $value ) {
            return sprintf( 'the value for %s holds HTML your account may not save (it lacks the unfiltered_html capability), and Oxygen would print it as sent.', $field['name'] );
        }
        $stored = self::text_of( $options, $field['name'] );
        if ( 'ct_content' === $field['name'] && self::placeholders( $stored ) !== self::placeholders( $value ) ) {
            return 'this text holds other elements (each `<span id="ct-placeholder-N"></span>`); keep every one of them exactly, or edit those elements by their own addresses.';
        }
        return array( $field['name'] => $value );
    }

    private static function field( array $op, array $fields, array $kinds, string $address, string $what ) {
        if ( isset( $op['field'] ) && is_string( $op['field'] ) && '' !== $op['field'] ) {
            $field = self::named( $fields, $op['field'] );
            if ( null === $field || ! in_array( $field['kind'], $kinds, true ) ) {
                return sprintf( 'element %s has no %s field "%s".', $address, $what, $op['field'] );
            }
            return $field;
        }
        foreach ( $fields as $field ) {
            if ( in_array( $field['kind'], $kinds, true ) ) {
                return $field;
            }
        }
        return sprintf( 'element %s has no %s field.', $address, $what );
    }

    private static function named( array $fields, string $name ): ?array {
        foreach ( $fields as $field ) {
            if ( $field['name'] === $name ) {
                return $field;
            }
        }
        return null;
    }

    public static function value_of( array $options, string $name ) {
        if ( 'ct_content' === $name ) {
            return $options['ct_content'] ?? null;
        }
        return isset( $options['original'] ) && is_array( $options['original'] ) ? ( $options['original'][ $name ] ?? null ) : null;
    }

    private static function from_library( array $options ): bool {
        $type = self::value_of( $options, 'image_type' );
        return is_scalar( $type ) && '2' === (string) $type && ! empty( self::value_of( $options, 'attachment_id' ) );
    }

    private static function has_custom_alt( array $options ): bool {
        $attributes = self::value_of( $options, 'custom-attributes' ) ?? self::value_of( $options, 'custom_attributes' );
        foreach ( is_array( $attributes ) ? $attributes : array() as $attribute ) {
            if ( is_array( $attribute ) && 'alt' === ( $attribute['name'] ?? null ) ) {
                return true;
            }
        }
        return false;
    }

    private static function text_of( array $options, string $name ): string {
        $value = self::value_of( $options, $name );
        return is_scalar( $value ) ? (string) $value : '';
    }

    private static function with_value( array $options, string $name, string $value ): array {
        if ( 'ct_content' === $name ) {
            $options['ct_content'] = $value;
            return $options;
        }
        $original          = isset( $options['original'] ) && is_array( $options['original'] ) ? $options['original'] : array();
        $original[ $name ] = $value;
        $options['original'] = $original;
        return $options;
    }

    private static function placeholders( string $text ): array {
        preg_match_all( self::PLACEHOLDER_PATTERN, $text, $found );
        $spans = $found[0];
        sort( $spans );
        return $spans;
    }

    private static function find( $children, string $address ): ?array {
        foreach ( is_array( $children ) ? $children : array() as $index => $child ) {
            if ( ! is_array( $child ) || ! is_int( $index ) ) {
                continue;
            }
            if ( isset( $child['id'] ) && is_scalar( $child['id'] ) && (string) $child['id'] === $address ) {
                return array( $index );
            }
            $below = self::find( $child['children'] ?? array(), $address );
            if ( null !== $below ) {
                return array_merge( array( $index ), $below );
            }
        }
        return null;
    }

    private static function element_at( array $tree, array $path ): array {
        $node = $tree;
        foreach ( $path as $index ) {
            $node = $node['children'][ $index ];
        }
        return $node;
    }

    private static function put( array $node, array $path, array $element ): array {
        $index = array_shift( $path );
        $node['children'][ $index ] = array() === $path ? $element : self::put( $node['children'][ $index ], $path, $element );
        return $node;
    }
}
