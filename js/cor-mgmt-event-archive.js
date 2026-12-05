document.querySelectorAll('form[data-cor-event-archive]').forEach(form => {
    let running = false;
    form.addEventListener('submit', async event => {
        if (!window.fetch || !form.reportValidity()) return;
        const endpoint = new URL(form.dataset.url, window.location.href);
        if (endpoint.origin !== window.location.origin) return;
        event.preventDefault();
        if (running) return;
        const status = form.querySelector('[data-cor-archive-status]');
        const button = form.querySelector('button[type=submit]');
        const body = new FormData(form);
        status.hidden = false;
        status.className = 'notice notice-info inline';
        status.textContent = button.textContent;
        running = true;
        button.disabled = true;
        form.setAttribute('aria-busy', 'true');
        try {
            let done = false;
            while (!done) {
                const response = await fetch(endpoint, { method: 'POST', credentials: 'same-origin', redirect: 'error', body });
                const result = await response.json();
                if (!response.ok || !result.success || !result.data) throw new Error(result.data?.message || response.statusText);
                if (!['copy', 'verify', 'ready', 'sealed'].includes(result.data.state)
                    || typeof result.data.done !== 'boolean' || typeof result.data.needs_review !== 'boolean'
                    || typeof result.data.message !== 'string' || !Number.isSafeInteger(result.data.copied)
                    || result.data.copied < 0 || !Number.isSafeInteger(result.data.total) || result.data.total < result.data.copied
                    || result.data.done !== (result.data.state === 'sealed')
                    || (result.data.needs_review && result.data.state !== 'ready')) throw new Error('Unexpected response. Reload this event and review the archive status.');
                status.textContent = result.data.message;
                if (result.data.needs_review) {
                    const review = form.querySelector('[data-cor-archive-review]');
                    review.hidden = false;
                    review.querySelector('input').required = true;
                    status.className = 'notice notice-warning inline';
                    button.disabled = false;
                    return;
                }
                done = result.data.done;
            }
            status.className = 'notice notice-success inline';
        } catch (error) {
            status.className = 'notice notice-error inline';
            status.textContent = error.message;
            button.disabled = false;
        } finally {
            running = false;
            form.removeAttribute('aria-busy');
        }
    });
});
