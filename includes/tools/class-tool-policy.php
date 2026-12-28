<?php
namespace Easy_MCP_AI\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Tool_Policy {
    const OPTION = 'easy_mcp_ai_tool_policy';
    const HOLD_POLICIES = array( 'write_destructive', 'all', 'destructive', 'none' );
    const LOCK      = 'easy_mcp_ai_tool_policy_lock';
    const LOCK_TTL  = 30;
    const LOCK_WAIT = 2;

    private static $lock = '';

    private static $memo = array( 'set' => false, 'raw' => null, 'state' => array() );

    public static function state(): array {
        $value = \get_option( self::OPTION, null );
        if ( self::$memo['set'] && self::$memo['raw'] === $value ) {
            return self::$memo['state'];
        }
        $result     = self::normalize( $value );
        self::$memo = array( 'set' => true, 'raw' => $value, 'state' => $result );
        return $result;
    }

    private static function normalize( $value ) {
        if ( null === $value ) {
            return array();
        }
        $value = is_array( $value ) ? $value : array();
        if ( ! array_key_exists( 'known', $value ) && array() !== $value ) {
            $state = array( 'holdPolicy' => self::valid_hold_policy( $value['holdPolicy'] ?? null ) );
            if ( isset( $value['seen'] ) && is_array( $value['seen'] ) ) {
                $state['seen'] = array();
                foreach ( $value['seen'] as $name => $added ) {
                    if ( is_string( $name ) ) {
                        $state['seen'][ $name ] = true === $added;
                    }
                }
            }
            $choices = self::valid_choices( $value['choices'] ?? array() );
            if ( $choices ) {
                $state['choices'] = $choices;
            }
            return $state;
        }
        $state = array(
            'known' => array(),
            'choices' => array(),
            'holdPolicy' => self::valid_hold_policy( $value['holdPolicy'] ?? null ),
        );
        if ( array() === ( $value['known'] ?? null ) ) {
            $state['unlisted'] = true;
        }
        foreach ( (array) ( $value['known'] ?? array() ) as $name => $flags ) {
            if ( is_string( $name ) ) {
                $state['known'][ $name ] = array(
                    'held' => is_array( $flags ) && isset( $flags['held'] ) && is_bool( $flags['held'] ) ? $flags['held'] : true,
                );
            }
        }
        $state['choices'] = self::valid_choices( $value['choices'] ?? array() );
        return $state;
    }

    private static function valid_choices( $raw ): array {
        $choices = array();
        foreach ( (array) $raw as $name => $choice ) {
            if ( ! is_string( $name ) || ! is_array( $choice ) ) {
                continue;
            }
            foreach ( array( 'enabled', 'requireApproval' ) as $field ) {
                if ( array_key_exists( $field, $choice ) ) {
                    $choices[ $name ][ $field ] = is_bool( $choice[ $field ] ) ? $choice[ $field ] : 'requireApproval' === $field;
                }
            }
        }
        return $choices;
    }

    private static function valid_hold_policy( $value ) {
        return in_array( $value, self::HOLD_POLICIES, true ) ? $value : 'write_destructive';
    }

    public static function hold_policy(): string {
        return self::state()['holdPolicy'] ?? 'write_destructive';
    }

    public static function category( array $annotations, string $group = '' ): string {
        if ( in_array( $group, array( 'cli', 'rest' ), true ) ) {
            return 'unrestricted';
        }
        if ( ! empty( $annotations['readOnlyHint'] ) ) {
            return 'read';
        }
        return \Easy_MCP_AI\Approvals\Approval_Switch::annotations_destructive( $annotations ) ? 'destructive' : 'write';
    }

    public static function held_by( string $category, string $policy ): bool {
        return 'all' === $policy || ( 'write_destructive' === $policy && 'read' !== $category )
            || ( 'destructive' === $policy && in_array( $category, array( 'destructive', 'unrestricted' ), true ) );
    }

