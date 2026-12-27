/*!
 * WRC Pricing Tables v2.8.1 - 28 December, 2026
 * by @realwebcare - https://www.realwebcare.com
 */
jQuery(document).ready(function ($) {
	$('.wrcpt-notice .wrcpt-close-icon').on('click', function () {
		$(this).closest('.wrcpt-notice').fadeOut(300, function () {
			$(this).remove();
		});
	});

	var $activeKebabBtn = null;

	function wrcptCloseActionMenu(restoreFocus) {
		var $menu = $('#wrcpt-floating-action-menu');
		if ($menu.length) {
			$menu.remove();
		}
		if ($activeKebabBtn && $activeKebabBtn.length) {
			$activeKebabBtn.attr('aria-expanded', 'false').removeClass('is-open');
			if (restoreFocus) {
				$activeKebabBtn.focus();
			}
		}
		$activeKebabBtn = null;
	}

	function wrcptUpdateBulkSelectionUI() {
		var $allRows = $('#wrcpt_list tbody.table_todo');
		if (!$allRows.length) {
			$('#wrcpt-bulk-bar').hide();
			$('#wrcpt-select-all, #wrcpt-select-all-mobile').prop({checked: false, indeterminate: false});
			return;
		}

		$allRows.each(function () {
			var $tb = $(this);
			var checked = $tb.find('.wrcpt-row-checkbox').is(':checked');
			$tb.toggleClass('is-selected', checked);
		});

		var $visibleChecks = $allRows.filter(':visible').find('.wrcpt-row-checkbox');
		var visibleTotal = $visibleChecks.length;
		var visibleChecked = $visibleChecks.filter(':checked').length;
		var allCheckedCount = $allRows.find('.wrcpt-row-checkbox:checked').length;

		var allVisibleSelected = visibleTotal > 0 && visibleChecked === visibleTotal;
		var someVisibleSelected = visibleChecked > 0 && visibleChecked < visibleTotal;

		$('#wrcpt-select-all, #wrcpt-select-all-mobile')
			.prop('checked', allVisibleSelected)
			.prop('indeterminate', someVisibleSelected);

		if (allCheckedCount > 0) {
			$('#wrcpt-selected-count').text(allCheckedCount);
			$('.wrcpt-bulk-delete-label').text((wrcptajax.bulk_delete_btn || 'Delete Selected') + ' (' + allCheckedCount + ')');
			$('#wrcpt-bulk-bar').stop(true, true).fadeIn(140);
		} else {
			$('#wrcpt-selected-count').text('0');
			$('.wrcpt-bulk-delete-label').text(wrcptajax.bulk_delete_btn || 'Delete Selected');
			$('#wrcpt-bulk-bar').stop(true, true).fadeOut(120);
		}
	}

	function wrcptRenderEmptyTableListState() {
		$('#wrcpt-list-footer').remove();
		var tmplUrl = (wrcptajax && wrcptajax.template_url) ? wrcptajax.template_url : 'admin.php?page=wrcpt-template';
		var helpUrl = (wrcptajax && wrcptajax.help_url) ? wrcptajax.help_url : 'admin.php?page=wrcpt-help';
		var supUrl = (wrcptajax && wrcptajax.support_url) ? wrcptajax.support_url : 'https://wordpress.org/support/plugin/wrc-pricing-tables/';

		var $p = $('<p class="get_started"></p>');
		$p.append(
			'Welcome to our plugin, <strong>WRC Pricing Tables</strong>! It looks like you haven\'t added any tables yet. Don\'t worry, we\'ve got you covered! Just click on the ',
			$('<a>', {href: tmplUrl}).append($('<strong>', {text: 'Add Template'})),
			' button to get started. You\'ll find 20+ ready-made templates to choose from. Simply select one and click on the <strong>Create Table</strong> button to instantly create your pricing table!<br /><br />If you have any questions or need further assistance beyond what\'s covered in the help ',
			$('<a>', {href: helpUrl}).append($('<strong>', {text: 'page'})),
			', please don\'t hesitate to ',
			$('<a>', {href: supUrl, target: '_blank', rel: 'noopener noreferrer'}).append($('<strong>', {text: 'contact us'})),
			' via the WordPress support thread. We\'re here to provide you with the support you need.'
		);

		$('.table_list').empty().append($p);
	}

	function wrcptRefreshStatusCountsAndFilter() {
		var $rows = $('#wrcpt_list tbody.table_todo');
		if (!$rows.length) {
			wrcptUpdateBulkSelectionUI();
			return;
		}
		var totalCount = $rows.length;
		var activeCount = $rows.filter('[data-status="active"]').length;
		var inactiveCount = totalCount - activeCount;

		$('#wrcpt-count-all').text(totalCount);
		$('#wrcpt-count-active').text(activeCount);
		$('#wrcpt-count-inactive').text(inactiveCount);

		var currentFilter = $('.wrcpt-filter-tabs li.is-current').attr('data-filter') || 'all';
		if (currentFilter === 'active') {
			$rows.hide().filter('[data-status="active"]').show();
		} else if (currentFilter === 'inactive') {
			$rows.hide().filter('[data-status="inactive"]').show();
		} else {
			$rows.show();
		}

		// Uncheck any hidden rows so filtered-out tables cannot be deleted accidentally.
		$rows.filter(':hidden').find('.wrcpt-row-checkbox').prop('checked', false);
		wrcptUpdateBulkSelectionUI();
	}

	// Select All (respects currently visible rows under All / Active / Inactive)
	$(document).on('change.wrcptBulkAll', '#wrcpt-select-all, #wrcpt-select-all-mobile', function () {
		var isChecked = $(this).is(':checked');
		$('#wrcpt_list tbody.table_todo:visible .wrcpt-row-checkbox').prop('checked', isChecked);
		wrcptUpdateBulkSelectionUI();
	});

	// Individual row checkbox toggle
	$(document).on('change.wrcptBulkRow', '#wrcpt_list .wrcpt-row-checkbox', function () {
		wrcptUpdateBulkSelectionUI();
	});

	// Clear bulk selection
	$(document).on('click.wrcptBulkClear', '#wrcpt-bulk-clear', function (e) {
		e.preventDefault();
		$('#wrcpt_list .wrcpt-row-checkbox').prop('checked', false);
		wrcptUpdateBulkSelectionUI();
	});

	// Bulk Delete Selected Tables
	$(document).on('click.wrcptBulkDelete', '#wrcpt-bulk-delete-btn', function (e) {
		e.preventDefault();
		wrcptCloseActionMenu(false);

		var slugs = [];
		$('#wrcpt_list tbody.table_todo:visible .wrcpt-row-checkbox:checked').each(function () {
			var val = $(this).val();
			if (val) {
				slugs.push(val);
			}
		});

		if (!slugs.length) {
			return;
		}

		var count = slugs.length;
		var confirmMsg = count === 1
			? 'Are you sure you want to permanently delete the 1 selected pricing table and all of its columns and settings? This action cannot be undone.'
			: 'Are you sure you want to permanently delete the ' + count + ' selected pricing tables and all of their columns and settings? This action cannot be undone.';

		wrcptConfirm(
			confirmMsg,
			function () {
				wrcptShowStatusModal(wrcptajax.bulk_deleting_msg || wrcptajax.deleting_message, 'loading');

				$.ajax({
					type: 'POST',
					url: wrcptajax.ajaxurl,
					dataType: 'json',
					data: {
						action: 'wrcpt_bulk_delete_pricing_tables',
						packtables: slugs,
						nonce: wrcptajax.nonce
					},
					success: function (res) {
						wrcptHideStatusModal();

						if (!res || !res.success) {
							var errMsg = (res && res.data && res.data.message) ? res.data.message : wrcptajax.error_message;
							wrcptShowToast(errMsg, 'error');
							return;
						}

						var deletedList = (res.data && Array.isArray(res.data.deleted)) ? res.data.deleted : slugs;
						$.each(deletedList, function (_, slug) {
							$('#wrcpt_' + slug).remove();
						});

						var $remainingRows = $('#wrcpt_list tbody.table_todo');
						if (!$remainingRows.length || (res.data && res.data.remaining === 0)) {
							wrcptRenderEmptyTableListState();
						} else {
							$remainingRows.each(function (idx) {
								var rowNum = idx + 1;
								var $tb = $(this);
								$tb.find('.wrcpt-id-badge').text(rowNum);
								$tb.find('tr').toggleClass('alt', rowNum % 2 === 0);
							});
							if ($remainingRows.find('.wrcpt-action-kebab[data-ready="1"]').length === 0) {
								$('#reset-shortcode, #wrcpt_optimize_form, #wrcpt-list-footer').remove();
							}
							wrcptRefreshStatusCountsAndFilter();
						}

						var toastMsg = (res.data && res.data.message) ? res.data.message : wrcptajax.deleting_success;
						wrcptShowToast(toastMsg, 'success');
					},
					error: function () {
						wrcptHideStatusModal();
						wrcptShowToast(wrcptajax.error_message, 'error');
					}
				});
			},
			{
				title: wrcptajax.bulk_delete_title || 'Delete Selected Pricing Tables',
				type: 'danger',
				confirmText: (wrcptajax.bulk_delete_btn || 'Delete Selected') + ' (' + count + ')'
			}
		);
	});

	// All / Active / Inactive filter tabs
	$(document).on('click.wrcptFilter', '.wrcpt-filter-tabs .wrcpt-filter-btn', function (e) {
		e.preventDefault();
		wrcptCloseActionMenu(false);
		var $li = $(this).closest('li');
		$li.siblings().removeClass('is-current');
		$li.addClass('is-current');
		wrcptRefreshStatusCountsAndFilter();
	});

	// Live AJAX Visibility Toggle Switch
	$(document).on('change.wrcptToggle', '.wrcpt-visibility-toggle', function () {
		var $checkbox = $(this);
		var $switchWrap = $checkbox.closest('.wrcpt-switch');
		var $tbody = $checkbox.closest('tbody.table_todo');
		var ptable = $checkbox.attr('data-table') || '';
		var isChecked = $checkbox.is(':checked');
		var prevStatus = isChecked ? 'inactive' : 'active';
		var nextStatus = isChecked ? 'active' : 'inactive';

		if (!ptable) {
			return;
		}

		$checkbox.prop('disabled', true);
		$switchWrap.addClass('is-saving');

		$.ajax({
			type: 'POST',
			url: wrcptajax.ajaxurl,
			dataType: 'json',
			data: {
				action: 'wrcpt_toggle_table_visibility',
				packtable: ptable,
				enable: isChecked ? 'yes' : 'no',
				nonce: wrcptajax.nonce
			},
			success: function (res) {
				$checkbox.prop('disabled', false);
				$switchWrap.removeClass('is-saving');

				if (res && res.success) {
					$tbody.attr('data-status', nextStatus);
					$switchWrap.attr('title', isChecked ? (wrcptajax.status_active || 'Active') : (wrcptajax.status_inactive || 'Inactive'));
					wrcptRefreshStatusCountsAndFilter();
					wrcptShowToast(
						isChecked ? (wrcptajax.toast_activated || 'Table activated') : (wrcptajax.toast_deactivated || 'Table deactivated'),
						'success'
					);
				} else {
					$checkbox.prop('checked', !isChecked);
					$tbody.attr('data-status', prevStatus);
					var errMsg = (res && res.data && res.data.message) ? res.data.message : (wrcptajax.toggle_error || wrcptajax.error_message);
					wrcptShowToast(errMsg, 'error');
				}
			},
			error: function () {
				$checkbox.prop('disabled', false).prop('checked', !isChecked);
				$switchWrap.removeClass('is-saving');
				$tbody.attr('data-status', prevStatus);
				wrcptShowToast(wrcptajax.toggle_error || wrcptajax.error_message, 'error');
			}
		});
	});

	// Floating 3-Dot Kebab Action Dropdown Menu
	$(document).on('click.wrcptKebab', '.wrcpt-action-kebab', function (e) {
		e.preventDefault();
		e.stopPropagation();

		var $btn = $(this);
		if ($activeKebabBtn && $activeKebabBtn[0] === $btn[0]) {
			wrcptCloseActionMenu(false);
			return;
		}

		wrcptCloseActionMenu(false);
		$activeKebabBtn = $btn;
		$btn.attr('aria-expanded', 'true').addClass('is-open');

		var ptable = $btn.attr('data-table') || '';
		var pcount = parseInt($btn.attr('data-pcount'), 10) || 0;
		var packid = parseInt($btn.attr('data-packid'), 10) || 0;
		var isReady = $btn.attr('data-ready') === '1';

		var iconColumns = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="18" rx="1"/><rect x="14" y="3" width="7" height="18" rx="1"/></svg>';
		var iconFeatures = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>';
		var iconPreview = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
		var iconDelete = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>';

		var itemsHtml = '';
		if (isReady) {
			itemsHtml += '<button type="button" class="wrcpt-action-menu-item" role="menuitem" data-act="columns">' + iconColumns + '<span>' + (wrcptajax.menu_edit_columns || 'Edit Columns') + '</span></button>';
			itemsHtml += '<button type="button" class="wrcpt-action-menu-item" role="menuitem" data-act="features">' + iconFeatures + '<span>' + (wrcptajax.menu_edit_features || 'Edit Features') + '</span></button>';
			itemsHtml += '<button type="button" class="wrcpt-action-menu-item" role="menuitem" data-act="preview">' + iconPreview + '<span>' + (wrcptajax.menu_preview || 'Preview') + '</span></button>';
		} else {
			itemsHtml += '<button type="button" class="wrcpt-action-menu-item" role="menuitem" data-act="features">' + iconFeatures + '<span>' + (wrcptajax.menu_add_features || 'Add Features') + '</span></button>';
		}
		itemsHtml += '<div class="wrcpt-action-menu-divider" role="separator"></div>';
		itemsHtml += '<button type="button" class="wrcpt-action-menu-item is-danger" role="menuitem" data-act="delete">' + iconDelete + '<span>' + (wrcptajax.menu_delete || 'Delete') + '</span></button>';

		var $menu = $('<div id="wrcpt-floating-action-menu" class="wrcpt-floating-action-menu" role="menu">' + itemsHtml + '</div>');
		$('body').append($menu);

		var rect = $btn[0].getBoundingClientRect();
		var menuW = $menu.outerWidth() || 184;
		var menuH = $menu.outerHeight() || 176;
		var left = Math.max(12, Math.min(window.innerWidth - menuW - 12, rect.right - menuW));
		var spaceBelow = window.innerHeight - rect.bottom;
		var top = (spaceBelow < menuH + 12 && rect.top > menuH + 12) ? (rect.top - menuH - 6) : (rect.bottom + 6);

		$menu.css({top: top + 'px', left: left + 'px'});

		$menu.on('click', '.wrcpt-action-menu-item', function (ev) {
			ev.preventDefault();
			var act = $(this).attr('data-act');
			var triggerRef = $btn[0];
			wrcptCloseActionMenu(false);

			if (act === 'columns') {
				wrcpteditpackages(pcount, ptable);
			} else if (act === 'features') {
				wrcptOpenFeatureModal(ptable, {trigger: triggerRef, fromColumns: false});
			} else if (act === 'preview') {
				if (triggerRef && typeof triggerRef.focus === 'function') {
					triggerRef.focus();
				}
				wrcptviewpack(packid, ptable);
			} else if (act === 'delete') {
				wrcptdeletetable(ptable);
			}
		});
	});

	$(document).on('click.wrcptKebabOutside', function (e) {
		if ($('#wrcpt-floating-action-menu').length && !$(e.target).closest('#wrcpt-floating-action-menu, .wrcpt-action-kebab').length) {
			wrcptCloseActionMenu(false);
		}
	});

	$(document).on('keydown.wrcptKebabEsc', function (e) {
		if (e.key === 'Escape' && $('#wrcpt-floating-action-menu').length) {
			e.stopPropagation();
			wrcptCloseActionMenu(true);
		}
	});

	$(window).on('scroll.wrcptKebab resize.wrcptKebab', function () {
		if ($('#wrcpt-floating-action-menu').length) {
			wrcptCloseActionMenu(false);
		}
	});
});

