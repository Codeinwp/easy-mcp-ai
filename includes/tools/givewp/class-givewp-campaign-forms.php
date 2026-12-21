<?php
namespace Easy_MCP_AI\Tools\Givewp;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Givewp_Campaign_Forms {

    const MODEL = '\\Give\\Campaigns\\Models\\Campaign';

    public static function exists( int $campaign_id ): ?bool {
        $model = self::MODEL;
        if ( ! class_exists( $model ) || ! is_callable( array( $model, 'find' ) ) ) {
            return null;
        }
        try {
            return is_object( $model::find( $campaign_id ) );
        } catch ( \Throwable $e ) {
            return null;
        }
    }

    public static function form_ids( int $campaign_id ): array {
        $model = self::MODEL;
        if ( ! class_exists( $model ) || ! is_callable( array( $model, 'find' ) ) ) {
            return array();
        }
        try {
            $campaign = $model::find( $campaign_id );
            if ( ! is_object( $campaign ) || ! method_exists( $campaign, 'forms' ) ) {
                return array();
            }
            $forms = $campaign->forms()->getAll();
        } catch ( \Throwable $e ) {
            return array();
        }
        $ids = array();
        foreach ( is_array( $forms ) ? $forms : array() as $form ) {
            if ( is_object( $form ) && isset( $form->id ) && is_numeric( $form->id ) ) {
                $ids[] = (int) $form->id;
            }
        }
        return array_values( array_unique( $ids ) );
    }

    public static function campaign_of( int $form_id ): ?int {
        $model = self::MODEL;
        if ( ! class_exists( $model ) || ! is_callable( array( $model, 'findByFormId' ) ) ) {
            return null;
        }
        try {
            $campaign = $model::findByFormId( $form_id );
        } catch ( \Throwable $e ) {
            return null;
        }
        return is_object( $campaign ) && isset( $campaign->id ) && is_numeric( $campaign->id ) ? (int) $campaign->id : null;
    }
}
