<?php
/**
 * Plugin Name: PlugTheHole Admin Exact Search
 * Plugin URI: https://plugthehole.com/admin-exact-search/
 * Description: Prioritise exact title matches in WordPress admin searches, while keeping all partial title results visible.
 * Version: 1.2.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: PlugTheHole.com
 * Author URI: https://plugthehole.com
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: plugthehole-admin-exact-search
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

final class PlugTheHole_Admin_Exact_Search_Plugin {
    private const OPTION_KEY = 'plugthehole_admin_exact_search_settings';
    private const SETTINGS_GROUP = 'plugthehole_admin_exact_search_group';
    private const MENU_SLUG = 'plugthehole-admin-exact-search';
    private const ACTIVE_QUERY_VAR = 'plugthehole_admin_exact_search_active';
    private const VERSION = '1.2.0';

    /**
     * @var self|null
     */
    private static $instance = null;

    /**
     * @var array<string,mixed>
     */
    private $settings = array();

    /**
     * @var bool
     */
    private $did_migrate_legacy_settings = false;

    public static function instance(): self {
        if (null === self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public static function activate(): void {
        $instance = self::instance();
        $instance->maybe_migrate_legacy_settings();

        if (false === get_option(self::OPTION_KEY, false)) {
            add_option(self::OPTION_KEY, $instance->get_default_settings());
        }
    }

    public static function deactivate(): void {
        $cleanup = false;
        $flag    = filter_input(INPUT_GET, 'plugthehole_admin_exact_search_cleanup', FILTER_VALIDATE_INT);
        $nonce   = filter_input(INPUT_GET, 'plugthehole_admin_exact_search_cleanup_nonce', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        if (current_user_can('activate_plugins') && 1 === (int) $flag && is_string($nonce) && wp_verify_nonce(sanitize_text_field(wp_unslash($nonce)), 'plugthehole_admin_exact_search_cleanup_action')) {
            $cleanup = true;
        }

        if ($cleanup) {
            // Do not erase the options of a separately installed older plugin.
            delete_option(self::OPTION_KEY);
        }
    }

    private function __construct() {
        $this->maybe_migrate_legacy_settings();
        $this->settings = $this->get_settings();

        add_action('admin_menu', array($this, 'register_settings_page'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('pre_get_posts', array($this, 'prepare_admin_search_query'));
        add_filter('posts_search', array($this, 'filter_posts_search'), 10, 2);
        add_filter('posts_orderby', array($this, 'filter_posts_orderby'), 10, 2);
        add_filter('plugin_action_links_' . plugin_basename(__FILE__), array($this, 'add_plugin_action_links'));
        add_action('admin_notices', array($this, 'render_exact_match_notice'));
    }

    /**
     * @return array<string,mixed>
     */
    private function get_default_settings(): array {
        return array(
            'post_types'          => array('page'),
            'fast_title_only'     => 1,
            'strict_exact_first'  => 1,
            'include_slug'        => 0,
            'include_id'          => 0,
            'prioritise_starts'   => 1,
            'highlight_exact'     => 1,
            'show_exact_notice'   => 1,
        );
    }

    private function maybe_migrate_legacy_settings(): void {
        if ($this->did_migrate_legacy_settings) {
            return;
        }

        // Copy, rather than delete, previous settings. This avoids lost preferences
        // if the former plugin has not yet been removed by the administrator.
        if (false === get_option(self::OPTION_KEY, false)) {
            foreach (array(
                'admin_exact_search_settings',
                'aes_admin_exact_search_settings',
                'pth_admin_exact_search_settings',
            ) as $legacy_key) {
                $legacy_settings = get_option($legacy_key, false);
                if (is_array($legacy_settings) && !empty($legacy_settings)) {
                    add_option(self::OPTION_KEY, $this->sanitize_migrated_settings($legacy_settings));
                    break;
                }
            }
        }

        $this->did_migrate_legacy_settings = true;
    }

    /**
     * Restrict imported settings to this plugin's recognised keys.
     *
     * @param array<string,mixed> $legacy_settings
     * @return array<string,mixed>
     */
    private function sanitize_migrated_settings(array $legacy_settings): array {
        // This runs before init, when custom post types may not yet be registered.
        // Keep safe post type slugs so imported CPT preferences are not lost.
        $defaults = $this->get_default_settings();
        $output   = $defaults;
        $types    = isset($legacy_settings['post_types']) && is_array($legacy_settings['post_types'])
            ? $legacy_settings['post_types']
            : $defaults['post_types'];
        $output['post_types'] = array();

        foreach ($types as $post_type) {
            if (is_string($post_type)) {
                $post_type = sanitize_key($post_type);
                if ('' !== $post_type) {
                    $output['post_types'][] = $post_type;
                }
            }
        }

        $output['post_types'] = array_values(array_unique($output['post_types']));
        if (empty($output['post_types'])) {
            $output['post_types'] = array('page');
        }

        foreach ($defaults as $key => $default) {
            if ('post_types' !== $key) {
                $output[$key] = !empty($legacy_settings[$key]) ? 1 : 0;
            }
        }

        return $output;
    }

    /**
     * @return array<string,mixed>
     */
    private function get_settings(): array {
        $saved = get_option(self::OPTION_KEY, array());
        $saved = is_array($saved) ? $saved : array();

        return wp_parse_args($saved, $this->get_default_settings());
    }

    /**
     * @param array<int,string> $links
     * @return array<int,string>
     */
    public function add_plugin_action_links(array $links): array {
        $url = admin_url('options-general.php?page=' . self::MENU_SLUG);
        array_unshift(
            $links,
            '<a href="' . esc_url($url) . '">' . esc_html__('Settings', 'plugthehole-admin-exact-search') . '</a>'
        );

        return $links;
    }

    public function register_settings_page(): void {
        add_options_page(
            __('PlugTheHole Admin Exact Search', 'plugthehole-admin-exact-search'),
            __('PlugTheHole Admin Exact Search', 'plugthehole-admin-exact-search'),
            'manage_options',
            self::MENU_SLUG,
            array($this, 'render_settings_page')
        );
    }

    public function register_settings(): void {
        register_setting(
            self::SETTINGS_GROUP,
            self::OPTION_KEY,
            array(
                'type'              => 'array',
                'sanitize_callback' => array($this, 'sanitize_settings'),
                'default'           => $this->get_default_settings(),
            )
        );
    }

    /**
     * @param mixed $input
     * @return array<string,mixed>
     */
    public function sanitize_settings($input): array {
        $defaults = $this->get_default_settings();
        $input    = is_array($input) ? $input : array();

        $available_post_types = get_post_types(array('show_ui' => true), 'names');
        $posted_post_types    = isset($input['post_types']) && is_array($input['post_types']) ? $input['post_types'] : array();
        $sanitised_post_types = array();

        foreach ($posted_post_types as $post_type) {
            $post_type = sanitize_key((string) $post_type);
            if (in_array($post_type, $available_post_types, true)) {
                $sanitised_post_types[] = $post_type;
            }
        }

        if (empty($sanitised_post_types)) {
            $sanitised_post_types[] = 'page';
        }

        $output = array(
            'post_types'         => array_values(array_unique($sanitised_post_types)),
            'fast_title_only'    => !empty($input['fast_title_only']) ? 1 : 0,
            'strict_exact_first' => !empty($input['strict_exact_first']) ? 1 : 0,
            'include_slug'       => !empty($input['include_slug']) ? 1 : 0,
            'include_id'         => !empty($input['include_id']) ? 1 : 0,
            'prioritise_starts'  => !empty($input['prioritise_starts']) ? 1 : 0,
            'highlight_exact'    => !empty($input['highlight_exact']) ? 1 : 0,
            'show_exact_notice'  => !empty($input['show_exact_notice']) ? 1 : 0,
        );

        return wp_parse_args($output, $defaults);
    }

    public function enqueue_admin_assets(string $hook_suffix): void {
        $is_plugins_screen  = ('plugins.php' === $hook_suffix);
        $is_settings_screen = ('settings_page_' . self::MENU_SLUG === $hook_suffix);
        $is_search_screen   = $this->is_current_admin_search_screen();

        if (!$is_plugins_screen && !$is_settings_screen && !$is_search_screen) {
            return;
        }

        wp_register_style(
            'plugthehole-admin-exact-search-admin',
            plugins_url('assets/css/plugthehole-admin-exact-search.css', __FILE__),
            array(),
            self::VERSION
        );

        wp_register_script(
            'plugthehole-admin-exact-search-admin',
            plugins_url('assets/js/plugthehole-admin-exact-search.js', __FILE__),
            array(),
            self::VERSION,
            true
        );

        wp_enqueue_style('plugthehole-admin-exact-search-admin');
        wp_enqueue_script('plugthehole-admin-exact-search-admin');

        $payload = array(
            'pluginBasename' => plugin_basename(__FILE__),
            'cleanupNonce'   => wp_create_nonce('plugthehole_admin_exact_search_cleanup_action'),
            'cleanupMessage' => __("Also remove this plugin's saved settings during deactivation?\n\nOK = yes, fully clean up settings.\nCancel = no, just deactivate and keep the settings.", 'plugthehole-admin-exact-search'),
            'highlightExact' => !empty($this->settings['highlight_exact']),
            'searchTerm'      => '',
        );

        if ($is_search_screen) {
            global $wp_query;
            if ($wp_query instanceof WP_Query) {
                $payload['searchTerm'] = $this->get_query_search_term($wp_query);
            }
        }

        wp_add_inline_script(
            'plugthehole-admin-exact-search-admin',
            'window.PlugTheHoleAdminExactSearchData = ' . wp_json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';',
            'before'
        );
    }

    public function prepare_admin_search_query(WP_Query $query): void {
        if (!$this->is_targeted_admin_search($query)) {
            return;
        }

        $query->set(self::ACTIVE_QUERY_VAR, 1);
        $query->set('sentence', true);
    }

    public function filter_posts_search(string $search_sql, WP_Query $query): string {
        if (!$this->is_targeted_plugin_query($query)) {
            return $search_sql;
        }

        $term = $this->get_query_search_term($query);
        if ('' === $term) {
            return $search_sql;
        }

        global $wpdb;

        $include_slug       = !empty($this->settings['include_slug']);
        $include_id         = !empty($this->settings['include_id']) && ctype_digit($term);
        $partial_conditions = $this->build_partial_conditions(
            $term,
            $include_slug,
            $include_id,
            !empty($this->settings['fast_title_only'])
        );

        return ' AND (' . implode(' OR ', $partial_conditions) . ')';
    }

    public function filter_posts_orderby(string $orderby, WP_Query $query): string {
        if (!$this->is_targeted_plugin_query($query)) {
            return $orderby;
        }

        $term = $this->get_query_search_term($query);
        if ('' === $term) {
            return $orderby;
        }

        global $wpdb;

        $include_slug     = !empty($this->settings['include_slug']);
        $include_id       = !empty($this->settings['include_id']) && ctype_digit($term);
        $starts_first     = !empty($this->settings['prioritise_starts']);
        $exact_first      = !empty($this->settings['strict_exact_first']);

        $cases   = array();
        $rank    = 0;
        $slug    = sanitize_title($term);

        $cases[] = 'CASE';

        if ($exact_first) {
            $cases[] = 'WHEN ' . $wpdb->prepare("{$wpdb->posts}.post_title = %s", $term) . ' THEN ' . $rank;
            $rank++;
        }

        if ($include_id) {
            $cases[] = 'WHEN ' . $wpdb->prepare("{$wpdb->posts}.ID = %d", (int) $term) . ' THEN ' . $rank;
            $rank++;
        }

        if ($include_slug && '' !== $slug) {
            $cases[] = 'WHEN ' . $wpdb->prepare("{$wpdb->posts}.post_name = %s", $slug) . ' THEN ' . $rank;
            $rank++;
        }

        if ($starts_first) {
            $cases[] = 'WHEN ' . $wpdb->prepare("{$wpdb->posts}.post_title LIKE %s", $wpdb->esc_like($term) . '%') . ' THEN ' . $rank;
            $rank++;
        }

        $cases[] = 'ELSE ' . $rank;
        $cases[] = 'END';

        return implode(' ', $cases) . ', ' . $wpdb->posts . '.post_title ASC, ' . $wpdb->posts . '.post_date DESC';
    }

    public function render_exact_match_notice(): void {
        if (empty($this->settings['show_exact_notice']) || !$this->is_current_admin_search_screen()) {
            return;
        }

        global $wp_query;
        if (!$wp_query instanceof WP_Query || !$this->is_targeted_plugin_query($wp_query)) {
            return;
        }

        $term = $this->get_query_search_term($wp_query);
        if ('' === $term || empty($wp_query->posts) || !is_array($wp_query->posts)) {
            return;
        }

        $matches = array();

        foreach ($wp_query->posts as $post) {
            if ($post instanceof WP_Post && 0 === strcasecmp($post->post_title, $term)) {
                $matches[] = $post;
            }
        }

        if (empty($matches)) {
            return;
        }

        $label = 1 === count($matches)
            ? __('Exact match found:', 'plugthehole-admin-exact-search')
            : __('Exact matches found:', 'plugthehole-admin-exact-search');

        echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html($label) . '</strong> ';

        $parts = array();
        foreach ($matches as $match) {
            $title = get_the_title($match);
            $link  = get_edit_post_link($match->ID, '');

            if ($link) {
                $parts[] = '<a href="' . esc_url($link) . '">' . esc_html($title) . '</a>';
            } else {
                $parts[] = esc_html($title);
            }
        }

        echo wp_kses_post(implode(', ', $parts));
        echo '</p></div>';
    }

    public function render_settings_page(): void {
        if (!current_user_can('manage_options')) {
            return;
        }

        $this->settings = $this->get_settings();
        $post_types     = get_post_types(array('show_ui' => true), 'objects');
        ?>
        <div class="wrap plugthehole-admin-exact-search-settings">
            <h1><?php echo esc_html__('PlugTheHole Admin Exact Search', 'plugthehole-admin-exact-search'); ?></h1>
            <p><?php echo esc_html__('Find pages, posts, and custom content faster. Exact title matches appear first, followed by other matching results.', 'plugthehole-admin-exact-search'); ?></p>

            <form method="post" action="options.php">
                <?php settings_fields(self::SETTINGS_GROUP); ?>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php echo esc_html__('Enabled post types', 'plugthehole-admin-exact-search'); ?></th>
                        <td>
                            <?php foreach ($post_types as $post_type) : ?>
                                <label class="plugthehole-admin-exact-search-checkbox-row">
                                    <input
                                        type="checkbox"
                                        name="<?php echo esc_attr(self::OPTION_KEY); ?>[post_types][]"
                                        value="<?php echo esc_attr($post_type->name); ?>"
                                        <?php checked(in_array($post_type->name, $this->settings['post_types'], true)); ?>
                                    />
                                    <?php echo esc_html($post_type->labels->singular_name); ?>
                                </label><br />
                            <?php endforeach; ?>
                        </td>
                    </tr>
                    <?php $this->render_checkbox_row('fast_title_only', __('Fast title-only mode', 'plugthehole-admin-exact-search'), __('Search only post titles for selected post types. This is usually the fastest option.', 'plugthehole-admin-exact-search')); ?>
                    <?php $this->render_checkbox_row('strict_exact_first', __('Show exact matches first', 'plugthehole-admin-exact-search'), __('Keep all matching results visible, but always place exact title matches above the broader partial matches.', 'plugthehole-admin-exact-search')); ?>
                    <?php $this->render_checkbox_row('include_slug', __('Include slug search', 'plugthehole-admin-exact-search'), __('Also allow the slug to match during admin searches.', 'plugthehole-admin-exact-search')); ?>
                    <?php $this->render_checkbox_row('include_id', __('Include ID search', 'plugthehole-admin-exact-search'), __('If the search term is numeric, also allow a post ID match.', 'plugthehole-admin-exact-search')); ?>
                    <?php $this->render_checkbox_row('prioritise_starts', __('Prioritise titles that start with the search', 'plugthehole-admin-exact-search'), __('After exact matches, titles that begin with the search term are shown above looser matches.', 'plugthehole-admin-exact-search')); ?>
                    <?php $this->render_checkbox_row('highlight_exact', __('Highlight exact matches in the table', 'plugthehole-admin-exact-search'), __('Add a visible highlight to rows that exactly match the current search term.', 'plugthehole-admin-exact-search')); ?>
                    <?php $this->render_checkbox_row('show_exact_notice', __('Show exact match notice', 'plugthehole-admin-exact-search'), __('Show a small success notice above the results table when an exact match is found.', 'plugthehole-admin-exact-search')); ?>
                </table>

                <?php submit_button(__('Save Changes', 'plugthehole-admin-exact-search')); ?>
            </form>
        </div>
        <?php
    }

    private function render_checkbox_row(string $key, string $label, string $description): void {
        ?>
        <tr>
            <th scope="row"><?php echo esc_html($label); ?></th>
            <td>
                <label>
                    <input
                        type="checkbox"
                        name="<?php echo esc_attr(self::OPTION_KEY); ?>[<?php echo esc_attr($key); ?>]"
                        value="1"
                        <?php checked(!empty($this->settings[$key])); ?>
                    />
                    <?php echo esc_html($description); ?>
                </label>
            </td>
        </tr>
        <?php
    }

    /**
     * @return array<int,string>
     */
    private function build_exact_conditions(string $term, bool $include_slug, bool $include_id): array {
        global $wpdb;

        $conditions = array();
        $conditions[] = $wpdb->prepare("{$wpdb->posts}.post_title = %s", $term);

        if ($include_slug) {
            $slug = sanitize_title($term);
            if ('' !== $slug) {
                $conditions[] = $wpdb->prepare("{$wpdb->posts}.post_name = %s", $slug);
            }
        }

        if ($include_id) {
            $conditions[] = $wpdb->prepare("{$wpdb->posts}.ID = %d", (int) $term);
        }

        return $conditions;
    }

    /**
     * @return array<int,string>
     */
    private function build_partial_conditions(string $term, bool $include_slug, bool $include_id, bool $title_only): array {
        global $wpdb;

        $conditions = array();
        $like_term = '%' . $wpdb->esc_like($term) . '%';
        $conditions[] = $wpdb->prepare("{$wpdb->posts}.post_title LIKE %s", $like_term);

        if (!$title_only) {
            $conditions[] = $wpdb->prepare("{$wpdb->posts}.post_excerpt LIKE %s", $like_term);
            $conditions[] = $wpdb->prepare("{$wpdb->posts}.post_content LIKE %s", $like_term);
        }

        if ($include_slug) {
            $slug = sanitize_title($term);
            if ('' !== $slug) {
                $conditions[] = $wpdb->prepare("{$wpdb->posts}.post_name LIKE %s", '%' . $wpdb->esc_like($slug) . '%');
            }
        }

        if ($include_id) {
            $conditions[] = $wpdb->prepare("{$wpdb->posts}.ID = %d", (int) $term);
        }

        return $conditions;
    }

    private function is_current_admin_search_screen(): bool {
        if (!is_admin()) {
            return false;
        }

        global $pagenow;
        if ('edit.php' !== $pagenow) {
            return false;
        }

        $screen = get_current_screen();
        return $screen instanceof WP_Screen;
    }

    private function is_targeted_admin_search(WP_Query $query): bool {
        if (!is_admin() || !$query->is_main_query() || !$query->is_search()) {
            return false;
        }

        global $pagenow;
        if ('edit.php' !== $pagenow) {
            return false;
        }

        $term = $this->get_query_search_term($query);
        if ('' === $term) {
            return false;
        }

        $post_type = $query->get('post_type');
        if (is_array($post_type)) {
            return false;
        }

        $post_type = is_string($post_type) && '' !== $post_type ? $post_type : 'post';

        return in_array($post_type, $this->settings['post_types'], true);
    }

    private function is_targeted_plugin_query(WP_Query $query): bool {
        return is_admin() && (bool) $query->get(self::ACTIVE_QUERY_VAR);
    }

    private function get_query_search_term(WP_Query $query): string {
        $term = $query->get('s');
        $term = is_scalar($term) ? (string) $term : '';

        return trim(sanitize_text_field($term));
    }
}

register_activation_hook(__FILE__, array('PlugTheHole_Admin_Exact_Search_Plugin', 'activate'));
register_deactivation_hook(__FILE__, array('PlugTheHole_Admin_Exact_Search_Plugin', 'deactivate'));
PlugTheHole_Admin_Exact_Search_Plugin::instance();
