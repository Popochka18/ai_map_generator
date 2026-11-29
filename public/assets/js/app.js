(() => {
    const form = document.getElementById('map-form');
    const statusEl = document.getElementById('status');
    const generateBtn = document.getElementById('generate-btn');
    const placeholder = document.getElementById('map-placeholder');
    const mapFrame = document.getElementById('map-frame');
    const fullscreenLink = document.getElementById('fullscreen-link');
    const providerSelect = document.getElementById('provider');
    const apiKeyInput = document.getElementById('apiKey');
    const rememberKeyCheckbox = document.getElementById('rememberKey');

    // Key under which the FMG bridge (public/fmg/integration.js) reads the spec.
    const SPEC_KEY = 'aiMapSpec';

    const storageKey = (provider) => `ai-map-generator:apiKey:${provider}`;

    function loadStoredKey() {
        const provider = providerSelect.value;
        const stored = localStorage.getItem(storageKey(provider));
        if (stored) {
            apiKeyInput.value = stored;
            rememberKeyCheckbox.checked = true;
        } else {
            apiKeyInput.value = '';
            rememberKeyCheckbox.checked = false;
        }
    }

    providerSelect.addEventListener('change', loadStoredKey);
    loadStoredKey();

    function setStatus(message, kind) {
        statusEl.textContent = message;
        statusEl.className = `status ${kind || ''}`.trim();
    }

    // Hand the spec to the vendored FMG engine and (re)load it in the iframe.
    function renderSpec(spec) {
        // sessionStorage is shared with the same-origin iframe.
        sessionStorage.setItem(SPEC_KEY, JSON.stringify(spec));

        // Same-origin localStorage is shared with the iframe. Marking the FMG
        // version as "seen" stops its first-visit changelog dialog from popping
        // up over the embedded map (versioning.js reads this before we can).
        try {
            localStorage.setItem('version', '9999');
        } catch (err) {
            /* ignore */
        }

        // A seed in the URL makes FMG generate deterministically on load; the
        // bridge locks the AI template/options so they survive randomizeOptions().
        const seedParam = spec.seed ? `?seed=${encodeURIComponent(spec.seed)}` : `?ai=${Date.now()}`;
        const url = `fmg/index.html${seedParam}`;

        placeholder.style.display = 'none';
        mapFrame.hidden = false;
        fullscreenLink.hidden = false;
        fullscreenLink.href = url;
        mapFrame.src = url;
    }

    window.addEventListener('message', (event) => {
        if (event.data && event.data.type === 'ai-map-ready') {
            setStatus('Карта готова! Экспорт — через меню карты (Export).', 'success');
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const description = document.getElementById('description').value.trim();
        const provider = providerSelect.value;
        const model = document.getElementById('model').value.trim();
        const apiKey = apiKeyInput.value.trim();

        if (!description) {
            setStatus('Введите описание мира.', 'error');
            return;
        }

        if (rememberKeyCheckbox.checked && apiKey) {
            localStorage.setItem(storageKey(provider), apiKey);
        } else {
            localStorage.removeItem(storageKey(provider));
        }

        generateBtn.disabled = true;
        setStatus('Модель проектирует мир... это может занять до минуты.', 'loading');

        try {
            const response = await fetch('api/generate.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ description, provider, model, apiKey }),
            });

            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.error || `Ошибка сервера (HTTP ${response.status})`);
            }

            setStatus('Движок Azgaar рисует карту...', 'loading');
            renderSpec(payload.spec);
        } catch (err) {
            setStatus(err.message || 'Не удалось сгенерировать карту.', 'error');
        } finally {
            generateBtn.disabled = false;
        }
    });
})();
