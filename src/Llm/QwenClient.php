<?php

declare(strict_types=1);

final class QwenClient extends OpenAiCompatibleClient
{
    protected function endpoint(): string
    {
        return 'https://dashscope.aliyuncs.com/compatible-mode/v1/chat/completions';
    }

    protected function defaultModel(): string
    {
        return 'qwen-plus';
    }
}
