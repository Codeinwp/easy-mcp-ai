<?php

namespace Easy_MCP_AI\Builders;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Elementor_Popup {

    const STACKS = array(
        'triggers' => '\\ElementorPro\\Modules\\Popup\\DisplaySettings\\Triggers',
        'timing'   => '\\ElementorPro\\Modules\\Popup\\DisplaySettings\\Timing',
    );

    const KINDS = array(
        'switcher'  => 'on_off',
        'number'    => 'number',
        'select'    => 'choice',
        'select2'   => 'choice',
        'text'      => 'text',
        'date_time' => 'date_time',
    );

    const DATE_FORMAT = 'Y-m-d H:i';

    const HEADING = '_heading';

    private $document;

    private $id;

    private $read;

    private $has_row;

    private function __construct( object $document, int $id ) {
        $this->document = $document;
        $this->id       = $id;
        $this->read     = $document->get_display_settings_data();
        $this->has_row  = metadata_exists( 'post', $id, Elementor_Template_Meta::POPUP_SETTINGS );
    }

    public static function available(): bool {
        return false !== has_action( 'elementor/documents/register', array( \ElementorPro\Modules\Popup\Module::instance(), 'register_documents' ) );
    }

    public static function open( int $id ): self {
        wp_cache_delete( $id, 'post_meta' );
        $document = $id > 0 ? \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_document( $id ) : null;
        if ( ! $document instanceof \ElementorPro\Modules\Popup\Document || (int) $document->get_main_id() !== $id ) {
            throw new \InvalidArgumentException( sprintf( 'Post %d is not an Elementor popup.', $id ) );
        }
        if ( ! $document->is_editable_by_current_user() ) {
            throw new \RuntimeException( sprintf( 'Elementor does not let this account edit popup %d: it is in the trash, belongs to someone else, or Elementor › Role Manager excludes this role.', $id ), 403 );
        }
        return new self( $document, $id );
    }

    public function stored(): array {
        $stored = is_array( $this->read ) ? $this->read : array();
        foreach ( array_keys( self::STACKS ) as $part ) {
            $stored[ $part ] = isset( $stored[ $part ] ) && is_array( $stored[ $part ] ) ? $stored[ $part ] : array();
        }
        return $stored;
    }

    public function conditions(): array {
        return Elementor_Conditions::of( $this->document );
    }

    public function groups( string $part, array $settings ): array {
        $stack    = $this->stack( $part, $settings );
        $controls = $stack->get_controls();
        $values   = $stack->get_settings();
        $groups   = array();
        foreach ( $this->fields( $stack ) as $name => $control ) {
            $group = self::group_of( $control, $controls );
            if ( ! isset( $groups[ $group ] ) ) {
                $groups[ $group ] = array(
                    'name'    => $group,
                    'label'   => (string) ( $controls[ $group . self::HEADING ]['label'] ?? $group ),
                    'on'      => false,
                    'options' => array(),
                );
            }
            if ( $name === $group ) {
                $groups[ $group ]['on'] = self::reply_value( $control, $values[ $name ] ?? null );
            } else {
                $option = self::option( $control, $values[ $name ] ?? null, $group );
                if ( isset( $option['needs'] ) && ! $stack->is_control_visible( $control, array_merge( $values, array( $group => 'yes' ) ), $controls ) ) {
                    $option['idle'] = true;
                }
                $groups[ $group ]['options'][] = $option;
            }
        }
        return array_values( $groups );
    }

    public function changes( string $part, array $sent, array $settings, array &$problems ): array {
        $stack   = $this->stack( $part, $settings );
        $fields  = $this->fields( $stack );
        $values  = $stack->get_settings();
        $changes = array();
        foreach ( $sent as $name => $value ) {
            $name = (string) $name;
            if ( ! isset( $fields[ $name ] ) ) {
                $problems[] = sprintf( '`%1$s` has no field "%2$s"; its fields are %3$s', $part, $name, implode( ', ', array_keys( $fields ) ) );
                continue;
            }
            try {
                $store = self::check( $fields[ $name ], $value );
            } catch ( \InvalidArgumentException $e ) {
                $problems[] = sprintf( '`%1$s.%2$s` %3$s', $part, $name, $e->getMessage() );
                continue;
            }
            $before = self::reply_value( $fields[ $name ], $values[ $name ] ?? null );
            $after  = self::reply_value( $fields[ $name ], $store );
            if ( $before !== $after ) {
                $changes[ $name ] = array(
                    'before' => $before,
                    'after'  => $after,
                    'store'  => $store,
                );
            }
        }
        if ( array() !== $changes ) {
            $merged = $this->stack( $part, self::merge( $settings, $changes ) );
            foreach ( $this->without_effect( $stack, $merged, $changes ) as $problem ) {
                $problems[] = sprintf( '`%1$s.%2$s', $part, $problem );
            }
        }
        return $changes;
    }

    public static function merge( array $settings, array $changes ): array {
        return array_merge( $settings, array_combine( array_keys( $changes ), array_column( $changes, 'store' ) ) );
    }

