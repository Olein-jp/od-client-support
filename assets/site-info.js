(() => {
	const controls = document.getElementById('od-client-support-site-info');
	if (!controls) {
		return;
	}

	const fetchButton = controls.querySelector('[data-site-info-fetch]');
	const result = controls.querySelector('[data-site-info-result]');
	const field = controls.querySelector('textarea');
	const copyButton = controls.querySelector('[data-site-info-copy]');
	const selectButton = controls.querySelector('[data-site-info-select]');
	const status = controls.querySelector('[role="status"]');
	const messages = controls.dataset;
	let fetching = false;
	let copying = false;

	const selectText = () => {
		field.focus();
		field.select();
	};

	fetchButton.addEventListener('click', async () => {
		if (fetching) {
			return;
		}

		fetching = true;
		fetchButton.setAttribute('aria-disabled', 'true');
		status.textContent = messages.loading;

		try {
			const response = await fetch(controls.dataset.endpoint, {
				method: 'POST',
				mode: 'same-origin',
				body: new URLSearchParams({
					action: controls.dataset.action,
					_ajax_nonce: controls.dataset.nonce,
				}),
			});
			const payload = await response.json();
			if (!response.ok || payload?.success !== true || typeof payload.data !== 'string' || !payload.data) {
				throw new Error();
			}

			field.value = payload.data;
			result.hidden = false;
			if (document.activeElement === fetchButton) {
				field.focus();
			}
			fetchButton.parentElement.hidden = true;
			status.textContent = messages.ready;
		} catch {
			status.textContent = messages.fetchError;
		} finally {
			fetching = false;
			fetchButton.removeAttribute('aria-disabled');
		}
	});

	copyButton.addEventListener('click', async () => {
		if (copying) {
			return;
		}

		copying = true;
		const activeElement = document.activeElement;
		copyButton.setAttribute('aria-disabled', 'true');
		status.textContent = '';

		try {
			await navigator.clipboard.writeText(field.value);
			status.textContent = messages.copied;
		} catch {
			if (document.activeElement === activeElement) {
				selectText();
			}
			status.textContent = messages.copyError;
		} finally {
			copying = false;
			copyButton.removeAttribute('aria-disabled');
		}
	});

	selectButton.addEventListener('click', selectText);
})();
