const csrfCookieUrl = document.querySelector('meta[name="csrf-cookie-url"]')?.content;
const loginUrl = document.querySelector('meta[name="login-url"]')?.content;
const feedbackHost = document.querySelector('[data-api-feedback]');

class ApiError extends Error {
    constructor(message, status, errors = {}) {
        super(message);
        this.status = status;
        this.errors = errors;
    }
}

function cookieValue(name) {
    const cookie = document.cookie
        .split('; ')
        .find((entry) => entry.startsWith(`${name}=`));

    return cookie ? decodeURIComponent(cookie.slice(name.length + 1)) : null;
}

async function ensureCsrfCookie() {
    if (!csrfCookieUrl) {
        throw new Error('URL perlindungan sesi tidak tersedia.');
    }

    const response = await fetch(csrfCookieUrl, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    });

    if (!response.ok || !cookieValue('XSRF-TOKEN')) {
        throw new Error('Perlindungan sesi gagal disiapkan. Muat ulang halaman lalu coba lagi.');
    }

    return cookieValue('XSRF-TOKEN');
}

async function requestApi(url, { method = 'GET', body } = {}) {
    const headers = { Accept: 'application/json' };
    const options = {
        method,
        credentials: 'same-origin',
        headers,
    };

    if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
        headers['X-XSRF-TOKEN'] = await ensureCsrfCookie();
        options.body = JSON.stringify(body);
    }

    const response = await fetch(url, options);
    const payload = response.headers.get('content-type')?.includes('application/json')
        ? await response.json()
        : null;

    if (!response.ok) {
        throw new ApiError(
            payload?.message ?? 'Permintaan gagal diproses. Silakan coba kembali.',
            response.status,
            payload?.errors ?? {},
        );
    }

    return payload;
}

function valueAtPath(source, path) {
    if (path === '.') {
        return source;
    }

    return path.split('.').reduce((value, key) => value?.[key], source);
}

function formatValue(value, format, source) {
    if (format === 'return-status') {
        return value ? 'Dikembalikan' : 'Belum dikembalikan';
    }

    if (value === null || value === undefined || value === '') {
        return '—';
    }

    if (format === 'date') {
        const parts = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);

        if (parts) {
            const hasTime = String(value).includes('T');
            const date = hasTime
                ? new Date(value)
                : new Date(Number(parts[1]), Number(parts[2]) - 1, Number(parts[3]));

            return new Intl.DateTimeFormat('id-ID', {
                dateStyle: 'medium',
                timeStyle: hasTime ? 'short' : undefined,
            }).format(date);
        }
    }

    if (format === 'loan-status') {
        return source.is_overdue ? 'Terlambat' : (value === 'completed' ? 'Selesai' : 'Aktif');
    }

    if (format === 'active-status') {
        return value ? 'Aktif' : 'Nonaktif';
    }

    if (format === 'member-status') {
        return value === 'active' ? 'Aktif' : 'Nonaktif';
    }

    if (format === 'condition') {
        return value === 'good' ? 'Baik' : 'Rusak';
    }

    if (typeof value === 'boolean') {
        return value ? 'Ya' : 'Tidak';
    }

    return String(value);
}

function bindValues(root, data) {
    const bindableElements = [
        ...(root.matches?.('[data-api-bind]') ? [root] : []),
        ...root.querySelectorAll('[data-api-bind]'),
    ];

    bindableElements.forEach((element) => {
        const value = valueAtPath(data, element.dataset.apiBind);

        element.textContent = value === null || value === undefined
            ? (element.dataset.apiEmpty ?? '—')
            : formatValue(value, element.dataset.apiFormat, data);
    });

    const linkElements = [
        ...(root.matches?.('[data-api-href-template]') ? [root] : []),
        ...root.querySelectorAll('[data-api-href-template]'),
    ];

    linkElements.forEach((element) => {
        const value = valueAtPath(data, element.dataset.apiHrefValue ?? 'id');

        if (value !== null && value !== undefined) {
            element.href = element.dataset.apiHrefTemplate.replace('__id__', encodeURIComponent(value));
        }
    });
}

