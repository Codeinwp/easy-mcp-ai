<?php

namespace Easy_MCP_AI\Tools\GeneratePress;

use Easy_MCP_AI\Drafts\Draft_Mode;
use Easy_MCP_AI\MCP\Detailed_Runtime_Error;
use Easy_MCP_AI\MCP\Detailed_Tool_Error;
use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Element_Write_Tool extends Base_Tool {

    use GP_Elements_Tool;

    const STATUSES = array( 'publish', 'draft' );

    const PICKER_STATUSES = array( 'publish', 'future', 'draft', 'pending', 'private' );

    protected static function element_properties(): array {
        $condition = array(
            'type'       => 'object',
            'properties' => array(
                'rule'   => array(
                    'type'        => 'string',
                    'description' => 'A display rule GP Premium offers, e.g. "general:site", "general:front_page", "post:page", "archive:post", "taxonomy:category"' . ( Post_Type_Tool_Hint::may_describe( 'wp_gp_list_elements' ) ? ' (wp_gp_list_elements with include_choices lists them).' : '.' ),
                ),
                'object' => array(
                    'type'        => 'string',
                    'description' => 'For a "post:<type>" rule the ID of one item of that type, for a taxonomy rule the ID of one term; "" or omitted for all of them. Other rules take none.',
                ),
            ),
            'required'   => array( 'rule' ),
        );
        return array(
            'title'               => array(
                'type'        => 'string',
                'description' => 'The element\'s title, shown only in the Elements list.',
            ),
            'status'              => array(
                'type'        => 'string',
                'enum'        => self::STATUSES,
                'description' => 'publish runs the element on the site; draft keeps it off.',
            ),
            'content'             => array(
                'type'        => 'string',
                'description' => 'A hook or header element\'s content (HTML, shortcodes with execute_shortcodes); a block element\'s block markup. A layout element has none.',
            ),
            'hook'                => array(
                'type'        => 'string',
                'description' => 'Where a hook element (or a block element of kind hook) is printed: one of GP Premium\'s hooks (e.g. "generate_before_header", "generate_after_content"), or "custom" with custom_hook.',
            ),
            'custom_hook'         => array(
                'type'        => 'string',
                'description' => 'The hook name when hook is "custom"; "" removes it. GP Premium refuses some (init, wp, shutdown and others).',
            ),
            'priority'            => array(
                'type'        => 'integer',
                'minimum'     => 0,
                'description' => 'The hook priority. GP Premium uses 10 where none is stored.',
            ),
            'disable_site_header' => array(
                'type'        => 'boolean',
                'description' => 'Hook element on generate_header: remove the site header where it shows.',
            ),
            'disable_site_footer' => array(
                'type'        => 'boolean',
                'description' => 'Hook element on generate_footer: remove the site footer where it shows.',
            ),
            'execute_shortcodes'  => array(
                'type'        => 'boolean',
                'description' => 'Hook element: run shortcodes in the content.',
            ),
            'execute_php'         => array(
                'type'        => 'boolean',
                'description' => 'Hook element: only false is accepted, which turns PHP execution off. These tools never turn it on.',
            ),
            'display_conditions'  => array(
                'type'        => 'array',
                'items'       => $condition,
                'description' => 'Where the element shows, replacing the whole list: [{"rule": "general:site"}]. An empty list shows it nowhere.',
            ),
            'exclude_conditions'  => array(
                'type'        => 'array',
                'items'       => $condition,
                'description' => 'Where it does not show, replacing the whole list, same rules.',
            ),
            'user_conditions'     => array(
                'type'        => 'array',
                'items'       => array( 'type' => 'string' ),
                'description' => 'Who sees it, replacing the whole list: "general:all", "general:logged_in", "general:logged_out" or a role slug.',
            ),
            'notes'               => array(
                'type'        => 'string',
                'description' => 'The screen\'s Internal notes, plain text.',
            ),
        );
    }

    protected function plan( array $arguments, string $type, ?array $before ): array {
        $plan = array(
            'core'       => array(),
            'hide'       => false,
            'publish'    => false,
            'php_off'    => false,
            'drafted'    => false,
            'fields'     => array(),
            'conditions' => array(),
            'gp'         => null === $before,
            'expect'     => null === $before ? array( 'type' => $type ) : array(),
        );
        if ( array_key_exists( 'title', $arguments ) ) {
            $plan['core']['title']   = self::text( $arguments, 'title' );
            $plan['expect']['title'] = $plan['core']['title'];
        }
        if ( array_key_exists( 'status', $arguments ) ) {
            $status = self::text( $arguments, 'status' );
            if ( ! in_array( $status, self::STATUSES, true ) ) {
                throw new \InvalidArgumentException( sprintf( 'status must be publish or draft, not "%s". Nothing was changed.', $status ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( 'publish' === $status ) {
                $plan['publish'] = null === $before || 'publish' !== $before['status'];
                if ( null === $before && Draft_Mode::drafts_new() ) {
                    $plan['publish'] = false;
                    $plan['drafted'] = true;
                }
                if ( $plan['publish'] ) {
                    self::refuse_unpublishable( $before );
                }
            } else {
                $plan['core']['status'] = $status;
            }
        }
        $plan['php_off'] = $this->plan_php( $arguments, $type, $before );
        if ( $plan['php_off'] ) {
            self::plan_php_off( $arguments, $before, $plan );
        }
        $this->plan_hook( $arguments, $type, $before, $plan );
        if ( array_key_exists( 'content', $arguments ) ) {
            $content = self::text( $arguments, 'content' );
            if ( 'layout' === $type ) {
                throw new \InvalidArgumentException( 'A layout element has no content. Nothing was changed.' );
            }
            self::refuse_filtered_content( $content, $type );
            $plan['expect']['content'] = $content;
            $plan['gp'] = true;
            if ( 'block' === $type ) {
                $plan['core']['content'] = $content;
            } else {
                self::refuse_zero( 'content', $content );
                $plan['fields'][ GP_Elements::CONTENT_KEY ] = $content;
            }
        }
        $replaced = array_values( array_intersect( array_keys( GP_Elements::CONDITIONS ), array_keys( $arguments ) ) );
        if ( array() !== $replaced && isset( $before['conditions_from'] ) ) {
            throw new \InvalidArgumentException( sprintf( 'Element %1$d is a loop content template, and GP Premium shows it where its parent, Element %2$d, shows: change the display rules of Element %2$d. Nothing was changed.', $before['id'], $before['conditions_from'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        foreach ( array_keys( GP_Elements::CONDITIONS ) as $argument ) {
            $sent = in_array( $argument, $replaced, true );
            $list = $sent ? self::conditions( $arguments[ $argument ], $argument ) : null;
            $plan['conditions'][ $argument ] = $list;
            if ( $sent ) {
                $plan['expect'][ $argument ] = $list;
                $plan['gp']                  = true;
            }
        }
        if ( array_key_exists( 'notes', $arguments ) ) {
            $notes = self::text( $arguments, 'notes' );
            if ( \sanitize_textarea_field( $notes ) !== $notes ) {
                throw new \InvalidArgumentException( 'notes must be plain text: GP Premium removes HTML tags and stray characters from Internal notes. Nothing was changed.' );
            }
            self::refuse_zero( 'notes', $notes );
            $plan['fields'][ GP_Elements::NOTES_KEY ] = $notes;
            $plan['expect']['notes']                  = $notes;
            $plan['gp']                               = true;
        }
        if ( null !== $before ) {
            self::drop_unchanged( $before, $plan );
        }
        return $plan;
    }

    private static function drop_unchanged( array $before, array &$plan ): void {
        foreach ( array( 'title', 'content', 'status' ) as $field ) {
            if ( isset( $plan['core'][ $field ] ) && $plan['core'][ $field ] === $before[ $field ] ) {
                unset( $plan['core'][ $field ] );
            }
        }
        foreach ( (array) ( $plan['core']['meta'] ?? array() ) as $key => $value ) {
            if ( $value === self::stored_meta( $before['id'], (string) $key ) ) {
                unset( $plan['core']['meta'][ $key ] );
            }
        }
        if ( array() === ( $plan['core']['meta'] ?? null ) ) {
            unset( $plan['core']['meta'] );
        }
        $changes = 'block' === $before['type'] && isset( $plan['core']['content'] );
        foreach ( $plan['fields'] as $key => $value ) {
            $changes = $changes || (string) self::stored_meta( $before['id'], $key ) !== (string) $value;
        }
        foreach ( $plan['conditions'] as $argument => $list ) {
            if ( null !== $list && $list === $before[ $argument ] ) {
                $plan['conditions'][ $argument ] = null;
            }
            $changes = $changes || null !== $plan['conditions'][ $argument ];
        }
        $plan['gp'] = $plan['gp'] && $changes;
    }

    private static function stored_meta( int $id, string $key ): ?string {
        return array_key_exists( $key, (array) \get_post_meta( $id ) ) ? (string) \get_post_meta( $id, $key, true ) : null;
    }

    private static function refuse_unpublishable( ?array $before ): void {
        $object = \get_post_type_object( GP_Elements::POST_TYPE );
        if ( ! \current_user_can( is_object( $object ) && isset( $object->cap->publish_posts ) ? (string) $object->cap->publish_posts : 'publish_posts' ) ) {
            throw new \RuntimeException( 'This account may not publish Elements: send status draft, or leave status out. Nothing was changed.' );
        }
        $post = null === $before ? null : \get_post( $before['id'] );
        $date = is_object( $post ) ? (string) ( $post->post_date_gmt ?? '' ) : '';
        if ( '' !== $date && '0000-00-00 00:00:00' !== $date && strtotime( $date ) - time() >= 60 ) {
            throw new \InvalidArgumentException( sprintf( 'Element %1$d is dated %2$s UTC, and WordPress schedules a post dated later instead of publishing it: GP Premium would run it only from that date. Change the date on GP Premium\'s screen. Nothing was changed.', $before['id'], $date ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function plan_php_off( array $arguments, array $before, array &$plan ): void {
        $status = array_key_exists( 'status', $arguments ) ? (string) $arguments['status'] : null;
        $public = null === $status ? in_array( $before['status'], array( 'publish', 'future' ), true ) : 'publish' === $status;
        if ( $public && 'future' === $before['status'] ) {
            throw new \InvalidArgumentException( sprintf( 'Element %d is scheduled, and with PHP off it would print its PHP source once it runs. Send execute_php: false with status draft, then schedule it again. Nothing was changed.', $before['id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $content = $arguments['content'] ?? null;
        if ( $public && ( ! is_string( $content ) || $content === $before['content'] ) ) {
            throw new \InvalidArgumentException( sprintf( 'Element %d runs its content as PHP; with PHP off GP Premium prints it as it is, source included. Send execute_php: false with other content, or status draft. Nothing was changed.', $before['id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! in_array( $before['status'], array( 'publish', 'future' ), true ) ) {
            return;
        }
        $plan['hide']    = true;
        $plan['publish'] = $public;
        unset( $plan['core']['status'] );
        if ( $public ) {
            self::refuse_unpublishable( $before );
        }
    }

    private static function refuse_zero( string $field, string $value ): void {
        if ( '0' === $value ) {
            throw new \InvalidArgumentException( sprintf( 'GP Premium does not save "0" as %1$s: its save deletes the field instead. Send "" to empty %1$s. Nothing was changed.', $field ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private function plan_php( array $arguments, string $type, ?array $before ): bool {
        $sent = array_key_exists( 'execute_php', $arguments ) ? self::boolean_arg( $arguments, 'execute_php', false, 'Nothing was changed.' ) : null;
        if ( true === $sent ) {
            throw new \InvalidArgumentException( 'These tools never turn on PHP execution in an element: running code stays with the Code Tools add-on. Nothing was changed.' );
        }
        if ( 'hook' === $type && null !== $before && true === $before['hook']['execute_php'] && false !== $sent ) {
            throw new \InvalidArgumentException( sprintf( 'Element %d runs its content as PHP, so these tools change it only together with execute_php: false, which turns that off. Nothing was changed.', $before['id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return 'hook' === $type && null !== $before && true === $before['hook']['execute_php'];
    }

    private function plan_hook( array $arguments, string $type, ?array $before, array &$plan ): void {
        $sent = array_values( array_intersect( array_keys( GP_Elements::HOOK_FIELDS ), array_keys( $arguments ) ) );
        if ( array() === $sent ) {
            return;
        }
        $takes = self::hook_arguments_of( $type, $before );
        $extra = array_values( array_diff( $sent, $takes ) );
        if ( array() !== $extra ) {
            throw new \InvalidArgumentException( sprintf( '%s %s not taken by %s. Nothing was changed.', implode( ', ', $extra ), 1 === count( $extra ) ? 'is' : 'are', self::type_phrase( $type, $before ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $values = array();
        foreach ( $sent as $field ) {
            $values[ $field ] = in_array( $field, GP_Elements::SWITCHES, true ) ? self::boolean_arg( $arguments, $field, false, 'Nothing was changed.' ) : $arguments[ $field ];
        }
        if ( array_key_exists( 'hook', $values ) ) {
            $values['hook'] = self::text( $values, 'hook' );
            $hooks          = GP_Elements::hooks();
            if ( 'custom' !== $values['hook'] && ! in_array( $values['hook'], $hooks, true ) ) {
                throw new Detailed_Tool_Error( sprintf( 'GP Premium does not offer the hook "%s"; send one of its hooks, or "custom" with custom_hook. Nothing was changed.', $values['hook'] ), 'GP Premium\'s hooks on this site: ' . implode( ', ', $hooks ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( array_key_exists( 'custom_hook', $values ) ) {
            $values['custom_hook'] = self::text( $values, 'custom_hook' );
            if ( '' !== $values['custom_hook'] && ! GP_Elements::custom_hook_kept( $values['custom_hook'], $type ) ) {
                throw new Detailed_Tool_Error( sprintf( 'GP Premium does not keep the custom hook "%s"; the details say which names it keeps. Nothing was changed.', $values['custom_hook'] ), 'GP Premium refuses WordPress\'s load hooks (init, wp, template_redirect, shutdown and others), reads "0" as no hook, and keeps a name of lower-case letters, digits, "_" and "-"' . ( 'hook' === $type ? '; a hook element\'s save stores "zero" as "0".' : '.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( array_key_exists( 'priority', $values ) ) {
            if ( ! is_int( $values['priority'] ) || $values['priority'] < 0 ) {
                throw new \InvalidArgumentException( 'priority must be a whole number of 0 or more. Nothing was changed.' );
            }
        }
        $hook   = $values['hook'] ?? ( null === $before ? null : $before['hook']['hook'] );
        $custom = $values['custom_hook'] ?? ( null === $before ? null : $before['hook']['custom_hook'] );
        if ( 'custom' === $hook && ( null === $custom || '' === $custom ) ) {
            throw new \InvalidArgumentException( 'hook "custom" needs custom_hook, the hook\'s name. Nothing was changed.' );
        }
        foreach ( $values as $field => $value ) {
            $expected = 'custom_hook' === $field && '' === $value ? null : $value;
            $plan['expect']['hook'][ $field ] = $expected;
            $stored                           = in_array( $field, GP_Elements::SWITCHES, true ) ? ( $value ? 'true' : null ) : ( null === $expected ? null : (string) $expected );
            if ( 'block' === $type ) {
                $plan['core']['meta'][ GP_Elements::HOOK_FIELDS[ $field ] ] = $stored;
            } else {
                $plan['fields'][ GP_Elements::HOOK_FIELDS[ $field ] ] = $stored;
                $plan['gp']                                           = true;
            }
        }
    }

    private static function hook_arguments_of( string $type, ?array $before ): array {
        if ( 'hook' === $type ) {
            return array_keys( GP_Elements::HOOK_FIELDS );
        }
        if ( 'block' === $type && in_array( null === $before ? '' : (string) ( $before['block_type'] ?? '' ), array( '', 'hook' ), true ) ) {
            return GP_Elements::BLOCK_HOOK_FIELDS;
        }
        return array();
    }

    private static function type_phrase( string $type, ?array $before ): string {
        if ( 'block' === $type ) {
            $kind = null === $before ? '' : (string) ( $before['block_type'] ?? '' );
            return '' === $kind || 'hook' === $kind ? 'a block element (it takes hook, custom_hook and priority)' : sprintf( 'a block element of kind "%s", which GP Premium places itself', $kind );
        }
        return sprintf( 'a %s element', $type );
    }

    private static function conditions( $sent, string $argument ): array {
        if ( ! is_array( $sent ) || ( array() !== $sent && array_keys( $sent ) !== range( 0, count( $sent ) - 1 ) ) ) {
            throw new \InvalidArgumentException( sprintf( '%s must be a list. Nothing was changed.', $argument ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( 'user_conditions' === $argument ) {
            $rules = GP_Elements::user_rules();
            foreach ( $sent as $rule ) {
                if ( ! is_string( $rule ) || ! isset( $rules[ $rule ] ) ) {
                    throw new Detailed_Tool_Error( sprintf( 'GP Premium has no user rule %s. Nothing was changed.', self::shown( $rule ) ), 'Its user rules on this site: ' . implode( ', ', array_keys( $rules ) ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
            }
            return array_values( $sent );
        }
        $rules = GP_Elements::location_rules();
        $list  = array();
        foreach ( $sent as $condition ) {
            $rule = is_array( $condition ) && isset( $condition['rule'] ) && is_string( $condition['rule'] ) ? $condition['rule'] : null;
            if ( null === $rule || ! isset( $rules[ $rule ] ) ) {
                throw new Detailed_Tool_Error( sprintf( 'GP Premium has no display rule %s in %s. Nothing was changed.', self::shown( $rule ?? $condition ), $argument ), 'Its display rules on this site: ' . implode( ', ', array_keys( $rules ) ) . '.' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( 'exclude_conditions' === $argument && 'general:site' === $rule ) {
                throw new \InvalidArgumentException( 'GP Premium does not read general:site as an exclusion, so the element would still show. To show it nowhere, send display_conditions: []. Nothing was changed.' );
            }
            $object = $condition['object'] ?? '';
            if ( 0 === $object || '0' === $object ) {
                $object = '';
            }
            if ( is_int( $object ) && $object > 0 ) {
                $object = (string) $object;
            }
            if ( ! is_string( $object ) || ( '' !== $object && ! ctype_digit( $object ) ) ) {
                throw new \InvalidArgumentException( sprintf( 'The object of rule "%s" must be an ID, or "" for all. Nothing was changed.', $rule ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $object = '' === $object ? '' : (string) (int) $object;
            if ( '' !== $object ) {
                self::refuse_object( $rule, (int) $object );
            }
            $list[] = array(
                'rule'   => $rule,
                'object' => $object,
            );
        }
        return $list;
    }

    private static function refuse_object( string $rule, int $object ): void {
        $at = 0 === strpos( $rule, 'taxonomy:' ) ? 0 : strpos( $rule, ':taxonomy:' );
        if ( false !== $at ) {
            $taxonomy = substr( $rule, strpos( $rule, 'taxonomy:', (int) $at ) + 9 );
            $term     = \get_term( $object, $taxonomy );
            if ( ! is_object( $term ) || \is_wp_error( $term ) ) {
                throw new \InvalidArgumentException( sprintf( 'Rule "%s" takes the ID of one %s term; %d is not one. Nothing was changed.', $rule, $taxonomy, $object ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return;
        }
        if ( 0 === strpos( $rule, 'post:' ) ) {
            $post = \get_post( $object );
            $type = substr( $rule, 5 );
            if ( ! is_object( $post ) || $type !== ( $post->post_type ?? '' ) || ( 'attachment' !== $type && ! in_array( $post->post_status ?? '', self::PICKER_STATUSES, true ) ) ) {
                throw new \InvalidArgumentException( sprintf( 'Rule "%s" takes the ID of one %s item; %d is not one. Nothing was changed.', $rule, substr( $rule, 5 ), $object ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return;
        }
        throw new \InvalidArgumentException( sprintf( 'Rule "%s" takes no object: send "" or leave object out. Nothing was changed.', $rule ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function refuse_filtered_content( string $content, string $type ): void {
        if ( \current_user_can( 'unfiltered_html' ) ) {
            return;
        }
        $kept = 'block' === $type ? \wp_kses_post( $content ) : \wp_unslash( \wp_kses_post( \wp_slash( $content ) ) );
        if ( $kept !== $content ) {
            throw new \InvalidArgumentException( sprintf( '%s would remove part of this content (scripts, styles or other HTML outside what posts allow), because this account lacks unfiltered_html. Send content posts allow. Nothing was changed.', 'block' === $type ? 'WordPress' : 'GP Premium' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    protected function apply( string $route, int $id, string $type, array $plan ): array {
        if ( $plan['gp'] || $plan['php_off'] ) {
            GP_Elements::require_save();
        }
        if ( ! $plan['hide'] ) {
            return $this->save_element( $route, $id, $type, $plan );
        }
        $this->rest_request( 'POST', $route, array( 'status' => 'draft' ) );
        $status = self::status_of( $id );
        if ( 'draft' !== $status ) {
            throw new \RuntimeException( sprintf( 'WordPress saved Element %1$d as %2$s when it was to be made a draft before PHP was turned off, so PHP was left on and nothing else was changed.', $id, $status ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        try {
            return $this->save_element( $route, $id, $type, $plan );
        } catch ( \Exception $e ) {
            throw self::stopped_after( sprintf( 'Element %1$d was made a draft before PHP was turned off, and is now %2$s: ', $id, self::status_of( $id ) ), $e );
        }
    }

    protected static function stopped_after( string $done, \Exception $e ): Detailed_Runtime_Error {
        $why = $e->getMessage();
        if ( ( $e instanceof Detailed_Runtime_Error || $e instanceof Detailed_Tool_Error ) && '' !== $e->get_details() ) {
            $cut = Detailed_Runtime_Error::CONTINUED === substr( $why, -strlen( Detailed_Runtime_Error::CONTINUED ) );
            $why = $cut ? $e->get_details() : $why . ' ' . $e->get_details();
        }
        return Detailed_Runtime_Error::fitted( $done . $why, $e );
    }

    private static function status_of( int $id ): string {
        $post = \get_post( $id );
        return is_object( $post ) ? (string) ( $post->post_status ?? '' ) : '';
    }

    private function save_element( string $route, int $id, string $type, array $plan ): array {
        if ( $plan['php_off'] ) {
            $changed = self::gp_save( $id, $type, array( GP_Elements::HOOK_FIELDS['execute_php'] => null ), array(), $plan['fields'] );
            if ( false !== self::stored_field( $id, 'execute_php' ) ) {
                throw Detailed_Runtime_Error::fitted( sprintf( 'GP Premium did not turn PHP execution off in Element %1$d, so the call stopped before its other changes%2$s.', $id, array() === $changed ? '' : '; its save also changed ' . implode( ', ', $changed ) ) );
            }
            self::refuse_unsent_changes( $id, $changed );
        }
        if ( array() !== $plan['core'] ) {
            $this->rest_request( 'POST', $route, $plan['core'] );
            if ( isset( $plan['core']['status'] ) && self::status_of( $id ) !== $plan['core']['status'] ) {
                throw new \RuntimeException( sprintf( 'WordPress kept Element %1$d %2$s instead of making it a %3$s, so GP Premium\'s fields were not saved.', $id, self::status_of( $id ), $plan['core']['status'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( $plan['gp'] ) {
            self::refuse_unsent_changes( $id, self::gp_save( $id, $type, $plan['fields'], $plan['conditions'] ) );
        }
        $after = self::element( \get_post( $id ) );
        $wrong = self::differences( $plan['expect'], $after );
        if ( array() !== $wrong ) {
            throw new \RuntimeException( sprintf( 'GP Premium saved Element %d but stored %s other than sent; nothing was published.', $id, implode( ', ', $wrong ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( $plan['publish'] ) {
            $this->rest_request( 'POST', $route, array( 'status' => 'publish' ) );
            $after = self::element( \get_post( $id ) );
            if ( 'publish' !== $after['status'] ) {
                throw new \RuntimeException( sprintf( 'GP Premium saved Element %d, but WordPress kept it %s instead of publishing it.', $id, $after['status'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $wrong = self::differences( $plan['expect'], $after );
            if ( array() !== $wrong ) {
                throw new \RuntimeException( sprintf( 'WordPress published Element %d, but it then held %s other than sent.', $id, implode( ', ', $wrong ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        return $after;
    }

    private static function gp_save( int $id, string $type, array $fields, array $conditions, array $later = array() ): array {
        foreach ( array_keys( GP_Elements::CONDITIONS ) as $argument ) {
            if ( ! isset( $conditions[ $argument ] ) ) {
                $conditions[ $argument ] = self::stored_conditions( $id, $argument, true );
            }
        }
        $sent = $fields + $later;
        $kept = self::unsent_fields( $id, $sent );
        GP_Elements::save( $id, GP_Elements::form( $id, $type, $fields, $conditions ) );
        \clean_post_cache( $id );
        $after   = self::unsent_fields( $id, $sent );
        $changed = array();
        foreach ( array_keys( $kept + $after ) as $key ) {
            if ( ( $kept[ $key ] ?? null ) !== ( $after[ $key ] ?? null ) ) {
                $changed[] = $key;
            }
        }
        return $changed;
    }

    private static function refuse_unsent_changes( int $id, array $changed ): void {
        if ( array() !== $changed ) {
            throw Detailed_Runtime_Error::fitted( sprintf( 'GP Premium\'s save of Element %1$d also changed %2$s, which this call did not send.', $id, implode( ', ', $changed ) ) );
        }
    }

    private static function unsent_fields( int $id, array $fields ): array {
        $skip   = array_merge( array( GP_Elements::TYPE_KEY ), array_values( GP_Elements::CONDITIONS ) );
        $stored = array();
        foreach ( (array) \get_post_meta( $id ) as $key => $rows ) {
            $key = (string) $key;
            if ( 0 === strpos( $key, '_generate_' ) && ! array_key_exists( $key, $fields ) && ! in_array( $key, $skip, true ) ) {
                $hashes         = array_map( static function ( $row ): string { return is_scalar( $row ) ? 's' . hash( 'sha256', (string) $row ) : 'x' . hash( 'sha256', serialize( $row ) ); }, (array) $rows );
                $stored[ $key ] = implode( ',', $hashes );
            }
        }
        return $stored;
    }

    private static function differences( array $expect, array $after ): array {
        $wrong = array();
        foreach ( $expect as $field => $value ) {
            if ( 'hook' === $field ) {
                foreach ( $value as $hook_field => $hook_value ) {
                    if ( ( $after['hook'][ $hook_field ] ?? null ) !== $hook_value ) {
                        $wrong[] = $hook_field;
                    }
                }
            } elseif ( $after[ $field ] !== $value ) {
                $wrong[] = $field;
            }
        }
        return $wrong;
    }

    protected static function route( int $id = 0 ): string {
        $object    = \get_post_type_object( GP_Elements::POST_TYPE );
        $base      = is_object( $object ) && ! empty( $object->rest_base ) ? (string) $object->rest_base : GP_Elements::POST_TYPE;
        $namespace = is_object( $object ) && ! empty( $object->rest_namespace ) ? (string) $object->rest_namespace : 'wp/v2';
        return '/' . trim( $namespace, '/' ) . '/' . $base . ( $id > 0 ? '/' . $id : '' );
    }

    protected static function text( array $arguments, string $key ): string {
        if ( ! is_string( $arguments[ $key ] ) ) {
            throw new \InvalidArgumentException( sprintf( '%s must be text. Nothing was changed.', $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $arguments[ $key ];
    }

    private static function shown( $value ): string {
        return is_string( $value ) ? '"' . $value . '"' : (string) \wp_json_encode( $value );
    }
}
