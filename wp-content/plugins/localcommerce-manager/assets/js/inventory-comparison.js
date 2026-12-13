(function () {
	'use strict';
	const root = document.querySelector('[data-lc-inventory-comparison]');
	if (!root) return;
	const dataNode = root.querySelector('#lc-inventory-comparison-data');
	const productSelect = root.querySelector('[data-comparison-product]');
	const sessionsNode = root.querySelector('[data-comparison-sessions]');
	const tableBody = root.querySelector('[data-comparison-table] tbody');
	const stockChart = root.querySelector('[data-chart-stock]');
	const deltaChart = root.querySelector('[data-chart-delta]');
	const selectionCount = root.querySelector('[data-comparison-selection-count]');
	const emptyState = root.querySelector('[data-comparison-empty]');
	const periodButtons = Array.from(root.querySelectorAll('[data-period-preset]'));
	const periodFrom = root.querySelector('[data-period-from]');
	const periodTo = root.querySelector('[data-period-to]');
	const periodApply = root.querySelector('[data-period-apply]');
	const periodStatus = root.querySelector('[data-comparison-period-status]');
	const statusSelect = root.querySelector('[data-comparison-status]');
	const exportButton = root.querySelector('[data-comparison-export]');
	if (!dataNode || !productSelect || !sessionsNode || !tableBody || !stockChart || !deltaChart) return;
	let products;
	try { products = JSON.parse(dataNode.textContent || '[]'); }
	catch (error) { sessionsNode.textContent = 'Les données historiques ne peuvent pas être lues.'; return; }
	if (!Array.isArray(products) || !products.length) return;

	const format = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });
	const NS = 'http://www.w3.org/2000/svg';
	const metric = {
		sessions: root.querySelector('[data-metric-sessions]'),
		evolution: root.querySelector('[data-metric-evolution]'),
		change: root.querySelector('[data-metric-evolution-change]'),
		cumulative: root.querySelector('[data-metric-cumulative]')
	};
	const number = value => format.format(Number(value) || 0);
	const signed = value => (Number(value) > 0 ? '+' : '') + number(value);
	const dateLabel = value => typeof value === 'string' && value.length >= 10 ? value.slice(0, 10).split('-').reverse().join('/') : 'Date inconnue';
	let activePeriod = { from: '', to: '', preset: 'all' };
	let visibleSessions = [];
	let selectedSessions = [];
	function svg(tag, attrs, content) {
		const node = document.createElementNS(NS, tag);
		Object.entries(attrs || {}).forEach(([key, value]) => node.setAttribute(key, String(value)));
		if (content !== undefined) node.textContent = String(content);
		return node;
	}
	function addText(node, x, y, value, anchor) {
		node.appendChild(svg('text', { x, y, 'text-anchor': anchor || 'middle', fill: '#647169', 'font-size': 10, 'font-family': 'system-ui, sans-serif' }, value));
	}
	function showMessage(container, value) {
		container.replaceChildren();
		const note = document.createElement('p');
		note.className = 'description';
		note.textContent = value;
		container.appendChild(note);
	}
	function newChart(container, width, height, label) {
		const node = svg('svg', { viewBox: '0 0 ' + width + ' ' + height, width, height, role: 'img', 'aria-label': label, focusable: 'false' });
		container.replaceChildren(node);
		return node;
	}
	function grid(node, scale, min, max, left, right) {
		for (let i = 0; i <= 4; i += 1) {
			const value = min + (max - min) * i / 4, y = scale(value);
			node.appendChild(svg('line', { x1: left, x2: right, y1: y, y2: y, stroke: '#e8eee9' }));
			addText(node, left - 8, y + 3, number(Math.round(value)), 'end');
		}
	}
	function xLabels(node, rows, xAt, bottom) {
		rows.forEach((row, i) => {
			const x = xAt(i);
			node.appendChild(svg('line', { x1: x, x2: x, y1: bottom, y2: bottom + 5, stroke: '#aebbb2' }));
			addText(node, x, bottom + 18, dateLabel(row.date));
			addText(node, x, bottom + 32, row.reference.replace('LC-INV-', '#'));
		});
	}
	function drawStock(rows) {
		if (!rows.length) return showMessage(stockChart, 'Aucune session sélectionnée.');
		const width = Math.max(680, rows.length * 82 + 105), height = 282;
		const m = { top: 20, right: 20, bottom: 58, left: 58 }, bottom = height - m.bottom, right = width - m.right;
		const values = [];
		rows.forEach(row => { values.push(row.system_quantity); if (row.counted_quantity !== null) values.push(row.counted_quantity); });
		const min = Math.min(0, ...values), max = Math.max(1, ...values);
		const yAt = value => m.top + ((max - value) / (max - min)) * (bottom - m.top);
		const xAt = i => m.left + ((i + .5) / rows.length) * (right - m.left);
		const node = newChart(stockChart, width, height, 'Évolution du stock théorique et des quantités comptées');
		grid(node, yAt, min, max, m.left, right);
		xLabels(node, rows, xAt, bottom);
		function series(key, color, dash, label) {
			const points = rows.map((row, i) => row[key] === null ? null : { x: xAt(i), y: yAt(row[key]), row }).filter(Boolean);
			if (points.length > 1) node.appendChild(svg('polyline', { points: points.map(p => p.x + ',' + p.y).join(' '), fill: 'none', stroke: color, 'stroke-width': 2.8, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-dasharray': dash || '' }));
			points.forEach(p => {
				const dot = svg('circle', { cx: p.x, cy: p.y, r: 4.5, fill: color, stroke: '#fff', 'stroke-width': 1.5 });
				dot.appendChild(svg('title', {}, label + ' : ' + number(p.row[key]) + ' · ' + p.row.reference));
				node.appendChild(dot);
			});
		}
		series('system_quantity', '#245b4a', '', 'Stock théorique');
		series('counted_quantity', '#3b82a0', '6 4', 'Quantité comptée');
	}
	function drawDeltas(rows) {
		if (!rows.length || !rows.some(row => row.delta !== null)) return showMessage(deltaChart, 'Aucun écart calculable : enregistrez au moins un comptage.');
		let running = 0;
		const points = rows.map(row => { if (row.delta !== null) running += Number(row.delta); return Object.assign({}, row, { cumulative: running }); });
		const values = [0];
		points.forEach(row => { if (row.delta !== null) values.push(row.delta); values.push(row.cumulative); });
		const min = Math.min(...values), rawMax = Math.max(...values), max = rawMax === min ? min + 1 : rawMax;
		const width = Math.max(680, rows.length * 82 + 105), height = 282;
		const m = { top: 20, right: 20, bottom: 58, left: 58 }, bottom = height - m.bottom, right = width - m.right;
		const yAt = value => m.top + ((max - value) / (max - min)) * (bottom - m.top);
		const xAt = i => m.left + ((i + .5) / points.length) * (right - m.left);
		const node = newChart(deltaChart, width, height, 'Écarts par inventaire et cumul progressif des écarts constatés');
		grid(node, yAt, min, max, m.left, right);
		const zero = yAt(0);
		node.appendChild(svg('line', { x1: m.left, x2: right, y1: zero, y2: zero, stroke: '#8b9990', 'stroke-width': 1.5 }));
		points.forEach((row, i) => {
			if (row.delta === null) return;
			const y = yAt(row.delta), bar = svg('rect', { x: xAt(i) - 12, y: Math.min(zero, y), width: 24, height: Math.max(2, Math.abs(zero - y)), rx: 3, fill: row.delta >= 0 ? '#2f855a' : '#c05656', 'fill-opacity': .84 });
			bar.appendChild(svg('title', {}, 'Écart ' + signed(row.delta) + ' · ' + row.reference));
			node.appendChild(bar);
		});
		if (points.length > 1) node.appendChild(svg('polyline', { points: points.map((row, i) => xAt(i) + ',' + yAt(row.cumulative)).join(' '), fill: 'none', stroke: '#4c6fb1', 'stroke-width': 2.8, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }));
		points.forEach((row, i) => {
			const dot = svg('circle', { cx: xAt(i), cy: yAt(row.cumulative), r: 4, fill: '#4c6fb1', stroke: '#fff', 'stroke-width': 1.5 });
			dot.appendChild(svg('title', {}, 'Écart cumulé ' + signed(row.cumulative) + ' · ' + row.reference));
			node.appendChild(dot);
		});
		xLabels(node, rows, xAt, bottom);
	}
	function addCell(row, column, value, sign) {
		const td = document.createElement('td');
		td.dataset.column = column;
		if (sign) td.dataset.sign = sign;
		td.textContent = value;
		row.appendChild(td);
	}
	function render() {
		const product = products.find(item => Number(item.product_id) === Number(productSelect.value));
		if (!product) return;
		const selected = Array.from(sessionsNode.querySelectorAll('input[type="checkbox"]:checked')).map(input => Number(input.value));
		const rows = visibleSessions.filter(item => selected.includes(Number(item.inventory_id))).sort((a, b) => String(a.date).localeCompare(String(b.date)) || Number(a.inventory_id) - Number(b.inventory_id));
		selectedSessions = rows;
		if (exportButton) exportButton.disabled = rows.length === 0;
		let cumulative = 0;
		const counted = [];
		tableBody.replaceChildren();
		rows.forEach(session => {
			if (session.delta !== null) cumulative += Number(session.delta);
			const tr = document.createElement('tr');
			tr.dataset.inventoryId = String(session.inventory_id);
			tr.dataset.cumulativeDelta = String(cumulative);
			addCell(tr, 'date', dateLabel(session.date));
			addCell(tr, 'reference', session.reference);
			addCell(tr, 'status', session.status_label + ' · ' + session.line_status);
			addCell(tr, 'system', number(session.system_quantity));
			addCell(tr, 'counted', session.counted_quantity === null ? '—' : number(session.counted_quantity));
			const sign = session.delta === null ? '' : (session.delta > 0 ? 'positive' : (session.delta < 0 ? 'negative' : 'zero'));
			addCell(tr, 'delta', session.delta === null ? '—' : signed(session.delta), sign);
			addCell(tr, 'cumulative', signed(cumulative));
			tableBody.appendChild(tr);
			if (session.counted_quantity !== null) counted.push(Number(session.counted_quantity));
		});
		if (metric.sessions) metric.sessions.textContent = String(rows.length);
		if (metric.evolution) {
			metric.evolution.textContent = counted.length ? number(counted[0]) + ' → ' + number(counted[counted.length - 1]) : '—';
			if (metric.change) metric.change.textContent = counted.length > 1 ? 'Variation : ' + signed(counted[counted.length - 1] - counted[0]) : 'Aucun historique de comptage';
		}
		if (metric.cumulative) metric.cumulative.textContent = rows.some(row => row.delta !== null) ? signed(cumulative) : '—';
		if (selectionCount) selectionCount.textContent = rows.length + ' session(s) sélectionnée(s) sur ' + visibleSessions.length + ' dans cette période.';
		if (emptyState) {
			emptyState.hidden = rows.length > 0 && visibleSessions.length > 0;
			if (visibleSessions.length > 0 && !rows.length) emptyState.textContent = 'Sélectionnez au moins une session pour afficher les résultats.';
			if (!visibleSessions.length) emptyState.textContent = 'Aucun inventaire ne correspond aux filtres de période et de statut pour le produit choisi.';
		}
		drawStock(rows);
		drawDeltas(rows);
	}
	function csvCell(value, isNumeric) {
		let text = value === null || typeof value === 'undefined' ? '' : String(value);
		if (!isNumeric && /^[\\u0000-\\u0020]*[=+\\-@]/.test(text)) text = "'" + text;
		return '"' + text.replace(/"/g, '""') + '"';
	}
	function exportComparison() {
		const product = products.find(item => Number(item.product_id) === Number(productSelect.value));
		if (!product || !selectedSessions.length) return;
		const headers = [
			'Date', 'Identifiant produit', 'Produit', 'Identifiant inventaire', 'Référence inventaire',
			'Statut inventaire', 'État de la ligne', 'Stock théorique', 'Quantité comptée', 'Écart', 'Écart cumulé'
		];
		const lines = [headers];
		let cumulative = 0;
		selectedSessions.forEach(session => {
			if (session.delta !== null) cumulative += Number(session.delta);
			lines.push([
				String(session.date || '').slice(0, 10),
				product.product_id,
				product.product_name,
				session.inventory_id,
				session.reference,
				session.status_label,
				session.line_status,
				session.system_quantity,
				session.counted_quantity === null ? '' : session.counted_quantity,
				session.delta === null ? '' : session.delta,
				cumulative
			]);
		});
		const numericColumns = new Set([1, 3, 7, 8, 9, 10]);
		const csv = '\\uFEFF' + lines.map(line => line.map((value, index) => csvCell(value, numericColumns.has(index))).join(';')).join('\\r\\n');
		const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
		const url = URL.createObjectURL(blob);
		const link = document.createElement('a');
		link.href = url;
		link.download = 'comparaison-stock-' + Number(product.product_id) + '-' + dateValue(siteToday()) + '.csv';
		link.hidden = true;
		root.appendChild(link);
		link.click();
		link.remove();
		window.setTimeout(() => URL.revokeObjectURL(url), 1000);
	}
	function dateValue(date) {
		const year = date.getFullYear();
		const month = String(date.getMonth() + 1).padStart(2, '0');
		const day = String(date.getDate()).padStart(2, '0');
		return year + '-' + month + '-' + day;
	}
	function siteToday() {
		const parts = String(root.dataset.today || dateValue(new Date())).split('-').map(Number);
		return new Date(parts[0], parts[1] - 1, parts[2], 12, 0, 0, 0);
	}
	function subtractMonths(date, months) {
		const result = new Date(date);
		const day = result.getDate();
		result.setDate(1);
		result.setMonth(result.getMonth() - months);
		const lastDay = new Date(result.getFullYear(), result.getMonth() + 1, 0).getDate();
		result.setDate(Math.min(day, lastDay));
		return result;
	}
	function syncPeriodButtons(preset) {
		periodButtons.forEach(button => button.setAttribute('aria-pressed', button.dataset.periodPreset === preset ? 'true' : 'false'));
	}
	const statusLabels = { all: 'tous les statuts', open: 'en cours', completed: 'clôturés', cancelled: 'annulés' };
	function sessionsInPeriod(sessions) {
		const selectedStatus = statusSelect ? statusSelect.value : 'all';
		return sessions.filter(session => {
			const day = String(session.date || '').slice(0, 10);
			const inPeriod = (!activePeriod.from || day >= activePeriod.from) && (!activePeriod.to || day <= activePeriod.to);
			const hasStatus = selectedStatus === 'all' || session.status === selectedStatus;
			return inPeriod && hasStatus;
		});
	}
	function updatePeriodStatus(count) {
		if (!periodStatus) return;
		const from = activePeriod.from ? dateLabel(activePeriod.from) : 'début';
		const to = activePeriod.to ? dateLabel(activePeriod.to) : 'aujourd’hui';
		const selectedStatus = statusSelect ? statusSelect.value : 'all';
		const statusLabel = statusLabels[selectedStatus] || statusLabels.all;
		periodStatus.classList.remove('is-error');
		periodStatus.textContent = count + ' inventaire(s) dans la période ' + from + ' – ' + to + ' · ' + statusLabel + '.';
	}
	function buildPicker() {
		const product = products.find(item => Number(item.product_id) === Number(productSelect.value));
		sessionsNode.replaceChildren();
		visibleSessions = product ? sessionsInPeriod(product.sessions) : [];
		updatePeriodStatus(visibleSessions.length);
		if (!product || !visibleSessions.length) {
			showMessage(stockChart, 'Aucune session disponible sur cette période.');
			showMessage(deltaChart, 'Aucune session disponible sur cette période.');
			render();
			return;
		}
		const firstSelected = Math.max(0, visibleSessions.length - 8);
		visibleSessions.forEach((session, index) => {
			const label = document.createElement('label');
			label.className = 'lc-inventory-comparison__session-option';
			const input = document.createElement('input');
			input.type = 'checkbox';
			input.value = String(session.inventory_id);
			input.dataset.date = String(session.date || '').slice(0, 10);
			input.dataset.status = String(session.status || 'unknown');
			input.checked = index >= firstSelected;
			input.addEventListener('change', render);
			const content = document.createElement('span'), ref = document.createElement('strong'), detail = document.createElement('small');
			ref.textContent = session.reference;
			detail.textContent = dateLabel(session.date) + ' · ' + session.status_label + ' · Stock : ' + number(session.system_quantity);
			content.append(ref, detail);
			label.append(input, content);
			sessionsNode.appendChild(label);
		});
		render();
	}
	function applyPeriod(from, to, preset) {
		if (from && to && from > to) {
			if (periodFrom) periodFrom.setAttribute('aria-invalid', 'true');
			if (periodTo) periodTo.setAttribute('aria-invalid', 'true');
			if (periodStatus) {
				periodStatus.classList.add('is-error');
				periodStatus.textContent = 'La date de début doit être antérieure ou égale à la date de fin.';
			}
			return false;
		}
		if (periodFrom) periodFrom.removeAttribute('aria-invalid');
		if (periodTo) periodTo.removeAttribute('aria-invalid');
		activePeriod = { from: from || '', to: to || '', preset: preset || 'custom' };
		syncPeriodButtons(activePeriod.preset);
		buildPicker();
		return true;
	}
	function applyPreset(preset) {
		const today = siteToday();
		let from = '';
		let to = '';
		if (preset !== 'all') {
			to = dateValue(today);
			const days = { '7d': 7, '30d': 30, '90d': 90 };
			if (days[preset]) {
				const start = new Date(today);
				start.setDate(start.getDate() - days[preset] + 1);
				from = dateValue(start);
			} else if (preset === '6m' || preset === '12m') {
				from = dateValue(subtractMonths(today, preset === '6m' ? 6 : 12));
			} else {
				return;
			}
		}
		if (periodFrom) periodFrom.value = from;
		if (periodTo) periodTo.value = to;
		applyPeriod(from, to, preset);
	}
	productSelect.addEventListener('change', buildPicker);
	if (exportButton) exportButton.addEventListener('click', exportComparison);
	if (statusSelect) statusSelect.addEventListener('change', buildPicker);
	periodButtons.forEach(button => button.addEventListener('click', () => applyPreset(button.dataset.periodPreset)));
	const applyCustomPeriod = () => applyPeriod(periodFrom ? periodFrom.value : '', periodTo ? periodTo.value : '', 'custom');
	if (periodApply) periodApply.addEventListener('click', applyCustomPeriod);
	if (periodFrom) periodFrom.addEventListener('change', applyCustomPeriod);
	if (periodTo) periodTo.addEventListener('change', applyCustomPeriod);
	const all = root.querySelector('[data-comparison-select-all]');
	const none = root.querySelector('[data-comparison-select-none]');
	if (all) all.addEventListener('click', () => { sessionsNode.querySelectorAll('input[type="checkbox"]').forEach(input => { input.checked = true; }); render(); });
	if (none) none.addEventListener('click', () => { sessionsNode.querySelectorAll('input[type="checkbox"]').forEach(input => { input.checked = false; }); render(); });
	buildPicker();
}());