function renderApiList(list, items) {
    const template = list.querySelector('template[data-api-item-template]');

    if (!template) {
        throw new Error('Templat daftar API tidak ditemukan.');
    }

    list.replaceChildren(template);

    if (items.length === 0) {
        const emptyState = document.createElement('p');
        emptyState.className = 'py-4 text-sm text-slate-500';
        emptyState.textContent = list.dataset.apiEmptyMessage ?? 'Belum ada data.';
        list.insertBefore(emptyState, template);
        return;
    }

    items.forEach((item) => {
        const entry = template.content.firstElementChild.cloneNode(true);
        bindValues(entry, item);
        list.insertBefore(entry, template);
    });
}

function showFeedback(container, message, isError = false) {
    let feedback = container.querySelector('[data-api-message]');

    if (!feedback) {
        feedback = document.createElement('div');
        feedback.dataset.apiMessage = '';
        feedback.className = 'mb-4 rounded-xl border px-4 py-3 text-sm';
        container.prepend(feedback);
    }

    feedback.classList.toggle('border-rose-200', isError);
    feedback.classList.toggle('bg-rose-50', isError);
    feedback.classList.toggle('text-rose-800', isError);
    feedback.classList.toggle('border-emerald-200', !isError);
    feedback.classList.toggle('bg-emerald-50', !isError);
    feedback.classList.toggle('text-emerald-800', !isError);
    feedback.setAttribute('role', isError ? 'alert' : 'status');
    feedback.textContent = message;
}

function formPayload(form) {
    const payload = {};

    new FormData(form).forEach((value, key) => {
        if (key === '_token' || key === '_method' || value instanceof File) {
            return;
        }

        const match = key.match(/^([^[\]]+)(?:\[([^\]]*)\])?$/);

        if (!match) {
            return;
        }

        const [, field, index] = match;

        if (index === undefined) {
            payload[field] = value;
            return;
        }

        if (index === '') {
            payload[field] ??= [];
            payload[field].push(value);
            return;
        }

        payload[field] ??= {};
        payload[field][index] = value;
    });

    return payload;
}

function displayFormErrors(form, error) {
    const lines = Object.values(error.errors).flat();
    showFeedback(form, lines.length > 0 ? lines.join(' ') : error.message, true);

    if (error.status === 401 && !form.hasAttribute('data-api-login') && loginUrl) {
        window.location.assign(loginUrl);
    }
}

function saveNotice(message) {
    sessionStorage.setItem('siperpus-api-notice', message);
}

async function submitApiForm(form) {
    const submitButton = form.querySelector('button[type="submit"], button:not([type])');
    const originalLabel = submitButton?.textContent;
    const method = form.dataset.apiMethod ?? form.querySelector('[name="_method"]')?.value ?? form.method;

    if (submitButton) {
        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');
        submitButton.textContent = 'Memproses...';
    }

    try {
        await requestApi(form.dataset.apiUrl, {
            method: method.toUpperCase(),
            body: formPayload(form),
        });

        saveNotice(form.dataset.apiSuccessMessage ?? 'Perubahan berhasil disimpan melalui API.');
        window.location.assign(form.dataset.apiSuccessUrl);
    } catch (error) {
        if (error instanceof ApiError) {
            displayFormErrors(form, error);
        } else {
            showFeedback(
                form,
                error instanceof Error ? error.message : 'Layanan API tidak dapat dihubungi.',
                true,
            );
        }

        if (submitButton) {
            submitButton.disabled = false;
            submitButton.removeAttribute('aria-busy');
            submitButton.textContent = originalLabel;
        }
    }
}