    public static function synchronize( array $categories, bool $persist = true ): array {
        list( $state, $changed, $baseline ) = self::synchronized( self::state(), $categories );
        if ( ! $changed || ! $persist ) {
            return $state;
        }
        if ( \Easy_MCP_AI\MCP\Option_Guard::is_armed() ) {
            if ( ! $baseline ) {
                self::$memo['state'] = $state;
            }
            \Easy_MCP_AI\MCP\Option_Guard::after_release(
                static function () use ( $categories ): void {
                    self::$memo = array( 'set' => false, 'raw' => null, 'state' => array() );
                    self::synchronize( $categories );
                }
            );
            return $state;
        }
        $stored = false;
        self::locked( static function () use ( $categories, &$state, &$baseline, &$stored ) {
            list( $state, $changed, $baseline, $retire_patterns ) = self::synchronized( self::fresh(), $categories );
            $stored = ! $changed || self::persist( $state );
            if ( $changed && $stored && $retire_patterns ) {
                \Easy_MCP_AI\Config::update( 'easy_mcp_ai_allowed_tool_patterns', array() );
            }
        } );
        if ( ! $stored && ! $baseline ) {
            self::$memo['state'] = $state;
        }
        return $state;
    }

    private static function synchronized( array $state, array $categories ): array {
        $first = ! isset( $state['known'] ) || ! is_array( $state['known'] );
        $added_since_seed = $first ? array_keys( array_filter( $state['seen'] ?? array() ) ) : array();
        if ( $first ) {
            $state = array( 'known' => array(), 'choices' => $state['choices'] ?? array(), 'holdPolicy' => $state['holdPolicy'] ?? 'write_destructive' );
        }
        $changed = $first;
        $baseline = $first || ! empty( $state['unlisted'] );
        unset( $state['unlisted'] );
        $before = $state;
        foreach ( $categories as $name => $category ) {
            if ( ! array_key_exists( $name, $state['known'] ) ) {
                $addition = ! $baseline || in_array( $name, $added_since_seed, true );
                $state['known'][ $name ] = array(
                    'held' => $addition && self::held_by( $category, $state['holdPolicy'] ?? 'write_destructive' ),
                );
                if ( ! $baseline ) {
                    $state = self::with_first_approval( $state, $name, $category, $before );
                }
                $changed = true;
            }
        }
        $retire_patterns = false;
        if ( $first && ! \Easy_MCP_AI\Config::is_locked( 'allowed_tool_patterns' ) ) {
            $patterns = (array) \Easy_MCP_AI\Config::get( 'allowed_tool_patterns' );
            $left_out = array();
            foreach ( $categories as $name => $category ) {
                if ( ! \Easy_MCP_AI\MCP\Server::matches_tool_patterns( $name, $patterns ) ) {
                    $left_out[] = $name;
                }
            }
            foreach ( (array) \get_option( 'easy_mcp_ai_enabled_abilities', array() ) as $slug ) {
                if ( ! is_string( $slug ) || '' === $slug ) {
                    continue;
                }
                $name = \Easy_MCP_AI\Tools\Dynamic_Tool_Registrar::build_tool_name( $slug );
                if ( ! array_key_exists( $name, $categories ) && ! \Easy_MCP_AI\MCP\Server::matches_tool_patterns( $name, $patterns ) && ! in_array( $name, $left_out, true ) ) {
                    $left_out[] = $name;
                }
            }
            $migratable = ! \Easy_MCP_AI\Config::is_locked( 'disabled_tools' );
            foreach ( $left_out as $name ) {
                if ( true === Tool_State::override_of( $name ) ) {
                    $migratable = false;
                    break;
                }
            }
            if ( $patterns && $migratable ) {
                foreach ( $left_out as $name ) {
                    $state['choices'][ $name ]['enabled'] = false;
                }
                $retire_patterns = true;
            }
        }
        return array( $state, $changed, $baseline, $retire_patterns );
    }

    private static function with_first_approval( array $state, string $name, string $category, array $before ): array {
        if ( isset( $state['choices'][ $name ]['requireApproval'] ) ) {
            return $state;
        }
        $choice = New_Tool_Approval::choice_for( $name, $category, $before );
        if ( null !== $choice ) {
            $state['choices'][ $name ]['requireApproval'] = $choice;
        }
        return $state;
    }

