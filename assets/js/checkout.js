(() => {
	async function post(url, body) {
		const response = await fetch(url, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			cache: 'no-store',
			body: JSON.stringify(body),
		});
		const data = await response.json();
		if (!response.ok) {
			const error = new Error(data.message);
			error.code = data.code;
			throw error;
		}
		return data;
	}

	for (const form of document.querySelectorAll('[data-raims-payments]')) {
		const action = form.querySelector('button[type="submit"]');
		const status = form.querySelector('[role="status"]');
		let attempt;
		let checkoutUrl;
		let submitting = false;

		function setSubmitting(value) {
			submitting = value;
			action.disabled = value;
			action.setAttribute('aria-busy', String(value));
			status.textContent = value ? form.dataset.loading : '';
		}

		window.addEventListener('pageshow', (event) => {
			if (event.persisted && checkoutUrl) {
				setSubmitting(false);
			}
		});

		form.addEventListener('submit', async (event) => {
			event.preventDefault();
			if (submitting) {
				return;
			}
			setSubmitting(true);

			try {
				if (!attempt) {
					const data = await post(form.dataset.attemptUrl, {
						button: Number(form.dataset.button),
						revision: form.dataset.revision,
					});
					attempt = data.attempt;
				}
				if (!checkoutUrl) {
					const result = await post(form.dataset.checkoutUrl, { attempt });
					checkoutUrl = result.checkout_url;
				}
				window.location.assign(checkoutUrl);
			} catch (error) {
				setSubmitting(false);
				status.textContent = error.code ? error.message : form.dataset.error;
			}
		});
		form.hidden = false;
	}
})();
