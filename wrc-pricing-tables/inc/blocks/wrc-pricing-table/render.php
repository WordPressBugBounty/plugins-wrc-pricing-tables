<?php
/**
 * Server-side render callback for the WRC Pricing Table Gutenberg block.
 *
 * @package WRC Pricing Tables
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Block content.
 * @var WP_Block             $block      Block instance.
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

$table_id = isset($attributes['tableId']) ? absint($attributes['tableId']) : 0;

if ($table_id === 0) {
	if (current_user_can('edit_posts') || current_user_can('manage_options')) {
		$wrapper_attributes = get_block_wrapper_attributes(array('class' => 'wrcpt-block-wrapper'));
		?>
		<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
			<div class="wrcpt-builder-placeholder">
				<span class="wrcpt-builder-placeholder-title"><?php esc_html_e('WRC Pricing Table', 'wrc-pricing-tables'); ?></span>
				<span class="wrcpt-builder-placeholder-desc"><?php esc_html_e('Select a pricing table from the block settings sidebar.', 'wrc-pricing-tables'); ?></span>
			</div>
		</div>
		<?php
	}
	return;
}

$overrides = class_exists('WRCPT_Integrations_Helper')
	? WRCPT_Integrations_Helper::sanitize_overrides(is_array($attributes) ? $attributes : array())
	: array();

$atts = array_merge(
	array('id' => $table_id),
	$overrides
);

wp_enqueue_style('wrcptfront');
wp_enqueue_style('wrcptFonts');

$wrapper_attributes = get_block_wrapper_attributes(array('class' => 'wrcpt-block-wrapper'));
?>
<div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php echo WRCPT_Shortcode::get_instances()->wrcpt_pricing_table_shortcode($atts); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output is escaped inside WRCPT_Process_Shortcode. ?>
</div>