async function hydrateApiResource(root, resourceUrl = root.dataset.apiResourceUrl) {
    const status = root.querySelector('[data-api-resource-status]');
    root.setAttribute('aria-busy', 'true');

    if (status) {
        status.textContent = 'Memuat data...';
        status.hidden = false;
    }

    try {
        const payload = await requestApi(resourceUrl);
        const data = payload.data;
        root.dataset.apiResourceUrl = resourceUrl;

        if (root.hasAttribute('data-api-collection')) {
            const list = root.querySelector('[data-api-list]');

            if (!list || !Array.isArray(data)) {
                throw new Error('Format katalog dari API tidak sesuai.');
            }

            renderApiList(list, data);
            updateApiPagination(root, payload);
            const serverPagination = root.querySelector('[data-api-server-pagination]');

            if (serverPagination) {
                serverPagination.hidden = true;
            }
        } else {
            bindValues(root, data);

            root.querySelectorAll('[data-api-list]').forEach((list) => {
                const items = valueAtPath(data, list.dataset.apiList);

                if (!Array.isArray(items)) {
                    throw new Error('Format daftar dari API tidak sesuai.');
                }

                renderApiList(list, items);
            });
        }

        if (status) {
            status.textContent = 'Data berhasil disinkronkan dari API.';
            status.hidden = false;
        }
    } catch (error) {
        const serverPagination = root.querySelector('[data-api-server-pagination]');

        if (serverPagination) {
            serverPagination.hidden = false;
        }

        if (status) {
            status.textContent = error instanceof ApiError
                ? error.message
                : 'Data API tidak dapat dimuat. Tampilan server tetap tersedia.';
            status.hidden = false;
            status.setAttribute('role', 'status');
        }

        if (error instanceof ApiError && error.status === 401 && loginUrl) {
            window.location.assign(loginUrl);
        }
    } finally {
        root.removeAttribute('aria-busy');
    }
}

function showInitialNotice() {
    const notice = sessionStorage.getItem('siperpus-api-notice');

    if (notice && feedbackHost) {
        sessionStorage.removeItem('siperpus-api-notice');
        showFeedback(feedbackHost, notice);
    }
}

function updateApiPagination(root, payload) {
    const pagination = root.querySelector('[data-api-pagination]');

    if (!pagination || !payload.meta) {
        return;
    }

    pagination.hidden = payload.meta.last_page <= 1;
    pagination.querySelector('[data-api-page-label]').textContent =
        `Halaman ${payload.meta.current_page} dari ${payload.meta.last_page}`;

    for (const [direction, url] of Object.entries({
        previous: payload.links.prev,
        next: payload.links.next,
    })) {
        const button = pagination.querySelector(`[data-api-page="${direction}"]`);
        button.disabled = !url;
        button.dataset.apiPageUrl = url ?? '';
    }
}

async function submitApiSearch(form) {
    const root = document.querySelector(form.dataset.apiTarget);

    if (!root) {
        showFeedback(feedbackHost ?? form, 'Daftar hasil pencarian tidak ditemukan.', true);
        return;
    }

    const endpoint = new URL(form.dataset.apiSearchUrl, window.location.origin);
    const params = new URLSearchParams();

    new FormData(form).forEach((value, key) => {
        if (key !== '_token' && value !== '') {
            params.append(key, value);
        }
    });

    endpoint.search = params.toString();
    window.history.replaceState(null, '', `${window.location.pathname}${endpoint.search}`);
    await hydrateApiResource(root, endpoint.toString());
}

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    if (form.dataset.apiSearchUrl) {
        event.preventDefault();
        submitApiSearch(form);
        return;
    }

    if (!form.dataset.apiUrl) {
        return;
    }

    event.preventDefault();
    submitApiForm(form);
});

document.addEventListener('click', (event) => {
    const button = event.target instanceof Element
        ? event.target.closest('[data-api-page-url]')
        : null;

    if (!button || button.disabled) {
        return;
    }

    const root = button.closest('[data-api-collection]');

    if (root && button.dataset.apiPageUrl) {
        hydrateApiResource(root, button.dataset.apiPageUrl);
    }
});

document.querySelectorAll('[data-api-resource-url]').forEach((root) => {
    hydrateApiResource(root);
});

showInitialNotice();
