<?php

namespace Easy_MCP_AI\Provider_IPs;

use Easy_MCP_AI\Skills\Release_Verifier;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Verifier {

    public static function envelope( int $serial, string $sha256 ): string {
        return 'easymcp-provider-ips:v' . Ranges::FORMAT . "\n"
            . 'serial:' . $serial . "\n"
            . 'sha256:' . $sha256 . "\n";
    }

    public static function verify( $list_bytes, $signature_file, array $roots, int $now, ?int $min_serial = null, ?int $min_revocations_issued = null ): array {
        $digest = Release_Verifier::signed_digest( $list_bytes, $signature_file );
        if ( ! $digest['ok'] ) {
            return $digest;
        }
        $list   = json_decode( $list_bytes, true );
        $parsed = Ranges::parse( $list );
        if ( null === $parsed ) {
            return self::refuse( 'malformed' );
        }
        if ( ! isset( $signature_file['serial'] ) || $parsed['serial'] !== $signature_file['serial'] ) {
            return self::refuse( 'serial_mismatch' );
        }
        if ( null !== $min_serial && $parsed['serial'] < $min_serial ) {
            return self::refuse( 'rollback' );
        }
        $signed = Release_Verifier::signer( $signature_file, self::envelope( $parsed['serial'], $digest['sha256'] ), $roots, $now, $min_revocations_issued );
        if ( ! $signed['ok'] ) {
            return $signed;
        }
        return array(
            'ok'                 => true,
            'keyid'              => $signed['keyid'],
            'public_key'         => $signed['public_key'],
            'list'               => $list,
            'revocations_issued' => $signed['revocations_issued'],
            'revoked'            => $signed['revoked'],
        );
    }

    private static function refuse( string $reason ): array {
        return array(
            'ok'      => false,
            'reasons' => array( $reason ),
        );
    }
}
