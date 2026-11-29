<?php

declare(strict_types=1);

/**
 * Parses and hardens the JSON "map spec" returned by an LLM before it is handed
 * to the vendored FMG engine. In particular the heightmap template is rebuilt
 * line-by-line from a strict whitelist so that only genuine FMG DSL commands can
 * reach the generator (no arbitrary text/script injection through the template).
 */
final class MapSpecValidator
{
    /** Tools understood by FMG's heightmap-generator addStep() and their arity (args after the tool). */
    private const TOOLS = [
        'Hill' => 4,
        'Pit' => 4,
        'Range' => 4,
        'Trough' => 4,
        'Strait' => 2,
        'Add' => 2,
        'Multiply' => 2,
        'Smooth' => 1,
        'Mask' => 1,
        'Invert' => 2,
    ];

    /**
     * @throws RuntimeException when the payload cannot be trusted as a map spec
     * @return array{name:string, seed:string, template:string, options:array<string,int>}
     */
    public static function parse(string $rawJson): array
    {
        $data = json_decode($rawJson, true);
        if (!is_array($data)) {
            throw new RuntimeException('Model response was not valid JSON.');
        }

        $template = self::sanitizeTemplate($data['template'] ?? '');
        if ($template === '') {
            throw new RuntimeException('Model did not return a usable heightmap template.');
        }

        $options = is_array($data['options'] ?? null) ? $data['options'] : [];

        return [
            'name' => self::sanitizeName($data['name'] ?? ''),
            'seed' => self::sanitizeSeed($data['seed'] ?? ''),
            'template' => $template,
            'options' => [
                'states' => self::clampInt($options['states'] ?? 12, 1, 40, 12),
                'cultures' => self::clampInt($options['cultures'] ?? 11, 1, 30, 11),
                'religions' => self::clampInt($options['religions'] ?? 5, 0, 20, 5),
                'provinces' => self::clampInt($options['provinces'] ?? 20, 0, 100, 20),
            ],
        ];
    }

    /**
     * Rebuild the template keeping only valid DSL lines. Each retained line is
     * "<Tool> <arg> ...", where every argument matches an allowed token form.
     */
    private static function sanitizeTemplate(mixed $template): string
    {
        if (!is_string($template) || trim($template) === '') {
            return '';
        }

        $lines = preg_split('/\r\n|\r|\n/', $template) ?: [];
        $clean = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $parts = preg_split('/\s+/', $line) ?: [];
            $tool = $parts[0] ?? '';
            if (!isset(self::TOOLS[$tool])) {
                continue; // unknown tool -> drop the line
            }

            $args = array_slice($parts, 1);
            $ok = true;
            foreach ($args as $arg) {
                if (!self::isValidArg($arg)) {
                    $ok = false;
                    break;
                }
            }
            if (!$ok || count($args) === 0) {
                continue;
            }

            // Keep at most the number of args the tool consumes.
            $args = array_slice($args, 0, self::TOOLS[$tool]);
            $clean[] = $tool . ' ' . implode(' ', $args);
        }

        return implode("\n", $clean);
    }

    /**
     * Allowed argument tokens: numeric ranges ("30-60"), signed decimals ("-2", "0.8"),
     * and the DSL keywords used by Add/Multiply/Strait/Invert.
     */
    private static function isValidArg(string $arg): bool
    {
        static $keywords = ['all', 'land', 'vertical', 'horizontal', 'x', 'y', 'both', 'xy'];

        if (in_array($arg, $keywords, true)) {
            return true;
        }
        // range like "30-60" or "5-10"
        if (preg_match('/^\d{1,3}-\d{1,3}$/', $arg)) {
            return true;
        }
        // single signed decimal like "3", "-2", "0.8", "1.5"
        if (preg_match('/^-?\d+(\.\d+)?$/', $arg)) {
            return true;
        }

        return false;
    }

    private static function sanitizeName(mixed $name): string
    {
        $name = is_string($name) ? trim($name) : '';
        if ($name === '') {
            return 'Unnamed World';
        }
        // Strip control characters; cap length.
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';

        return mb_substr($name, 0, 60);
    }

    private static function sanitizeSeed(mixed $seed): string
    {
        if (is_int($seed)) {
            $seed = (string) $seed;
        }
        if (!is_string($seed)) {
            return '';
        }
        $seed = preg_replace('/\D/', '', $seed) ?? '';

        return mb_substr($seed, 0, 13);
    }

    private static function clampInt(mixed $value, int $min, int $max, int $default): int
    {
        if (is_string($value) && is_numeric($value)) {
            $value = (int) $value;
        }
        if (!is_int($value) && !is_float($value)) {
            return $default;
        }
        $value = (int) $value;

        return max($min, min($max, $value));
    }
}
