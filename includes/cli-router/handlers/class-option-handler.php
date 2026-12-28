<?php
namespace Easy_MCP_AI\Cli_Router\Handlers;

use Easy_MCP_AI\Cli_Router\Command_Handler;
use Easy_MCP_AI\Cli_Router\Context;
use Easy_MCP_AI\Cli_Router\Invocation;
use Easy_MCP_AI\Cli_Router\Meta_Command;
use Easy_MCP_AI\Cli_Router\Read_Value;
use Easy_MCP_AI\Cli_Router\Self_Protection;
use Easy_MCP_AI\Cli_Router\Values;
use Easy_MCP_AI\Database_Read;
use Easy_MCP_AI\Tools\Widgets\Widget_Layout_Lock;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Option_Handler extends Command_Handler {

    const ROW_CAP = 1000;

    const MASK = '[REDACTED]';

    const CREDENTIAL_COMPOUNDS = array( 'purchasecode', 'licensecode', 'licencecode', 'connectionstring' );

    const SITE_SETTINGS = array(
        'blogname'                   => 'title',
        'blogdescription'            => 'description',
        'timezone_string'            => 'timezone',
        'date_format'                => 'date_format',
        'time_format'                => 'time_format',
        'posts_per_page'             => 'posts_per_page',
        'WPLANG'                     => 'language',
        'show_on_front'              => 'show_on_front',
        'page_on_front'              => 'page_on_front',
        'page_for_posts'             => 'page_for_posts',
        'site_icon'                  => 'site_icon',
        'site_logo'                  => 'site_logo',
        'wp_page_for_privacy_policy' => 'page_for_privacy_policy',
        'permalink_structure'        => 'permalink_structure',
        'category_base'              => 'category_base',
        'tag_base'                   => 'tag_base',
    );

    const UNTRAILING = array( 'siteurl', 'home', 'category_base', 'tag_base' );

    const DEPRECATED_KEYS = array(
        'blacklist_keys'    => 'disallowed_keys',
        'comment_whitelist' => 'comment_previously_approved',
    );

    const SETTINGS_SCREENS = array(
        'general'    => array( 'blogname', 'blogdescription', 'site_icon', 'gmt_offset', 'date_format', 'time_format', 'start_of_week', 'timezone_string', 'WPLANG', 'new_admin_email' ),
        'discussion' => array( 'default_pingback_flag', 'default_ping_status', 'default_comment_status', 'comments_notify', 'moderation_notify', 'comment_moderation', 'require_name_email', 'comment_previously_approved', 'comment_max_links', 'moderation_keys', 'disallowed_keys', 'show_avatars', 'avatar_rating', 'avatar_default', 'close_comments_for_old_posts', 'close_comments_days_old', 'thread_comments', 'thread_comments_depth', 'page_comments', 'comments_per_page', 'default_comments_page', 'comment_order', 'comment_registration', 'show_comments_cookies_opt_in', 'wp_notes_notify' ),
        'media'      => array( 'thumbnail_size_w', 'thumbnail_size_h', 'thumbnail_crop', 'medium_size_w', 'medium_size_h', 'large_size_w', 'large_size_h', 'image_default_size', 'image_default_align', 'image_default_link_type' ),
        'reading'    => array( 'posts_per_page', 'posts_per_rss', 'rss_use_excerpt', 'show_on_front', 'page_on_front', 'page_for_posts', 'blog_public' ),
        'writing'    => array( 'default_category', 'default_email_category', 'default_link_category', 'default_post_format' ),
        'misc'       => array(),
        'options'    => array(),
        'privacy'    => array(),
    );

    const SITE_SETTING = "'%1\$s' is a site setting only wp_update_site_settings writes (argument `%2\$s`), and that tool only updates it. Use `option update %1\$s <value>`, which goes through it.";
    const NOT_REGISTERED = "Sorry, you are not allowed to do this: on a network, '%s' is not a setting of this site's settings screens, and wp-admin lets only a super admin with the manage_network_options capability read or change such options.";
    const OVER_ROW_CAP  = "wp_cli_run lists at most %1\$d options in one 'option list', and %2\$d match. Narrow it with --search or --exclude (wildcards * and ?), or ask for --format=count or --format=total_bytes.";
    const EMPTY_SEARCH  = "wp_cli_run refuses --search='%s': for a pattern PHP reads as false ('' or '0') WP-CLI builds no WHERE clause, the database rejects the statement and WP-CLI prints an empty list. Omit --search to list every option, or use a wildcard such as '0*'.";
    const OMITTED       = 'Self-protection: wp_cli_run left out %1$d %2$s it never prints: %3$s.';
    const NOTE_FALSE    = "WP-CLI exits 1 without output here: the option '%s' does not exist (or holds false).";
    const NOTE_NO_PATH  = "WP-CLI exits 1 without output here: the option '%s' has no value at that key path.";
    const AUTOLOAD_NOT_WRITTEN = "The autoload value of '%s' option was not written: no row was updated (the option was deleted, or given this value, meanwhile).";

    const WRITE_UNBASED  = 'Nothing was written: a database error stopped the %1$s being read before the write, so its outcome could not be confirmed. %2$s';
    const WRITE_UNREAD   = 'WordPress answered that the %1$s was written, but a database error stopped its row being read back, so whether it was is not known. %2$s';
    const WRITE_STOPPED  = 'WordPress did not store the change: the %1$s still holds what it held before. A plugin or theme on this site may have stopped the write. %2$s';
    const WRITE_MISSING  = 'WordPress did not store the %1$s: it has no row. A plugin or theme on this site may have stopped the write. %2$s';
    const WRITE_FILTERED = 'WordPress stored another value than the one sent: a plugin or theme on this site changed the %1$s as it was written. %2$s';
    const PATH_KEPT      = 'WordPress did not remove the key path: the %1$s still holds it. A plugin or theme on this site may have stopped the write. %2$s';
    const PATH_OTHER     = 'WordPress did not store the value at the key path: the %1$s holds another one there. A plugin or theme on this site may have changed it. %2$s';
    const WRITE_AUTOLOAD = 'WordPress stored the value but not the autoload setting asked for: a plugin or theme on this site may have changed the %1$s as it was written. %2$s';
    const WRITE_TIMEOUT  = 'WordPress stored the value but not the expiry asked for: the %1$s has no expiry row or another time in it. A plugin or theme on this site may have changed it. %2$s';
    const DELETE_KEPT    = 'WordPress answered that the %1$s was deleted, but its row is still stored. A plugin or theme on this site may have stored it again. %2$s';
    const DELETE_UNREAD  = 'WordPress answered that the %1$s was deleted, but a database error stopped its row being read back, so whether it was is not known. %2$s';
    const DELETE_LEFT    = 'Failed to confirm %1$d of the %2$d options named were deleted: their rows are still stored or could not be read. A plugin or theme may have stored them again. Not confirmed: %3$s.';
    const READ_DIFFERS   = 'Nothing was written: WordPress already reads the %1$s as this value, but its row holds another (a filter on its reads, or an old cached copy). %2$s';
    const VALUE_NOT_SENT = 'The value itself was not written, only its autoload setting was looked at: WordPress already reads the %1$s as this value, but its row holds another (a filter on its reads, or an old cached copy). %2$s';
    const FALSE_CHANGED  = 'WordPress answered that the %1$s was not written, but its stored row changed during the call: a plugin or theme on this site may have written it. %2$s';
    const FALSE_UNREAD   = 'WordPress answered that the %1$s was not written, but a database error stopped its row being read back, so whether it changed is not known. %2$s';

    const WRITE_MARKUP = 'Nothing was changed: the %1$s would store %2$s unfiltered, and %3$s. Send the value without that markup.';

    const WRITE_MARKUP_WHY = 'WordPress would remove %1$s from content you save, because %2$s. An option is stored without that filter, so a widget or theme would print it as sent.';

    const NOT_RECORDED = "Option '%s': change history does not record this option under the site's capture settings.";
    const RAW_SQL      = 'Raw SQL: change history records this database write only while database capture is on.';

    public function preflight_read( Invocation $inv, Context $ctx ): void {
        $key = (string) $this->arg( $inv, 0 );
        $this->guard( $key, false, $ctx );
        $this->guard_network( $key, $ctx );
    }

    public function preflight_write( Invocation $inv, Context $ctx ): void {
        $key = (string) $this->arg( $inv, 0 );
        $this->guard( $key, true, $ctx );
        $this->guard_member( $inv, $ctx );
        $this->guard_network( $key, $ctx );
    }

    public function preflight_patch( Invocation $inv, Context $ctx ): void {
        $key = (string) $this->arg( $inv, 1 );
        $this->guard( $key, true, $ctx );
        $this->guard_member( $inv, $ctx );
        $this->guard_network( $key, $ctx );
    }

    public function preflight_keys( Invocation $inv, Context $ctx ): void {
        $keys = 'option delete' === $inv->command ? array_values( $inv->args ) : array( $this->arg( $inv, 0 ) );
        foreach ( $keys as $key ) {
            $this->guard( (string) $key, true, $ctx );
        }
        $this->guard_member( $inv, $ctx );
    }

    private function guard_member( Invocation $inv, Context $ctx ): void {
        $args   = array_values( $inv->args );
        $action = (string) substr( $inv->command, strlen( 'option ' ) );
        if ( 'patch' === $action ) {
            $refusal = \Easy_MCP_AI\Credential_Options::member_refusal( (string) ( $args[1] ?? '' ), 'patch', array_map( 'strval', array_slice( $args, 2 ) ) );
        } else {
            $refusal = null;
            foreach ( 'delete' === $action ? $args : array_slice( $args, 0, 1 ) as $key ) {
                $refusal = $refusal ?? \Easy_MCP_AI\Credential_Options::member_refusal( (string) $key, $action );
            }
        }
        if ( null !== $refusal ) {
            $ctx->out->error( Self_Protection::LABEL . $refusal );
        }
    }

    public function get( Invocation $inv, Context $ctx ): void {
        $key = (string) $this->arg( $inv, 0 );
        $this->guard( $key, false, $ctx );

        $value = $this->get_option( $key );

        if ( false === $value ) {
            $ctx->out->error( "Could not get '{$key}' option. Does it exist?" );
        }
        if ( $this->value_is_secret( $key ) ) {
            $value = self::MASK;
            $ctx->redacted( "option_value of '{$key}'" );
        } else {
            $value = $ctx->scrubbed( $value, "option_value of '{$key}'", '', $key );
        }

        Values::print_value( $ctx->out, $value, $inv->assoc );
    }

    public function add( Invocation $inv, Context $ctx ): void {
        $args = $inv->args;
        $key  = (string) $this->arg( $inv, 0 );
        $this->guard( $key, true, $ctx );
        $this->guard_member( $inv, $ctx );
        if ( $this->in_widget_lock( array( $key ), function () use ( $inv, $ctx ): void {
            $this->add( $inv, $ctx );
        } ) ) {
            return;
        }

        $value = Read_Value::from_arg_or_stdin( $ctx->out, $args, 1 );
        $value = Read_Value::read( $ctx->out, $value, $inv->assoc );

        if ( in_array( Read_Value::flag( $inv->assoc, 'autoload' ), array( 'no', 'off' ), true ) ) {
            $autoload = 'no';
        } else {
            $autoload = 'yes';
        }

        self::refuse_markup( $ctx, $value, $this->get_option( $key ), "option '{$key}'" );
        $this->note_recording( $key, $ctx );
        $named  = "Option: {$key}";
        $before = $this->stored_row_before( $ctx, $key, 'option', $named );
        $this->keep_widget_lock( $key, $ctx );
        if ( ! $this->add_option( $key, $value, $autoload ) ) {
            $this->refuse_false_write( $ctx, $key, $before, 'option', $named );
            $ctx->out->error( "Could not add option '{$key}'. Does it already exist?" );
        } else {
            $row = $this->stored_row( $key );
            self::refuse_unstored( $ctx, self::write_refusal( $row, $before, $this->sanitize_option( self::written_key( $key ), $value ) ), 'option', $named );
            self::refuse_unstored( $ctx, $this->autoload_refusal( $row, $key, $autoload ), 'option', $named );
            $ctx->mark_changed();
            $ctx->out->success( "Added '{$key}' option." );
        }
    }

    public function update( Invocation $inv, Context $ctx ): void {
        $args = $inv->args;
        $key  = (string) $this->arg( $inv, 0 );
        $this->guard( $key, true, $ctx );
        $this->guard_member( $inv, $ctx );
        if ( $this->in_widget_lock( array( $key ), function () use ( $inv, $ctx ): void {
            $this->update( $inv, $ctx );
        } ) ) {
            return;
        }

        $value = Read_Value::from_arg_or_stdin( $ctx->out, $args, 1 );
        $value = Read_Value::read( $ctx->out, $value, $inv->assoc );

        $autoload = Read_Value::flag( $inv->assoc, 'autoload' );
        if ( ! in_array( $autoload, array( 'on', 'off', 'yes', 'no' ), true ) ) {
            $autoload = null;
        }

        $value = $this->sanitize_option( $key, $value );
        if ( in_array( $key, self::UNTRAILING, true ) && is_string( $value ) ) {
            $value = rtrim( $value, '/\\' );
        }
        $current   = $this->get_option( $key );
        $old_value = $this->sanitize_option( $key, $current );

        $this->note_recording( $key, $ctx );
        $named  = "Option: {$key}";
        $before = $this->stored_row_before( $ctx, $key, 'option', $named );
        if ( $value === $old_value && null === $autoload ) {
            $this->note_unless_row_holds( $ctx, $before, $key, $value, 'option', $named );
            $ctx->out->success( "Value passed for '{$key}' option is unchanged." );
            return;
        }
        if ( $value === $old_value ) {
            $autoload_on = in_array( $autoload, array( 'on', 'yes' ), true );
            if ( version_compare( str_replace( '-src', '', $this->wp_version() ), '6.6', '<' ) ) {
                $autoload = $autoload_on ? 'yes' : 'no';
            } else {
                $autoload = $autoload_on ? 'on' : 'off';
            }
            $this->note_unless_row_holds( $ctx, $before, $key, $value, 'option', $named, self::VALUE_NOT_SENT );
            $this->write_autoload( $key, $autoload, $ctx );
            return;
        }
        self::refuse_markup( $ctx, $value, $current, "option '{$key}'" );
        if ( $this->update_option( $key, $value, $autoload ) ) {
            $row = $this->stored_row( $key );
            self::refuse_unstored( $ctx, self::write_refusal( $row, $before, $this->written_value( $key, $value, $current ) ), 'option', $named );
            if ( null !== $autoload ) {
                self::refuse_unstored( $ctx, $this->autoload_refusal( $row, $key, $autoload ), 'option', $named );
            }
            $ctx->mark_changed();
            $ctx->out->success( "Updated '{$key}' option." );
        } else {
            $this->refuse_false_write( $ctx, $key, $before, 'option', $named );
            $ctx->out->error( "Could not update option '{$key}'." );
        }
    }

    public function patch( Invocation $inv, Context $ctx ): void {
        $args   = array_values( $inv->args );
        $action = (string) $args[0];
        $key    = (string) $args[1];
        $this->guard( $key, true, $ctx );
        $this->guard_member( $inv, $ctx );
        if ( $this->in_widget_lock( array( $key ), function () use ( $inv, $ctx ): void {
            $this->patch( $inv, $ctx );
        } ) ) {
            return;
        }
        $key_path = Meta_Command::key_path( array_slice( $args, 2 ) );

        if ( 'delete' === $action ) {
            $patch_value = null;
        } else {
            if ( count( $key_path ) > 1 ) {
                $patch_value = Read_Value::read( $ctx->out, array_pop( $key_path ), $inv->assoc );
            } else {
                $patch_value = null;
            }
            if ( null === $patch_value ) {
                $ctx->out->error( 'Please provide value to update.' );
            }
        }

        $current       = $this->get_option( $key );
        $old_value     = $this->sanitize_option( $key, $current );
        $current_value = $old_value;
        if ( is_object( $current_value ) ) {
            $old_value = clone $current_value;
        }

        try {
            $patched = Meta_Command::patch_value( $action, $current_value, $key_path, $patch_value );
        } catch ( \RuntimeException $exception ) {
            $ctx->out->error( $exception->getMessage() );
            return;
        }

        $patched_value = $this->sanitize_option( $key, $patched );

        $this->note_recording( $key, $ctx );
        $named  = "Option: {$key}";
        $before = $this->stored_row_before( $ctx, $key, 'option', $named );
        if ( $patched_value === $old_value ) {
            $this->note_unless_row_holds( $ctx, $before, $key, $patched_value, 'option', $named );
            $ctx->out->success( "Value passed for '{$key}' option is unchanged." );
            return;
        }
        self::refuse_markup( $ctx, $patched_value, $current, "option '{$key}'" );
        if ( $this->update_option( $key, $patched_value, null ) ) {
            self::refuse_unstored( $ctx, self::path_refusal( $this->stored_row( $key ), $before, $action, $key_path, $this->written_value( $key, $patched_value, $current ) ), 'option', $named );
            $ctx->mark_changed();
            $ctx->out->success( "Updated '{$key}' option." );
        } else {
            $this->refuse_false_write( $ctx, $key, $before, 'option', $named );
            $ctx->out->error( "Could not update option '{$key}'." );
        }
    }

    private function in_widget_lock( array $keys, callable $again ): bool {
        if ( Widget_Layout_Lock::holding() || array() === array_filter( $keys, array( Widget_Layout_Lock::class, 'is_layout_option' ) ) ) {
            return false;
        }
        Widget_Layout_Lock::hold(
            'wp_cli_run',
            static function () use ( $keys, $again ): void {
                foreach ( $keys as $key ) {
                    \wp_cache_delete( trim( $key ), 'options' );
                }
                $again();
            }
        );
        return true;
    }

    private function keep_widget_lock( string $key, Context $ctx ): void {
        if ( ! Widget_Layout_Lock::holding() || ! Widget_Layout_Lock::is_layout_option( $key ) ) {
            return;
        }
        try {
            Widget_Layout_Lock::keep();
        } catch ( \RuntimeException $e ) {
            $ctx->out->error( $e->getMessage() );
        }
    }

    public function delete( Invocation $inv, Context $ctx ): void {
        $missing = array();
        $kept    = array();
        $last    = '';
        foreach ( array_values( $inv->args ) as $arg ) {
            $arg = (string) $arg;
            $this->guard( $arg, true, $ctx );
        }
        $this->guard_member( $inv, $ctx );
        if ( $this->in_widget_lock( array_map( 'strval', array_values( $inv->args ) ), function () use ( $inv, $ctx ): void {
            $this->delete( $inv, $ctx );
        } ) ) {
            return;
        }
        foreach ( array_values( $inv->args ) as $arg ) {
            $arg = (string) $arg;
            $this->note_recording( $arg, $ctx );
            $this->keep_widget_lock( $arg, $ctx );
            if ( ! $this->delete_option( $arg ) ) {
                $ctx->out->warning( "Could not delete '{$arg}' option. Does it exist?" );
                $missing[] = $arg;
                continue;
            }
            $ctx->mark_changed();
            $refusal = self::delete_refusal( $this->named_row( trim( $arg ) ) );
            if ( null !== $refusal ) {
                $last = sprintf( $refusal, 'option', "Option: {$arg}" );
                $ctx->out->warning( $last );
                $kept[] = $arg;
                continue;
            }
            $ctx->out->success( "Deleted '{$arg}' option." );
        }
        if ( 1 === count( $missing ) ) {
            $ctx->fail_missing_target( "Could not delete '{$missing[0]}' option. Does it exist?" );
        } elseif ( $missing ) {
            $ctx->fail_missing_target( sprintf( 'Could not delete %d of the %d options named; they do not appear to exist: %s.', count( $missing ), count( $inv->args ), self::quoted_list( $missing ) ) );
        }
        if ( 1 === count( $kept ) ) {
            $ctx->out->error( $last );
        } elseif ( $kept ) {
            $ctx->out->error( sprintf( self::DELETE_LEFT, count( $kept ), count( $inv->args ), self::quoted_list( $kept ) ) );
        }
    }

    public static function delete_refusal( ?array $row ): ?string {
        if ( null === $row ) {
            return self::DELETE_UNREAD;
        }
        return $row[0] ? self::DELETE_KEPT : null;
    }

    public function get_autoload( Invocation $inv, Context $ctx ): void {
        $option = (string) $this->arg( $inv, 0 );
        $this->guard( $option, false, $ctx );

        $db       = $this->db();
        $existing = $db->get_row(
            $db->prepare(
                'SELECT `autoload` FROM ' . self::ident( $db->options ) . ' WHERE `option_name` = %s', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- the table name is quoted by ident().
                $option
            )
        );
        if ( ! $existing ) {
            $ctx->out->error( "Could not get '{$option}' option. Does it exist?" );
        }
        $ctx->out->log( (string) $existing->autoload );
    }

    public function set_autoload( Invocation $inv, Context $ctx ): void {
        $option   = (string) $this->arg( $inv, 0 );
        $autoload = (string) $this->arg( $inv, 1 );
        $this->guard( $option, true, $ctx );

        $this->write_autoload( $option, $autoload, $ctx );
    }

    private function write_autoload( string $option, string $autoload, Context $ctx ): void {
        $db       = $this->db();
        $previous = $db->get_row(
            $db->prepare(
                'SELECT `autoload`, `option_value` FROM ' . self::ident( $db->options ) . ' WHERE `option_name` = %s', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- the table name is quoted by ident().
                $option
            )
        );
        if ( ! $previous ) {
            $ctx->out->error( "Could not get '{$option}' option. Does it exist?" );
        }
        if ( $previous->autoload === $autoload ) {
            $ctx->out->success( "Autoload value passed for '{$option}' option is unchanged." );
            return;
        }

        $ctx->not_captured( self::RAW_SQL );
        $updated = $db->update(
            $db->options,
            array( 'autoload' => $autoload ),
            array( 'option_name' => $option )
        );

        if ( false === $updated ) {
            $ctx->out->error( "Could not update autoload value for '{$option}' option." );
        }

        $notoptions = $this->cache_get( 'notoptions', 'options' );
        if ( is_array( $notoptions ) && isset( $notoptions[ $option ] ) ) {
            unset( $notoptions[ $option ] );
            $this->cache_set( 'notoptions', $notoptions, 'options' );
        }

        if ( ! defined( 'WP_INSTALLING' ) ) {
            $alloptions = $this->load_alloptions();
            if ( isset( $alloptions[ $option ] ) ) {
                $alloptions[ $option ] = $previous->option_value;
                $this->cache_set( 'alloptions', $alloptions, 'options' );
            } else {
                $this->cache_set( $option, $previous->option_value, 'options' );
            }
        }

        if ( is_int( $updated ) && $updated > 0 ) {
            $ctx->mark_changed();
        } else {
            $ctx->fail_missing_target( sprintf( self::AUTOLOAD_NOT_WRITTEN, $option ) );
        }
        $ctx->out->success( "Updated autoload value for '{$option}' option." );
    }

    public function pluck( Invocation $inv, Context $ctx ): void {
        $args = array_values( $inv->args );
        $key  = (string) $args[0];
        $this->guard( $key, false, $ctx );

        $value = $this->get_option( $key );

        if ( false === $value ) {
            $ctx->note( sprintf( self::NOTE_FALSE, $key ) );
            $ctx->out->halt( 1 );
        }

        $key_path = Meta_Command::key_path( array_slice( $args, 1 ) );
        $secret   = $this->value_is_secret( $key );
        if ( ! $secret ) {
            $value = $ctx->scrubbed( $value, "option_value of '{$key}'", implode( '.', $key_path ), $key );
        }

        try {
            $value = Meta_Command::pluck_value( $value, $key_path );
        } catch ( \OutOfBoundsException $exception ) {
            $ctx->note( sprintf( self::NOTE_NO_PATH, $key ) );
            $ctx->out->halt( 1 );
        }
        if ( $secret ) {
            $value = self::MASK;
            $ctx->redacted( "option_value of '{$key}'" );
        }

        Values::print_value( $ctx->out, $value, $inv->assoc );
    }

    public function list_( Invocation $inv, Context $ctx ): void {
        $assoc_args  = $inv->assoc;
        $db          = $this->db();
        $where       = $this->list_where( $db, $assoc_args, $ctx );
        $total_bytes = Read_Value::flag( $assoc_args, 'format' ) === 'total_bytes';
        $table       = self::ident( $db->options );

        $this->check_list_names( $db, $table, $where, $assoc_args, $ctx );
        $results = $this->list_rows( $db, $table, $where, $assoc_args, $ctx );

        if ( $total_bytes ) {
            $sum = null;
            foreach ( $results as $v ) {
                $sum = (int) $sum + (int) $v->size_bytes;
            }
            $ctx->out->line( null === $sum ? '' : (string) $sum );
            return;
        }

        $fields    = isset( $assoc_args['fields'] ) ? explode( ',', (string) $assoc_args['fields'] ) : array( 'option_name', 'option_value' );
        $formatter = $this->formatter( $ctx, $assoc_args, $fields );
        $formatter->display_items( $results );
    }

    private function list_where( object $db, array $assoc_args, Context $ctx ): string {
        $pattern = '%';
        $exclude = '';
        if ( isset( $assoc_args['search'] ) ) {
            $pattern = self::like_pattern( $db, (string) $assoc_args['search'] );
            if ( ! $pattern ) {
                $ctx->out->error( sprintf( self::EMPTY_SEARCH, (string) $assoc_args['search'] ) );
            }
        }

        if ( isset( $assoc_args['exclude'] ) ) {
            $exclude = self::like_pattern( $db, (string) $assoc_args['exclude'] );
        }

        $autoload_query = isset( $assoc_args['autoload'] ) ? $this->autoload_clause( $db, $assoc_args['autoload'], $ctx ) : '';

        if ( Read_Value::flag( $assoc_args, 'transients', false ) ) {
            $transients_query = " AND (option_name LIKE '\_transient\_%' OR option_name LIKE '\_site\_transient\_%')";
        } else {
            $transients_query = " AND (option_name NOT LIKE '\_transient\_%' AND option_name NOT LIKE '\_site\_transient\_%')";
        }

        $where = '';
        if ( $pattern ) {
            $where .= $db->prepare( 'WHERE `option_name` LIKE %s', $pattern );
        }

        if ( $exclude ) {
            $where .= $db->prepare( ' AND `option_name` NOT LIKE %s', $exclude );
        }
        return $where . $autoload_query . $transients_query;
    }

    public static function like_pattern( object $db, string $value ): string {
        $pattern = self::esc_like( $db, $value );
        $pattern = str_replace( '*', '%', $pattern );
        return str_replace( '?', '_', $pattern );
    }

    private function autoload_clause( object $db, $autoload, Context $ctx ): string {
        $autoload_values = $this->autoload_values();
        $placeholders    = implode( ', ', array_fill( 0, count( $autoload_values ), '%s' ) );

        if ( 'on' === $autoload || 'yes' === $autoload ) {
            return (string) $db->prepare( ' AND autoload IN (' . $placeholders . ')', $autoload_values ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one %s per value.
        }
        if ( 'off' === $autoload || 'no' === $autoload ) {
            return (string) $db->prepare( ' AND autoload NOT IN (' . $placeholders . ')', $autoload_values ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one %s per value.
        }
        $ctx->out->error( "Value of '--autoload' should be 'on', 'off', 'yes', or 'no'." );
        return '';
    }

    private function check_list_names( object $db, string $table, string $where, array $assoc_args, Context $ctx ): void {
        $names                  = (array) $db->get_col( "SELECT `option_name` FROM {$table} {$where}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- every value in $where went through prepare(); the table name is quoted by ident().
        list( $kept, $omitted ) = self::count_kept( $names );
        $format                 = Read_Value::flag( $assoc_args, 'format' );
        if ( $kept > self::ROW_CAP && ! in_array( $format, array( 'count', 'total_bytes' ), true ) ) {
            $ctx->out->error( sprintf( self::OVER_ROW_CAP, self::ROW_CAP, $kept ) );
        }
        if ( $omitted ) {
            $ctx->out->warning( self::omitted_warning( $omitted, 'option', 'options' ) );
        }
    }

    private function list_rows( object $db, string $table, string $where, array $assoc_args, Context $ctx ): array {
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- every value in $where went through prepare(); the table name is quoted by ident().
        $rows    = (array) $db->get_results( "SELECT `option_name`,`option_value`,`autoload`,LENGTH(option_value) AS `size_bytes` FROM {$table} {$where}" );
        $results = array();
        foreach ( $rows as $row ) {
            if ( null === self::omission( (string) $row->option_name, false ) ) {
                $results[] = $row;
            }
        }

        self::order_rows( $results, Read_Value::flag( $assoc_args, 'orderby' ), Read_Value::flag( $assoc_args, 'order' ) );

        if ( true === Read_Value::flag( $assoc_args, 'unserialize', null ) ) {
            foreach ( $results as $v ) {
                if ( ! empty( $v->option_value ) ) {
                    $v->option_value = $this->maybe_unserialize( $v->option_value );
                }
            }
        }

        $listed = new Context( $ctx->out, static function () {}, static function () {
            return true;
        } );
        $names  = self::prints_value( $assoc_args ) ? $ctx : $listed;
        $acf = $this->acf_password_options( $db, $table, $results );
        foreach ( $results as $v ) {
            if ( self::key_is_secret( (string) $v->option_name ) || isset( $acf[ (string) $v->option_name ] ) ) {
                $v->option_value = self::MASK;
                $names->redacted( "option_value of '{$v->option_name}'" );
            } elseif ( isset( $v->option_value ) ) {
                $v->option_value = $names->scrubbed( $v->option_value, "option_value of '{$v->option_name}'", '', (string) $v->option_name );
            }
        }
        return $results;
    }

    private static function prints_value( array $assoc_args ): bool {
        if ( isset( $assoc_args['field'] ) ) {
            return 'option_value' === trim( (string) $assoc_args['field'] );
        }
        if ( ! isset( $assoc_args['fields'] ) ) {
            return true;
        }
        return in_array( 'option_value', array_map( 'trim', explode( ',', (string) $assoc_args['fields'] ) ), true );
    }

    private static function order_rows( array &$results, $orderby, $order ): void {
        if ( 'option_id' !== $orderby ) {
            self::sort_rows( $results, (string) $orderby, (string) $order );
        } elseif ( 'desc' === $order ) {
            krsort( $results );
        }
    }

    public function describe_add( Invocation $inv ): array {
        $key      = (string) $this->arg( $inv, 0 );
        $new      = self::described_value( $inv, $this->arg( $inv, 1 ) );
        $autoload = in_array( Read_Value::flag( $inv->assoc, 'autoload' ), array( 'no', 'off' ), true ) ? 'no' : 'yes';
        $current  = $this->get_option( $key );
        if ( false !== $current ) {
            return array( sprintf( "Option '%s': %s → add refused: it already exists", $key, self::stored( $current, $this->shown( $key, $current ) ) ) );
        }
        return array( sprintf( "Option '%s': (not set) → add %s (autoload %s)", $key, $this->shown( $key, $new ), $autoload ) );
    }

    public function describe_update( Invocation $inv ): array {
        $key      = (string) $this->arg( $inv, 0 );
        $new      = self::described_value( $inv, $this->arg( $inv, 1 ) );
        $autoload = Read_Value::flag( $inv->assoc, 'autoload' );
        $current  = $this->get_option( $key );
        $line     = sprintf( "Option '%s': %s → %s", $key, false === $current ? '(not set)' : self::stored( $current, $this->shown( $key, $current ) ), $this->shown( $key, $new ) );
        if ( in_array( $autoload, array( 'on', 'off', 'yes', 'no' ), true ) ) {
            $line .= ', autoload ' . $autoload;
        }
        return array( $line );
    }

    public function describe_patch( Invocation $inv ): array {
        $args   = array_values( $inv->args );
        $action = (string) $args[0];
        $key    = (string) $args[1];
        $path   = array_slice( $args, 2 );
        $value  = 'delete' === $action ? null : ( count( $path ) > 1 ? array_pop( $path ) : null );
        if ( null !== $value && 'json' === Read_Value::flag( $inv->assoc, 'format' ) ) {
            $decoded = json_decode( (string) $value, true );
            $value   = null === $decoded ? $value : $decoded;
        }
        $current = $this->get_option( $key );
        $shown   = self::path_is_secret( $path, $value ) ? self::MASK : $this->shown( $key, $value );
        $effect  = 'delete' === $action ? 'delete ' . implode( '.', $path ) : $action . ' ' . implode( '.', $path ) . ' = ' . $shown;
        return array( sprintf( "Option '%s': %s → %s", $key, false === $current ? '(not set)' : self::stored( $current, $this->shown( $key, $current ) ), $effect ) );
    }

    public function describe_delete( Invocation $inv ): array {
        $lines = array();
        foreach ( array_values( $inv->args ) as $key ) {
            $key     = (string) $key;
            $current = $this->get_option( $key );
            $lines[] = false === $current
                ? sprintf( "Option '%s': (not set) → nothing to delete", $key )
                : sprintf( "Option '%s': %s → delete", $key, self::stored( $current, $this->shown( $key, $current ) ) );
        }
        return $lines;
    }

    public function describe_set_autoload( Invocation $inv ): array {
        $option   = (string) $this->arg( $inv, 0 );
        $autoload = (string) $this->arg( $inv, 1 );
        $db       = $this->db();
        $previous = $db->get_row(
            $db->prepare(
                'SELECT `autoload` FROM ' . self::ident( $db->options ) . ' WHERE `option_name` = %s', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- the table name is quoted by ident().
                $option
            )
        );
        if ( ! $previous ) {
            return array( sprintf( "Option '%s': (not set) → nothing to change", $option ) );
        }
        return array( sprintf( "Option '%s': autoload '%s' → '%s'", $option, (string) $previous->autoload, $autoload ) );
    }

    public function is_site_setting( Invocation $inv ): bool {
        return 'option update' === $inv->command && null !== self::site_setting_argument( (string) $this->arg( $inv, 0 ) );
    }

    public static function site_setting_argument( string $key ): ?string {
        $lc = \Easy_MCP_AI\Ascii::lower( trim( $key ) );
        foreach ( self::SITE_SETTINGS as $option => $argument ) {
            if ( \Easy_MCP_AI\Ascii::lower( $option ) === $lc ) {
                return $argument;
            }
        }
        return null;
    }

    private function value_is_secret( string $key ): bool {
        return self::key_is_secret( $key ) || \Easy_MCP_AI\Tools\ACF\Acf_Password_Values::is_password_reference( $this->get_option( '_' . $key ) );
    }

    private function shown( string $key, $value ): string {
        return $this->value_is_secret( $key ) ? self::MASK : self::preview( $key, $value );
    }

    private function acf_password_options( object $db, string $table, array $rows ): array {
        if ( array() === $rows || ( array() === \Easy_MCP_AI\Tools\ACF\Acf_Password_Values::field_keys() && ! \Easy_MCP_AI\Tools\ACF\Acf_Password_Values::keys_unread() ) ) {
            return array();
        }
        $names = array();
        foreach ( $rows as $row ) {
            $names[ '_' . (string) $row->option_name ] = (string) $row->option_name;
        }
        $found = array();
        foreach ( array_chunk( array_keys( $names ), 200 ) as $chunk ) {
            $read = new \Easy_MCP_AI\Database_Read( $db );
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- the table name is quoted by ident(); one placeholder per name.
            $references = (array) $db->get_results( $db->prepare( "SELECT `option_name`,`option_value` FROM {$table} WHERE `option_name` IN (" . implode( ',', array_fill( 0, count( $chunk ), '%s' ) ) . ')', $chunk ) );
            if ( $read->failed() ) {
                foreach ( $chunk as $reference_name ) {
                    $found[ $names[ $reference_name ] ] = true;
                }
                continue;
            }
            foreach ( $references as $reference ) {
                $name = (string) ( $reference->option_name ?? '' );
                if ( isset( $names[ $name ] ) && \Easy_MCP_AI\Tools\ACF\Acf_Password_Values::is_password_reference( $reference->option_value ?? null ) ) {
                    $found[ $names[ $name ] ] = true;
                }
            }
        }
        return $found;
    }

    public static function key_is_secret( string $key ): bool {
        if ( \Easy_MCP_AI\Credential_Names::is_secret( $key ) ) {
            return true;
        }
        if ( class_exists( '\\Easy_MCP_AI\\Text_Redactor' ) && \Easy_MCP_AI\Text_Redactor::is_sensitive_key( $key ) ) {
            return true;
        }
        if ( class_exists( '\\Easy_MCP_AI\\History\\Change_Redactor' ) && \Easy_MCP_AI\History\Change_Redactor::option_name_is_sensitive( $key ) ) {
            return true;
        }
        return self::names_credential( $key );
    }

    public static function names_credential( string $key ): bool {
        $flat = (string) preg_replace( '/[^a-z0-9]+/', '', \Easy_MCP_AI\Ascii::lower( $key ) );
        if ( 'key' === substr( $flat, -3 ) ) {
            return true;
        }
        foreach ( self::CREDENTIAL_COMPOUNDS as $compound ) {
            if ( false !== strpos( $flat, $compound ) ) {
                return true;
            }
        }
        return false;
    }

    public static function omission( string $name, bool $write ): ?string {
        if ( null === Self_Protection::option( $name, $write ) ) {
            return null;
        }
        $trimmed = trim( $name );
        if ( 1 !== preg_match( '/^[\x21-\x7E]+\z/', $trimmed ) ) {
            return 'bytes';
        }
        $lc = \Easy_MCP_AI\Ascii::lower( $trimmed );
        if ( isset( Self_Protection::SECRET_OPTIONS[ $lc ] ) || isset( Self_Protection::CONFIRMATION_OPTIONS[ $lc ] ) ) {
            return 'secret';
        }
        foreach ( Self_Protection::TRANSIENT_STORAGE_PREFIXES as $prefix ) {
            if ( 0 === strpos( $lc, $prefix ) ) {
                $base = (string) substr( $lc, strlen( $prefix ) );
                $base = 0 === strpos( $base, 'timeout_' ) ? (string) substr( $base, strlen( 'timeout_' ) ) : $base;
                if ( isset( Self_Protection::UPDATE_TRANSIENTS[ $base ] ) ) {
                    return 'update';
                }
            }
        }
        if ( $write && 1 !== preg_match( Self_Protection::NAMESPACE_PATTERN, $lc ) && \Easy_MCP_AI\Credential_Options::is_credential( $trimmed ) ) {
            return 'credential';
        }
        return 'plugin';
    }

    public static function count_kept( array $names ): array {
        $omitted = array();
        $kept    = 0;
        foreach ( $names as $name ) {
            $category = self::omission( (string) $name, false );
            if ( null === $category ) {
                ++$kept;
            } else {
                $omitted[ $category ] = ( $omitted[ $category ] ?? 0 ) + 1;
            }
        }
        return array( $kept, $omitted );
    }

    public static function omitted_warning( array $omitted, string $noun, string $nouns ): string {
        $total = array_sum( $omitted );
        return sprintf( self::OMITTED, $total, 1 === $total ? $noun : $nouns, self::omission_summary( $omitted ) );
    }

    public static function omission_summary( array $omitted ): string {
        $labels = array(
            'plugin' => array( '%d of the plugin that serves this MCP connection (its settings, state, MCP sessions and rate-limit counters)', null ),
            'secret' => array( "%d of WordPress's secret keys, salts and email confirmation keys", null ),
            'update' => array( '%d update offers WordPress fetches from WordPress.org (`plugin list`, `theme list` and `core check-update` refresh them)', '%d update offer WordPress fetches from WordPress.org (`plugin list`, `theme list` and `core check-update` refresh it)' ),
            'credential' => array( '%d that store a credential (Akismet\'s key, a connector under Settings › Connectors)', '%d that stores a credential (Akismet\'s key, a connector under Settings › Connectors)' ),
            'bytes'  => array( '%d whose names are not plain ASCII', '%d whose name is not plain ASCII' ),
        );
        $parts  = array();
        foreach ( $labels as $category => $label ) {
            if ( ! empty( $omitted[ $category ] ) ) {
                $parts[] = sprintf( 1 === $omitted[ $category ] && null !== $label[1] ? $label[1] : $label[0], $omitted[ $category ] );
            }
        }
        return implode( '; ', $parts );
    }

    public static function preview( string $key, $value ): string {
        if ( self::key_is_secret( $key ) ) {
            return self::MASK;
        }
        $value = \Easy_MCP_AI\Nested_Secrets::for_record( \Easy_MCP_AI\Credential_Options::scrub_stored( $key, $value )[0] );
        $text  = is_string( $value ) ? "'" . $value . "'" : (string) json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR );
        return self::cut_preview( $text, 120 );
    }

    public static function path_is_secret( array $path, $value ): bool {
        $parent = '';
        foreach ( $path as $element ) {
            if ( \Easy_MCP_AI\Nested_Secrets::is_secret_member( (string) $element, $parent ) ) {
                return true;
            }
            $parent = (string) $element;
        }
        $under = array( $parent => $value );
        return \Easy_MCP_AI\Nested_Secrets::for_record( $under ) !== array( $parent => \Easy_MCP_AI\Nested_Secrets::for_record( $value ) );
    }

    public static function esc_like( object $db, string $text ): string {
        if ( method_exists( $db, 'esc_like' ) ) {
            return (string) $db->esc_like( $text );
        }
        return addcslashes( $text, '_%\\' );
    }

    public static function ident( string $name ): string {
        return '`' . str_replace( '`', '``', $name ) . '`';
    }

    protected function get_option( string $key ) {
        return \get_option( $key );
    }

    protected function add_option( string $key, $value, string $autoload ): bool {
        return (bool) \add_option( $key, $value, '', $autoload );
    }

    protected function update_option( string $key, $value, ?string $autoload ): bool {
        return (bool) \update_option( $key, $value, $autoload );
    }

    protected function delete_option( string $key ): bool {
        return (bool) \delete_option( $key );
    }

    protected function sanitize_option( string $key, $value ) {
        return \sanitize_option( $key, $value );
    }

    protected function stored_row( string $key ): ?array {
        return $this->named_row( self::written_key( $key ) );
    }

    public static function raw_row( $db, string $name, bool $sitemeta, int $network_id ): ?array {
        $read = new Database_Read( $db );
        if ( $sitemeta ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the stored row is the answer; the table name is $wpdb's.
            $column = $db->get_col( $db->prepare( "SELECT meta_value FROM `{$db->sitemeta}` WHERE meta_key = %s AND site_id = %d", $name, $network_id ) );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the stored row is the answer; the table name is $wpdb's.
            $column = $db->get_col( $db->prepare( "SELECT option_value FROM `{$db->options}` WHERE option_name = %s", $name ) );
        }
        if ( $read->failed() ) {
            return null;
        }
        $column = is_array( $column ) ? array_values( $column ) : array();
        return $column ? array( true, (string) $column[0] ) : array( false, '' );
    }

    protected function named_row( string $name ): ?array {
        $db   = $this->db();
        $read = new Database_Read( $db );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the stored row is the answer; the table name is $wpdb's.
        $rows = $db->get_results( $db->prepare( "SELECT option_value, autoload FROM `{$db->options}` WHERE option_name = %s", $name ), ARRAY_N );
        if ( $read->failed() ) {
            return null;
        }
        $rows = is_array( $rows ) ? array_values( $rows ) : array();
        if ( ! $rows ) {
            return array( false, '', null );
        }
        $row = array_values( (array) $rows[0] );
        return array( true, (string) $row[0], isset( $row[1] ) ? (string) $row[1] : null );
    }

    public static function written_key( string $key ): string {
        $key = trim( $key );
        if ( isset( self::DEPRECATED_KEYS[ $key ] ) && ! ( function_exists( 'wp_installing' ) && \wp_installing() ) ) {
            return self::DEPRECATED_KEYS[ $key ];
        }
        return $key;
    }

    private function written_value( string $key, $passed, $current ) {
        $key   = self::written_key( $key );
        $value = $this->sanitize_option( $key, $passed );
        return $this->default_option( $key ) === $current ? $this->sanitize_option( $key, $value ) : $value;
    }

    protected function default_option( string $key ) {
        return \apply_filters( "default_option_{$key}", false, $key, false ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- core's own filter, read as update_option() reads it.
    }

    protected function autoload_as_stored( string $key, string $autoload ): string {
        if ( function_exists( 'wp_determine_option_autoload_value' ) ) {
            return (string) \wp_determine_option_autoload_value( self::written_key( $key ), null, '', $autoload );
        }
        return 'no' === $autoload ? 'no' : 'yes';
    }

    private function autoload_refusal( ?array $row, string $key, string $autoload ): ?array {
        if ( null === $row || ( $row[2] ?? null ) === $this->autoload_as_stored( $key, $autoload ) ) {
            return null;
        }
        return array( self::WRITE_AUTOLOAD, true );
    }

    private function note_unless_row_holds( Context $ctx, array $before, string $key, $value, string $noun, string $named, string $format = self::READ_DIFFERS ): void {
        $stored = $this->sanitize_option( $key, $before[0] ? \maybe_unserialize( $before[1] ) : false );
        self::note_unless_held( $ctx, $value, $stored, $noun, $named, $format );
    }

    public static function note_unless_held( Context $ctx, $value, $stored, string $noun, string $named, string $format = self::READ_DIFFERS ): void {
        if ( serialize( $value ) !== serialize( $stored ) ) { // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize
            $ctx->note( sprintf( $format, $noun, $named ) );
        }
    }

    private function refuse_false_write( Context $ctx, string $key, array $before, string $noun, string $named ): void {
        self::refuse_changed_after_false( $ctx, $this->stored_row( $key ), $before, $noun, $named );
    }

    public static function refuse_changed_after_false( Context $ctx, ?array $after, array $before, string $noun, string $named ): void {
        if ( null === $after ) {
            $ctx->not_known( sprintf( self::FALSE_UNREAD, $noun, $named ) );
        }
        if ( $after !== $before ) {
            $ctx->mark_changed();
            $ctx->out->error( sprintf( self::FALSE_CHANGED, $noun, $named ) );
        }
    }

    private function stored_row_before( Context $ctx, string $key, string $noun, string $named ): array {
        $before = $this->stored_row( $key );
        if ( null === $before ) {
            $ctx->out->error( sprintf( self::WRITE_UNBASED, $noun, $named ) );
        }
        return $before;
    }

    public static function stored_text( $value ): string {
        return (string) \maybe_serialize( $value );
    }

    public static function write_refusal( ?array $row, array $before, $expected ): ?array {
        if ( null === $row ) {
            return array( self::WRITE_UNREAD, true );
        }
        if ( $row[0] && self::stored_text( $expected ) === $row[1] ) {
            return null;
        }
        if ( ! $row[0] ) {
            return array( self::WRITE_MISSING, $before[0] );
        }
        if ( $before === $row ) {
            return array( self::WRITE_STOPPED, false );
        }
        return array( self::WRITE_FILTERED, true );
    }

    public static function path_refusal( ?array $row, array $before, string $action, array $key_path, $patched ): ?array {
        if ( null === $row ) {
            return array( self::WRITE_UNREAD, true );
        }
        if ( $row[0] && self::stored_text( $patched ) === $row[1] ) {
            return null;
        }
        $stored  = $row[0] ? \maybe_unserialize( $row[1] ) : false;
        $changed = $before !== $row;
        try {
            $node  = Meta_Command::pluck_value( $stored, $key_path );
            $found = true;
        } catch ( \OutOfBoundsException $e ) {
            $node  = null;
            $found = false;
        }
        if ( 'delete' === $action ) {
            return $found ? array( $changed ? self::PATH_KEPT : self::WRITE_STOPPED, $changed ) : null;
        }
        try {
            $sent = Meta_Command::pluck_value( $patched, $key_path );
        } catch ( \OutOfBoundsException $e ) {
            return null;
        }
        if ( $found && serialize( $sent ) === serialize( $node ) ) { // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- a strict comparison of two values, never stored.
            return null;
        }
        return array( $changed ? self::PATH_OTHER : self::WRITE_STOPPED, $changed );
    }

    public static function refuse_markup( Context $ctx, $value, $stored, string $named ): void {
        if ( \current_user_can( 'unfiltered_html' ) ) {
            return;
        }
        $lost = \Easy_MCP_AI\Html_Loss::introduced( $value, $stored );
        if ( array() !== $lost ) {
            $listed = \Easy_MCP_AI\Html_Loss::listed( $lost );
            $ctx->out->err( sprintf( self::WRITE_MARKUP_WHY, $listed, \Easy_MCP_AI\Html_Loss::reason() ) . "\n" );
            $ctx->out->error( \Easy_MCP_AI\MCP\Refusal_Text::fit( self::WRITE_MARKUP, array( $named, $listed, \Easy_MCP_AI\Html_Loss::short_reason() ), 1 ) );
        }
    }

    public static function refuse_unstored( Context $ctx, ?array $refusal, string $noun, string $named ): void {
        if ( null === $refusal ) {
            return;
        }
        if ( $refusal[1] ) {
            $ctx->mark_changed();
        }
        $ctx->out->error( sprintf( $refusal[0], $noun, $named ) );
    }

    protected function db(): object {
        global $wpdb;
        return $wpdb;
    }

    protected function cache_get( string $key, string $group ) {
        return \wp_cache_get( $key, $group );
    }

    protected function cache_set( string $key, $value, string $group ): void {
        \wp_cache_set( $key, $value, $group );
    }

    protected function autoload_values(): array {
        return function_exists( 'wp_autoload_values_to_autoload' ) ? (array) \wp_autoload_values_to_autoload() : array( 'on', 'yes' );
    }

    protected function wp_version(): string {
        return isset( $GLOBALS['wp_version'] ) ? (string) $GLOBALS['wp_version'] : '';
    }

    protected function load_alloptions(): array {
        return (array) \wp_load_alloptions( true );
    }

    protected function maybe_unserialize( $value ) {
        return \maybe_unserialize( $value );
    }

    protected function settings_screen_options(): array {
        $allowed = self::SETTINGS_SCREENS;
        if ( \apply_filters( 'enable_post_by_email_configuration', true ) ) {
            $allowed['writing'][] = 'mailserver_url';
            $allowed['writing'][] = 'mailserver_port';
            $allowed['writing'][] = 'mailserver_login';
            $allowed['writing'][] = 'mailserver_pass';
        }
        $utf8 = function_exists( 'is_utf8_charset' ) ? \is_utf8_charset() : in_array( strtolower( (string) \get_option( 'blog_charset' ) ), array( 'utf8', 'utf-8' ), true );
        if ( ! $utf8 ) {
            $allowed['reading'][] = 'blog_charset';
        }
        if ( (int) \get_site_option( 'initial_db_version' ) < 32453 ) {
            $allowed['writing'][] = 'use_smilies';
            $allowed['writing'][] = 'use_balanceTags';
        }
        $allowed = (array) \apply_filters( 'allowed_options', $allowed );
        $names   = array();
        foreach ( $allowed as $page ) {
            foreach ( (array) $page as $name ) {
                $names[] = (string) $name;
            }
        }
        foreach ( $this->registered_setting_names() as $name ) {
            $names[] = (string) $name;
        }
        return array_values( array_unique( $names ) );
    }

    protected function registered_setting_names(): array {
        return function_exists( 'get_registered_settings' ) ? array_map( 'strval', array_keys( (array) \get_registered_settings() ) ) : array();
    }

    protected function option_is_recordable( string $name ): bool {
        if ( ! class_exists( '\\Easy_MCP_AI\\History\\Change_Recorder' ) ) {
            return true;
        }
        return \Easy_MCP_AI\History\Change_Recorder::option_is_recordable( trim( $name ) );
    }

    private function guard( string $key, bool $write, Context $ctx ): void {
        $refusal = Self_Protection::option( $key, $write );
        if ( null !== $refusal ) {
            $ctx->out->error( $refusal );
        }
        if ( $write ) {
            $argument = self::site_setting_argument( $key );
            if ( null !== $argument ) {
                $ctx->out->error( sprintf( self::SITE_SETTING, trim( $key ), $argument ) );
            }
        }
    }

    private function guard_network( string $key, Context $ctx ): void {
        if ( ! \is_multisite() ) {
            return;
        }
        if ( \is_super_admin() && \current_user_can( 'manage_network_options' ) ) {
            return;
        }
        if ( in_array( $key, $this->settings_screen_options(), true ) ) {
            return;
        }
        $ctx->out->error( sprintf( self::NOT_REGISTERED, $key ) );
    }

    private function note_recording( string $key, Context $ctx ): void {
        if ( ! $this->option_is_recordable( $key ) ) {
            $ctx->not_captured( sprintf( self::NOT_RECORDED, trim( $key ) ) );
        }
    }

    private function arg( Invocation $inv, int $index ): string {
        $args = array_values( $inv->args );
        return isset( $args[ $index ] ) ? $args[ $index ] : '';
    }

    private static function described_value( Invocation $inv, string $raw ) {
        if ( 'json' === Read_Value::flag( $inv->assoc, 'format' ) ) {
            $decoded = json_decode( (string) $raw, true );
            return null === $decoded ? $raw : $decoded;
        }
        return $raw;
    }

    private static function quoted_list( array $names ): string {
        $quoted = array();
        foreach ( $names as $name ) {
            $quoted[] = "'" . $name . "'";
        }
        return implode( ', ', $quoted );
    }

    private static function sort_rows( array &$rows, string $orderby, string $order ): void {
        usort(
            $rows,
            static function ( object $a, object $b ) use ( $orderby, $order ): int {
                $x = isset( $a->$orderby ) ? $a->$orderby : null;
                $y = isset( $b->$orderby ) ? $b->$orderby : null;
                return 'asc' === $order
                    ? $x <=> $y
                    : $y <=> $x;
            }
        );
    }
}
