/* Preview only: EN/FA switch and stand-ins for WordPress. Never ship this file. */
(function () {
	'use strict';
	var KIT = { search: 'جستجو…', noResults: 'موردی یافت نشد.', clear: 'پاک کردن', placeholder: 'انتخاب کنید…' };
	var THEME = { noImage: 'بدون تصویر', pass: 'خوانا', fail: 'کم', noSetting: 'تنظیمی پیدا نشد.' };
	function each(sel, fn) {
		document.querySelectorAll(sel).forEach(fn);
		document.querySelectorAll('template').forEach(function (t) { t.content.querySelectorAll(sel).forEach(fn); });
	}
	function setLang(code) {
		var fa = code === 'fa', html = document.documentElement;
		html.lang = fa ? 'fa-IR' : 'en-US';
		html.dir = fa ? 'rtl' : 'ltr';
		each('[data-fa]', function (el) {
			if (!el.hasAttribute('data-en')) el.setAttribute('data-en', el.textContent);
			el.textContent = el.getAttribute(fa ? 'data-fa' : 'data-en');
		});
		['placeholder', 'aria-label', 'data-placeholder'].forEach(function (a) {
			each('[data-fa-' + a + ']', function (el) {
				if (!el.hasAttribute('data-en-' + a)) el.setAttribute('data-en-' + a, el.getAttribute(a) || '');
				el.setAttribute(a, el.getAttribute((fa ? 'data-fa-' : 'data-en-') + a));
			});
		});
		each('[data-fa-value]', function (el) {
			if (!el.hasAttribute('data-en-value')) el.setAttribute('data-en-value', el.value);
			el.value = el.defaultValue = el.getAttribute(fa ? 'data-fa-value' : 'data-en-value');
		});
		window.wpuiL10n = fa ? KIT : {};
		window.wpuiThemeL10n = fa ? THEME : {};
		document.querySelectorAll('[data-demo-lang]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.getAttribute('data-demo-lang') === code)); });
		if (window.WPUI) window.WPUI.init();
		if (window.wpuiThemePaint) window.wpuiThemePaint();
	}
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-demo-lang]');
		if (b) setLang(b.getAttribute('data-demo-lang'));
	});
	document.addEventListener('wpui:media', function (e) {
		e.detail.set(1, 'data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="140" height="48"><rect width="140" height="48" rx="8" fill="#0f766e"/><text x="70" y="31" font-family="sans-serif" font-size="20" font-weight="700" fill="#fff" text-anchor="middle">LOGO</text></svg>'));
	});
	document.addEventListener('submit', function (e) {
		e.preventDefault();
		if (e.target._wpuiDirty) e.target._wpuiDirty.set(false);
		window.WPUI.toast(document.documentElement.dir === 'rtl' ? 'تنظیمات ذخیره شد.' : 'Settings saved.');
	});
	document.addEventListener('DOMContentLoaded', function () { setLang(new URLSearchParams(location.search).get('lang') === 'fa' ? 'fa' : 'en'); });
})();
