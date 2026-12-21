<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Bricks_Editor {

    const OPS = array( 'set_text', 'set_link', 'set_image', 'set_fields', 'replace_text' );

    const MAX_OPS = 50;

    const TEXT_KINDS = array( 'text', 'html' );

    const FIELD_KINDS = array( 'text', 'html', 'select', 'number', 'boolean' );

    const CODE_ELEMENTS = array( 'code', 'svg' );

    private const CODE_TAG_PATTERN = '/\{\s*(?:echo|do_action)\s*:/';

    private $fields_of;

    private $image;

    private $unfiltered;

    private $kses;

    public function __construct( callable $fields_of, callable $image, bool $unfiltered, ?callable $kses = null ) {
        $this->fields_of  = $fields_of;
        $this->image      = $image;
        $this->unfiltered = $unfiltered;
        $this->kses       = $kses ?? 'wp_kses_post';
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

    private function apply( array $elements, array $op ) {
        $name = isset( $op['op'] ) && is_string( $op['op'] ) ? $op['op'] : '';
        if ( ! in_array( $name, self::OPS, true ) ) {
            return sprintf( '`op` must be one of %s.', implode( ', ', self::OPS ) );
        }
        $address = isset( $op['element'] ) && is_scalar( $op['element'] ) ? trim( (string) $op['element'] ) : '';
        $index   = '' === $address ? null : self::index_of( $elements, $address );
        if ( null === $index ) {
            return sprintf( 'no element "%s" in this layout%s.', $address, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? '; use an address from wp_get_page_layout' : '' );
        }
        $element = $elements[ $index ];
        $type    = isset( $element['name'] ) && is_string( $element['name'] ) ? $element['name'] : '';
        if ( isset( $op['expect'] ) && is_scalar( $op['expect'] ) && '' !== (string) $op['expect'] && (string) $op['expect'] !== $type ) {
            return sprintf( 'element %s is a %s, not the %s the call expects.', $address, $type, (string) $op['expect'] );
        }
        $refusal = $this->element_problem( $element, $type, $address );
        if ( is_string( $refusal ) ) {
            return $refusal;
        }
        $fields   = (array) ( $this->fields_of )( $type );
        $settings = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
        $writes   = $this->writes( $name, $op, $fields, $settings, $address );
        if ( is_string( $writes ) ) {
            return $writes;
        }
        $before = array();
        foreach ( $writes as $field_name => $value ) {
            $before[ $field_name ] = $settings[ $field_name ] ?? null;
            $settings              = self::put( $settings, $field_name, $value );
        }
        $element['settings'] = $settings;
        $elements[ $index ]  = $element;
        $single              = 1 === count( $writes ) && 'set_fields' !== $name;
        $field               = (string) array_key_first( $writes );
        $result              = array(
            'op'      => $name,
            'element' => $address,
            'type'    => $type,
            'field'   => $single ? $field : implode( ', ', array_keys( $writes ) ),
            'before'  => $single ? $before[ $field ] : $before,
            'after'   => $single ? $writes[ $field ] : $writes,
            'changed' => self::stored_form( $before ) !== self::stored_form( $writes ),
        );
        if ( 'replace_text' === $name ) {
            $result += Text_Replacement::result( (string) $before[ $field ], (string) $writes[ $field ], (string) $op['search'], (string) $op['replace'] );
        }
        return array(
            'elements' => $elements,
            'result'   => $result,
        );
    }

    private function element_problem( array $element, string $type, string $address ): ?string {
        if ( ! empty( $element['cid'] ) ) {
            return sprintf( 'element %s is an instance of a Bricks component, whose content is the component\'s; edit the component in Bricks.', $address );
        }
        if ( ! empty( $element['global'] ) ) {
            return sprintf( 'element %s is a Bricks global element, whose settings are stored with the global element; edit it in Bricks.', $address );
        }
        $fields = ( $this->fields_of )( $type );
        if ( null === $fields ) {
            return sprintf( 'element %s is a %s, a type Bricks does not register here, so its fields are unknown.', $address, $type );
        }
        if ( self::runs_code( $type, $fields ) ) {
            return sprintf( 'element %s is a %s, which runs code; it is never edited here.', $address, $type );
        }
        return null;
    }

    private function writes( string $name, array $op, array $fields, array $settings, string $address ) {
        switch ( $name ) {
            case 'set_text':
                $field = $this->field( $op, $fields, self::TEXT_KINDS, $address, 'text' );
                if ( is_string( $field ) ) {
                    return $field;
                }
                if ( ! isset( $op['value'] ) || ! is_string( $op['value'] ) ) {
                    return 'set_text needs `value`, a string.';
                }
                $problem = $this->field_problem( $field, $settings, $op['value'], $address );
                return null === $problem ? array( $field['name'] => $op['value'] ) : $problem;

            case 'set_link':
                return $this->link_writes( $op, $fields, $settings, $address );

            case 'replace_text':
                return $this->replace_writes( $op, $fields, $settings, $address );

            case 'set_image':
                $field = $this->field( $op, $fields, array( 'image' ), $address, 'image' );
                if ( is_string( $field ) ) {
                    return $field;
                }
                $id     = isset( $op['attachment_id'] ) && is_numeric( $op['attachment_id'] ) ? (int) $op['attachment_id'] : 0;
                $stored = $settings[ $field['name'] ] ?? null;
                $size   = is_array( $stored ) && isset( $stored['size'] ) && is_string( $stored['size'] ) && '' !== $stored['size'] ? $stored['size'] : 'full';
                $value  = $id > 0 ? ( $this->image )( $id, $size ) : null;
                if ( null === $value ) {
                    return sprintf( 'set_image needs `attachment_id`, an image in the media library you can use; %s is not one.', isset( $op['attachment_id'] ) && is_scalar( $op['attachment_id'] ) ? (string) $op['attachment_id'] : 'nothing was given' );
                }
                $problem = $this->field_problem( $field, $settings, $value, $address );
                return null === $problem ? array( $field['name'] => $value ) : $problem;

            default:
                return $this->field_writes( $op, $fields, $settings, $address );
        }
    }

    private function link_writes( array $op, array $fields, array $settings, string $address ) {
        $field = $this->field( $op, $fields, array( 'link' ), $address, 'link' );
        if ( is_string( $field ) ) {
            return $field;
        }
        if ( ! isset( $op['url'] ) || ! is_string( $op['url'] ) ) {
            return 'set_link needs `url`, a string ("" removes the link).';
        }
        if ( array_key_exists( 'nofollow', $op ) ) {
            return 'A Bricks link keeps its rel attribute as text, set in Bricks; leave `nofollow` out.';
        }
        $url = trim( $op['url'] );
        if ( '' !== $url && esc_url_raw( $url, wp_allowed_protocols() ) !== $url ) {
            return sprintf( '"%s" is not a URL WordPress would keep as it is; send a full http(s) address, a relative path, mailto: or tel:.', $url );
        }
        if ( '' === $url ) {
            $problem = $this->field_problem( $field, $settings, null, $address );
            return null === $problem ? array( $field['name'] => null ) : $problem;
        }
        $stored        = $settings[ $field['name'] ] ?? null;
        $value         = is_array( $stored ) ? $stored : array();
        $value['type'] = 'external';
        $value['url']  = $url;
        if ( array_key_exists( 'new_tab', $op ) ) {
            if ( rest_sanitize_boolean( $op['new_tab'] ) ) {
                $value['newTab'] = true;
            } else {
                unset( $value['newTab'] );
            }
        }
        $problem = $this->field_problem( $field, $settings, $value, $address );
        return null === $problem ? array( $field['name'] => $value ) : $problem;
    }

    private function replace_writes( array $op, array $fields, array $settings, string $address ) {
        return Text_Replacement::writes(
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
            static function ( string $name ) use ( $settings ): string {
                return self::text_at( $settings, $name );
            },
            function ( array $field, string $value ) use ( $settings, $address ): ?string {
                return $this->field_problem( $field, $settings, $value, $address );
            }
        );
    }

    private static function text_at( array $settings, string $name ): string {
        return isset( $settings[ $name ] ) && is_string( $settings[ $name ] ) ? $settings[ $name ] : '';
    }

    private function field_writes( array $op, array $fields, array $settings, string $address ) {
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
                return sprintf( '%s is a %s field, which set_fields does not write%s.', $field['name'], $field['kind'], 'link' === $field['kind'] ? '; use set_link' : ( 'image' === $field['kind'] ? '; use set_image' : '' ) );
            }
            $checked = self::checked_value( $field, $value );
            if ( is_string( $checked ) ) {
                return $checked;
            }
            $problem = $this->field_problem( $field, $settings, $checked[0], $address );
            if ( null !== $problem ) {
                return $problem;
            }
            $writes[ $field['name'] ] = $checked[0];
        }
        return $writes;
    }

    private static function checked_value( array $field, $value ) {
        switch ( $field['kind'] ) {
            case 'boolean':
                return is_bool( $value ) || in_array( $value, array( 'true', 'false', 1, 0, '1', '0' ), true ) ? array( rest_sanitize_boolean( $value ) ) : sprintf( '%s takes true or false.', $field['name'] );
            case 'number':
                return is_numeric( $value ) ? array( 0 + $value ) : sprintf( '%s takes a number.', $field['name'] );
            case 'select':
                if ( ! empty( $field['multiple'] ) ) {
                    return sprintf( '%s takes several options, which this tool does not write.', $field['name'] );
                }
                $options = $field['options'] ?? array();
                return is_scalar( $value ) && in_array( (string) $value, $options, true ) ? array( (string) $value ) : sprintf( '%s takes one of %s.', $field['name'], implode( ', ', $options ) );
            default:
                return is_string( $value ) ? array( $value ) : sprintf( '%s takes a string.', $field['name'] );
        }
    }

    private function field( array $op, array $fields, array $kinds, string $address, string $what ) {
        if ( isset( $op['field'] ) && is_string( $op['field'] ) && '' !== $op['field'] ) {
            $field = self::named( $fields, $op['field'] );
            if ( null === $field ) {
                return sprintf( '%s is not a content field of element %s%s.', $op['field'], $address, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' ) ? '; wp_list_layout_elements lists them' : '' );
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

    private function field_problem( array $field, array $settings, $value, string $address ): ?string {
        $variants = self::variants( $settings, $field['name'] );
        if ( array() !== $variants ) {
            return sprintf( 'element %s also stores %s per screen size or state (%s), where a value written here would not show; change it in Bricks.', $address, $field['name'], implode( ', ', $variants ) );
        }
        if ( self::bound( $settings[ $field['name'] ] ?? null ) ) {
            return sprintf( '%s of element %s is filled from dynamic data, so a value written here would not show; change the binding in Bricks.', $field['name'], $address );
        }
        $found = self::unsafe_string( $value, $this->unfiltered, $this->kses );
        if ( null !== $found ) {
            return 'code' === $found
                ? sprintf( 'the value for %s holds a Bricks {echo:} or {do_action:} tag, which runs PHP when the page renders; it is never written here.', $field['name'] )
                : sprintf( 'the value for %s holds HTML your account may not save (WordPress would remove part of it); send it without that markup.', $field['name'] );
        }
        return null;
    }

    private function hidden_field( array $elements, array $result ): ?string {
        $fields   = (array) ( $this->fields_of )( $result['type'] );
        $settings = (array) self::settings_of( $elements, $result['element'] );
        foreach ( explode( ', ', $result['field'] ) as $name ) {
            $field   = self::named( $fields, $name );
            $problem = null === $field ? null : self::condition_problem( $field, $settings );
            if ( null !== $problem ) {
                return $problem;
            }
        }
        return null;
    }

    private static function variants( array $settings, string $name ): array {
        $found = array();
        foreach ( array_keys( $settings ) as $key ) {
            if ( 0 === strpos( (string) $key, $name . ':' ) ) {
                $found[] = (string) $key;
            }
        }
        return $found;
    }

    private static function bound( $stored ): bool {
        return is_array( $stored ) && ( ! empty( $stored['useDynamicData'] ) || ( isset( $stored['type'] ) && 'meta' === $stored['type'] ) );
    }

    private static function unsafe_string( $value, bool $unfiltered, callable $kses ): ?string {
        if ( is_string( $value ) ) {
            if ( \Easy_MCP_AI\Ascii::matches( self::CODE_TAG_PATTERN, $value ) ) {
                return 'code';
            }
            return ! $unfiltered && $kses( $value ) !== $value ? 'html' : null;
        }
        foreach ( is_array( $value ) ? $value : array() as $item ) {
            $found = self::unsafe_string( $item, $unfiltered, $kses );
            if ( null !== $found ) {
                return $found;
            }
        }
        return null;
    }

    private static function condition_problem( array $field, array $settings ): ?string {
        $groups = $field['condition'] ?? array();
        if ( array() === $groups ) {
            return null;
        }
        $wanted = array();
        foreach ( $groups as $group ) {
            $holds = true;
            foreach ( $group as $clause ) {
                $holds    = $holds && self::clause_holds( self::setting_at( $settings, $clause['path'] ), $clause['operand'], $clause['value'] );
                $wanted[] = sprintf( '%s %s %s', $clause['path'], $clause['operand'], wp_json_encode( $clause['value'] ) );
            }
            if ( $holds ) {
                return null;
            }
        }
        return sprintf( 'Bricks shows %s only while %s; set that with set_fields in the same call.', $field['name'], implode( ' and ', array_unique( $wanted ) ) );
    }

    private static function clause_holds( $stored, string $operand, $value ): bool {
        if ( is_array( $stored ) ) {
            return self::list_clause_holds( $stored, $operand, $value );
        }
        $stored = self::loose( $stored );
        if ( is_array( $value ) ) {
            $any = in_array( $stored, array_map( array( self::class, 'loose' ), $value ), true );
            return '!=' === $operand ? ! $any : $any;
        }
        $value = self::loose( $value );
        switch ( $operand ) {
            case '=':
                return $stored === $value;
            case '!=':
                return $stored !== $value;
            case '>=':
                return is_numeric( $stored ) && is_numeric( $value ) && 0 + $stored >= 0 + $value;
            case '<=':
                return is_numeric( $stored ) && is_numeric( $value ) && 0 + $stored <= 0 + $value;
        }
        return true;
    }

    private static function list_clause_holds( array $stored, string $operand, $value ): bool {
        if ( is_array( $value ) ) {
            foreach ( $value as $one ) {
                if ( in_array( $one, $stored, true ) ) {
                    return true;
                }
            }
            return false;
        }
        if ( in_array( $value, array( '', null, false, 0, 0.0 ), true ) ) {
            return '!=' === $operand || in_array( '', $stored, true );
        }
        return in_array( $value, $stored, true );
    }

    private static function loose( $value ): string {
        return is_scalar( $value ) ? (string) $value : '';
    }

    private static function setting_at( array $settings, string $path ) {
        $value = $settings;
        foreach ( explode( '.', $path ) as $key ) {
            if ( ! is_array( $value ) || ! array_key_exists( $key, $value ) ) {
                return null;
            }
            $value = $value[ $key ];
        }
        return $value;
    }

    public static function runs_code( string $type, array $fields ): bool {
        if ( in_array( $type, self::CODE_ELEMENTS, true ) ) {
            return true;
        }
        foreach ( $fields as $field ) {
            if ( 'code' === $field['kind'] ) {
                return true;
            }
        }
        return false;
    }

    private static function named( array $fields, string $name ): ?array {
        foreach ( $fields as $field ) {
            if ( $field['name'] === $name ) {
                return $field;
            }
        }
        return null;
    }

    private static function put( array $settings, string $name, $value ): array {
        if ( null === $value || '' === $value || false === $value ) {
            unset( $settings[ $name ] );
        } else {
            $settings[ $name ] = $value;
        }
        return $settings;
    }

    private static function stored_form( array $values ): array {
        return array_filter(
            $values,
            static function ( $value ): bool {
                return null !== $value && '' !== $value && false !== $value;
            }
        );
    }

    public static function reads_back( $written, $stored ): bool {
        return array() === self::stored_form( array( $written ) ) ? null === $stored : $written === $stored;
    }

    public static function settings_of( array $elements, string $address ): ?array {
        $index = self::index_of( $elements, $address );
        if ( null === $index ) {
            return null;
        }
        return isset( $elements[ $index ]['settings'] ) && is_array( $elements[ $index ]['settings'] ) ? $elements[ $index ]['settings'] : array();
    }

    private static function index_of( array $elements, string $address ): ?int {
        foreach ( $elements as $index => $element ) {
            if ( is_array( $element ) && isset( $element['id'] ) && is_scalar( $element['id'] ) && (string) $element['id'] === $address ) {
                return (int) $index;
            }
        }
        return null;
    }

    private static function refused( array $elements, array $errors ): array {
        return array(
            'elements' => $elements,
            'results'  => array(),
            'errors'   => $errors,
        );
    }
}
