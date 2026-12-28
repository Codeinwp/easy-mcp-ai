<?php

namespace Easy_MCP_AI\Tools\Ase;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Events_Manager_Posts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Values_Target {

    private $store;

    private $id;

    private $named;

    private $groups;

    private $hidden = array();

    private $fields = array();

    private $tops = array();

    private $visible = array();

    private function __construct( string $store, int $id, array $named, string $subtype = '', bool $copy = false ) {
        $this->store  = $store;
        $this->id     = $id;
        $this->named  = $named;
        $api          = Ase::cfg()->api;
        if ( 'term' === $store ) {
            $this->groups = array_map( 'intval', $api->get_matching_groups_for_taxonomy( 0 === $id ? $subtype : \get_term( $id )->taxonomy ) );
        } else {
            $this->groups = self::groups_of( $id, $subtype, $copy, true );
            $this->hidden = array_values( array_diff( $this->groups, self::groups_of( $id, $subtype, $copy, false ) ) );
        }
        if ( array() !== $this->groups ) {
            $this->fields = $api->find_input_fields( array( 'group_id' => $this->groups ) );
        }
        $by_id     = array_column( $this->fields, null, 'id' );
        $concealed = array();
        foreach ( $by_id as $id => $field ) {
            $top  = $field;
            $left = count( $by_id );
            while ( $left-- > 0 && isset( $by_id[ (int) $top['parent_id'] ] ) ) {
                $top = $by_id[ (int) $top['parent_id'] ];
            }
            $this->tops[ $id ] = (string) $top['name'];
            if ( 0 !== (int) $field['parent_id'] || \cfgroup_conditional_logic::is_layout_type( $field['type'] ) ) {
                continue;
            }
            if ( in_array( (int) $field['group_id'], $this->hidden, true ) ) {
                $concealed[ (string) $field['name'] ] = true;
            } else {
                $this->visible += array( (string) $field['name'] => $field );
            }
        }
        $this->visible = array_diff_key( $this->visible, $concealed );
    }

    private static function groups_of( int $id, string $subtype, bool $copy, bool $any_role ): array {
        $post   = 0 === $id ? array(
            'post_types'   => array( $subtype ),
            'post_formats' => array( 'standard' ),
        ) : $id;
        $groups = array_map( 'intval', array_keys( Ase::cfg()->api->get_matching_groups( $post, $any_role ) ) );
        if ( 0 === $id ) {
            $groups = array_filter( $groups, array( Field_Groups::class, 'is_on_posts' ) );
        }
        if ( $copy ) {
            foreach ( $groups as $at => $group ) {
                if ( '==' === Field_Groups::post_id_rule( $group )['operator'] ) {
                    unset( $groups[ $at ] );
                }
            }
            foreach ( self::groups_of( 0, $subtype, false, $any_role ) as $group ) {
                $rule = Field_Groups::post_id_rule( $group );
                if ( '!=' === $rule['operator'] && in_array( (string) $id, $rule['values'], true ) ) {
                    $groups[] = $group;
                }
            }
        }
        return array_values( $groups );
    }

    public static function named_by( array $arguments ): self {
        $sent = array_filter( array_intersect_key( $arguments, array_flip( array( 'post_id', 'term_id', 'options_page' ) ) ) );
        if ( 1 !== count( $sent ) ) {
            throw Definitions::refused( 'Send exactly one of post_id, term_id or options_page.' );
        }
        if ( isset( $sent['options_page'] ) ) {
            $slug = (string) $sent['options_page'];
            $page = Definitions::options_page_screen( $slug );
            if ( null === $page || ! \current_user_can( $page['capability'] ) ) {
                throw Definitions::refused( sprintf( 'ASE has no published options page with the menu slug "%s" that this account may use.', $slug ) );
            }
            return new self( 'post', $page['id'], array( 'options_page' => $slug ) );
        }
        $name = (string) key( $sent );
        $id   = (int) $sent[ $name ];
        if ( 'term_id' === $name ) {
            if ( ! \get_term( $id ) instanceof \WP_Term || ! \current_user_can( 'edit_term', $id ) ) {
                throw Definitions::refused( sprintf( 'There is no term %d this account may edit.', $id ) );
            }
            return new self( 'term', $id, array( 'term_id' => $id ) );
        }
        $type = (string) \get_post_type( $id );
        if ( '' === $type || 'revision' === $type || 'asenha_options_page' === $type || in_array( $type, array_column( Definitions::KINDS, 'type' ), true ) || ! \current_user_can( 'edit_post', $id ) ) {
            throw Definitions::refused( sprintf( 'There is no post %d with field values this account may edit.', $id ) );
        }
        return new self( 'post', $id, array( 'post_id' => $id ) );
    }

