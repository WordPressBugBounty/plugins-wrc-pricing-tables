<?php
/**
 * Pricing Table Shortcode Functions
 *
 * This file contains functions to define and handle the [wrc-pricing-table] shortcode
 * for displaying pricing table information on the front-end of the website.
 * The shortcode allows users to customize how the pricing tables are displayed
 * and provides a seamless way to integrate the pricing table's information into posts or pages.
 *
 * @package WRC Pricing Tables v2.8.1 - 28 December, 2026
 * @link https://www.realwebcare.com/
 */
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

if (!class_exists('WRCPT_Shortcode')) {
    class WRCPT_Shortcode
    {
        private static $instance;

        public function __construct()
        {
            // Add the pricing table shortcode
            add_shortcode('wrc-pricing-table', array($this, 'wrcpt_pricing_table_shortcode'));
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
         * Renders the pricing table shortcode output based on the provided table ID,
         * retrieving all necessary options, features, and package configurations.
         * 
         * @param mixed $atts       Shortcode attributes.
         * @param mixed $content    Optional content between shortcode tags.
         * @return bool|string
         */
        public function wrcpt_pricing_table_shortcode($atts, $content = null)
        {
            $atts = shortcode_atts(array(
                'id'       => 1,
                'maxcol'   => '',
                'cwidth'   => '',
                'autocol'  => '',
                'colgap'   => '',
                'ftcap'    => '',
                'capwidth' => '',
                'encol'    => '',
                'colshad'  => '',
                'entips'   => '',
                'enribs'   => '',
                'nltab'    => '',
            ), $atts, 'wrc-pricing-table');

            // Sanitize and validate $id here
            $id = absint($atts['id']);

            $f_value = $f_tips = '';
            $total_feature = $flag = 0;

            $pricing_table_lists = (string) get_option('wrcpt_packageTables', '');
            $pricing_id_lists    = (string) get_option('wrcpt_packageIDs', '');
            $pricing_table_lists = $pricing_table_lists !== '' ? explode(', ', $pricing_table_lists) : array();
            $pricing_id_lists    = $pricing_id_lists !== '' ? explode(', ', $pricing_id_lists) : array();

            // Sanitize and validate $pricing_table_lists and $pricing_id_lists

            $key = array_search((string) $id, $pricing_id_lists, true);
            if ($key !== false && isset($pricing_table_lists[$key])) {
                $flag          = 1;
                $pricing_table = $pricing_table_lists[$key];
            } else {
                $pricing_table = '';
            }
            static $instance_counts = array();

            $base_id = $pricing_table ? sanitize_html_class(strtolower($pricing_table) . '-' . $id) : '';
            if ($base_id !== '') {
                if (!isset($instance_counts[$base_id])) {
                    $instance_counts[$base_id] = 1;
                    $tableID                   = $base_id;
                } else {
                    $instance_counts[$base_id]++;
                    $tableID = $base_id . '-' . $instance_counts[$base_id];
                }
            } else {
                $tableID = '';
            }

            // Sanitize and validate $pricing_table and $tableID

            $table_key       = $pricing_table ? wrcpt_table_option_key($pricing_table) : '';
            $package_feature = $table_key ? get_option($table_key . '_feature') : array();
            $packageCombine  = $table_key ? get_option($table_key . '_option') : array();

            // Apply optional per-instance overrides without mutating saved DB options.
            if ($pricing_table && is_array($packageCombine) && class_exists('WRCPT_Integrations_Helper')) {
                $overrides = WRCPT_Integrations_Helper::sanitize_overrides($atts);
                if (!empty($overrides)) {
                    $packageCombine = array_merge($packageCombine, $overrides);
                }
            }

            // Sanitize and validate $package_feature and $packageCombine

            if (is_array($package_feature)) {
                $total_feature = count($package_feature) / 2;
            }

            $package_lists  = $table_key ? (string) get_option($table_key, '') : '';
            $packageOptions = $package_lists !== '' ? explode(', ', $package_lists) : array();
            $package_count  = count($packageOptions);

            // Sanitize and validate $package_lists and $packageOptions

            require_once(WRCPT_PLUGIN_PATH . 'lib/process-shortcode.php');

            wp_enqueue_style('wrcptfront');
            wp_enqueue_style('wrcptFonts');

            ob_start();

            WRCPT_Process_Shortcode::get_instances()->wrcpt_process_shortcode(
                $pricing_table,
                $tableID,
                $package_feature,
                $packageCombine,
                $total_feature,
                $package_lists,
                $packageOptions,
                $package_count,
                $flag
            );

            return ob_get_clean();
        }
    }
}

WRCPT_Shortcode::get_instances();