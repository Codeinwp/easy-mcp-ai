<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Brizy_Editor {

    const OPS = array( 'set_text', 'set_link', 'set_fields', 'replace_text' );

    const STRUCTURE_OPS = array( 'insert', 'remove', 'move', 'duplicate', 'add_item', 'remove_item', 'move_item', 'replace_in_layout' );

    const MAX_OPS = 50;

    const TEXT_KINDS = array( 'text', 'html' );

    const FIELD_KINDS = array( 'text', 'html', 'boolean' );

    const GLOBAL_BLOCK = 'GlobalBlock';

    const POPULATION = array(
        'text'         => 'textPopulation',
        'linkExternal' => 'linkPopulation',
        'imageSrc'     => 'imagePopulation',
    );

    const PLACEHOLDER = '{{';

    const EXTERNAL = 'external';

    private $fields_of;

    private $runs_code;

    private $unfiltered;

    private $kses;

    public function __construct( callable $fields_of, callable $runs_code, bool $unfiltered, ?callable $kses = null ) {
        $this->fields_of  = $fields_of;
        $this->runs_code  = $runs_code;
        $this->unfiltered = $unfiltered;
        $this->kses       = $kses ?? 'wp_kses_post';
    }

    public function plan( array $data, array $ops ): array {
        $errors = array();
        if ( array() === $ops ) {
            $errors[] = '`ops` is empty: give at least one operation.';
        }
        if ( count( $ops ) > self::MAX_OPS ) {
            $errors[] = sprintf( 'At most %d operations per call; this call has %d.', self::MAX_OPS, count( $ops ) );
        }
        if ( array() !== $errors ) {
            return self::refused( $data, $errors );
        }
        $next    = $data;
        $results = array();
        foreach ( array_values( $ops ) as $index => $op ) {
            $applied = is_array( $op ) ? $this->apply( $next, $op ) : 'must be an object.';
            if ( is_string( $applied ) ) {
                $errors[] = sprintf( 'Operation %d: %s', $index + 1, $applied );
                continue;
            }
            $next      = $applied['data'];
            $results[] = $applied['result'];
        }
        if ( array() !== $errors ) {
            return self::refused( $data, $errors );
        }
        return array(
            'data'    => $next,
            'results' => $results,
            'errors'  => array(),
        );
    }

    private function apply( array $data, array $op ) {
        $name = isset( $op['op'] ) && is_string( $op['op'] ) ? $op['op'] : '';
        if ( 'set_image' === $name ) {
            return 'Brizy names a library image by a media key that only its own editor creates, so set_image does not write Brizy images; change the image in Brizy\'s editor.';
        }
        if ( in_array( $name, self::STRUCTURE_OPS, true ) ) {
            return sprintf( '%s is not available for Brizy layouts: add, move, duplicate and remove elements in Brizy\'s editor. Brizy layouts take %s here.', $name, implode( ', ', self::OPS ) );
        }
        if ( ! in_array( $name, self::OPS, true ) ) {
            return sprintf( '`op` must be one of %s.', implode( ', ', self::OPS ) );
        }
        foreach ( array( 'list', 'item' ) as $selector ) {
            if ( isset( $op[ $selector ] ) && '' !== $op[ $selector ] ) {
                return sprintf( '`%s` names an Elementor list of items, which a Brizy element does not have; leave it out.', $selector );
            }
        }
        $address = isset( $op['element'] ) && is_scalar( $op['element'] ) ? trim( (string) $op['element'] ) : '';
        $paths   = '' === $address ? array() : self::paths( self::items( $data ), $address );
        if ( array() === $paths ) {
            return sprintf( 'no element "%s" in this layout%s.', $address, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? '; use an address from wp_get_page_layout' : '' );
        }
        if ( count( $paths ) > 1 ) {
            return sprintf( '%d elements of this layout have the id "%s", so the address does not say which one; edit it in Brizy\'s editor.', count( $paths ), $address );
        }
        $path = $paths[0];
        $element = self::element_at( $data, $path );
        $type    = is_string( $element['type'] ?? null ) ? $element['type'] : '';
        if ( isset( $op['expect'] ) && is_scalar( $op['expect'] ) && '' !== (string) $op['expect'] && (string) $op['expect'] !== $type ) {
            return sprintf( 'element %s is a %s, not the %s the call expects.', $address, $type, (string) $op['expect'] );
        }
        if ( self::GLOBAL_BLOCK === $type ) {
            return sprintf( 'element %s is a Brizy global block: its content is a post of its own, which this page only shows; change it in Brizy\'s editor.', $address );
        }
        if ( ( $this->runs_code )( $type ) ) {
            return sprintf( 'element %s is a %s, which runs code; it is never edited here.', $address, $type );
        }
        $fields = ( $this->fields_of )( $type );
        if ( null === $fields ) {
            return sprintf( 'element %s is a %s, a Brizy element whose fields this tool does not know, so it is not edited here.', $address, $type );
        }
        $value  = is_array( $element['value'] ?? null ) ? $element['value'] : array();
        $writes = $this->writes( $name, $op, $fields, $value, $address );
        if ( is_string( $writes ) ) {
            return $writes;
        }
        $before = array();
        foreach ( $writes as $field_name => $new ) {
            $before[ $field_name ] = $value[ $field_name ] ?? null;
            $value[ $field_name ]  = $new;
        }
        $element['value'] = $value;
        $single           = 1 === count( $writes );
        $field            = (string) array_key_first( $writes );
        $result           = array(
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
            'data'   => self::put( $data, $path, $element ),
            'result' => $result,
        );
    }

    private function writes( string $name, array $op, array $fields, array $value, string $address ) {
        switch ( $name ) {
            case 'set_text':
                $field = $this->field( $op, $fields, self::TEXT_KINDS, $address, 'text' );
                if ( is_string( $field ) ) {
                    return $field;
                }
                if ( ! isset( $op['value'] ) || ! is_string( $op['value'] ) ) {
                    return 'set_text needs `value`, a string.';
                }
                $problem = $this->field_problem( $field, $value, $op['value'] );
                return null === $problem ? array( $field['name'] => $this->stored( $op['value'] ) ) : $problem;

            case 'set_link':
                return $this->link_writes( $op, $fields, $value, $address );

            case 'replace_text':
                return $this->replace_writes( $op, $fields, $value, $address );

            default:
                return $this->field_writes( $op, $fields, $value );
        }
    }

    private function link_writes( array $op, array $fields, array $value, string $address ) {
        $field = $this->field( $op, $fields, array( 'link' ), $address, 'link' );
        if ( is_string( $field ) ) {
            return $field;
        }
        if ( ! isset( $op['url'] ) || ! is_string( $op['url'] ) ) {
            return 'set_link needs `url`, a string ("" removes the link).';
        }
        $url = trim( $op['url'] );
        if ( '' !== $url && esc_url_raw( $url, wp_allowed_protocols() ) !== $url ) {
            return sprintf( '"%s" is not a URL WordPress would keep as it is; send a full http(s) address, a relative path, mailto: or tel:.', $url );
        }
        $problem = $this->field_problem( $field, $value, $url );
        if ( null !== $problem ) {
            return $problem;
        }
        $writes = array(
            'linkType'     => self::EXTERNAL,
            $field['name'] => $url,
        );
        if ( 'on' === ( $value['linkLightBox'] ?? null ) ) {
            $writes['linkLightBox'] = 'off';
        }
        foreach ( array(
            'new_tab'  => 'linkExternalBlank',
            'nofollow' => 'linkExternalRel',
        ) as $argument => $switch ) {
            if ( ! array_key_exists( $argument, $op ) ) {
                continue;
            }
            if ( null === self::named( $fields, $switch, array( 'boolean' ) ) ) {
                return sprintf( 'element %s has no %s setting for its link; leave `%s` out.', $address, 'new_tab' === $argument ? 'new-tab' : 'nofollow', $argument );
            }
            $writes[ $switch ] = rest_sanitize_boolean( $op[ $argument ] ) ? 'on' : 'off';
        }
        return $writes;
    }

    private function replace_writes( array $op, array $fields, array $value, string $address ) {
        $writes = Text_Replacement::writes(
            $op,
            $address,
            array_values(
                array_filter(
                    $fields,
                    static function ( array $field ): bool {
                        return in_array( $field['kind'], self::TEXT_KINDS, true );
                    }
                )
            ),
            function () use ( $op, $fields, $address ) {
                return $this->field( $op, $fields, self::TEXT_KINDS, $address, 'text' );
            },
            static function ( string $name ) use ( $value ): string {
                return is_string( $value[ $name ] ?? null ) ? $value[ $name ] : '';
            },
            function ( array $field, string $text ) use ( $value ): ?string {
                return $this->field_problem( $field, $value, $text );
            }
        );
        if ( is_string( $writes ) ) {
            return $writes;
        }
        return array_map(
            function ( string $text ): string {
                return $this->stored( $text );
            },
            $writes
        );
    }

    private function field_writes( array $op, array $fields, array $value ) {
        if ( empty( $op['fields'] ) || ! is_array( $op['fields'] ) ) {
            return 'set_fields needs `fields`, an object of field name to value.';
        }
        $writes = array();
        foreach ( $op['fields'] as $name => $new ) {
            $field = self::named( $fields, (string) $name, null );
            if ( null === $field ) {
                return sprintf( '%s is not a field of this element%s.', (string) $name, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' ) ? '; wp_list_layout_elements lists them' : '' );
            }
            if ( ! in_array( $field['kind'], self::FIELD_KINDS, true ) ) {
                return sprintf( '%s is a %s field, which set_fields does not write%s.', $field['name'], $field['kind'], 'link' === $field['kind'] ? '; use set_link' : '' );
            }
            if ( 'boolean' === $field['kind'] ) {
                if ( ! is_bool( $new ) && ! in_array( $new, array( 'true', 'false', 1, 0, '1', '0' ), true ) ) {
                    return sprintf( '%s takes true or false.', $field['name'] );
                }
                $writes[ $field['name'] ] = rest_sanitize_boolean( $new ) ? 'on' : 'off';
                continue;
            }
            if ( ! is_string( $new ) ) {
                return sprintf( '%s takes a string.', $field['name'] );
            }
            $problem = $this->field_problem( $field, $value, $new );
            if ( null !== $problem ) {
                return $problem;
            }
            $writes[ $field['name'] ] = $this->stored( $new );
        }
        return $writes;
    }

    private function field( array $op, array $fields, array $kinds, string $address, string $what ) {
        if ( isset( $op['field'] ) && is_string( $op['field'] ) && '' !== $op['field'] ) {
            $field = self::named( $fields, $op['field'], null );
            if ( null === $field ) {
                return sprintf( '%s is not a field of element %s%s.', $op['field'], $address, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' ) ? '; wp_list_layout_elements lists them' : '' );
            }
            return in_array( $field['kind'], $kinds, true ) ? $field : sprintf( '%s is a %s field, not a %s field.', $field['name'], $field['kind'], $what );
        }
        foreach ( $fields as $field ) {
            if ( in_array( $field['kind'], $kinds, true ) ) {
                return $field;
            }
        }
        return sprintf( 'element %s has no %s field.', $address, $what );
    }

    private function field_problem( array $field, array $value, string $text ): ?string {
        if ( self::bound( $value, $field['name'] ) ) {
            return sprintf( '%s is filled from dynamic content, so a value written here would not show; change it in Brizy\'s editor.', $field['name'] );
        }
        if ( false !== strpos( $text, self::PLACEHOLDER ) ) {
            return sprintf( 'the value for %s holds a Brizy placeholder ("{{"), which Brizy fills in when the page renders; it is never written here.', $field['name'] );
        }
        if ( ! $this->unfiltered && ! Shortcode_Editor::same_text( (string) ( $this->kses )( $text ), $text ) ) {
            return sprintf( 'the value for %s holds HTML your account may not save (WordPress would remove part of it); send it without that markup.', $field['name'] );
        }
        return null;
    }

    private function stored( string $text ): string {
        return $this->unfiltered ? $text : (string) ( $this->kses )( $text );
    }

    private static function bound( array $value, string $name ): bool {
        $key = self::POPULATION[ $name ] ?? null;
        if ( null !== $key && is_string( $value[ $key ] ?? null ) && '' !== $value[ $key ] ) {
            return true;
        }
        return is_string( $value[ $name ] ?? null ) && false !== strpos( $value[ $name ], self::PLACEHOLDER );
    }

    private static function named( array $fields, string $name, ?array $kinds ): ?array {
        foreach ( $fields as $field ) {
            if ( $field['name'] === $name && ( null === $kinds || in_array( $field['kind'], $kinds, true ) ) ) {
                return $field;
            }
        }
        return null;
    }

    public static function items( array $holder ): array {
        return isset( $holder['items'] ) && is_array( $holder['items'] ) ? $holder['items'] : array();
    }

    private static function paths( array $items, string $address, array $above = array() ): array {
        $paths = array();
        foreach ( $items as $index => $element ) {
            $value = is_array( $element ) && is_array( $element['value'] ?? null ) ? $element['value'] : array();
            $here  = array_merge( $above, array( $index ) );
            if ( isset( $value['_id'] ) && is_scalar( $value['_id'] ) && (string) $value['_id'] === $address ) {
                $paths[] = $here;
            }
            $paths = array_merge( $paths, self::paths( self::items( $value ), $address, $here ) );
        }
        return $paths;
    }

    private static function element_at( array $data, array $path ): array {
        $element = array( 'value' => $data );
        foreach ( $path as $index ) {
            $element = self::items( $element['value'] )[ $index ];
        }
        return $element;
    }

    private static function put( array $holder, array $path, array $element ): array {
        $index = array_shift( $path );
        if ( array() === $path ) {
            $holder['items'][ $index ] = $element;
        } else {
            $holder['items'][ $index ]['value'] = self::put( $holder['items'][ $index ]['value'], $path, $element );
        }
        return $holder;
    }

    private static function refused( array $data, array $errors ): array {
        return array(
            'data'    => $data,
            'results' => array(),
            'errors'  => $errors,
        );
    }
}
