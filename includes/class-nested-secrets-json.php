<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Nested_Secrets_Json {

    const MASKED = '"' . Nested_Secrets::MASK . '"';

    private $text;

    private $at = 0;

    private $record;

    private $values;

    private $path;

    private $depth;

    private $paths;

    private $named;

    private $edits = array();

    public function __construct( string $text, bool $record, array $values, string $path, int $depth, array &$paths, string $named = '' ) {
        $this->named  = $named;
        $this->text   = $text;
        $this->record = $record;
        $this->values = $values;
        $this->path   = $path;
        $this->depth  = $depth;
        $this->paths  = &$paths;
    }

    public function scrubbed(): string {
        $this->value( $this->path, false, $this->depth );
        if ( array() === $this->edits ) {
            return $this->text;
        }
        $out  = '';
        $from = 0;
        foreach ( $this->edits as $edit ) {
            $out .= substr( $this->text, $from, $edit[0] - $from ) . $edit[2];
            $from = $edit[0] + $edit[1];
        }
        return $out . substr( $this->text, $from );
    }

    private function value( string $path, bool $masking, int $depth ): void {
        $this->space();
        $char = $this->text[ $this->at ];
        if ( '{' === $char ) {
            $this->members( $path, $masking, $depth, false );
            return;
        }
        if ( '[' === $char ) {
            $this->items( $path, $masking, $depth );
            return;
        }
        if ( '"' === $char ) {
            $start = $this->at;
            $this->at = $this->string_end( $start );
            $token    = substr( $this->text, $start, $this->at - $start );
            $content  = self::decoded( $token );
            if ( $masking ) {
                if ( ! Nested_Secrets::holds_nothing( $content ) && Nested_Secrets::MASK !== $content ) {
                    $this->mask( $start, strlen( $token ), $path );
                }
                return;
            }
            $scrubbed = Nested_Secrets::json_member_text( $content, $this->record, $this->values, $path, $depth + 1, $this->paths );
            if ( $scrubbed !== $content ) {
                $encoded         = json_encode( $scrubbed, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
                $this->edits[] = array( $start, strlen( $token ), is_string( $encoded ) ? $encoded : self::MASKED );
            }
            return;
        }
        $start     = $this->at;
        $length    = strcspn( $this->text, ",}] \t\r\n", $start );
        $this->at += $length;
        if ( $masking && ! in_array( substr( $this->text, $start, $length ), array( 'true', 'false', 'null', '0', '1' ), true ) ) {
            $this->mask( $start, $length, $path );
        }
    }

    private function members( string $path, bool $masking, int $depth, bool $only_value ): void {
        ++$this->at;
        $this->space();
        if ( '}' === $this->text[ $this->at ] ) {
            ++$this->at;
            return;
        }
        while ( true ) {
            $this->space();
            $start    = $this->at;
            $this->at = $this->string_end( $start );
            $key      = self::decoded( substr( $this->text, $start, $this->at - $start ) );
            $this->space();
            ++$this->at;
            $at     = '' === $path ? $key : $path . '.' . $key;
            $parent = '' !== $this->named && $path === $this->path ? $this->named : (string) substr( $path, (int) strrpos( '.' . $path, '.' ) );
            if ( $only_value && 'value' === $key ) {
                $this->value( $at, true, $depth + 1 );
            } elseif ( ( ! $masking || $only_value ) && Nested_Secrets::is_secret_member( $key, $parent ) ) {
                $this->secret_member( $at, $depth + 1 );
            } else {
                $this->value( $at, $only_value ? false : $masking, $depth + 1 );
            }
            $this->space();
            if ( ',' === $this->text[ $this->at ] ) {
                ++$this->at;
                continue;
            }
            ++$this->at;
            return;
        }
    }

    private function items( string $path, bool $masking, int $depth ): void {
        ++$this->at;
        $this->space();
        if ( ']' === $this->text[ $this->at ] ) {
            ++$this->at;
            return;
        }
        $index = 0;
        while ( true ) {
            $this->value( '' === $path ? (string) $index : $path . '.' . $index, $masking, $depth + 1 );
            $this->space();
            if ( ',' === $this->text[ $this->at ] ) {
                ++$this->at;
                ++$index;
                continue;
            }
            ++$this->at;
            return;
        }
    }

    private function secret_member( string $path, int $depth ): void {
        $this->space();
        $start = $this->at;
        $this->skip( $start );
        $raw = substr( $this->text, $start, $this->at - $start );
        if ( $this->record ) {
            $decoded = json_decode( $raw, true );
            if ( ! in_array( preg_replace( '/\s+/', '', $raw ), array( '[]', '{}' ), true ) && ! Nested_Secrets::holds_nothing( $decoded ) ) {
                $this->mask( $start, strlen( $raw ), $path );
            }
            return;
        }
        $this->at = $start;
        if ( '{' === $raw[0] ) {
            $decoded = json_decode( $raw, true );
            $this->members( $path, true, $depth, is_array( $decoded ) && array_key_exists( 'value', $decoded ) );
            return;
        }
        $this->value( $path, true, $depth );
    }

    private function mask( int $start, int $length, string $path ): void {
        $this->edits[] = array( $start, $length, self::MASKED );
        $this->paths[] = '' === $path ? '(value)' : $path;
    }

    private function skip( int $start ): void {
        $char = $this->text[ $start ];
        if ( '"' === $char ) {
            $this->at = $this->string_end( $start );
            return;
        }
        if ( '{' !== $char && '[' !== $char ) {
            $this->at = $start + strcspn( $this->text, ",}] \t\r\n", $start );
            return;
        }
        $open = 0;
        $at   = $start;
        while ( true ) {
            $at  += strcspn( $this->text, '"{}[]', $at );
            $char = $this->text[ $at ];
            if ( '"' === $char ) {
                $at = $this->string_end( $at );
                continue;
            }
            $open += ( '{' === $char || '[' === $char ) ? 1 : -1;
            ++$at;
            if ( 0 === $open ) {
                $this->at = $at;
                return;
            }
        }
    }

    private function string_end( int $start ): int {
        $at = $start + 1;
        while ( true ) {
            $at += strcspn( $this->text, '"\\', $at );
            if ( '\\' === $this->text[ $at ] ) {
                $at += 2;
                continue;
            }
            return $at + 1;
        }
    }

    private function space(): void {
        $this->at += strspn( $this->text, " \t\r\n", $this->at );
    }

    private static function decoded( string $token ): string {
        if ( false === strpos( $token, '\\' ) ) {
            return substr( $token, 1, -1 );
        }
        $content = json_decode( $token );
        return is_string( $content ) ? $content : '';
    }
}
