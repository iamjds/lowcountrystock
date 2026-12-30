/**
 * Lowcountry Stock admin:
 *  - Asset Upload Checklist editor (signed direct-to-Cloudinary chunked upload, finalize, preview polling)
 *  - Live publish checklist
 *  - Settings "Test connection"
 */
(function () {
	'use strict';

	/* ---------------- Settings: test connection ---------------- */
	var testBtn = document.getElementById('lcs-test-connection');
	if (testBtn) {
		testBtn.addEventListener('click', function () {
			var out = document.getElementById('lcs-test-result');
			out.textContent = '…';
			out.className = 'lcs-test-result';
			var fd = new FormData();
			fd.append('action', 'lcs_test_connection');
			fd.append('_ajax_nonce', testBtn.getAttribute('data-nonce'));
			fetch(window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: fd })
				.then(function (r) { return r.json(); })
				.then(function (j) {
					out.textContent = (j.data && j.data.message) || (j.success ? 'OK' : 'Failed');
					out.className = 'lcs-test-result ' + (j.success ? 'is-ok' : 'is-error');
				})
				.catch(function (e) { out.textContent = e.message; out.className = 'lcs-test-result is-error'; });
		});
	}

	/* ---------------- Asset editor ---------------- */
	var cfg = window.LCSEditor;
	var root = document.getElementById('lcs-editor');
	if (!cfg || !root) return;

	var state = cfg.asset || { has_master: false };
	var i18n = cfg.i18n;
	var $ = function (sel) { return root.querySelector(sel); };
	var el = {
		input: document.getElementById('lcs-file-input'),
		drop: $('[data-lcs-drop]'),
		dropLabel: $('[data-lcs-drop-label]'),
		progress: $('[data-lcs-progress]'),
		bar: $('[data-lcs-progress-bar]'),
		text: $('[data-lcs-progress-text]'),
		cancel: $('[data-lcs-cancel]'),
		error: $('[data-lcs-error]'),
		file: $('[data-lcs-file]'),
		preview: $('[data-lcs-preview]'),
		details: $('[data-lcs-details]'),
		status: $('[data-lcs-status]'),
		replace: $('[data-lcs-replace]'),
		refresh: $('[data-lcs-refresh]'),
		rebuild: $('[data-lcs-rebuild]'),
		remove: $('[data-lcs-remove]'),
		drone: document.getElementById('lcs_drone'),
		droneHint: $('[data-lcs-drone-hint]'),
		priceRows: Array.prototype.slice.call(root.querySelectorAll('[data-lcs-license]')),
		priceWarning: $('[data-lcs-price-warning]'),
		checklist: $('[data-lcs-checklist]')
	};

	var busy = false;
	var currentXhr = null;
	var cancelled = false;
	var pollTimer = null;

	function ajax(action, data) {
		var fd = new FormData();
		fd.append('action', action);
		fd.append('_ajax_nonce', cfg.nonce);
		fd.append('post_id', cfg.postId);
		Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
		return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
			.then(function (r) { return r.json().catch(function () { throw new Error('Unexpected server response (' + r.status + ').'); }); })
			.then(function (j) {
				if (!j.success) throw new Error((j.data && j.data.message) || 'Request failed.');
				return j.data;
			});
	}

	function showError(msg) {
		el.error.hidden = !msg;
		el.error.querySelector('p').textContent = msg || '';
	}

	function setBusy(on) {
		busy = on;
		el.progress.hidden = !on;
		el.drop.classList.toggle('is-busy', on);
		el.input.disabled = on;
		if (!on) { el.bar.style.width = '0'; }
	}

	function setProgress(loaded, total, label) {
		var pct = total ? Math.min(100, Math.round((loaded / total) * 100)) : 0;
		el.bar.style.width = pct + '%';
		el.text.textContent = label || (i18n.uploading + ' ' + pct + '% (' + fmtBytes(loaded) + ' / ' + fmtBytes(total) + ')');
	}

	function fmtBytes(b) {
		if (!b) return '0 MB';
		var u = ['B', 'KB', 'MB', 'GB'], i = 0;
		while (b >= 1024 && i < u.length - 1) { b /= 1024; i++; }
		return b.toFixed(i >= 2 ? 1 : 0) + ' ' + u[i];
	}

	function detectType(file) {
		var t = file.type || '';
		if (t.indexOf('video/') === 0) return 'video';
		if (t.indexOf('image/') === 0) return 'image';
		var ext = (file.name.split('.').pop() || '').toLowerCase();
		if (['mp4', 'mov', 'm4v', 'mxf', 'mkv', 'webm', 'avi'].indexOf(ext) > -1) return 'video';
		if (['jpg', 'jpeg', 'png', 'tif', 'tiff', 'webp', 'heic', 'heif', 'dng', 'avif'].indexOf(ext) > -1) return 'image';
		return null;
	}

	function sendChunk(url, params, blob, name, start, end, total, uid, chunked) {
		return new Promise(function (resolve, reject) {
			var fd = new FormData();
			Object.keys(params).forEach(function (k) { fd.append(k, params[k]); });
			fd.append('file', blob, name);
			var xhr = new XMLHttpRequest();
			currentXhr = xhr;
			xhr.open('POST', url);
			if (chunked) {
				xhr.setRequestHeader('X-Unique-Upload-Id', uid);
				xhr.setRequestHeader('Content-Range', 'bytes ' + start + '-' + (end - 1) + '/' + total);
			}
			xhr.upload.onprogress = function (e) { if (e.lengthComputable) setProgress(start + e.loaded, total); };
			xhr.onload = function () {
				var body = {};
				try { body = JSON.parse(xhr.responseText); } catch (e) {}
				if (xhr.status >= 200 && xhr.status < 300) resolve(body);
				else {
					var err = new Error((body.error && body.error.message) || ('Upload failed (HTTP ' + xhr.status + ').'));
					err.fatal = xhr.status >= 400 && xhr.status < 500;
					reject(err);
				}
			};
			xhr.onerror = function () { reject(new Error('Network error during upload. Check your connection and try again.')); };
			xhr.onabort = function () { var e = new Error('Upload cancelled.'); e.fatal = true; reject(e); };
			xhr.send(fd);
		});
	}

	function withRetry(fn, tries) {
		return fn().catch(function (err) {
			if (cancelled || err.fatal || tries <= 1) throw err;
			return new Promise(function (r) { setTimeout(r, 2000); }).then(function () { return withRetry(fn, tries - 1); });
		});
	}

	function upload(file) {
		showError('');
		var rt = detectType(file);
		if (!rt) { showError(i18n.unsupported); return; }
		if (state.has_master && !window.confirm(i18n.replaceConfirm)) return;

		cancelled = false;
		setBusy(true);
		setProgress(0, file.size);

		ajax('lcs_sign_upload', { resource_type: rt })
			.then(function (sig) {
				var size = file.size;
				var chunk = sig.chunk_size || 20971520;
				var chunked = size > chunk;
				var uid = 'lcs' + Date.now() + Math.random().toString(36).slice(2, 10);
				var start = 0;
				var last = null;
				function next() {
					if (cancelled) { var e = new Error('Upload cancelled.'); e.fatal = true; throw e; }
					if (start >= size) return Promise.resolve(last);
					var end = Math.min(start + chunk, size);
					var s = start;
					return withRetry(function () {
						return sendChunk(sig.upload_url, sig.params, file.slice(s, end), file.name, s, end, size, uid, chunked);
					}, 3).then(function (res) { last = res; start = end; return next(); });
				}
				return next().then(function (res) { return { res: res || {}, sig: sig }; });
			})
			.then(function (r) {
				setProgress(file.size, file.size, i18n.saving);
				return ajax('lcs_finalize_upload', {
					resource_type: rt,
					public_id: r.res.public_id || r.sig.params.public_id,
					upload: JSON.stringify({
						width: r.res.width, height: r.res.height, duration: r.res.duration,
						format: r.res.format, bytes: r.res.bytes || file.size, original_filename: file.name
					})
				});
			})
			.then(function (data) {
				state = data;
				if (el.drone) el.drone.value = data.drone ? 'yes' : 'no';
				if (el.droneHint) el.droneHint.textContent = i18n.droneDetected;
				render();
				startPolling();
			})
			.catch(function (err) { showError(err.message); })
			.then(function () { setBusy(false); el.input.value = ''; updateChecklist(); updatePrices(); });
	}

	function render() {
		var has = !!state.has_master;
		el.file.hidden = !has;
		el.drop.hidden = has;
		el.preview.innerHTML = '';
		el.details.innerHTML = '';
		if (!has) { el.status.textContent = ''; return; }

		var isVideo = state.resource_type === 'video';
		if (isVideo && state.previews_ready && state.preview_url) {
			var v = document.createElement('video');
			v.src = state.preview_url;
			v.poster = state.poster_url || '';
			v.controls = true; v.muted = true; v.playsInline = true; v.preload = 'metadata';
			el.preview.appendChild(v);
		} else if (state.previews_ready || !isVideo) {
			var img = document.createElement('img');
			img.alt = '';
			img.src = isVideo ? (state.poster_url || state.thumb_url) : (state.preview_url || state.thumb_url);
			img.onerror = function () { el.preview.innerHTML = '<div class="lcs-file__placeholder">' + i18n.processing + '</div>'; };
			el.preview.appendChild(img);
		} else {
			el.preview.innerHTML = '<div class="lcs-file__placeholder"><span class="spinner is-active"></span>' + i18n.processing + '</div>';
		}

		var rows = [
			['Media type', state.media_type],
			['Orientation', state.orientation],
			['Resolution', state.resolution],
			['Dimensions', state.dimensions],
			['Duration', state.duration],
			['Format', state.format],
			['File size', state.filesize],
			['Camera', state.camera, 'Private, not shown to buyers'],
			['Original file', state.original_filename]
		];
		rows.forEach(function (r) {
			if (!r[1]) return;
			var dt = document.createElement('dt'); dt.textContent = r[0];
			if (r[2]) {
				var note = document.createElement('span');
				note.className = 'lcs-file__note';
				note.textContent = r[2];
				dt.appendChild(note);
			}
			var dd = document.createElement('dd'); dd.textContent = r[1];
			el.details.appendChild(dt); el.details.appendChild(dd);
		});
		el.status.textContent = state.previews_ready ? i18n.ready : i18n.processing;
		el.status.className = 'lcs-file__status ' + (state.previews_ready ? 'is-ok' : 'is-pending');
	}

	function startPolling() {
		clearTimeout(pollTimer);
		if (!state.has_master || state.previews_ready) return;
		var attempts = 0;
		(function tick() {
			pollTimer = setTimeout(function () {
				attempts++;
				ajax('lcs_preview_status', {}).then(function (data) {
					state = data; render();
					if (!data.previews_ready) {
						if (attempts < 40) tick();
						else el.status.textContent = i18n.stillWorking;
					}
				}).catch(function () { if (attempts < 40) tick(); });
			}, attempts < 4 ? 5000 : 15000);
		})();
	}

	/* ---- events ---- */
	el.input.addEventListener('change', function () { if (el.input.files[0]) upload(el.input.files[0]); });
	['dragenter', 'dragover'].forEach(function (t) {
		el.drop.addEventListener(t, function (e) { e.preventDefault(); if (!busy) el.drop.classList.add('is-over'); });
	});
	['dragleave', 'drop'].forEach(function (t) {
		el.drop.addEventListener(t, function (e) { e.preventDefault(); el.drop.classList.remove('is-over'); });
	});
	el.drop.addEventListener('drop', function (e) {
		if (busy || el.input.disabled) return;
		var f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
		if (f) upload(f);
	});
	el.cancel.addEventListener('click', function () { cancelled = true; if (currentXhr) currentXhr.abort(); });
	el.replace.addEventListener('click', function () { el.input.click(); });
	el.refresh.addEventListener('click', function () {
		el.status.textContent = '…';
		ajax('lcs_preview_status', {}).then(function (d) { state = d; render(); if (!d.previews_ready) startPolling(); }).catch(function (e) { showError(e.message); });
	});
	el.rebuild.addEventListener('click', function () {
		ajax('lcs_rebuild_previews', {}).then(function (d) { state = d; render(); startPolling(); }).catch(function (e) { showError(e.message); });
	});
	el.remove.addEventListener('click', function () {
		if (!window.confirm(i18n.removeConfirm)) return;
		ajax('lcs_remove_master', {}).then(function (d) { state = d; render(); updateChecklist(); updatePrices(); }).catch(function (e) { showError(e.message); });
	});
	if (el.drone) el.drone.addEventListener('change', function () { if (el.droneHint) el.droneHint.textContent = ''; });
	window.addEventListener('beforeunload', function (e) { if (busy) { e.preventDefault(); e.returnValue = i18n.leaveWarning; return i18n.leaveWarning; } });

	/* ---- pricing: default by media type, custom price per license ---- */
	function money(n) { return cfg.currency + (Math.round(n * 100) / 100).toFixed(2).replace(/\.00$/, ''); }
	function updatePrices() {
		var prev = null;
		var warning = '';
		el.priceRows.forEach(function (row) {
			var key = row.getAttribute('data-lcs-license');
			var custom = parseFloat(row.querySelector('input').value);
			var defCell = row.querySelector('[data-lcs-default]');
			var finalCell = row.querySelector('[data-lcs-final]');
			var hasCustom = custom > 0;
			row.classList.toggle('is-custom', hasCustom);
			if (!state.has_master && !hasCustom) {
				// No file yet, so we don't know if it's a photo or a video.
				defCell.textContent = money(cfg.prices.image[key]) + ' ' + i18n.photo + ' · ' + money(cfg.prices.video[key]) + ' ' + i18n.video;
				finalCell.textContent = '—';
				prev = null;
				return;
			}
			var def = cfg.prices[state.resource_type === 'video' ? 'video' : 'image'][key];
			defCell.textContent = state.has_master ? money(def) : money(cfg.prices.image[key]) + ' ' + i18n.photo + ' · ' + money(cfg.prices.video[key]) + ' ' + i18n.video;
			var price = hasCustom ? custom : def;
			finalCell.textContent = money(price);
			if (prev && price < prev.price && !warning) {
				warning = i18n.priceOrder.replace('%1$s', cfg.licenses[key]).replace('%2$s', cfg.licenses[prev.key]);
			}
			prev = { key: key, price: price };
		});
		el.priceWarning.textContent = warning;
		el.priceWarning.hidden = !warning;
	}
	el.priceRows.forEach(function (row) { row.addEventListener('input', updatePrices); });

	/* ---- live checklist ---- */
	function editorText() {
		if (window.tinymce && window.tinymce.get('content') && !window.tinymce.get('content').isHidden()) {
			return window.tinymce.get('content').getContent({ format: 'text' }) || '';
		}
		var ta = document.getElementById('content');
		return ta ? ta.value.replace(/<[^>]*>/g, '') : '';
	}
	function checks() {
		var title = document.getElementById('title');
		var cats = Array.prototype.slice.call(document.querySelectorAll('#product_catchecklist input:checked'));
		var tagBox = document.querySelector('#tagsdiv-product_tag');
		var tagsHidden = tagBox && tagBox.querySelector('textarea.the-tags');
		var tagsNew = tagBox && tagBox.querySelector('input.newtag');
		return {
			file: !!state.has_master,
			title: !!(title && title.value.trim()),
			description: editorText().trim().length > 0,
			category: cats.some(function (i) { return String(i.value) !== String(cfg.defaultCat); }),
			tags: !!((tagsHidden && tagsHidden.value.trim()) || (tagsNew && tagsNew.value.trim()))
		};
	}
	var publishNote = null;
	function updateChecklist() {
		var c = checks();
		var missing = 0;
		el.checklist.querySelectorAll('[data-check]').forEach(function (li) {
			var ok = !!c[li.getAttribute('data-check')];
			li.classList.toggle('is-done', ok);
			if (!ok) missing++;
		});
		var box = document.getElementById('major-publishing-actions');
		if (box) {
			if (!publishNote) {
				publishNote = document.createElement('p');
				publishNote.className = 'lcs-publish-note';
				box.parentNode.insertBefore(publishNote, box);
			}
			publishNote.textContent = missing ? (i18n.missing + ' ' + missing) : i18n.allSet;
			publishNote.classList.toggle('is-ok', !missing);
		}
	}

	render();
	updatePrices();
	updateChecklist();
	setInterval(updateChecklist, 1500);
	if (state.has_master && !state.previews_ready) startPolling();
})();