/* Modern Reusable Custom Dialog Helper (replaces native alert/confirm) */
function wrcptShowDialog(options) {
	options = options || {};
	var title = options.title || (options.isConfirm ? 'Please Confirm' : 'Notice');
	var message = options.message || '';
	var type = options.type || (options.isConfirm ? 'warning' : 'info');
	var isConfirm = Boolean(options.isConfirm);
	var confirmText = options.confirmText || (isConfirm ? 'Confirm' : 'OK');
	var cancelText = options.cancelText || 'Cancel';
	var iconClass = type === 'danger' ? 'dashicons-trash' : (type === 'warning' ? 'dashicons-warning' : 'dashicons-info-outline');
	var triggerEl = document.activeElement;

	jQuery('#wrcpt-dialog-overlay').remove();

	var $overlay = jQuery('<div>', {
		id: 'wrcpt-dialog-overlay',
		'class': 'wrcpt-dialog-overlay',
		role: isConfirm ? 'alertdialog' : 'dialog',
		'aria-modal': 'true',
		'aria-labelledby': 'wrcpt-dialog-title',
		'aria-describedby': 'wrcpt-dialog-message'
	});

	var $card = jQuery('<div>', {'class': 'wrcpt-dialog-card'});
	var $header = jQuery('<div>', {'class': 'wrcpt-dialog-header'});
	var $icon = jQuery('<span>', {
		'class': 'wrcpt-dialog-icon is-' + type,
		'aria-hidden': 'true'
	}).append(jQuery('<span>', {'class': 'dashicons ' + iconClass}));
	var $title = jQuery('<h3>', {id: 'wrcpt-dialog-title', 'class': 'wrcpt-dialog-title', text: title});

	$header.append($icon, $title);

	var $body = jQuery('<div>', {'class': 'wrcpt-dialog-body'}).append(
		jQuery('<p>', {id: 'wrcpt-dialog-message', 'class': 'wrcpt-dialog-message', text: message})
	);

	var $footer = jQuery('<div>', {'class': 'wrcpt-dialog-footer'});
	var $confirmBtn = jQuery('<button>', {
		type: 'button',
		'class': 'button wrcpt-dialog-confirm-btn' + (type === 'danger' ? ' is-danger' : ' button-primary'),
		text: confirmText
	});

	function closeDialog() {
		$overlay.remove();
		if (jQuery('#wrcpt-feature-modal-overlay').length === 0) {
			jQuery('body').removeClass('wrcpt-modal-open');
		}
		if (triggerEl && typeof triggerEl.focus === 'function') {
			triggerEl.focus();
		}
	}

	if (isConfirm) {
		var $cancelBtn = jQuery('<button>', {
			type: 'button',
			'class': 'button button-secondary wrcpt-dialog-cancel-btn',
			text: cancelText
		});
		$cancelBtn.on('click', function () {
			closeDialog();
			if (typeof options.onCancel === 'function') {
				options.onCancel();
			}
		});
		$footer.append($cancelBtn);
	}

	$confirmBtn.on('click', function () {
		closeDialog();
		if (typeof options.onConfirm === 'function') {
			options.onConfirm();
		}
	});

	$footer.append($confirmBtn);
	$card.append($header, $body, $footer);
	$overlay.append($card);
	jQuery('body').append($overlay).addClass('wrcpt-modal-open');
	$confirmBtn.focus();
}

