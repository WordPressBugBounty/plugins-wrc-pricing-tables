(function (wp) {
	'use strict';

	if (!wp || !wp.blocks || !wp.element || !wp.blockEditor || !wp.components) {
		return;
	}

	var registerBlockType = wp.blocks.registerBlockType;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var Placeholder = wp.components.Placeholder;
	var ExternalLink = wp.components.ExternalLink;
	var ServerSideRender = wp.serverSideRender
		? (wp.serverSideRender.default || wp.serverSideRender)
		: null;
	var __ = wp.i18n.__;

	var blockData = window.wrcptBlockData || {};
	var savedTables = Array.isArray(blockData.tables) ? blockData.tables : [];
	var editUrl = blockData.editUrl || '';
	var templateUrl = blockData.templateUrl || '';

	var tableOptions = [
		{ value: '0', label: __('— Select a Pricing Table —', 'wrc-pricing-tables') }
	].concat(
		savedTables.map(function (item) {
			return {
				value: String(item.value),
				label: item.label
			};
		})
	);

	var boolOverrideOptions = [
		{ value: '', label: __('Use Table Default', 'wrc-pricing-tables') },
		{ value: 'yes', label: __('Yes', 'wrc-pricing-tables') },
		{ value: 'no', label: __('No', 'wrc-pricing-tables') }
	];

	function createSelectOverride(label, key, attributes, setAttributes) {
		return el(SelectControl, {
			label: label,
			value: attributes[key] || '',
			options: boolOverrideOptions,
			onChange: function (value) {
				var next = {};
				next[key] = value;
				setAttributes(next);
			},
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true
		});
	}

	function createTextOverride(label, key, placeholder, type, attributes, setAttributes) {
		return el(TextControl, {
			label: label,
			type: type || 'text',
			value: attributes[key] || '',
			placeholder: placeholder,
			onChange: function (value) {
				var next = {};
				next[key] = value;
				setAttributes(next);
			},
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true
		});
	}

	registerBlockType('wrc-pricing-tables/pricing-table', {
		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var tableId = parseInt(attributes.tableId, 10) || 0;
			var blockProps = useBlockProps({
				className: 'wrcpt-block-editor-wrap'
			});

			var onSelectTable = function (value) {
				setAttributes({ tableId: parseInt(value, 10) || 0 });
			};

			var inspector = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{
						title: __('Pricing Table Settings', 'wrc-pricing-tables'),
						initialOpen: true
					},
					el(SelectControl, {
						label: __('Select Pricing Table', 'wrc-pricing-tables'),
						value: String(tableId),
						options: tableOptions,
						onChange: onSelectTable,
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true
					}),
					savedTables.length === 0 && templateUrl
						? el(
							'p',
							{ className: 'components-base-control__help' },
							__('No pricing tables found yet. ', 'wrc-pricing-tables'),
							el(
								ExternalLink,
								{ href: templateUrl },
								__('Create a table from Templates', 'wrc-pricing-tables')
							)
						)
						: null,
					editUrl
						? el(
							'p',
							{ className: 'components-base-control__help' },
							el(
								ExternalLink,
								{ href: editUrl },
								__('Edit Pricing Tables', 'wrc-pricing-tables')
							)
						)
						: null
				),
				el(
					PanelBody,
					{
						title: __('Layout & Display Overrides', 'wrc-pricing-tables'),
						initialOpen: false
					},
					el(
						'p',
						{ className: 'components-base-control__help' },
						__('Leave any field empty or set to "Use Table Default" to inherit the saved table settings. Overrides apply to this block instance only.', 'wrc-pricing-tables')
					),
					createTextOverride(
						__('Number of Columns per Row', 'wrc-pricing-tables'),
						'maxcol',
						__('Default (1–12)', 'wrc-pricing-tables'),
						'number',
						attributes,
						setAttributes
					),
					createTextOverride(
						__('Container Width', 'wrc-pricing-tables'),
						'cwidth',
						__('e.g. 100% or 900px', 'wrc-pricing-tables'),
						'text',
						attributes,
						setAttributes
					),
					createSelectOverride(
						__('Disable Auto Column Width', 'wrc-pricing-tables'),
						'autocol',
						attributes,
						setAttributes
					),
					attributes.autocol === 'yes'
						? createTextOverride(
							__('Space Between Columns (%)', 'wrc-pricing-tables'),
							'colgap',
							__('Default', 'wrc-pricing-tables'),
							'number',
							attributes,
							setAttributes
						)
						: null,
					createSelectOverride(
						__('Enable Caption Column', 'wrc-pricing-tables'),
						'ftcap',
						attributes,
						setAttributes
					),
					attributes.ftcap === 'yes'
						? createTextOverride(
							__('Caption Column Width (%)', 'wrc-pricing-tables'),
							'capwidth',
							__('Default', 'wrc-pricing-tables'),
							'number',
							attributes,
							setAttributes
						)
						: null,
					createSelectOverride(
						__('Enlarge Column on Hover', 'wrc-pricing-tables'),
						'encol',
						attributes,
						setAttributes
					),
					createSelectOverride(
						__('Enable Column Shadow', 'wrc-pricing-tables'),
						'colshad',
						attributes,
						setAttributes
					),
					createSelectOverride(
						__('Enable Feature Tooltips', 'wrc-pricing-tables'),
						'entips',
						attributes,
						setAttributes
					),
					createSelectOverride(
						__('Enable Package Ribbons', 'wrc-pricing-tables'),
						'enribs',
						attributes,
						setAttributes
					),
					createSelectOverride(
						__('Open Link in New Tab', 'wrc-pricing-tables'),
						'nltab',
						attributes,
						setAttributes
					)
				)
			);

			var canvas;
			if (!tableId) {
				canvas = el(
					Placeholder,
					{
						icon: 'editor-table',
						label: __('WRC Pricing Table', 'wrc-pricing-tables'),
						instructions: savedTables.length > 0
							? __('Select a saved pricing table to display.', 'wrc-pricing-tables')
							: __('No pricing tables found yet. Create one from Templates first.', 'wrc-pricing-tables')
					},
					savedTables.length > 0
						? el(SelectControl, {
							label: __('Select Pricing Table', 'wrc-pricing-tables'),
							hideLabelFromVision: true,
							value: String(tableId),
							options: tableOptions,
							onChange: onSelectTable,
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true
						})
						: (templateUrl
							? el(
								ExternalLink,
								{ href: templateUrl },
								__('Create a table from Templates', 'wrc-pricing-tables')
							)
							: null)
				);
			} else if (ServerSideRender) {
				canvas = el(ServerSideRender, {
					block: 'wrc-pricing-tables/pricing-table',
					attributes: attributes
				});
			} else {
				canvas = el(
					'div',
					{ className: 'wrcpt-builder-placeholder' },
					__('WRC Pricing Table', 'wrc-pricing-tables')
				);
			}

			return el(Fragment, null, inspector, el('div', blockProps, canvas));
		},

		save: function () {
			return null;
		}
	});
})(window.wp);
