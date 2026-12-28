<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Cornerstone_Editor {

    const OPS = array( 'set_text', 'set_link', 'set_image', 'set_fields', 'replace_text' );

    const MAX_OPS = 50;

    const TEXT_KINDS = array( 'text', 'html' );

    const FIELD_KINDS = array( 'text', 'html', 'select', 'boolean' );

    const CODE_TYPES = array( 'raw-content', 'classic:raw-content', 'classic:code', 'classic:map-embed', 'classic:embedded-video', 'classic:embedded-audio' );

    const REFERENCE_TYPES = array( 'component', 'component-thru', 'global-block' );

    private const EXPRESSION = '/\{\{(?:"(?:[^"\\\\]|\\\\.)*+"|\'(?:[^\'\\\\]|\\\\.)*+\'|(?!\}\}).)*+\}\}|\{%(?:"(?:[^"\\\\]|\\\\.)*+"|\'(?:[^\'\\\\]|\\\\.)*+\'|(?!%\}).)*+%\}|\{#.*?#\}/s';

    private const EXPRESSION_MARK = '/\{\{|\}\}|\{%|%\}|\{#|#\}/';

    private $fields_of;

    private $defaults_of;

    private $image;

    private $sanitize;

    public function __construct( callable $fields_of, callable $defaults_of, callable $image, callable $sanitize ) {
        $this->fields_of   = $fields_of;
        $this->defaults_of = $defaults_of;
        $this->image       = $image;
        $this->sanitize    = $sanitize;
    }

    public function plan( array $elements, array $ops ): array {
        $errors = array();
        if ( array() === $ops ) {
            $errors[] = '`ops` is empty: give at least one operation.';
        }
        if ( count( $ops ) > self::MAX_OPS ) {
            $errors[] = sprintf( 'At most %d operations per call; this call has %d.', self::MAX_OPS, count( $ops ) );
        }
        if ( array() !== $errors ) {
            return self::refused( $elements, $errors );
        }
        $next    = $elements;
        $results = array();
        foreach ( array_values( $ops ) as $index => $op ) {
            $applied = is_array( $op ) ? $this->apply( $next, $op ) : 'must be an object.';
            if ( is_string( $applied ) ) {
                $errors[] = sprintf( 'Operation %d: %s', $index + 1, $applied );
                continue;
            }
            $next      = $applied['elements'];
            $results[] = $applied['result'];
        }
        foreach ( array() === $errors ? $results : array() as $index => $result ) {
            $hidden = $this->hidden_field( $next, $result );
            if ( null !== $hidden ) {
                $errors[] = sprintf( 'Operation %d: %s', $index + 1, $hidden );
            }
        }
        if ( array() !== $errors ) {
            return self::refused( $elements, $errors );
        }
        return array(
            'elements' => $next,
            'results'  => $results,
            'errors'   => array(),
        );
    }

    public static function is_shown( array $field, array $values ): bool {
        foreach ( $field['condition'] ?? array() as $clause ) {
            if ( ! self::clause_holds( $values[ $clause['path'] ] ?? null, $clause['operand'], $clause['value'] ) ) {
                return false;
            }
        }
        return true;
    }

    public static function expressions( $value ): array {
        if ( ! is_string( $value ) ) {
            return array();
        }
        return false === preg_match_all( self::EXPRESSION, $value, $found ) ? array( $value ) : $found[0];
    }

    public static function only_escaped( $clean, $value ): bool {
        return is_string( $clean ) && is_string( $value )
            ? self::expressions( $clean ) === self::expressions( $value ) && Shortcode_Editor::same_text( $clean, $value )
            : $clean === $value;
    }

    public static function values( array $element, array $defaults ): array {
        return array_filter(
            $element,
            static function ( $value ): bool {
                return null !== $value;
            }
        ) + $defaults;
    }

    private function apply( array $elements, array $op ) {
        $name = isset( $op['op'] ) && is_string( $op['op'] ) ? $op['op'] : '';
        if ( ! in_array( $name, self::OPS, true ) ) {
            return sprintf( '`op` must be one of %s on a Cornerstone layout.', implode( ', ', self::OPS ) );
        }
        $address = isset( $op['element'] ) && is_scalar( $op['element'] ) ? trim( (string) $op['element'] ) : '';
        $element = Cornerstone_Tree::at( $elements, $address );
        if ( null === $element ) {
            return sprintf( 'no element "%s" in this layout%s.', $address, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? '; use an address from wp_get_page_layout' : '' );
        }
        $type = Cornerstone_Tree::type( $element );
        if ( isset( $op['expect'] ) && is_scalar( $op['expect'] ) && '' !== (string) $op['expect'] && (string) $op['expect'] !== $type ) {
            return sprintf( 'element %s is of type "%s", not the "%s" the call expects.', $address, $type, (string) $op['expect'] );
        }
        $refusal = $this->element_problem( $elements, $type, $address );
        if ( null !== $refusal ) {
            return $refusal;
        }
        $fields = (array) ( $this->fields_of )( $type );
        $values = self::values( $element, ( $this->defaults_of )( $type ) );
        $writes = $this->writes( $name, $op, $fields, $element, $values, $address );
        if ( is_string( $writes ) ) {
            return $writes;
        }
        $before = array();
        foreach ( $writes as $field_name => $value ) {
            $before[ $field_name ] = $values[ $field_name ] ?? null;
            if ( $before[ $field_name ] !== $value ) {
                $writes[ $field_name ]  = is_string( $value ) ? ( $this->sanitize )( $value ) : $value;
                $element[ $field_name ] = $writes[ $field_name ];
            }
        }
        $single = 1 === count( $writes ) && 'set_fields' !== $name;
        $field  = (string) array_key_first( $writes );
        $result = array(
            'op'      => $name,
            'element' => $address,
            'type'    => $type,
            'field'   => implode( ', ', array_keys( $writes ) ),
            'before'  => $single ? $before[ $field ] : $before,
            'after'   => $single ? $writes[ $field ] : $writes,
            'changed' => $before !== $writes,
        );
        if ( 'replace_text' === $name ) {
            $result += Text_Replacement::result( (string) $before[ $field ], (string) $writes[ $field ], (string) $op['search'], (string) $op['replace'] );
        }
        return array(
            'elements' => Cornerstone_Tree::with( $elements, $address, $element ),
            'result'   => $result,
        );
    }

    private function element_problem( array $elements, string $type, string $address ): ?string {
        for ( $locked = $address; '' !== $locked; $locked = (string) substr( $locked, 0, (int) strrpos( $locked, '.' ) ) ) {
            if ( ! empty( ( (array) Cornerstone_Tree::at( $elements, $locked ) )['_locked'] ) ) {
                return sprintf( 'element %s is locked in Cornerstone%s; unlock it there first.', $locked, $locked === $address ? '' : ' and holds element ' . $address );
            }
        }
        if ( in_array( $type, self::REFERENCE_TYPES, true ) ) {
            return sprintf( 'element %s prints a Cornerstone component or global block, whose content is stored with it; edit that in Cornerstone.', $address );
        }
        if ( in_array( $type, self::CODE_TYPES, true ) ) {
            return sprintf( 'element %s is of type "%s", which holds code or an embed; it is never edited here.', $address, $type );
        }
        return null;
    }

    private function writes( string $name, array $op, array $fields, array $element, array $values, string $address ) {
        switch ( $name ) {
            case 'set_text':
                $field = $this->field( $op, $fields, self::TEXT_KINDS, $address, 'text', $values );
                if ( is_string( $field ) ) {
                    return $field;
                }
                if ( ! isset( $op['value'] ) || ! is_string( $op['value'] ) ) {
                    return 'set_text needs `value`, a string.';
                }
                return $this->checked( array( $field['name'] => $op['value'] ), $element, $values, $address );

            case 'set_link':
                return $this->link_writes( $op, $fields, $element, $values, $address );

            case 'set_image':
                return $this->image_writes( $op, $fields, $element, $values, $address );

            case 'replace_text':
                return $this->replace_writes( $op, $fields, $element, $values, $address );

            default:
                return $this->field_writes( $op, $fields, $element, $values, $address );
        }
    }

    private function link_writes( array $op, array $fields, array $element, array $values, string $address ) {
        $field = $this->field( $op, $fields, array( 'link' ), $address, 'link', $values );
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
        $keys   = $field['link'] ?? array();
        $writes = array( $field['name'] => $url );
        if ( isset( $keys['toggle'] ) ) {
            $writes[ $keys['toggle'] ] = '' !== $url;
        }
        foreach ( array( 'new_tab', 'nofollow' ) as $option ) {
            if ( ! array_key_exists( $option, $op ) ) {
                continue;
            }
            if ( ! isset( $keys[ $option ] ) ) {
                return sprintf( '%s of element %s has no `%s` setting; leave it out.', $field['name'], $address, $option );
            }
            $writes[ $keys[ $option ] ] = rest_sanitize_boolean( $op[ $option ] );
        }
        return $this->checked( $writes, $element, $values, $address );
    }

    private function image_writes( array $op, array $fields, array $element, array $values, string $address ) {
        $field = $this->field( $op, $fields, array( 'image' ), $address, 'image', $values );
        if ( is_string( $field ) ) {
            return $field;
        }
        $id    = isset( $op['attachment_id'] ) && is_numeric( $op['attachment_id'] ) ? (int) $op['attachment_id'] : 0;
        $now   = $values[ $field['name'] ] ?? '';
        $size  = is_string( $now ) && 1 === preg_match( '/^\d+:([A-Za-z0-9_-]+)\z/', $now, $parts ) ? $parts[1] : 'full';
        $image = $id > 0 ? ( $this->image )( $id, $size ) : null;
        if ( null === $image ) {
            return sprintf( 'set_image needs `attachment_id`, an image in the media library you can use; %s is not one.', isset( $op['attachment_id'] ) && is_scalar( $op['attachment_id'] ) ? (string) $op['attachment_id'] : 'nothing was given' );
        }
        $writes = array( $field['name'] => $image['value'] );
        foreach ( $field['size'] ?? array() as $side => $key ) {
            $writes[ $key ] = $image[ $side ];
        }
        return $this->checked( $writes, $element, $values, $address );
    }

    private function replace_writes( array $op, array $fields, array $element, array $values, string $address ) {
        return Text_Replacement::writes(
            $op,
            $address,
            array_values(
                array_filter(
                    $fields,
                    static function ( array $field ) use ( $values ): bool {
                        return in_array( $field['kind'], self::TEXT_KINDS, true ) && self::is_shown( $field, $values );
                    }
                )
            ),
            function () use ( $op, $fields, $address, $values ) {
                return $this->field( $op, $fields, self::TEXT_KINDS, $address, 'text', $values );
            },
            static function ( string $name ) use ( $values ): string {
                return isset( $values[ $name ] ) && is_string( $values[ $name ] ) ? $values[ $name ] : '';
            },
            function ( array $field, string $value ) use ( $element, $values, $address ): ?string {
                $checked = $this->checked( array( $field['name'] => $value ), $element, $values, $address );
                return is_string( $checked ) ? $checked : null;
            }
        );
    }

    private function field_writes( array $op, array $fields, array $element, array $values, string $address ) {
        if ( empty( $op['fields'] ) || ! is_array( $op['fields'] ) ) {
            return 'set_fields needs `fields`, an object of field name to value.';
        }
        $writes = array();
        foreach ( $op['fields'] as $name => $value ) {
            $field = self::named( $fields, (string) $name );
            if ( null === $field ) {
                return self::unknown_field( (string) $name, $address );
            }
            if ( ! in_array( $field['kind'], self::FIELD_KINDS, true ) ) {
                return sprintf( '%s is a field of kind "%s", which set_fields does not write%s.', $field['name'], $field['kind'], 'link' === $field['kind'] ? '; use set_link' : ( 'image' === $field['kind'] ? '; use set_image' : '' ) );
            }
            $checked = self::checked_value( $field, $value );
            if ( is_string( $checked ) ) {
                return $checked;
            }
            $writes[ $field['name'] ] = $checked[0];
        }
        return $this->checked( $writes, $element, $values, $address );
    }

    private static function checked_value( array $field, $value ) {
        switch ( $field['kind'] ) {
            case 'boolean':
                return is_bool( $value ) || in_array( $value, array( 'true', 'false', 1, 0, '1', '0' ), true ) ? array( rest_sanitize_boolean( $value ) ) : sprintf( '%s takes true or false.', $field['name'] );
            case 'select':
                $options = $field['options'] ?? array();
                return is_scalar( $value ) && in_array( (string) $value, $options, true ) ? array( (string) $value ) : sprintf( '%s takes one of %s.', $field['name'], implode( ', ', $options ) );
            default:
                return is_string( $value ) ? array( $value ) : sprintf( '%s takes a string.', $field['name'] );
        }
    }

    private function field( array $op, array $fields, array $kinds, string $address, string $what, array $values ) {
        if ( isset( $op['field'] ) && is_string( $op['field'] ) && '' !== $op['field'] ) {
            $field = self::named( $fields, $op['field'] );
            if ( null === $field ) {
                return self::unknown_field( $op['field'], $address );
            }
            return in_array( $field['kind'], $kinds, true ) ? $field : sprintf( '%s is a field of kind "%s", not the %s field this op writes.', $field['name'], $field['kind'], $what );
        }
        $first = null;
        $named = array();
        foreach ( $fields as $field ) {
            if ( ! in_array( $field['kind'], $kinds, true ) ) {
                continue;
            }
            if ( 'text' === $field['kind'] && 'classic:text' === $field['control'] ) {
                $named[] = $field['name'];
                continue;
            }
            if ( self::is_shown( $field, $values ) ) {
                return $field;
            }
            $first = $first ?? $field;
        }
        if ( null === $first && array() !== $named ) {
            return sprintf( 'name the field to write with `field`: element %s has %s, and some of a classic element\'s text fields hold a size or a setting.', $address, implode( ', ', $named ) );
        }
        return $first ?? sprintf( 'element %s has no %s field.', $address, $what );
    }

    private function checked( array $writes, array $element, array $values, string $address ) {
        foreach ( $writes as $name => $value ) {
            if ( self::by_screen( $element, $name ) ) {
                return sprintf( 'element %s also stores %s per screen size, where a value written here would not show on every screen; change it in Cornerstone.', $address, $name );
            }
            $stored = $values[ $name ] ?? null;
            if ( ! self::keeps_expressions( $stored, $value ) ) {
                return array() === self::expressions( $stored )
                    ? sprintf( 'the value for %s holds a dynamic content or Twig expression ({{ }}, {%% %%} or {# #}), which can run PHP functions when the page renders; it is never written here.', $name )
                    : sprintf( '%s of element %s is filled by %s; keep that expression exactly as stored and change only the text around it, or change it in Cornerstone.', $name, $address, implode( ', ', self::expressions( $stored ) ) );
            }
            if ( is_string( $value ) && ! self::only_escaped( ( $this->sanitize )( $value ), $value ) ) {
                return sprintf( 'the value for %s holds HTML your account may not save (WordPress would remove part of it); send it without that markup.', $name );
            }
        }
        return $writes;
    }

    private static function keeps_expressions( $stored, $value ): bool {
        if ( self::expressions( $stored ) !== self::expressions( $value ) ) {
            return false;
        }
        $rest = is_string( $value ) ? preg_replace( self::EXPRESSION, '', $value ) : '';
        return is_string( $rest ) && 1 !== preg_match( self::EXPRESSION_MARK, $rest );
    }

    private static function by_screen( array $element, string $name ): bool {
        foreach ( $element as $key => $value ) {
            if ( 0 === strpos( (string) $key, '_bp_data' ) && is_array( $value ) && isset( $value[ $name ] ) ) {
                return true;
            }
        }
        return false;
    }

    private function hidden_field( array $elements, array $result ): ?string {
        $fields = (array) ( $this->fields_of )( $result['type'] );
        $values = self::values( (array) Cornerstone_Tree::at( $elements, $result['element'] ), ( $this->defaults_of )( $result['type'] ) );
        foreach ( explode( ', ', $result['field'] ) as $name ) {
            $field = self::named( $fields, $name );
            if ( null === $field || self::is_shown( $field, $values ) ) {
                continue;
            }
            $wanted = array();
            foreach ( $field['condition'] ?? array() as $clause ) {
                $wanted[] = sprintf( '%s %s %s', $clause['path'], $clause['operand'], wp_json_encode( $clause['value'] ) );
            }
            return sprintf( 'Cornerstone shows %s only while %s; set that with set_fields in the same call.', $name, implode( ' and ', array_unique( $wanted ) ) );
        }
        return null;
    }

    private static function clause_holds( $stored, string $operand, $wanted ): bool {
        $any = false;
        foreach ( is_array( $wanted ) ? $wanted : array( $wanted ) as $one ) {
            $any = $any || ( is_bool( $one ) ? in_array( $stored, array( true, 'true', '1', 1 ), true ) === $one : self::plain( $stored ) === self::plain( $one ) );
        }
        return in_array( $operand, array( '!=', 'NOT IN' ), true ) ? ! $any : $any;
    }

    private static function plain( $value ): string {
        return is_scalar( $value ) ? (string) $value : '';
    }

    private static function named( array $fields, string $name ): ?array {
        foreach ( $fields as $field ) {
            if ( $field['name'] === $name ) {
                return $field;
            }
        }
        return null;
    }

    private static function unknown_field( string $name, string $address ): string {
        return sprintf( '%s is not a content field of element %s%s.', $name, $address, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' ) ? '; wp_list_layout_elements lists them' : '' );
    }

    private static function refused( array $elements, array $errors ): array {
        return array(
            'elements' => $elements,
            'results'  => array(),
            'errors'   => $errors,
        );
    }
}
