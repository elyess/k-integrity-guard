<?php
if (!defined('ABSPATH')) exit;

class KINTGU_Settings {
    const OPTION = 'kintgu_options';       // single array option
    const PAGE   = 'k_integrity_guard_settings';      // settings page slug used by Settings API


    public function __construct()
    {
        add_action('admin_init', [$this, 'register']);
        // Settings UI assets and AJAX.
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('wp_ajax_kintgu_generate_checksum', [$this, 'ajax_generate_checksum']);
        add_action('wp_ajax_kintgu_generate_theme_checksum', [$this, 'ajax_generate_theme_checksum']);
    }

    /** Register Settings, Sections, Fields */
    public function register() {
        register_setting(
            self::PAGE,
            self::OPTION,
            [
                'type'              => 'array',
                'default'           => $this->defaults(),
                'sanitize_callback' => [$this, 'sanitize'],
                'show_in_rest'      => false,
            ]
        );

        // Section: General
        add_settings_section(
            'kintgu_general',
            __('General', 'k-integrity-guard'),
            function () {
                echo '<p>' . esc_html__("Basic configuration for K'Integrity Guard.", 'k-integrity-guard') . '</p>';
                self::section_field('general');
            },
            self::PAGE
        );

        add_settings_field(
            'daily_scan_enabled',
            __('Enable daily scan', 'k-integrity-guard'),
            [$this, 'field_daily_scan_enabled'],
            self::PAGE,
            'kintgu_general'
        );

        // Section: Integrity Targets
        add_settings_section(
            'kintgu_targets',
            __('Check integrity for', 'k-integrity-guard'),
            function () {
                echo '<p>' . esc_html__('Choose what to include in integrity checks.', 'k-integrity-guard') . '</p>';
            },
            self::PAGE
        );

        add_settings_field(
            'targets',
            __('Targets', 'k-integrity-guard'),
            [$this, 'field_targets'],
            self::PAGE,
            'kintgu_targets'
        );

        // Note: Third-party plugins and themes sections are rendered separately in the view template
        // to avoid nested table structure issues with WP_List_Table.
    }

    /** Defaults for the option array */
    private function defaults() {
        return [
            'daily_scan_enabled' => false,
            'targets' => [
                'core'    => true,
                'plugins' => true,
                'themes'  => true,
                'third_party_plugins' => false,
                'third_party_themes'  => false,
            ],
            'third_party' => [
                'ignore' => [],
            ],
            'third_party_themes' => [
                'ignore' => [],
            ],
        ];
    }

    /** Hidden field telling sanitize() which settings form was posted. */
    public static function section_field($section) {
        printf('<input type="hidden" name="%1$s[_section]" value="%2$s" />', esc_attr(self::OPTION), esc_attr($section));
    }

    /**
     * Sanitize and normalize input.
     *
     * The settings page has several forms posting the same option, so only the
     * posted section is overwritten; the rest is kept from the stored value.
     */
    public function sanitize($input) {
        $out = $this->get_options();

        if (!is_array($input)) {
            return $out;
        }

        $section = isset($input['_section']) ? sanitize_key($input['_section']) : 'general';

        if ('third_party' === $section) {
            // Third-party ignore map
            $out['third_party']['ignore'] = [];
            if (!empty($input['third_party']['ignore']) && is_array($input['third_party']['ignore'])) {
                foreach ($input['third_party']['ignore'] as $file => $val) {
                    $file = sanitize_text_field($file);
                    $out['third_party']['ignore'][$file] = !empty($val);
                }
            }
        } elseif ('third_party_themes' === $section) {
            // Third-party themes ignore map
            $out['third_party_themes']['ignore'] = [];
            if (!empty($input['third_party_themes']['ignore']) && is_array($input['third_party_themes']['ignore'])) {
                foreach ($input['third_party_themes']['ignore'] as $stylesheet => $val) {
                    $stylesheet = sanitize_text_field($stylesheet);
                    $out['third_party_themes']['ignore'][$stylesheet] = !empty($val);
                }
            }
        } else {
            // General section. Checkbox: present => true; absent => false
            $out['daily_scan_enabled'] = !empty($input['daily_scan_enabled']);

            $out['targets'] = [];
            foreach (array_keys($this->defaults()['targets']) as $key) {
                $out['targets'][$key] = !empty($input['targets'][$key]);
            }
        }

        return $out;
    }

    /** Render: Enable daily scan */
    public function field_daily_scan_enabled() {
        $opts = $this->get_options();
        printf(
            '<label><input type="checkbox" name="%1$s[daily_scan_enabled]" %2$s /> %3$s</label>',
            esc_attr(self::OPTION),
            checked(!empty($opts['daily_scan_enabled']), true, false),
            esc_html__('Run the integrity scan once per day (via WP-Cron).', 'k-integrity-guard')
        );
    }

