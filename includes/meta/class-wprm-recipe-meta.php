<?php

namespace Easy_MCP_AI\Meta;

use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Wprm_Recipe_Meta {

    const POST_TYPE = 'wprm_recipe';

    const ROWS_TOOL = 'wp_ability_wp_recipe_maker_update_recipe_rows';

    const FIELDS_TOOL = 'wp_ability_wp_recipe_maker_update_recipe';

    const ROW_KEYS = array( 'wprm_ingredients', 'wprm_instructions', 'wprm_equipment' );

    const FIELD_KEYS = array( 'wprm_notes', 'wprm_servings', 'wprm_servings_unit', 'wprm_servings_unit_plural', 'wprm_prep_time', 'wprm_prep_time_zero', 'wprm_cook_time', 'wprm_cook_time_zero', 'wprm_total_time', 'wprm_custom_time', 'wprm_custom_time_zero', 'wprm_custom_time_label', 'wprm_custom_times' );

    const MSG = '"%1$s" was not %2$s: WP Recipe Maker keeps more than post meta for a recipe%3$s.';

    public static function refusal( string $type, string $key, bool $delete = false ): ?string {
        $lower = \Easy_MCP_AI\Ascii::lower( $key );
        if ( self::POST_TYPE !== $type || ( 0 !== strpos( $lower, 'wprm_' ) && 0 !== strpos( $lower, 'wprmp_' ) ) || ! self::has_abilities() ) {
            return null;
        }
        if ( in_array( $lower, self::ROW_KEYS, true ) ) {
            $tool = self::ROWS_TOOL;
        } elseif ( in_array( $lower, self::FIELD_KEYS, true ) ) {
            $tool = self::FIELDS_TOOL;
        } else {
            return sprintf( self::MSG, $key, $delete ? 'deleted' : 'written', '; a person changes it in WP Recipe Maker' );
        }
        return sprintf( self::MSG, $key, $delete ? 'deleted' : 'written', Post_Type_Tool_Hint::may_use( $tool ) ? '; change it with ' . $tool : '' );
    }

    public static function delete_refusal( int $post_id, string $type, string $key ): ?string {
        return self::POST_TYPE === $type && self::has_abilities() ? Meta_Key_Rule::delete_refusal( $post_id, $type, $key, array( __CLASS__, 'refusal' ) ) : null;
    }

    private static function has_abilities(): bool {
        return class_exists( 'WPRM_Abilities' ) && function_exists( 'wp_register_ability' );
    }
}
