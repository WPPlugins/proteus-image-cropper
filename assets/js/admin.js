/**
 * Proteus Image Cropper (Cropper[Next]) — crop screen and preset manager.
 *
 * The preview canvas has the same shape as the output size. The browser only
 * works out which part of the original to keep; the server does the real
 * cropping and scaling at full quality.
 */
(() => {
	'use strict';

	const cfg = window.ProteusImageCropper;
	if (!cfg) {
		return;
	}

	const byId = (id) => document.getElementById(id);

	/* ---------- preset manager (administrators) ---------- */

	const rows = byId('pic-preset-rows');
	const template = byId('pic-preset-template');
	const addPreset = byId('pic-add-preset');
	if (rows && template && addPreset) {
		addPreset.addEventListener('click', () => {
			rows.append(template.content.cloneNode(true));
			const inputs = rows.querySelectorAll('input[type="text"]');
			inputs[inputs.length - 1].focus();
		});
		rows.addEventListener('click', (event) => {
			const button = event.target.closest('.pic__remove-preset');
			if (button) {
				button.closest('tr').remove();
			}
		});
	}

	const el = {
		drop: byId('pic-drop'),
		file: byId('pic-file'),
		sourceMeta: byId('pic-source-meta'),
		preset: byId('pic-preset'),
		customWrap: byId('pic-custom-size'),
		customW: byId('pic-custom-width'),
		customH: byId('pic-custom-height'),
		format: byId('pic-format'),
		quality: byId('pic-quality'),
		filename: byId('pic-filename'),
		ext: byId('pic-ext'),
		title: byId('pic-title'),
		alt: byId('pic-alt'),
		caption: byId('pic-caption'),
		save: byId('pic-save'),
		progress: byId('pic-progress'),
		notice: byId('pic-notice'),
		canvas: byId('pic-canvas'),
		empty: byId('pic-empty'),
		outputLabel: byId('pic-output-label'),
		zoom: byId('pic-zoom'),
		reset: byId('pic-reset'),
		cropMeta: byId('pic-crop-meta'),
		resultsWrap: byId('pic-results-wrap'),
		results: byId('pic-results'),
	};

	if (Object.values(el).some((node) => !node)) {
		return;
	}

	const PREVIEW_LONG_SIDE = 1200;
	const MAX_ZOOM = 5;
	const ACCEPTED = ['image/jpeg', 'image/png', 'image/webp'];
	const ctx = el.canvas.getContext('2d');

	const state = {
		file: null,
		image: null,
		output: null, // { id, label, width, height }
		baseScale: 1, // canvas pixels per source pixel at zoom 1
		zoom: 1,
		offsetX: 0,
		offsetY: 0,
		drag: null,
		busy: false,
		filenameEdited: false,
	};

	/* ---------- small helpers ---------- */

	const format = (template, ...values) =>
		values
			.reduce((text, value, i) => text.replace(`%${i + 1}$s`, value).replace('%s', value), template)
			.replace('%%', '%');

	const megabytes = (bytes) => `${(bytes / 1048576).toFixed(1)} MB`;

	const slugify = (text) =>
		text
			.toLowerCase()
			.normalize('NFD')
			.replace(/[̀-ͯ]/g, '')
			.replace(/\.[a-z0-9]+$/i, '')
			.replace(/[^a-z0-9]+/g, '-')
			.replace(/^-+|-+$/g, '');

	function notice(message = '', type = '') {
		el.notice.textContent = message;
		el.notice.className = 'pic__notice' + (type ? ` pic__notice--${type}` : '');
	}

	/* ---------- output size ---------- */

	function readOutput() {
		const id = el.preset.value;
		if (id === 'custom') {
			const width = parseInt(el.customW.value, 10);
			const height = parseInt(el.customH.value, 10);
			const ok = (n) => Number.isFinite(n) && n >= cfg.minSize && n <= cfg.maxSize;
			if (!ok(width) || !ok(height)) {
				return null;
			}
			return { id, label: 'Custom', width, height };
		}
		const preset = cfg.presets.find((p) => p.id === id);
		return preset ? { ...preset, width: Number(preset.width), height: Number(preset.height) } : null;
	}

	function applyOutput() {
		el.customWrap.hidden = el.preset.value !== 'custom';
		state.output = readOutput();

		if (!state.output) {
			el.outputLabel.textContent = '';
			notice(format(cfg.i18n.customInvalid, cfg.minSize, cfg.maxSize), 'error');
			refresh();
			return;
		}

		notice();
		const { width, height } = state.output;
		// Preview is always full-size on screen, whatever the output size.
		const long = PREVIEW_LONG_SIDE;
		const ratio = width / height;
		el.canvas.width = ratio >= 1 ? long : Math.round(long * ratio);
		el.canvas.height = ratio >= 1 ? Math.round(long / ratio) : long;
		el.outputLabel.textContent = `${width} × ${height}`;

		suggestFilename();
		resetCrop();
	}

	/* ---------- crop maths ---------- */

	const scale = () => state.baseScale * state.zoom;

	function resetCrop() {
		state.zoom = 1;
		el.zoom.value = '1';
		if (state.image) {
			state.baseScale = Math.max(el.canvas.width / state.image.width, el.canvas.height / state.image.height);
			state.offsetX = (el.canvas.width - state.image.width * scale()) / 2;
			state.offsetY = (el.canvas.height - state.image.height * scale()) / 2;
		}
		draw();
	}

	// Keep the image covering the whole frame — no empty edges.
	function clampOffsets() {
		if (!state.image) {
			return;
		}
		const w = state.image.width * scale();
		const h = state.image.height * scale();
		state.offsetX = Math.min(0, Math.max(el.canvas.width - w, state.offsetX));
		state.offsetY = Math.min(0, Math.max(el.canvas.height - h, state.offsetY));
	}

	// Zoom while keeping the point under (px, py) fixed.
	function zoomTo(newZoom, px = el.canvas.width / 2, py = el.canvas.height / 2) {
		if (!state.image) {
			return;
		}
		const before = scale();
		state.zoom = Math.min(MAX_ZOOM, Math.max(1, newZoom));
		const after = scale();
		state.offsetX = px - ((px - state.offsetX) / before) * after;
		state.offsetY = py - ((py - state.offsetY) / before) * after;
		el.zoom.value = String(state.zoom);
		draw();
	}

	function cropBox() {
		if (!state.image) {
			return null;
		}
		const s = scale();
		return {
			x: Math.max(0, -state.offsetX / s),
			y: Math.max(0, -state.offsetY / s),
			width: el.canvas.width / s,
			height: el.canvas.height / s,
		};
	}

	/* ---------- drawing and controls ---------- */

	function draw() {
		clampOffsets();
		ctx.fillStyle = '#eef1f6';
		ctx.fillRect(0, 0, el.canvas.width, el.canvas.height);

		if (state.image) {
			const s = scale();
			ctx.imageSmoothingEnabled = true;
			ctx.imageSmoothingQuality = 'high';
			ctx.drawImage(state.image, state.offsetX, state.offsetY, state.image.width * s, state.image.height * s);
			drawThirds();
		}
		el.empty.hidden = Boolean(state.image);
		refresh();
	}

	// Rule-of-thirds guides help with framing.
	function drawThirds() {
		ctx.save();
		ctx.beginPath();
		for (let i = 1; i < 3; i++) {
			const x = (el.canvas.width / 3) * i;
			const y = (el.canvas.height / 3) * i;
			ctx.moveTo(x, 0);
			ctx.lineTo(x, el.canvas.height);
			ctx.moveTo(0, y);
			ctx.lineTo(el.canvas.width, y);
		}
		// A dark line under a light one shows up on both bright and dark photos.
		const width = Math.max(1, el.canvas.width / 900);
		ctx.strokeStyle = 'rgba(0,0,0,0.25)';
		ctx.lineWidth = width * 3;
		ctx.stroke();
		ctx.strokeStyle = 'rgba(255,255,255,0.6)';
		ctx.lineWidth = width;
		ctx.stroke();
		ctx.restore();
	}

	function refresh() {
		const ready = Boolean(state.image && state.output);
		el.zoom.disabled = !ready || state.busy;
		el.reset.disabled = !ready || state.busy;

		let cropOk = false;
		const box = cropBox();
		if (ready && box) {
			const enough = box.width + 0.5 >= state.output.width && box.height + 0.5 >= state.output.height;
			cropOk = enough || cfg.allowUpscale;
			const size = format(cfg.i18n.sourceCrop, Math.round(box.width), Math.round(box.height));
			let note = cfg.i18n.cropGood;
			let tone = 'good';
			if (!enough) {
				note = cfg.allowUpscale ? cfg.i18n.cropUpscale : cfg.i18n.cropBlocked;
				tone = cfg.allowUpscale ? 'warn' : 'bad';
			}
			el.cropMeta.textContent = `${size} ${note}`;
			el.cropMeta.className = `pic__crop-meta pic__crop-meta--${tone}`;
		} else {
			el.cropMeta.textContent = '';
		}

		el.ext.textContent = el.format.value === 'webp' ? '.webp' : '.jpg';
		el.save.disabled = !(ready && cropOk && !state.busy);
	}

	function suggestFilename() {
		if (state.filenameEdited || !state.file || !state.output) {
			return;
		}
		el.filename.value = `${slugify(state.file.name) || 'image'}-${state.output.width}x${state.output.height}`;
	}

	/* ---------- loading a file ---------- */

	async function loadFile(file) {
		notice();
		if (!file) {
			return;
		}
		if (!ACCEPTED.includes(file.type)) {
			notice(cfg.i18n.wrongType, 'error');
			return;
		}
		if (cfg.maxUpload && file.size > cfg.maxUpload) {
			notice(format(cfg.i18n.tooBig, megabytes(cfg.maxUpload)), 'error');
			return;
		}

		try {
			const image = await openImage(file);
			if (state.image && typeof state.image.close === 'function') {
				state.image.close();
			}
			state.file = file;
			state.image = image;
			state.filenameEdited = false;
			el.sourceMeta.textContent = `${file.name} — ${image.width} × ${image.height} px — ${megabytes(file.size)}`;
			suggestFilename();
			resetCrop();
			el.canvas.focus({ preventScroll: true });
		} catch (error) {
			notice(cfg.i18n.loadError, 'error');
		}
	}

	// Photos open upright (camera rotation applied), matching what the server does.
	async function openImage(file) {
		if ('createImageBitmap' in window) {
			try {
				return await createImageBitmap(file, { imageOrientation: 'from-image' });
			} catch (e) {
				// Fall through to an <img> element.
			}
		}
		return new Promise((resolve, reject) => {
			const url = URL.createObjectURL(file);
			const img = new Image();
			img.onload = () => {
				URL.revokeObjectURL(url);
				resolve(img);
			};
			img.onerror = () => {
				URL.revokeObjectURL(url);
				reject(new Error('load'));
			};
			img.src = url;
		});
	}

	/* ---------- pointer, wheel and keyboard ---------- */

	function canvasPoint(event) {
		const rect = el.canvas.getBoundingClientRect();
		return {
			x: (event.clientX - rect.left) * (el.canvas.width / rect.width),
			y: (event.clientY - rect.top) * (el.canvas.height / rect.height),
		};
	}

	el.canvas.addEventListener('pointerdown', (event) => {
		if (!state.image || state.busy) {
			return;
		}
		const p = canvasPoint(event);
		state.drag = { id: event.pointerId, x: p.x, y: p.y };
		el.canvas.setPointerCapture(event.pointerId);
		el.canvas.classList.add('is-dragging');
	});

	el.canvas.addEventListener('pointermove', (event) => {
		if (!state.drag || event.pointerId !== state.drag.id) {
			return;
		}
		const p = canvasPoint(event);
		state.offsetX += p.x - state.drag.x;
		state.offsetY += p.y - state.drag.y;
		state.drag.x = p.x;
		state.drag.y = p.y;
		draw();
	});

	const endDrag = (event) => {
		if (state.drag && event.pointerId === state.drag.id) {
			state.drag = null;
			el.canvas.classList.remove('is-dragging');
		}
	};
	el.canvas.addEventListener('pointerup', endDrag);
	el.canvas.addEventListener('pointercancel', endDrag);

	el.canvas.addEventListener(
		'wheel',
		(event) => {
			if (!state.image || state.busy) {
				return;
			}
			event.preventDefault();
			const p = canvasPoint(event);
			zoomTo(state.zoom * Math.exp(-event.deltaY * 0.0015), p.x, p.y);
		},
		{ passive: false }
	);

	el.canvas.addEventListener('keydown', (event) => {
		if (!state.image || state.busy) {
			return;
		}
		const step = event.shiftKey ? 50 : 10;
		const moves = { ArrowLeft: [step, 0], ArrowRight: [-step, 0], ArrowUp: [0, step], ArrowDown: [0, -step] };
		if (moves[event.key]) {
			event.preventDefault();
			state.offsetX += moves[event.key][0];
			state.offsetY += moves[event.key][1];
			draw();
		} else if (event.key === '+' || event.key === '=') {
			event.preventDefault();
			zoomTo(state.zoom * 1.1);
		} else if (event.key === '-' || event.key === '_') {
			event.preventDefault();
			zoomTo(state.zoom / 1.1);
		}
	});

	el.zoom.addEventListener('input', () => zoomTo(parseFloat(el.zoom.value)));
	el.reset.addEventListener('click', resetCrop);

	/* ---------- file picking and drag-and-drop ---------- */

	el.file.addEventListener('change', () => {
		loadFile(el.file.files[0]);
		el.file.value = '';
	});

	['dragenter', 'dragover'].forEach((type) =>
		el.drop.addEventListener(type, (event) => {
			event.preventDefault();
			el.drop.classList.add('is-over');
		})
	);
	['dragleave', 'drop'].forEach((type) =>
		el.drop.addEventListener(type, (event) => {
			event.preventDefault();
			el.drop.classList.remove('is-over');
		})
	);
	el.drop.addEventListener('drop', (event) => {
		const file = event.dataTransfer && event.dataTransfer.files[0];
		loadFile(file);
	});

	/* ---------- form fields ---------- */

	el.preset.addEventListener('change', applyOutput);
	el.customW.addEventListener('input', applyOutput);
	el.customH.addEventListener('input', applyOutput);
	el.format.addEventListener('change', refresh);
	el.filename.addEventListener('input', () => {
		state.filenameEdited = el.filename.value.trim() !== '';
	});

	/* ---------- saving ---------- */

	el.save.addEventListener('click', () => {
		const box = cropBox();
		if (!box || !state.output || state.busy) {
			return;
		}

		const data = new FormData();
		data.append('action', cfg.action);
		data.append('nonce', cfg.nonce);
		data.append('source', state.file, state.file.name);
		data.append('preset', state.output.id);
		data.append('width', String(state.output.width));
		data.append('height', String(state.output.height));
		data.append('crop_x', box.x.toFixed(3));
		data.append('crop_y', box.y.toFixed(3));
		data.append('crop_width', box.width.toFixed(3));
		data.append('crop_height', box.height.toFixed(3));
		data.append('format', el.format.value);
		data.append('quality', el.quality.value);
		data.append('filename', el.filename.value);
		data.append('title', el.title.value);
		data.append('alt', el.alt.value);
		data.append('caption', el.caption.value);

		state.busy = true;
		el.progress.hidden = false;
		el.progress.value = 0;
		notice(format(cfg.i18n.uploading, '0'));
		refresh();

		const xhr = new XMLHttpRequest();
		xhr.open('POST', cfg.ajaxUrl);
		xhr.responseType = 'json';

		xhr.upload.addEventListener('progress', (event) => {
			if (event.lengthComputable) {
				const pct = Math.round((event.loaded / event.total) * 100);
				el.progress.value = pct;
				notice(pct < 100 ? format(cfg.i18n.uploading, String(pct)) : cfg.i18n.processing);
			}
		});

		const finish = () => {
			state.busy = false;
			el.progress.hidden = true;
			refresh();
		};

		xhr.addEventListener('load', () => {
			const body = xhr.response;
			if (body && body.success) {
				addResult(body.data);
				notice(cfg.i18n.saved, 'success');
				state.filenameEdited = false;
				suggestFilename();
			} else {
				const message = body && body.data && body.data.message ? body.data.message : cfg.i18n.failed;
				notice(message, 'error');
			}
			finish();
		});

		xhr.addEventListener('error', () => {
			notice(cfg.i18n.failed, 'error');
			finish();
		});

		xhr.send(data);
	});

	function addResult(item) {
		const li = document.createElement('li');
		li.className = 'pic__result';

		const img = document.createElement('img');
		img.src = item.thumb;
		img.alt = '';
		img.loading = 'lazy';

		const info = document.createElement('div');
		const name = document.createElement('strong');
		name.textContent = item.filename;
		const meta = document.createElement('span');
		meta.textContent = `${item.width} × ${item.height} · ${item.filesize}`;

		const links = document.createElement('span');
		links.className = 'pic__result-links';

		const edit = document.createElement('a');
		edit.href = item.editUrl;
		edit.textContent = cfg.i18n.edit;

		const view = document.createElement('a');
		view.href = item.url;
		view.target = '_blank';
		view.rel = 'noopener';
		view.textContent = cfg.i18n.view;

		const copy = document.createElement('button');
		copy.type = 'button';
		copy.className = 'button-link';
		copy.textContent = cfg.i18n.copy;
		copy.addEventListener('click', async () => {
			try {
				await navigator.clipboard.writeText(item.url);
				copy.textContent = cfg.i18n.copied;
				setTimeout(() => (copy.textContent = cfg.i18n.copy), 1500);
			} catch (e) {
				window.prompt('URL', item.url);
			}
		});

		links.append(edit, view, copy);
		info.append(name, meta, links);
		li.append(img, info);
		el.results.prepend(li);
		el.resultsWrap.hidden = false;
	}

	/* ---------- start ---------- */

	applyOutput();
	draw();
})();