    public function save_settings( array $settings ): void {
        $refused = false;
        $write   = function ( $check, $post_id, $key, $value ) use ( &$write, &$refused ) {
            if ( null !== $check || (int) $post_id !== $this->id || Elementor_Template_Meta::POPUP_SETTINGS !== $key ) {
                return $check;
            }
            remove_filter( 'update_post_metadata', $write, PHP_INT_MAX );
            $saved   = $this->has_row
                ? update_post_meta( $this->id, $key, wp_slash( $value ), $this->read )
                : add_post_meta( $this->id, $key, wp_slash( $value ), true );
            $refused = false === $saved;
            return (bool) $saved;
        };
        add_filter( 'update_post_metadata', $write, PHP_INT_MAX, 4 );
        try {
            $this->document->save_display_settings_data( wp_slash( $settings ) );
        } finally {
            remove_filter( 'update_post_metadata', $write, PHP_INT_MAX );
        }
        if ( $refused ) {
            throw new \RuntimeException( 'Nothing was changed: the popup\'s triggers and rules were not stored, most likely because they were saved elsewhere during this call. Read the popup again and redo the change.' );
        }
        if ( $this->document->get_display_settings_data() !== $settings ) {
            throw new \RuntimeException( 'WordPress did not store the popup\'s triggers and rules as sent; another plugin may change them. Read the popup again.' );
        }
    }

    public function open_editor(): ?string {
        $other = Layout_Adapter::editing_user( $this->id );
        if ( null !== $other ) {
            return $other . ' has';
        }
        $lock = explode( ':', (string) get_post_meta( $this->id, '_edit_lock', true ) );
        $window = (int) apply_filters( 'wp_check_post_lock_window', 150 );
        return isset( $lock[1] ) && get_current_user_id() === (int) $lock[1] && (int) $lock[0] > time() - $window ? 'This account has' : null;
    }

    public function save_conditions( array $conditions ): void {
        if ( ! Elementor_Conditions::save( $this->document, $conditions ) ) {
            throw new \RuntimeException( 'Elementor did not store the popup\'s conditions as sent; triggers and rules sent with them are stored. Read the popup again.' );
        }
    }

    public function outlook( array $settings, array $conditions ): array {
        $notes  = array();
        $status = (string) get_post_status( $this->id );
        if ( 'publish' !== $status ) {
            $notes[] = sprintf( 'The popup\'s status is "%s": visitors see it only once it is published.', $status );
        }
        if ( empty( $this->document->get_elements_data() ) ) {
            $notes[] = 'The popup has no content yet, so nothing is shown.';
        }
        if ( ! Elementor_Conditions::include_a_page( $conditions ) ) {
            $notes[] = 'The conditions leave the popup on no page.';
        }
        $triggers = $this->groups( 'triggers', $settings['triggers'] );
        if ( ! in_array( true, array_column( $triggers, 'on' ), true ) ) {
            $notes[] = 'No trigger is on, so the popup opens only from a link, button or form set to open it.';
        }
        $opens = array() === $notes;
        foreach ( array_merge( $triggers, $this->groups( 'timing', $settings['timing'] ) ) as $group ) {
            foreach ( $group['on'] ? $group['options'] : array() as $option ) {
                if ( empty( $option['idle'] ) && in_array( $option['type'], array( 'text', 'choices' ), true ) && empty( $option['value'] ) ) {
                    $notes[] = sprintf( '"%1$s" is on while "%2$s" is empty.', $group['name'], $option['name'] );
                }
            }
        }
        return array(
            'opens_on_its_own' => $opens,
            'notes'            => $notes,
        );
    }

    private function stack( string $part, array $settings ): object {
        $class = self::STACKS[ $part ];
        return new $class(
            array(
                'id'       => $this->id,
                'settings' => $settings,
            )
        );
    }

    private function fields( object $stack ): array {
        $controls = $stack->get_controls();
        return array_filter(
            $controls,
            static function ( array $control ) use ( $controls ): bool {
                return isset( self::KINDS[ $control['type'] ] ) && null !== self::group_of( $control, $controls );
            }
        );
    }

    private static function group_of( array $control, array $controls ): ?string {
        foreach ( array_merge( array( $control['name'] ), array_keys( $control['condition'] ?? array() ) ) as $name ) {
            if ( isset( $controls[ $name . self::HEADING ] ) ) {
                return (string) $name;
            }
        }
        return null;
    }

    private static function option( array $control, $value, string $group ): array {
        $option = array( 'name' => $control['name'] );
        if ( ! empty( $control['label'] ) ) {
            $option['label'] = $control['label'];
        }
        $option['type']  = empty( $control['multiple'] ) ? self::KINDS[ $control['type'] ] : 'choices';
        $option['value'] = self::reply_value( $control, $value );
        foreach ( array( 'min', 'max' ) as $limit ) {
            if ( isset( $control[ $limit ] ) ) {
                $option[ $limit ] = $control[ $limit ];
            }
        }
        foreach ( $control['options'] ?? array() as $choice => $label ) {
            $option['choices'][] = array(
                'value' => (string) $choice,
                'label' => (string) $label,
            );
        }
        if ( 'date_time' === $control['type'] ) {
            $option['format'] = self::DATE_FORMAT;
        }
        $needs = array_diff_key( $control['condition'] ?? array(), array( $group => 'yes' ) );
        if ( array() !== $needs ) {
            $option['needs'] = $needs;
        }
        return $option;
    }

