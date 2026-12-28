/* Theme settings behaviours: image picker, repeater, colour preview, find a setting.
 * Ships with the theme next to wpui.js. Strings come from window.wpuiThemeL10n. */
(function () {
	'use strict';
	var root = document.querySelector('.wpui-theme');
	if (!root) return;
	var form = root.querySelector('form[data-wpui-dirty]');
	function t(key, fallback) { return (window.wpuiThemeL10n || {})[key] || fallback; }
	function changed(el) { el.dispatchEvent(new Event('change', { bubbles: true })); }

	/* ---- Remember which fields were touched (see mytheme_form_guard in the engine) ---- */
	var touched = root.querySelector('[data-touched]');
	function touch(e) {
		var field = e.target.closest('[data-setting]');
		if (!touched || !field) return;
		var keys = touched.value ? touched.value.split(',') : [];
		if (keys.indexOf(field.dataset.setting) < 0) { keys.push(field.dataset.setting); touched.value = keys.join(','); }
	}
	root.addEventListener('input', touch);
	root.addEventListener('change', touch);

	/* ---- Image field: stores an attachment ID ---- */
	function setImage(field, id, url) {
		var box = field.querySelector('.wpui-media__box');
		field.querySelector('input[type="hidden"]').value = id || '';
		field.classList.toggle('has-image', !!id);
		box.textContent = '';
		if (id) {
			var img = document.createElement('img');
			img.src = url; img.alt = '';
			box.appendChild(img);
		} else {
			box.textContent = t('noImage', 'No image');
		}
		field.querySelector('[data-media-remove]').hidden = !id;
	}
	root.addEventListener('click', function (e) {
		var field = e.target.closest('.wpui-media');
		if (!field) return;
		if (e.target.closest('[data-media-remove]')) {
			setImage(field, 0, '');
			changed(field.querySelector('input'));
			field.querySelector('[data-media-choose]').focus();
		} else if (e.target.closest('[data-media-choose]')) {
			if (window.wp && window.wp.media) {
				var frame = window.wp.media({ library: { type: 'image' }, multiple: false });
				frame.on('select', function () {
					var a = frame.state().get('selection').first().toJSON();
					setImage(field, a.id, (a.sizes && a.sizes.medium ? a.sizes.medium : a).url);
					changed(field.querySelector('input'));
				});
				frame.open();
			} else {
				field.dispatchEvent(new CustomEvent('wpui:media', { bubbles: true, detail: { set: function (id, url) { setImage(field, id, url); changed(field.querySelector('input')); } } }));
			}
		}
	});

	/* ---- Repeater: rows are re-indexed after every change ---- */
	function reindex(rep) {
		rep.querySelectorAll('.wpui-repeater__row').forEach(function (row, i) {
			row.querySelectorAll('[name]').forEach(function (f) { f.name = f.name.replace(/\[(\d+|__i__)\]/, '[' + i + ']'); });
		});
	}
	root.addEventListener('click', function (e) {
		var rep = e.target.closest('.wpui-repeater'), btn = e.target.closest('[data-row]');
		if (!rep || !btn) return;
		var list = rep.querySelector('.wpui-repeater__list'), row = btn.closest('.wpui-repeater__row'), act = btn.dataset.row, focus = btn;
		if (act === 'add') {
			list.appendChild(rep.querySelector('template').content.cloneNode(true));
			focus = list.lastElementChild.querySelector('input, textarea, select');
		} else if (act === 'remove') {
			focus = rep.querySelector('[data-row="add"]');
			row.remove();
		} else if (act === 'up' && row.previousElementSibling) {
			list.insertBefore(row, row.previousElementSibling);
		} else if (act === 'down' && row.nextElementSibling) {
			list.insertBefore(row.nextElementSibling, row);
		}
		reindex(rep);
		changed(rep.querySelector('input'));
		focus.focus();
	});

	/* ---- Colours: keep picker and hex in step, preview, WCAG contrast ---- */
	var preview = root.querySelector('.wpui-swatch-preview');
	root.querySelectorAll('[data-swatch]').forEach(function (b) { b.style.setProperty('--c', b.dataset.swatch); });
	function lum(hex) {
		var c = [1, 3, 5].map(function (i) { var v = parseInt(hex.substr(i, 2), 16) / 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); });
		return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
	}
	function ratio(a, b) { var x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); }
	function readable(bg) { return ratio(bg, '#ffffff') >= 4.5 ? '#ffffff' : '#111111'; }
	function mark(f) {
		var v = f.querySelector('input[type="color"]').value.toLowerCase(), def = f.querySelector('[data-color-default]');
		f.querySelectorAll('[data-swatch]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.swatch.toLowerCase() === v)); });
		if (def) def.hidden = !f.dataset.default || f.dataset.default.toLowerCase() === v;
	}
	function paint() {
		root.querySelectorAll('.wpui-color').forEach(mark);
		if (!preview) return;
		/* Any role may be missing: a theme can use fewer colours. */
		var c = { primary: '#1f2937', accent: '#1f2937', surface: '#ffffff', text: '#374151' };
		root.querySelectorAll('.wpui-color[data-color]').forEach(function (f) { if (f.dataset.color) c[f.dataset.color] = f.querySelector('input[type="color"]').value; });
		var vars = { primary: c.primary, accent: c.accent, surface: c.surface, text: c.text, 'on-primary': readable(c.primary), 'on-accent': readable(c.accent) };
		Object.keys(vars).forEach(function (k) { preview.style.setProperty('--p-' + k, vars[k]); });
		[['text', c.text, c.surface], ['heading', c.primary, c.surface], ['button', vars['on-accent'], c.accent]].forEach(function (p) {
			var badge = root.querySelector('[data-contrast="' + p[0] + '"]'), r = ratio(p[1], p[2]), ok = r >= 4.5;
			if (!badge) return;
			badge.className = 'wpui-badge wpui-badge--' + (ok ? 'success' : 'danger');
			badge.querySelector('b').textContent = r.toFixed(1) + ':1 ' + (ok ? t('pass', 'readable') : t('fail', 'too low'));
		});
	}
	root.addEventListener('input', function (e) {
		var f = e.target.closest('.wpui-color');
		if (!f) return;
		var pick = f.querySelector('input[type="color"]'), hex = f.querySelector('.wpui-input');
		if (e.target === pick) { hex.value = pick.value; hex.removeAttribute('aria-invalid'); }
		else if (/^#[0-9a-f]{6}$/i.test(hex.value)) { pick.value = hex.value; hex.removeAttribute('aria-invalid'); }
		else hex.setAttribute('aria-invalid', 'true');
		paint();
	});

	root.addEventListener('click', function (e) {
		var f = e.target.closest('.wpui-color'), sw = e.target.closest('[data-swatch]'), def = e.target.closest('[data-color-default]');
		if (!f || (!sw && !def)) return;
		var hex = f.querySelector('.wpui-input');
		hex.value = sw ? sw.dataset.swatch : f.dataset.default;
		hex.dispatchEvent(new Event('input', { bubbles: true }));
		if (def) hex.focus();
	});

	/* ---- Fields that belong to a switch: data-depends="<id of the switch>" ---- */
	function dependents() {
		root.querySelectorAll('[data-depends]').forEach(function (f) {
			var sw = document.getElementById(f.dataset.depends);
			f.hidden = !!sw && !sw.checked;
		});
	}
	root.addEventListener('change', function (e) { if (e.target.matches('.wpui-switch')) dependents(); });
	dependents();

	/* ---- Find a setting in any section ---- */
	var find = root.querySelector('.wpui-find');
	function norm(s) { return (window.WPUI && WPUI.normalize ? WPUI.normalize(s) : s).toLowerCase().trim(); }
	if (find) {
		var box = find.querySelector('input'), list = find.querySelector('ul');
		var close = function () { list.hidden = true; };
		box.addEventListener('input', function () {
			var q = norm(box.value);
			list.textContent = '';
			list.hidden = !q;
			if (!q) return;
			var n = 0;
			root.querySelectorAll('.wpui-tabpanel [data-setting]').forEach(function (field) {
				var panel = field.closest('.wpui-tabpanel');
				if (n >= 8 || norm(field.dataset.setting + ' ' + field.querySelector('.wpui-label, strong').textContent).indexOf(q) < 0) return;
				n++;
				var li = document.createElement('li'), b = document.createElement('button'), s = document.createElement('small');
				b.type = 'button';
				b.textContent = (field.querySelector('.wpui-label > span') || field.querySelector('strong')).textContent;
				s.textContent = panel.querySelector('h2').textContent;
				b.appendChild(s); li.appendChild(b); list.appendChild(li);
				b.addEventListener('click', function () {
					box.value = ''; close();
					root.querySelector('[aria-controls="' + panel.id + '"]').click();
					field.scrollIntoView({ block: 'center' });
					field.classList.add('is-found');
					setTimeout(function () { field.classList.remove('is-found'); }, 1800);
					if (field.hidden) field = document.getElementById(field.dataset.depends).closest('[data-setting]');
					field.scrollIntoView({ block: 'center' });
					var target = field.querySelector('input:not([type="hidden"]), textarea, select, button');
					if (target) target.focus({ preventScroll: true });
				});
			});
			if (!n) { var none = document.createElement('li'); none.className = 'wpui-find__none'; none.textContent = t('noSetting', 'No setting found.'); list.appendChild(none); }
		});
		box.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') { box.value = ''; close(); }
			if (e.key === 'Enter') e.preventDefault();
			if (e.key === 'ArrowDown') { var first = list.querySelector('button'); if (first) { e.preventDefault(); first.focus(); } }
		});
		list.addEventListener('keydown', function (e) {
			var li = e.target.closest('li'), to = e.key === 'ArrowDown' ? li.nextElementSibling : e.key === 'ArrowUp' ? li.previousElementSibling : null;
			if (e.key === 'Escape') { close(); box.focus(); }
			else if (to) { e.preventDefault(); to.querySelector('button').focus(); }
		});
		document.addEventListener('click', function (e) { if (!find.contains(e.target)) close(); });
	}

	/* Links that open a section: <a href="#brand" data-goto> */
	root.addEventListener('click', function (e) {
		var a = e.target.closest('[data-goto]');
		if (a) { e.preventDefault(); root.querySelector('[aria-controls="' + a.getAttribute('href').slice(1) + '"]').click(); window.scrollTo(0, 0); }
	});

	/* Visual editors (wp_editor) report typing to the form, so the save bar appears */
	if (window.jQuery) {
		window.jQuery(document).on('tinymce-editor-init', function (e, editor) {
			var area = editor.getElement();
			if (!root.contains(area)) return;
			editor.on('input change undo redo', function () { if (editor.isDirty()) { editor.save({ no_events: true }); changed(area); } });
			if (form) form.addEventListener('reset', function () { setTimeout(function () { editor.setContent(window.switchEditors ? window.switchEditors.wpautop(area.value) : area.value); editor.setDirty(false); }, 0); });
		});
	}

	/* Discard: native reset does not restore hidden inputs or repeater rows */
	if (form) {
		var saved = [];
		form.querySelectorAll('.wpui-repeater__list, .wpui-media').forEach(function (n) { saved.push([n, n.innerHTML, n.className]); });
		form.addEventListener('reset', function () {
			if (touched) touched.value = '';
			saved.forEach(function (s) { s[0].innerHTML = s[1]; s[0].className = s[2]; });
			setTimeout(function () { paint(); dependents(); }, 0);
		});
	}
	window.wpuiThemePaint = paint;
	paint();
})();
