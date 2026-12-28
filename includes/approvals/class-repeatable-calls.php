<?php
namespace Easy_MCP_AI\Approvals;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Repeatable_Calls {

    const TOOLS = array(
        'wp_update_post'     => array(
            'item' => 'post_id',
            'text' => array( 'title', 'content', 'excerpt', 'slug' ),
        ),
        'wp_update_page'     => array(
            'item' => 'page_id',
            'text' => array( 'title', 'content', 'excerpt', 'slug' ),
        ),
        'wp_update_cpt_item' => array(
            'item' => 'item_id',
            'text' => array( 'title', 'content', 'excerpt', 'slug' ),
        ),
        'wp_update_media'    => array(
            'item' => 'media_id',
            'text' => array( 'title', 'alt_text', 'caption', 'description' ),
        ),
        'wp_update_term'     => array(
            'item' => 'term_id',
            'text' => array( 'name', 'slug', 'description' ),
        ),
    );

    public static function shape( string $tool_name, array $arguments ): ?array {
        if ( ! isset( self::TOOLS[ $tool_name ] ) || ! array_key_exists( self::TOOLS[ $tool_name ]['item'], $arguments ) ) {
            return null;
        }
        $names = array_map( 'strval', array_keys( $arguments ) );
        sort( $names, SORT_STRING );
        $varies = array_values( array_intersect( $names, self::TOOLS[ $tool_name ]['text'] ) );
        $same   = array_values( array_diff( $names, $varies, array( self::TOOLS[ $tool_name ]['item'] ) ) );
        return array(
            'hash'   => Approval_Gate::args_hash( $tool_name . "\n" . implode( ',', $names ), array_intersect_key( $arguments, array_flip( $same ) ) ),
            'varies' => $varies,
            'same'   => $same,
        );
    }

    public static function describe( string $tool_name, array $shape ): string {
        $text = $tool_name . ' calls';
        if ( ! empty( $shape['varies'] ) ) {
            $text .= ' that change only ' . implode( ', ', $shape['varies'] );
        }
        if ( ! empty( $shape['same'] ) ) {
            $text .= ( empty( $shape['varies'] ) ? ' with the same ' : ', with the same ' ) . implode( ', ', $shape['same'] );
        }
        return $text;
    }
}
