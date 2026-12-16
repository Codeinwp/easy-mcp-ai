<?php
namespace Easy_MCP_AI\MCP;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Tool_List_Stream implements \JsonSerializable {
    private $file;
    private $first = true;

    private function __construct( $file ) {
        $this->file = $file;
    }

    public static function open(): ?self {
        if ( ! function_exists( 'fpassthru' ) ) {
            return null;
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Private request-local stream.
        $file = fopen( 'php://temp/maxmemory:65536', 'w+b' );
        return $file ? new self( $file ) : null;
    }

    public function append( array $tool ): bool {
        $json = wp_json_encode( $tool );
        if ( false === $json ) {
            return false;
        }
        $bytes = ( $this->first ? '' : ',' ) . $json;
        $this->first = false;
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Private request-local stream.
        return strlen( $bytes ) === fwrite( $this->file, $bytes );
    }

    public function jsonSerialize(): array {
        rewind( $this->file );
        return json_decode( '[' . stream_get_contents( $this->file ) . ']', false, 512, JSON_THROW_ON_ERROR );
    }

    public function serve( array $body ): bool {
        $body['result']['tools'] = array();
        $json = wp_json_encode( $body );
        $pos  = false === $json ? false : strpos( $json, '"tools":[]' );
        if ( false === $pos || 1 !== substr_count( $json, '"tools":[]' ) || ! rewind( $this->file ) ) {
            return false;
        }
        $pos += strlen( '"tools":[' );
        if ( class_exists( Output_Guard::class, false ) ) {
            Output_Guard::before_own_reply( Transport::NAMESPACE_V1 );
        }
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode above.
        echo substr( $json, 0, $pos );
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fpassthru -- Only wp_json_encode output.
        fpassthru( $this->file );
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode above.
        echo substr( $json, $pos );
        return true;
    }
}
