<?php
namespace Easy_MCP_AI\Tools\OceanWP;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Narrow_Post_Write;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Page_Settings extends Base_Tool {

    use OceanWP_Tool;

    public function get_name() {
        return 'wp_oceanwp_update_page_settings';
    }

    public function get_description() {
        return 'Changes the OceanWP settings of one post, page, product or other item, as Ocean Extra\'s "OceanWP Settings" box does. Required: post_id, and settings, an object of meta key to value (' . ( Post_Type_Tool_Hint::may_describe( 'wp_oceanwp_get_page_settings' ) ? 'keys and the values each accepts from wp_oceanwp_get_page_settings; ' : '' ) . 'e.g. {"ocean_post_layout": "left-sidebar"}). A value with choices must be one of them: a widget area, menu or OceanWP library template must exist (Default is 0 or ""). null removes the stored value, so the default applies. A key Ocean Extra does not register for this item\'s type, or a value outside its choices, refuses the call and nothing is changed. dry_run: true checks and reports without saving. Returns { post_id, updated, changed: [{ key, before, after }], unchanged: [keys], note? }: before and after are the values stored, null where none is (the default then applies), after read back; updated is false when nothing changed. The shortcode keys need the capability Ocean Extra\'s own rule names (manage_options unless a filter changes it), checked before anything is saved. Requires the OceanWP theme with the Ocean Extra plugin, and permission to edit the item.';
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
                'post_id'  => array(
                    'type'        => 'integer',
                    'description' => 'ID of the post, page, product or other item.',
                ),
                'settings' => array(
                    'type'        => 'object',
                    'description' => 'Meta key => new value, e.g. {"ocean_post_layout": "left-sidebar", "ocean_sidebar": "0"}. null removes a stored value.',
                ),
                'dry_run'  => array(
                    'type'        => 'boolean',
                    'default'     => false,
                    'description' => 'Check the values and report what would change, without saving. Default false.',
                ),
                'resave'   => self::resave_property( 'its OceanWP settings' ),
            ),
            'required'   => array( 'post_id', 'settings' ),
        );
    }

    public function is_read_only_call( array $arguments ) {
        return isset( $arguments['dry_run'] ) && rest_is_boolean( $arguments['dry_run'] ) && rest_sanitize_boolean( $arguments['dry_run'] );
    }

    public function describe( array $arguments ) {
        $keys = isset( $arguments['settings'] ) && is_array( $arguments['settings'] ) ? array_map( 'strval', array_keys( $arguments['settings'] ) ) : array();
        return sprintf( 'Change the OceanWP settings of item %s: %s', is_scalar( $arguments['post_id'] ?? null ) ? (string) $arguments['post_id'] : '?', array() === $keys ? 'none' : implode( ', ', $keys ) );
    }

    public function precheck( array $arguments ): void {
        $this->plan( $arguments );
    }

    public function execute( array $arguments ) {
        $plan   = $this->plan( $arguments );
        $keys   = array_map( 'strval', array_keys( $plan['settings'] ) );
        $before = self::stored_values( $plan['post_id'], $keys, $plan['meta'] );
        $dry    = self::boolean_arg( $arguments, 'dry_run', false, 'Nothing was changed.' );
        if ( $dry ) {
            return $this->reply( $plan, $before, $plan['settings'], true );
        }
        $resave = self::boolean_arg( $arguments, 'resave', false, 'Nothing was changed.' );
        $this->refuse_builder_owned_write( $plan['post_id'], false, $plan['settings'] );
        $this->rest_post_update( 'POST', $plan['route'], array( 'meta' => $plan['settings'] ), 'id', $plan['post_id'], $resave );
        try {
            $after = $this->rest_meta_or_null( $plan['route'] );
        } catch ( \Exception $e ) {
            throw new \RuntimeException( sprintf( 'WordPress accepted the save of item %d, but reading it back failed: %s', $plan['post_id'], $e->getMessage() ), 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( null === $after ) {
            throw new \RuntimeException( sprintf( 'WordPress accepted the save of item %d, but its REST reply read back afterwards carries no meta, so the OceanWP settings stored could not be confirmed.', $plan['post_id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $this->reply( $plan, $before, self::stored_values( $plan['post_id'], $keys, $after ), false );
    }

    private function plan( array $arguments ): array {
        self::require_ocean_extra();
        $target = $this->page_target( $arguments, 'POST', 'GET' );
        $target['meta'] = $this->rest_meta( $target['route'], $target['post_id'] );
        $this->validate_required( $arguments, array( 'settings' ) );
        $settings = $arguments['settings'];
        if ( ! is_array( $settings ) || array() === $settings ) {
            throw new \InvalidArgumentException( '`settings` must be an object of setting key to value, e.g. {"ocean_post_layout": "left-sidebar"}. Nothing was changed.' );
        }
        $registered = Ocean_Extra::registered_settings( $target['post_type'] );
        $box        = Ocean_Extra::box( $target['post_type'] );
        $problems   = array();
        $refused    = array();
        $unknown    = false;
        foreach ( $settings as $key => $value ) {
            $key = (string) $key;
            if ( ! isset( $registered[ $key ] ) ) {
                $problems[ $key ] = sprintf( '"%s" is not a setting Ocean Extra registers for %s', $key, $target['post_type'] );
                $unknown          = true;
                continue;
            }
            $choices = $box[ $key ]['choices'] ?? array();
            if ( null !== $value && array() !== $choices && ! Ocean_Extra::is_choice( $choices, $value ) ) {
                $problems[ $key ] = sprintf( '"%s" must be one of %s, not %s', $key, self::choice_list( $choices ), self::shown( $value ) );
                $refused[ $key ]  = $value;
            }
            if ( 'string' === $registered[ $key ]['type'] && ( is_int( $value ) || is_float( $value ) ) ) {
                $settings[ $key ] = (string) $value;
            }
        }
        if ( array() !== $problems ) {
            $details = implode( ".\n", $problems ) . '.';
            if ( $unknown ) {
                $details .= sprintf( "\n%sOcean Extra's settings for %s: %s.", Post_Type_Tool_Hint::may_reach( 'wp_oceanwp_get_page_settings' ) ? 'wp_oceanwp_get_page_settings lists them with their choices. ' : '', $target['post_type'], implode( ', ', array_keys( $registered ) ) );
            }
            throw new Detailed_Tool_Error( self::refusal( $problems, $refused ), $details ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $preview = Narrow_Post_Write::meta_preview( $target['route'], $settings, $target['post_id'] );
        if ( null !== $preview && null !== $preview['refusal'] ) {
            self::refuse_meta( $preview['refusal'] );
        }
        $target['box_shown'] = in_array( $target['post_type'], Ocean_Extra::post_types_with_box(), true );
        $target['settings']  = $settings;
        $target['kept']      = null === $preview ? array() : $preview['kept'];
        return $target;
    }

    private static function refuse_meta( \WP_Error $refusal ): void {
        $messages = $refusal->get_error_messages();
        $message  = implode( ' ', $messages ) . ' Nothing was changed.';
        if ( strlen( $message ) > Detailed_Tool_Error::MAX_MESSAGE ) {
            throw new Detailed_Tool_Error( sprintf( 'WordPress refuses %d of the settings sent; the details say why. Nothing was changed.', count( $messages ) ), implode( "\n", $messages ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        throw new \RuntimeException( $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function refusal( array $problems, array $refused ): string {
        $keys = array_map( 'strval', array_keys( $problems ) );
        if ( 1 === count( $keys ) && array_key_exists( $keys[0], $refused ) ) {
            $message = sprintf( 'Nothing was changed: "%s" must be one of its choices, not %s; the details list them.', $keys[0], self::shown( $refused[ $keys[0] ] ) );
        } elseif ( 1 === count( $keys ) ) {
            $message = sprintf( 'Nothing was changed: %s; the details list its settings.', $problems[ $keys[0] ] );
        } else {
            $message = sprintf( 'Nothing was changed: Ocean Extra refuses "%s" for this item; the details say why.', implode( '", "', $keys ) );
        }
        return strlen( $message ) <= Detailed_Tool_Error::MAX_MESSAGE ? $message : sprintf( 'Nothing was changed: Ocean Extra refuses %d of the settings sent for this item; the details say why.', count( $keys ) );
    }

    private function reply( array $plan, array $before, array $after, bool $dry ): array {
        $changed   = array();
        $unchanged = array();
        foreach ( $plan['settings'] as $key => $sent ) {
            $key = (string) $key;
            $was = $before[ $key ] ?? null;
            $now = $dry ? $sent : ( $after[ $key ] ?? null );
            if ( $dry ? in_array( $key, $plan['kept'], true ) || self::same( $was, $now ) : $was === $now ) {
                $unchanged[] = $key;
                continue;
            }
            $changed[] = array(
                'key'    => $key,
                'before' => $was,
                'after'  => $now,
            );
        }
        $reply = array(
            'post_id'   => $plan['post_id'],
            'updated'   => ! $dry && array() !== $changed,
            'changed'   => $changed,
            'unchanged' => $unchanged,
        );
        if ( $dry ) {
            $reply = array( 'dry_run' => true ) + $reply;
            $reply['note'] = 'Dry run: nothing was saved. changed lists what a call without dry_run would change; after is the value as sent, before Ocean Extra cleans it.';
        }
        if ( ! $plan['box_shown'] ) {
            $reply['note'] = trim( ( $reply['note'] ?? '' ) . ' ' . self::hidden_box_note( $plan['post_type'] ) );
        }
        return $reply;
    }

    private static function same( $stored, $sent ): bool {
        if ( is_scalar( $stored ) && is_scalar( $sent ) ) {
            return (string) $stored === (string) $sent;
        }
        return $stored === $sent;
    }

    private static function choice_list( array $choices ): string {
        $quoted = array();
        foreach ( $choices as $value => $label ) {
            $quoted[] = '"' . $value . '"' . ( '' !== $label && (string) $value !== $label ? ' (' . $label . ')' : '' );
        }
        return implode( ', ', $quoted );
    }

    private static function shown( $value ): string {
        return is_string( $value ) ? '"' . $value . '"' : (string) wp_json_encode( $value );
    }
}
