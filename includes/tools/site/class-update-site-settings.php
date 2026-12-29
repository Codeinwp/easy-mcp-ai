<?php
namespace Easy_MCP_AI\Tools\Site;

use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\MCP\Refusal_Text;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Delete_Outcome;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Site_Settings extends Base_Tool {

    const PAGE_FIELDS = array( 'page_on_front', 'page_for_posts' );

    const IMAGE_FIELDS = array( 'site_icon', 'site_logo' );

    const PRIVACY_FIELD = 'page_for_privacy_policy';

    const PRIVACY_OPTION = 'wp_page_for_privacy_policy';

    const PRIVACY_STATUSES = array( 'publish', 'draft' );

    public function get_name() {
        return 'wp_update_site_settings';
    }

    public function get_description() {
        return 'Updates WordPress site settings; only the fields sent change. Each field\'s description gives its rules, and a value WordPress would not store (an unknown timezone, a language not installed, a homepage or posts page that is not published, an image you cannot read) is refused and nothing is changed. To make a page the homepage, send `show_on_front: "page"` with `page_on_front`; `page_for_privacy_policy` sets the Settings > Privacy page. Permalinks (`permalink_structure`, `category_base`, `tag_base`) are saved as Settings > Permalinks saves them: the rewrite rules are rebuilt, WordPress writes its .htaccess or web.config rules where it can, and the newest published post\'s new URL is requested; when it answers 404 the previous permalinks are put back, nothing is changed and the error says what the server lacks. Sending the current permalink_structure again only rebuilds the rules. Plain permalinks (an empty structure) are refused. Any other key is refused and nothing is changed: admin email and site URL are not editable here (wp-admin > Settings). Requires `manage_options`. Changes take effect immediately; a new language applies from the next request. Returns { updated, changed_fields, unchanged_fields, title, description, show_on_front, page_on_front, page_for_posts, language, site_icon, site_icon_url, site_logo, page_for_privacy_policy, privacy_policy_url, notice, permalinks }, the last eight only when sent (permalinks: the three values as WordPress reads them, server_rules written/unchanged/not_written/not_needed, server_rules_to_add when not written, and check {result passed/failed/unknown/not_run, url, status}). `updated` is true when at least one setting changed its stored value (for site_icon and site_logo, the attachment WordPress reads to show it), and false, with `changed_fields` empty, when every setting sent already had that value.';
    }

    public function get_covers(): string {
        return 'homepage, posts page, site title, tagline, permalinks, site icon, site logo, timezone, date and time format, site language, privacy policy page';
    }

    public function get_match_phrases(): string {
        return 'page as homepage, set homepage, set page as homepage, front page, website front page, show on front, show front page, home page, website home page, blog page, blog posts page, website title, favicon, website icon, date format, time format';
    }

    public function get_category() {
        return 'site';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'title'          => array(
                    'type'        => 'string',
                    'description' => 'The site title.',
                ),
                'description'    => array(
                    'type'        => 'string',
                    'description' => 'The site tagline/description.',
                ),
                'timezone'        => array(
                    'type'        => 'string',
                    'description' => 'The site timezone string (e.g. America/New_York, Europe/London). A timezone WordPress does not know (offsets like "UTC+2" included) is refused and nothing is changed.',
                ),
                'timezone_string' => array(
                    'type'        => 'string',
                    'description' => 'Deprecated alias for `timezone`; accepted for backward compatibility.',
                ),
                'date_format'    => array(
                    'type'        => 'string',
                    'description' => 'The date format string (e.g. F j, Y).',
                ),
                'time_format'    => array(
                    'type'        => 'string',
                    'description' => 'The time format string (e.g. g:i a).',
                ),
                'posts_per_page' => array(
                    'type'        => 'integer',
                    'description' => 'The number of posts to show per page. -1 shows every post (WordPress keeps -1; any other negative number is stored as its absolute value, as before).',
                ),
                'language'       => array(
                    'type'        => 'string',
                    'description' => 'Site language: a locale installed on this site (e.g. "de_DE", "fr_FR"), or "en_US" / "" for English. A locale that is not installed is refused and nothing is changed; installing a language is not done here.',
                ),
                'show_on_front'  => array(
                    'type'        => 'string',
                    'enum'        => array( 'posts', 'page' ),
                    'description' => 'What the homepage shows: "posts" (the latest posts) or "page" (the static page in page_on_front).',
                ),
                'page_on_front'  => array(
                    'type'        => 'integer',
                    'description' => 'ID of a published page to use as the homepage; 0 clears it. Needs show_on_front "page" (a page ID while the homepage shows posts is refused) and a page other than page_for_posts.',
                ),
                'page_for_posts' => array(
                    'type'        => 'integer',
                    'description' => 'ID of a published page that lists the latest posts; 0 clears it. Needs show_on_front "page".',
                ),
                'page_for_privacy_policy' => array(
                    'type'        => 'integer',
                    'description' => 'ID of the page to use as the privacy policy page (Settings > Privacy); 0 clears it. A published or draft page, as Settings > Privacy offers; WordPress links a draft only once it is published. Needs `manage_privacy_options`, which a network gives only to super admins.',
                ),
                'site_icon'      => array(
                    'type'        => 'integer',
                    'description' => 'Attachment ID of an image in the media library (wp_list_media) to use as the site icon (browser tab and app icon; WordPress asks for a square image of at least 512 by 512 pixels); 0 removes it. An ID that is not an image you can read is refused.',
                ),
                'site_logo'      => array(
                    'type'        => 'integer',
                    'description' => 'Attachment ID of an image in the media library to use as the site logo; 0 removes it. Refused on a classic theme that does not support a custom logo.',
                ),
                'permalink_structure' => array(
                    'type'        => 'string',
                    'description' => 'The post permalink structure, with at least one structure tag: "/%postname%/" (Post name), "/%year%/%monthnum%/%postname%/" and so on; a server without URL rewriting needs one starting with "/index.php/". "" (Plain) is refused.',
                ),
                'category_base'       => array(
                    'type'        => 'string',
                    'description' => 'The prefix of category archive URLs, e.g. "topics"; "" for WordPress\'s default (category).',
                ),
                'tag_base'            => array(
                    'type'        => 'string',
                    'description' => 'The prefix of tag archive URLs, e.g. "topic"; "" for WordPress\'s default (tag).',
                ),
            ),
        );
    }

    public function refuse_undeclared_arguments( array $arguments ): void {
        $unknown = $this->undeclared_arguments( $arguments );
        if ( $unknown ) {
            throw new Detailed_Tool_Error(
                self::unsupported_message( $unknown ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                'Settable here: ' . implode( ', ', array_keys( $this->get_input_schema()['properties'] ) ) . '. Admin email and site URL are not; change them in wp-admin > Settings.' // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
    }

    public function execute( array $arguments ) {
        $this->refuse_undeclared_arguments( $arguments );
        $settable = array_keys( $this->get_input_schema()['properties'] );

        $params     = array_merge( self::settings_params( $arguments ), $this->front_page_params( $arguments ), self::image_params( $arguments ) );
        $privacy    = self::privacy_page_param( $arguments );
        $permalinks = $this->permalink_settings();
        $links      = $permalinks->values( Permalink_Settings::sent( $arguments ) );
        if ( empty( $params ) && empty( $links ) && null === $privacy ) {
            throw new Detailed_Tool_Error( 'No setting given. Pass at least one of the settings listed below; nothing was changed.', 'Settable: ' . implode( ', ', array_diff( $settable, array( 'timezone_string' ) ) ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        self::refuse_unknown_timezone( $params );

        $before = empty( $params ) ? array() : self::with_shown_images( $this->stored_settings( $params ) );
        $read = empty( $params ) ? $this->rest_request( 'GET', '/wp/v2/settings' ) : null;

        $saved = empty( $links ) ? null : $permalinks->apply( $links );

        $data = empty( $params ) ? $read : $this->write_settings( $params, $saved );
        $data = self::with_shown_images( is_array( $data ) ? $data : array() );

        list( $changed, $unchanged ) = self::changed_and_unchanged( $params, $before, $data );
        if ( null !== $saved ) {
            $changed   = array_merge( $changed, $saved['changed'] );
            $unchanged = array_merge( $unchanged, $saved['unchanged'] );
        }
        if ( null !== $privacy ) {
            if ( self::write_privacy_page( $privacy, $changed ) ) {
                $changed[] = self::PRIVACY_FIELD;
            } else {
                $unchanged[] = self::PRIVACY_FIELD;
            }
        }

        $result = array(
            'updated'          => ! empty( $changed ),
            'title'            => $data['title'] ?? null,
            'description'      => $data['description'] ?? null,
            'show_on_front'    => $data['show_on_front'] ?? null,
            'page_on_front'    => $data['page_on_front'] ?? null,
            'page_for_posts'   => $data['page_for_posts'] ?? null,
            'changed_fields'   => $changed,
            'unchanged_fields' => $unchanged,
        );
        if ( isset( $params['language'] ) ) {
            $result['language'] = isset( $data['language'] ) ? (string) $data['language'] : '';
        }
        foreach ( self::IMAGE_FIELDS as $field ) {
            if ( isset( $params[ $field ] ) ) {
                $result[ $field ] = $data[ $field ];
            }
        }
        if ( isset( $params['site_icon'] ) ) {
            $result['site_icon_url'] = (string) get_site_icon_url();
        }
        if ( null !== $privacy ) {
            $result[ self::PRIVACY_FIELD ] = $privacy;
            $result['privacy_policy_url']  = (string) get_privacy_policy_url();
            if ( 0 !== $privacy && 'publish' !== get_post_status( $privacy ) ) {
                $result['notice'] = sprintf( 'Page %d is a draft: WordPress links the privacy policy page only once it is published.', $privacy );
            }
        }
        if ( null !== $saved ) {
            $result['permalinks'] = $saved['permalinks'];
        }
        return $result;
    }

    private static function privacy_page_param( array $arguments ): ?int {
        if ( ! isset( $arguments[ self::PRIVACY_FIELD ] ) ) {
            return null;
        }
        $id = self::page_id( self::PRIVACY_FIELD, $arguments[ self::PRIVACY_FIELD ] );
        self::require_privacy_capability();
        if ( 0 !== $id ) {
            self::require_privacy_page( $id );
        }
        return $id;
    }

    public static function privacy_page_refusal( int $id ): ?string {
        try {
            self::require_privacy_capability();
            if ( 0 !== $id ) {
                self::require_privacy_page( $id );
            }
        } catch ( \RuntimeException | \InvalidArgumentException $e ) {
            return $e->getMessage();
        }
        return null;
    }

    private static function require_privacy_capability(): void {
        if ( current_user_can( 'manage_privacy_options' ) ) {
            return;
        }
        throw new \RuntimeException(
            is_multisite()
                ? 'Sorry, you are not allowed to set the privacy policy page: on a network WordPress gives manage_privacy_options only to super admins (manage_network). Nothing was changed.'
                : 'Sorry, you are not allowed to set the privacy policy page: it needs the manage_privacy_options capability. Nothing was changed.'
        );
    }

    private static function require_privacy_page( int $id ): void {
        $page = get_post( $id );
        if ( ! $page || 'page' !== $page->post_type ) {
            throw new \InvalidArgumentException( sprintf( '%s %d is not a page; nothing was changed.', self::PRIVACY_FIELD, $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $status = (string) $page->post_status;
        if ( in_array( $status, self::PRIVACY_STATUSES, true ) ) {
            return;
        }
        if ( 'trash' === $status ) {
            throw new \InvalidArgumentException( sprintf( 'Page %d is in the trash; nothing was changed. Restore it in wp-admin > Pages or pick a published or draft page.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        throw new \InvalidArgumentException(
            sprintf( 'Page %1$d is %2$s; nothing was changed. Settings > Privacy offers only published and draft pages.', $id, self::status_phrase( $status ) ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        );
    }

    private static function write_privacy_page( int $id, array $changed ): bool {
        $before = self::stored_privacy_page();
        update_option( self::PRIVACY_OPTION, $id );
        $stored = self::stored_privacy_page();
        if ( $stored === $id ) {
            return $before !== $id;
        }
        $kept    = $stored === $before;
        $message = $kept
            ? sprintf( 'WordPress did not store %1$s %2$d: the site still reads %3$d.', self::PRIVACY_FIELD, $id, $stored )
            : sprintf( 'WordPress stored %1$s %2$d instead of %3$d.', self::PRIVACY_FIELD, $stored, $id );
        if ( ! $changed ) {
            throw new \RuntimeException( $kept ? $message . ' Nothing was changed.' : $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        throw new Detailed_Tool_Error(
            Refusal_Text::fit( 'These settings were saved, but the privacy policy page sent was not: %s.', array( implode( ', ', $changed ) ) ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            $message // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        );
    }

    private static function stored_privacy_page(): int {
        $row = Delete_Outcome::stored_option( self::PRIVACY_OPTION );
        if ( null === $row ) {
            return (int) get_option( self::PRIVACY_OPTION );
        }
        return $row[0] && is_scalar( $row[1] ) ? (int) $row[1] : 0;
    }

    protected function permalink_settings(): Permalink_Settings {
        return new Permalink_Settings();
    }

    private function write_settings( array $params, ?array $saved ) {
        try {
            return $this->rest_request( 'POST', '/wp/v2/settings', $params );
        } catch ( \RuntimeException $e ) {
            if ( null === $saved || empty( $saved['changed'] ) ) {
                throw $e;
            }
            throw new Detailed_Tool_Error(
                Refusal_Text::fit( 'The permalink settings were saved (%s), but the other settings were not; WordPress\'s answer is below.', array( implode( ', ', $saved['changed'] ) ) ), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                $e->getMessage(), // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                '',
                $e
            );
        }
    }

    private static function settings_params( array $arguments ): array {
        $params = self::text_params( $arguments );

        if ( isset( $arguments['posts_per_page'] ) ) {
            $params['posts_per_page'] = self::posts_per_page_value( $arguments['posts_per_page'] );
        }

        if ( isset( $arguments['language'] ) ) {
            $params['language'] = self::resolve_language( $arguments['language'] );
        }
        return $params;
    }

    private static function text_params( array $arguments ): array {
        $params = array();

        if ( isset( $arguments['title'] ) ) {
            $params['title'] = self::markup_arg( $arguments, 'title' );
        }

        if ( isset( $arguments['description'] ) ) {
            $params['description'] = self::markup_arg( $arguments, 'description' );
        }

        if ( isset( $arguments['timezone'] ) ) {
            $params['timezone'] = sanitize_text_field( $arguments['timezone'] );
        } elseif ( isset( $arguments['timezone_string'] ) ) {
            $params['timezone'] = sanitize_text_field( $arguments['timezone_string'] );
        }

        if ( isset( $arguments['date_format'] ) ) {
            $params['date_format'] = sanitize_text_field( $arguments['date_format'] );
        }

        if ( isset( $arguments['time_format'] ) ) {
            $params['time_format'] = sanitize_text_field( $arguments['time_format'] );
        }
        return $params;
    }

    private static function posts_per_page_value( $ppp ): int {
        return ( is_numeric( $ppp ) && -1 === (int) $ppp ) ? -1 : absint( $ppp );
    }

    private static function refuse_unknown_timezone( array $params ): void {
        $zone_group = version_compare( (string) get_bloginfo( 'version' ), '6.1', '>=' ) ? \DateTimeZone::ALL_WITH_BC : \DateTimeZone::ALL;
        if ( isset( $params['timezone'] ) && '' !== $params['timezone']
            && ! in_array( $params['timezone'], timezone_identifiers_list( $zone_group ), true ) ) {
            throw new \InvalidArgumentException(
                sprintf( 'timezone "%s" is not a timezone WordPress accepts; nothing was changed. Use an identifier such as "Europe/London" or "UTC" (offsets like "UTC+2" are not accepted).', $params['timezone'] ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
    }

    private function stored_settings( array $params ): array {
        $before = $this->rest_request( 'GET', '/wp/v2/settings' );
        $before = is_array( $before ) ? $before : array();
        foreach ( array_keys( $params ) as $field ) {
            if ( ! array_key_exists( $field, $before ) ) {
                throw new \RuntimeException(
                    sprintf( 'WordPress does not offer the setting "%s" through its REST settings endpoint on this site (a plugin may have unregistered it), so it cannot be saved; nothing was changed.', $field ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                );
            }
        }
        return $before;
    }

    private static function changed_and_unchanged( array $params, array $before, array $data ): array {
        $changed   = array();
        $unchanged = array();
        foreach ( array_keys( $params ) as $field ) {
            $old = self::comparable( $field, $before[ $field ] );
            $new = self::comparable( $field, array_key_exists( $field, $data ) ? $data[ $field ] : $before[ $field ] );
            if ( $old === $new ) {
                $unchanged[] = $field;
            } else {
                $changed[] = $field;
            }
        }
        return array( $changed, $unchanged );
    }

    private static function with_shown_images( array $settings ): array {
        foreach ( self::IMAGE_FIELDS as $field ) {
            $settings[ $field ] = self::shown_image( $field );
        }
        return $settings;
    }

    private static function shown_image( string $field ): int {
        if ( 'site_icon' === $field ) {
            return (int) get_option( 'site_icon' );
        }
        $logo = get_theme_mod( 'custom_logo' );
        return is_numeric( $logo ) ? (int) $logo : 0;
    }

    private static function resolve_language( $value ): string {
        if ( ! is_string( $value ) ) {
            throw new \InvalidArgumentException( 'language must be a locale string such as "de_DE", or "en_US" for English; nothing was changed.' );
        }
        $locale = trim( $value );
        if ( '' === $locale || 'en_US' === $locale ) {
            return '';
        }
        $allowed = self::installed_languages();
        if ( in_array( $locale, $allowed, true ) ) {
            return $locale;
        }
        throw self::language_not_installed( $locale, $allowed );
    }

    private static function installed_languages(): array {
        $allowed = function_exists( 'get_available_languages' ) ? (array) get_available_languages() : array();
        if ( ! is_multisite() && defined( 'WPLANG' ) && '' !== WPLANG && 'en_US' !== WPLANG ) {
            $allowed[] = WPLANG;
        }
        return $allowed;
    }

    private static function language_not_installed( string $locale, array $allowed ): \InvalidArgumentException {
        $shown     = function_exists( 'mb_substr' ) ? mb_substr( $locale, 0, 30 ) : substr( $locale, 0, 30 );
        $installed = array_slice( array_values( array_unique( array_map( 'strval', $allowed ) ) ), 0, 5 );
        $list      = $installed ? implode( ', ', $installed ) . ( count( $allowed ) > 5 ? ', …' : '' ) . ', en_US' : 'en_US only';
        return new \InvalidArgumentException(
            sprintf( 'language "%1$s" is not installed on this site; WordPress would keep the current one, so nothing was changed. Installed: %2$s.', $shown, $list ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        );
    }

    private static function comparable( string $field, $value ) {
        if ( 'language' === $field && ( '' === $value || 'en_US' === $value || null === $value ) ) {
            return 'en_US';
        }
        return $value;
    }

    private function front_page_params( array $arguments ): array {
        $params = array();
        if ( isset( $arguments['show_on_front'] ) ) {
            if ( ! in_array( $arguments['show_on_front'], array( 'posts', 'page' ), true ) ) {
                throw new \InvalidArgumentException( 'show_on_front must be "posts" or "page"; nothing was changed.' );
            }
            $params['show_on_front'] = $arguments['show_on_front'];
        }
        foreach ( self::PAGE_FIELDS as $field ) {
            if ( isset( $arguments[ $field ] ) ) {
                $params[ $field ] = self::page_id( $field, $arguments[ $field ] );
                if ( 0 !== $params[ $field ] ) {
                    self::require_published_page( $field, $params[ $field ] );
                }
            }
        }
        if ( ! $params ) {
            return $params;
        }

        $registered = get_registered_settings();
        foreach ( array_keys( $params ) as $field ) {
            if ( empty( $registered[ $field ]['show_in_rest'] ) ) {
                throw new \InvalidArgumentException( sprintf( '%s cannot be set on this site: its REST settings endpoint does not accept it (WordPress 6.0.1 added it). Nothing was changed.', $field ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }

        $stored_show = (string) get_option( 'show_on_front', 'posts' );
        $show        = $params['show_on_front'] ?? $stored_show;
        $front       = $params['page_on_front'] ?? (int) get_option( 'page_on_front', 0 );
        $blog        = $params['page_for_posts'] ?? (int) get_option( 'page_for_posts', 0 );

        if ( 'page' === $show && 'page' !== $stored_show ) {
            foreach ( array( 'page_on_front' => $front, 'page_for_posts' => $blog ) as $field => $id ) {
                if ( 0 !== $id ) {
                    self::require_published_page( $field, $id );
                }
            }
        }

        if ( 'page' === $show && 0 === $front ) {
            throw new \InvalidArgumentException( 'Nothing was changed: show_on_front "page" needs page_on_front set to a published page ID.' );
        }
        if ( 'page' !== $show && ( ! empty( $params['page_on_front'] ) || ! empty( $params['page_for_posts'] ) ) ) {
            throw new \InvalidArgumentException( 'Nothing was changed: a page ID has no effect while show_on_front is "posts". Pass show_on_front "page" too.' );
        }
        if ( 0 !== $front && $front === $blog ) {
            throw new \InvalidArgumentException( sprintf( 'Nothing was changed: page %d cannot be both the front page and the posts page.', $front ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $params;
    }

    private static function page_id( string $field, $value ): int {
        $id = self::whole_id( $value );
        if ( null === $id ) {
            throw new \InvalidArgumentException( sprintf( '%s must be a page ID, or 0 to clear it; nothing was changed.', $field ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $id;
    }

    private static function whole_id( $value ): ?int {
        if ( is_int( $value ) && $value >= 0 ) {
            return $value;
        }
        if ( is_string( $value ) && ctype_digit( $value ) ) {
            return (int) $value;
        }
        return null;
    }

    private static function image_params( array $arguments ): array {
        $params = array();
        foreach ( self::IMAGE_FIELDS as $field ) {
            if ( ! isset( $arguments[ $field ] ) ) {
                continue;
            }
            $id = self::whole_id( $arguments[ $field ] );
            if ( null === $id ) {
                throw new \InvalidArgumentException( sprintf( '%s must be the attachment ID of an image, or 0 to remove it; nothing was changed.', $field ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( 0 !== $id ) {
                if ( 'site_logo' === $field ) {
                    self::require_logo_support();
                }
                self::require_readable_image( $field, $id );
            }
            $params[ $field ] = $id;
        }
        return $params;
    }

    private static function require_readable_image( string $field, int $id ): void {
        $post = get_post( $id );
        if ( ! $post || 'attachment' !== $post->post_type || ! current_user_can( 'read_post', $id ) ) {
            throw new \InvalidArgumentException( sprintf( '%s %d is not an attachment in the media library that you can read; nothing was changed. Use wp_list_media to find the ID.', $field, $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! wp_attachment_is_image( $id ) ) {
            throw new \InvalidArgumentException( sprintf( '%s: attachment %d is not an image; nothing was changed. Pick an image from the media library.', $field, $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function require_logo_support(): void {
        if ( ! wp_is_block_theme() && ! current_theme_supports( 'custom-logo' ) ) {
            throw new \InvalidArgumentException( 'site_logo cannot be set: the active theme is a classic theme without custom logo support, so it would not show a logo; nothing was changed.' );
        }
    }

    private static function require_published_page( string $field, int $id ): void {
        $page = get_post( $id );
        if ( ! $page || 'page' !== $page->post_type ) {
            throw new \InvalidArgumentException( sprintf( '%s %d is not a page. Use wp_list_pages to find the ID.', $field, $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $status = (string) $page->post_status;
        if ( 'publish' === $status ) {
            return;
        }
        if ( 'trash' === $status ) {
            throw new \InvalidArgumentException( sprintf( 'Page %d is in the trash, not published. Restore it in wp-admin > Pages or pick a published page.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        throw new \InvalidArgumentException(
            sprintf( 'Page %d is %s, not published. Publish it first (wp_update_page, status "publish") or pick a published page.', $id, self::status_phrase( $status ) ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        );
    }

    private static function status_phrase( string $status ): string {
        $states = array(
            'draft'   => 'a draft',
            'pending' => 'pending review',
            'future'  => 'scheduled',
        );
        return $states[ $status ] ?? $status;
    }

    private static function unsupported_message( array $keys ): string {
        $head  = 'Nothing was changed: unsupported setting(s) ';
        $tail  = '. This tool sets only the fields in its schema; change others in wp-admin > Settings.';
        $shown = array_slice( array_values( array_map( array( __CLASS__, 'printable_key' ), $keys ) ), 0, 3 );
        $each  = intdiv( Detailed_Tool_Error::MAX_MESSAGE - strlen( $head ) - strlen( $tail ) - 2 * ( count( $shown ) - 1 ), count( $shown ) );
        foreach ( $shown as $i => $key ) {
            if ( '' === $key ) {
                $shown[ $i ] = '?';
            } elseif ( strlen( $key ) > $each ) {
                $shown[ $i ] = substr( $key, 0, $each - 3 ) . '...';
            }
        }
        return $head . implode( ', ', $shown ) . $tail;
    }

    private static function printable_key( $key ): string {
        return (string) preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $key );
    }
}
