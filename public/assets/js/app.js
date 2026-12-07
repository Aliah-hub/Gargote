document.addEventListener('DOMContentLoaded', function () {
	const forms = document.querySelectorAll('form[data-prevent-double-submit]');
	forms.forEach(function (form) {
		form.addEventListener('submit', function () {
			const btn = form.querySelector('button[type="submit"]');
			if (btn) {
				btn.disabled = true;
				btn.textContent = btn.dataset.loadingText || 'Envoi en cours...';
			}
		});
	});
});

