document.addEventListener('DOMContentLoaded', function () {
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
