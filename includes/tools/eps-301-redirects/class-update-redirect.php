<?php

namespace Easy_MCP_AI\Tools\Eps_301_Redirects;

use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Update_Redirect extends Base_Tool {

    use Redirect_Arguments;

    const FIELDS = array( 'source', 'target', 'code', 'enabled' );

    public function get_name() {
        return 'wp_301_update_redirect';
    }

    public function get_description() {
        return 'Changes a redirect of the 301 Redirects plugin, or switches it on or off, and keeps every field not sent. Required: `id` and at least one of `source`, `target`, `code` (301, 302, 307), `enabled`. Switching off loses the code; switching on uses `code`, or 301. As on create, a redirect whose source another one has, or that leads back to itself, is saved and `warnings` says so: tell the user. Leaving a redirect of the home page, the sign-in page or the REST API switched on needs `allow_protected_source: true`. Returns { updated, changed_fields, redirect, warnings }; `updated` is false when the redirect already had these values.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'id' => array(
                    'type'        => 'integer',
                    'description' => 'The redirect\'s ID.',
                ),
            ) + self::write_properties( false ),
            'required'   => array( 'id' ),
        );
    }

    public function execute( array $arguments ) {
        Redirect_Rules::require_plugin();
        $id      = self::parse_id( $arguments['id'] ?? null, 'id' );
        $current = Redirect_Rules::find( $id );
        if ( null === $current ) {
            throw new \InvalidArgumentException( sprintf( 'No redirect with ID %d. Nothing was saved.', $id ) . self::list_hint() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( array() === array_filter( array_intersect_key( $arguments, array_flip( self::FIELDS ) ), static function ( $value ): bool {
            return null !== $value;
        } ) ) {
            throw new \InvalidArgumentException( 'Nothing to update: send at least one of ' . implode( ', ', self::FIELDS ) . '.' );
        }

        $fields  = array(
            'url_from' => self::changed_source( $current, $arguments ),
        ) + self::changed_target( $current, $arguments ) + array(
            'status'   => self::changed_status( $current, $arguments ),
        );
        $changed = self::changed_fields( $current, $fields );
        if ( array() !== $changed ) {
            if ( Redirect_Rules::OFF !== $fields['status'] ) {
                self::refuse_protected( $fields['url_from'], 'This redirect', $arguments );
            }
            $now = Redirect_Rules::find( $id );
            if ( null === $now || array() !== self::changed_fields( $now, $current ) ) {
                throw new \InvalidArgumentException( sprintf( 'Redirect %d was changed or deleted while this call ran. Nothing was saved. Read it again, then resend the update.', $id ) . self::list_hint() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $current = Redirect_Rules::save( $fields, $id );
        }
        return array(
            'updated'        => array() !== $changed,
            'changed_fields' => $changed,
            'redirect'       => Redirect_Rules::redirect( $current ),
            'warnings'       => Redirect_Rules::warnings( $current ),
        );
    }

    private static function changed_source( array $current, array $arguments ): string {
        if ( ! isset( $arguments['source'] ) ) {
            return $current['url_from'];
        }
        $source = self::parse_source( $arguments['source'] );
        return Redirect_Rules::key( $source ) === Redirect_Rules::key( $current['url_from'] ) ? $current['url_from'] : $source;
    }

    private static function changed_target( array $current, array $arguments ): array {
        $stored = array(
            'url_to' => $current['url_to'],
            'type'   => $current['type'],
        );
        if ( ! isset( $arguments['target'] ) ) {
            return $stored;
        }
        $target = self::parse_target( $arguments['target'] );
        $same   = Redirect_Rules::target_post( $target ) === Redirect_Rules::target_post( $stored ) && Redirect_Rules::target( $target ) === Redirect_Rules::target( $stored );
        return $same ? $stored : $target;
    }

    private static function changed_status( array $current, array $arguments ): string {
        $was_on = Redirect_Rules::OFF !== $current['status'];
        $on     = self::boolean_arg( $arguments, 'enabled', $was_on, 'Nothing was saved.' );
        if ( ! $on ) {
            if ( isset( $arguments['code'] ) ) {
                throw new \InvalidArgumentException( '301 Redirects keeps no code for a redirect that is switched off. Send code with enabled: true, or leave it out. Nothing was saved.' );
            }
            return Redirect_Rules::OFF;
        }
        if ( isset( $arguments['code'] ) ) {
            return self::parse_code( $arguments['code'] );
        }
        return $was_on ? $current['status'] : (string) self::$codes[0];
    }

    private static function changed_fields( array $current, array $fields ): array {
        $changed = array();
        if ( $fields['url_from'] !== $current['url_from'] ) {
            $changed[] = 'source';
        }
        if ( $fields['url_to'] !== $current['url_to'] || $fields['type'] !== $current['type'] ) {
            $changed[] = 'target';
        }
        if ( $fields['status'] !== $current['status'] ) {
            $changed[] = 'code';
            if ( in_array( Redirect_Rules::OFF, array( $fields['status'], $current['status'] ), true ) ) {
                $changed[] = 'enabled';
            }
        }
        return $changed;
    }
}
