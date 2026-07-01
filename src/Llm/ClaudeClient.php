<?php

declare(strict_types=1);

final class ClaudeClient extends AbstractLlmClient
{
    public function complete(string $systemPrompt, string $userPrompt, string $model): string
    {
        $response = $this->postJson(
            'https://api.anthropic.com/v1/messages',
            [
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
            ],
            [
                'model' => $model !== '' ? $model : 'claude-sonnet-5',
                'max_tokens' => 4096,
                'system' => $systemPrompt,
                'messages' => [
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ]
        );

        $text = $response['content'][0]['text'] ?? null;

        if (!is_string($text)) {
            throw new RuntimeException('Unexpected Claude API response shape.');
        }

        return $this->extractJsonBlock($text);
    }
}