function wrcptConfirm(message, onConfirm, options) {
	wrcptShowDialog(jQuery.extend({
		isConfirm: true,
		message: message,
		onConfirm: onConfirm
	}, options || {}));
}

function wrcptAlert(message, options) {
	wrcptShowDialog(jQuery.extend({
		isConfirm: false,
		message: message
	}, options || {}));
}

/* Unified Modern Loading / Status Modal (#wrcpt-modal) */
function wrcptShowStatusModal(message, state) {
	state = state || 'loading';
	var $modal = jQuery('#wrcpt-modal');
	if (!$modal.length) {
		$modal = jQuery(
			'<div id="wrcpt-modal" class="wrcpt-modal" role="status" aria-live="polite" style="display:none;">' +
			'<div class="wrcpt-modal-content"></div>' +
			'</div>'
		);
		jQuery('body').append($modal);
	}
	var indicatorHtml = '';
	if (state === 'success') {
		indicatorHtml = '<div class="wrcpt-status-indicator is-success"><span class="dashicons dashicons-yes" aria-hidden="true"></span></div>';
	} else if (state === 'error') {
		indicatorHtml = '<div class="wrcpt-status-indicator is-error"><span class="dashicons dashicons-warning" aria-hidden="true"></span></div>';
	} else {
		indicatorHtml = '<div class="wrcpt-status-indicator is-loading"><span class="wrcpt-status-spinner" aria-hidden="true"></span></div>';
	}
	var $content = $modal.find('.wrcpt-modal-content');
	$content.empty().append(indicatorHtml).append(jQuery('<p>', {'class': 'wrcpt-status-text', text: message || ''}));
	$modal.removeClass('hide').stop(true, true).fadeIn(180);
}

function wrcptHideStatusModal(callback) {
	var $modal = jQuery('#wrcpt-modal');
	if ($modal.length) {
		$modal.stop(true, true).fadeOut(200, function () {
			if (typeof callback === 'function') {
				callback();
			}
		});
	} else if (typeof callback === 'function') {
		callback();
	}
}

/* Lightweight Modern Toast Notification System (Sonner/shadcn-style) */
function wrcptShowToast(message, type) {
	type = type || 'info';
	var $viewport = jQuery('#wrcpt-toast-viewport');
	if (!$viewport.length) {
		$viewport = jQuery('<div id="wrcpt-toast-viewport" class="wrcpt-toast-viewport" aria-live="polite" aria-atomic="false"></div>');
		jQuery('body').append($viewport);
	}

	var iconSvg = '';
	if (type === 'success') {
		iconSvg = '<svg class="wrcpt-toast-icon is-success" viewBox="0 0 20 20" width="18" height="18" fill="none" aria-hidden="true"><circle cx="10" cy="10" r="8.5" fill="#dcfce7" stroke="#16a34a" stroke-width="1.5"/><path d="M6.5 10.3l2.2 2.2 4.8-5" stroke="#15803d" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	} else if (type === 'error') {
		iconSvg = '<svg class="wrcpt-toast-icon is-error" viewBox="0 0 20 20" width="18" height="18" fill="none" aria-hidden="true"><circle cx="10" cy="10" r="8.5" fill="#fee2e2" stroke="#dc2626" stroke-width="1.5"/><path d="M10 6.2v4.4M10 13.6h.01" stroke="#b91c1c" stroke-width="1.9" stroke-linecap="round"/></svg>';
	} else {
		iconSvg = '<svg class="wrcpt-toast-icon is-info" viewBox="0 0 20 20" width="18" height="18" fill="none" aria-hidden="true"><circle cx="10" cy="10" r="8.5" fill="#dbeafe" stroke="#2563eb" stroke-width="1.5"/><path d="M10 9.2v4.4M10 6.4h.01" stroke="#1d4ed8" stroke-width="1.9" stroke-linecap="round"/></svg>';
	}

	var $toast = jQuery('<div class="wrcpt-toast is-' + type + '" role="status"></div>');
	var $msg = jQuery('<span class="wrcpt-toast-text"></span>').text(message || '');
	var $close = jQuery(
		'<button type="button" class="wrcpt-toast-close" aria-label="' + ((typeof wrcptajax !== 'undefined' && wrcptajax.close_label) ? wrcptajax.close_label : 'Close') + '">' +
		'<svg viewBox="0 0 16 16" width="13" height="13" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 4l8 8M12 4l-8 8"/></svg>' +
		'</button>'
	);

	$toast.append(iconSvg, $msg, $close);
	$viewport.append($toast);

	// Cap visible stack to 4 toasts
	var $allToasts = $viewport.children('.wrcpt-toast');
	if ($allToasts.length > 4) {
		$allToasts.first().remove();
	}

	requestAnimationFrame(function () {
		$toast.addClass('is-visible');
	});

	var dismissTimer = null;
	function dismissToast() {
		if ($toast.hasClass('is-leaving')) {
			return;
		}
		$toast.addClass('is-leaving').removeClass('is-visible');
		setTimeout(function () {
			$toast.remove();
		}, 220);
	}

	function startTimer() {
		dismissTimer = setTimeout(dismissToast, 3200);
	}

	$toast.on('mouseenter', function () {
		if (dismissTimer) {
			clearTimeout(dismissTimer);
		}
	}).on('mouseleave', function () {
		startTimer();
	});

	$close.on('click', function (e) {
		e.preventDefault();
		if (dismissTimer) {
			clearTimeout(dismissTimer);
		}
		dismissToast();
	});

	startTimer();
}