    public static function observe( Base_Tool $tool ): void {
        if ( self::observing() ) {
            self::synchronize( array( $tool->get_name() => self::category( $tool->get_annotations(), $tool->get_category() ) ) );
        }
    }

    public static function observe_tools( array $categories ): void {
        if ( $categories && self::observing() ) {
            self::synchronize( $categories );
        }
    }

    private static function observing(): bool {
        $state = self::state();
        return isset( $state['known'] ) && empty( $state['unlisted'] );
    }

    public static function observe_abilities( array $abilities ): bool {
        if ( ! self::added_abilities( self::state(), $abilities ) ) {
            return true;
        }
        $recorded = false;
        $locked   = self::locked( static function () use ( $abilities, &$recorded ) {
            $state = self::fresh();
            $added = self::added_abilities( $state, $abilities );
            if ( ! $added ) {
                $recorded = true;
                return;
            }
            $tick = array();
            foreach ( $added as $name => $entry ) {
                if ( ! self::held_by( $entry[1], $state['holdPolicy'] ?? 'write_destructive' ) && self::may_switch_on( $name ) ) {
                    $tick[] = $entry[0];
                }
            }
            if ( $tick ) {
                $enabled = array_values( array_unique( array_merge( (array) ( \Easy_MCP_AI\Config::read_uncached( 'easy_mcp_ai_enabled_abilities' ) ?? array() ), $tick ) ) );
                \update_option( 'easy_mcp_ai_enabled_abilities', $enabled );
                if ( \Easy_MCP_AI\Config::read_uncached( 'easy_mcp_ai_enabled_abilities' ) !== $enabled ) {
                    return;
                }
            }
            if ( ! isset( $state['known'] ) ) {
                $before        = $state;
                $state['seen'] = array_merge( $state['seen'], array_fill_keys( array_keys( $added ), true ) );
                foreach ( $added as $name => $entry ) {
                    $state = self::with_first_approval( $state, $name, $entry[1], $before );
                }
                $recorded = self::persist( $state );
                if ( ! $recorded ) {
                    self::$memo['state'] = $state;
                }
                return;
            }
            self::synchronize( array_map( static function ( $entry ) {
                return $entry[1];
            }, $added ) );
            $recorded = true;
        } );
        return $locked && $recorded;
    }

    public static function record_seed( array $slugs ): bool {
        $recorded = false;
        $locked   = self::locked( static function () use ( $slugs, &$recorded ) {
            $state = self::fresh();
            if ( isset( $state['known'] ) ) {
                $recorded = true;
                return;
            }
            $state['seen'] = array();
            foreach ( $slugs as $slug ) {
                $state['seen'][ Dynamic_Tool_Registrar::build_tool_name( $slug ) ] = false;
            }
            $recorded = self::persist( $state );
        } );
        return $locked && $recorded;
    }

    private static function added_abilities( array $state, array $abilities ): array {
        $known = $state['known'] ?? $state['seen'] ?? null;
        if ( null === $known || ! empty( $state['unlisted'] ) ) {
            return array();
        }
        $added = array();
        foreach ( $abilities as $ability ) {
            if ( ! is_object( $ability ) || ! method_exists( $ability, 'get_name' ) ) {
                continue;
            }
            $slug = (string) $ability->get_name();
            $name = Dynamic_Tool_Registrar::build_tool_name( $slug );
            if ( '' === $slug || array_key_exists( $name, $known ) || isset( $added[ $name ] ) ) {
                continue;
            }
            $added[ $name ] = array( $slug, self::category( Dynamic_Tool_Registrar::annotations_of( $ability ), 'abilities' ) );
        }
        return $added;
    }

    private static function may_switch_on( $name ) {
        if ( null !== Tool_State::override_of( $name ) || in_array( $name, Tool_State::disabled_list(), true ) || false === self::enabled_choice( $name ) ) {
            return false;
        }
        $patterns = (array) \Easy_MCP_AI\Config::get( 'allowed_tool_patterns' );
        return ! $patterns || \Easy_MCP_AI\MCP\Server::matches_tool_patterns( $name, $patterns );
    }

