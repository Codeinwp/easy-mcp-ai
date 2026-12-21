<?php

namespace Easy_MCP_AI\Tools\Avada_Forms;

use Easy_MCP_AI\Builders\Layout_Adapter;
use Easy_MCP_AI\Builders\Layout_Lock;
use Easy_MCP_AI\Builders\Shortcode_Adapter;
use Easy_MCP_AI\Builders\Shortcode_Editor;
use Easy_MCP_AI\Builders\Shortcode_Tree;
use Easy_MCP_AI\Tools\Fluentform\Fluentform_Store;
use Easy_MCP_AI\Tools\Forminator\Forminator_Store;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Avada_Forms_Store {

    const NOTHING_CHANGED = 'Nothing was changed.';

    const LOCK_WAIT = 10;

    const POST_TYPE = 'fusion_form';

    const META_KEY = '_fusion';

    const TESTED_VERSIONS = array( '3.17.3' );

    const LAYOUT_TAGS = array( 'fusion_builder_container', 'fusion_builder_row', 'fusion_builder_column', 'fusion_builder_row_inner', 'fusion_builder_column_inner' );

    const COLUMN_TAGS = array( 'fusion_builder_column', 'fusion_builder_column_inner' );

    const STEP_TAG = 'fusion_builder_form_step';

    const PREFIX = 'fusion_form_';

    const CONTENT_PARAM = 'element_content';

    const WRITABLE_PARAM_TYPES = array( 'textfield', 'textarea', 'raw_textarea', 'raw_text', 'radio_button_set', 'select', 'range', 'form_options', 'colorpickeralpha', 'iconpicker', 'upload', 'date_time_picker', 'multiple_select', 'checkbox_button_set' );

    const GROUP_PARAM_TYPES = array( 'dimension', 'typography' );

    const BASE64_PARAM_TYPES = array( 'raw_textarea', 'raw_text' );

    const LIST_PARAM_TYPES = array( 'multiple_select', 'checkbox_button_set' );

    const NOT_ADDED = array( 'fusion_form', 'fusion_form_image_select', 'fusion_form_image_select_input' );

    const LOCKED_SECTIONS = array( 'code_fields' );

    const NOT_SETTINGS = array( 'custom' );

    const WRITABLE_TYPES = array( 'text', 'textarea', 'color-alpha', 'slider', 'select', 'radio-buttonset', 'multiple_select', 'dimensions', 'typography', 'media', 'repeater' );

    public static function unavailable(): ?string {
        if ( ! class_exists( 'Fusion_Form_Builder' ) || ! function_exists( 'awb_maybe_init_element_maps' ) || ! function_exists( 'fusion_data' ) || ! function_exists( 'Fusion_App' ) || ! class_exists( 'Fusion_Panel' ) ) {
            return 'Avada Builder is not active on this site, or is older than 3.15.6. Avada Forms need the Avada theme with Avada Core and Avada Builder active.';
        }
        if ( ! \Fusion_Form_Builder::is_enabled() ) {
            return 'Avada Forms are switched off on this site: switch on "Avada Forms" under Avada › Options › Advanced › Features.';
        }
        return null;
    }

    public static function capability(): string {
        if ( null !== self::unavailable() ) {
            return 'manage_options';
        }
        $capability = apply_filters( 'awb_role_manager_access_capability', 'edit_posts', self::POST_TYPE );
        return is_string( $capability ) && '' !== $capability ? $capability : 'manage_options';
    }

    public static function require_allowed(): void {
        $refusal = self::unavailable();
        if ( null !== $refusal ) {
            throw new \RuntimeException( $refusal ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! current_user_can( self::capability() ) ) {
            throw new \RuntimeException( sprintf( 'Avada does not let this account edit forms (its role manager asks for %s). %s', self::capability(), self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function require_form( int $form_id ): array {
        self::require_allowed();
        wp_cache_delete( $form_id, 'posts' );
        wp_cache_delete( $form_id, 'post_meta' );
        $post = get_post( $form_id );
        if ( ! is_object( $post ) || self::POST_TYPE !== $post->post_type || 'trash' === $post->post_status ) {
            throw new \InvalidArgumentException( sprintf( 'Avada has no form %d. %s %s', $form_id, Post_Type_Tool_Hint::may_reach( 'wp_avada_list_forms' ) ? 'wp_avada_list_forms lists the forms.' : 'Avada › Forms lists the forms.', self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! current_user_can( 'edit_post', $form_id ) ) {
            throw new \RuntimeException( sprintf( 'This account may not edit Avada form %d (WordPress and Avada\'s role manager check edit_post on it). %s', $form_id, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $settings = get_post_meta( $form_id, self::META_KEY, true );
        return array(
            'id'       => $form_id,
            'title'    => (string) $post->post_title,
            'status'   => (string) $post->post_status,
            'content'  => (string) $post->post_content,
            'settings' => is_array( $settings ) ? $settings : array(),
        );
    }

    public static function require_area( int $form_id, string $area ): void {
        $capability = apply_filters( 'awb_role_manager_access_capability', 'edit_', self::POST_TYPE, $area, $form_id );
        if ( ! is_string( $capability ) || ! current_user_can( $capability, $form_id ) ) {
            $what = 'page_options' === $area ? 'settings' : 'fields';
            throw new \RuntimeException( sprintf( 'Avada\'s role manager does not let this account change the %s of form %d (%s). %s', $what, $form_id, $area, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function require_not_open( int $form_id ): void {
        $user = Layout_Adapter::editing_user( $form_id );
        if ( null !== $user ) {
            throw Forminator_Store::refusal( '%s has form ' . $form_id . ' open in the editor; their next save there replaces the whole form, this change included. Try again once they close it. ' . self::NOTHING_CHANGED, array( $user ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function require_tested_version(): void {
        $version = defined( 'FUSION_BUILDER_VERSION' ) ? (string) constant( 'FUSION_BUILDER_VERSION' ) : '';
        if ( ! Layout_Adapter::writes_on( $version, self::TESTED_VERSIONS, array() ) ) {
            throw new \RuntimeException( sprintf( 'Changing form fields is measured on Avada Builder %s only, and this site runs %s. Change the field in Avada\'s form builder. %s', implode( ', ', self::TESTED_VERSIONS ), '' === $version ? 'an unknown version' : $version, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function require_no_global( array $form ): void {
        if ( self::holds_global( $form['content'] ) ) {
            throw new \RuntimeException( sprintf( 'Form %d holds an Avada global element, and saving the form would change that element wherever it is used. Change this form\'s fields in Avada\'s form builder. %s', $form['id'], self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function holds_global( string $content ): bool {
        if ( false === strpos( $content, 'fusion_global' ) ) {
            return false;
        }
        if ( preg_match( '/\[fusion_global(?![\w-])[^\]]*+\]/', $content ) ) {
            return true;
        }
        if ( false === preg_match_all( '/\[\[?[\w-]+([^\]\/]*+(?:\/(?!\])[^\]\/]*+)*+)\/?\]/', wp_slash( $content ), $tags ) ) {
            return true;
        }
        foreach ( $tags[1] as $atts ) {
            if ( array() !== preg_grep( '/^fusion_global/', (array) shortcode_parse_atts( $atts ) ) ) {
                return true;
            }
        }
        return false;
    }

    public static function locked( int $form_id, callable $call ) {
        return Forminator_Store::locked( $form_id, self::LOCK_WAIT, $call );
    }

    public static function elements(): array {
        \awb_maybe_init_element_maps();
        $registry = isset( $GLOBALS['all_fusion_builder_elements'] ) && is_array( $GLOBALS['all_fusion_builder_elements'] ) ? $GLOBALS['all_fusion_builder_elements'] : array();
        $elements = array();
        foreach ( $registry as $tag => $element ) {
            if ( ! is_string( $tag ) || ! is_array( $element ) || empty( $element['form_component'] ) ) {
                continue;
            }
            $params = array();
            foreach ( isset( $element['params'] ) && is_array( $element['params'] ) ? $element['params'] : array() as $param ) {
                if ( ! is_array( $param ) || ! isset( $param['param_name'] ) || ! is_string( $param['param_name'] ) ) {
                    continue;
                }
                $type  = isset( $param['type'] ) && is_string( $param['type'] ) ? $param['type'] : '';
                $value = $param['value'] ?? '';
                if ( in_array( $type, self::GROUP_PARAM_TYPES, true ) && is_array( $value ) ) {
                    foreach ( array_keys( $value ) as $part ) {
                        $params[ (string) $part ] = array(
                            'type'     => 'textfield',
                            'choices'  => null,
                            'writable' => true,
                        );
                    }
                    continue;
                }
                $params[ $param['param_name'] ] = array(
                    'type'     => $type,
                    'choices'  => is_array( $value ) && array() !== $value ? array_map( 'strval', array_keys( $value ) ) : null,
                    'writable' => in_array( $type, self::WRITABLE_PARAM_TYPES, true ),
                );
            }
            $elements[ $tag ] = array(
                'label'     => isset( $element['name'] ) && is_string( $element['name'] ) ? $element['name'] : $tag,
                'params'    => $params,
                'enclosing' => isset( $params[ self::CONTENT_PARAM ] ),
            );
        }
        return $elements;
    }

    public static function tags(): array {
        $registry = isset( $GLOBALS['all_fusion_builder_elements'] ) && is_array( $GLOBALS['all_fusion_builder_elements'] ) ? array_keys( $GLOBALS['all_fusion_builder_elements'] ) : array();
        return array_values( array_unique( array_merge( self::LAYOUT_TAGS, array( self::STEP_TAG ), array_filter( $registry, 'is_string' ) ) ) );
    }

    public static function entries( string $content, array $elements ): array {
        $entries = array();
        self::collect( Shortcode_Tree::parse( $content, self::tags() ), $elements, $entries );
        return $entries;
    }

    private static function collect( array $items, array $elements, array &$entries ): void {
        foreach ( $items as $item ) {
            if ( isset( $elements[ $item['tag'] ] ) || self::STEP_TAG === $item['tag'] ) {
                $entries[] = array(
                    'tag'      => $item['tag'],
                    'type'     => self::type_of( $item['tag'] ),
                    'name'     => isset( $item['atts']['name'] ) ? (string) $item['atts']['name'] : '',
                    'item'     => $item,
                    'position' => count( $entries ) + 1,
                );
                continue;
            }
            self::collect( $item['children'], $elements, $entries );
        }
    }

    public static function first_column_end( array $items ): ?int {
        foreach ( $items as $item ) {
            if ( in_array( $item['tag'], self::COLUMN_TAGS, true ) && null !== $item['content'] ) {
                return $item['content_at'] + strlen( $item['content'] );
            }
            $end = self::first_column_end( $item['children'] );
            if ( null !== $end ) {
                return $end;
            }
        }
        return null;
    }

    public static function type_of( string $tag ): string {
        if ( self::STEP_TAG === $tag ) {
            return 'step';
        }
        return 0 === strpos( $tag, self::PREFIX ) ? substr( $tag, strlen( self::PREFIX ) ) : $tag;
    }

    public static function require_entry( array $form, array $entries, string $field, string $arg = 'field' ): array {
        $matches = array_values(
            array_filter(
                $entries,
                static function ( array $entry ) use ( $field ): bool {
                    return self::call_key( $entry ) === $field;
                }
            )
        );
        if ( 1 === count( $matches ) ) {
            return $matches[0];
        }
        $read = Post_Type_Tool_Hint::may_reach( 'wp_avada_get_form' ) ? ' wp_avada_get_form lists them.' : '';
        if ( array() === $matches ) {
            $names = array_values( array_unique( array_map( array( __CLASS__, 'call_key' ), $entries ) ) );
            throw Forminator_Store::refusal( '%s "%s" names no field of form ' . $form['id'] . '. Its fields: %s.' . $read . ' ' . self::NOTHING_CHANGED, array( $arg, $field, array() === $names ? 'none' : implode( ', ', $names ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $positions = array_map(
            static function ( array $entry ): string {
                return (string) $entry['position'];
            },
            $matches
        );
        throw Forminator_Store::refusal( 'Form ' . $form['id'] . ' holds ' . count( $matches ) . ' elements named "%s" (positions %s), so the call cannot tell which is meant. Make the change in Avada\'s form builder, or give a field its own name there first. ' . self::NOTHING_CHANGED, array( $field, implode( ', ', $positions ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function call_key( array $entry ): string {
        return '' !== $entry['name'] ? $entry['name'] : $entry['type'];
    }

    public static function address( array $entry ): string {
        if ( '' !== $entry['name'] ) {
            return $entry['name'];
        }
        return in_array( $entry['type'], array( 'notice', 'submit' ), true ) ? $entry['type'] : '';
    }

    public static function describe( array $entry, array $elements ): array {
        $element = $elements[ $entry['tag'] ] ?? null;
        $params  = array();
        foreach ( $entry['item']['atts'] as $key => $value ) {
            $spec             = null !== $element ? ( $element['params'][ (string) $key ] ?? null ) : null;
            $params[ $key ] = self::read_param( $spec, (string) $value );
        }
        if ( null !== $element && $element['enclosing'] && null !== $entry['item']['content'] ) {
            $params[ self::CONTENT_PARAM ] = $entry['item']['content'];
        }
        return array(
            'position' => $entry['position'],
            'type'     => $entry['type'],
            'name'     => $entry['name'],
            'label'    => isset( $entry['item']['atts']['label'] ) ? (string) $entry['item']['atts']['label'] : '',
            'params'   => $params,
        );
    }

    private static function read_param( ?array $spec, string $value ) {
        $type = null !== $spec ? $spec['type'] : '';
        if ( 'form_options' === $type ) {
            $rows = json_decode( (string) \fusion_decode_if_needed( $value ), true );
            if ( ! is_array( $rows ) ) {
                return $value;
            }
            $options = array();
            foreach ( $rows as $row ) {
                if ( is_array( $row ) && isset( $row[1] ) ) {
                    $options[] = array(
                        'label'    => (string) $row[1],
                        'value'    => isset( $row[2] ) ? (string) $row[2] : '',
                        'selected' => ! empty( $row[0] ),
                    );
                }
            }
            return $options;
        }
        if ( in_array( $type, self::BASE64_PARAM_TYPES, true ) ) {
            return (string) \fusion_decode_if_needed( $value );
        }
        return $value;
    }

    public static function encode_param( string $tag, string $name, array $spec, $value ): string {
        $type = self::type_of( $tag );
        self::require_writable( $tag, $name, $spec );
        if ( 'form_options' === $spec['type'] ) {
            return self::encode_options( $type, $name, $value );
        }
        if ( in_array( $spec['type'], self::LIST_PARAM_TYPES, true ) && is_array( $value ) ) {
            $items = array();
            foreach ( array_values( $value ) as $item ) {
                $items[] = self::encode_param( $tag, $name, array( 'type' => 'select' ) + $spec, $item );
            }
            return implode( ',', $items );
        }
        if ( is_bool( $value ) && null !== $spec['choices'] ) {
            $value = self::boolean_choice( $spec['choices'], $value ) ?? $value;
        }
        if ( is_int( $value ) || is_float( $value ) ) {
            $value = (string) $value;
        }
        if ( ! is_string( $value ) ) {
            throw Forminator_Store::refusal( '%s of a %s field must be text, not %s. ' . self::NOTHING_CHANGED, array( $name, $type, Forminator_Store::json( $value ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $allowed = in_array( $spec['type'], self::LIST_PARAM_TYPES, true ) && '' !== $value ? explode( ',', $value ) : array( $value );
        foreach ( $allowed as $item ) {
            if ( null !== $spec['choices'] && '' !== $item && ! in_array( $item, $spec['choices'], true ) ) {
                throw Forminator_Store::refusal( '%s of a %s field must be one of %s, not %s. ' . self::NOTHING_CHANGED, array( $name, $type, implode( ', ', $spec['choices'] ), Forminator_Store::json( $item ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
        }
        if ( in_array( $spec['type'], self::BASE64_PARAM_TYPES, true ) ) {
            return base64_encode( $value ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Avada's own storage format.
        }
        self::require_plain( $name, $value );
        $stored = str_replace( '"', '&quot;', $value );
        if ( self::CONTENT_PARAM !== $name ) {
            self::require_read_back( $name, $value, $stored );
        }
        return $stored;
    }

    public static function require_writable( string $tag, string $name, array $spec ): void {
        if ( ! $spec['writable'] ) {
            throw new \InvalidArgumentException( sprintf( '%s of a %s field is not changed by this tool (Avada edits it as %s): change it in Avada\'s form builder. %s', $name, self::type_of( $tag ), $spec['type'], self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function encode_options( string $type, string $name, $value ): string {
        if ( ! is_array( $value ) || array() === $value || ! Fluentform_Store::is_list( $value ) ) {
            throw new \InvalidArgumentException( sprintf( '%s of a %s field must be a list of options, each { "label": "Sales", "value": "sales", "selected": false } or a label. %s', $name, $type, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $rows = array();
        foreach ( $value as $index => $option ) {
            $option = is_string( $option ) ? array( 'label' => $option ) : $option;
            if ( ! is_array( $option ) || ! isset( $option['label'] ) || ! is_string( $option['label'] ) || '' === trim( $option['label'] ) ) {
                throw new \InvalidArgumentException( sprintf( 'Option %d of %s needs a label. %s', $index + 1, $name, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $option_value = $option['value'] ?? '';
            if ( ! is_scalar( $option_value ) || is_bool( $option_value ) ) {
                throw new \InvalidArgumentException( sprintf( 'The value of option %d of %s must be text. %s', $index + 1, $name, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $selected = $option['selected'] ?? false;
            if ( ! is_bool( $selected ) ) {
                $selected = is_scalar( $selected ) ? filter_var( (string) $selected, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE ) : null;
            }
            if ( null === $selected ) {
                throw new \InvalidArgumentException( sprintf( 'selected of option %d of %s must be true or false. %s', $index + 1, $name, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $rows[] = array( $selected, $option['label'], (string) $option_value );
        }
        return base64_encode( (string) wp_json_encode( $rows, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Avada's own storage format.
    }

    public static function boolean_choice( array $choices, bool $value ): ?string {
        foreach ( array( array( 'yes', 'no' ), array( '1', '0' ), array( 'on', 'off' ) ) as $pair ) {
            $sorted = $choices;
            sort( $sorted );
            $words = $pair;
            sort( $words );
            if ( $sorted === $words ) {
                return $value ? $pair[0] : $pair[1];
            }
        }
        return null;
    }

    public static function require_plain( string $name, string $value ): void {
        if ( false !== strpbrk( $value, '[]' ) ) {
            throw Forminator_Store::refusal( '%s cannot hold a square bracket: Avada stores fields as shortcodes, and a bracket would end the field (%s). ' . self::NOTHING_CHANGED, array( $name, Forminator_Store::json( $value ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function require_read_back( string $name, string $value, string $stored ): void {
        $read = shortcode_parse_atts( 'value="' . $stored . '"' );
        if ( ! is_array( $read ) || ! isset( $read['value'] ) || $read['value'] !== $stored ) {
            throw Forminator_Store::refusal( '%s %s would not be read back as sent: shortcode attributes drop a backslash before a character, read U+00A0 and U+200B as spaces, and drop a value whose < opens no tag. ' . self::NOTHING_CHANGED, array( $name, Forminator_Store::json( $value ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public static function edited( string $content, array $item, array $changes, ?string $text ): string {
        if ( null !== $text && null !== $item['content'] ) {
            $content = substr_replace( $content, $text, $item['content_at'], strlen( $item['content'] ) );
        }
        if ( array() !== $changes ) {
            $content = substr_replace( $content, Shortcode_Editor::set_attributes( $item['atts_raw'], $changes ), $item['atts_at'], strlen( $item['atts_raw'] ) );
        }
        return $content;
    }

    public static function shortcode( string $tag, array $atts, ?string $text ): string {
        $written = '';
        foreach ( $atts as $key => $value ) {
            $written .= ' ' . $key . '="' . $value . '"';
        }
        return null === $text ? '[' . $tag . $written . ' /]' : '[' . $tag . $written . ']' . $text . '[/' . $tag . ']';
    }

    public static function save_problem( string $content, array $elements ): ?string {
        if ( Shortcode_Editor::same_text( Shortcode_Adapter::saved_content( $content ), $content ) ) {
            return null;
        }
        $changed = array();
        foreach ( self::entries( $content, $elements ) as $entry ) {
            $own = substr( $content, $entry['item']['start'], $entry['item']['end'] - $entry['item']['start'] );
            if ( ! Shortcode_Editor::same_text( Shortcode_Adapter::saved_content( $own ), $own ) ) {
                $changed[] = '' !== self::address( $entry ) ? self::address( $entry ) : 'position ' . $entry['position'];
            }
        }
        return array() === $changed ? 'the form outside its fields' : implode( ', ', $changed );
    }

    public static function save_content( array $form, string $content, string $lock ): string {
        $form_id = $form['id'];
        wp_cache_delete( $form_id, 'posts' );
        $stored = get_post( $form_id );
        if ( ! is_object( $stored ) || (string) $stored->post_content !== $form['content'] ) {
            throw new \RuntimeException( sprintf( 'Form %d changed while this change was being prepared. Read it again and redo the change. %s', $form_id, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! Layout_Lock::holds( $form_id, $lock ) ) {
            throw new \RuntimeException( sprintf( 'Another call took over form %d while this one was preparing its change. Read it again and redo the change. %s', $form_id, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $saved = wp_update_post(
            wp_slash(
                array(
                    'ID'            => $form_id,
                    'post_content'  => $content,
                    'page_template' => null,
                )
            ),
            true
        );
        if ( is_wp_error( $saved ) || ! $saved ) {
            throw new \RuntimeException( sprintf( 'WordPress did not save form %d: %s %s', $form_id, is_wp_error( $saved ) ? $saved->get_error_message() : 'wp_update_post() returned 0.', self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        wp_cache_delete( $form_id, 'posts' );
        $after = get_post( $form_id );
        return is_object( $after ) ? (string) $after->post_content : '';
    }

    public static function settings_schema( int $form_id ): array {
        if ( ! class_exists( 'PyreThemeFrameworkMetaboxes' ) && class_exists( 'Avada' ) && isset( \Avada::$template_dir_path ) ) {
            require_once wp_normalize_path( \Avada::$template_dir_path . '/includes/metaboxes/metaboxes.php' );
        }
        if ( ! class_exists( 'PyreThemeFrameworkMetaboxes' ) ) {
            return array();
        }
        $options = \PyreThemeFrameworkMetaboxes::$instance;
        if ( ! $options ) {
            $options = new \PyreThemeFrameworkMetaboxes();
        }
        $previous        = $GLOBALS['post'] ?? null;
        $GLOBALS['post'] = get_post( $form_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
        try {
            $sections = $options->get_options();
        } finally {
            $GLOBALS['post'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
        }
        $schema = array();
        foreach ( is_array( $sections ) ? $sections : array() as $section => $data ) {
            if ( is_array( $data ) && isset( $data['fields'] ) && is_array( $data['fields'] ) ) {
                self::add_settings( $schema, (string) $section, $data['fields'] );
            }
        }
        return $schema;
    }

    private static function add_settings( array &$schema, string $section, array $fields ): void {
        foreach ( $fields as $key => $field ) {
            if ( ! is_array( $field ) ) {
                continue;
            }
            $type = isset( $field['type'] ) && is_string( $field['type'] ) ? $field['type'] : '';
            $id   = isset( $field['id'] ) && is_string( $field['id'] ) ? $field['id'] : (string) $key;
            if ( 'toggle' === $type && isset( $field['fields'] ) && is_array( $field['fields'] ) ) {
                self::add_settings( $schema, $section, $field['fields'] );
                continue;
            }
            if ( in_array( $type, self::NOT_SETTINGS, true ) || '' === $id || '_' === $id[0] ) {
                continue;
            }
            $rows = null;
            if ( 'repeater' === $type ) {
                $rows = array();
                foreach ( isset( $field['fields'] ) && is_array( $field['fields'] ) ? $field['fields'] : array() as $row_key => $row_field ) {
                    if ( is_array( $row_field ) && ! in_array( $row_field['type'] ?? '', self::NOT_SETTINGS, true ) ) {
                        $rows[ isset( $row_field['id'] ) && is_string( $row_field['id'] ) ? $row_field['id'] : (string) $row_key ] = array(
                            'type'    => isset( $row_field['type'] ) && is_string( $row_field['type'] ) ? $row_field['type'] : '',
                            'choices' => self::choices_of( $row_field ),
                        );
                    }
                }
            }
            $default       = $field['default'] ?? ( $field['value'] ?? '' );
            $schema[ $id ] = array(
                'type'    => $type,
                'section' => $section,
                'choices' => self::choices_of( $field ),
                'rows'    => $rows,
                'parts'   => is_array( $default ) && ! in_array( $type, array( 'multiple_select', 'repeater' ), true ) ? array_map( 'strval', array_keys( $default ) ) : null,
                'locked'  => in_array( $section, self::LOCKED_SECTIONS, true ) || ! in_array( $type, self::WRITABLE_TYPES, true ),
            );
        }
    }

    private static function choices_of( array $field ): ?array {
        $type = $field['type'] ?? '';
        if ( ! in_array( $type, array( 'select', 'radio-buttonset', 'multiple_select' ), true ) || ! isset( $field['choices'] ) || ! is_array( $field['choices'] ) || array() === $field['choices'] ) {
            return null;
        }
        return array_map( 'strval', array_keys( $field['choices'] ) );
    }

    public static function rows_of( $stored ): array {
        if ( is_string( $stored ) ) {
            $stored = json_decode( $stored, true );
        }
        return is_array( $stored ) ? array_values( array_filter( $stored, 'is_array' ) ) : array();
    }

    public static function shown_settings( array $settings, array $schema ): array {
        $shown = array();
        foreach ( $settings as $key => $value ) {
            $spec = $schema[ (string) $key ] ?? null;
            if ( null !== $spec && in_array( $spec['section'], self::LOCKED_SECTIONS, true ) ) {
                continue;
            }
            $shown[ $key ] = null !== $spec && 'repeater' === $spec['type'] ? self::rows_of( $value ) : $value;
        }
        return $shown;
    }

    public static function merged_settings( array $stored, array $sent, array $schema ): array {
        $merged = $stored;
        foreach ( $sent as $key => $value ) {
            $key  = (string) $key;
            $spec = $schema[ $key ] ?? null;
            if ( null === $spec ) {
                throw Forminator_Store::refusal( 'Avada offers no form setting "%s". Its settings: %s. ' . self::NOTHING_CHANGED, array( $key, implode( ', ', array_keys( array_filter( $schema, static function ( array $s ): bool { return ! $s['locked']; } ) ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            if ( $spec['locked'] ) {
                $why = in_array( $spec['section'], self::LOCKED_SECTIONS, true ) ? 'it is code Avada prints on the page' : 'this tool does not write ' . $spec['type'] . ' settings';
                throw new \InvalidArgumentException( sprintf( '%s is not changed by this tool (%s): change it in Avada\'s form builder. %s', $key, $why, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $merged[ $key ] = self::setting_value( $key, $spec, $value, $stored[ $key ] ?? null );
        }
        return $merged;
    }

    private static function setting_value( string $key, array $spec, $value, $stored ) {
        if ( '' === $value ) {
            return '';
        }
        if ( 'repeater' === $spec['type'] ) {
            return self::repeater_value( $key, $spec, $value, $stored );
        }
        if ( 'multiple_select' === $spec['type'] ) {
            if ( ! is_array( $value ) || ! Fluentform_Store::is_list( $value ) ) {
                throw Forminator_Store::refusal( '%s must be a list of values%s, not %s. ' . self::NOTHING_CHANGED, array( $key, null !== $spec['choices'] ? ' from ' . implode( ', ', $spec['choices'] ) : '', Forminator_Store::json( $value ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            return array_map(
                static function ( $item ) use ( $key, $spec ): string {
                    return self::scalar_setting( $key, $spec['choices'], $item );
                },
                $value
            );
        }
        if ( null !== $spec['parts'] ) {
            if ( ! Fluentform_Store::is_object_value( $value ) ) {
                throw Forminator_Store::refusal( '%s must be an object of its parts (%s), or "" to reset it, not %s. ' . self::NOTHING_CHANGED, array( $key, implode( ', ', $spec['parts'] ), Forminator_Store::json( $value ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $parts = is_array( $stored ) ? $stored : array();
            foreach ( $value as $part => $part_value ) {
                if ( array() !== $spec['parts'] && ! in_array( (string) $part, $spec['parts'], true ) ) {
                    throw Forminator_Store::refusal( '%s has no part "%s"; its parts: %s. ' . self::NOTHING_CHANGED, array( $key, (string) $part, implode( ', ', $spec['parts'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                $parts[ $part ] = self::scalar_setting( $key . '.' . $part, null, $part_value );
            }
            return $parts;
        }
        return self::scalar_setting( $key, $spec['choices'], $value );
    }

    private static function repeater_value( string $key, array $spec, $value, $stored ): string {
        if ( ! is_array( $value ) || ! Fluentform_Store::is_list( $value ) ) {
            throw Forminator_Store::refusal( '%s must be a list of rows, each an object of %s (null removes a row), not %s. ' . self::NOTHING_CHANGED, array( $key, implode( ', ', array_keys( (array) $spec['rows'] ) ), Forminator_Store::json( $value ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $rows = self::rows_of( $stored );
        foreach ( $value as $index => $row ) {
            if ( null === $row ) {
                unset( $rows[ $index ] );
                continue;
            }
            if ( ! is_array( $row ) || ( array() !== $row && Fluentform_Store::is_list( $row ) ) ) {
                throw Forminator_Store::refusal( 'Row %s of %s must be an object of %s, or null to remove it. ' . self::NOTHING_CHANGED, array( (string) ( $index + 1 ), $key, implode( ', ', array_keys( (array) $spec['rows'] ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            $merged = $rows[ $index ] ?? array();
            foreach ( $row as $row_key => $row_value ) {
                $row_spec = ( (array) $spec['rows'] )[ (string) $row_key ] ?? null;
                if ( null === $row_spec ) {
                    throw Forminator_Store::refusal( 'A row of %s has no setting "%s"; its settings: %s. ' . self::NOTHING_CHANGED, array( $key, (string) $row_key, implode( ', ', array_keys( (array) $spec['rows'] ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
                }
                $merged[ $row_key ] = self::scalar_setting( $key . '[' . ( $index + 1 ) . '].' . $row_key, $row_spec['choices'], $row_value );
            }
            $rows[ $index ] = $merged;
        }
        ksort( $rows );
        return (string) wp_json_encode( array_values( $rows ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
    }

    private static function scalar_setting( string $key, ?array $choices, $value ): string {
        if ( is_bool( $value ) && null !== $choices ) {
            $value = self::boolean_choice( $choices, $value ) ?? $value;
        }
        if ( is_int( $value ) || is_float( $value ) ) {
            $value = (string) $value;
        }
        if ( ! is_string( $value ) ) {
            throw Forminator_Store::refusal( '%s must be text, not %s. ' . self::NOTHING_CHANGED, array( $key, Forminator_Store::json( $value ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( null !== $choices && '' !== $value && ! in_array( $value, $choices, true ) ) {
            throw Forminator_Store::refusal( '%s must be one of %s, not %s. ' . self::NOTHING_CHANGED, array( $key, implode( ', ', $choices ), Forminator_Store::json( $value ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $value;
    }

    public static function predicted_settings( array $settings ): array {
        if ( ! current_user_can( 'unfiltered_html' ) ) {
            $settings = map_deep(
                $settings,
                static function ( $value ) {
                    return is_string( $value ) ? wp_kses_post( $value ) : $value;
                }
            );
        }
        foreach ( $settings as $key => $value ) {
            if ( ( '' === $value || 'default' === $value ) && 'form_type' !== $key ) {
                unset( $settings[ $key ] );
            }
        }
        return $settings;
    }

    public static function save_settings( int $form_id, array $read, array $settings, string $lock ): array {
        wp_cache_delete( $form_id, 'post_meta' );
        $now = get_post_meta( $form_id, self::META_KEY, true );
        if ( ( is_array( $now ) ? $now : array() ) !== $read ) {
            throw new \RuntimeException( sprintf( 'Form %d changed while this change was being prepared. Read it again and redo the change. %s', $form_id, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! Layout_Lock::holds( $form_id, $lock ) ) {
            throw new \RuntimeException( sprintf( 'Another call took over form %d while this one was preparing its change. Read it again and redo the change. %s', $form_id, self::NOTHING_CHANGED ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $app      = \Fusion_App();
        $state    = \Closure::bind(
            static function ( $app, ?array $put = null ): array {
                $was = array( $app->has_data, $app->data );
                if ( null !== $put ) {
                    list( $app->has_data, $app->data ) = $put;
                }
                return $was;
            },
            null,
            get_class( $app )
        );
        $before   = $state( $app );
        $post     = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $results  = $app->save_data;
        $_POST    = array( // phpcs:ignore WordPress.Security.NonceVerification.Missing
            'action'            => 'fusion_app_save_post_content',
            'fusion_load_nonce' => wp_create_nonce( 'fusion_load_nonce' ),
            'post_id'           => (string) $form_id,
            'meta_values'       => wp_slash( array( self::META_KEY => $settings ) ),
        );
        try {
            $app->save_data = array();
            $app->set_data();
            \Fusion_Panel::get_instance()->fusion_panel_save();
            $outcome = $app->save_data;
        } finally {
            $_POST          = $post; // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $app->save_data = $results;
            $state( $app, $before );
        }
        $failure = isset( $outcome['failure']['page_options'] ) ? (string) $outcome['failure']['page_options'] : '';
        wp_cache_delete( $form_id, 'post_meta' );
        $stored = get_post_meta( $form_id, self::META_KEY, true );
        return array(
            'saved'   => '' === $failure && isset( $outcome['success']['page_options'] ),
            'message' => '' !== $failure ? $failure : ( isset( $outcome['success']['page_options'] ) ? '' : 'Avada\'s save reported nothing.' ),
            'stored'  => is_array( $stored ) ? $stored : array(),
        );
    }
}
