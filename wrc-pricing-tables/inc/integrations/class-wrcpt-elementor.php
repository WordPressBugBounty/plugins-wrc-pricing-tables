<?php
/**
 * Elementor Integration Loader for WRC Pricing Tables.
 *
 * Registers the WRC Pricing Table widget only when Elementor is active.
 *
 * @package WRC Pricing Tables
 * @link    https://www.realwebcare.com/
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

if (!class_exists('WRCPT_Elementor')) {
	class WRCPT_Elementor {

		/**
		 * Singleton instance.
		 *
		 * @var self|null
		 */
		private static ?self $instance = null;

		/**
		 * Constructor.
		 */
		public function __construct() {
			add_action('plugins_loaded', array($this, 'init'), 20);
			if (did_action('elementor/loaded')) {
				add_action('elementor/widgets/register', array($this, 'register_widget'));
			}
		}

		/**
		 * Retrieve singleton instance.
		 *
		 * @return self
		 */
		public static function get_instances(): self {
			if (self::$instance instanceof self) {
				return self::$instance;
			}

			self::$instance = new self();

			return self::$instance;
		}

		/**
		 * Hook widget registration once Elementor has loaded.
		 *
		 * @return void
		 */
		public function init(): void {
			if (!did_action('elementor/loaded')) {
				return;
			}

			if (!has_action('elementor/widgets/register', array($this, 'register_widget'))) {
				add_action('elementor/widgets/register', array($this, 'register_widget'));
			}
		}

		/**
		 * Register the WRC Pricing Table widget with Elementor.
		 *
		 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
		 * @return void
		 */
		public function register_widget($widgets_manager): void {
			if (!class_exists('\Elementor\Widget_Base')) {
				return;
			}

			require_once WRCPT_PLUGIN_PATH . 'inc/integrations/class-wrcpt-elementor-widget.php';

			if (class_exists('WRCPT_Elementor_Widget')) {
				$widgets_manager->register(new WRCPT_Elementor_Widget());
			}
		}
	}
}

WRCPT_Elementor::get_instances();
