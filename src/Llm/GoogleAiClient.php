<?php

declare(strict_types=1);

final class GoogleAiClient extends AbstractLlmClient
{
    public function complete(string $systemPrompt, string $userPrompt, string $model): string
    {
        $model = $model !== '' ? $model : 'gemini-2.0-flash';
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($this->apiKey);

        $response = $this->postJson(
            $url,
            [],
            [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => [
                    ['role' => 'user', 'parts' => [['text' => $userPrompt]]],
                ],
                'generationConfig' => [
                    'temperature' => 0.8,
                    'responseMimeType' => 'application/json',
                ],
            ]
        );

        $text = $response['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (!is_string($text)) {
            throw new RuntimeException('Unexpected Google AI response shape.');
        }

        return $this->extractJsonBlock($text);
    }
}
