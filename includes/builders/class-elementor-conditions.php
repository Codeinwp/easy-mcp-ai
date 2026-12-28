<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Elementor_Conditions {

    public static function of( object $document ): array {
        $stored = $document->get_main_meta( Elementor_Template_Meta::CONDITIONS );
        $texts  = is_array( $stored ) ? array_values( array_filter( $stored, 'is_string' ) ) : array();
        return array_map(
            static function ( string $condition ): string {
                return rtrim( $condition, '/' );
            },
            $texts
        );
    }

    public static function checked( array $sent, array &$problems ): array {
        $config  = self::manager()->get_conditions_config();
        $checked = array();
        foreach ( $sent as $condition ) {
            if ( ! is_string( $condition ) ) {
                $problems[] = '`conditions` must be a list of texts such as "include/general"';
                continue;
            }
            $condition = trim( $condition, '/ ' );
            $problem   = self::problem( explode( '/', $condition ), $config );
            if ( null !== $problem ) {
                $problems[] = sprintf( '`conditions`: "%1$s" %2$s', $condition, $problem );
                continue;
            }
            $checked[] = $condition;
        }
        return array_values( array_unique( $checked ) );
    }

    public static function save( object $document, array $conditions ): bool {
        $parts = array_map(
            static function ( string $condition ): array {
                return explode( '/', $condition );
            },
            $conditions
        );
        self::manager()->save_conditions( (int) $document->get_main_id(), $parts );
        return self::of( $document ) === $conditions;
    }

    public static function include_a_page( array $conditions ): bool {
        foreach ( preg_grep( '#^include/#', $conditions ) as $condition ) {
            if ( array() === array_intersect( array( 'exclude/general', 'exclude' . substr( $condition, strlen( 'include' ) ) ), $conditions ) ) {
                return true;
            }
        }
        return false;
    }

    public static function choices(): array {
        $choices = array();
        foreach ( self::manager()->get_conditions_config() as $name => $condition ) {
            $choice = array(
                'name'  => (string) $name,
                'label' => (string) ( $condition['all_label'] ?? $condition['label'] ?? $name ),
            );
            if ( ! empty( $condition['sub_conditions'] ) ) {
                $choice['sub_names'] = array_values( $condition['sub_conditions'] );
            }
            if ( self::takes_id( $condition ) ) {
                $choice['takes_id'] = true;
            }
            $choices[] = $choice;
        }
        return $choices;
    }

    public static function conflicts( array $conditions, string $location, int $id ): array {
        $conflicts = array();
        foreach ( $conditions as $condition ) {
            $others = array();
            foreach ( self::manager()->get_conditions_conflicts_by_location( $condition, $location, $id ) as $other ) {
                $others[] = array(
                    'id'    => (int) $other['template_id'],
                    'title' => (string) get_post_field( 'post_title', (int) $other['template_id'], 'raw' ),
                );
            }
            if ( array() !== $others ) {
                $conflicts[] = array(
                    'condition' => $condition,
                    'templates' => $others,
                );
            }
        }
        return $conflicts;
    }

    private static function problem( array $parts, array $config ): ?string {
        $type = $parts[0];
        $name = $parts[1] ?? '';
        if ( ! in_array( $type, array( 'include', 'exclude' ), true ) || ! isset( $config[ $name ] ) || count( $parts ) > 4 ) {
            return 'is not a condition: write "include" or "exclude", a condition\'s name, and where it has them a sub name and an ID, such as "include/singular/page/12"';
        }
        if ( ! isset( $parts[2] ) ) {
            return null;
        }
        $sub_names = $config[ $name ]['sub_conditions'];
        foreach ( $sub_names as $sub_name ) {
            $sub_names = array_merge( $sub_names, $config[ $sub_name ]['sub_conditions'] ?? array() );
        }
        if ( ! in_array( $parts[2], $sub_names, true ) ) {
            return array() === $sub_names
                ? sprintf( 'names "%1$s", which "%2$s" does not have', $parts[2], $name )
                : sprintf( 'names "%1$s"; "%2$s" has %3$s', $parts[2], $name, implode( ', ', $sub_names ) );
        }
        if ( isset( $parts[3] ) && ! self::takes_id( $config[ $parts[2] ] ?? array() ) ) {
            return sprintf( 'has an ID, which "%s" does not take', $parts[2] );
        }
        return isset( $parts[3] ) && ! preg_match( '/^[1-9][0-9]*\z/', $parts[3] ) ? 'must end in a numeric ID' : null;
    }

    private static function takes_id( array $condition ): bool {
        return ! empty( $condition['controls'] );
    }

    private static function manager(): object {
        return \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager();
    }
}
