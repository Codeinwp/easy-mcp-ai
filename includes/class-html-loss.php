<?php

namespace Easy_MCP_AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Html_Loss {

    const MAX_NAMED = 10;

    public static function removed( string $html, string $context = 'post' ): array {
        if ( false === strpos( $html, '<' ) ) {
            return array();
        }
        return self::lost( $html, \wp_kses( $html, $context ) );
    }

    public static function lost( string $html, string $kept ): array {
        if ( $kept === $html || false === strpos( $html, '<' ) ) {
            return array();
        }
        $after = self::inventory( $kept );
        $lost  = array();
        foreach ( self::inventory( $html )['elements'] as $element ) {
            $tag = $element['tag'];
            if ( ( $after['counts'][ $tag ] ?? 0 ) > 0 ) {
                --$after['counts'][ $tag ];
                $lost = array_merge( $lost, self::lost_attributes( $element, $after['attributes'][ $tag ] ?? array() ) );
                continue;
            }
            $lost[] = '<' . $tag . '>';
        }
        if ( ! method_exists( \WP_HTML_Tag_Processor::class, 'get_modifiable_text' ) && false !== stripos( $html, '<![CDATA[' ) ) {
            $lost[] = '<![CDATA[';
        }
        foreach ( self::bogus_comment_tags( $html ) as $bogus ) {
            if ( false === strpos( $kept, $bogus[1] ) ) {
                $lost[] = $bogus[0];
            }
        }
        $unfinished = self::unfinished( $html );
        if ( null !== $unfinished && substr( $kept, -strlen( $unfinished[1] ) ) !== $unfinished[1] ) {
            $lost[] = $unfinished[0];
        }
        return array_values( array_unique( $lost ) );
    }

    private static function unfinished( string $html ): ?array {
        $tags = self::tags( $html );
        $from = array() === $tags ? 0 : $tags[ count( $tags ) - 1 ][3];
        $tail = (string) substr( $html, $from );
        $text = preg_replace_callback(
            '#<!--(?:-?>|.*?(?:--!?>|\z))|<(?:\?|!|/(?![a-z]))[^>]*(?:>|\z)#is',
            static function ( array $comment ): string {
                return str_repeat( ' ', strlen( $comment[0] ) );
            },
            $tail
        );
        if ( ! preg_match( '#<([a-z][a-z0-9-]*)#i', null === $text ? $tail : $text, $match, PREG_OFFSET_CAPTURE ) ) {
            return null;
        }
        $match[0][1] += $from;
        return array( '<' . strtolower( $match[1][0] ) . '>', substr( $html, (int) $match[0][1] ) );
    }

    private static function bogus_comment_tags( string $html ): array {
        $found = array();
        $from  = 0;
        foreach ( array_merge( self::tags( $html ), array( array( '', false, strlen( $html ), 0 ) ) ) as $tag ) {
            $text = (string) substr( $html, $from, $tag[2] - $from );
            $from = $tag[3];
            if ( ! preg_match_all( '#<!--(?:-?>|.*?(?:--!?>|\z))|<(?:\?|!(?!--)|/(?![a-z]))[^>]*>?#is', $text, $comments ) ) {
                continue;
            }
            foreach ( $comments[0] as $comment ) {
                if ( 0 !== strpos( $comment, '<!--' ) && preg_match( '#<([a-z][a-z0-9-]*)#i', (string) substr( $comment, 1 ), $match ) ) {
                    $found[] = array( '<' . strtolower( $match[1] ) . '>', $comment );
                }
            }
        }
        return $found;
    }

    public static function introduced( $value, $stored, string $context = 'post' ): array {
        $held = array_fill_keys( self::strings( $stored ), true );
        $lost = array();
        foreach ( self::strings( $value ) as $text ) {
            if ( isset( $held[ $text ] ) ) {
                continue;
            }
            $lost = array_merge( $lost, self::removed( $text, $context ) );
        }
        return array_values( array_unique( $lost ) );
    }

    private static function tags( string $html ): array {
        $processor = new class( $html ) extends \WP_HTML_Tag_Processor {
            public function span(): ?array {
                if ( ! $this->set_bookmark( 'easy_mcp_ai_tag' ) ) {
                    return null;
                }
                $span = $this->bookmarks['easy_mcp_ai_tag'];
                $this->release_bookmark( 'easy_mcp_ai_tag' );
                return array( (int) $span->start, isset( $span->length ) ? $span->start + $span->length : $span->end + 1 );
            }
        };
        $tags = array();
        while ( $processor->next_tag( array( 'tag_closers' => 'visit' ) ) ) {
            $span = $processor->span();
            if ( null === $span ) {
                break;
            }
            $tags[] = array( strtoupper( (string) $processor->get_tag() ), (bool) $processor->is_tag_closer(), $span[0], $span[1] );
        }
        return $tags;
    }

