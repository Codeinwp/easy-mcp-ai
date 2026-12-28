<?php
namespace Easy_MCP_AI\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Tool_Registry {

    const NAMED_OTHERWISE = array(
        'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Get_Head'          => 'wp_rm_get_head',
        'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Get_Post_Seo'      => 'wp_rm_get_post_seo',
        'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Update_Post_Seo'   => 'wp_rm_update_post_seo',
        'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Update_Post_Schema' => 'wp_rm_update_post_schema',
        'Easy_MCP_AI\\Tools\\SEO\\Rankmath_List_Redirects'    => 'wp_rm_list_redirects',
        'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Get_Redirect'      => 'wp_rm_get_redirect',
        'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Create_Redirect'   => 'wp_rm_create_redirect',
        'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Update_Redirect'   => 'wp_rm_update_redirect',
        'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Delete_Redirects'  => 'wp_rm_delete_redirects',
        'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Get_Settings'      => 'wp_rm_get_settings',
        'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Update_Settings'   => 'wp_rm_update_settings',
        'Easy_MCP_AI\\Tools\\SEO\\Seopress_Update_Title_Desc' => 'wp_seopress_update_post_title_desc',
        'Easy_MCP_AI\\Tools\\SEO\\Seopress_Update_Robots'     => 'wp_seopress_update_post_robots',
        'Easy_MCP_AI\\Tools\\SEO\\Seopress_Update_Social'     => 'wp_seopress_update_post_social',
        'Easy_MCP_AI\\Tools\\SEO\\Seopress_Update_Keywords'   => 'wp_seopress_update_post_keywords',
    );

    private $tools = array();

    private $catalogue;
    private $directories = array();
    private $instances = array();

    public function discover_mcp(): void {
        $this->catalogue = Tool_Catalogue_File::open();
        if ( ! $this->catalogue ) {
            $this->auto_discover();
            return;
        }
        $this->directories = Tool_Directories::enabled();
        $this->register_privileged_tools();
    }

    public function has_catalogue(): bool {
        return null !== $this->catalogue;
    }

    private function listed( string $class ): bool {
        return ! self::is_withheld( $class )
            && in_array( Tool_Directories::of( $class ), $this->directories, true )
            && ! Tool_Directories::is_prerequisite_gated( $class );
    }

    public function listing_names( bool $sorted ): \Generator {
        $runtime    = $this->tools;
        $catalogue  = $this->catalogue;
        $registered = array_keys( $runtime );
        if ( $sorted ) {
            sort( $registered, SORT_STRING );
        } else {
            yield from $registered;
        }
        $i = 0;
        foreach ( $catalogue->rows( $sorted ) as $row ) {
            $name = $row[1]['name'];
            if ( isset( $runtime[ $name ] ) || ! $this->listed( $row[0] ) ) {
                continue;
            }
            while ( $sorted && isset( $registered[ $i ] ) && strcmp( $registered[ $i ], $name ) < 0 ) {
                yield $registered[ $i++ ];
            }
            yield $name;
        }
        while ( $sorted && isset( $registered[ $i ] ) ) {
            yield $registered[ $i++ ];
        }
    }

    public function listing_definition( string $name ): array {
        if ( ! $this->has_tool( $name ) ) {
            throw new \InvalidArgumentException( 'Unknown tool in listing.' );
        }
        if ( isset( $this->tools[ $name ] ) ) {
            return $this->definition( $name );
        }
        list( , $record, $parts ) = $this->catalogue->find( $name );
        $fixed = null === $parts ? null : Tool_Index::assemble( $record, $parts );
        return $fixed ?? $this->built( $name )->get_definition();
    }

    private $lazy_classes = array();

    private $lazy_loader = null;
    private $lazy_loader_ran = false;

    public function set_lazy_loader( callable $loader ) {
        $this->lazy_loader = $loader;
    }

    private function ensure_loaded() {
        if ( $this->lazy_loader_ran || null === $this->lazy_loader ) {
            return;
        }
        if ( $this->catalogue || ! empty( $this->tools ) || ! empty( $this->lazy_classes ) ) {
            return;
        }
        $this->lazy_loader_ran = true;
        ( $this->lazy_loader )();
    }

    public function register( Base_Tool $tool ) {
        $name = $tool->get_name();
        if ( isset( $this->tools[ $name ] ) && $this->tools[ $name ] !== $tool ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log( sprintf(
                'Easy MCP AI: tool name collision on "%s" — a tool is already registered under this name; keeping the first and refusing to overwrite it.',
                $name
            ) );
            return;
        }
        if ( $tool instanceof Privileged_Tool && ! self::admit_privileged( $tool ) ) {
            return;
        }
        $this->tools[ $name ] = $tool;
    }

