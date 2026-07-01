<?php

declare(strict_types=1);

final class OpenRouterClient extends OpenAiCompatibleClient
{
    protected function endpoint(): string
    {
        return 'https://openrouter.ai/api/v1/chat/completions';
    }

    protected function defaultModel(): string
    {
        return 'openrouter/auto';
    }

    protected function extraHeaders(): array
    {
        return [
            'HTTP-Referer' => 'https://github.com/popochka18/ai_map_generator',
            'X-Title' => 'AI Fantasy Map Generator',
        ];
    }
}
