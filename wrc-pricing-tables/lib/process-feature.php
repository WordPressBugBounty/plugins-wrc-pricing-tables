<?php
/**
 * Handles the UI rendering and processing of pricing table features
 * for the WRC Pricing Tables plugin.
 *
 * This class outputs the complete feature editor interface inside the
 * WordPress admin, including:
 * - Displaying existing features for a pricing table.
 * - Rendering feature fields, types, tooltips, and per-package values.
 * - Dynamically generating the feature editor table for AJAX-loaded content.
 * - Preparing form fields used for updating or adding features.
 *
 * All interactions in this class are responsible for generating the markup
 * only — saving and updating feature data is handled by the
 * WRCPT_Process_Options class.
 * 
 * @package WRC Pricing Tables v2.8.1 - 28 December, 2026
 * @link https://www.realwebcare.com/
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

if (!class_exists('WRCPT_Process_Features')) {
	class WRCPT_Process_Features
	{
		private static $instance;

		public function __construct()
		{
			add_action( 'wp_ajax_wrcpt_process_package_features', array( $this, 'wrcpt_process_package_features' ) );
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
		 * Processes and renders the pricing package feature editor UI for AJAX requests.
		 *
		 * Responsibilities:
		 * - Loads the selected pricing table and retrieves its associated feature list.
		 * - Calculates the number of existing features and determines whether
		 *   feature removal should be disabled.
		 * - Retrieves all package option sets assigned to the pricing table and
		 *   prepares hidden fields for each feature’s values and tooltips.
		 * - Outputs the complete HTML table for editing or creating feature sets,
		 *   including feature name, type selector, and dynamic add/remove controls.
		 * - Outputs the appropriate submit button depending on whether the table
		 *   already has features or not.
		 *
		 * This method strictly outputs markup and terminates execution via wp_die(),
		 * because it is used as an AJAX-loaded UI partial.
		 * 
		 * @return void
		 */
		public function wrcpt_process_package_features() {
			// Check if the user has the necessary capability (e.g., manage_options)
			if (!current_user_can('manage_options')) {
				wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'wrc-pricing-tables'));
			}
			// Get the nonce from the AJAX request data
			$nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
		
			// Verify the nonce
			if (!wp_verify_nonce($nonce, 'wrcpt_ajax_action_nonce')) {
				// Nonce verification failed, handle the error
				wp_send_json_error(array('message' => 'Nonce verification failed'));
				wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'wrc-pricing-tables'));
			}
		
			$i = 1; $fp = 1; $package_feature = array();
			$pricing_table = isset($_POST['packtable']) ? sanitize_text_field(wp_unslash($_POST['packtable'])) : '';
			$table_key     = wrcpt_table_option_key($pricing_table);
		
			$package_feature = $table_key !== '' ? get_option($table_key . '_feature', 'default_value') : 'default_value';
			$has_features    = is_array($package_feature) && !empty($package_feature);
			$featureNum      = $has_features ? (int) (count($package_feature) / 2) : 0;
			$is_single_row   = ($featureNum <= 1);
			$form_action     = $has_features ? 'wrcpt_update_package_features' : 'wrcpt_add_package_features';
			$submit_label    = $has_features ? __('Update Feature', 'wrc-pricing-tables') : __('Add Feature', 'wrc-pricing-tables');
			?>
			<form id="wrcpt-feature-modal-form" class="wrcpt-feature-modal-form" method="post" action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>">
				<div class="wrcpt-feature-modal-header">
					<div class="wrcpt-feature-modal-title-wrap">
						<h2 class="wrcpt-feature-modal-title" id="wrcpt-feature-modal-title"><?php esc_html_e('Pricing Package Features', 'wrc-pricing-tables'); ?></h2>
						<p class="wrcpt-feature-modal-subtitle"><?php esc_html_e('Manage feature names, display types, and row order. Drag rows to reorder.', 'wrc-pricing-tables'); ?></p>
					</div>
					<button type="button" class="wrcpt-feature-modal-close" aria-label="<?php esc_attr_e('Close modal', 'wrc-pricing-tables'); ?>">
						<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
					</button>
				</div>

				<div class="wrcpt-feature-modal-body">
					<div class="wrcpt-feature-modal-status" role="status" aria-live="polite" style="display:none;"></div>

					<table id="feature_edititem" class="wrcpt-feature-table" cellspacing="0">
						<thead>
							<tr>
								<th class="wrcpt-col-name"><?php esc_html_e('Feature Name', 'wrc-pricing-tables'); ?></th>
								<th class="wrcpt-col-type"><?php esc_html_e('Type', 'wrc-pricing-tables'); ?></th>
								<th class="wrcpt-col-actions"><?php esc_html_e('Actions', 'wrc-pricing-tables'); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php if ($has_features) : ?>
								<?php for ($i = 1; $i <= $featureNum; $i++) :
									$f_name = isset($package_feature['fitem' . $i]) ? $package_feature['fitem' . $i] : '';
									$f_type = isset($package_feature['ftype' . $i]) && $package_feature['ftype' . $i] === 'check' ? 'check' : 'text';
								?>
									<tr class="wrcpt-feature-row">
										<td class="wrcpt-col-name" data-label="<?php esc_attr_e('Feature Name', 'wrc-pricing-tables'); ?>">
											<div class="wrcpt-feature-name-cell">
												<span class="dashicons dashicons-menu wrcpt-drag-handle" aria-hidden="true" title="<?php esc_attr_e('Drag to reorder', 'wrc-pricing-tables'); ?>"></span>
												<input type="text" name="feature_name[]" class="wrcpt-feature-input" value="<?php echo esc_attr($f_name); ?>" placeholder="<?php esc_attr_e('Enter Feature Name', 'wrc-pricing-tables'); ?>" required />
												<input type="hidden" name="feature_orig_index[]" value="<?php echo esc_attr($i); ?>" />
											</div>
										</td>
										<td class="wrcpt-col-type" data-label="<?php esc_attr_e('Type', 'wrc-pricing-tables'); ?>">
											<select name="feature_type[]" class="wrcpt-feature-select">
												<option value="text" <?php selected($f_type, 'text'); ?>><?php esc_html_e('Text', 'wrc-pricing-tables'); ?></option>
												<option value="check" <?php selected($f_type, 'check'); ?>><?php esc_html_e('Checkbox', 'wrc-pricing-tables'); ?></option>
											</select>
										</td>
										<td class="wrcpt-col-actions" data-label="<?php esc_attr_e('Actions', 'wrc-pricing-tables'); ?>">
											<button type="button" class="wrcpt-rem-feature<?php echo $is_single_row ? ' is-disabled' : ''; ?>" aria-label="<?php esc_attr_e('Remove feature', 'wrc-pricing-tables'); ?>" <?php disabled($is_single_row); ?>>
												<span class="dashicons dashicons-trash" aria-hidden="true"></span>
											</button>
										</td>
									</tr>
								<?php endfor; ?>
							<?php else : ?>
								<tr class="wrcpt-feature-row">
									<td class="wrcpt-col-name" data-label="<?php esc_attr_e('Feature Name', 'wrc-pricing-tables'); ?>">
										<div class="wrcpt-feature-name-cell">
											<span class="dashicons dashicons-menu wrcpt-drag-handle" aria-hidden="true" title="<?php esc_attr_e('Drag to reorder', 'wrc-pricing-tables'); ?>"></span>
											<input type="text" name="feature_name[]" class="wrcpt-feature-input" value="" placeholder="<?php esc_attr_e('Enter Feature Name', 'wrc-pricing-tables'); ?>" required />
											<input type="hidden" name="feature_orig_index[]" value="0" />
										</div>
									</td>
									<td class="wrcpt-col-type" data-label="<?php esc_attr_e('Type', 'wrc-pricing-tables'); ?>">
										<select name="feature_type[]" class="wrcpt-feature-select">
											<option value="text" selected="selected"><?php esc_html_e('Text', 'wrc-pricing-tables'); ?></option>
											<option value="check"><?php esc_html_e('Checkbox', 'wrc-pricing-tables'); ?></option>
										</select>
									</td>
									<td class="wrcpt-col-actions" data-label="<?php esc_attr_e('Actions', 'wrc-pricing-tables'); ?>">
										<button type="button" class="wrcpt-rem-feature is-disabled" aria-label="<?php esc_attr_e('Remove feature', 'wrc-pricing-tables'); ?>" disabled="disabled">
											<span class="dashicons dashicons-trash" aria-hidden="true"></span>
										</button>
									</td>
								</tr>
							<?php endif; ?>
						</tbody>
					</table>

					<div class="wrcpt-feature-modal-actions-row">
						<button type="button" id="wrcpt-modal-add-feature" class="button button-secondary">
							<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
							<?php esc_html_e('Add New Feature', 'wrc-pricing-tables'); ?>
						</button>
						<span class="wrcpt-feature-hint"><?php esc_html_e('Reorder features by dragging rows with the mouse.', 'wrc-pricing-tables'); ?></span>
					</div>
				</div>

				<div class="wrcpt-feature-modal-footer">
					<input type="hidden" name="pricing_table" value="<?php echo esc_attr($pricing_table); ?>" />
					<input type="hidden" name="package_feature" value="<?php echo esc_attr($table_key . '_feature'); ?>" />
					<input type="hidden" name="action" value="<?php echo esc_attr($form_action); ?>" />
					<input type="hidden" name="nonce" value="<?php echo esc_attr($nonce); ?>" />
					<button type="button" class="button button-secondary wrcpt-feature-modal-close"><?php esc_html_e('Close', 'wrc-pricing-tables'); ?></button>
					<button type="submit" id="wrcpt-feature-modal-save" class="button button-primary"><?php echo esc_html($submit_label); ?></button>
				</div>
			</form>
			<?php
			wp_die();
		}
	}
}

WRCPT_Process_Features::get_instances();
