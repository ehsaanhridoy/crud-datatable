/**
 * Sario CrudDataTable — Zero-jQuery Server-Side DataTable & AJAX Modal CRUD SDK
 * Compatible with Blade, Alpine.js, Livewire 3, Tailwind (Light/Dark), and Bootstrap 5.
 */
(function (window, document) {
    'use strict';

    if (window.SarioCrudDataTableLoaded) {
        return;
    }
    window.SarioCrudDataTableLoaded = true;

    const instances = new Map();
    let activeModalBackdrop = null;
    let activeTableId = null;

    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function stripHtml(html) {
        const tmp = document.createElement('div');
        tmp.innerHTML = html == null ? '' : String(html);
        return (tmp.textContent || tmp.innerText || '').trim();
    }

    function debounce(fn, delay) {
        let timer = null;
        return function (...args) {
            clearTimeout(timer);
            timer = setTimeout(() => fn.apply(this, args), delay);
        };
    }

    function getActiveTheme() {
        return document.querySelector('[data-cdt-theme]')?.getAttribute('data-cdt-theme') || 'tailwind-auto';
    }

    function getNotificationDriver(tableId) {
        const inst = tableId ? instances.get(tableId) : instances.values().next().value;
        return inst?.config?.notifications || 'auto';
    }

    function isErrorInspectorEnabled(tableId) {
        const inst = tableId ? instances.get(tableId) : instances.values().next().value;
        return Boolean(inst?.config?.errorInspector);
    }

    /* =========================================================================
       Toast & Confirmation Dialogs (Auto-bridges SweetAlert2 / Toastr if present)
       ========================================================================= */

    function ensureToastStack() {
        let stack = document.querySelector('.cdt-toast-stack');
        if (!stack) {
            stack = document.createElement('div');
            stack.className = 'cdt-toast-stack';
            document.body.appendChild(stack);
        }
        return stack;
    }

    const toast = {
        show(type, message, heading = null) {
            const driver = getNotificationDriver(activeTableId);

            if (driver === 'auto') {
                if (window.toastr && typeof window.toastr[type] === 'function') {
                    window.toastr[type](message, heading || undefined);
                    return;
                }
                if (window.Swal && typeof window.Swal.fire === 'function') {
                    window.Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: ['error', 'warning', 'info', 'success'].includes(type) ? type : 'success',
                        title: heading || message,
                        text: heading ? message : undefined,
                        showConfirmButton: false,
                        timer: 4200,
                        timerProgressBar: true,
                    });
                    return;
                }
            }

            const stack = ensureToastStack();
            const el = document.createElement('div');
            el.className = `cdt-toast cdt-toast-${type}`;
            el.innerHTML = `
                ${heading ? `<div style="font-weight:700;margin-bottom:2px;">${escapeHtml(heading)}</div>` : ''}
                <div>${escapeHtml(message)}</div>
            `;
            stack.appendChild(el);

            let timer = setTimeout(() => el.remove(), 4500);
            el.addEventListener('mouseenter', () => clearTimeout(timer));
            el.addEventListener('mouseleave', () => {
                timer = setTimeout(() => el.remove(), 2200);
            });
        },
        success(message, heading = 'Success') { this.show('success', message, heading); },
        error(message, heading = 'Error') { this.show('error', message, heading); },
        warning(message, heading = 'Warning') { this.show('warning', message, heading); },
        info(message, heading = 'Info') { this.show('info', message, heading); },
    };

    function confirmDialog({
        heading = 'Are you sure?',
        message = 'Please confirm this action.',
        confirmLabel = 'Confirm',
        cancelLabel = 'Cancel',
        color = 'primary',
        allowForceDelete = false,
        forceDeleteLabel = 'Force Delete',
    } = {}) {
        const driver = getNotificationDriver(activeTableId);

        if (driver === 'auto' && window.Swal && typeof window.Swal.fire === 'function') {
            return window.Swal.fire({
                title: heading,
                html: message,
                icon: color === 'danger' ? 'warning' : 'question',
                showCancelButton: true,
                showDenyButton: Boolean(allowForceDelete),
                confirmButtonText: confirmLabel,
                denyButtonText: forceDeleteLabel,
                cancelButtonText: cancelLabel,
            }).then((res) => ({
                confirmed: Boolean(res.isConfirmed || res.isDenied),
                forceDelete: Boolean(res.isDenied),
            }));
        }

        return new Promise((resolve) => {
            const backdrop = document.createElement('div');
            backdrop.className = 'cdt-modal-backdrop';
            backdrop.setAttribute('data-cdt-theme', getActiveTheme());

            backdrop.innerHTML = `
                <div class="cdt-modal-dialog cdt-modal-sm" role="alertdialog" aria-modal="true">
                    <div class="cdt-modal-header">
                        <h4 class="cdt-modal-title">${escapeHtml(heading)}</h4>
                        <button type="button" class="cdt-modal-close" data-close>&times;</button>
                    </div>
                    <div class="cdt-modal-body">
                        <p style="margin:0;font-size:0.86rem;line-height:1.5;">${escapeHtml(message)}</p>
                    </div>
                    <div class="cdt-modal-footer">
                        <button type="button" class="cdt-btn" data-cancel>${escapeHtml(cancelLabel)}</button>
                        ${allowForceDelete ? `<button type="button" class="cdt-btn cdt-btn-danger" data-force>${escapeHtml(forceDeleteLabel)}</button>` : ''}
                        <button type="button" class="cdt-btn cdt-btn-${color === 'danger' ? 'danger' : 'primary'}" data-confirm>${escapeHtml(confirmLabel)}</button>
                    </div>
                </div>
            `;

            document.body.appendChild(backdrop);
            requestAnimationFrame(() => backdrop.classList.add('is-visible'));

            const finish = (confirmed, forceDelete = false) => {
                backdrop.classList.remove('is-visible');
                setTimeout(() => backdrop.remove(), 160);
                resolve({ confirmed, forceDelete });
            };

            backdrop.querySelector('[data-close]')?.addEventListener('click', () => finish(false));
            backdrop.querySelector('[data-cancel]')?.addEventListener('click', () => finish(false));
            backdrop.querySelector('[data-confirm]')?.addEventListener('click', () => finish(true, false));
            backdrop.querySelector('[data-force]')?.addEventListener('click', () => finish(true, true));
        });
    }

    /* =========================================================================
       500 Server Exception Inspector Modal (APP_DEBUG=true only)
       ========================================================================= */

    function showServerErrorInspector(errorPayload) {
        if (!errorPayload || typeof errorPayload !== 'object') {
            toast.error('An unexpected server error occurred.');
            return;
        }

        const exception = errorPayload.exception || 'ServerException';
        const message = errorPayload.message || 'Internal Server Error (500)';
        const location = errorPayload.file ? `${errorPayload.file}:${errorPayload.line || '?'}` : '';
        const traceText = Array.isArray(errorPayload.trace)
            ? errorPayload.trace.map((t, i) => `#${i} ${t.file || 'unknown'}(${t.line || '?'}): ${t.class || ''}${t.type || ''}${t.function || ''}`).join('\n')
            : (typeof errorPayload.trace === 'string' ? errorPayload.trace : JSON.stringify(errorPayload, null, 2));

        const backdrop = document.createElement('div');
        backdrop.className = 'cdt-modal-backdrop';
        backdrop.setAttribute('data-cdt-theme', getActiveTheme());

        backdrop.innerHTML = `
            <div class="cdt-modal-dialog cdt-modal-xl" role="dialog" aria-modal="true">
                <div class="cdt-modal-header" style="border-bottom-color:rgba(239,68,68,0.3);">
                    <h4 class="cdt-modal-title" style="color:var(--cdt-danger);">⚠️ Server Exception: ${escapeHtml(exception)}</h4>
                    <button type="button" class="cdt-modal-close" data-close>&times;</button>
                </div>
                <div class="cdt-modal-body">
                    <div style="margin-bottom:0.85rem;">
                        <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;color:var(--cdt-text-muted);margin-bottom:4px;">Message</div>
                        <div class="cdt-code-trace" style="max-height:110px;">${escapeHtml(message)}</div>
                    </div>
                    ${location ? `
                    <div style="margin-bottom:0.85rem;">
                        <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;color:var(--cdt-text-muted);margin-bottom:4px;">Location</div>
                        <div class="cdt-code-trace">${escapeHtml(location)}</div>
                    </div>` : ''}
                    <div>
                        <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;color:var(--cdt-text-muted);margin-bottom:4px;">Stack Trace</div>
                        <pre class="cdt-code-trace">${escapeHtml(traceText)}</pre>
                    </div>
                </div>
                <div class="cdt-modal-footer">
                    <button type="button" class="cdt-btn" data-copy-trace>Copy Trace</button>
                    <button type="button" class="cdt-btn cdt-btn-primary" data-close>Close</button>
                </div>
            </div>
        `;

        document.body.appendChild(backdrop);
        requestAnimationFrame(() => backdrop.classList.add('is-visible'));

        const close = () => {
            backdrop.classList.remove('is-visible');
            setTimeout(() => backdrop.remove(), 160);
        };

        backdrop.querySelectorAll('[data-close]').forEach((b) => b.addEventListener('click', close));
        backdrop.querySelector('[data-copy-trace]')?.addEventListener('click', () => {
            navigator.clipboard?.writeText(`${exception}: ${message}\n${location}\n\n${traceText}`);
            toast.info('Stack trace copied to clipboard.');
        });
    }

    /* =========================================================================
       Zero-jQuery AJAX Modal & Inline 422 Validation Controller
       ========================================================================= */

    const modal = {
        close() {
            if (!activeModalBackdrop) return;
            const el = activeModalBackdrop;
            activeModalBackdrop = null;
            el.classList.remove('is-visible');
            setTimeout(() => el.remove(), 165);
        },

        render({
            heading = 'Details',
            html = '',
            width = 'md',
            submitUrl = null,
            method = 'POST',
            submitLabel = null,
            intent = 'view',
            record = null,
            table = null,
        } = {}) {
            this.close();

            const hasOwnForm = /<form[\s>]/i.test(html);
            const upperMethod = String(method || 'POST').toUpperCase();
            const csrf = getCsrfToken();

            let bodyAndFooterHtml = '';

            if (submitUrl && !hasOwnForm) {
                const spoofInput = !['GET', 'POST'].includes(upperMethod)
                    ? `<input type="hidden" name="_method" value="${escapeHtml(upperMethod)}" />`
                    : '';
                const recordInput = record != null
                    ? `<input type="hidden" name="record" value="${escapeHtml(record)}" />`
                    : '';

                bodyAndFooterHtml = `
                    <form action="${escapeHtml(submitUrl)}" method="POST" enctype="multipart/form-data" data-cdt-ajax-form="true" data-cdt-table-target="${escapeHtml(table || activeTableId || '')}" data-cdt-intent="${escapeHtml(intent)}">
                        <input type="hidden" name="_token" value="${escapeHtml(csrf)}" />
                        ${spoofInput}
                        ${recordInput}
                        <div class="cdt-modal-body">${html}</div>
                        <div class="cdt-modal-footer">
                            <button type="button" class="cdt-btn" data-cdt-modal-close>Cancel</button>
                            ${submitLabel ? `<button type="submit" class="cdt-btn cdt-btn-primary" data-cdt-submit>${escapeHtml(submitLabel)}</button>` : ''}
                        </div>
                    </form>
                `;
            } else {
                bodyAndFooterHtml = `
                    <div class="cdt-modal-body">${html}</div>
                    ${intent === 'view' ? `
                    <div class="cdt-modal-footer">
                        <button type="button" class="cdt-btn" data-cdt-modal-close>Close</button>
                    </div>` : ''}
                `;
            }

            const backdrop = document.createElement('div');
            backdrop.className = 'cdt-modal-backdrop';
            backdrop.setAttribute('data-cdt-theme', getActiveTheme());

            const widthClass = ['sm', 'md', 'lg', 'xl', 'full'].includes(width) ? `cdt-modal-${width}` : 'cdt-modal-md';

            backdrop.innerHTML = `
                <div class="cdt-modal-dialog ${widthClass}" role="dialog" aria-modal="true">
                    <div class="cdt-modal-header">
                        <h4 class="cdt-modal-title">${escapeHtml(heading)}</h4>
                        <button type="button" class="cdt-modal-close" data-cdt-modal-close aria-label="Close">&times;</button>
                    </div>
                    ${bodyAndFooterHtml}
                </div>
            `;

            document.body.appendChild(backdrop);
            activeModalBackdrop = backdrop;

            backdrop.querySelectorAll('form').forEach((form) => {
                form.setAttribute('data-cdt-ajax-form', 'true');
                if (table || activeTableId) {
                    form.setAttribute('data-cdt-table-target', table || activeTableId);
                }
                if (intent) {
                    form.setAttribute('data-cdt-intent', intent);
                }
            });

            backdrop.querySelectorAll('[data-cdt-modal-close]').forEach((btn) => {
                btn.addEventListener('click', () => this.close());
            });

            backdrop.addEventListener('click', (e) => {
                if (e.target === backdrop && !backdrop.hasAttribute('data-submitting')) {
                    this.close();
                }
            });

            requestAnimationFrame(() => {
                backdrop.classList.add('is-visible');
                backdrop.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
            });
        },

        async open(options = {}) {
            const {
                url,
                heading = 'Details',
                width = 'md',
                intent = 'view',
                record = null,
                submitLabel = null,
                table = null,
            } = options;

            if (!url) return;
            if (table) activeTableId = table;

            try {
                const res = await fetch(url, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json, text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const contentType = res.headers.get('content-type') || '';

                if (!res.ok) {
                    if (contentType.includes('application/json')) {
                        const errJson = await res.json();
                        if (res.status === 500 && isErrorInspectorEnabled(table)) {
                            showServerErrorInspector(errJson);
                            return;
                        }
                        toast.error(errJson.message || 'Unable to load modal content.');
                    } else {
                        toast.error(`Failed to open modal (HTTP ${res.status}).`);
                    }
                    return;
                }

                if (contentType.includes('application/json')) {
                    const payload = await res.json();
                    const m = payload.modal || payload;
                    this.render({
                        heading: m.heading || heading,
                        html: m.html || '',
                        width: m.width || width,
                        submitUrl: m.submitUrl || null,
                        method: m.method || 'POST',
                        submitLabel: m.submitLabel !== undefined ? m.submitLabel : submitLabel,
                        intent: m.intent || intent,
                        record: m.record ?? record,
                        table: m.table || table || activeTableId,
                    });
                } else {
                    const rawHtml = await res.text();
                    this.render({
                        heading,
                        html: rawHtml,
                        width,
                        intent,
                        record,
                        submitLabel,
                        table: table || activeTableId,
                    });
                }
            } catch (_) {
                toast.error('Network error while loading modal.');
            }
        },
    };

    function clearValidationErrors(form) {
        form.querySelectorAll('.cdt-field-error, .invalid-feedback[data-cdt-generated]').forEach((el) => el.remove());
        form.querySelectorAll('.cdt-invalid, .is-invalid').forEach((el) => {
            el.classList.remove('cdt-invalid', 'is-invalid');
        });
    }

    function renderValidationErrors(form, errors) {
        clearValidationErrors(form);
        if (!errors || typeof errors !== 'object') return;

        let firstInvalid = null;

        Object.entries(errors).forEach(([rawKey, messages]) => {
            const parts = rawKey.split('.');
            const bracketName = parts.length > 1
                ? parts[0] + parts.slice(1).map((p) => `[${p}]`).join('')
                : rawKey;

            const selectors = [
                `[name="${CSS.escape(bracketName)}"]`,
                `[name="${CSS.escape(bracketName)}[]"]`,
                `[name="${CSS.escape(rawKey)}"]`,
                `#${CSS.escape(rawKey)}`,
            ];

            let field = null;
            for (const sel of selectors) {
                field = form.querySelector(sel);
                if (field) break;
            }

            const messageText = Array.isArray(messages) ? messages[0] : String(messages);

            if (!field) {
                toast.error(messageText, 'Validation Error');
                return;
            }

            if (!firstInvalid) firstInvalid = field;

            const wrapper = field.closest('.choices') || field.closest('.ts-wrapper') || (field.nextElementSibling?.classList?.contains('select2-container') ? field.nextElementSibling : field);

            field.classList.add('cdt-invalid', 'is-invalid');
            wrapper.classList.add('cdt-invalid', 'is-invalid');

            const errEl = document.createElement('div');
            errEl.className = 'cdt-field-error invalid-feedback';
            errEl.setAttribute('data-cdt-generated', 'true');
            errEl.textContent = messageText;
            wrapper.insertAdjacentElement('afterend', errEl);
        });

        firstInvalid?.focus();
    }

    async function submitModalForm(form, event) {
        if (event && typeof event.preventDefault === 'function') {
            event.preventDefault();
        }
        if (!form) return;

        const url = form.getAttribute('action');
        if (!url) {
            toast.error('Form submit URL is missing.');
            return;
        }

        const submitBtn = form.querySelector('[data-cdt-submit], button[type="submit"]');
        const originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';
        const backdrop = form.closest('.cdt-modal-backdrop');
        const focusedEl = document.activeElement;

        clearValidationErrors(form);

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span>Saving...</span>';
        }
        backdrop?.setAttribute('data-submitting', 'true');

        try {
            const formData = new FormData(form);
            if (!formData.has('_token')) {
                formData.append('_token', getCsrfToken());
            }

            const res = await fetch(url, {
                method: (form.getAttribute('method') || 'POST').toUpperCase(),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: formData,
            });

            const json = await res.json().catch(() => ({}));

            if (res.status === 422) {
                renderValidationErrors(form, json.errors || {});
                if (!json.errors && json.message) {
                    toast.error(json.message, 'Validation Error');
                }
                return;
            }

            if (res.status === 500 && isErrorInspectorEnabled(form.getAttribute('data-cdt-table-target'))) {
                showServerErrorInspector(json);
                return;
            }

            if (!res.ok || json.status === 'error') {
                toast.error(json.message || `Request failed (HTTP ${res.status}).`, json.heading || 'Error');
                return;
            }

            // Follow-up chained modal support
            if (json.modal && typeof json.modal === 'object') {
                modal.render(json.modal);
                return;
            }

            const targetTable = json.table || form.getAttribute('data-cdt-table-target') || activeTableId;
            const intent = json.intent || form.getAttribute('data-cdt-intent') || 'edit';

            modal.close();

            if (targetTable && instances.has(targetTable)) {
                const preservePage = intent === 'edit' && !json.navigatePage;
                instances.get(targetTable).reload(!preservePage, {
                    highlightRecord: json.record ?? null,
                    navigatePage: json.navigatePage ?? null,
                    preserveScroll: true,
                });
            }

            toast.success(json.message || 'Saved successfully!', json.heading || 'Success');
            document.dispatchEvent(new CustomEvent('crud-datatable:saved', { detail: json }));
        } catch (_) {
            toast.error('Network error while submitting form.');
        } finally {
            backdrop?.removeAttribute('data-submitting');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnHtml;
            }
            if (activeModalBackdrop && focusedEl && typeof focusedEl.focus === 'function') {
                focusedEl.focus();
            }
        }
    }

    /* =========================================================================
       Record Mutations: destroy (Soft / Force Delete), execute, & navigate
       ========================================================================= */

    async function destroyRecord(options = {}) {
        const {
            url,
            label = 'Delete',
            confirmHeading = 'Are you sure?',
            confirmMessage = null,
            allowForceDelete = false,
            method = 'DELETE',
            table = null,
        } = options;

        if (!url) return;
        const targetTable = table || activeTableId;

        const decision = await confirmDialog({
            heading: confirmHeading,
            message: confirmMessage || `Are you sure you want to ${label.toLowerCase()} this record?`,
            confirmLabel: `Yes, ${label}`,
            color: 'danger',
            allowForceDelete: Boolean(allowForceDelete),
            forceDeleteLabel: 'Force Delete',
        });

        if (!decision.confirmed) return;

        const finalUrl = decision.forceDelete
            ? `${url}${url.includes('?') ? '&' : '?'}force_delete=1`
            : url;

        try {
            const res = await fetch(finalUrl, {
                method: method.toUpperCase(),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });

            const json = await res.json().catch(() => ({}));

            if (res.status === 500 && isErrorInspectorEnabled(targetTable)) {
                showServerErrorInspector(json);
                return;
            }

            if (!res.ok || json.status === 'error') {
                toast.error(json.message || 'Unable to delete record.', json.heading || 'Error');
                return;
            }

            const resolvedTable = json.table || targetTable;
            if (resolvedTable && instances.has(resolvedTable)) {
                instances.get(resolvedTable).reload(false);
            }

            toast.success(json.message || 'Record deleted successfully.', json.heading || 'Deleted');

            if (json.reloadPage) {
                setTimeout(() => window.location.reload(), 600);
            }
        } catch (_) {
            toast.error('Network error while deleting record.');
        }
    }

    async function executeAction(options = {}) {
        const {
            url,
            label = 'Continue',
            confirmHeading = 'Confirm Action',
            confirmMessage = null,
            requiresConfirmation = false,
            method = 'POST',
            data = {},
            table = null,
            onSuccess = null,
        } = options;

        if (!url) return;
        const targetTable = table || activeTableId;

        if (requiresConfirmation || confirmMessage) {
            const decision = await confirmDialog({
                heading: confirmHeading,
                message: confirmMessage || `Are you sure you want to ${label.toLowerCase()}?`,
                confirmLabel: 'Yes, Continue',
            });
            if (!decision.confirmed) return;
        }

        try {
            const res = await fetch(url, {
                method: (method || 'POST').toUpperCase(),
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(data || {}),
            });

            const json = await res.json().catch(() => ({}));

            if (res.status === 500 && isErrorInspectorEnabled(targetTable)) {
                showServerErrorInspector(json);
                return;
            }

            if (!res.ok || json.status === 'error') {
                toast.error(json.message || 'Action failed.', json.heading || 'Error');
                return;
            }

            const resolvedTable = json.table || targetTable;
            if (resolvedTable && instances.has(resolvedTable)) {
                instances.get(resolvedTable).reload(false, {
                    highlightRecord: json.record ?? null,
                    navigatePage: json.navigatePage ?? null,
                    preserveScroll: true,
                });
            }

            toast.success(json.message || 'Action completed!', json.heading || 'Success');

            if (typeof onSuccess === 'function') {
                onSuccess(json);
            }

            if (json.reloadPage) {
                setTimeout(() => window.location.reload(), 700);
            }
        } catch (_) {
            toast.error('Network error while executing action.');
        }
    }

    function navigateWithState(url, { triggerEl = null, table = null, preserveScroll = true } = {}) {
        if (!url) return;

        if (preserveScroll) {
            const rowEl = triggerEl?.closest('tr');
            const containerEl = triggerEl?.closest('[data-cdt-table]');
            const inst = table ? instances.get(table) : containerEl?.__cdtInstance;
            inst?.saveNavigationPosition(rowEl?.getAttribute('data-row-id') || null);
        }

        window.location.href = url;
    }

    /* =========================================================================
       Core Server-Side DataTable Instance Class
       ========================================================================= */

    class DataTableInstance {
        constructor(container) {
            this.container = container;
            this.config = JSON.parse(container.getAttribute('data-cdt-table') || '{}');
            this.id = this.config.id || 'crud-datatable';

            this.columns = (this.config.columns || []).map((c) => ({ ...c }));
            this.drawCount = 0;
            this.start = 0;
            this.length = Number(this.config.pageLength || 25);
            this.orderCol = this.config.defaultOrder?.[0] ?? 0;
            this.orderDir = this.config.defaultOrder?.[1] ?? 'desc';
            this.search = '';
            this.filters = {};
            this.rows = [];
            this.recordsTotal = 0;
            this.recordsFiltered = 0;
            this.selectedIds = new Set();
            this.abortController = null;

            (this.config.filters || []).forEach((f) => {
                if (f.type === 'date_range') {
                    this.filters[`${f.key}_from`] = '';
                    this.filters[`${f.key}_to`] = '';
                } else {
                    this.filters[f.key] = f.default != null ? String(f.default) : '';
                }
            });

            this.els = {
                scroll: container.querySelector('[data-cdt-scroll]'),
                thead: container.querySelector('[data-cdt-thead]'),
                tbody: container.querySelector('[data-cdt-tbody]'),
                search: container.querySelector('[data-cdt-search]'),
                length: container.querySelector('[data-cdt-length]'),
                recordsFiltered: container.querySelector('[data-cdt-records-filtered]'),
                loading: container.querySelector('[data-cdt-loading]'),
                pageSummary: container.querySelector('[data-cdt-page-summary]'),
                pagination: container.querySelector('[data-cdt-pagination]'),
                colvisMenu: container.querySelector('[data-cdt-colvis-menu]'),
                refreshBtn: container.querySelector('[data-cdt-refresh]'),
                refreshIcon: container.querySelector('[data-cdt-refresh-icon]'),
                btnSearch: container.querySelector('[data-cdt-btn-search]'),
                btnClear: container.querySelector('[data-cdt-btn-clear]'),
                bulkBar: container.querySelector('[data-cdt-bulk-bar]'),
                selectedCount: container.querySelector('[data-cdt-selected-count]'),
                clearSelection: container.querySelector('[data-cdt-clear-selection]'),
            };

            this.restoreSavedState();
            this.syncInputsFromState();
            this.renderHeader();
            this.renderColVisMenu();
            this.bindEvents();

            const navContext = this.consumeNavigationPosition();
            if (navContext) {
                this.start = navContext.start || 0;
                this.fetchData({
                    scrollTop: navContext.scrollTop,
                    highlightRecord: navContext.record,
                });
            } else {
                this.fetchData();
            }
        }

        stateStorageKey() {
            return `cdt_state_${this.id}_${window.location.pathname}`;
        }

        navStorageKey() {
            return `cdt_nav_${this.id}`;
        }

        restoreSavedState() {
            if (!this.config.stateSave) return;
            try {
                const raw = localStorage.getItem(this.stateStorageKey());
                if (!raw) return;
                const parsed = JSON.parse(raw);
                const ttlMs = Number(this.config.stateTtl || 86400) * 1000;
                if (!parsed.savedAt || Date.now() - parsed.savedAt > ttlMs) {
                    localStorage.removeItem(this.stateStorageKey());
                    return;
                }

                if (parsed.length != null) this.length = Number(parsed.length);
                if (parsed.orderCol != null) this.orderCol = Number(parsed.orderCol);
                if (parsed.orderDir) this.orderDir = parsed.orderDir;
                if (typeof parsed.search === 'string') this.search = parsed.search;
                if (parsed.filters && typeof parsed.filters === 'object') {
                    Object.assign(this.filters, parsed.filters);
                }
                if (Array.isArray(parsed.hiddenCols)) {
                    this.columns.forEach((col) => {
                        if (parsed.hiddenCols.includes(col.data)) {
                            col.visible = false;
                        }
                    });
                }
            } catch (_) {}
        }

        persistState() {
            if (!this.config.stateSave) return;
            try {
                const hiddenCols = this.columns.filter((c) => !c.visible).map((c) => c.data);
                localStorage.setItem(this.stateStorageKey(), JSON.stringify({
                    length: this.length,
                    orderCol: this.orderCol,
                    orderDir: this.orderDir,
                    search: this.search,
                    filters: this.filters,
                    hiddenCols,
                    savedAt: Date.now(),
                }));
            } catch (_) {}
        }

        saveNavigationPosition(record = null) {
            try {
                localStorage.setItem(this.navStorageKey(), JSON.stringify({
                    start: this.start,
                    scrollTop: this.els.scroll?.scrollTop || 0,
                    record,
                }));
            } catch (_) {}
        }

        consumeNavigationPosition() {
            try {
                const raw = localStorage.getItem(this.navStorageKey());
                if (!raw) return null;
                localStorage.removeItem(this.navStorageKey());
                return JSON.parse(raw);
            } catch (_) {
                return null;
            }
        }

        syncInputsFromState() {
            if (this.els.search) this.els.search.value = this.search;
            if (this.els.length) this.els.length.value = String(this.length);
            this.container.querySelectorAll('[data-cdt-filter]').forEach((el) => {
                const key = el.getAttribute('data-cdt-filter');
                if (key && this.filters[key] !== undefined) {
                    el.value = this.filters[key];
                }
            });
        }

        visibleColumns() {
            return this.columns.map((c, index) => ({ ...c, _index: index })).filter((c) => c.visible !== false);
        }

        renderHeader() {
            const cols = this.visibleColumns();
            const tr = document.createElement('tr');

            cols.forEach((col) => {
                const th = document.createElement('th');
                if (col.width) th.style.width = col.width;
                if (col.align === 'center') th.classList.add('cdt-align-center');
                if (col.align === 'right') th.classList.add('cdt-align-right');
                if (col.pinnedRight) th.classList.add('cdt-sticky-right');

                if (col.type === 'checkbox') {
                    th.innerHTML = '<input type="checkbox" data-cdt-select-all aria-label="Select all rows" />';
                } else if (col.orderable) {
                    th.classList.add('is-sortable');
                    const active = this.orderCol === col._index;
                    const arrow = active ? (this.orderDir === 'asc' ? ' ▲' : ' ▼') : ' ⇅';
                    th.innerHTML = `<span>${escapeHtml(col.title)}</span><span style="opacity:${active ? '1' : '0.35'};font-size:0.65rem;">${arrow}</span>`;
                    th.addEventListener('click', () => {
                        if (this.orderCol === col._index) {
                            this.orderDir = this.orderDir === 'asc' ? 'desc' : 'asc';
                        } else {
                            this.orderCol = col._index;
                            this.orderDir = 'asc';
                        }
                        this.start = 0;
                        this.persistState();
                        this.renderHeader();
                        this.fetchData();
                    });
                } else {
                    th.textContent = col.title;
                }

                tr.appendChild(th);
            });

            this.els.thead.innerHTML = '';
            this.els.thead.appendChild(tr);

            this.els.thead.querySelector('[data-cdt-select-all]')?.addEventListener('change', (e) => {
                const checked = e.target.checked;
                this.els.tbody.querySelectorAll('.cdt-row-checkbox').forEach((cb) => {
                    cb.checked = checked;
                    if (checked) this.selectedIds.add(cb.value);
                    else this.selectedIds.delete(cb.value);
                });
                this.updateBulkBar();
            });
        }

        renderColVisMenu() {
            if (!this.els.colvisMenu) return;
            this.els.colvisMenu.innerHTML = '';

            this.columns.forEach((col) => {
                if (col.type === 'checkbox' || col.type === 'actions') return;

                const item = document.createElement('label');
                item.className = 'cdt-dropdown-item';
                item.innerHTML = `
                    <input type="checkbox" ${col.visible !== false ? 'checked' : ''} />
                    <span>${escapeHtml(col.title || col.data)}</span>
                `;
                const checkbox = item.querySelector('input');
                checkbox.addEventListener('change', () => {
                    col.visible = checkbox.checked;
                    this.persistState();
                    this.renderHeader();
                    this.renderRows();
                });

                this.els.colvisMenu.appendChild(item);
            });
        }

        renderRows(highlightRecord = null) {
            const cols = this.visibleColumns();
            this.els.tbody.innerHTML = '';

            if (!this.rows.length) {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td colspan="${Math.max(1, cols.length)}">
                        <div class="cdt-empty">
                            <div class="cdt-empty-title">${escapeHtml(this.config.emptyTitle || 'No matching records found')}</div>
                            <p class="cdt-empty-subtitle">${escapeHtml(this.config.emptySubtitle || 'Try adjusting your search or filter criteria.')}</p>
                        </div>
                    </td>
                `;
                this.els.tbody.appendChild(tr);
                return;
            }

            this.rows.forEach((row) => {
                const tr = document.createElement('tr');
                const rowId = row.DT_RowId ?? row.id ?? '';
                if (rowId !== '') {
                    tr.setAttribute('data-row-id', String(rowId));
                }
                if (highlightRecord != null && String(rowId) === String(highlightRecord)) {
                    tr.classList.add('cdt-row-updated');
                }

                cols.forEach((col) => {
                    const td = document.createElement('td');
                    if (col.align === 'center') td.classList.add('cdt-align-center');
                    if (col.align === 'right') td.classList.add('cdt-align-right');
                    if (col.pinnedRight) td.classList.add('cdt-sticky-right');
                    if (col.className) {
                        col.className.split(/\s+/).filter(Boolean).forEach((c) => td.classList.add(c));
                    }

                    td.innerHTML = row[col.data] ?? '';

                    if (col.type === 'checkbox') {
                        const cb = td.querySelector('.cdt-row-checkbox');
                        if (cb) {
                            cb.checked = this.selectedIds.has(cb.value);
                            cb.addEventListener('change', () => {
                                if (cb.checked) this.selectedIds.add(cb.value);
                                else this.selectedIds.delete(cb.value);
                                this.updateBulkBar();
                            });
                        }
                    }

                    tr.appendChild(td);
                });

                this.els.tbody.appendChild(tr);
            });
        }

        renderFooter() {
            if (this.els.recordsFiltered) {
                this.els.recordsFiltered.textContent = String(this.recordsFiltered);
            }

            if (this.els.pageSummary) {
                if (this.recordsFiltered === 0) {
                    this.els.pageSummary.textContent = 'Showing 0 to 0 of 0 entries';
                } else {
                    const from = this.start + 1;
                    const effectiveLen = this.length === -1 ? this.recordsFiltered : this.length;
                    const to = Math.min(this.start + effectiveLen, this.recordsFiltered);
                    const filteredNote = this.recordsTotal > this.recordsFiltered
                        ? ` (filtered from ${this.recordsTotal} total)`
                        : '';
                    this.els.pageSummary.textContent = `Showing ${from} to ${to} of ${this.recordsFiltered} entries${filteredNote}`;
                }
            }

            if (!this.els.pagination) return;
            this.els.pagination.innerHTML = '';

            const effectiveLength = this.length <= 0 ? Math.max(1, this.recordsFiltered) : this.length;
            const totalPages = Math.max(1, Math.ceil(this.recordsFiltered / effectiveLength));
            const currentPage = Math.floor(this.start / effectiveLength) + 1;

            const makeBtn = (label, targetPage, disabled = false, active = false) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `cdt-page-btn${active ? ' is-active' : ''}`;
                btn.disabled = disabled;
                btn.textContent = label;
                if (!disabled && !active) {
                    btn.addEventListener('click', () => {
                        this.start = (targetPage - 1) * effectiveLength;
                        this.fetchData();
                    });
                }
                return btn;
            };

            this.els.pagination.appendChild(makeBtn('Prev', currentPage - 1, currentPage <= 1));

            const startPage = Math.max(1, currentPage - 2);
            const endPage = Math.min(totalPages, startPage + 4);
            for (let p = startPage; p <= endPage; p++) {
                this.els.pagination.appendChild(makeBtn(String(p), p, false, p === currentPage));
            }

            this.els.pagination.appendChild(makeBtn('Next', currentPage + 1, currentPage >= totalPages));
        }

        updateBulkBar() {
            if (!this.els.bulkBar) return;
            const count = this.selectedIds.size;
            this.els.bulkBar.style.display = count > 0 ? 'flex' : 'none';
            if (this.els.selectedCount) {
                this.els.selectedCount.textContent = String(count);
            }
        }

        buildQueryParams(extra = {}) {
            const params = new URLSearchParams();
            params.set('cdt_ajax', '1');
            params.set('draw', String(++this.drawCount));
            params.set('start', String(this.start));
            params.set('length', String(this.length));
            params.set('search[value]', this.search);
            params.set('search[regex]', 'false');
            params.set('order[0][column]', String(this.orderCol));
            params.set('order[0][dir]', this.orderDir);

            this.columns.forEach((col, i) => {
                params.set(`columns[${i}][data]`, col.data);
                params.set(`columns[${i}][name]`, col.name || col.data);
                params.set(`columns[${i}][searchable]`, col.searchable ? 'true' : 'false');
                params.set(`columns[${i}][orderable]`, col.orderable ? 'true' : 'false');
                params.set(`columns[${i}][search][value]`, '');
                params.set(`columns[${i}][search][regex]`, 'false');
            });

            Object.entries(this.filters).forEach(([k, v]) => {
                if (v !== '' && v != null) {
                    params.set(`filter_${k}`, String(v));
                }
            });

            document.querySelectorAll(`[data-cdt-filter-for="${this.id}"], .cdt-filter[name]`).forEach((el) => {
                const key = el.getAttribute('name') || el.getAttribute('id');
                if (key && el.value !== '') {
                    params.set(key.startsWith('filter_') ? key : `filter_${key}`, el.value);
                }
            });

            Object.entries(extra).forEach(([k, v]) => params.set(k, String(v)));
            return params;
        }

        async fetchData(options = {}) {
            const {
                preserveScroll = false,
                scrollTop = null,
                highlightRecord = null,
                navigatePage = null,
            } = options;

            if (navigatePage === 'first') {
                this.start = 0;
            }

            const prevScrollTop = this.els.scroll?.scrollTop || 0;
            const prevScrollLeft = this.els.scroll?.scrollLeft || 0;

            if (this.abortController) {
                this.abortController.abort();
            }
            this.abortController = new AbortController();

            this.setLoading(true);

            try {
                const params = this.buildQueryParams();
                const sep = this.config.ajaxUrl.includes('?') ? '&' : '?';
                const res = await fetch(`${this.config.ajaxUrl}${sep}${params.toString()}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: this.abortController.signal,
                });

                const json = await res.json();

                if (!res.ok) {
                    if (res.status === 500 && this.config.errorInspector) {
                        showServerErrorInspector(json);
                    } else {
                        toast.error(json.message || 'Failed to load table records.');
                    }
                    return;
                }

                this.rows = json.data || [];
                this.recordsTotal = Number(json.recordsTotal || 0);
                this.recordsFiltered = Number(json.recordsFiltered || 0);

                if (navigatePage === 'last' && this.length > 0 && this.recordsFiltered > this.length) {
                    const lastStart = Math.floor((this.recordsFiltered - 1) / this.length) * this.length;
                    if (lastStart !== this.start) {
                        this.start = lastStart;
                        return this.fetchData({ highlightRecord });
                    }
                }

                this.renderRows(highlightRecord);
                this.renderFooter();

                if (this.els.scroll) {
                    requestAnimationFrame(() => {
                        if (scrollTop != null) {
                            this.els.scroll.scrollTop = scrollTop;
                        } else if (preserveScroll) {
                            this.els.scroll.scrollTop = prevScrollTop;
                            this.els.scroll.scrollLeft = prevScrollLeft;
                        }
                    });
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    console.error('CrudDataTable fetch error:', err);
                }
            } finally {
                this.setLoading(false);
            }
        }

        reload(resetPage = false, options = {}) {
            if (resetPage) this.start = 0;
            this.fetchData({ preserveScroll: !resetPage, ...options });
        }

        setLoading(state) {
            if (this.els.loading) {
                this.els.loading.style.display = state ? 'inline' : 'none';
            }
            if (this.els.refreshIcon) {
                this.els.refreshIcon.classList.toggle('cdt-spin', state);
            }
        }

        resetFilters() {
            this.search = '';
            Object.keys(this.filters).forEach((k) => {
                this.filters[k] = '';
            });
            this.syncInputsFromState();

            document.querySelectorAll(`[data-cdt-filter-for="${this.id}"], .cdt-filter`).forEach((el) => {
                el._tomselect?.clear();
                el.selectize?.clear();
                el.choices?.clearStore();
                el.value = '';
                if (window.jQuery && window.jQuery(el).hasClass('select2-hidden-accessible')) {
                    window.jQuery(el).val(null).trigger('change');
                }
            });

            this.start = 0;
            this.persistState();
            this.fetchData();
        }

        handleExport(format) {
            const exportCols = this.visibleColumns().filter((c) => c.exportable && !['checkbox', 'actions'].includes(c.type));

            if (format === 'csv' || format === 'excel') {
                const params = this.buildQueryParams({ cdt_export: format });
                const sep = this.config.ajaxUrl.includes('?') ? '&' : '?';
                window.location.href = `${this.config.ajaxUrl}${sep}${params.toString()}`;
                return;
            }

            if (format === 'copy') {
                const header = exportCols.map((c) => c.title).join('\t');
                const lines = this.rows.map((r) => exportCols.map((c) => stripHtml(r[c.data] ?? '')).join('\t'));
                navigator.clipboard?.writeText([header, ...lines].join('\n'));
                toast.success(`Copied ${this.rows.length} row(s) to clipboard.`);
                return;
            }

            if (format === 'print') {
                const win = window.open('', '_blank');
                if (!win) return;
                const ths = exportCols.map((c) => `<th style="text-align:left;padding:8px 10px;border-bottom:2px solid #cbd5e1;">${escapeHtml(c.title)}</th>`).join('');
                const trs = this.rows.map((r) => `<tr>${exportCols.map((c) => `<td style="padding:7px 10px;border-bottom:1px solid #e2e8f0;">${escapeHtml(stripHtml(r[c.data] ?? ''))}</td>`).join('')}</tr>`).join('');
                win.document.write(`<!DOCTYPE html><html><head><title>${escapeHtml(document.title)}</title></head><body style="font-family:sans-serif;font-size:12px;"><h2>${escapeHtml(document.title)}</h2><table style="width:100%;border-collapse:collapse;"><thead><tr>${ths}</tr></thead><tbody>${trs}</tbody></table></body></html>`);
                win.document.close();
                win.focus();
                win.print();
            }
        }

        bindEvents() {
            const triggerFilterReload = () => {
                this.start = 0;
                this.persistState();
                this.fetchData();
            };

            const debouncedReload = debounce(triggerFilterReload, 300);

            if (this.els.search) {
                if (this.config.manualSearch) {
                    this.els.search.addEventListener('keydown', (e) => {
                        if (e.key === 'Enter') {
                            this.search = this.els.search.value;
                            triggerFilterReload();
                        }
                    });
                } else {
                    this.els.search.addEventListener('input', () => {
                        this.search = this.els.search.value;
                        debouncedReload();
                    });
                }
            }

            this.container.querySelectorAll('[data-cdt-filter]').forEach((el) => {
                const key = el.getAttribute('data-cdt-filter');
                const evtName = el.tagName === 'INPUT' && el.type === 'text' ? 'input' : 'change';
                el.addEventListener(evtName, () => {
                    this.filters[key] = el.value;
                    if (!this.config.manualSearch) {
                        if (evtName === 'input') debouncedReload();
                        else triggerFilterReload();
                    }
                });
            });

            this.els.btnSearch?.addEventListener('click', () => {
                if (this.els.search) this.search = this.els.search.value;
                triggerFilterReload();
            });

            this.els.btnClear?.addEventListener('click', () => this.resetFilters());

            this.els.length?.addEventListener('change', () => {
                this.length = Number(this.els.length.value);
                this.start = 0;
                this.persistState();
                this.fetchData();
            });

            this.els.refreshBtn?.addEventListener('click', () => this.reload(false));

            this.container.querySelectorAll('[data-cdt-export]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    btn.closest('[data-cdt-dropdown]')?.classList.remove('is-open');
                    this.handleExport(btn.getAttribute('data-cdt-export'));
                });
            });

            this.els.clearSelection?.addEventListener('click', () => {
                this.selectedIds.clear();
                this.container.querySelectorAll('.cdt-row-checkbox, [data-cdt-select-all]').forEach((cb) => {
                    cb.checked = false;
                });
                this.updateBulkBar();
            });

            this.container.querySelectorAll('[data-cdt-bulk-trigger]').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    if (!this.selectedIds.size) return;
                    const cfg = JSON.parse(btn.getAttribute('data-cdt-bulk-trigger') || '{}');
                    activeTableId = this.id;
                    await executeAction({
                        ...cfg,
                        table: this.id,
                        data: { ids: Array.from(this.selectedIds), ...(cfg.data || {}) },
                        onSuccess: () => {
                            this.selectedIds.clear();
                            this.updateBulkBar();
                        },
                    });
                });
            });
        }
    }

    /* =========================================================================
       Bootstrapping, Delegated Event Listeners, and Livewire 3 Integration
       ========================================================================= */

    function mountAll(root = document) {
        root.querySelectorAll('[data-cdt-table]').forEach((container) => {
            if (container.__cdtInstance) return;
            const instance = new DataTableInstance(container);
            container.__cdtInstance = instance;
            instances.set(instance.id, instance);
        });
    }

    document.addEventListener('click', (e) => {
        const dropdownToggle = e.target.closest('[data-cdt-dropdown-toggle]');
        if (dropdownToggle) {
            const parent = dropdownToggle.closest('[data-cdt-dropdown]');
            const wasOpen = parent.classList.contains('is-open');
            document.querySelectorAll('[data-cdt-dropdown].is-open').forEach((d) => d.classList.remove('is-open'));
            if (!wasOpen) parent.classList.add('is-open');
            return;
        }

        if (!e.target.closest('[data-cdt-dropdown]')) {
            document.querySelectorAll('[data-cdt-dropdown].is-open').forEach((d) => d.classList.remove('is-open'));
        }

        const triggerBtn = e.target.closest('[data-cdt-trigger]');
        if (triggerBtn) {
            const container = triggerBtn.closest('[data-cdt-table]');
            if (container?.__cdtInstance) {
                activeTableId = container.__cdtInstance.id;
            }
            const triggerType = triggerBtn.getAttribute('data-cdt-trigger');
            const options = JSON.parse(triggerBtn.getAttribute('data-cdt-options') || '{}');
            if (!options.table && activeTableId) {
                options.table = activeTableId;
            }

            if (triggerType === 'modal') {
                modal.open(options);
            } else if (triggerType === 'delete') {
                destroyRecord(options);
            } else if (triggerType === 'execute') {
                executeAction(options);
            } else if (triggerType === 'link') {
                navigateWithState(options.url, {
                    triggerEl: triggerBtn,
                    table: options.table,
                    preserveScroll: options.preserveScroll !== false,
                });
            }
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('[data-cdt-dropdown].is-open').forEach((d) => d.classList.remove('is-open'));
            if (activeModalBackdrop && !activeModalBackdrop.hasAttribute('data-submitting')) {
                modal.close();
            }
        }
    });

    document.addEventListener('submit', (e) => {
        const form = e.target.closest('form[data-cdt-ajax-form]');
        if (form) {
            submitModalForm(form, e);
        }
    });

    // Window & Livewire 3 Events
    const handleReloadEvent = (e) => {
        const targetId = e.detail?.table || e.detail?.id || null;
        if (targetId && instances.has(targetId)) {
            instances.get(targetId).reload(false, {
                highlightRecord: e.detail?.record ?? null,
            });
        } else {
            instances.forEach((inst) => inst.reload(false));
        }
    };

    window.addEventListener('crud-datatable:reload', handleReloadEvent);
    window.addEventListener('datatable-refresh', handleReloadEvent);

    document.addEventListener('livewire:init', () => {
        if (!window.Livewire) return;

        window.Livewire.on('crud-datatable:reload', (payload) => {
            const item = Array.isArray(payload) ? (payload[0] || {}) : (payload || {});
            const targetId = item.table || item.id || null;
            if (targetId && instances.has(targetId)) {
                instances.get(targetId).reload(Boolean(item.resetPage));
            } else {
                instances.forEach((inst) => inst.reload(false));
            }
        });

        window.Livewire.on('crud-datatable:record-saved', (payload) => {
            const item = Array.isArray(payload) ? (payload[0] || {}) : (payload || {});
            const { intent = 'edit', table, record, navigatePage = null } = item;
            const inst = instances.get(table || activeTableId);
            inst?.reload(intent !== 'edit', {
                highlightRecord: record ?? null,
                navigatePage,
                preserveScroll: true,
            });
        });
    });

    document.addEventListener('livewire:navigated', () => mountAll());

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => mountAll());
    } else {
        mountAll();
    }

    const observer = new MutationObserver((mutations) => {
        for (const m of mutations) {
            for (const node of m.addedNodes) {
                if (node.nodeType === 1) {
                    if (node.hasAttribute?.('data-cdt-table')) {
                        mountAll(node.parentElement || document);
                    } else if (node.querySelector?.('[data-cdt-table]')) {
                        mountAll(node);
                    }
                }
            }
        }
    });
    if (document.body) {
        observer.observe(document.body, { childList: true, subtree: true });
    } else {
        document.addEventListener('DOMContentLoaded', () => {
            observer.observe(document.body, { childList: true, subtree: true });
        });
    }

    // Clean Public SDK
    window.CrudDataTable = {
        instances,
        mountAll,
        get: (id) => instances.get(id) || null,
        reload: (id, { resetPage = false, highlightRecord = null, navigatePage = null } = {}) => {
            instances.get(id)?.reload(resetPage, { highlightRecord, navigatePage });
        },
        modal,
        submit: submitModalForm,
        execute: executeAction,
        destroy: destroyRecord,
        navigate: navigateWithState,
        toast,
        confirm: confirmDialog,
    };
})(window, document);