/* copy shorcode on click */
function myFunction(id) {
	"use strict";
	var copyText = document.getElementById("myInput-" + id);
	var tooltip = document.getElementById("myTooltip-" + id);
	var copiedToastMsg = (typeof wrcptajax !== 'undefined' && wrcptajax.toast_copied) ? wrcptajax.toast_copied : "Shortcode copied!";

	if (copyText !== null) {
		copyText.select();
		copyText.setSelectionRange(0, 99999);
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(copyText.value).then(function () {
				if (tooltip !== null) {
					tooltip.innerHTML = "Copied!";
				}
				wrcptShowToast(copiedToastMsg, "success");
			}).catch(function () {
				document.execCommand("copy");
				if (tooltip !== null) {
					tooltip.innerHTML = "Copied!";
				}
				wrcptShowToast(copiedToastMsg, "success");
			});
		} else {
			document.execCommand("copy");
			if (tooltip !== null) {
				tooltip.innerHTML = "Copied!";
			}
			wrcptShowToast(copiedToastMsg, "success");
		}
	}
}

function outFunc(id) {
	"use strict";
	var tooltip = document.getElementById("myTooltip-" + id);
	if (tooltip !== null) {
		tooltip.innerHTML = "Click to Copy Shortcode!";
	}
}

function wrcpteditpackages(pcount, ptable) {
	wrcptShowStatusModal(wrcptajax.columns_message, 'loading');

	jQuery.ajax({
		type: 'POST',
		url: wrcptajax.ajaxurl,
		data: {
			action: 'wrcpt_edit_pricing_packages',
			packtable: ptable,
			nonce: wrcptajax.nonce
		},
		success: function (data) {
			setTimeout(function () {
				wrcptShowStatusModal(wrcptajax.columns_success, 'success');

				setTimeout(function () {
					var linkid = '#wrcpt_list';

					jQuery(linkid).removeClass('wrcpt-modern-table').html('');
					jQuery(".wrcpt-list-toolbar").hide();
					jQuery(".table_list .subsubsub").hide();
					jQuery("#new_table").hide();
					jQuery('#reset-shortcode').hide();
					jQuery('#wrcpt-list-footer').hide();
					jQuery('#wrcpt-sidebar').hide();
					jQuery('#wrcpt_optimize').hide();
					jQuery(linkid).append(data);
					jQuery(".collapse").hide();
					// Collapse all package details (keep jQuery UI Accordion intact)
					jQuery(".collapse").off("click.wrcptCollapse").on("click.wrcptCollapse", function () {
						jQuery(".column_container, .package_advance").each(function () {
							var $acc = jQuery(this);
							if (!$acc.hasClass("ui-accordion")) {
								$acc.accordion({
									collapsible: true,
									active: false,
									heightStyle: "content"
								});
							}
							$acc.find("> h3.ptitle.ui-accordion-header")
								.removeClass("ui-accordion-header-active ui-state-active ui-corner-top")
								.addClass("ui-state-default ui-corner-all")
								.attr({"aria-expanded": "false", "aria-selected": "false"})
								.find(".ui-accordion-header-icon")
								.removeClass("ui-icon-triangle-1-s")
								.addClass("ui-icon-triangle-1-e");
							$acc.find("> .ui-accordion-content")
								.removeClass("ui-accordion-content-active")
								.attr("aria-hidden", "true")
								.stop(true, true)
								.hide();
							$acc.accordion("option", "active", false);
						});
						jQuery(".collapse").hide();
						jQuery(".expand").show();
					});

					// Expand all package details (preserve native jQuery UI Accordion classes, icons & spacing)
					jQuery(".expand").off("click.wrcptExpand").on("click.wrcptExpand", function () {
						jQuery(".column_container, .package_advance").each(function () {
							var $acc = jQuery(this);
							if (!$acc.hasClass("ui-accordion")) {
								$acc.accordion({
									collapsible: true,
									active: false,
									heightStyle: "content"
								});
							}
							$acc.find("> h3.ptitle.ui-accordion-header")
								.removeClass("ui-state-default ui-corner-all")
								.addClass("ui-accordion-header-active ui-state-active ui-corner-top")
								.attr({"aria-expanded": "true", "aria-selected": "true"})
								.find(".ui-accordion-header-icon")
								.removeClass("ui-icon-triangle-1-e")
								.addClass("ui-icon-triangle-1-s");
							$acc.find("> .ui-accordion-content")
								.addClass("ui-accordion-content-active")
								.attr("aria-hidden", "false")
								.stop(true, true)
								.show();
						});
						jQuery(".expand").hide();
						jQuery(".collapse").show();
					});
					jQuery("#auto_column").click(function () {
						if (jQuery("#auto_column").is(":checked")) {
							jQuery("label#margin_right").slideDown("slow");
							jQuery("input#column_space").slideDown("slow");
							if (jQuery("#feature_caption").is(":checked")) {
								jQuery("label#cap_col_width").slideDown("slow");
								jQuery("input#cap_column_width").slideDown("slow");
							}
						} else {
							jQuery("label#margin_right").slideUp("slow");
							jQuery("input#column_space").slideUp("slow");
							jQuery("label#cap_col_width").slideUp("slow");
							jQuery("input#cap_column_width").slideUp("slow");
						}
					});
					if (jQuery("#auto_column").is(":checked")) {
						jQuery("label#margin_right").css("display", "block");
						jQuery("input#column_space").css("display", "block");
					}
					jQuery("#feature_caption").click(function () {
						if (jQuery("#feature_caption").is(":checked") && jQuery("#auto_column").is(":checked")) {
							jQuery("label#cap_col_width").slideDown("slow");
							jQuery("input#cap_column_width").slideDown("slow");
						} else {
							jQuery("label#cap_col_width").slideUp("slow");
							jQuery("input#cap_column_width").slideUp("slow");
						}
					});
					if (jQuery("#feature_caption").is(":checked") && jQuery("#auto_column").is(":checked")) {
						jQuery("label#cap_col_width").css("display", "block");
						jQuery("input#cap_column_width").css("display", "block");
					}
					if (pcount == 1) {
						jQuery('#wrcpt-1 #delPackage').attr('id', 'delDisable');
						jQuery('#wrcpt-1 #hidePack').attr('class', 'inactive');
					}
					jQuery(".table_list").css("width", "100%");
					jQuery("#add_new_table h2").text("Edit Pricing Table");
					jQuery(".postbox-container").css("width", "100%");
					jQuery(function () {
						jQuery('#sortable_column').sortable({
							cancel: ".column_container",
							stop: function () {
								wrcptRenumberFeatureCheckboxes();
							}
						});
					});
					jQuery(".package_details").css("cursor", "move");
					jQuery('#accordion_advance').accordion({
						collapsible: true,
						active: false,
						heightStyle: "content"
					});
					for (i = 1; i <= pcount; i++) {
						jQuery('#accordion' + i).accordion({
							collapsible: true,
							active: false,
							heightStyle: "content"
						});
						if (jQuery('#showPack' + i + ' input').val() == 'hide') {
							jQuery('#accordion' + i).hide();
						}
					}
					jQuery('.title_color').wpColorPicker();
					jQuery('.title_bg').wpColorPicker();
					jQuery('.feat_row1_color').wpColorPicker();
					jQuery('.feat_row2_color').wpColorPicker();
					jQuery('.feature_text_color').wpColorPicker();
					jQuery('.price_color_big').wpColorPicker();
					jQuery('.button_text_color').wpColorPicker();
					jQuery('.button_text_hover').wpColorPicker();
					jQuery('.button_color').wpColorPicker();
					jQuery('.button_hover').wpColorPicker();
					jQuery('.ribbon_text_color').wpColorPicker();
					jQuery('.ribbon_bg').wpColorPicker();
					jQuery('.col_shad_color').wpColorPicker();
					jQuery('.col_shad_hover_color').wpColorPicker();
					jQuery('#addPackage').click(function () {
						var num = jQuery('.package_details').length,
							newNum = new Number(num + 1),
							newElem = jQuery('#wrcpt-' + num).clone().attr('id', 'wrcpt-' + newNum).fadeIn('slow');
						newElem.find('#pcolumn' + num).attr('id', 'pcolumn' + newNum);
						newElem.find('#showPack' + num).attr('id', 'showPack' + newNum);
						newElem.find('#hidePack' + num).attr('id', 'hidePack' + newNum);
						newElem.find('#accordion' + num).attr('id', 'accordion' + newNum);
						jQuery('#wrcpt-' + num).after(newElem);
						jQuery('.ptitle').focus();
						jQuery('#accordion' + newNum).accordion({
							collapsible: true,
							active: false,
							heightStyle: "content"
						});
						jQuery('#pcolumn' + newNum).text('Pricing Column ' + newNum);
						jQuery('#accordion' + newNum + ' .wp-color-result').remove();
						newElem.find('input[name="package_id[]"]').val('0');
						newElem.find('input[name="pricing_packages[]"]').val('');
						jQuery('.title_color').wpColorPicker();
						jQuery('.title_bg').wpColorPicker();
						jQuery('.feat_row1_color').wpColorPicker();
						jQuery('.feat_row2_color').wpColorPicker();
						jQuery('.feature_text_color').wpColorPicker();
						jQuery('.price_color_big').wpColorPicker();
						jQuery('.button_text_color').wpColorPicker();
						jQuery('.button_text_hover').wpColorPicker();
						jQuery('.button_color').wpColorPicker();
						jQuery('.button_hover').wpColorPicker();
						jQuery('.ribbon_text_color').wpColorPicker();
						jQuery('.ribbon_bg').wpColorPicker();
						jQuery('#wrcpt-1 #delDisable').attr('id', 'delPackage');
						jQuery('#wrcpt-' + newNum + ' #delDisable').attr('id', 'delPackage');
						jQuery('.inactive').attr('class', 'column_hide');
						wrcptRenumberFeatureCheckboxes();
					});
					jQuery('body').off('click.wrcptDelPack', '#delPackage').on('click.wrcptDelPack', '#delPackage', function () {
						var $btn = jQuery(this);
						var num = jQuery('.package_details').length;
						wrcptConfirm(
							"Are you sure you wish to remove this package? This cannot be undone!",
							function () {
								$btn.parents('.package_details').slideUp('slow', function () {
									jQuery(this).remove();
									if (num - 1 === 1) {
										jQuery('#delPackage').attr('id', 'delDisable');
										jQuery('.column_hide').attr('class', 'column_hide inactive');
										jQuery(".package_details").css("cursor", "auto");
										jQuery("#sortable_column").sortable({disabled: true});
									}
									jQuery('#addPackage').attr('disabled', false).prop('value', "New Column");
									var j = 1;
									for (var i = 1; i <= num; i++) {
										if (jQuery('#wrcpt-' + i).length !== 0) {
											jQuery('#wrcpt-' + i).attr('id', 'wrcpt-' + j);
											jQuery("#pcolumn" + i).text("Pricing Column " + j);
											jQuery("#pcolumn" + i).attr("id", "pcolumn" + j);
											jQuery("#hidePack" + i).attr("id", "hidePack" + j);
											jQuery("#showPack" + i).attr("id", "showPack" + j);
											jQuery('#accordion' + i).attr('id', 'accordion' + j);
											j++;
										}
									}
									wrcptRenumberFeatureCheckboxes();
								});
							},
							{title: "Remove Pricing Column", type: "danger", confirmText: "Delete"}
						);
					});
					jQuery('body').off('click.wrcptHideCol', '.column_hide').on('click.wrcptHideCol', '.column_hide', function () {
						var num = jQuery('.package_details').length;
						if (num > 1) {
							jQuery(this).parents('.package_details').find('.column_container').fadeOut("slow");
							jQuery(this).prop('class', 'column_show');
							jQuery(this).children('.dashicons-fullscreen-alt').prop('class', 'dashicons dashicons-fullscreen-exit-alt');
							jQuery(this).children('input').prop('value', 'hide');
						}
					});
					jQuery('body').off('click.wrcptShowCol', '.column_show').on('click.wrcptShowCol', '.column_show', function () {
						jQuery(this).parents('.package_details').find('.column_container').fadeIn("slow");
						jQuery(this).prop('class', 'column_hide');
						jQuery(this).children('.dashicons-fullscreen-exit-alt').prop('class', 'dashicons dashicons-fullscreen-alt');
						jQuery(this).children('input').prop('value', 'show');
					});

					// Section 6.1: Open shared Edit Features modal from Edit Column screen
					jQuery('body').off('click.wrcptEditFeatBtn', '.wrcpt-edit-features-btn').on('click.wrcptEditFeatBtn', '.wrcpt-edit-features-btn', function () {
						var targetTable = jQuery(this).data('table') || ptable;
						wrcptOpenFeatureModal(targetTable, {trigger: this, fromColumns: true});
					});

					// Edit pricing column, column info and column settings
					jQuery('#wrcpt_edit').on('click', function () {
						wrcptsettableoptions();
					});

					// Fade out the modal after a brief delay
					setTimeout(function () {
						wrcptHideStatusModal();
					}, 600);
				}, 600);
			}, 400);
		},
		error: function (MLHttpRequest, textStatus, errorThrown) {
			wrcptHideStatusModal();
			wrcptAlert(errorThrown || wrcptajax.error_message, {title: "Error", type: "danger"});
		}
	});
	// Customizing to add 18 color palettes
	if (typeof jQuery.wp !== 'undefined' && typeof jQuery.wp.wpColorPicker !== 'undefined') {
		jQuery.wp.wpColorPicker.prototype.options = {
			width: 255,
			hide: true,
			border: false,
			palettes: ['#ededed', '#ecf0f1', '#c8d6e5', '#7f8c8d', '#34495e', '#22313f', '#2ecc71', '#48b56a', '#0abde3', '#1f8dd6', '#2574a9', '#1f3a93', '#5f27cd', '#fad232', '#ff9f43', '#ed6789', '#ff6b6b', '#ee5253'],
		};
	}
}
// save table options
function wrcptsettableoptions() {
	// let submitted = false;
	var submitted = jQuery('#submitted').val();
	// Get the form.
	const form = jQuery('#wrcpt_edit_form');
	const formMessages = jQuery('#form-messages');

	// Bind the click event of the submit button
	form.off('submit').on('submit', function (event) {
		// Prevent the form from submitting normally
		event.preventDefault();

		// Get the form data
		const formData = jQuery(this).serialize();

		// Show the modal with the "updating table" message
		wrcptShowStatusModal(wrcptajax.updating_table, 'loading');
		// Submit the form via AJAX
		jQuery.ajax({
			type: 'POST',
			url: jQuery(this).attr('action'),
			data: formData,
			success: function (response) {
				setTimeout(function () {
					wrcptShowStatusModal(wrcptajax.update_success, 'success');

					setTimeout(function () {
						wrcptHideStatusModal(function () {
							// Make sure that the formMessages div has the 'success' class.
							formMessages.addClass('success').css('display', 'block');
							// Clear the form and retrieve it again.
							form.hide().fadeIn(1000);
							jQuery('html, body').animate({scrollTop: 0}, 0);

							jQuery('body').off('click.wrcptClose', '.wrcpt_close').on('click.wrcptClose', '.wrcpt_close', function () {
								formMessages.fadeOut('slow');
							});

							// Section 6.3: Sync persisted package_id[] & pricing_packages[] hidden inputs after save
							if (response && response.success && response.data && Array.isArray(response.data.columns)) {
								jQuery('#sortable_column .package_details').each(function (idx) {
									var col = response.data.columns[idx];
									if (col) {
										jQuery(this).find('input[name="package_id[]"]').val(col.pid);
										jQuery(this).find('input[name="pricing_packages[]"]').val(col.option_name);
									}
								});
							}

							if (submitted === 'no') {
								window.location.reload();
							}
						});
					}, 700);
				}, 500);
			},
			error: function (jqXHR, textStatus, errorThrown) {
				console.error('An error occurred:', textStatus, '-', errorThrown);
				wrcptShowStatusModal(wrcptajax.error_message, 'error');
				setTimeout(function () {
					wrcptHideStatusModal();
				}, 1500);
			}
		});
	});
}
function wrcptRenumberFeatureCheckboxes() {
	var cf = 1;
	jQuery('.wrcpt-col-features-list input[type="checkbox"]').each(function () {
		jQuery(this).attr('name', 'feature_value[ftype' + cf + ']');
		cf++;
	});
}

