(() => {
    const form = document.querySelector('#mail-compose');
    if (!form) return;

    const submit = form.querySelector('[type=submit]');
    const editor = document.querySelector('#mail-editor');
    const feedback = document.querySelector('#mail-submit-feedback');
    const mode = document.querySelector('#mail-mode');
    const reply = Number(form.dataset.reply);
    const selected = new Set(reply ? [reply] : []);
    let busy = false;

    function report(message) {
        feedback.textContent = message;
        feedback.hidden = !message;
    }

    const checkboxes = () => [...document.querySelectorAll('.mail-recipient:not(:disabled)')];
    function update() {
        const boxes = checkboxes();
        boxes.forEach(box => { box.checked = selected.has(Number(box.value)); });
        const pageToggle = document.querySelector('#mail-page-select');
        if (pageToggle) {
            const checked = boxes.filter(box => box.checked).length;
            pageToggle.disabled = boxes.length === 0;
            pageToggle.indeterminate = checked > 0 && checked < boxes.length;
            pageToggle.checked = boxes.length > 0 && checked === boxes.length;
        }
        const count = document.querySelector('#mail-selection');
        if (count) {
            const query = document.querySelector('#mail-results').dataset.search;
            count.textContent = mode.value === 'selected'
                ? `${selected.size.toLocaleString()} checked across pages · 1,000 maximum`
                : query ? `Batch limited to results for “${query}”` : 'Batch includes eligible recipients across all pages.';
        }
        submit.disabled = busy || (!reply && mode.value === 'selected' && selected.size === 0);
    }

    document.addEventListener('change', event => {
        const box = event.target;
        if (box.classList.contains('mail-recipient')) {
            if (box.checked && selected.size < 1000) selected.add(Number(box.value));
            else if (!box.checked) selected.delete(Number(box.value));
            else report('A batch can contain up to 1,000 recipients.');
            mode.value = 'selected';
        } else if (box.id === 'mail-page-select') {
            for (const item of checkboxes()) {
                if (!box.checked) selected.delete(Number(item.value));
                else if (selected.size < 1000) selected.add(Number(item.value));
                else if (!selected.has(Number(item.value))) report('A batch can contain up to 1,000 recipients.');
            }
            mode.value = 'selected';
        } else if (box !== mode) {
            return;
        }
        update();
    });

    document.querySelector('#mail-clear')?.addEventListener('click', () => {
        selected.clear();
        mode.value = 'selected';
        report('');
        update();
    });

    async function loadResults(url, focusSearch) {
        if (busy) return;
        busy = true;
        report('');
        update();
        try {
            const response = await fetch(url, {cache: 'no-store'});
            if (!response.ok) throw new Error('Search or pagination failed. Please try again.');
            const documentResult = new DOMParser().parseFromString(await response.text(), 'text/html');
            const results = documentResult.querySelector('#mail-results');
            if (!results) throw new Error('Could not load the results. Check that you are still signed in.');
            document.querySelector('#mail-results').replaceWith(results);
            const focused = results.querySelector(focusSearch ? '#mail-q' : 'h2');
            focused?.setAttribute('tabindex', '-1');
            focused?.focus();
        } catch (error) {
            report(error.message);
        } finally {
            busy = false;
            update();
        }
    }

    if (mode) {
        document.addEventListener('click', event => {
            const link = event.target.closest('[data-mail-page]');
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            loadResults(link.href, false);
        });
        document.addEventListener('submit', event => {
            if (event.target.id !== 'mail-search') return;
            event.preventDefault();
            const url = new URL(event.target.action);
            url.search = new URLSearchParams(new FormData(event.target));
            loadResults(url, true);
        });
    }

    if (editor) {
        let range;
        document.addEventListener('selectionchange', () => {
            const selection = window.getSelection();
            if (selection.rangeCount && editor.contains(selection.anchorNode) && editor.contains(selection.focusNode)) {
                range = selection.getRangeAt(0).cloneRange();
            }
        });
        editor.addEventListener('paste', event => {
            event.preventDefault();
            document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
        });
        document.querySelectorAll('[data-format]').forEach(button => button.addEventListener('click', () => {
            const command = button.dataset.format;
            let url;
            if (command === 'createLink') {
                const entered = window.prompt('Enter a full http:// or https:// link');
                if (entered === null) return;
                try {
                    const parsed = new URL(entered.trim());
                    if (!['http:', 'https:'].includes(parsed.protocol)) throw new Error();
                    url = parsed.href;
                } catch {
                    report('Enter a valid web address starting with https:// or http://.');
                    return;
                }
            }
            editor.focus();
            const selection = window.getSelection();
            if (range && editor.contains(range.commonAncestorContainer)) {
                selection.removeAllRanges();
                selection.addRange(range);
            }
            if (url && selection.isCollapsed) {
                const link = document.createElement('a');
                link.href = link.textContent = url;
                document.execCommand('insertHTML', false, link.outerHTML);
            } else if (['h2', 'h3'].includes(command)) {
                document.execCommand('formatBlock', false, command);
            } else {
                document.execCommand(command, false, url ?? null);
            }
            report('');
        }));
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy) return;
        const batch = mode?.value ?? 'selected';
        const data = new FormData(form);
        data.set('mode', batch);
        data.set('selection', JSON.stringify([...selected]));
        data.set('audience_search', document.querySelector('#mail-results')?.dataset.search ?? '');
        data.set('body', editor?.innerHTML ?? '');
        if (editor && !editor.innerText.trim()) {
            report('Write a message before adding it to the queue.');
            editor.focus();
            return;
        }
        if (!reply && (batch !== 'selected' || selected.size > 1 || new URL(form.action).searchParams.has('campaign'))
            && !data.has('consent')) {
            report('Confirm the recipients have agreed to receive this mailing.');
            form.elements.consent.focus();
            return;
        }
        const target = batch === 'selected' ? `${selected.size} checked recipient(s)` : mode.selectedOptions[0].textContent;
        if (!window.confirm(reply ? 'Queue this reply?' : `Queue email for ${target}?`)) return;
        busy = true;
        update();
        report('');
        try {
            const response = await fetch(form.action, {method: 'POST', body: data});
            if (!response.headers.get('content-type')?.includes('application/json')) {
                throw new Error('Could not queue this message. Check that you are still signed in and try again.');
            }
            const result = await response.json();
            if (!response.ok) throw new Error(result.error ?? 'Could not queue this message.');
            window.location.assign(result.url);
        } catch (error) {
            report(error.message);
            busy = false;
            update();
        }
    });
    update();
})();
