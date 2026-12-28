<?php
namespace Easy_MCP_AI\Meta;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Meta_Write_Watch {

    const OPERATIONS = array( 'add', 'update', 'delete' );

    const REASON = 'WordPress did not store the value sent for %s: a plugin answered the write as done without storing it.';

    const ANSWERED = 'answered';

    const LATE = 'late';

    const STORED = 'stored';

    const ANY_VALUE = 'any';

    private $meta_type;

    private $sent;

    private $object_id;

    private $blog_id = 0;

    private $before = array();

    private $answered = array();

    private $blocked = array();

    private $tried = array();

    public function __construct( string $meta_type, array $sent, int $object_id = 0 ) {
        $this->meta_type = $meta_type;
        $this->sent      = $sent;
        $this->object_id = $object_id;
    }

    public function during( callable $callback ) {
        $this->blog_id = get_current_blog_id();
        if ( $this->object_id > 0 ) {
            foreach ( array_keys( $this->sent ) as $meta_key ) {
                $this->before[ $this->object_id ][ (string) $meta_key ] = self::stored( $this->meta_type, $this->object_id, (string) $meta_key );
            }
        }
        $writes = Other_Table_Writes::start( $this->meta_type );
        $began  = array();
        $hooks  = array();
        foreach ( self::OPERATIONS as $operation ) {
            $hook    = "{$operation}_{$this->meta_type}_metadata";
            $hooks[] = array(
                $hook,
                function ( $check, $written_id, $meta_key, $meta_value = null ) use ( $hook, $writes, &$began ) {
                    $this->tried[ (int) $written_id ][ (string) $meta_key ][] = $meta_value;
                    if ( $this->watches( (int) $written_id, (string) $meta_key ) ) {
                        $began[ $hook . '|' . (int) $written_id . '|' . $meta_key ][] = $writes->count();
                        if ( ! isset( $this->before[ (int) $written_id ][ (string) $meta_key ] ) ) {
                            $this->before[ (int) $written_id ][ (string) $meta_key ] = self::stored( $this->meta_type, (int) $written_id, (string) $meta_key );
                        }
                    }
                    return $check;
                },
                PHP_INT_MIN,
            );
            $hooks[] = array(
                $hook,
                function ( $check, $written_id, $meta_key, $meta_value ) use ( $hook, $operation, $writes, &$began ) {
                    $chain = $hook . '|' . (int) $written_id . '|' . $meta_key;
                    if ( ! empty( $began[ $chain ] ) ) {
                        $this->record( $operation, $check, (int) $written_id, (string) $meta_key, $meta_value, $writes->count() > array_pop( $began[ $chain ] ) );
                    }
                    return $check;
                },
                PHP_INT_MAX,
            );
        }
        foreach ( $hooks as list( $hook, $callable, $priority ) ) {
            add_filter( $hook, $callable, $priority, 4 );
        }
        try {
            return $callback();
        } finally {
            foreach ( $hooks as list( $hook, $callable, $priority ) ) {
                remove_filter( $hook, $callable, $priority );
            }
            $writes->stop();
        }
    }

    private function watches( int $written_id, string $meta_key ): bool {
        return ( 0 === $this->object_id || $written_id === $this->object_id ) && array_key_exists( $meta_key, $this->sent ) && get_current_blog_id() === $this->blog_id;
    }

    private function record( string $operation, $check, int $written_id, string $meta_key, $meta_value, bool $wrote_elsewhere ): void {
        if ( null === $check ) {
            if ( 'update' !== $operation || array() !== $this->before[ $written_id ][ $meta_key ] ) {
                $this->blocked[ $written_id ][ $meta_key ] = false;
            }
            return;
        }
        if ( $wrote_elsewhere ) {
            $this->blocked[ $written_id ][ $meta_key ] = false;
            return;
        }
        $this->blocked[ $written_id ][ $meta_key ] = $this->blocked[ $written_id ][ $meta_key ] ?? true;
        $sent                                      = $this->sent[ $meta_key ];
        if ( null === $sent ? 'delete' === $operation : 'delete' !== $operation && ( self::ANY_VALUE === $sent || self::among( $meta_value, $sent ) ) ) {
            $this->answered[ $written_id ][ $meta_key ][] = $meta_value;
        }
    }

