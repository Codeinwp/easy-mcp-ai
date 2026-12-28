<?php

namespace Easy_MCP_AI\Tools\LiteSpeed_Cache;

use Easy_MCP_AI\Builders\Addons\Stored_Option;
use Easy_MCP_AI\Cache\Cache_Purger;
use Easy_MCP_AI\Cache\Purge_Request;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class LiteSpeed_Settings {

    const TESTED_VERSION = '7.9.5';

    const CACHE_EXCLUDES = 'cache_excludes';

    const OPTION_PREFIX = 'litespeed.conf.';

    const TABS = array(
        'css'            => array( 'optm-css_min', 'optm-css_comb', 'optm-ucss', 'optm-ucss_inline', 'optm-css_comb_ext_inl', 'optm-css_async', 'optm-ccss_per_url', 'optm-css_font_display' ),
        'js'             => array( 'optm-js_min', 'optm-js_comb', 'optm-js_comb_ext_inl', 'optm-js_defer' ),
        'html'           => array( 'optm-html_min', 'optm-dns_prefetch', 'optm-dns_prefetch_ctrl', 'optm-dns_preconnect', 'optm-html_lazy', 'optm-html_skip_comment', 'optm-qs_rm', 'optm-ggfonts_async', 'optm-ggfonts_rm', 'optm-emoji_rm', 'optm-noscript_rm' ),
        'media'          => array( 'media-lazy', 'media-lazy_placeholder', 'media-placeholder_resp', 'media-placeholder_resp_svg', 'media-placeholder_resp_color', 'media-lqip', 'media-lqip_qual', 'media-lqip_min_w', 'media-lqip_min_h', 'media-placeholder_resp_async', 'media-iframe_lazy', 'media-add_missing_sizes', 'img_optm-jpg_quality', 'media-auto_rescale_ori' ),
        'vpi'            => array( 'media-vpi', 'media-vpi_cron' ),
        'media_excludes' => array( 'media-lazy_exc', 'media-lazy_cls_exc', 'media-lazy_parent_cls_exc', 'media-iframe_lazy_cls_exc', 'media-iframe_lazy_parent_cls_exc', 'media-lazy_uri_exc', 'media-lqip_exc' ),
        'localization'   => array( 'discuss-avatar_cache', 'discuss-avatar_cron', 'discuss-avatar_cache_ttl', 'optm-localize', 'optm-localize_domains' ),
        'tuning'         => array( 'optm-js_exc', 'optm-js_defer_exc', 'optm-gm_js_exc', 'optm-exc', 'optm-guest_only', 'optm-exc_roles' ),
        'tuning_css'     => array( 'optm-css_exc', 'optm-ucss_file_exc_inline', 'optm-ucss_whitelist', 'optm-ucss_exc', 'optm-ccss_sep_posttype', 'optm-ccss_sep_uri', 'optm-ccss_whitelist', 'optm-ccss_con' ),
        self::CACHE_EXCLUDES => array( 'cache-exc', 'cache-exc_qs' ),
    );

    const CHOICES = array(
        'optm-js_defer' => array(
            0 => 'OFF',
            1 => 'Deferred',
            2 => 'Delayed',
        ),
    );

    const RANGES = array(
        'media-lqip_qual'          => array( 1, 20 ),
        'media-lqip_min_w'         => array( 10, 800 ),
        'media-lqip_min_h'         => array( 10, 800 ),
        'img_optm-jpg_quality'     => array( 0, 100 ),
        'discuss-avatar_cache_ttl' => array( 3600, null ),
    );

    const SHARED_LABELS = array(
        'media-lqip_min_w' => array( 'media-lqip_min_w', 'width' ),
        'media-lqip_min_h' => array( 'media-lqip_min_w', 'height' ),
    );

    const ROLES = 'optm-exc_roles';

    const QUIC_CLOUD = array( 'optm-ucss', 'optm-css_async', 'media-lqip', 'media-placeholder_resp_async', 'media-vpi' );

    const GENERATED = array(
        'optm-ucss_whitelist' => 'ucss',
        'optm-ccss_whitelist' => 'ccss',
        'media-lqip_qual'     => 'lqip',
        'media-lqip_exc'      => 'lqip',
    );

    const GENERATED_FOLDERS = array(
        'ucss' => array( 'Unique CSS (UCSS) files', 'Purge All - UCSS', 'Purge All - Unique CSS', 'optm-ucss' ),
        'ccss' => array( 'Critical CSS files', 'Purge All - CCSS', 'Purge All - Critical CSS', 'optm-css_async' ),
        'lqip' => array( 'LQIP placeholder images', 'Purge All - LQIP Cache', 'Purge All - LQIP Cache', 'media-lqip' ),
    );

    const ADVICE = 'LiteSpeed: "Please test thoroughly when enabling any option in this list. After changing Minify/Combine settings, please do a Purge All action."';

    const NOTICES_OPTION = 'litespeed.admin_display.messages';

    const PURGE_BUDGET = 10;

    const CACHE_LAYER = 'litespeed-cache';

    public static function unavailable(): ?string {
        if ( ! \defined( 'LSCWP_V' ) || ! \class_exists( '\\LiteSpeed\\Conf' ) || ! \class_exists( '\\LiteSpeed\\Lang' ) ) {
            return 'LiteSpeed Cache is not active on this site.';
        }
        foreach ( array( 'cls', 'conf', 'load_options', 'type_casting', 'conf_const', 'has_primary_conf', 'primary_conf' ) as $method ) {
            if ( ! \method_exists( '\\LiteSpeed\\Conf', $method ) ) {
                return self::lacks( 'Conf::' . $method . '()' );
            }
        }
        if ( ! \property_exists( '\\LiteSpeed\\Conf', '_forced_options' ) ) {
            return self::lacks( 'Conf::$_forced_options' );
        }
        return null;
    }

    private static function lacks( string $what ): string {
        return sprintf( 'This LiteSpeed Cache (%1$s) lacks %2$s, which these tools call; they were built against LiteSpeed Cache %3$s.', (string) \constant( 'LSCWP_V' ), $what, self::TESTED_VERSION );
    }

    public static function require_available(): void {
        $reason = self::unavailable();
        if ( null !== $reason ) {
            throw new \RuntimeException( $reason ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function forget( array $ids ): void {
        $names = array();
        foreach ( $ids as $id ) {
            $names[] = self::OPTION_PREFIX . $id;
        }
        Stored_Option::forget( $names );
    }

    public static function tab_of( string $id ): ?string {
        foreach ( self::TABS as $tab => $ids ) {
            if ( in_array( $id, $ids, true ) ) {
                return $tab;
            }
        }
        return null;
    }

    public static function read( array $tabs = array(), array $ids = array() ): array {
        $stored = self::stored();
        $out    = array();
        foreach ( self::TABS as $tab => $tab_ids ) {
            if ( array() !== $tabs && ! in_array( $tab, $tabs, true ) ) {
                continue;
            }
            foreach ( $tab_ids as $id ) {
                if ( ( array() !== $ids && ! in_array( $id, $ids, true ) ) || ! array_key_exists( $id, $stored ) ) {
                    continue;
                }
                $out[ $tab ][] = self::describe( $id, $stored[ $id ] );
            }
        }
        return array(
            'version'              => (string) \constant( 'LSCWP_V' ),
            'tested_version'       => self::TESTED_VERSION,
            'quic_cloud_connected' => self::quic_cloud_connected(),
            'advice'               => self::ADVICE,
            'tabs'                 => array() === $out ? new \stdClass() : $out,
        );
    }

    private static function describe( string $id, $stored ): array {
        $kind    = self::kind( $id, $stored );
        $value   = self::conf()->conf( $id );
        $setting = array(
            'id'    => $id,
            'label' => self::label( $id ),
            'kind'  => $kind,
            'value' => self::shown( $value ),
        );
        if ( isset( self::RANGES[ $id ] ) ) {
            $setting['min'] = self::RANGES[ $id ][0];
            if ( null !== self::RANGES[ $id ][1] ) {
                $setting['max'] = self::RANGES[ $id ][1];
            }
        }
        if ( 'choice' === $kind ) {
            $setting['choices'] = array();
            foreach ( self::CHOICES[ $id ] as $choice => $label ) {
                $setting['choices'][] = array(
                    'value' => $choice,
                    'label' => $label,
                );
            }
        }
        if ( 'roles' === $kind ) {
            $setting['roles'] = array_keys( \wp_roles()->roles );
        }
        if ( self::shown( $value ) !== self::shown( $stored ) ) {
            $setting['stored'] = self::shown( $stored );
        }
        $override = self::override( $id, $stored );
        if ( null !== $override ) {
            $setting['overridden_by'] = $override;
        }
        if ( in_array( $id, self::QUIC_CLOUD, true ) ) {
            $setting['needs_quic_cloud'] = true;
        }
        return $setting;
    }

    public static function plan( array $settings ): array {
        $stored   = self::stored();
        $problems = array();
        $listed   = \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_litespeed_get_settings' ) ? ' (wp_litespeed_get_settings lists them)' : '';
        $plan     = array(
            'changes'   => array(),
            'before'    => array(),
            'unchanged' => array(),
            'stored_as' => array(),
        );
        foreach ( $settings as $id => $value ) {
            $id = (string) $id;
            if ( null === self::tab_of( $id ) ) {
                $problems[] = sprintf( '"%s" is not a setting this tool covers%s', $id, $listed );
                continue;
            }
            if ( ! array_key_exists( $id, $stored ) ) {
                $problems[] = sprintf( '"%s" is not a setting of this LiteSpeed Cache', $id );
                continue;
            }
            $kind = self::kind( $id, $stored[ $id ] );
            $now  = self::shown( $stored[ $id ] );
            $sent = in_array( $kind, array( 'lines', 'roles' ), true ) && self::is_list_edit( $value )
                ? self::edited( $id, $kind, $now, $value )
                : self::screen_value( $id, $kind, $value );
            if ( ! isset( $sent['error'] ) && self::CACHE_EXCLUDES === self::tab_of( $id ) ) {
                $sent += self::unusable( $id, $sent['expected'], $now );
            }
            if ( isset( $sent['error'] ) ) {
                $problems[] = sprintf( '"%s" %s', $id, $sent['error'] );
                continue;
            }
            $will     = self::shown( self::cast( $sent['value'], $id ) );
            $override = self::override( $id, $will );
            if ( null !== $override ) {
                $problems[] = sprintf( '"%s" %s, so saving it here would not change what LiteSpeed uses', $id, self::override_words( $override ) );
                continue;
            }
            $stored_as = $sent['added'] ?? $will;
            if ( $stored_as !== $sent['expected'] ) {
                $plan['stored_as'][] = array(
                    'id'     => $id,
                    'sent'   => $sent['expected'],
                    'stored' => $stored_as,
                );
            }
            $plan['before'][ $id ] = $now;
            if ( $will === $now ) {
                $plan['unchanged'][] = $id;
                continue;
            }
            $plan['changes'][ $id ] = $will;
        }
        if ( array() !== $problems ) {
            throw Detailed_Runtime_Error::for_validation( 'Nothing was changed: ' . implode( '; ', $problems ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $plan;
    }

    private static function screen_value( string $id, string $kind, $value ): array {
        switch ( $kind ) {
            case 'switch':
                return is_bool( $value ) ? array( 'value' => $value, 'expected' => $value ) : array( 'error' => 'must be true or false' );
            case 'choice':
                return is_int( $value ) && isset( self::CHOICES[ $id ][ $value ] )
                    ? array( 'value' => $value, 'expected' => $value )
                    : array( 'error' => sprintf( 'must be one of %s', self::choice_words( $id ) ) );
            case 'number':
                return self::in_range( $id, $value ) ? array( 'value' => $value, 'expected' => $value ) : array( 'error' => 'must be ' . self::range_words( $id ) );
            case 'text':
                return is_string( $value ) ? array( 'value' => trim( $value ), 'expected' => trim( $value ) ) : array( 'error' => 'must be text' );
        }
        $lines = self::lines( $value );
        if ( null === $lines ) {
            return array( 'error' => 'must be a list of text lines, text with one entry per line, or an object with add, remove or both, each a list' );
        }
        if ( 'roles' === $kind ) {
            $unknown = array_diff( $lines, array_keys( \wp_roles()->roles ) );
            if ( array() !== $unknown ) {
                return array( 'error' => sprintf( 'names roles this site does not have: %s', implode( ', ', $unknown ) ) );
            }
            return array(
                'value'    => $lines,
                'expected' => $lines,
            );
        }
        return array(
            'value'    => implode( "\n", $lines ),
            'expected' => $lines,
        );
    }

    private static function is_list_edit( $value ): bool {
        return is_array( $value ) && array() !== $value && array() === array_diff( array_keys( $value ), array( 'add', 'remove' ) );
    }

    private static function edited( string $id, string $kind, array $now, array $edit ): array {
        $add    = self::screen_value( $id, $kind, $edit['add'] ?? array() );
        $remove = self::lines( $edit['remove'] ?? array() );
        if ( isset( $add['error'] ) || null === $remove ) {
            return array( 'error' => $add['error'] ?? 'must have a list of text lines under remove' );
        }
        $list   = $now;
        $absent = array();
        foreach ( $remove as $line ) {
            $entry = in_array( $line, $now, true ) ? $line : self::stored_line( $id, $line );
            if ( ! in_array( $entry, $now, true ) ) {
                $absent[] = $line;
            }
            $list = array_filter(
                $list,
                static function ( $kept ) use ( $entry ): bool {
                    return $kept !== $entry;
                }
            );
        }
        if ( array() !== $absent ) {
            return array( 'error' => sprintf( 'does not hold %s, so there is nothing to remove', self::quoted( $absent ) ) );
        }
        $added = self::shown( self::cast( $add['value'], $id ) );
        foreach ( $added as $line ) {
            if ( ! in_array( $line, $list, true ) ) {
                $list[] = $line;
            }
        }
        return array(
            'value'    => array_values( $list ),
            'expected' => $add['expected'],
            'added'    => $added,
        );
    }

    private static function unusable( string $id, array $sent, array $now ): array {
        $problems = array();
        foreach ( $sent as $entry ) {
            $stored  = self::stored_line( $id, $entry );
            $problem = in_array( $stored, $now, true ) ? null : Cache_Exclude_Rules::problem( $id, $entry, $stored );
            if ( null !== $problem ) {
                $problems[] = self::quoted( array( $entry ) ) . ': it ' . $problem;
            }
        }
        return array() === $problems ? array() : array( 'error' => 'cannot take ' . implode( '; ', $problems ) );
    }

    private static function stored_line( string $id, string $line ): string {
        return self::shown( self::cast( $line, $id ) )[0] ?? '';
    }

    private static function quoted( array $entries ): string {
        return '"' . implode( '", "', $entries ) . '"';
    }

    private static function lines( $value ): ?array {
        if ( is_array( $value ) && array_values( $value ) === $value && array_filter( $value, 'is_string' ) === $value ) {
            $value = implode( "\n", $value );
        }
        if ( ! is_string( $value ) ) {
            return null;
        }
        $lines = array();
        foreach ( preg_split( '/\r\n|\r|\n/', $value ) as $line ) {
            $line = trim( $line );
            if ( '' !== $line && ! in_array( $line, $lines, true ) ) {
                $lines[] = $line;
            }
        }
        return $lines;
    }

    public static function write( array $changes ): array {
        if ( ! \has_action( 'litespeed_save_conf' ) ) {
            throw new \RuntimeException( 'LiteSpeed Cache does not hook its litespeed_save_conf action on this request, so nothing was saved.' );
        }
        $notices = self::notices();
        \do_action( 'litespeed_save_conf', $changes );
        $stored = self::stored();
        $missed = array();
        foreach ( $changes as $id => $value ) {
            if ( ! array_key_exists( $id, $stored ) || self::shown( $stored[ $id ] ) !== self::shown( $value ) ) {
                $missed[] = $id;
            }
        }
        return array(
            'missed' => $missed,
            'said'   => array() === $missed ? array() : array_values( array_diff( self::notices(), $notices ) ),
        );
    }

    public static function unsaved_message( array $missed, array $said, array $saved, ?array $purge ): string {
        $message = sprintf( 'LiteSpeed Cache did not store %s.', implode( ', ', $missed ) );
        if ( array() !== $said ) {
            $message .= ' LiteSpeed said: ' . implode( ' ', $said );
        }
        if ( array() === $saved || null === $purge ) {
            return $message . ' Nothing was changed.';
        }
        $message .= sprintf(
            ' It did store %1$s, and its page cache was %2$s%3$s.',
            implode( ', ', $saved ),
            in_array( $purge['status'] ?? '', array( 'cleared', 'queued' ), true ) ? 'cleared' : 'not cleared',
            \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_litespeed_get_settings' ) ? '; wp_litespeed_get_settings reads every value now' : ''
        );
        foreach ( self::generated_kept( $saved ) as $kept ) {
            $message .= sprintf( ' LiteSpeed keeps serving the %1$s it built before %2$s changed: clear them with %3$s', $kept['files'], implode( ', ', $kept['settings'] ), $kept['clear'] );
        }
        return $message;
    }

    public static function waiting_for_quic_cloud( array $ids ): array {
        if ( false !== self::quic_cloud_connected() ) {
            return array();
        }
        $waiting = array();
        foreach ( array_intersect( $ids, self::QUIC_CLOUD ) as $id ) {
            if ( (bool) self::conf()->conf( $id ) ) {
                $waiting[] = $id;
            }
        }
        return $waiting;
    }

    public static function generated_kept( array $ids ): array {
        $ask  = \method_exists( '\\LiteSpeed\\Purge', 'has_purgeable_folder' );
        $kept = array();
        foreach ( array_intersect( array_keys( self::GENERATED ), $ids ) as $id ) {
            $folder = self::GENERATED[ $id ];
            if ( $ask && ! self::offers_purge( $folder ) ) {
                continue;
            }
            list( $files, $bar, $toolbox, $setting ) = self::GENERATED_FOLDERS[ $folder ];
            if ( ! isset( $kept[ $folder ] ) ) {
                $kept[ $folder ] = array(
                    'files'    => $files,
                    'settings' => array(),
                    'clear'    => sprintf(
                        'LiteSpeed\'s %1$s, in its admin bar menu%2$s under LiteSpeed › Toolbox › Purge. While %3$s is on, QUIC.cloud builds new ones as pages are visited, which spends the site\'s QUIC.cloud quota.',
                        $bar,
                        $bar === $toolbox ? ' or' : ', or ' . $toolbox,
                        $setting
                    ),
                );
            }
            $kept[ $folder ]['settings'][] = $id;
        }
        return array_values( $kept );
    }

    private static function offers_purge( string $folder ): bool {
        if ( 'lqip' === $folder ) {
            return (bool) \LiteSpeed\Purge::cls()->has_cache_folder( $folder );
        }
        return \LiteSpeed\Purge::has_purgeable_folder( $folder );
    }

    public static function purge( ?Cache_Purger $purger = null ): array {
        $request           = new Purge_Request( Purge_Request::SCOPE_SITE );
        $request->caches   = array( self::CACHE_LAYER );
        $request->deadline = Cache_Purger::deadline( self::PURGE_BUDGET );
        $reply             = ( $purger ?? new Cache_Purger() )->run( $request );
        foreach ( $reply['layers'] as $layer ) {
            if ( self::CACHE_LAYER === ( $layer['id'] ?? '' ) ) {
                return $layer;
            }
        }
        return array(
            'id'     => self::CACHE_LAYER,
            'status' => 'skipped',
            'reason' => 'api_missing',
            'detail' => 'LiteSpeed\'s page cache was not found on this request, so it was not cleared.' . ( \Easy_MCP_AI\Tools\Post_Type_Tool_Hint::may_reach( 'wp_clear_cache' ) ? ' Clear it with wp_clear_cache.' : '' ),
        );
    }

    private static function kind( string $id, $stored ): string {
        if ( isset( self::CHOICES[ $id ] ) ) {
            return 'choice';
        }
        if ( self::ROLES === $id ) {
            return 'roles';
        }
        if ( is_bool( $stored ) ) {
            return 'switch';
        }
        if ( is_int( $stored ) ) {
            return 'number';
        }
        return is_array( $stored ) ? 'lines' : 'text';
    }

    private static function override( string $id, $value ): ?string {
        $conf  = self::conf();
        $const = $conf::conf_const( $id );
        if ( \defined( 'LITESPEED_CONF' ) && \constant( 'LITESPEED_CONF' ) && \defined( $const ) && self::shown( self::cast( \constant( $const ), $id ) ) !== self::shown( $value ) ) {
            return 'constant';
        }
        if ( $conf->has_primary_conf( $id ) && self::shown( $conf->primary_conf( $id ) ) !== self::shown( $value ) ) {
            return 'primary_site';
        }
        $filtered = \apply_filters( 'litespeed_conf_load_option_' . $id, $value );
        if ( null !== $filtered && self::shown( $filtered ) !== self::shown( $value ) ) {
            return self::forced_by_fpo( $id ) ? 'full_page_optimization' : 'filter';
        }
        $forced = self::forced();
        return array_key_exists( $id, $forced ) && self::shown( $forced[ $id ] ) !== self::shown( $value ) ? 'forced' : null;
    }

    private static function forced(): array {
        $property = new \ReflectionProperty( '\\LiteSpeed\\Conf', '_forced_options' );
        if ( \PHP_VERSION_ID < 80100 ) {
            $property->setAccessible( true );
        }
        $forced = $property->getValue( self::conf() );
        return is_array( $forced ) ? $forced : array();
    }

    private static function forced_by_fpo( string $id ): bool {
        return \defined( '\\LiteSpeed\\FPO::REQUIRED' )
            && in_array( $id, (array) \constant( '\\LiteSpeed\\FPO::REQUIRED' ), true )
            && (bool) self::conf()->conf( 'fpo' );
    }

    private static function override_words( string $override ): string {
        switch ( $override ) {
            case 'constant':
                return 'is set by a LITESPEED_CONF__ constant in wp-config.php';
            case 'primary_site':
                return 'is taken from the network\'s primary site (LiteSpeed\'s "Use Primary Site Configuration")';
            case 'full_page_optimization':
                return 'is kept on by LiteSpeed\'s Full Page Optimization while that is on';
            case 'forced':
                return 'is forced by another plugin through LiteSpeed\'s litespeed_conf_force';
        }
        return 'is changed by a litespeed_conf_load_option filter';
    }

    private static function choice_words( string $id ): string {
        $words = array();
        foreach ( self::CHOICES[ $id ] as $value => $label ) {
            $words[] = sprintf( '%d (%s)', $value, $label );
        }
        return implode( ', ', $words );
    }

    private static function label( string $id ): string {
        if ( isset( self::SHARED_LABELS[ $id ] ) ) {
            return \wp_strip_all_tags( (string) \LiteSpeed\Lang::title( self::SHARED_LABELS[ $id ][0] ) ) . ' (' . self::SHARED_LABELS[ $id ][1] . ')';
        }
        return \wp_strip_all_tags( (string) \LiteSpeed\Lang::title( $id ) );
    }

    private static function in_range( string $id, $value ): bool {
        list( $min, $max ) = self::RANGES[ $id ] ?? array( 0, null );
        return is_int( $value ) && $value >= $min && ( null === $max || $value <= $max );
    }

    private static function range_words( string $id ): string {
        list( $min, $max ) = self::RANGES[ $id ] ?? array( 0, null );
        return null === $max ? sprintf( 'a whole number, %d or more', $min ) : sprintf( 'a whole number from %1$d to %2$d', $min, $max );
    }

    private static function shown( $value ) {
        return is_array( $value ) ? array_values( $value ) : $value;
    }

    private static function stored(): array {
        $stored = self::conf()->load_options( null, true );
        return is_array( $stored ) ? $stored : array();
    }

    private static function cast( $value, string $id ) {
        $conf   = self::conf();
        $method = new \ReflectionMethod( $conf, 'type_casting' );
        if ( \PHP_VERSION_ID < 80100 ) {
            $method->setAccessible( true );
        }
        return $method->invoke( $conf, $value, $id );
    }

    private static function quic_cloud_connected(): ?bool {
        if ( ! \class_exists( '\\LiteSpeed\\Cloud' ) || ! \method_exists( '\\LiteSpeed\\Cloud', 'activated' ) ) {
            return null;
        }
        return (bool) \LiteSpeed\Cloud::cls()->activated();
    }

    public static function advice( array $ids ): string {
        $excludes = array_intersect( $ids, self::TABS[ self::CACHE_EXCLUDES ] );
        $advice   = array();
        if ( count( $excludes ) < count( $ids ) ) {
            $advice[] = 'Check a few pages of the site now: these settings change how its CSS, JavaScript and images load. ' . self::ADVICE;
        }
        if ( array() !== $excludes ) {
            $advice[] = 'Open a page the exclusions name twice, logged out: its X-LiteSpeed-Cache header must not say hit. LiteSpeed reads its Force Cache URIs and Force Public Cache URIs first, so a page those name stays cached.';
        }
        return implode( ' ', $advice );
    }

    private static function notices(): array {
        $queued = \get_option( self::NOTICES_OPTION, array() );
        if ( is_string( $queued ) ) {
            $queued = json_decode( $queued, true );
        }
        $texts  = array();
        foreach ( is_array( $queued ) ? $queued : array() as $notice ) {
            if ( is_string( $notice ) ) {
                $texts[] = trim( \wp_strip_all_tags( $notice ) );
            }
        }
        return $texts;
    }

    private static function conf() {
        return \LiteSpeed\Conf::cls();
    }
}
