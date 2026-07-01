<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/autoload.php';
require_once __DIR__ . '/../../src/Config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

$input = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($input)) {
    $input = $_POST;
}

$description = trim((string) ($input['description'] ?? ''));
$provider = trim((string) ($input['provider'] ?? ''));
$model = trim((string) ($input['model'] ?? ''));
$apiKey = trim((string) ($input['apiKey'] ?? ''));

if ($description === '') {
    http_response_code(422);
    echo json_encode(['error' => 'Опишите географию мира в текстовом поле.']);
    exit;
}

if (mb_strlen($description) > 4000) {
    http_response_code(422);
    echo json_encode(['error' => 'Описание слишком длинное (максимум 4000 символов).']);
    exit;
}

if (!in_array($provider, LlmClientFactory::PROVIDERS, true)) {
    http_response_code(422);
    echo json_encode(['error' => 'Неизвестный провайдер LLM.']);
    exit;
}

// Fall back to a server-configured key (from .env) if the user did not supply one.
if ($apiKey === '') {
    $envKeyName = 'API_KEY_' . strtoupper($provider);
    $apiKey = (string) (Config::get($envKeyName, ''));
}

if ($apiKey === '') {
    http_response_code(422);
    echo json_encode(['error' => 'Укажите API-ключ для выбранного провайдера.']);
    exit;
}

try {
    $client = LlmClientFactory::create($provider, $apiKey);
    $rawJson = $client->complete(
        MapPromptBuilder::systemPrompt(),
        MapPromptBuilder::userPrompt($description),
        $model
    );
    $spec = MapSpecValidator::parse($rawJson);

    echo json_encode(['spec' => $spec], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(502);
    echo json_encode(['error' => 'Не удалось сгенерировать карту: ' . $e->getMessage()]);
}