    private static function admit_privileged( Privileged_Tool $tool ) {
        return \Easy_MCP_AI\Privileged\Privileged_Groups::admit_tool( $tool->get_name(), $tool->get_privileged_group() );
    }

    public function get_tool( $name ) {
        return is_string( $name ) && $this->has_tool( $name ) ? $this->built( $name ) : null;
    }

    private function built( string $name ): Base_Tool {
        if ( ! isset( $this->tools[ $name ] ) && $this->catalogue ) {
            if ( ! isset( $this->instances[ $name ] ) ) {
                $class = $this->catalogue->find( $name )[0];
                $this->instances[ $name ] = new $class();
            }
            return $this->instances[ $name ];
        }
        $tool = $this->tools[ $name ];
        if ( is_string( $tool ) ) {
            $tool                 = new $tool();
            $this->tools[ $name ] = $tool;
        }
        return $tool;
    }

    public function get_tool_record( string $name ): ?array {
        if ( ! $this->has_tool( $name ) ) {
            $own = $this->get_tool( $name );
            return is_object( $own ) ? self::record_of( $name, $own ) : null;
        }
        if ( ! isset( $this->tools[ $name ] ) && $this->catalogue ) {
            return self::indexed_record( $this->catalogue->find( $name )[1] );
        }
        $tool   = $this->tools[ $name ];
        $record = is_string( $tool ) ? Tool_Index::record( $tool ) : null;
        return null === $record ? self::record_of( $name, $this->built( $name ) ) : self::indexed_record( $record );
    }

    public static function record_of_class( string $class ): array {
        $record = Tool_Index::record( $class );
        if ( null !== $record ) {
            return self::indexed_record( $record );
        }
        $tool = new $class();
        return self::record_of( (string) $tool->get_name(), $tool );
    }

    public static function access_of_class( string $class ): array {
        return self::indexed_access( Tool_Index::record( $class ) ) ?? self::access_of( new $class() );
    }

    private static function indexed_record( array $record ): array {
        return array(
            'name'        => $record['name'],
            'category'    => $record['category'],
            'annotations' => $record['annotations'],
            'default_off' => $record['default_off'],
            'privileged'  => false,
        );
    }

    public static function record_of( string $name, object $tool ): array {
        return array(
            'name'        => $name,
            'category'    => method_exists( $tool, 'get_category' ) ? (string) $tool->get_category() : '',
            'annotations' => method_exists( $tool, 'get_annotations' ) ? (array) $tool->get_annotations() : array(),
            'default_off' => method_exists( $tool, 'is_disabled_by_default' ) && $tool->is_disabled_by_default(),
            'privileged'  => $tool instanceof Privileged_Tool,
        );
    }

    public static function record_from( $registry, string $name ): ?array {
        if ( $registry instanceof self ) {
            return $registry->get_tool_record( $name );
        }
        $tool = $registry->get_tool( $name );
        return is_object( $tool ) ? self::record_of( $name, $tool ) : null;
    }

    public static function access_from( $registry, string $name ): ?array {
        if ( $registry instanceof self ) {
            return $registry->get_tool_access( $name );
        }
        $tool = $registry->get_tool( $name );
        return is_object( $tool ) ? self::access_of( $tool ) : null;
    }

    public function get_tool_access( string $name ): ?array {
        if ( ! $this->has_tool( $name ) ) {
            $own = $this->get_tool( $name );
            return is_object( $own ) ? self::access_of( $own ) : null;
        }
        if ( ! isset( $this->tools[ $name ] ) && $this->catalogue ) {
            return self::indexed_access( $this->catalogue->find( $name )[1] ) ?? self::access_of( $this->built( $name ) );
        }
        $tool = $this->tools[ $name ];
        return self::indexed_access( is_string( $tool ) ? Tool_Index::record( $tool ) : null ) ?? self::access_of( $this->built( $name ) );
    }

    private static function indexed_access( ?array $record ): ?array {
        if ( null === $record || null === $record['capability'] || null === $record['requires'] ) {
            return null;
        }
        return array(
            'capability' => $record['capability'],
            'requires'   => $record['requires'],
        );
    }

    private static function access_of( object $tool ): array {
        return array(
            'capability' => method_exists( $tool, 'get_required_capability' ) ? $tool->get_required_capability() : '',
            'requires'   => method_exists( $tool, 'get_required_tools' ) ? (array) $tool->get_required_tools() : array(),
        );
    }

