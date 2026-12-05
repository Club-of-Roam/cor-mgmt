document.querySelectorAll('form[data-cor-upgrade]').forEach(form => {
    let running = false;
    const activation = form.querySelector('[data-upgrade-activation]');
    const consent = form.querySelector('[name="upgrade_activate"]');
    consent.required = !activation.hidden;
    form.addEventListener('submit', async event => {
        if (!window.fetch) return;
        const endpoint = new URL(form.dataset.url, window.location.href);
        if (endpoint.origin !== window.location.origin) return;
        const operation = event.submitter?.value;
        if (!operation || (operation !== 'review' && !form.reportValidity())) return;
        event.preventDefault();
        if (running) return;
        const report = form.querySelector('[data-upgrade-status]');
        const controls = Array.from(form.querySelectorAll('button'));
        const body = new FormData(form);
        body.set('upgrade_operation', operation);
        running = true;
        controls.forEach(button => { button.disabled = true; });
        form.setAttribute('aria-busy', 'true');
        report.hidden = false;
        report.className = 'notice notice-info inline';
        report.textContent = event.submitter.textContent;
        try {
            let done = false;
            let findings = false;
            while (!done) {
                const response = await fetch(endpoint, { method: 'POST', credentials: 'same-origin', redirect: 'error', body });
                const result = await response.json();
                if (!response.ok || !result.success || !result.data) throw new Error(result.data?.message || response.statusText);
                const state = result.data;
                if (!['review', 'modules', 'core', 'exchange', 'ticker', 'archives', 'shadow', 'live', 'activation', 'complete'].includes(state.stage)
                    || typeof state.done !== 'boolean' || typeof state.message !== 'string'
                    || (state.issues !== undefined && (!Array.isArray(state.issues) || state.issues.some(issue => typeof issue !== 'string')))
                    || (state.details !== undefined && (!Array.isArray(state.details) || state.details.some(item => typeof item !== 'string')))
                    || (state.done !== ['review', 'activation', 'complete'].includes(state.stage))) throw new Error('Unexpected response. Reload System status and review the checkpoint.');
                report.textContent = state.message;
                findings = Boolean(state.issues?.length);
                if (state.issues?.length || state.details?.length) {
                    const list = document.createElement('ul');
                    for (const issue of [...(state.issues || []), ...(state.details || [])]) {
                        const item = document.createElement('li');
                        item.textContent = issue;
                        list.append(item);
                    }
                    report.append(list);
                }
                if (state.fingerprint) form.elements.upgrade_fingerprint.value = state.fingerprint;
                if (state.stage === 'activation') {
                    activation.hidden = false;
                    consent.required = true;
                    form.querySelector('[data-upgrade-run]').hidden = true;
                }
                done = state.done;
                body.set('upgrade_operation', 'advance');
                if (state.stage === 'complete') {
                    activation.hidden = true;
                    consent.required = false;
                    form.querySelector('[data-upgrade-run]').hidden = true;
                }
            }
            report.className = findings ? 'notice notice-warning inline' : 'notice notice-success inline';
        } catch (error) {
            report.className = 'notice notice-error inline';
            report.textContent = error.message;
            // Reload obtains the persisted checkpoint; never automatically restart after an unclear result.
        } finally {
            running = false;
            controls.forEach(button => { button.disabled = false; });
            form.removeAttribute('aria-busy');
        }
    });
});
