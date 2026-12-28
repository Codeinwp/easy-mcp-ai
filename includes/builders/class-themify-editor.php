<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Themify_Editor {

    const SET_OPS = array( 'set_text', 'set_link', 'set_image', 'set_fields', 'replace_text' );

    const STRUCTURE_OPS = array( 'insert', 'remove', 'move', 'duplicate' );

    const MAX_OPS = 50;

    const MAX_CREATED = 100;

    const MAX_COLUMNS = 6;

    const TEXT_KINDS = array( 'text', 'html' );

    const STRUCTURE = array( 'row', 'subrow', 'column' );

    const ITEM = 'N';

    const DYNAMIC_KEY = '__dc__';

    const COLUMN_CLASSES = array(
        1 => 'col-full',
        2 => 'col4-2',
        3 => 'col3-1',
        4 => 'col4-1',
        5 => 'col5-1',
        6 => 'col6-1',
    );

    const LINK_TARGETS = array(
        'image'        => array( 'link_image' => 'param_image' ),
        'buttons'      => array( 'content_button.N.link' => 'content_button.N.link_options' ),
        'icon'         => array( 'content_icon.N.link' => 'content_icon.N.link_options' ),
        'feature'      => array( 'link_feature' => 'link_options' ),
        'link-block'   => array( 'link' => 'link_options' ),
        'service-menu' => array( 'link_service_menu' => 'link_options' ),
    );

    const EVENT_HANDLER = '/^(?:.*:)?on[^:]*\z/';

    const NOFOLLOW = array(
        'buttons'    => 'nofollow_link',
        'link-block' => 'nofollow_link',
    );

    private $fields_of;

    private $holds_code;

    private $media;

    private $new_id;

    private $unfiltered;

    private $scripts;

    private $kses;

    private $refs = array();

    private $taken = array();

    private $created = 0;

    public function __construct( array $builder, bool $unfiltered, bool $scripts ) {
        $this->fields_of  = $builder['fields_of'];
        $this->holds_code = $builder['holds_code'];
        $this->media      = $builder['media'];
        $this->new_id     = $builder['new_id'];
        $this->kses       = $builder['kses'];
        $this->unfiltered = $unfiltered;
        $this->scripts    = $scripts;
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
        $this->refs    = array();
        $this->created = 0;
        $this->taken   = array_fill_keys( array_column( Themify_Tree::entries( $data ), 'id' ), true );
        $next          = $data;
        $results       = array();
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
        $name = self::text_arg( $op, 'op' );
        $ops  = array_merge( self::SET_OPS, self::STRUCTURE_OPS );
        if ( ! in_array( $name, $ops, true ) ) {
            return sprintf( '%s is not available for Themify Builder layouts; they take %s.', '' === $name ? 'an operation without `op`' : $name, implode( ', ', $ops ) );
        }
        foreach ( array( 'list', 'item' ) as $selector ) {
            if ( '' !== self::text_arg( $op, $selector ) ) {
                return sprintf( '`%s` names an Elementor list of items; an item of a Themify module is part of the field name, such as "content_button.0.label".', $selector );
            }
        }
        if ( 'insert' === $name ) {
            return $this->insert( $data, $op );
        }
        $entry = $this->entry( $data, $op, 'element' );
        if ( is_string( $entry ) ) {
            return $entry;
        }
        $expect = self::text_arg( $op, 'expect' );
        if ( '' !== $expect && $expect !== $entry['type'] ) {
            return sprintf( 'element %s is a %s, not the %s the call expects.', $entry['id'], $entry['type'], $expect );
        }
        switch ( $name ) {
            case 'remove':
                return $this->remove( $data, $entry );
            case 'move':
                return $this->move( $data, $op, $entry );
            case 'duplicate':
                return $this->duplicate( $data, $op, $entry );
        }
        return $this->set( $name, $data, $op, $entry );
    }

    private function set( string $name, array $data, array $op, array $entry ) {
        $fields = $this->fields( $entry['type'] );
        if ( is_string( $fields ) ) {
            return sprintf( 'element %s cannot be edited here: %s', $entry['id'], $fields );
        }
        $element  = (array) Themify_Tree::value( $data, $entry['path'] );
        $settings = self::settings( $element );
        $writes   = $this->writes( $name, $op, $fields, $settings, $entry );
        if ( is_string( $writes ) ) {
            return $writes;
        }
        $before = array();
        $after  = array();
        foreach ( $writes as $field => $value ) {
            $path             = self::path( (string) $field );
            $before[ $field ] = Themify_Tree::value( $settings, $path );
            $settings         = self::with( $settings, $path, $value );
            $after[ $field ]  = Themify_Tree::value( $settings, $path );
        }
        $single = 1 === count( $writes );
        $field  = (string) array_key_first( $writes );
        $result = array(
            'op'      => $name,
            'element' => $entry['id'],
            'type'    => $entry['type'],
            'field'   => $single ? $field : implode( ', ', array_keys( $writes ) ),
            'before'  => $single ? $before[ $field ] : $before,
            'after'   => $single ? $after[ $field ] : $after,
            'changed' => $before !== $after,
        );
        if ( 'replace_text' === $name ) {
            $result += Text_Replacement::result( (string) $before[ $field ], (string) $after[ $field ], (string) $op['search'], (string) $op['replace'] );
        }
        $element['mod_settings'] = $settings;
        return array(
            'data'   => Themify_Tree::put( $data, $entry['path'], $element ),
            'result' => $result,
        );
    }

    private function fields( string $type ) {
        if ( in_array( $type, self::STRUCTURE, true ) ) {
            return sprintf( 'a %s holds no content of its own; edit the modules in it, and its style in Themify\'s editor.', $type );
        }
        if ( ( $this->holds_code )( $type ) ) {
            return sprintf( 'a %s module holds code or blocks, which are changed in Themify\'s editor.', $type );
        }
        return ( $this->fields_of )( $type ) ?? sprintf( 'Themify Builder has no module "%s" on this site%s.', $type, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' ) ? '; wp_list_layout_elements lists them' : '' );
    }

    private function writes( string $name, array $op, array $fields, array $settings, array $entry ) {
        switch ( $name ) {
            case 'set_text':
                $field = $this->field( $op, $fields, $settings, self::TEXT_KINDS, $entry, 'text' );
                if ( is_string( $field ) ) {
                    return $field;
                }
                if ( ! isset( $op['value'] ) || ! is_string( $op['value'] ) ) {
                    return 'set_text needs `value`, a string.';
                }
                return $this->checked( array( $field['name'] => $op['value'] ), $fields, $settings );

            case 'set_link':
                return $this->link_writes( $op, $fields, $settings, $entry );

            case 'set_image':
                $field = $this->field( $op, $fields, $settings, array( 'image' ), $entry, 'image' );
                if ( is_string( $field ) ) {
                    return $field;
                }
                if ( ! isset( $op['attachment_id'] ) ) {
                    return 'set_image needs `attachment_id`, the ID of an image in the media library.';
                }
                return $this->checked( array( $field['name'] => $op['attachment_id'] ), $fields, $settings );

            case 'replace_text':
                return $this->replace_writes( $op, $fields, $settings, $entry );
        }
        if ( empty( $op['fields'] ) || ! is_array( $op['fields'] ) ) {
            return 'set_fields needs `fields`, an object of field name to value.';
        }
        return $this->checked( $op['fields'], $fields, $settings );
    }

    private function link_writes( array $op, array $fields, array $settings, array $entry ) {
        $field = $this->field( $op, $fields, $settings, array( 'link' ), $entry, 'link' );
        if ( is_string( $field ) ) {
            return $field;
        }
        if ( ! isset( $op['url'] ) || ! is_string( $op['url'] ) ) {
            return 'set_link needs `url`, a string ("" removes the link).';
        }
        $writes = $this->checked( array( $field['name'] => $op['url'] ), $fields, $settings );
        if ( is_string( $writes ) ) {
            return $writes;
        }
        if ( isset( $op['new_tab'] ) ) {
            $target = self::LINK_TARGETS[ $entry['type'] ][ self::pattern( $field['name'] ) ] ?? null;
            if ( null === $target ) {
                return sprintf( 'the link "%s" of a %s module has no new-tab setting; leave `new_tab` out.', $field['name'], $entry['type'] );
            }
            $writes[ self::at_item( $target, $field['name'] ) ] = rest_sanitize_boolean( $op['new_tab'] ) ? 'newtab' : 'regular';
        }
        if ( isset( $op['nofollow'] ) ) {
            $setting = self::NOFOLLOW[ $entry['type'] ] ?? null;
            if ( null === $setting ) {
                return sprintf( 'a %s module has no nofollow setting; leave `nofollow` out.', $entry['type'] );
            }
            $path = self::path( $field['name'] );
            if ( count( $path ) > 1 && max( $path[1] + 1, count( (array) ( $settings[ $path[0] ] ?? array() ) ) ) > 1 ) {
                return sprintf( 'Themify keeps one nofollow setting for all the links of element %1$s; set it for all of them with set_fields { "%2$s": "yes" }, and leave `nofollow` out.', $entry['id'], $setting );
            }
            $writes[ $setting ] = rest_sanitize_boolean( $op['nofollow'] ) ? 'yes' : '';
        }
        return $writes;
    }

    private function replace_writes( array $op, array $fields, array $settings, array $entry ) {
        $writes = Text_Replacement::writes(
            $op,
            $entry['id'],
            self::of_kinds( self::stored_fields( $fields, $settings ), self::TEXT_KINDS ),
            function () use ( $op, $fields, $settings, $entry ) {
                return $this->field( $op, $fields, $settings, self::TEXT_KINDS, $entry, 'text' );
            },
            static function ( string $name ) use ( $settings ): string {
                $stored = Themify_Tree::value( $settings, self::path( $name ) );
                return is_string( $stored ) ? $stored : '';
            },
            static function (): ?string {
                return null;
            }
        );
        return is_string( $writes ) ? $writes : $this->checked( $writes, $fields, $settings );
    }

    private function checked( array $values, array $fields, array $settings ) {
        $writes = array();
        $counts = array();
        foreach ( $values as $name => $value ) {
            $name  = (string) $name;
            $field = self::named( $fields, $name );
            if ( null === $field ) {
                return sprintf( '%s is not a field of this module%s.', $name, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' ) ? '; wp_list_layout_elements lists them (N is the position of an item, from 0)' : '' );
            }
            $path = self::path( $name );
            if ( count( $path ) > 1 ) {
                $items = $settings[ $path[0] ] ?? array();
                if ( ! is_array( $items ) || array_values( $items ) !== $items ) {
                    return sprintf( '%s is stored in an old form of Themify Builder; open the page in Themify\'s editor and save it once.', $path[0] );
                }
                $count = $counts[ $path[0] ] ?? count( $items );
                if ( $path[1] > $count ) {
                    return sprintf( '%1$s has %2$d items, so the next one is %1$s.%2$d.%3$s.', $path[0], $count, $path[2] );
                }
            }
            if ( self::is_dynamic( $settings, $path ) ) {
                return sprintf( '%s is filled from Builder Pro\'s dynamic content, so a value written here would not show; change it in Themify\'s editor.', $name );
            }
            $written = $this->value( $field, $value );
            if ( is_array( $written ) ) {
                return $written['error'];
            }
            if ( '' !== $written && self::hides_rows( $settings, $path ) ) {
                return sprintf( 'item %1$d of this module holds rows, and Themify shows an item\'s own text instead of its rows, so %2$s would hide them; edit the elements in the item.', $path[1], $name );
            }
            $writes[ $name ] = $written;
            if ( count( $path ) > 1 && '' !== $written ) {
                $counts[ $path[0] ] = max( $count, $path[1] + 1 );
            }
        }
        return $writes;
    }

    private static function hides_rows( array $settings, array $path ): bool {
        return in_array( $path[2] ?? '', array( 'text_accordion', 'text_tab' ), true )
            && ! empty( $settings[ $path[0] ][ $path[1] ][ Themify_Tree::NESTED ] )
            && in_array( Themify_Tree::value( $settings, $path ), array( null, '' ), true );
    }

    private function value( array $field, $value ) {
        $name = $field['name'];
        if ( 'image' === $field['kind'] && '' !== $value ) {
            $id    = is_int( $value ) || ( is_string( $value ) && ctype_digit( $value ) ) ? (int) $value : 0;
            $image = $id > 0 ? ( $this->media )( $id ) : null;
            return null === $image ? array( 'error' => sprintf( '%s takes the ID of an image in the media library that your account may read.', $name ) ) : $image['url'];
        }
        if ( ! is_string( $value ) ) {
            return array( 'error' => sprintf( '%s takes a string.', $name ) );
        }
        if ( '' === trim( $value ) ) {
            return '';
        }
        if ( 'select' === $field['kind'] ) {
            $options = $field['options'] ?? array();
            return in_array( $value, $options, true ) ? $value : array( 'error' => sprintf( '%s takes one of %s, or "" for the default.', $name, implode( ', ', $options ) ) );
        }
        if ( 'link' === $field['kind'] ) {
            $url = trim( $value );
            return esc_url_raw( $url, wp_allowed_protocols() ) === $url ? $url : array( 'error' => sprintf( '"%s" is not a URL WordPress would keep as it is; send a full http(s) address, a relative path, mailto: or tel:.', $url ) );
        }
        if ( null !== Themify_Tree::json( $value ) ) {
            return array( 'error' => sprintf( 'the value for %s reads as JSON, which Themify\'s save would store as a list instead of text; put another character before it.', $name ) );
        }
        if ( $this->unfiltered ) {
            return $value;
        }
        $clean = ( $this->kses )( $value );
        return Shortcode_Editor::same_text( $clean, $value ) ? $clean : array( 'error' => sprintf( 'the value for %s holds HTML your account may not save (WordPress would remove part of it); send it without that markup.', $name ) );
    }

    private function insert( array $data, array $op ) {
        $type  = self::text_arg( $op, 'element_type' );
        $kind  = in_array( $type, self::STRUCTURE, true ) ? $type : 'module';
        $place = $this->place( $data, $op, $kind );
        if ( is_string( $place ) ) {
            return $place;
        }
        $created = array();
        $built   = $this->build( $op, $type, $kind, $created );
        if ( is_string( $built ) ) {
            return $built;
        }
        $result = array(
            'op'      => 'insert',
            'element' => Themify_Tree::id( $built ),
            'type'    => $type,
            'field'   => '',
            'before'  => null,
            'after'   => self::position( $place ),
            'changed' => true,
            'created' => $created,
        );
        $ref = self::text_arg( $op, 'ref' );
        return array(
            'data'   => self::placed( $data, $place, $built ),
            'result' => $result + ( '' === $ref ? array() : array( 'ref' => $ref ) ),
        );
    }

    private function build( array $spec, string $type, string $kind, array &$created ) {
        if ( '' === $type ) {
            return '`element_type` is required: "row" (or "subrow" inside a column), or a module such as "text".';
        }
        $ref = self::text_arg( $spec, 'ref' );
        if ( isset( $this->refs[ $ref ] ) || isset( $this->taken[ $ref ] ) ) {
            return sprintf( '`ref` "%s" is already used in this layout or this call; give each new element its own.', $ref );
        }
        $id = $this->created( $created );
        if ( null === $id ) {
            return self::too_many();
        }
        if ( '' !== $ref ) {
            $this->refs[ $ref ] = $id;
        }
        if ( 'module' === $kind ) {
            $settings = $this->new_settings( $spec, $type );
            return is_string( $settings ) ? $settings : array(
                'element_id'   => $id,
                'mod_name'     => $type,
                'mod_settings' => $settings,
            );
        }
        if ( isset( $spec['fields'] ) || isset( $spec['value'] ) ) {
            return sprintf( 'a %s holds no content of its own, so it takes no `fields` or `value`; put modules in its `children`.', $type );
        }
        return 'column' === $kind ? $this->built_column( $spec, $id, $created ) : $this->built_row( $spec, $id, $type, $created );
    }

    private function built_row( array $spec, string $id, string $type, array &$created ) {
        $children = self::children_arg( $spec );
        if ( is_string( $children ) ) {
            return $children;
        }
        $types = array_unique( array_map( static function ( array $child ): string {
            return 'column' === self::text_arg( $child, 'element_type' ) ? 'column' : 'other';
        }, $children ) );
        if ( count( $types ) > 1 ) {
            return sprintf( 'the `children` of a %s are its columns, or the modules of its one column, not both.', $type );
        }
        if ( array( 'other' ) === array_values( $types ) ) {
            $children = array( array( 'children' => $children ) );
        }
        $count = max( 1, count( $children ) );
        if ( isset( $spec['columns'] ) ) {
            $columns = is_int( $spec['columns'] ) || ( is_string( $spec['columns'] ) && ctype_digit( $spec['columns'] ) ) ? (int) $spec['columns'] : 0;
            if ( array() !== $children && $columns !== $count ) {
                return sprintf( '`columns` is %d but `children` makes %d; give one of them.', $columns, $count );
            }
            $count = $columns;
        }
        if ( $count < 1 || $count > self::MAX_COLUMNS ) {
            return sprintf( 'a new %s takes 1 to %d equal columns.', $type, self::MAX_COLUMNS );
        }
        $cols     = array();
        $problems = array();
        for ( $index = 0; $index < $count; $index++ ) {
            $column = $this->build( $children[ $index ] ?? array(), 'column', 'column', $created );
            if ( is_string( $column ) ) {
                $problems[] = $column;
                continue;
            }
            $column['grid_class'] = self::COLUMN_CLASSES[ $count ];
            $cols[]               = $column;
        }
        return array() === $problems ? array(
            'element_id' => $id,
            'cols'       => $cols,
        ) : implode( '; ', array_unique( $problems ) );
    }

    private function built_column( array $spec, string $id, array &$created ) {
        $children = self::children_arg( $spec );
        if ( is_string( $children ) ) {
            return $children;
        }
        $modules  = array();
        $problems = array();
        foreach ( $children as $child ) {
            $type  = self::text_arg( $child, 'element_type' );
            $built = in_array( $type, self::STRUCTURE, true )
                ? sprintf( 'the `children` of a new column are modules, not a %s; add a subrow with an insert of its own.', $type )
                : $this->build( $child, $type, 'module', $created );
            if ( is_string( $built ) ) {
                $problems[] = $built;
                continue;
            }
            $modules[] = $built;
        }
        return array() === $problems ? array(
            'element_id' => $id,
            'modules'    => $modules,
        ) : implode( '; ', array_unique( $problems ) );
    }

    private function new_settings( array $spec, string $type ) {
        if ( isset( $spec['children'] ) || isset( $spec['columns'] ) ) {
            return sprintf( 'a %s module holds no elements, so it takes no `children` or `columns`.', $type );
        }
        $fields = $this->fields( $type );
        if ( is_string( $fields ) ) {
            return $fields;
        }
        $values = $spec['fields'] ?? array();
        if ( ! is_array( $values ) ) {
            return '`fields` must be an object of field name to value.';
        }
        if ( isset( $spec['value'] ) ) {
            $main = self::main_field( self::of_kinds( self::stored_fields( $fields, array() ), self::TEXT_KINDS ) );
            if ( null === $main ) {
                return sprintf( 'a %s module has no text field, so an insert of one takes no `value`.', $type );
            }
            if ( array_key_exists( $main['name'], $values ) ) {
                return sprintf( 'the text of the new %s is sent twice, in `value` and in `fields` as "%s"; send it once.', $type, $main['name'] );
            }
            $values[ $main['name'] ] = $spec['value'];
        }
        $writes = $this->checked( $values, $fields, array() );
        if ( is_string( $writes ) ) {
            return $writes;
        }
        $settings = array();
        foreach ( $writes as $name => $value ) {
            $settings = self::with( $settings, self::path( (string) $name ), $value );
        }
        return $settings;
    }

    private function remove( array $data, array $entry ) {
        if ( 'column' === $entry['kind'] ) {
            return self::column_refusal( $entry );
        }
        if ( array() === $entry['list'] && 1 === count( $data ) ) {
            return sprintf( 'element %s is the only row; Themify deletes a layout without rows. Insert its replacement first.', $entry['id'] );
        }
        return array(
            'data'   => self::without( $data, $entry ),
            'result' => self::result( 'remove', $entry ) + array(
                'before'  => self::position( self::place_of( $data, $entry ) ),
                'after'   => null,
                'changed' => true,
            ),
        );
    }

    private function move( array $data, array $op, array $entry ) {
        if ( 'column' === $entry['kind'] ) {
            return self::column_refusal( $entry );
        }
        if ( ! self::says_where( $op ) ) {
            return 'move needs `parent` (with an optional `index`), `after`, `before`, or `index` alone for the top level.';
        }
        $element = (array) Themify_Tree::value( $data, $entry['path'] );
        $inside  = array_column( Themify_Tree::entries( Themify_Tree::put( array(), array( 0, 'cols', 0, 'modules', 0 ), $element ) ), 'id' );
        foreach ( array( 'parent', 'after', 'before' ) as $key ) {
            if ( '' !== self::text_arg( $op, $key ) && in_array( $this->address( $op, $key ), $inside, true ) ) {
                return sprintf( 'element %s cannot be moved beside or inside itself.', $entry['id'] );
            }
        }
        $without = self::without( $data, $entry );
        $place   = $this->place( $without, $op, $entry['kind'] );
        if ( is_string( $place ) ) {
            return $place;
        }
        $before = self::position( self::place_of( $data, $entry ) );
        $after  = self::position( $place );
        $next   = self::placed( $without, $place, $element );
        return array(
            'data'   => $next,
            'result' => self::result( 'move', $entry ) + array(
                'before'  => $before,
                'after'   => $after,
                'changed' => $next !== $data,
            ),
        );
    }

    private function duplicate( array $data, array $op, array $entry ) {
        if ( 'column' === $entry['kind'] ) {
            return self::column_refusal( $entry );
        }
        $place = self::says_where( $op ) ? $this->place( $data, $op, $entry['kind'] ) : self::place_of( $data, $entry, 1 );
        if ( is_string( $place ) ) {
            return $place;
        }
        $element = (array) Themify_Tree::value( $data, $entry['path'] );
        if ( ! $this->scripts && self::holds_script( $element ) ) {
            return sprintf( 'element %s holds a button with a script, which your account may not save in Themify Builder, so it cannot be copied.', $entry['id'] );
        }
        $ref = self::text_arg( $op, 'ref' );
        if ( isset( $this->refs[ $ref ] ) || isset( $this->taken[ $ref ] ) ) {
            return sprintf( '`ref` "%s" is already used in this layout or this call; give each new element its own.', $ref );
        }
        $created = array();
        $copy    = $this->copied( $element, $created );
        if ( null === $copy ) {
            return self::too_many();
        }
        $result = self::result( 'duplicate', $entry ) + array(
            'before'  => null,
            'after'   => self::position( $place ),
            'changed' => true,
            'copy'    => Themify_Tree::id( $copy ),
            'created' => $created,
        );
        if ( '' !== $ref ) {
            $this->refs[ $ref ] = Themify_Tree::id( $copy );
            $result['ref']      = $ref;
        }
        return array(
            'data'   => self::placed( $data, $place, $copy ),
            'result' => $result,
        );
    }

    private function copied( array $element, array &$created ): ?array {
        if ( isset( $element['element_id'] ) ) {
            $id = $this->created( $created );
            if ( null === $id ) {
                return null;
            }
            $element['element_id'] = $id;
        }
        foreach ( $element as $key => $value ) {
            if ( is_array( $value ) ) {
                $element[ $key ] = $this->copied( $value, $created );
                if ( null === $element[ $key ] ) {
                    return null;
                }
            }
        }
        return $element;
    }

    public static function holds_script( array $element ): bool {
        if ( array() !== self::scripts( $element ) ) {
            return true;
        }
        foreach ( $element as $value ) {
            $value = is_string( $value ) ? Themify_Tree::json( $value ) : $value;
            if ( is_array( $value ) && self::holds_script( $value ) ) {
                return true;
            }
        }
        return false;
    }

    public static function scripts( array $button ): array {
        $attributes   = $button['custom_attrs'] ?? array();
        $attributes   = is_string( $attributes ) ? Themify_Tree::json( $attributes ) : $attributes;
        $attributes   = is_array( $attributes ) ? $attributes : array();
        $attributes[] = array(
            'name'  => $button['custom_attr_name'] ?? '',
            'value' => $button['custom_attr_value'] ?? '',
        );
        $scripts      = isset( $button['onclick'] ) && is_string( $button['onclick'] ) && '' !== $button['onclick'] ? array( '' => $button['onclick'] ) : array();
        foreach ( $attributes as $attribute ) {
            $name = is_array( $attribute ) && is_string( $attribute['name'] ?? null ) ? strtolower( trim( $attribute['name'] ) ) : '';
            if ( 1 === preg_match( self::EVENT_HANDLER, $name ) ) {
                $scripts += array( $name => is_string( $attribute['value'] ?? null ) ? $attribute['value'] : '' );
            }
        }
        ksort( $scripts );
        return $scripts;
    }

    private function created( array &$created ): ?string {
        if ( $this->created >= self::MAX_CREATED ) {
            return null;
        }
        ++$this->created;
        do {
            $id = ( $this->new_id )();
        } while ( isset( $this->taken[ $id ] ) );
        $this->taken[ $id ] = true;
        $created[]          = $id;
        return $id;
    }

    private function place( array $data, array $op, string $kind ) {
        $named = array_values( array_filter( array( 'parent', 'after', 'before' ), static function ( string $key ) use ( $op ): bool {
            return '' !== self::text_arg( $op, $key );
        } ) );
        if ( count( $named ) > 1 || ( isset( $op['index'] ) && array() !== $named && 'parent' !== $named[0] ) ) {
            return 'give one place: `parent` (with an optional `index`), `after` or `before`.';
        }
        $entry = array() === $named ? null : $this->entry( $data, $op, $named[0] );
        if ( is_string( $entry ) ) {
            return $entry;
        }
        if ( null !== $entry && 'parent' !== $named[0] ) {
            $place = self::place_of( $data, $entry, 'after' === $named[0] ? 1 : 0 );
        } else {
            $list  = null === $entry ? array() : array_merge( $entry['path'], array( 'column' === $entry['kind'] ? 'modules' : 'cols' ) );
            $count = count( (array) ( Themify_Tree::value( $data, $list ) ?? array() ) );
            $index = $op['index'] ?? $count;
            if ( ! ( is_int( $index ) || ( is_string( $index ) && ctype_digit( $index ) ) ) || (int) $index < 0 || (int) $index > $count ) {
                return sprintf( '`index` must be a whole number from 0 to %d.', $count );
            }
            $place = array(
                'list'   => $list,
                'parent' => $entry,
                'index'  => (int) $index,
            );
        }
        return self::misplaced( $data, $kind, $place ) ?? $place;
    }

    private static function misplaced( array $data, string $kind, array $place ): ?string {
        $parent = $place['parent'];
        $in     = null === $parent ? 'page' : $parent['kind'];
        if ( 'column' === $kind ) {
            return 'a column is added with its row: insert a row with `columns`, or with columns as `children`.';
        }
        if ( 'row' === $kind ) {
            $beside = 'module' === $in && Themify_Tree::NESTED === end( $place['list'] );
            return 'page' === $in || $beside ? null : 'a row goes at the top level (`index` alone) or `after` or `before` another row; inside a column, insert a "subrow".';
        }
        if ( 'column' !== $in ) {
            $why = 'subrow' === $kind ? 'the page itself takes a "row"' : 'to add it to the page, insert a "row" with it in `children`';
            return sprintf( 'a %s goes into a column (`parent`), or `after` or `before` a module; %s.', $kind, null === $parent ? $why : sprintf( '%s is a %s', $parent['id'], $parent['type'] ) );
        }
        if ( 'subrow' === $kind ) {
            foreach ( Themify_Tree::entries( $data ) as $entry ) {
                if ( $entry['id'] === $parent['parent'] && 'subrow' === $entry['kind'] ) {
                    return 'a subrow cannot go into a column of another subrow.';
                }
            }
        }
        return null;
    }

    private function entry( array $data, array $op, string $key ) {
        $address = $this->address( $op, $key );
        foreach ( '' === $address ? array() : Themify_Tree::entries( $data ) as $entry ) {
            if ( $entry['id'] === $address ) {
                return $entry;
            }
        }
        return sprintf( '`%s`: no element "%s" in this layout%s.', $key, $address, \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_page_layout' ) ? '; use an address from wp_get_page_layout' : '' );
    }

    private function address( array $op, string $key ): string {
        $value = self::text_arg( $op, $key );
        return $this->refs[ $value ] ?? $value;
    }

    private static function place_of( array $data, array $entry, int $offset = 0 ): array {
        $parent = null;
        foreach ( '' === $entry['parent'] ? array() : Themify_Tree::entries( $data ) as $candidate ) {
            if ( $candidate['id'] === $entry['parent'] ) {
                $parent = $candidate;
                break;
            }
        }
        $keys = array_keys( (array) Themify_Tree::value( $data, $entry['list'] ) );
        return array(
            'list'   => $entry['list'],
            'parent' => $parent,
            'index'  => (int) array_search( end( $entry['path'] ), $keys, true ) + $offset,
        );
    }

    private static function placed( array $data, array $place, array $element ): array {
        $list = array_values( (array) ( Themify_Tree::value( $data, $place['list'] ) ?? array() ) );
        array_splice( $list, $place['index'], 0, array( $element ) );
        return Themify_Tree::put( $data, $place['list'], $list );
    }

    private static function without( array $data, array $entry ): array {
        $list = (array) Themify_Tree::value( $data, $entry['list'] );
        unset( $list[ end( $entry['path'] ) ] );
        return Themify_Tree::put( $data, $entry['list'], array_values( $list ) );
    }

    private static function position( array $place ): array {
        return array(
            'parent' => null === $place['parent'] ? null : $place['parent']['id'],
            'index'  => $place['index'],
        );
    }

    private static function result( string $name, array $entry ): array {
        return array(
            'op'      => $name,
            'element' => $entry['id'],
            'type'    => $entry['type'],
            'field'   => '',
        );
    }

    private static function column_refusal( array $entry ): string {
        return sprintf( 'element %s is a column; a row\'s columns and their widths change together in Themify\'s editor. Move, copy or remove its modules, or the whole row %s.', $entry['id'], $entry['parent'] );
    }

    private static function too_many(): string {
        return sprintf( 'at most %d elements can be created in one call, inserted or copied, the ones inside them included.', self::MAX_CREATED );
    }

    private static function says_where( array $op ): bool {
        return isset( $op['index'] ) || '' !== self::text_arg( $op, 'parent' ) . self::text_arg( $op, 'after' ) . self::text_arg( $op, 'before' );
    }

    private static function children_arg( array $spec ) {
        $children = $spec['children'] ?? array();
        if ( ! is_array( $children ) || count( $children ) !== count( array_filter( $children, 'is_array' ) ) ) {
            return '`children` must be a list of elements, each an object with `element_type`.';
        }
        return array_values( $children );
    }

    private function field( array $op, array $fields, array $settings, array $kinds, array $entry, string $what ) {
        $name = self::text_arg( $op, 'field' );
        if ( '' !== $name ) {
            $field = self::named( $fields, $name );
            if ( null === $field ) {
                return sprintf( '%s is not a field of element %s%s.', $name, $entry['id'], \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_list_layout_elements' ) ? '; wp_list_layout_elements lists them (N is the position of an item, from 0)' : '' );
            }
            return in_array( $field['kind'], $kinds, true ) ? $field : sprintf( '%s is a %s field, not a %s field.', $name, $field['kind'], $what );
        }
        $candidates = self::of_kinds( self::stored_fields( $fields, $settings ), $kinds );
        $main       = self::main_field( $candidates );
        if ( null === $main ) {
            return sprintf( 'element %s, a %s, has no %s field.', $entry['id'], $entry['type'], $what );
        }
        $same = array_filter( array_column( $candidates, 'name' ), static function ( string $candidate ) use ( $main ): bool {
            return self::pattern( $candidate ) === self::pattern( $main['name'] );
        } );
        return count( $same ) > 1 ? sprintf( 'element %s has several %s fields; give `field`, one of %s.', $entry['id'], $what, implode( ', ', $same ) ) : $main;
    }

    private static function main_field( array $fields ): ?array {
        foreach ( $fields as $field ) {
            if ( 0 !== strpos( $field['name'], 'mod_title' ) ) {
                return $field;
            }
        }
        return $fields[0] ?? null;
    }

    private static function of_kinds( array $fields, array $kinds ): array {
        return array_values( array_filter( $fields, static function ( array $field ) use ( $kinds ): bool {
            return in_array( $field['kind'], $kinds, true );
        } ) );
    }

    private static function stored_fields( array $fields, array $settings ): array {
        $all = array();
        foreach ( $fields as $field ) {
            $path = explode( '.', $field['name'] );
            if ( 3 !== count( $path ) ) {
                $all[] = $field;
                continue;
            }
            $items = $settings[ $path[0] ] ?? array();
            for ( $index = 0; $index < max( 1, is_array( $items ) ? count( $items ) : 1 ); $index++ ) {
                $all[] = array( 'name' => self::at_item( $field['name'], $path[0] . '.' . $index . '.' ) ) + $field;
            }
        }
        return $all;
    }

    private static function named( array $fields, string $name ): ?array {
        $pattern = self::pattern( $name );
        $index = $pattern === $name && false !== strpos( $name, '.' . self::ITEM . '.' ) ? false : array_search( $pattern, array_column( $fields, 'name' ), true );
        return false === $index ? null : array( 'name' => $name ) + $fields[ $index ];
    }

    private static function pattern( string $name ): string {
        return (string) preg_replace( '/^([^.]+)\.\d{1,3}\.([^.]+)\z/', '$1.' . self::ITEM . '.$2', $name );
    }

    private static function at_item( string $pattern, string $name ): string {
        $path = explode( '.', $name );
        return str_replace( '.' . self::ITEM . '.', '.' . ( $path[1] ?? '0' ) . '.', $pattern );
    }

    private static function path( string $name ): array {
        $path = explode( '.', $name );
        return 3 === count( $path ) ? array( $path[0], (int) $path[1], $path[2] ) : array( $name );
    }

    private static function with( array $settings, array $path, string $value ): array {
        if ( '' !== $value ) {
            return Themify_Tree::put( $settings, $path, $value );
        }
        $key    = array_pop( $path );
        $holder = Themify_Tree::value( $settings, $path );
        if ( ! is_array( $holder ) || ! array_key_exists( $key, $holder ) ) {
            return $settings;
        }
        unset( $holder[ $key ] );
        return Themify_Tree::put( $settings, $path, $holder );
    }

    private static function is_dynamic( array $settings, array $path ): bool {
        $field = Themify_Tree::value( self::dynamic( $settings ), $path );
        return is_array( $field ) && isset( $field['item'] );
    }

    public static function dynamic( array $settings ): array {
        $stored = $settings[ self::DYNAMIC_KEY ] ?? array();
        return is_string( $stored ) ? (array) json_decode( $stored, true ) : (array) $stored;
    }

    public static function settings( array $element ): array {
        return isset( $element['mod_settings'] ) && is_array( $element['mod_settings'] ) ? $element['mod_settings'] : array();
    }

    private static function text_arg( array $op, string $key ): string {
        return isset( $op[ $key ] ) && is_scalar( $op[ $key ] ) && ! is_bool( $op[ $key ] ) ? trim( (string) $op[ $key ] ) : '';
    }

    private static function refused( array $data, array $errors ): array {
        return array(
            'data'    => $data,
            'results' => array(),
            'errors'  => $errors,
        );
    }
}
