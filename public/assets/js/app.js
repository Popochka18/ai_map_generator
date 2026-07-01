(() => {
    const form = document.getElementById('map-form');
    const statusEl = document.getElementById('status');
    const generateBtn = document.getElementById('generate-btn');
    const downloadBtn = document.getElementById('download-btn');
    const placeholder = document.getElementById('map-placeholder');
    const canvas = document.getElementById('map-canvas');
    const providerSelect = document.getElementById('provider');
    const apiKeyInput = document.getElementById('apiKey');
    const rememberKeyCheckbox = document.getElementById('rememberKey');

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
        downloadBtn.disabled = true;
        setStatus('Генерируем карту... это может занять до минуты.', 'loading');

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

            placeholder.style.display = 'none';
            MapRenderer.render(canvas, payload.map);
            downloadBtn.disabled = false;
            setStatus('Карта готова!', 'success');
        } catch (err) {
            setStatus(err.message || 'Не удалось сгенерировать карту.', 'error');
        } finally {
            generateBtn.disabled = false;
        }
    });

    downloadBtn.addEventListener('click', () => {
        const link = document.createElement('a');
        link.download = 'fantasy-map.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    });
})();
