<?php

namespace Easy_MCP_AI\Meta;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Ase\Ase;
use Easy_MCP_AI\Tools\Ase\Values_Target;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Ase_Fields {

    public static function refusal( string $meta_type, int $id, string $key, bool $delete, string $subtype = '', ?string $shown = null, bool $copy = false ): ?string {
        if ( ! function_exists( 'CFG' ) || ! in_array( $meta_type, array( 'post', 'term' ), true ) || ! Ase::available() ) {
            return null;
        }
        $names = Values_Target::meta_names( $meta_type, $id, $subtype, $copy );
        $keys  = array_merge( array( $key ), Meta_Key_Fold::all_folded_onto( $key, array_keys( $names ), Meta_Key_Fold::table( $meta_type ) ) );
        $found = array_intersect_key( $names, array_flip( $keys ) );
        if ( array() === $found ) {
            return null;
        }
        $shown = $shown ?? '"' . $key . '"';
        $what  = $delete ? 'was not deleted' : 'was not written';
        if ( in_array( false, $found, true ) ) {
            return sprintf( '%1$s %2$s: its value is not kept in the meta rows alone.', $shown, $what );
        }
        $tool = Post_Type_Tool_Hint::may_reach( 'wp_ase_update_field_values' ) ? ' Use wp_ase_update_field_values' . ( $delete ? ' with null to clear it.' : '.' ) : ' Change it in ASE, on the edit screen.';
        return sprintf( '%1$s %2$s: it is a custom field of Admin and Site Enhancements (ASE), which reads a value only through a table of its own.%3$s', $shown, $what, $tool );
    }

    public static function exception( string $meta_type, int $id, string $key, bool $delete ): ?Detailed_Runtime_Error {
        $refusal = self::refusal( $meta_type, $id, $key, $delete );
        if ( null === $refusal ) {
            return null;
        }
        $outcome = $delete ? ' Nothing was deleted.' : ' Nothing was saved.';
        $line    = false === strpos( $refusal, '(ASE)' ) ? '"%s": its value is not kept in the meta rows alone.' : '"%s" is a custom field of ASE, which reads values through its own table.';
        return new Detailed_Runtime_Error( Refusal_Text::fit( $line . $outcome, array( $key ) ), $refusal . $outcome );
    }

    public static function refuse( string $meta_type, int $id, string $key, bool $delete ): void {
        $refused = self::exception( $meta_type, $id, $key, $delete );
        if ( null !== $refused ) {
            throw $refused; // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- an exception carrying text for the tool's reply.
        }
    }
}
