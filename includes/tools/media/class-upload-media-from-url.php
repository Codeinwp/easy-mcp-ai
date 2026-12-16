<?php
namespace Easy_MCP_AI\Tools\Media;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Events_Manager_Posts;
use Easy_MCP_AI\Tools\Streamed_Download;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Upload_Media_From_Url extends Base_Tool {

    const HTTP_TIMEOUT_SECONDS = 30;

    public function get_name() {
        return 'wp_upload_media_from_url';
    }

    public function get_description() {
        return 'Downloads a file from a URL and imports it into the WordPress media library. Supply exactly one source: `url` (a public HTTPS URL — HTTPS only by default, local/private IPs blocked via DNS-resolved SSRF check; site owners can allow http via the easy_mcp_ai_allow_http_media_url filter) or `file` (a client file handoff — a generated or user-attached file the client references as an object with download_url and file_id, which the client fills in). Local paths and bare file IDs cannot be fetched: for a file on your side, use wp_upload_media (base64, or its one-time upload link). Optional: `filename` (override; for a file handoff the resolved name must carry an allowed extension such as image.png), `title`, `alt_text`, `caption`, `description` (the attachment\'s Description field, stored as post_content), `slug` (the attachment\'s URL slug; WordPress adds a suffix when it is taken), `post_id` (attach to a parent post), `featured_image` (true, with `post_id`: also make the imported image that post\'s featured image; needs edit rights on the post, a post type with featured images, and an image file — otherwise nothing is imported). Size limit: site `wp_max_upload_size()`. Returns { id, source_url, mime_type, title, alt_text, caption, file_size }, the text fields as stored, plus `slug` (as stored) when `slug` was sent and `featured_image` (true when it was set) when that was sent; use id as featured_media or source_url in post content. An `alt_text` WordPress did not store is an error naming the attachment the file was imported as. Avoids the ~33% base64 overhead of wp_upload_media.';
    }

    public function get_category() {
        return 'media';
    }

    public function get_required_capability() {
        return 'upload_files';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'openWorldHint'   => true,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'url'      => array(
                    'type'        => 'string',
                    'description' => 'Public HTTPS URL to the file (http allowed only if the site enables the easy_mcp_ai_allow_http_media_url filter). Private/internal IPs are rejected. Supply either url or file, never both.',
                ),
                'file'     => array(
                    'type'        => 'object',
                    'description' => 'Client file handoff (a generated or user-attached file the client references). The client fills this in; download_url is a temporary HTTPS URL the site fetches. Supply either file or url, never both.',
                    'properties'  => array(
                        'download_url' => array( 'type' => 'string' ),
                        'file_id'      => array( 'type' => 'string' ),
                        'mime_type'    => array( 'type' => 'string' ),
                        'file_name'    => array( 'type' => 'string' ),
                    ),
                    'required'    => array( 'download_url', 'file_id' ),
                ),
                'filename' => array(
                    'type'        => 'string',
                    'description' => 'Optional filename override. Resolution order: this value, then file.file_name, then the URL basename. For a file handoff the resolved name must carry an allowed extension (signed download URLs often have none), unless file.mime_type names an image type the site allows. An image whose name has an unknown extension (.jfif) is stored under the type its bytes hold.',
                ),
                'title'    => array(
                    'type'        => 'string',
                    'description' => 'Optional attachment title.',
                ),
                'alt_text' => array(
                    'type'        => 'string',
                    'description' => 'Optional alt text for accessibility.',
                ),
                'caption'  => array(
                    'type'        => 'string',
                    'description' => 'Optional caption (stored as post_excerpt). HTML WordPress would remove for your account (a script, an iframe, an event handler) is refused, naming it, before the download.',
                ),
                'post_id'        => array(
                    'type'        => 'integer',
                    'description' => 'Optional parent post ID to attach the media to.',
                ),
                'description'    => array(
                    'type'        => 'string',
                    'description' => 'Optional attachment description (the Description field, stored as post_content). HTML WordPress would remove for your account is refused, naming it, before the download.',
                ),
                'slug'           => array(
                    'type'        => 'string',
                    'description' => 'Optional attachment slug (post_name). WordPress sanitizes it and adds a suffix such as -2 when it is taken; the stored slug is returned.',
                ),
                'featured_image' => array(
                    'type'        => 'boolean',
                    'description' => 'With post_id: also set the imported image as that post\'s featured image. Default false. Refused, before anything is fetched, without post_id, for a post you cannot edit or whose type has no featured images; refused before import when the file is not an image.',
                ),
            ),
        );
    }

    public function get_definition() {
        $definition          = parent::get_definition();
        $definition['_meta'] = array( 'openai/fileParams' => array( 'file' ) );
        return $definition;
    }

    public function get_redacted_arguments() {
        return array( 'url' );
    }

    public function execute( array $arguments ) {
        $this->refuse_switched_off_route( 'POST', '/wp/v2/media' );
        $source = $this->resolve_source( $arguments );

        self::refuse_non_text_fields( $arguments );
        self::refuse_filtered_fields( $arguments );
        $slug           = $this->parse_slug( $arguments );
        $featured       = $this->featured_image_target( $arguments );
        $parent_post_id = self::attachable_parent( $arguments );

        $url      = $this->validate_remote_url( $source['url'] );
        $filename = $this->resolve_filename( $arguments, $source['filename_hint'], $source['handoff'], $url, $source['mime_hint'] );

        $max_bytes = wp_max_upload_size();
        $this->refuse_declared_oversize( $url, $max_bytes );

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $tmp_file = wp_tempnam( $filename );
        if ( ! $tmp_file ) {
            throw new \RuntimeException( 'Could not create temporary file.' );
        }

        $body_len = $this->download_to( $url, $tmp_file, $max_bytes );
        $checked  = self::checked_file( $tmp_file, $filename, $featured );

        $file_array = array(
            'name'     => $checked['name'],
            'tmp_name' => $tmp_file,
            'type'     => $checked['type'],
            'size'     => $body_len,
        );

        $attachment_id = Upload_Type_Check::sideload( $file_array, (int) $parent_post_id, self::creation_post_data( $slug ), $checked['sha256'] );
        if ( \is_wp_error( $attachment_id ) ) {
            \wp_delete_file( $tmp_file );
            throw new \RuntimeException( $attachment_id->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }

        self::apply_attachment_fields( $attachment_id, $arguments, $featured );

        $attachment = get_post( $attachment_id );

        $result = array(
            'id'         => (int) $attachment_id,
            'source_url' => wp_get_attachment_url( $attachment_id ),
            'mime_type'  => $attachment ? (string) $attachment->post_mime_type : (string) $checked['type'],
            'title'      => $attachment ? (string) $attachment->post_title : '',
            'alt_text'   => (string) get_post_meta( (int) $attachment_id, '_wp_attachment_image_alt', true ),
            'caption'    => $attachment ? (string) $attachment->post_excerpt : '',
            'file_size'  => $body_len,
        );
        if ( null !== $slug ) {
            $result['slug'] = $attachment ? (string) $attachment->post_name : '';
        }
        if ( array_key_exists( 'featured_image', $arguments ) ) {
            $result['featured_image'] = $featured > 0;
        }
        return $result;
    }

    private function resolve_source( array $arguments ): array {
        $has_url  = array_key_exists( 'url', $arguments );
        $has_file = array_key_exists( 'file', $arguments );
        if ( $has_url === $has_file ) {
            throw new \InvalidArgumentException( 'Supply exactly one source: url, or file (a client file handoff carrying download_url and file_id).' );
        }

        if ( $has_file ) {
            $file = $this->validate_file_reference( $arguments['file'] );
            return array(
                'url'           => $file['download_url'],
                'filename_hint' => isset( $file['file_name'] ) ? (string) $file['file_name'] : '',
                'mime_hint'     => isset( $file['mime_type'] ) ? (string) $file['mime_type'] : '',
                'handoff'       => true,
            );
        }
        $this->validate_required( $arguments, array( 'url' ) );
        return array(
            'url'           => (string) $arguments['url'],
            'filename_hint' => '',
            'mime_hint'     => '',
            'handoff'       => false,
        );
    }

    private static function refuse_non_text_fields( array $arguments ): void {
        foreach ( array( 'caption', 'description' ) as $field ) {
            if ( array_key_exists( $field, $arguments ) && null !== $arguments[ $field ] && ! is_scalar( $arguments[ $field ] ) ) {
                throw new \InvalidArgumentException( sprintf( '%s must be text. Nothing was imported.', $field ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
    }

    private static function refuse_filtered_fields( array $arguments ): void {
        $fields = array();
        foreach ( array( 'caption' => 'post_excerpt', 'description' => 'post_content' ) as $argument => $field ) {
            if ( isset( $arguments[ $argument ] ) ) {
                $fields[ $field ] = (string) $arguments[ $argument ];
            }
        }
        \Easy_MCP_AI\MCP\Html_Loss_Guard::refuse_attachment_fields( $fields );
    }

    private function resolve_filename( array $arguments, string $filename_hint, bool $handoff, string $url, string $mime_hint = '' ): string {
        $filename = '';
        if ( ! empty( $arguments['filename'] ) ) {
            $filename = sanitize_file_name( (string) $arguments['filename'] );
        }
        if ( '' === $filename && '' !== $filename_hint ) {
            $filename = sanitize_file_name( $filename_hint );
        }
        if ( '' === $filename ) {
            $path     = (string) wp_parse_url( $url, PHP_URL_PATH );
            $filename = sanitize_file_name( basename( $path ) );
        }
        if ( $handoff ) {
            $type = wp_check_filetype( $filename );
            if ( empty( $type['type'] ) ) {
                $hinted   = self::image_filename_for_type( $filename, $mime_hint );
                $filename = null !== $hinted ? $hinted : $filename;
                $type     = wp_check_filetype( $filename );
            }
            $prefilter_may_allow = '' !== pathinfo( $filename, PATHINFO_EXTENSION ) && has_filter( Upload_Type_Check::PREFILTER );
            if ( '' === $filename || ( empty( $type['type'] ) && ! $prefilter_may_allow ) ) {
                throw new \InvalidArgumentException( 'Supply filename with an allowed file extension (for example image.png): the file handoff carries no usable filename.' );
            }
        }
        if ( '' === $filename ) {
            $filename = 'remote-' . wp_generate_password( 8, false ) . '.bin';
        }
        return $filename;
    }

    private function refuse_declared_oversize( string $url, int $max_bytes ): void {
        $head = wp_safe_remote_head(
            $url,
            array(
                'timeout'             => self::HTTP_TIMEOUT_SECONDS,
                'redirection'         => 5,
                'limit_response_size' => 1,
            )
        );
        if ( is_wp_error( $head ) ) {
            return;
        }
        $code = (int) wp_remote_retrieve_response_code( $head );
        if ( $code < 200 || $code >= 400 ) {
            return;
        }
        $declared_len = (int) wp_remote_retrieve_header( $head, 'content-length' );
        if ( $declared_len > 0 && $declared_len > $max_bytes ) {
            throw new \InvalidArgumentException(
                sprintf( 'Remote file too large (%s). Maximum upload size is %s.', size_format( $declared_len ), size_format( $max_bytes ) ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
    }

    private function download_to( string $url, string $tmp_file, int $max_bytes ): int {
        $response = wp_safe_remote_get(
            $url,
            array(
                'timeout'             => self::HTTP_TIMEOUT_SECONDS,
                'redirection'         => 5,
                'limit_response_size' => $max_bytes + 1,
                'stream'              => true,
                'filename'            => $tmp_file,
            )
        );
        if ( is_wp_error( $response ) ) {
            $storage_failed = Streamed_Download::target_unwritable( $tmp_file, true );
            \wp_delete_file( $tmp_file );
            if ( $storage_failed ) {
                throw Streamed_Download::refusal( 'nothing was imported' );
            }
            throw new \RuntimeException(
                sprintf( 'Could not fetch remote URL (%s). Request a fresh URL or file handoff and retry.', sanitize_key( (string) $response->get_error_code() ) ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
        $status = (int) wp_remote_retrieve_response_code( $response );
        if ( $status < 200 || $status >= 300 ) {
            \wp_delete_file( $tmp_file );
            throw new \RuntimeException(
                sprintf( 'Remote URL returned HTTP %d.', $status ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }

        clearstatcache( true, $tmp_file );
        // phpcs:ignore WordPress.WP.AlternativeFunctions.filesize_filesize
        $body_len = (int) @filesize( $tmp_file );
        if ( $body_len > $max_bytes ) {
            \wp_delete_file( $tmp_file );
            throw new \InvalidArgumentException(
                sprintf( 'Remote file too large at %s. Maximum upload size is %s.', size_format( $body_len ), size_format( $max_bytes ) ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
        $storage_failed = true;
        try {
            $storage_failed = ! Streamed_Download::can_grow( $tmp_file );
        } finally {
            if ( $storage_failed || $body_len <= 0 ) {
                \wp_delete_file( $tmp_file );
            }
        }
        if ( $storage_failed ) {
            throw Streamed_Download::refusal( 'nothing was imported' );
        }
        if ( $body_len <= 0 ) {
            throw new \RuntimeException( 'Remote URL returned an empty body.' );
        }
        return $body_len;
    }

    private static function checked_file( string $tmp_file, string $filename, int $featured ): array {
        $known = wp_check_filetype( $filename );
        if ( empty( $known['type'] ) ) {
            $renamed  = self::image_filename_from_bytes( $filename, $tmp_file );
            $filename = null !== $renamed ? $renamed : $filename;
        }
        try {
            $check = Upload_Type_Check::check( $tmp_file, $filename );
        } catch ( \Throwable $e ) {
            \wp_delete_file( $tmp_file );
            throw $e;
        }
        $not_image = self::featured_image_type_refusal( $featured, $check['type'] );
        if ( null !== $not_image ) {
            \wp_delete_file( $tmp_file );
            throw new \InvalidArgumentException( $not_image ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $check;
    }

    private static function attachable_parent( array $arguments ): int {
        $parent_post_id = isset( $arguments['post_id'] ) ? self::optional_id_arg( $arguments['post_id'], 'post_id', 'the ID of a post, or 0 for none' ) : 0;
        if ( $parent_post_id > 0 && ! get_post( $parent_post_id ) ) {
            throw new \InvalidArgumentException(
                sprintf( 'Post %d not found, so nothing can be attached to it. Nothing was imported.', $parent_post_id ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
        if ( $parent_post_id > 0 && ! current_user_can( 'edit_post', $parent_post_id ) ) {
            throw new \RuntimeException(
                sprintf( 'You do not have permission to attach media to post %d. Nothing was imported.', $parent_post_id ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
        return $parent_post_id;
    }

    private static function creation_post_data( ?string $slug ): array {
        return null === $slug ? array() : array( 'post_name' => wp_slash( $slug ) );
    }

    private static function apply_attachment_fields( int $attachment_id, array $arguments, int $featured ): void {
        $post_update = array( 'ID' => $attachment_id );
        if ( array_key_exists( 'title', $arguments ) ) {
            $post_update['post_title'] = wp_slash( sanitize_text_field( (string) $arguments['title'] ) );
        }
        if ( array_key_exists( 'caption', $arguments ) ) {
            $post_update['post_excerpt'] = wp_slash( (string) $arguments['caption'] );
        }
        $post_update = self::add_post_fields( $post_update, $arguments );
        if ( count( $post_update ) > 1 ) {
            wp_update_post( $post_update );
        }
        $alt_refusal = null;
        if ( array_key_exists( 'alt_text', $arguments ) ) {
            $alt = wp_slash( sanitize_text_field( (string) $arguments['alt_text'] ) );
            try {
                Alt_Text_Write::check(
                    $attachment_id,
                    $alt,
                    '',
                    static function () use ( $attachment_id, $alt ) {
                        update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );
                    }
                );
            } catch ( \RuntimeException $e ) {
                $alt_refusal = $e->getMessage();
            }
        }
        if ( $featured > 0 ) {
            try {
                self::set_featured_image( $featured, $attachment_id );
            } catch ( \RuntimeException $e ) {
                if ( null === $alt_refusal ) {
                    throw $e;
                }
                throw new \RuntimeException( sprintf( '%s Imported as attachment %d, but not as the featured image of post %d; set both again.', $alt_refusal, $attachment_id, $featured ), 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( null !== $alt_refusal ) {
            $done = sprintf( 'Imported as attachment %d', $attachment_id ) . ( $featured > 0 ? sprintf( ', the featured image of post %d', $featured ) : '' );
            throw new \RuntimeException( $alt_refusal . ' ' . $done . '; set its alt text again.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private function parse_slug( array $arguments ): ?string {
        if ( ! isset( $arguments['slug'] ) ) {
            return null;
        }
        $slug = $arguments['slug'];
        if ( ! is_string( $slug ) || '' === trim( $slug ) || '' === sanitize_title( $slug ) ) {
            throw new \InvalidArgumentException( 'slug must contain letters or numbers that can form a URL slug; omit it to keep the slug WordPress derives from the title. Nothing was imported.' );
        }
        return trim( $slug );
    }

    private function featured_image_target( array $arguments ): int {
        if ( ! isset( $arguments['featured_image'] ) || ! rest_sanitize_boolean( $arguments['featured_image'] ) ) {
            return 0;
        }
        $post_id = isset( $arguments['post_id'] ) ? (int) $arguments['post_id'] : 0;
        if ( $post_id <= 0 ) {
            throw new \InvalidArgumentException( 'featured_image needs post_id: the featured image is set on that post. Nothing was imported.' );
        }
        $post = get_post( $post_id );
        if ( ! $post ) {
            throw new \InvalidArgumentException( sprintf( 'Post %d not found, so its featured image cannot be set. Nothing was imported.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $type = isset( $post->post_type ) ? (string) $post->post_type : 'post';
        if ( ! post_type_supports( $type, 'thumbnail' ) ) {
            throw new \InvalidArgumentException( sprintf( 'Post %1$d is a "%2$s", a post type without featured images. Nothing was imported.', $post_id, $type ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            throw new \RuntimeException( sprintf( 'You do not have permission to edit post %d, so its featured image cannot be set. Nothing was imported.', $post_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        Events_Manager_Posts::refuse_owned( $post_id );
        return $post_id;
    }

    private static function featured_image_type_refusal( int $featured, string $type ): ?string {
        if ( $featured <= 0 || 0 === strpos( $type, 'image/' ) ) {
            return null;
        }
        return sprintf( 'featured_image needs an image, and this file is %s. Nothing was imported.', '' !== $type ? $type : 'of an unknown type' );
    }

    private static function add_post_fields( array $post_update, array $arguments ): array {
        if ( array_key_exists( 'description', $arguments ) ) {
            $post_update['post_content'] = wp_slash( (string) $arguments['description'] );
        }
        return $post_update;
    }

    private static function set_featured_image( int $post_id, int $attachment_id ): void {
        set_post_thumbnail( $post_id, $attachment_id );
        if ( (int) get_post_meta( $post_id, '_thumbnail_id', true ) !== (int) $attachment_id ) {
            throw new \RuntimeException(
                sprintf( 'Attachment %1$d was imported, but WordPress did not set it as the featured image of post %2$d. Set it with wp_update_post (featured_media), or remove the attachment with wp_delete_media.', $attachment_id, $post_id ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
    }

    private function validate_file_reference( $file ) {
        if ( ! is_array( $file ) ) {
            throw Local_Path::refusal( 'file must be a client file object carrying download_url and file_id; local paths and bare file IDs cannot be fetched.' );
        }
        if ( ! isset( $file['download_url'] ) || ( is_string( $file['download_url'] ) && '' === trim( $file['download_url'] ) ) ) {
            throw Local_Path::refusal( 'Your client did not fill in the file handoff (file.download_url is empty); only clients that support file handoffs do. Nothing was imported.' );
        }
        foreach ( array( 'download_url', 'file_id' ) as $key ) {
            if ( ! isset( $file[ $key ] ) || ! is_string( $file[ $key ] ) || '' === trim( $file[ $key ] ) ) {
                throw Local_Path::refusal( sprintf( 'file.%s must be a non-empty string, so your client did not fill in this file handoff. If you have a public address, send it as url instead. Nothing was imported.', $key ) );
            }
        }
        foreach ( array( 'file_name', 'mime_type' ) as $key ) {
            if ( array_key_exists( $key, $file ) && ! is_string( $file[ $key ] ) ) {
                throw new \InvalidArgumentException( 'file.file_name and file.mime_type must be strings when supplied.' );
            }
        }
        $file['download_url'] = trim( $file['download_url'] );
        return $file;
    }

    private function validate_remote_url( $url ) {
        if ( Local_Path::looks_like( $url ) ) {
            throw Local_Path::refusal( 'That is a path on your side (a local file, file:// or sandbox: path), and this site cannot read your files, so nothing was imported.' );
        }
        $url    = trim( $url );
        $parsed = wp_parse_url( $url );

        if ( is_array( $parsed ) && '' !== $url && ! isset( $parsed['scheme'] ) && ! isset( $parsed['host'] ) ) {
            throw Local_Path::refusal( 'That has no https://, so it is not a web address. If it names a file on your side, this site cannot read your files. Nothing was imported.' );
        }
        if ( ! $parsed || empty( $parsed['host'] ) ) {
            throw new \InvalidArgumentException( 'Invalid URL.' );
        }
        $scheme = strtolower( isset( $parsed['scheme'] ) ? $parsed['scheme'] : '' );
        $allow_http      = (bool) apply_filters( 'easy_mcp_ai_allow_http_media_url', false );
        $allowed_schemes = $allow_http ? array( 'http', 'https' ) : array( 'https' );
        if ( ! in_array( $scheme, $allowed_schemes, true ) ) {
            throw new \InvalidArgumentException( $allow_http ? 'URL must use http or https.' : 'URL must use HTTPS.' );
        }
        if ( ! empty( $parsed['user'] ) || ! empty( $parsed['pass'] ) ) {
            throw new \InvalidArgumentException( 'URLs containing userinfo are not allowed.' );
        }

        $host = $parsed['host'];
        if ( '' === $host ) {
            throw new \InvalidArgumentException( 'URL host is empty.' );
        }
        if ( '[' === $host[0] ) {
            $host = trim( $host, '[]' );
        }

        if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
            $this->reject_if_unsafe_ip( $host );
            return esc_url_raw( $url );
        }

        $resolved = $this->resolve_host( $host );
        if ( empty( $resolved ) ) {
            throw new \InvalidArgumentException(
                sprintf( 'Could not resolve host: %s', $host ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }
        foreach ( $resolved as $ip ) {
            $this->reject_if_unsafe_ip( $ip );
        }

        return esc_url_raw( $url );
    }

    private function resolve_host( $host ) {
        if ( ! function_exists( 'dns_get_record' ) ) {
            throw new \RuntimeException(
                'Cannot validate remote URL: dns_get_record() is unavailable on this PHP install. Re-enable it (it ships with PHP since 5.3) before using wp_upload_media_from_url.'
            );
        }

        $ips = array();

        $records = @dns_get_record( $host, DNS_A | DNS_AAAA ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
        if ( ! is_array( $records ) ) {
            return $ips;
        }
        foreach ( $records as $rec ) {
            $type = isset( $rec['type'] ) ? $rec['type'] : '';
            if ( 'A' === $type && ! empty( $rec['ip'] ) ) {
                $ips[] = (string) $rec['ip'];
            } elseif ( 'AAAA' === $type && ! empty( $rec['ipv6'] ) ) {
                $ips[] = (string) $rec['ipv6'];
            }
        }
        return $ips;
    }

    private function reject_if_unsafe_ip( $ip ) {
        if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
            throw new \InvalidArgumentException(
                sprintf( 'Invalid IP address: %s', $ip ) // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            );
        }

        if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) && 0 === stripos( $ip, '::ffff:' ) ) {
            $maybe_v4 = substr( $ip, 7 );
            if ( filter_var( $maybe_v4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
                $ip = $maybe_v4;
            }
        }

        $is_public = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
        if ( false === $is_public ) {
            throw new \InvalidArgumentException(
                'URL resolves to a private / reserved IP range and cannot be fetched.'
            );
        }
    }
}
