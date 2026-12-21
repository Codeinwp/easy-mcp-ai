<?php
namespace Easy_MCP_AI\Tools\Variation_Swatches;

use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Attribute extends Base_Tool {

    use Swatches_Tool;

    const LOCK = 'easy_mcp_ai_swatches_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    const LOCK_HOLDER = 'swatches write';

    public function get_name() {
        return 'wp_swatches_update_attribute';
    }

    public function get_description() {
        return 'Sets how Variation Swatches for WooCommerce shows a global product attribute on product pages: `type` is select (a dropdown, or buttons while the plugin\'s default_to_button setting is on), button, color, image, radio, or another type this site lists; `shape_style` is rounded, squared, or global for the plugin\'s own setting. ' . ( Post_Type_Tool_Hint::may_describe( 'wp_swatches_get_attribute' ) ? 'wp_swatches_get_attribute lists the types and shapes this site accepts. ' : '' ) . 'Send at least one. The attribute\'s name, slug, order and archives are kept. A type or shape the site does not list refuses the call and nothing is changed. Returns { updated, changed: [{ field, before, after }], unchanged: [fields], message }: after is read back; updated is false when both already held the values sent. Requires WooCommerce and Variation Swatches for WooCommerce, and the capability to manage product attributes.';
    }

    public function get_required_capability() {
        return 'manage_product_terms';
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
                'attribute_id' => array(
                    'type'        => 'integer',
                    'description' => 'The global product attribute\'s ID.',
                ),
                'type'         => array(
                    'type'        => 'string',
                    'description' => 'The attribute type, e.g. color, image, button, radio or select.',
                ),
                'shape_style'  => array(
                    'type'        => 'string',
                    'description' => 'rounded, squared, or global to follow the plugin\'s own shape setting.',
                ),
            ),
            'required'   => array( 'attribute_id' ),
        );
    }

    public function describe( array $arguments ) {
        $sent = array_values( array_intersect( array( 'type', 'shape_style' ), array_keys( $arguments ) ) );
        return sprintf( 'Change the swatches of product attribute %s: %s', is_scalar( $arguments['attribute_id'] ?? null ) ? (string) $arguments['attribute_id'] : '?', array() === $sent ? 'nothing' : implode( ', ', $sent ) );
    }

    public function precheck( array $arguments ): void {
        self::require_swatches();
        $attribute = $this->attribute_target( $arguments );
        $wanted    = self::wanted( $arguments );
        self::require_unchanged_by_sanitizing( $attribute );
        $option = self::stored_option( $attribute['id'] );
        if ( isset( $wanted['shape_style'] ) && ( $option['shape_style'] ?? 'global' ) !== $wanted['shape_style'] ) {
            Variation_Swatches::shape_post( $attribute['id'], $option, $wanted['shape_style'] );
        }
    }

    public function execute( array $arguments ) {
        self::require_swatches();
        $lock = Option_Lock::acquire_waiting( self::LOCK, self::LOCK_TTL, self::LOCK_WAIT, self::LOCK_HOLDER );
        try {
            $attribute = $this->attribute_target( $arguments );
            $wanted    = self::wanted( $arguments );
            $option    = self::stored_option( $attribute['id'] );
            self::require_unchanged_by_sanitizing( $attribute );
            $before = array(
                'type'        => $attribute['type'],
                'shape_style' => isset( $option['shape_style'] ) ? (string) $option['shape_style'] : 'global',
            );
            $changes = array_diff_assoc( $wanted, array_intersect_key( $before, $wanted ) );
            if ( array() !== $changes ) {
                $write = function () use ( $attribute, $changes ) {
                    return $this->rest_request(
                        'PUT',
                        '/wc/v3/products/attributes/' . $attribute['id'],
                        array(
                            'name'         => \wp_slash( $attribute['name'] ),
                            'slug'         => $attribute['slug'],
                            'type'         => $changes['type'] ?? $attribute['type'],
                            'order_by'     => $attribute['order_by'],
                            'has_archives' => $attribute['has_archives'],
                        )
                    );
                };
                isset( $changes['shape_style'] ) ? Variation_Swatches::with_shape_post( $attribute['id'], $option, $changes['shape_style'], $write ) : $write();
            }
            return self::reply( $attribute, $option, $before, $wanted, array() !== $changes );
        } finally {
            Option_Lock::release( self::LOCK, $lock );
        }
    }

    private static function wanted( array $arguments ): array {
        $wanted = array();
        $lists  = array(
            'type'        => static function (): array {
                return array_keys( Variation_Swatches::types() );
            },
            'shape_style' => array( Variation_Swatches::class, 'shapes' ),
        );
        foreach ( $lists as $field => $list ) {
            if ( ! isset( $arguments[ $field ] ) ) {
                continue;
            }
            $allowed = $list();
            if ( ! in_array( $arguments[ $field ], $allowed, true ) ) {
                throw new \InvalidArgumentException( sprintf( '%1$s must be one of %2$s, not %3$s. Nothing was changed.', $field, implode( ', ', $allowed ), (string) \wp_json_encode( $arguments[ $field ] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $wanted[ $field ] = $arguments[ $field ];
        }
        if ( array() === $wanted ) {
            throw new \InvalidArgumentException( 'Send type, shape_style or both. Nothing was changed.' );
        }
        return $wanted;
    }

    private static function stored_option( int $id ): array {
        $option = Variation_Swatches::shape_option( $id );
        if ( null === $option ) {
            throw new \RuntimeException( sprintf( 'The plugin\'s stored settings of attribute %1$d (option %2$s%1$d) are not a list, so nothing was changed. Saving the attribute in Products › Attributes repairs them.', $id, Variation_Swatches::SHAPE_OPTION ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $option;
    }

    private static function require_unchanged_by_sanitizing( array $attribute ): void {
        if ( \sanitize_text_field( $attribute['name'] ) !== $attribute['name'] ) {
            throw new \RuntimeException( sprintf( 'WooCommerce would store attribute %d\'s name "%s" differently when it saves the type, so nothing was changed. Rename the attribute in Products › Attributes first.', $attribute['id'], $attribute['name'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function reply( array $attribute, array $option, array $before, array $wanted, bool $wrote ): array {
        $now_attribute = Variation_Swatches::attribute( (int) $attribute['id'] );
        $now_option    = Variation_Swatches::shape_option( (int) $attribute['id'] );
        $problems      = array();
        foreach ( array( 'name', 'slug', 'order_by', 'has_archives' ) as $kept ) {
            if ( null === $now_attribute || $now_attribute[ $kept ] !== $attribute[ $kept ] ) {
                $problems[] = sprintf( 'the attribute\'s %s is now %s, not %s', $kept, (string) \wp_json_encode( $now_attribute[ $kept ] ?? null ), (string) \wp_json_encode( $attribute[ $kept ] ) );
            }
        }
        $after = array(
            'type'        => (string) ( $now_attribute['type'] ?? '' ),
            'shape_style' => is_array( $now_option ) && isset( $now_option['shape_style'] ) ? (string) $now_option['shape_style'] : 'global',
        );
        foreach ( array_diff_key( $option, array_flip( array( 'shape_style', 'attribute_id' ) ) ) as $key => $value ) {
            if ( ! is_array( $now_option ) || ! array_key_exists( $key, $now_option ) || $value !== $now_option[ $key ] ) {
                $problems[] = sprintf( 'the plugin\'s attribute setting %s did not keep its value', (string) $key );
            }
        }
        $changed   = array();
        $unchanged = array();
        foreach ( $wanted as $field => $value ) {
            if ( $after[ $field ] !== $value ) {
                $problems[] = sprintf( '%1$s reads %2$s, not %3$s', $field, $after[ $field ], $value );
            } elseif ( $before[ $field ] === $value ) {
                $unchanged[] = $field;
            } else {
                $changed[] = array(
                    'field'  => $field,
                    'before' => $before[ $field ],
                    'after'  => $after[ $field ],
                );
            }
        }
        if ( array() !== $problems ) {
            throw new \RuntimeException( sprintf( '%s attribute %d, but %s.', $wrote ? 'WooCommerce saved' : 'Nothing was sent for', (int) $attribute['id'], implode( '; ', $problems ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'updated'   => array() !== $changed,
            'changed'   => $changed,
            'unchanged' => $unchanged,
            'message'   => array() === $changed ? 'Nothing was changed: the attribute already had every value sent.' : 'Saved. The product page shows it on its next load.',
        );
    }
}
