<?php
namespace Easy_MCP_AI\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Ability_Output_Policy {

    const UNPAGED_COPIES = array(
        'betterlinks/list-links' => array(
            'drop' => 'by_category',
            'keep' => 'results',
        ),
    );

    public static function apply( string $slug, $result ) {
        if ( ! isset( self::UNPAGED_COPIES[ $slug ] ) || ! is_array( $result ) || ! isset( $result['data'] ) || ! is_array( $result['data'] ) ) {
            return $result;
        }

        $rule = self::UNPAGED_COPIES[ $slug ];
        if ( isset( $result['data'][ $rule['keep'] ] ) && is_array( $result['data'][ $rule['keep'] ] ) ) {
            unset( $result['data'][ $rule['drop'] ] );
        }
        return $result;
    }
}
