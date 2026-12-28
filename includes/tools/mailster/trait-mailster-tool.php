<?php

namespace Easy_MCP_AI\Tools\Mailster;

use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Mailster_Tool {

    public function get_category() {
        return 'mailster';
    }

    public function get_required_capability() {
        return 'edit_newsletters';
    }

    protected static function id_property(): array {
        return array(
            'type'        => 'integer',
            'description' => 'The campaign\'s ID' . ( Post_Type_Tool_Hint::may_describe( 'wp_mailster_list_campaigns' ) ? ', from wp_mailster_list_campaigns' : '' ) . '.',
        );
    }

    protected static function draft_properties(): array {
        return array(
            'subject'    => array(
                'type'        => 'string',
                'description' => 'The subject, plain text. Mailster replaces tags such as {firstname} for each subscriber.',
            ),
            'html'       => array(
                'type'        => 'string',
                'description' => 'The whole HTML of the email. Mailster replaces its tags for each subscriber: {firstname}, {preheader}, {webversionlink}, {unsublink}, {profilelink}. Elements Mailster does not send, such as <form> or <link>, are refused by name.',
            ),
            'preheader'  => array(
                'type'        => 'string',
                'description' => 'The preview text beside the subject, plain text; shown where the HTML has {preheader}. "" for none.',
            ),
            'from_name'  => array(
                'type'        => 'string',
                'description' => 'The sender\'s name.',
            ),
            'from_email' => array(
                'type'        => 'string',
                'description' => 'The sender\'s email address.',
            ),
            'reply_to'   => array(
                'type'        => 'string',
                'description' => 'The email address answers go to.',
            ),
            'lists'      => array(
                'type'        => 'array',
                'items'       => array( 'type' => 'integer' ),
                'description' => 'The lists it goes to when a person sends it, replacing the ones it has. [] for none yet.' . ( Post_Type_Tool_Hint::may_describe( 'wp_mailster_list_lists' ) ? ' IDs from wp_mailster_list_lists.' : '' ),
            ),
            'title'      => array(
                'type'        => 'string',
                'description' => 'The campaign\'s name in the dashboard; subscribers do not see it in the email.',
            ),
        );
    }

    protected static function sent_values( array $arguments ): array {
        $values = array();
        foreach ( array_intersect_key( $arguments, self::draft_properties() ) as $name => $value ) {
            if ( null === $value ) {
                continue;
            }
            if ( 'lists' === $name ) {
                $values[ $name ] = self::checked_lists( $value );
            } elseif ( 'html' === $name ) {
                $values[ $name ] = self::checked_html( $value );
            } else {
                $values[ $name ] = self::checked_text( $value, $name );
            }
        }
        return $values;
    }

    private static function checked_lists( $sent ): array {
        $ids     = Mailster_Store::list_ids( array( 'lists' => self::whole_number_list( $sent, 'lists', 'a list ID', 1 ) ) );
        $unknown = array_diff( $ids, array_keys( Mailster_Store::list_names() ) );
        if ( array() !== $unknown ) {
            throw Mailster_Store::refusal( sprintf( '`lists` names lists Mailster does not have: %s.', implode( ', ', array_slice( $unknown, 0, 10 ) ) ) );
        }
        return $ids;
    }

    private static function checked_text( $sent, string $argument ): string {
        $text = is_string( $sent ) ? trim( $sent ) : null;
        if ( null === $text || ( '' === $text && 'preheader' !== $argument ) ) {
            throw Mailster_Store::refusal( sprintf( '`%s` must be text%s.', $argument, 'preheader' === $argument ? '' : ' and not empty' ) );
        }
        if ( in_array( $argument, array( 'from_email', 'reply_to' ), true ) && ! \is_email( $text ) ) {
            throw Mailster_Store::refusal( sprintf( '`%s` must be one email address.', $argument ) );
        }
        if ( 1 === preg_match( '/[\x00-\x1F\x7F]/', $text ) ) {
            throw Mailster_Store::refusal( sprintf( '`%s` must be one line of text.', $argument ) );
        }
        if ( 'title' === $argument && \wp_strip_all_tags( $text ) !== $text ) {
            throw Mailster_Store::refusal( '`title` must be plain text.' );
        }
        return $text;
    }

    private static function checked_html( $sent ): string {
        if ( ! is_string( $sent ) || '' === trim( $sent ) ) {
            throw Mailster_Store::refusal( '`html` must be text and not empty.' );
        }
        if ( ! \current_user_can( 'mailster_see_codeview' ) ) {
            throw Mailster_Store::refusal( 'Mailster does not let your account write a campaign\'s HTML (mailster_see_codeview).' );
        }
        if ( 1 === preg_match( '#<(?![a-z/!?\s])\S{0,20}#i', (string) preg_replace( '#<!--.*?-->#s', '', $sent ), $found ) ) {
            throw Mailster_Store::refusal( sprintf( 'Mailster reads "%s" in `html` as the start of a tag and would remove the text after it: write &lt; for "<".', $found[0] ) );
        }
        $lost = Mailster_Store::lost_markup( $sent, Mailster_Store::prepared_html( $sent ) );
        if ( null !== $lost ) {
            throw Mailster_Store::refusal( sprintf( 'Mailster would remove %s from `html`.', $lost ) );
        }
        return $sent;
    }

    protected static function summary( array $campaign ): array {
        $id   = (int) $campaign['post']->ID;
        $meta = $campaign['meta'];
        return array(
            'id'         => $id,
            'title'      => (string) $campaign['post']->post_title,
            'subject'    => (string) $meta['subject'],
            'preheader'  => (string) $meta['preheader'],
            'status'     => Mailster_Store::status( $campaign['post'] ),
            'version'    => Mailster_Store::version( $campaign ),
            'edit_url'   => Mailster_Store::edit_url( $id ),
            'from_name'  => (string) $meta['from_name'],
            'from_email' => (string) $meta['from_email'],
            'reply_to'   => (string) $meta['reply_to'],
            'audience'   => self::audience( $campaign ),
        );
    }

    private static function audience( array $campaign ): array {
        $names = Mailster_Store::list_names();
        $lists = array();
        foreach ( Mailster_Store::list_ids( $campaign['meta'] ) as $id ) {
            $lists[] = array(
                'id'   => $id,
                'name' => $names[ $id ] ?? '(deleted)',
            );
        }
        $conditions = array();
        foreach ( array_filter( (array) ( $campaign['meta']['list_conditions'] ?? array() ) ) as $group ) {
            $conditions[] = array_map(
                static function ( $condition ): array {
                    return array_intersect_key( (array) $condition, array_flip( array( 'field', 'operator' ) ) );
                },
                array_values( (array) $group )
            );
        }
        return array(
            'lists'    => $lists,
            'everyone' => ! empty( $campaign['meta']['ignore_lists'] ),
        ) + array_filter( array( 'conditions' => $conditions ) ) + array(
            'recipients_now' => (int) \mailster( 'campaigns' )->get_subscribers( (int) $campaign['post']->ID ),
        );
    }

    protected static function warnings( array $campaign ): array {
        $html     = (string) $campaign['post']->post_content;
        $meta     = $campaign['meta'];
        $warnings = array();
        if ( 1 !== preg_match( '/\{(unsub|unsublink|profile|profilelink)[}|]/i', $html ) ) {
            $warnings[] = 'The HTML has no unsubscribe link. Add {unsub}, or a link with {unsublink} as its address; many countries require it.';
        }
        if ( empty( $meta['ignore_lists'] ) && array() === Mailster_Store::list_ids( $meta ) ) {
            $warnings[] = 'No list is chosen, so it would go to nobody. Send `lists`.';
        }
        if ( '' !== (string) $meta['preheader'] && false === strpos( $html, '{preheader}' ) ) {
            $warnings[] = 'The preheader is not shown: the HTML has no {preheader}.';
        }
        if ( empty( $meta['autoplaintext'] ) ) {
            $warnings[] = 'The plain-text version was written by hand in Mailster and is not changed with the HTML.';
        }
        return array() === $warnings ? array() : array( 'warnings' => $warnings );
    }
}
