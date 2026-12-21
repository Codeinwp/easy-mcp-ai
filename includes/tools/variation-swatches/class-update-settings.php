<?php
namespace Easy_MCP_AI\Tools\Variation_Swatches;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Settings extends Base_Tool {

    use Swatches_Tool;

    public function get_name() {
        return 'wp_swatches_update_settings';
    }

    public function get_description() {
        return 'Changes Variation Swatches for WooCommerce\'s global settings through its settings page\'s own save. Send `settings`, an object of key => value with only what changes, e.g. { "default_to_button": false, "width": 40, "tick_color": "#ffffff" }' . ( Post_Type_Tool_Hint::may_describe( 'wp_swatches_get_settings' ) ? '; wp_swatches_get_settings lists the keys, their types, choices and bounds' : '' ) . '. A checkbox takes true or false, a choice one of its options, a number a whole number within its bounds and step, a colour a hex colour, text plain text without backslashes. Every value is checked first, and one refused value refuses the call: a key the page does not list, a value outside its options or bounds, or a Variation Swatches Pro setting. Returns { updated, changed: [{ key, before, after }], unchanged: [keys], settings, notes }: after and settings are read back; updated is false when every value sent was already so. Requires WooCommerce and Variation Swatches for WooCommerce, and the capability to manage options.';
    }

