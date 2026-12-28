<?php
namespace Easy_MCP_AI\Privileged\Files_Read;

use Easy_MCP_AI\Text_Redactor;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Text_File {

    const LINE_BYTES = 8192;
    const MAX_REDACT_BYTES = 16384;
    const BINARY_PROBE_BYTES = 8192;
    const CUT_MARKER = ' [line cut at 8192 bytes]';

    private $handle;
    private $size;
    private $mtime;
    public $redacted_lines = 0;
    public $invalid_utf8_lines = 0;
    private $in_pem = false;
    private $before = array();
    private $labels = array();
    private $raw_tail;

    private function __construct( $handle, int $size, int $mtime ) {
        $this->handle = $handle;
        $this->size   = $size;
        $this->mtime  = $mtime;
    }

    public static function open( array $file ): self {
        $abs    = $file['abs'];
        $handle = @fopen( $abs, 'rb' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- bounded line reads; warnings name server paths.
        if ( false === $handle ) {
            throw Refusal::for_path( $file['rel'], $file['folder'] ?? '' );
        }
        clearstatcache( true );
        $opened = fstat( $handle );
        $now    = @lstat( $abs ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
        if ( ! is_array( $opened ) || ! is_array( $now ) || Resolver::real( $abs ) !== $abs || ! self::same_file( $opened, $now ) ) {
            fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
            throw Refusal::for_path( $file['rel'], $file['folder'] ?? '' );
        }
        return new self( $handle, (int) $opened['size'], (int) $opened['mtime'] );
    }

    public static function same_file( array $opened, array $now ): bool {
        return (int) $opened['dev'] === (int) $now['dev']
            && (int) $opened['ino'] === (int) $now['ino']
            && 0100000 === ( (int) $opened['mode'] & 0170000 )
            && 1 === (int) $opened['nlink'];
    }

    public function size(): int {
        return $this->size;
    }

    public function modified(): string {
        return gmdate( 'Y-m-d\TH:i:s\Z', $this->mtime );
    }

    public function is_binary(): bool {
        $head = (string) fread( $this->handle, self::BINARY_PROBE_BYTES ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
        rewind( $this->handle );
        return false !== strpos( $head, "\0" );
    }

    public function next_line(): ?string {
        $raw = $this->next_raw_line();
        if ( null === $raw ) {
            return null;
        }
        $tail = $this->raw_tail;
        $line = Text_Redactor::with_tail_words( (string) $tail, fn(): string => $this->redacted( $raw ) );
        $this->remember( $raw );
        return self::cut( $line, null !== $tail );
    }

    private function redacted( string $raw ): string {
        return $this->pem_line( $raw ) ?? $this->clean( $raw );
    }

    private static function cut( string $line, bool $cut ): string {
        if ( ! $cut && strlen( $line ) <= self::LINE_BYTES ) {
            return $line;
        }
        return Text_Redactor::utf8_head( $line, self::LINE_BYTES ) . self::CUT_MARKER;
    }

    public function skip_line(): bool {
        $raw = $this->next_raw_line();
        if ( null === $raw ) {
            return false;
        }
        $this->pem_line( $raw );
        $this->remember( $raw );
        return true;
    }

    private function remember( string $raw ): void {
        $this->before[] = $raw;
        $this->labels[] = Text_Redactor::names_next_line( $raw );
        if ( count( $this->before ) >= Text_Redactor::CONTEXT_LINES ) {
            array_shift( $this->before );
            array_shift( $this->labels );
        }
    }

    private function pem_line( string $raw ): ?string {
        if ( $this->in_pem ) {
            ++$this->redacted_lines;
            $end = strpos( $raw, '-----END ' );
            if ( false === $end ) {
                return Text_Redactor::MASK;
            }
            $this->in_pem = false;
            return Text_Redactor::MASK . self::redact( (string) substr( $raw, $end ) );
        }
        if ( false !== strpos( $raw, 'PRIVATE KEY-----' ) && 0 !== preg_match( '/-----BEGIN (?:[A-Z]{2,10} ){0,2}PRIVATE KEY-----(?:(?!-----END ).)*$/', $raw ) ) {
            $this->in_pem = true;
        }
        return null;
    }

    private function next_raw_line(): ?string {
        $line = fgets( $this->handle, self::LINE_BYTES + 1 );
        if ( false === $line ) {
            return null;
        }
        $part  = $line;
        $edge  = null;
        $words = '';
        while ( "\n" !== substr( $part, -1 ) ) {
            $part = fgets( $this->handle, self::LINE_BYTES + 1 );
            if ( false === $part ) {
                break;
            }
            if ( null === $edge ) {
                $line .= $part;
                if ( strlen( $line ) <= self::MAX_REDACT_BYTES + 2 ) {
                    continue;
                }
                $part = (string) substr( $line, self::MAX_REDACT_BYTES - Text_Redactor::WORD_EDGE_BYTES );
                $edge = '';
            }
            $words = Text_Redactor::more_number_words( $words, $edge . $part, 1, true );
            $edge  = substr( $edge . $part, -Text_Redactor::WORD_EDGE_BYTES );
        }
        $line           = rtrim( $line, "\r\n" );
        $this->raw_tail = null;
        if ( null !== $edge ) {
            $this->raw_tail = Text_Redactor::more_number_words( $words, $edge, 1, false );
        } elseif ( strlen( $line ) > self::MAX_REDACT_BYTES ) {
            $this->raw_tail = Text_Redactor::number_words( $line, self::MAX_REDACT_BYTES - Text_Redactor::WORD_EDGE_BYTES );
        }
        if ( null !== $this->raw_tail ) {
            $line = Text_Redactor::utf8_head( $line, self::MAX_REDACT_BYTES );
        }
        return $line;
    }

    public function clean( string $line ): string {
        if ( ! self::is_utf8( $line ) ) {
            ++$this->invalid_utf8_lines;
            $line = self::to_utf8( $line );
        }
        $redacted = self::redact( Text_Redactor::redact_after( Text_Redactor::lines_named_from( $this->before, $this->labels ), $line ) );
        if ( $redacted !== $line ) {
            ++$this->redacted_lines;
        }
        return $redacted;
    }

    public static function redact( string $line ): string {
        if ( '' === $line ) {
            return $line;
        }
        return self::checked( Text_Redactor::redact( $line, false ) );
    }

    public static function checked( ?string $redacted ): string {
        if ( null === $redacted || '' === $redacted ) {
            throw new \RuntimeException( 'A line could not be checked for secrets, so the file was not returned. Nothing was read out.' );
        }
        return $redacted;
    }

    public function contents( int $max_bytes ): string {
        rewind( $this->handle );
        $data = '';
        while ( ! feof( $this->handle ) && strlen( $data ) <= $max_bytes ) {
            $chunk = fread( $this->handle, 65536 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
            if ( false === $chunk || '' === $chunk ) {
                break;
            }
            $data .= $chunk;
        }
        if ( strlen( $data ) > $max_bytes ) {
            throw new \RuntimeException( sprintf( 'The file is larger than %d KB; it is not outlined. Read it in ranges with the read action.', (int) ( $max_bytes / 1024 ) ) );
        }
        return $data;
    }

    public static function safe( string $text ): string {
        return self::redact( self::is_utf8( $text ) ? $text : self::to_utf8( $text ) );
    }

    public static function is_utf8( string $text ): bool {
        return 1 === preg_match( '//u', $text );
    }

    public static function to_utf8( string $text ): string {
        if ( function_exists( 'mb_convert_encoding' ) && function_exists( 'mb_substitute_character' ) ) {
            $previous = mb_substitute_character();
            mb_substitute_character( 0xFFFD );
            $clean = mb_convert_encoding( $text, 'UTF-8', 'UTF-8' );
            mb_substitute_character( $previous );
            if ( is_string( $clean ) && self::is_utf8( $clean ) ) {
                return $clean;
            }
        }
        return (string) preg_replace( '/[\x80-\xff]/', "\xEF\xBF\xBD", $text );
    }

    public function close(): void {
        if ( is_resource( $this->handle ) ) {
            fclose( $this->handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        }
    }

    public function __destruct() {
        $this->close();
    }
}
