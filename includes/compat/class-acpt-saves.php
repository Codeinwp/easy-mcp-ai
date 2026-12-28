<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Acpt_Saves {

    const LISTS = array( 'boxes', 'fields', 'children', 'blocks', 'controls' );

    const SETTINGS = array( 'advancedOptions', 'meta' );

    const MAPS = array( 'extra', 'settings' );

    const SLUGS = array(
        'acpt/save-meta-group' => array( 'name' ),
        'acpt/save-meta-box'   => array( 'groupName', 'name' ),
        'acpt/save-meta-field' => array( 'groupName', 'boxName', 'parentName', 'name' ),
    );

    const COMPLETED = array( 'acpt/save-post-type', 'acpt/save-taxonomy', 'acpt/save-meta-group', 'acpt/save-meta-box', 'acpt/save-meta-field', 'acpt/save-form', 'acpt/save-block', 'acpt/save-table', 'acpt/save-table-group' );

    const REPLACED = array(
        'acpt/delete-meta-field' => 'delete_meta_field',
        'acpt/save-form-field'   => 'save_form_field',
        'acpt/delete-form-field' => 'delete_form_field',
    );

    public static function guard( array $args, string $name ): array {
        $callback = $args['execute_callback'] ?? null;
        if ( Acpt_Values::READ_ONE === $name && is_callable( $callback ) ) {
            $args['execute_callback'] = static function ( $input = null ) use ( $callback ) {
                return Acpt_Values::read( $input, $callback );
            };
            return $args;
        }
        if ( ! is_callable( $callback ) || ( ! in_array( $name, self::COMPLETED, true ) && ! isset( self::REPLACED[ $name ] ) ) ) {
            return $args;
        }
        $args['execute_callback'] = static function ( $input = null ) use ( $callback, $name ) {
            return self::save( $name, is_array( $input ) ? $input : array(), $callback );
        };
        return $args;
    }

    public static function save( string $name, array $input, callable $callback ) {
        try {
            if ( isset( self::REPLACED[ $name ] ) ) {
                return self::succeeded( call_user_func( array( self::class, self::REPLACED[ $name ] ), $input ) );
            }
            $input    = self::named( $name, $input );
            $stored   = isset( $input['new_name'] ) ? self::definition( $name, $input, $input['name'] ) : null;
            $complete = self::complete( $name, $input );
        } catch ( \Throwable $e ) {
            return new \WP_Error( 'acpt_ability_failed', $e->getMessage(), array( 'status' => 400 ) );
        }
        $result = call_user_func( $callback, $complete );
        if ( null === $stored || ! \is_wp_error( $result ) ) {
            return $result;
        }
        try {
            $renamed = self::definition( $name, $input, Acpt_Store::slug( (string) $input['new_name'] ) );
        } catch ( \Throwable $e ) {
            return $result;
        }
        return null !== $renamed && $renamed['id'] === $stored['id'] ? self::succeeded( $renamed ) : $result;
    }

    public static function named( string $name, array $input ): array {
        foreach ( self::SLUGS[ $name ] ?? array() as $argument ) {
            if ( isset( $input[ $argument ] ) && is_string( $input[ $argument ] ) ) {
                $input[ $argument ] = Acpt_Store::slug( $input[ $argument ] );
            }
        }
        return $input;
    }

    public static function pairs( array $items, array $others, bool $slugs = true ): array {
        $names = array(
            static function ( string $name, string $other ): bool {
                return 0 === strcasecmp( $name, $other );
            },
        );
        if ( $slugs ) {
            $names[] = static function ( string $name, string $other ): bool {
                return Acpt_Store::slug( $name ) === $other || Acpt_Store::slug( $other ) === $name;
            };
        }
        $same_id = static function ( array $item, array $other ): bool {
            return isset( $item['id'] ) && ( $other['id'] ?? null ) === $item['id'];
        };
        $tests   = array();
        foreach ( $names as $same_name ) {
            $by_name = static function ( array $item, array $other ) use ( $same_name ): bool {
                return $same_name( (string) ( $item['name'] ?? '' ), (string) ( $other['name'] ?? '' ) );
            };
            $tests[] = static function ( array $item, array $other ) use ( $by_name ): bool {
                return isset( $item['key'] ) && ( $other['key'] ?? null ) === $item['key'] && $by_name( $item, $other );
            };
            $tests[] = static function ( array $item, array $other ) use ( $by_name, $same_id ): bool {
                return $same_id( $item, $other ) && $by_name( $item, $other );
            };
            $tests[] = $by_name;
        }
        $tests[] = $same_id;
        $pairs   = array();
        foreach ( $tests as $same ) {
            foreach ( array_diff_key( $items, $pairs ) as $index => $item ) {
                foreach ( $others as $place => $other ) {
                    if ( $same( $item, $other ) ) {
                        $pairs[ $index ] = $other;
                        unset( $others[ $place ] );
                        break;
                    }
                }
            }
        }
        return $pairs;
    }

    private static function complete( string $name, array $input ): array {
        unset( $input['id'] );
        if ( isset( $input['boxId'] ) ) {
            $box            = Acpt_Store::box( (string) $input['groupName'], (string) ( $input['boxName'] ?? $input['name'] ), (string) $input['boxId'] );
            $input['boxId'] = $box['id'] ?? null;
        }
        switch ( $name ) {
            case 'acpt/save-post-type':
                $stored = Acpt_Store::read( 'post type', (string) $input['post_name'] );
                return null === $stored ? $input : self::type( $input, $stored, 'ACPT\\Core\\Models\\CustomPostType\\CustomPostTypeModel' );
            case 'acpt/save-taxonomy':
                $stored = Acpt_Store::read( 'taxonomy', (string) $input['slug'] );
                return null === $stored ? $input : self::type( $input, $stored, 'ACPT\\Core\\Models\\Taxonomy\\TaxonomyModel' );
            case 'acpt/save-meta-group':
            case 'acpt/save-meta-box':
            case 'acpt/save-meta-field':
                return self::fill_lists( $input, self::definition( $name, $input, (string) $input['name'] ) );
            case 'acpt/save-form':
                $stored = Acpt_Store::read( 'form', (string) $input['name'] );
                return self::fill_lists( $input, $stored ) + array( 'label' => $stored['label'] ?? '' );
            case 'acpt/save-block':
                return self::fill_lists( $input, Acpt_Store::read( 'block', (string) $input['name'] ) );
            case 'acpt/save-table':
                return self::table( $input );
        }
        return $input;
    }

    private static function definition( string $ability, array $input, string $name ): ?array {
        if ( 'acpt/save-meta-group' === $ability ) {
            return Acpt_Store::read( 'field group', $name );
        }
        if ( 'acpt/save-meta-box' === $ability ) {
            return Acpt_Store::box( (string) $input['groupName'], $name, (string) ( $input['boxId'] ?? '' ) );
        }
        $box = Acpt_Store::box( (string) $input['groupName'], (string) $input['boxName'], (string) ( $input['boxId'] ?? '' ) );
        return Acpt_Store::fields_named( $box['fields'] ?? array(), $name )[0]['field'] ?? null;
    }

    private static function type( array $input, array $stored, string $model ): array {
        $words  = static function ( string $singular, string $plural ) use ( $input, $model ): array {
            return isset( $input['post_name'] )
                ? ( new $model( \wp_generate_uuid4(), $input['post_name'], $singular, $plural, '', false, array(), array(), array() ) )->defaultLabels()
                : ( new $model( \wp_generate_uuid4(), $input['slug'], $singular, $plural, 0, array(), array() ) )->defaultLabels();
        };
        $before = $words( (string) $stored['singular'], (string) $stored['plural'] );
        $after  = $words( (string) $input['singular_label'], (string) $input['plural_label'] );
        $labels = $stored['labels'];
        foreach ( $labels as $key => $label ) {
            if ( isset( $before[ $key ], $after[ $key ] ) && $before[ $key ] === $label ) {
                $labels[ $key ] = $after[ $key ];
            }
        }
        $input['labels']   = array_merge( $labels, $input['labels'] ?? array() );
        $input['settings'] = array_merge( $stored['settings'], $input['settings'] ?? array() );
        return $input + array_intersect_key( $stored, array( 'icon' => true, 'supports' => true ) );
    }

    private static function fill_lists( array $sent, ?array $stored ): array {
        if ( null === $stored ) {
            return self::added( $sent );
        }
        $sent = self::with_own_ids( $sent, $stored );
        foreach ( self::LISTS as $list ) {
            if ( ! is_array( $sent[ $list ] ?? null ) ) {
                continue;
            }
            $pairs = self::pairs( $sent[ $list ], $stored[ $list ] ?? array() );
            foreach ( array_diff_key( $sent[ $list ], $pairs ) as $index => $item ) {
                $sent[ $list ][ $index ] = self::added( $item ) + array( 'id' => \wp_generate_uuid4() );
            }
            foreach ( $pairs as $index => $match ) {
                $sent[ $list ][ $index ] = array_merge( $match, self::fill_lists( $sent[ $list ][ $index ], $match ), array( 'id' => $match['id'] ) );
            }
        }
        foreach ( self::SETTINGS as $list ) {
            if ( ! isset( $sent[ $list ], $stored[ $list ] ) || ! is_array( $sent[ $list ] ) ) {
                continue;
            }
            $settings = array_column( $stored[ $list ], null, 'key' );
            foreach ( $sent[ $list ] as $setting ) {
                unset( $setting['id'] );
                $key              = (string) ( $setting['key'] ?? '' );
                $settings[ $key ] = array_merge( $settings[ $key ] ?? array(), $setting );
            }
            $sent[ $list ] = array_values( $settings );
        }
        return self::fill_maps( $sent, $stored );
    }

    private static function added( array $definition ): array {
        unset( $definition['id'] );
        $definition = self::with_own_ids( $definition, array() );
        foreach ( self::LISTS as $list ) {
            foreach ( is_array( $definition[ $list ] ?? null ) ? $definition[ $list ] : array() as $index => $item ) {
                $definition[ $list ][ $index ] = self::added( $item ) + array( 'id' => \wp_generate_uuid4() );
            }
        }
        return $definition;
    }

    private static function with_own_ids( array $sent, array $stored ): array {
        foreach ( $sent as $key => $items ) {
            $own = is_array( $stored[ $key ] ?? null ) ? array_column( $stored[ $key ], 'id' ) : array();
            foreach ( is_array( $items ) ? $items : array() as $index => $item ) {
                if ( ! is_int( $index ) || ! is_array( $item ) ) {
                    continue;
                }
                $place = array_search( $item['id'] ?? null, $own, true );
                if ( false === $place ) {
                    unset( $sent[ $key ][ $index ]['id'] );
                } else {
                    unset( $own[ $place ] );
                }
            }
        }
        return $sent;
    }

    private static function fill_maps( array $sent, array $stored ): array {
        $type = $stored['type'] ?? null;
        foreach ( ( $sent['type'] ?? $type ) === $type ? self::MAPS : array() as $map ) {
            if ( is_array( $sent[ $map ] ?? null ) && is_array( $stored[ $map ] ?? null ) ) {
                $sent[ $map ] = array_merge( $stored[ $map ], $sent[ $map ] );
            }
        }
        return $sent;
    }

    private static function table( array $input ): array {
        $stored  = Acpt_Store::read( 'table', (string) $input['name'] );
        $columns = self::all_columns( $stored['columns'] ?? array() );
        $sent    = $input['columns'] ?? array_map(
            static function ( array $column ): array {
                return array( 'id' => $column['id'], 'name' => $column['name'] );
            },
            $columns
        );
        $places  = self::names( $sent ) + self::names( $columns );
        $pairs   = self::pairs( self::placed( $sent, $places ), self::placed( $columns, $places ) );
        $input   = self::with_own_ids( $input, $stored ?? array() );
        $ids     = array();
        foreach ( $sent as $index => $column ) {
            $saved = self::column( $column, $pairs[ $index ]['column'] ?? null );

            $ids[ $column['id'] ?? '' ] = $saved['id'];
            foreach ( $column['ui']['blocks'] ?? array() as $place => $block ) {
                $ids[ $block['id'] ?? '' ] = $saved['ui']['blocks'][ $place ]['id'];
            }
            $input['columns'][ $index ] = $saved;
        }
        $ids = array_diff_key( $ids, self::names( $input['columns'] ?? array() ), array( '' => true ) );
        foreach ( $input['columns'] ?? array() as $index => $column ) {
            foreach ( array( 'parentId', 'parentBlockId' ) as $parent ) {
                if ( isset( $column['ui'][ $parent ], $ids[ $column['ui'][ $parent ] ] ) ) {
                    $input['columns'][ $index ]['ui'][ $parent ] = $ids[ $column['ui'][ $parent ] ];
                }
            }
        }
        return null === $stored ? $input : $input + array( 'restApi' => $stored['restApi'] ?? array() );
    }

    private static function column( array $sent, ?array $stored ): array {
        if ( is_array( $sent['ui']['blocks'] ?? null ) ) {
            $sent['ui'] = self::fill_lists( array( 'blocks' => $sent['ui']['blocks'] ), array( 'blocks' => $stored['ui']['blocks'] ?? array() ) ) + $sent['ui'];
        }
        if ( null === $stored ) {
            return self::added( $sent ) + array( 'id' => \wp_generate_uuid4() );
        }
        $sent  = self::with_own_ids( $sent, $stored );
        $field = $stored['ui']['type'];
        if ( ! in_array( $stored['type'], array( $sent['type'] ?? $stored['type'], 'VIRTUAL' ), true ) || ( $sent['ui']['type'] ?? $sent['uiType'] ?? $field ) !== $field ) {
            $place  = array_filter( array_intersect_key( $stored['ui'], array( 'parentId' => true, 'parentBlockId' => true ) ) );
            $stored = array_diff_key( $stored, array_flip( array( 'type', 'ui', 'length', 'columnValues' ) ) ) + ( array() === $place ? array() : array( 'ui' => $place ) );
        }
        if ( isset( $sent['ui'], $stored['ui'] ) ) {
            if ( isset( $sent['ui']['advancedOptions'], $stored['ui']['advancedOptions'] ) ) {
                $sent['ui']['advancedOptions'] += $stored['ui']['advancedOptions'];
            }
            $sent['ui'] += $stored['ui'];
        }
        return array_merge( $stored, $sent, array( 'id' => $stored['id'] ) );
    }

    private static function all_columns( array $columns ): array {
        $all = array();
        foreach ( $columns as $column ) {
            $all = array_merge( $all, array( $column ), self::all_columns( $column['children'] ?? array() ), ...array_map( array( self::class, 'all_columns' ), array_values( $column['blockColumns'] ?? array() ) ) );
        }
        return $all;
    }

    private static function names( array $columns ): array {
        $names = array_column( $columns, 'name', 'id' );
        foreach ( $columns as $column ) {
            foreach ( array_column( $column['ui']['blocks'] ?? array(), 'name', 'id' ) as $id => $block ) {
                $names[ $id ] = ( $column['name'] ?? '' ) . "\n" . $block;
            }
        }
        return $names;
    }

    private static function placed( array $columns, array $places ): array {
        return array_map(
            static function ( array $column ) use ( $places ): array {
                $parent = empty( $column['ui']['parentId'] ) ? $column['ui']['parentBlockId'] ?? '' : $column['ui']['parentId'];
                return array( 'id' => $column['id'] ?? null, 'name' => ( $places[ $parent ] ?? $parent ) . "\n" . ( $column['name'] ?? '' ), 'column' => $column );
            },
            $columns
        );
    }

    private static function delete_meta_field( array $input ): void {
        $box = Acpt_Store::box( (string) $input['group_name'], (string) $input['box_name'] );
        if ( null === $box || ! function_exists( 'save_acpt_meta_box' ) ) {
            throw new \RuntimeException( 'ACPT could not read the box the field is in.' );
        }
        $saved = \save_acpt_meta_box(
            array(
                'groupName' => $input['group_name'],
                'name'      => $box['name'],
                'boxId'     => $box['id'],
                'fields'    => self::without( $box['fields'], (string) $input['field_name'] ),
            )
        );
        if ( true !== $saved ) {
            throw new \RuntimeException( 'ACPT could not save the box without the field.' );
        }
    }

    private static function without( array $fields, string $name ): array {
        $kept = array();
        foreach ( $fields as $field ) {
            if ( $field['name'] !== $name ) {
                $field['children'] = self::without( $field['children'] ?? array(), $name );
                $kept[]            = $field;
            }
        }
        return $kept;
    }

    private static function save_form_field( array $input ): void {
        $form = self::form( $input );
        $sent = array_intersect_key( $input, array_flip( array( 'group', 'key', 'name', 'label', 'type', 'description', 'isRequired', 'extra', 'settings' ) ) );
        if ( isset( $input['validationRules'] ) ) {
            $sent['rules'] = array_map(
                static function ( array $rule ): array {
                    return array( 'id' => \wp_generate_uuid4() ) + $rule + array( 'condition' => null, 'value' => null, 'message' => null );
                },
                $input['validationRules']
            );
        }
        $names = array_column( $form['rows'], 'name' );
        $index = array_search( $input['name'], $names, true );
        if ( false === $index ) {
            $form['rows'][] = $sent + array( 'id' => \wp_generate_uuid4(), 'label' => null, 'description' => null, 'extra' => array(), 'settings' => array() );
        } else {
            $key                    = $form['rows'][ $index ]['key'];
            $form['rows'][ $index ] = array_merge( $form['rows'][ $index ], self::fill_maps( $sent, $form['rows'][ $index ] ) );
            foreach ( $form['rows'] as $row => $field ) {
                if ( ( $field['parentId'] ?? null ) === $key ) {
                    $form['rows'][ $row ]['parentId'] = $form['rows'][ $index ]['key'];
                }
            }
        }
        self::save_rows( $form );
    }

    private static function delete_form_field( array $input ): void {
        $form = self::form( $input );
        $gone = array();
        $rows = array();
        foreach ( $form['rows'] as $row ) {
            if ( $row['name'] === $input['fieldName'] || in_array( $row['parentId'] ?? null, $gone, true ) ) {
                $gone[] = $row['key'];
            } else {
                $rows[] = $row;
            }
        }
        self::save_rows( array( 'id' => $form['id'], 'rows' => $rows ) );
    }

    private static function form( array $input ): array {
        $form = Acpt_Store::form_rows( (string) $input['formName'] );
        if ( null === $form ) {
            throw new \RuntimeException( 'ACPT has no form of that name.' );
        }
        return $form;
    }

    private static function save_rows( array $form ): void {
        $command = 'ACPT\\Core\\CQRS\\Command\\SaveFormFieldsCommand';
        ( new $command( $form['id'], $form['rows'] ) )->execute();
    }

    private static function succeeded( ?array $data ): array {
        return array( 'success' => true, 'message' => 'Operation completed successfully.', 'data' => $data );
    }
}
