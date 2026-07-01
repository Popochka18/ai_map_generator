<?php

declare(strict_types=1);

final class HuggingFaceClient extends OpenAiCompatibleClient
{
    protected function endpoint(): string
    {
        return 'https://router.huggingface.co/v1/chat/completions';
    }

    protected function defaultModel(): string
    {
        return 'meta-llama/Llama-3.3-70B-Instruct';
    }
}
