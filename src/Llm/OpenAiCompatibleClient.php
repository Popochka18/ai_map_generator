<?php

declare(strict_types=1);

/**
 * Base class for providers exposing an OpenAI-style /chat/completions endpoint
 * (OpenRouter, Qwen/DashScope compatible mode, ...).
 */
abstract class OpenAiCompatibleClient extends AbstractLlmClient
{
    abstract protected function endpoint(): string;

    abstract protected function defaultModel(): string;

    /**
     * @return array<string, string>
     */
    protected function extraHeaders(): array
    {
        return [];
    }

    public function complete(string $systemPrompt, string $userPrompt, string $model): string
    {
        $headers = array_merge(
            ['Authorization' => 'Bearer ' . $this->apiKey],
            $this->extraHeaders()
        );

        $response = $this->postJson(
            $this->endpoint(),
            $headers,
            [
                'model' => $model !== '' ? $model : $this->defaultModel(),
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
                'temperature' => 0.8,
            ]
        );

        $text = $response['choices'][0]['message']['content'] ?? null;

        if (!is_string($text)) {
            throw new RuntimeException('Unexpected response shape from OpenAI-compatible provider.');
        }

        return $this->extractJsonBlock($text);
    }
}
