<?php
/**
 * Class WRCPT_Enqueue
 *
 * Pricing Table Admin CSS & JS Enqueue
 * Pricing Table Front End CSS & JS Enqueue
 *
 * @param string $plugin The execution key for the WRC Pricing Tables plugin.
 *
 * @package WRC Pricing Tables v2.8.1 - 28 December, 2026
 * @link https://www.realwebcare.com/
 */
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

if (!class_exists('WRCPT_Enqueue')) {
    class WRCPT_Enqueue
    {
        private static $instance;
        private $wrcpt_options;

        public function __construct()
        {
            // Register frontend assets early so Block API v3 and Elementor always find handles.
            add_action('init', array($this, 'wrcpt_pricing_table_enqueue'), 5);

            // Hook to enqueue styles for the admin.
            add_action('admin_enqueue_scripts', array($this, 'wrcpt_enqueue_scripts_admin'));

            // Hook to enqueue styles for the plugin.
            add_action('wp_enqueue_scripts', array($this, 'wrcpt_pricing_table_enqueue'));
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
         * Enqueue admin js and css files
         * 
         * @return void
         */
        public function wrcpt_enqueue_scripts_admin($hook)
        {
            // Apply the masked SVG menu icon globally so it inherits currentColor without load flash.
            $menu_icon_svg = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3E%3Cdefs%3E%3Cmask id='wrcpt-m'%3E%3Crect width='20' height='20' fill='white'/%3E%3Crect x='4.6' y='6' width='1.9' height='8' rx='0.4' fill='black'/%3E%3Crect x='4.6' y='6' width='5.6' height='4.9' rx='2.2' fill='black'/%3E%3Crect x='6.5' y='7.55' width='1.9' height='1.8' rx='0.9' fill='white'/%3E%3Crect x='10.9' y='6' width='4.8' height='1.85' rx='0.5' fill='black'/%3E%3Crect x='12.35' y='6' width='1.9' height='8' rx='0.5' fill='black'/%3E%3C/mask%3E%3C/defs%3E%3Ccircle cx='10' cy='10' r='9' fill='black' mask='url(%23wrcpt-m)'/%3E%3C/svg%3E";
            $menu_icon_css = '#adminmenu .toplevel_page_wrcpt-menu .wp-menu-image{display:flex;align-items:center;justify-content:center;}'
                . '#adminmenu .toplevel_page_wrcpt-menu .wp-menu-image::before{content:"";display:inline-block;width:20px;height:20px;padding:0;background-color:currentColor;-webkit-mask:url("' . $menu_icon_svg . '") no-repeat center/20px 20px;mask:url("' . $menu_icon_svg . '") no-repeat center/20px 20px;}';
            wp_add_inline_style('admin-menu', $menu_icon_css);

            if (strpos($hook, 'wrcpt-') === false) {
                return;
            }

            wp_enqueue_script('wrcptjs', WRCPT_PLUGIN_URL . 'assets/js/wrcpt-admin.js', array('jquery'), WRCPT_PLUGIN_VERSION, ['in_footer' => true]);
            wp_enqueue_script('jquery-ui-sortable');
            wp_enqueue_script('jquery-ui-accordion');
            wp_enqueue_script('wp-color-picker');
            wp_enqueue_script('thickbox');

            $nonce = wp_create_nonce('wrcpt_ajax_action_nonce');

            wp_localize_script('wrcptjs', 'wrcptajax', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => $nonce,
                'creating_message' => __('Table is being created. Please wait...', 'wrc-pricing-tables'),
                'success_message' => __('Pricing table created successfully! Would you like to stay on Templates to create another table, or go to the Pricing Tables list?', 'wrc-pricing-tables'),
                'created_title' => __('Pricing Table Created', 'wrc-pricing-tables'),
                'stay_here' => __('Stay Here', 'wrc-pricing-tables'),
                'go_to_list' => __('Go to Pricing Tables', 'wrc-pricing-tables'),
                'close_label' => __('Close', 'wrc-pricing-tables'),
                'preview_title' => __('Preview', 'wrc-pricing-tables'),
                'menu_edit_columns' => __('Edit Columns', 'wrc-pricing-tables'),
                'menu_edit_features' => __('Edit Features', 'wrc-pricing-tables'),
                'menu_add_features' => __('Add Features', 'wrc-pricing-tables'),
                'menu_preview' => __('Preview', 'wrc-pricing-tables'),
                'menu_delete' => __('Delete', 'wrc-pricing-tables'),
                'status_active' => __('Active', 'wrc-pricing-tables'),
                'status_inactive' => __('Inactive', 'wrc-pricing-tables'),
                'toggle_error' => __('Could not update table visibility. Please try again.', 'wrc-pricing-tables'),
                'toast_activated' => __('Table activated', 'wrc-pricing-tables'),
                'toast_deactivated' => __('Table deactivated', 'wrc-pricing-tables'),
                'toast_copied' => __('Shortcode copied!', 'wrc-pricing-tables'),
                'bulk_delete_title' => __('Delete Selected Pricing Tables', 'wrc-pricing-tables'),
                'bulk_delete_btn' => __('Delete Selected', 'wrc-pricing-tables'),
                'bulk_deleting_msg' => __('Deleting selected pricing tables. Please wait...', 'wrc-pricing-tables'),
                'template_url' => admin_url('admin.php?page=wrcpt-template'),
                'help_url' => admin_url('admin.php?page=wrcpt-help'),
                'support_url' => 'https://wordpress.org/support/plugin/wrc-pricing-tables/',
                'switch_template' => __('Template is being switched. Please wait...', 'wrc-pricing-tables'),
                'success_switch' => __('Template Switched Successfully! Reloading...', 'wrc-pricing-tables'),
                'columns_message' => __('Columns are being loaded. Please wait...', 'wrc-pricing-tables'),
                'columns_success' => __('Columns loaded successfully! Redirecting...', 'wrc-pricing-tables'),
                'features_message' => __('Features are being loaded. Please wait...', 'wrc-pricing-tables'),
                'features_success' => __('Features loaded successfully! Redirecting...', 'wrc-pricing-tables'),
                'preview_message' => __('Preview are being loaded. Please wait...', 'wrc-pricing-tables'),
                'preview_success' => __('Preview loaded successfully! Redirecting...', 'wrc-pricing-tables'),
                'updating_table' => __('Update is being processed. Please wait...', 'wrc-pricing-tables'),
                'update_success' => __('Update completed successfully!', 'wrc-pricing-tables'),
                'deleting_message' => __('Deleting the table. Please wait...', 'wrc-pricing-tables'),
                'deleting_success' => __('Table deleted successfully! Reloading...', 'wrc-pricing-tables'),
                'regen_message' => __('Regenerating all the shortcodes. Please wait...', 'wrc-pricing-tables'),
                'regen_success' => __('Shortcodes regenerated successfully! Reloading...', 'wrc-pricing-tables'),
                'opt_message' => __('Optimizing your pricing tables. Please wait...', 'wrc-pricing-tables'),
                'opt_success' => __('All pricing tables optimized successfully! Reloading...', 'wrc-pricing-tables'),
                'legacy_cleanup_title' => __('Clean Up Legacy Pre-2.8.1 Options?', 'wrc-pricing-tables'),
                'legacy_cleanup_msg' => __('This will permanently remove the old unprefixed database keys left over from pre-2.8.1 versions. Your current migrated pricing tables will continue working normally, but rolling back to v2.8.0 or older will no longer be possible after cleanup.', 'wrc-pricing-tables'),
                'legacy_cleanup_btn' => __('Yes, Clean Up Legacy Data', 'wrc-pricing-tables'),
                'legacy_cleanup_loading' => __('Cleaning up legacy options. Please wait...', 'wrc-pricing-tables'),
                'legacy_cleanup_success' => __('Legacy pre-2.8.1 options have been cleaned up successfully.', 'wrc-pricing-tables'),
                'error_message' => __('An error occurred. Please try again.', 'wrc-pricing-tables'),
                'main_menu_url' => admin_url('admin.php?page=wrcpt-menu'), // Add the main menu URL,
            ));

            wp_enqueue_style('wp-color-picker');
            wp_enqueue_style('thickbox');
            wp_enqueue_style('wrcptfront', WRCPT_PLUGIN_URL . 'assets/css/wrcpt-front.css', [], WRCPT_PLUGIN_VERSION);
            wp_enqueue_style('wrcptFonts', 'https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@400;700&family=Droid+Sans:wght@400;700&display=swap', [], WRCPT_PLUGIN_VERSION);
            wp_enqueue_style('wrcptadmin', WRCPT_PLUGIN_URL . 'assets/css/wrcpt-admin.css', [], WRCPT_PLUGIN_VERSION);
            wp_enqueue_style('jquery-ui-style', WRCPT_PLUGIN_URL . 'assets/css/jquery-accordion.css', [], '1.10.4');
        }

        /**
         * Register front css and font files (enqueued conditionally on render)
         * 
         * @return void
         */
        public function wrcpt_pricing_table_enqueue()
        {
            if (!wp_style_is('wrcptfront', 'registered')) {
                wp_register_style('wrcptfront', WRCPT_PLUGIN_URL . 'assets/css/wrcpt-front.css', array(), WRCPT_PLUGIN_VERSION);
            }
            if (!wp_style_is('wrcptFonts', 'registered')) {
                wp_register_style('wrcptFonts', 'https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@400;700&family=Droid+Sans:wght@400;700&display=swap', array(), WRCPT_PLUGIN_VERSION);
            }
        }
    }
}

WRCPT_Enqueue::get_instances();