<?php

namespace Easy_MCP_AI\Tools\Link_Whisper;

use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Database_Read;
use Easy_MCP_AI\Drafts\Draft_Mode;
use Easy_MCP_AI\Failed_Statements;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Admin_Ajax_Handler;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Link_Whisper_Store {

    const NOTHING_CHANGED = 'Nothing was changed.';

    const PERMISSION_FILTER = 'wpil_filter_main_permission_check';

    const PAGE = 'autolinking';

    const DEFAULT_CAPABILITY = 'manage_categories';

    const NONCE = 'wpil_keyword';

    const SAVE_ACTION   = 'wpil_keyword_add';
    const DELETE_ACTION = 'wpil_keyword_delete';
    const RUN_ACTION    = 'wpil_bulk_keyword_process';

    const LOCK_PREFIX = 'easy_mcp_ai_linkwhisper_rule_lock_';

    const LOCK_TTL = 120;

    const LOCK_WAIT = 10;

    const LOCK_HOLDER = 'wp_linkwhisper_update_autolink_rules';

    const MAX_RULES = 50;

    const MAX_PER_PAGE = 50;

    const ORDERS = array( 'id', 'keyword', 'link', 'links', 'select_links' );

    const SETTINGS = array(
        'add_same_link'                => 'flag',
        'link_once'                    => 'flag',
        'restrict_to_live'             => 'flag',
        'limit_inserts'                => 'flag',
        'insert_limit'                 => 'count',
        'select_links'                 => 'flag',
        'set_priority'                 => 'flag',
        'priority_setting'             => 'count',
        'prioritize_longtail'          => 'flag',
        'restrict_date'                => 'flag',
        'restricted_date'              => 'date',
        'restrict_cats'                => 'flag',
        'restricted_cats'              => 'ids',
        'restrict_source_post_types'   => 'flag',
        'restricted_source_post_types' => 'types',
        'restrict_target_post_types'   => 'flag',
        'restricted_target_post_types' => 'types',
        'case_sensitive'               => 'flag',
        'force_insert'                 => 'flag',
        'same_lang'                    => 'flag',
    );

    const DEPENDS_ON = array(
        'insert_limit'                 => 'limit_inserts',
        'priority_setting'             => 'set_priority',
        'restricted_date'              => 'restrict_date',
        'restricted_cats'              => 'restrict_cats',
        'restricted_source_post_types' => 'restrict_source_post_types',
        'restricted_target_post_types' => 'restrict_target_post_types',
    );

    const KEYWORD_MAX = 255;
    const URL_MAX     = 512;

    public static function present(): bool {
        return class_exists( 'Wpil_Keyword' ) && defined( 'WPIL_STATUS_BOOTED' ) && constant( 'WPIL_STATUS_BOOTED' );
    }

    public static function capability(): string {
        $capability = \apply_filters( self::PERMISSION_FILTER, self::DEFAULT_CAPABILITY, self::PAGE );
        return is_string( $capability ) && '' !== $capability ? $capability : self::DEFAULT_CAPABILITY;
    }

    public static function require_access(): void {
        if ( ! self::present() ) {
            throw Detailed_Runtime_Error::fitted( 'Link Whisper Premium is not active on this site, or is being updated. Auto-linking rules are a Link Whisper Premium feature; Link Whisper Free has none. ' . self::NOTHING_CHANGED );
        }
        $capability = self::capability();
        if ( ! \current_user_can( $capability ) ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'Link Whisper lets only an account with the %s capability open its auto-linking screen (its %s filter), and this account does not have it. %s', $capability, self::PERMISSION_FILTER, self::NOTHING_CHANGED ) );
        }
    }

    public static function refuse_under_strict(): void {
        if ( Draft_Mode::strict() ) {
            throw Detailed_Runtime_Error::fitted( 'Draft mode is Strict on this site, so Link Whisper auto-linking rules cannot be created, changed, deleted or run: Link Whisper writes their links into published posts directly, and inserts a rule\'s links into a published post whenever it is saved. A person manages auto-linking in Link Whisper. ' . self::NOTHING_CHANGED );
        }
    }

    public static function rules_page( int $page, int $per_page, string $search, string $orderby, string $order ): array {
        global $wpdb;
        $read  = new Database_Read( $wpdb );
        $watch = new Failed_Statements( $wpdb );
        $data  = \Wpil_Keyword::getData( $per_page, $page, $search, $orderby, $order );
        if ( $read->failed() || $watch->read( $wpdb->prefix . 'wpil_keywords' ) ) {
            throw Detailed_Runtime_Error::fitted( 'Link Whisper\'s table of auto-linking rules could not be read.' );
        }
        $rules = is_array( $data ) && isset( $data['keywords'] ) && is_array( $data['keywords'] ) ? $data['keywords'] : array();
        return array(
            'total' => is_array( $data ) ? (int) ( $data['total'] ?? 0 ) : 0,
            'rules' => array_values( array_filter( $rules, 'is_object' ) ),
        );
    }

    public static function rule( int $id ): ?object {
        global $wpdb;
        if ( $id < 1 ) {
            return null;
        }
        \Wpil_Keyword::prepareTable();
        $read = new Database_Read( $wpdb );
        $row  = \Wpil_Keyword::getKeywordByID( $id );
        if ( $read->failed() ) {
            throw Detailed_Runtime_Error::fitted( 'Link Whisper\'s table of auto-linking rules could not be read.' );
        }
        return is_object( $row ) && (int) ( $row->id ?? 0 ) === $id ? $row : null;
    }

    public static function require_rules( array $ids ): array {
        $rules   = array();
        $missing = array();
        foreach ( $ids as $id ) {
            $rule = self::rule( $id );
            if ( null === $rule ) {
                $missing[] = $id;
            } else {
                $rules[ $id ] = $rule;
            }
        }
        if ( array() !== $missing ) {
            throw Detailed_Runtime_Error::for_validation( sprintf( 'Link Whisper has no auto-linking rule with ID %s. %s', implode( ', ', $missing ), self::NOTHING_CHANGED ) );
        }
        return $rules;
    }

    public static function links( int $id ): array {
        global $wpdb;
        $read  = new Database_Read( $wpdb );
        $links = \Wpil_Keyword::getLinksByKeyword( $id );
        if ( $read->failed() ) {
            throw Detailed_Runtime_Error::fitted( 'Link Whisper\'s table of inserted auto-links could not be read.' );
        }
        return is_array( $links ) ? array_values( array_filter( $links, 'is_object' ) ) : array();
    }

    public static function linked_items( array $ids ): array {
        $items = array();
        foreach ( $ids as $id ) {
            foreach ( self::links( $id ) as $link ) {
                $kind = 'term' === ( $link->post_type ?? '' ) ? 'term' : 'post';
                $item = (int) ( $link->post_id ?? 0 );
                if ( $item > 0 ) {
                    $items[ $kind . ':' . $item ] = array(
                        'kind' => $kind,
                        'id'   => $item,
                    );
                }
            }
        }
        return $items;
    }

    public static function waiting_count( int $id ): int {
        global $wpdb;
        $read  = new Database_Read( $wpdb );
        $count = \Wpil_Keyword::getPossibleLinkCountByKeyword( $id );
        if ( $read->failed() ) {
            throw Detailed_Runtime_Error::fitted( 'Link Whisper\'s table of links waiting to be picked could not be read.' );
        }
        return (int) $count;
    }

    public static function all_rules(): array {
        global $wpdb;
        \Wpil_Keyword::prepareTable();
        $read  = new Database_Read( $wpdb );
        $rules = \Wpil_Keyword::getAllKeywords();
        if ( $read->failed() ) {
            throw Detailed_Runtime_Error::fitted( 'Link Whisper\'s table of auto-linking rules could not be read. ' . self::NOTHING_CHANGED );
        }
        return is_array( $rules ) ? array_values( array_filter( $rules, 'is_object' ) ) : array();
    }

    public static function target( string $url ): array {
        $target = array(
            'url'      => $url,
            'internal' => (bool) \Wpil_Link::isInternal( $url ),
            'found'    => false,
            'kind'     => null,
            'id'       => null,
            'type'     => null,
            'title'    => null,
            'status'   => null,
        );
        if ( ! $target['internal'] ) {
            return $target;
        }
        $item = \Wpil_Post::getPostByLink( $url );
        if ( ! is_object( $item ) || (int) ( $item->id ?? 0 ) < 1 ) {
            return $target;
        }
        $target['found']  = true;
        $target['kind']   = 'term' === ( $item->type ?? '' ) ? 'term' : 'post';
        $target['id']     = (int) $item->id;
        $target['type']   = (string) $item->getRealType();
        $target['title']  = 'term' === $target['kind'] || \current_user_can( 'read_post', $target['id'] ) ? html_entity_decode( (string) $item->getTitle( true ), ENT_QUOTES, 'UTF-8' ) : null;
        $target['status'] = (string) $item->getStatus();
        return $target;
    }

    public static function check_target( array $target, bool $restrict_to_live, string $label, string $keyword ): array {
        if ( ! $target['internal'] ) {
            return array();
        }
        if ( ! $target['found'] ) {
            if ( $restrict_to_live ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( '%s: Link Whisper finds no post or term at %s, and with restrict_to_live true it never inserts a link to a page of this site it cannot find. Link the rule to a post or term, or set restrict_to_live false for another page of this site (the home page, an archive). %s', $label, $target['url'], self::NOTHING_CHANGED ) );
            }
            return array( sprintf( '"%s": Link Whisper finds no post or term at %s; check that the page exists, or its links will lead nowhere.', $keyword, $target['url'] ) );
        }
        if ( 'post' === $target['kind'] && 'publish' !== $target['status'] ) {
            if ( ! $restrict_to_live ) {
                throw Detailed_Runtime_Error::for_validation( sprintf( '%s: %s leads to post %d, which is %s, so its links would lead visitors to a page they cannot open. Publish it first, or set restrict_to_live true so Link Whisper waits until it is published. %s', $label, $target['url'], $target['id'], $target['status'], self::NOTHING_CHANGED ) );
            }
            return array( sprintf( '"%s": post %d is %s; Link Whisper inserts no link to it until it is published.', $keyword, $target['id'], $target['status'] ) );
        }
        return array();
    }

    public static function settings_of( object $rule ): array {
        $settings = array();
        foreach ( self::SETTINGS as $name => $kind ) {
            $value = $rule->$name ?? null;
            switch ( $kind ) {
                case 'flag':
                    $settings[ $name ] = 0 !== (int) $value;
                    break;
                case 'count':
                    $settings[ $name ] = max( 0, (int) $value );
                    break;
                case 'date':
                    $settings[ $name ] = is_string( $value ) && preg_match( '/^\d{4}-\d{2}-\d{2}/', $value ) && 0 !== strpos( $value, '0000-00-00' ) ? substr( $value, 0, 10 ) : null;
                    break;
                case 'ids':
                    $settings[ $name ] = array_values( array_filter( array_map( 'intval', explode( ',', (string) $value ) ) ) );
                    break;
                default:
                    $settings[ $name ] = array_values( array_filter( array_map( 'trim', explode( ',', (string) $value ) ) ) );
            }
        }
        return $settings;
    }

    public static function site_defaults(): array {
        $stored = (object) array(
            'add_same_link'                => \get_option( 'wpil_keywords_add_same_link' ),
            'link_once'                    => \get_option( 'wpil_keywords_link_once' ),
            'restrict_to_live'             => \get_option( 'wpil_keywords_restrict_to_live', 1 ),
            'limit_inserts'                => \get_option( 'wpil_keywords_limit_inserts', 0 ),
            'insert_limit'                 => \get_option( 'wpil_keywords_insert_limit', 0 ),
            'select_links'                 => \get_option( 'wpil_keywords_select_links', 0 ),
            'set_priority'                 => \get_option( 'wpil_keywords_set_priority', 0 ),
            'priority_setting'             => 0,
            'prioritize_longtail'          => \get_option( 'wpil_keywords_prioritize_longtail', 0 ),
            'restrict_date'                => 0,
            'restricted_date'              => null,
            'restrict_cats'                => \get_option( 'wpil_keywords_restrict_to_cats' ),
            'restricted_cats'              => '',
            'restrict_source_post_types'   => \get_option( 'wpil_keywords_restrict_source_post_types', 0 ),
            'restricted_source_post_types' => \get_option( 'wpil_keywords_restricted_source_post_types', '' ),
            'restrict_target_post_types'   => \get_option( 'wpil_keywords_restrict_target_post_types', 0 ),
            'restricted_target_post_types' => \get_option( 'wpil_keywords_restricted_target_post_types', '' ),
            'case_sensitive'               => \get_option( 'wpil_keywords_case_sensitive' ),
            'force_insert'                 => \get_option( 'wpil_keywords_force_insert', 0 ),
            'same_lang'                    => \get_option( 'wpil_keywords_same_lang', 0 ),
        );
        foreach ( array( 'restricted_source_post_types', 'restricted_target_post_types' ) as $name ) {
            if ( is_array( $stored->$name ) ) {
                $stored->$name = implode( ',', $stored->$name );
            }
        }
        return self::settings_of( $stored );
    }

    public static function view( object $rule, int $links, int $waiting ): array {
        $missing = \Wpil_Keyword::getKeywordMissingMessage( $rule );
        $label   = is_array( $missing ) && isset( $missing['label'], $missing['text'] ) ? $missing['label'] . ': ' . $missing['text'] : null;
        $off     = (string) \Wpil_Keyword::getRuleDisabledMessage( $rule );
        return array(
            'id'             => (int) $rule->id,
            'keyword'        => (string) $rule->keyword,
            'url'            => (string) $rule->link,
            'target'         => self::target( (string) $rule->link ),
            'settings'       => self::settings_of( $rule ),
            'links_inserted' => $links,
            'links_waiting'  => $waiting,
            'disabled'       => '' === $off ? null : $off,
            'keyword_state'  => $label,
            'auto_imported'  => ! empty( $rule->auto_imported ),
        );
    }

    public static function create( string $keyword, string $url, array $settings ): object {
        if ( ! self::hooks_own( 'wpil_direct_add_keyword', 'directStore' ) ) {
            throw self::changed( 'its wpil_direct_add_keyword filter' );
        }
        \Wpil_Keyword::prepareTable();
        $data = array(
            'keyword' => '"' . $keyword . '"',
            'link'    => $url,
        );
        foreach ( $settings as $name => $value ) {
            switch ( self::SETTINGS[ $name ] ?? '' ) {
                case 'flag':
                    $data[ $name ] = $value ? 1 : 0;
                    break;
                case 'count':
                    $data[ $name ] = (int) $value;
                    break;
                case 'date':
                    $data[ $name ] = null === $value ? null : (string) $value;
                    break;
                case 'ids':
                    $data[ $name ] = array_map( 'intval', (array) $value );
                    break;
                case 'types':
                    $data[ $name ] = array_map( 'strval', (array) $value );
                    break;
            }
        }
        $stored = \apply_filters( 'wpil_direct_add_keyword', $data );
        if ( ! is_object( $stored ) || (int) ( $stored->id ?? 0 ) < 1 || (string) ( $stored->keyword ?? '' ) !== $keyword || (string) ( $stored->link ?? '' ) !== $url ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'Link Whisper did not store the rule "%s" to %s.', $keyword, $url ) );
        }
        return $stored;
    }

    public static function save_settings( object $rule, array $settings ): array {
        $post = array(
            'keyword_id' => (string) (int) $rule->id,
            'total'      => '0',
        );
        foreach ( array( 'add_same_link', 'link_once', 'restrict_to_live', 'limit_inserts', 'select_links', 'restrict_date', 'case_sensitive', 'force_insert', 'prioritize_longtail', 'same_lang', 'set_priority', 'restrict_source_post_types', 'restrict_target_post_types' ) as $name ) {
            $post[ 'wpil_keywords_' . $name ] = $settings[ $name ] ? '1' : '0';
        }
        $post['wpil_keywords_restrict_to_cats'] = $settings['restrict_cats'] ? '1' : '0';
        $post['wpil_keywords_insert_limit']     = $settings['limit_inserts'] ? (string) $settings['insert_limit'] : '0';
        if ( $settings['set_priority'] ) {
            $post['wpil_keywords_priority_setting'] = (string) $settings['priority_setting'];
        }
        if ( $settings['restrict_date'] && null !== $settings['restricted_date'] ) {
            $post['wpil_keywords_restricted_date'] = $settings['restricted_date'];
        }
        if ( $settings['restrict_cats'] ) {
            $post['restricted_cats'] = array_map( 'strval', $settings['restricted_cats'] );
        }
        if ( $settings['restrict_source_post_types'] ) {
            $post['restricted_source_post_types'] = $settings['restricted_source_post_types'];
        }
        if ( $settings['restrict_target_post_types'] ) {
            $post['restricted_target_post_types'] = $settings['restricted_target_post_types'];
        }
        $reply = self::fire( self::SAVE_ACTION, $post, 'save' );
        if ( ! array_key_exists( 'finish', $reply ) ) {
            throw self::unexpected( self::SAVE_ACTION );
        }
        return array( 'finished' => ! empty( $reply['finish'] ) );
    }

    public static function lock_rules( array $ids ): array {
        sort( $ids );
        $locks = array();
        foreach ( $ids as $id ) {
            try {
                $locks[ $id ] = Option_Lock::acquire_waiting( self::LOCK_PREFIX . $id, self::LOCK_TTL, self::LOCK_WAIT, self::LOCK_HOLDER );
            } catch ( \RuntimeException $e ) {
                self::unlock_rules( $locks );
                throw Detailed_Runtime_Error::fitted( sprintf( 'Rule %d: %s', $id, $e->getMessage() ), $e );
            }
        }
        return $locks;
    }

    public static function renew_rule_lock( int $id, string $token ): string {
        $renewed = Option_Lock::renew( self::LOCK_PREFIX . $id, $token );
        if ( '' === $renewed ) {
            throw Detailed_Runtime_Error::fitted( sprintf( '%s for rule %d, so its settings were not saved.', Option_Lock::lost_cause( self::LOCK_HOLDER, self::LOCK_TTL ), $id ) );
        }
        return $renewed;
    }

    public static function unlock_rules( array $locks ): void {
        foreach ( $locks as $id => $token ) {
            Option_Lock::release( self::LOCK_PREFIX . $id, $token );
        }
    }

    public static function delete( array $ids, bool $keep_links ): array {
        $reply = self::fire(
            self::DELETE_ACTION,
            array(
                'id'          => array_map( 'strval', $ids ),
                'de_autolink' => $keep_links ? '1' : '0',
            ),
            'delete'
        );
        if ( ! isset( $reply['deleted'] ) || ! is_array( $reply['deleted'] ) ) {
            throw self::unexpected( self::DELETE_ACTION );
        }
        return array(
            'deleted' => array_values( array_map( 'intval', $reply['deleted'] ) ),
            'links'   => (int) ( $reply['deleted_links'] ?? 0 ),
        );
    }

    public static function run( array $ids ): array {
        $reply = self::fire(
            self::RUN_ACTION,
            array(
                'keyword_ids'   => array_map( 'strval', $ids ),
                'keyword_total' => (string) count( $ids ),
            ),
            'run'
        );
        if ( ! array_key_exists( 'finish', $reply ) ) {
            throw self::unexpected( self::RUN_ACTION );
        }
        $remaining = isset( $reply['keyword_id'] ) && is_array( $reply['keyword_id'] ) ? $reply['keyword_id'] : array();
        return array( 'remaining' => array_values( array_map( 'intval', $remaining ) ) );
    }

    public static function insert_run_disabled(): bool {
        return (bool) \Wpil_Settings::autolinking_insert_run_disabled();
    }

    private static function fire( string $action, array $post, string $verb ): array {
        $method = array(
            self::SAVE_ACTION   => 'add',
            self::DELETE_ACTION => 'delete',
            self::RUN_ACTION    => 'bulk_process_autolinks',
        )[ $action ];
        if ( ! self::hooks_own( 'wp_ajax_' . $action, $method ) ) {
            throw self::changed( 'its wp_ajax_' . $action . ' handler' );
        }
        $post = array_merge(
            array(
                'action' => $action,
                'nonce'  => \wp_create_nonce( \get_current_user_id() . self::NONCE ),
            ),
            $post
        );
        $run  = Admin_Ajax_Handler::run(
            static function () use ( $action ): void {
                \do_action( 'wp_ajax_' . $action );
            },
            array(
                '_POST'    => $post,
                '_REQUEST' => $post,
            ),
            'Link Whisper\'s ' . $action
        );
        $reply = json_decode( trim( $run['output'] ), true );
        if ( ! $run['replied'] || ! is_array( $reply ) ) {
            throw self::unexpected( $action );
        }
        if ( isset( $reply['error'] ) ) {
            $error = is_array( $reply['error'] ) ? trim( ( $reply['error']['title'] ?? '' ) . ': ' . ( $reply['error']['text'] ?? '' ), ': ' ) : (string) $reply['error'];
            throw Detailed_Runtime_Error::fitted( sprintf( 'Link Whisper refused to %s: %s', $verb, $error ) );
        }
        return $reply;
    }

    private static function hooks_own( string $hook, string $method ): bool {
        $registry  = $GLOBALS['wp_filter'] ?? array();
        $entry     = is_array( $registry ) || $registry instanceof \ArrayAccess ? ( $registry[ $hook ] ?? null ) : null;
        $callbacks = is_object( $entry ) && isset( $entry->callbacks ) && is_array( $entry->callbacks ) ? $entry->callbacks : array();
        foreach ( $callbacks as $at_priority ) {
            foreach ( (array) $at_priority as $callback ) {
                $function = is_array( $callback ) ? ( $callback['function'] ?? null ) : null;
                if ( is_array( $function ) && 2 === count( $function ) && $method === $function[1] && ( $function[0] instanceof \Wpil_Keyword || 'Wpil_Keyword' === $function[0] ) ) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function changed( string $what ): \RuntimeException {
        return Detailed_Runtime_Error::fitted( sprintf( 'This Link Whisper release no longer offers %s, which this tool calls (read from Link Whisper Premium 4.0.4). %s', $what, self::NOTHING_CHANGED ) );
    }

    private static function unexpected( string $action ): \RuntimeException {
        $list = Post_Type_Tool_Hint::may_reach( 'wp_linkwhisper_list_autolink_rules' ) ? ' wp_linkwhisper_list_autolink_rules shows the rules as they are now.' : '';
        return Detailed_Runtime_Error::fitted( sprintf( 'Link Whisper\'s %s handler answered something other than its reply, so what it changed is unknown.%s', $action, $list ) );
    }
}
