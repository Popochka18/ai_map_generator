<?php

declare(strict_types=1);

abstract class AbstractLlmClient implements LlmClientInterface
{
    public function __construct(protected readonly string $apiKey)
    {
    }

    /**
     * @param array<string, string> $headers
     */
    protected function postJson(string $url, array $headers, array $body, int $timeout = 90): array
    {
        $ch = curl_init($url);

        $defaultHeaders = ['Content-Type: application/json'];
        foreach ($headers as $name => $value) {
            $defaultHeaders[] = "{$name}: {$value}";
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $defaultHeaders,
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_TIMEOUT => $timeout,
        ]);

        $response = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            throw new RuntimeException("Network error while calling LLM provider: {$error}");
        }

        $decoded = json_decode((string) $response, true);

        if ($status < 200 || $status >= 300) {
            $message = is_array($decoded) ? json_encode($decoded, JSON_UNESCAPED_UNICODE) : (string) $response;
            throw new RuntimeException("LLM provider returned HTTP {$status}: {$message}");
        }

        if (!is_array($decoded)) {
            throw new RuntimeException('LLM provider returned a non-JSON response.');
        }

        return $decoded;
    }

    protected function extractJsonBlock(string $text): string
    {
        $text = trim($text);

        if (str_starts_with($text, '```')) {
            $text = preg_replace('/^```[a-zA-Z]*\s*/', '', $text);
            $text = preg_replace('/```\s*$/', '', $text);
            $text = trim($text);
        }

        $start = strpos($text, '{');
        $end = strrpos($text, '}');

        if ($start === false || $end === false || $end < $start) {
            return $text;
        }

        return substr($text, $start, $end - $start + 1);
    }
}
