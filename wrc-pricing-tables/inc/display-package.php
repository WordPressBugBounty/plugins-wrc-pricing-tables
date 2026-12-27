<?php
/**
 * Generating preview of the pricing table in WP admin panel
 * to get an idea about how the table will look at front-end
 * 
 * @package WRC Pricing Tables v2.8.1 - 28 December, 2026
 * @link https://www.realwebcare.com/
 */
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

if (!class_exists('WRCPT_Preview')) {
	class WRCPT_Preview
	{
		private static $instance;

		public function __construct()
		{
			add_action('wp_ajax_wrcpt_view_pricing_packages', array($this, 'wrcpt_view_pricing_packages'));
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
		 * Handles the AJAX request to display a pricing table's package columns.
		 * Verifies user capabilities and nonce security before processing the request.
		 * Retrieves the requested pricing table packages, renders the shortcode output,
		 * and returns the generated HTML inside the AJAX response.
		 * 
		 * @return void
		 */
		public function wrcpt_view_pricing_packages()
		{
			// Check if the user has the necessary capability (e.g., manage_options)
			if (!current_user_can('manage_options')) {
				wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'wrc-pricing-tables'));
			}
			// Get the nonce from the AJAX request data
			$nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';

			// Verify the nonce
			if (!wp_verify_nonce($nonce, 'wrcpt_ajax_action_nonce')) {
				wp_send_json_error(array('message' => __('Nonce verification failed.', 'wrc-pricing-tables')));
			} else {
				$pricing_table  = isset($_POST['packtable']) ? sanitize_text_field(wp_unslash($_POST['packtable'])) : '';
				$tableId        = isset($_POST['tableid']) ? absint(wp_unslash($_POST['tableid'])) : 0;
				$table_key      = wrcpt_table_option_key($pricing_table);
				$package_lists  = $table_key !== '' ? (string) get_option($table_key, '') : '';
				$packageOptions = $package_lists !== '' ? array_filter(array_map('trim', explode(', ', $package_lists))) : array();
				$packageCount   = count($packageOptions);
				$table_label    = ucwords(str_replace('_', ' ', (string) preg_replace('/^wrcpt_/', '', $pricing_table)));
				?>
				<div class="wrcpt-preview-modal-header">
					<div class="wrcpt-preview-modal-title-wrap">
						<h2 id="wrcpt-preview-modal-title" class="wrcpt-preview-modal-title">
							<?php
							/* translators: %s: Pricing table name */
							printf(esc_html__('Preview: %s', 'wrc-pricing-tables'), esc_html($table_label));
							?>
						</h2>
						<span class="wrcpt-preview-modal-meta">
							<?php
							/* translators: 1: Shortcode ID, 2: Number of columns */
							printf(esc_html__('Shortcode: [wrc-pricing-table id="%1$d"] • %2$d columns', 'wrc-pricing-tables'), absint($tableId), absint($packageCount));
							?>
						</span>
					</div>
					<div class="wrcpt-preview-modal-actions">
						<button type="button" class="button button-primary wrcpt-preview-edit-cols" data-pcount="<?php echo esc_attr($packageCount); ?>" data-table="<?php echo esc_attr($pricing_table); ?>">
							<svg class="wrcpt-btn-svg-icon" viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" focusable="false">
								<path d="M12 20h9M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
							</svg>
							<span><?php esc_html_e('Edit Columns', 'wrc-pricing-tables'); ?></span>
						</button>
						<button type="button" class="wrcpt-preview-modal-close" aria-label="<?php esc_attr_e('Close preview', 'wrc-pricing-tables'); ?>">
							<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
						</button>
					</div>
				</div>
				<div class="wrcpt-preview-modal-body">
					<div class="wrcpt-preview-stage">
						<?php echo do_shortcode('[wrc-pricing-table id="' . absint($tableId) . '"]'); ?>
					</div>
				</div>
				<?php
				wp_die();
			}
		}
	}
}

WRCPT_Preview::get_instances();