    public static function meta_names( string $store, int $id, string $subtype = '', bool $copy = false ): array {
        $names = array();
        if ( 'term' === $store && 0 !== $id && ! \get_term( $id ) instanceof \WP_Term ) {
            return $names;
        }
        $target = new self( $store, $id, array(), $subtype, $copy );
        foreach ( $target->fields as $field ) {
            if ( ! \cfgroup_conditional_logic::is_layout_type( $field['type'] ) ) {
                $name           = (string) $field['name'];
                $names[ $name ] = ( $names[ $name ] ?? true ) && ! in_array( (int) $field['group_id'], $target->hidden, true );
            }
        }
        return $names;
    }

    public function named(): array {
        return $this->named;
    }

    public function all_fields(): array {
        return $this->fields;
    }

    public function fields(): array {
        return $this->visible;
    }

    public function raw_values(): array {
        Ase::forget();
        if ( array() === $this->groups ) {
            return array();
        }
        $values = Ase::cfg()->api->get_fields( $this->id, array( 'format' => 'raw' ), $this->store );
        return is_array( $values ) ? $values : array();
    }

    public function shown( array $raw, array $names ): array {
        $shown = array();
        foreach ( array_intersect_key( $this->visible, array_flip( $names ) ) as $name => $field ) {
            $shown[ $name ] = Value_Codec::shown( $field, $raw[ $name ] ?? null, $this->fields );
        }
        return $shown;
    }

    public function save( array $values, array $stored, callable $keep ): array {
        $dropped = array();
        if ( 'term' === $this->store ) {
            $values += array_intersect_key( $stored, $this->visible );
            $this->require_sole_names( array_keys( $values ) );
            $payload = $this->payload( $values, 'id' );
            $this->require_visible( $payload );
            $keep();
            Ase::cfg()->save_for_term(
                Ase::slash( $payload ),
                array( 'ID' => $this->id ),
                array(
                    'format'       => 'input',
                    'field_groups' => $this->groups,
                )
            );
            \clean_term_cache( $this->id );
        } else {
            Events_Manager_Posts::refuse_owned( $this->id );
            $values += $this->sharing_names( array_keys( $values ), $stored );
            $this->require_sole_names( array_keys( $values ) );
            $payload = $this->payload( $values, 'name' );
            $dropped = $this->unowned_rows( array_keys( $values ) );
            $keep();
            Ase::cfg()->save( Ase::slash( $payload ), array( 'ID' => $this->id ), array( 'format' => 'api' ) );
            \clean_post_cache( $this->id );
        }
        \wp_cache_delete( $this->id, 'term' === $this->store ? 'term_meta' : 'post_meta' );
        return $dropped;
    }

    public function post_id(): int {
        return (int) ( $this->named['post_id'] ?? 0 );
    }

    private function sharing_names( array $names, array $stored ): array {
        $kept = array();
        do {
            $found = false;
            $lost  = array();
            foreach ( $this->fields as $field ) {
                if ( in_array( $this->tops[ $field['id'] ], $names, true ) ) {
                    $lost[] = strtolower( (string) $field['name'] );
                }
            }
            foreach ( $this->fields as $field ) {
                $top = $this->tops[ $field['id'] ];
                if ( in_array( $top, $names, true ) || ! in_array( strtolower( (string) $field['name'] ), $lost, true ) || \cfgroup_conditional_logic::is_layout_type( $field['type'] ) ) {
                    continue;
                }
                $names[] = $top;
                $found   = true;
                if ( ! array_key_exists( $top, $stored ) ) {
                    continue;
                }
                if ( ! isset( $this->visible[ $top ] ) ) {
                    throw Definitions::refused( sprintf( 'Field "%s" shares its name with a field this account cannot see, and ASE\'s save would delete that field\'s value.', $field['name'] ) );
                }
                $kept[ $top ] = $stored[ $top ];
            }
        } while ( $found );
        return $kept;
    }

    private function unowned_rows( array $names ): array {
        $keys = array();
        foreach ( $this->fields as $field ) {
            if ( in_array( $this->tops[ $field['id'] ], $names, true ) ) {
                $keys[] = (string) $field['name'];
            }
        }
        $rows = Ase::rows_named( $this->id, $keys );
        if ( null === $rows ) {
            throw Definitions::refused( 'The stored values ASE\'s save would replace could not be read.' );
        }
        $unowned = array();
        foreach ( $rows as $row ) {
            if ( null === $row->field_id ) {
                $unowned[ $row->meta_key ][] = (string) $row->meta_value;
            } elseif ( ! isset( $this->tops[ (int) $row->field_id ] ) ) {
                throw Definitions::refused( sprintf( 'This post also holds a value of another ASE field named "%s", whose field group does not apply to it now, and ASE\'s save would delete that value. Rename one of the two fields first.', $row->meta_key ) );
            }
        }
        return $unowned;
    }