    public function has_tool( string $name ): bool {
        $this->ensure_loaded();
        if ( isset( $this->tools[ $name ] ) ) {
            return true;
        }
        if ( $this->catalogue ) {
            $row = $this->catalogue->find( $name );
            return null !== $row && $this->listed( $row[0] );
        }
        if ( ! $this->could_carry( $name ) ) {
            return false;
        }
        foreach ( $this->lazy_classes as $key => $class ) {
            if ( null === Tool_Index::name( $class ) && ! self::may_be_named( $class, $name ) ) {
                continue;
            }
            if ( $this->name( $key, $class ) === $name ) {
                return true;
            }
        }
        return false;
    }

    private function could_carry( string $name ): bool {
        foreach ( $this->lazy_classes as $class ) {
            $indexed = Tool_Index::name( $class );
            if ( null === $indexed ? self::may_be_named( $class, $name ) : $indexed === $name ) {
                return true;
            }
        }
        return false;
    }

    private function name( $key, string $class ): string {
        $name = Tool_Index::name( $class );
        if ( null === $name ) {
            return (string) $this->materialize( $key, $class )->get_name();
        }
        if ( ! isset( $this->tools[ $name ] ) ) {
            $this->tools[ $name ] = $class;
        }
        unset( $this->lazy_classes[ $key ] );
        return $name;
    }

    private static function may_be_named( string $class, string $name ): bool {
        if ( isset( self::NAMED_OTHERWISE[ $class ] ) ) {
            return self::NAMED_OTHERWISE[ $class ] === $name;
        }
        $short = \Easy_MCP_AI\Autoloader::lower( substr( $class, (int) strrpos( '\\' . $class, '\\' ) ) );
        return $name === $short || substr( $name, -strlen( $short ) - 1 ) === '_' . $short;
    }

    private function materialize( $key, string $class ): Base_Tool {
        $instance                             = new $class();
        $this->tools[ $instance->get_name() ] = $instance;
        unset( $this->lazy_classes[ $key ] );
        return $instance;
    }

    public function get_all_definitions() {
        $this->name_all();
        $definitions = array();
        foreach ( array_keys( $this->tools ) as $name ) {
            $definitions[] = $this->definition( $name );
        }
        return $definitions;
    }

    public function get_all_tool_names() {
        $this->name_all();
        return array_keys( $this->tools );
    }

    public function get_tools_by_category() {
        $this->name_all();
        $categorized = array();
        foreach ( array_keys( $this->tools ) as $name ) {
            $tool                       = $this->tools[ $name ];
            $record                     = is_string( $tool ) ? Tool_Index::record( $tool ) : null;
            $category                   = null === $record ? $this->built( $name )->get_category() : $record['category'];
            $categorized[ $category ][] = $this->definition( $name );
        }
        return $categorized;
    }

    private function definition( string $name ): array {
        $tool       = $this->tools[ $name ];
        $definition = is_string( $tool ) ? Tool_Index::definition( $tool ) : null;
        return null === $definition ? $this->built( $name )->get_definition() : $definition;
    }

    private function name_all() {
        $this->ensure_loaded();
        if ( $this->catalogue ) {
            foreach ( $this->catalogue->rows( false ) as $row ) {
                $name = $row[1]['name'];
                if ( ! isset( $this->tools[ $name ] ) && $this->listed( $row[0] ) ) {
                    $this->tools[ $name ] = $this->instances[ $name ] ?? $row[0];
                }
            }
            $this->instances = array();
            $this->catalogue = null;
        }
        foreach ( $this->lazy_classes as $key => $class ) {
            $this->name( $key, $class );
        }
    }

    public function auto_discover( bool $quiet = false, ?array $dirs = null ): void {
        $tool_classes = require __DIR__ . '/catalogue.php';
        $dirs_given = null !== $dirs;
        $dirs       = null === $dirs ? Tool_Directories::enabled() : $dirs;
        foreach ( $tool_classes as $class ) {
            if ( self::is_withheld( $class ) ) {
                continue;
            }
            $dir = Tool_Directories::of( $class );
            if ( null === $dir ) {
                if ( ! $quiet && ! self::is_plugin_class( $class ) ) {
                    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                    error_log( 'Easy MCP AI: Tool class not found, skipping: ' . $class );
                }
                continue;
            }
            if ( ! in_array( $dir, $dirs, true ) ) {
                continue;
            }
            if ( ! $dirs_given && Tool_Directories::is_prerequisite_gated( $class ) ) {
                continue;
            }
            $this->lazy_classes[] = $class;
        }

        $this->register_privileged_tools();
    }

