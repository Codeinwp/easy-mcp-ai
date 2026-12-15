<?php
namespace Easy_MCP_AI\Tools\OceanWP;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Page_Settings extends Base_Tool {

    use OceanWP_Tool;

    const OTHER_SECTION = 'other';

    public function get_name() {
        return 'wp_oceanwp_get_page_settings';
    }

    public function get_description() {
        return 'Reads the OceanWP settings of one post, page, product or other item, as Ocean Extra\'s "OceanWP Settings" box shows them: content layout, sidebars, header, title, top bar, footer, logo, colors and the rest, section by section. Required: post_id. Optional: keys (only these settings), include_choices (default true). Returns { post_id, post_type, box_shown, sections: [{ section, label, settings: [{ key, label, type, value, default, choices?: [{ value, label }], valid? }] }], note? }: choices are the values Ocean Extra\'s box offers on this site (its widget areas, menus and OceanWP library templates included); valid is false for a stored value the box does not offer. ' . ( Post_Type_Tool_Hint::may_describe( 'wp_oceanwp_update_page_settings' ) ? 'Change them with wp_oceanwp_update_page_settings. ' : '' ) . ( Post_Type_Tool_Hint::may_describe( 'wp_list_cpt_items' ) ? 'The OceanWP library templates are wp_list_cpt_items with rest_base oceanwp_library. ' : '' ) . 'Requires the OceanWP theme with the Ocean Extra plugin, and permission to edit the item.';
    }

    public function get_required_capability() {
        return 'edit_posts';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'post_id'         => array(
                    'type'        => 'integer',
                    'description' => 'ID of the post, page, product or other item.',
                ),
                'keys'            => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'string' ),
                    'description' => 'Only these settings, by meta key (e.g. ocean_post_layout). Default: all.',
                ),
                'include_choices' => array(
                    'type'        => 'boolean',
                    'default'     => true,
                    'description' => 'Include each setting\'s choices. Default true.',
                ),
            ),
            'required'   => array( 'post_id' ),
        );
    }

    public function execute( array $arguments ) {
        self::require_ocean_extra();
        $target = $this->page_target( $arguments, 'GET' );
        $stored     = $this->rest_meta( $target['route'], $target['post_id'] );
        $registered = Ocean_Extra::registered_settings( $target['post_type'] );
        $wanted     = self::wanted_keys( $arguments, $registered, $target['post_type'] );
        $choices    = self::boolean_arg( $arguments, 'include_choices', true, '' );
        $box        = Ocean_Extra::box( $target['post_type'] );
        $box_shown  = in_array( $target['post_type'], Ocean_Extra::post_types_with_box(), true );

        $sections = array();
        foreach ( array_merge( array_intersect_key( $box, $registered ), array_diff_key( $registered, $box ) ) as $key => $unused ) {
            $key = (string) $key;
            if ( null !== $wanted && ! in_array( $key, $wanted, true ) ) {
                continue;
            }
            $control = $box[ $key ] ?? null;
            $section = null === $control ? self::OTHER_SECTION : $control['section'];
            if ( ! isset( $sections[ $section ] ) ) {
                $sections[ $section ] = array(
                    'section'  => $section,
                    'label'    => null === $control ? 'Not in the classic box (the block editor\'s OceanWP Settings panel has it)' : $control['section_label'],
                    'settings' => array(),
                );
            }
            $sections[ $section ]['settings'][] = self::setting( $key, $control, $registered[ $key ], $stored[ $key ] ?? null, $choices );
        }

        $reply = array(
            'post_id'   => $target['post_id'],
            'post_type' => $target['post_type'],
            'box_shown' => $box_shown,
            'sections'  => array_values( $sections ),
        );
        if ( ! $box_shown ) {
            $reply['note'] = self::hidden_box_note( $target['post_type'] );
        }
        return $reply;
    }

    private static function wanted_keys( array $arguments, array $registered, string $post_type ): ?array {
        if ( ! isset( $arguments['keys'] ) || array() === $arguments['keys'] ) {
            return null;
        }
        if ( ! is_array( $arguments['keys'] ) || array_values( $arguments['keys'] ) !== $arguments['keys'] || array() !== array_filter( $arguments['keys'], static function ( $key ): bool {
            return ! is_string( $key );
        } ) ) {
            throw new \InvalidArgumentException( '`keys` must be a list of setting keys, e.g. ["ocean_post_layout"].' );
        }
        $keys    = array_values( $arguments['keys'] );
        $unknown = array_values( array_diff( $keys, array_keys( $registered ) ) );
        if ( array() !== $unknown ) {
            $message = sprintf( 'Ocean Extra registers no setting %s for %s; the details list its settings.', implode( ', ', $unknown ), $post_type );
            throw new Detailed_Tool_Error( // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                strlen( $message ) <= Detailed_Tool_Error::MAX_MESSAGE ? $message : sprintf( 'Ocean Extra registers no setting of %d of the keys sent for %s; the details name them.', count( $unknown ), $post_type ),
                sprintf( "Not registered for %s: %s.\nIts settings there: %s.", $post_type, implode( ', ', $unknown ), implode( ', ', array_keys( $registered ) ) )
            );
        }
        return $keys;
    }

    private static function setting( string $key, ?array $control, array $registered, $value, bool $choices ): array {
        $setting = array(
            'key'     => $key,
            'label'   => null === $control ? '' : $control['label'],
            'type'    => null === $control ? $registered['type'] : $control['type'],
            'value'   => $value,
            'default' => $registered['default'],
        );
        if ( null === $control || array() === $control['choices'] ) {
            return $setting;
        }
        if ( $choices ) {
            $setting['choices'] = array();
            foreach ( $control['choices'] as $choice => $label ) {
                $setting['choices'][] = array(
                    'value' => (string) $choice,
                    'label' => $label,
                );
            }
        }
        $setting['valid'] = Ocean_Extra::is_choice( $control['choices'], $value );
        return $setting;
    }
}
