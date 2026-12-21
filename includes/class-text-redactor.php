<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Text_Redactor {

    const MASK = '[REDACTED]';

    const CONTEXT_LINES = 16;

    private static $tail_words = '';

    private const SENSITIVE_KEY_PATTERN = '/pass(word|wd)?|pwd|secret|token|api[_\-]?key|apikey|salt|auth[_\-]?key|private[_\-]?key|credential/';

    private const DUMP_VALUE = '/' . self::DUMP_KEY . '[ \t]*\r?\n[ \t]*&?(?<value>string\((?<length>\d{1,9})\) "|(?:int|float)\((?<number>[^)\r\n]{1,64})\))/';

    private const DUMP_STRING_END = '/\G("(?:\.\.\.)?)[ \t]*(?:\r?\n|\z)/';

    private const DUMP_FIRST_LINE = '/\G([^\r\n]*)"(?:\.\.\.)?[ \t]*(?:\r?\n|\z)/';

    private const DUMP_KEY = '(?:\["(?<a>[^"\r\n]{1,128})"(?::[^\]\r\n]{1,128})?\]=>|\'(?<b>[^\'\r\n]{1,128})\' =>|(?:public|protected|private)(?: [^\s$]{1,64}){0,3} \$(?<c>[A-Za-z_][A-Za-z0-9_]{0,127}) =>)';

    private const AUTH_SPACE = '\\\\u00(?:20|a0)|&nbsp;|&#(?:32|160|x20|xa0);|\xc2\xa0|\xe1\x9a\x80|\xe2\x80[\x80-\x8a\xa8\xa9\xaf]|\xe2\x81\x9f|\xe3\x80\x80';

    private const AUTH_FORM_SPACE = '\+|%(?:25)?20';

    private const AUTH_BARE = '(?:[a-z0-9._~+\/=\-]|(?:\\\\)+\/|%(?!(?:25)?20|2[27])[0-9a-f]{2}){8,}';

    private const AUTH_HEADER = '/(?<![a-z0-9_])(?|(bearer)([:=](?:(?:' . self::AUTH_FORM_SPACE . ')*%(?:25)?20|(?:' . self::AUTH_FORM_SPACE . ')+(?=%2[27]|\\\\?["\']|&quot;|&#(?:34|39|x22|x27);))|(?:' . self::AUTH_FORM_SPACE . ')+|(?:[\s:=]|' . self::AUTH_SPACE . ')+)'
        . '(?:(?|(\\\\["\'])(?:[^\s"\'\\\\<>&%]|\\\\\\\\\\\\["\']|\\\\[^"\'\s]|%(?!2[27])[0-9a-f]{2}){8,}'
        . '|(["\']|%2[27]|&quot;|&#(?:34|39|x22|x27);)(?:[^\s"\'\\\\<>&%]|\\\\\S|%5c%2[27]|%(?!2[27])[0-9a-f]{2}){8,})|' . self::AUTH_BARE . ')'
        . '|(basic)((?:' . self::AUTH_FORM_SPACE . ')+|(?:\s|' . self::AUTH_SPACE . ')+)()' . self::AUTH_BARE . ')/';

    private const CARD_WORDS = '/(?<![a-z])(?:cards?|cardnum(?:ber)?s?|cc|ccn|ccnum(?:ber)?s?|pan|visa|mastercard|amex|credit|debit)(?![a-z])/';

    private const SSN_WORD = '(?:ssns?|social[ _\-]?security|tax[ _\-]?id|taxpayer|itin|tin)';

    private const SSN_WORDS = '/(?<![a-z])' . self::SSN_WORD . '(?![a-z])/';

    private const CARD_IN_TEXT = '/(?<![a-z0-9_.\-])(?:[2-6]\d{12,18}|[2-6]\d{3}(?:[ \-]\d{4}){2}[ \-]\d{1,4}(?:[ \-]\d{1,3})?|3\d{3}[ \-]\d{6}[ \-]\d{5})' . self::CARD_END . '/';

    private const CARD_END = '(?![a-z0-9_\-]|\.[a-z0-9]|:\d)';

    private const CARD_ENDS_HERE = '/\G' . self::CARD_END . '/';

    private const SSN_IN_TEXT = '/(?<![a-z0-9_.\-])(?!000|666|9\d\d)\d{3}([ \-]?)(?!00)\d{2}\1(?!0000)\d{4}(?![a-z0-9_\-]|\.[a-z0-9])/';

    private const SSN_LABEL_BEFORE = '/(?<![a-z])' . self::SSN_WORD . '(?:[ _\-]?(?:numbers?|num|no|nr|id))?[\s"\'\[\]():=>#.]*\z/';

    private const SSN_VALUE = '/^(?!000|666|9\d\d)\d{3}([ \-]?)(?!00)\d{2}\1(?!0000)\d{4}\z/';

    public static function is_sensitive_key( string $key ): bool {
        return Ascii::matches( self::SENSITIVE_KEY_PATTERN, $key ) || Credential_Names::is_server_or_service_key( $key );
    }

    public static function sensitive_key_words(): string {
        return substr( self::SENSITIVE_KEY_PATTERN, 1, -1 );
    }

    public static function redact( $text, bool $heuristic = true ) {
        if ( ! is_string( $text ) || '' === $text ) {
            return is_string( $text ) ? $text : '';
        }

        $text = self::redact_dump_values( $text );
        if ( null === $text ) {
            return '';
        }

        $text = Ascii::replace_callback(
            '#(?<![a-z0-9_])([a-z][a-z0-9+.\-]*://)[^/\s:@]+:[^/\s@]*@#',
            static function ( array $m ): string {
                return $m[1] . self::MASK . '@';
            },
            $text
        );
        if ( null === $text ) {
            return '';
        }

        $text = Ascii::replace_callback(
            self::AUTH_HEADER,
            static function ( array $m ): string {
                return $m[1] . $m[2] . ( $m[3] ?? '' ) . self::MASK;
            },
            $text
        );
        if ( null === $text ) {
            return '';
        }

        $text = self::redact_personal_numbers( $text, true );
        if ( null === $text ) {
            return '';
        }

        $text = Secret_Shapes::redact( $text );
        if ( null === $text ) {
            return '';
        }

        $text = preg_replace( '/(?<![A-Za-z0-9_])(wpmcp_|emcps_)[A-Za-z0-9_]{8,}/', '$1' . self::MASK, $text );

        $text = preg_replace( '/(?<![A-Za-z0-9_])eyJ[A-Za-z0-9_\-]{5,}\.[A-Za-z0-9_\-]{5,}\.[A-Za-z0-9_\-]{5,}/', self::MASK, $text );

        $text = preg_replace(
            '/(define\s*\(\s*[\'"][A-Z0-9_]*(?:KEY|SALT|PASSWORD|SECRET|TOKEN)[A-Z0-9_]*[\'"]\s*,\s*)([\'"])(?:(?!\2).)*\2/',
            '$1$2' . self::MASK . '$2',
            $text
        );

        $text = Ascii::replace_callback(
            '/(?<![a-z0-9])((?:password|passwd|pass|pwd|secret|client_secret|token|access_token|refresh_token|api[_\-]?key|apikey|auth_key|private_key)["\'\]]?\s*(?:=>|[=:])\s*["\']?)([^\s"\'&,;<>]+)/',
            static function ( array $m ): string {
                return $m[1] . self::MASK;
            },
            (string) $text
        );
        if ( null === $text ) {
            return '';
        }

        if ( false !== strpos( $text, '://' ) ) {
            $text = preg_replace_callback(
                Nested_Secrets::QUERY_PARAMETER,
                static function ( array $m ): string {
                    return self::MASK !== $m[3] && Nested_Secrets::is_secret_query_name( $m[2] ) ? $m[1] . $m[2] . '=' . self::MASK : $m[0];
                },
                $text
            );
            if ( null === $text ) {
                return '';
            }
        }

        if ( ! $heuristic ) {
            return $text;
        }

        $text = preg_replace_callback(
            '/\S{32,}/',
            static function ( $m ) {
                $s = $m[0];
                if ( false !== strpos( $s, self::MASK ) ) {
                    return $s;
                }
                return self::is_salt_like( $s ) ? self::MASK : $s;
            },
            $text
        );

        return $text;
    }

    private static function is_salt_like( string $run ): bool {
        foreach ( explode( "'", str_replace( '"', "'", $run ) ) as $stretch ) {
            $bare = (string) preg_replace( '#<\\\\?/?[a-z][a-z0-9-]*\\\\?/?>#i', '', $stretch );
            if ( strlen( $bare ) >= 32 && preg_match( '/[a-z]/', $bare ) && preg_match( '/[A-Z]/', $bare ) && preg_match( '/[0-9]/', $bare )
                && preg_match( '/[!@#$^*()\[\]{}<>~+|,;`]/', $bare ) ) {
                return true;
            }
        }
        return false;
    }

    public static function utf8_head( string $text, int $bytes ): string {
        if ( strlen( $text ) <= $bytes ) {
            return $text;
        }
        for ( $at = $bytes - 1, $stop = max( 0, $bytes - 4 ); $at >= $stop; --$at ) {
            $byte = ord( $text[ $at ] );
            if ( 0x80 !== ( $byte & 0xC0 ) ) {
                $length = $byte >= 0xF0 ? 4 : ( $byte >= 0xE0 ? 3 : ( $byte >= 0xC0 ? 2 : 1 ) );
                return substr( $text, 0, $at + $length > $bytes ? $at : $bytes );
            }
        }
        return substr( $text, 0, $bytes );
    }

    public const WORD_EDGE_BYTES = 32;

    private const WORD_SLICE_BYTES = 65536;

    public static function number_words( string $text, int $from = 0, bool $open_end = false ): string {
        $found  = array( 'card' => '', 'ssn' => '' );
        $length = strlen( $text );
        for ( $at = $from; $at < $length && in_array( '', $found, true ); $at += self::WORD_SLICE_BYTES ) {
            $start = max( 0, $at - self::WORD_EDGE_BYTES );
            $lower = Ascii::lower( (string) substr( $text, $start, $at - $start + self::WORD_SLICE_BYTES + self::WORD_EDGE_BYTES ) );
            $known = $start + strlen( $lower ) < $length || $open_end ? strlen( $lower ) : -1;
            foreach ( array( 'card' => self::CARD_WORDS, 'ssn' => self::SSN_WORDS ) as $kind => $pattern ) {
                if ( '' !== $found[ $kind ] ) {
                    continue;
                }
                $hit = preg_match( $pattern, $lower, $match, PREG_OFFSET_CAPTURE, $at - $start );
                if ( false === $hit ) {
                    $found[ $kind ] = $kind;
                } elseif ( 1 === $hit && $match[0][1] < $at - $start + self::WORD_SLICE_BYTES && $match[0][1] + strlen( $match[0][0] ) !== $known ) {
                    $found[ $kind ] = $match[0][0];
                }
            }
        }
        return trim( implode( ' ', $found ) );
    }

    public static function more_number_words( string $words, string $text, int $from, bool $open_end ): string {
        $more = self::number_words( $text, $from, $open_end );
        return '' === $words || '' === $more ? $words . $more : self::number_words( $words . ' ' . $more );
    }

    public static function with_tail_words( string $words, callable $redact ) {
        $previous         = self::$tail_words;
        self::$tail_words = $words;
        try {
            return $redact();
        } finally {
            self::$tail_words = $previous;
        }
    }

    public static function names_next_line( string $line ): bool {
        $line = rtrim( $line, " \t\r" );
        if ( ':' !== substr( $line, -1 ) && '=>' !== substr( $line, -2 ) ) {
            return false;
        }
        if ( 1 === preg_match( '/' . self::DUMP_KEY . '\z/', $line, $m ) ) {
            $name = ( $m['a'] ?? '' ) . ( $m['b'] ?? '' ) . ( $m['c'] ?? '' );
            return Credential_Names::is_secret( $name ) || self::names_personal_number( implode( ' ', Credential_Names::words( $name ) ) );
        }
        return self::names_personal_number( Ascii::lower( $line ) );
    }

    public static function redact_after( string $before, string $line ): string {
        if ( '' === $before ) {
            return $line;
        }
        $text = self::redact_dump_values( $before . "\n" . $line );
        $text = null === $text ? null : self::redact_personal_numbers( $text, false );
        if ( null === $text ) {
            return self::MASK;
        }
        $last = strrpos( $text, "\n" );
        return false === $last ? $text : substr( $text, $last + 1 );
    }

    public static function lines_named_from( array $lines, array $labels ): string {
        $first = array_search( true, $labels, true );
        return false === $first ? '' : implode( "\n", array_slice( $lines, (int) $first ) );
    }

    private static function redact_dump_values( string $text ): ?string {
        if ( false === strpos( $text, "\n" ) || false === strpos( $text, '=>' ) ) {
            return $text;
        }
        $masked = array();
        $at     = 0;
        while ( true ) {
            $found = preg_match( self::DUMP_VALUE, $text, $m, PREG_OFFSET_CAPTURE, $at );
            if ( false === $found ) {
                return null;
            }
            if ( 0 === $found ) {
                break;
            }
            $name  = ( $m['a'][0] ?? '' ) . ( $m['b'][0] ?? '' ) . ( $m['c'][0] ?? '' );
            $start = (int) $m['value'][1];
            $token = $start + strlen( $m['value'][0] );
            if ( -1 !== ( $m['length'][1] ?? -1 ) ) {
                $end   = self::string_end( $text, $token, (int) $m['length'][0] );
                $value = 1 === preg_match( self::DUMP_FIRST_LINE, $text, $line, 0, $token ) ? $line[1] : (string) preg_replace( '/"\z/', '', (string) substr( $text, $token, $end - $token ) );
            } else {
                $end   = $token;
                $value = (string) $m['number'][0];
            }
            if ( Credential_Names::is_secret( $name ) || self::is_named_number( $name, $value ) ) {
                $last = count( $masked ) - 1;
                if ( 0 <= $last && $start <= $masked[ $last ][1] ) {
                    $masked[ $last ][1] = max( $masked[ $last ][1], $end );
                } else {
                    $masked[] = array( $start, $end );
                }
            }
            $at = $token;
        }
        $out  = '';
        $from = 0;
        foreach ( $masked as list( $start, $end ) ) {
            $out .= substr( $text, $from, $start - $from ) . self::mask_lines( (string) substr( $text, $start, $end - $start ) );
            $from = $end;
        }
        return $out . substr( $text, $from );
    }

    private static function string_end( string $text, int $from, int $length ): int {
        $bound = $from + self::replaced_length( $text, $from, $length );
        if ( $bound >= strlen( $text ) ) {
            return strlen( $text );
        }
        $last = null;
        $at   = $from;
        while ( false !== ( $quote = strpos( $text, '"', $at ) ) && $quote <= $bound ) {
            if ( 1 === preg_match( self::DUMP_STRING_END, $text, $end, 0, $quote ) ) {
                $last = $quote + strlen( $end[1] );
            }
            $at = $quote + 1;
        }
        if ( null !== $last ) {
            return $last;
        }
        return 1 === preg_match( '/"(?=[ \t]*(?:\r?\n|\z))/', $text, $after, PREG_OFFSET_CAPTURE, $bound ) ? (int) $after[0][1] + 1 : strlen( $text );
    }

    private static function replaced_length( string $text, int $from, int $length ): int {
        $read = $length;
        do {
            $counted = $read;
            $seen    = (string) substr( $text, $from, $counted + 3 );
            $read    = $length + 2 * substr_count( $seen, "\xef\xbf\xbd" ) + 3 * substr_count( $seen, '\\000' );
        } while ( $read > $counted );
        return $read;
    }

    private static function mask_lines( string $text ): string {
        $lines = explode( "\n", $text );
        foreach ( $lines as $i => $line ) {
            $lines[ $i ] = '' === $line ? '' : self::MASK;
        }
        return implode( "\n", $lines );
    }

    private static function redact_personal_numbers( string $text, bool $same_line ): ?string {
        if ( 0 === preg_match( '/\d{4}[ \-]?\d{4}|\d{3}[ \-]?\d{2}[ \-]?\d{4}/', $text ) ) {
            return $text;
        }
        $lower = Ascii::lower( $text );
        if ( ! self::names_personal_number( $lower ) && ( '' === self::$tail_words || ! self::names_personal_number( self::$tail_words ) ) ) {
            return $text;
        }
        $found = self::card_numbers( $lower );
        $ssns  = preg_match_all( self::SSN_IN_TEXT, $lower, $ssn_matches, PREG_OFFSET_CAPTURE );
        if ( null === $found || false === $ssns ) {
            return null;
        }
        foreach ( $found as $start => $length ) {
            if ( ! self::named_near( $lower, $start, self::CARD_WORDS, $same_line, false ) ) {
                unset( $found[ $start ] );
            }
        }
        foreach ( $ssn_matches[0] as $match ) {
            if ( self::named_near( $lower, $match[1], self::SSN_WORDS, $same_line, ctype_digit( $match[0] ) ) ) {
                $found[ $match[1] ] = strlen( $match[0] );
            }
        }
        if ( array() === $found ) {
            return $text;
        }
        ksort( $found );
        $out = '';
        $at  = 0;
        foreach ( $found as $start => $length ) {
            if ( $start < $at ) {
                $at = max( $at, $start + $length );
                continue;
            }
            $out .= substr( $text, $at, $start - $at ) . self::MASK;
            $at   = $start + $length;
        }
        return $out . substr( $text, $at );
    }

    private static function card_numbers( string $lower ): ?array {
        $found = array();
        $at    = 0;
        while ( true ) {
            $matched = preg_match( self::CARD_IN_TEXT, $lower, $m, PREG_OFFSET_CAPTURE, $at );
            if ( false === $matched ) {
                return null;
            }
            if ( 0 === $matched ) {
                return $found;
            }
            list( $number, $start ) = $m[0];
            $shorter                = (string) preg_replace( '/ \d+\z/', '', $number );
            if ( self::is_card_number( $number ) ) {
                $found[ $start ] = strlen( $number ) + self::card_tail( $lower, $start, $number );
            } elseif ( $shorter !== $number && self::is_card_number( $shorter ) ) {
                $found[ $start ] = strlen( $shorter );
            } else {
                $next = strcspn( $number, ' -' );
                $at   = $start + ( $next < strlen( $number ) ? $next + 1 : strlen( $number ) );
                continue;
            }
            $at = $start + $found[ $start ];
        }
    }

    private static function card_tail( string $lower, int $start, string $number ): int {
        $after = $start + strlen( $number );
        if ( 1 !== preg_match( '/\A20\d\d[ \-]/', $number ) || 1 !== preg_match( '/\G(?:[ \-]\d{1,4}){1,4}/', $lower, $more, 0, $after ) ) {
            return 0;
        }
        for ( $tail = $more[0]; '' !== $tail; $tail = (string) preg_replace( '/[ \-]\d+\z/', '', $tail ) ) {
            if ( self::is_card_number( substr( $number, 5 ) . $tail ) && 1 === preg_match( self::CARD_ENDS_HERE, $lower, $unused, 0, $after + strlen( $tail ) ) ) {
                return strlen( $tail );
            }
        }
        return 0;
    }

    private static function named_near( string $lower, int $offset, string $words, bool $same_line, bool $right_before ): bool {
        $start  = self::line_start( $lower, $offset );
        $before = substr( $lower, $start, $offset - $start );
        if ( $same_line ) {
            $end  = strpos( $lower, "\n", $offset );
            $line = $right_before ? $before : substr( $lower, $start, ( false === $end ? strlen( $lower ) : $end ) - $start );
            if ( 0 !== preg_match( $right_before ? self::SSN_LABEL_BEFORE : $words, $line ) ) {
                return true;
            }
            if ( ! $right_before && false === $end && '' !== self::$tail_words && 0 !== preg_match( $words, self::$tail_words ) ) {
                return true;
            }
        }
        if ( 0 === $start || 1 !== preg_match( '/^[\s"\']*\z/', $before ) ) {
            return false;
        }
        $above_start = self::line_start( $lower, $start - 1 );
        $above       = rtrim( substr( $lower, $above_start, $start - 1 - $above_start ), " \t\r" );
        return ( ':' === substr( $above, -1 ) || '=>' === substr( $above, -2 ) ) && 0 !== preg_match( $words, $above );
    }

    private static function line_start( string $text, int $offset ): int {
        if ( 0 === $offset ) {
            return 0;
        }
        $newline = strrpos( $text, "\n", $offset - strlen( $text ) - 1 );
        return false === $newline ? 0 : $newline + 1;
    }

    private static function names_personal_number( string $lower ): bool {
        return 0 !== preg_match( self::CARD_WORDS, $lower ) || 0 !== preg_match( self::SSN_WORDS, $lower );
    }

    private static function is_named_number( string $name, string $value ): bool {
        $value = trim( $value );
        if ( '' === $value || ! ctype_digit( $value[0] ) ) {
            return false;
        }
        $words = implode( ' ', Credential_Names::words( $name ) );
        if ( 0 !== preg_match( self::CARD_WORDS, $words ) && 1 === preg_match( '/^\d[\d \-]{11,22}\d\z/', $value ) && self::is_card_number( $value ) ) {
            return true;
        }
        return 0 !== preg_match( self::SSN_WORDS, $words ) && 1 === preg_match( self::SSN_VALUE, $value );
    }

    private static function is_card_number( string $value ): bool {
        $digits = str_replace( array( ' ', '-' ), '', $value );
        $length = strlen( $digits );
        if ( $length < 13 || $length > 19 || ! ctype_digit( $digits ) || $digits[0] < '2' || $digits[0] > '6' ) {
            return false;
        }
        $sum = 0;
        for ( $i = 0; $i < $length; $i++ ) {
            $digit = (int) $digits[ $length - 1 - $i ];
            if ( 1 === $i % 2 ) {
                $digit = $digit > 4 ? 2 * $digit - 9 : 2 * $digit;
            }
            $sum += $digit;
        }
        return 0 === $sum % 10;
    }

    public static function redact_named_number( $value, $key = '' ) {
        $number = is_float( $value ) && floor( $value ) === $value && abs( $value ) < 2 ** 53 ? sprintf( '%.0f', $value ) : $value;
        if ( ( is_int( $number ) || is_string( $number ) ) && self::is_named_number( (string) $key, (string) $number ) ) {
            return self::MASK;
        }
        return $value;
    }

    public static function redact_value( $value, $key = '', $depth = 0 ) {
        if ( '' !== (string) $key && ! is_int( $key ) && self::is_sensitive_key( (string) $key ) ) {
            return self::MASK;
        }
        if ( self::MASK === self::redact_named_number( $value, $key ) ) {
            return self::MASK;
        }
        if ( is_array( $value ) ) {
            if ( $depth >= 8 ) {
                return self::MASK;
            }
            $out = array();
            foreach ( $value as $k => $v ) {
                $out[ $k ] = self::redact_value( $v, $k, $depth + 1 );
            }
            return $out;
        }
        if ( is_object( $value ) ) {
            return '[object ' . get_class( $value ) . ']';
        }
        if ( is_string( $value ) ) {
            return self::redact( $value );
        }
        return $value;
    }
}
