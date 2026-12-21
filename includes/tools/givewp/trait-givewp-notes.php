<?php
namespace Easy_MCP_AI\Tools\Givewp;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Givewp_Notes {

    protected static function note_parents(): array {
        return array(
            'donation'     => array(
                'kind'      => 'donation',
                'noun'      => 'donation',
                'list_tool' => 'wp_givewp_list_donations',
            ),
            'donor'        => array(
                'kind'      => 'donor',
                'noun'      => 'donor',
                'list_tool' => 'wp_givewp_list_donors',
            ),
            'subscription' => array(
                'kind'      => 'donor',
                'noun'      => 'subscription',
                'list_tool' => 'wp_givewp_list_subscriptions',
            ),
        );
    }

    protected static function note_parent_properties(): array {
        return array(
            'of' => array(
                'type'        => 'string',
                'enum'        => array_keys( self::note_parents() ),
                'description' => 'What the note belongs to.',
            ),
            'id' => array(
                'type'        => 'integer',
                'description' => 'The donation, donor or subscription id.',
            ),
        );
    }

    protected function note_of( array $arguments ): string {
        $of = isset( $arguments['of'] ) && is_string( $arguments['of'] ) ? $arguments['of'] : '';
        $this->refuse_unless_one_of( 'of', $of, array_keys( self::note_parents() ), $of, 'donation, donor or subscription' );
        return $of;
    }

    protected static function missing_record( string $of, int $parent_id, string $nothing ): \InvalidArgumentException {
        $parent = self::note_parents()[ $of ];
        return new \InvalidArgumentException( sprintf( 'No GiveWP %1$s with id %2$d. %3$s%4$s', $parent['noun'], $parent_id, $nothing, self::hint( $parent['list_tool'], 'List them with %s.' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    protected static function missing_note( string $of, int $parent_id, int $note_id, string $nothing ): \InvalidArgumentException {
        return new \InvalidArgumentException( sprintf( '%1$s %2$d has no note with id %3$d. %4$s%5$s', ucfirst( self::note_parents()[ $of ]['noun'] ), $parent_id, $note_id, $nothing, self::hint( 'wp_givewp_list_notes', 'List its notes with %s.' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }
}
