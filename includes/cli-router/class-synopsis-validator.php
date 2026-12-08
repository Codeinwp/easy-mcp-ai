<?php
namespace Easy_MCP_AI\Cli_Router;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Synopsis_Validator {

    public static function validate( array $leaf, array $args, array $assoc, Output $out, array $config = array() ): array {
        $spec    = isset( $leaf['params'] ) && is_array( $leaf['params'] ) ? $leaf['params'] : array();
        $command = 'wp ' . $leaf['command'];

        $assoc = self::resolve_arg_aliases( $assoc, self::aliases( $spec, $out ), self::repeating_params( $spec ) );

        $provided = array();
        foreach ( array_keys( $assoc ) as $name ) {
            if ( ! is_numeric( $name ) ) {
                $provided[ $name ] = true;
            }
        }

        self::warn_invalid_synopsis_parts( $spec, $command, $out );
        self::require_enough_positionals( $spec, $args, $leaf, $out );
        self::refuse_unknown_positionals( $spec, $args, $out );

        $assoc  = self::last_values( $spec, $assoc );
        $given  = $assoc;
        $errors = array(
            'fatal'   => self::apply_defaults( $spec, $args, $assoc, $out ),
            'warning' => array(),
        );

        list( $returned, $to_unset ) = self::validate_assoc( $spec, array_merge( $config, $assoc ) );
        foreach ( array( 'fatal', 'warning' ) as $error_type ) {
            $errors[ $error_type ] = array_merge( $errors[ $error_type ], $returned[ $error_type ] );
        }

        if ( 'help' !== $leaf['name'] ) {
            list( $fatal, $warnings ) = self::unknown_assoc_errors( $spec, $assoc );
            foreach ( $fatal as $error ) {
                $errors['fatal'][] = $error;
            }
            foreach ( $warnings as $warning ) {
                $errors['warning'][] = $warning;
            }
        }

        self::report( $spec, $errors, $out );

        foreach ( $to_unset as $key ) {
            unset( $assoc[ $key ] );
        }

        self::warn_deprecated( $leaf, $spec, $provided, $out );

        return array(
            'args'  => $args,
            'assoc' => $assoc,
            'given' => $given,
        );
    }

    private static function aliases( array $spec, Output $out ): array {
        $assoc_flag_names = array();
        foreach ( $spec as $param ) {
            if ( in_array( $param['type'], array( 'assoc', 'flag' ), true ) && isset( $param['name'] ) && '' !== $param['name'] ) {
                $assoc_flag_names[] = (string) $param['name'];
            }
        }
        $assoc_flag_names = array_values( array_unique( array_merge( $assoc_flag_names, Catalog::global_assoc_names() ) ) );

        $aliases = array();
        foreach ( $spec as $param ) {
            if ( empty( $param['aliases'] ) || ! is_array( $param['aliases'] ) || ! isset( $param['name'] ) || '' === $param['name'] ) {
                continue;
            }
            $param_name = (string) $param['name'];
            foreach ( $param['aliases'] as $alias ) {
                $alias = (string) $alias;
                if ( isset( $aliases[ $alias ] ) && $aliases[ $alias ] !== $param_name ) {
                    $out->warning( sprintf( "Alias '%s' for parameter '%s' conflicts with existing alias for parameter '%s'. Skipping.", $alias, $param_name, $aliases[ $alias ] ) );
                    continue;
                }
                if ( in_array( $alias, $assoc_flag_names, true ) && $alias !== $param_name ) {
                    $out->warning( sprintf( "Alias '%s' for parameter '%s' conflicts with an existing parameter name. Skipping.", $alias, $param_name ) );
                    continue;
                }
                $aliases[ $alias ] = $param_name;
            }
        }
        return $aliases;
    }

    private static function repeating_params( array $spec ): array {
        $repeating = array();
        foreach ( $spec as $param ) {
            if ( 'assoc' === $param['type'] && ! empty( $param['repeating'] ) && isset( $param['name'] ) && '' !== $param['name'] ) {
                $repeating[ (string) $param['name'] ] = true;
            }
        }
        return $repeating;
    }

    private static function resolve_arg_aliases( array $assoc_args, array $aliases, array $repeating_params ): array {
        if ( empty( $aliases ) ) {
            return $assoc_args;
        }

        $resolved_args = array();
        foreach ( $assoc_args as $key => $value ) {
            if ( ! isset( $aliases[ $key ] ) ) {
                $resolved_args[ $key ] = $value;
            }
        }

        foreach ( $assoc_args as $key => $value ) {
            if ( ! isset( $aliases[ $key ] ) ) {
                continue;
            }
            $canonical_key = $aliases[ $key ];
            if ( ! array_key_exists( $canonical_key, $resolved_args ) ) {
                $resolved_args[ $canonical_key ] = $value;
            } elseif ( ! empty( $repeating_params[ $canonical_key ] ) ) {
                $existing = $resolved_args[ $canonical_key ];
                if ( ! is_array( $existing ) ) {
                    $existing = array( $existing );
                }
                $alias_values                    = is_array( $value ) ? $value : array( $value );
                $resolved_args[ $canonical_key ] = array_merge( $existing, $alias_values );
            }
        }

        return $resolved_args;
    }

