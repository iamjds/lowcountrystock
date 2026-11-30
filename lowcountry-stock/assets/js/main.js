/**
 * Lowcountry Stock front-end behaviour (no dependencies).
 * - Hover-to-play video clips in result grids (pointer devices only)
 * - Auto-submit filter bar
 * - Mobile navigation toggle
 * - License selector updates the button price
 */
(function () {
	'use strict';

	var canHover = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	// Hover video previews.
	if (canHover && !reduceMotion) {
		document.addEventListener('mouseover', function (e) {
			var card = e.target.closest && e.target.closest('.asset-card[data-clip]');
			if (!card || card.querySelector('video')) return;
			var v = document.createElement('video');
			v.muted = true;
			v.loop = true;
			v.playsInline = true;
			v.setAttribute('muted', '');
			v.setAttribute('playsinline', '');
			v.preload = 'auto';
			v.src = card.getAttribute('data-clip');
			v.style.opacity = '0';
			v.style.transition = 'opacity .2s';
			v.addEventListener('playing', function () { v.style.opacity = '1'; });
			card.appendChild(v);
			var p = v.play();
			if (p && p.catch) p.catch(function () {});
		});
		document.addEventListener('mouseout', function (e) {
			var card = e.target.closest && e.target.closest('.asset-card[data-clip]');
			if (!card || (e.relatedTarget && card.contains(e.relatedTarget))) return;
			var v = card.querySelector('video');
			if (v) { v.pause(); v.removeAttribute('src'); v.load(); v.remove(); }
		});
	}

	// Broken thumbnails (e.g. a video still being processed) fall back to the placeholder.
	document.addEventListener('error', function (e) {
		var img = e.target;
		if (img && img.tagName === 'IMG' && img.closest) {
			var card = img.closest('.asset-card');
			if (card) card.classList.add('is-broken');
		}
	}, true);

	// Filter bar auto-submit.
	document.querySelectorAll('form[data-autosubmit]').forEach(function (form) {
		form.addEventListener('change', function (e) {
			if (e.target.name === 'media') {
				var res = form.querySelector('select[name="resolution"]');
				if (res) res.value = '';
			}
			// Drop empty params for cleaner URLs.
			form.querySelectorAll('select').forEach(function (s) { s.disabled = s.value === ''; });
			form.submit();
		});
	});

	// Mobile nav.
	var toggle = document.querySelector('.nav-toggle');
	var nav = document.getElementById('primary-nav');
	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			var open = nav.classList.toggle('is-open');
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	}

	// Close the Browse dropdown when clicking elsewhere.
	document.addEventListener('click', function (e) {
		document.querySelectorAll('details.nav-dropdown[open]').forEach(function (d) {
			if (!d.contains(e.target)) d.removeAttribute('open');
		});
	});

	// License price on the add-to-cart button.
	document.querySelectorAll('form[data-license-form]').forEach(function (form) {
		var label = form.querySelector('[data-license-price]');
		function update() {
			var checked = form.querySelector('input[name="lcs_license"]:checked');
			if (label && checked) label.textContent = '· ' + checked.getAttribute('data-price');
		}
		form.addEventListener('change', update);
		update();
	});
})();
