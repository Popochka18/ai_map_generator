<?php

declare(strict_types=1);

interface LlmClientInterface
{
    /**
     * Sends the prompt to the provider and returns the raw text completion.
     *
     * @throws RuntimeException on transport or API errors
     */
    public function complete(string $systemPrompt, string $userPrompt, string $model): string;
}
