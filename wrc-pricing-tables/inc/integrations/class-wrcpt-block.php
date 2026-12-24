<?php
/**
 * Gutenberg Block Loader for WRC Pricing Tables (Block API v3).
 *
 * Registers the zero-build dynamic block and localizes saved tables
 * for the editor sidebar and inline selector placeholder.
 *
 * @package WRC Pricing Tables
 * @link    https://www.realwebcare.com/
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

if (!class_exists('WRCPT_Block')) {
	class WRCPT_Block {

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
			add_action('init', array($this, 'register_block'));
			add_action('enqueue_block_editor_assets', array($this, 'localize_editor_data'));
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
		 * Register the Block API v3 dynamic block from block.json.
		 *
		 * @return void
		 */
		public function register_block(): void {
			if (!function_exists('register_block_type')) {
				return;
			}

			register_block_type(WRCPT_PLUGIN_PATH . 'inc/blocks/wrc-pricing-table');
		}

		/**
		 * Localize saved pricing tables and admin links for the block editor script.
		 *
		 * @return void
		 */
		public function localize_editor_data(): void {
			$handle = function_exists('generate_block_asset_handle')
				? generate_block_asset_handle('wrc-pricing-tables/pricing-table', 'editorScript')
				: 'wrc-pricing-tables-pricing-table-editor-script';

			wp_localize_script(
				$handle,
				'wrcptBlockData',
				array(
					'tables'      => WRCPT_Integrations_Helper::get_tables_for_block(),
					'editUrl'     => admin_url('admin.php?page=wrcpt-menu'),
					'templateUrl' => admin_url('admin.php?page=wrcpt-template'),
				)
			);
		}
	}
}

WRCPT_Block::get_instances();