    private static function last_values( array $spec, array $assoc ): array {
        foreach ( $spec as $param ) {
            if ( 'assoc' !== $param['type'] || ! empty( $param['repeating'] ) ) {
                continue;
            }
            $name = $param['name'];
            if ( isset( $assoc[ $name ] ) && is_array( $assoc[ $name ] ) && count( $assoc[ $name ] ) > 0 ) {
                $assoc[ $name ] = $assoc[ $name ][ count( $assoc[ $name ] ) - 1 ];
            }
        }
        return $assoc;
    }

    private static function warn_deprecated( array $leaf, array $spec, array $provided, Output $out ): void {
        $cmd = (string) $leaf['command'];
        if ( isset( $leaf['deprecated'] ) ) {
            $warning = sprintf( 'The `%s` command is deprecated.', $cmd );
            if ( '' !== $leaf['deprecated'] ) {
                $warning .= ' ' . $leaf['deprecated'];
            }
            $out->warning( $warning );
        }

        foreach ( $spec as $param ) {
            if ( 'assoc' !== $param['type'] || ! isset( $param['deprecated'] ) || ! isset( $provided[ $param['name'] ] ) ) {
                continue;
            }
            $warning = sprintf( 'The `--%s` argument for `%s` is deprecated.', $param['name'], $cmd );
            if ( '' !== $param['deprecated'] ) {
                $warning .= ' ' . $param['deprecated'];
            }
            $out->warning( $warning );
        }
    }

    private static function warn_invalid_synopsis_parts( array $spec, string $command, Output $out ): void {
        foreach ( $spec as $param ) {
            if ( 'unknown' === $param['type'] ) {
                $out->warning( sprintf( 'The `%s` command has an invalid synopsis part: %s', $command, $param['token'] ) );
            }
        }
    }

    private static function require_enough_positionals( array $spec, array $args, array $leaf, Output $out ): void {
        $required = 0;
        foreach ( $spec as $param ) {
            if ( 'positional' === $param['type'] && false === $param['optional'] ) {
                ++$required;
            }
        }
        if ( count( $args ) < $required ) {
            $out->line( sprintf( '%s%s %s', 'usage: ', 'wp ' . $leaf['command'], $leaf['synopsis'] ) );
            $out->halt( 1 );
        }
    }

    private static function refuse_unknown_positionals( array $spec, array $args, Output $out ): void {
        $repeating = false;
        $single    = 0;
        foreach ( $spec as $param ) {
            if ( 'positional' !== $param['type'] ) {
                continue;
            }
            if ( true === $param['repeating'] ) {
                $repeating = true;
            } else {
                ++$single;
            }
        }
        $unknown_positionals = $repeating ? array() : array_slice( $args, $single );
        if ( ! empty( $unknown_positionals ) ) {
            $out->error( 'Too many positional arguments: ' . implode( ' ', $unknown_positionals ) );
        }
    }

    private static function apply_defaults( array $spec, array &$args, array &$assoc, Output $out ): array {
        $i     = 0;
        $fatal = array();
        foreach ( $spec as $param ) {
            if ( 'positional' === $param['type'] ) {
                $i = self::positional( $param, $args, $i, $out );
            } elseif ( 'assoc' === $param['type'] ) {
                $error = self::assoc( $param, $assoc );
                if ( null !== $error ) {
                    $fatal[ $param['name'] ] = $error;
                }
            }
        }
        return $fatal;
    }

    private static function positional( array $param, array &$args, int $i, Output $out ): int {
        if ( ! isset( $args[ $i ] ) && isset( $param['default'] ) ) {
            $args[ $i ] = $param['default'];
        }
        if ( ! isset( $param['options'] ) ) {
            return $i + 1;
        }
        if ( empty( $param['repeating'] ) ) {
            self::check_positional_option( $args, $i, $param['options'], $out );
            return $i + 1;
        }
        do {
            self::check_positional_option( $args, $i, $param['options'], $out );
            ++$i;
        } while ( isset( $args[ $i ] ) );
        return $i + 1;
    }

    private static function check_positional_option( array $args, int $i, array $options, Output $out ): void {
        // phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict -- loose, as WP-CLI.
        if ( isset( $args[ $i ] ) && ! in_array( $args[ $i ], $options ) ) {
            $out->error( 'Invalid value specified for positional arg.' );
        }
    }

