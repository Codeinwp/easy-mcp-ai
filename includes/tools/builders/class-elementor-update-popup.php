<?php
namespace Easy_MCP_AI\Tools\Builders;

use Easy_MCP_AI\Builders\Elementor_Conditions;
use Easy_MCP_AI\Builders\Elementor_Popup;
use Easy_MCP_AI\Builders\Layout_Lock;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Elementor_Update_Popup extends Base_Tool {

    const PARTS = array( 'triggers', 'timing' );

    public function get_name() {
        return 'wp_elementor_update_popup';
    }

    public function get_description() {
        $read = Post_Type_Tool_Hint::may_describe( 'wp_elementor_get_popup' );
        return 'Sets when and where an Elementor Pro popup opens. Required: `popup_id`, and at least one of `triggers`, `timing` (Elementor\'s Advanced Rules) and `conditions`. `triggers` and `timing` are flat objects of Elementor\'s own field names: a group\'s switch is true or false and its options start with the group\'s name, such as `triggers: { "page_load": true, "page_load_delay": 5 }` or `timing: { "times": true, "times_times": 1, "times_period": "day" }`'
            . ( $read ? '; wp_elementor_get_popup lists every field with its choices and limits' : '' )
            . '. Fields the call leaves out keep their value. Groups: triggers `page_load`, `scrolling`, `scrolling_to`, `click`, `inactivity`, `exit_intent`, `adblock_detection`; timing `page_views`, `sessions`, `times`, `url`, `sources`, `logged_in`, `devices`, `browsers`, `schedule`. An option whose group is off would do nothing, so setting it is refused unless the call switches the group on. `conditions` replaces the whole list of where the popup shows: "include/general" is the entire site, with "exclude/singular/page/12" beside it all but page 12; an empty list takes it off every page. An unknown field, choice or condition refuses the whole call. `dry_run` saves nothing. Returns { updated, changed: [{ field, before, after }], unchanged, conditions, opens_on_its_own, notes }: `notes` says why a popup does not open on its own, such as a draft or one without a condition. It does not publish the popup'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_update_cpt_item' ) ? '; wp_update_cpt_item does' : '' )
            . '. Refused while WordPress\'s post lock shows the popup open in an editor; a tab left idle for an hour is not seen. Requires edit access to the popup.';
    }

    public function get_category() {
        return 'builders';
    }

    public function get_required_capability() {
        return 'edit_posts';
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
                'popup_id'   => array(
                    'type'        => 'integer',
                    'description' => 'The popup\'s template ID.',
                ),
                'triggers'   => array(
                    'type'        => 'object',
                    'description' => 'What opens the popup: field => value, such as { "exit_intent": true } or { "scrolling": true, "scrolling_direction": "down", "scrolling_offset": 50 }.',
                ),
                'timing'     => array(
                    'type'        => 'object',
                    'description' => 'Rules that must also hold: field => value, such as { "devices": true, "devices_devices": ["desktop"] } or { "schedule": true, "schedule_start_date": "2027-01-31 09:00" }.',
                ),
                'conditions' => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'string' ),
                    'description' => 'Every condition the popup should have, such as ["include/general", "exclude/singular/page/12"].',
                ),
                'dry_run'    => array(
                    'type'        => 'boolean',
                    'description' => 'Say what would change without saving. Default false.',
                    'default'     => false,
                ),
            ),
            'required'   => array( 'popup_id' ),
        );
    }

    public function describe( array $arguments ) {
        $sent = array();
        foreach ( self::PARTS as $part ) {
            foreach ( isset( $arguments[ $part ] ) && is_array( $arguments[ $part ] ) ? $arguments[ $part ] : array() as $field => $value ) {
                $sent[] = sprintf( '%s.%s = %s', $part, $field, wp_json_encode( $value ) );
            }
        }
        if ( isset( $arguments['conditions'] ) ) {
            $sent[] = 'conditions = ' . wp_json_encode( $arguments['conditions'] );
        }
        return sprintf( 'Change Elementor popup %d: %s', (int) ( $arguments['popup_id'] ?? 0 ), array() === $sent ? 'nothing' : implode( ', ', $sent ) );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'popup_id' ) );
        $sent = array_intersect_key( $arguments, array_flip( array( 'triggers', 'timing', 'conditions' ) ) );
        if ( array() === $sent ) {
            throw new \InvalidArgumentException( 'Send at least one of `triggers`, `timing` and `conditions`.' );
        }
        foreach ( $sent as $name => $value ) {
            if ( ! is_array( $value ) ) {
                throw new \InvalidArgumentException( sprintf( 'conditions' === $name ? '`%s` must be a list of texts.' : '`%s` must be an object of field => value.', $name ) );
            }
        }
        $id = (int) $arguments['popup_id'];
        if ( isset( $arguments['dry_run'] ) && true === $arguments['dry_run'] ) {
            return array( 'dry_run' => true ) + self::apply( $id, $sent, null );
        }
        $lock = Layout_Lock::acquire( $id );
        if ( '' === $lock ) {
            throw new \RuntimeException( sprintf( 'Another edit of popup %d is being saved. Try again.', $id ) );
        }
        try {
            return self::apply( $id, $sent, $lock );
        } finally {
            Layout_Lock::release( $id, $lock );
        }
    }

    private static function apply( int $id, array $sent, ?string $lock ): array {
        $dry_run   = null === $lock;
        $popup     = Elementor_Popup::open( $id );
        $settings  = $popup->stored();
        $before    = $popup->conditions();
        $problems  = array();
        $changed   = array();
        $unchanged = array();
        foreach ( array_intersect( self::PARTS, array_keys( $sent ) ) as $part ) {
            $changes = $popup->changes( $part, $sent[ $part ], $settings[ $part ], $problems );
            foreach ( $changes as $field => $change ) {
                $changed[] = array(
                    'field'  => $part . '.' . $field,
                    'before' => $change['before'],
                    'after'  => $change['after'],
                );
            }
            foreach ( array_diff( array_keys( $sent[ $part ] ), array_keys( $changes ) ) as $field ) {
                $unchanged[] = $part . '.' . $field;
            }
            $settings[ $part ] = Elementor_Popup::merge( $settings[ $part ], $changes );
        }
        $conditions = isset( $sent['conditions'] ) ? Elementor_Conditions::checked( $sent['conditions'], $problems ) : $before;
        if ( array() !== $problems ) {
            throw Detailed_Runtime_Error::for_validation( 'Nothing was changed: ' . implode( '; ', $problems ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $save_settings = array() !== $changed;
        if ( $conditions !== $before ) {
            $changed[] = array(
                'field'  => 'conditions',
                'before' => $before,
                'after'  => $conditions,
            );
        } elseif ( isset( $sent['conditions'] ) ) {
            $unchanged[] = 'conditions';
        }
        $outlook = $popup->outlook( $settings, $conditions );
        $editor  = array() === $changed ? null : $popup->open_editor();
        if ( null !== $editor ) {
            $open = sprintf( '%s popup %d open in the editor, or closed it in the last minutes, and the next save there replaces its triggers and rules.', $editor, $id );
            if ( ! $dry_run ) {
                throw Detailed_Runtime_Error::for_validation( 'Nothing was changed: ' . $open . ' Try again 3 minutes after it is closed.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $outlook['notes'][] = $open;
        }
        if ( null !== $lock ) {
            if ( $save_settings ) {
                self::refuse_lost_lock( $id, $lock, 'Nothing was changed' );
                $popup->save_settings( $settings );
            }
            if ( $conditions !== $before ) {
                self::refuse_lost_lock( $id, $lock, $save_settings ? 'The triggers and rules are stored, the conditions are not' : 'Nothing was changed' );
                $popup->save_conditions( $conditions );
            }
        }
        return array_merge(
            array(
                'popup_id'   => $id,
                'updated'    => ! $dry_run && array() !== $changed,
                'changed'    => $changed,
                'unchanged'  => $unchanged,
                'conditions' => $conditions,
            ),
            $outlook
        );
    }

    private static function refuse_lost_lock( int $id, string $lock, string $state ): void {
        if ( ! Layout_Lock::holds( $id, $lock ) ) {
            throw new \RuntimeException( sprintf( '%1$s: this call ran longer than %2$d seconds and another edit of popup %3$d took over. Read the popup again.', $state, Layout_Lock::TTL, $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }
}
