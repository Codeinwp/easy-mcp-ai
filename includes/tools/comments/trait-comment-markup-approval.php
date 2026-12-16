<?php
namespace Easy_MCP_AI\Tools\Comments;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

trait Comment_Markup_Approval {

    public function get_approval_policy( array $arguments ) {
        $content = $arguments['content'] ?? null;
        return is_string( $content ) && \current_user_can( 'unfiltered_html' ) && array() !== \Easy_MCP_AI\Html_Loss::removed( $content ) ? 'always' : 'inherit';
    }
}
