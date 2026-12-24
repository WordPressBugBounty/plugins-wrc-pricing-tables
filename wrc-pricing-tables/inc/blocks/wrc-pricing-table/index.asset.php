<?php
/**
 * Block editor asset manifest for WRC Pricing Table block.
 *
 * @package WRC Pricing Tables
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

return array(
	'dependencies' => array(
		'wp-blocks',
		'wp-element',
		'wp-block-editor',
		'wp-components',
		'wp-server-side-render',
		'wp-i18n',
	),
	'version'      => defined('WRCPT_PLUGIN_VERSION') ? WRCPT_PLUGIN_VERSION : '1.0.0',
);
