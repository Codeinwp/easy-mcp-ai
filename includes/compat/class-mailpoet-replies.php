<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Mailpoet_Replies {

    const UPDATE = 'mailpoet/update-newsletter-draft';

    const UNCHANGED = "Nothing changed: the draft's subject, preheader, blocks and lists are as they were before the call.";

    public static function update_reply( $input, $result ) {
        if ( ! is_array( $input ) || ! is_array( $result ) || ! isset( $input['version'], $result['version'] ) ) {
            return $result;
        }
        $changed = $input['version'] !== $result['version'];
        $reply   = array( 'changed' => $changed ) + $result;
        if ( ! $changed ) {
            $reply['message'] = self::UNCHANGED;
        }
        return $reply;
    }
}
