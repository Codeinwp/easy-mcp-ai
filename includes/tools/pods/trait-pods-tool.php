<?php

namespace Easy_MCP_AI\Tools\Pods;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Pods_Tool {

    public function get_category() {
        return 'pods';
    }

    protected function pods_annotations( string $kind ): array {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => 'read' === $kind,
            'destructiveHint' => 'delete' === $kind,
            'openWorldHint'   => false,
        );
    }

    protected static function name_arg( array $arguments, string $key ): string {
        $value = self::text_arg( $arguments, $key );
        if ( '' === $value ) {
            throw new \InvalidArgumentException( sprintf( '%s is required and must be a non-empty string.', $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $value;
    }
}
