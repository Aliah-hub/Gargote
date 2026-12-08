document.addEventListener('DOMContentLoaded', function () {
	document.querySelectorAll('select[data-auto-submit]').forEach(function (select) {
		select.addEventListener('change', function () {
			select.form.requestSubmit();
		});
	});

	const searchForms = document.querySelectorAll('form[data-search-debounce]');
	searchForms.forEach(function (form) {
		const input = form.querySelector('[data-search-input]');
		if (!input) {
			return;
		}
		let timer;
		input.addEventListener('input', function () {
			window.clearTimeout(timer);
			timer = window.setTimeout(function () {
				form.requestSubmit();
			}, 400);
		});
	});

	const forms = document.querySelectorAll('form[data-prevent-double-submit]');
	forms.forEach(function (form) {
		form.addEventListener('submit', function (event) {
			const confirmMessage = form.dataset.confirm;
			if (confirmMessage && !window.confirm(confirmMessage)) {
				event.preventDefault();
				return;
			}
			const btn = form.querySelector('button[type="submit"]');
			if (btn) {
				btn.disabled = true;
				if (btn.dataset.loadingText) {
					btn.textContent = btn.dataset.loadingText;
				}
			}
		});
	});
});
