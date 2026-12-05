/* Native controls remain usable without JavaScript; no remote picker services. */
document.querySelectorAll('[data-cor-color]').forEach(input => {
    if (!window.jQuery?.fn.wpColorPicker || input.disabled) return;
    const stored = input.value;
    const picker = document.createElement('input');
    picker.type = 'text';
    picker.value = /^[a-f\d]{6}$/i.test(stored) ? `#${stored}` : stored;
    picker.setAttribute('aria-label', input.dataset.corColor);
    input.after(picker);
    window.jQuery(picker).wpColorPicker({
        change: (_event, ui) => { input.value = ui.color.toString().replace(/^#/, ''); },
        clear: () => { input.value = ''; },
    });
    input.addEventListener('change', () => {
        const hex = input.value.replace(/^#/, '');
        if (/^[a-f\d]{6}$/i.test(hex)) {
            input.value = hex;
            window.jQuery(picker).wpColorPicker('color', `#${hex}`);
        }
    });
});
document.querySelectorAll('[data-cor-media]').forEach(section => {
    const input = section.querySelector('input[type=url],input[type=text]');
    const image = section.querySelector('img');
    const refresh = () => {
        const url = input.value.trim();
        image.hidden = !url;
        if (url) image.src = url;
        else image.removeAttribute('src');
    };
    input.addEventListener('change', refresh);
    section.querySelector('[data-cor-media-remove]')?.addEventListener('click', () => { input.value = ''; refresh(); });
    const choose = section.querySelector('[data-cor-media-choose]');
    if (!choose || !window.wp?.media) return;
    choose.hidden = false;
    choose.addEventListener('click', () => {
        const frame = window.wp.media({ title: choose.textContent, library: { type: 'image' }, multiple: false });
        frame.on('select', () => {
            const selected = frame.state().get('selection').first().toJSON();
            if (selected.type !== 'image' || !selected.url) return;
            input.value = selected.url;
            refresh();
        });
        frame.open();
    });
});
document.querySelectorAll('select[data-cor-search]').forEach(select => {
    const search = document.createElement('input');
    search.type = 'search';
    search.placeholder = select.dataset.corSearch;
    search.setAttribute('aria-label', select.dataset.corSearch);
    search.disabled = select.disabled;
    select.before(search);
    if (select.dataset.corCountries !== undefined && typeof Intl.DisplayNames === 'function') {
        const names = new Intl.DisplayNames([document.documentElement.lang || 'en'], { type: 'region' });
        for (const option of select.options) {
            if (/^[A-Z]{2}$/.test(option.value)) option.textContent = `${names.of(option.value)} (${option.value})`;
        }
    }
    search.addEventListener('input', () => {
        const term = search.value.toLocaleLowerCase();
        for (const option of select.options) option.hidden = option.disabled || (option.value !== select.value && !option.textContent.toLocaleLowerCase().includes(term));
    });
});
document.querySelectorAll('select[data-cor-event]').forEach(eventSelect => {
    const teamSelect = eventSelect.form.querySelector('[data-cor-team]');
    if (!teamSelect) return;
    const update = reset => {
        if (reset) teamSelect.value = '0';
        for (const option of teamSelect.options) {
            if (!option.dataset.event) continue;
            option.disabled = option.dataset.event !== eventSelect.value;
            option.hidden = option.disabled;
        }
    };
    eventSelect.addEventListener('change', () => update(true));
    update(false);
});
