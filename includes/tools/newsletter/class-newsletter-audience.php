<?php

namespace Easy_MCP_AI\Tools\Newsletter;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Newsletter_Audience {

    const CONDITIONS = array( 'wp_users', 'language', 'sex', 'countries', 'regions', 'cities', 'date_year' );

    private $options;

    private $stored;

    private $legacy;

    private function __construct( array $options, string $stored, string $preferences ) {
        $this->options = $options;
        $this->stored  = $stored;
        $this->legacy  = '' !== $preferences && ! isset( $options['lists'] );
    }

    public static function of( array $options, string $stored = '', string $preferences = '' ): self {
        return new self( $options, $stored, $preferences );
    }

    public static function options( array $options, array $lists, string $match, array $exclude ): array {
        return array(
            'lists'          => array_map( 'strval', $lists ),
            'lists_operator' => 'all' === $match ? 'and' : 'or',
            'lists_exclude'  => array_map( 'strval', $exclude ),
        ) + $options;
    }

    public function lists(): array {
        return self::ids( $this->options['lists'] ?? array() );
    }

    public function excluded(): array {
        return self::ids( $this->options['lists_exclude'] ?? array() );
    }

    public function match(): string {
        return 'and' === ( $this->options['lists_operator'] ?? '' ) ? 'all' : 'any';
    }

    public function has_legacy_lists(): bool {
        return $this->legacy;
    }

    public function other_conditions(): array {
        $names = array_values(
            array_filter(
                array_keys( $this->options ),
                function ( $name ): bool {
                    return ! empty( $this->options[ $name ] ) && ( in_array( $name, self::CONDITIONS, true ) || 1 === preg_match( '/^profile_\d+\z/', (string) $name ) );
                }
            )
        );
        if ( 'S' === ( $this->options['status'] ?? '' ) ) {
            $names[] = 'not_confirmed';
        }
        if ( $this->legacy ) {
            $names[] = 'preferences';
        }
        return $names;
    }

    private function query(): ?string {
        $everyone = 'select * from ' . NEWSLETTER_USERS_TABLE . " where status='C'";
        if ( array() !== $this->other_conditions() ) {
            return '' === $this->stored || $everyone === $this->stored ? null : $this->stored;
        }
        $query = $everyone;
        if ( array() !== $this->lists() ) {
            $query .= ' and (' . implode( 'all' === $this->match() ? ' and ' : ' or ', self::members( $this->lists(), 1 ) ) . ')';
        }
        if ( array() !== $this->excluded() ) {
            $query .= ' and (' . implode( ' and ', self::members( $this->excluded(), 0 ) ) . ')';
        }
        return $query;
    }

    public function count(): ?int {
        $query = (string) $this->query();
        $count = (string) preg_replace( '/^\s*select \* /i', 'select count(*) as subscribers ', $query );
        return $count === $query ? null : (int) ( Newsletter_Store::read( $count )[0]->subscribers ?? 0 );
    }

    public function columns(): array {
        return array_filter(
            array(
                'query' => $this->query(),
                'total' => $this->count(),
            ),
            static function ( $value ): bool {
                return null !== $value;
            }
        );
    }

    private static function members( array $lists, int $on ): array {
        return array_map(
            static function ( int $id ) use ( $on ): string {
                return sprintf( 'list_%d=%d', $id, $on );
            },
            $lists
        );
    }

    private static function ids( $stored ): array {
        return array_values( array_filter( array_map( 'intval', (array) $stored ) ) );
    }
}
