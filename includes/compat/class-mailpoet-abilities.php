<?php

namespace Easy_MCP_AI\Compat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Mailpoet_Abilities extends Vendor_Abilities {

    const CONTAINER_CLASS = 'MailPoet\\DI\\ContainerWrapper';

    const DRAFT_ABILITIES = array(
        'mailpoet/get-newsletter-draft-options' => 'MailPoet\\Abilities\\NewsletterDraftOptionsAbility',
        'mailpoet/get-newsletter-draft'         => 'MailPoet\\Abilities\\GetNewsletterDraftAbility',
        'mailpoet/create-newsletter-draft'      => 'MailPoet\\Abilities\\CreateNewsletterDraftAbility',
        'mailpoet/update-newsletter-draft'      => 'MailPoet\\Abilities\\UpdateNewsletterDraftAbility',
        'mailpoet/send-test-email'              => 'MailPoet\\Abilities\\SendTestEmailAbility',
    );

    const ALWAYS_REGISTERED = array(
        'mailpoet/get-sending-status',
        'mailpoet/get-unsubscribe-trend',
        'mailpoet/list-recent-newsletters',
        'mailpoet/list-woocommerce-automation-templates',
        'mailpoet/get-woocommerce-marketing-status',
    );

    const OTHER_CAPABILITIES = array(
        'mailpoet/get-sending-status'                    => 'mailpoet_manage_settings',
        'mailpoet/get-woocommerce-marketing-status'      => 'mailpoet_manage_settings',
        'mailpoet/list-woocommerce-automation-templates' => 'mailpoet_manage_automations',
    );

    const CATEGORY = 'mailpoet';

    const PREFIX = 'mailpoet/';

    const VENDOR = 'MailPoet';

    const CAPABILITY = 'mailpoet_manage_emails';

    const FEATURES_CLASS = 'MailPoet\\Features\\FeaturesController';

    const DRAFTS_FLAG = 'mcp_write_abilities';

    const SETTLED_IN = 14;

    public static function register_abilities( string $container = self::CONTAINER_CLASS ): void {
        if ( ! self::active() || ! self::settled() || ! self::has_method( $container, 'getInstance', true ) ) {
            return;
        }
        if ( ! function_exists( 'wp_register_ability' ) || ! function_exists( 'wp_has_ability_category' ) || ! wp_has_ability_category( self::CATEGORY ) ) {
            return;
        }
        self::run(
            static function () use ( $container ) {
                $missing = array_diff_key( self::DRAFT_ABILITIES, (array) wp_get_abilities() );
                foreach ( $missing as $name => $class ) {
                    self::register( call_user_func( array( $container, 'getInstance' ) )->get( $class ), $name );
                }
            },
            $container . '::getInstance()->get()'
        );
    }

    public static function plugin_loaded(): bool {
        return class_exists( self::DRAFT_ABILITIES['mailpoet/create-newsletter-draft'] );
    }

    public static function capability_for( string $slug ): string {
        return self::OTHER_CAPABILITIES[ $slug ] ?? self::CAPABILITY;
    }

    private static function register( object $ability, string $name ): void {
        if ( $name !== $ability->getName() ) {
            throw new \UnexpectedValueException( 'its name is not ' . $name ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- caught by run() and logged.
        }
        $args = $ability->getRegistrationArgs();
        wp_register_ability( $name, self::not_public( array( 'category' => self::CATEGORY ) + $args ) );
    }

    protected static function from_own_registration( object $ability ): bool {
        return isset( self::DRAFT_ABILITIES[ (string) $ability->get_name() ] );
    }

    protected static function ran_before_switches_dropped( string $slug ): bool {
        if ( ! isset( self::DRAFT_ABILITIES[ $slug ] ) ) {
            return true;
        }
        if ( ! self::has_method( self::CONTAINER_CLASS, 'getInstance', true ) ) {
            return false;
        }
        try {
            return (bool) call_user_func( array( self::CONTAINER_CLASS, 'getInstance' ) )->get( self::FEATURES_CLASS )->isSupported( self::DRAFTS_FLAG );
        } catch ( \Throwable $e ) {
            return false;
        }
    }
}