    public function verdict( int $object_id ): array {
        $switched = get_current_blog_id() !== $this->blog_id && function_exists( 'switch_to_blog' );
        if ( $switched ) {
            switch_to_blog( $this->blog_id );
        }
        try {
            $unstored  = array();
            $untouched = array();
            foreach ( array_keys( array_filter( $this->blocked[ $object_id ] ?? array() ) ) as $meta_key ) {
                $meta_key = (string) $meta_key;
                $after    = self::stored( $this->meta_type, $object_id, $meta_key );
                if ( ! self::identical( $after, $this->before[ $object_id ][ $meta_key ] ) ) {
                    continue;
                }
                $untouched[] = $meta_key;
                if ( isset( $this->answered[ $object_id ][ $meta_key ] ) && $this->kept_out( $meta_key, $this->answered[ $object_id ][ $meta_key ], $after ) ) {
                    $unstored[] = $meta_key;
                }
            }
        } finally {
            if ( $switched ) {
                restore_current_blog();
            }
        }
        return array( $unstored, $untouched );
    }

    private function kept_out( string $meta_key, array $answered, array $after ): bool {
        if ( null === $this->sent[ $meta_key ] ) {
            return array() !== $after;
        }
        if ( array() === $after && array() === array_filter( $answered, array( __CLASS__, 'needs_a_row' ) ) ) {
            return false;
        }
        if ( is_array( $this->sent[ $meta_key ] ) && self::all_stored( $this->sent[ $meta_key ], $after ) ) {
            return false;
        }
        return ! self::all_stored( $answered, $after );
    }

    private static function needs_a_row( $value ): bool {
        return is_array( $value ) || ! empty( $value );
    }

    public static function unstored_keys( string $meta_type, int $object_id, array $sent, callable $callback, ?callable $created = null ): array {
        $watch  = new self( $meta_type, $sent, $object_id );
        $result = $watch->during( $callback );
        if ( 0 === $object_id && null !== $created ) {
            $object_id = (int) $created( $result );
        }
        list( $unstored, $untouched ) = $watch->verdict( $object_id );
        return array( $result, $unstored, $untouched );
    }

    public static function unstored_names( string $meta_type, int $object_id, string $subtype, array $meta, callable $request, ?callable $created = null ): array {
        if ( 'comment' === $meta_type ) {
            $subtype = 'comment';
        }
        $registered = array_merge( (array) get_registered_meta_keys( $meta_type ), '' === $subtype ? array() : (array) get_registered_meta_keys( $meta_type, $subtype ) );
        $sent       = array();
        $names      = array();
        foreach ( Sent_Meta_Keys::written_keys( $meta, $meta_type, $subtype ) as $meta_key => $name ) {
            $args = is_array( $registered[ $meta_key ] ?? null ) ? $registered[ $meta_key ] : array();
            $rest = is_array( $args['show_in_rest'] ?? null ) ? $args['show_in_rest'] : array();
            $single = ! empty( array_key_exists( 'single', $rest ) ? $rest['single'] : ( $args['single'] ?? false ) );
            $value  = $meta[ $name ];
            if ( null === $value || ( ! $single && array() === $value ) ) {
                $sent[ (string) $meta_key ] = null;
            } elseif ( ! $single && is_array( $value ) ) {
                $sent[ (string) $meta_key ] = array_values( $value );
            } else {
                $sent[ (string) $meta_key ] = array( $value );
            }
            $names[ (string) $meta_key ] = $name;
        }
        $watch  = new self( $meta_type, $sent, $object_id );
        $result = $watch->during( $request );
        if ( 0 === $object_id && null !== $created ) {
            $object_id = (int) $created( $result );
        }
        list( $unstored, $untouched ) = $watch->verdict( $object_id );
        $maybe_saved                  = array_diff_key( $names, array_flip( $untouched ) );
        $found                        = array_fill_keys( array_diff( array_intersect_key( $names, array_flip( $unstored ) ), $maybe_saved ), self::ANSWERED );
        $tried                        = $watch->tried[ $object_id ] ?? array();
        $carried                      = Sent_Meta_Keys::written_keys( $meta, $meta_type, $subtype );
        foreach ( array_diff( array_keys( $meta ), $names ) as $name ) {
            $keys  = array_keys( $carried, (string) $name, true );
            $rows  = self::stored( $meta_type, $object_id, (string) $name );
            $holds = null === $meta[ $name ] ? array() === $rows : self::all_stored( array( $meta[ $name ] ), $rows );
            if ( $holds && isset( $tried[ $name ] ) && ( null === $meta[ $name ] || self::all_stored( array( $meta[ $name ] ), $tried[ $name ] ) ) ) {
                $found[ $name ] = self::STORED;
            } elseif ( ! $holds && array() !== $keys && array() === array_intersect( $keys, array_keys( $tried ) ) ) {
                $found[ $name ] = self::LATE;
            }
        }
        return array( $result, $found );
    }

