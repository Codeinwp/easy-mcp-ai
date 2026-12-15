<?php
namespace Easy_MCP_AI\Cli_Router\Handlers;

use Easy_MCP_AI\Cli_Router\Capability_Grants;
use Easy_MCP_AI\Cli_Router\Command_Handler;
use Easy_MCP_AI\Cli_Router\Confirm;
use Easy_MCP_AI\Cli_Router\Context;
use Easy_MCP_AI\Cli_Router\Fetchers;
use Easy_MCP_AI\Cli_Router\Formatter;
use Easy_MCP_AI\Cli_Router\Invocation;
use Easy_MCP_AI\Cli_Router\Read_Value;
use Easy_MCP_AI\Cli_Router\Redactor;
use Easy_MCP_AI\Cli_Router\Self_Protection;
use Easy_MCP_AI\Database_Read;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Site_Handler extends Command_Handler {

    const NOT_MULTISITE = 'This is not a multisite installation.';

    const MAIN_SITE = 'You are not allowed to change the main site.';

    const IDS_OR_SLUG = 'Please specify one or more IDs of sites, or pass the slug for a single site using --slug.';

    const SLUG_MISSING = "Could not find site with slug '%s'.";

    const ROW_CAP = 1000;

    const CHUNK = 500;

    const STATUS = array(
        'activate'   => array( 'deleted', 0 ),
        'archive'    => array( 'archived', 1 ),
        'deactivate' => array( 'deleted', 1 ),
        'mature'     => array( 'mature', 1 ),
        'private'    => array( 'public', 0 ),
        'public'     => array( 'public', 1 ),
        'spam'       => array( 'spam', 1 ),
        'unarchive'  => array( 'archived', 0 ),
        'unmature'   => array( 'mature', 0 ),
        'unspam'     => array( 'spam', 0 ),
    );

    const LOCKS_OUT = array( 'archive', 'deactivate', 'spam' );

    const FILTERS = array( 'domain', 'path', 'public', 'archived', 'mature', 'spam', 'deleted', 'lang_id' );

    const NUMERIC_FIELDS = array( 'blog_id', 'site_id', 'public', 'archived', 'mature', 'spam', 'deleted', 'lang_id' );

    const RESERVED_FALLBACK = array( 'page', 'comments', 'blog', 'files', 'feed', 'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'embed' );

    const EMPTY_CAPS_FLOOR = array( 'delete_posts', 'delete_others_posts', 'delete_published_posts', 'delete_private_posts', 'delete_pages', 'delete_others_pages', 'delete_published_pages', 'delete_private_pages', 'moderate_comments', 'manage_categories', 'manage_links' );

    const POST_DELETE_CAPS = array( 'delete_posts', 'delete_others_posts', 'delete_published_posts', 'delete_private_posts' );

    const OTHER_NETWORK      = 'site %1$s belongs to network %2$d, and wp_cli_run acts only on the sites of the network this MCP connection belongs to (network %3$d): a super admin of one network is not one of another.';
    const OTHER_NETWORK_LIST = 'wp_cli_run lists only the sites of the network this MCP connection belongs to (network %1$d); --%2$s=%3$s names another network, whose super admins may differ.';
    const OTHER_NETWORK_NEW  = 'wp_cli_run creates sites only on the network this MCP connection belongs to (network %1$d); --network_id=%2$s names another network, whose super admins may differ.';
    const UNKNOWN_FILTER     = "'site list' cannot filter by --%s: WP-CLI would ignore it and list every site. Filter by one of: network, site__in, site_user, blog_id, registered, last_updated, %s.";
    const OVER_ROW_CAP       = "wp_cli_run lists at most %1\$d sites in one 'site list', and %2\$d match. Narrow it with --site__in, --site_user or a filter (--blog_id, --domain, --public, --archived, …), or ask for --format=count.";
    const STATUS_REFUSED     = 'Site %s was not updated: WordPress refused the change.';
    const TRUNCATE_FAILED    = 'site empty stopped at %1$s: %2$d tables were emptied before it and nothing after it was changed, because the database refused TRUNCATE TABLE: %3$s';
    const DEFAULT_TERMS      = "site empty emptied every content table, but the default category 'Uncategorized' it re-creates is not confirmed as stored (%s), so the sticky posts and privacy policy page options were not reset either.";
    const RESET_NOT_STORED   = 'site empty emptied every content table, but the database does not hold the reset value of %s afterwards (the write was refused, or a hook wrote another value), so it may still name a post that no longer exists (GitHub #1448).';
    const RESET_UNREAD       = 'site empty emptied every content table, but reading back %s failed, so whether its reset was stored is unknown: check it before relying on it (GitHub #1448).';
    const CHILDREN_KEPT      = 'site empty emptied every content table, but the database may still hold a term hierarchy in %s (it was not deleted, or could not be read back): WordPress reads an old hierarchy from it until a term of that taxonomy is next saved.';
    const TERM_LIST_UNREAD   = 'site empty emptied every content table, but the list of terms could not be read before it, so no {taxonomy}_children option was deleted: one still stored may hold an old term hierarchy, which WordPress reads until a term of that taxonomy is next saved.';
    const DELETE_STOPPED     = 'WordPress did not delete site %d: it still exists and is not marked as deleted. A plugin or theme on this site may have stopped it. Its users may already have been removed from it.';
    const DROP_STOPPED       = 'WordPress did not delete site %d: it and its tables are still there. A plugin or theme on this site may have stopped it (a wp_validate_site_deletion callback).';
    const DROP_PART          = 'WordPress did not finish deleting site %d: its tables were dropped and its users removed, but its row is still in wp_blogs (the row delete failed). Check it under Network Admin.';
    const DROP_UNKNOWN       = 'WordPress did not delete site %d: its row is still there, and its tables could not be compared before and after, so whether its content was removed is not known.';
    const DELETE_UNKNOWN     = 'WordPress was asked to delete site %d, but a database error stopped the site being read back, so whether it was deleted is not known. Check it under Network Admin > Sites.';
    const STATUS_UNKNOWN     = 'Site %s was updated, but a database error stopped its status being read back, so whether the change was stored is not known.';
    const TABLES_KEPT        = "WordPress kept site %d's tables: it marked the site as deleted and removed its users instead (wpmu_delete_blog() never drops a site's tables while ms_files_rewriting is on and upload_path is empty). WP-CLI prints the same Success line.";

    const NOT_CAPTURED_STATUS = "Site status flags in the network's sites table (wp_blogs): change history does not record them.";
    const NOT_CAPTURED_CREATE = "The new site's tables, its wp_blogs row and its default content: change history does not record them (a user created for it is recorded).";
    const PRIMARY_SITE_NOT_STORED = 'WordPress did not store site %1$d as the primary site of user %2$d (the primary_blog user option). The site itself was created.';
    const CREATED_SETUP_STOPPED = 'Site %1$d was created (%2$s), but its setup was stopped: %3$s The site exists; do not create it again.';
    const NOT_CAPTURED_DELETE = "Dropping a site's tables and its wp_blogs row: change history does not record it, and the site's own audit log and change history are dropped with it.";
    const NOT_CAPTURED_EMPTY  = 'TRUNCATE of the posts, postmeta, comments, commentmeta, terms, term_taxonomy, term_relationships, termmeta and links tables, and the direct DELETE of the <taxonomy>_children options: change history never records them; only the option writes (sticky_posts, wp_page_for_privacy_policy) can be.';

    private $children_taxonomies = array();

    public function preflight_multisite( Invocation $inv, Context $ctx ): void {
        if ( ! $this->is_multisite() ) {
            $ctx->out->error( self::NOT_MULTISITE );
        }
    }

    public function preflight_list( Invocation $inv, Context $ctx ): void {
        $this->preflight_multisite( $inv, $ctx );
        self::refuse_unknown_filters( $inv, $ctx );
    }

    private static function refuse_unknown_filters( Invocation $inv, Context $ctx ): void {
        $named = array();
        foreach ( (array) $inv->leaf['params'] as $param ) {
            if ( isset( $param['name'] ) && in_array( $param['type'], array( 'assoc', 'flag' ), true ) ) {
                $named[ (string) $param['name'] ] = true;
            }
        }
        foreach ( array_keys( $inv->assoc ) as $key ) {
            $key = (string) $key;
            if ( ! isset( $named[ $key ] ) && ! in_array( $key, self::FILTERS, true ) ) {
                $ctx->out->error( sprintf( self::UNKNOWN_FILTER, $key, implode( ', ', self::FILTERS ) ) );
            }
        }
    }

    public function preflight_delete( Invocation $inv, Context $ctx ): void {
        $this->preflight_multisite( $inv, $ctx );
        $blog = $this->resolve_delete( $inv, $ctx );
        if ( ! Read_Value::flag( $inv->assoc, 'keep-tables' ) ) {
            $this->refuse_theme_posts( $ctx, 'Deleting the site', (int) $blog->blog_id );
        }
        Confirm::ask( $inv, $ctx, "Are you sure you want to delete the '" . $this->trailingslashit( (string) $blog->siteurl ) . "' site?" );
    }

    public function preflight_empty( Invocation $inv, Context $ctx ): void {
        foreach ( $this->empty_caps() as $cap ) {
            if ( 'manage_links' === $cap ) {
                if ( ! $this->holds_capability( $cap ) ) {
                    $ctx->out->error( sprintf( 'Sorry, you are not allowed to do this: wp_cli_run needs the %s capability for this command.', $cap ) );
                }
                continue;
            }
            $ctx->require_cap( $cap );
        }
        $this->refuse_theme_posts( $ctx, 'Emptying the site', 0 );
        Confirm::ask( $inv, $ctx, self::empty_question( $this->site_url() ) );
    }

    private function refuse_theme_posts( Context $ctx, string $doing, int $blog_id ): void {
        $refusal = $this->theme_post_refusal( $doing, $blog_id );
        if ( null !== $refusal ) {
            $ctx->out->error( $refusal );
        }
    }

    protected function theme_post_refusal( string $doing, int $blog_id ): ?string {
        $refusal = \Easy_MCP_AI\Tools\Theme_Posts::raw_write_refusal_on( $blog_id, $doing );
        return null === $refusal ? null : trim( $refusal->getMessage() . ' ' . $refusal->get_details() );
    }

    public function empty_caps(): array {
        $caps = self::EMPTY_CAPS_FLOOR;
        foreach ( $this->post_type_objects() as $type ) {
            $cap = isset( $type->cap ) ? (array) $type->cap : array();
            $map = ! empty( $type->map_meta_cap );
            foreach ( $map ? self::POST_DELETE_CAPS : array( 'delete_post' ) as $key ) {
                if ( isset( $cap[ $key ] ) ) {
                    $caps[] = (string) $cap[ $key ];
                }
            }
        }
        foreach ( $this->taxonomy_objects() as $taxonomy ) {
            $cap = isset( $taxonomy->cap ) ? (array) $taxonomy->cap : array();
            if ( isset( $cap['delete_terms'] ) ) {
                $caps[] = (string) $cap['delete_terms'];
            }
        }
        return array_values( array_unique( array_filter( $caps, 'strlen' ) ) );
    }

    private static function empty_question( string $site_url ): string {
        return "Are you sure you want to empty the site at '" . $site_url . "' of all posts, links, comments, and terms?";
    }

    public function status( Invocation $inv, Context $ctx ): void {
        $sub = (string) $inv->leaf['name'];
        list( $pref, $value ) = self::STATUS[ $sub ];
        $args = array_values( $inv->args );

        $this->check_site_ids_and_slug( $args, $inv->assoc, $ctx );
        $ids = $this->get_sites_ids( $args, $inv->assoc, $ctx );

        $network = $this->current_network_id();
        foreach ( $ids as $site_id ) {
            $site = $this->site_row( $site_id );
            if ( ! $site ) {
                continue;
            }
            $this->guard_network( $site, $network, $ctx );
            if ( in_array( $sub, self::LOCKS_OUT, true ) && ! $this->is_main_site( (int) $site->blog_id ) ) {
                $refusal = Self_Protection::current_site( (int) $site->blog_id );
                if ( null !== $refusal ) {
                    $ctx->out->error( $refusal );
                }
            }
        }

        $ctx->not_captured( self::NOT_CAPTURED_STATUS );
        $value  = (int) $value;
        $action = self::action( $pref, $value );
        foreach ( $ids as $site_id ) {
            $site = $this->site_check( $site_id, $ctx );

            if ( $this->is_main_site( (int) $site->blog_id ) ) {
                $ctx->out->warning( self::MAIN_SITE );
                continue;
            }

            $old_value = (int) $this->get_blog_status( (int) $site->blog_id, $pref );

            if ( $value === $old_value ) {
                $ctx->out->warning( "Site {$site->blog_id} already {$action}." );
                continue;
            }

            if ( false === $this->update_blog_status( (int) $site->blog_id, $pref, $value ) ) {
                $ctx->out->warning( sprintf( self::STATUS_REFUSED, $site->blog_id ) );
                continue;
            }
            $stored = $this->stored_site( (int) $site->blog_id );
            if ( null === $stored ) {
                $ctx->not_known( sprintf( self::STATUS_UNKNOWN, $site->blog_id ) );
            }
            if ( ! $stored[0] || ! isset( $stored[1]->{$pref} ) || (string) $value !== (string) $stored[1]->{$pref} ) {
                $ctx->out->warning( sprintf( self::STATUS_REFUSED, $site->blog_id ) );
                continue;
            }
            $ctx->mark_changed();
            $ctx->out->success( "Site {$site->blog_id} {$action}." );
        }
    }

    public function describe_status( Invocation $inv ): array {
        $sub = (string) $inv->leaf['name'];
        list( $pref, $value ) = self::STATUS[ $sub ];
        $value  = (int) $value;
        $action = self::action( $pref, $value );
        $args   = array_values( $inv->args );
        $slug   = Read_Value::flag( $inv->assoc, 'slug', false );
        $ids    = $args;
        if ( $slug && ! $args ) {
            $id  = $this->get_id_from_blogname( trim( (string) $slug, '/' ) );
            $ids = null === $id ? array() : array( $id );
            if ( null === $id ) {
                return array( sprintf( "Slug '%s': no such site → nothing changes", $slug ) );
            }
        }
        if ( ! $ids ) {
            return array( 'No site named → nothing changes' );
        }
        $lines = array();
        foreach ( $ids as $site_id ) {
            $site = $this->site_row( $site_id );
            if ( ! $site ) {
                $lines[] = sprintf( 'Site %s: not found → the command stops here', $site_id );
                continue;
            }
            $label = sprintf( 'Site %s (%s%s)', $site->blog_id, $site->domain, $site->path );
            if ( $this->is_main_site( (int) $site->blog_id ) ) {
                $lines[] = $label . ': the main site → not changed';
                continue;
            }
            $old = (int) $this->get_blog_status( (int) $site->blog_id, $pref );
            $lines[] = $old === $value
                ? sprintf( '%s: already %s → no change', $label, $action )
                : sprintf( '%s: %s %d → %d (%s)', $label, $pref, $old, $value, $action );
        }
        return $lines;
    }

    public function list_( Invocation $inv, Context $ctx ): void {
        $assoc_args = $inv->assoc;

        if ( isset( $assoc_args['fields'] ) ) {
            $assoc_args['fields'] = preg_split( '/,[ \t]*/', (string) $assoc_args['fields'] );
        }

        $defaults   = array(
            'format' => 'table',
            'fields' => array( 'blog_id', 'url', 'last_updated', 'registered' ),
        );
        $assoc_args = array_merge( $defaults, $assoc_args );

        $query_args = self::list_query( $assoc_args );

        $this->scope_to_network( $query_args, $ctx );

        if ( isset( $assoc_args['site_user'] ) ) {
            $user_ids = $this->user_site_ids( $query_args, $assoc_args, $ctx );
            if ( empty( $user_ids ) ) {
                $formatter = new Formatter( $ctx->out, $assoc_args, array(), 'site' );
                $formatter->display_items( array() );
                return;
            }
            $query_args['site__in'] = array_values( $user_ids );
        }

        if ( isset( $query_args['site__in'] ) ) {
            $query_args['orderby'] = 'site__in';
        }

        $format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';
        if ( 'count' !== $format ) {
            $total = $this->count_sites( $query_args );
            if ( $total > self::ROW_CAP ) {
                $ctx->out->error( sprintf( self::OVER_ROW_CAP, self::ROW_CAP, $total ) );
            }
        }

        $this->display_sites( $this->rows_with_url( $query_args, (string) $format ), $assoc_args, $ctx );
    }

    private static function list_query( array $assoc_args ): array {
        $query_args = array();

        foreach ( self::FILTERS as $filter ) {
            if ( isset( $assoc_args[ $filter ] ) ) {
                $query_args[ $filter ] = $assoc_args[ $filter ];
            }
        }

        if ( isset( $assoc_args['blog_id'] ) ) {
            $query_args['site__in'] = array( $assoc_args['blog_id'] );
        }

        if ( isset( $assoc_args['site__in'] ) ) {
            $query_args['site__in'] = array_map( 'trim', explode( ',', (string) $assoc_args['site__in'] ) );
        }

        if ( isset( $assoc_args['network'] ) ) {
            $query_args['network_id'] = $assoc_args['network'];
        }

        $date_query = array();
        foreach ( array( 'registered', 'last_updated' ) as $column ) {
            if ( isset( $assoc_args[ $column ] ) && '' !== $assoc_args[ $column ] ) {
                $date_query[] = array(
                    'column'    => $column,
                    'after'     => $assoc_args[ $column ],
                    'before'    => $assoc_args[ $column ],
                    'inclusive' => true,
                );
            }
        }
        if ( ! empty( $date_query ) ) {
            $query_args['date_query'] = $date_query;
        }

        return $query_args;
    }

    private function scope_to_network( array &$query_args, Context $ctx ): void {
        $network = $this->current_network_id();
        if ( isset( $query_args['network_id'] ) ) {
            if ( (int) $query_args['network_id'] !== $network ) {
                $ctx->out->error( sprintf( self::OTHER_NETWORK_LIST, $network, 'network', is_scalar( $query_args['network_id'] ) ? (string) $query_args['network_id'] : '' ) );
            }
        } else {
            $query_args['network_id'] = (string) $network;
        }
    }

    private function user_site_ids( array $query_args, array $assoc_args, Context $ctx ): array {
        $user     = Fetchers::of( 'user' )->get_check( $assoc_args['site_user'], $ctx->out );
        $user_ids = array();

        if ( $user ) {
            foreach ( $this->get_blogs_of_user( (int) $user->ID ) as $blog ) {
                $user_ids[] = (int) $blog->userblog_id;
            }
        }

        if ( isset( $query_args['site__in'] ) ) {
            $user_ids = array_intersect( array_map( 'intval', (array) $query_args['site__in'] ), $user_ids );
        }

        return $user_ids;
    }

    private function rows_with_url( array $query_args, string $format ): \Generator {
        $offset = 0;
        do {
            $sites = $this->get_sites(
                array_merge(
                    $query_args,
                    array(
                        'count'  => false,
                        'fields' => '',
                        'number' => self::CHUNK,
                        'offset' => $offset,
                    )
                )
            );
            foreach ( $sites as $blog ) {
                if ( ! in_array( $format, array( 'count', 'ids' ), true ) ) {
                    $blog->url = $this->trailingslashit( $this->get_home_url( (int) $blog->blog_id ) );
                }
                yield $blog;
            }
            $fetched = count( $sites );
            $offset += self::CHUNK;
        } while ( self::CHUNK === $fetched );
    }

    public function get( Invocation $inv, Context $ctx ): void {
        $assoc_args = $inv->assoc;
        $args       = array_values( $inv->args );
        $site_arg   = isset( $args[0] ) ? (string) $args[0] : '';

        if ( ! is_numeric( $site_arg ) ) {
            $url_to_parse = $site_arg;
            if ( false === strpos( $url_to_parse, '://' ) ) {
                $url_to_parse = 'http://' . $url_to_parse;
            }

            $url_parts = $this->wp_parse_url( $url_to_parse );

            if ( ! isset( $url_parts['host'] ) ) {
                $ctx->out->error( 'Invalid URL: ' . Redactor::url_for_message( $site_arg ) );
            }

            $domain = (string) $url_parts['host'];
            $path   = isset( $url_parts['path'] ) ? (string) $url_parts['path'] : '/';

            if ( '/' !== substr( $path, -1 ) ) {
                $path .= '/';
            }

            $blog_id = $this->get_blog_id_from_url( $domain, $path );

            if ( ! $blog_id ) {
                $ctx->out->error( 'Could not find site with URL: ' . Redactor::url_for_message( $site_arg ) );
            }

            $site = $this->site_check( $blog_id, $ctx );
        } else {
            $site = $this->site_check( $site_arg, $ctx );
        }

        $this->guard_network( $site, $this->current_network_id(), $ctx );

        $site_data        = get_object_vars( $site );
        $site_data['url'] = $this->trailingslashit( $this->get_home_url( (int) $site->blog_id ) );

        foreach ( self::NUMERIC_FIELDS as $field ) {
            if ( isset( $site_data[ $field ] ) && is_scalar( $site_data[ $field ] ) ) {
                $site_data[ $field ] = (int) $site_data[ $field ];
            }
        }

        if ( empty( $assoc_args['fields'] ) ) {
            $fields = array( 'blog_id', 'url', 'last_updated', 'registered' );
        } else {
            $fields = is_string( $assoc_args['fields'] ) ? explode( ',', $assoc_args['fields'] ) : $assoc_args['fields'];
        }

        $formatter = new Formatter( $ctx->out, $assoc_args, $fields, 'site' );
        $formatter->display_item( $site_data );
    }

    private function display_sites( \Generator $iterator, array $assoc_args, Context $ctx ): void {
        if ( ! empty( $assoc_args['format'] ) && 'ids' === $assoc_args['format'] ) {
            $sites     = iterator_to_array( $iterator, false );
            $ids       = array();
            foreach ( $sites as $site ) {
                $ids[] = $site->blog_id;
            }
            $formatter = new Formatter( $ctx->out, $assoc_args, null, 'site' );
            $formatter->display_items( $ids );
        } else {
            $formatter = new Formatter( $ctx->out, $assoc_args, null, 'site' );
            $formatter->display_items( $iterator );
        }
    }

    public function create( Invocation $inv, Context $ctx ): void {
        $plan = $this->plan_create( $inv, $ctx, true );

        $user_id = $plan['user_id'];
        if ( ! $user_id ) {
            $password = $this->wp_generate_password( 24, false );
            $user_id  = $this->wpmu_create_user( $plan['base'], $password, $plan['email'] );
            if ( false === $user_id ) {
                $ctx->out->error( "Can't create user." );
            } else {
                $ctx->mark_changed();
                $this->wp_new_user_notification( (int) $user_id );
            }
        }

        $ctx->not_captured( self::NOT_CAPTURED_CREATE );
        try {
            $id = $this->wpmu_create_blog( $plan['domain'], $plan['path'], $this->wp_slash( $plan['title'] ), (int) $user_id, array( 'public' => $plan['public'] ), (int) $plan['network_id'] );
        } catch ( \Throwable $e ) {
            $this->stop_after_failed_setup( $plan, $e, $ctx );
            return;
        }
        if ( ! $this->is_wp_error( $id ) ) {
            $ctx->mark_changed();
            if ( ! $this->is_super_admin( (int) $user_id ) && ! $this->get_user_option( 'primary_blog', (int) $user_id ) && ! $this->update_user_option( (int) $user_id, 'primary_blog', $id, true ) ) {
                $ctx->out->warning( sprintf( self::PRIMARY_SITE_NOT_STORED, $id, $user_id ) );
            }
        } else {
            $ctx->out->error( $id->get_error_message() );
        }

        if ( Read_Value::flag( $inv->assoc, 'porcelain' ) ) {
            $ctx->out->line( (string) $id );
        } else {
            $site_url = $this->trailingslashit( $this->get_site_url( (int) $id ) );
            $ctx->out->success( "Site {$id} created: {$site_url}" );
        }
    }

    private function stop_after_failed_setup( array $plan, \Throwable $e, Context $ctx ): void {
        $id = $this->created_site_id( $plan['domain'], $plan['path'], (int) $plan['network_id'] );
        if ( null === $id ) {
            throw $e;
        }
        $ctx->mark_changed();
        try {
            $url = $this->trailingslashit( $this->get_site_url( $id ) );
        } catch ( \Throwable $lookup ) {
            $url = $plan['domain'] . $plan['path'];
        }
        $ctx->out->error( sprintf( self::CREATED_SETUP_STOPPED, $id, $url, $e->getMessage() ) );
    }

    public function describe_create( Invocation $inv ): array {
        $ctx  = self::silent_context();
        $plan = $this->plan_create( $inv, $ctx, false );
        if ( null === $plan ) {
            $errors = $ctx->out->errors();
            return array( 'New site: refused → ' . ( $errors ? (string) $errors[0] : 'nothing changes' ) );
        }
        $taken = $this->domain_exists( $plan['domain'], $plan['path'], (int) $plan['network_id'] );
        $admin = $plan['user_id']
            ? sprintf( 'existing user %d (%s)', $plan['user_id'], '' !== $plan['email'] ? $plan['email'] : 'no email' )
            : sprintf( "new user '%s' (%s), created with a random password and emailed", $plan['base'], '' !== $plan['email'] ? $plan['email'] : 'no email' );
        return array(
            sprintf(
                "New site %s%s on network %d: %s → %s, title '%s', admin %s",
                $plan['domain'],
                $plan['path'],
                (int) $plan['network_id'],
                $taken ? 'that address is taken' : 'that address is free',
                $taken ? 'the command fails' : ( $plan['public'] ? 'create it, public' : 'create it, private (not indexed)' ),
                $plan['title'],
                $admin
            ),
        );
    }

    private function plan_create( Invocation $inv, Context $ctx, bool $strict ): ?array {
        try {
            $assoc_args   = $inv->assoc;
            $current_site = $this->current_network();
            $current_id   = $this->current_network_id();

            if ( ! isset( $assoc_args['slug'] ) ) {
                $ctx->out->error( 'Either --slug or --site-url must be provided.' );
            }

            $base  = (string) $assoc_args['slug'];
            $title = (string) Read_Value::flag( $assoc_args, 'title', ucfirst( $base ) );

            $email = empty( $assoc_args['email'] ) ? '' : (string) $assoc_args['email'];

            $network = $this->plan_network( $assoc_args, $current_site, $current_id, $ctx );

            $public = ! Read_Value::flag( $assoc_args, 'private' );

            if ( ! preg_match( '|^([a-zA-Z0-9-])+$|D', $base ) ) {
                $ctx->out->error( 'Slug may only contain letters, numbers, and dashes.' );
            }
            $base = strtolower( $base );

            $this->refuse_reserved_name( $base, $ctx );

            $email = $this->plan_email( $email );

            list( $newdomain, $path ) = $this->plan_address( $base, $current_site );

            return array(
                'base'       => $base,
                'title'      => $title,
                'email'      => $email,
                'network_id' => (int) $network->id,
                'public'     => (bool) $public,
                'domain'     => $newdomain,
                'path'       => $path,
                'user_id'    => (int) $this->email_exists( $email ),
            );
        } catch ( \Easy_MCP_AI\Cli_Router\Cli_Exit $e ) {
            if ( $strict ) {
                throw $e;
            }
            return null;
        }
    }

    private function plan_network( array $assoc_args, ?object $current_site, int $current_id, Context $ctx ): ?object {
        if ( empty( $assoc_args['network_id'] ) ) {
            return $current_site;
        }
        $network = $this->get_network_row( $assoc_args['network_id'] );
        if ( false === $network ) {
            $ctx->out->error( "Network with id {$assoc_args['network_id']} does not exist." );
        }
        if ( (int) $network->id !== $current_id ) {
            $ctx->out->error( sprintf( self::OTHER_NETWORK_NEW, $current_id, (string) $assoc_args['network_id'] ) );
        }
        return $network;
    }

    private function refuse_reserved_name( string $base, Context $ctx ): void {
        if ( $this->is_subdomain_install() ) {
            return;
        }
        $subdirectory_reserved_names = $this->get_subdirectory_reserved_names();
        if ( in_array( $base, $subdirectory_reserved_names, true ) ) {
            $ctx->out->error( 'The following words are reserved and cannot be used as blog names: ' . implode( ', ', $subdirectory_reserved_names ) );
        }
    }

    private function plan_email( string $email ): string {
        $email = $this->sanitize_email( $email );
        if ( ! empty( $email ) && $this->is_email( $email ) ) {
            return $email;
        }
        $super_admins = $this->get_super_admins();
        $email        = '';
        if ( ! empty( $super_admins ) && is_array( $super_admins ) ) {
            $super_login = reset( $super_admins );
            $super_user  = $this->get_user_by( 'login', (string) $super_login );
            if ( $super_user ) {
                $email = (string) $super_user->user_email;
            }
        }
        return $email;
    }

    private function plan_address( string $base, ?object $current_site ): array {
        if ( $this->is_subdomain_install() ) {
            return array( $base . '.' . preg_replace( '|^www\.|', '', (string) $current_site->domain ), (string) $current_site->path );
        }
        return array( (string) $current_site->domain, $current_site->path . $base . '/' );
    }

    public function delete( Invocation $inv, Context $ctx ): void {
        $blog = $this->resolve_delete( $inv, $ctx );

        $site_url = $this->trailingslashit( (string) $blog->siteurl );

        Confirm::ask( $inv, $ctx, "Are you sure you want to delete the '{$site_url}' site?" );
        $drop = ! Read_Value::flag( $inv->assoc, 'keep-tables' );
        if ( $drop ) {
            $this->refuse_theme_posts( $ctx, 'Deleting the site', (int) $blog->blog_id );
        }

        $ctx->not_captured( self::NOT_CAPTURED_DELETE );
        $blog_id = (int) $blog->blog_id;
        $drops = $drop && ! $this->drop_falls_back( $blog_id, $blog );
        $tables_before = $drops ? $this->site_tables_remain( $blog_id ) : null;
        $did_delete = $this->wpmu_delete_blog( $blog_id, $drop );
        if ( false === $did_delete ) {
            $ctx->mark_changed();
            $ctx->out->error( "The site at '{$site_url}' could not be deleted." );
        }
        $stored = $this->stored_site( $blog_id );
        if ( null === $stored ) {
            $ctx->not_known( sprintf( self::DELETE_UNKNOWN, $blog_id ) );
        }
        if ( $stored[0] && $drops ) {
            $remain = $this->site_tables_remain( $blog_id );
            if ( true === $tables_before && false === $remain ) {
                $ctx->mark_changed();
                $ctx->out->error( sprintf( self::DROP_PART, $blog_id ) );
            }
            if ( true === $tables_before && true === $remain ) {
                $ctx->out->error( sprintf( self::DROP_STOPPED, $blog_id ) );
            }
            $ctx->not_known( sprintf( self::DROP_UNKNOWN, $blog_id ) );
        }
        if ( ! $drops ) {
            $ctx->mark_changed();
        }
        if ( $stored[0] && '1' !== (string) ( $stored[1]->deleted ?? '' ) ) {
            $ctx->out->error( sprintf( self::DELETE_STOPPED, $blog_id ) );
        }
        $ctx->mark_changed();
        if ( $drop && $stored[0] ) {
            $ctx->note( sprintf( self::TABLES_KEPT, $blog_id ) );
        }

        $ctx->out->success( "The site at '{$site_url}' was deleted." );
    }

    public function describe_delete( Invocation $inv ): array {
        $ctx = self::silent_context();
        try {
            $blog = $this->resolve_delete( $inv, $ctx );
        } catch ( \Easy_MCP_AI\Cli_Router\Cli_Exit $e ) {
            $errors = $ctx->out->errors();
            return array( 'Site delete: refused → ' . ( $errors ? (string) $errors[0] : 'nothing changes' ) );
        }
        $effect = Read_Value::flag( $inv->assoc, 'keep-tables' )
            ? 'mark it as deleted and remove every user from it, keeping its tables'
            : 'delete it, drop its tables and delete its uploads directory';
        return array( sprintf( "Site %d '%s' (network %d): exists → %s", (int) $blog->blog_id, $this->trailingslashit( (string) $blog->siteurl ), (int) $blog->site_id, $effect ) );
    }

    private function resolve_delete( Invocation $inv, Context $ctx ): object {
        $assoc_args = $inv->assoc;
        $args       = array_values( $inv->args );

        if ( isset( $assoc_args['slug'] ) ) {
            $blog_id = $this->get_id_from_blogname( (string) $assoc_args['slug'] );
            if ( null === $blog_id ) {
                $ctx->out->error( sprintf( self::SLUG_MISSING, $assoc_args['slug'] ) );
            }
            if ( $this->is_main_site( (int) $blog_id ) ) {
                $ctx->out->error( 'You cannot delete the root site.' );
            }
            $blog = $this->get_blog_details( $blog_id );
        } else {
            if ( empty( $args ) ) {
                $ctx->out->error( 'Need to specify a blog id.' );
            }

            $blog_id = $args[0];

            if ( $this->is_main_site( (int) $blog_id ) ) {
                $ctx->out->error( 'You cannot delete the root site.' );
            }

            $blog = $this->get_blog_details( $blog_id );
        }

        if ( ! $blog ) {
            $ctx->out->error( 'Site not found.' );
        }

        $this->guard_network( $blog, $this->current_network_id(), $ctx );
        $refusal = Self_Protection::current_site( (int) $blog->blog_id );
        if ( null !== $refusal ) {
            $ctx->out->error( $refusal );
        }
        $ctx->require_cap( 'delete_site', (int) $blog->blog_id );
        return $blog;
    }

    public function empty_( Invocation $inv, Context $ctx ): void {
        Confirm::ask( $inv, $ctx, self::empty_question( $this->site_url() ) );
        $this->refuse_theme_posts( $ctx, 'Emptying the site', 0 );

        $ctx->not_captured( self::NOT_CAPTURED_EMPTY );
        $emptied = 0;
        foreach ( array( 'empty_posts', 'empty_links', 'empty_comments', 'empty_taxonomies' ) as $step ) {
            foreach ( $this->{$step}() as $table ) {
                $refused = $this->truncate_table( (string) $table );
                if ( null !== $refused ) {
                    if ( $emptied > 0 ) {
                        $this->wp_cache_flush();
                    }
                    $ctx->out->error( sprintf( self::TRUNCATE_FAILED, (string) $table, $emptied, $refused ) );
                }
                ++$emptied;
                $ctx->mark_changed();
            }
        }
        $refused = $this->insert_default_terms();
        if ( null !== $refused ) {
            $this->wp_cache_flush();
            $ctx->out->error( sprintf( self::DEFAULT_TERMS, $refused ) );
        }
        $this->reset_options();
        $this->wp_cache_flush();
        $left = $this->options_not_reset();
        $held   = array_keys( $left, 'held', true );
        $unread = array_keys( $left, 'unread', true );
        $said   = array();
        if ( array() !== $held ) {
            $said[] = sprintf( self::RESET_NOT_STORED, implode( ' and ', $held ) );
        }
        if ( array() !== $unread ) {
            $said[] = sprintf( self::RESET_UNREAD, implode( ' and ', $unread ) );
        }
        if ( array() !== $said ) {
            $ctx->out->error( implode( ' ', $said ) );
        }
        $kept = $this->children_kept();
        if ( null === $kept ) {
            $ctx->out->error( self::TERM_LIST_UNREAD );
        }
        if ( array() !== $kept ) {
            $ctx->out->error( sprintf( self::CHILDREN_KEPT, implode( ' and ', $kept ) ) );
        }

        $ctx->out->success( "The site at '" . $this->site_url() . "' was emptied." );
    }

    public function describe_empty( Invocation $inv ): array {
        $counts = $this->content_counts();
        return array(
            sprintf(
                "Site '%s': %d posts (all types), %d comments, %d terms, %d links → empty every content table (TRUNCATE) and re-create 'Uncategorized'",
                $this->site_url(),
                $counts['posts'],
                $counts['comments'],
                $counts['terms'],
                $counts['links']
            ),
        );
    }

    private function check_site_ids_and_slug( array $args, array $assoc_args, Context $ctx ): void {
        if ( ( empty( $args ) && empty( $assoc_args['slug'] ) )
            || ( ! empty( $args ) && ! empty( $assoc_args['slug'] ) ) ) {
            $ctx->out->error( self::IDS_OR_SLUG );
        }
    }

    private function get_sites_ids( array $args, array $assoc_args, Context $ctx ): array {
        $slug = Read_Value::flag( $assoc_args, 'slug', false );

        if ( $slug ) {
            $blog_id = $this->get_id_from_blogname( trim( (string) $slug, '/' ) );
            if ( null === $blog_id ) {
                $ctx->out->error( sprintf( self::SLUG_MISSING, $slug ) );
            }
            return array( $blog_id );
        }

        return $args;
    }

    private function guard_network( object $site, int $network, Context $ctx ): void {
        if ( isset( $site->site_id ) && (int) $site->site_id !== $network ) {
            $ctx->out->error( sprintf( self::OTHER_NETWORK, (string) $site->blog_id, (int) $site->site_id, $network ) );
        }
    }

    private static function action( string $pref, int $value ): string {
        switch ( $pref ) {
            case 'archived':
                return $value ? 'archived' : 'unarchived';
            case 'deleted':
                return $value ? 'deactivated' : 'activated';
            case 'mature':
                return $value ? 'marked as mature' : 'marked as unmature';
            case 'public':
                return $value ? 'marked as public' : 'marked as private';
            default:
                return $value ? 'marked as spam' : 'removed from spam';
        }
    }

    private static function silent_context(): Context {
        return new Context(
            new \Easy_MCP_AI\Cli_Router\Output(),
            static function () {
                return null;
            },
            static function () {
                return false;
            }
        );
    }

    protected function site_check( $site_id, Context $ctx ): object {
        $site = $this->site_row( $site_id );
        if ( ! $site ) {
            $ctx->out->error( sprintf( Fetchers::MESSAGES['site'], $site_id ) );
        }
        return $site;
    }

    protected function empty_posts(): array {
        global $wpdb;
        return array( (string) $wpdb->posts, (string) $wpdb->postmeta );
    }

    protected function empty_links(): array {
        global $wpdb;
        return array( (string) $wpdb->links );
    }

    protected function empty_comments(): array {
        global $wpdb;
        return array( (string) $wpdb->comments, (string) $wpdb->commentmeta );
    }

    protected function empty_taxonomies(): array {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- WP-CLI's site empty.
        $read                      = $wpdb->query( "SELECT DISTINCT taxonomy FROM {$wpdb->term_taxonomy}" );
        $this->children_taxonomies = false === $read ? null : array();
        $taxonomies                = false === $read ? array() : array_map( 'strval', array_column( (array) $wpdb->last_result, 'taxonomy' ) );

        if ( false !== $read ) {
            foreach ( $this->taxonomy_objects() as $name => $object ) {
                if ( ! empty( $object->hierarchical ) ) {
                    $taxonomies[] = (string) $name;
                }
            }
        }
        $taxonomies = array_values( array_unique( $taxonomies ) );
        foreach ( $taxonomies as $taxonomy ) {
            $this->children_taxonomies[ $taxonomy ] = self::registered_flat( $taxonomy );
        }
        if ( array() !== $taxonomies ) {
            $option_names = array_map(
                static function ( string $taxonomy ): string {
                    return "{$taxonomy}_children";
                },
                $taxonomies
            );
            $placeholders = implode( ', ', array_fill( 0, count( $option_names ), '%s' ) );
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one %s per name.
            $query = $wpdb->prepare( 'DELETE FROM ' . $wpdb->options . ' WHERE option_name IN ( ' . $placeholders . ' )', $option_names );
            if ( $query ) {
                $wpdb->query( $query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- prepared above.
            }
        }
        $tables = array( (string) $wpdb->terms, (string) $wpdb->term_taxonomy, (string) $wpdb->term_relationships );
        if ( ! empty( $wpdb->termmeta ) ) {
            $tables[] = (string) $wpdb->termmeta;
        }
        return $tables;
    }

    protected function truncate_table( string $table ): ?string {
        global $wpdb;
        $result = $wpdb->query( "TRUNCATE TABLE {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- WP-CLI's site empty; the table name is one of WordPress's own ($wpdb's table properties).
        if ( false !== $result ) {
            return null;
        }
        return self::database_reason();
    }

    private static function database_reason(): string {
        global $wpdb;
        $reason = isset( $wpdb->last_error ) ? trim( (string) $wpdb->last_error ) : '';
        return '' !== $reason ? $reason : 'the database gave no reason';
    }

    private function insert_row( string $table, array $row ): ?string {
        global $wpdb;
        $written = $wpdb->insert( $table, $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- WP-CLI's site empty.
        if ( false === $written ) {
            return sprintf( 'the database refused the row in %s: %s', $table, self::database_reason() );
        }
        return 0 < (int) $written ? null : sprintf( 'the database wrote no row in %s', $table );
    }

    private function default_category_kept( int $cat_id ): ?string {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the stored rows are the answer.
        $found = $wpdb->query( $wpdb->prepare( "SELECT tt.term_taxonomy_id FROM {$wpdb->term_taxonomy} AS tt INNER JOIN {$wpdb->terms} AS t ON t.term_id = tt.term_id WHERE tt.term_id = %d AND tt.taxonomy = 'category'", $cat_id ) );
        if ( false === $found ) {
            return 'its rows could not be read back: ' . self::database_reason();
        }
        return 0 < (int) $found ? null : 'the database does not hold its rows afterwards';
    }

    protected function insert_default_terms(): ?string {
        global $wpdb;

        $cat_name = \__( 'Uncategorized' ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- core's own string, as WP-CLI translates it.

        /* translators: Default category slug */
        $cat_slug = \sanitize_title( \_x( 'Uncategorized', 'Default category slug' ) ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- core's own string.

        $global_terms = function_exists( 'global_terms_enabled' ) && version_compare( (string) $GLOBALS['wp_version'], '6.1', '<' ) && \global_terms_enabled(); // phpcs:ignore WordPress.WP.DeprecatedFunctions.global_terms_enabledFound -- WordPress 6.0 only.
        if ( $global_terms ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WP-CLI's site empty (global terms, WordPress 6.0).
            $cat_id = $wpdb->get_var( $wpdb->prepare( "SELECT cat_ID FROM {$wpdb->sitecategories} WHERE category_nicename = %s", $cat_slug ) );
            if ( null === $cat_id ) {
                $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- WP-CLI's site empty.
                    $wpdb->sitecategories,
                    array(
                        'cat_ID'            => 0,
                        'cat_name'          => $cat_name,
                        'category_nicename' => $cat_slug,
                        'last_updated'      => \current_time( 'mysql', true ),
                    )
                );
                $cat_id = $wpdb->insert_id;
            }
            \update_option( 'default_category', $cat_id );
        } else {
            $cat_id = 1;
        }

        $refused = $this->insert_row(
            $wpdb->terms,
            array(
                'term_id'    => $cat_id,
                'name'       => $cat_name,
                'slug'       => $cat_slug,
                'term_group' => 0,
            )
        );
        if ( null !== $refused ) {
            return $refused;
        }
        $refused = $this->insert_row(
            $wpdb->term_taxonomy,
            array(
                'term_id'     => $cat_id,
                'taxonomy'    => 'category',
                'description' => '',
                'parent'      => 0,
                'count'       => 0,
            )
        );
        return null !== $refused ? $refused : $this->default_category_kept( (int) $cat_id );
    }

    protected function reset_options(): void {
        \update_option( 'wp_page_for_privacy_policy', 0 );
        \update_option( 'sticky_posts', array() );
    }

    protected function options_not_reset(): array {
        $left    = array();
        $privacy = self::stored_option_row( 'wp_page_for_privacy_policy' );
        if ( null === $privacy ) {
            $left['wp_page_for_privacy_policy'] = 'unread';
        } elseif ( $privacy[0] && ! in_array( $privacy[1], array( 0, '0', '' ), true ) ) {
            $left['wp_page_for_privacy_policy'] = 'held';
        }
        $sticky = self::stored_option_row( 'sticky_posts' );
        if ( null === $sticky ) {
            $left['sticky_posts'] = 'unread';
        } elseif ( $sticky[0] && array() !== $sticky[1] ) {
            $left['sticky_posts'] = 'held';
        }
        return $left;
    }

    protected function children_kept(): ?array {
        if ( null === $this->children_taxonomies ) {
            return null;
        }
        $kept = array();
        foreach ( $this->children_taxonomies as $taxonomy => $was_flat ) {
            $taxonomy = (string) $taxonomy;
            if ( $was_flat && self::registered_flat( $taxonomy ) ) {
                continue;
            }
            $name = "{$taxonomy}_children";
            $row  = self::stored_option_row( $name );
            if ( null === $row || ( $row[0] && is_array( $row[1] ) && array() !== $row[1] ) ) {
                $kept[] = $name;
            }
        }
        return $kept;
    }

    private static function registered_flat( string $taxonomy ): bool {
        return \taxonomy_exists( $taxonomy ) && ! \is_taxonomy_hierarchical( $taxonomy );
    }

    private static function stored_option_row( string $name ): ?array {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the stored row is the answer, read past the options cache and filters.
        if ( false === $wpdb->query( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $name ) ) ) {
            return null;
        }
        $row = ( (array) $wpdb->last_result )[0] ?? null;
        return is_object( $row ) ? array( true, \maybe_unserialize( $row->option_value ) ) : array( false, null );
    }

    protected function content_counts(): array {
        global $wpdb;
        $counts = array();
        foreach ( array( 'posts' => 'posts', 'comments' => 'comments', 'terms' => 'term_taxonomy', 'links' => 'links' ) as $key => $table ) {
            $name = $wpdb->$table;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- a WordPress table name.
            $counts[ $key ] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$name}" );
        }
        return $counts;
    }

    protected function holds_capability( string $cap ): bool {
        return Capability_Grants::holds( $cap );
    }

    protected function post_type_objects(): array {
        return function_exists( 'get_post_types' ) ? (array) \get_post_types( array(), 'objects' ) : array();
    }

    protected function taxonomy_objects(): array {
        return function_exists( 'get_taxonomies' ) ? (array) \get_taxonomies( array(), 'objects' ) : array();
    }

    protected function is_multisite(): bool {
        return function_exists( 'is_multisite' ) && \is_multisite();
    }

    protected function current_network_id(): int {
        return function_exists( 'get_current_network_id' ) ? (int) \get_current_network_id() : 1;
    }

    protected function current_network(): ?object {
        global $current_site;
        if ( is_object( $current_site ) ) {
            return $current_site;
        }
        return \get_network();
    }

    protected function is_main_site( int $site_id ): bool {
        return \is_main_site( $site_id );
    }

    protected function site_row( $site_id ) {
        return Fetchers::of( 'site' )->get( $site_id );
    }

    protected function get_id_from_blogname( string $slug ): ?int {
        return \get_id_from_blogname( $slug );
    }

    protected function get_blog_details( $blog_id ) {
        return \get_blog_details( $blog_id );
    }

    protected function get_blog_status( int $blog_id, string $pref ) {
        return \get_blog_status( $blog_id, $pref );
    }

    protected function update_blog_status( int $blog_id, string $pref, int $value ) {
        return \update_blog_status( $blog_id, $pref, $value );
    }

    protected function wpmu_delete_blog( int $blog_id, bool $drop ) {
        if ( ! function_exists( 'wpmu_delete_blog' ) ) {
            require_once ABSPATH . 'wp-admin/includes/ms.php';
        }
        $depth = \Easy_MCP_AI\Tools\Theme_Posts::switch_depth();
        try {
            return \wpmu_delete_blog( $blog_id, $drop );
        } catch ( \Throwable $e ) {
            while ( \Easy_MCP_AI\Tools\Theme_Posts::switch_depth() > $depth ) {
                \restore_current_blog();
            }
            throw $e;
        }
    }

    protected function get_site( int $blog_id ): ?object {
        return \get_site( $blog_id );
    }

    protected function stored_site( int $blog_id ): ?array {
        global $wpdb;
        $read = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the stored row is the answer; the sites cache can be stale.
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->blogs} WHERE blog_id = %d LIMIT 1", $blog_id ) );
        if ( $read->failed() ) {
            return null;
        }
        return is_object( $row ) ? array( true, $row ) : array( false, null );
    }

    protected function drop_falls_back( int $blog_id, object $blog ): bool {
        $network = $this->current_network();
        if ( 1 === $blog_id || $this->is_main_site( $blog_id )
            || ( $network && (string) ( $blog->path ?? '' ) === (string) $network->path && (string) ( $blog->domain ?? '' ) === (string) $network->domain ) ) {
            return true;
        }
        $upload_path = trim( $this->upload_path_of( $blog_id ) );
        return \get_site_option( 'ms_files_rewriting' ) && empty( $upload_path );
    }

    protected function upload_path_of( int $blog_id ): string {
        $switch = \get_current_blog_id() !== $blog_id;
        if ( $switch ) {
            \switch_to_blog( $blog_id );
        }
        try {
            return (string) \get_option( 'upload_path' );
        } finally {
            if ( $switch ) {
                \restore_current_blog();
            }
        }
    }

    protected function site_tables_remain( int $blog_id ): ?bool {
        global $wpdb;
        $read = new Database_Read( $wpdb );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- whether the table exists now is the answer.
        $table = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->get_blog_prefix( $blog_id ) . 'posts' ) ) );
        if ( $read->failed() ) {
            return null;
        }
        return null !== $table;
    }

    protected function get_home_url( int $blog_id ): string {
        return (string) \get_home_url( $blog_id );
    }

    protected function trailingslashit( string $value ): string {
        return \trailingslashit( $value );
    }

    protected function site_url(): string {
        return (string) \site_url();
    }

    protected function get_site_url( int $blog_id ): string {
        return (string) \get_site_url( $blog_id );
    }

    protected function get_blogs_of_user( int $user_id ): array {
        return array_values( (array) \get_blogs_of_user( $user_id ) );
    }

    protected function get_sites( array $query_args ): array {
        $rows = array();
        foreach ( (array) \get_sites( $query_args ) as $site ) {
            $rows[] = (object) $site->to_array();
        }
        return $rows;
    }

    protected function count_sites( array $query_args ): int {
        unset( $query_args['orderby'] );
        return (int) \get_sites(
            array_merge(
                $query_args,
                array(
                    'count'  => true,
                    'number' => 0,
                )
            )
        );
    }

    protected function wp_parse_url( string $url ) {
        return \wp_parse_url( $url );
    }

    protected function get_blog_id_from_url( string $domain, string $path ): int {
        return (int) \get_blog_id_from_url( $domain, $path );
    }

    protected function wp_cache_flush(): void {
        \wp_cache_flush();
    }

    protected function get_network_row( $network_id ) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WP-CLI's own query.
        $networks = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $wpdb->site WHERE id = %d", $network_id ) );
        if ( ! empty( $networks ) ) {
            return $networks[0];
        }
        return false;
    }

    protected function is_subdomain_install(): bool {
        return (bool) \is_subdomain_install();
    }

    protected function get_subdirectory_reserved_names(): array {
        if ( function_exists( 'get_subdirectory_reserved_names' ) ) {
            return array_values( (array) \get_subdirectory_reserved_names() );
        }
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core's own filter, as WP-CLI applies it.
        return array_values( (array) \apply_filters( 'subdirectory_reserved_names', self::RESERVED_FALLBACK ) );
    }

    protected function sanitize_email( string $email ): string {
        return (string) \sanitize_email( $email );
    }

    protected function is_email( string $email ) {
        return \is_email( $email );
    }

    protected function get_super_admins(): array {
        return (array) \get_super_admins();
    }

    protected function get_user_by( string $field, string $value ) {
        return \get_user_by( $field, $value );
    }

    protected function email_exists( string $email ) {
        return \email_exists( $email );
    }

    protected function wp_generate_password( int $length, bool $special_chars ): string {
        return (string) \wp_generate_password( $length, $special_chars );
    }

    protected function wpmu_create_user( string $user_name, string $password, string $email ) {
        return \wpmu_create_user( $user_name, $password, $email );
    }

    protected function wp_new_user_notification( int $user_id ): void {
        \wp_new_user_notification( $user_id, null, 'both' );
    }

    protected function wpmu_create_blog( string $domain, string $path, string $title, int $user_id, array $options, int $network_id ) {
        global $wpdb;
        $shown = $wpdb->hide_errors();
        try {
            return \wpmu_create_blog( $domain, $path, $title, $user_id, $options, $network_id );
        } finally {
            $wpdb->show_errors( (bool) $shown );
        }
    }

    protected function domain_exists( string $domain, string $path, int $network_id ): bool {
        return null !== $this->created_site_id( $domain, $path, $network_id );
    }

    protected function created_site_id( string $domain, string $path, int $network_id ): ?int {
        $id = \domain_exists( $domain, $path, $network_id );
        return $id ? (int) $id : null;
    }

    protected function is_wp_error( $value ): bool {
        return \is_wp_error( $value );
    }

    protected function is_super_admin( int $user_id ): bool {
        return \is_super_admin( $user_id );
    }

    protected function get_user_option( string $option, int $user_id ) {
        return \get_user_option( $option, $user_id );
    }

    protected function update_user_option( int $user_id, string $option, int $value, bool $is_global ): bool {
        list( $answer, $dropped ) = \Easy_MCP_AI\Meta\Meta_Write_Watch::dropped(
            'user',
            $user_id,
            $option,
            $value,
            static function () use ( $user_id, $option, $value, $is_global ) {
                return \update_user_option( $user_id, $option, $value, $is_global );
            }
        );
        if ( $dropped ) {
            return false;
        }
        return false !== $answer || in_array( (string) $value, array_map( 'strval', array_filter( (array) \get_metadata_raw( 'user', $user_id, $option ), 'is_scalar' ) ), true );
    }

    protected function wp_slash( string $value ): string {
        return \wp_slash( $value );
    }
}
