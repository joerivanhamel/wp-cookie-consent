/* Lite Cookie Consent – settings page */
(function ($) {
	'use strict';

	$(function () {
		var $tabs = $('.lcc-tabs .nav-tab');
		var $panels = $('.lcc-tab');

		function activate(tab, push) {
			if (!$('#lcc-tab-' + tab).length) { tab = $tabs.first().data('tab'); }
			$tabs.removeClass('nav-tab-active').filter('[data-tab="' + tab + '"]').addClass('nav-tab-active');
			$panels.prop('hidden', true).filter('#lcc-tab-' + tab).prop('hidden', false);
			try { window.localStorage.setItem('lcc_admin_tab', tab); } catch (e) {}
			if (push && window.history && window.history.replaceState) {
				window.history.replaceState(null, '', '#lcc-tab-' + tab);
			}
		}

		$tabs.on('click', function (e) {
			e.preventDefault();
			activate($(this).data('tab'), true);
		});

		var initial = (window.location.hash || '').replace('#lcc-tab-', '');
		if (!initial) { try { initial = window.localStorage.getItem('lcc_admin_tab') || ''; } catch (e) {} }
		activate(initial || 'general', false);

		// Make sure the form action keeps the current tab after saving.
		$('.lcc-form').on('submit', function () {
			var tab = $tabs.filter('.nav-tab-active').data('tab');
			var $ref = $(this).find('input[name="_wp_http_referer"]');
			if ($ref.length && tab) {
				$ref.val($ref.val().replace(/#.*$/, '') + '#lcc-tab-' + tab);
			}
		});

		if ($.fn.wpColorPicker) {
			$('.lcc-color').wpColorPicker();
		}
	});
})(jQuery);
