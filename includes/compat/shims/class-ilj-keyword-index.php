<?php

namespace Easy_MCP_AI\Compat\Shims;

use Easy_MCP_AI\Compat\Compat_Shim;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Ilj_Keyword_Index extends Compat_Shim {

    const META_KEY = 'ilj_linkdefinition';

    const TOOLS = array( 'wp_update_post_meta', 'wp_delete_post_meta', 'wp_duplicate_post', 'wp_republish_post', 'wp_cli_run' );

    const HOOKS = array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' );

    private $changed = null;

    public function id() {
        return 'ilj-keyword-index';
    }

    public function applies_to( $tool ) {
        return is_object( $tool ) && method_exists( $tool, 'get_name' ) && in_array( $tool->get_name(), self::TOOLS, true );
    }

    public function is_needed() {
        return null === $this->changed && class_exists( '\\ILJ\\Core\\IndexBuilder' ) && function_exists( 'as_enqueue_async_action' );
    }

    public function enter( array $arguments = array(), $tool = null ) {
        $this->changed = array();
        foreach ( self::HOOKS as $hook ) {
            add_action( $hook, array( $this, 'note' ), 10, 3 );
        }
        return null;
    }

    public function note( $meta_id, $post_id, $meta_key ): void {
        if ( 0 === strcasecmp( self::META_KEY, (string) $meta_key ) ) {
            $this->changed[ (int) $post_id ] = true;
        }
    }

    public function leave( $state = null ): void {
        foreach ( self::HOOKS as $hook ) {
            remove_action( $hook, array( $this, 'note' ), 10 );
        }
        $changed       = array_keys( (array) $this->changed );
        $this->changed = null;
        foreach ( $changed as $post_id ) {
            self::reindex( $post_id );
        }
    }

    private static function reindex( int $post_id ): void {
        if ( 0 === \ILJ\Type\KeywordList::fromMeta( $post_id, 'post', self::META_KEY )->getCount() ) {
            \ILJ\Database\Linkindex::delete_link_to( $post_id, 'post' );
            \ILJ\Helper\Statistic::updateStatisticsInfo();
            return;
        }
        \ILJ\Helper\Statistic::count_all_configured_keywords();
        $action = \ILJ\Core\IndexBuilder::ILJ_SET_INDIVIDUAL_INDEX_REBUILD;
        $group  = \ILJ\Helper\BatchInfo::ILJ_ASYNC_GROUP;
        $args   = array(
            array(
                'id'        => $post_id,
                'type'      => 'post',
                'link_type' => \ILJ\Enumeration\LinkType::INCOMING,
            ),
        );
        if ( 'publish' !== get_post_status( $post_id ) || as_has_scheduled_action( $action, $args, $group ) ) {
            return;
        }
        $batch = new \ILJ\Helper\BatchInfo();
        $batch->incrementBatchCounter();
        $batch->updateBatchBuildInfo();
        as_enqueue_async_action( $action, $args, $group );
    }
}
