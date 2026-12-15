<?php
namespace Easy_MCP_AI\Tools\Builders;

use Easy_MCP_AI\Builders\Addons\Elementor_Addon_Packs;
use Easy_MCP_AI\Builders\Addons\Widget_Usage;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Elementor_Addon_Modules extends Base_Tool {

    public function get_name() {
        return 'wp_update_elementor_addon_modules';
    }

    public function get_description() {
        return 'Switches an Elementor add-on pack\'s widgets and extensions on or off, as the pack\'s own settings screen saves them. Supported packs: Essential Addons (`essential-addons`), ElementsKit Lite (`elementskit`), Premium Addons (`premium-addons`), Happy Addons (`happy-addons`), Xpro (`xpro-addons`), Piotnet (`piotnet-addons`), Element Pack Lite (`element-pack`), PowerPack Lite (`powerpack`), HT Mega (`ht-mega`), Qi Addons (`qi-addons`) and Unlimited Elements (`unlimited-elements`, its installed widgets), each for Elementor. Required: `pack`, and `modules`, an object of key => true (on) or false (off), keyed as the pack names its widgets and extensions'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_get_elementor_addon_modules' ) ? ' (wp_get_elementor_addon_modules lists them)' : '' )
            . '. Switching off a widget that published, scheduled or private pages use needs `force`; `dry_run` saves nothing. An unknown key, a value that is not true or false, switching off a key the pack always keeps on (Essential Addons: `embedpress`, `career-page`, `better-payment`; Happy Addons: the features it marks always on), or sending a key left to the pack\'s own screen (Premium Addons: `premium-ai-abilities`, which also runs its own MCP server; Element Pack: a widget for another plugin while that plugin is not active; Unlimited Elements: `el_enable` and `enable_backgrounds`) refuses the call and nothing is changed. Returns { updated, changed: [{ key, kind, before, after }], unchanged: [keys], used_by?: { <widget>: [{ id, title, type, status }] }, dry_run?, note? }: updated is false when every value sent was already stored and Elementor\'s Element Manager list agrees; where the pack keeps that list in step, sending a value again repairs it, listed in changed with before equal to after; `note`, after a widget is switched, says that Elementor may show each page as it was until its element cache expires (up to a day). Requires the manage_options capability, as the packs\' settings screens.';
    }

    public function get_category() {
        return 'builders';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'pack'    => array(
                    'type'        => 'string',
                    'description' => 'The pack whose switches change.',
                    'enum'        => array_keys( Elementor_Addon_Packs::PACKS ),
                ),
                'modules' => array(
                    'type'        => 'object',
                    'description' => 'Key => true to switch on, false to switch off, keyed as the pack names its widgets and extensions.',
                ),
                'force'   => array(
                    'type'        => 'boolean',
                    'description' => 'Switch off a widget that published, scheduled or private pages use. Without it such a call is refused and names up to 10 of those pages, since the widget then disappears from all of them. Default false.',
                    'default'     => false,
                ),
                'dry_run' => array(
                    'type'        => 'boolean',
                    'description' => 'Say what would change, and which pages use each widget being switched off, without saving. Default false.',
                    'default'     => false,
                ),
            ),
            'required'   => array( 'pack', 'modules' ),
        );
    }

    public function describe( array $arguments ) {
        $changes = array();
        foreach ( isset( $arguments['modules'] ) && is_array( $arguments['modules'] ) ? $arguments['modules'] : array() as $key => $on ) {
            $changes[] = sprintf( '%s %s', (string) $key, true === $on ? 'on' : 'off' );
        }
        return sprintf( 'Switch %s modules: %s', isset( $arguments['pack'] ) && is_string( $arguments['pack'] ) ? $arguments['pack'] : 'add-on pack', array() === $changes ? 'none' : implode( ', ', $changes ) );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'pack', 'modules' ) );
        if ( ! is_array( $arguments['modules'] ) || array() === $arguments['modules'] ) {
            throw new \InvalidArgumentException( '`modules` must be an object of key => true or false.' );
        }
        $packs   = Elementor_Addon_Packs::asked( (string) $arguments['pack'] );
        $id      = (string) key( $packs );
        $class   = $packs[ $id ];
        $keys    = $class::keys();
        $sent    = self::sent( $class, $keys, $arguments['modules'] );
        $dry_run = isset( $arguments['dry_run'] ) && true === $arguments['dry_run'];
        $force   = isset( $arguments['force'] ) && true === $arguments['force'];
        return $class::under_lock(
            static function () use ( $class, $keys, $sent, $dry_run, $force ): array {
                return self::save( $class, $keys, $sent, $dry_run, $force );
            }
        );
    }

    private static function save( string $class, array $keys, array $sent, bool $dry_run, bool $force ): array {
        $changes = self::changes( $class, $sent );
        $used_by = self::used_by( $class, $keys, $changes );
        if ( array() !== $used_by && ! $force && ! $dry_run ) {
            throw Detailed_Runtime_Error::for_validation( self::used_refusal( $used_by ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $changed = array();
        foreach ( $changes as $key => $on ) {
            $changed[] = array(
                'key'    => $key,
                'kind'   => $keys[ $key ],
                'before' => $class::is_on( $key ),
                'after'  => $on,
            );
        }
        $reply = array(
            'updated'   => false,
            'changed'   => $changed,
            'unchanged' => array_values( array_diff( array_keys( $sent ), array_keys( $changes ) ) ),
        );
        if ( array() !== $used_by ) {
            $reply['used_by'] = $used_by;
        }
        if ( $dry_run ) {
            $reply['dry_run'] = true;
            return $reply;
        }
        if ( array() !== $changes ) {
            $class::write( $changes );
            foreach ( $sent as $key => $on ) {
                if ( $class::is_on( $key ) !== $on ) {
                    throw Detailed_Runtime_Error::fitted( sprintf( '%s did not keep "%s" %s after the save, so its switches are not what this call asked for.%s', $class::LABEL, $key, $on ? 'on' : 'off', Post_Type_Tool_Hint::may_reach( 'wp_get_elementor_addon_modules' ) ? ' Read them again with wp_get_elementor_addon_modules.' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
            }
            $reply['updated'] = true;
            if ( in_array( 'widget', array_column( $changed, 'kind' ), true ) ) {
                $reply['note'] = self::cache_note( $used_by );
            }
        }
        return $reply;
    }

    private static function cache_note( array $used_by ): string {
        $note = 'Elementor shows each page\'s widgets from its element cache, for up to a day by default, as after a save on the pack\'s own screen, so a page may still show a widget switched off, or leave out one switched on, until that cache expires.';
        if ( ! Post_Type_Tool_Hint::may_reach( 'wp_clear_cache' ) ) {
            return $note;
        }
        $ids = array();
        foreach ( $used_by as $posts ) {
            $ids = array_merge( $ids, array_column( $posts, 'id' ) );
        }
        $ids = array_values( array_unique( $ids ) );
        sort( $ids );
        return $note . ( array() === $ids
            ? ' wp_clear_cache with `scope: site` clears it now.'
            : sprintf( ' wp_clear_cache with `scope: posts` and `post_ids` %s clears it for the pages named here now, or with `scope: site` for every page.', wp_json_encode( $ids ) ) );
    }

    private static function changes( string $class, array $sent ): array {
        $changes = array();
        foreach ( $sent as $key => $on ) {
            if ( $class::is_on( $key ) !== $on || $class::elementor_out_of_step( $key, $on ) ) {
                $changes[ $key ] = $on;
            }
        }
        return $changes;
    }

    private static function sent( string $class, array $keys, array $modules ): array {
        $problems = array();
        $sent     = array();
        $listed   = Post_Type_Tool_Hint::may_reach( 'wp_get_elementor_addon_modules' ) ? ' (wp_get_elementor_addon_modules lists them)' : '';
        foreach ( $modules as $key => $on ) {
            $key = (string) $key;
            if ( ! isset( $keys[ $key ] ) ) {
                $problems[] = sprintf( '"%s" is not a widget or extension of %s%s', $key, $class::LABEL, $listed );
                continue;
            }
            if ( ! is_bool( $on ) ) {
                $problems[] = sprintf( '"%s" must be true or false', $key );
                continue;
            }
            if ( isset( $class::locked()[ $key ] ) ) {
                $problems[] = sprintf( '"%s" is not switched by this tool: %s', $key, $class::locked()[ $key ] );
                continue;
            }
            if ( ! $on && in_array( $key, $class::always_on(), true ) ) {
                $problems[] = sprintf( '"%s" is always on: %s\'s own save switches it back on', $key, $class::LABEL );
                continue;
            }
            $sent[ $key ] = $on;
        }
        if ( array() !== $problems ) {
            throw Detailed_Runtime_Error::for_validation( 'Nothing was changed: ' . implode( '; ', $problems ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $sent;
    }

    private static function used_by( string $class, array $keys, array $changes ): array {
        $used_by = array();
        foreach ( $changes as $key => $on ) {
            if ( $on || 'widget' !== $keys[ $key ] || ! $class::is_on( $key ) ) {
                continue;
            }
            $widget = $class::widget_name( $key );
            $posts  = Widget_Usage::live_posts( $widget );
            if ( array() !== $posts ) {
                $used_by[ $widget ] = $posts;
            }
        }
        return $used_by;
    }

    private static function used_refusal( array $used_by ): string {
        $uses = array();
        foreach ( $used_by as $widget => $posts ) {
            $named = array();
            foreach ( $posts as $post ) {
                $named[] = sprintf( '%d (%s)', $post['id'], $post['type'] );
            }
            $uses[] = sprintf( '%s is used by %s%s', $widget, count( $posts ) >= Widget_Usage::LIMIT ? 'at least ' : '', implode( ', ', $named ) );
        }
        return 'Nothing was changed: switching off a widget removes it from every page that uses it. ' . implode( '; ', $uses ) . '. Send `force: true` to switch it off anyway, or `dry_run: true` to see every change first.';
    }
}
