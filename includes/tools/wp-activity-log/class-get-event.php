<?php

namespace Easy_MCP_AI\Tools\WP_Activity_Log;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Event extends Base_Tool {

    use Activity_Log_Tool;

    public function get_name() {
        return 'wp_wsal_get_event';
    }

    public function get_description() {
        return 'Reads one event WP Activity Log logged, with everything it recorded: what changed (old and new values where WP Activity Log keeps them), who did it, their roles and browser. Required: `id`' . ( Post_Type_Tool_Hint::may_describe( 'wp_wsal_list_events' ) ? ' (from wp_wsal_list_events)' : '' ) . '. Returns { id, at (UTC), event_id, message, severity, object, event_type, user, user_id, ip, post_id, site_id (on a network), meaning, roles, user_agent, post_type, post_status, details }. `details` holds the names WP Activity Log gave them, e.g. OldTitle and NewTitle; the post type and status are those at the time. Passwords, keys and webhook secrets are masked, and so are the values of a setting or custom field whose name means one. Requires WP Activity Log active and an administrator its own setting lets view the log.';
    }

    public function get_covers(): string {
        return 'activity log event details, old and new value of a change';
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'id' => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'description' => 'The logged event\'s id, not the event ID of its type (1002 is "failed login").',
                ),
            ),
            'required'   => array( 'id' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'id' ) );
        $id = self::whole_number_arg( $arguments['id'], 'id', 'the id of a logged event (1 or more)', 1 );

        Activity_Log_Store::require_access();
        $row = Activity_Log_Store::find( $id );
        if ( null === $row ) {
            throw new \RuntimeException( sprintf( 'WP Activity Log has no event with id %d that this account can read.', $id ) . ( Post_Type_Tool_Hint::may_reach( 'wp_wsal_list_events' ) ? ' List them with wp_wsal_list_events.' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $details = self::masked_details( Activity_Log_Store::details( array( $id ) )[ $id ] );
        $type    = (int) $row['alert_id'];
        $known   = Activity_Log_Store::event_types()[ $type ] ?? Activity_Log_Store::plugin_event_types()[ $type ] ?? array( 'meaning' => null );
        return self::event( $row, $details ) + array(
            'meaning'     => $known['meaning'],
            'roles'       => array_values( array_filter( array_map( 'trim', explode( ',', (string) $row['user_roles'] ) ), 'strlen' ) ),
            'user_agent'  => self::text_or_null( $row['user_agent'] ),
            'post_type'   => self::text_or_null( $row['post_type'] ),
            'post_status' => self::text_or_null( $row['post_status'] ),
            'details'     => (object) $details,
        );
    }
}
