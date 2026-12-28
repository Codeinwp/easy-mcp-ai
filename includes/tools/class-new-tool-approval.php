<?php
namespace Easy_MCP_AI\Tools;

use Easy_MCP_AI\Approvals\Approval_Switch;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class New_Tool_Approval {

    public static function choice_for( string $name, string $category, array $state ): ?bool {
        if ( 'read' === $category ) {
            return null;
        }
        $default = in_array( $category, array( 'destructive', 'unrestricted' ), true ) ? true : null;
        if ( 'none' !== ( $state['holdPolicy'] ?? null ) || Approval_Switch::settings_deployed() ) {
            return $default;
        }
        $asks = self::type_asks( $category, $state );
        if ( true === $asks ) {
            return self::listed( $name, 'approval_never' ) ? $default : true;
        }
        return false === $asks && true === $default && ! self::always_asks( $name ) ? false : $default;
    }

    private static function type_asks( string $category, array $state ): ?bool {
        $asks = null;
        foreach ( self::switched_on( $state ) as $name => $tool ) {
            if ( $category !== Tool_Policy::category( $tool['annotations'], $tool['category'] ) ) {
                continue;
            }
            if ( self::asks( $name, $tool['annotations'], $state ) ) {
                return true;
            }
            $asks = false;
        }
        return $asks;
    }

    private static function switched_on( array $state ): \Generator {
        $patterns = (array) \Easy_MCP_AI\Config::get( 'allowed_tool_patterns' );
        $is_on    = static function ( string $name, bool $default_off ) use ( $patterns ): bool {
            return Tool_State::resolve( $name, $default_off )[0] && \Easy_MCP_AI\MCP\Server::matches_tool_patterns( $name, $patterns );
        };
        $registry = new Tool_Registry();
        $registry->auto_discover( true );
        foreach ( $registry->get_all_tool_names() as $name ) {
            if ( isset( $state['known'] ) && ! isset( $state['known'][ $name ] ) ) {
                continue;
            }
            $record = $registry->get_tool_record( $name );
            if ( $record && $is_on( $name, $record['default_off'] ) ) {
                yield $name => $record;
            }
        }
        if ( ! function_exists( 'wp_get_abilities' ) ) {
            return;
        }
        $known   = $state['known'] ?? $state['seen'] ?? array();
        $enabled = (array) \get_option( 'easy_mcp_ai_enabled_abilities', array() );
        foreach ( Excluded_Abilities::without( (array) \wp_get_abilities() ) as $ability ) {
            $slug = (string) $ability->get_name();
            $name = Dynamic_Tool_Registrar::build_tool_name( $slug );
            if ( isset( $known[ $name ] ) && in_array( $slug, $enabled, true ) && $is_on( $name, false ) ) {
                yield $name => array( 'category' => 'abilities', 'annotations' => Dynamic_Tool_Registrar::annotations_of( $ability ) );
            }
        }
    }

    private static function asks( string $name, array $annotations, array $state ): bool {
        $choice = $state['choices'][ $name ]['requireApproval'] ?? null;
        if ( null !== $choice ) {
            $decision = array( true === $choice, 'explicit' );
        } elseif ( ! Approval_Switch::enabled() ) {
            return false;
        } elseif ( self::listed( $name, 'approval_always' ) ) {
            $decision = array( true, 'always' );
        } elseif ( self::listed( $name, 'approval_never' ) ) {
            $decision = array( false, 'never' );
        } else {
            $decision = array( Approval_Switch::annotations_destructive( $annotations ), 'annotation' );
        }
        return (bool) \apply_filters( 'easy_mcp_ai_requires_approval', $decision[0], $name, array(), $decision[1] );
    }

    private static function always_asks( string $name ): bool {
        if ( null !== \Easy_MCP_AI\Privileged\Privileged_Groups::group_of_name( $name ) || self::listed( $name, 'approval_always' ) ) {
            return true;
        }
        $record = Tool_Index::record_named( $name );
        return null !== $record && $record['default_off'];
    }

    private static function listed( string $name, string $setting ): bool {
        return \Easy_MCP_AI\Approvals\Approval_Gate::matches_any( $name, (array) \Easy_MCP_AI\Config::get( $setting ) );
    }
}