    /** Render: Targets (core, plugins, themes) */
    public function field_targets() {
        $opts = $this->get_options();
        $targets = $opts['targets'] ?? [];

        $rows = [
            'core'    => __('WordPress Core', 'k-integrity-guard'),
            'plugins' => __('Plugins', 'k-integrity-guard'),
            'themes'  => __('WordPress.org Themes (snapshot)', 'k-integrity-guard'),
            'third_party_plugins' => __('Third-Party Plugins (snapshot)', 'k-integrity-guard'),
            'third_party_themes'  => __('Third-Party Themes (snapshot)', 'k-integrity-guard'),
        ];

        echo '<fieldset>';
        foreach ($rows as $key => $label) {
            printf(
                '<label style="display:block;margin:4px 0;">
                    <input type="checkbox" name="%1$s[targets][%2$s]" %3$s />
                    %4$s
                 </label>',
                esc_attr(self::OPTION),
                esc_attr($key),
                checked(!empty($targets[$key]), true, false),
                esc_html($label)
            );
        }
        echo '</fieldset>';
    }

    /** Helper: get merged options with defaults */
    public function get_options() {
        $stored = get_option(self::OPTION, []);
        return wp_parse_args(is_array($stored) ? $stored : [], $this->defaults());
    }

    /**
     * Enqueue settings assets only on our settings page.
     *
     * @param string $hook Current admin page hook.
     * @return void
     */
    public function enqueue_assets( $hook ) {
        $is_settings = isset( $_GET['page'] ) && $_GET['page'] === self::PAGE; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( ! $is_settings ) {
            return;
        }

        $plugin_file = dirname( __DIR__ ) . '/k-integrity-guard.php';
        $css_url     = plugins_url( 'assets/css/settings.css', $plugin_file );
        $script_url  = plugins_url( 'assets/js/settings.js', $plugin_file );

        // Enqueue CSS.
        wp_enqueue_style(
            'kintgu-settings',
            $css_url,
            array(),
            K_Integrity_Guard::VERSION
        );

        // Enqueue JavaScript.
        wp_enqueue_script(
            'kintgu-settings',
            $script_url,
            array( 'jquery' ),
            K_Integrity_Guard::VERSION,
            true
        );

        wp_localize_script(
            'kintgu-settings',
            'kintguSettings',
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'kintgu_generate_checksum' ),
                'l10n'    => array(
                    'upToDate' => __( 'Up to date', 'k-integrity-guard' ),
                    'working'  => __( 'Working…', 'k-integrity-guard' ),
                    'error'    => __( 'Failed to generate checksum.', 'k-integrity-guard' ),
                ),
            )
        );
    }

    /**
     * Render the third-party plugins table.
     *
     * Uses WP_List_Table for proper WordPress-compliant table display.
     *
     * @return void
     */
    public function field_third_party_list() {
        if ( ! class_exists( 'KINTGU_Third_Party_Plugins_Table' ) ) {
            require_once dirname( __FILE__ ) . '/class-kintgu-third-party-table.php';
        }

        $opts    = $this->get_options();
        $ignores = isset( $opts['third_party']['ignore'] ) ? $opts['third_party']['ignore'] : array();
        $sources = KINTGU_Utils::detect_plugin_sources();

        $items = array();

        foreach ( $sources as $file => $plugin ) {
            if ( ! empty( $plugin['is_wporg'] ) ) {
                continue;
            }

            $name    = '' !== $plugin['name'] ? $plugin['name'] : $file;
            $version = '' !== $plugin['version'] ? $plugin['version'] : __( 'Unknown', 'k-integrity-guard' );

            $status_text = self::snapshot_status( null !== KINTGU_Utils::read_plugin_checksum_json( $file ), KINTGU_Utils::checksum_is_stale( $file ) );

            $items[] = array(
                'name'    => esc_html( $name ),
                'version' => esc_html( $version ),
                'status'  => sprintf(
                    '<span class="kintgu-status" data-plugin="%1$s">%2$s</span>',
                    esc_attr( $file ),
                    esc_html( $status_text )
                ),
                'ignore'  => sprintf(
                    '<label><input type="checkbox" name="%1$s[third_party][ignore][%2$s]" %3$s /> <span class="screen-reader-text">%4$s</span></label>',
                    esc_attr( self::OPTION ),
                    esc_attr( $file ),
                    checked( ! empty( $ignores[ $file ] ), true, false ),
                    esc_html__( 'Ignore', 'k-integrity-guard' )
                ),
                'action'  => sprintf(
                    '<button type="button" class="button kintgu-generate" data-plugin="%1$s">%2$s</button> <span class="spinner" style="float:none;"></span>',
                    esc_attr( $file ),
                    esc_html__( 'Update Checksum', 'k-integrity-guard' )
                ),
            );
        }

        $table = new KINTGU_Third_Party_Plugins_Table(
            array(
                'items' => $items,
            )
        );
        $table->prepare_items();
        $table->display();
    }

    /**
     * Render the third-party themes table.
     *
     * Uses WP_List_Table for proper WordPress-compliant table display.
     *
     * @return void
     */
    public function field_third_party_themes_list() {
        if ( ! class_exists( 'KINTGU_Third_Party_Themes_Table' ) ) {
            require_once dirname( __FILE__ ) . '/class-kintgu-third-party-table.php';
        }

        $opts    = $this->get_options();
        $ignores = isset( $opts['third_party_themes']['ignore'] ) ? $opts['third_party_themes']['ignore'] : array();
        $sources = KINTGU_Utils::detect_theme_sources();

        $items = array();

        foreach ( $sources as $stylesheet => $theme ) {
            // WordPress.org publishes no theme checksums, so every theme can get a snapshot.
            $name    = '' !== $theme['name'] ? $theme['name'] : $stylesheet;
            $version = '' !== $theme['version'] ? $theme['version'] : __( 'Unknown', 'k-integrity-guard' );

            $status_text = self::snapshot_status( null !== KINTGU_Utils::read_theme_checksum_json( $stylesheet ), KINTGU_Utils::theme_checksum_is_stale( $stylesheet ) );

            $items[] = array(
                'name'    => esc_html( $name ),
                'version' => esc_html( $version ),
                'status'  => sprintf(
                    '<span class="kintgu-theme-status" data-theme="%1$s">%2$s</span>',
                    esc_attr( $stylesheet ),
                    esc_html( $status_text )
                ),
                'ignore'  => sprintf(
                    '<label><input type="checkbox" name="%1$s[third_party_themes][ignore][%2$s]" %3$s /> <span class="screen-reader-text">%4$s</span></label>',
                    esc_attr( self::OPTION ),
                    esc_attr( $stylesheet ),
                    checked( ! empty( $ignores[ $stylesheet ] ), true, false ),
                    esc_html__( 'Ignore', 'k-integrity-guard' )
                ),
                'action'  => sprintf(
                    '<button type="button" class="button kintgu-theme-generate" data-theme="%1$s">%2$s</button> <span class="spinner" style="float:none;"></span>',
                    esc_attr( $stylesheet ),
                    esc_html__( 'Update Checksum', 'k-integrity-guard' )
                ),
            );
        }

        $table = new KINTGU_Third_Party_Themes_Table(
            array(
                'items' => $items,
            )
        );
        $table->prepare_items();
        $table->display();
    }

    /**
     * Label for a snapshot's state in the settings tables.
     *
     * @param bool $exists Whether a snapshot file exists.
     * @param bool $stale  Whether it is missing or made for another version.
     * @return string
     */
    private static function snapshot_status( $exists, $stale ) {
        if ( ! $exists ) {
            return __( 'No snapshot', 'k-integrity-guard' );
        }

        return $stale ? __( 'Outdated', 'k-integrity-guard' ) : __( 'Up to date', 'k-integrity-guard' );
    }

    /** AJAX handler: Generate checksum JSON for a plugin */
    public function ajax_generate_checksum() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Access denied.', 'k-integrity-guard')], 403);
        }
        check_ajax_referer('kintgu_generate_checksum', 'nonce');

        $plugin_file = isset($_POST['plugin_file']) ? sanitize_text_field(wp_unslash($_POST['plugin_file'])) : '';
        if ('' === $plugin_file) {
            wp_send_json_error(['message' => __('Invalid plugin.', 'k-integrity-guard')], 400);
        }

        $result = KINTGU_Utils::generate_plugin_checksum_json($plugin_file);
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()]);
        }

        wp_send_json_success([
            'status' => __('Up to date', 'k-integrity-guard'),
        ]);
    }

    /**
     * AJAX handler: Generate checksum JSON for a theme.
     *
     * @return void
     */
    public function ajax_generate_theme_checksum() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Access denied.', 'k-integrity-guard')], 403);
        }
        check_ajax_referer('kintgu_generate_checksum', 'nonce');

        $stylesheet = isset($_POST['stylesheet']) ? sanitize_text_field(wp_unslash($_POST['stylesheet'])) : '';
        if ('' === $stylesheet) {
            wp_send_json_error(['message' => __('Invalid theme.', 'k-integrity-guard')], 400);
        }

        $result = KINTGU_Utils::generate_theme_checksum_json($stylesheet);
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()]);
        }

        wp_send_json_success([
            'status' => __('Up to date', 'k-integrity-guard'),
        ]);
    }
}
