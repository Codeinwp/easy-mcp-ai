<?php

namespace Easy_MCP_AI\Meta;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Pods_Fields {

    const IN_TABLE = 'in the pod\'s own table';

    const IN_INDEX = 'in its own copy and relationship index, not in the meta rows';

    const COPY_PREFIX = '_pods_';

    const SCREENS = array(
        'post'    => 'the post\'s edit screen',
        'term'    => 'the term\'s edit screen',
        'user'    => 'the user\'s profile screen',
        'comment' => 'the comment\'s edit screen',
    );

    const SHORT_WRITE = '"%s" was not written: it is a Pods field Pods keeps outside the meta rows. Nothing was saved.';

    const SHORT_DELETE = '"%s" is a Pods field Pods keeps outside the meta rows. Nothing was deleted.';

    const SHORT_WRITE_UNNAMED = '"%s" was not written: its value is kept outside the meta rows. Nothing was saved.';

    const SHORT_DELETE_UNNAMED = '"%s" was not deleted: its value is kept outside the meta rows. Nothing was deleted.';

    public static function refusal( string $meta_type, string $subtype, string $key, bool $delete, ?string $shown = null ): ?string {
        $refused = self::refused( $meta_type, $subtype, $key, $delete, $shown );
        return null === $refused ? null : $refused[0];
    }

    private static function refused( string $meta_type, string $subtype, string $key, bool $delete, ?string $shown = null ): ?array {
        $found = self::found( $meta_type, $subtype, $key );
        if ( null === $found ) {
            return null;
        }
        list( $name, $where, $unnamed ) = $found;
        if ( null !== $shown ) {
            $named = $shown;
        } else {
            $named = $name === $key || $unnamed ? sprintf( '"%s"', $key ) : sprintf( '"%1$s" (Pods\' field "%2$s")', $key, $name );
        }
        if ( $unnamed ) {
            $text = $delete
                ? sprintf( '%s was not deleted: its value is kept outside the meta rows, so deleting the meta rows would leave the old value in place. Nothing was deleted.', $named )
                : sprintf( '%s was not written: its value is kept outside the meta rows, so a meta write would leave the old value in place.', $named );
            return array( $text, false );
        }
        $screen = self::SCREENS[ $meta_type ] ?? self::SCREENS['post'];
        $text   = $delete
            ? sprintf( '%1$s is a Pods field, and Pods keeps its value %2$s, so deleting the meta rows would leave Pods reading the old value. Clear it in Pods, on %3$s. Nothing was deleted.', $named, $where, $screen )
            : sprintf( '%1$s was not written: it is a Pods field, and Pods keeps its value %2$s, so a meta write would leave Pods reading the old value. Change it in Pods, on %3$s.', $named, $where, $screen );
        return array( $text, true );
    }

    public static function exception( string $meta_type, string $subtype, string $key, bool $delete ): ?\RuntimeException {
        $refused = self::refused( $meta_type, $subtype, $key, $delete );
        if ( null === $refused ) {
            return null;
        }
        list( $refusal, $says_pods ) = $refused;
        if ( $delete ) {
            $line = $says_pods ? self::SHORT_DELETE : self::SHORT_DELETE_UNNAMED;
        } else {
            $line = $says_pods ? self::SHORT_WRITE : self::SHORT_WRITE_UNNAMED;
        }
        $short = \Easy_MCP_AI\MCP\Refusal_Text::fit( $line, array( $key ) );
        return new \Easy_MCP_AI\MCP\Detailed_Runtime_Error( $short, $delete ? $refusal : $refusal . ' Nothing was saved.' );
    }

    public static function refuse( string $meta_type, string $subtype, string $key, bool $delete ): void {
        $refused = self::exception( $meta_type, $subtype, $key, $delete );
        if ( null !== $refused ) {
            throw $refused; // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- an exception carrying text for the tool's reply.
        }
    }

    public static function kept_elsewhere( string $meta_type, string $subtype, string $key ): ?string {
        foreach ( self::pods( $meta_type, $subtype ) as $pod ) {
            $kept = self::kept_elsewhere_in( $pod, $key );
            if ( null !== $kept ) {
                return $kept[0];
            }
        }
        return null;
    }

    private static function found( string $meta_type, string $subtype, string $key ): ?array {
        return self::found_in( self::pods( $meta_type, $subtype ), $meta_type, $key );
    }

