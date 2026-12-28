<?php
namespace Easy_MCP_AI\Tools\Builders;

use Easy_MCP_AI\Builders\Elementor_Conditions;
use Easy_MCP_AI\Builders\Elementor_Theme_Template;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Elementor_Save_Theme_Template extends Base_Tool {

    public function get_name() {
        return 'wp_elementor_save_theme_template';
    }

    public function get_description() {
        $list = Post_Type_Tool_Hint::may_describe( 'wp_elementor_list_theme_templates' );
        return 'Creates an Elementor Pro Theme Builder template (header, footer, single or archive page, popup), or changes one\'s title or where it shows. Without `template_id` it creates a draft without content of the `type` sent, such as "header", "footer", "single-post", "archive" or "error-404"'
            . ( $list ? '; wp_elementor_list_theme_templates lists the site\'s types and conditions' : '' )
            . '. With `template_id` it changes that template, and what the call leaves out stays. `conditions` is the whole list of where the template shows and replaces the stored one: "include/general" is the entire site, "include/singular/page/12" one page, and "exclude/singular/page/12" beside "include/general" all but that page; an empty list takes it off every page. An unknown type or condition refuses the whole call. `conflicts` names other templates of the same place with the same condition, of which a page shows only one. `dry_run` saves nothing. Returns { template_id, created, updated, type, title, status, conditions, conflicts, shown, notes }, and for a change `changed`: [{ field, before, after }] and `unchanged`. `notes` says why visitors do not see the template yet. It does not publish the template'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_update_cpt_item' ) ? '; wp_update_cpt_item with `rest_base: "elementor_library"` does, for an administrator' : '' )
            . '.'
            . ( Post_Type_Tool_Hint::may_describe( 'wp_update_page_layout' ) ? ' Fill it with wp_update_page_layout.' : '' )
            . ' Requires the capability Elementor asks for its Theme Builder, publish_posts, and edit access to a template it changes.';
    }

    public function get_category() {
        return 'builders';
    }

    public function get_required_capability() {
        return 'publish_posts';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'template_id' => array(
                    'type'        => 'integer',
                    'minimum'     => 1,
                    'description' => 'The template to change. Leave it out to create one.',
                ),
                'type'        => array(
                    'type'        => 'string',
                    'description' => 'The new template\'s type, such as "header", "footer", "single-post" or "archive". Required to create one; an existing template keeps its type.',
                ),
                'title'       => array(
                    'type'        => 'string',
                    'description' => 'The template\'s title, which visitors do not see.',
                ),
                'conditions'  => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'string' ),
                    'description' => 'Every condition the template should have, such as ["include/general", "exclude/singular/page/12"].',
                ),
                'dry_run'     => array(
                    'type'        => 'boolean',
                    'description' => 'Say what would change without saving. Default false.',
                    'default'     => false,
                ),
            ),
        );
    }

    public function describe( array $arguments ) {
        $what = isset( $arguments['template_id'] )
            ? sprintf( 'Change Elementor template %d', (int) $arguments['template_id'] )
            : sprintf( 'Create a draft Elementor template of type "%s"', self::text( $arguments, 'type' ) );
        $sent = array();
        foreach ( array_intersect_key( $arguments, array_flip( array( 'title', 'conditions' ) ) ) as $name => $value ) {
            $sent[] = sprintf( '%s = %s', $name, wp_json_encode( $value ) );
        }
        return array() === $sent ? $what : $what . ': ' . implode( ', ', $sent );
    }

    public function execute( array $arguments ) {
        $dry_run = isset( $arguments['dry_run'] ) && true === $arguments['dry_run'];
        $title   = null;
        if ( isset( $arguments['title'] ) ) {
            $title = trim( self::text( $arguments, 'title' ) );
            if ( '' === $title ) {
                throw new \InvalidArgumentException( '`title` must be text that is not blank.' );
            }
        }
        if ( isset( $arguments['conditions'] ) && ! is_array( $arguments['conditions'] ) ) {
            throw new \InvalidArgumentException( '`conditions` must be a list of texts such as "include/general".' );
        }
        $conditions = $arguments['conditions'] ?? null;
        $reply      = isset( $arguments['template_id'] )
            ? self::update( (int) $arguments['template_id'], self::text( $arguments, 'type' ), $title, $conditions, $dry_run )
            : self::create( self::text( $arguments, 'type' ), $title, $conditions, $dry_run );
        return $dry_run ? array( 'dry_run' => true ) + $reply : $reply;
    }

    private static function create( string $type, ?string $title, ?array $conditions, bool $dry_run ): array {
        if ( '' === $type ) {
            throw new \InvalidArgumentException( 'Send `type` to create a template, or `template_id` to change one.' );
        }
        Elementor_Theme_Template::refuse_create();
        $wanted = self::checked( $type, (array) $conditions );
        if ( $dry_run ) {
            return self::reply(
                array(
                    'created' => false,
                    'updated' => false,
                ),
                array(
                    'type'        => $type,
                    'title'       => (string) $title,
                    'status'      => 'draft',
                    'conditions'  => $wanted,
                    'has_content' => false,
                ),
                Elementor_Theme_Template::location_of( $type ),
                0
            );
        }
        $document = Elementor_Theme_Template::create( $type, (string) $title );
        $id       = (int) $document->get_main_id();
        if ( array() !== $wanted && ! Elementor_Conditions::save( $document, $wanted ) ) {
            throw new \RuntimeException( sprintf( 'Template %d is created as a draft, but Elementor did not store its conditions as sent. Send them again with `template_id`.', $id ) );
        }
        return self::reply(
            array(
                'template_id' => $id,
                'created'     => true,
                'updated'     => false,
            ),
            Elementor_Theme_Template::row( $document ),
            (string) $document->get_location(),
            $id
        );
    }

    private static function update( int $id, string $type, ?string $title, ?array $conditions, bool $dry_run ): array {
        $document = Elementor_Theme_Template::open( $id );
        $row      = Elementor_Theme_Template::row( $document );
        if ( '' !== $type && $type !== $row['type'] ) {
            throw new \InvalidArgumentException( sprintf( 'Template %1$d is of type "%2$s" and keeps it. Create a new one of type "%3$s" instead.', $id, $row['type'], $type ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $wanted = array();
        if ( null !== $title ) {
            $wanted['title'] = $title;
        }
        if ( null !== $conditions ) {
            $wanted['conditions'] = self::checked( $row['type'], $conditions );
        }
        if ( array() === $wanted ) {
            throw new \InvalidArgumentException( 'Send `title` or `conditions` to change the template.' );
        }
        $changed = array();
        foreach ( $wanted as $field => $value ) {
            if ( $value !== $row[ $field ] ) {
                $changed[ $field ] = array(
                    'field'  => $field,
                    'before' => $row[ $field ],
                    'after'  => $value,
                );
            }
        }
        if ( ! $dry_run ) {
            if ( isset( $changed['title'] ) ) {
                $saved = wp_update_post(
                    array(
                        'ID'         => $id,
                        'post_title' => wp_slash( $wanted['title'] ),
                    ),
                    true
                );
                if ( is_wp_error( $saved ) ) {
                    throw new \RuntimeException( 'Nothing was changed: ' . $saved->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
            }
            if ( isset( $changed['conditions'] ) && ! Elementor_Conditions::save( $document, $wanted['conditions'] ) ) {
                throw new \RuntimeException( 'Elementor did not store the template\'s conditions as sent; a title sent with them is stored. Read the template again.' );
            }
            $row = Elementor_Theme_Template::row( $document );
            if ( isset( $changed['title'] ) ) {
                $changed['title']['after'] = $row['title'];
                if ( $row['title'] === $changed['title']['before'] ) {
                    unset( $changed['title'] );
                }
            }
        }
        return self::reply(
            array(
                'template_id' => $id,
                'created'     => false,
                'updated'     => ! $dry_run && array() !== $changed,
            ),
            $dry_run ? array_merge( $row, $wanted ) : $row,
            (string) $document->get_location(),
            $id
        ) + array(
            'changed'   => array_values( $changed ),
            'unchanged' => array_keys( array_diff_key( $wanted, $changed ) ),
        );
    }

    private static function checked( string $type, array $conditions ): array {
        $types    = Elementor_Theme_Template::types();
        $problems = array();
        $checked  = array();
        if ( ! isset( $types[ $type ] ) ) {
            $problems[] = sprintf( 'this site has no template type "%1$s"; it has %2$s', $type, implode( ', ', array_keys( $types ) ) );
        } elseif ( array() !== $conditions && ! $types[ $type ]['takes_conditions'] ) {
            $problems[] = sprintf( 'a template of type "%s" has no display conditions: it shows where a page or another template uses it', $type );
        } else {
            $checked = Elementor_Conditions::checked( $conditions, $problems );
        }
        if ( array() !== $problems ) {
            throw Detailed_Runtime_Error::for_validation( 'Nothing was changed: ' . implode( '; ', $problems ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $checked;
    }

    private static function reply( array $outcome, array $template, string $location, int $id ): array {
        $notes = Elementor_Theme_Template::why_not_shown( $template['status'], $location, $template['conditions'] );
        if ( ! $template['has_content'] ) {
            $notes[] = 'The template has no content yet, so nothing is shown.';
        }
        $shown = array() === $notes;
        if ( 'popup' === $location ) {
            $notes[] = 'What opens the popup is set apart from its conditions' . ( Post_Type_Tool_Hint::may_reach( 'wp_elementor_update_popup' ) ? ', with wp_elementor_update_popup.' : '.' );
        }
        return $outcome + array(
            'type'       => $template['type'],
            'title'      => $template['title'],
            'status'     => $template['status'],
            'conditions' => $template['conditions'],
            'conflicts'  => Elementor_Conditions::conflicts( $template['conditions'], $location, $id ),
            'shown'      => $shown,
            'notes'      => $notes,
        );
    }

    private static function text( array $arguments, string $name ): string {
        return isset( $arguments[ $name ] ) && is_scalar( $arguments[ $name ] ) ? (string) $arguments[ $name ] : '';
    }
}
