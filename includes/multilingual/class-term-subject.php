<?php

namespace Easy_MCP_AI\Multilingual;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Term_Subject extends Translation_Subject {

    public function noun(): string {
        return 'term';
    }

    public function kind(): string {
        return 'taxonomy';
    }

    public function is_translated(): bool {
        return $this->adapter->is_translated_taxonomy( $this->type );
    }

    public function type_of( int $id ): ?string {
        $term = get_term( $id, $this->type );
        return is_object( $term ) && ! is_wp_error( $term ) ? $this->type : null;
    }

    public function missing( int $id ): string {
        return sprintf( 'there is no term with ID %1$d in the taxonomy "%2$s"', $id, $this->type );
    }

    public function can_edit( int $id ): bool {
        return current_user_can( 'edit_term', $id );
    }

    public function language_of( int $id ): ?string {
        return $this->adapter->term_language_of( $id );
    }

    public function translations_of( int $id ): array {
        return $this->adapter->term_translations_of( $id );
    }

    public function assign( array $group ): void {
        $this->adapter->assign_terms( $group );
    }

    public function while_creating( string $code, int $parent, callable $save ) {
        return $this->adapter->while_creating_term( $code, $this->type, $parent, $save );
    }

    public function forget( array $ids ): void {
        $this->adapter->forget_terms( $ids );
    }

    public function fixed_language( int $id ): ?string {
        return $this->adapter->fixed_term_language( $id );
    }
}
