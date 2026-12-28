<?php
namespace Easy_MCP_AI\Cli_Router;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Redactor {

    const MASK = '[REDACTED]';

    const OPAQUE_COMMANDS = array( 'db query', 'db cli', 'db export', 'db import', 'eval', 'eval-file', 'shell' );

    public static function may_be_opaque( string $command, int $offset ): bool {
        try {
            $words = self::words_before( $command, $offset );
            $typed = self::typed_command_word( $words );
            if ( null === $typed || self::starts_opaque( $typed ) ) {
                return true;
            }
            $positional = self::command_words( $words );
        } catch ( Cli_Parse_Error $e ) {
            return true;
        } catch ( \RuntimeException $e ) {
            return true;
        }
        $positional = array_values( array_filter( $positional, static function ( string $word ): bool {
            return 'help' !== $word;
        } ) );
        return ! isset( $positional[0] ) || self::starts_opaque( $positional[0] );
    }

    public static function may_take_schemeless_url( string $command, int $offset ): bool {
        try {
            $positional = self::command_words( self::words_before( $command, $offset ) );
        } catch ( Cli_Parse_Error $e ) {
            return true;
        } catch ( \RuntimeException $e ) {
            return true;
        }
        while ( isset( $positional[0] ) && 'help' === $positional[0] ) {
            array_shift( $positional );
        }
        foreach ( self::SCHEMELESS_URLS as $name ) {
            if ( self::may_begin( $positional, explode( ' ', $name ) ) ) {
                return true;
            }
        }
        return false;
    }

    private static function words_before( string $command, int $offset ): array {
        $before = (string) substr( $command, 0, $offset );
        $words  = Shell_Lexer::split( $before );
        if ( $words && count( Shell_Lexer::split( $before . 'x' ) ) === count( $words ) ) {
            array_pop( $words );
        }
        return $words;
    }

    private static function command_words( array $words ): array {
        return array_values( array_map( 'strval', Argv::parse( $words, Catalog::global_parameters() )['positional'] ) );
    }

    private static function may_begin( array $positional, array $path ): bool {
        foreach ( $path as $i => $word ) {
            if ( ! isset( $positional[ $i ] ) ) {
                return true;
            }
            $typed = \Easy_MCP_AI\Ascii::lower( $positional[ $i ] );
            if ( 0 === $i ) {
                $typed = Argv::TOP_LEVEL_ALIASES[ $typed ] ?? $typed;
            }
            if ( $typed !== $word ) {
                return false;
            }
        }
        return true;
    }

    private static function typed_command_word( array $words ): ?string {
        foreach ( $words as $i => $word ) {
            if ( ( 0 === $i && 'wp' === $word ) || 'help' === $word || 0 === strpos( $word, '-' ) ) {
                continue;
            }
            return 1 === preg_match( '/^[a-z][a-z0-9-]*\z/', $word ) ? $word : null;
        }
        return null;
    }

    private static function starts_opaque( string $word ): bool {
        $word = Argv::TOP_LEVEL_ALIASES[ $word ] ?? $word;
        foreach ( self::OPAQUE_COMMANDS as $opaque ) {
            if ( strtok( $opaque, ' ' ) === $word ) {
                return true;
            }
        }
        return false;
    }

    const SECRET_POSITIONALS = array(
        'user check-password'  => array( 1 ),
        'user session destroy' => array( 1 ),
    );

