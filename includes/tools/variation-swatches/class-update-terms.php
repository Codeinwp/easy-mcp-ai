<?php
namespace Easy_MCP_AI\Tools\Variation_Swatches;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Terms extends Base_Tool {

    use Swatches_Tool;

    const MAX_TERMS = 100;

    const ITEM_MEMBERS = array( 'term_id', 'name', 'color', 'image_id' );

    public function get_name() {
        return 'wp_swatches_update_terms';
    }

    public function get_description() {
        return 'Sets the swatch colour or image of a global product attribute\'s terms, as Variation Swatches for WooCommerce\'s term screen does. Send `attribute_id` and `terms`: up to 100 items, each naming a term by `term_id` or by `name` (a name the attribute has no term for creates the term), with `color` (a hex colour such as #1e73be, or "" to clear it) and/or `image_id` (an image from the media library, or 0 to clear it). Every item is checked before anything is written, and one bad item refuses the whole call. A colour shows only while the attribute\'s type is color, an image only while it is image; the reply says so when it is not' . ( Post_Type_Tool_Hint::may_describe( 'wp_swatches_update_attribute' ) ? ', and wp_swatches_update_attribute changes it' : '' ) . '. Returns { updated, terms: [{ term_id, name, created, changed: [{ field, before, after }], unchanged: [fields] }], notes, message }: after is read back; updated is false when every term already had the values sent. Requires WooCommerce and Variation Swatches for WooCommerce, and the capability to edit product attribute terms.';
    }