    public function get_required_capability() {
        return 'manage_options';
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
                'settings' => array(
                    'type'        => 'object',
                    'description' => 'Setting key => new value, e.g. {"default_to_button": false, "width": 40}.',
                ),
            ),
            'required'   => array( 'settings' ),
        );
    }

    public function describe( array $arguments ) {
        $keys = is_array( $arguments['settings'] ?? null ) ? array_map( 'strval', array_keys( $arguments['settings'] ) ) : array();
        return sprintf( 'Change Variation Swatches settings: %s', array() === $keys ? 'none' : implode( ', ', $keys ) );
    }

    public function precheck( array $arguments ): void {
        self::require_swatches();
        self::wanted( $arguments, Variation_Swatches::fields() );
        self::stored();
    }

    public function execute( array $arguments ) {
        self::require_swatches();
        $lock = Option_Lock::acquire_waiting( Update_Attribute::LOCK, Update_Attribute::LOCK_TTL, Update_Attribute::LOCK_WAIT, Update_Attribute::LOCK_HOLDER );
        try {
            $fields = Variation_Swatches::fields();
            $wanted = self::wanted( $arguments, $fields );
            $before = self::stored();
            $changes = array();
            foreach ( $wanted as $key => $value ) {
                if ( $value !== self::effective( $before, $fields, $key ) ) {
                    $changes[ $key ] = $value;
                }
            }
            if ( array() !== $changes ) {
                Variation_Swatches::save_settings( $changes, $fields );
            }
            return self::reply( $before, Variation_Swatches::stored_settings(), $fields, $wanted, $changes );
        } finally {
            Option_Lock::release( Update_Attribute::LOCK, $lock );
        }
    }

    private static function stored(): array {
        $stored = Variation_Swatches::stored_settings();
        if ( null === $stored ) {
            throw new \RuntimeException( sprintf( 'The stored settings (option %s) are not a list, and the plugin\'s save would replace them with an empty one. Nothing was changed; an administrator can save WooCommerce › Swatches Settings once to repair them.', Variation_Swatches::SETTINGS ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $stored;
    }

    private static function wanted( array $arguments, array $fields ): array {
        $sent = $arguments['settings'] ?? null;
        if ( ! is_array( $sent ) || array() === $sent ) {
            throw new \InvalidArgumentException( 'settings must be an object of at least one setting key => value. Nothing was changed.' );
        }
        $wanted   = array();
        $problems = array();
        foreach ( $sent as $key => $value ) {
            $key = (string) $key;
            if ( ! isset( $fields[ $key ] ) ) {
                $problems[] = sprintf( '"%s" is not a setting of the plugin\'s page', $key );
                continue;
            }
            $problem = self::problem( $fields[ $key ], $value );
            if ( null !== $problem ) {
                $problems[] = $key . ' ' . $problem;
                continue;
            }
            $wanted[ $key ] = self::posted( $fields[ $key ]['type'], $value );
        }
        if ( array() !== $problems ) {
            $message = 'Nothing was changed: ' . implode( '; ', $problems ) . '.';
            $details = implode( "\n", $problems ) . "\nSettings: " . implode( ', ', array_keys( $fields ) ) . '.';
            throw new Detailed_Tool_Error( strlen( $message ) <= Detailed_Tool_Error::MAX_MESSAGE ? $message : sprintf( 'Nothing was changed: %d of the settings sent are refused; the details name them.', count( $problems ) ), $details ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $wanted;
    }

    private static function problem( array $field, $value ): ?string {
        if ( $field['pro_only'] ) {
            return 'is a Variation Swatches Pro setting, which the free plugin does not use';
        }
        $sent = (string) \wp_json_encode( $value );
        switch ( $field['type'] ) {
            case 'checkbox':
                return is_bool( $value ) ? null : sprintf( 'must be true or false, not %s', $sent );
            case 'radio':
            case 'select':
                return ( is_string( $value ) || is_int( $value ) ) && array_key_exists( (string) $value, $field['options'] ) ? null : sprintf( 'must be one of %s, not %s', implode( ', ', array_keys( $field['options'] ) ), $sent );
            case 'number':
                return self::number_problem( $field, $value );
            case 'color':
                return Variation_Swatches::is_hex_color( $value ) ? null : sprintf( 'must be a hex colour such as #ffffff, not %s', $sent );
            case 'text':
                return is_string( $value ) && \sanitize_text_field( $value ) === $value && false === strpos( $value, '\\' ) ? null : sprintf( 'must be plain text on one line, without tags, backslashes or spaces at the ends, not %s', $sent );
        }
        return sprintf( 'is a %s setting, which this tool cannot write', $field['type'] );
    }

    private static function number_problem( array $field, $value ): ?string {
        if ( ! is_int( $value ) && ! ( is_float( $value ) && floor( $value ) === $value ) ) {
            return sprintf( 'must be a whole number, not %s', (string) \wp_json_encode( $value ) );
        }
        $number = (int) $value;
        $range  = sprintf( '%s to %s', null === $field['min'] ? 'any' : (string) $field['min'], null === $field['max'] ? 'any' : (string) $field['max'] );
        if ( ( null !== $field['min'] && $number < $field['min'] ) || ( null !== $field['max'] && $number > $field['max'] ) ) {
            return sprintf( 'must be %s, not %d', $range, $number );
        }
        if ( null !== $field['step'] && $field['step'] > 0 && 0 !== ( $number - (int) $field['min'] ) % $field['step'] ) {
            return sprintf( 'must be %s in steps of %d, not %d', $range, $field['step'], $number );
        }
        return null;
    }

    private static function posted( string $type, $value ): string {
        if ( 'checkbox' === $type ) {
            return $value ? 'yes' : 'no';
        }
        return is_float( $value ) ? (string) (int) $value : (string) $value;
    }

    private static function effective( array $stored, array $fields, string $key ): ?string {
        $value = Variation_Swatches::setting( $stored, $key, $fields[ $key ]['default'] );
        if ( 'checkbox' === $fields[ $key ]['type'] ) {
            return Variation_Swatches::is_on( $value ) ? 'yes' : 'no';
        }
        return is_scalar( $value ) ? (string) $value : null;
    }

    private static function reply( array $before, ?array $after, array $fields, array $wanted, array $changes ): array {
        $after     = is_array( $after ) ? $after : array();
        $changed   = array();
        $unchanged = array();
        $settings  = array();
        $missing   = array();
        foreach ( $wanted as $key => $value ) {
            $now              = self::effective( $after, $fields, $key );
            $type             = $fields[ $key ]['type'];
            $settings[ $key ] = Get_Settings::value_of( $type, $now );
            if ( $now !== $value ) {
                $missing[] = sprintf( '%s reads %s', $key, (string) \wp_json_encode( $settings[ $key ] ) );
            } elseif ( isset( $changes[ $key ] ) ) {
                $changed[] = array(
                    'key'    => $key,
                    'before' => Get_Settings::value_of( $type, self::effective( $before, $fields, $key ) ),
                    'after'  => $settings[ $key ],
                );
            } else {
                $unchanged[] = $key;
            }
        }
        if ( array() !== $missing ) {
            throw new \RuntimeException( sprintf( 'The plugin\'s save ran, but %s.', implode( '; ', $missing ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $notes = array();
        if ( array() !== $changes && \wp_using_ext_object_cache() ) {
            $notes[] = 'The plugin clears its cached settings for the store\'s default language and currency; pages in another language or currency may show the old settings until the site\'s object cache is flushed, as after a save in wp-admin.';
        }
        return array(
            'updated'   => array() !== $changed,
            'changed'   => $changed,
            'unchanged' => $unchanged,
            'settings'  => $settings,
            'notes'     => $notes,
            'message'   => array() === $changed ? 'Nothing was changed: every setting sent was already so.' : 'Saved. Product pages show it on their next load.',
        );
    }
}