    const KEYED_VALUES = array(
        'option add'          => array( 0, 1 ),
        'option update'       => array( 0, 1 ),
        'option patch'        => array( 1, 2 ),
        'site option add'     => array( 0, 1 ),
        'site option update'  => array( 0, 1 ),
        'site option patch'   => array( 1, 2 ),
        'transient set'       => array( 0, 1 ),
        'transient patch'     => array( 1, 2 ),
        'theme mod set'       => array( 0, 1 ),
        'cache add'           => array( 0, 1 ),
        'cache set'           => array( 0, 1 ),
        'cache replace'       => array( 0, 1 ),
        'cache patch'         => array( 1, 2 ),
        'config add'          => array( 0, 1 ),
        'config set'          => array( 0, 1 ),
        'config update'       => array( 0, 1 ),
        'post meta add'       => array( 1, 2 ),
        'post meta update'    => array( 1, 2 ),
        'post meta delete'    => array( 1, 2 ),
        'post meta patch'     => array( 2, 3 ),
        'user meta add'       => array( 1, 2 ),
        'user meta update'    => array( 1, 2 ),
        'user meta delete'    => array( 1, 2 ),
        'user meta patch'     => array( 2, 3 ),
        'term meta add'       => array( 1, 2 ),
        'term meta update'    => array( 1, 2 ),
        'term meta delete'    => array( 1, 2 ),
        'term meta patch'     => array( 2, 3 ),
        'comment meta add'    => array( 1, 2 ),
        'comment meta update' => array( 1, 2 ),
        'comment meta delete' => array( 1, 2 ),
        'comment meta patch'  => array( 2, 3 ),
        'network meta add'    => array( 1, 2 ),
        'network meta update' => array( 1, 2 ),
        'network meta delete' => array( 1, 2 ),
        'network meta patch'  => array( 2, 3 ),
        'site meta add'       => array( 1, 2 ),
        'site meta update'    => array( 1, 2 ),
        'site meta delete'    => array( 1, 2 ),
        'site meta patch'     => array( 2, 3 ),
        'widget patch'        => array( 1, 2 ),
    );

    const OPTION_KEYED = array( 'option add', 'option update', 'option patch', 'site option add', 'site option update', 'site option patch', 'network meta add', 'network meta update', 'network meta delete', 'network meta patch' );

    const URL_POSITIONALS = array(
        'media import'         => 0,
        'media replace'        => 1,
        'embed fetch'          => 0,
        'embed provider match' => 0,
        'theme install'        => 0,
        'plugin install'       => 0,
        'site get'             => 0,
        'post url-to-id'       => 0,
    );

    const SCHEMELESS_URLS = array( 'site get', 'post url-to-id' );

    const ID_QUERIES = array(
        'post url-to-id' => '/^\?(?:p|page_id|attachment_id)=\d+(?:&(?:p|page_id|attachment_id)=\d+)*\z/',
    );

    public static function readable_parts( string $command ): ?array {
        try {
            Shell_Lexer::split( $command );
            return null;
        } catch ( Cli_Parse_Error $e ) {
            unset( $e );
        }
        $parts = array();
        $rest  = $command;
        for ( $round = 0; '' !== trim( $rest ) && $round < 64; $round++ ) {
            $at = null;
            try {
                Shell_Lexer::split( $rest );
            } catch ( Cli_Parse_Error $e ) {
                $at = $e->get_offset();
                if ( null === $at || $at < 0 || $at > strlen( $rest ) ) {
                    break;
                }
            }
            $part = null === $at ? $rest : substr( $rest, 0, $at );
            if ( '' !== trim( $part ) ) {
                list( $masked, $names ) = self::mask_command( $part );
                if ( ! in_array( 'unparseable', $names, true ) ) {
                    $parts[] = array( $part, $masked );
                    $cut = null !== $at && ! in_array( substr( $part, -1 ), array( '"', "'" ), true ) ? self::cut_word_masked( $part ) : null;
                    if ( null !== $cut ) {
                        $parts[] = array( substr( $rest, self::cut_word_start( $part, self::MASK !== $cut ) ), self::MASK );
                        break;
                    }
                }
            }
            if ( null === $at ) {
                break;
            }
            $rest = (string) substr( $rest, $at + 1 );
        }
        return $parts;
    }

    private static function cut_word_masked( string $part ): ?string {
        $probes = ctype_space( substr( $part, -1 ) ) ? array( $part . 'x' ) : array( $part, $part . 'x' );
        foreach ( $probes as $probe ) {
            try {
                Shell_Lexer::split( $probe );
            } catch ( Cli_Parse_Error $e ) {
                continue;
            }
            $masked = self::mask_command( $probe )[0];
            $space  = strrpos( $masked, ' ' );
            $last   = false === $space ? $masked : substr( $masked, $space + 1 );
            if ( self::MASK === substr( $last, -strlen( self::MASK ) ) ) {
                return $last;
            }
        }
        return null;
    }