    public function get_required_capability() {
        return 'edit_product_terms';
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
                'terms'        => array(
                    'type'        => 'array',
                    'description' => '1 to 100 terms, each named by term_id or name.',
                    'items'       => array(
                        'type'       => 'object',
                        'properties' => array(
                            'term_id'  => array(
                                'type'        => 'integer',
                                'description' => 'A term of the attribute.',
                            ),
                            'name'     => array(
                                'type'        => 'string',
                                'description' => 'A term\'s name; a name the attribute has no term for creates the term.',
                            ),
                            'color'    => array(
                                'type'        => 'string',
                                'description' => 'Hex colour, e.g. #1e73be; "" clears it.',
                            ),
                            'image_id' => array(
                                'type'        => 'integer',
                                'description' => 'Attachment ID of an image; 0 clears it.',
                            ),
                        ),
                    ),
                ),
            ),
            'required'   => array( 'attribute_id', 'terms' ),
        );
    }

    public function describe( array $arguments ) {
        return sprintf( 'Set the swatches of %d term(s) of product attribute %s', is_array( $arguments['terms'] ?? null ) ? count( $arguments['terms'] ) : 0, is_scalar( $arguments['attribute_id'] ?? null ) ? (string) $arguments['attribute_id'] : '?' );
    }

    public function throttle_units( array $arguments ) {
        return self::count_items( $arguments, array( 'terms' ) );
    }

    public function precheck( array $arguments ): void {
        self::require_swatches();
        $this->plan( $this->attribute_target( $arguments ), $arguments );
    }

    public function execute( array $arguments ) {
        self::require_swatches();
        $lock = Option_Lock::acquire_waiting( Update_Attribute::LOCK, Update_Attribute::LOCK_TTL, Update_Attribute::LOCK_WAIT, Update_Attribute::LOCK_HOLDER );
        try {
            $attribute = $this->attribute_target( $arguments );
            $done      = array();
            foreach ( $this->plan( $attribute, $arguments ) as $index => $item ) {
                $renewed = Option_Lock::renew( Update_Attribute::LOCK, $lock );
                if ( '' === $renewed ) {
                    throw self::stopped( $index, $item, Option_Lock::lost_cause( Update_Attribute::LOCK_HOLDER, Update_Attribute::LOCK_TTL ), null, $done );
                }
                $lock = $renewed;
                try {
                    $result = $this->write( $attribute, $item );
                } catch ( \RuntimeException $e ) {
                    throw self::stopped( $index, $item, $e->getMessage(), null, $done );
                }
                if ( isset( $result['failed'] ) ) {
                    throw self::stopped( $index, $item, $result['failed'], $result, $done );
                }
                $done[] = $result;
            }
            return self::reply( $attribute, $done );
        } finally {
            Option_Lock::release( Update_Attribute::LOCK, $lock );
        }
    }

    private function plan( array $attribute, array $arguments ): array {
        $this->validate_required( $arguments, array( 'terms' ) );
        $terms = $arguments['terms'];
        if ( ! is_array( $terms ) || array() === $terms || count( $terms ) > self::MAX_TERMS || array_keys( $terms ) !== range( 0, count( $terms ) - 1 ) ) {
            throw new \InvalidArgumentException( sprintf( 'terms must be a list of 1 to %d items. Nothing was changed.', self::MAX_TERMS ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $plan     = array();
        $problems = array();
        $seen     = array();
        foreach ( $terms as $index => $item ) {
            try {
                $planned = self::plan_item( $attribute, $item );
                $key = $planned['term_id'] > 0 ? 'id:' . $planned['term_id'] : 'new:' . strtolower( self::stored_name( $planned['name'], $attribute['slug'] ) );
                if ( isset( $seen[ $key ] ) ) {
                    throw new \InvalidArgumentException( sprintf( 'names the same term as item %d', $seen[ $key ] ) );
                }
                $seen[ $key ] = $index;
                $plan[]       = $planned;
            } catch ( \InvalidArgumentException $e ) {
                $problems[] = sprintf( 'item %d %s', $index, $e->getMessage() );
            }
        }
        if ( array() !== $problems ) {
            $message = 'Nothing was changed: ' . implode( '; ', $problems ) . '.';
            throw new Detailed_Tool_Error( strlen( $message ) <= Detailed_Tool_Error::MAX_MESSAGE ? $message : sprintf( 'Nothing was changed: %d of the items sent are refused; the details name them.', count( $problems ) ), implode( "\n", $problems ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $plan;
    }

    private static function plan_item( array $attribute, $item ): array {
        if ( ! is_array( $item ) ) {
            throw new \InvalidArgumentException( 'is not an object' );
        }
        $unknown = array_diff( array_map( 'strval', array_keys( $item ) ), self::ITEM_MEMBERS );
        if ( array() !== $unknown ) {
            throw new \InvalidArgumentException( sprintf( 'has %s, which is not one of %s', implode( ', ', $unknown ), implode( ', ', self::ITEM_MEMBERS ) ) );
        }
        $by_id   = array_key_exists( 'term_id', $item ) && null !== $item['term_id'];
        $by_name = array_key_exists( 'name', $item ) && null !== $item['name'];
        if ( $by_id === $by_name ) {
            throw new \InvalidArgumentException( 'must name its term by term_id or by name, not both or neither' );
        }
        $values = array();
        if ( array_key_exists( 'color', $item ) && null !== $item['color'] ) {
            if ( '' !== $item['color'] && ! Variation_Swatches::is_hex_color( $item['color'] ) ) {
                throw new \InvalidArgumentException( sprintf( 'has color %s, which is no hex colour such as #1e73be ("" clears it)', (string) \wp_json_encode( $item['color'] ) ) );
            }
            $values['color'] = $item['color'];
        }
        if ( array_key_exists( 'image_id', $item ) && null !== $item['image_id'] ) {
            if ( ! is_int( $item['image_id'] ) || $item['image_id'] < 0 ) {
                throw new \InvalidArgumentException( sprintf( 'has image_id %s, which is no attachment ID (0 clears it)', (string) \wp_json_encode( $item['image_id'] ) ) );
            }
            if ( 0 !== $item['image_id'] && ! \wp_attachment_is_image( $item['image_id'] ) ) {
                throw new \InvalidArgumentException( sprintf( 'has image_id %d, which is not an image in the media library', $item['image_id'] ) );
            }
            $values['image_id'] = $item['image_id'];
        }
        if ( array() === $values ) {
            throw new \InvalidArgumentException( 'sets neither color nor image_id' );
        }
        if ( $by_id ) {
            if ( ! is_int( $item['term_id'] ) || $item['term_id'] < 1 ) {
                throw new \InvalidArgumentException( sprintf( 'has term_id %s, which is no term ID', (string) \wp_json_encode( $item['term_id'] ) ) );
            }
            $term = self::term_of( \get_term( $item['term_id'], $attribute['slug'] ), $attribute['slug'] );
            if ( null === $term ) {
                throw new \InvalidArgumentException( sprintf( 'names term %d, which is not a term of attribute %d', $item['term_id'], $attribute['id'] ) );
            }
            return array(
                'term_id' => (int) $term->term_id,
                'name'    => (string) $term->name,
                'values'  => $values,
            );
        }
        if ( ! is_string( $item['name'] ) || '' === trim( $item['name'] ) || '' === self::stored_name( $item['name'], $attribute['slug'] ) ) {
            throw new \InvalidArgumentException( sprintf( 'has the name %s, which WordPress would store as empty', (string) \wp_json_encode( $item['name'] ) ) );
        }
        $term = self::term_of( \get_term_by( 'name', \wp_slash( $item['name'] ), $attribute['slug'] ), $attribute['slug'] );
        return array(
            'term_id' => null === $term ? 0 : (int) $term->term_id,
            'name'    => null === $term ? $item['name'] : (string) $term->name,
            'values'  => $values,
        );
    }

    private static function stored_name( string $name, string $taxonomy ): string {
        return (string) \wp_unslash( \sanitize_term_field( 'name', \wp_slash( $name ), 0, $taxonomy, 'db' ) );
    }

    private static function term_of( $term, string $taxonomy ): ?object {
        return is_object( $term ) && ! \is_wp_error( $term ) && isset( $term->term_id, $term->taxonomy, $term->name ) && $taxonomy === $term->taxonomy ? $term : null;
    }

    private function write( array $attribute, array $item ): array {
        $before = $item['term_id'] > 0 ? self::swatch( $item['term_id'] ) : array(
            'color'    => '',
            'image_id' => 0,
        );
        $field  = array();
        foreach ( $item['values'] as $name => $value ) {
            if ( $item['term_id'] < 1 || $before[ $name ] !== $value ) {
                $field[ 'color' === $name ? 'primary_color' : 'image_id' ] = $value;
            }
        }
        $term_id = $item['term_id'];
        if ( $term_id < 1 ) {
            $created = $this->rest_request(
                'POST',
                '/wc/v3/products/attributes/' . $attribute['id'] . '/terms',
                array(
                    'name'                          => \wp_slash( $item['name'] ),
                    Variation_Swatches::TERM_FIELD => $field,
                )
            );
            $term_id = is_array( $created ) ? (int) ( $created['id'] ?? 0 ) : 0;
            if ( $term_id < 1 ) {
                throw new \RuntimeException( 'WooCommerce answered without the new term\'s ID' );
            }
        } elseif ( array() !== $field ) {
            $this->rest_request( 'PUT', '/wc/v3/products/attributes/' . $attribute['id'] . '/terms/' . $term_id, array( Variation_Swatches::TERM_FIELD => $field ) );
        }
        $after     = self::swatch( $term_id );
        $changed   = array();
        $unchanged = array();
        $failed    = array();
        $term = $item['term_id'] < 1 ? self::term_of( \get_term( $term_id, $attribute['slug'] ), $attribute['slug'] ) : null;
        if ( $item['term_id'] < 1 && null === $term ) {
            $failed[] = 'the new term could not be read back';
        }
        foreach ( $item['values'] as $name => $value ) {
            if ( $after[ $name ] !== $value ) {
                $failed[] = sprintf( '%1$s reads %2$s, not %3$s', $name, (string) \wp_json_encode( $after[ $name ] ), (string) \wp_json_encode( $value ) );
            } elseif ( $before[ $name ] === $value ) {
                $unchanged[] = $name;
            } else {
                $changed[] = array(
                    'field'  => $name,
                    'before' => $before[ $name ],
                    'after'  => $after[ $name ],
                );
            }
        }
        $result = array(
            'term_id'   => $term_id,
            'name'      => null === $term ? $item['name'] : (string) $term->name,
            'created'   => $item['term_id'] < 1,
            'changed'   => $changed,
            'unchanged' => $unchanged,
        );
        if ( array() !== $failed ) {
            $result['failed'] = implode( '; ', $failed );
        }
        return $result;
    }

    private static function swatch( int $term_id ): array {
        $color = \get_term_meta( $term_id, Variation_Swatches::COLOR_META, true );
        return array(
            'color'    => is_string( $color ) ? $color : '',
            'image_id' => \absint( \get_term_meta( $term_id, Variation_Swatches::IMAGE_META, true ) ),
        );
    }

    private static function stopped( int $index, array $item, string $error, ?array $result, array $done ): Detailed_Tool_Error {
        $stored = array();
        if ( null !== $result && $result['created'] ) {
            $stored[] = sprintf( 'term created (ID %d)', $result['term_id'] );
        }
        foreach ( null === $result ? array() : $result['changed'] as $change ) {
            $stored[] = sprintf( '%1$s %2$s', $change['field'], (string) \wp_json_encode( $change['after'] ) );
        }
        $written = array();
        $created = array();
        $changed = array();
        foreach ( $done as $term ) {
            if ( $term['created'] || array() !== $term['changed'] ) {
                $written[] = sprintf( '%s (%d)', self::short( $term['name'] ), $term['term_id'] );
                if ( $term['created'] ) {
                    $created[] = $term['term_id'];
                } else {
                    $changed[] = $term['term_id'];
                }
            }
        }
        $name    = null === $result ? $item['name'] : $result['name'];
        $message = sprintf(
            'Item %1$d (%2$s) was %3$s: %4$s.%5$s %6$s Nothing after it was written.',
            $index,
            self::short( $name ),
            array() === $stored ? 'not saved' : 'only partly saved',
            rtrim( $error, '.' ),
            array() === $stored ? '' : ' Stored for it: ' . implode( ', ', $stored ) . '.',
            array() === $written ? 'No term before it was changed.' : 'Already saved before it: ' . implode( ', ', $written ) . '.'
        );
        $failed         = $result ?? array(
            'term_id' => $item['term_id'],
            'failed'  => $error,
        );
        $failed['name'] = self::short( $name );
        $details        = array(
            'item'           => $failed,
            'created_before' => $created,
            'changed_before' => $changed,
        );
        return new Detailed_Tool_Error( $message, (string) \wp_json_encode( $details ) );
    }

    private static function short( string $name ): string {
        if ( strlen( $name ) <= 40 ) {
            return $name;
        }
        return ( function_exists( 'mb_strcut' ) ? mb_strcut( $name, 0, 37, 'UTF-8' ) : substr( $name, 0, 37 ) ) . '…';
    }

    private static function reply( array $attribute, array $done ): array {
        $updated = false;
        $set     = array();
        foreach ( $done as $term ) {
            $updated = $updated || $term['created'] || array() !== $term['changed'];
            foreach ( $term['changed'] as $change ) {
                if ( '' !== $change['after'] && 0 !== $change['after'] ) {
                    $set[ $change['field'] ] = true;
                }
            }
        }
        $shows = array(
            'color'    => 'color',
            'image_id' => 'image',
        );
        $notes = array();
        foreach ( array_keys( $set ) as $field ) {
            if ( $shows[ $field ] !== $attribute['type'] ) {
                $notes[] = sprintf(
                    'The attribute\'s type is %1$s, so the %2$s does not show on product pages until the type is %3$s%4$s.',
                    $attribute['type'],
                    'color' === $field ? 'colour' : 'image',
                    $shows[ $field ],
                    Post_Type_Tool_Hint::may_reach( 'wp_swatches_update_attribute' ) ? ' (wp_swatches_update_attribute changes it)' : ''
                );
            }
        }
        return array(
            'updated' => $updated,
            'terms'   => $done,
            'notes'   => $notes,
            'message' => $updated ? 'Saved. ' . ( array() === $notes ? 'Product pages show it on their next load.' : 'The notes say what product pages do not show yet.' ) : 'Nothing was changed: every term already had the values sent.',
        );
    }
}
