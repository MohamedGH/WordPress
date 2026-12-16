(function () {
	'use strict';

	const page = document.querySelector('[data-inventory-alert-page]');
	if (!page) {
		return;
	}

	const search = page.querySelector('[data-alert-search]');
	const cards = Array.from(page.querySelectorAll('[data-alert-card]'));
	const status = page.querySelector('[data-alert-search-status]');
	const emptyState = page.querySelector('[data-alert-no-results]');

	if (!search || !status || !cards.length) {
		return;
	}

	const normalize = value => String(value || '')
		.normalize('NFD')
		.replace(/[\u0300-\u036f]/g, '')
		.toLocaleLowerCase()
		.trim();

	const updateResults = () => {
		const query = normalize(search.value);
		let visibleCount = 0;

		cards.forEach(card => {
			const content = normalize(card.dataset.alertSearch || card.textContent);
			const matches = !query || content.includes(query);
			card.hidden = !matches;
			if (matches) {
				visibleCount += 1;
			}
		});

		status.textContent = query
			? visibleCount + ' / ' + cards.length + ' alertes affichées'
			: cards.length + (cards.length > 1 ? ' alertes affichées' : ' alerte affichée');

		if (emptyState) {
			emptyState.hidden = visibleCount > 0;
		}
	};

	search.addEventListener('input', updateResults);
	updateResults();
})();