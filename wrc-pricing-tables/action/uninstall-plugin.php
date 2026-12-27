<?php
/**
 * Class WRCPT_Deactivation
 *
 * This class handles the uninstallation process of the WRC Pricing Tables plugin.
 * It is responsible for cleaning up plugin options and data from the database
 * when the plugin is uninstalled. The class ensures that data removal is performed
 * only if explicitly allowed by the user in the plugin settings.
 *
 * Note: This class is used exclusively during plugin uninstallation (not deactivation).
 * 
 * @package WRC Pricing Tables v2.8.1 - 28 December, 2026
 * @link https://www.realwebcare.com/
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

if (!class_exists('WRCPT_Deactivation')) {
    class WRCPT_Deactivation
    {
        private static $instance;

        public function __construct()
        {
            add_action('wrcpt_plugin_deactivation_check', array($this, 'wrcpt_plugin_deactivate_options'));

            register_uninstall_hook(WRCPT_AUF, array(__CLASS__, 'wrcpt_plugin_deactivate'));
        }

        /**
         * Public static method to retrieve the singleton instance.
         */
        public static function get_instances()
        {
            if (self::$instance) {
                return self::$instance;
            }

            self::$instance = new self();

            return self::$instance;
        }

        /**
         * Removes all stored plugin-related options upon deactivation, including
         * pricing tables, features, options, and associated package data.
         * 
         * @return void
         */
        public function wrcpt_plugin_deactivate_options()
        {
            $package_table = get_option('wrcpt_packageTables');

            if (isset($package_table) && $package_table != '') {
                $pricing_tables = explode(', ', $package_table);

                foreach ($pricing_tables as $list) {
                    $table_key = wrcpt_table_option_key((string) $list);
                    if ($table_key === '') {
                        continue;
                    }
                    $package_lists = get_option($table_key);

                    if (isset($package_lists)) {
                        if ($package_lists) {
                            $table_packages = explode(', ', $package_lists);
                            foreach ($table_packages as $package) {
                                delete_option($package);
                            }
                        }
                        delete_option($table_key);
                    }

                    $package_features = get_option($table_key . '_feature');
                    $package_options  = get_option($table_key . '_option');

                    if (isset($package_features)) {
                        delete_option($table_key . '_feature');
                    }
                    if (isset($package_options)) {
                        delete_option($table_key . '_option');
                    }
                }
            }

            global $wpdb;
            $like_pkg = $wpdb->esc_like('wrcpt_packageOptions') . '%';
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $like_pkg));

            delete_option('wrcpt_packageTables');
            delete_option('wrcpt_packageCount');
            delete_option('wrcpt_packageIDs');
            delete_option('wrcpt_IDsCount');
            delete_option('wrcpt_db_version');
            delete_option('wrcpt_legacy_cleaned');
            delete_option('external_updates-wrc-pricing-tables');

            delete_option('wrcpt_activation_time');
            delete_option('wrcpt_spare_me');

            $plugin_slugs = array(
                't4b-news-ticker',
                'wrc-pricing-tables',
                'rwc-team-members',
                'responsive-portfolio-image-gallery',
                'awesome-responsive-photo-gallery',
            );
            foreach ($plugin_slugs as $slug) {
                delete_transient('wrcpt_plugin_data_' . sanitize_key($slug));
            }
        }

        /**
         * Unregistering plugin deactivation hooks
         * @return void
         */
        public static function wrcpt_plugin_deactivate(): void
        {
            self::get_instances()->wrcpt_plugin_deactivate_options();
        }

    }
}

WRCPT_Deactivation::get_instances();
