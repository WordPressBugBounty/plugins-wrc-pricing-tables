<?php
/**
 * Elementor Widget: WRC Pricing Table.
 *
 * Displays any saved WRC Pricing Table with optional per-instance
 * layout & display overrides without modifying saved database options.
 *
 * @package WRC Pricing Tables
 * @link    https://www.realwebcare.com/
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

if (!class_exists('WRCPT_Elementor_Widget') && class_exists('\Elementor\Widget_Base')) {
	class WRCPT_Elementor_Widget extends \Elementor\Widget_Base {

		/**
		 * Widget unique slug.
		 *
		 * @return string
		 */
		public function get_name(): string {
			return 'wrc_pricing_table';
		}

		/**
		 * Widget display title.
		 *
		 * @return string
		 */
		public function get_title(): string {
			return esc_html__('WRC Pricing Table', 'wrc-pricing-tables');
		}

		/**
		 * Widget icon class.
		 *
		 * @return string
		 */
		public function get_icon(): string {
			return 'eicon-price-table';
		}

		/**
		 * Widget panel categories.
		 *
		 * @return string[]
		 */
		public function get_categories(): array {
			return array('general');
		}

		/**
		 * Widget search keywords.
		 *
		 * @return string[]
		 */
		public function get_keywords(): array {
			return array('pricing', 'table', 'price', 'comparison', 'plan', 'wrc');
		}

		/**
		 * Frontend style dependencies loaded inside Elementor preview and frontend.
		 *
		 * @return string[]
		 */
		public function get_style_depends(): array {
			return array('wrcptfront');
		}

		/**
		 * Register widget controls.
		 *
		 * @return void
		 */
		protected function register_controls(): void {
			$tables       = WRCPT_Integrations_Helper::get_tables_for_selector();
			$edit_url     = admin_url('admin.php?page=wrcpt-menu');
			$template_url = admin_url('admin.php?page=wrcpt-template');

			$select_options = array(
				'' => esc_html__('— Select a Pricing Table —', 'wrc-pricing-tables'),
			);
			foreach ($tables as $id => $label) {
				$select_options[(string) $id] = $label;
			}

			$default_table_id = !empty($tables) ? (string) array_key_first($tables) : '';

			$override_bool_options = array(
				''    => esc_html__('Use Table Default', 'wrc-pricing-tables'),
				'yes' => esc_html__('Yes', 'wrc-pricing-tables'),
				'no'  => esc_html__('No', 'wrc-pricing-tables'),
			);

			$this->start_controls_section(
				'wrcpt_section_content',
				array(
					'label' => esc_html__('Pricing Table', 'wrc-pricing-tables'),
					'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
				)
			);

			if (empty($tables)) {
				$this->add_control(
					'wrcpt_no_tables_notice',
					array(
						'type'            => \Elementor\Controls_Manager::RAW_HTML,
						'raw'             => sprintf(
							/* translators: %s: Link to the Add Template admin page */
							wp_kses_post(__('No pricing tables found yet. <a href="%s" target="_blank" rel="noopener noreferrer">Create your first table from Templates</a>.', 'wrc-pricing-tables')),
							esc_url($template_url)
						),
						'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
					)
				);
			}

			$this->add_control(
				'table_id',
				array(
					'label'   => esc_html__('Select Pricing Table', 'wrc-pricing-tables'),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => $select_options,
					'default' => $default_table_id,
				)
			);

			$this->add_control(
				'wrcpt_edit_tables_link',
				array(
					'type'            => \Elementor\Controls_Manager::RAW_HTML,
					'raw'             => sprintf(
						'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
						esc_url($edit_url),
						esc_html__('Edit Pricing Tables', 'wrc-pricing-tables')
					),
					'content_classes' => 'elementor-descriptor',
				)
			);

			$this->end_controls_section();

			$this->start_controls_section(
				'wrcpt_section_overrides',
				array(
					'label' => esc_html__('Layout & Display Overrides', 'wrc-pricing-tables'),
					'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
				)
			);

			$this->add_control(
				'wrcpt_overrides_note',
				array(
					'type'            => \Elementor\Controls_Manager::RAW_HTML,
					'raw'             => esc_html__('Optional: Leave any field empty or set to "Use Table Default" to inherit the saved table settings. Overrides apply to this widget instance only.', 'wrc-pricing-tables'),
					'content_classes' => 'elementor-descriptor',
				)
			);

			$this->add_control(
				'maxcol',
				array(
					'label'       => esc_html__('Number of Columns per Row', 'wrc-pricing-tables'),
					'type'        => \Elementor\Controls_Manager::NUMBER,
					'min'         => 1,
					'max'         => 12,
					'step'        => 1,
					'default'     => '',
					'placeholder' => esc_html__('Default', 'wrc-pricing-tables'),
				)
			);

			$this->add_control(
				'cwidth',
				array(
					'label'       => esc_html__('Container Width', 'wrc-pricing-tables'),
					'type'        => \Elementor\Controls_Manager::TEXT,
					'default'     => '',
					'placeholder' => esc_html__('e.g. 100% or 900px', 'wrc-pricing-tables'),
				)
			);

			$this->add_control(
				'autocol',
				array(
					'label'   => esc_html__('Disable Auto Column Width', 'wrc-pricing-tables'),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => $override_bool_options,
					'default' => '',
				)
			);

			$this->add_control(
				'colgap',
				array(
					'label'       => esc_html__('Space Between Columns (%)', 'wrc-pricing-tables'),
					'type'        => \Elementor\Controls_Manager::NUMBER,
					'min'         => 0,
					'step'        => 0.5,
					'default'     => '',
					'placeholder' => esc_html__('Default', 'wrc-pricing-tables'),
					'condition'   => array(
						'autocol' => 'yes',
					),
				)
			);

			$this->add_control(
				'ftcap',
				array(
					'label'   => esc_html__('Enable Caption Column', 'wrc-pricing-tables'),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => $override_bool_options,
					'default' => '',
				)
			);

			$this->add_control(
				'capwidth',
				array(
					'label'       => esc_html__('Caption Column Width (%)', 'wrc-pricing-tables'),
					'type'        => \Elementor\Controls_Manager::NUMBER,
					'min'         => 1,
					'max'         => 90,
					'step'        => 0.5,
					'default'     => '',
					'placeholder' => esc_html__('Default', 'wrc-pricing-tables'),
					'condition'   => array(
						'ftcap' => 'yes',
					),
				)
			);

			$this->add_control(
				'encol',
				array(
					'label'   => esc_html__('Enlarge Column on Hover', 'wrc-pricing-tables'),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => $override_bool_options,
					'default' => '',
				)
			);

			$this->add_control(
				'colshad',
				array(
					'label'   => esc_html__('Enable Column Shadow', 'wrc-pricing-tables'),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => $override_bool_options,
					'default' => '',
				)
			);

			$this->add_control(
				'entips',
				array(
					'label'   => esc_html__('Enable Feature Tooltips', 'wrc-pricing-tables'),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => $override_bool_options,
					'default' => '',
				)
			);

			$this->add_control(
				'enribs',
				array(
					'label'   => esc_html__('Enable Package Ribbons', 'wrc-pricing-tables'),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => $override_bool_options,
					'default' => '',
				)
			);

			$this->add_control(
				'nltab',
				array(
					'label'   => esc_html__('Open Link in New Tab', 'wrc-pricing-tables'),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => $override_bool_options,
					'default' => '',
				)
			);

			$this->end_controls_section();
		}

		/**
		 * Render widget output on frontend and in Elementor preview.
		 *
		 * @return void
		 */
		protected function render(): void {
			$settings = $this->get_settings_for_display();
			$table_id = isset($settings['table_id']) ? absint($settings['table_id']) : 0;

			wp_enqueue_style('wrcptfront');
			wp_enqueue_style('wrcptFonts');

			if ($table_id === 0) {
				if (class_exists('\Elementor\Plugin') && \Elementor\Plugin::$instance->editor->is_edit_mode()) {
					?>
					<div class="wrcpt-builder-placeholder">
						<span class="wrcpt-builder-placeholder-title"><?php esc_html_e('WRC Pricing Table', 'wrc-pricing-tables'); ?></span>
						<span class="wrcpt-builder-placeholder-desc"><?php esc_html_e('Please select a pricing table from the widget settings panel.', 'wrc-pricing-tables'); ?></span>
					</div>
					<?php
				}
				return;
			}

			$atts = array_merge(
				array('id' => $table_id),
				WRCPT_Integrations_Helper::sanitize_overrides($settings)
			);

			echo WRCPT_Shortcode::get_instances()->wrcpt_pricing_table_shortcode($atts); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output is escaped inside WRCPT_Process_Shortcode.
		}
	}
}
