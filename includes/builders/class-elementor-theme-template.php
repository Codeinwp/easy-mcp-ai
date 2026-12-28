<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Elementor_Theme_Template {

    const POST_TYPE = 'elementor_library';

    const TYPE_META = '_elementor_template_type';

    const LISTED_STATUSES = array( 'publish', 'draft', 'pending', 'future', 'private' );

    public static function types(): array {
        $types = array();
        foreach ( \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_types_manager()->get_types_config() as $type => $properties ) {
            if ( in_array( self::POST_TYPE, (array) ( $properties['cpt'] ?? array() ), true ) ) {
                $types[ (string) $type ] = array(
                    'label'            => (string) self::class_of( (string) $type )::get_title(),
                    'takes_conditions' => ! empty( $properties['support_conditions'] ),
                );
            }
        }
        return $types;
    }

    public static function listed( array $types, int $page, int $per_page ): array {
        $query     = self::query( $types, $page, $per_page );
        $templates = array();
        foreach ( $query->posts as $id ) {
            $document = self::document( (int) $id );
            if ( null !== $document ) {
                $row         = self::row( $document );
                $templates[] = $row + array( 'conflicts' => Elementor_Conditions::conflicts( $row['conditions'], (string) $document->get_location(), $row['id'] ) );
            }
        }
        return array(
            'templates' => $templates,
            'total'     => (int) ( array() === $query->posts && $page > 1 ? self::query( $types, 1, 1 ) : $query )->found_posts,
        );
    }

    private static function query( array $types, int $page, int $per_page ): \WP_Query {
        return new \WP_Query(
            array(
                'post_type'      => self::POST_TYPE,
                'post_status'    => self::LISTED_STATUSES,
                'posts_per_page' => $per_page,
                'paged'          => $page,
                'orderby'        => 'ID',
                'order'          => 'DESC',
                'fields'         => 'ids',
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- as Elementor's own list; the type is stored nowhere else.
                'meta_query'     => array(
                    array(
                        'key'     => self::TYPE_META,
                        'value'   => $types,
                        'compare' => 'IN',
                    ),
                ),
            )
        );
    }

    public static function open( int $id ): object {
        wp_cache_delete( $id, 'post_meta' );
        $document = $id > 0 ? self::document( $id ) : null;
        if ( null === $document || self::POST_TYPE !== get_post_type( $id ) ) {
            throw new \InvalidArgumentException( sprintf( 'Post %d is not a template of Elementor\'s Theme Builder.', $id ) );
        }
        if ( ! $document->is_editable_by_current_user() ) {
            throw new \RuntimeException( sprintf( 'Elementor does not let this account edit template %d: it is in the trash, belongs to someone else, or Elementor › Role Manager excludes this role.', $id ), 403 );
        }
        return $document;
    }

    public static function refuse_create(): void {
        if ( ! current_user_can( get_post_type_object( self::POST_TYPE )->cap->create_posts ) ) {
            throw new \RuntimeException( 'You do not have permission to create Elementor templates.', 403 );
        }
        if ( ! \Elementor\User::is_current_user_can_edit_post_type( self::POST_TYPE ) ) {
            throw new \RuntimeException( 'Elementor does not let this account create templates: Elementor › Role Manager excludes this role, or Elementor is switched off for templates.', 403 );
        }
    }

    public static function create( string $type, string $title ): object {
        $document = \Elementor\Plugin::$instance->documents->create(
            $type,
            array(
                'post_title'  => wp_slash( $title ),
                'post_status' => 'draft',
            )
        );
        $id       = is_wp_error( $document ) ? 0 : (int) $document->get_main_id();
        if ( $id <= 0 || self::POST_TYPE !== get_post_type( $id ) ) {
            throw new \RuntimeException( 'Elementor did not create the template' . ( is_wp_error( $document ) ? ': ' . $document->get_error_message() : '.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $document;
    }

    public static function row( object $document ): array {
        $id         = (int) $document->get_main_id();
        $conditions = Elementor_Conditions::of( $document );
        $status     = (string) get_post_field( 'post_status', $id, 'raw' );
        $content = ! empty( $document->get_elements_data() );
        return array(
            'id'          => $id,
            'title'       => (string) get_post_field( 'post_title', $id, 'raw' ),
            'type'        => (string) $document->get_name(),
            'status'      => $status,
            'conditions'  => $conditions,
            'has_content' => $content,
            'shown'       => $content && array() === self::why_not_shown( $status, (string) $document->get_location(), $conditions ),
        );
    }

    public static function why_not_shown( string $status, string $location, array $conditions ): array {
        $notes = array();
        if ( 'publish' !== $status ) {
            $notes[] = sprintf( 'The template\'s status is "%s": visitors see it only once it is published.', $status );
        }
        if ( '' === $location ) {
            $notes[] = 'This type has no place of its own in the theme: it shows only where a page or another template uses it.';
        } elseif ( ! Elementor_Conditions::include_a_page( $conditions ) ) {
            $notes[] = 'The conditions leave the template on no page.';
        }
        if ( in_array( $location, array( 'header', 'footer' ), true ) && wp_is_block_theme() ) {
            $notes[] = sprintf( 'The active theme is a block theme, which prints its own %s: Elementor\'s is not shown with it.', $location );
        }
        return $notes;
    }

    public static function location_of( string $type ): string {
        return (string) self::class_of( $type )::get_property( 'location' );
    }

    private static function document( int $id ): ?object {
        $document = \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_document( $id );
        return is_object( $document ) && (int) $document->get_main_id() === $id ? $document : null;
    }

    private static function class_of( string $type ): string {
        return \Elementor\Plugin::$instance->documents->get_document_type( $type, false );
    }
}
