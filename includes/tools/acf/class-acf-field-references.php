<?php

namespace Easy_MCP_AI\Tools\ACF;

use Easy_MCP_AI\Database_Read;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Acf_Field_References {

    const MAX_WRITES = 500;

    const MAX_SECONDS = 15;

    const PAGE = 500;

    const EXAMPLES = 10;

    const NOT_SHOWN   = 'the field group does not appear on that object, so the value may not be this field\'s';
    const AMBIGUOUS   = 'more than one field could own the value';
    const NOT_ACF     = 'the row beside the value holds something other than a field key';
    const OTHER_NAME  = 'the value has a name that is not the field\'s';
    const NOT_ALLOWED = 'you may not edit that object';
    const NOT_SAVED   = 'WordPress did not save the key';

    private $places = null;

    private $shown = array();

    private $judged = array();

    private $write;

    private $deadline;

    private $outcome = array( 'unknown_key' => 0, 'missing_key' => 0, 'left' => array(), 'examples' => array(), 'more' => false );

    public function __construct( bool $write, ?float $until = null ) {
        $this->write    = $write;
        $this->deadline = $until ?? microtime( true ) + self::MAX_SECONDS;
    }

    public function repair( array $fields ): array {
        $all = Acf_Definitions::fields();
        foreach ( $this->places() as $place ) {
            if ( ! in_array( $place['field'], $fields, true ) ) {
                continue;
            }
            $name = $all[ $place['field'] ]['name'];
            $own  = array();
            foreach ( $all as $field ) {
                if ( $field['name'] === $name ) {
                    $own[] = $field['key'];
                }
            }
            foreach ( $this->stores() as $store ) {
                $after = '0';
                do {
                    if ( microtime( true ) > $this->deadline ) {
                        $this->outcome['more'] = true;
                        return $this->outcome;
                    }
                    $rows = self::values_without_key( $store, $place['like'], $own, $after );
                    foreach ( $rows as $row ) {
                        if ( $this->is_spent() ) {
                            return $this->outcome;
                        }
                        $after = $row['row'];
                        $this->repair_row( $place, $store, $row );
                    }
                } while ( self::PAGE === count( $rows ) );
            }
        }
        return $this->outcome;
    }

    public function carry( int $field, string $old, string $new ): array {
        $keys   = array_column( Acf_Definitions::fields(), 'key' );
        $clone  = 'clone' === Acf_Definitions::fields()[ $field ]['type'];
        $shared = array() !== array_diff( array_keys( $keys, $old, true ), array( $field ) );
        foreach ( array_merge( $this->stores(), array_slice( self::tables(), -1 ) ) as $store ) {
            $after = '0';
            do {
                $rows = self::keys_with( $store, $old, $clone, $after );
                foreach ( $rows as $row ) {
                    if ( $this->is_spent() ) {
                        return $this->outcome;
                    }
                    $after  = $row['row'];
                    $stored = (string) $row['stored'];
                    if ( ( $stored !== $old && in_array( $stored, $keys, true ) ) || ( 'option' === $store['type'] && $this->page_prefix( $field, $row ) !== $store['prefix'] ) ) {
                        continue;
                    }
                    if ( substr( $stored, -strlen( $old ) ) === $old ) {
                        $key = substr( $stored, 0, -strlen( $old ) ) . $new;
                        $why = $shared ? $this->owner( $field, $store, $row ) : $this->other_name( $field, $store, $row );
                    } else {
                        $key = (string) preg_replace( '/(^|_)' . preg_quote( $old, '/' ) . '(?=_field_)/', '${1}' . $new, $stored );
                        $why = $shared ? self::AMBIGUOUS : null;
                    }
                    if ( null === $why ) {
                        $this->put( $store, $row, $key );
                    } else {
                        $this->leave( $why );
                    }
                }
            } while ( self::PAGE === count( $rows ) );
        }
        return $this->outcome;
    }

    private function other_name( int $field, array $store, array $row ): ?string {
        $name   = self::field_name( $store, $row );
        $others = false;
        foreach ( $this->places() as $place ) {
            if ( 1 === preg_match( $place['regex'], $name ) ) {
                if ( $place['field'] === $field && self::is_in_layouts( $place, $store, $row, $name ) ) {
                    return null;
                }
                $others = true;
            }
        }
        $own = '_' . Acf_Definitions::fields()[ $field ]['name'];
        return ! $others && substr( '_' . $name, -strlen( $own ) ) === $own ? null : self::OTHER_NAME;
    }

    private function page_prefix( int $field, array $row ): string {
        $prefix = '';
        $best   = array( false, 0 );
        foreach ( $this->stores() as $page ) {
            if ( 'option' !== $page['type'] || 0 !== strpos( $row['name'], $page['prefix'] ) ) {
                continue;
            }
            $is_named = false;
            foreach ( $this->places() as $place ) {
                $is_named = $is_named || $this->is_place_of( $field, $place, $page, $row );
            }
            if ( array( $is_named, strlen( $page['prefix'] ) ) > $best ) {
                $prefix = $page['prefix'];
                $best   = array( $is_named, strlen( $prefix ) );
            }
        }
        return $prefix;
    }

    private function is_new( int $field, array $store, array $row ): bool {
        $new = ! isset( $this->judged[ $field ][ $store['table'] ][ $row['row'] ] );
        $this->judged[ $field ][ $store['table'] ][ $row['row'] ] = true;
        return $new;
    }

    public function outcome(): array {
        return $this->outcome;
    }

    public static function count_of( string $key, ?float $until = null ): ?int {
        global $wpdb;
        $found = 0;
        foreach ( self::tables() as $store ) {
            if ( null !== $until && microtime( true ) > $until ) {
                return null;
            }
            $rows   = self::rows( $wpdb->prepare( "SELECT COUNT(*) AS found FROM {$store['table']} WHERE {$store['name']} LIKE %s AND ({$store['value']} = %s OR {$store['value']} LIKE %s)", self::like( '_' ) . '%', $key, self::like( 'field_' ) . '%' . self::like( '_' . $key ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table and column names are WordPress's own (tables()).
            $found += (int) $rows[0]['found'];
        }
        return $found;
    }

    public static function posts_with_key( string $key ): int {
        global $wpdb;
        $rows = self::rows( $wpdb->prepare( "SELECT COUNT(*) AS found FROM {$wpdb->posts} WHERE post_content LIKE %s AND post_type NOT IN ('acf-field', 'acf-field-group', 'revision')", '%' . $wpdb->esc_like( '"' . $key . '"' ) . '%' ) );
        return (int) $rows[0]['found'];
    }

    private function is_spent(): bool {
        $done = $this->outcome['unknown_key'] + $this->outcome['missing_key'];
        if ( ( $this->write && $done >= self::MAX_WRITES ) || microtime( true ) > $this->deadline ) {
            $this->outcome['more'] = true;
        }
        return $this->outcome['more'];
    }

    private function leave( string $why ): void {
        if ( '' !== $why ) {
            $this->outcome['left'][ $why ] = ( $this->outcome['left'][ $why ] ?? 0 ) + 1;
        }
    }

    private function repair_row( array $place, array $store, array $row ): void {
        if ( 1 !== preg_match( $place['regex'], self::field_name( $store, $row ) ) || self::is_cloned_key( (string) $row['stored'] ) || ! $this->is_new( $place['field'], $store, $row ) ) {
            return;
        }
        if ( '' !== (string) $row['stored'] && 1 !== preg_match( '/^field_\S+\z/', (string) $row['stored'] ) ) {
            $this->leave( self::NOT_ACF );
            return;
        }
        $why = $this->owner( $place['field'], $store, $row );
        if ( null !== $why ) {
            $this->leave( $why );
            return;
        }
        $this->put( $store, $row, Acf_Definitions::fields()[ $place['field'] ]['key'] );
    }

    private function put( array $store, array $row, string $key ): void {
        if ( ! self::may_edit( $store, $row ) ) {
            $this->leave( self::NOT_ALLOWED );
            return;
        }
        if ( $this->write && ! self::save( $store, $row, $key ) ) {
            $this->leave( self::NOT_SAVED );
            return;
        }
        ++$this->outcome[ '' === (string) $row['stored'] ? 'missing_key' : 'unknown_key' ];
        if ( count( $this->outcome['examples'] ) < self::EXAMPLES ) {
            $this->outcome['examples'][] = array(
                'on'   => 'option' === $store['type'] ? 'options' : $store['type'] . ' ' . $row['object'],
                'name' => $row['name'],
                'was'  => $row['stored'],
            );
        }
    }

    private static function save( array $store, array $row, string $key ): bool {
        if ( 'option' === $store['type'] ) {
            update_option( '_' . $row['name'], $key, (bool) acf_get_setting( 'autoload' ) );
            return get_option( '_' . $row['name'] ) === $key;
        }
        update_metadata( $store['type'], (int) $row['object'], wp_slash( '_' . $row['name'] ), $key );
        return get_metadata( $store['type'], (int) $row['object'], '_' . $row['name'], true ) === $key;
    }

    private function owner( int $field, array $store, array $row ): ?string {
        $owned  = false;
        $others = false;
        foreach ( $this->places() as $place ) {
            if ( ! $this->is_place_of( $field, $place, $store, $row ) ) {
                continue;
            }
            $owned  = $owned || $place['field'] === $field;
            $others = $others || $place['field'] !== $field;
        }
        if ( ! $owned ) {
            return $others ? '' : self::NOT_SHOWN;
        }
        return $others ? self::AMBIGUOUS : null;
    }

    private function is_place_of( int $field, array $place, array $store, array $row ): bool {
        $name = self::field_name( $store, $row );
        return 1 === preg_match( $place['regex'], $name ) && self::is_in_layouts( $place, $store, $row, $name ) && $this->is_shown( $place['group'], $store, $row, $place['field'] === $field );
    }

    private static function is_in_layouts( array $place, array $store, array $row, string $name ): bool {
        foreach ( $place['layouts'] as $layout ) {
            if ( 1 !== preg_match( $layout['regex'], $name, $part ) ) {
                return false;
            }
            $value = 'option' === $store['type'] ? get_option( $store['prefix'] . $part[1] ) : get_metadata( $store['type'], (int) $row['object'], $part[1], true );
            if ( ! is_array( $value ) || ( $value[ (int) $part[2] ] ?? null ) !== $layout['layout'] ) {
                return false;
            }
        }
        return true;
    }

    private function is_shown( int $group, array $store, array $row, bool $wanted ): bool {
        $cache = implode( ':', array( $group, $store['type'], $row['object'], $store['prefix'], (int) $wanted ) );
        if ( ! isset( $this->shown[ $cache ] ) ) {
            $settings = Acf_Definitions::groups()[ $group ]['settings'];
            $settings = array_merge( $settings, array( 'active' => $wanted || Acf_Definitions::groups()[ $group ]['active'], 'location' => $settings['location'] ?? array() ) );
            $found    = false;
            foreach ( self::screens( $store, $row ) as $screen ) {
                $found = $found || acf_get_field_group_visibility( $settings, $screen );
            }
            $this->shown[ $cache ] = $found;
        }
        return $this->shown[ $cache ];
    }

    private static function screens( array $store, array $row ): array {
        $id = (int) $row['object'];
        switch ( $store['type'] ) {
            case 'option':
                return array_map(
                    static function ( string $page ): array {
                        return array( 'options_page' => $page );
                    },
                    $store['pages']
                );
            case 'user':
                return array( array( 'user_id' => $id, 'rest' => true ) );
            case 'term':
                $term = get_term( $id );
                if ( ! $term instanceof \WP_Term ) {
                    return array();
                }
                return array( 'nav_menu' === $term->taxonomy ? array( 'nav_menu' => $id ) : array( 'taxonomy' => $term->taxonomy, 'term_id' => $id ) );
            case 'comment':
                $comment = get_comment( $id );
                return $comment instanceof \WP_Comment ? array( array( 'comment' => get_post_type( (int) $comment->comment_post_ID ) ) ) : array();
        }
        $parent = wp_is_post_revision( $id );
        $id     = false === $parent ? $id : $parent;
        $type   = get_post_type( $id );
        if ( false === $type ) {
            return array();
        }
        if ( 'attachment' === $type ) {
            return array( array( 'attachment' => $id, 'attachment_id' => $id ) );
        }
        if ( 'nav_menu_item' === $type ) {
            $menus = wp_get_object_terms( $id, 'nav_menu', array( 'fields' => 'ids' ) );
            return array( array( 'nav_menu_item' => $id, 'nav_menu' => is_array( $menus ) ? ( $menus[0] ?? 0 ) : 0 ) );
        }
        return array( array( 'post_id' => $id, 'post_type' => $type ) );
    }

    private static function may_edit( array $store, array $row ): bool {
        $id = (int) $row['object'];
        switch ( $store['type'] ) {
            case 'option':
                return current_user_can( 'manage_options' );
            case 'user':
                return is_user_member_of_blog( $id ) && current_user_can( 'edit_user', $id );
            case 'post':
                $parent = wp_is_post_revision( $id );
                return current_user_can( 'edit_post', false === $parent ? $id : $parent );
        }
        return current_user_can( 'edit_' . $store['type'], $id );
    }

    private static function field_name( array $store, array $row ): string {
        return (string) substr( $row['name'], strlen( $store['prefix'] ) );
    }

    private static function is_cloned_key( string $stored ): bool {
        $keys = array_column( Acf_Definitions::fields(), 'type', 'key' );
        foreach ( $keys as $key => $type ) {
            $rest = 'clone' === $type && 0 === strpos( $stored, $key . '_' ) ? substr( $stored, strlen( $key ) + 1 ) : '';
            if ( '' !== $rest && ( isset( $keys[ $rest ] ) || self::is_cloned_key( $rest ) ) ) {
                return true;
            }
        }
        return false;
    }

    private function places(): array {
        if ( null === $this->places ) {
            $this->places = array();
            foreach ( Acf_Definitions::fields() as $position => $field ) {
                if ( '' === $field['name'] ) {
                    continue;
                }
                foreach ( self::prefixes( $position, array() ) as $prefix ) {
                    $this->places[] = array(
                        'field'   => $position,
                        'group'   => $prefix['group'],
                        'like'    => $prefix['like'] . self::like( $field['name'] ),
                        'regex'   => '/^' . $prefix['regex'] . preg_quote( $field['name'], '/' ) . '\z/',
                        'layouts' => $prefix['layouts'],
                    );
                }
            }
        }
        return $this->places;
    }

    private static function prefixes( int $field, array $seen ): array {
        if ( in_array( $field, $seen, true ) ) {
            return array();
        }
        $seen[]   = $field;
        $all      = Acf_Definitions::fields();
        $item     = $all[ $field ];
        $prefixes = array();
        if ( null === $item['parent'] ) {
            $prefixes[] = array( 'group' => $item['group'], 'like' => '', 'regex' => '', 'layouts' => array() );
        } else {
            $parent = $all[ $item['parent'] ];
            $rows   = 'group' !== $parent['type'];
            foreach ( self::prefixes( $item['parent'], $seen ) as $prefix ) {
                $name = $prefix['regex'] . preg_quote( $parent['name'], '/' );
                if ( '' !== $item['layout'] ) {
                    $prefix['layouts'][] = array( 'regex' => '/^(' . $name . ')_(\d+)_/', 'layout' => $item['layout'] );
                }
                $prefix['regex'] = $name . ( $rows ? '_\d+_' : '_' );
                $prefix['like'] .= self::like( $parent['name'] . '_' ) . ( $rows ? '%' . self::like( '_' ) : '' );
                $prefixes[]      = $prefix;
            }
        }
        foreach ( $all as $position => $clone ) {
            $shows = 'clone' === $clone['type'] ? (array) ( $clone['settings']['clone'] ?? array() ) : array();
            if ( ! in_array( $item['key'], $shows, true ) && ( null !== $item['parent'] || ! in_array( Acf_Definitions::groups()[ $item['group'] ]['key'], $shows, true ) ) ) {
                continue;
            }
            foreach ( self::prefixes( $position, $seen ) as $prefix ) {
                if ( ! empty( $clone['settings']['prefix_name'] ) ) {
                    $prefix['regex'] .= preg_quote( $clone['name'] . '_', '/' );
                    $prefix['like']  .= self::like( $clone['name'] . '_' );
                }
                $prefixes[] = $prefix;
            }
        }
        return $prefixes;
    }

    private static function like( string $text ): string {
        global $wpdb;
        return $wpdb->esc_like( $text );
    }

    private function stores(): array {
        $stores  = array();
        $options = null;
        foreach ( self::tables() as $store ) {
            if ( 'option' === $store['type'] ) {
                $options = $store;
            } else {
                $stores[] = $store;
            }
        }
        $pages = array();
        foreach ( array_column( Acf_Options_Page::listing(), 'slug' ) as $slug ) {
            $pages[ Acf_Options_Page::resolve( $slug )['post_id'] ][] = $slug;
        }
        foreach ( $pages as $prefix => $slugs ) {
            $stores[] = array_merge( (array) $options, array( 'prefix' => $prefix . '_', 'pages' => $slugs ) );
        }
        return $stores;
    }

    private static function tables(): array {
        global $wpdb;
        $tables = array();
        foreach ( array( 'post' => $wpdb->postmeta, 'term' => $wpdb->termmeta, 'user' => $wpdb->usermeta, 'comment' => $wpdb->commentmeta ) as $type => $table ) {
            $tables[] = array( 'type' => $type, 'table' => $table, 'row' => 'user' === $type ? 'umeta_id' : 'meta_id', 'object' => $type . '_id', 'name' => 'meta_key', 'value' => 'meta_value', 'prefix' => '', 'pages' => array() );
        }
        $tables[] = array( 'type' => 'option', 'table' => $wpdb->options, 'row' => 'option_id', 'object' => '', 'name' => 'option_name', 'value' => 'option_value', 'prefix' => '', 'pages' => array() );
        return $tables;
    }

    private static function values_without_key( array $store, string $like, array $keys, string $after ): array {
        global $wpdb;
        $same   = '' === $store['object'] ? '' : "k.{$store['object']} = v.{$store['object']} AND ";
        $object = '' === $store['object'] ? "''" : "v.{$store['object']}";
        $marks  = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );
        return self::as_rows( $wpdb->prepare( "SELECT v.{$store['row']} AS row_id, {$object} AS object_id, v.{$store['name']} AS row_name, k.{$store['value']} AS stored FROM {$store['table']} v LEFT JOIN {$store['table']} k ON {$same}k.{$store['name']} = CONCAT('_', v.{$store['name']}) WHERE v.{$store['name']} LIKE %s AND v.{$store['row']} > %d AND (k.{$store['value']} IS NULL OR k.{$store['value']} NOT IN ({$marks})) ORDER BY v.{$store['row']} LIMIT %d", array_merge( array( self::like( $store['prefix'] ) . $like, $after ), $keys, array( self::PAGE ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- table and column names are WordPress's own (tables()).
    }

    private static function keys_with( array $store, string $key, bool $clone, string $after ): array {
        global $wpdb;
        $object = '' === $store['object'] ? "''" : $store['object'];
        $below  = $clone ? self::like( '_field_' ) . '%' : '';
        return self::as_rows( $wpdb->prepare( "SELECT {$store['row']} AS row_id, {$object} AS object_id, SUBSTRING({$store['name']}, 2) AS row_name, {$store['value']} AS stored FROM {$store['table']} WHERE {$store['name']} LIKE %s AND {$store['row']} > %d AND ({$store['value']} = %s OR {$store['value']} LIKE %s OR {$store['value']} LIKE %s OR {$store['value']} LIKE %s) ORDER BY {$store['row']} LIMIT %d", self::like( '_' . $store['prefix'] ) . '%', $after, $key, self::like( 'field_' ) . '%' . self::like( '_' . $key ), self::like( $key ) . $below, self::like( 'field_' ) . '%' . self::like( '_' . $key ) . $below, self::PAGE ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table and column names are WordPress's own (tables()).
    }

    private static function as_rows( string $sql ): array {
        return array_map(
            static function ( array $row ): array {
                return array(
                    'row'    => (string) $row['row_id'],
                    'object' => (string) $row['object_id'],
                    'name'   => (string) $row['row_name'],
                    'stored' => null === $row['stored'] ? null : (string) $row['stored'],
                );
            },
            self::rows( $sql )
        );
    }

    private static function rows( string $sql ): array {
        global $wpdb;
        $read = new Database_Read( $wpdb );
        $rows = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- prepared by the caller; no WordPress function joins a value with the row beside it.
        if ( $read->failed() || ! is_array( $rows ) ) {
            throw new \RuntimeException( 'The database did not answer while the stored values were read, so nothing more was changed.' );
        }
        return $rows;
    }
}
