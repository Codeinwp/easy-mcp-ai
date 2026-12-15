<?php
namespace Easy_MCP_AI\Tools\Blocks;

use Easy_MCP_AI\Builders\Layout_Adapter;
use Easy_MCP_AI\Compat\Spectra_Blocks_Abilities;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Tool_Status;
use Easy_MCP_AI\Tools\Posts\Block_Structure_Guard;
use Easy_MCP_AI\Tools\Site_Conditions;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Vendor_Block_Rules {

    const GENERATEBLOCKS = 'generateblocks/';

    const SPECTRA_LEGACY = 'uagb/';

    const GENERATEBLOCKS_MEASURED = array( '2.5.1' );

    const SPECTRA_LEGACY_MEASURED = array( '2.20.8' );

    const GENERATEBLOCKS_STYLED = array( 'element', 'text', 'media', 'shape', 'query', 'looper', 'loop-item', 'query-page-numbers' );

    const GENERATEBLOCKS_BUILDS_TAG = array( 'looper', 'query-page-numbers' );

    const GENERATEBLOCKS_NOTE = 'GenerateBlocks blocks (element, text, media, shape, query, looper, loop-item, query-page-numbers): the page prints a block\'s `css` attribute, never its `styles`. Send `styles` and the block, post, page, custom post type and synced pattern tools add the `uniqueId`, the `css` and the class gb-<block>-<uniqueId> on the block\'s first tag, and list it in `blocks_completed`; `set_attributes` takes `styles` or `css` without `force`. Any other attribute of a block with HTML needs `replace` with the whole block.';

    const GENERATEBLOCKS_UNMEASURED_NOTE = 'GenerateBlocks blocks: the page prints a block\'s `css` attribute, never its `styles`. On this GenerateBlocks version these tools only warn (`block_warnings`) and save the content as sent: write the `uniqueId` (eight hexadecimal characters no other block of that type on the page has), the `css` under .gb-<block>-<uniqueId> and that class on the block\'s first tag yourself.';

    const SPECTRA_LEGACY_NOTE = 'Spectra (uagb/) blocks: Spectra builds a block\'s CSS from its attributes under .uagb-block-<block_id>. Give each block a `block_id` no other Spectra block on the page has, with the class uagb-block-<block_id> on its first tag; a new block whose id another one holds is refused (on a Spectra version these rules were not measured on, saved with a warning). To change an attribute of a block with HTML, use `replace` with the whole block.';

    const USABLE_ID = '/^[A-Za-z0-9_-]{1,64}\z/';

    const COMPLETES = ' A GenerateBlocks block the call adds or changes with `styles` but without its `uniqueId`, its `css` or the class on its first tag gets them, named in `blocks_completed`; one that cannot be completed is refused and nothing is saved.';

    const REFUSES = ' A GenerateBlocks block the call adds or changes without its `uniqueId`, the `css` of its `styles` or the class on its first tag is refused and nothing is saved.';

    const SPECTRA_REFUSES = ' A Spectra (`uagb/`) block the call adds or changes whose `block_id` another block of the content holds is refused and nothing is saved.';

    const UNMEASURED = ' On a version of the plugin these rules were not measured on, the content is saved as sent';

    const WARNED = ' and `%s` names the problem';

    const SET_ATTRIBUTES = ' `set_attributes` takes a GenerateBlocks block\'s `styles` or `css` without `force`.';

    const SPECTRA_LEGACY_POPUP = 'uagb/popup-builder';

    const SPECTRA_LEGACY_POPUP_NOTE = 'Spectra popups: a popup is a post of the type `spectra-popup` (REST base `spectra-popup`) holding one uagb/popup-builder block, with the meta `spectra-popup-type`, `spectra-popup-enabled` and `spectra-popup-repetition`. The block needs `variationSelected: true`, a `variantType` equal to the meta type and that variant\'s wrapper HTML as the editor writes it; a bare self-closing block opens in the editor on the variation picker.';

    const SPECTRA_BLOCKS = 'spectra/';

    const SPECTRA_BLOCKS_NOTE = 'Spectra Blocks (spectra/) blocks: a popup is a post of the type `spectra-blocks-popup` holding one spectra/popup-builder block, whose attributes are the popup\'s trigger and display settings. Popups, global styles and the block switches are managed by Spectra Blocks\' own abilities, which an administrator can switch on in wp-admin under %s.';

    const EXAMPLE = "A GenerateBlocks block whose styles reach the page:\n<!-- wp:generateblocks/text {\"uniqueId\":\"1a2b3c4d\",\"tagName\":\"p\",\"styles\":{\"color\":\"#ff0000\"},\"css\":\".gb-text-1a2b3c4d{color:#ff0000}\"} -->\n<p class=\"gb-text gb-text-1a2b3c4d\">Text</p>\n<!-- /wp:generateblocks/text -->\nThe uniqueId is eight hexadecimal characters no other block of that type on the page has; the class gb-<block>-<uniqueId> is on the block's first tag; css holds the rules under .gb-<block>-<uniqueId>. The block, post, page and custom post type tools add the id, the class and the css themselves when styles is sent without them.";

    public function settle( string $stored, string $content, bool $complete ): array {
        $settled = array(
            'content'   => $content,
            'completed' => array(),
            'warnings'  => array(),
        );
        $enforced = array_filter(
            array(
                self::GENERATEBLOCKS => $this->enforced( $content, self::GENERATEBLOCKS, 'GENERATEBLOCKS_VERSION', self::GENERATEBLOCKS_MEASURED ),
                self::SPECTRA_LEGACY => $this->enforced( $content, self::SPECTRA_LEGACY, 'UAGB_VER', self::SPECTRA_LEGACY_MEASURED ),
            ),
            'is_bool'
        );
        if ( array() === $enforced ) {
            return $settled;
        }

        $blocks  = parse_blocks( $content );
        $all     = array();
        $parents = array();
        self::collect( $blocks, $all, $parents );
        $before         = array();
        $stored_parents = array();
        $parsed         = parse_blocks( $stored );
        self::collect( $parsed, $before, $stored_parents );

        $known        = array();
        $placed       = array();
        $stored_by_id = array();
        foreach ( $before as $index => $block ) {
            $signature           = self::signature( $block );
            $known[ $signature ] = ( $known[ $signature ] ?? 0 ) + 1;
            $place               = $stored_parents[ $index ] . $signature;
            $placed[ $place ]    = ( $placed[ $place ] ?? 0 ) + 1;
            $id                  = self::id_of( $block )[1];
            if ( '' !== $id ) {
                $stored_by_id[ $block['blockName'] ][ $id ][ $signature ] = array(
                    'attrs' => $block['attrs'],
                    'html'  => self::own_html( $block ),
                );
            }
        }

        $signatures = array();
        foreach ( $all as $index => $block ) {
            if ( isset( $enforced[ self::vendor_of( $block['blockName'] ) ] ) ) {
                $signatures[ $index ] = self::signature( $block );
            }
        }
        $kept = array();
        foreach ( $signatures as $index => $signature ) {
            $place = $parents[ $index ] . $signature;
            if ( ! empty( $placed[ $place ] ) ) {
                --$placed[ $place ];
                --$known[ $signature ];
                $kept[ $index ] = true;
            }
        }
        foreach ( $signatures as $index => $signature ) {
            if ( ! isset( $kept[ $index ] ) && ! empty( $known[ $signature ] ) ) {
                --$known[ $signature ];
                $kept[ $index ] = true;
            }
        }

        $taken = array();
        foreach ( array_keys( $kept ) as $index ) {
            self::take( $taken, $all[ $index ] );
        }
        $touched = array_keys( array_diff_key( $signatures, $kept ) );

        $sent = array();
        foreach ( $touched as $index ) {
            $vendor = self::vendor_of( $all[ $index ]['blockName'] );
            $act    = $enforced[ $vendor ];
            if ( self::SPECTRA_LEGACY === $vendor ) {
                $problem = self::spectra_problem( $all[ $index ], $taken );
            } else {
                $completes = $act && $complete;
                $as_sent   = $all[ $index ];
                $stored_as = self::stored_as( $as_sent, $stored_by_id[ $as_sent['blockName'] ][ self::id_of( $as_sent )[1] ] ?? array(), $known );
                $done      = $completes ? $this->complete_generateblocks( $all[ $index ], $taken, $stored_as ) : null;
                $problem   = null === $done ? self::generateblocks_problem( $all[ $index ], $taken, $stored_as, $completes ) : null;
                if ( null !== $done && array() !== $done['added'] ) {
                    $settled['completed'][] = $done;
                    $sent[ $index ]         = $as_sent;
                }
            }
            if ( null !== $problem && $act ) {
                throw new Detailed_Tool_Error( $problem[0] . ' Nothing was saved.', $problem[1] . ' Nothing was saved.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( null !== $problem ) {
                $settled['warnings'][] = $problem[0] . ' This version of the block plugin is not one these rules were measured on, so the content is saved as sent.';
            }
            self::take( $taken, $all[ $index ] );
        }

        if ( array() === $sent ) {
            return $settled;
        }
        $rewritten = self::rewrite( $content, $all, $sent );
        if ( null === $rewritten ) {
            $refusal = 'A GenerateBlocks block of this content could not be completed where it stands. Send each styled block with its uniqueId, its css and its class.';
            throw new Detailed_Tool_Error( $refusal . ' Nothing was saved.', $refusal . ' ' . self::EXAMPLE . ' Nothing was saved.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $settled['content'] = $rewritten;
        return $settled;
    }

    private static function rewrite( string $content, array $all, array $sent ): ?string {
        if ( false === preg_match_all( Block_Structure_Guard::DELIMITER, $content, $comments, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
            return null;
        }
        $openers = array_values(
            array_filter(
                $comments,
                static function ( array $comment ): bool {
                    return '' === $comment['closer'][0];
                }
            )
        );
        if ( count( $openers ) !== count( $all ) ) {
            return null;
        }
        krsort( $sent );
        foreach ( $sent as $index => $as_sent ) {
            $opener = $openers[ $index ];
            $name   = ( '' === $opener['namespace'][0] ? 'core/' : $opener['namespace'][0] ) . $opener['name'][0];
            $was    = (array) ( $as_sent['innerContent'] ?? array() );
            $now    = (array) ( $all[ $index ]['innerContent'] ?? array() );
            $before = isset( $was[0] ) && is_string( $was[0] ) ? $was[0] : '';
            $after  = isset( $now[0] ) && is_string( $now[0] ) ? $now[0] : '';
            $end    = $opener[0][1] + strlen( $opener[0][0] );
            $attrs = $opener['attrs'] ?? array( '', -1 );
            $own = $name === $all[ $index ]['blockName'] && '' !== $attrs[0] && json_decode( $attrs[0], true ) === $as_sent['attrs'];
            if ( ! $own || array_slice( $was, 1 ) !== array_slice( $now, 1 ) || substr( $content, $end, strlen( $before ) ) !== $before ) {
                return null;
            }
            $settings = self::completed_settings( $attrs[0], $as_sent['attrs'], $all[ $index ]['attrs'] );
            if ( null === $settings ) {
                return null;
            }
            $content = substr_replace( $content, $after, $end, strlen( $before ) );
            $content = substr_replace( $content, $settings . ' ', $attrs[1], strlen( $attrs[0] ) );
        }
        return $content;
    }

    private static function completed_settings( string $json, array $sent, array $now ): ?string {
        $settings = json_decode( $json );
        if ( ! $settings instanceof \stdClass ) {
            return null;
        }
        foreach ( $now as $name => $value ) {
            if ( ! array_key_exists( $name, $sent ) || $sent[ $name ] !== $value ) {
                $settings->{$name} = $value;
            }
        }
        return serialize_block_attributes( $settings );
    }

    public static function description( bool $completes, string $warnings = 'block_warnings' ): string {
        if ( ! Site_Conditions::holds( Site_Conditions::VENDOR_BLOCKS ) ) {
            return '';
        }
        $rules = ( defined( 'GENERATEBLOCKS_VERSION' ) ? ( $completes ? self::COMPLETES : self::REFUSES ) : '' ) . ( defined( 'UAGB_VER' ) ? self::SPECTRA_REFUSES : '' );
        return $rules . self::UNMEASURED . ( '' === $warnings ? '' : sprintf( self::WARNED, $warnings ) ) . '.';
    }

    public static function ops_description(): string {
        if ( ! Site_Conditions::holds( Site_Conditions::VENDOR_BLOCKS ) ) {
            return '';
        }
        $acts = true === ( new self() )->measured( 'GENERATEBLOCKS_VERSION', self::GENERATEBLOCKS_MEASURED );
        return ( $acts ? self::SET_ATTRIBUTES : '' ) . self::description( true, 'warnings' );
    }

    public function notes( array $names ): array {
        $notes = array();
        foreach ( $names as $name ) {
            $vendor = self::vendor_of( (string) $name );
            if ( self::GENERATEBLOCKS === $vendor && self::is_styled_generateblocks( (string) $name ) ) {
                $measured                       = $this->measured( 'GENERATEBLOCKS_VERSION', self::GENERATEBLOCKS_MEASURED );
                $notes[ self::GENERATEBLOCKS ] = true === $measured ? self::GENERATEBLOCKS_NOTE : ( false === $measured ? self::GENERATEBLOCKS_UNMEASURED_NOTE : null );
            }
            if ( self::SPECTRA_LEGACY === $vendor && null !== $this->version( 'UAGB_VER' ) ) {
                $notes[ self::SPECTRA_LEGACY ] = self::SPECTRA_LEGACY_NOTE;
                if ( self::SPECTRA_LEGACY_POPUP === $name ) {
                    $notes[ self::SPECTRA_LEGACY_POPUP ] = self::SPECTRA_LEGACY_POPUP_NOTE;
                }
            }
            if ( 0 === strpos( (string) $name, self::SPECTRA_BLOCKS ) && Spectra_Blocks_Abilities::plugin_loaded() ) {
                $notes[ self::SPECTRA_BLOCKS ] = sprintf( self::SPECTRA_BLOCKS_NOTE, Tool_Status::switch_path() );
            }
        }
        return array_values( array_filter( $notes ) );
    }

    public function settles_attribute( string $name, string $key, $value ): bool {
        if ( ! self::is_styled_generateblocks( $name ) || true !== $this->measured( 'GENERATEBLOCKS_VERSION', self::GENERATEBLOCKS_MEASURED ) ) {
            return false;
        }
        return ( 'css' === $key && is_string( $value ) ) || ( 'styles' === $key && is_array( $value ) && array() !== $value );
    }

    protected function random_id(): string {
        return bin2hex( random_bytes( 4 ) );
    }

    protected function version( string $constant ): ?string {
        return defined( $constant ) ? (string) constant( $constant ) : null;
    }

    private function measured( string $constant, array $measured ): ?bool {
        $version = $this->version( $constant );
        return null === $version ? null : Layout_Adapter::writes_on( $version, $measured, array() );
    }

    private function enforced( string $content, string $prefix, string $constant, array $measured ): ?bool {
        return false === strpos( $content, 'wp:' . $prefix ) ? null : $this->measured( $constant, $measured );
    }

    private static function collect( array &$blocks, array &$found, array &$parents, string $parent = '' ): void {
        foreach ( $blocks as &$block ) {
            if ( ! is_array( $block ) ) {
                continue;
            }
            $inside = $parent;
            if ( ! empty( $block['blockName'] ) ) {
                $block['attrs'] = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
                $found[]        = &$block;
                $parents[]      = $parent;
                $inside         = md5( $parent . self::signature( $block ) );
            }
            if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
                self::collect( $block['innerBlocks'], $found, $parents, $inside );
            }
        }
    }

    private static function signature( array $block ): string {
        return $block['blockName'] . "\0" . wp_json_encode( $block['attrs'] ) . "\0" . self::own_html( $block );
    }

    private static function own_html( array $block ): string {
        $html = '';
        foreach ( (array) ( $block['innerContent'] ?? array() ) as $chunk ) {
            $html .= is_string( $chunk ) ? $chunk : "\0";
        }
        return $html;
    }

    private static function vendor_of( string $name ): string {
        if ( 0 === strpos( $name, self::GENERATEBLOCKS ) ) {
            return self::GENERATEBLOCKS;
        }
        return 0 === strpos( $name, self::SPECTRA_LEGACY ) ? self::SPECTRA_LEGACY : '';
    }

    private static function is_styled_generateblocks( string $name ): bool {
        return 0 === strpos( $name, self::GENERATEBLOCKS ) && in_array( substr( $name, strlen( self::GENERATEBLOCKS ) ), self::GENERATEBLOCKS_STYLED, true );
    }

    private static function text_attribute( array $block, string $key ): string {
        return isset( $block['attrs'][ $key ] ) && is_string( $block['attrs'][ $key ] ) ? $block['attrs'][ $key ] : '';
    }

    private static function id_of( array $block ): array {
        $spectra = self::SPECTRA_LEGACY === self::vendor_of( $block['blockName'] );
        $id      = $block['attrs'][ $spectra ? 'block_id' : 'uniqueId' ] ?? '';
        $id      = is_string( $id ) || is_int( $id ) ? (string) $id : '';
        return $spectra ? array( self::SPECTRA_LEGACY, $id ) : array( $block['blockName'], '0' === $id ? '' : $id );
    }

    private static function take( array &$taken, array $block ): void {
        list( $group, $id ) = self::id_of( $block );
        if ( '' !== $id ) {
            $taken[ $group ][] = $id;
        }
    }

    private static function is_taken( array $block, array $taken ): bool {
        list( $group, $id ) = self::id_of( $block );
        return '' !== $id && self::holds( $taken, $group, $id );
    }

    private static function holds( array $taken, string $group, string $id ): bool {
        return in_array( $id, $taken[ $group ] ?? array(), self::SPECTRA_LEGACY === $group );
    }

    private static function selector( string $class ): string {
        return '/\\.' . preg_quote( $class, '/' ) . '(?![A-Za-z0-9_-])/';
    }

    private static function renamed( string $css, string $old, string $new ): string {
        return (string) preg_replace_callback(
            '/\\.([A-Za-z0-9_-]+)/',
            static function ( array $found ) use ( $old, $new ): string {
                return $found[1] === $old ? '.' . $new : $found[0];
            },
            $css
        );
    }

    private static function ordered( $styles ) {
        if ( is_array( $styles ) ) {
            ksort( $styles );
            $styles = array_map( array( self::class, 'ordered' ), $styles );
        }
        return $styles;
    }

    private static function prints( $styles ): bool {
        return is_array( $styles ) && '' !== Generateblocks_Css::build( '.gb', $styles );
    }

    private static function is_stale( string $css, array $styles, array $stored_as ): bool {
        $sets  = Generateblocks_Css::sets( $styles );
        $stale = false;
        foreach ( $stored_as as $before ) {
            if ( ( $before['css'] ?? null ) !== $css ) {
                continue;
            }
            $old = $before['styles'] ?? array();
            if ( self::ordered( $old ) === self::ordered( $styles ) || ( null !== $sets && ( is_array( $old ) ? Generateblocks_Css::sets( $old ) : array() ) === $sets ) ) {
                return false;
            }
            $stale = true;
        }
        return $stale;
    }

    private static function stored_as( array $block, array $stored, array $known ): array {
        $changed = array_intersect_key( $stored, array_filter( $known ) );
        $html    = self::own_html( $block );
        $same    = array_filter(
            $changed,
            static function ( array $was ) use ( $html ): bool {
                return $was['html'] === $html;
            }
        );
        return array_column( array() === $same ? $stored : $same, 'attrs' );
    }

    private static function spectra_problem( array $block, array $taken ): ?array {
        if ( ! self::is_taken( $block, $taken ) ) {
            return null;
        }
        $id = self::id_of( $block )[1];
        return array(
            sprintf( 'Two Spectra blocks would share the block_id "%s", so both would get the later one\'s styles. Give the new %s block an id of its own.', $id, $block['blockName'] ),
            sprintf( 'Two Spectra blocks would share the block_id "%1$s": Spectra writes both blocks\' rules under .uagb-block-%1$s, so both would get the styles of the later one. Give the new %2$s block a block_id no other block on the page has (eight hexadecimal characters), in its comment and in its class uagb-block-<block_id>.', $id, $block['blockName'] ),
        );
    }

    private static function generateblocks_needs( array $block, array $taken, array $stored_as ): array {
        $needs = array_fill_keys( array( 'id', 'css', 'class', 'foreign_css', 'tag', 'shape' ), false );
        if ( ! self::is_styled_generateblocks( $block['blockName'] ) ) {
            return $needs;
        }
        $id             = self::id_of( $block )[1];
        $needs['id']    = self::is_taken( $block, $taken );
        $styles         = $block['attrs']['styles'] ?? array();
        $needs['shape'] = ! is_array( $styles ) || ( array() !== $styles && array_values( $styles ) === $styles );
        if ( $needs['shape'] ) {
            return $needs;
        }
        $css   = self::text_attribute( $block, 'css' );
        $stale = self::is_stale( $css, $styles, $stored_as );
        if ( ! self::prints( $styles ) && ( ! $stale || '' === trim( $css ) ) ) {
            return $needs;
        }

        $usable               = 1 === preg_match( self::USABLE_ID, $id );
        $needs['id']          = $needs['id'] || ! $usable || ! is_string( $block['attrs']['uniqueId'] ?? '' );
        $needs['css']         = ! $usable || '' === trim( $css ) || $stale;
        $needs['foreign_css'] = ! $needs['css'] && 1 !== preg_match( self::selector( self::class_of( $block['blockName'], $id ) ), $css );

        if ( self::builds_own_tag( $block ) ) {
            return $needs;
        }
        $html           = self::opening_html( $block );
        $classes        = null === $html ? null : Block_Root_Tag::classes( $html );
        $needs['tag']   = null === $classes;
        $needs['class'] = null !== $classes && ( '' === $id || ! in_array( self::class_of( $block['blockName'], $id ), $classes, true ) );
        return $needs;
    }

    private static function generateblocks_problem( array $block, array $taken, array $stored_as, bool $completes ): ?array {
        $name = $block['blockName'];
        if ( ! self::is_styled_generateblocks( $name ) ) {
            return null;
        }
        $needs  = self::generateblocks_needs( $block, $taken, $stored_as );
        $id     = self::id_of( $block )[1];
        $shared = self::is_taken( $block, $taken );
        $class  = self::class_of( $name, '' === $id ? '<uniqueId>' : $id );
        $label  = '' === $id ? 'a ' . $name . ' block' : $name . ' "' . $id . '"';
        $first  = '' === $id ? ucfirst( $label ) : $label;
        $rule   = null;
        if ( $needs['shape'] ) {
            $rule = sprintf( 'The styles of %s must be an object of CSS properties, like {"color":"#ff0000"}.', $label );
        } elseif ( $needs['foreign_css'] ) {
            $rule = sprintf( 'The css of %s names another selector, so it would not style the block. Send css for .%s instead.', $label, $class );
        } elseif ( $needs['tag'] ) {
            $rule = sprintf( '%s has styles, but its HTML does not begin with a tag that can carry its class %s.', $first, $class );
        } elseif ( $completes ) {
            $rule = sprintf( '%s has styles this tool cannot turn into CSS. Send its uniqueId and css for .%s with them.', $first, $class );
        } elseif ( $shared ) {
            $rule = sprintf( 'Two %s blocks would share the uniqueId "%s"; GenerateBlocks prints the CSS of the first only. Give the new one its own id.', $name, $id );
        } elseif ( $needs['id'] && '' !== $id ) {
            $rule = sprintf( 'The uniqueId %s of a %s block is not text a class name can hold. Give it eight hexadecimal characters, in quotes.', is_int( $block['attrs']['uniqueId'] ) ? $id : '"' . mb_substr( $id, 0, 24, 'UTF-8' ) . '"', $name );
        } elseif ( $needs['id'] ) {
            $rule = sprintf( 'A %s block has styles and no uniqueId, so none of its CSS would be printed. Give it one.', $name );
        } elseif ( $needs['css'] && ! self::prints( $block['attrs']['styles'] ?? array() ) ) {
            $rule = sprintf( 'The styles of %s no longer set a property, but its css still prints the old ones: the page prints css, never styles. Send "css":"" too.', $label );
        } elseif ( $needs['css'] ) {
            $rule = sprintf( '%s has styles, but its css is empty or unchanged: the page prints css, never styles. Send css for its selector too.', $first );
        } elseif ( $needs['class'] ) {
            $rule = sprintf( '%s has styles, but its first tag lacks the class %s, so its CSS would match nothing.', $first, $class );
        }
        return null === $rule ? null : array( $rule, $rule . ' ' . self::EXAMPLE );
    }

    private function complete_generateblocks( array &$block, array $taken, array $stored_as ): ?array {
        $needs = self::generateblocks_needs( $block, $taken, $stored_as );
        if ( $needs['shape'] || $needs['foreign_css'] || $needs['tag'] ) {
            return null;
        }
        $name  = $block['blockName'];
        $done  = array(
            'block' => $name,
            'id'    => self::id_of( $block )[1],
            'added' => array(),
        );
        $draft = $block;
        $html  = self::opening_html( $draft );

        if ( $needs['id'] ) {
            $previous = $done['id'];
            do {
                $done['id'] = $this->random_id();
            } while ( is_numeric( $done['id'] ) || self::holds( $taken, $name, $done['id'] ) );
            $draft['attrs']['uniqueId'] = $done['id'];
            $done['added'][]            = 'uniqueId';
            if ( '' !== $previous ) {
                $done['previous_id'] = $previous;
                $old                 = self::class_of( $name, $previous );
                $new                 = self::class_of( $name, $done['id'] );
                if ( ! $needs['css'] && isset( $draft['attrs']['css'] ) && is_string( $draft['attrs']['css'] ) ) {
                    $draft['attrs']['css'] = self::renamed( $draft['attrs']['css'], $old, $new );
                }
                if ( null !== $html && in_array( $old, (array) Block_Root_Tag::classes( $html ), true ) ) {
                    $html = (string) Block_Root_Tag::with_class( $html, $new, $old );
                }
            }
        }
        if ( $needs['css'] ) {
            $css = Generateblocks_Css::build( '.' . self::class_of( $name, $done['id'] ), $draft['attrs']['styles'] ?? array() );
            if ( null === $css ) {
                return null;
            }
            $draft['attrs']['css'] = $css;
            $done['added'][]       = 'css';
        }
        if ( $needs['class'] && null !== $html ) {
            $html            = (string) Block_Root_Tag::with_class( $html, self::class_of( $name, $done['id'] ) );
            $done['added'][] = 'class';
        }

        if ( null !== $html ) {
            $draft['innerContent'][0] = $html;
        }
        $draft['innerHTML'] = str_replace( "\0", '', self::own_html( $draft ) );
        $block              = $draft;
        return $done;
    }

    private static function class_of( string $name, string $id ): string {
        return 'gb-' . substr( $name, strlen( self::GENERATEBLOCKS ) ) . '-' . $id;
    }

    private static function builds_own_tag( array $block ): bool {
        return in_array( substr( $block['blockName'], strlen( self::GENERATEBLOCKS ) ), self::GENERATEBLOCKS_BUILDS_TAG, true )
            && array() === (array) ( $block['innerBlocks'] ?? array() )
            && '' === trim( self::own_html( $block ) );
    }

    private static function opening_html( array $block ): ?string {
        $first = ( (array) ( $block['innerContent'] ?? array() ) )[0] ?? null;
        return is_string( $first ) ? $first : null;
    }
}