    private static function assoc( array $param, array &$assoc ): ?string {
        $name = $param['name'];
        if ( ! isset( $assoc[ $name ] ) && isset( $param['default'] ) ) {
            $assoc[ $name ] = $param['default'];
        }
        if ( ! isset( $assoc[ $name ], $param['options'] ) || ! is_array( $param['options'] ) ) {
            return null;
        }
        $value = $assoc[ $name ];
        if ( is_array( $value ) ) {
            foreach ( $value as $single_value ) {
                // phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict -- loose, as WP-CLI.
                if ( ! in_array( $single_value, $param['options'] ) ) {
                    return "Invalid value '{$single_value}' specified for '{$name}'";
                }
            }
            return null;
        }
        return self::is_valid_option( $value, $param['options'] ) ? null : "Invalid value specified for '{$name}'";
    }

    private static function is_valid_option( $value, array $options ): bool {
        // phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict -- loose, as WP-CLI.
        if ( in_array( $value, $options ) ) {
            return true;
        }
        $values = array_map( 'trim', explode( ',', (string) $value ) );
        $count  = count( $values );
        return $count > 1
            && count(
                array_filter(
                    $values,
                    static function ( string $v ) use ( $options ): bool {
                        return in_array( $v, $options, true );
                    }
                )
            ) === $count;
    }

    private static function validate_assoc( array $spec, array $merged ): array {
        $returned = array(
            'fatal'   => array(),
            'warning' => array(),
        );
        $to_unset = array();
        foreach ( $spec as $param ) {
            if ( 'assoc' !== $param['type'] ) {
                continue;
            }
            $key = $param['name'];
            if ( ! isset( $merged[ $key ] ) ) {
                if ( ! $param['optional'] ) {
                    $returned['fatal'][ $key ] = "missing --$key parameter";
                }
            } elseif ( true === $merged[ $key ] && empty( $param['value_optional'] ) ) {
                $error_type                      = ( ! $param['optional'] ) ? 'fatal' : 'warning';
                $returned[ $error_type ][ $key ] = "--$key parameter needs a value";

                $to_unset[] = $key;
            }
        }
        return array( $returned, $to_unset );
    }

    private static function unknown_assoc_errors( array $spec, array $assoc ): array {
        $has_generic = self::has_generic( $spec );
        $parameters  = $has_generic ? self::parameters( $spec, false, array( 'assoc', 'flag' ) ) : self::parameters( $spec );
        $errors      = array();
        $warnings    = array();
        foreach ( self::unknown_assoc( $spec, $assoc ) as $key ) {
            $suggestion = Catalog::suggestion( $key, $parameters, ! $has_generic );

            if ( $has_generic ) {
                if ( '' !== $suggestion && ! self::is_prefix_of_other( $key, $suggestion ) ) {
                    $warnings[] = sprintf( '--%s looks like a typo of --%s', $key, $suggestion );
                }
                continue;
            }

            $errors[] = sprintf(
                'unknown --%s parameter%s',
                $key,
                ! empty( $suggestion ) ? PHP_EOL . "Did you mean '--{$suggestion}'?" : ''
            );
        }
        return array( $errors, $warnings );
    }

    private static function is_prefix_of_other( string $a, string $b ): bool {
        if ( $a === $b ) {
            return false;
        }
        return 0 === strpos( $a, $b ) || 0 === strpos( $b, $a );
    }

    private static function has_generic( array $spec ): bool {
        foreach ( $spec as $param ) {
            if ( 'generic' === $param['type'] ) {
                return true;
            }
        }
        return false;
    }

    private static function report( array $spec, array $errors, Output $out ): void {
        if ( ! empty( $errors['fatal'] ) ) {
            $message = 'Parameter errors:';
            foreach ( $errors['fatal'] as $key => $error ) {
                $message .= "\n {$error}";
                $desc     = self::param_desc( $spec, (string) $key );
                if ( '' !== $desc ) {
                    $message .= " ({$desc})";
                }
            }

            $out->error( $message );
        }

        foreach ( $errors['warning'] as $warning ) {
            $out->warning( $warning );
        }
    }

    private static function unknown_assoc( array $spec, array $assoc ): array {
        $known = array();
        foreach ( $spec as $param ) {
            if ( in_array( $param['type'], array( 'assoc', 'flag' ), true ) ) {
                $known[] = $param['name'];
            }
        }
        return array_values( array_diff( array_map( 'strval', array_keys( $assoc ) ), $known ) );
    }

    private static function parameters( array $spec, bool $include_global = true, array $types = array() ): array {
        $local = array();
        foreach ( $spec as $param ) {
            if ( $types && ! in_array( $param['type'], $types, true ) ) {
                continue;
            }
            if ( 'generic' !== $param['type'] && isset( $param['name'] ) && '' !== $param['name'] ) {
                $local[] = (string) $param['name'];
            }
        }
        if ( ! $include_global ) {
            return array_values( array_unique( $local ) );
        }
        return array_values( array_unique( array_merge( $local, Catalog::global_synopsis_names() ) ) );
    }

    private static function param_desc( array $spec, string $key ): string {
        foreach ( $spec as $param ) {
            if ( 'assoc' === $param['type'] && $param['name'] === $key ) {
                return isset( $param['desc'] ) ? (string) $param['desc'] : '';
            }
        }
        return '';
    }
}
