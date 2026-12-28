<?php

namespace Easy_MCP_AI\Tools\Eps_301_Redirects;

use Easy_MCP_AI\Approvals\Approval_Gate;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Delete_Redirects extends Base_Tool {

    use Redirect_Arguments;

    const MAX_IDS = 100;

    public function get_name() {
        return 'wp_301_delete_redirects';
    }

    public function get_description() {
        return 'Permanently deletes redirects from the 301 Redirects plugin (it has no trash). Required: `redirect_ids` (1-100 redirect IDs). If any ID names no redirect, the call is refused and nothing is deleted. Returns { deleted: true, count, redirects }, each redirect as it was. To stop a redirect without losing it, switch it off instead.';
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
                'redirect_ids' => array(
                    'type'        => 'array',
                    'items'       => array( 'type' => 'integer' ),
                    'minItems'    => 1,
                    'maxItems'    => self::MAX_IDS,
                    'description' => 'IDs of the redirects to delete, 1-100.',
                ),
            ),
            'required'   => array( 'redirect_ids' ),
        );
    }

    public function describe( array $arguments ) {
        try {
            Redirect_Rules::require_plugin();
            $rules = self::rules( self::parse_ids( $arguments ) );
        } catch ( \Throwable $e ) {
            return '';
        }
        $lines = array();
        foreach ( $rules as $rule ) {
            $redirect = Redirect_Rules::redirect( $rule );
            $lines[]  = sprintf(
                '#%1$d %2$s → %3$s (%4$s)',
                $redirect['id'],
                self::quoted( $redirect['source'] ),
                null === $redirect['target'] ? sprintf( '#%d', $redirect['target_post_id'] ) : self::quoted( $redirect['target'] ),
                $redirect['enabled'] ? (string) $redirect['code'] : __( 'off', 'easy-mcp-ai' )
            );
        }
        return sprintf(
            /* translators: 1: number of redirects, 2: list of redirects */
            _n( 'Permanently delete %1$d redirect of 301 Redirects: %2$s', 'Permanently delete %1$d redirects of 301 Redirects: %2$s', count( $lines ), 'easy-mcp-ai' ),
            count( $lines ),
            implode( '; ', $lines )
        );
    }

    public function approval_refusal( array $arguments ): ?string {
        $length = Approval_Gate::preview_overflow( (string) $this->describe( $arguments ) );
        return null === $length ? null : sprintf( 'These redirects take %1$d characters to list and the approval page shows %2$d, so the call was not sent for approval: a person must see every redirect they approve deleting. Send fewer redirect_ids per call.', $length, Approval_Gate::PREVIEW_MAX );
    }

    public function throttle_units( array $arguments ) {
        return count( self::parse_ids( $arguments ) );
    }

    public function execute( array $arguments ) {
        Redirect_Rules::require_plugin();
        $rules = self::rules( self::parse_ids( $arguments ) );
        $left  = array();
        foreach ( $rules as $rule ) {
            Redirect_Rules::delete( $rule['id'] );
            if ( null !== Redirect_Rules::find( $rule['id'] ) ) {
                $left[] = $rule['id'];
            }
        }
        if ( array() !== $left ) {
            throw new \RuntimeException( sprintf( '301 Redirects did not delete redirect %1$s; %2$d of %3$d were deleted.', implode( ', ', $left ), count( $rules ) - count( $left ), count( $rules ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return array(
            'deleted'   => true,
            'count'     => count( $rules ),
            'redirects' => array_map( array( Redirect_Rules::class, 'redirect' ), $rules ),
        );
    }

    private static function parse_ids( array $arguments ): array {
        $value = $arguments['redirect_ids'] ?? null;
        if ( ! is_array( $value ) || array() === $value ) {
            throw new \InvalidArgumentException( 'redirect_ids must be a non-empty list of redirect IDs.' . self::list_hint() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $ids = array();
        foreach ( $value as $id ) {
            $ids[] = self::parse_id( $id, 'Each of redirect_ids' );
        }
        $ids = array_values( array_unique( $ids ) );
        if ( count( $ids ) > self::MAX_IDS ) {
            throw new \InvalidArgumentException( sprintf( 'At most %d redirect_ids per call.', self::MAX_IDS ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $ids;
    }

    private static function rules( array $ids ): array {
        $rules   = array();
        $missing = array();
        foreach ( $ids as $id ) {
            $rule = Redirect_Rules::find( $id );
            if ( null === $rule ) {
                $missing[] = $id;
            } else {
                $rules[] = $rule;
            }
        }
        if ( array() !== $missing ) {
            throw new \InvalidArgumentException( sprintf( 'No redirect with ID %s. Nothing was deleted.', implode( ', ', $missing ) ) . self::list_hint() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $rules;
    }

    private static function quoted( string $text ): string {
        return (string) wp_json_encode( $text, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
    }
}
