<?php

namespace Easy_MCP_AI\Tools\Slider_Revolution;

use Easy_MCP_AI\Html_Loss;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Layers extends Base_Tool {

    use Slider_Revolution_Tool;

    public function get_name() {
        return 'wp_revslider_update_layers';
    }

    public function get_description() {
        return 'Changes layers of one Slider Revolution slide, as its Quick Edit saves them: the text of text and button layers, and per device level the font size, line height, letter spacing, alignment, position, size and visibility. Required: `slider_id`, `slide_id` and `version`' . ( Post_Type_Tool_Hint::may_describe( 'wp_revslider_get_slide' ) ? ' (from wp_revslider_get_slide, which lists each layer\'s id and properties)' : '' ) . ', and `layers`: [{ id, set }], `id` a layer id and `set` an object of the properties the slide\'s read lists for that layer: `text` a string; each other property an object of levels (large_desktop, desktop, notebook, tablet, mobile) to values, e.g. { "font_size": { "mobile": "16px" }, "visible": { "tablet": false } }. Lengths are pixels or percentages (16, "16px", "50%"), width and height also "auto"; a line height under 5 on a font over 10px is read as a multiple of the font size; text_align left, center, right or justify; h_align left, center or right; v_align top, middle or bottom; visible true or false; "inherit" takes the nearest level that is on. Only a level the module has `on`' . ( Post_Type_Tool_Hint::may_describe( 'wp_revslider_get_slider' ) ? ' (wp_revslider_get_slider)' : '' ) . ' may be set. Text is stored as Quick Edit\'s filter (wp_kses_post) writes it; text it would change beyond its entities is refused. Optional `dry_run`: true returns what would change and saves nothing. A layer, property or level the slide does not take, or a version that is no longer the slide\'s, refuses the call without saving its layers. Returns { updated, changed: [{ layer_id, property, before, after }], version }. Requires the capability Slider Revolution\'s Permission setting gives its screens.';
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
                'slider_id' => self::slider_id_property(),
                'slide_id'  => self::slide_id_property(),
                'version'   => array(
                    'type'        => 'string',
                    'description' => 'The slide\'s version' . ( Post_Type_Tool_Hint::may_describe( 'wp_revslider_get_slide' ) ? ', from wp_revslider_get_slide' : '' ) . '.',
                ),
                'layers'    => array(
                    'type'        => 'array',
                    'description' => 'Layer edits: each layer\'s id and the properties to set.',
                    'items'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'id'  => array(
                                'type'        => 'string',
                                'description' => 'The layer id' . ( Post_Type_Tool_Hint::may_describe( 'wp_revslider_get_slide' ) ? ', from wp_revslider_get_slide' : '' ) . '.',
                            ),
                            'set' => array(
                                'type'        => 'object',
                                'description' => 'Property => value: `text` a string; any other property an object of device level => value.',
                            ),
                        ),
                        'required'   => array( 'id', 'set' ),
                    ),
                ),
                'dry_run'   => array(
                    'type'        => 'boolean',
                    'description' => 'true returns what would change and saves nothing.',
                ),
            ),
            'required'   => array( 'slider_id', 'slide_id', 'version', 'layers' ),
        );
    }

    public function describe( array $arguments ) {
        try {
            Slider_Revolution_Store::require_access();
            $slider = Slider_Revolution_Store::require_slider( $this->slider_id_argument( $arguments ) );
            $slide  = $this->slide_id_argument( $arguments );
        } catch ( \Exception $e ) {
            return self::generic_description( $this, $arguments );
        }
        $count = is_array( $arguments['layers'] ?? null ) ? count( $arguments['layers'] ) : 0;
        return sprintf( 'Change %d layer(s) of slide #%d in Slider Revolution module "%s"', $count, $slide, (string) $slider->get_title() );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $plan    = $this->plan( $arguments );
        $dry_run = self::boolean_arg( $arguments, 'dry_run', false, Slider_Revolution_Store::NOTHING_CHANGED );
        if ( array() === $plan['changed'] || $dry_run ) {
            $reply = array(
                'updated' => false,
                'changed' => $plan['changed'],
                'version' => $plan['version'],
            );
            if ( $dry_run ) {
                $reply['dry_run'] = true;
            }
            return $reply;
        }
        $edits = $plan['edits'];
        Slider_Revolution_Store::save_layers(
            $plan['slider_id'],
            $plan['slide_id'],
            $plan['version'],
            static function ( array $layers ) use ( $edits ): array {
                foreach ( $edits as $layer_id => $layer_edits ) {
                    foreach ( $layer_edits as $edit ) {
                        Layer_Properties::put( $layers[ $layer_id ], $edit['path'], $edit['value'] );
                    }
                }
                return $layers;
            }
        );
        $after = Slider_Revolution_Store::require_slide( Slider_Revolution_Store::require_slider( $plan['slider_id'] ), $plan['slide_id'] );
        self::require_stored( $after['layers'], $plan['changed'] );
        return array(
            'updated' => true,
            'changed' => $plan['changed'],
            'version' => Slider_Revolution_Store::layers_version( $after['layers'] ),
        );
    }

    private function plan( array $arguments ): array {
        Slider_Revolution_Store::require_access();
        $slider = Slider_Revolution_Store::require_slider( $this->slider_id_argument( $arguments ) );
        $slide  = Slider_Revolution_Store::require_slide( $slider, $this->slide_id_argument( $arguments ) );
        $this->validate_required( $arguments, array( 'version', 'layers' ) );
        self::boolean_arg( $arguments, 'dry_run', false, Slider_Revolution_Store::NOTHING_CHANGED );
        if ( ! is_array( $arguments['layers'] ) || array() === $arguments['layers'] || array_values( $arguments['layers'] ) !== $arguments['layers'] ) {
            throw new \InvalidArgumentException( '`layers` must be a list of { id, set }. ' . Slider_Revolution_Store::NOTHING_CHANGED );
        }
        $refusal = Get_Slide::slide_refusal( $slider, $slide );
        if ( null !== $refusal ) {
            throw new \RuntimeException( $refusal . ' ' . Slider_Revolution_Store::NOTHING_CHANGED ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $version = Slider_Revolution_Store::layers_version( $slide['layers'] );
        if ( ! is_string( $arguments['version'] ) || $version !== $arguments['version'] ) {
            throw new \RuntimeException( 'The slide was changed since that version was read.' . Slider_Revolution_Store::read_again() . ' ' . Slider_Revolution_Store::NOTHING_CHANGED ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $on      = array_column( Get_Slider::levels( $slider ), 'on', 'level' );
        $edits   = array();
        $changed = array();
        foreach ( $arguments['layers'] as $entry ) {
            $layer_id = self::layer_id( $entry, $slide['layers'] );
            if ( isset( $edits[ $layer_id ] ) ) {
                throw new \InvalidArgumentException( sprintf( 'Layer %s is sent twice; send all its properties in one `set`. %s', $layer_id, Slider_Revolution_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $edits[ $layer_id ] = array();
            $layer              = $slide['layers'][ $layer_id ];
            $offered            = Layer_Properties::of( $layer );
            foreach ( $entry['set'] as $name => $sent ) {
                $name = (string) $name;
                if ( ! in_array( $name, $offered, true ) ) {
                    throw new \InvalidArgumentException( sprintf( 'Layer %s takes %s; not %s. %s', $layer_id, array() === $offered ? 'no property here' : implode( ', ', $offered ), Slider_Revolution_Store::as_sent( $name ), Slider_Revolution_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                $before = Layer_Properties::value( $layer, $name );
                $after  = Layer_Properties::PROPERTIES[ $name ]['device']
                    ? self::levels_after( $layer_id, $name, $before, $sent, $on )
                    : self::text_after( $layer_id, $sent );
                if ( $after === $before ) {
                    continue;
                }
                $edits[ $layer_id ][] = array(
                    'path'  => Layer_Properties::PROPERTIES[ $name ]['path'],
                    'value' => $after,
                );
                $changed[]            = array(
                    'layer_id' => $layer_id,
                    'property' => $name,
                    'before'   => $before,
                    'after'    => $after,
                );
            }
        }
        return array(
            'slider_id' => (int) $slider->get_id(),
            'slide_id'  => $slide['id'],
            'version'   => $version,
            'edits'     => array_filter( $edits ),
            'changed'   => $changed,
        );
    }

    private static function layer_id( $entry, array $layers ): string {
        $id = is_array( $entry ) && isset( $entry['id'] ) && ( is_string( $entry['id'] ) || is_int( $entry['id'] ) ) ? (string) $entry['id'] : null;
        if ( null === $id || ! isset( $entry['set'] ) || ! is_array( $entry['set'] ) || array() === $entry['set'] || array_values( $entry['set'] ) === $entry['set'] ) {
            throw new \InvalidArgumentException( 'Each `layers` entry needs an `id` and a non-empty `set` object. ' . Slider_Revolution_Store::NOTHING_CHANGED );
        }
        if ( ! isset( $layers[ $id ] ) || ! is_array( $layers[ $id ] ) ) {
            $hint = Post_Type_Tool_Hint::may_reach( 'wp_revslider_get_slide' ) ? ' wp_revslider_get_slide lists its layers.' : '';
            throw new \InvalidArgumentException( sprintf( 'The slide has no layer %s.%s %s', Slider_Revolution_Store::as_sent( $id ), $hint, Slider_Revolution_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $id;
    }

    private static function levels_after( string $layer_id, string $name, $before, $sent, array $on ): array {
        if ( ! is_array( $sent ) || array() === $sent || array_values( $sent ) === $sent ) {
            throw new \InvalidArgumentException( sprintf( 'Layer %s %s must be an object of device levels to values, e.g. { "mobile": ... }. %s', $layer_id, $name, Slider_Revolution_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! Layer_Properties::is_levels( $before ) ) {
            throw new Detailed_Tool_Error(
                sprintf( 'Layer %s %s is not stored as five device levels, so this tool does not change it; change it in Slider Revolution\'s editor. %s', $layer_id, $name, Slider_Revolution_Store::NOTHING_CHANGED ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                'Stored value: ' . (string) wp_json_encode( $before ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
        $after = $before;
        foreach ( $sent as $level => $value ) {
            $index = array_search( (string) $level, Layer_Properties::LEVELS, true );
            if ( false === $index ) {
                throw new \InvalidArgumentException( sprintf( 'Layer %s %s: %s is not a device level; use %s. %s', $layer_id, $name, Slider_Revolution_Store::as_sent( (string) $level ), implode( ', ', Layer_Properties::LEVELS ), Slider_Revolution_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( empty( $on[ $level ] ) ) {
                throw new \InvalidArgumentException( sprintf( 'The module has the %s level switched off, so a value there is never shown. Switch it on in the module settings, or set a level that is on. %s', $level, Slider_Revolution_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            list( $stored, $reason ) = Layer_Properties::level_value( $name, $value );
            if ( null !== $reason ) {
                throw new \InvalidArgumentException( sprintf( 'Layer %s %s at %s %s. %s', $layer_id, $name, $level, $reason, Slider_Revolution_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $after[ $index ] = $stored;
        }
        if ( Layer_Properties::inherits_everywhere( $after ) ) {
            throw new \InvalidArgumentException( sprintf( 'Layer %s %s would inherit at every level, which leaves no value to inherit from; give at least one level a value. %s', $layer_id, $name, Slider_Revolution_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $after;
    }

    private static function text_after( string $layer_id, $sent ): string {
        if ( ! is_string( $sent ) ) {
            throw new \InvalidArgumentException( sprintf( 'Layer %s text must be a string. %s', $layer_id, Slider_Revolution_Store::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $filtered = Slider_Revolution_Store::quick_edit_text( $sent );
        if ( html_entity_decode( $filtered, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) === html_entity_decode( $sent, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) {
            return $filtered;
        }
        $stored = 'It would store: ' . (string) wp_json_encode( $filtered, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
        $lost   = Html_Loss::lost( $sent, $filtered );
        if ( array() === $lost ) {
            throw new Detailed_Tool_Error(
                sprintf( 'Slider Revolution\'s Quick Edit filter would change layer %s text (the details show how). Send text it keeps as sent. %s', $layer_id, Slider_Revolution_Store::NOTHING_CHANGED ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                $stored // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
        $more = count( $lost ) - 1;
        throw new Detailed_Tool_Error(
            sprintf( 'Slider Revolution\'s Quick Edit filter would remove %s%s from layer %s text. Send the text without it. %s', Slider_Revolution_Store::as_sent( $lost[0] ), $more > 0 ? sprintf( ' and %d more', $more ) : '', $layer_id, Slider_Revolution_Store::NOTHING_CHANGED ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            'The filter would remove ' . Html_Loss::listed( $lost ) . '. ' . $stored // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        );
    }

    private static function require_stored( array $layers, array $changed ): void {
        foreach ( $changed as $change ) {
            $layer  = $layers[ $change['layer_id'] ] ?? null;
            $stored = is_array( $layer ) ? Layer_Properties::at( $layer, Layer_Properties::PROPERTIES[ $change['property'] ]['path'] ) : null;
            if ( $stored !== $change['after'] ) {
                $read = Slider_Revolution_Store::read_again();
                throw new \RuntimeException( sprintf( 'Layer %s %s does not read back as sent after the save, so some edits may not be stored.%s', Slider_Revolution_Store::as_sent( (string) $change['layer_id'] ), $change['property'], '' !== $read ? $read : ' Read the slide again before another call.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }
}
