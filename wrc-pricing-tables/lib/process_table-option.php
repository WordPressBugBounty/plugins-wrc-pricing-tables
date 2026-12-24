<?php
/**
 * Handles all processing and database operations for the WRC Pricing Tables plugin.
 *
 * This class is responsible for:
 * - Managing pricing table creation, updates, and deletion.
 * - Handling package options and regenerating related shortcode IDs.
 * - Updating feature lists for pricing packages.
 * - Cleaning up unused or orphaned package options.
 * - Ensuring all operations follow WordPress security practices including
 *   capability checks, nonce verification, and sanitized input handling.
 *
 * All AJAX-driven option updates from the admin settings page interact through
 * the methods provided in this class.
 * 
 * @package WRC Pricing Tables v2.8.0 - 24 December, 2026
 * @link https://www.realwebcare.com/
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

if (!class_exists('WRCPT_Process_Options')) {
	class WRCPT_Process_Options
	{
		private static $instance;

		public function __construct()
		{
			// Adding pricing tables features
			add_action( 'wp_ajax_wrcpt_add_package_features', array( $this, 'wrcpt_add_package_features' ) );

			// Updating pricing tables features
			add_action( 'wp_ajax_wrcpt_update_package_features', array( $this, 'wrcpt_update_package_features' ) );

			// Deleting a pricing table
			add_action( 'wp_ajax_wrcpt_delete_pricing_table', array( $this, 'wrcpt_delete_pricing_table' ) );

			// Bulk deleting multiple pricing tables
			add_action( 'wp_ajax_wrcpt_bulk_delete_pricing_tables', array( $this, 'wrcpt_bulk_delete_pricing_tables' ) );

			// Updating pricing columns
			add_action( 'wp_ajax_wrcpt_update_pricing_package', array( $this, 'wrcpt_update_pricing_package' ) );

			// Regenerate Shortcode IDs
			add_action( 'wp_ajax_wrcpt_regenerate_shortcode', array( $this, 'wrcpt_regenerate_shortcode' ) );

			// Remove unnecessary package options
			add_action( 'wp_ajax_wrcpt_unuseful_package_options', array( $this, 'wrcpt_unuseful_package_options' ) );

			// Live toggle table visibility (enable/disable)
			add_action( 'wp_ajax_wrcpt_toggle_table_visibility', array( $this, 'wrcpt_toggle_table_visibility' ) );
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
		 * Check user capabilities and nonce for security in AJAX requests.
		 *
		 * This function is designed to be used at the beginning of AJAX handler functions
		 * to ensure that the current user has the necessary capabilities and a valid nonce.
		 * If the checks fail, it terminates the script and sends a JSON error response.
		 *
		 * @since 1.0.0
		 */
		public function wrcpt_check_permissions_and_nonce() {
			// Check if the user has the necessary capability (e.g., manage_options)
			if ( ! current_user_can( 'manage_options' ) ) {
				// If the user does not have the required capability, return false
				return false;
			}
		
			// Create or verify nonce
			$nonce_action = 'wrcpt_ajax_action_nonce';
			$nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
		
			if (empty($nonce) || !wp_verify_nonce($nonce, $nonce_action)) {
				// If nonce is missing or verification fails, return false
				return false;
			}
			// Nonce verification passed, return true
			return true;
		}

		/**
		 * Handles creating pricing table package features via AJAX.
		 * 
		 * @return void
		 */
		public function wrcpt_add_package_features() {
			// Check permissions and nonce
			if ($this->wrcpt_check_permissions_and_nonce()) {
				$fn = 1;
				$allowed_types   = array('text', 'check');
				$package_feature = isset($_POST['package_feature']) ? sanitize_key(wp_unslash($_POST['package_feature'])) : '';
				$pricing_table   = isset($_POST['pricing_table']) ? sanitize_text_field(wp_unslash($_POST['pricing_table'])) : '';
				$feature_type    = isset($_POST['feature_type']) && is_array($_POST['feature_type']) ? array_values(array_map('sanitize_text_field', wp_unslash($_POST['feature_type']))) : array();
				$saved_features  = array();
		
				if ($package_feature && isset($_POST['feature_name']) && is_array($_POST['feature_name'])) {
					$feature_name_input = array_values(wp_unslash($_POST['feature_name']));
					$feature_name       = array();
	
					foreach ($feature_name_input as $key => $feature) {
						$sanitized_name = sanitize_text_field($feature);
						if ($sanitized_name === '') {
							continue;
						}
						$type_candidate = isset($feature_type[$key]) ? $feature_type[$key] : 'text';
						$valid_type     = in_array($type_candidate, $allowed_types, true) ? $type_candidate : 'text';
						$feature_name['fitem' . $fn] = $sanitized_name;
						$feature_name['ftype' . $fn] = $valid_type;
						$saved_features[] = array(
							'index'      => $fn,
							'orig_index' => 0,
							'name'       => $sanitized_name,
							'type'       => $valid_type,
						);
						$fn++;
					}
					if (!empty($feature_name)) {
						add_option($package_feature, $feature_name);
					}
				}
				wp_send_json_success(array(
					'message'       => __('Features added successfully!', 'wrc-pricing-tables'),
					'pricing_table' => $pricing_table,
					'features'      => $saved_features,
					'action'        => 'added',
				));
			} else {
				wp_send_json_error(array('message' => __('Nonce verification failed.', 'wrc-pricing-tables')));
			}
		}

		/**
		 * Handles updating pricing table package features via AJAX.
		 * 
		 * @return void
		 */
		public function wrcpt_update_package_features() {
			// Check permissions and nonce
			if($this->wrcpt_check_permissions_and_nonce()) {
				$fn = 1; $count_item = 0;
				// $_POST = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);
		
				$allowed_types = array('text', 'check');
				$feature_type  = isset($_POST['feature_type']) && is_array($_POST['feature_type']) ? array_values(array_map('sanitize_text_field', wp_unslash($_POST['feature_type']))) : array();
				$package_feature = isset($_POST['package_feature']) ? sanitize_key(wp_unslash($_POST['package_feature'])) : '';
		
				$pricing_table = isset($_POST['pricing_table']) ? sanitize_text_field(wp_unslash($_POST['pricing_table'])) : '';
		
				$feature_lists = get_option($package_feature, 'default_value');
		
				if ( is_array($feature_lists) ) {
					$featureNum = count($feature_lists) / 2;
				} else {
					$featureNum = 0;
				}
		
				$package_lists  = (string) get_option($pricing_table, '');
				$packageOptions = $package_lists !== '' ? explode(', ', $package_lists) : array();
		
				$raw_names   = isset($_POST['feature_name']) && is_array($_POST['feature_name']) ? array_values(wp_unslash($_POST['feature_name'])) : array();
				$orig_index  = isset($_POST['feature_orig_index']) && is_array($_POST['feature_orig_index']) ? array_values(array_map('absint', wp_unslash($_POST['feature_orig_index']))) : array();
				$count_item  = count($raw_names);
		
				if ($count_item > 0) {
					// Snapshot existing column data before rewriting indices so reordering/editing never wipes values.
					$old_package_items = array();
					foreach ($packageOptions as $option) {
						$old_item = get_option($option);
						$old_package_items[$option] = is_array($old_item) ? $old_item : array();
					}

					$feature_name     = array();
					$saved_features   = array();
					$updated_packages = $old_package_items;
					$fd = 1;

					foreach ($raw_names as $idx => $feature) {
						$sanitized_name = sanitize_text_field($feature);
						if ($sanitized_name === '') {
							continue;
						}

						$type_candidate = isset($feature_type[$idx]) ? $feature_type[$idx] : 'text';
						$valid_type     = in_array($type_candidate, $allowed_types, true) ? $type_candidate : 'text';

						$feature_name['fitem' . $fd] = $sanitized_name;
						$feature_name['ftype' . $fd] = $valid_type;

						$orig_idx = isset($orig_index[$idx]) ? $orig_index[$idx] : 0;

						$saved_features[] = array(
							'index'      => $fd,
							'orig_index' => $orig_idx,
							'name'       => $sanitized_name,
							'type'       => $valid_type,
						);

						foreach ($packageOptions as $option) {
							$old_item = $old_package_items[$option];
							if ($orig_idx > 0 && isset($old_item['fitem' . $orig_idx])) {
								$updated_packages[$option]['fitem' . $fd] = $old_item['fitem' . $orig_idx];
								$updated_packages[$option]['tip' . $fd]   = isset($old_item['tip' . $orig_idx]) ? $old_item['tip' . $orig_idx] : '';
								if (isset($old_item['fitem' . $orig_idx . 'c'])) {
									$updated_packages[$option]['fitem' . $fd . 'c'] = $old_item['fitem' . $orig_idx . 'c'];
								}
							} elseif ($orig_idx > 0) {
								$updated_packages[$option]['fitem' . $fd] = '';
								$updated_packages[$option]['tip' . $fd]   = isset($old_item['tip' . $orig_idx]) ? $old_item['tip' . $orig_idx] : '';
							} else {
								$updated_packages[$option]['fitem' . $fd] = ($valid_type === 'check') ? 'cross' : '';
								$updated_packages[$option]['tip' . $fd]   = '';
							}
						}

						$fd++;
					}

					$saved_count = $fd - 1;
					if ($saved_count > 0) {
						update_option($package_feature, $feature_name);
					} else {
						delete_option($package_feature);
					}

					foreach ($packageOptions as $option) {
						$packageItem = $updated_packages[$option];
						for ($i = $saved_count + 1; $i <= $featureNum; $i++) {
							unset($packageItem['fitem' . $i]);
							unset($packageItem['fitem' . $i . 'c']);
							unset($packageItem['tip' . $i]);
						}
						update_option($option, $packageItem);
					}

					wp_send_json_success(array(
						'message'       => __('Features updated successfully!', 'wrc-pricing-tables'),
						'pricing_table' => $pricing_table,
						'features'      => $saved_features,
						'action'        => 'updated',
					));
				} else {
					delete_option($package_feature);
					foreach ($packageOptions as $option) {
						$packageItem = get_option($option);
						if (!is_array($packageItem)) {
							continue;
						}
						for ($i = 1; $i <= $featureNum; $i++) {
							unset($packageItem['fitem' . $i]);
							unset($packageItem['fitem' . $i . 'c']);
							unset($packageItem['tip' . $i]);
						}
						update_option($option, $packageItem);
					}
					wp_send_json_success(array(
						'message'       => __('Features updated successfully!', 'wrc-pricing-tables'),
						'pricing_table' => $pricing_table,
						'features'      => array(),
						'action'        => 'updated',
					));
				}
			} else {
				// Nonce verification failed, handle the error
				wp_send_json_error(array('message' => 'Nonce verification failed'));
				// Display an error message or handle the case where permissions and nonce check failed
				wp_die(esc_html__('You do not have sufficient permissions to access this page, or the nonce verification failed.', 'wrc-pricing-tables'));
			}
			wp_die();
		}

		/**
		 * Update pricing table name if changed
		 * 
		 * @param mixed $edited_table
		 * @param mixed $pricing_table
		 */
		public function wrcpt_edit_pricing_table($edited_table, $pricing_table) {
			// Check if the user has the necessary capability (e.g., manage_options)
			if (!current_user_can('manage_options')) {
				// If the user does not have the required capability, terminate and display an error message.
				wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'wrc-pricing-tables'));
			} else {
				if($pricing_table && $pricing_table != $edited_table) {
					$package_table = get_option('packageTables');
					$table_item = explode(', ', $package_table);
					$new_package_table = array();
		
					foreach($table_item as $key => $value) {
						if($value === $edited_table) {
							if(in_array($pricing_table, $table_item)) {
								$pricing_table = 'another_' . sanitize_text_field($pricing_table);
								$new_package_table[$key] = $pricing_table;
							} else {
								$new_package_table[$key] = sanitize_text_field($pricing_table);
							}
						} else {
							$new_package_table[$key] = $value;
						}
					}
		
					$new_package_table = implode(', ', $new_package_table);
					update_option('packageTables', $new_package_table);
		
					$edited_table_value = get_option($edited_table);
					if($edited_table_value) {
						delete_option($edited_table);
						add_option($pricing_table, $edited_table_value);
					}
		
					$edited_feature_value = get_option($edited_table.'_feature');
					if($edited_feature_value) {
						delete_option($edited_table.'_feature');
						add_option($pricing_table.'_feature', $edited_feature_value);
					}
		
					$edited_option_value = get_option($edited_table.'_option');
					if($edited_option_value) {
						delete_option($edited_table.'_option');
						add_option($pricing_table . '_option', $edited_option_value);
					}
					return $pricing_table;
				} else {
					return $edited_table;
				}
			}
		}

		/**
		 * Helper: Safely deletes one or more pricing tables (whitelisted against packageTables)
		 * along with all linked packageOptions*, _feature, and _option rows.
		 *
		 * @param array $target_slugs Sanitized table slugs requested for deletion.
		 * @return array{deleted_count:int,deleted_tables:array<int,string>,remaining:int}
		 */
		private function wrcpt_delete_tables_by_slugs(array $target_slugs): array {
			$raw_tables = (string) get_option('packageTables', '');
			$raw_ids    = (string) get_option('packageIDs', '');

			$table_lists = $raw_tables !== '' ? array_values(array_filter(array_map('trim', explode(', ', $raw_tables)))) : array();
			$id_lists    = $raw_ids !== '' ? array_values(array_filter(array_map('trim', explode(', ', $raw_ids)))) : array();

			$target_lookup    = array_fill_keys(array_filter($target_slugs), true);
			$remaining_tables = array();
			$remaining_ids    = array();
			$deleted_tables   = array();

			foreach ($table_lists as $idx => $slug) {
				$table_id = isset($id_lists[$idx]) ? $id_lists[$idx] : (string) ($idx + 1);
				if (isset($target_lookup[$slug])) {
					$package_lists = get_option($slug);
					if (is_string($package_lists) && $package_lists !== '') {
						$table_packages = array_filter(array_map('trim', explode(', ', $package_lists)));
						foreach ($table_packages as $package) {
							delete_option($package);
						}
					}
					delete_option($slug);
					delete_option($slug . '_feature');
					delete_option($slug . '_option');
					$deleted_tables[] = $slug;
				} else {
					$remaining_tables[] = $slug;
					$remaining_ids[]    = $table_id;
				}
			}

			if (empty($remaining_tables)) {
				delete_option('packageTables');
				delete_option('packageCount');
				delete_option('packageIDs');
				delete_option('IDsCount');
			} elseif (!empty($deleted_tables)) {
				update_option('packageTables', implode(', ', $remaining_tables));
				update_option('packageIDs', implode(', ', $remaining_ids));
			}

			return array(
				'deleted_count'  => count($deleted_tables),
				'deleted_tables' => $deleted_tables,
				'remaining'      => count($remaining_tables),
			);
		}

		/**
		 * Deleting a pricing table
		 * 
		 * @return void
		 */
		public function wrcpt_delete_pricing_table() {
			if ($this->wrcpt_check_permissions_and_nonce()) {
				$pricing_table = isset($_POST['packtable']) ? sanitize_text_field(wp_unslash($_POST['packtable'])) : '';
				if ($pricing_table !== '') {
					$result = $this->wrcpt_delete_tables_by_slugs(array($pricing_table));
					wp_send_json_success($result);
				}
				wp_send_json_error(array('message' => __('No pricing table specified.', 'wrc-pricing-tables')));
			} else {
				wp_send_json_error(array('message' => __('Nonce verification failed.', 'wrc-pricing-tables')));
			}
		}

		/**
		 * Bulk deleting multiple selected pricing tables via AJAX.
		 *
		 * @return void
		 */
		public function wrcpt_bulk_delete_pricing_tables(): void {
			if (!$this->wrcpt_check_permissions_and_nonce()) {
				wp_send_json_error(array('message' => __('You do not have permission or nonce verification failed.', 'wrc-pricing-tables')));
			}

			$raw_tables = isset($_POST['packtables']) && is_array($_POST['packtables'])
				? array_map('sanitize_text_field', wp_unslash($_POST['packtables']))
				: array();
			$raw_tables = array_values(array_unique(array_filter($raw_tables)));

			if (empty($raw_tables)) {
				wp_send_json_error(array('message' => __('Please select at least one pricing table to delete.', 'wrc-pricing-tables')));
			}

			$result        = $this->wrcpt_delete_tables_by_slugs($raw_tables);
			$deleted_count = $result['deleted_count'];

			if ($deleted_count < 1) {
				wp_send_json_error(array('message' => __('Selected pricing tables could not be found.', 'wrc-pricing-tables')));
			}

			/* translators: %d: Number of deleted pricing tables */
			$result['message'] = sprintf(_n('%d pricing table deleted.', '%d pricing tables deleted.', $deleted_count, 'wrc-pricing-tables'), $deleted_count);
			wp_send_json_success($result);
		}

		/**
		 * Updates or adds a new package option entry inside a pricing table.
		 *
		 * @param mixed $pricing_table	The option key where the package list is stored.
		 * @param mixed $package_lists	Existing comma-separated package option names.
		 */
		public function wrcpt_update_pricing_table($pricing_table, $package_lists) {
			// Check if the user has the necessary capability (e.g., manage_options)
			if (!current_user_can('manage_options')) {
				// If the user does not have the required capability, terminate and display an error message.
				wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'wrc-pricing-tables'));
			} else {
				$package_count = get_option('packageCount');	//4
		
				if(!isset($package_count)) {
					$package_count = 1;
					add_option('packageCount', $package_count);
				} elseif($package_count == 0) {
					$package_count = 1;
					update_option('packageCount', $package_count);
				} else {
					$package_count = $package_count + 1;
					update_option('packageCount', $package_count);	//8
				}
		
				$optionName = 'packageOptions' . $package_count;
				if(!isset($package_lists)) {
					$package_lists = $optionName;
					add_option($pricing_table, $package_lists);
				} elseif(empty($package_lists)){
					$package_lists = $optionName;
					update_option($pricing_table, $package_lists);
				} else {
					$package_lists = $package_lists . ', ' . $optionName;
					update_option($pricing_table, $package_lists);
				}
				return $optionName;
			}
		}

		/**
		 * Deletes pricing package options that no longer exist in the updated package list.
		 *
		 * This method:
		 * - Compares the existing package list with the new list provided.
		 * - Deletes any package option (e.g., packageOptions3, packageOptions7) that
		 *   is present in the old list but missing from the new one.
		 *
		 * Important:
		 * - This function only removes option entries; it does not modify the main
		 *   pricing table list itself.
		 *
		 * @param mixed $pricing_table	The option key containing the stored list of package option names.
		 * @param mixed $new_lists		The updated, sanitized list of package option names to keep.
		 * 
		 * @return void
		 */
		public function wrcpt_delete_pricing_packages($pricing_table, $new_lists) {
			// Check if the user has the necessary capability (e.g., manage_options)
			if (!current_user_can('manage_options')) {
				// If the user does not have the required capability, terminate and display an error message.
				wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'wrc-pricing-tables'));
			} else {
				$pricing_table = sanitize_text_field($pricing_table);
		
				$old_package_lists = get_option($pricing_table);
				$packageOptions = explode(', ', $old_package_lists);
		
				// Make sure each item in $new_lists is also sanitized.
				$new_lists = array_map('sanitize_text_field', $new_lists);
		
				$package_diff = array_diff($packageOptions, $new_lists);
				foreach($package_diff as $delpack) {
					delete_option($delpack);
				}
			}
		}

		/**
		 * Updates all pricing table settings and package data.
		 *
		 * Handles:
		 * - Permission + nonce validation
		 * - Sanitizing and saving table-level options
		 * - Updating or creating package option entries
		 * - Reordering packages and storing feature/tooltip values
		 * - Removing deleted packages from the database
		 *
		 * @return void
		 */
		public function wrcpt_update_pricing_package() {
			// Check permissions and nonce
			if($this->wrcpt_check_permissions_and_nonce()) {
				// Ensure this is a POST request
				if ( ! isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
					wp_die();
				}
		
				$fc = 0; $tc = 0; $cf = 1;
		
				// Sanitize and validate user inputs
				$pricing_table = isset($_POST['pricing_table']) && $_POST['pricing_table'] ? sanitize_text_field(wp_unslash($_POST['pricing_table'])) : '';
				$pricing_table_name = isset($_POST['pricing_table_name']) && $_POST['pricing_table_name'] ? trim(preg_replace('/[^A-Za-z0-9-\w_]+/', '_', sanitize_text_field( wp_unslash($_POST['pricing_table_name']) ))) : $pricing_table;
		
				$pricing_table = $this->wrcpt_edit_pricing_table($pricing_table, $pricing_table_name);
		
				$package_text_values = array(
					'templ' => 'template', 'cwidth' => 'container_width', 'maxcol' => 'max_column', 'colgap' => 'column_space', 'capwidth' => 'cap_column_width', 'ctsize' => 'caption_size', 'cftsize' => 'cap_feat_size', 'tbody' => 'title_body', 'tsize' => 'title_size', 'pbody' => 'price_body', 'psbig' => 'price_size_big', 'pssmall' => 'price_size_small', 'ftbody' => 'feature_body', 'ftsize' => 'feature_text_size', 'btbody' => 'button_body', 'bwidth' => 'button_width', 'bheight' => 'button_height', 'btsize' => 'button_text_size', 'rtsize' => 'ribbon_text_size', 'ttwidth' => 'tooltip_width', 'ptntext' => 'ptn_font_color', 'ptatext' => 'pta_font_color', 'ptsptext' => 'ptsp_font_color', 'cscolor' => 'col_shad_color', 'cshcolor' => 'col_shad_hover_color', 'ftdir' => 'feature_align'
				);
		
				$optionValue_text = array();
				foreach($package_text_values as $key => $value) {
					if( isset( $_POST[$value] ) ) {
						$optionValue_text[$key] = sanitize_text_field( wp_unslash($_POST[$value]) );
					}
				}
		
				// Define the icons for tick and cross
				$tick_icons = [
					'tick-1', 'tick-2', 'tick-3', 'tick-4', 'tick-5', 'tick-6', 'tick-7', 'tick-8', 'tick-9', 'tick-10'
				];
				$cross_icons = [
					'cross-1', 'cross-2', 'cross-3', 'cross-4', 'cross-5', 'cross-6', 'cross-7', 'cross-8', 'cross-9', 'cross-10'
				];
		
				$wrcpt_option = isset($_POST['wrcpt_option']) && $_POST['wrcpt_option'] === 'yes' ? 'yes' : 'no';
				$feature_caption = isset($_POST['feature_caption']) && $_POST['feature_caption'] === 'yes' ? 'yes' : 'no';
				$auto_column = isset($_POST['auto_column']) && $_POST['auto_column'] === 'yes' ? 'yes' : 'no';
				$enlarge_column = isset($_POST['enlarge_column']) && $_POST['enlarge_column'] === 'yes' ? 'yes' : 'no';
				$column_shadow = isset($_POST['column_shadow']) && $_POST['column_shadow'] === 'yes' ? 'yes' : 'no';
				$disable_shadow = isset($_POST['disable_shadow']) && $_POST['disable_shadow'] === 'yes' ? 'yes' : 'no';
				$title_gradient = isset($_POST['title_gradient']) && $_POST['title_gradient'] === 'yes' ? 'yes' : 'no';
				$unit_right = isset($_POST['unit_right']) && $_POST['unit_right'] === 'yes' ? 'yes' : 'no';
				$enable_tooltip = isset($_POST['enable_tooltip']) && $_POST['enable_tooltip'] === 'yes' ? 'yes' : 'no';
				$enable_ribbon = isset($_POST['enable_ribbon']) && $_POST['enable_ribbon'] === 'yes' ? 'yes' : 'no';
				$new_tab = isset($_POST['new_tab']) && $_POST['new_tab'] === 'yes' ? 'yes' : 'no';
		
				$tick_mark = isset($_POST['tick_mark']) && in_array($_POST['tick_mark'], $tick_icons) ? sanitize_text_field(wp_unslash($_POST['tick_mark'])) : 'tick-1';
				$cross_mark = isset($_POST['cross_mark']) && in_array($_POST['cross_mark'], $cross_icons) ? sanitize_text_field(wp_unslash($_POST['cross_mark'])) : 'cross-1';
		
				$submitted = (isset($_POST['submitted']) && $_POST['submitted'] == 'yes') ? sanitize_text_field(wp_unslash($_POST['submitted'])) : 'yes';
		
				$table_option = $pricing_table.'_option';
		
				$optionValue_check = array(
					'enable' => $wrcpt_option, 'ftcap' => $feature_caption, 'autocol' => $auto_column, 'encol' => $enlarge_column, 'colshad' => $column_shadow, 'dscol' => $disable_shadow, 'ttgrd' => $title_gradient, 'purgt' => $unit_right, 'entips' => $enable_tooltip, 'enribs' => $enable_ribbon, 'tick' => $tick_mark, 'cross' => $cross_mark, 'nltab' => $new_tab, 'subform' => $submitted
				);
		
				$optionValue = array_merge($optionValue_text, $optionValue_check);
		
				update_option($table_option, $optionValue);
		
				$old_table_lists_raw = (string) get_option($pricing_table, '');
				$old_table_options   = $old_table_lists_raw !== '' ? array_filter(array_map('trim', explode(', ', $old_table_lists_raw))) : array();
		
				$package_id = isset($_POST['package_id']) ? array_map('sanitize_text_field', wp_unslash($_POST['package_id'])) : array();
				$order_id = isset($_POST['order_id']) ? array_map('sanitize_text_field', wp_unslash($_POST['order_id'])) : array();
				$special_package = isset($_POST['special_package']) ? array_map('sanitize_text_field', wp_unslash($_POST['special_package'])) : array();
				$package_type = isset($_POST['package_type']) ? array_map('sanitize_text_field', wp_unslash($_POST['package_type'])) : array();
		
				$package_text_options = array(
					'pdisp' => 'hide_show', 'type' => 'package_type', 'tdesc' => 'package_desc', 'tcolor' => 'title_color', 'tbcolor' => 'title_bg', 'fbrow1' => 'feat_row1_color', 'fbrow2' => 'feat_row2_color', 'ftcolor' => 'feature_text_color', 'price' => 'price_number', 'pcbig' => 'price_color_big', 'cent' => 'price_fraction', 'unit' => 'price_unit', 'plan' => 'package_plan', 'pdesc' => 'price_desc', 'btext' => 'button_text', 'blink' =>'button_link', 'bicon' =>'button_icon', 'btcolor' => 'button_text_color', 'bthover' => 'button_text_hover', 'bcolor' => 'button_color', 'bhover' => 'button_hover', 'rtext' => 'ribbon_text', 'rtcolor' => 'ribbon_text_color', 'rbcolor' => 'ribbon_bg'
				);
		
				$package_features = isset($_POST['feature_value']) ? array_map('sanitize_text_field', wp_unslash($_POST['feature_value'])) : array();
				$package_tooltips = isset($_POST['tooltips']) ? array_map('sanitize_text_field', wp_unslash($_POST['tooltips'])) : array();
				$checkbox_value = isset($_POST['checkbox_value']) ? sanitize_text_field(wp_unslash($_POST['checkbox_value'])) : '';
		
				$table_feature = $pricing_table.'_feature';
		
				$feature_items = get_option($table_feature);
				$feature_items = is_array($feature_items) ? $feature_items : array();
				$package_order = array();
				$saved_columns = array();
		
				if(isset($_POST['pricing_packages']) && is_array($_POST['pricing_packages'])) {
					foreach($_POST['pricing_packages'] as $key => $package) {
						$vl = 1; $fk = 1; $packVal = array();
						$packageOptions_text = array();
						$feature_value       = array();
						$tooltips            = array();
						$raw_pid             = isset($package_id[$key]) ? absint($package_id[$key]) : 0;
						$poptionName         = $raw_pid > 0 ? 'packageOptions' . $raw_pid : '';
		
						if($poptionName !== '') {
							$existing_pack = get_option($poptionName);
							if(is_array($existing_pack) && !empty($existing_pack)) {
								$packVal = $existing_pack;
							}
						}
		
						// Section 6.3: Update existing columns in place even when package_type (label) changes.
						if($raw_pid > 0 && !empty($packVal)) {
							$optionName     = $poptionName;
							$order_id[$key] = $key + 1;
						} else {
							$package_lists    = get_option($pricing_table);
							$optionName       = $this->wrcpt_update_pricing_table($pricing_table, $package_lists);
							$package_id[$key] = absint(get_option('packageCount'));
							$order_id[$key]   = $key + 1;
						}
						$package_order[] = $optionName;
						$saved_columns[] = array(
							'pid'         => absint($package_id[$key]),
							'option_name' => $optionName,
						);
		
						foreach($feature_items as $fkey => $item) {
							if($fkey == 'fitem'.$fk) {
								$ftype_val = isset($feature_items['ftype'.$fk]) ? $feature_items['ftype'.$fk] : 'text';
								if($ftype_val == 'text') {
									$feature_value[$fkey] = isset($package_features[$fc]) ? sanitize_text_field($package_features[$fc]) : '';
								} elseif($ftype_val == 'check') {
									if(array_key_exists('ftype'.$cf, $package_features)) {
										$feature_value[$fkey] = 'tick';
										$cf++; $fc--;
									}
									else {
										$feature_value[$fkey] = 'cross';
										$cf++; $fc--;
									}
								} else {
									$feature_value[$fkey] = isset($package_features[$fc]) ? sanitize_text_field($package_features[$fc]) : '';
									$fc++;
									if(array_key_exists('ftype'.$cf, $package_features)) {
										$feature_value[$fkey.'c'] = 'tick';
										$cf++; $fc--;
									}
									else {
										$feature_value[$fkey.'c'] = 'cross';
										$cf++; $fc--;
									}
								}
								if($package_tooltips) {
									$tooltips['tip' . $vl] = isset($package_tooltips[$tc]) ? sanitize_text_field($package_tooltips[$tc]) : '';
									$vl++;
								}
								$fc++; $tc++;
							} else { 
								if($fkey == 'ftype'.$fk) {
									$fk++;
								}
							}
						}
						if(!isset($special_package[$key])) {
							$special_package[$key] = 'no';
						}
		
						foreach($package_text_options as $pkey => $value) {
							if( isset( $_POST[$value] ) && is_array($_POST[$value]) ) {
								$packValue = wp_unslash($_POST[$value]);
								$val_item  = isset($packValue[$key]) ? $packValue[$key] : '';
								if($pkey == 'blink') {
									$packageOptions_text[$pkey] = esc_url_raw( $val_item );
								} else {
									$packageOptions_text[$pkey] = sanitize_text_field( $val_item );
								}
							}
						}
		
						$packageOptions_extra = array( 'pid' => $package_id[$key], 'order' => $order_id[$key], 'spack' => $special_package[$key] );
		
						$mergePackages = array_merge($packageOptions_extra, $packageOptions_text, $feature_value, $tooltips);
						update_option($optionName, $mergePackages);
					}
				}
				$table_lists = implode(', ', $package_order);
				update_option($pricing_table, $table_lists);

				// Section 6.3: Clean up any removed or orphaned packageOptions* rows immediately.
				$orphaned_options = array_diff($old_table_options, $package_order);
				foreach ($orphaned_options as $orphan_opt) {
					if ($orphan_opt !== '') {
						delete_option($orphan_opt);
					}
				}

				wp_send_json_success(array(
					'message'       => __('Update completed successfully!', 'wrc-pricing-tables'),
					'pricing_table' => $pricing_table,
					'columns'       => $saved_columns,
				));
			} else {
				wp_send_json_error(array('message' => __('Nonce verification failed.', 'wrc-pricing-tables')));
			}
		}

		/**
		 * Regenerates the shortcode IDs for all pricing tables.
		 * 
		 * @return void
		 */
		public function wrcpt_regenerate_shortcode() {
			// Check if the current user has the necessary capability
			if (!current_user_can('manage_options')) {
				wp_die('You do not have sufficient permissions to access this page.');
			}
		
			// Get the nonce from the AJAX request data
			$nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
		
			// Verify the nonce
			if (!wp_verify_nonce($nonce, 'wrcpt_ajax_action_nonce')) {
				wp_send_json_error(array('message' => __('Nonce verification failed.', 'wrc-pricing-tables')));
			}

			$package_table = (string) get_option('packageTables', '');
			delete_option('packageIDs');
			delete_option('IDsCount');
		
			$table_lists       = $package_table !== '' ? array_filter(array_map('trim', explode(', ', $package_table))) : array();
			$id_count          = count($table_lists);
			$pricing_table_ids = $id_count > 0 ? implode(', ', range(1, $id_count)) : '';

			add_option('packageIDs', $pricing_table_ids);
			add_option('IDsCount', $id_count);
			wp_send_json_success(array('ids' => $pricing_table_ids, 'count' => $id_count));
		}

		/**
		 * Removes unused package option entries from the database.
		 * 
		 * Responsibilities:
		 * - Collects all package options currently used by existing pricing tables.
		 * - Iterates through a predefined range of `packageOptions1–500` to detect
		 * unused or orphaned package option entries.
		 * - Deletes any package option that is not currently associated with
		 * any pricing table.
		 * - Returns a success response through AJAX with the number of deleted entries.
		 * 
		 * @return void
		 */
		public function wrcpt_unuseful_package_options() {
			// Check if the current user has the necessary capability
			if (!current_user_can('manage_options')) {
				wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'wrc-pricing-tables'));
			}
		
			// Get the nonce from the AJAX request data
			$nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
		
			// Verify the nonce
			if (!wp_verify_nonce($nonce, 'wrcpt_ajax_action_nonce')) {
				wp_send_json_error(array('message' => __('Nonce verification failed.', 'wrc-pricing-tables')));
			}

			global $wpdb;
			$package_table       = (string) get_option('packageTables', '');
			$table_lists         = $package_table !== '' ? array_filter(array_map('trim', explode(', ', $package_table))) : array();
			$total_table_options = array();
			$pcount              = 0;

			foreach ($table_lists as $table) {
				$table_options = (string) get_option($table, '');
				if ($table_options !== '') {
					$total_table_options = array_merge($total_table_options, array_filter(array_map('trim', explode(', ', $table_options))));
				}
			}

			$like = $wpdb->esc_like('packageOptions') . '%';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$option_names = $wpdb->get_col(
				$wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $like)
			);

			if (is_array($option_names)) {
				foreach ($option_names as $package_option) {
					if (!in_array($package_option, $total_table_options, true)) {
						delete_option($package_option);
						$pcount++;
					}
				}
			}

			if ($pcount > 0) {
				wp_send_json_success(
					array(
						'message' => 'Hurray! ' .esc_attr($pcount). ' unnecessary package options have been cleared!',
					)
				);
			} else {
				wp_send_json_success(
					array(
						'message' => 'Hurray! You don\'t have anymore unnecessary package options to clear!',
					)
				);
			}
		}

		/**
		 * Live AJAX toggle for a pricing table's visibility ('enable' => 'yes' | 'no').
		 * Updates ONLY <table_slug>_option['enable'] without modifying any other setting.
		 *
		 * @return void
		 */
		public function wrcpt_toggle_table_visibility(): void {
			if (!$this->wrcpt_check_permissions_and_nonce()) {
				wp_send_json_error(array('message' => __('You do not have permission or nonce verification failed.', 'wrc-pricing-tables')));
			}

			$pricing_table = isset($_POST['packtable']) ? sanitize_text_field(wp_unslash($_POST['packtable'])) : '';
			$enable_raw    = isset($_POST['enable']) ? sanitize_text_field(wp_unslash($_POST['enable'])) : 'no';
			$enable_val    = ($enable_raw === 'yes') ? 'yes' : 'no';

			$package_tables_raw = (string) get_option('packageTables', '');
			$valid_tables       = $package_tables_raw !== '' ? array_map('trim', explode(', ', $package_tables_raw)) : array();

			if ($pricing_table === '' || !in_array($pricing_table, $valid_tables, true)) {
				wp_send_json_error(array('message' => __('Invalid pricing table specified.', 'wrc-pricing-tables')));
			}

			$option_key   = $pricing_table . '_option';
			$table_option = get_option($option_key);
			$table_option = is_array($table_option) ? $table_option : array();

			$table_option['enable'] = $enable_val;
			update_option($option_key, $table_option);

			wp_send_json_success(array(
				'packtable' => $pricing_table,
				'enable'    => $enable_val,
			));
		}
	}
}

WRCPT_Process_Options::get_instances();
