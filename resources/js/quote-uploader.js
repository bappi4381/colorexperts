const CHUNK_PARAM = 'chunk';
const MAX_CHUNK_RETRIES = 3;

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        || document.querySelector('input[name="_token"]')?.value
        || '';
}

function formatBytes(bytes) {
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function extensionOf(name) {
    const parts = name.split('.');
    return parts.length > 1 ? parts.pop().toLowerCase() : '';
}

function sleep(ms) {
    return new Promise((resolve) => {
        setTimeout(resolve, ms);
    });
}

function retryDelayMs(attempt, response) {
    const retryAfter = response?.headers?.get('Retry-After');

    if (retryAfter) {
        const asSeconds = Number(retryAfter);
        if (!Number.isNaN(asSeconds) && asSeconds >= 0) {
            return asSeconds * 1000;
        }

        const asDate = Date.parse(retryAfter);
        if (!Number.isNaN(asDate)) {
            return Math.max(0, asDate - Date.now());
        }
    }

    return Math.min(1000 * (2 ** attempt), 8000);
}

async function errorFromResponse(response, fallback) {
    const payload = await response.json().catch(() => ({}));

    return payload.message
        || Object.values(payload.errors || {}).flat()[0]
        || fallback;
}

async function fetchWithRetry(url, options, fallbackMessage) {
    let lastError = fallbackMessage;

    for (let attempt = 0; attempt <= MAX_CHUNK_RETRIES; attempt += 1) {
        const response = await fetch(url, options);

        if (response.ok) {
            return response;
        }

        const retryable = response.status === 429 || response.status >= 500;
        lastError = await errorFromResponse(response, fallbackMessage);

        if (!retryable || attempt === MAX_CHUNK_RETRIES) {
            throw new Error(lastError);
        }

        await sleep(retryDelayMs(attempt, response));
    }

    throw new Error(lastError);
}

async function initUpload(initUrl, divisionId, file) {
    const response = await fetchWithRetry(initUrl, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({
            division_id: Number(divisionId),
            filename: file.name,
            size: file.size,
        }),
    }, 'Upload init failed');

    return response.json();
}

async function uploadChunks(chunkUrlTemplate, uuid, file, chunkSize) {
    const totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));

    for (let index = 0; index < totalChunks; index += 1) {
        const start = index * chunkSize;
        const blob = file.slice(start, Math.min(start + chunkSize, file.size));
        const form = new FormData();
        form.append('chunk_index', String(index));
        form.append('total_chunks', String(totalChunks));
        form.append(CHUNK_PARAM, blob, file.name);

        await fetchWithRetry(chunkUrlTemplate.replace('__UUID__', uuid), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: form,
        }, `Chunk ${index} failed`);
    }
}

function syncLivewire(root, uuids) {
    const livewireId = root.closest('[wire\\:id]')?.getAttribute('wire:id');
    if (!livewireId || !window.Livewire) {
        return;
    }

    const component = window.Livewire.find(livewireId);
    component?.call('syncUploads', uuids);
}

function renderList(listEl, files) {
    listEl.innerHTML = files.map((item) => {
        const status = item.error ? `Error: ${item.error}` : (item.done ? 'Uploaded' : 'Uploading…');
        return `<li><span class="font-medium text-ink">${item.name}</span> · ${formatBytes(item.size)} · ${status}</li>`;
    }).join('');
}

function bindQuoteForm(root) {
    if (root.dataset.quoteBound === '1') {
        return;
    }
    root.dataset.quoteBound = '1';

    const dropzone = root.querySelector('[data-quote-dropzone]');
    const input = root.querySelector('[data-quote-file-input]');
    const listEl = root.querySelector('[data-quote-file-list]');
    if (!dropzone || !input || !listEl) {
        return;
    }

    const initUrl = root.dataset.initUrl;
    const chunkUrl = root.dataset.chunkUrl;
    const divisionId = root.dataset.divisionId;
    const chunkSize = Number(root.dataset.chunkSizeMb || 5) * 1024 * 1024;
    const maxFiles = Number(root.dataset.maxFiles || 5);
    const maxFileMb = Number(root.dataset.maxFileMb || 500);
    const allowed = (root.dataset.allowedExtensions || '').split(',').map((v) => v.trim().toLowerCase()).filter(Boolean);

    const state = [];

    const refresh = () => {
        renderList(listEl, state);
        syncLivewire(root, state.filter((item) => item.done && item.uuid).map((item) => item.uuid));
    };

    const enqueue = async (fileList) => {
        const incoming = Array.from(fileList || []);

        for (const file of incoming) {
            if (state.length >= maxFiles) {
                state.push({ name: file.name, size: file.size, error: `Maximum ${maxFiles} files`, done: false });
                refresh();
                continue;
            }

            const ext = extensionOf(file.name);
            if (allowed.length && !allowed.includes(ext)) {
                state.push({ name: file.name, size: file.size, error: 'Extension not allowed', done: false });
                refresh();
                continue;
            }

            if (file.size > maxFileMb * 1024 * 1024) {
                state.push({ name: file.name, size: file.size, error: `Exceeds ${maxFileMb}MB`, done: false });
                refresh();
                continue;
            }

            const item = { name: file.name, size: file.size, done: false, uuid: null, error: null };
            state.push(item);
            refresh();

            try {
                const session = await initUpload(initUrl, divisionId, file);
                await uploadChunks(chunkUrl, session.uuid, file, chunkSize);
                item.uuid = session.uuid;
                item.done = true;
            } catch (error) {
                item.error = error.message || 'Upload failed';
            }

            refresh();
        }
    };

    dropzone.addEventListener('click', () => input.click());
    dropzone.addEventListener('dragover', (event) => {
        event.preventDefault();
        dropzone.classList.add('ring-2');
    });
    dropzone.addEventListener('dragleave', () => dropzone.classList.remove('ring-2'));
    dropzone.addEventListener('drop', (event) => {
        event.preventDefault();
        dropzone.classList.remove('ring-2');
        enqueue(event.dataTransfer?.files);
    });
    input.addEventListener('change', () => {
        enqueue(input.files);
        input.value = '';
    });
}

export function bootQuoteUploaders(scope = document) {
    scope.querySelectorAll('[data-quote-form]').forEach((root) => bindQuoteForm(root));
}

document.addEventListener('DOMContentLoaded', () => bootQuoteUploaders());
document.addEventListener('livewire:navigated', () => bootQuoteUploaders());
document.addEventListener('livewire:init', () => {
    bootQuoteUploaders();
});
