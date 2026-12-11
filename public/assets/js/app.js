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
		if (form.hasAttribute('data-network-retry')) {
			return;
		}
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

	document.querySelectorAll('form[data-network-retry]').forEach(function (form) {
		const feedback = form.querySelector('[data-network-feedback]');
		const message = form.querySelector('[data-network-message]');
		const retryButton = form.querySelector('[data-network-retry-button]');
		const submitButton = form.querySelector('button[type="submit"]');
		if (!feedback || !message || !retryButton || !submitButton) {
			return;
		}

		let submitting = false;
		const showMessage = function (text, canRetry) {
			feedback.hidden = false;
			message.textContent = text;
			retryButton.hidden = !canRetry;
		};
		const updateConnectionStatus = function () {
			if (!navigator.onLine) {
				showMessage('Vous êtes hors ligne. Votre saisie est conservée sur cette page.', false);
			} else if (!submitting && retryButton.hidden) {
				feedback.hidden = true;
			} else if (!submitting) {
				showMessage('La connexion est rétablie. Vous pouvez réessayer.', true);
			}
		};

		window.addEventListener('offline', updateConnectionStatus);
		window.addEventListener('online', updateConnectionStatus);
		updateConnectionStatus();

		retryButton.addEventListener('click', function () {
			if (navigator.onLine) {
				form.requestSubmit();
			} else {
				showMessage('Vous êtes toujours hors ligne. Réessayez lorsque la connexion sera rétablie.', true);
			}
		});

		form.addEventListener('submit', async function (event) {
			event.preventDefault();
			if (submitting) {
				return;
			}
			if (!navigator.onLine) {
				showMessage('Envoi impossible : vous êtes hors ligne. Votre saisie est conservée.', true);
				return;
			}

			submitting = true;
			submitButton.disabled = true;
			const originalLabel = submitButton.textContent;
			submitButton.textContent = 'Envoi en cours…';
			retryButton.hidden = true;

			try {
				const response = await fetch(form.action, {
					method: form.method,
					body: new URLSearchParams(new FormData(form)),
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
				});
				if (response.redirected) {
					window.location.assign(response.url);
					return;
				}
				const html = await response.text();
				document.open();
				document.write(html);
				document.close();
			} catch {
				submitting = false;
				submitButton.disabled = false;
				submitButton.textContent = originalLabel;
				showMessage('La requête a échoué à cause de la connexion. Votre saisie est conservée.', true);
			}
		});
	});
});
