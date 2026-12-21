<?php

namespace Easy_MCP_AI\Multilingual;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Post_Subject extends Translation_Subject {

    public function noun(): string {
        return 'post';
    }

    public function kind(): string {
        return 'post type';
    }

    public function is_translated(): bool {
        return $this->adapter->is_translated_type( $this->type );
    }

    public function type_of( int $id ): ?string {
        $post = get_post( $id );
        return is_object( $post ) ? (string) $post->post_type : null;
    }

    public function missing( int $id ): string {
        return sprintf( 'there is no post with ID %d', $id );
    }

    public function can_edit( int $id ): bool {
        return current_user_can( 'edit_post', $id );
    }

    public function language_of( int $id ): ?string {
        return $this->adapter->language_of( $id );
    }

    public function translations_of( int $id ): array {
        return $this->adapter->translations_of( $id );
    }

    public function assign( array $group ): void {
        $this->adapter->assign( $group, $this->type );
    }

    public function while_creating( string $code, int $parent, callable $save ) {
        unset( $parent );
        return $this->adapter->while_creating( $code, $save );
    }

    public function forget( array $ids ): void {
        $this->adapter->forget( $ids );
    }

    public function link( int $id ): string {
        return (string) get_permalink( $id );
    }
}
