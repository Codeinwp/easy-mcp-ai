<?php

namespace Easy_MCP_AI\Approvals;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Approval_Switch {

    const META_KEY = 'easy-mcp-ai/approval';

    const INNER_TOOLS_META = 'easy-mcp-ai/inner_tools';

    public static function enabled(): bool {
        return (bool) \Easy_MCP_AI\Config::get( 'approval_required' );
    }

    public static function settings_deployed(): bool {
        return \Easy_MCP_AI\Config::is_locked( 'approval_required' )
            || \Easy_MCP_AI\Config::is_locked( 'approval_always' )
            || \Easy_MCP_AI\Config::is_locked( 'approval_never' );
    }

    public static function never_asks( string $tool_name ): bool {
        if ( self::enabled() ) {
            return false;
        }
        return null === \Easy_MCP_AI\Tools\Tool_Policy::approval_choice( $tool_name ) || self::settings_deployed();
    }

    public static function may_ask_any(): bool {
        if ( self::enabled() ) {
            return true;
        }
        if ( self::settings_deployed() ) {
            return false;
        }
        foreach ( \Easy_MCP_AI\Tools\Tool_Policy::state()['choices'] ?? array() as $choice ) {
            if ( is_array( $choice ) && is_bool( $choice['requireApproval'] ?? null ) ) {
                return true;
            }
        }
        return false;
    }

    public static function annotations_destructive( $annotations ): bool {
        if ( ! is_array( $annotations ) ) {
            $annotations = array();
        }
        $destructive = isset( $annotations['destructiveHint'] ) ? $annotations['destructiveHint'] : null;
        if ( null !== $destructive ) {
            return false !== $destructive;
        }
        return ! ( isset( $annotations['readOnlyHint'] ) && true === $annotations['readOnlyHint'] );
    }

    public static function default_pause_names( \Easy_MCP_AI\Tools\Tool_Registry $registry, $definitions = null ): array {
        $names = array();
        $defs  = null === $definitions ? $registry->get_all_definitions() : $definitions;
        foreach ( $defs as $definition ) {
            $record = $registry->get_tool_record( (string) $definition['name'] );
            if ( $record && self::annotations_destructive( $record['annotations'] ) ) {
                $names[] = $definition['name'];
            }
        }
        sort( $names );
        return $names;
    }
}