    public static function kept_keys( string $meta_type, string $subtype, array $keys ): array {
        if ( array() === $keys ) {
            return array();
        }
        $pods = self::pods( $meta_type, $subtype );
        $kept = array();
        foreach ( $keys as $key ) {
            if ( null !== self::found_in( $pods, $meta_type, (string) $key ) ) {
                $kept[] = (string) $key;
            }
        }
        return $kept;
    }

    private static function found_in( array $pods, string $meta_type, string $key ): ?array {
        if ( array() === $pods ) {
            return null;
        }
        $known = array();
        foreach ( $pods as $pod ) {
            foreach ( self::field_names( $pod ) as $name ) {
                $known[] = $name;
                $known[] = self::COPY_PREFIX . $name;
            }
        }
        $names = array_merge( array( $key ), Meta_Key_Fold::all_folded_onto( $key, array_values( array_unique( $known ) ), Meta_Key_Fold::table( $meta_type ) ) );
        foreach ( $names as $name ) {
            $name = (string) $name;
            foreach ( $pods as $pod ) {
                $kept = self::kept_elsewhere_in( $pod, $name );
                if ( null !== $kept ) {
                    return array( $name, $kept[0], ! self::visible( $kept[1] ) );
                }
            }
        }
        return null;
    }

    private static function kept_elsewhere_in( $pod, string $key ): ?array {
        $field = self::field( $pod, $key );
        if ( null !== $field ) {
            $where = self::where( $pod, $field );
            if ( null !== $where ) {
                return array( $where, $field );
            }
        }
        if ( 0 === strpos( $key, self::COPY_PREFIX ) ) {
            $field = self::field( $pod, substr( $key, strlen( self::COPY_PREFIX ) ) );
            if ( null !== $field && self::IN_INDEX === self::where( $pod, $field ) ) {
                return array( self::IN_INDEX, $field );
            }
        }
        return null;
    }

    private static function visible( $field ): bool {
        if ( ! function_exists( 'pods_permission' ) ) {
            return false;
        }
        try {
            $group = method_exists( $field, 'get_group_object' ) ? $field->get_group_object() : null;
            if ( $group instanceof \Pods\Whatsit && ! \pods_permission( $group ) ) {
                return false;
            }
            return true === (bool) \pods_permission( $field );
        } catch ( \Throwable $e ) {
            return false;
        }
    }

    private static function pods_active(): bool {
        return function_exists( 'pods_api' ) && class_exists( '\\PodsForm' );
    }

    private static function pods( string $meta_type, string $subtype ): array {
        if ( ! self::pods_active() ) {
            return array();
        }
        $wanted = array();
        switch ( $meta_type ) {
            case 'post':
                if ( '' !== $subtype ) {
                    $wanted['post_type'] = $subtype;
                }
                if ( 'attachment' === $subtype ) {
                    $wanted['media'] = '';
                }
                break;
            case 'term':
                if ( '' !== $subtype ) {
                    $wanted['taxonomy'] = $subtype;
                }
                break;
            case 'user':
            case 'comment':
                $wanted[ $meta_type ] = '';
                break;
        }
        $pods = array();
        foreach ( $wanted as $type => $name ) {
            $params = array(
                'type'             => $type,
                'include_internal' => true,
                'bypass_cache'     => true,
            );
            if ( '' !== $name ) {
                $params['name'] = $name;
            }
            $loaded = pods_api()->load_pods( $params );
            foreach ( is_array( $loaded ) ? $loaded : array() as $pod ) {
                if ( $pod instanceof \Pods\Whatsit\Pod && ( '' === $name || $name === (string) $pod->get_name() ) ) {
                    $pods[] = $pod;
                }
            }
        }
        return $pods;
    }

    private static function field_names( $pod ): array {
        $names = array();
        foreach ( (array) $pod->get_fields() as $field ) {
            if ( $field instanceof \Pods\Whatsit\Field && ! $field instanceof \Pods\Whatsit\Object_Field && '' !== (string) $field->get_name() ) {
                $names[] = (string) $field->get_name();
            }
        }
        return $names;
    }

    private static function field( $pod, string $name ) {
        if ( '' === $name || false !== strpos( $name, '.' ) ) {
            return null;
        }
        $field = $pod->get_field( $name, null, false, false );
        if ( ! $field instanceof \Pods\Whatsit\Field || $field instanceof \Pods\Whatsit\Object_Field ) {
            return null;
        }
        return $field;
    }

    private static function where( $pod, $field ): ?string {
        if ( $field->is_relationship() && ! $field->is_simple_relationship() ) {
            return self::IN_INDEX;
        }
        return 'meta' === (string) $pod->get_storage() ? null : self::IN_TABLE;
    }
}