    private function require_sole_names( array $names ): void {
        $seen = array();
        foreach ( $this->fields as $field ) {
            if ( ! in_array( $this->tops[ $field['id'] ], $names, true ) || \cfgroup_conditional_logic::is_layout_type( $field['type'] ) ) {
                continue;
            }
            $key = $field['parent_id'] . ':' . strtolower( (string) $field['name'] );
            if ( isset( $seen[ $key ] ) ) {
                throw Definitions::refused( sprintf( 'Two ASE fields here are named "%s", and ASE reads and writes them as one. Rename one first.', $field['name'] ) );
            }
            $seen[ $key ] = true;
        }
    }

    private function require_visible( array $payload ): void {
        $by_id = array_column( $this->fields, null, 'id' );
        $tops  = array();
        foreach ( $by_id as $id => $field ) {
            if ( 0 === (int) $field['parent_id'] ) {
                $tops[ $id ] = (object) $field;
            }
        }
        $visible = \cfgroup_conditional_logic::compute_visibility_map( $tops, $payload );
        foreach ( $payload as $id => $value ) {
            if ( isset( $visible[ $id ] ) && ! $visible[ $id ] && $this->holds( $value ) ) {
                throw Definitions::refused( sprintf( 'ASE\'s conditional rules hide field "%s" with these values, and its save for terms would drop that field\'s value. Clear it in the same call, or send values that show it.', $by_id[ $id ]['name'] ) );
            }
            if ( 'repeater' === $by_id[ $id ]['type'] ) {
                $this->require_visible_rows( (int) $id, $value, $by_id );
            }
        }
    }

    private function require_visible_rows( int $repeater, array $rows, array $by_id ): void {
        $siblings = array();
        foreach ( $by_id as $id => $field ) {
            if ( $repeater === (int) $field['parent_id'] ) {
                $siblings[ $id ] = $field;
            }
        }
        foreach ( $rows as $index => $row ) {
            $visible = \cfgroup_conditional_logic::compute_repeater_row_visibility_map( $repeater, $siblings, $row );
            foreach ( $row as $id => $value ) {
                if ( isset( $visible[ $id ] ) && ! $visible[ $id ] && $this->holds( $value ) ) {
                    throw Definitions::refused( sprintf( 'ASE\'s conditional rules hide "%1$s" in row %2$d of "%3$s" with these values, and its save for terms would drop it.', $by_id[ $id ]['name'], $index, $by_id[ $repeater ]['name'] ) );
                }
                if ( 'repeater' === $by_id[ $id ]['type'] ) {
                    $this->require_visible_rows( (int) $id, $value, $by_id );
                }
            }
        }
    }

    private function holds( $part ): bool {
        $holds = false;
        $part  = array( $part );
        array_walk_recursive(
            $part,
            static function ( $value ) use ( &$holds ): void {
                $holds = $holds || '' !== (string) $value;
            }
        );
        return $holds;
    }

    private function payload( array $values, string $key ): array {
        $payload = array();
        foreach ( $this->fields as $field ) {
            if ( 0 === (int) $field['parent_id'] && array_key_exists( $field['name'], $values ) && ! \cfgroup_conditional_logic::is_layout_type( $field['type'] ) ) {
                $payload[ $field[ $key ] ] = $this->payload_part( $field, $values[ $field['name'] ], $key );
            }
        }
        return $payload;
    }

    private function payload_part( array $field, $raw, string $key ): array {
        if ( ! isset( Ase::cfg()->fields[ $field['type'] ] ) ) {
            throw Definitions::refused( sprintf( 'Field "%1$s", which ASE\'s save writes with this one, is of type "%2$s", which ASE does not have now.', $field['name'], $field['type'] ) );
        }
        if ( 'repeater' !== $field['type'] ) {
            if ( is_string( $raw ) && $raw !== Ase::cfg()->fields[ $field['type'] ]->pre_save( $raw, (object) $field ) ) {
                throw Definitions::refused( sprintf( 'ASE\'s save would change the stored value "%1$s" of field "%2$s", which it writes with this one.', $raw, $field['name'] ) );
            }
            return array( 'value' => $raw );
        }
        $subs = array_column( Value_Codec::children( $field, $this->fields ), null, 'name' );
        $rows = array();
        foreach ( is_array( $raw ) ? array_values( $raw ) : array() as $row ) {
            $part = array();
            foreach ( (array) $row as $name => $value ) {
                if ( ! isset( $subs[ $name ] ) || 'value' === $name ) {
                    throw Definitions::refused( sprintf( 'A stored row of "%1$s" holds "%2$s", which ASE\'s save cannot be sent, so it would be lost.', $field['name'], $name ) );
                }
                $part[ $subs[ $name ][ $key ] ] = $this->payload_part( $subs[ $name ], $value, $key );
            }
            $rows[] = $part;
        }
        return $rows;
    }
}
