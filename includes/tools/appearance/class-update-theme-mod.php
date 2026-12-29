<?php
namespace Easy_MCP_AI\Tools\Appearance;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Theme_Mod extends Base_Tool {

    const NOT_A_VALUE = '"value" must be a string, number, boolean, object or list; null is not accepted. Use wp_delete_theme_mod to go back to the default.';

    public function get_name() {
        return 'wp_update_theme_mod';
    }

    public function get_description() {
        return 'Changes one theme mod of the active theme, as publishing it in Appearance → Customize does: the setting\'s own validation and sanitizing run. `key` must be a Customizer setting the theme or a plugin registers (wp_get_theme_mods with include_editable: true lists them, with defaults and choices). On Astra and GeneratePress, the theme\'s own settings are accepted too: keys of its options, sent as astra-settings[<name>], or generate_settings[<name>] and generate_spacing_settings[<name>] (for example generate_settings[container_width]); include_editable with search lists them. On Flatsome, the options of its Advanced screen are accepted too; those only that screen has have no draft, so publish: false is refused. Send `value` in the shape the setting stores (see its default): an object or list when the default is one (it replaces the stored value whole), otherwise a string, number or boolean. Refused, with nothing written: unknown keys, site options, menu locations, custom_css_post_id, Additional CSS (use wp_update_custom_css), values of another shape and values the setting rejects. Live: { published: true, changed, key, previous, value, stored, warning?, also_changed? } — `changed` is whether the setting\'s own theme mod changed: false when the value, as the setting sanitizes it, was already stored. Not live: { published: false, staged: true, key, value, checked, preview_url, share_url, message, reason?, also_changed? } — with publish: false, or when this site stops the Customizer outside its own screen or the setting stores nothing for a changed value (`reason`), the change waits in the Customizer draft for a person to publish at preview_url (login required); share_url shows it on the site to anyone with the link, until it is published. `also_changed` lists the options and theme mods the theme\'s or a plugin\'s save code changed during the call besides this one (names and actions only); it is absent when there were none.';
    }

    public function get_covers(): string {
        return 'Customizer, theme colors, background color, background image, header image';
    }

