/* SocietyCare — progressive enhancement (vanilla JS, no build step). */
(function () {
    'use strict';

    const body = document.body;
    const STORAGE_KEY = 'sc.sidebar.collapsed';

    /* ---------------------------------------------------- Sidebar collapse */
    if (localStorage.getItem(STORAGE_KEY) === '1') body.classList.add('sidebar-collapsed');

    document.querySelectorAll('[data-sc-toggle="sidebar"]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (window.matchMedia('(max-width: 991.98px)').matches) {
                body.classList.toggle('sidebar-open');
            } else {
                body.classList.toggle('sidebar-collapsed');
                localStorage.setItem(STORAGE_KEY, body.classList.contains('sidebar-collapsed') ? '1' : '0');
            }
        });
    });
    document.querySelectorAll('.sidebar-backdrop').forEach((el) => el.addEventListener('click', () => body.classList.remove('sidebar-open')));

    /* ------------------------------------------- "/" focuses the tracker */
    const quickSearch = document.getElementById('quick-track');
    document.addEventListener('keydown', (e) => {
        if (e.key === '/' && quickSearch && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) {
            e.preventDefault();
            quickSearch.focus();
        }
    });

    /* -------------------------------------------------- Confirm dialogs */
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) e.preventDefault();
    });

    /* ----------------------------------------- Clickable table rows */
    document.querySelectorAll('tr[data-href]').forEach((row) => {
        row.classList.add('row-link');
        row.addEventListener('click', (e) => {
            if (e.target.closest('a, button, form, input, select, label')) return;
            window.location.href = row.dataset.href;
        });
    });

    /* ------------------------------------------- Photo dropzone + preview */
    document.querySelectorAll('[data-dropzone]').forEach((zone) => {
        const input = zone.querySelector('input[type=file]');
        const preview = document.querySelector(zone.dataset.preview);
        const counter = zone.querySelector('[data-count]');
        const max = parseInt(zone.dataset.max || '4', 10);

        const render = () => {
            if (!preview) return;
            preview.innerHTML = '';
            Array.from(input.files).slice(0, max).forEach((file) => {
                if (!file.type.startsWith('image/')) return;
                const img = document.createElement('img');
                img.alt = file.name;
                img.src = URL.createObjectURL(file);
                img.onload = () => URL.revokeObjectURL(img.src);
                preview.appendChild(img);
            });
            if (counter) {
                counter.textContent = input.files.length ? counter.dataset.template.replace(':count', input.files.length) : '';
            }
        };

        input.addEventListener('change', render);
        ['dragenter', 'dragover'].forEach((ev) => zone.addEventListener(ev, (e) => { e.preventDefault(); zone.classList.add('dragging'); }));
        ['dragleave', 'drop'].forEach((ev) => zone.addEventListener(ev, (e) => { e.preventDefault(); zone.classList.remove('dragging'); }));
        zone.addEventListener('drop', (e) => {
            if (e.dataTransfer && e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                render();
            }
        });
    });

    /* --------------------------------------- Live duplicate pre-check */
    const form = document.querySelector('[data-duplicate-check]');
    if (form) {
        const url = form.dataset.duplicateCheck;
        const ignore = form.dataset.ignore || '';
        const box = document.getElementById('duplicate-live');
        const fields = ['category_id', 'location_id', 'house_no'].map((n) => form.querySelector(`[name="${n}"]`));
        let timer = null;

        const check = () => {
            const [cat, loc, house] = fields;
            const submit = form.querySelector('[type=submit]');
            if (!cat || !cat.value) { box.hidden = true; if (submit) submit.disabled = false; return; }
            const params = new URLSearchParams({ category_id: cat.value, location_id: loc ? loc.value : '', house_no: house ? house.value : '' });
            if (ignore) params.set('ignore', ignore);

            fetch(`${url}?${params}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then((r) => (r.ok ? r.json() : null))
                .then((data) => {
                    if (!data || !data.duplicate) { box.hidden = true; if (submit) submit.disabled = false; return; }
                    box.hidden = false;
                    box.className = 'alert mb-0 ' + (data.allowed ? 'alert-warning' : 'alert-danger');
                    box.querySelector('[data-message]').textContent = data.message;
                    const link = box.querySelector('[data-link]');
                    link.href = data.track_url;
                    link.textContent = data.tracking_id;
                    if (submit) submit.disabled = !data.allowed;
                })
                .catch(() => { box.hidden = true; if (submit) submit.disabled = false; });
        };

        fields.forEach((f) => f && f.addEventListener('change', () => { clearTimeout(timer); timer = setTimeout(check, 150); }));
        if (fields[2]) fields[2].addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(check, 450); });
        check();
    }

    /* ---------------------------------- Status select reveals proof upload */
    document.querySelectorAll('[data-status-form]').forEach((f) => {
        const select = f.querySelector('select[name=status]');
        const proof = f.querySelector('[data-proof]');
        const remarks = f.querySelector('textarea[name=remarks]');
        const sync = () => {
            const needs = ['resolved', 'closed'].includes(select.value);
            if (proof) proof.hidden = select.value !== 'resolved';
            if (remarks) remarks.required = needs;
        };
        select.addEventListener('change', sync);
        sync();
    });

    /* ------------------------------------- Auto-dismiss success toasts */
    document.querySelectorAll('.alert[data-autohide]').forEach((el) => {
        setTimeout(() => {
            if (window.bootstrap) bootstrap.Alert.getOrCreateInstance(el).close();
        }, 6000);
    });

    /* ---------------------------------------------------- Charts */
    window.SocietyCareCharts = function (config) {
        if (!window.Chart) return;
        const rtl = document.documentElement.dir === 'rtl';
        const font = getComputedStyle(document.body).getPropertyValue('--sc-font') || 'Inter';
        Chart.defaults.font.family = font;
        Chart.defaults.font.size = 12;
        Chart.defaults.color = '#64748B';
        Chart.defaults.borderColor = '#EEF2F6';
        Chart.defaults.plugins.legend.rtl = rtl;
        Chart.defaults.plugins.legend.labels.boxWidth = 10;
        Chart.defaults.plugins.legend.labels.boxHeight = 10;
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.plugins.tooltip.rtl = rtl;
        Chart.defaults.plugins.tooltip.backgroundColor = '#0F172A';
        Chart.defaults.plugins.tooltip.padding = 10;
        Chart.defaults.plugins.tooltip.cornerRadius = 6;
        Chart.defaults.maintainAspectRatio = false;

        config.forEach((c) => {
            const el = document.getElementById(c.id);
            if (el) new Chart(el, c.chart);
        });
    };
})();