    private static function cut_word_start( string $part, bool $kept_name ): int {
        if ( ctype_space( substr( $part, -1 ) ) ) {
            return strlen( $part );
        }
        $start = 0;
        foreach ( array( ' ', "\t", "\n" ) as $space ) {
            $found = strrpos( $part, $space );
            if ( false !== $found && $found + 1 > $start ) {
                $start = $found + 1;
            }
        }
        $equals = strpos( $part, '=', $start );
        return $kept_name && '-' === substr( $part, $start, 1 ) && false !== $equals ? $equals + 1 : $start;
    }

    public static function mask_command( string $command ): array {
        try {
            $words = Shell_Lexer::split( $command );
        } catch ( Cli_Parse_Error $e ) {
            return self::fail_closed( $command );
        }

        try {
            $found = self::find_leaf( $words );
        } catch ( Cli_Parse_Error $e ) {
            return self::fail_closed_refused( $words );
        }
        if ( null !== $found && in_array( (string) $found['leaf']['command'], self::OPAQUE_COMMANDS, true ) ) {
            return self::opaque( $words, $found );
        }

        $names = array();
        $text  = \Easy_MCP_AI\Text_Redactor::redact( implode( ' ', self::masked_words( $words, $found, $names ) ) );
        return array( $text, array_values( array_unique( $names ) ) );
    }

    private static function masked_words( array $words, ?array $found, array &$names ): array {
        $replace = self::positional_replacements( $found, $names );

        $out            = array();
        $end_of_options = false;
        foreach ( $words as $word ) {
            $out[]          = self::mask_word( (string) $word, $replace, $names, $end_of_options );
            $end_of_options = $end_of_options || '--' === $word;
        }
        return $out;
    }

    public static function long_values_by_size( string $command, string $masked ): string {
        try {
            $words = Shell_Lexer::split( $command );
            $found = self::find_leaf( $words );
        } catch ( Cli_Parse_Error $e ) {
            return $masked;
        }
        $names   = array();
        $written = self::masked_words( $words, $found, $names );
        foreach ( $words as $i => $word ) {
            $assoc = self::assoc_pair( $word );
            $value = null !== $assoc && is_string( $assoc[1] ) ? $assoc[1] : $word;
            if ( ! \Easy_MCP_AI\Approvals\Preview_Values::is_long( $value ) || self::MASK === substr( $written[ $i ], -strlen( self::MASK ) ) ) {
                continue;
            }
            $by_size = substr( $word, 0, strlen( $word ) - strlen( $value ) ) . \Easy_MCP_AI\Approvals\Preview_Values::size( $value );
            foreach ( array( $written[ $i ], \Easy_MCP_AI\Text_Redactor::redact( $written[ $i ] ) ) as $form ) {
                if ( false !== strpos( $masked, $form ) ) {
                    $masked = str_replace( $form, $by_size, $masked );
                    break;
                }
            }
        }
        return $masked;
    }

    private static function mask_word( string $word, array $replace, array &$names, bool $end_of_options ): string {
        $assoc      = self::assoc_pair( $word );
        $positional = $end_of_options || null === $assoc;
        if ( $positional && isset( $replace[ $word ] ) ) {
            return $replace[ $word ];
        }
        if ( null !== $assoc && is_string( $assoc[1] ) ) {
            return self::mask_flag_value( $word, (string) $assoc[0], $assoc[1], $names );
        }
        if ( $positional && self::json_has_secret_key( $word ) ) {
            $names[] = 'JSON with a secret-named key';
            return self::MASK;
        }
        return self::quoted_value( $word, $names );
    }

