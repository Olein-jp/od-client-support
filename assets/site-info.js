(() => {
	const controls = document.getElementById('od-client-support-site-info');
	if (!controls) {
		return;
	}

	const copyButton = controls.querySelector('[data-site-info-copy]');
	const status = controls.querySelector('[role="status"]');
	const messages = controls.dataset;
	let copying = false;

	const fetchSiteInfo = async (signal) => {
		const response = await fetch(controls.dataset.endpoint, {
			method: 'POST',
			mode: 'same-origin',
			signal,
			body: new URLSearchParams({
				action: controls.dataset.action,
				_ajax_nonce: controls.dataset.nonce,
			}),
		});
		const payload = await response.json();
		if (!response.ok || payload?.success !== true || typeof payload.data !== 'string' || !payload.data) {
			throw new Error();
		}

		return new Blob([payload.data], { type: 'text/plain' });
	};

	const writeClipboard = async (data) => {
		// Safari でもクリックの有効な間に書き込みを開始し、本文は取得後に渡す。
		await navigator.clipboard.write([new ClipboardItem({ 'text/plain': data })]);
	};

	copyButton.addEventListener('click', async () => {
		if (copying) {
			return;
		}

		if (!navigator.clipboard?.write || typeof ClipboardItem !== 'function') {
			status.textContent = messages.copyUnavailable;
			return;
		}

		copying = true;
		copyButton.setAttribute('aria-disabled', 'true');
		status.textContent = messages.loading;

		const request = new AbortController();
		let failureMessage = messages.copyError;
		try {
			const data = fetchSiteInfo(request.signal).catch((error) => {
				failureMessage = messages.fetchError;
				throw error;
			});
			await Promise.all([data, writeClipboard(data)]);
			status.textContent = messages.copied;
		} catch {
			status.textContent = failureMessage;
		} finally {
			request.abort();
			copying = false;
			copyButton.removeAttribute('aria-disabled');
		}
	});
})();
