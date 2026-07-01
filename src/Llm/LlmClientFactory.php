<?php

declare(strict_types=1);

final class LlmClientFactory
{
    public const PROVIDERS = ['claude', 'google', 'openrouter', 'qwen', 'huggingface'];

    public static function create(string $provider, string $apiKey): LlmClientInterface
    {
        return match ($provider) {
            'claude' => new ClaudeClient($apiKey),
            'google' => new GoogleAiClient($apiKey),
            'openrouter' => new OpenRouterClient($apiKey),
            'qwen' => new QwenClient($apiKey),
            'huggingface' => new HuggingFaceClient($apiKey),
            default => throw new InvalidArgumentException("Unknown LLM provider: {$provider}"),
        };
    }
}