    public static function reason(): string {
        $cause = \Easy_MCP_AI\MCP\Blocked_Capability::cause( 'unfiltered_html' );
        return null === $cause
            ? sprintf( 'WordPress filters the HTML of an account without the unfiltered_html capability, and %s does not have it', \Easy_MCP_AI\Auth\Role_Ceiling::who_lacks( 'unfiltered_html', 'yours' ) )
            : 'WordPress filters the HTML of an account without the unfiltered_html capability, which ' . $cause;
    }

    public static function short_reason(): string {
        if ( null === \Easy_MCP_AI\MCP\Blocked_Capability::cause( 'unfiltered_html' ) ) {
            return \Easy_MCP_AI\Auth\Role_Ceiling::who_lacks( 'unfiltered_html', 'your account' ) . ' lacks the unfiltered_html capability';
        }
        return \defined( 'DISALLOW_UNFILTERED_HTML' ) && \DISALLOW_UNFILTERED_HTML
            ? 'DISALLOW_UNFILTERED_HTML denies unfiltered_html to every account'
            : 'only a super admin has unfiltered_html on this network';
    }

    public static function listed( array $items ): string {
        $named = array_slice( $items, 0, self::MAX_NAMED );
        $more  = count( $items ) - count( $named );
        return implode( ', ', $named ) . ( $more > 0 ? sprintf( ' and %d more', $more ) : '' );
    }

    private static function inventory( string $html ): array {
        $out       = array(
            'elements'   => array(),
            'counts'     => array(),
            'attributes' => array(),
        );
        $processor = new \WP_HTML_Tag_Processor( $html );
        while ( $processor->next_tag( array( 'tag_closers' => 'skip' ) ) ) {
            $tag        = strtolower( (string) $processor->get_tag() );
            $attributes = array();
            foreach ( (array) $processor->get_attribute_names_with_prefix( '' ) as $name ) {
                $value = $processor->get_attribute( $name );
                if ( null === $value ) {
                    continue;
                }
                $attributes[ $name ]                  = $value;
                $out['attributes'][ $tag ][ $name ][] = $value;
            }
            $out['elements'][]     = array(
                'tag'        => $tag,
                'attributes' => $attributes,
            );
            $out['counts'][ $tag ] = ( $out['counts'][ $tag ] ?? 0 ) + 1;
        }
        return $out;
    }

    private static function lost_attributes( array $element, array $kept ): array {
        $lost = array();
        foreach ( $element['attributes'] as $name => $value ) {
            foreach ( self::lost_parts( $name, $value, $kept[ $name ] ?? array() ) as $part ) {
                $lost[] = $part . ' on <' . $element['tag'] . '>';
            }
        }
        return $lost;
    }

    private static function lost_parts( string $name, $value, array $kept ): array {
        if ( in_array( self::scheme_lowered( $value ), array_map( array( self::class, 'scheme_lowered' ), $kept ), true ) ) {
            return array();
        }
        if ( 'style' !== $name || ! is_string( $value ) ) {
            return array( $name );
        }
        $declarations = self::declarations( $value );
        $fewest       = null;
        foreach ( $kept as $candidate ) {
            if ( is_string( $candidate ) ) {
                $missing = array_values( array_diff( $declarations, self::declarations( $candidate ) ) );
                $fewest  = null === $fewest || count( $missing ) < count( $fewest ) ? $missing : $fewest;
            }
        }
        if ( null === $fewest ) {
            return array( $name );
        }
        return array_values(
            array_unique(
                array_map(
                    static function ( string $declaration ): string {
                        return strtolower( trim( strstr( $declaration, ':', true ) ?: $declaration ) ) . ' in style';
                    },
                    $fewest
                )
            )
        );
    }

    private static function scheme_lowered( $value ) {
        if ( ! is_string( $value ) || 1 !== preg_match( '/^\s*([a-z][a-z0-9+.\-]*)\s*:/i', $value, $scheme ) ) {
            return $value;
        }
        return strtolower( $scheme[1] ) . ':' . substr( $value, strlen( $scheme[0] ) );
    }

    private static function declarations( string $style ): array {
        return array_values( array_filter( array_map( 'trim', explode( ';', $style ) ), 'strlen' ) );
    }

    private static function strings( $value ): array {
        if ( is_string( $value ) ) {
            $start   = ltrim( $value );
            $decoded = ( '' !== $start && in_array( $start[0], array( '{', '[' ), true ) ) ? json_decode( $value, true ) : null;
            return is_array( $decoded ) ? array_merge( array( $value ), self::strings( $decoded ) ) : array( $value );
        }
        if ( ! is_array( $value ) && ! is_object( $value ) ) {
            return array();
        }
        $out = array();
        foreach ( (array) $value as $item ) {
            $out = array_merge( $out, self::strings( $item ) );
        }
        return $out;
    }
}
