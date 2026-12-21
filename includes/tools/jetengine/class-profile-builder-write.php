<?php
namespace Easy_MCP_AI\Tools\JetEngine;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Profile_Builder_Write extends Base_Tool {

    use JetEngine_Tool;

    const LOCK = 'easy_mcp_ai_jetengine_profile_builder_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    const UNKNOWN_CHOICES = '%1$s: JetEngine offers no %2$s %3$s here. Nothing was changed.';

    abstract protected function plan( array $stored, array $arguments ): array;

    abstract protected function reply( array $plan, array $before, array $after, bool $updated ): array;

    public function get_required_capability() {
        return 'manage_options';
    }

    public function precheck( array $arguments ): void {
        self::require_profile_builder();
        $this->plan( Profile_Builder::stored(), $arguments );
    }

    public function execute( array $arguments ) {
        self::require_profile_builder();
        $lock = Option_Lock::acquire_waiting( self::LOCK, self::LOCK_TTL, self::LOCK_WAIT, $this->get_name() );
        try {
            $before = Profile_Builder::stored();
            $plan   = $this->plan( $before, $arguments );
            if ( self::canonical( $plan['settings'] ) === self::canonical( $before ) ) {
                return $this->reply( $plan, $before, $before, false );
            }
            Profile_Builder::save( $plan['settings'] );
            $after = Profile_Builder::stored();
            self::confirm( $plan['expect'], $after );
            return $this->reply( $plan, $before, $after, true );
        } finally {
            Option_Lock::release( self::LOCK, $lock );
        }
    }

    private static function confirm( array $expect, array $after ): void {
        $missing = array();
        foreach ( $expect as $path => $value ) {
            $now = $after;
            foreach ( explode( '.', (string) $path ) as $part ) {
                $now = is_array( $now ) && array_key_exists( $part, $now ) ? $now[ $part ] : null;
            }
            if ( self::canonical( $now ) !== self::canonical( $value ) ) {
                $missing[] = $path;
            }
        }
        if ( array() !== $missing ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'JetEngine answered that it saved, but %s reads back otherwise.%s', implode( ', ', $missing ), Post_Type_Tool_Hint::may_reach( 'wp_jetengine_get_profile_builder' ) ? ' Read the settings again with wp_jetengine_get_profile_builder.' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    protected static function canonical( $value ) {
        if ( is_array( $value ) ) {
            unset( $value['collapsed'] );
            return array_map( array( self::class, 'canonical' ), $value );
        }
        if ( 'true' === $value || 'false' === $value ) {
            return 'true' === $value;
        }
        return is_int( $value ) || is_float( $value ) ? (string) $value : $value;
    }

    protected static function new_id( array $taken ): int {
        $free = array_values( array_diff( range( 1000, 9999 ), array_map( 'intval', $taken ) ) );
        if ( array() === $free ) {
            throw Detailed_Runtime_Error::fitted( 'Every id JetEngine gives an item, 1000 to 9999, is taken. Nothing was changed.' );
        }
        return $free[ array_rand( $free ) ];
    }

    protected static function template_value( $value, string $name ) {
        if ( ! is_int( $value ) || $value < 0 ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%s must be a template\'s post ID, or 0 for none. Nothing was changed.', $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 0 === $value ) {
            return '';
        }
        $types = Profile_Builder::template_types();
        $post  = \get_post( $value );
        if ( ! is_object( $post ) || ! isset( $types[ $post->post_type ?? '' ] ) || 'publish' !== ( $post->post_status ?? '' ) ) {
            throw new Detailed_Tool_Error(
                sprintf( '%s: %d is not a published template JetEngine offers. Nothing was changed.', $name, $value ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                sprintf( 'JetEngine offers published posts of these types: %s.', implode( ', ', array_keys( $types ) ) )
            );
        }
        return array( (string) $value );
    }

    protected static function choices_value( $value, string $name, array $offered, string $kind ): array {
        if ( ! is_array( $value ) || ( array() !== $value && array_keys( $value ) !== range( 0, count( $value ) - 1 ) ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%s must be a list. Nothing was changed.', $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $unknown = array();
        $list    = array();
        foreach ( $value as $item ) {
            if ( ! is_string( $item ) || ! isset( $offered[ $item ] ) ) {
                $unknown[] = is_string( $item ) ? '"' . $item . '"' : (string) \wp_json_encode( $item );
            } elseif ( ! in_array( $item, $list, true ) ) {
                $list[] = $item;
            }
        }
        if ( array() !== $unknown ) {
            $parts = array( $name, $kind, implode( ', ', $unknown ) );
            $whole = vsprintf( self::UNKNOWN_CHOICES, $parts );
            throw new Detailed_Tool_Error(
                Refusal_Text::fit( self::UNKNOWN_CHOICES, $parts, 2 ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                ( Refusal_Text::fits( $whole ) ? '' : $whole . ' ' ) . sprintf( 'JetEngine offers: %s.', implode( ', ', array_keys( $offered ) ) )
            );
        }
        return $list;
    }

    protected static function enum_value( $value, string $name, array $allowed ): string {
        if ( ! is_string( $value ) || ! in_array( $value, $allowed, true ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%1$s must be one of %2$s, not %3$s. Nothing was changed.', $name, implode( ', ', $allowed ), (string) \wp_json_encode( $value ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $value;
    }

    protected static function text_value( $value, string $name ): string {
        if ( ! is_string( $value ) ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%s must be text. Nothing was changed.', $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $value;
    }

    protected static function saved_text( $value, string $name ): string {
        $text = self::text_value( $value, $name );
        if ( 'true' === $text || 'false' === $text ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( '%1$s: JetEngine\'s save stores the text "%2$s" as a boolean, so it cannot be saved as text. Nothing was changed.', $name, $text ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $text;
    }
}
