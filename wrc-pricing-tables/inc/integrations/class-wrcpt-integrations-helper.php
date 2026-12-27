<?php
/**
 * Shared Integration Helper for Elementor, Gutenberg & Shortcode Overrides.
 *
 * Reads existing pricing tables from wp_options without modifying core storage
 * and sanitizes optional per-instance display/layout override attributes.
 *
 * @package WRC Pricing Tables
 * @link    https://www.realwebcare.com/
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

if (!class_exists('WRCPT_Integrations_Helper')) {
	class WRCPT_Integrations_Helper {

		/**
		 * Whitelist of supported per-instance override option keys.
		 *
		 * @return string[]
		 */
		public static function get_override_keys(): array {
			return array(
				'maxcol',
				'cwidth',
				'autocol',
				'colgap',
				'ftcap',
				'capwidth',
				'encol',
				'colshad',
				'entips',
				'enribs',
				'nltab',
			);
		}

		/**
		 * Returns saved pricing tables formatted for select dropdowns.
		 *
		 * @return array<int, string> Map of table ID => "Table Name (ID: X)".
		 */
		public static function get_tables_for_selector(): array {
			$raw_tables = (string) get_option('wrcpt_packageTables', '');
			$raw_ids    = (string) get_option('wrcpt_packageIDs', '');

			if ($raw_tables === '' || $raw_ids === '') {
				return array();
			}

			$tables  = array_map('trim', explode(', ', $raw_tables));
			$ids     = array_map('trim', explode(', ', $raw_ids));
			$options = array();

			foreach ($ids as $index => $id) {
				$table_id = absint($id);
				if ($table_id > 0 && isset($tables[$index]) && $tables[$index] !== '') {
					$slug               = sanitize_text_field($tables[$index]);
					$display_slug       = (string) preg_replace('/^wrcpt_/', '', $slug);
					$name               = ucwords(str_replace('_', ' ', $display_slug));
					$options[$table_id] = sprintf(
						/* translators: 1: Table name, 2: Table ID */
						__('%1$s (ID: %2$d)', 'wrc-pricing-tables'),
						$name,
						$table_id
					);
				}
			}

			return $options;
		}

		/**
		 * Returns saved pricing tables as value/label pairs for Gutenberg SelectControl.
		 *
		 * @return array<int, array<string, int|string>>
		 */
		public static function get_tables_for_block(): array {
			$tables = self::get_tables_for_selector();
			$items  = array();

			foreach ($tables as $id => $label) {
				$items[] = array(
					'value' => absint($id),
					'label' => $label,
				);
			}

			return $items;
		}

		/**
		 * Sanitizes optional per-instance layout/display overrides.
		 *
		 * Empty or omitted keys are intentionally excluded so the table's
		 * saved database option applies unchanged.
		 *
		 * @param array<string, mixed> $raw Raw attribute values.
		 * @return array<string, int|float|string>
		 */
		public static function sanitize_overrides(array $raw): array {
			$overrides = array();

			$bool_keys = array(
				'autocol',
				'ftcap',
				'encol',
				'colshad',
				'entips',
				'enribs',
				'nltab',
			);

			foreach ($bool_keys as $key) {
				if (!isset($raw[$key])) {
					continue;
				}
				$value = strtolower(trim(sanitize_text_field((string) $raw[$key])));
				if ($value === 'yes' || $value === 'no') {
					$overrides[$key] = $value;
				}
			}

			if (isset($raw['maxcol'])) {
				$raw_maxcol = trim((string) $raw['maxcol']);
				if ($raw_maxcol !== '' && is_numeric($raw_maxcol)) {
					$overrides['maxcol'] = max(1, min(12, absint($raw_maxcol)));
				}
			}

			if (isset($raw['cwidth'])) {
				$raw_cwidth = trim(sanitize_text_field((string) $raw['cwidth']));
				if ($raw_cwidth !== '' && preg_match('/^([0-9]+(?:\.[0-9]+)?)\s*(px|%)?$/i', $raw_cwidth, $matches)) {
					$unit                = isset($matches[2]) && $matches[2] !== '' ? strtolower($matches[2]) : '%';
					$overrides['cwidth'] = $matches[1] . $unit;
				}
			}

			if (isset($raw['colgap'])) {
				$raw_colgap = trim((string) $raw['colgap']);
				if ($raw_colgap !== '' && is_numeric($raw_colgap)) {
					$overrides['colgap'] = max(0, (float) $raw_colgap);
				}
			}

			if (isset($raw['capwidth'])) {
				$raw_capwidth = trim((string) $raw['capwidth']);
				if ($raw_capwidth !== '' && is_numeric($raw_capwidth)) {
					$cap_val = (float) $raw_capwidth;
					if ($cap_val > 0 && $cap_val < 100) {
						$overrides['capwidth'] = $cap_val;
					}
				}
			}

			return $overrides;
		}
	}
}