    public static function dropped( string $meta_type, int $object_id, string $meta_key, $value, callable $write ): array {
        list( $answer, $unstored ) = self::unstored_keys( $meta_type, $object_id, array( $meta_key => null === $value ? null : array( $value ) ), $write );
        return array( $answer, array() !== $unstored );
    }

    public static function with_not_stored( array $reply, array $not_stored ): array {
        if ( array() !== $not_stored ) {
            $reply['not_stored'] = $not_stored;
            $reply['notice']     = sprintf( self::REASON, implode( ', ', $not_stored ) );
        }
        return $reply;
    }

    public static function row_dropped( string $meta_type, int $meta_id, callable $write ): array {
        $hook     = "update_{$meta_type}_metadata_by_mid";
        $before   = get_metadata_by_mid( $meta_type, $meta_id );
        $writes   = Other_Table_Writes::start( $meta_type );
        $began    = 0;
        $answered = false;
        $first    = static function ( $check, $written_id ) use ( $meta_id, $writes, &$began ) {
            if ( (int) $written_id === $meta_id ) {
                $began = $writes->count();
            }
            return $check;
        };
        $last     = static function ( $check, $written_id ) use ( $meta_id, $writes, &$began, &$answered ) {
            if ( (int) $written_id === $meta_id ) {
                $answered = null !== $check && $writes->count() === $began;
            }
            return $check;
        };
        add_filter( $hook, $first, PHP_INT_MIN, 2 );
        add_filter( $hook, $last, PHP_INT_MAX, 2 );
        try {
            $answer = $write();
        } finally {
            remove_filter( $hook, $first, PHP_INT_MIN );
            remove_filter( $hook, $last, PHP_INT_MAX );
            $writes->stop();
        }
        return array( $answer, $answered && self::identical( array( get_metadata_by_mid( $meta_type, $meta_id ) ), array( $before ) ) );
    }

    private static function stored( string $meta_type, int $object_id, string $meta_key ): array {
        $stored = get_metadata_raw( $meta_type, $object_id, $meta_key );
        if ( null === $stored ) {
            return array();
        }
        return is_array( $stored ) ? $stored : array( $stored );
    }

    private static function identical( array $after, array $before ): bool {
        try {
            return serialize( $after ) === serialize( $before ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- an exact comparison of two reads, never stored.
        } catch ( \Throwable $e ) {
            return false;
        }
    }

    private static function all_stored( array $values, array $stored ): bool {
        foreach ( $values as $value ) {
            foreach ( $stored as $row ) {
                if ( self::is_row_of( $value, $row ) ) {
                    continue 2;
                }
            }
            return false;
        }
        return true;
    }

    private static function is_row_of( $value, $row ): bool {
        return is_scalar( $value ) || null === $value ? self::same_value( $value, $row ) : self::identical( array( $value ), array( $row ) );
    }

    private static function among( $value, array $candidates ): bool {
        foreach ( $candidates as $candidate ) {
            if ( self::same_value( $value, $candidate ) ) {
                return true;
            }
        }
        return false;
    }

    private static function same_value( $value, $other ): bool {
        if ( is_object( $value ) ) {
            $value = (array) $value;
        }
        if ( is_object( $other ) ) {
            $other = (array) $other;
        }
        if ( is_array( $value ) || is_array( $other ) ) {
            if ( ! is_array( $value ) || ! is_array( $other ) || count( $value ) !== count( $other ) || array() !== array_diff_key( $value, $other ) ) {
                return false;
            }
            foreach ( $value as $index => $item ) {
                if ( ! self::same_value( $item, $other[ $index ] ) ) {
                    return false;
                }
            }
            return true;
        }
        return ( is_scalar( $value ) ? (string) $value : '' ) === ( is_scalar( $other ) ? (string) $other : '' );
    }
}