function wrcptSyncColumnFeatures(features) {
	if (!Array.isArray(features)) {
		return;
	}
	var cf = 1;
	jQuery('.wrcpt-col-features-list').each(function () {
		var $list = jQuery(this);
		var checkValue = $list.attr('data-check-value') || 'yes';
		var snapshot = {};

		// Snapshot unsaved values keyed by original feature index before rebuilding rows.
		$list.find('.wrcpt-col-feature-row').each(function () {
			var $row = jQuery(this);
			var origIdx = String($row.attr('data-orig-index') || '');
			if (!origIdx || origIdx === '0') {
				return;
			}
			var ftype = $row.attr('data-ftype') || 'text';
			var tooltipVal = $row.find('textarea[name="tooltips[]"]').val() || '';
			var textVal = ftype === 'text' ? ($row.find('input[type="text"]').val() || '') : '';
			var isChecked = ftype === 'check' ? $row.find('input[type="checkbox"]').is(':checked') : false;

			snapshot[origIdx] = {
				ftype: ftype,
				textVal: textVal,
				isChecked: isChecked,
				tooltipVal: tooltipVal
			};
		});

		$list.empty();

		if (features.length === 0) {
			$list.append(jQuery('<label>', {
				'class': 'input-title wrcpt-no-features',
				text: 'There are no feature items!'
			}));
			return;
		}

		features.forEach(function (feat) {
			var origKey = String(feat.orig_index || 0);
			var prev = (origKey !== '0' && snapshot[origKey]) ? snapshot[origKey] : null;
			var tooltipVal = prev ? prev.tooltipVal : '';
			var ftype = feat.type === 'check' ? 'check' : 'text';

			var $row = jQuery('<div>', {
				'class': 'wrcpt-col-feature-row',
				'data-orig-index': feat.index,
				'data-ftype': ftype
			});

			if (ftype === 'text') {
				var textVal = (prev && prev.ftype === 'text') ? prev.textVal : '';
				$row.append(jQuery('<label>', {'class': 'input-title', text: feat.name}));
				$row.append(jQuery('<input>', {
					type: 'text',
					'class': 'medium',
					id: 'feature_value',
					name: 'feature_value[]',
					value: textVal,
					placeholder: 'Feature Value'
				}));
			} else {
				var checked = (prev && prev.ftype === 'check') ? prev.isChecked : false;
				$row.append(jQuery('<label>', {'class': 'input-check', text: feat.name}));
				$row.append(jQuery('<input>', {
					type: 'checkbox',
					'class': 'tickbox',
					id: 'feature_value',
					name: 'feature_value[ftype' + cf + ']',
					value: checkValue,
					checked: checked
				}));
				cf++;
			}

			$row.append(jQuery('<textarea>', {
				id: 'tooltips',
				name: 'tooltips[]',
				'class': 'medium',
				cols: 27,
				rows: 2,
				placeholder: 'Enter Tooltip',
				text: tooltipVal
			}));
			$row.append(jQuery('<hr>'));
			$list.append($row);
		});
	});
}

