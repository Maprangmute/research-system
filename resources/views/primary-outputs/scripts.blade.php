<script>
(() => {
    const root = document.querySelector('.po');
    const form = root.querySelector('.po-filters');
    const extra = form.querySelector('.po-extra');
    const summary = root.querySelector('#po-summary');
    const results = root.querySelector('#po-results');
    const table = root.querySelector('#po-data');
    const dropdown = form.querySelector('.po-types');
    const typeTrigger = dropdown.querySelector('summary');
    const typeValue = dropdown.querySelector('#po-type-value');
    const codes = [...dropdown.querySelectorAll('input')];
    const allTypes = dropdown.querySelector('.po-all');
    const feedback = root.querySelector('.po-feedback');
    const nav = document.getElementById('main-nav');
    if (nav) {
        const measureNav = () => root.style.setProperty('--po-nav-height', nav.offsetHeight + 'px');
        measureNav();
        new ResizeObserver(measureNav).observe(nav);
    }
    let controller, debounce;
    let typing = false;

    function updateSelection() {
        const selected = codes.filter(input => input.checked);
        const all = selected.length === 0 || selected.length === codes.length;
        typeValue.textContent = all ? 'ทุกประเภท' : selected.map(input =>
            selected.length === 1 ? input.dataset.label : input.value
        ).join(', ');
        typeTrigger.classList.toggle('po-selected', !all);
        allTypes.setAttribute('aria-pressed', all);
        for (const field of form.querySelectorAll('select')) {
            field.classList.toggle('po-selected', Boolean(field.value));
        }
        const count = Array.from(extra.querySelectorAll('select')).filter(field => field.value).length;
        extra.querySelector('summary span').textContent = count ? '(' + count + ')' : '';
        return count;
    }
    updateSelection();

    // Keep the EA selection from older links without retaining a hidden filter.
    const initialUrl = new URL(location.href);
    if (initialUrl.searchParams.has('missing')) {
        initialUrl.searchParams.delete('missing');
        const selected = codes.filter(input => input.checked);
        if (selected.length === 1 && ![...initialUrl.searchParams.keys()].some(key => key === 'code' || key.startsWith('code['))) {
            initialUrl.searchParams.set('code', selected[0].value);
        }
        history.replaceState(history.state, '', initialUrl);
    }

    function updateCounts(counts) {
        for (const name of ['phase', 'status']) {
            for (const option of form.elements[name].options) {
                const total = counts[name][option.value || 'all'] || 0;
                option.textContent = option.dataset.label + ' (' + total.toLocaleString('th-TH') + ')';
            }
        }
    }

    function restoreFields(url) {
        dropdown.open = false;
        const params = new URLSearchParams(url.search);
        // Laravel paginates arrays as code[0], code[1], while a single code can use the original URL.
        const selected = [...params].filter(([key]) => /^code(?:\[\d*\])?$/.test(key)).map(([, value]) => value);
        for (const input of codes) input.checked = selected.includes(input.value);
        for (const field of form.querySelectorAll('select, input[type="search"]')) {
            field.value = params.get(field.name) || '';
        }
        extra.open = updateSelection() > 0;
    }

    function filterUrl() {
        const url = new URL(form.action);
        for (const [key, value] of new FormData(form)) {
            if (value.trim()) url.searchParams.append(key, value.trim());
        }
        const selected = url.searchParams.getAll('code[]');
        if (selected.length === 1) {
            url.searchParams.delete('code[]');
            url.searchParams.set('code', selected[0]);
        }
        return url;
    }

    function cancelPending() {
        clearTimeout(debounce);
        controller?.abort();
    }

    async function load(url, mode = 'push', paginate = false) {
        cancelPending();
        const request = new AbortController();
        controller = request;
        updateSelection();
        feedback.replaceChildren();
        feedback.classList.remove('po-error');
        results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                signal: request.signal,
                cache: 'no-store'
            });
            if (!response.ok || response.redirected) throw new Error('filter');
            const data = await response.json();
            if (request.signal.aborted) return;
            if (typeof data.summary !== 'string' || typeof data.results !== 'string' || !data.filterCounts) throw new Error('filter');

            const openDialog = results.querySelector('dialog[open]');
            if (openDialog) {
                openDialog.close();
                document.documentElement.classList.remove('po-open');
            }
            summary.innerHTML = data.summary;
            table.innerHTML = data.results;
            updateCounts(data.filterCounts);
            if (mode !== 'pop' && url.href !== location.href) {
                history[mode === 'replace' ? 'replaceState' : 'pushState'](null, '', url);
            }
            const total = results.querySelector('[data-po-total]');
            feedback.textContent = total.textContent.trim().replace(/\s+/g, ' ');
            if (paginate) {
                total.tabIndex = -1;
                total.focus({ preventScroll:true });
                results.scrollIntoView({ block:'start' });
            }
        } catch (error) {
            if (request.signal.aborted) return;
            feedback.classList.add('po-error');
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.className = 'po-link';
            retry.textContent = 'ลองอีกครั้ง';
            retry.addEventListener('click', () => load(url, mode, paginate));
            feedback.replaceChildren('กรองข้อมูลไม่สำเร็จ ยังแสดงผลลัพธ์เดิมอยู่ ', retry);
        } finally {
            if (controller === request) results.removeAttribute('aria-busy');
        }
    }

    function applyFilters() {
        typing = false;
        load(filterUrl());
    }

    const search = form.elements.q;
    function queueSearch() {
        cancelPending();
        debounce = setTimeout(() => {
            load(filterUrl(), typing ? 'replace' : 'push');
            typing = true;
        }, 260);
    }
    search.addEventListener('compositionstart', cancelPending);
    search.addEventListener('compositionend', queueSearch);
    search.addEventListener('input', event => {
        if (!event.isComposing) queueSearch();
    });
    search.addEventListener('blur', () => { typing = false; });
    function closeOutside(event) {
        if (dropdown.open && !dropdown.contains(event.target)) dropdown.open = false;
    }
    document.addEventListener('click', closeOutside);
    document.addEventListener('focusin', closeOutside);
    dropdown.addEventListener('keydown', event => {
        if (event.key === 'Escape' && dropdown.open) {
            event.preventDefault();
            dropdown.open = false;
            typeTrigger.focus();
        }
    });
    allTypes.addEventListener('click', () => {
        for (const input of codes) input.checked = false;
        dropdown.open = false;
        typeTrigger.focus();
        applyFilters();
    });
    form.addEventListener('change', event => {
        if (event.target.matches('select, input[type="checkbox"]')) applyFilters();
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        applyFilters();
    });

    root.addEventListener('click', event => {
        const opener = event.target.closest('[data-open]');
        if (opener) {
            document.getElementById(opener.dataset.open).showModal();
            document.documentElement.classList.add('po-open');
            return;
        }
        const close = event.target.closest('[data-close]');
        if (close) {
            close.closest('dialog').close();
            return;
        }
        const link = event.target.closest('a[data-reset],.po-pagination a');
        if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        typing = false;
        const destination = new URL(link.href);
        if (link.hasAttribute('data-reset')) restoreFields(destination);
        const url = filterUrl();
        const paginate = Boolean(link.closest('.po-pagination'));
        if (paginate) url.searchParams.set('page', destination.searchParams.get('page') || '1');
        load(url, 'push', paginate);
    });
    root.addEventListener('close', () => {
        if (!root.querySelector('dialog[open]')) document.documentElement.classList.remove('po-open');
    }, true);
    window.addEventListener('popstate', () => {
        typing = false;
        const url = new URL(location.href);
        restoreFields(url);
        load(url, 'pop');
    });
})();
</script>