    private static function quoted_value( string $value, array &$names ): string {
        $inner = '"' === substr( $value, 0, 1 ) ? json_decode( $value ) : null;
        if ( is_string( $inner ) ) {
            return self::quoted_value( $inner, $names ) === self::quote( $inner ) ? self::quote( $value ) : self::MASK;
        }
        if ( ! \Easy_MCP_AI\Scrub_Bounds::is_json_text( $value ) && ! \Easy_MCP_AI\Scrub_Bounds::is_serialized_array( $value ) && ! \Easy_MCP_AI\Scrub_Bounds::is_serialized_object( $value ) ) {
            return self::quote( $value );
        }
        $own  = static function ( $name ): ?string {
            return is_string( $name ) && self::key_is_secret( $name ) ? self::MASK : null;
        };
        $kept = \Easy_MCP_AI\Nested_Secrets::for_record( $value, $own, true );
        if ( $kept !== $value ) {
            $names[] = 'a secret inside a value';
        }
        return self::MASK === $kept ? self::MASK : self::quote( $kept );
    }

    private static function mask_flag_value( string $word, string $name, string $value, array &$names ): string {
        $flag = (string) substr( $word, 0, strlen( $word ) - strlen( $value ) - 1 );
        if ( '' !== $value && self::key_is_secret( $name ) ) {
            $names[] = $flag;
            return self::quote( $flag . '=' ) . self::MASK;
        }
        if ( self::json_has_secret_key( $value ) ) {
            $names[] = $flag . ' (JSON with a secret-named key)';
            return self::quote( $flag . '=' ) . self::MASK;
        }
        $quoted = self::quoted_value( $value, $names );
        return self::quote( $value ) === $quoted ? self::quote( $word ) : self::quote( $flag . '=' ) . $quoted;
    }

    private static function opaque( array $words, array $found ): array {
        $parsed = Argv::parse( $words, Catalog::global_parameters() );
        $helps  = 0;
        while ( isset( $parsed['positional'][ $helps ] ) && 'help' === $parsed['positional'][ $helps ] ) {
            ++$helps;
        }
        $path = implode( ' ', $found['path'] );
        $kept = ( isset( $words[0] ) && 'wp' === $words[0] ? 'wp ' : '' ) . str_repeat( 'help ', $helps ) . $path;
        if ( array() === $found['rest'] && array() === $parsed['assoc'] ) {
            return array( $kept, array() );
        }
        return array( $kept . ' ' . self::MASK, array( 'arguments of ' . $path ) );
    }

    private static function positional_replacements( ?array $found, array &$names ): array {
        if ( null === $found ) {
            return array();
        }
        $command = (string) $found['leaf']['command'];
        $rest    = array_values( array_map( 'strval', $found['rest'] ) );

        return array_replace(
            self::secret_positionals( $command, $found['leaf'], $rest, $names ),
            self::keyed_value_secrets( $command, $rest, $names ),
            self::url_secrets( $command, $rest, $names )
        );
    }

    private static function find_leaf( array $words ): ?array {
        try {
            $globals = Catalog::global_parameters();
        } catch ( \RuntimeException $e ) {
            return null;
        }
        $parsed     = Argv::parse( $words, $globals );
        $positional = array_map( 'strval', $parsed['positional'] );
        while ( count( $positional ) > 1 && 'help' === $positional[0] ) {
            array_shift( $positional );
        }
        try {
            $found = Catalog::find( $positional );
        } catch ( \RuntimeException $e ) {
            return null;
        }
        return null === $found['leaf'] ? null : $found;
    }

    private static function secret_positionals( string $command, array $leaf, array $rest, array &$names ): array {
        if ( ! isset( self::SECRET_POSITIONALS[ $command ] ) ) {
            return array();
        }
        $params  = self::positional_names( $leaf );
        $replace = array();
        foreach ( self::SECRET_POSITIONALS[ $command ] as $index ) {
            if ( isset( $rest[ $index ] ) && '' !== $rest[ $index ] ) {
                $replace[ $rest[ $index ] ] = self::MASK;
                $names[]                    = '<' . ( isset( $params[ $index ] ) ? $params[ $index ] : 'secret' ) . '>';
            }
        }
        return $replace;
    }

