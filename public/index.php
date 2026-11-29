<?php

declare(strict_types=1);

$providers = [
    'claude' => 'Claude (Anthropic)',
    'google' => 'Google AI (Gemini)',
    'openrouter' => 'OpenRouter',
    'qwen' => 'Qwen (Alibaba)',
    'huggingface' => 'Hugging Face',
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AI Fantasy Map Generator</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="app-header">
    <h1>🗺️ AI Fantasy Map Generator</h1>
    <p class="subtitle">Опишите географию своего мира — нейросеть сгенерирует карту в духе Fantasy Map Generator.</p>
</header>

<main class="app-layout">
    <section class="panel controls-panel">
        <form id="map-form">
            <label for="description">Описание мира</label>
            <textarea id="description" name="description" rows="8" maxlength="4000"
                placeholder="Например: Континент с большим горным хребтом на севере, откуда берут начало три реки, впадающие в тёплое южное море. На западе — пустыня с кочевыми племенами, на востоке — густые леса и королевство эльфов со столицей на побережье..."></textarea>

            <label for="provider">Провайдер LLM</label>
            <select id="provider" name="provider">
                <?php foreach ($providers as $key => $label): ?>
                    <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="model">Модель <span class="hint">(необязательно, будет использована модель по умолчанию)</span></label>
            <input type="text" id="model" name="model" placeholder="например: claude-sonnet-5, gemini-2.0-flash, qwen-plus...">

            <label for="apiKey">API-ключ</label>
            <input type="password" id="apiKey" name="apiKey" placeholder="Вставьте ключ выбранного провайдера" autocomplete="off">
            <p class="hint">
                Ключ отправляется только на ваш сервер для одного запроса и не сохраняется в базе данных.
                Можно также один раз сохранить его в браузере (localStorage) — по желанию.
            </p>
            <label class="checkbox-label">
                <input type="checkbox" id="rememberKey"> Запомнить ключ в этом браузере
            </label>

            <button type="submit" id="generate-btn">Сгенерировать карту</button>
        </form>
        <div id="status" class="status" role="status"></div>
    </section>

    <section class="panel map-panel">
        <div class="map-toolbar">
            <span class="hint">Карту рисует настоящий движок Azgaar. Экспорт (PNG/SVG) — в меню карты (Export).</span>
            <a href="fmg/index.html" target="_blank" rel="noopener" id="fullscreen-link" class="toolbar-link" hidden>Открыть в полном окне ↗</a>
        </div>
        <div id="map-container">
            <iframe id="map-frame" title="Fantasy Map Generator" hidden></iframe>
            <p id="map-placeholder">Здесь появится сгенерированная карта на движке Azgaar.</p>
        </div>
    </section>
</main>

<footer class="app-footer">
    <p>Карта генерируется движком <a href="https://github.com/Azgaar/Fantasy-Map-Generator" target="_blank" rel="noopener">Azgaar's Fantasy Map Generator</a> (MIT, © Azgaar), встроенным в <code>public/fmg/</code>.</p>
</footer>

<script src="assets/js/app.js"></script>
</body>
</html>