function wrcptUpdateFeatureRemoveButtons() {
	var $rows = jQuery('#wrcpt-feature-modal-overlay .wrcpt-feature-row');
	var isSingle = $rows.length <= 1;
	$rows.find('.wrcpt-rem-feature').each(function () {
		jQuery(this).prop('disabled', isSingle).toggleClass('is-disabled', isSingle);
	});
}

function wrcptInitFeatureModalSortable() {
	var $tbody = jQuery('#wrcpt-feature-modal-overlay #feature_edititem tbody');
	if ($tbody.length) {
		$tbody.sortable({
			handle: '.wrcpt-drag-handle',
			placeholder: 'wrcpt-sortable-placeholder',
			helper: function (e, ui) {
				ui.children().each(function () {
					jQuery(this).width(jQuery(this).width());
				});
				return ui;
			},
			cancel: 'input, select, button'
		});
	}
}

function wrcptShowFeatureModalStatus(message, type) {
	var $status = jQuery('#wrcpt-feature-modal-overlay .wrcpt-feature-modal-status');
	if ($status.length) {
		$status
			.removeClass('is-success is-error')
			.addClass(type === 'error' ? 'is-error' : 'is-success')
			.text(message)
			.stop(true, true)
			.fadeIn(150);
	}
}

function wrcptOpenFeatureModal(ptable, options) {
	options = options || {};
	var triggerEl = options.trigger || document.activeElement;
	var fromColumns = Boolean(options.fromColumns);
	var addedFromList = false;

	jQuery('#wrcpt-feature-modal-overlay').remove();
	var $overlay = jQuery(
		'<div id="wrcpt-feature-modal-overlay" class="wrcpt-feature-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="wrcpt-feature-modal-title">' +
		'<div class="wrcpt-feature-modal-dialog">' +
		'<div class="wrcpt-feature-modal-loading"><span class="spinner is-active"></span>' + wrcptajax.features_message + '</div>' +
		'</div>' +
		'</div>'
	);

	jQuery('body').append($overlay).addClass('wrcpt-modal-open');

	function closeModal() {
		$overlay.remove();
		jQuery('body').removeClass('wrcpt-modal-open');
		if (addedFromList) {
			window.location.reload();
			return;
		}
		if (triggerEl && typeof triggerEl.focus === 'function') {
			triggerEl.focus();
		}
	}

	// Explicit Close button ONLY (no backdrop click close, no Escape key close).
	$overlay.on('click.wrcptModal', '.wrcpt-feature-modal-close', function (e) {
		e.preventDefault();
		closeModal();
	});

	$overlay.on('click.wrcptModal', '#wrcpt-modal-add-feature', function (e) {
		e.preventDefault();
		var $newRow = jQuery(
			'<tr class="wrcpt-feature-row">' +
			'<td class="wrcpt-col-name" data-label="Feature Name">' +
			'<div class="wrcpt-feature-name-cell">' +
			'<span class="dashicons dashicons-menu wrcpt-drag-handle" aria-hidden="true" title="Drag to reorder"></span>' +
			'<input type="text" name="feature_name[]" class="wrcpt-feature-input" value="" placeholder="Enter Feature Name" required />' +
			'<input type="hidden" name="feature_orig_index[]" value="0" />' +
			'</div>' +
			'</td>' +
			'<td class="wrcpt-col-type" data-label="Type">' +
			'<select name="feature_type[]" class="wrcpt-feature-select">' +
			'<option value="text" selected="selected">Text</option>' +
			'<option value="check">Checkbox</option>' +
			'</select>' +
			'</td>' +
			'<td class="wrcpt-col-actions" data-label="Actions">' +
			'<button type="button" class="wrcpt-rem-feature" aria-label="Remove feature">' +
			'<span class="dashicons dashicons-trash" aria-hidden="true"></span>' +
			'</button>' +
			'</td>' +
			'</tr>'
		);
		$overlay.find('#feature_edititem tbody').append($newRow);
		wrcptUpdateFeatureRemoveButtons();
		$newRow.find('.wrcpt-feature-input').focus();
	});

	$overlay.on('click.wrcptModal', '.wrcpt-rem-feature', function (e) {
		e.preventDefault();
		if (jQuery(this).is(':disabled') || jQuery(this).hasClass('is-disabled')) {
			return;
		}
		jQuery(this).closest('.wrcpt-feature-row').remove();
		wrcptUpdateFeatureRemoveButtons();
	});

	$overlay.on('submit.wrcptModal', '#wrcpt-feature-modal-form', function (e) {
		e.preventDefault();
		var $form = jQuery(this);
		var $saveBtn = $form.find('#wrcpt-feature-modal-save');
		var originalLabel = $saveBtn.text();
		var formData = $form.serialize();

		$saveBtn.prop('disabled', true).text(wrcptajax.updating_table);

		jQuery.ajax({
			type: 'POST',
			url: wrcptajax.ajaxurl,
			data: formData,
			dataType: 'json',
			success: function (res) {
				if (!res || !res.success) {
					var errMsg = (res && res.data && res.data.message) ? res.data.message : wrcptajax.error_message;
					wrcptShowFeatureModalStatus(errMsg, 'error');
					$saveBtn.prop('disabled', false).text(originalLabel);
					return;
				}

				if (res.data && res.data.action === 'added' && !fromColumns) {
					addedFromList = true;
				}

				if (fromColumns && res.data && Array.isArray(res.data.features)) {
					wrcptSyncColumnFeatures(res.data.features);
				}

				// Refresh modal content from DB while keeping modal OPEN.
				jQuery.ajax({
					type: 'POST',
					url: wrcptajax.ajaxurl,
					data: {
						action: 'wrcpt_process_package_features',
						packtable: ptable,
						nonce: wrcptajax.nonce
					},
					success: function (refreshedHtml) {
						$overlay.find('.wrcpt-feature-modal-dialog').html(refreshedHtml);
						wrcptInitFeatureModalSortable();
						wrcptUpdateFeatureRemoveButtons();
						var okMsg = (res.data && res.data.message) ? res.data.message : wrcptajax.update_success;
						wrcptShowFeatureModalStatus(okMsg, 'success');
					},
					error: function () {
						wrcptShowFeatureModalStatus(wrcptajax.error_message, 'error');
						$saveBtn.prop('disabled', false).text(originalLabel);
					}
				});
			},
			error: function () {
				wrcptShowFeatureModalStatus(wrcptajax.error_message, 'error');
				$saveBtn.prop('disabled', false).text(originalLabel);
			}
		});
	});

	jQuery.ajax({
		type: 'POST',
		url: wrcptajax.ajaxurl,
		data: {
			action: 'wrcpt_process_package_features',
			packtable: ptable,
			nonce: wrcptajax.nonce
		},
		success: function (data) {
			$overlay.find('.wrcpt-feature-modal-dialog').html(data);
			wrcptInitFeatureModalSortable();
			wrcptUpdateFeatureRemoveButtons();
			var $firstInput = $overlay.find('.wrcpt-feature-modal-close').first();
			if ($firstInput.length) {
				$firstInput.focus();
			}
		},
		error: function () {
			$overlay.find('.wrcpt-feature-modal-dialog').html(
				'<div class="wrcpt-feature-modal-header">' +
				'<h2 class="wrcpt-feature-modal-title">Pricing Package Features</h2>' +
				'<button type="button" class="wrcpt-feature-modal-close" aria-label="Close modal"><span class="dashicons dashicons-no-alt"></span></button>' +
				'</div>' +
				'<div class="wrcpt-feature-modal-body"><div class="wrcpt-feature-modal-status is-error">' + wrcptajax.error_message + '</div></div>' +
				'<div class="wrcpt-feature-modal-footer"><button type="button" class="button button-secondary wrcpt-feature-modal-close">Close</button></div>'
			);
		}
	});
}

