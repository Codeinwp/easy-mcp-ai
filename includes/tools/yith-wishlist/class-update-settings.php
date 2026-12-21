<?php
namespace Easy_MCP_AI\Tools\Yith_Wishlist;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Wp_Die_Refusal;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Settings extends Base_Tool {

    use Yith_Wishlist_Tool;

    const LOCK = 'easy_mcp_ai_yithwishlist_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    const LOCK_HOLDER = 'YITH Wishlist settings';

    public function get_name() {
        return 'wp_yith_wishlist_update_settings';
    }

    public function get_description() {
        return 'Changes YITH WooCommerce Wishlist\'s settings through its panel\'s own save. Send `settings`, an object of key => value with only what changes, e.g. { "button_position": "summary", "add_to_wishlist_text": "Save for later", "enable_share": false }' . ( Post_Type_Tool_Hint::may_describe( 'wp_yith_wishlist_get_settings' ) ? '; wp_yith_wishlist_get_settings lists the keys, their types, choices and bounds' : '' ) . '. A checkbox takes true or false, a choice one of its options, a number a whole number within its bounds, a color a hex or rgb()/rgba() colour, colors an object of only the colours that change, an image the URL of an image or "", a page the ID of a published page, text plain text on one line. custom_css also needs the capability to edit CSS. Every value is checked first, and one refused value refuses the call. Returns { updated, changed: [{ key, before, after }], unchanged: [keys], settings, notes }: after and settings are read back, before is null for a setting that was not stored, and updated is false when every value sent was already stored. To set a network\'s icon or colours, turn its sharing on in an earlier call. Requires WooCommerce and YITH WooCommerce Wishlist, and the capability to manage options.';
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
                    'description' => 'Setting key => new value, e.g. {"button_position": "summary", "show_on_loop": true}.',
                ),
            ),
            'required'   => array( 'settings' ),
        );
    }

    public function describe( array $arguments ) {
        $keys = is_array( $arguments['settings'] ?? null ) ? array_map( 'strval', array_keys( $arguments['settings'] ) ) : array();
        return sprintf( 'Change YITH Wishlist settings: %s', array() === $keys ? 'none' : implode( ', ', $keys ) );
    }

    public function precheck( array $arguments ): void {
        self::require_wishlist();
        Yith_Wishlist::require_panel_access();
        self::wanted( $arguments, Yith_Wishlist::fields() );
    }

    public function execute( array $arguments ) {
        self::require_wishlist();
        Yith_Wishlist::require_panel_access();
        $lock = Option_Lock::acquire_waiting( self::LOCK, self::LOCK_TTL, self::LOCK_WAIT, self::LOCK_HOLDER );
        try {
            $fields  = Yith_Wishlist::fields();
            $wanted  = self::wanted( $arguments, $fields );
            $before  = array();
            $changes = array();
            foreach ( $wanted as $key => $value ) {
                $before[ $key ] = Yith_Wishlist::stored( $fields[ $key ]['option'] );
                $value          = is_array( $value ) ? array_merge( Get_Settings::value_of( $fields[ $key ], $before[ $key ] ), $value ) : $value;
                $wanted[ $key ] = $value;
                if ( null === $before[ $key ] || Get_Settings::value_of( $fields[ $key ], $before[ $key ] ) !== Get_Settings::value_of( $fields[ $key ], $value ) ) {
                    $changes[ $key ] = $value;
                }
            }
            if ( array() !== $changes ) {
                try {
                    Yith_Wishlist::save_settings( $changes, $fields );
                } catch ( \Exception $e ) {
                    throw self::stopped( $e, $fields, $changes );
                }
            }
            return self::reply( $before, $fields, $wanted, $changes );
        } finally {
            Option_Lock::release( self::LOCK, $lock );
        }
    }

    private static function wanted( array $arguments, array $fields ): array {
        $sent = $arguments['settings'] ?? null;
        if ( ! is_array( $sent ) || array() === $sent ) {
            throw new \InvalidArgumentException( 'settings must be an object of at least one setting key => value. Nothing was changed.' );
        }
        $wanted   = array();
        $problems = array();
        foreach ( $sent as $key => $value ) {
            $key     = (string) $key;
            $problem = isset( $fields[ $key ] ) ? self::problem( $fields[ $key ], $value ) : 'is not a setting the plugin\'s panel lists now';
            if ( null !== $problem ) {
                $problems[] = $key . ' ' . $problem;
                continue;
            }
            $wanted[ $key ] = self::posted( $fields[ $key ]['kind'], $value );
        }
        if ( array() !== $problems ) {
            $message = 'Nothing was changed: ' . implode( '; ', $problems ) . '.';
            $details = implode( "\n", $problems ) . "\nSettings: " . implode( ', ', array_keys( $fields ) ) . '.';
            throw new Detailed_Tool_Error( strlen( $message ) <= Detailed_Tool_Error::MAX_MESSAGE ? $message : sprintf( 'Nothing was changed: %d of the settings sent are refused; the details name them.', count( $problems ) ), $details ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $wanted;
    }

    private static function problem( array $field, $value ): ?string {
        $sent = (string) \wp_json_encode( $value );
        switch ( $field['kind'] ) {
            case 'checkbox':
                return is_bool( $value ) ? null : sprintf( 'must be true or false, not %s', $sent );
            case 'choice':
                return ( is_string( $value ) || is_int( $value ) ) && array_key_exists( (string) $value, $field['options'] ) ? null : sprintf( 'must be one of %s, not %s', implode( ', ', array_keys( $field['options'] ) ), $sent );
            case 'number':
                return self::number_problem( $field, $value );
            case 'color':
                return self::is_color( $value ) ? null : sprintf( 'must be a colour such as #ffffff or rgba(0,0,0,0.5), not %s', $sent );
            case 'colors':
                return self::colors_problem( $field, $value );
            case 'image':
                return '' === $value || ( is_string( $value ) && preg_match( '#^https?://[^\s"\'<>\\\\`]+\z#i', $value ) && \esc_url_raw( $value ) === $value ) ? null : sprintf( 'must be the URL of an image, or "" for none, not %s', $sent );
            case 'page':
                return self::is_published_page( $value ) ? null : sprintf( 'must be the ID of a published page, not %s', $sent );
            case 'text':
                return is_string( $value ) && \sanitize_text_field( $value ) === $value ? null : sprintf( 'must be plain text on one line, without tags or spaces at the ends, not %s', $sent );
            case 'textarea':
                return is_string( $value ) && ! preg_match( '#<[a-z!/?]#i', $value ) ? null : sprintf( 'must be text without tags, not %s', $sent );
            case 'css':
                return self::css_problem( $value );
        }
        return 'is a setting this tool cannot change';
    }

    private static function number_problem( array $field, $value ): ?string {
        if ( ! is_int( $value ) && ! ( is_float( $value ) && floor( $value ) === $value ) ) {
            return sprintf( 'must be a whole number, not %s', (string) \wp_json_encode( $value ) );
        }
        if ( ( null !== $field['min'] && $value < $field['min'] ) || ( null !== $field['max'] && $value > $field['max'] ) ) {
            return sprintf( 'must be %s to %s, not %s', null === $field['min'] ? 'any' : (string) $field['min'], null === $field['max'] ? 'any' : (string) $field['max'], (string) \wp_json_encode( $value ) );
        }
        return null;
    }

    private static function colors_problem( array $field, $value ): ?string {
        $names = implode( ', ', array_keys( $field['colors'] ) );
        if ( ! is_array( $value ) || array() === $value ) {
            return sprintf( 'must be an object of at least one of its colours (%s), not %s', $names, (string) \wp_json_encode( $value ) );
        }
        foreach ( $value as $name => $color ) {
            if ( ! isset( $field['colors'][ $name ] ) ) {
                return sprintf( 'has no colour "%s"; it has %s', (string) $name, $names );
            }
            if ( ! self::is_color( $color ) ) {
                return sprintf( '%s must be a colour such as #ffffff or rgba(0,0,0,0.5), not %s', (string) $name, (string) \wp_json_encode( $color ) );
            }
        }
        return null;
    }

    private static function is_color( $value ): bool {
        return is_string( $value ) && 1 === preg_match( '/^(?:#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})|rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(?:,\s*(?:0|1|0?\.\d{1,4}|1\.0{1,4})\s*)?\))\z/i', $value );
    }

    private static function is_published_page( $value ): bool {
        return is_int( $value ) && $value > 0 && 'page' === \get_post_type( $value ) && 'publish' === \get_post_status( $value );
    }

    private static function css_problem( $value ): ?string {
        if ( ! \current_user_can( 'edit_css' ) ) {
            return 'needs the capability to edit CSS, which your account does not have';
        }
        if ( ! is_string( $value ) ) {
            return 'must be text';
        }
        return 1 === preg_match( '#</?\w+#', $value ) ? 'must not contain markup' : null;
    }

    private static function posted( string $kind, $value ) {
        if ( 'checkbox' === $kind ) {
            return $value ? 'yes' : 'no';
        }
        if ( 'colors' === $kind ) {
            return $value;
        }
        return is_float( $value ) ? (string) (int) $value : (string) $value;
    }

    private static function reply( array $before, array $fields, array $wanted, array $changes ): array {
        $changed   = array();
        $unchanged = array();
        $settings  = array();
        $missing   = array();
        foreach ( $wanted as $key => $value ) {
            $after            = Yith_Wishlist::stored( $fields[ $key ]['option'] );
            $settings[ $key ] = Get_Settings::value_of( $fields[ $key ], $after );
            if ( null === $after || Get_Settings::value_of( $fields[ $key ], $value ) !== $settings[ $key ] ) {
                $missing[] = sprintf( '%s reads %s', $key, (string) \wp_json_encode( $settings[ $key ] ) );
            } elseif ( isset( $changes[ $key ] ) ) {
                $changed[] = array(
                    'key'    => $key,
                    'before' => null === $before[ $key ] ? null : Get_Settings::value_of( $fields[ $key ], $before[ $key ] ),
                    'after'  => $settings[ $key ],
                );
            } else {
                $unchanged[] = $key;
            }
        }
        if ( array() !== $missing ) {
            throw new \RuntimeException( sprintf( 'The plugin\'s save ran, but %s.', implode( '; ', $missing ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'updated'   => array() !== $changed,
            'changed'   => $changed,
            'unchanged' => $unchanged,
            'settings'  => $settings,
            'notes'     => self::notes( $fields, $settings ),
            'message'   => array() === $changed ? 'Nothing was changed: every setting sent was already stored so.' : 'Saved. The shop shows it on the next page load; a page cache in front of it may keep the old page until it is cleared.',
        );
    }

    private static function stopped( \Exception $e, array $fields, array $changes ): \Exception {
        $saved = array();
        $not   = array();
        foreach ( $changes as $key => $value ) {
            $after = Yith_Wishlist::stored( $fields[ $key ]['option'] );
            if ( null !== $after && Get_Settings::value_of( $fields[ $key ], $value ) === Get_Settings::value_of( $fields[ $key ], $after ) ) {
                $saved[] = $key;
            } else {
                $not[] = $key;
            }
        }
        if ( array() === $saved ) {
            return $e;
        }
        $summary = array() === $not
            ? sprintf( 'The save stopped after it stored every setting sent (%s).', implode( ', ', $saved ) )
            : sprintf( 'The save stopped part way: %1$s saved, %2$s not.', implode( ', ', $saved ), implode( ', ', $not ) );
        $message = $summary . ' ' . $e->getMessage();
        if ( $e instanceof Wp_Die_Refusal ) {
            return new Wp_Die_Refusal( $message, trim( $summary . ' ' . $e->said() ), $e->stopped_by(), $e->said(), '', $e->created() );
        }
        $details = $e instanceof Detailed_Tool_Error || $e instanceof Detailed_Runtime_Error ? trim( $summary . "\n" . $e->get_details() ) : $summary;
        return new Detailed_Runtime_Error( $message, $details, $e );
    }

    private static function notes( array $fields, array $settings ): array {
        $notes = array();
        foreach ( array_keys( $settings ) as $key ) {
            $needs = $fields[ $key ]['depends_on'];
            if ( null === $needs || ! isset( $fields[ $needs['key'] ] ) ) {
                continue;
            }
            $other = $fields[ $needs['key'] ];
            $now   = Yith_Wishlist::stored( $other['option'] ) ?? $other['default'];
            if ( ! is_scalar( $now ) || (string) $now !== $needs['value'] ) {
                $value   = 'checkbox' === $other['kind'] ? ( 'yes' === $needs['value'] ? 'true' : 'false' ) : $needs['value'];
                $notes[] = sprintf( '%1$s has an effect only while %2$s is %3$s.', $key, $needs['key'], $value );
            }
        }
        $page_id = $settings[ Yith_Wishlist::PAGE_SETTING ] ?? null;
        if ( is_int( $page_id ) && ! self::places_wishlist( (string) \get_post_field( 'post_content', $page_id, 'raw' ) ) ) {
            $notes[] = sprintf( 'Page %d has neither the [yith_wcwl_wishlist] shortcode nor the YITH Wishlist block in its content. Unless it shows the wishlist another way (a page builder widget or a pattern), add one of them.', $page_id );
        }
        return $notes;
    }

    private static function places_wishlist( string $content ): bool {
        return 1 === preg_match( '#\[yith_wcwl_wishlist[\s\]/]|<!-- wp:yith/yith-wcwl-wishlist[\s/]#', $content );
    }
}
