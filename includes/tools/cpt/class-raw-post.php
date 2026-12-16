<?php
namespace Easy_MCP_AI\Tools\CPT;

use Easy_MCP_AI\Nested_Secrets;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Raw_Post {

    public static function row( $id ): ?array {
        if ( ! ( is_int( $id ) || ( is_string( $id ) && '' !== $id && ctype_digit( $id ) ) ) || ! current_user_can( 'edit_post', (int) $id ) ) {
            return null;
        }
        $post = get_post( (int) $id );
        return is_object( $post ) ? self::columns( $post ) : null;
    }

    public static function columns( object $post ): array {
        $row = get_object_vars( $post );
        if ( isset( $row['post_password'] ) && '' !== (string) $row['post_password'] ) {
            $row['post_password'] = Nested_Secrets::MASK;
        }
        return $row;
    }

    public static function with_redacted( array $reply, string $list ): array {
        $paths = array();
        foreach ( isset( $reply[ $list ] ) && is_array( $reply[ $list ] ) ? $reply[ $list ] : array() as $i => $row ) {
            if ( is_array( $row ) && isset( $row['raw']['post_password'] ) && Nested_Secrets::MASK === $row['raw']['post_password'] ) {
                $paths[] = $list . '.' . $i . '.raw.post_password';
            }
        }
        if ( array() !== $paths ) {
            $reply['redacted'] = array_values( array_merge( isset( $reply['redacted'] ) && is_array( $reply['redacted'] ) ? $reply['redacted'] : array(), $paths ) );
        }
        return $reply;
    }
}
