<?php
namespace Easy_MCP_AI\Tools\Divi;

use Easy_MCP_AI\Builders\Divi5_Design_Data;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Global_Colors extends Base_Tool {

    const ROUTE = '/global-data/global-colors';

    const KEYS = array( 'id', 'color', 'label', 'status' );

    const STATUSES = array( 'active', 'inactive' );

    public function get_name() {
        return 'wp_divi_update_global_colors';
    }

    public function get_description() {
        return sprintf( 'Adds or changes Divi 5 global colours, as Divi\'s colour manager does: every element that uses a colour changes with it. Required: `colors`, a list of { id?, color?, label?, status? }: with the `id` of a stored colour%s it changes what is sent and keeps the rest; without `id` it adds a colour, which needs `color`. A colour is #rgb or #rrggbb (with or without alpha), rgb(), rgba(), hsl() or hsla(); status is active or inactive. Divi\'s five Customizer colours (gcid-primary-color, gcid-secondary-color, gcid-heading-color, gcid-body-color, gcid-link-color) take only a new `color`. Colours are never deleted. Everything is checked first: one wrong item refuses the call and nothing is changed. Returns { updated, created: [ids], changed: [{ id, before, after }], unchanged: [ids] }. Requires the Divi theme, version 5.', Divi5_Global_Data::described_lister() );
    }

    public function get_category() {
        return 'divi';
    }

    public function get_required_capability() {
        return Divi5_Global_Data::DESIGN_CAPABILITY;
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'colors' => array(
                    'type'        => 'array',
                    'description' => 'The colours to add or change, at most 50.',
                    'items'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'id'     => array(
                                'type'        => 'string',
                                'description' => 'A stored colour\'s id (gcid-…); leave it out to add a colour.',
                            ),
                            'color'  => array(
                                'type'        => 'string',
                                'description' => 'The colour, e.g. "#1a2b3c" or "rgba(0,0,0,0.5)".',
                            ),
                            'label'  => array(
                                'type'        => 'string',
                                'description' => 'Its name in Divi\'s colour manager.',
                            ),
                            'status' => array(
                                'type' => 'string',
                                'enum' => self::STATUSES,
                            ),
                        ),
                    ),
                ),
            ),
            'required'   => array( 'colors' ),
        );
    }

    public function describe( array $arguments ) {
        $ids = array();
        foreach ( is_array( $arguments['colors'] ?? null ) ? $arguments['colors'] : array() as $item ) {
            $ids[] = is_array( $item ) && is_string( $item['id'] ?? null ) ? $item['id'] : 'a new colour';
        }
        return sprintf( 'Change Divi global colours: %s', array() === $ids ? 'none' : implode( ', ', $ids ) );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'colors' ) );
        $refusal = Divi5_Global_Data::unavailable();
        if ( null !== $refusal ) {
            throw new \RuntimeException( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return Divi5_Global_Data::locked(
            function ( callable $still_held ) use ( $arguments ) {
                return $this->save( $arguments, $still_held );
            },
            true
        );
    }

    private function save( array $arguments, callable $still_held ): array {
        $stored = Divi5_Design_Data::colors();
        $plan   = self::plan( $arguments['colors'], $stored );
        $result = array(
            'updated'   => false,
            'created'   => array(),
            'changed'   => array(),
            'unchanged' => array(),
        );
        $now    = gmdate( 'Y-m-d\TH:i:s.000\Z' );
        foreach ( $plan as $id => $change ) {
            $before = $stored[ $id ] ?? null;
            if ( null !== $before && Divi5_Global_Data::same_fields( $before, $change ) ) {
                $result['unchanged'][] = $id;
                continue;
            }
            $color   = array_merge( $before ?? array( 'status' => 'active', 'usedInPosts' => array() ), $change, array( 'id' => $id, 'lastUpdated' => $now ) );
            $params  = array( 'global_colors' => array( $id => $color ) );
            if ( null !== $before ) {
                $params['edited_color_id'] = $id;
            }
            $request = self::build_rest_request( 'POST', '/divi/v1/global-data/global-colors', $params );
            $request->set_header( 'X-ET-Nonce', Divi5_Global_Data::nonce( self::ROUTE ) );
            $lost = $still_held();
            if ( null !== $lost ) {
                throw self::partial( $result, $id, $lost );
            }
            try {
                $this->dispatch_rest_request( $request );
            } catch ( \RuntimeException $e ) {
                throw self::partial( $result, $id, $e->getMessage() );
            }
            $after = Divi5_Design_Data::colors()[ $id ] ?? array();
            if ( ! Divi5_Global_Data::same_fields( $after, $change ) ) {
                throw self::partial( $result, $id, 'Divi did not store what was sent' );
            }
            $result['updated'] = true;
            if ( null === $before ) {
                $result['created'][] = $id;
                continue;
            }
            $result['changed'][] = array(
                'id'     => $id,
                'before' => array_intersect_key( $before, $change ),
                'after'  => array_intersect_key( $after, $change ),
            );
        }
        return $result;
    }

    private static function plan( $colors, array $stored ): array {
        if ( ! is_array( $colors ) || array() === $colors || array_values( $colors ) !== $colors || count( $colors ) > 50 ) {
            throw new \InvalidArgumentException( '`colors` must be a list of 1 to 50 colours, each { id?, color?, label?, status? }.' );
        }
        $plan     = array();
        $problems = array();
        foreach ( $colors as $number => $item ) {
            $at = sprintf( 'colour %d', $number + 1 );
            if ( ! is_array( $item ) || array() === $item ) {
                $problems[] = sprintf( '%s must be an object', $at );
                continue;
            }
            $extra = array_diff( array_map( 'strval', array_keys( $item ) ), self::KEYS );
            if ( array() !== $extra ) {
                $problems[] = sprintf( '%s has %s, which is not one of id, color, label, status', $at, implode( ', ', $extra ) );
                continue;
            }
            $id = $item['id'] ?? null;
            unset( $item['id'] );
            if ( null === $id ) {
                if ( ! isset( $item['color'] ) ) {
                    $problems[] = sprintf( '%s adds a colour, which needs `color`', $at );
                    continue;
                }
                $id = 'gcid-' . wp_generate_uuid4();
            } elseif ( ! is_string( $id ) || 1 !== preg_match( Divi5_Global_Data::COLOR_ID, $id ) || ! isset( $stored[ $id ] ) ) {
                $problems[] = sprintf( '%1$s names no stored colour%2$s; leave `id` out to add one', $at, Divi5_Global_Data::lister() );
                continue;
            } elseif ( isset( $plan[ $id ] ) ) {
                $problems[] = sprintf( '%s names %s a second time', $at, $id );
                continue;
            }
            if ( array() === $item ) {
                $problems[] = sprintf( '%s changes nothing: send color, label or status', $at );
                continue;
            }
            if ( in_array( $id, Divi5_Global_Data::CUSTOMIZER_COLORS, true ) && array( 'color' ) !== array_keys( $item ) ) {
                $problems[] = sprintf( '%1$s is %2$s, one of Divi\'s Customizer colours: Divi keeps only its `color` and sets its label and status itself, so send `color` alone', $at, $id );
                continue;
            }
            $refusal = self::value_refusal( $item );
            if ( null !== $refusal ) {
                $problems[] = sprintf( '%s: %s', $at, $refusal );
                continue;
            }
            $plan[ $id ] = $item;
        }
        if ( array() !== $problems ) {
            throw new \InvalidArgumentException( 'Nothing was changed: ' . implode( '; ', $problems ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $plan;
    }

    private static function value_refusal( array $item ): ?string {
        if ( isset( $item['color'] ) && ( ! is_string( $item['color'] ) || 1 !== preg_match( Divi5_Global_Data::COLOR_VALUE, $item['color'] ) ) ) {
            return 'color must be #rgb or #rrggbb (with or without alpha), rgb(), rgba(), hsl() or hsla(), with at most one space between its parts';
        }
        if ( isset( $item['label'] ) ) {
            $refusal = Divi5_Global_Data::text_refusal( 'label', $item['label'] );
            if ( null !== $refusal ) {
                return $refusal;
            }
        }
        if ( isset( $item['status'] ) && ! in_array( $item['status'], self::STATUSES, true ) ) {
            return 'status must be active or inactive';
        }
        return null;
    }

    private static function partial( array $result, string $id, string $why ): \RuntimeException {
        $saved = array_merge( $result['created'], array_column( $result['changed'], 'id' ) );
        return new \RuntimeException( sprintf( 'Colour %1$s was not saved: %2$s. %3$s', $id, rtrim( $why, '.' ), array() === $saved ? 'Nothing was changed.' : 'Already saved in this call: ' . implode( ', ', $saved ) . '.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }
}