    public function get_match_phrases(): string {
        return 'theme header image';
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
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'key'     => array(
                    'type'        => 'string',
                    'description' => 'Customizer setting id of the theme mod to change; on Astra also astra-settings[<name>], on GeneratePress generate_settings[<name>] and generate_spacing_settings[<name>], on Flatsome also the options of its Advanced screen.',
                ),
                'value'   => array(
                    'description' => 'New value, in the shape the setting stores (see its default): an object or list when the default is one, otherwise a string, number or boolean.',
                    'oneOf'       => array(
                        array( 'type' => 'string' ),
                        array( 'type' => 'number' ),
                        array( 'type' => 'boolean' ),
                        array( 'type' => 'object' ),
                        array(
                            'type'  => 'array',
                            'items' => new \stdClass(),
                        ),
                    ),
                ),
                'publish' => array(
                    'type'        => 'boolean',
                    'description' => 'Make the change live (default true). false stages it in the Customizer draft for a person to review and publish; refused for an option only Flatsome\'s Advanced screen has.',
                ),
            ),
            'required'   => array( 'key', 'value' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'key' ) );
        if ( ! array_key_exists( 'value', $arguments ) ) {
            throw new \InvalidArgumentException( 'Missing required parameter: value' );
        }

        $key   = Customizer_Settings::parse_key( $arguments['key'] );
        $value = $arguments['value'];
        if ( ! is_scalar( $value ) && ! is_array( $value ) ) {
            throw new \InvalidArgumentException( self::NOT_A_VALUE );
        }

        $publish = ! array_key_exists( 'publish', $arguments ) || rest_sanitize_boolean( $arguments['publish'] );

        $denied = Customizer_Settings::denied_refusal( $key );
        if ( null !== $denied ) {
            throw $denied;
        }
        Customizer_Settings::assert_can_customize();
        $advanced = $publish ? Flatsome_Advanced_Options::find( $key ) : null;
        if ( null !== $advanced ) {
            $watch = Customizer_Side_Changes::watch();
            try {
                $result = Flatsome_Advanced_Options::update( $advanced, $value );
            } finally {
                $watch->stop();
            }
            return $watch->add_to( $result, array( $key ), array( 'rewrite_rules' ) );
        }
        if ( ! Customizer_Settings::is_customizer_available() || ! Customizer_Changeset::is_available() ) {
            throw new \RuntimeException( Customizer_Settings::NO_CUSTOMIZER );
        }

        $watch = Customizer_Side_Changes::watch();
        try {
            $result = self::publish_or_stage( $key, $value, $publish );
        } finally {
            $watch->stop();
        }
        $own = self::own_change( (string) $result['key'] );
        return $watch->add_to( $result, $own['mods'], $own['options'] );
    }

    private const WRITTEN_WITH = array(
        'custom_logo'       => array(
            'mods'    => array(),
            'options' => array( 'site_logo' ),
        ),
        'header_image'      => array(
            'mods'    => array( 'header_image_data' ),
            'options' => array(),
        ),
        'header_image_data' => array(
            'mods'    => array( 'header_image' ),
            'options' => array(),
        ),
    );

    private static function own_change( string $key ): array {
        if ( Theme_Options::owns( $key ) ) {
            return array(
                'mods'    => array(),
                'options' => array( Customizer_Settings::base_of( $key ) ),
            );
        }
        $mod  = Customizer_Settings::base_of( $key );
        $with = self::WRITTEN_WITH[ $mod ] ?? array(
            'mods'    => array(),
            'options' => array(),
        );
        return array(
            'mods'    => array_merge( array( $mod ), $with['mods'] ),
            'options' => $with['options'],
        );
    }

    private static function publish_or_stage( string $key, $value, bool $publish ): array {
        $entered = false;
        $checked = null;
        $unknown = false;
        try {
            return Customizer_Settings::with_manager(
                static function ( $manager ) use ( $key, &$value, $publish, &$entered, &$checked, &$unknown ) {
                    $entered = true;
                    $setting = Customizer_Settings::resolve_writable_setting( $manager, $key );
                    $value = Theme_Mod_Value::conform( (string) $setting->id, $setting->default, $value );
                    Customizer_Settings::validate_value( $manager, $setting, $value );
                    $refusal = $publish || null === Flatsome_Advanced_Options::find( $key ) ? null : Flatsome_Advanced_Options::html_refusal( $key, $value );
                    if ( null !== $refusal ) {
                        throw $refusal;
                    }
                    $checked = $setting;

                    return $publish
                        ? self::publish( $manager, $setting, $value, $unknown )
                        : self::staged( (string) $setting->id, $value, true, null );
                }
            );
        } catch ( \Throwable $e ) {
            if ( $unknown || ( $entered && null === $checked ) ) {
                throw $e;
            }
            if ( null !== Flatsome_Advanced_Options::find( $key ) ) {
                throw $e;
            }
            return self::staged( null === $checked ? $key : (string) $checked->id, $value, null !== $checked, $e );
        }
    }

    private static function publish( object $manager, object $setting, $value, bool &$unknown ): array {
        $id         = (string) $setting->id;
        $previous   = Customizer_Settings::effective_value( $setting );
        $before     = Customizer_Settings::stored_value( $setting );
        $word       = self::header_word( $setting, $value );
        $header     = null === $word ? null : self::stored_header();
        $changeset  = Customizer_Changeset::create( $id, $value );
        $warnings   = array();
        $saved      = false;
        $failed     = false;
        $after      = null;
        $header_now = null;
        $read       = false;
        try {
            if ( ! Customizer_Settings::publish_changeset( $manager, $changeset, $setting, array( $id => $value ), $saved ) ) {
                throw new \RuntimeException( sprintf( 'WordPress did not save "%s" (the value was invalid after sanitizing, or the setting refused the write).', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        } catch ( \Throwable $e ) {
            $failed = true;
            Customizer_Changeset::discard( $changeset );
            try {
                $after      = Customizer_Settings::stored_value( $setting );
                $header_now = null === $word ? null : self::stored_header();
                $read       = true;
                $live       = null === $word
                    ? self::is_live( $setting, $value, $before, $after, $saved )
                    : self::is_live( $setting, $value, $header, $header_now, $saved, $word );
            } catch ( \Throwable $read ) {
                $unknown = true;
                throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error(
                    'Whether this change is live is unknown: publishing it failed, and reading it back failed too. Check with wp_get_theme_mods before trying again.',
                    sprintf( 'Publishing "%1$s" failed: %2$s Reading it back failed: %3$s', $id, $e->getMessage(), $read->getMessage() )
                );
            }
            if ( ! $live ) {
                throw $e;
            }
            $warnings[] = 'The value was saved, but code on this site failed after the save: ' . $e->getMessage();
        }

        $result = array(
            'published' => true,
            'changed'   => null,
            'key'       => $id,
            'previous'  => $previous,
            'value'     => null,
            'stored'    => null,
        );
        if ( ! $read ) {
            try {
                $after      = Customizer_Settings::stored_value( $setting );
                $header_now = null === $word ? null : self::stored_header();
            } catch ( \Throwable $e ) {
                $warnings[]        = 'The setting saved, but reading back what is stored failed, so it was not checked that the value is live: ' . $e->getMessage();
                $result['warning'] = implode( ' ', $warnings );
                return $result;
            }
        }

        if ( ! $failed && self::writes_its_own_theme_mod( $setting ) && ! self::checked_live( $setting, $value, $before, $after, $unknown ) ) {
            Customizer_Changeset::discard( $changeset );
            $where = Theme_Options::accepts( $setting ) ? 'the ' . $setting->id_data()['base'] . ' option' : 'the theme mod';
            throw new \RuntimeException( sprintf( 'WordPress did not store "%1$s": the setting saved, but %2$s still holds its previous value.', $id, $where ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! $failed && null !== $word && ! self::is_live( $setting, $value, $header, $header_now, true, $word ) ) {
            Customizer_Changeset::discard( $changeset );
            $removed = serialize( $after ) !== serialize( $before ) ? ' WordPress removed the header\'s image data, which this theme mod holds, all the same.' : '';
            throw new \RuntimeException( sprintf( 'WordPress did not store "%1$s": the setting saved, but the header_image theme mod does not hold "%2$s".%3$s', $id, $word, $removed ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        $result['stored'] = $after;
        $result['changed'] = $after !== $before || $header_now !== $header;
        try {
            $result['value'] = Customizer_Settings::effective_value( $setting );
        } catch ( \Throwable $e ) {
            $warnings[] = 'The value was saved, but reading it back failed: ' . $e->getMessage();
        }
        if ( ! empty( $warnings ) ) {
            $result['warning'] = implode( ' ', $warnings );
        }
        return $result;
    }

    private static function writes_its_own_theme_mod( object $setting ): bool {
        foreach ( array( 'update', 'set_root_value', '_update_theme_mod' ) as $method ) {
            if ( method_exists( $setting, $method ) && 'WP_Customize_Setting' !== ( new \ReflectionMethod( $setting, $method ) )->getDeclaringClass()->getName() ) {
                return false;
            }
        }
        return true;
    }

    private const HEADER_WORDS = array( 'remove-header', 'random-default-image', 'random-uploaded-image' );

    private static function header_word( object $setting, $value ): ?string {
        return $setting instanceof \WP_Customize_Header_Image_Setting && in_array( $value, self::HEADER_WORDS, true ) ? $value : null;
    }

    private static function stored_header() {
        $mods = get_theme_mods();
        return is_array( $mods ) && isset( $mods['header_image'] ) ? $mods['header_image'] : null;
    }

    private static function checked_live( object $setting, $value, $before, $after, bool &$unknown ): bool {
        try {
            return self::is_live( $setting, $value, $before, $after, true );
        } catch ( \Throwable $check ) {
            $unknown = true;
            throw new \Easy_MCP_AI\MCP\Detailed_Tool_Error(
                sprintf( 'Whether this change is live is unknown: it was published, but checking what was stored failed. Check what is stored%s before trying again.', \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_get_theme_mods' ) ? ' with wp_get_theme_mods' : '' ),
                sprintf( 'Checking "%1$s" failed: %2$s', (string) $setting->id, $check->getMessage() )
            );
        }
    }

    private static function is_live( object $setting, $value, $before, $after, bool $saved, ?string $word = null ): bool {
        if ( null === $after ) {
            return false;
        }
        if ( $after !== $before && ! ( null === $before && false === $after ) ) {
            return true;
        }
        if ( ! $saved ) {
            return false;
        }
        if ( null !== $word ) {
            return $word === $after;
        }
        $sanitized = $setting->sanitize( self::as_published( $value ) );
        if ( null === $sanitized || is_wp_error( $sanitized ) ) {
            throw new \RuntimeException( 'the setting\'s sanitizer returned no value for the value it had accepted.' );
        }
        return $sanitized === $after;
    }

    private static function as_published( $value ) {
        $json    = wp_json_encode( array( $value ), JSON_UNESCAPED_SLASHES );
        $decoded = is_string( $json ) ? json_decode( $json, true ) : null;
        return is_array( $decoded ) && array_key_exists( 0, $decoded ) ? $decoded[0] : $value;
    }

    private static function staged( string $key, $value, bool $checked, ?\Throwable $why ): array {
        $uuid   = Customizer_Changeset::stage( $key, $value );
        $result = array(
            'published'   => false,
            'staged'      => true,
            'key'         => $key,
            'value'       => $value,
            'checked'     => $checked,
            'preview_url' => Customizer_Changeset::preview_url( $uuid ),
            'share_url'   => Customizer_Changeset::share_url( $uuid ),
            'message'     => null === $why
                ? 'Staged in the Customizer, not published. Open preview_url to review and publish it, or call again with publish: true.'
                : 'Not published (see reason). The change is staged in the Customizer instead; an administrator can review and publish it at preview_url.',
        );
        if ( null !== $why ) {
            $result['reason'] = Customizer_Settings::cause_of( $why );
        }
        return $result;
    }
}