    private const PLUGIN_NAMESPACES = array(
        'Easy_MCP_AI\\Tools\\WooCommerce\\',
        'Easy_MCP_AI\\Tools\\ACF\\',
        'Easy_MCP_AI\\Tools\\Events_Calendar\\',
        'Easy_MCP_AI\\Tools\\Redirection\\',
        'Easy_MCP_AI\\Tools\\Eps_301_Redirects\\',
        'Easy_MCP_AI\\Tools\\Site_Kit\\',
        'Easy_MCP_AI\\Tools\\Divi\\',
        'Easy_MCP_AI\\Tools\\Contact_Form_7\\',
        'Easy_MCP_AI\\Tools\\Smart_Slider\\',
        'Easy_MCP_AI\\Tools\\Slider_Revolution\\',
        'Easy_MCP_AI\\Tools\\WPForms\\',
        'Easy_MCP_AI\\Tools\\RafflePress\\',
        'Easy_MCP_AI\\Tools\\Link_Whisper\\',
        'Easy_MCP_AI\\Tools\\Fluentform\\',
        'Easy_MCP_AI\\Tools\\Forminator\\',
        'Easy_MCP_AI\\Tools\\Avada_Forms\\',
        'Easy_MCP_AI\\Tools\\Lifterlms\\',
        'Easy_MCP_AI\\Tools\\Loco_Translate\\',
        'Easy_MCP_AI\\Tools\\TranslatePress\\',
        'Easy_MCP_AI\\Tools\\Polylang\\',
        'Easy_MCP_AI\\Tools\\WP_Job_Manager\\',
        'Easy_MCP_AI\\Tools\\Givewp\\',
        'Easy_MCP_AI\\Tools\\Mailster\\',
        'Easy_MCP_AI\\Tools\\Custom_Post_Type_UI\\',
        'Easy_MCP_AI\\Tools\\WP_Mail_SMTP\\',
        'Easy_MCP_AI\\Tools\\Wordfence\\',
        'Easy_MCP_AI\\Tools\\SG_Security\\',
        'Easy_MCP_AI\\Tools\\Sucuri\\',
        'Easy_MCP_AI\\Tools\\SiteGuard\\',
        'Easy_MCP_AI\\Tools\\Akismet\\',
        'Easy_MCP_AI\\Tools\\LiteSpeed_Cache\\',
        'Easy_MCP_AI\\Tools\\W3_Total_Cache\\',
        'Easy_MCP_AI\\Tools\\WP_Mail_Logging\\',
        'Easy_MCP_AI\\Tools\\WP_Activity_Log\\',
        'Easy_MCP_AI\\Tools\\Estatik\\',
        'Easy_MCP_AI\\Tools\\Tablepress\\',
        'Easy_MCP_AI\\Tools\\Newsletter\\',
        'Easy_MCP_AI\\Tools\\UpdraftPlus\\',
        'Easy_MCP_AI\\Tools\\Wpvivid\\',
        'Easy_MCP_AI\\Tools\\Pods\\',
        'Easy_MCP_AI\\Tools\\Ase\\',
        'Easy_MCP_AI\\Tools\\BuddyPress\\',
        'Easy_MCP_AI\\Tools\\SEO\\',
        'Easy_MCP_AI\\Tools\\GSC\\',
        'Easy_MCP_AI\\Tools\\GA\\',
        'Easy_MCP_AI\\Tools\\DFS\\',
        'Easy_MCP_AI\\Tools\\Semrush\\',
        'Easy_MCP_AI\\Tools\\Ahrefs\\',
        'Easy_MCP_AI\\Tools\\SeRanking\\',
    );

    private static function is_withheld( string $class ): bool {
        return 'Easy_MCP_AI\\Tools\\Feedback\\Send_Feedback' === $class && class_exists( '\\Easy_MCP_AI\\Config' ) && \Easy_MCP_AI\Config::is_white_labelled();
    }

    private static function is_plugin_class( string $class ): bool {
        foreach ( self::PLUGIN_NAMESPACES as $ns ) {
            if ( strncmp( $class, $ns, strlen( $ns ) ) === 0 ) {
                return true;
            }
        }
        return false;
    }

    private function register_privileged_tools(): void {
        if ( ! class_exists( '\\Easy_MCP_AI\\Privileged\\Privileged_Groups' ) ) {
            return;
        }
        foreach ( \Easy_MCP_AI\Privileged\Privileged_Groups::tool_classes() as $class ) {
            try {
                if ( ! class_exists( $class ) || ! is_subclass_of( $class, Privileged_Tool::class ) ) {
                    continue;
                }
                $this->register( new $class() );
            } catch ( \Throwable $e ) {
                continue;
            }
        }
    }
}