    private static function keyed_value_secrets( string $command, array $rest, array &$names ): array {
        if ( ! isset( self::KEYED_VALUES[ $command ] ) ) {
            return array();
        }
        list( $key_index, $value_index ) = self::KEYED_VALUES[ $command ];
        if ( ! isset( $rest[ $key_index ] ) ) {
            return array();
        }
        if ( self::key_is_secret( $rest[ $key_index ] ) ) {
            return self::secret_key_values( $rest, $key_index, $value_index, $names );
        }
        $store = in_array( $command, self::OPTION_KEYED, true ) ? \Easy_MCP_AI\Credential_Options::member_store( $rest[ $key_index ] ) : null;
        if ( null !== $store && ! self::is_patch( $command ) ) {
            return self::secret_key_values( $rest, $key_index, $value_index, $names );
        }
        return self::is_patch( $command ) ? self::secret_path_value( $rest, $key_index, $value_index, $names, null === $store ? '' : $store['member'] ) : array();
    }

    private static function secret_key_values( array $rest, int $key_index, int $value_index, array &$names ): array {
        $replace = array();
        foreach ( array_slice( $rest, $value_index ) as $value ) {
            if ( '' !== $value && $value !== $rest[ $key_index ] ) {
                $replace[ $value ] = self::MASK;
            }
        }
        if ( $replace ) {
            $names[] = "value of '" . $rest[ $key_index ] . "'";
        }
        return $replace;
    }

    private static function secret_path_value( array $rest, int $key_index, int $value_index, array &$names, string $member = '' ): array {
        $tail  = array_slice( $rest, $value_index );
        $value = 'delete' !== $rest[0] && count( $tail ) >= 2 ? (string) array_pop( $tail ) : '';
        if ( '' === $value ) {
            return array();
        }
        $secret = Handlers\Option_Handler::path_is_secret( $tail, $value ) || ( '' !== $member && $tail[0] === $member );
        foreach ( $tail as $element ) {
            $secret = $secret || self::key_is_secret( $element );
        }
        if ( ! $secret ) {
            return array();
        }
        $names[] = "value of '" . implode( ' ', array_merge( array( $rest[ $key_index ] ), $tail ) ) . "'";
        return array( $value => self::MASK );
    }

    private static function url_secrets( string $command, array $rest, array &$names ): array {
        if ( ! isset( self::URL_POSITIONALS[ $command ] ) ) {
            return array();
        }
        $replace = array();
        foreach ( array_slice( $rest, self::URL_POSITIONALS[ $command ] ) as $value ) {
            $stripped = self::strip_url_secrets( $value, $command );
            if ( null !== $stripped ) {
                $replace[ $value ] = $stripped;
                $names[]           = self::query_start( $value, $command ) < strlen( $value ) ? 'url query' : 'url user';
            }
        }
        return $replace;
    }

    private static function key_is_secret( string $key ): bool {
        return Handlers\Option_Handler::key_is_secret( $key );
    }

    private static function is_patch( string $command ): bool {
        return ' patch' === substr( $command, -6 );
    }

    private static function json_has_secret_key( string $word ): bool {
        if ( '' === $word || ( '{' !== $word[0] && '[' !== $word[0] ) ) {
            return false;
        }
        $decoded = json_decode( $word, true );
        return is_array( $decoded ) && self::has_secret_key( $decoded );
    }

    private static function has_secret_key( array $data ): bool {
        foreach ( $data as $key => $value ) {
            if ( is_string( $key ) && self::key_is_secret( $key ) ) {
                return true;
            }
            if ( is_array( $value ) && self::has_secret_key( $value ) ) {
                return true;
            }
        }
        return false;
    }

    private static function strip_url_secrets( string $value, string $command = '' ): ?string {
        $schemeless = in_array( $command, self::SCHEMELESS_URLS, true );
        if ( ! $schemeless && ! \Easy_MCP_AI\Ascii::matches( '#^[\x00-\x20]*[a-z][a-z0-9+.\-]*://#', $value ) ) {
            return null;
        }
        $cut  = self::query_start( $value, $command );
        $head = substr( $value, 0, $cut );
        $safe = $schemeless ? self::without_userinfo( $head ) : $head;
        if ( $cut >= strlen( $value ) ) {
            return $safe === $head ? null : self::quote( $safe );
        }
        return self::quote( $safe . $value[ $cut ] ) . self::MASK;
    }