function wrcpteditfeature(ptable) {
	wrcptOpenFeatureModal(ptable, {
		trigger: document.activeElement,
		fromColumns: jQuery('.wrcpt-col-features-list').length > 0
	});
}
function wrcptviewpack(tabid, ptable) {
	var triggerEl = document.activeElement;
	jQuery('#wrcpt-preview-modal-overlay').remove();

	var $overlay = jQuery(
		'<div id="wrcpt-preview-modal-overlay" class="wrcpt-preview-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="wrcpt-preview-modal-title">' +
		'<div class="wrcpt-preview-modal-dialog">' +
		'<div class="wrcpt-preview-modal-loading"><span class="spinner is-active"></span>' + wrcptajax.preview_message + '</div>' +
		'</div>' +
		'</div>'
	);

	jQuery('body').append($overlay).addClass('wrcpt-modal-open');

	function closePreviewModal(restoreFocus) {
		$overlay.remove();
		if (jQuery('#wrcpt-feature-modal-overlay, #wrcpt-dialog-overlay').length === 0) {
			jQuery('body').removeClass('wrcpt-modal-open');
		}
		if (restoreFocus && triggerEl && typeof triggerEl.focus === 'function') {
			triggerEl.focus();
		}
	}

	$overlay.on('click.wrcptPreview', '.wrcpt-preview-modal-close', function (e) {
		e.preventDefault();
		closePreviewModal(true);
	});

	$overlay.on('click.wrcptPreview', '.wrcpt-preview-edit-cols', function (e) {
		e.preventDefault();
		var pcount = parseInt(jQuery(this).attr('data-pcount'), 10) || 0;
		var targetTable = jQuery(this).attr('data-table') || ptable;
		closePreviewModal(false);
		wrcpteditpackages(pcount, targetTable);
	});

	jQuery.ajax({
		type: 'POST',
		url: wrcptajax.ajaxurl,
		data: {
			action: 'wrcpt_view_pricing_packages',
			packtable: ptable,
			tableid: tabid,
			nonce: wrcptajax.nonce
		},
		success: function (data) {
			$overlay.find('.wrcpt-preview-modal-dialog').html(data);
			var $closeBtn = $overlay.find('.wrcpt-preview-modal-close').first();
			if ($closeBtn.length) {
				$closeBtn.focus();
			}
		},
		error: function (MLHttpRequest, textStatus, errorThrown) {
			closePreviewModal(true);
			wrcptAlert(errorThrown || wrcptajax.error_message, {title: "Error", type: "danger"});
		}
	});
}
function wrcptdeletetable(ptable) {
	wrcptConfirm(
		"Are you sure you want to delete this table? This action cannot be undone.",
		function () {
			wrcptShowStatusModal(wrcptajax.deleting_message, 'loading');

			jQuery.ajax({
				type: 'POST',
				url: wrcptajax.ajaxurl,
				data: {
					action: 'wrcpt_delete_pricing_table',
					packtable: ptable,
					nonce: wrcptajax.nonce
				},
				success: function () {
					setTimeout(function () {
						wrcptShowStatusModal(wrcptajax.deleting_success, 'success');
						jQuery('#wrcpt_' + ptable).remove();
						setTimeout(function () {
							window.location.reload();
						}, 1200);
					}, 500);
				},
				error: function (MLHttpRequest, textStatus, errorThrown) {
					wrcptHideStatusModal();
					wrcptAlert(errorThrown || wrcptajax.error_message, {title: "Error", type: "danger"});
				}
			});
		},
		{title: "Delete Pricing Table", type: "danger", confirmText: "Delete"}
	);
}

