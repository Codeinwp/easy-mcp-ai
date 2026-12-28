<?php

namespace Easy_MCP_AI\Tools\Newsletter;

use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Newsletter_Tool {

    public function get_category() {
        return 'newsletter';
    }

    public function get_required_capability() {
        return 'manage_options';
    }

    protected static function id_property(): array {
        return array(
            'type'        => 'integer',
            'description' => 'The newsletter\'s ID' . ( Post_Type_Tool_Hint::may_describe( 'wp_newsletter_list_newsletters' ) ? ', from wp_newsletter_list_newsletters' : '' ) . '.',
        );
    }

    protected static function draft_properties(): array {
        $ids = Post_Type_Tool_Hint::may_describe( 'wp_newsletter_list_lists' ) ? ' IDs from wp_newsletter_list_lists.' : '';
        return array(
            'subject'       => array(
                'type'        => 'string',
                'description' => 'The subject, plain text, up to 250 characters. {name} is the subscriber\'s name.',
            ),
            'html'          => array(
                'type'        => 'string',
                'description' => 'The whole HTML of the email. Tags The Newsletter Plugin replaces for each subscriber: {name}, {email_url} (view online), {profile_url}, {unsubscription_url}.',
            ),
            'text'          => array(
                'type'        => 'string',
                'description' => 'The plain-text version, for mail programs that show no HTML. "" for none.',
            ),
            'lists'         => array(
                'type'        => 'array',
                'items'       => array( 'type' => 'integer' ),
                'description' => 'The lists it goes to when a person sends it. [] means every confirmed subscriber.' . $ids,
            ),
            'lists_match'   => array(
                'type'        => 'string',
                'enum'        => array( 'any', 'all' ),
                'description' => 'Whether a subscriber must be on any of `lists` or on all of them. Default any.',
            ),
            'exclude_lists' => array(
                'type'        => 'array',
                'items'       => array( 'type' => 'integer' ),
                'description' => 'Lists whose members do not get it. [] for none.',
            ),
        );
    }

    protected static function audience_options( array $arguments, array $options ): ?array {
        if ( ! isset( $arguments['lists'] ) && ! isset( $arguments['lists_match'] ) && ! isset( $arguments['exclude_lists'] ) ) {
            return null;
        }
        $audience = Newsletter_Audience::of( $options );
        $match    = $arguments['lists_match'] ?? $audience->match();
        if ( ! in_array( $match, array( 'any', 'all' ), true ) ) {
            throw Newsletter_Store::refusal( '`lists_match` must be any or all.' );
        }
        return Newsletter_Audience::options(
            $options,
            isset( $arguments['lists'] ) ? self::list_ids( $arguments['lists'], 'lists' ) : $audience->lists(),
            $match,
            isset( $arguments['exclude_lists'] ) ? self::list_ids( $arguments['exclude_lists'], 'exclude_lists' ) : $audience->excluded()
        );
    }

    private static function list_ids( $sent, string $argument ): array {
        $ids     = array_values( array_unique( self::whole_number_list( $sent, $argument, 'a list ID', 1 ) ) );
        $unknown = array_diff( $ids, self::known_lists() );
        if ( array() !== $unknown ) {
            throw Newsletter_Store::refusal( sprintf( '`%s` names lists The Newsletter Plugin does not have: %s.', $argument, implode( ', ', array_slice( $unknown, 0, 10 ) ) ) );
        }
        return $ids;
    }

    private static function known_lists(): array {
        return array_map( 'intval', array_column( Newsletter_Store::plugin()->get_lists(), 'id' ) );
    }

    protected static function summary( object $email ): array {
        return array(
            'id'       => (int) $email->id,
            'subject'  => (string) $email->subject,
            'status'   => Newsletter_Store::status( $email ),
            'editor'   => Newsletter_Store::editor( $email ),
            'version'  => Newsletter_Store::version( $email ),
            'edit_url' => Newsletter_Store::edit_url( $email ),
        );
    }

    protected static function audience( object $email ): array {
        $audience = Newsletter_Audience::of( $email->options, (string) $email->query, (string) $email->preferences );
        $shown    = array(
            'lists'           => $audience->lists(),
            'lists_match'     => $audience->match(),
            'exclude_lists'   => $audience->excluded(),
            'subscribers_now' => $audience->count(),
        );
        return $shown + array_filter( array( 'other_conditions' => $audience->other_conditions() ) );
    }

    protected static function warnings( string $html ): array {
        if ( 1 === preg_match( '/\{(unsubscription_url|unsubscription_confirm_url|profile_url)\}|%7B(unsubscription_url|unsubscription_confirm_url|profile_url)%7D/i', $html ) ) {
            return array();
        }
        return array( 'warnings' => array( 'The HTML has no unsubscribe link. Add one with {unsubscription_url} as its address; many countries require it.' ) );
    }
}
