<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Shortcode_Editor {

    const OPS = array( 'set_text', 'set_link', 'set_image', 'set_fields', 'insert', 'remove', 'move', 'duplicate' );

    const MAX_OPS = 50;

    const TEXT_KINDS = array( 'text', 'html' );

    const CONTENT = 'content';

    private $adapter;

    private $media;

    private $unfiltered;

    private $kses;

    private $warnings = array();

    public function __construct( Shortcode_Adapter $adapter, callable $media, bool $unfiltered, ?callable $kses = null ) {
        $this->adapter    = $adapter;
        $this->media      = $media;
        $this->unfiltered = $unfiltered;
        $this->kses       = $kses ?? 'wp_kses_post';
    }

    public function plan( string $source, array $ops ): array {
        $errors = array();
        if ( array() === $ops ) {
            $errors[] = '`ops` is empty: give at least one operation.';
        }
        if ( count( $ops ) > self::MAX_OPS ) {
            $errors[] = sprintf( 'At most %d operations per call; this call has %d.', self::MAX_OPS, count( $ops ) );
        }
        if ( array() !== $errors ) {
            return self::refused( $source, $errors );
        }

        $this->warnings = array();
        $marks          = Shortcode_Marks::of( $this->adapter->layout_items( $source ) );
        $content        = $source;
        $results = array();
        $parents = array();
        foreach ( array_values( $ops ) as $index => $op ) {
            $kept    = clone $marks;
            $applied = is_array( $op ) ? $this->apply_op( $content, $op, $marks, $index + 1 ) : 'must be an object.';
            if ( is_string( $applied ) ) {
                $errors[] = sprintf( 'Operation %d: %s', $index + 1, $applied );
                $marks    = $kept;
                continue;
            }
            $content = $applied['content'];
            $results = array_merge( $results, $applied['results'] );
            $parents = array_merge( $parents, $applied['parents'] );
        }
        if ( array() !== $errors ) {
            return self::refused( $source, $errors );
        }
        $items = $this->adapter->layout_items( $content );
        $plan  = array(
            'content' => $content,
            'results' => self::placed( $results, $marks, $items ),
            'errors'  => array(),
        );
        if ( array() !== $parents ) {
            $plan['parents'] = $this->parents( array_values( array_unique( $parents ) ), $marks, $content, $items );
        }
        if ( array() !== $this->warnings ) {
            $plan['warnings'] = array_values( array_unique( $this->warnings ) );
        }
        return $plan;
    }

    private function apply_op( string $content, array $op, Shortcode_Marks $marks, int $number ) {
        $name = isset( $op['op'] ) && is_string( $op['op'] ) ? $op['op'] : '';
        if ( ! in_array( $name, $this->adapter->ops(), true ) ) {
            return sprintf( 'unknown `op` "%s"; one of %s.', $name, implode( ', ', $this->adapter->ops() ) );
        }
        if ( isset( $op['list'] ) || isset( $op['item'] ) ) {
            return sprintf( '`list` and `item` address the items of an Elementor list; %s elements have none, so give the element\'s own `field`.', $this->adapter->label() );
        }
        if ( in_array( $name, Shortcode_Structure::OPS, true ) ) {
            $type    = 'insert' === $name && isset( $op['element_type'] ) && is_string( $op['element_type'] ) ? trim( $op['element_type'] ) : '';
            $refusal = $this->adapter->op_refusal( $name, $type );
            if ( null !== $refusal ) {
                return $refusal;
            }
        }
        if ( ! in_array( $name, Shortcode_Structure::OPS, true ) ) {
            $set = $this->set_op( $content, $op, $marks );
            return is_string( $set ) ? $set : array(
                'content' => $set['content'],
                'results' => array( $set['result'] ),
                'parents' => array(),
            );
        }
        $rules = $this->adapter->structure_rules();
        if ( null === $rules ) {
            return sprintf( '%s is not available for %s layouts yet; they take %s.', $name, $this->adapter->label(), implode( ', ', array_diff( $this->adapter->ops(), Shortcode_Structure::OPS ) ) );
        }
        $moved = ( new Shortcode_Structure( $this->adapter, $rules, $this->unfiltered ) )->apply( $content, $op, $marks, $number );
        if ( is_string( $moved ) ) {
            return $moved;
        }
        $results = array( $moved['result'] );
        $content = $moved['content'];
        foreach ( $moved['follow'] as $edit ) {
            $set = $this->set_op( $content, $edit, $marks );
            if ( is_string( $set ) ) {
                return sprintf( '%s for the new %s: %s', $edit['op'], $moved['result']['type'], $set );
            }
            $content   = $set['content'];
            $results[] = $set['result'];
        }
        return array(
            'content' => $content,
            'results' => $results,
            'parents' => $moved['parents'],
        );
    }

    private function set_op( string $content, array $op, Shortcode_Marks $marks ) {
        $refusal = $this->adapter->op_refusal( (string) $op['op'], '' );
        if ( null !== $refusal ) {
            return $refusal;
        }
        $key = isset( $op['element'] ) && is_scalar( $op['element'] ) ? trim( (string) $op['element'] ) : '';
        if ( '' === $key ) {
            return '`element` is required: the element\'s address' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? ' from wp_get_page_layout' : '' ) . ', such as "0.1.2".';
        }
        $items = $this->adapter->layout_items( $content );
        $found = $marks->find( $key, $items );
        if ( is_string( $found ) ) {
            return $found;
        }
        $applied = $this->apply( $content, array_merge( $op, array( 'element' => $found['address'] ) ) );
        if ( is_string( $applied ) ) {
            return str_replace( '"' . $found['address'] . '"', '"' . $key . '"', $applied );
        }
        $next = $this->adapter->layout_items( $applied['content'] );
        if ( self::shape( $next ) !== self::shape( $items ) ) {
            return 'the value would change which elements the layout holds, so it was not applied.';
        }
        if ( $applied['content'] !== $content ) {
            list( $at, $length, $with ) = $applied['splice'];
            $marks->replaced( $at, $length, $with );
            $item = $found['path'][ count( $found['path'] ) - 1 ];
            $now  = self::find( $next, $found['address'] );
            if ( null !== $now && $at >= $item['content_at'] ) {
                $marks->edited( $key, $now );
            }
        }
        $result = $applied['result'];
        $item   = $found['path'][ count( $found['path'] ) - 1 ];
        if ( Shortcode_Tree::TEXT !== $item['tag'] ) {
            foreach ( $result['written'] ?? array( $result['field'] ) as $field ) {
                $note = $this->adapter->field_warning( $item, (string) $field );
                if ( null !== $note ) {
                    $this->warnings[] = sprintf( 'Element "%s": %s', $key, $note );
                }
            }
        }
        $result['element'] = $key;
        $result['address'] = $key;
        return array(
            'content' => $applied['content'],
            'result'  => $result,
        );
    }

    private static function placed( array $results, Shortcode_Marks $marks, array $items ): array {
        foreach ( $results as $index => $result ) {
            $track = array_key_exists( 'track', $result ) ? $result['track'] : $result['address'];
            unset( $results[ $index ]['track'] );
            $found = null === $track ? null : $marks->find( (string) $track, $items );
            $results[ $index ]['address'] = is_array( $found ) ? $found['address'] : null;
        }
        return $results;
    }

    private function parents( array $keys, Shortcode_Marks $marks, string $content, array $items ): array {
        $nodes   = $this->adapter->nodes( (object) array( 'post_content' => $content ) );
        $parents = array();
        foreach ( $keys as $key ) {
            $address = '';
            $type    = 'page';
            $kids    = $nodes;
            if ( '' !== $key ) {
                $found = $marks->find( $key, $items );
                if ( is_string( $found ) ) {
                    continue;
                }
                $address = $found['address'];
                $node    = self::node_at( $nodes, $address );
                $type    = (string) ( $node['type'] ?? '' );
                $kids    = $node['children'] ?? array();
            }
            $parents[] = array(
                'address'  => $address,
                'type'     => $type,
                'children' => array_map( array( __CLASS__, 'outline' ), $kids ),
            );
        }
        return $parents;
    }

    private static function node_at( array $nodes, string $address ): ?array {
        $node = null;
        foreach ( explode( '.', $address ) as $index ) {
            $node  = $nodes[ (int) $index ] ?? null;
            $nodes = is_array( $node ) && isset( $node['children'] ) && is_array( $node['children'] ) ? $node['children'] : array();
        }
        return $node;
    }

    private static function outline( array $node ): array {
        return array_intersect_key( $node, array_flip( array( 'address', 'type', 'label', 'text', 'image', 'link' ) ) );
    }

    public static function value( Shortcode_Adapter $adapter, array $item, string $op, string $field ) {
        if ( Shortcode_Tree::TEXT === $item['tag'] ) {
            return $item['content'];
        }
        if ( self::CONTENT === $field ) {
            return null === $item['content'] ? null : $adapter->decoded_content( $item['tag'], $item['content'] );
        }
        $decoded = $adapter->decoded_atts( $item['tag'], $item['atts'] );
        if ( 'set_link' === $op ) {
            return $adapter->link_view( $item['tag'], $field, $decoded );
        }
        return $decoded[ $field ] ?? null;
    }

    public static function find( array $items, string $address ): ?array {
        $path = self::path( $items, $address );
        return null === $path ? null : $path[ count( $path ) - 1 ];
    }

    public static function path( array $items, string $address ): ?array {
        if ( 1 !== preg_match( '/^\d+(?:\.\d+)*$/', $address ) ) {
            return null;
        }
        $path = array();
        foreach ( explode( '.', $address ) as $index ) {
            $item = $items[ (int) $index ] ?? null;
            if ( null === $item ) {
                return null;
            }
            $path[] = $item;
            $items  = $item['children'];
        }
        return $path;
    }

    public static function shape( array $items, string $prefix = '' ): array {
        $shape = array();
        foreach ( array_values( $items ) as $index => $item ) {
            $address = '' === $prefix ? (string) $index : $prefix . '.' . $index;
            if ( Shortcode_Tree::TEXT === $item['tag'] ) {
                continue;
            }
            $shape[] = $address . ':' . $item['tag'];
            $shape   = array_merge( $shape, self::shape( $item['children'], $address ) );
        }
        return $shape;
    }

    private static function refused( string $source, array $errors ): array {
        return array(
            'content' => $source,
            'results' => array(),
            'errors'  => $errors,
        );
    }

    private function apply( string $content, array $op ) {
        $name    = (string) $op['op'];
        $address = (string) $op['element'];
        $items   = $this->adapter->layout_items( $content );
        $path  = self::path( $items, $address );
        if ( null === $path ) {
            return sprintf( 'no element "%s" in this layout.%s', $address, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? ' Read it again with wp_get_page_layout.' : '' );
        }
        $item   = $path[ count( $path ) - 1 ];
        $type   = $item['tag'];
        $expect = isset( $op['expect'] ) && is_string( $op['expect'] ) ? $op['expect'] : '';
        if ( '' !== $expect && $expect !== $type ) {
            return sprintf( 'element "%s" is a %s, not the expected %s.', $address, $type, $expect );
        }
        foreach ( $path as $depth => $holder ) {
            if ( Shortcode_Tree::TEXT === $holder['tag'] ) {
                continue;
            }
            $refusal = $this->adapter->element_refusal( $holder['tag'] ) ?? $this->adapter->element_access_refusal( $holder['tag'] ) ?? $this->adapter->layout_refusal( $holder, $holder === $item ? 'edit' : 'inside' );
            if ( null !== $refusal ) {
                $inside = $holder === $item ? '' : sprintf( ' is inside a %s, which', $holder['tag'] );
                return sprintf( 'element "%s" (%s)%s: %s', $address, $type, $inside, $refusal );
            }
            if ( $holder !== $item && $this->adapter->writes_code( $holder['tag'] ) ) {
                $owner = implode( '.', array_slice( explode( '.', $address ), 0, $depth + 1 ) );
                return sprintf( 'element "%s" (%s) is the code of the %s that holds it; edit element "%s" instead.', $address, $type, $holder['tag'], $owner );
            }
        }
        $fields = Shortcode_Tree::TEXT === $type ? array() : $this->adapter->element_fields( $type );
        if ( null === $fields ) {
            return sprintf( '%s has no %s element we know the fields of, so "%s" cannot be edited.', $this->adapter->label(), $type, $address );
        }
        $fields = array_values( $fields );
        if ( 'replace_text' === $name ) {
            $op = $this->replacement( $item, $op, $address, $fields );
            if ( is_string( $op ) ) {
                return $op;
            }
        }
        $applied = Shortcode_Tree::TEXT === $type ? $this->text_item( $content, $item, $name, $op, $address ) : $this->element_edit( $content, $item, $op, $address, $fields );
        if ( 'replace_text' === $name && is_array( $applied ) ) {
            list( $at, , $length ) = $applied['splice'];
            $stored = substr( $applied['content'], $at, $length );
            if ( self::CONTENT === $op['field'] && '' !== trim( $stored ) && ( self::find( $this->adapter->layout_items( $applied['content'] ), $address )['content'] ?? null ) !== $stored ) {
                return sprintf( 'the replacement would change where an element of the layout ends, so "%s" was not changed.', $address );
            }
            $applied['result'] += Text_Replacement::result( (string) $applied['result']['before'], (string) $applied['result']['after'], $op['search'], $op['replace'] );
        }
        return $applied;
    }

    private function replacement( array $item, array $op, string $address, array $fields ) {
        $args = Text_Replacement::arguments( $op );
        if ( is_string( $args ) ) {
            return $args;
        }
        $type  = $item['tag'];
        $where = sprintf( 'element "%s"', $address );
        $texts = $this->texts( $item, $fields );
        $field = isset( $op['field'] ) && is_string( $op['field'] ) ? $op['field'] : '';
        if ( '' === $field ) {
            if ( array() === $texts ) {
                return sprintf( 'element "%s" (%s) has no text field.', $address, $type );
            }
            $holder = Text_Replacement::holder( $texts, $args['search'], $where );
            if ( is_string( $holder ) ) {
                return $holder;
            }
            $field = $holder['field'];
        }
        if ( ! isset( $texts[ $field ] ) ) {
            return self::field_problem( $type, $field, self::field_spec( $fields, $field ), self::TEXT_KINDS, 'replace_text' ) ?? sprintf( 'element "%s" (%s) holds no text in "%s".', $address, $type, $field );
        }
        if ( self::CONTENT === $field && ! $this->adapter->writes_code( $type ) ) {
            if ( false !== strpbrk( $args['search'], '[]' ) && false !== strpbrk( $args['replace'], '[]' ) ) {
                return '`search` and `replace` both hold a square bracket. A bracket is written here as text (&#91;), so a shortcode replaced this way would stop working; send only the part of it that changes, without its brackets.';
            }
            $args['replace'] = $this->adapter->encode_content( $type, $args['replace'] );
        }
        $replaced = Text_Replacement::replaced( $texts[ $field ], $args, $field, $where );
        if ( is_string( $replaced ) ) {
            return $replaced;
        }
        return array_merge(
            $op,
            array(
                'field'   => $field,
                'replace' => $args['replace'],
                'value'   => $replaced['value'],
            )
        );
    }

    private function texts( array $item, array $fields ): array {
        if ( Shortcode_Tree::TEXT === $item['tag'] ) {
            return array( self::CONTENT => (string) $item['content'] );
        }
        $decoded = $this->adapter->decoded_atts( $item['tag'], $item['atts'] );
        $texts   = array();
        foreach ( $fields as $spec ) {
            $name = (string) ( $spec['name'] ?? '' );
            if ( self::CONTENT !== $name && in_array( $spec['kind'] ?? '', self::TEXT_KINDS, true ) ) {
                $texts[ $name ] = isset( $decoded[ $name ] ) && is_string( $decoded[ $name ] ) ? $decoded[ $name ] : '';
            }
        }
        $enclosed = self::field_spec( $fields, self::CONTENT );
        if ( null !== $item['content'] && ( $this->adapter->writes_code( $item['tag'] ) || in_array( $enclosed['kind'] ?? '', self::TEXT_KINDS, true ) ) ) {
            $texts[ self::CONTENT ] = $this->adapter->decoded_content( $item['tag'], $item['content'] );
        }
        return $texts;
    }

    private function element_edit( string $content, array $item, array $op, string $address, array $fields ) {
        $name = (string) $op['op'];
        $type = $item['tag'];
        if ( in_array( $name, array( 'set_text', 'replace_text' ), true ) && self::CONTENT === $this->text_field( $op, $type ) ) {
            return $this->enclosed( $content, $item, $op, $address );
        }
        $changes = $this->attribute_changes( $name, $op, $item, $fields );
        if ( is_string( $changes ) ) {
            return $changes;
        }
        $edited = array_merge( $item, array( 'atts' => array_filter( array_replace( $item['atts'], $changes ), 'is_string' ) ) );
        foreach ( array_keys( $changes ) as $attribute ) {
            $refusal = $this->adapter->field_refusal( $edited, (string) $attribute );
            if ( null !== $refusal ) {
                return sprintf( 'element "%s" (%s): %s', $address, $type, $refusal );
            }
        }
        foreach ( $changes as $stored ) {
            if ( null !== $stored && false !== strpos( $stored, '\\' ) ) {
                return sprintf( 'a value for "%s" holds a backslash, which WordPress removes from shortcode attributes when it reads the page; send it without one.', $address );
            }
            if ( null !== $stored && ! self::safe_value( $stored ) ) {
                return sprintf( 'a value for "%s" could not be encoded safely for %s.', $address, $this->adapter->label() );
            }
        }
        $written = self::set_attributes( $item['atts_raw'], $changes );
        $next    = substr_replace( $content, $written, $item['atts_at'], strlen( $item['atts_raw'] ) );
        $after = self::find( $this->adapter->layout_items( $next ), $address );
        if ( null === $after ) {
            return sprintf( 'the value would change which elements the layout holds, so "%s" was not changed.', $address );
        }
        foreach ( $changes as $attribute => $stored ) {
            $read = $after['atts'][ $attribute ] ?? null;
            if ( null !== $stored && $read !== $stored ) {
                $why = false !== strpos( $stored, '<' ) ? ' A "<" that does not open a closed HTML tag empties a shortcode attribute; write &lt; instead.' : '';
                return sprintf( 'WordPress would read field "%s" of "%s" back as "%s", not as sent, so it was not changed.%s', $attribute, $address, (string) $read, $why );
            }
        }
        $result            = self::result( $name, $address, $type, self::written_fields( $name, $changes ), $this->views( $item, $name, $changes ), $this->views( $after, $name, $changes ), $written !== $item['atts_raw'] );
        $result['written'] = array_map( 'strval', array_keys( $changes ) );
        return array(
            'content' => $next,
            'result'  => $result,
            'splice'  => array( $item['atts_at'], strlen( $item['atts_raw'] ), strlen( $written ) ),
        );
    }

    private function text_item( string $content, array $item, string $name, array $op, string $address ) {
        if ( ! in_array( $name, array( 'set_text', 'replace_text' ), true ) ) {
            return sprintf( '"%s" is text between elements; only %s.', $address, in_array( 'replace_text', $this->adapter->ops(), true ) ? 'set_text and replace_text change it' : 'set_text changes it' );
        }
        $text   = (string) $item['content'];
        $lead   = 0;
        $length = strlen( $text );
        if ( 'set_text' === $name ) {
            $lead   = $length - strlen( ltrim( $text ) );
            $length = strlen( trim( $text ) );
        }
        $at  = $item['start'] + $lead;
        $own = substr( $content, $at, $length );
        if ( $own !== substr( $this->adapter->masked( $content ), $at, $length ) ) {
            return sprintf( 'the text of "%s" runs into the builder\'s own wrapper, so it is not edited here.', $address );
        }
        $value = $this->html_value( $op );
        if ( is_array( $value ) ) {
            return $value['error'];
        }
        $stored = 'replace_text' === $name ? $value : $this->adapter->encode_content( Shortcode_Tree::TEXT, $value );
        $next   = substr_replace( $content, $stored, $at, $length );
        return array(
            'content' => $next,
            'result'  => self::result( $name, $address, Shortcode_Tree::TEXT, self::CONTENT, $own, $stored, $stored !== $own ),
            'splice'  => array( $at, $length, strlen( $stored ) ),
        );
    }

    private function enclosed( string $content, array $item, array $op, string $address ) {
        $code = $this->adapter->writes_code( $item['tag'] );
        if ( $code && ! $this->unfiltered ) {
            return sprintf( 'element "%s" (%s) holds code (HTML or script), which only an account that may post unfiltered HTML can change.', $address, $item['tag'] );
        }
        if ( null === $item['content'] || $item['content_at'] < 0 ) {
            return sprintf( 'element "%s" (%s) has no enclosed content to write; give `field`.', $address, $item['tag'] );
        }
        foreach ( $this->adapter->layout_items( (string) $item['content'] ) as $child ) {
            if ( Shortcode_Tree::TEXT !== $child['tag'] ) {
                return sprintf( 'element "%s" (%s) holds other elements; edit those by their own addresses.', $address, $item['tag'] );
            }
        }
        if ( substr( $content, $item['content_at'], strlen( $item['content'] ) ) !== $item['content'] ) {
            return sprintf( 'the content of "%s" runs into the builder\'s own wrapper, so it is not edited here.', $address );
        }
        $refusal = $this->adapter->field_refusal( $item, self::CONTENT );
        if ( null !== $refusal ) {
            return sprintf( 'element "%s" (%s): %s', $address, $item['tag'], $refusal );
        }
        $value = $this->html_value( $op );
        if ( is_array( $value ) ) {
            return $value['error'];
        }
        $name   = (string) $op['op'];
        $stored = 'replace_text' === $name && ! $code ? $value : $this->adapter->encode_content( $item['tag'], $value );
        $next   = substr_replace( $content, $stored, $item['content_at'], strlen( $item['content'] ) );
        $after  = self::find( $this->adapter->layout_items( $next ), $address );
        if ( null === $after ) {
            return sprintf( 'the value would change which elements the layout holds, so "%s" was not changed.', $address );
        }
        return array(
            'content' => $next,
            'result'  => self::result( $name, $address, $item['tag'], self::CONTENT, self::value( $this->adapter, $item, $name, self::CONTENT ), self::value( $this->adapter, $after, $name, self::CONTENT ), $stored !== $item['content'] ),
            'splice'  => array( $item['content_at'], strlen( $item['content'] ), strlen( $stored ) ),
        );
    }

    private function text_field( array $op, string $type ): string {
        if ( isset( $op['field'] ) && is_string( $op['field'] ) && '' !== $op['field'] ) {
            return $op['field'];
        }
        return $this->adapter->element_roles( $type )['text'] ?? '';
    }

    private function attribute_changes( string $name, array $op, array $item, array $fields ) {
        $type    = $item['tag'];
        $roles   = $this->adapter->element_roles( $type );
        $decoded = $this->adapter->decoded_atts( $type, $item['atts'] );
        if ( 'set_fields' === $name ) {
            return $this->field_changes( $op, $fields, $type );
        }
        $role  = array(
            'set_text'     => 'text',
            'replace_text' => 'text',
            'set_link'     => 'link',
            'set_image'    => 'image',
        )[ $name ];
        $kinds = 'text' === $role ? self::TEXT_KINDS : array( $role );
        $field = isset( $op['field'] ) && is_string( $op['field'] ) && '' !== $op['field'] ? $op['field'] : ( $roles[ $role ] ?? '' );
        if ( '' === $field ) {
            return sprintf( '%s elements have no %s field; give `field`%s.', $type, $role, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' ) ? sprintf( ' (see wp_list_layout_elements with type "%s")', $type ) : '' );
        }
        $spec    = self::field_spec( $fields, $field );
        $problem = self::field_problem( $type, $field, $spec, $kinds, $name );
        if ( null === $spec || null !== $problem ) {
            return (string) $problem;
        }

        if ( 'text' === $role ) {
            $value = $this->html_value( $op );
            if ( is_array( $value ) ) {
                return $value['error'];
            }
            $refusal = $this->adapter->value_refusal( $type, $field, $value );
            return null !== $refusal ? sprintf( 'field "%s" %s.', $field, $refusal ) : array( $field => $this->adapter->encode_attribute( $type, $field, $spec, $value ) );
        }
        if ( 'set_link' === $name ) {
            if ( ! isset( $op['url'] ) || ! is_string( $op['url'] ) ) {
                return 'set_link needs `url`, a string ("" removes the link).';
            }
            $asked = trim( $op['url'] );
            $url   = '' === $asked ? '' : esc_url_raw( $asked, wp_allowed_protocols() );
            if ( '' !== $asked && '' === $url ) {
                return sprintf( '"%s" is not a URL WordPress accepts.', $asked );
            }
            $new_tab  = isset( $op['new_tab'] ) ? (bool) $op['new_tab'] : null;
            $nofollow = isset( $op['nofollow'] ) ? (bool) $op['nofollow'] : null;
            return $this->adapter->link_attributes( $type, $field, $spec, $decoded, $url, $new_tab, $nofollow, $fields );
        }
        $id = isset( $op['attachment_id'] ) && is_numeric( $op['attachment_id'] ) ? (int) $op['attachment_id'] : 0;
        if ( $id <= 0 ) {
            return 'set_image needs `attachment_id`, the ID of an image in the media library' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_list_media' ) ? ' (wp_list_media, or upload one first).' : ' (upload one first if it is not there).' );
        }
        $media = ( $this->media )( $id );
        if ( null === $media ) {
            return sprintf( 'attachment %d is not an image in the media library that this account can use.', $id );
        }
        return $this->adapter->image_attributes( $type, $field, $spec, $media );
    }

    private static function field_problem( string $type, string $field, ?array $spec, array $kinds, string $name ): ?string {
        if ( null === $spec ) {
            return sprintf( '%s elements have no field "%s"%s.', $type, $field, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' ) ? sprintf( ' (see wp_list_layout_elements with type "%s")', $type ) : '' );
        }
        if ( ! in_array( $spec['kind'] ?? '', $kinds, true ) ) {
            return sprintf( 'field "%s" holds %s, which %s does not write.', $field, (string) ( $spec['kind'] ?? 'other' ), $name );
        }
        return null;
    }

    private function field_changes( array $op, array $fields, string $type ) {
        if ( ! isset( $op['fields'] ) || ! is_array( $op['fields'] ) || array() === $op['fields'] ) {
            return 'set_fields needs `fields`, an object of field name to value.';
        }
        $changes  = array();
        $problems = array();
        foreach ( $op['fields'] as $field => $value ) {
            $field = (string) $field;
            $spec  = self::field_spec( $fields, $field );
            if ( null === $spec || self::CONTENT === $field ) {
                $problems[] = null === $spec ? sprintf( '%s elements have no field "%s"', $type, $field ) : 'field "content" is the enclosed content; use set_text';
                continue;
            }
            $checked = $this->field_value( $type, $field, $spec, $value );
            if ( is_array( $checked ) ) {
                $problems[] = sprintf( 'field "%s" %s', $field, $checked['error'] );
                continue;
            }
            $changes[ $field ] = $checked;
        }
        if ( array() !== $problems ) {
            return implode( '; ', $problems ) . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' ) ? sprintf( ' (see wp_list_layout_elements with type "%s")', $type ) : '' ) . '.';
        }
        return $changes;
    }

    private function field_value( string $type, string $field, array $spec, $value ) {
        $kind = (string) ( $spec['kind'] ?? 'other' );
        if ( ! in_array( $kind, $this->adapter->field_kinds(), true ) || ( 'boolean' === $kind && ! isset( $spec['on_value'] ) ) ) {
            $hint = array(
                'link'  => '; use set_link',
                'image' => '; use set_image',
                'html'  => '; use set_text with this field',
            );
            return array( 'error' => sprintf( 'holds %s, which set_fields does not write%s', $kind, $hint[ $kind ] ?? '' ) );
        }
        if ( 'boolean' === $kind ) {
            if ( ! is_bool( $value ) ) {
                return array( 'error' => 'must be true or false' );
            }
            $default = $spec['default'] ?? '';
            if ( $value ) {
                return (string) $spec['on_value'];
            }
            if ( isset( $spec['off_value'] ) && is_scalar( $spec['off_value'] ) ) {
                return (string) $spec['off_value'] === (string) $default ? null : (string) $spec['off_value'];
            }
            return is_scalar( $default ) && '' !== (string) $default ? '' : null;
        }
        if ( ! empty( $spec['multiple'] ) ) {
            $items = $this->list_value( $spec, $value );
            return is_array( $items ) ? $items : ( '' === $items ? null : $this->adapter->encode_attribute( $type, $field, $spec, $items ) );
        }
        if ( ! is_scalar( $value ) || is_bool( $value ) ) {
            return array( 'error' => 'must be a string or a number' );
        }
        $value = (string) $value;
        if ( '' === $value && 'text' !== $kind ) {
            return null;
        }
        if ( 'select' === $kind ) {
            $refusal = self::option_problem( $spec, $value );
            if ( null !== $refusal ) {
                return array( 'error' => $refusal );
            }
        } elseif ( 'number' === $kind ) {
            $units = isset( $spec['units'] ) && is_array( $spec['units'] ) ? array_map( 'strval', $spec['units'] ) : array();
            if ( array() !== $units ) {
                $pattern = '/^\d*\.?\d+(?:' . implode( '|', array_map( 'preg_quote', $units, array_fill( 0, count( $units ), '/' ) ) ) . ')?$/';
                if ( 1 !== preg_match( $pattern, $value ) || ! is_finite( (float) $value ) ) {
                    return array( 'error' => sprintf( 'must be a finite number, optionally with a unit: %s', implode( ', ', $units ) ) );
                }
            } elseif ( ! is_numeric( $value ) || ! is_finite( (float) $value ) ) {
                return array( 'error' => 'must be a finite number' );
            }
        } elseif ( 'color' === $kind ) {
            if ( 1 !== preg_match( '/^(?:#[0-9a-fA-F]{3,8}|rgba?\([0-9.,%\s]+\)|hsla?\([0-9.,%\s]+\))$/', $value ) ) {
                return array( 'error' => 'must be a colour such as #1a2b3c, or "" to clear it' );
            }
        } elseif ( in_array( $kind, array( 'size', 'spacing' ), true ) ) {
            if ( 1 !== preg_match( '/^[\w.%#\s,()+-]+$/', $value ) ) {
                return array( 'error' => 'must be a size such as 40px, 50% or "0px 10px", or "" to clear it' );
            }
        } else {
            $checked = $this->html_value( array( 'value' => $value ) );
            if ( is_array( $checked ) ) {
                return array( 'error' => lcfirst( $checked['error'] ) );
            }
            $value = $checked;
        }
        $refusal = $this->adapter->value_refusal( $type, $field, $value );
        return null !== $refusal ? array( 'error' => $refusal ) : $this->adapter->encode_attribute( $type, $field, $spec, $value );
    }

    private static function option_problem( array $spec, string $value ): ?string {
        $options = isset( $spec['options'] ) && is_array( $spec['options'] ) ? array_map( 'strval', $spec['options'] ) : array();
        if ( array() !== $options ) {
            return in_array( $value, $options, true ) ? null : sprintf( 'must be one of: %s', implode( ', ', array_map( array( __CLASS__, 'quoted' ), $options ) ) );
        }
        return 1 === preg_match( '/^[\w-]+$/', $value ) ? null : 'has no list of allowed values here, so it takes only a plain value of letters, digits, - and _';
    }

    private function list_value( array $spec, $value ) {
        $is_gallery = 'gallery' === ( $spec['kind'] ?? '' );
        $items      = is_string( $value ) ? preg_split( '/\s*,\s*/', trim( $value ), -1, PREG_SPLIT_NO_EMPTY ) : ( is_int( $value ) ? array( $value ) : $value );
        if ( ! is_array( $items ) ) {
            return array( 'error' => $is_gallery ? 'must be a list of image attachment IDs' : 'must be a list of values' );
        }
        $stored = array();
        foreach ( $items as $item ) {
            if ( ! is_int( $item ) && ! is_string( $item ) ) {
                return array( 'error' => $is_gallery ? 'must be a list of image attachment IDs' : 'must be a list of values' );
            }
            $item = (string) $item;
            if ( $is_gallery && ( ! ctype_digit( $item ) || null === ( $this->media )( (int) $item ) ) ) {
                return array( 'error' => sprintf( 'lists %s, which is not an image in the media library that this account can use', self::quoted( $item ) ) );
            }
            $refusal = $is_gallery ? null : self::option_problem( $spec, $item );
            if ( null !== $refusal ) {
                return array( 'error' => $refusal );
            }
            $stored[] = $item;
        }
        if ( $is_gallery && array() === $stored ) {
            return array( 'error' => 'needs at least one image; to show none, remove the element' );
        }
        if ( array() === $stored && '' !== (string) ( $spec['default'] ?? '' ) ) {
            return array( 'error' => sprintf( 'needs at least one value, because the builder shows its default (%s) for none; to show none, remove the element', $spec['default'] ) );
        }
        return implode( ',', $stored );
    }

    private function html_value( array $op ) {
        if ( ! isset( $op['value'] ) || ! is_string( $op['value'] ) ) {
            return array( 'error' => 'set_text needs `value`, a string.' );
        }
        $value = $op['value'];
        if ( $this->unfiltered ) {
            return $value;
        }
        $clean = (string) ( $this->kses )( $value );
        if ( ! self::same_text( $clean, $value ) ) {
            return array( 'error' => 'Holds HTML this account cannot save (it may not post unfiltered HTML), so WordPress would cut part of it. Send it without scripts, styles, iframes or event attributes.' );
        }
        return $clean;
    }

    public static function same_text( string $clean, string $original ): bool {
        return html_entity_decode( $clean, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) === html_entity_decode( $original, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    }

    public static function set_attributes( string $raw, array $changes ): string {
        preg_match_all( get_shortcode_atts_regex(), $raw, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
        $spans = array();
        foreach ( $matches as $match ) {
            foreach ( array( 1, 3, 5 ) as $group ) {
                if ( isset( $match[ $group ] ) && -1 !== $match[ $group ][1] && '' !== $match[ $group ][0] ) {
                    $spans[] = array( strtolower( $match[ $group ][0] ), $match[ $group ][0], $match[0][1], strlen( rtrim( $match[0][0] ) ) );
                    break;
                }
            }
        }
        foreach ( array_reverse( $spans ) as $span ) {
            list( $key, $name, $at, $length ) = $span;
            if ( ! array_key_exists( $key, $changes ) ) {
                continue;
            }
            $stored = $changes[ $key ];
            if ( null === $stored ) {
                $from = $at;
                while ( $from > 0 && ctype_space( $raw[ $from - 1 ] ) ) {
                    --$from;
                }
                $raw = substr_replace( $raw, '', $from, $at + $length - $from );
                continue;
            }
            $raw = substr_replace( $raw, $name . '="' . $stored . '"', $at, $length );
        }
        $present = array_unique( array_column( $spans, 0 ) );
        foreach ( $changes as $key => $stored ) {
            if ( null === $stored || in_array( strtolower( (string) $key ), $present, true ) ) {
                continue;
            }
            $trimmed = rtrim( $raw );
            $raw     = $trimmed . ' ' . $key . '="' . $stored . '"' . substr( $raw, strlen( $trimmed ) );
        }
        return $raw;
    }

    private static function safe_value( string $stored ): bool {
        return false === strpbrk( $stored, '"[]' );
    }

    private static function written_fields( string $name, array $changes ): string {
        if ( 'set_fields' === $name ) {
            return implode( ', ', array_map( 'strval', array_keys( $changes ) ) );
        }
        $keys = array_keys( $changes );
        return (string) reset( $keys );
    }

    private function views( array $item, string $name, array $changes ) {
        if ( 'set_fields' === $name ) {
            $views = array();
            foreach ( array_keys( $changes ) as $field ) {
                $views[ $field ] = self::value( $this->adapter, $item, $name, (string) $field );
            }
            return $views;
        }
        return self::value( $this->adapter, $item, $name, self::written_fields( $name, $changes ) );
    }

    private static function result( string $op, string $address, string $type, string $field, $before, $after, bool $changed ): array {
        return array(
            'op'      => $op,
            'element' => $address,
            'type'    => $type,
            'field'   => $field,
            'before'  => $before,
            'after'   => $after,
            'changed' => $changed,
        );
    }

    private static function field_spec( array $fields, string $name ): ?array {
        foreach ( $fields as $spec ) {
            $devices = isset( $spec['devices'] ) && is_array( $spec['devices'] ) ? $spec['devices'] : array();
            if ( ( $spec['name'] ?? '' ) === $name || in_array( $name, $devices, true ) ) {
                return $spec;
            }
        }
        return null;
    }

    private static function quoted( string $value ): string {
        return '"' . $value . '"';
    }
}
