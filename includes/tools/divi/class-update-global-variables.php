<?php
namespace Easy_MCP_AI\Tools\Divi;

use Easy_MCP_AI\Builders\Divi5_Design_Data;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Global_Variables extends Base_Tool {

    const ROUTE = '/global-data/global-variables';

    const STORED_TYPES = array( 'numbers', 'strings', 'images', 'links', 'fonts', 'gradients' );

    const TYPES = array( 'numbers', 'strings', 'images', 'links', 'fonts' );

    const KEYS = array( 'id', 'type', 'label', 'value', 'status' );

    const STATUSES = array( 'active', 'archived' );

    public function get_name() {
        return 'wp_divi_update_global_variables';
    }

    public function get_description() {
        return sprintf( 'Adds, changes or archives Divi 5 global variables, as Divi\'s variable manager does: every field bound to a variable shows its new value. Required: `variables`, a list of { id?, type?, label?, value?, status? }: with the `id` of a stored variable%s it changes what is sent and keeps the rest; without `id` it adds one, which needs `type` (numbers, strings, images, links or fonts), `label` and `value`. status archived hides a variable (Divi never deletes one); an active one needs a value. A value Divi would store differently (HTML this account may not post, a link that is not a URL) is refused. Everything is checked first: one wrong item refuses the call and nothing is changed. Returns { updated, created: [ids], changed: [{ id, before, after }], unchanged: [ids] }. Requires the Divi theme, version 5, and Divi\'s "Variables Manager" permission.', Divi5_Global_Data::described_lister() );
    }

    public function get_category() {
        return 'divi';
    }

    public function get_required_capability() {
        return Divi5_Global_Data::VARIABLES_CAPABILITY;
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
                'variables' => array(
                    'type'        => 'array',
                    'description' => 'The variables to add or change, at most 50.',
                    'items'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'id'     => array(
                                'type'        => 'string',
                                'description' => 'A stored variable\'s id (gvid-…); leave it out to add one.',
                            ),
                            'type'   => array(
                                'type'        => 'string',
                                'enum'        => self::TYPES,
                                'description' => 'For a new variable: numbers (a size such as 16px), strings (text), images (an image URL), links (a URL) or fonts (a font name).',
                            ),
                            'label'  => array(
                                'type'        => 'string',
                                'description' => 'Its name in Divi\'s variable manager.',
                            ),
                            'value'  => array(
                                'type'        => 'string',
                                'description' => 'Its value.',
                            ),
                            'status' => array(
                                'type' => 'string',
                                'enum' => self::STATUSES,
                            ),
                        ),
                    ),
                ),
            ),
            'required'   => array( 'variables' ),
        );
    }

    public function describe( array $arguments ) {
        $ids = array();
        foreach ( is_array( $arguments['variables'] ?? null ) ? $arguments['variables'] : array() as $item ) {
            $ids[] = is_array( $item ) && is_string( $item['id'] ?? null ) ? $item['id'] : 'a new variable';
        }
        return sprintf( 'Change Divi global variables: %s', array() === $ids ? 'none' : implode( ', ', $ids ) );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'variables' ) );
        $refusal = Divi5_Global_Data::unavailable();
        if ( null !== $refusal ) {
            throw new \RuntimeException( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return Divi5_Global_Data::locked(
            function ( callable $still_held ) use ( $arguments ) {
                return $this->save( $arguments, $still_held );
            }
        );
    }

    private function save( array $arguments, callable $still_held ): array {
        $stored = self::stored();
        $plan   = self::plan( $arguments['variables'], $stored );
        $next   = $stored;
        $result = array(
            'updated'   => false,
            'created'   => array(),
            'changed'   => array(),
            'unchanged' => array(),
        );
        foreach ( $plan as $id => $change ) {
            $type   = $change['type'];
            $before = $stored[ $type ][ $id ] ?? null;
            unset( $change['type'] );
            if ( null !== $before && Divi5_Global_Data::same_fields( $before, $change ) ) {
                $result['unchanged'][] = $id;
                continue;
            }
            $next[ $type ][ $id ] = array_merge( $before ?? array( 'status' => 'active', 'order' => self::next_order( $next[ $type ] ) ), $change, array( 'id' => $id ) );
        }
        if ( $next === $stored ) {
            return $result;
        }
        self::refuse_other_changes( $next );
        $request = self::build_rest_request(
            'POST',
            '/divi/v1/global-data/global-variables',
            array(
                'global_variables'        => self::payload( $next ),
                'global_variables_backup' => self::payload( $stored ),
            )
        );
        $request->set_header( 'X-ET-Nonce', Divi5_Global_Data::nonce( self::ROUTE ) );
        Divi5_Global_Data::refuse_unless_held( $still_held );
        $this->dispatch_rest_request( $request );
        $after = self::stored();
        foreach ( $plan as $id => $change ) {
            $type = $change['type'];
            unset( $change['type'] );
            if ( in_array( $id, $result['unchanged'], true ) ) {
                continue;
            }
            $saved = $after[ $type ][ $id ] ?? array();
            if ( ! Divi5_Global_Data::same_fields( $saved, $change ) ) {
                throw new \RuntimeException( sprintf( 'Divi did not store variable %1$s as sent; read the variables again%2$s.', $id, Divi5_Global_Data::lister() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $result['updated'] = true;
            if ( ! isset( $stored[ $type ][ $id ] ) ) {
                $result['created'][] = $id;
                continue;
            }
            $result['changed'][] = array(
                'id'     => $id,
                'before' => array_intersect_key( $stored[ $type ][ $id ], $change ),
                'after'  => array_intersect_key( $saved, $change ),
            );
        }
        return $result;
    }

    private static function refuse_other_changes( array $next ): void {
        $clean = array( Divi5_Design_Data::DATA_CLASS, 'sanitize_global_variables_data' );
        if ( ! is_callable( $clean ) ) {
            return;
        }
        $kept = call_user_func( $clean, $next );
        foreach ( $next as $type => $items ) {
            foreach ( $items as $id => $item ) {
                $fields = array_filter( $item, 'is_scalar' );
                if ( count( $fields ) === count( $item ) && Divi5_Global_Data::same_fields( $kept[ $type ][ $id ] ?? array(), $fields ) ) {
                    continue;
                }
                throw new \RuntimeException( sprintf( 'Nothing was changed: saving the variables as this account would change %1$s variable %2$s beyond what was sent (Divi cleans every variable again for the account saving). Ask an account that may post unfiltered HTML, or make the change in the Divi Builder.', $type, $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }

    private static function stored(): array {
        $read   = Divi5_Design_Data::variables();
        $stored = array();
        foreach ( self::STORED_TYPES as $type ) {
            $stored[ $type ] = array();
            foreach ( $read[ $type ] ?? array() as $id => $item ) {
                if ( 1 === preg_match( Divi5_Global_Data::VARIABLE_ID, (string) $id ) ) {
                    unset( $item['allowedActions'] );
                    $stored[ $type ][ (string) $id ] = $item;
                }
            }
        }
        return $stored;
    }

    private static function plan( $variables, array $stored ): array {
        if ( ! is_array( $variables ) || array() === $variables || array_values( $variables ) !== $variables || count( $variables ) > 50 ) {
            throw new \InvalidArgumentException( '`variables` must be a list of 1 to 50 variables, each { id?, type?, label?, value?, status? }.' );
        }
        $plan     = array();
        $problems = array();
        foreach ( $variables as $number => $item ) {
            $at      = sprintf( 'variable %d', $number + 1 );
            $checked = is_array( $item ) && array() !== $item ? self::item( $item, $stored, $plan ) : 'must be an object';
            if ( is_string( $checked ) ) {
                $problems[] = $at . ' ' . $checked;
                continue;
            }
            $plan[ $checked['id'] ] = $checked['change'];
        }
        if ( array() !== $problems ) {
            throw new \InvalidArgumentException( 'Nothing was changed: ' . implode( '; ', $problems ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $plan;
    }

    private static function item( array $item, array $stored, array $plan ) {
        $extra = array_diff( array_map( 'strval', array_keys( $item ) ), self::KEYS );
        if ( array() !== $extra ) {
            return sprintf( 'has %s, which is not one of id, type, label, value, status', implode( ', ', $extra ) );
        }
        if ( isset( $item['value'] ) && ( is_int( $item['value'] ) || is_float( $item['value'] ) ) ) {
            $item['value'] = (string) $item['value'];
        }
        $id = $item['id'] ?? null;
        unset( $item['id'] );
        if ( null === $id ) {
            if ( ! in_array( $item['type'] ?? null, self::TYPES, true ) || ! isset( $item['label'], $item['value'] ) ) {
                return sprintf( 'adds a variable, which needs `type` (%s), `label` and `value`', implode( ', ', self::TYPES ) );
            }
            $id = 'gvid-' . wp_generate_uuid4();
        } else {
            $type = is_string( $id ) ? self::type_of( $id, $stored ) : null;
            if ( null === $type ) {
                return sprintf( 'names no stored variable%s; leave `id` out to add one', Divi5_Global_Data::lister() );
            }
            if ( isset( $plan[ $id ] ) ) {
                return sprintf( 'names %s a second time', $id );
            }
            if ( ! in_array( $type, self::TYPES, true ) ) {
                return sprintf( 'is a %s variable, which this tool does not write; change it in the Divi Builder', $type );
            }
            if ( isset( $item['type'] ) && $item['type'] !== $type ) {
                return sprintf( 'is a %s variable; a variable\'s type cannot change', $type );
            }
            if ( array() === array_diff_key( $item, array( 'type' => true ) ) ) {
                return 'changes nothing: send label, value or status';
            }
            $item['type'] = $type;
            $current      = $stored[ $type ][ $id ];
        }
        $refusal = self::value_refusal( $item, $current ?? array() );
        return null === $refusal ? array(
            'id'     => $id,
            'change' => $item,
        ) : $refusal;
    }

    private static function value_refusal( array $item, array $current ): ?string {
        if ( isset( $item['label'] ) ) {
            $refusal = '0' === $item['label'] ? 'its label cannot be "0", which Divi reads as empty and drops the variable' : Divi5_Global_Data::text_refusal( 'its label', $item['label'] );
            if ( null !== $refusal ) {
                return $refusal;
            }
        }
        if ( isset( $item['status'] ) && ! in_array( $item['status'], self::STATUSES, true ) ) {
            return 'has a status other than active or archived';
        }
        if ( isset( $item['value'] ) ) {
            if ( ! is_string( $item['value'] ) ) {
                return 'has a value that is not text';
            }
            $stored = self::as_divi_stores( $item['value'], $item['type'] );
            if ( '' === $stored && '' !== $item['value'] ) {
                return 'has a value Divi would not store for this account (a link must be a URL; a text loses HTML this account may not post)';
            }
            if ( $stored !== $item['value'] ) {
                return sprintf( 'has a value Divi would store as "%s" for this account; send that, or a value without what Divi removes', $stored );
            }
        }
        $value = $item['value'] ?? $current['value'] ?? '';
        if ( 'archived' !== ( $item['status'] ?? $current['status'] ?? 'active' ) && '' === trim( (string) $value ) ) {
            return 'is active, so its value cannot be empty';
        }
        return null;
    }

    private static function as_divi_stores( string $value, string $type ): string {
        if ( in_array( $type, array( 'strings', 'links' ), true ) && is_callable( array( Divi5_Design_Data::DATA_CLASS, 'sanitize_variable_definition' ) ) ) {
            return (string) call_user_func( array( Divi5_Design_Data::DATA_CLASS, 'sanitize_variable_definition' ), $value, $type );
        }
        return sanitize_text_field( $value );
    }

    private static function type_of( string $id, array $stored ): ?string {
        foreach ( $stored as $type => $items ) {
            if ( isset( $items[ $id ] ) ) {
                return $type;
            }
        }
        return null;
    }

    private static function next_order( array $items ): int {
        $orders = array_map( 'intval', array_column( $items, 'order' ) );
        return array() === $orders ? 1 : max( $orders ) + 1;
    }

    private static function payload( array $set ): array {
        return array_map(
            static function ( array $items ) {
                return (object) $items;
            },
            $set
        );
    }
}