    public static function url_for_message( string $url, string $command = '' ): string {
        $cut  = self::query_start( $url, $command );
        $head = self::without_userinfo( substr( $url, 0, $cut ) );
        return $cut >= strlen( $url ) ? $head : $head . $url[ $cut ] . self::MASK;
    }

    private static function query_start( string $url, string $command ): int {
        $cut = strcspn( $url, '?#' );
        if ( isset( self::ID_QUERIES[ $command ] ) && 1 === preg_match( self::ID_QUERIES[ $command ], substr( $url, $cut ) ) ) {
            return strlen( $url );
        }
        return $cut;
    }

    private static function without_userinfo( string $head ): string {
        $start = 1 === preg_match( '#^[\x00-\x20]*(?:[a-z][a-z0-9+.\-]*:(?=/))?/*#', \Easy_MCP_AI\Ascii::lower( $head ), $lead ) ? strlen( $lead[0] ) : 0;
        $end   = strpos( $head, '/', $start );
        $at    = strrpos( false === $end ? substr( $head, $start ) : substr( $head, $start, $end - $start ), '@' );
        return false === $at ? $head : substr( $head, 0, $start ) . self::MASK . substr( $head, $start + $at );
    }

    private static function fail_closed( string $command ): array {
        $plain = array();
        foreach ( preg_split( '/[ \t]+/', trim( $command ) ) as $word ) {
            if ( ! preg_match( '/^[a-z][a-z0-9-]*\z/', (string) $word ) || count( $plain ) >= 6 ) {
                break;
            }
            $plain[] = (string) $word;
        }
        if ( isset( $plain[0] ) && 'wp' === $plain[0] ) {
            array_shift( $plain );
        }
        $path = array();
        try {
            $found = Catalog::find( $plain );
            $path  = $found['path'];
        } catch ( \RuntimeException $e ) {
            $path = array();
        }
        $kept = $path ? implode( ' ', $path ) . ' ' : '';
        return array( $kept . self::MASK, array( 'unparseable' ) );
    }

    private static function fail_closed_refused( array $words ): array {
        $kept  = array();
        $names = array();
        $at    = 0;
        foreach ( $words as $word ) {
            $word = (string) $word;
            if ( preg_match( Argv::ENV_ASSIGNMENT, $word, $m ) ) {
                $kept[]  = self::quote( $m[0] ) . self::MASK;
                $names[] = 'environment assignment';
            } elseif ( 'wp' === $word || preg_match( '#' . Argv::ALIAS_REGEX . '#', $word ) ) {
                $kept[] = self::quote( $word );
            } else {
                break;
            }
            ++$at;
        }
        list( $rest ) = self::fail_closed( implode( ' ', array_slice( $words, $at ) ) );
        $kept[]       = $rest;
        $names[]      = 'unparseable';
        return array( \Easy_MCP_AI\Text_Redactor::redact( implode( ' ', $kept ) ), array_values( array_unique( $names ) ) );
    }

    private static function positional_names( array $leaf ): array {
        $names = array();
        foreach ( isset( $leaf['params'] ) ? (array) $leaf['params'] : array() as $param ) {
            if ( isset( $param['type'], $param['name'] ) && 'positional' === $param['type'] ) {
                $names[] = (string) $param['name'];
            }
        }
        return $names;
    }

    private static function assoc_pair( string $word ): ?array {
        $pairs = Argv::extract_assoc( array( $word ) )[1];
        return isset( $pairs[0] ) ? $pairs[0] : null;
    }

    private static function quote( string $word ): string {
        if ( '' === $word ) {
            return "''";
        }
        if ( preg_match( '#^[A-Za-z0-9_\-.,:/@%+=]+\z#', $word ) ) {
            return $word;
        }
        return "'" . str_replace( "'", "'\\''", $word ) . "'";
    }
}
