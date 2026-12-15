<?php
namespace Easy_MCP_AI\Tools\OceanWP;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Modules extends Base_Tool {

    use OceanWP_Tool;

    const LISTS = array(
        'panels'         => null,
        'widgets'        => 'oe_widgets_settings',
        'box_post_types' => 'oe_metabox_posttypes_settings',
    );

    const LOCK = 'easy_mcp_ai_oceanwp_modules_lock';

    const LOCK_TTL = 30;

    const LOCK_WAIT = 10;

    const SWITCH_ARGUMENTS = array(
        'library'                => 'oe_library_active_status',
        'front_end_style_editor' => 'oe_display_front_end_style_editor_active_status',
    );

    public function get_name() {
        return 'wp_oceanwp_update_modules';
    }

    public function get_description() {
        return 'Switches Ocean Extra modules on or off, as OceanWP › Theme Panel does, through Ocean Extra\'s own save. Send only what changes: panels, widgets and box_post_types are objects of name => true or false (' . ( Post_Type_Tool_Hint::may_describe( 'wp_oceanwp_get_modules' ) ? 'names from wp_oceanwp_get_modules; ' : '' ) . 'e.g. {"widgets": {"flickr": false}}); library and front_end_style_editor are true or false. Everything not sent, or sent as null, stays as it is. A name Ocean Extra does not offer refuses the call and nothing is changed. SVG uploads cannot be switched here. Returns { updated, changed: [{ module, name, before, after }], unchanged: [names], message }: after is read back; updated is false when everything sent was already so. A library change applies from the next request. Requires the OceanWP theme with the Ocean Extra plugin, and the administrator role, or a network super admin (Ocean Extra\'s handlers check current_user_can( \'administrator\' ) and refuse anyone else).';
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
                'panels'                 => array(
                    'type'        => 'object',
                    'description' => 'Customizer panel name => true (shown) or false (hidden), e.g. {"oe_topbar_panel": false}.',
                ),
                'widgets'                => array(
                    'type'        => 'object',
                    'description' => 'Ocean Extra widget name => true or false, e.g. {"flickr": false}.',
                ),
                'box_post_types'         => array(
                    'type'        => 'object',
                    'description' => 'Post type => true to show the "OceanWP Settings" box on it, false to hide it, e.g. {"page": true}.',
                ),
                'library'                => array(
                    'type'        => 'boolean',
                    'description' => 'The OceanWP library (My Library templates) on or off.',
                ),
                'front_end_style_editor' => array(
                    'type'        => 'boolean',
                    'description' => 'Whether new items have the front-end style editor on by default.',
                ),
            ),
            'required'   => array(),
        );
    }

    public function describe( array $arguments ) {
        $sent = array_values( array_intersect( array_merge( array_keys( self::LISTS ), array_keys( self::SWITCH_ARGUMENTS ) ), array_keys( $arguments ) ) );
        return sprintf( 'Change Ocean Extra modules: %s', array() === $sent ? 'none' : implode( ', ', $sent ) );
    }

    public function precheck( array $arguments ): void {
        self::require_ocean_extra();
        self::wanted( $arguments, Ocean_Extra::modules() );
    }

    public function execute( array $arguments ) {
        self::require_ocean_extra();
        $lock = Option_Lock::acquire_waiting( self::LOCK, self::LOCK_TTL, self::LOCK_WAIT, $this->get_name() );
        try {
            Ocean_Extra::forget_cached_modules();
            $before  = Ocean_Extra::modules();
            $wanted  = self::wanted( $arguments, $before );
            $message = '';
            Ocean_Extra::require_handlers( self::handlers( $before, $wanted ) );
            foreach ( self::LISTS as $module => $option ) {
                if ( ! isset( $wanted[ $module ] ) ) {
                    continue;
                }
                $state = array_replace( $before[ $module ], $wanted[ $module ] );
                if ( $state === $before[ $module ] ) {
                    continue;
                }
                $on      = array_keys( array_filter( $state ) );
                $message = null === $option ? Ocean_Extra::save_panels( $on ) : Ocean_Extra::save_list( $option, $on );
            }
            foreach ( self::SWITCH_ARGUMENTS as $module => $option ) {
                if ( isset( $wanted[ $module ] ) && $wanted[ $module ] !== $before[ $module ] ) {
                    $message = Ocean_Extra::save_switch( $option, $wanted[ $module ] );
                }
            }
            if ( '' === $message && ! Ocean_Extra::user_is_administrator() ) {
                throw new \RuntimeException( 'Ocean Extra\'s theme panel answers administrators only: ' . Ocean_Extra::NOT_ADMINISTRATOR . ' Nothing was changed.' );
            }
            return self::reply( $before, Ocean_Extra::modules(), $wanted, $message );
        } finally {
            Option_Lock::release( self::LOCK, $lock );
        }
    }

    private static function wanted( array $arguments, array $modules ): array {
        $wanted   = array();
        $problems = array();
        $offered  = array();
        foreach ( array_keys( self::LISTS ) as $module ) {
            if ( ! isset( $arguments[ $module ] ) ) {
                continue;
            }
            if ( ! is_array( $arguments[ $module ] ) || array() === $arguments[ $module ] ) {
                $problems[] = sprintf( '%s must be an object of name => true or false', $module );
                continue;
            }
            foreach ( $arguments[ $module ] as $name => $on ) {
                $name = (string) $name;
                if ( ! array_key_exists( $name, $modules[ $module ] ) ) {
                    $problems[] = sprintf( '%s has no "%s"', $module, $name );
                    if ( Ocean_Extra::user_is_administrator() ) {
                        $offered[ $module ] = sprintf( 'Ocean Extra\'s %s: %s.', $module, implode( ', ', array_keys( $modules[ $module ] ) ) );
                    }
                } elseif ( ! is_bool( $on ) ) {
                    $problems[] = sprintf( '%s.%s must be true or false, not %s', $module, $name, (string) wp_json_encode( $on ) );
                } else {
                    $wanted[ $module ][ $name ] = $on;
                }
            }
        }
        foreach ( array_keys( self::SWITCH_ARGUMENTS ) as $module ) {
            if ( isset( $arguments[ $module ] ) ) {
                $wanted[ $module ] = self::boolean_arg( $arguments, $module, false, 'Nothing was changed.' );
            }
        }
        if ( array() !== $problems ) {
            $message = 'Nothing was changed: ' . implode( '; ', $problems ) . '.';
            $details = implode( "\n", array_merge( $problems, $offered ) );
            throw new Detailed_Tool_Error( strlen( $message ) <= Detailed_Tool_Error::MAX_MESSAGE ? $message : sprintf( 'Nothing was changed: %d of the values sent are refused; the details name them.', count( $problems ) ), $details ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( array() === $wanted ) {
            throw new \InvalidArgumentException( 'Send at least one of panels, widgets, box_post_types, library or front_end_style_editor. Nothing was changed.' );
        }
        return $wanted;
    }

    private static function handlers( array $before, array $wanted ): array {
        $actions = array();
        foreach ( self::LISTS as $module => $option ) {
            if ( isset( $wanted[ $module ] ) && array_replace( $before[ $module ], $wanted[ $module ] ) !== $before[ $module ] ) {
                $actions[] = null === $option ? Ocean_Extra::SAVE_PANELS : Ocean_Extra::SAVE_LIST;
            }
        }
        foreach ( array_keys( self::SWITCH_ARGUMENTS ) as $module ) {
            if ( isset( $wanted[ $module ] ) && $wanted[ $module ] !== $before[ $module ] ) {
                $actions[] = Ocean_Extra::SAVE_SWITCH;
            }
        }
        return array_values( array_unique( $actions ) );
    }

    private static function reply( array $before, array $after, array $wanted, string $message ): array {
        $changed   = array();
        $unchanged = array();
        $missing   = array();
        foreach ( $wanted as $module => $values ) {
            $items = is_array( $values ) ? $values : array( '' => $values );
            foreach ( $items as $name => $on ) {
                $was   = '' === $name ? $before[ $module ] : $before[ $module ][ $name ];
                $now   = '' === $name ? $after[ $module ] : ( $after[ $module ][ $name ] ?? null );
                $label = '' === $name ? $module : $module . '.' . $name;
                if ( $now !== $on ) {
                    $missing[] = $label;
                } elseif ( $was === $now ) {
                    $unchanged[] = $label;
                } else {
                    $changed[] = array(
                        'module' => $module,
                        'name'   => (string) $name,
                        'before' => $was,
                        'after'  => $now,
                    );
                }
            }
        }
        if ( array() !== $missing ) {
            throw new \RuntimeException( sprintf( 'Ocean Extra answered "%s" but did not store %s.%s', $message, implode( ', ', $missing ), Post_Type_Tool_Hint::may_reach( 'wp_oceanwp_get_modules' ) ? ' Read the modules again with wp_oceanwp_get_modules.' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'updated'   => array() !== $changed,
            'changed'   => $changed,
            'unchanged' => $unchanged,
            'message'   => '' === $message ? 'Nothing was saved: every value sent was already so.' : $message,
        );
    }
}