    private static function reply_value( array $control, $value ) {
        if ( 'switcher' === $control['type'] ) {
            return 'yes' === $value;
        }
        if ( 'number' === $control['type'] ) {
            return is_numeric( $value ) ? self::number( $value ) : null;
        }
        if ( ! empty( $control['multiple'] ) ) {
            return is_array( $value ) ? array_map( 'strval', array_values( array_filter( $value, 'is_scalar' ) ) ) : array();
        }
        return is_scalar( $value ) ? (string) $value : '';
    }

    private static function number( $value ) {
        $number = 0 + $value;
        return is_float( $number ) && floor( $number ) === $number && abs( $number ) < PHP_INT_MAX ? (int) $number : $number;
    }

    private static function check( array $control, $value ) {
        switch ( $control['type'] ) {
            case 'switcher':
                if ( ! in_array( $value, array( true, false, 'yes', '' ), true ) ) {
                    throw new \InvalidArgumentException( 'must be true or false' );
                }
                return true === $value || 'yes' === $value ? 'yes' : '';
            case 'number':
                return self::checked_number( $control, $value );
            case 'date_time':
                $date = is_string( $value ) ? \DateTime::createFromFormat( '!' . self::DATE_FORMAT, $value ) : false;
                if ( '' !== $value && ( false === $date || $date->format( self::DATE_FORMAT ) !== $value ) ) {
                    throw new \InvalidArgumentException( 'must be a date and time such as "2027-01-31 09:00", or "" for none' );
                }
                return $value;
            case 'text':
                if ( ! is_string( $value ) ) {
                    throw new \InvalidArgumentException( 'must be text' );
                }
                if ( false !== strpos( $value, '<' ) && ! current_user_can( 'unfiltered_html' ) ) {
                    throw new \InvalidArgumentException( 'must not hold "<": this account may not save HTML' );
                }
                return trim( $value );
        }
        return self::checked_choice( $control, $value );
    }

    private static function checked_number( array $control, $value ) {
        if ( ! is_numeric( $value ) || ! is_finite( (float) $value ) ) {
            throw new \InvalidArgumentException( 'must be a number' );
        }
        $number = self::number( $value );
        if ( isset( $control['min'] ) && $number < $control['min'] ) {
            throw new \InvalidArgumentException( sprintf( 'must be at least %s', $control['min'] ) );
        }
        if ( isset( $control['max'] ) && $number > $control['max'] ) {
            throw new \InvalidArgumentException( sprintf( 'must be at most %s', $control['max'] ) );
        }
        return $number;
    }

    private static function checked_choice( array $control, $value ) {
        $choices  = array_map( 'strval', array_keys( $control['options'] ?? array() ) );
        $multiple = ! empty( $control['multiple'] );
        $sent     = $multiple ? $value : array( $value );
        if ( ! is_array( $sent ) || $sent !== array_filter( $sent, 'is_string' ) || array() !== array_diff( $sent, $choices ) ) {
            throw new \InvalidArgumentException( sprintf( $multiple ? 'must be a list of any of "%s"' : 'must be one of "%s"', implode( '", "', $choices ) ) );
        }
        return $multiple ? array_values( array_unique( $sent ) ) : $value;
    }

    private function without_effect( object $stored, object $merged, array $changes ): array {
        $controls = $merged->get_controls();
        $values   = $merged->get_settings();
        $problems = array();
        foreach ( array_keys( $changes ) as $name ) {
            if ( $merged->is_control_visible( $controls[ $name ], $values, $controls ) || $stored->is_control_visible( $controls[ $name ], $stored->get_settings(), $controls ) ) {
                continue;
            }
            $needs = array();
            foreach ( $controls[ $name ]['condition'] as $other => $wanted ) {
                $needs[] = sprintf( '`%1$s`: %2$s', $other, wp_json_encode( 'switcher' === ( $controls[ $other ]['type'] ?? '' ) ? 'yes' === $wanted : $wanted ) );
            }
            $problems[] = sprintf( '%1$s` does nothing without %2$s', $name, implode( ' and ', array_reverse( $needs ) ) );
        }
        foreach ( $this->fields( $merged ) as $name => $control ) {
            $rule = $control['validation']['date_time'] ?? null;
            $end  = $rule['control_name'] ?? '';
            if ( null === $rule || '<=' !== $rule['operator'] || ( ! isset( $changes[ $name ] ) && ! isset( $changes[ $end ] ) ) ) {
                continue;
            }
            if ( ! empty( $values[ $name ] ) && ! empty( $values[ $end ] ) && $values[ $name ] > $values[ $end ] ) {
                $problems[] = sprintf( '%1$s` (%2$s) is after `%3$s` (%4$s)', $name, $values[ $name ], $end, $values[ $end ] );
            }
        }
        return $problems;
    }
}