    public static function enabled_choice( string $name ): ?bool {
        $state = self::state();
        if ( isset( $state['choices'][ $name ]['enabled'] ) && is_bool( $state['choices'][ $name ]['enabled'] ) ) {
            return $state['choices'][ $name ]['enabled'];
        }
        return null;
    }

    public static function is_held( string $name ): bool {
        return ! empty( self::state()['known'][ $name ]['held'] );
    }

    public static function approval_choice( string $name ): ?bool {
        $state = self::state();
        $value = $state['choices'][ $name ]['requireApproval'] ?? null;
        return is_bool( $value ) ? $value : null;
    }

    private static function persist( array $state ) {
        unset( $state['unlisted'] );
        \update_option( self::OPTION, $state, false );
        return \Easy_MCP_AI\Config::read_uncached( self::OPTION ) === $state;
    }

    private static function fresh(): array {
        return self::normalize( \Easy_MCP_AI\Config::read_uncached( self::OPTION ) );
    }

    public static function locked( callable $write ): bool {
        if ( '' !== self::$lock ) {
            $write();
            return true;
        }
        try {
            self::$lock = \Easy_MCP_AI\Option_Lock::acquire_waiting( self::LOCK, self::LOCK_TTL, self::LOCK_WAIT, 'tool policy save' );
        } catch ( \RuntimeException $e ) {
            return false;
        }
        try {
            $write();
        } finally {
            \Easy_MCP_AI\Option_Lock::release( self::LOCK, self::$lock );
            self::$lock = '';
        }
        return true;
    }

    private static function storage_error() {
        return new \WP_Error( 'easy_mcp_ai_policy_not_saved', \__( 'The tool policy could not be saved. Nothing was changed; try again.', 'easy-mcp-ai' ), array( 'status' => 500 ) );
    }

    public static function save( array $choices ) {
        $result = self::storage_error();
        self::locked( static function () use ( $choices, &$result ) {
            $state = self::fresh();
            if ( ! isset( $state['known'] ) ) {
                return;
            }
            foreach ( $choices as $name => $choice ) {
                if ( ! empty( $state['known'][ $name ]['held'] ) && ! array_key_exists( 'enabled', $choice ) && ! isset( $state['choices'][ $name ]['enabled'] ) ) {
                    $choice['enabled'] = false;
                }
                $state['choices'][ $name ] = array_merge( $state['choices'][ $name ] ?? array(), $choice );
                if ( isset( $state['known'][ $name ] ) ) {
                    $state['known'][ $name ] = array( 'held' => false );
                }
            }
            $result = self::persist( $state ) ? true : self::storage_error();
        } );
        return $result;
    }

    public static function forget( array $names, string $field ) {
        $has = static function ( array $state ) use ( $names, $field ) {
            foreach ( $names as $name ) {
                if ( isset( $state['choices'][ $name ] ) && array_key_exists( $field, $state['choices'][ $name ] ) ) {
                    return true;
                }
            }
            return false;
        };
        if ( ! $has( self::state() ) ) {
            return true;
        }
        $result = self::storage_error();
        self::locked( static function () use ( $names, $field, $has, &$result ) {
            $state = self::fresh();
            if ( ! $has( $state ) ) {
                $result = true;
                return;
            }
            foreach ( $names as $name ) {
                if ( ! isset( $state['choices'][ $name ] ) || ! array_key_exists( $field, $state['choices'][ $name ] ) ) {
                    continue;
                }
                unset( $state['choices'][ $name ][ $field ] );
                if ( ! $state['choices'][ $name ] ) {
                    unset( $state['choices'][ $name ] );
                }
            }
            $result = self::persist( $state ) ? true : self::storage_error();
        } );
        return $result;
    }

    public static function set_hold_policy( $policy ) {
        if ( ! in_array( $policy, self::HOLD_POLICIES, true ) ) {
            return self::storage_error();
        }
        $result = self::storage_error();
        self::locked( static function () use ( $policy, &$result ) {
            $state = self::fresh();
            $state = isset( $state['known'] ) ? $state : array_intersect_key( $state, array( 'seen' => true, 'choices' => true ) );
            $state['holdPolicy'] = $policy;
            $result = self::persist( $state ) ? true : self::storage_error();
        } );
        return $result;
    }
}
