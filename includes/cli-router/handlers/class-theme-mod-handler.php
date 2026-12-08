<?php
namespace Easy_MCP_AI\Cli_Router\Handlers;

use Easy_MCP_AI\Cli_Router\Command_Handler;
use Easy_MCP_AI\Cli_Router\Context;
use Easy_MCP_AI\Cli_Router\Invocation;
use Easy_MCP_AI\Cli_Router\Read_Value;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Theme_Mod_Handler extends Command_Handler {

    const MASK = '[REDACTED]';

    const MISSING_NONE    = "None of the theme mods named is stored for the active theme, so nothing was removed: %s. WP-CLI prints a success line anyway; `theme mod list` shows what is stored.";
    const MISSING_ALL     = 'The active theme has no stored theme mods, so nothing was removed. WP-CLI prints a success line anyway.';
    const NOTE_NOT_STORED = 'Not stored, so not removed (WP-CLI counts them anyway): %s.';

    const KEPT = 'Theme mods still stored after the removal: WordPress did not save the change. A plugin or theme may have stopped the write. Still stored: %s';

    const UNREAD = 'Theme mods may not have been removed: a database error stopped the stored theme mods being read back, so whether they changed is not known. Mods: %s';

    const KEPT_ALL = 'Theme mods still stored after the removal: the theme mods option was not deleted. A plugin, theme or database error may have stopped it.';

    const UNREAD_ALL = 'Theme mods may not have been removed: a database error stopped the theme mods option being read back, so whether it was deleted is not known.';

    const NOT_CAPTURED = 'Theme mods live in the theme_mods_<theme> option, which change history records only while it records every option (not in allowlist mode); wp_history_apply cannot restore it.';

    const TOOL = 'wp_delete_theme_mod';

    const REFUSE_TOOL = "'wp theme mod remove' would remove the Customizer settings %s, which the wp_delete_theme_mod tool changes, and this connection cannot use it: the tool is switched off, not granted to this API key or OAuth grant, or needs a capability your WordPress user lacks.";

    public function get( Invocation $inv, Context $ctx ): void {
        $this->get_mods( array_values( array_map( 'strval', $inv->args ) ), $inv->assoc, $ctx );
    }

    public function list_( Invocation $inv, Context $ctx ): void {
        $assoc        = $inv->assoc;
        $assoc['all'] = true;
        $this->get_mods( array(), $assoc, $ctx );
    }

    public function remove( Invocation $inv, Context $ctx ): void {
        $args = array_values( array_map( 'strval', $inv->args ) );
        if ( ! Read_Value::flag( $inv->assoc, 'all' ) && empty( $args ) ) {
            $ctx->out->error( 'You must specify at least one mod or use --all.' );
        }
        $ctx->not_captured( self::NOT_CAPTURED );
        self::refuse_owned_without_tool( $inv, $ctx, $args );

        if ( Read_Value::flag( $inv->assoc, 'all' ) ) {
            $removed = Theme_Handler::wp( 'remove_theme_mods' );
            if ( Theme_Handler::MODS_UNREAD === $removed ) {
                $ctx->not_known( self::UNREAD_ALL );
            }
            if ( null === $removed ) {
                $ctx->out->error( self::KEPT_ALL );
            }
            if ( $removed ) {
                $ctx->mark_changed();
            } else {
                $ctx->fail_missing_target( self::MISSING_ALL );
            }
            $ctx->out->success( 'Theme mods removed.' );
            return;
        }

        self::remove_named( $args, $ctx );
    }

    private static function refuse_owned_without_tool( Invocation $inv, Context $ctx, array $args ): void {
        $removed = Read_Value::flag( $inv->assoc, 'all' ) ? array_map( 'strval', array_keys( (array) Theme_Handler::wp( 'theme_mods' ) ) ) : $args;
        $owned   = $removed ? array_values( (array) Theme_Handler::wp( 'customizer_owned', array( array_values( array_unique( $removed ) ) ) ) ) : array();
        if ( $owned && ! $ctx->may_use( self::TOOL ) ) {
            $ctx->out->error( sprintf( self::REFUSE_TOOL, "'" . implode( "', '", array_map( 'strval', $owned ) ) . "'" ) );
        }
    }

    private static function remove_named( array $args, Context $ctx ): void {
        $not_stored = array();
        $kept       = array();
        $unread     = array();
        foreach ( $args as $mod ) {
            $removed = Theme_Handler::wp( 'remove_theme_mod', array( $mod ) );
            if ( Theme_Handler::MODS_UNREAD === $removed ) {
                $unread[] = "'" . $mod . "'";
            } elseif ( null === $removed ) {
                $kept[] = "'" . $mod . "'";
            } elseif ( $removed ) {
                $ctx->mark_changed();
            } else {
                $not_stored[] = "'" . $mod . "'";
            }
        }

        if ( $unread ) {
            $ctx->mark_changed();
        }
        if ( $kept ) {
            $ctx->out->error( \Easy_MCP_AI\MCP\Refusal_Text::fit( self::KEPT, array( implode( ', ', $kept ) ) ) );
        }
        if ( $unread ) {
            $ctx->not_known( \Easy_MCP_AI\MCP\Refusal_Text::fit( self::UNREAD, array( implode( ', ', $unread ) ) ) );
        }

        if ( ! $ctx->changed() ) {
            $ctx->fail_missing_target( sprintf( self::MISSING_NONE, implode( ', ', $not_stored ) ) );
        } elseif ( $not_stored ) {
            $ctx->note( sprintf( self::NOTE_NOT_STORED, implode( ', ', $not_stored ) ) );
        }

        $count           = count( $args );
        $success_message = ( 1 === $count ) ? '%d mod removed.' : '%d mods removed.';
        $ctx->out->success( sprintf( $success_message, $count ) );
    }

    public function delegates_remove( Invocation $inv ): bool {
        $args = array_values( array_unique( array_map( 'strval', $inv->args ) ) );
        if ( Read_Value::flag( $inv->assoc, 'all' ) || ! $args ) {
            return false;
        }
        foreach ( $args as $mod ) {
            if ( '' === trim( $mod ) || false !== strpbrk( $mod, '[]' ) || null !== \Easy_MCP_AI\Tools\Appearance\Customizer_Settings::denied_reason( $mod ) ) {
                return false;
            }
        }
        return ! class_exists( '\\Easy_MCP_AI\\MCP\\Server', false ) || ! method_exists( '\\Easy_MCP_AI\\MCP\\Server', 'current_call_may_use' )
            || false !== \Easy_MCP_AI\MCP\Server::current_call_may_use( self::TOOL );
    }

    public function describe_remove( Invocation $inv ): array {
        $mods  = (array) Theme_Handler::wp( 'theme_mods' );
        $lines = array();
        if ( Read_Value::flag( $inv->assoc, 'all' ) ) {
            $options = (array) Theme_Handler::wp( 'theme_mods_options' );
            foreach ( $mods as $key => $value ) {
                $lines[] = sprintf( "Theme mod '%s': %s → removed", (string) $key, self::preview( (string) $key, $value ) );
            }
            $lines[] = sprintf( "Options '%s' and '%s' → deleted (WordPress's remove_theme_mods())", (string) ( $options[0] ?? '' ), (string) ( $options[1] ?? '' ) );
            return $lines;
        }
        foreach ( $inv->args as $mod ) {
            $mod = (string) $mod;
            if ( isset( $mods[ $mod ] ) ) {
                $lines[] = sprintf( "Theme mod '%s': %s → removed", $mod, self::preview( $mod, $mods[ $mod ] ) );
            } else {
                $lines[] = sprintf( "Theme mod '%s': not stored → nothing changes", $mod );
            }
        }
        return $lines ? $lines : array( 'No theme mod named → nothing changes' );
    }

    const SEPARATOR = "\t";

    private function get_mods( array $args, array $assoc, Context $ctx ): void {
        if ( ! Read_Value::flag( $assoc, 'all' ) && empty( $args ) ) {
            $ctx->out->error( 'You must specify at least one mod or use --all.' );
        }
        if ( Read_Value::flag( $assoc, 'all' ) ) {
            $args = array();
        }

        $mods = array();
        if ( ! empty( $args ) ) {
            foreach ( $args as $mod ) {
                $mods[ $mod ] = Theme_Handler::wp( 'theme_mod', array( $mod ) );
            }
        } else {
            $mods = Theme_Handler::wp( 'theme_mods' );
            if ( ! is_array( $mods ) ) {
                $mods = array();
            }
        }

        $mod_list = array();
        foreach ( $mods as $key => $value ) {
            if ( ! empty( $args ) && ! in_array( $key, $args, true ) ) {
                continue;
            }
            self::mod_rows( $key, $value, $mod_list, $ctx );
        }

        $format   = Read_Value::flag( $assoc, 'format', 'table' );
        $mod_list = self::rows_for_format( $mod_list, $format );

        $this->formatter( $ctx, $assoc, array( 'key', 'value' ), 'thememods' )->display_items( $mod_list );
    }

    private static function rows_for_format( array $mod_list, $format ): array {
        if ( 'table' === $format ) {
            foreach ( $mod_list as $i => $item ) {
                $parts   = explode( self::SEPARATOR, (string) $item['key'] );
                $new_key = array_pop( $parts );
                if ( ! empty( $parts ) ) {
                    $new_key = str_repeat( '  ', count( $parts ) ) . $new_key;
                }
                $value = $item['value'];
                if ( is_bool( $value ) ) {
                    $value = $value ? '[true]' : '[false]';
                } elseif ( is_array( $value ) ) {
                    $value = '[empty array]';
                }
                $mod_list[ $i ] = array(
                    'key'   => $new_key,
                    'value' => $value,
                );
            }
        } elseif ( in_array( $format, array( 'csv', 'yaml', 'json' ), true ) ) {
            foreach ( $mod_list as $i => $item ) {
                $value = $item['value'];
                if ( 'csv' === $format && is_array( $value ) ) {
                    $value = (string) wp_json_encode( $value );
                }
                $mod_list[ $i ] = array(
                    'key'   => str_replace( self::SEPARATOR, '.', (string) $item['key'] ),
                    'value' => $value,
                );
            }
        }
        return $mod_list;
    }

    private static function mod_rows( $key, $value, array &$mod_list, Context $ctx ): void {
        $name   = (string) $key;
        $stored = self::as_arrays( $value );
        self::flat_rows( $key, self::masked( $stored, $ctx->scrubbed_unlisted( $stored ), $ctx, Option_Handler::key_is_secret( $name ), $name ), $mod_list );
    }

    private static function as_arrays( $value ) {
        if ( ! is_array( $value ) && ! is_object( $value ) ) {
            return $value;
        }
        return array_map( array( __CLASS__, 'as_arrays' ), (array) $value );
    }

    private static function masked( $stored, $scrubbed, Context $ctx, bool $secret, string $path ) {
        if ( is_array( $stored ) && is_array( $scrubbed ) ) {
            foreach ( $stored as $child_key => $child_value ) {
                $hidden               = ! is_int( $child_key ) && ( "\0" === substr( (string) $child_key, 0, 1 ) || Option_Handler::key_is_secret( (string) $child_key ) );
                $stored[ $child_key ] = self::masked( $child_value, array_key_exists( $child_key, $scrubbed ) ? $scrubbed[ $child_key ] : self::MASK, $ctx, $secret || $hidden, "{$path}[{$child_key}]" );
            }
            return $stored;
        }
        if ( $secret && ! is_array( $stored ) ) {
            $scrubbed = self::MASK;
        }
        if ( $secret || ( is_string( $scrubbed ) && $scrubbed !== $stored ) ) {
            $ctx->redacted( "value of theme mod '{$path}'" );
        }
        return $scrubbed;
    }

    private static function flat_rows( $key, $value, array &$mod_list ): void {
        if ( ! is_array( $value ) || empty( $value ) ) {
            $mod_list[] = array(
                'key'   => $key,
                'value' => $value,
            );
            return;
        }
        $mod_list[] = array(
            'key'   => $key,
            'value' => '',
        );
        foreach ( $value as $child_key => $child_value ) {
            self::flat_rows( $key . self::SEPARATOR . $child_key, $child_value, $mod_list );
        }
    }

    private static function preview( string $key, $value ): string {
        if ( Option_Handler::key_is_secret( $key ) ) {
            return self::MASK;
        }
        $json = (string) json_encode( \Easy_MCP_AI\Nested_Secrets::for_record( self::mask_nested( $value ) ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR );
        return strlen( $json ) > 200 ? substr( $json, 0, 197 ) . '...' : $json;
    }

    private static function mask_nested( $value ) {
        if ( ! is_array( $value ) ) {
            return $value;
        }
        foreach ( $value as $k => $v ) {
            $value[ $k ] = ! is_int( $k ) && Option_Handler::key_is_secret( (string) $k ) ? self::MASK : self::mask_nested( $v );
        }
        return $value;
    }
}
