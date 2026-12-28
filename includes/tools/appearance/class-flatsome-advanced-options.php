<?php
namespace Easy_MCP_AI\Tools\Appearance;

use Easy_MCP_AI\Compat\Added_Hooks;
use Easy_MCP_AI\Credential_Names;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\Tools\Delete_Outcome;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Flatsome_Advanced_Options {

    const TEMPLATE = 'flatsome';

    const FILE = 'inc/admin/advanced/index.php';

    const TYPES = array( 'checkbox', 'select', 'text', 'textarea', 'upload', 'color', 'multicheck' );

    const MAX_CHOICES = 100;

    const SCREEN = 'Flatsome → Advanced';

    const SECRET       = '"%1$s" holds a key that gives access, so it is not changed here. Set it on the site, in %2$s → %3$s. Nothing was changed.';
    const NO_DRAFT     = '"%1$s" is set on the %2$s screen, which has no draft to review: send it with publish: true (the default) to change it live. Nothing was changed.';
    const NEEDS_HTML   = '"value" for "%1$s" holds HTML or script that WordPress keeps only from an account with the unfiltered_html capability, which yours does not have. Nothing was changed.';
    const NOT_A_SWITCH = '"%1$s" is a switch: "value" must be true or false. Nothing was changed.';
    const NOT_TEXT     = '"%1$s" stores text: "value" must be a string. Nothing was changed.';
    const NOT_A_COLOR  = '"%1$s" stores a colour: "value" must be a hex colour such as #446084, or an empty string for none. Nothing was changed.';
    const NOT_A_URL    = '"%1$s" stores the address of an image: "value" must be a full http or https URL, or an empty string for none. Nothing was changed.';
    const NOT_A_CHOICE = '"value" is not one of the choices of "%1$s", listed below. Nothing was changed.';
    const NOT_A_LIST   = '"%1$s" stores a list: "value" must be a list of the choices listed below. Nothing was changed.';
    const NOT_STORED   = 'WordPress did not store "%s" as sent. A plugin or theme on this site may have stopped the write. Read what it holds now before trying again.';
    const UNREAD       = 'Whether "%s" changed is not known: Flatsome saved it, but a database error stopped it being read back. Read it before trying again.';

    public static function settings(): array {
        return array_filter(
            self::definitions(),
            static function ( array $setting ): bool {
                return ! Credential_Names::is_secret( $setting['key'] );
            }
        );
    }

    public static function find( string $key ): ?array {
        $setting = self::definitions()[ $key ] ?? null;
        if ( null !== $setting && Credential_Names::is_secret( $key ) ) {
            throw new Detailed_Tool_Error( sprintf( self::SECRET, $key, self::SCREEN, $setting['section'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $setting;
    }

    public static function no_draft_refusal( string $key ): ?Detailed_Tool_Error {
        return null === self::find( $key ) ? null : new Detailed_Tool_Error( sprintf( self::NO_DRAFT, $key, self::SCREEN ) );
    }

    public static function html_refusal( string $key, $value ): ?Detailed_Tool_Error {
        if ( ! is_string( $value ) || current_user_can( 'unfiltered_html' ) || self::unescaped( wp_kses_post( $value ) ) === self::unescaped( $value ) ) {
            return null;
        }
        return new Detailed_Tool_Error( sprintf( self::NEEDS_HTML, $key ) );
    }

    public static function describe( string $search, array $listed ): array {
        $rows = array();
        foreach ( array_diff_key( self::settings(), array_flip( $listed ) ) as $key => $setting ) {
            if ( '' !== $search && ! Customizer_Settings::matches( $search, $key, $setting['label'], $setting['description'] ) ) {
                continue;
            }
            $row = array(
                'key'          => $key,
                'default'      => $setting['default'],
                'label'        => $setting['label'],
                'control_type' => $setting['type'],
                'screen'       => self::SCREEN . ' → ' . $setting['section'],
            );
            if ( '' !== $setting['description'] ) {
                $row['description'] = $setting['description'];
            }
            if ( array() !== $setting['choices'] ) {
                $row['choices'] = (object) array_slice( $setting['choices'], 0, self::MAX_CHOICES, true );
                if ( count( $setting['choices'] ) > self::MAX_CHOICES ) {
                    $row['choices_total'] = count( $setting['choices'] );
                }
            }
            $rows[] = $row;
        }
        return $rows;
    }

    public static function update( array $setting, $value ): array {
        $wanted     = self::to_store( $setting, $value );
        $stylesheet = get_option( 'stylesheet' );
        return Theme_Mods_Lock::hold(
            'wp_update_theme_mod',
            $stylesheet,
            static function ( callable $before_write ) use ( $setting, $wanted ): array {
                $key      = $setting['key'];
                $before   = get_theme_mods()[ $key ] ?? null;
                $previous = get_theme_mod( $key, $setting['default'] );
                $changed  = ! self::holds( $before, $wanted );
                $after    = $before;
                $failure  = null;
                if ( $changed ) {
                    $before_write();
                    $failure = self::save( $key, $wanted );
                    self::refresh_permalinks();
                    $mods = Delete_Outcome::stored_theme_mods();
                    if ( null === $mods ) {
                        throw Delete_Outcome::refusal( self::UNREAD, array( $key ) );
                    }
                    $after = $mods[ $key ] ?? null;
                    if ( ! self::holds( $after, $wanted ) && in_array( $after, array( $before, null, false ), true ) ) {
                        throw null === $failure ? Delete_Outcome::refusal( self::NOT_STORED, array( $key ) ) : $failure;
                    }
                }
                $result = array(
                    'published' => true,
                    'changed'   => $changed,
                    'key'       => $key,
                    'previous'  => $previous,
                    'value'     => get_theme_mod( $key, $setting['default'] ),
                    'stored'    => $after,
                );
                if ( null !== $failure ) {
                    $result['warning'] = 'The value was saved, but code on this site failed after the save: ' . $failure->getMessage();
                }
                return $result;
            }
        );
    }

    public static function refresh_permalinks(): void {
        delete_option( 'rewrite_rules' );
    }

    private static function save( string $key, $wanted ): ?\Throwable {
        unset( $GLOBALS['smof_data'][ $key ] );
        try {
            of_save_options( array( $key => $wanted ) );
        } catch ( \Throwable $e ) {
            return $e;
        }
        return null;
    }

    private static function holds( $stored, $wanted ): bool {
        if ( is_array( $wanted ) ) {
            return is_array( $stored ) && $stored == $wanted; // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- the same roles, in any order, "1" or 1.
        }
        return false !== $stored && is_scalar( $stored ) && (string) $stored === $wanted;
    }

    private static function to_store( array $setting, $value ) {
        $key = $setting['key'];
        if ( 'checkbox' === $setting['type'] ) {
            if ( ! rest_is_boolean( $value ) ) {
                throw new Detailed_Tool_Error( sprintf( self::NOT_A_SWITCH, $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return rest_sanitize_boolean( $value ) ? '1' : '0';
        }
        if ( 'multicheck' === $setting['type'] ) {
            return self::choices_to_store( $setting, $value );
        }
        if ( is_int( $value ) || is_float( $value ) ) {
            $value = (string) $value;
        }
        if ( 'select' === $setting['type'] ) {
            if ( ! is_string( $value ) || ! isset( $setting['choices'][ $value ] ) ) {
                throw self::choice_refusal( self::NOT_A_CHOICE, $setting );
            }
            return $value;
        }
        if ( ! is_string( $value ) ) {
            throw new Detailed_Tool_Error( sprintf( self::NOT_TEXT, $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 'color' === $setting['type'] ) {
            if ( '' !== $value && ! sanitize_hex_color( $value ) ) {
                throw new Detailed_Tool_Error( sprintf( self::NOT_A_COLOR, $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        } elseif ( 'upload' === $setting['type'] ) {
            if ( '' !== $value && ( 1 !== preg_match( '#^https?://#i', $value ) || esc_url_raw( $value, array( 'http', 'https' ) ) !== $value ) ) {
                throw new Detailed_Tool_Error( sprintf( self::NOT_A_URL, $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        } else {
            $refusal = self::html_refusal( $key, $value );
            if ( null !== $refusal ) {
                throw $refusal;
            }
        }
        return $value;
    }

    private static function choices_to_store( array $setting, $value ): array {
        if ( is_string( $value ) ) {
            $value = json_decode( $value, true );
        }
        if ( ! is_array( $value ) ) {
            throw self::choice_refusal( self::NOT_A_LIST, $setting );
        }
        $stored_form = array_values( $value ) !== $value;
        $ticked      = array();
        foreach ( $value as $index => $entry ) {
            $choice = $stored_form ? (string) $index : $entry;
            if ( ! is_string( $choice ) || ! isset( $setting['choices'][ $choice ] ) ) {
                throw self::choice_refusal( self::NOT_A_CHOICE, $setting );
            }
            if ( $stored_form && ! rest_is_boolean( $entry ) ) {
                throw self::choice_refusal( self::NOT_A_LIST, $setting );
            }
            if ( ! $stored_form || rest_sanitize_boolean( $entry ) ) {
                $ticked[ $choice ] = '1';
            }
        }
        return $ticked;
    }

    private static function choice_refusal( string $format, array $setting ): Detailed_Tool_Error {
        $lines = array();
        foreach ( array_slice( $setting['choices'], 0, self::MAX_CHOICES, true ) as $choice => $label ) {
            $lines[] = sprintf( '"%1$s": %2$s', $choice, $label );
        }
        $more = count( $setting['choices'] ) - count( $lines );
        if ( $more > 0 ) {
            $lines[] = sprintf( '… and %d more', $more );
        }
        return new Detailed_Tool_Error( sprintf( $format, $setting['key'] ), "Choices:\n" . implode( "\n", $lines ) );
    }

    private static function unescaped( string $text ): string {
        return str_replace( array( '&gt;', '&amp;' ), array( '>', '&' ), $text );
    }

    private static function definitions(): array {
        if ( self::TEMPLATE !== get_template() || ! current_user_can( 'manage_options' ) || ! self::load() ) {
            return array();
        }
        of_options();
        $settings = array();
        $section  = '';
        foreach ( (array) ( $GLOBALS['of_options'] ?? array() ) as $definition ) {
            $type = $definition['type'] ?? '';
            if ( 'heading' === $type ) {
                $section = self::plain( $definition['name'] ?? '' );
            }
            $key = $definition['id'] ?? '';
            if ( ! is_string( $key ) || '' === $key || isset( $settings[ $key ] ) || ! in_array( $type, self::TYPES, true ) ) {
                continue;
            }
            $settings[ $key ] = array(
                'key'         => $key,
                'label'       => self::plain( $definition['name'] ?? '' ),
                'description' => self::plain( $definition['desc'] ?? '' ),
                'type'        => $type,
                'default'     => $definition['std'] ?? '',
                'choices'     => array_map( array( self::class, 'plain' ), (array) ( $definition['options'] ?? array() ) ),
                'section'     => $section,
            );
        }
        return $settings;
    }

    private static function plain( $text ): string {
        return is_scalar( $text ) ? wp_strip_all_tags( (string) $text ) : '';
    }

    private static function load(): bool {
        $dir = trailingslashit( (string) get_template_directory() );
        if ( ! function_exists( 'of_save_options' ) && ! class_exists( 'Options_Machine', false ) && ! defined( 'ADMIN_PATH' ) && is_readable( $dir . self::FILE ) ) {
            $added = array();
            ob_start();
            try {
                Added_Hooks::record(
                    static function () use ( $dir ): void {
                        require_once $dir . self::FILE;
                    },
                    $added
                );
            } finally {
                ob_end_clean();
                Added_Hooks::remove( $added );
            }
        }
        if ( ! function_exists( 'of_save_options' ) || ! function_exists( 'of_options' ) ) {
            return false;
        }
        $file = realpath( $dir . self::FILE );
        return false !== $file && 0 === strpos( (string) ( new \ReflectionFunction( 'of_save_options' ) )->getFileName(), trailingslashit( dirname( $file ) ) );
    }
}
