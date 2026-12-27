<?php
/**
 * Class WRCPT_Plugin_Checker
 *
 * Key functionalities:
 * - Fetches plugin data from the WordPress.org API with transient caching for improved performance.
 * - Checks plugin installation and activation status.
 * - Verifies plugin compatibility with the current WordPress version.
 * - Generates installation, activation, or status buttons for plugins.
 * - Creates HTML markup for star ratings based on plugin ratings.
 * - Normalizes plugin slugs to ensure accurate file path resolution.
 *
 * @package WRC Pricing Tables v2.8.1 - 28 December, 2026
 * @link https://www.realwebcare.com/
 */
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

if (!class_exists('WRCPT_Plugin_Checker')) {
    class WRCPT_Plugin_Checker
    {

        private static $instance;

        public function __construct()
        {
        }

        public static function get_instances()
        {
            if (self::$instance) {
                return self::$instance;
            }

            self::$instance = new self();

            return self::$instance;
        }

        /**
         * Check if plugin main file is not named as slug.
         *
         * The function normalizes slugs for specific plugins.
         * This ensures the main file names are correctly inferred for those plugins.
         *
         * @param string $slug Plugin directory slug.
         * @return string Main PHP file basename (without .php).
         */
        public function wrcpt_check_plugin_slug($slug)
        {
            if ($slug === 't4b-news-ticker') {
                $plugin_file = 'news-ticker';
            } elseif ($slug === 'responsive-portfolio-image-gallery') {
                $plugin_file = 'responsive-gallery';
            } elseif ($slug === 'awesome-responsive-photo-gallery') {
                $plugin_file = 'awesome-gallery';
            } else {
                $plugin_file = $slug;
            }
            return $plugin_file;
        }

        /**
         * Checks the status of a plugin.
         *
         * @param string $slug The plugin slug.
         * @return int 2 if active, 1 if installed but inactive, 0 if not installed.
         */
        public function wrcpt_check_plugin_status($slug)
        {
            $plugin_file = $this->wrcpt_check_plugin_slug($slug);

            if (!function_exists('is_plugin_active')) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }

            if (file_exists(WP_PLUGIN_DIR . '/' . $slug . '/' . $plugin_file . '.php')) {
                if (is_plugin_active($slug . '/' . $plugin_file . '.php')) {
                    return 2;
                }
                return 1;
            }

            return 0;
        }

        /**
         * Fetch plugin data with transient caching.
         *
         * @param string $slug The slug of the plugin to fetch data for.
         * @return array|WP_Error Plugin data array, or WP_Error on failure.
         */
        public function wrcpt_fetch_plugin_data_with_cache($slug)
        {
            $transient_key = 'wrcpt_plugin_data_' . sanitize_key($slug);
            $cached_data = get_transient($transient_key);

            if ($cached_data) {
                return $cached_data;
            }

            $args = array(
                'slug'   => sanitize_text_field($slug),
                'fields' => array(
                    'sections'    => false,
                    'reviews'     => false,
                    'versions'    => false,
                    'tags'        => false,
                    'screenshots' => false,
                ),
            );

            $api_url = add_query_arg(
                array(
                    'action'  => 'plugin_information',
                    'request' => $args,
                ),
                esc_url_raw('https://api.wordpress.org/plugins/info/1.2/')
            );

            $response = wp_remote_get($api_url);

            if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
                return new WP_Error('api_fetch_error', __('Failed to fetch plugin data.', 'wrc-pricing-tables'));
            }

            $plugin_data = json_decode(wp_remote_retrieve_body($response), true);

            if (!empty($plugin_data) && is_array($plugin_data)) {
                set_transient($transient_key, $plugin_data, 900);
            }

            return $plugin_data;
        }

        /**
         * Check plugin compatibility with the current WordPress version.
         *
         * @param string|null $data The tested version of WordPress for the plugin.
         * @return array Compatibility text and CSS class.
         */
        public function wrcpt_plugin_compatibility_check($data)
        {
            if (is_string($data) && $data !== '') {
                $is_compatible = version_compare(get_bloginfo('version'), $data, '<=');
                if ($is_compatible) {
                    $compatible_text  = __('Compatible with your version of WordPress', 'wrc-pricing-tables');
                    $compatible_class = 'compatible';
                } else {
                    $compatible_text  = __('Untested with your version of WordPress', 'wrc-pricing-tables');
                    $compatible_class = 'untested';
                }
            } else {
                $compatible_text  = __('Compatibility information not available', 'wrc-pricing-tables');
                $compatible_class = 'unavailable';
            }

            return array('text' => $compatible_text, 'class' => $compatible_class);
        }

        /**
         * Generate plugin installation or activation button based on state.
         *
         * @param int          $install          0 = not installed, 1 = inactive, 2 = active.
         * @param string|array $pro_plugin_paths Relative path(s) to the Pro plugin main file.
         * @param string       $slug             Plugin slug.
         * @param string       $name             Plugin display name.
         * @return string HTML markup for the action button.
         */
        public function wrcpt_pluign_installation_checker($install, $pro_plugin_paths, $slug, $name)
        {
            $is_installed = false;

            foreach ((array) $pro_plugin_paths as $path) {
                if (!empty($path) && file_exists(WP_PLUGIN_DIR . '/' . $path)) {
                    $is_installed = true;
                    break;
                }
            }

            if ($install === 0 && !$is_installed) {
                $plugin_install_url = wp_nonce_url(
                    self_admin_url('update.php?action=install-plugin&plugin=' . $slug),
                    'install-plugin_' . $slug
                );

                $activation_button = '<a class="install-now button" data-slug="' . esc_attr($slug) . '" href="' . esc_url($plugin_install_url) . '" aria-label="Install ' . esc_attr($name) . ' now" data-name="' . esc_attr($name) . '" role="button">' . esc_html__('Install Now', 'wrc-pricing-tables') . '</a>';
            } elseif ($install === 1 && !$is_installed) {
                $plugin_file = $this->wrcpt_check_plugin_slug($slug);
                $plugin_activate_url = wp_nonce_url(
                    self_admin_url('plugins.php?action=activate&plugin=' . $slug . '/' . $plugin_file . '.php'),
                    'activate-plugin_' . $slug . '/' . $plugin_file . '.php'
                );

                $activation_button = '<a href="' . esc_url($plugin_activate_url) . '" data-name="' . esc_attr($name) . '" data-slug="' . esc_attr($slug) . '" class="button button-primary activate-now" aria-label="' . esc_attr($name) . '" role="button">' . esc_html__('Activate', 'wrc-pricing-tables') . '</a>';
            } else {
                $activation_button = '<button type="button" class="button button-disabled" disabled="disabled">' . esc_html__('Active', 'wrc-pricing-tables') . '</button>';
            }

            return $activation_button;
        }

        /**
         * Generate HTML for star rating display based on a given rating.
         *
         * @param float $rating Rating value (0.0 to 5.0).
         * @return string Star rating HTML markup.
         */
        public function wrcpt_star_rating_calculation($rating)
        {
            $rating = max(0.0, min(5.0, (float) $rating));
            $full_stars = (int) floor($rating);
            $half_star = ($rating - $full_stars >= 0.5) ? 1 : 0;
            $empty_stars = max(0, 5 - ($full_stars + $half_star));
            $star_rating_html = str_repeat('<div class="star star-full" aria-hidden="true"></div>', $full_stars);
            if ($half_star) {
                $star_rating_html .= '<div class="star star-half" aria-hidden="true"></div>';
            }
            $star_rating_html .= str_repeat('<div class="star star-empty" aria-hidden="true"></div>', $empty_stars);

            return $star_rating_html;
        }
    }
}
