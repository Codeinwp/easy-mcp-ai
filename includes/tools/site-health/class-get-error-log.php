<?php
namespace Easy_MCP_AI\Tools\Site_Health;

use Easy_MCP_AI\MCP\Reply_Limit;
use Easy_MCP_AI\MCP\Server;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Posts\Text_Matcher;
use Easy_MCP_AI\Text_Redactor;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Error_Log extends Base_Tool {

    const SOURCE_INI     = 'error_log ini';
    const SOURCE_CONTENT = 'wp-content/debug.log';

    const RESPONSE_LIMIT = 65536;

    const LINE_OVERHEAD = 1;

    protected static $chunk_size = 65536;

    const MAX_LINE_BYTES = 4096;

    const CUT_MARKER = ' […line truncated]';

    const MAX_REDACT_BYTES = 16384;

    const MAX_SCAN_BYTES = 16777216;

    public function get_name() {
        return 'wp_get_error_log';
    }

    public function get_description() {
        return 'Get the last lines of the PHP error log, newest last. Reads ONLY the error_log path PHP is configured with (where WP_DEBUG_LOG writes) or, failing that, wp-content/debug.log — never any other file. Optional: `lines` (default 100, max 1000), `grep` (plain case-insensitive text match, applied after redaction). Secrets are redacted (API keys, Bearer/Basic tokens, password=… values, URL credentials, salts, JWTs). Returns { path_source ("error_log ini" or "wp-content/debug.log"), path (relative to the WordPress root, or the file name only), size_bytes, modified (ISO 8601 UTC), lines: [...], returned, truncated (true when the 64 KB response cap or the scan limit cut the result), scanned_bytes }, or { path_source: null, reason } when no readable log exists. Requires manage_options; on multisite only a network administrator, because the log is shared by every site on the server.';
    }

    public function get_category() {
        return 'site_health';
    }

    public function get_required_capability() {
        return Site_Health_Guard::required_capability();
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'lines' => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'maximum'     => 1000,
                    'default'     => 100,
                    'description' => 'How many of the most recent (matching) lines to return, 1-1000.',
                ),
                'grep'  => array(
                    'type'        => 'string',
                    'description' => 'Only lines containing this text (case-insensitive, not a regex).',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        Site_Health_Guard::require_network_admin_on_multisite( 'read the PHP error log' );

        $lines = isset( $arguments['lines'] ) ? max( 1, min( 1000, (int) $arguments['lines'] ) ) : 100;
        $grep  = isset( $arguments['grep'] ) && is_scalar( $arguments['grep'] ) ? (string) $arguments['grep'] : '';

        $resolved = self::resolve_log_path( ini_get( 'error_log' ), WP_CONTENT_DIR );
        if ( null === $resolved['path'] ) {
            return array(
                'path_source' => null,
                'reason'      => $resolved['reason'],
                'lines'       => array(),
                'returned'    => 0,
                'truncated'   => false,
            );
        }

        $tail = self::tail( $resolved['path'], $lines, $grep );

        $result = array(
            'path_source'   => $resolved['source'],
            'path'          => Site_Health_Guard::display_path( $resolved['path'] ),
            'size_bytes'    => (int) filesize( $resolved['path'] ),
            'modified'      => Site_Health_Guard::iso_utc( filemtime( $resolved['path'] ) ),
            'lines'         => $tail['lines'],
            'returned'      => count( $tail['lines'] ),
            'truncated'     => $tail['truncated'],
            'scanned_bytes' => $tail['scanned_bytes'],
        );
        if ( '' !== $grep ) {
            $result['grep'] = $grep;
        }
        if ( '' !== $resolved['note'] ) {
            $result['note'] = $resolved['note'];
        }
        return self::fit_response( $result );
    }

    public static function resolve_log_path( $ini_value, string $content_dir ): array {
        $note = '';
        $ini  = is_string( $ini_value ) ? trim( $ini_value ) : '';

        if ( '' !== $ini ) {
            $refusal = self::refuse_ini_value( $ini );
            if ( null === $refusal ) {
                $real = self::usable_file( $ini );
                if ( null !== $real ) {
                    return array( 'path' => $real, 'source' => self::SOURCE_INI, 'reason' => '', 'note' => '' );
                }
                $refusal = 'it is not a readable regular file';
            }
            $note = 'PHP error_log is set but was not read (' . $refusal . '); fell back to wp-content/debug.log.';
        }

        $fallback = rtrim( (string) $content_dir, '/\\' ) . '/debug.log';
        $real     = self::usable_file( $fallback );
        if ( null !== $real ) {
            return array( 'path' => $real, 'source' => self::SOURCE_CONTENT, 'reason' => '', 'note' => $note );
        }

        $reason = '' === $ini
            ? 'No error log found: PHP error_log is not set and wp-content/debug.log does not exist. Enable WP_DEBUG and WP_DEBUG_LOG in wp-config.php to create it.'
            : 'No readable error log: ' . $note . ' wp-content/debug.log does not exist or is not readable.';
        return array( 'path' => null, 'source' => null, 'reason' => $reason, 'note' => '' );
    }

    private static function refuse_ini_value( string $value ): ?string {
        if ( 0 === strcasecmp( $value, 'syslog' ) ) {
            return 'it is syslog, not a file';
        }
        $is_drive = (bool) preg_match( '#^[A-Za-z]:[\\\\/]#', $value );
        if ( ! $is_drive && preg_match( '#^[A-Za-z][A-Za-z0-9+.\-]*:#', $value ) ) {
            return 'it is a stream wrapper';
        }
        if ( ! $is_drive && '/' !== substr( $value, 0, 1 ) ) {
            return 'it is not an absolute path';
        }
        return null;
    }

    public static function tail( string $path, int $want, string $grep = '', ?callable $keep = null, ?callable $redact = null, float $seconds = 0.0 ): array {
        return Text_Redactor::with_tail_words(
            '',
            static function () use ( $path, $want, $grep, $keep, $redact, $seconds ): array {
                return self::read_tail( $path, $want, $grep, $keep, $redact, $seconds );
            }
        );
    }

    private static function read_tail( string $path, int $want, string $grep, ?callable $keep, ?callable $redact, float $seconds ): array {
        $fh = @fopen( $path, 'rb' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        if ( false === $fh ) {
            return array( 'lines' => array(), 'truncated' => false, 'scanned_bytes' => 0 );
        }

        fseek( $fh, 0, SEEK_END );
        $pos = (int) ftell( $fh );
        $s       = self::new_state( $want, $grep, $keep, $redact, $seconds );
        $scanned = 0;

        while ( $pos > 0 && ! $s['done'] ) {
            if ( $scanned >= self::MAX_SCAN_BYTES ) {
                $s['cut'] = true;
                break;
            }
            $size = (int) min( static::$chunk_size, $pos );
            $pos -= $size;
            fseek( $fh, $pos );
            $scanned += $size;
            self::consume_chunk( (string) fread( $fh, $size ), $s ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
        }
        if ( ! $s['done'] && 0 === $pos ) {
            if ( '' !== $s['carry'] ) {
                self::hold_line( $s['carry'], self::beyond_carry( $s ), $s );
            }
            while ( array() !== $s['held'] && ! self::out_of_time( $s ) ) {
                self::release_line( $s );
            }
        }
        fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

        return array( 'lines' => array_reverse( $s['out'] ), 'truncated' => $s['cut'], 'scanned_bytes' => $scanned );
    }

    public static function collect( iterable $lines, int $want, string $grep = '', ?callable $redact = null, float $seconds = 0.0 ): array {
        $s = self::new_state( $want, $grep, null, $redact, $seconds );
        Text_Redactor::with_tail_words(
            '',
            static function () use ( $lines, &$s ): void {
                foreach ( $lines as $line ) {
                    self::take_line( (string) $line, null, $s );
                    if ( $s['done'] ) {
                        break;
                    }
                }
            }
        );
        return array( 'lines' => array_reverse( $s['out'] ), 'truncated' => $s['cut'] );
    }

    private static function new_state( int $want, string $grep, ?callable $keep, ?callable $redact, float $seconds ): array {
        return array(
            'want'      => $want,
            'grep'      => $grep,
            'keep'      => $keep,
            'redact'    => $redact,
            'deadline'  => $seconds > 0 ? microtime( true ) + $seconds : 0.0,
            'out'       => array(),
            'pending'   => array(),
            'held'      => array(),
            'labels'    => array(),
            'tails'     => array(),
            'bytes'     => 0,
            'budget'    => Reply_Limit::budget( self::RESPONSE_LIMIT ),
            'cut'       => false,
            'done'      => false,
            'carry'     => '',
            'oversized' => false,
            'tail'      => '',
            'edge'      => '',
            'edge_open' => false,
            'first'     => true,
        );
    }

    private static function consume_chunk( string $chunk, array &$s ): void {
        $parts = explode( "\n", $chunk . $s['carry'] );
        $s['carry'] = (string) array_shift( $parts );
        $last       = count( $parts ) - 1;
        for ( $i = $last; $i >= 0 && ! $s['done']; $i-- ) {
            $beyond = $last === $i ? self::beyond_carry( $s ) : null;
            if ( $s['first'] ) {
                $s['first'] = false;
                if ( '' === $parts[ $i ] ) {
                    continue;
                }
            }
            self::hold_line( $parts[ $i ], $beyond, $s );
        }
        if ( strlen( $s['carry'] ) > self::MAX_REDACT_BYTES + 1 ) {
            $rest           = substr( $s['carry'], self::MAX_REDACT_BYTES + 1 ) . $s['edge'];
            $s['tail']      = Text_Redactor::more_number_words( $s['tail'], $rest, 1, $s['edge_open'] );
            $s['edge']      = substr( $rest, 0, Text_Redactor::WORD_EDGE_BYTES );
            $s['edge_open'] = $s['edge_open'] || strlen( $rest ) > Text_Redactor::WORD_EDGE_BYTES;
            $s['carry']     = substr( $s['carry'], 0, self::MAX_REDACT_BYTES + 1 );
            $s['oversized'] = true;
        }
    }

    private static function beyond_carry( array &$s ): ?array {
        $beyond         = $s['oversized'] ? array( 'edge' => $s['edge'], 'edge_open' => $s['edge_open'], 'words' => $s['tail'] ) : null;
        $s['oversized'] = false;
        $s['tail']      = '';
        $s['edge']      = '';
        $s['edge_open'] = false;
        return $beyond;
    }

    private static function hold_line( string $line, ?array $beyond, array &$s ): void {
        if ( self::out_of_time( $s ) ) {
            return;
        }
        $line          = self::clean_line( $line, $beyond, $tail );
        $s['tails'][]  = $tail;
        $s['held'][]   = $line;
        $s['labels'][] = Text_Redactor::names_next_line( $line );
        if ( count( $s['held'] ) >= Text_Redactor::CONTEXT_LINES ) {
            self::release_line( $s );
        }
    }

    private static function release_line( array &$s ): void {
        $line = (string) array_shift( $s['held'] );
        $tail = array_shift( $s['tails'] );
        array_shift( $s['labels'] );
        $before = in_array( true, $s['labels'], true ) ? Text_Redactor::lines_named_from( array_reverse( $s['held'] ), array_reverse( $s['labels'] ) ) : '';
        self::take_clean_line( $line, $before, $tail, $s );
    }

    private static function out_of_time( array &$s ): bool {
        if ( $s['deadline'] > 0 && microtime( true ) > $s['deadline'] ) {
            $s['cut']  = true;
            $s['done'] = true;
        }
        return $s['done'];
    }

    private static function take_line( string $line, ?array $beyond, array &$s ): void {
        if ( self::out_of_time( $s ) ) {
            return;
        }
        $line = self::clean_line( $line, $beyond, $tail );
        self::take_clean_line( $line, null, $tail, $s );
    }

    private static function clean_line( string $line, ?array $beyond, ?string &$tail ): string {
        $tail = null;
        $end = strlen( $line );
        while ( $end > 0 && "\r" === $line[ $end - 1 ] ) {
            --$end;
        }
        if ( null !== $beyond || $end > self::MAX_REDACT_BYTES ) {
            $tail = null === $beyond
                ? Text_Redactor::number_words( $line, self::MAX_REDACT_BYTES - Text_Redactor::WORD_EDGE_BYTES )
                : Text_Redactor::more_number_words( $beyond['words'], $line . $beyond['edge'], self::MAX_REDACT_BYTES - Text_Redactor::WORD_EDGE_BYTES, $beyond['edge_open'] );
            $line = $end > self::MAX_REDACT_BYTES ? Text_Redactor::utf8_head( $line, self::MAX_REDACT_BYTES ) : substr( $line, 0, $end );
        } elseif ( $end < strlen( $line ) ) {
            $line = substr( $line, 0, $end );
        }
        if ( function_exists( 'wp_check_invalid_utf8' ) ) {
            $line = \wp_check_invalid_utf8( $line, true );
        }
        return $line;
    }

    private static function cut_line( string $line, bool $cut ): string {
        if ( ! $cut && strlen( $line ) <= self::MAX_LINE_BYTES ) {
            return $line;
        }
        return Text_Redactor::utf8_head( $line, self::MAX_LINE_BYTES ) . self::CUT_MARKER;
    }

    private static function redact_line( string $line, ?string $before, ?callable $redact ): string {
        $line = null === $before ? $line : Text_Redactor::redact_after( $before, $line );
        return null === $redact ? Text_Redactor::redact( $line ) : (string) $redact( $line );
    }

    private static function take_clean_line( string $line, ?string $before, ?string $tail, array &$s ): void {
        if ( null === $tail ) {
            $line = self::redact_line( $line, $before, $s['redact'] );
        } else {
            $redact = $s['redact'];
            $line   = Text_Redactor::with_tail_words(
                $tail,
                static function () use ( $line, $before, $redact ): string {
                    return self::redact_line( $line, $before, $redact );
                }
            );
        }
        $line = self::cut_line( $line, null !== $tail );
        if ( null === $s['keep'] ) {
            self::keep( $line, $s );
            return;
        }
        $verdict = ( $s['keep'] )( $line );
        if ( null === $verdict ) {
            if ( ( '' === $s['grep'] || Text_Matcher::contains( $line, $s['grep'] ) ) && count( $s['pending'] ) < $s['want'] ) {
                $s['pending'][] = $line;
            }
            return;
        }
        $pending      = $s['pending'];
        $s['pending'] = array();
        if ( ! $verdict ) {
            return;
        }
        foreach ( $pending as $continuation ) {
            self::keep( $continuation, $s );
            if ( $s['done'] ) {
                return;
            }
        }
        self::keep( $line, $s );
    }

    private static function keep( string $line, array &$s ): void {
        if ( '' !== $s['grep'] && ! Text_Matcher::contains( $line, $s['grep'] ) ) {
            return;
        }
        $cost = self::encoded_line_cost( $line );
        if ( $s['bytes'] + $cost > $s['budget'] ) {
            $s['cut']  = true;
            $s['done'] = true;
            return;
        }
        $s['out'][]  = $line;
        $s['bytes'] += $cost;
        $s['done']   = count( $s['out'] ) >= $s['want'];
    }

    private static function encoded_line_cost( string $line ): int {
        $json = \wp_json_encode( $line, JSON_UNESCAPED_SLASHES );
        $size = false === $json ? 6 * strlen( $line ) + 2 : strlen( $json );
        return $size + self::LINE_OVERHEAD;
    }

    public static function fit_response( array $result ): array {
        $limit = Reply_Limit::budget( self::RESPONSE_LIMIT );
        $json  = \wp_json_encode( $result, Server::RESULT_JSON_FLAGS );
        while ( false !== $json && strlen( $json ) > $limit && ! empty( $result['lines'] ) ) {
            $over = strlen( $json ) - $limit;
            while ( $over > 0 && ! empty( $result['lines'] ) ) {
                $over -= self::encoded_line_cost( (string) array_shift( $result['lines'] ) );
            }
            $result['returned']  = count( $result['lines'] );
            $result['truncated'] = true;
            $json                = \wp_json_encode( $result, Server::RESULT_JSON_FLAGS );
        }
        return $result;
    }

    private static function usable_file( string $path ): ?string {
        $real = @realpath( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
        if ( false === $real || ! is_file( $real ) || ! is_readable( $real ) ) {
            return null;
        }
        return $real;
    }
}
