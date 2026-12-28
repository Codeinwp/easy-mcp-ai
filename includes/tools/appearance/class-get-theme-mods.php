<?php
namespace Easy_MCP_AI\Tools\Appearance;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Theme_Mods extends Base_Tool {

    public function get_name() {
        return 'wp_get_theme_mods';
    }

    public function get_description() {
        return 'Reads the active theme\'s stored theme mods (the Customizer values classic themes keep: logo, colours, layout). Returns { stylesheet, mods }. `keys` limits the result; a key with nothing stored is null (the theme uses its default), and `foo[bar]` reads inside the `foo` mod. On Astra and GeneratePress, a key of the theme\'s own options (astra-settings[<name>], generate_settings[<name>], generate_spacing_settings[<name>]) reads what the theme reads: the stored value, else the theme\'s default. `include_editable: true` also returns `editable`: the settings wp_update_theme_mod and wp_delete_theme_mod accept, as { key, default, label, control_type, choices }; it runs the theme\'s Customizer code, so it is slower. `search` keeps only the settings whose key or label holds every word of it. On the Astra and GeneratePress themes, the theme\'s own settings (keys of its astra-settings option, about a thousand, or of its generate_settings and generate_spacing_settings options, about 350) are listed only with `search`, at most 50, each as { key, label?, default, value } with `value` what the theme reads now, and `editable_note` says when more match or how to search. On Flatsome, the options of its Advanced screen are listed too, with `screen` (where they are set) and `description`. Additional CSS is read with wp_get_custom_css.';
    }

    public function get_category() {
        return 'appearance';
    }

    public function get_required_capability() {
        return 'edit_theme_options';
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
                'keys'             => array(
                    'type'        => 'array',
                    'description' => 'Theme mod names to return; on Astra and GeneratePress also keys of the theme\'s own options. Omit for every stored mod.',
                    'items'       => array( 'type' => 'string' ),
                ),
                'include_editable' => array(
                    'type'        => 'boolean',
                    'description' => 'Also list the Customizer settings you may change, with labels, control types and choices. Slower: loads the Customizer.',
                    'default'     => false,
                ),
                'search'           => array(
                    'type'        => 'string',
                    'description' => 'With include_editable: only the settings whose key or label holds every word of this text (for example "footer copyright"). Required to list Astra\'s and GeneratePress\'s own settings.',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        $mods = get_theme_mods();
        if ( ! is_array( $mods ) ) {
            $mods = array();
        }

        if ( isset( $arguments['keys'] ) ) {
            if ( ! is_array( $arguments['keys'] ) ) {
                throw new \InvalidArgumentException( '"keys" must be an array of theme mod names.' );
            }
            $selected = array();
            foreach ( $arguments['keys'] as $key ) {
                if ( ! is_string( $key ) || '' === trim( $key ) ) {
                    throw new \InvalidArgumentException( 'Every entry in "keys" must be a non-empty string.' );
                }
                $key              = trim( $key );
                $own              = Theme_Options::read( $key );
                $selected[ $key ] = null === $own ? $this->lookup( $mods, $key ) : $own['value'];
            }
            $mods = $selected;
        }

        $result = array(
            'stylesheet' => get_stylesheet(),
            'mods'       => empty( $mods ) ? new \stdClass() : $mods,
        );

        if ( isset( $arguments['search'] ) && ! is_string( $arguments['search'] ) ) {
            throw new \InvalidArgumentException( '"search" must be a string.' );
        }
        $search = trim( (string) ( $arguments['search'] ?? '' ) );

        if ( ! empty( $arguments['include_editable'] ) && rest_sanitize_boolean( $arguments['include_editable'] ) ) {
            Customizer_Settings::assert_can_customize();
            $listed             = Customizer_Settings::with_manager(
                static function ( $manager ) use ( $search ): array {
                    $own        = Theme_Options::describe( $manager, $search );
                    $customizer = Customizer_Settings::describe_editable( $manager, $search );
                    return array(
                        'rows' => array_merge( $customizer, Flatsome_Advanced_Options::describe( $search, array_column( $customizer, 'key' ) ), $own['rows'] ),
                        'note' => $own['note'],
                    );
                }
            );
            $result['editable'] = $listed['rows'];
            if ( null !== $listed['note'] ) {
                $result['editable_note'] = $listed['note'];
            }
        }

        return $result;
    }

    private function lookup( array $mods, string $key ) {
        $base = Customizer_Settings::base_of( $key );
        if ( ! array_key_exists( $base, $mods ) ) {
            return null;
        }
        $node = $mods[ $base ];
        if ( $base === $key ) {
            return $node;
        }
        $path = explode( '[', str_replace( ']', '', $key ) );
        array_shift( $path );
        foreach ( $path as $segment ) {
            if ( is_array( $node ) && array_key_exists( $segment, $node ) ) {
                $node = $node[ $segment ];
            } elseif ( is_object( $node ) && property_exists( $node, $segment ) ) {
                $node = $node->$segment;
            } else {
                return null;
            }
        }
        return $node;
    }
}
