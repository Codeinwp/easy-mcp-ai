<?php

namespace Easy_MCP_AI\Compat;

use Easy_MCP_AI\Failed_Statements;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Acpt_Store {

    const READERS = array(
        'post type'    => array( 'CustomPostType\\GetCustomPostTypeAbility', 'post_type' ),
        'taxonomy'     => array( 'Taxonomy\\GetTaxonomyAbility', 'slug' ),
        'option page'  => array( 'OptionPage\\GetOptionPageAbility', 'menu_slug' ),
        'field group'  => array( 'MetaGroup\\GetMetaGroupAbility', 'name' ),
        'field box'    => array( 'MetaBox\\GetMetaBoxAbility', 'name' ),
        'form'         => array( 'Form\\GetFormAbility', 'name' ),
        'block'        => array( 'DynamicBlock\\GetDynamicBlockAbility', 'name' ),
        'table'        => array( 'Table\\GetTableAbility', 'name' ),
        'table status' => array( 'Table\\GetTableStatusAbility', 'name' ),
        'table group'  => array( 'TableGroup\\GetTableGroupAbility', 'name' ),
    );

    public static function refresh(): void {
        call_user_func( self::method( 'ACPT\\Includes\\ACPT_DB', 'flushCache' ) );
    }

    public static function read( string $kind, string $name ): ?array {
        if ( '' === $name ) {
            return null;
        }
        list( $class, $argument ) = self::READERS[ $kind ];
        $callback = call_user_func( self::method( 'ACPT\\Core\\Ability\\' . $class, 'callback' ) );
        $found    = self::plain( self::ask( $callback, array( $argument => $name ) ) );
        return is_array( $found ) && array() !== $found ? $found : null;
    }

    public static function box( string $group, string $box, string $id = '' ): ?array {
        $named = array();
        foreach ( self::read( 'field group', $group )['boxes'] ?? array() as $stored ) {
            if ( $stored['name'] === $box ) {
                $named[ $stored['id'] ] = $stored;
            }
        }
        $first = reset( $named );
        return $named[ $id ] ?? ( false === $first ? null : $first );
    }

    public static function fields_named( array $fields, string $name, string $parent = '' ): array {
        $found = array();
        foreach ( $fields as $field ) {
            if ( $field['name'] === $name ) {
                $found[] = array( 'field' => $field, 'parent' => $parent );
            }
            $found = array_merge( $found, self::fields_named( $field['children'] ?? array(), $name, (string) $field['name'] ) );
        }
        return $found;
    }

    public static function model( string $repository, string $method, $name ): ?object {
        $found = self::ask( self::method( 'ACPT\\Core\\Repository\\' . $repository, $method ), $name );
        return is_object( $found ) ? $found : null;
    }

    public static function groups(): array {
        $query = 'ACPT\\Core\\CQRS\\Query\\FetchMetaGroupsQuery';
        self::method( $query, 'execute' );
        return array_values( self::ask( array( new $query( array( 'cct' => true ) ), 'execute' ) ) );
    }

    public static function groups_of_page( string $page ): array {
        $groups = self::ask( self::method( 'ACPT\\Core\\Repository\\MetaRepository', 'get' ), array( 'belongsTo' => 'optionPage', 'find' => $page ) );
        return array_map(
            static function ( $group ): string {
                return (string) $group->getName();
            },
            array_values( (array) $groups )
        );
    }

    public static function form_rows( string $form ): ?array {
        $found   = self::ask( self::method( 'ACPT\\Core\\Repository\\FormRepository', 'get' ), array( 'formName' => $form ) );
        $flatten = '_acpt_flatten_form_field';
        if ( ! function_exists( $flatten ) ) {
            throw new \RuntimeException( 'this version of ACPT has no _acpt_flatten_form_field()' );
        }
        if ( ! is_array( $found ) || 1 !== count( $found ) ) {
            return null;
        }
        $model = reset( $found );
        $rows  = array();
        foreach ( $model->getFields() as $field ) {
            $flatten( $field, $rows );
        }
        $keys = array_column( $rows, 'key', 'id' );
        foreach ( $rows as $index => $row ) {
            if ( isset( $row['parentId'] ) ) {
                $rows[ $index ]['parentId']  = $keys[ $row['parentId'] ] ?? $row['parentId'];
                $rows[ $index ]['parentTab'] = $row['parentTab'] ?? 0;
            }
        }
        return array( 'id' => (string) $model->getId(), 'rows' => $rows );
    }

    public static function form_keys(): array {
        $keys  = array();
        $forms = self::ask( self::method( 'ACPT\\Core\\Repository\\FormRepository', 'get' ), array() );
        foreach ( (array) $forms as $form ) {
            $name   = (string) $form->getName();
            $keys[] = array( 'form' => $name, 'field' => null, 'key' => (string) $form->getKey() );
            $fields = $form->getFields();
            while ( array() !== $fields ) {
                $field  = array_shift( $fields );
                $keys[] = array( 'form' => $name, 'field' => (string) $field->getName(), 'key' => (string) $field->getKey() );
                $fields = array_merge( $fields, $field->getChildren() );
            }
        }
        return $keys;
    }

    public static function record( string $table, $id ): ?array {
        $controller = 'ACPT\\Core\\API\\V1\\Controllers\\TableRecordController';
        self::method( $controller, 'get' );
        $record = self::plain(
            self::ask(
                static function () use ( $controller, $table, $id ) {
                    try {
                        return ( new $controller() )->get( $table, $id );
                    } catch ( \ACPT\Core\API\Exceptions\NotFoundException $e ) {
                        return null;
                    }
                }
            )
        );
        if ( null === $record ) {
            return null;
        }
        $locations = self::ask( self::method( 'ACPT\\Core\\Repository\\TableRecordRepository', 'getRecordLocations' ), $table, $id );
        return array( 'record' => $record, 'locations' => $locations );
    }

    public static function table_row( array $input ): ?array {
        $rows    = 'ACPT\\Utils\\Data\\TableRecord';
        $context = '_acpt_cct_build_context';
        $table   = self::model( 'TableRepository', 'getByName', (string) $input['box_name'] );
        if ( ! function_exists( $context ) ) {
            throw new \RuntimeException( 'this version of ACPT has no _acpt_cct_build_context()' );
        }
        $place = call_user_func( self::method( $rows, 'resolveContext' ), $context( $input ) );
        if ( null === $table || array() === $place ) {
            return null;
        }
        return self::plain( self::ask( self::method( $rows, 'fetchRow' ), $table, $place['locationRule'], $place['locationValue'] ) );
    }

    private static function ask( callable $read, ...$arguments ) {
        $statements = new Failed_Statements( $GLOBALS['wpdb'] );
        $answer     = call_user_func( $read, ...$arguments );
        if ( $statements->any() ) {
            throw new \RuntimeException( 'the database did not answer' );
        }
        return $answer;
    }

    public static function deletes_posts(): bool {
        return 1 === (int) self::ask( self::method( 'ACPT\\Utils\\Settings\\Settings', 'get' ), 'delete_posts', 0 );
    }

    public static function slug( string $name ): string {
        return (string) call_user_func( self::method( 'ACPT\\Utils\\PHP\\Sluggify', 'slug' ), $name );
    }

    private static function method( string $class, string $method ): string {
        if ( ! class_exists( $class ) || ! method_exists( $class, $method ) ) {
            throw new \RuntimeException( sprintf( 'this version of ACPT has no %s::%s()', $class, $method ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $class . '::' . $method;
    }

    private static function plain( $value ) {
        return json_decode( (string) \wp_json_encode( $value ), true );
    }
}
