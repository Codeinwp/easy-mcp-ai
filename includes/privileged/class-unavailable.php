<?php
namespace Easy_MCP_AI\Privileged;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Unavailable {

    const FALLBACK = 'It is not available on this site.';

    private $refusal = null;

    public function refuse( $reason, $setting, $source ): void {
        if ( null !== $this->refusal ) {
            return;
        }
        $reason        = is_string( $reason ) ? trim( $reason ) : '';
        $setting       = is_string( $setting ) ? trim( $setting ) : '';
        $this->refusal = array(
            'reason'  => '' !== $reason ? $reason : self::FALLBACK,
            'setting' => '' !== $setting ? $setting : Privileged_Groups::UNAVAILABLE_ACTION,
            'source'  => in_array( $source, array( 'constant', 'environment', 'option' ), true ) ? $source : 'option',
        );
    }

    public function refusal(): ?array {
        return $this->refusal;
    }
}
