<?php
/**
 * Class WRCPT_Process
 *
 * This class handles the processing and management of pricing tables in the WordPress admin area.
 * It is responsible for displaying the list of tables, managing their settings, and providing
 * additional functionality such as announcements, instructions, and modal dialogs for user interactions.
 * 
 * @package WRC Pricing Tables v2.8.1 - 28 December, 2026
 * @link https://www.realwebcare.com/
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

if (!class_exists('WRCPT_Process')) {
	class WRCPT_Process
	{

		private static $instance;
		private $get_functions;

		public function __construct()
		{
			// Access the Functions
			$this->get_functions = WRCPT_Init_Functions::get_instances();

			$this->wrcpt_process_news_ticker();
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
		 * Renders the main "All Pricing Tables" admin screen.
		 * (Legacy method name retained for backward compatibility.)
		 * 
		 * Displays the list of existing pricing tables, their shortcodes, template selector,
		 * status (active/inactive), and action links (edit columns, edit features, preview, delete).
		 * Also shows the "Add Template" button, optimization tools, and welcome message when no tables exist.
		 * 
		 * @return void
		 */
		public function wrcpt_process_news_ticker()
		{
			$package_table = get_option('wrcpt_packageTables');
			$package_ids = get_option('wrcpt_packageIDs');
			$flag = 0;
			$templates = array(
				'temp1' => 'Template 1',
				'temp2' => 'Template 2',
				'temp3' => 'Template 3',
				'temp4' => 'Template 4',
				'temp5' => 'Template 5',
				'temp6' => 'Template 6',
				'temp7' => 'Template 7',
				'temp8' => 'Template 8',
				'temp9' => 'Template 9',
				'temp10' => 'Template 10',
				'temp11' => 'Template 11',
				'temp12' => 'Template 12',
				'temp13' => 'Template 13',
				'temp14' => 'Template 14',
				'temp15' => 'Template 15',
				'temp16' => 'Template 16',
				'temp17' => 'Template 17',
				'temp18' => 'Template 18',
				'temp19' => 'Template 19',
				'temp20' => 'Template 20',
				'temp21' => 'Template 21',
				'temp0' => 'Default'
			);
			?>
			<div class="wrap">
				<div id="add_new_table" class="postbox-container">
					<h2 class="main-header"><?php esc_html_e('Pricing Tables', 'wrc-pricing-tables'); ?>
						<a href="?page=wrcpt-template" id="new_table" class="add-new-h2 wrcpt-primary-cta">
							<svg viewBox="0 0 20 20" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
								<line x1="10" y1="4" x2="10" y2="16" />
								<line x1="4" y1="10" x2="16" y2="10" />
							</svg>
							<span><?php esc_html_e('Add Template', 'wrc-pricing-tables'); ?></span>
						</a>
					</h2>
					<?php
					/* Display Pricing Table Lists*/
					if ($package_table) {
						$table_lists = explode(', ', $package_table);
						$active_lists = $this->get_functions->wrcpt_published_tables_count($table_lists);
						$inactive_lists = count($table_lists) - $active_lists;
						$id_lists = explode(', ', $package_ids);
						?>
						<div class="table_list">
							<div class="wrcpt-list-toolbar">
								<div class="wrcpt-toolbar-left">
									<ul class="subsubsub wrcpt-filter-tabs">
										<li class="all is-current" data-filter="all"><button type="button" class="wrcpt-filter-btn"><?php esc_html_e('All', 'wrc-pricing-tables'); ?> <span class="count" id="wrcpt-count-all"><?php echo esc_html(count($table_lists)); ?></span></button></li>
										<li class="publish" data-filter="active"><button type="button" class="wrcpt-filter-btn"><?php esc_html_e('Active', 'wrc-pricing-tables'); ?> <span class="count" id="wrcpt-count-active"><?php echo esc_html($active_lists); ?></span></button></li>
										<li class="unpublish" data-filter="inactive"><button type="button" class="wrcpt-filter-btn"><?php esc_html_e('Inactive', 'wrc-pricing-tables'); ?> <span class="count" id="wrcpt-count-inactive"><?php echo esc_html($inactive_lists); ?></span></button></li>
									</ul>
									<label class="wrcpt-mobile-select-all" for="wrcpt-select-all-mobile">
										<input type="checkbox" id="wrcpt-select-all-mobile" class="wrcpt-row-check-input" />
										<span><?php esc_html_e('Select All', 'wrc-pricing-tables'); ?></span>
									</label>
								</div>
								<div id="wrcpt-bulk-bar" class="wrcpt-bulk-bar" style="display:none;">
									<span class="wrcpt-bulk-count-badge"><span id="wrcpt-selected-count">0</span> <?php esc_html_e('selected', 'wrc-pricing-tables'); ?></span>
									<button type="button" id="wrcpt-bulk-clear" class="wrcpt-bulk-clear-btn"><?php esc_html_e('Clear', 'wrc-pricing-tables'); ?></button>
									<button type="button" id="wrcpt-bulk-delete-btn" class="button wrcpt-bulk-delete-btn">
										<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
											<polyline points="3 6 5 6 21 6" />
											<path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
											<path d="M10 11v6M14 11v6M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2" />
										</svg>
										<span class="wrcpt-bulk-delete-label"><?php esc_html_e('Delete Selected', 'wrc-pricing-tables'); ?></span>
									</button>
								</div>
							</div>
							<form id='wrcpt_edit_form' method="post" action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" enctype="multipart/form-data">
								<input type="hidden" name="wrcpt_edit_process" value="editprocess" />
								<table id="wrcpt_list" class="form-table wrcpt-modern-table">
									<div id="form-messages">
										<button type="button" class="wrcpt_close">
											<span aria-hidden="true"><a><i class="dashicons dashicons-dismiss blackcross"></i></a></span>
										</button>
										<i class="start-icon dashicons dashicons-yes-alt"></i>
										<?php echo wp_kses_post(sprintf(__('<strong>Well done!</strong> You have successfully Updated Your Pricing Table Settings.', 'wrc-pricing-tables'))); ?>
									</div>
									<thead>
										<tr>
											<th class="wrcpt-th-check" style="width:4%">
												<input type="checkbox" id="wrcpt-select-all" class="wrcpt-row-check-input" aria-label="<?php esc_attr_e('Select all visible pricing tables', 'wrc-pricing-tables'); ?>" />
											</th>
											<th class="wrcpt-th-id" style="width:6%"><?php esc_html_e('ID', 'wrc-pricing-tables'); ?></th>
											<th class="wrcpt-th-name" style="width:33%"><?php esc_html_e('Table Name', 'wrc-pricing-tables'); ?></th>
											<th class="wrcpt-th-shortcode" style="width:24%"><?php esc_html_e('Shortcode', 'wrc-pricing-tables'); ?></th>
											<th class="wrcpt-th-template" style="width:15%"><?php esc_html_e('Template', 'wrc-pricing-tables'); ?></th>
											<th class="wrcpt-th-visible" style="width:10%"><?php esc_html_e('Visible', 'wrc-pricing-tables'); ?></th>
											<th class="wrcpt-th-action" style="width:8%"><?php esc_html_e('Action', 'wrc-pricing-tables'); ?></th>
										</tr>
									</thead><?php
									foreach ($table_lists as $key => $list) {
										$list = isset($list) ? sanitize_text_field($list) : '';
										$table_key = wrcpt_table_option_key($list);
										$list_item = ucwords(str_replace('_', ' ', (string) preg_replace('/^wrcpt_/', '', $list)));
										$package_lists = $table_key !== '' ? get_option($table_key) : '';
										$package_feature = $table_key !== '' ? get_option($table_key . '_feature') : '';
										$packageCombine = $table_key !== '' ? get_option($table_key . '_option') : '';
										$package_item = $package_lists ? explode(', ', $package_lists) : array();
										$packageCount = count($package_item);
										$packageID = isset($id_lists[$key]) ? $id_lists[$key] : ($key + 1);
										$tableId = $key + 1;
										$t_templ = 'temp0';
										if (isset($packageCombine['templ']) && $packageCombine['templ'] != '') {
											$t_templ = sanitize_text_field($packageCombine['templ']);
										}
										$is_enabled = (isset($packageCombine['enable']) && $packageCombine['enable'] === 'yes');
										$row_status = $is_enabled ? 'active' : 'inactive';
										if ($package_feature && $package_lists && $packageCount > 0) {
											$flag = 1; ?>
											<tbody id="wrcpt_<?php echo esc_attr($list); ?>" class="table_todo" data-status="<?php echo esc_attr($row_status); ?>">
												<tr <?php if ($tableId % 2 == 0) { echo 'class="alt"'; } ?>>
													<td class="wrcpt-td-check">
														<input type="checkbox" class="wrcpt-row-checkbox wrcpt-row-check-input" value="<?php echo esc_attr($list); ?>" aria-label="<?php echo esc_attr(sprintf(__('Select %s', 'wrc-pricing-tables'), $list_item)); ?>" />
													</td>
													<td class="wrcpt-td-id"><span class="wrcpt-id-badge"><?php echo esc_html($tableId); ?></span></td>
													<td class="table_name" id="<?php echo esc_attr($list); ?>">
														<div class="wrcpt-table-title-wrap">
															<span class="wrcpt-table-title"><?php echo esc_html($list_item); ?></span>
															<span class="wrcpt-table-meta">
																<?php
																/* translators: %d: Number of columns in the pricing table */
																printf(esc_html(_n('%d column', '%d columns', $packageCount, 'wrc-pricing-tables')), absint($packageCount));
																?>
															</span>
														</div>
													</td>
													<td class="shortcode">
														<div class="tooltip wrcpt-shortcode-pill" onclick="myFunction(<?php echo esc_attr($tableId); ?>)" onmouseout="outFunc(<?php echo esc_attr($tableId); ?>)">
															<input id="myInput-<?php echo esc_attr($tableId); ?>" type="text" name="wrc_shortcode" class="wrc_shortcode" readonly="readonly" value="<?php echo esc_attr('[wrc-pricing-table id="' . $packageID . '"]'); ?>" aria-label="<?php esc_attr_e('Shortcode', 'wrc-pricing-tables'); ?>">
															<span class="wrcpt-copy-icon" aria-hidden="true">
																<span class="dashicons dashicons-clipboard"></span>
															</span>
															<span class="tooltiptext" id="myTooltip-<?php echo esc_attr($tableId); ?>"><?php esc_html_e('Click to Copy Shortcode!', 'wrc-pricing-tables'); ?></span>
														</div>
													</td>
													<td class="wrcpt-td-template">
														<div class="temp_choice">
															<select name="wrcpt-template" class="wrcpt-template" aria-label="<?php esc_attr_e('Select Template', 'wrc-pricing-tables'); ?>" onChange="wrcpttemplate('<?php echo esc_attr($list); ?>', this.options[this.selectedIndex].value)">
																<?php foreach ($templates as $value => $label) : ?>
																	<option value="<?php echo esc_attr($value); ?>" <?php selected($t_templ, $value); ?>>
																		<?php echo esc_html($label); ?>
																	</option>
																<?php endforeach; ?>
															</select>
														</div>
													</td>
													<td class="wrc-status">
														<label class="wrcpt-switch" title="<?php echo esc_attr($is_enabled ? __('Active — Click to hide', 'wrc-pricing-tables') : __('Inactive — Click to enable', 'wrc-pricing-tables')); ?>">
															<input
																type="checkbox"
																class="wrcpt-visibility-toggle"
																role="switch"
																data-table="<?php echo esc_attr($list); ?>"
																aria-label="<?php echo esc_attr(sprintf(__('Toggle visibility for %s', 'wrc-pricing-tables'), $list_item)); ?>"
																<?php checked($is_enabled); ?>
															/>
															<span class="wrcpt-switch-slider" aria-hidden="true"></span>
														</label>
													</td>
													<td class="wrcpt-td-action">
														<button
															type="button"
															class="wrcpt-action-kebab"
															aria-haspopup="menu"
															aria-expanded="false"
															aria-label="<?php echo esc_attr(sprintf(__('Actions for %s', 'wrc-pricing-tables'), $list_item)); ?>"
															data-table="<?php echo esc_attr($list); ?>"
															data-pcount="<?php echo esc_attr($packageCount); ?>"
															data-packid="<?php echo esc_attr($packageID); ?>"
															data-ready="1"
														>
															<svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false">
																<circle cx="10" cy="4" r="1.75" fill="currentColor" />
																<circle cx="10" cy="10" r="1.75" fill="currentColor" />
																<circle cx="10" cy="16" r="1.75" fill="currentColor" />
															</svg>
														</button>
													</td>
												</tr>
											</tbody><?php
										} else {
											$flag = 0; ?>
											<tbody id="wrcpt_<?php echo esc_attr($list); ?>" class="table_todo" data-status="inactive">
												<tr <?php if ($tableId % 2 == 0) { echo 'class="alt"'; } ?>>
													<td class="wrcpt-td-check">
														<input type="checkbox" class="wrcpt-row-checkbox wrcpt-row-check-input" value="<?php echo esc_attr($list); ?>" aria-label="<?php echo esc_attr(sprintf(__('Select %s', 'wrc-pricing-tables'), $list_item)); ?>" />
													</td>
													<td class="wrcpt-td-id"><span class="wrcpt-id-badge"><?php echo esc_html($tableId); ?></span></td>
													<td class="table_name" id="<?php echo esc_attr($list); ?>">
														<div class="wrcpt-table-title-wrap">
															<span class="wrcpt-table-title"><?php echo esc_html($list_item); ?></span>
															<span class="wrcpt-table-meta is-draft"><?php esc_html_e('Setup required', 'wrc-pricing-tables'); ?></span>
														</div>
													</td>
													<td class="wrcpt_notice">
														<span><?php echo wp_kses(__('Open the <strong>Action (⋮)</strong> menu on the right and click <strong>Add Features</strong> first, then configure your columns to generate the <strong>SHORTCODE</strong>.', 'wrc-pricing-tables'), array('strong' => array())); ?></span>
													</td>
													<td class="wrcpt-td-template"><span class="wrcpt-not-ready-badge"><?php esc_html_e('Not Ready', 'wrc-pricing-tables'); ?></span></td>
													<td class="wrc-status">
														<label class="wrcpt-switch is-disabled" title="<?php esc_attr_e('Add features and columns first', 'wrc-pricing-tables'); ?>">
															<input type="checkbox" disabled="disabled" aria-label="<?php esc_attr_e('Inactive', 'wrc-pricing-tables'); ?>" />
															<span class="wrcpt-switch-slider" aria-hidden="true"></span>
														</label>
													</td>
													<td class="wrcpt-td-action">
														<button
															type="button"
															class="wrcpt-action-kebab"
															aria-haspopup="menu"
															aria-expanded="false"
															aria-label="<?php echo esc_attr(sprintf(__('Actions for %s', 'wrc-pricing-tables'), $list_item)); ?>"
															data-table="<?php echo esc_attr($list); ?>"
															data-pcount="0"
															data-packid="<?php echo esc_attr($packageID); ?>"
															data-ready="0"
														>
															<svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false">
																<circle cx="10" cy="4" r="1.75" fill="currentColor" />
																<circle cx="10" cy="10" r="1.75" fill="currentColor" />
																<circle cx="10" cy="16" r="1.75" fill="currentColor" />
															</svg>
														</button>
													</td>
												</tr>
											</tbody><?php
										}
									} ?>
								</table>
								<?php if ($package_table && $flag == 1) { ?>
									<button type="button" id="reset-shortcode" name="reset_shortcode" class="button button-secondary wrcpt-utility-btn" onclick="wrcptresetshortcode()">
										<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
											<polyline points="23 4 23 10 17 10" />
											<polyline points="1 20 1 14 7 14" />
											<path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15" />
										</svg>
										<span><?php esc_html_e('Regenerate Shortcode', 'wrc-pricing-tables'); ?></span>
									</button>
								<?php } ?>
							</form>
							<?php if ($package_table && $flag == 1) { ?>
								<form id="wrcpt_optimize_form" method="post" action="">
									<input type="hidden" name="wrcpt_optimize" value="1">
									<button type="button" id="wrcpt_optimize" class="button button-secondary wrcpt-utility-btn float-right" onclick="wrcptoptimizetables()">
										<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
											<path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83" />
										</svg>
										<span><?php esc_html_e('Optimize Pricing Tables', 'wrc-pricing-tables'); ?></span>
									</button>
								</form>
							<?php } ?>
							<?php
							$upcount = $this->get_functions->wrcpt_count_unuseful_package_options();
							if ($upcount > 0) {
								/* translators: %d: Number of unnecessary package options that were created */
								echo '<div id="message" class="notice-warning notice">' . wp_kses_post(sprintf(__('<strong>Alert!</strong> %d unnecessary package options have been created unintentionally! Click on <strong>Optimize Pricing Tables</strong> button to clear.', 'wrc-pricing-tables'), esc_attr($upcount))) . '</div>';
							}
							if ($this->get_functions->wrcpt_has_legacy_options()) {
								?>
								<div id="wrcpt-legacy-cleanup-bar" class="wrcpt-legacy-cleanup-bar" role="status">
									<div class="wrcpt-legacy-cleanup-content">
										<span class="dashicons dashicons-database-remove wrcpt-legacy-cleanup-icon" aria-hidden="true"></span>
										<div class="wrcpt-legacy-cleanup-text">
											<strong><?php esc_html_e('Legacy pre-2.8.1 options retained for rollback safety', 'wrc-pricing-tables'); ?></strong>
											<span><?php esc_html_e('Your pricing tables have been safely migrated to the new wrcpt_ database format. Once you have verified everything works, you can optionally clean up the old unprefixed keys.', 'wrc-pricing-tables'); ?></span>
										</div>
									</div>
									<button type="button" id="wrcpt-cleanup-legacy-btn" class="button button-secondary wrcpt-legacy-cleanup-btn">
										<?php esc_html_e('Clean Up Legacy Data', 'wrc-pricing-tables'); ?>
									</button>
								</div>
								<?php
							}
							?>
						</div>
						<?php
						/* If no pricing table available */
					} else {
						$flag = 0;
						?>
						<div class="table_list">
							<p class="get_started">
								<?php
								echo wp_kses_post(
									sprintf(
										/* translators: 
										%1$s: Plugin name (WRC Pricing Tables), 
										%2$s: URL to the Add Template page, 
										%3$s: URL to the Help page, 
										%4$s: URL to the WordPress support thread 
										*/
										__('
										Welcome to our plugin, %1$s! It looks like you haven\'t added any tables yet. Don\'t worry, we\'ve got you covered! Just click on the <a href="%2$s"><strong>Add Template</strong></a> button to get started. You\'ll find 20+ ready-made templates to choose from. Simply select one and click on the <strong>Create Table</strong> button to instantly create your pricing table!<br /><br />If you have any questions or need further assistance beyond what\'s covered in the help <a href="%3$s"><strong>page</strong></a>, please don\'t hesitate to <a href="%4$s" target="_blank"><strong>contact us</strong></a> via the WordPress support thread. We\'re here to provide you with the support you need.', 'wrc-pricing-tables'),
										'<strong>WRC Pricing Tables</strong>',
										esc_url(admin_url("admin.php?page=wrcpt-template")),
										esc_url(admin_url("admin.php?page=wrcpt-help")),
										esc_url("https://wordpress.org/support/plugin/wrc-pricing-tables/")
									)
								);
								?>
							</p>
						</div>
						<?php
					} ?>
				</div><!-- End postbox-container --><?php

				// Modal
				$this->wrcpt_modal_message();

				if ($package_table && $flag == 1) { ?>
					<div id="wrcpt-list-footer" class="wrcpt-list-footer">
						<?php
						$this->wrcpt_quick_display_guide();
						$this->wrcpt_pro_upsell_banner();
						?>
					</div>
				<?php } ?>
			</div>
			<?php
		}

		/**
		 * Displays modal messages for confirmation and loading states in the WordPress admin area.
		 * 
		 * @return void
		 */
		public function wrcpt_modal_message() {
			?>
			<div id="wrcpt-modal" class="wrcpt-modal" role="status" aria-live="polite" style="display:none;">
				<div class="wrcpt-modal-content">
					<div class="wrcpt-status-indicator is-loading"><span class="wrcpt-status-spinner" aria-hidden="true"></span></div>
					<p class="wrcpt-status-text"><?php esc_html_e('The changes are being updated. Please wait...', 'wrc-pricing-tables'); ?></p>
				</div>
			</div>
			<?php
		}

		/**
		 * Outputs the "Quick Display Guide" card below the Pricing Tables list.
		 *
		 * @return void
		 */
		public function wrcpt_quick_display_guide(): void {
			?>
			<section class="wrcpt-display-guide" aria-labelledby="wrcpt-display-guide-title">
				<div class="wrcpt-display-guide-header">
					<h3 id="wrcpt-display-guide-title"><?php esc_html_e('Quick Display Guide', 'wrc-pricing-tables'); ?></h3>
					<p><?php esc_html_e('Show your saved pricing tables anywhere on your site using any method below.', 'wrc-pricing-tables'); ?></p>
				</div>
				<div class="wrcpt-display-guide-grid">
					<div class="wrcpt-guide-card">
						<div class="wrcpt-guide-card-top">
							<span class="wrcpt-guide-icon dashicons dashicons-shortcode" aria-hidden="true"></span>
							<span class="wrcpt-guide-step"><?php esc_html_e('Method 1', 'wrc-pricing-tables'); ?></span>
						</div>
						<h4><?php esc_html_e('Shortcode', 'wrc-pricing-tables'); ?></h4>
						<p>
							<?php
							printf(
								/* translators: 1: shortcode example, 2: placeholder table ID */
								wp_kses(
									__('Copy %1$s from the table above and paste it into any post, page, or widget area. Replace %2$s with your table ID.', 'wrc-pricing-tables'),
									array('code' => array(), 'strong' => array())
								),
								'<code>[wrc-pricing-table id=&quot;X&quot;]</code>',
								'<strong>"X"</strong>'
							);
							?>
						</p>
					</div>
					<div class="wrcpt-guide-card">
						<div class="wrcpt-guide-card-top">
							<span class="wrcpt-guide-icon dashicons dashicons-layout" aria-hidden="true"></span>
							<span class="wrcpt-guide-step"><?php esc_html_e('Method 2', 'wrc-pricing-tables'); ?></span>
						</div>
						<h4><?php esc_html_e('Elementor Widget', 'wrc-pricing-tables'); ?></h4>
						<p>
							<?php
							printf(
								/* translators: %s: Elementor widget name */
								wp_kses(
									__('Edit a page with Elementor, search for %s in the left widgets panel, drag it onto your page, and select your saved pricing table.', 'wrc-pricing-tables'),
									array('strong' => array())
								),
								'<strong>WRC Pricing Table</strong>'
							);
							?>
						</p>
					</div>
					<div class="wrcpt-guide-card">
						<div class="wrcpt-guide-card-top">
							<span class="wrcpt-guide-icon dashicons dashicons-block-default" aria-hidden="true"></span>
							<span class="wrcpt-guide-step"><?php esc_html_e('Method 3', 'wrc-pricing-tables'); ?></span>
						</div>
						<h4><?php esc_html_e('Gutenberg Block', 'wrc-pricing-tables'); ?></h4>
						<p>
							<?php
							printf(
								/* translators: %s: Gutenberg block name */
								wp_kses(
									__('Open the Block Editor, click the + icon to add a new block, then search for %s. Insert the block, select your saved pricing table, and preview live.', 'wrc-pricing-tables'),
									array('strong' => array())
								),
								'<strong>WRC Pricing Table</strong>'
							);
							?>
						</p>
					</div>
				</div>
				<p class="wrcpt-display-guide-note">
					<?php
					printf(
						/* translators: 1: Help/Guide page URL, 2: Support page URL */
						wp_kses_post(__('Need more help? Visit the <a href="%1$s">Guide</a> or contact <a href="%2$s" target="_blank" rel="noopener noreferrer">Support</a>.', 'wrc-pricing-tables')),
						esc_url(admin_url('admin.php?page=wrcpt-help')),
						esc_url('https://www.realwebcare.com/support')
					);
					?>
				</p>
			</section>
			<?php
		}

		/**
		 * Outputs the full-width Pro Upgrade Banner card below the Quick Display Guide.
		 *
		 * @return void
		 */
		public function wrcpt_pro_upsell_banner(): void {
			?>
			<div class="wrcpt-pro-upsell-banner">
				<div class="wrcpt-upsell-content">
					<h3><?php esc_html_e('Unlock More Power with WRC Pricing Tables Ultimate!', 'wrc-pricing-tables'); ?></h3>
					<p><?php esc_html_e('60+ ready-made templates, pricing toggles, feature categorization, star ratings, PayPal buttons, import/export & more.', 'wrc-pricing-tables'); ?></p>
				</div>
				<a href="<?php echo esc_url('https://www.realwebcare.com/item/wordpress-responsive-pricing-table-ultimate/'); ?>" target="_blank" rel="noopener noreferrer" class="wrcpt-upsell-btn"><?php esc_html_e('Upgrade Now', 'wrc-pricing-tables'); ?></a>
			</div>
			<?php
		}
	}
}

WRCPT_Process::get_instances();