function wrcptresetshortcode() {
	wrcptConfirm(
		"Are you sure you want to Regenerate Shortcode IDs?",
		function () {
			wrcptShowStatusModal(wrcptajax.regen_message, 'loading');

			jQuery.ajax({
				type: 'POST',
				url: wrcptajax.ajaxurl,
				data: {
					action: 'wrcpt_regenerate_shortcode',
					nonce: wrcptajax.nonce
				},
				success: function () {
					setTimeout(function () {
						wrcptShowStatusModal(wrcptajax.regen_success, 'success');
						setTimeout(function () {
							window.location.reload();
						}, 1200);
					}, 500);
				},
				error: function (MLHttpRequest, textStatus, errorThrown) {
					wrcptHideStatusModal();
					wrcptAlert(errorThrown || wrcptajax.error_message, {title: "Error", type: "danger"});
				}
			});
		},
		{title: "Regenerate Shortcodes", type: "warning", confirmText: "Regenerate"}
	);
}

function wrcptoptimizetables() {
	wrcptConfirm(
		"Are you sure you want to Optimize your pricing tables?",
		function () {
			wrcptShowStatusModal(wrcptajax.opt_message, 'loading');

			jQuery.ajax({
				type: 'POST',
				url: wrcptajax.ajaxurl,
				data: {
					action: 'wrcpt_unuseful_package_options',
					nonce: wrcptajax.nonce
				},
				success: function (response) {
					var msg = (response && response.data && response.data.message) ? response.data.message : wrcptajax.opt_success;
					setTimeout(function () {
						wrcptShowStatusModal(msg, 'success');
						setTimeout(function () {
							window.location.reload();
						}, 1400);
					}, 500);
				},
				error: function (MLHttpRequest, textStatus, errorThrown) {
					wrcptHideStatusModal();
					wrcptAlert(errorThrown || wrcptajax.error_message, {title: "Error", type: "danger"});
				}
			});
		},
		{title: "Optimize Pricing Tables", type: "info", confirmText: "Optimize"}
	);
}

var wrcptCreatingTemplate = false;
function wrcptactivatetemp(tcount) {
	if (wrcptCreatingTemplate) {
		return;
	}
	wrcptConfirm(
		"Are you sure you want to create a new pricing table from this template?",
		function () {
			wrcptCreatingTemplate = true;
			wrcptShowStatusModal(wrcptajax.creating_message, 'loading');

			jQuery.ajax({
				type: 'POST',
				url: wrcptajax.ajaxurl,
				data: {
					action: 'wrcpt_activate_template',
					tempcount: tcount,
					nonce: wrcptajax.nonce
				},
				success: function () {
					wrcptCreatingTemplate = false;
					wrcptHideStatusModal(function () {
						wrcptShowDialog({
							isConfirm: true,
							title: wrcptajax.created_title || 'Pricing Table Created',
							message: wrcptajax.success_message,
							type: 'info',
							confirmText: wrcptajax.go_to_list || 'Go to Pricing Tables',
							cancelText: wrcptajax.stay_here || 'Stay Here',
							onConfirm: function () {
								window.location.href = wrcptajax.main_menu_url;
							}
						});
					});
				},
				error: function () {
					wrcptCreatingTemplate = false;
					wrcptShowStatusModal(wrcptajax.error_message, 'error');
					setTimeout(function () {
						wrcptHideStatusModal();
					}, 1500);
				}
			});
		},
		{title: "Create Pricing Table", type: "info", confirmText: "Create Table"}
	);
}

function wrcpttemplate(ptable, temp) {
	wrcptConfirm(
		"Are you sure you want to switch this pricing table to the selected template?",
		function () {
			wrcptShowStatusModal(wrcptajax.switch_template, 'loading');

			jQuery.ajax({
				type: 'POST',
				url: wrcptajax.ajaxurl,
				data: {
					action: 'wrcpt_setup_selected_template',
					packtable: ptable,
					template: temp,
					nonce: wrcptajax.nonce
				},
				success: function () {
					setTimeout(function () {
						wrcptShowStatusModal(wrcptajax.success_switch, 'success');
						setTimeout(function () {
							window.location.reload();
						}, 1200);
					}, 500);
				},
				error: function () {
					wrcptShowStatusModal(wrcptajax.error_message, 'error');
					setTimeout(function () {
						wrcptHideStatusModal();
					}, 1500);
				}
			});
		},
		{
			title: "Switch Template",
			type: "warning",
			confirmText: "Switch Template",
			onCancel: function () {
				window.location.reload();
			}
		}
	);
}

/* Optional one-time legacy pre-2.8.1 database cleanup */
jQuery(document).on('click', '#wrcpt-cleanup-legacy-btn', function (e) {
	e.preventDefault();
	var $btn = jQuery(this);
	if ($btn.prop('disabled')) {
		return;
	}

	var confirmTitle = (typeof wrcptajax !== 'undefined' && wrcptajax.legacy_cleanup_title)
		? wrcptajax.legacy_cleanup_title
		: 'Clean Up Legacy Pre-2.8.1 Options?';
	var confirmMsg = (typeof wrcptajax !== 'undefined' && wrcptajax.legacy_cleanup_msg)
		? wrcptajax.legacy_cleanup_msg
		: 'This will permanently remove the old unprefixed database keys. Your current migrated pricing tables will continue working normally, but rolling back to v2.8.0 or older will no longer be possible after cleanup.';
	var confirmBtn = (typeof wrcptajax !== 'undefined' && wrcptajax.legacy_cleanup_btn)
		? wrcptajax.legacy_cleanup_btn
		: 'Yes, Clean Up Legacy Data';
	var loadingMsg = (typeof wrcptajax !== 'undefined' && wrcptajax.legacy_cleanup_loading)
		? wrcptajax.legacy_cleanup_loading
		: 'Cleaning up legacy options. Please wait...';
	var successMsg = (typeof wrcptajax !== 'undefined' && wrcptajax.legacy_cleanup_success)
		? wrcptajax.legacy_cleanup_success
		: 'Legacy options cleaned up successfully.';

	wrcptConfirm(
		confirmMsg,
		function () {
			$btn.prop('disabled', true);
			wrcptShowStatusModal(loadingMsg, 'loading');

			jQuery.ajax({
				type: 'POST',
				url: wrcptajax.ajaxurl,
				data: {
					action: 'wrcpt_cleanup_legacy_options',
					nonce: wrcptajax.nonce
				},
				success: function (response) {
					if (response && response.success) {
						var msg = (response.data && response.data.message) ? response.data.message : successMsg;
						wrcptShowStatusModal(msg, 'success');
						setTimeout(function () {
							wrcptHideStatusModal(function () {
								jQuery('#wrcpt-legacy-cleanup-bar').slideUp(220, function () {
									jQuery(this).remove();
								});
								if (typeof wrcptShowToast === 'function') {
									wrcptShowToast(msg, 'success');
								}
							});
						}, 900);
					} else {
						$btn.prop('disabled', false);
						var errMsg = (response && response.data && response.data.message) ? response.data.message : wrcptajax.error_message;
						wrcptHideStatusModal(function () {
							if (typeof wrcptShowToast === 'function') {
								wrcptShowToast(errMsg, 'error');
							}
						});
					}
				},
				error: function () {
					$btn.prop('disabled', false);
					wrcptHideStatusModal(function () {
						if (typeof wrcptShowToast === 'function') {
							wrcptShowToast(wrcptajax.error_message, 'error');
						}
					});
				}
			});
		},
		{
			title: confirmTitle,
			type: 'warning',
			confirmText: confirmBtn
		}
	);
});