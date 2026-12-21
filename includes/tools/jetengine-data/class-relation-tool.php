<?php

namespace Easy_MCP_AI\Tools\JetEngine_Data;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Relation_Tool extends Base_Tool {

    use JetEngine_Data_Tool;

    public function get_required_capability() {
        return 'edit_posts';
    }

    protected static function relations(): object {
        $relations = self::jet_engine()->relations;
        if ( ! is_object( $relations ) || ! method_exists( $relations, 'get_active_relations' ) || ! isset( $relations->types_helper ) || ! is_object( $relations->types_helper ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine %s no longer offers its relations, which these tools were built against (JetEngine 3.9.2). Nothing was read or changed.', defined( 'JET_ENGINE_VERSION' ) ? (string) constant( 'JET_ENGINE_VERSION' ) : 'on this site' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $relations;
    }

    protected static function active(): array {
        $active = self::relations()->get_active_relations();
        return is_array( $active ) ? array_filter( $active, 'is_object' ) : array();
    }

    protected static function relation( array $arguments ): object {
        $id       = $arguments['relation'] ?? null;
        $id       = is_int( $id ) || ( is_string( $id ) && ctype_digit( $id ) ) ? (string) $id : '';
        $relation = '' === $id ? false : self::relations()->get_active_relations( $id );
        if ( ! is_object( $relation ) ) {
            $known = array_map( 'strval', array_keys( self::active() ) );
            throw Detailed_Runtime_Error::fitted( sprintf( 'There is no active JetEngine relation "%1$s"%2$s. Nothing was read or changed.', is_scalar( $arguments['relation'] ?? null ) ? (string) $arguments['relation'] : '', array() === $known ? '' : ' (active relations: ' . implode( ', ', $known ) . ')' ) );
        }
        return $relation;
    }

    protected static function facts( object $relation ): array {
        return array(
            'id'            => (string) $relation->get_id(),
            'name'          => (string) $relation->get_relation_name(),
            'parent_object' => (string) $relation->get_args( 'parent_object' ),
            'child_object'  => (string) $relation->get_args( 'child_object' ),
            'type'          => (string) $relation->get_args( 'type', 'one_to_one' ),
        );
    }

    protected static function object_id( array $arguments, string $key ): int {
        $id = $arguments[ $key ] ?? null;
        if ( is_string( $id ) && ctype_digit( $id ) ) {
            $id = (int) $id;
        }
        if ( ! is_int( $id ) || $id < 1 ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%s must be the positive id of the object. Nothing was read or changed.', $key ) );
        }
        return $id;
    }

    protected static function require_object( object $relation, string $side, int $id ): void {
        $helper   = self::relations()->types_helper;
        $type     = (string) $relation->get_args( $side );
        $parts    = $helper->type_parts_by_name( $type );
        $instance = $helper->get_instances( $parts[0] ?? '' );
        $name     = (string) ( $parts[1] ?? '' );
        $label    = 'parent_object' === $side ? 'parent' : 'child';
        if ( ! is_object( $instance ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine no longer knows the %1$s type "%2$s" of relation %3$s. Nothing was read or changed.', $label, $type, (string) $relation->get_id() ) );
        }
        $object = $instance->get_object_by_id( $id, $name );
        if ( empty( $object ) || \is_wp_error( $object ) || ( is_object( $object ) && ! $instance->is_object_of_type( $object, $name ) ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'The %1$s of relation %2$s is a %3$s, and %4$d is not one. Nothing was read or changed.', $label, (string) $relation->get_id(), $type, $id ) );
        }
        if ( ! $helper->current_user_can( 'edit', $type, $id, $name ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'Your account cannot edit %1$s %2$d, so JetEngine would not let it change its connections. Nothing was read or changed.', $type, $id ) );
        }
    }

    protected static function connected( object $relation, string $side, int $id ): array {
        if ( 'parent_object' === $side ) {
            $relation->flush_cache( $id, '0' );
        } else {
            $relation->flush_cache( '0', $id );
        }
        $relation->reset_db_cache();
        $rows = 'parent_object' === $side ? $relation->get_children( $id ) : $relation->get_parents( $id );
        $key  = 'parent_object' === $side ? 'child_object_id' : 'parent_object_id';
        $ids  = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row ) {
            if ( is_array( $row ) && isset( $row[ $key ] ) && is_numeric( $row[ $key ] ) ) {
                $ids[] = (int) $row[ $key ];
            }
        }
        return array_values( array_unique( $ids ) );
    }

    protected static function relation_property(): array {
        return array(
            'type'        => 'string',
            'description' => 'The relation\'s id, as JetEngine numbers it.',
        );
    }

    protected static function object_property( string $what ): array {
        return array(
            'type'        => 'integer',
            'minimum'     => 1,
            'description' => $what,
        );
    }
}
