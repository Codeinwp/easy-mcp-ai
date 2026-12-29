<?php
namespace Easy_MCP_AI\Tools\Appearance;

use Easy_MCP_AI\Credential_Names;
use Easy_MCP_AI\Nested_Secrets;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Theme_Mod extends Base_Tool {

    const MAX_KEYS = 50;

    public function get_name() {
        return 'wp_delete_theme_mod';
    }

    public function get_description() {
        return 'Removes theme mods\' stored values so the theme falls back to its defaults: `key` for one, or `keys` for several in one call (the Customizer loads once per request). Accepts and refuses the same keys as wp_update_theme_mod; for `foo[bar]` only that entry is removed (on Astra, astra-settings[<name>] removes that key of Astra\'s option, so Astra uses its default, and the same for GeneratePress\'s generate_settings[<name>] and generate_spacing_settings[<name>], after which GeneratePress rebuilds the CSS it caches). With `include_unregistered: true`, a name that is no Customizer setting is removed from the stored theme mods as it is, as `wp theme mod remove` does, instead of refused. Every key is checked before anything is removed. Returns { key, deleted, previous, value } for `key`, and { removed: [{ key, deleted, previous, value, customizer }], deleted } for `keys`: `deleted` is false when nothing was stored (nothing is written), `value` is what the theme now reads, and `customizer` is false for a name removed as it is. If a plugin stops the write and a mod is still stored, the call is an error naming it (mods removed before it in the same call stay removed).';
    }

    public function get_match_phrases(): string {
        return 'delete theme color, remove theme color, reset theme color, delete background color, remove background color, reset background color, delete background image, remove background image, reset background image, delete header image, remove header image, reset header image';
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
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'key'                  => array(
                    'type'        => 'string',
                    'description' => 'Customizer setting id of the theme mod to reset to its default.',
                ),
                'keys'                 => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'string' ),
                    'description' => 'Several Customizer setting ids to reset in one call, instead of key (at most 50).',
                ),
                'include_unregistered' => array(
                    'type'        => 'boolean',
                    'description' => 'Remove a name that is no Customizer setting from the stored theme mods as it is, instead of refusing it (default false).',
                ),
            ),
        );
    }

    public function execute( array $arguments ) {
        $many = array_key_exists( 'keys', $arguments );
        if ( $many === array_key_exists( 'key', $arguments ) ) {
            throw new \InvalidArgumentException( $many ? 'Pass key for one theme mod or keys for several, not both.' : 'Missing required parameter: key (or keys, for several).' );
        }
        $keys   = $many ? self::keys_of( $arguments['keys'] ) : array( Customizer_Settings::parse_key( $arguments['key'] ) );
        $raw_ok = isset( $arguments['include_unregistered'] ) && rest_sanitize_boolean( $arguments['include_unregistered'] );

        foreach ( $keys as $key ) {
            $denied = Customizer_Settings::denied_refusal( $key );
            if ( null !== $denied ) {
                throw $denied;
            }
        }
        Customizer_Settings::assert_can_customize();

        $stylesheet = get_option( 'stylesheet' );
        $removed    = Customizer_Settings::with_manager(
            static function ( object $manager ) use ( $keys, $raw_ok, $stylesheet ): array {
                $targets  = array();
                $advanced = Flatsome_Advanced_Options::settings();
                foreach ( $keys as $key ) {
                    $by_name         = ( $raw_ok || isset( $advanced[ $key ] ) ) && ! self::is_registered( $manager, $key );
                    $targets[ $key ] = $by_name ? null : Customizer_Settings::resolve_writable_setting( $manager, $key );
                }
                return Theme_Mods_Lock::hold(
                    'wp_delete_theme_mod',
                    $stylesheet,
                    static function ( callable $before_write ) use ( $targets, $advanced ): array {
                        $removed = array();
                        foreach ( $targets as $key => $setting ) {
                            $before_write();
                            if ( null !== $setting ) {
                                $removed[] = self::remove_setting( $setting );
                                continue;
                            }
                            $removed[] = self::remove_stored( (string) $key, $advanced[ $key ] ?? null );
                        }
                        return $removed;
                    }
                );
            }
        );

        if ( $many ) {
            return array(
                'removed' => $removed,
                'deleted' => in_array( true, array_column( $removed, 'deleted' ), true ),
            );
        }
        unset( $removed[0]['customizer'] );
        return $removed[0];
    }

    private static function keys_of( $raw ): array {
        if ( ! is_array( $raw ) || array() === $raw ) {
            throw new \InvalidArgumentException( 'keys must be a non-empty list of theme mod names.' );
        }
        if ( count( $raw ) > self::MAX_KEYS ) {
            throw new \InvalidArgumentException( sprintf( 'keys lists %1$d theme mods; at most %2$d can be removed in one call.', count( $raw ), self::MAX_KEYS ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $keys = array();
        foreach ( array_values( $raw ) as $key ) {
            $keys[] = Customizer_Settings::parse_key( $key );
        }
        return $keys;
    }

    private static function is_registered( object $manager, string $key ): bool {
        if ( $manager->get_setting( $key ) ) {
            return true;
        }
        $manager->add_dynamic_settings( array( $key ) );
        return (bool) $manager->get_setting( $key );
    }

    private static function remove_setting( object $setting ): array {
        $previous = Customizer_Settings::effective_value( $setting );
        if ( ! Customizer_Settings::is_stored( $setting ) ) {
            return array(
                'key'        => (string) $setting->id,
                'deleted'    => false,
                'previous'   => $previous,
                'value'      => $previous,
                'customizer' => true,
            );
        }

        $data   = $setting->id_data();
        $option = Theme_Options::accepts( $setting );
        if ( $option ) {
            $root = get_option( $data['base'] );
            self::unset_path( $root, $data['keys'] );
            update_option( $data['base'], $root );
        } elseif ( empty( $data['keys'] ) ) {
            remove_theme_mod( $data['base'] );
        } else {
            $mods = get_theme_mods();
            $root = $mods[ $data['base'] ];
            self::unset_path( $root, $data['keys'] );
            set_theme_mod( $data['base'], $root );
        }
        self::require_gone( (string) $setting->id, (string) $data['base'], (array) $data['keys'], $option );
        if ( $option && GeneratePress_Options::owns( (string) $setting->id ) ) {
            GeneratePress_Options::rebuild_css();
        }

        return array(
            'key'        => (string) $setting->id,
            'deleted'    => true,
            'previous'   => $previous,
            'value'      => Customizer_Settings::effective_value( $setting ),
            'customizer' => true,
        );
    }

    private static function remove_stored( string $name, ?array $advanced ): array {
        $default  = $advanced['default'] ?? false;
        $mods     = get_theme_mods();
        $stored   = is_array( $mods ) && array_key_exists( $name, $mods );
        $previous = get_theme_mod( $name, $default );
        if ( $stored ) {
            try {
                remove_theme_mod( $name );
            } finally {
                if ( null !== $advanced ) {
                    Flatsome_Advanced_Options::refresh_permalinks();
                }
            }
            self::require_gone( $name, $name, array() );
        }
        return array(
            'key'        => $name,
            'deleted'    => $stored,
            'previous'   => $stored && Credential_Names::is_secret( $name ) ? Nested_Secrets::MASK : $previous,
            'value'      => $stored ? get_theme_mod( $name, $default ) : $previous,
            'customizer' => false,
        );
    }

    private static function stopped( string $key ): \Exception {
        return \Easy_MCP_AI\Tools\Delete_Outcome::refusal( 'WordPress did not remove theme mod %s: it is still stored. A plugin or theme on this site stopped the write.', array( $key ) );
    }

    private static function require_gone( string $key, string $base, array $keys, bool $option = false ): void {
        if ( $option ) {
            $row  = \Easy_MCP_AI\Tools\Delete_Outcome::stored_option( $base );
            $node = null === $row ? null : array( $base => $row[1] );
        } else {
            $node = \Easy_MCP_AI\Tools\Delete_Outcome::stored_theme_mods();
        }
        if ( null === $node ) {
            throw \Easy_MCP_AI\Tools\Delete_Outcome::refusal( 'WordPress answered that theme mod %s was removed, but a database error stopped it being read back, so whether it was removed is not known.', array( $key ) );
        }
        foreach ( array_merge( array( $base ), $keys ) as $part ) {
            if ( ! is_array( $node ) || ! array_key_exists( $part, $node ) ) {
                return;
            }
            $node = $node[ $part ];
        }
        throw self::stopped( $key );
    }

    private static function unset_path( array &$root, array $keys ): void {
        $last = array_pop( $keys );
        $node = &$root;
        foreach ( $keys as $k ) {
            $node = &$node[ $k ];
        }
        unset( $node[ $last ] );
    }
}
