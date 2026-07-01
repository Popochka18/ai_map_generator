<?php

declare(strict_types=1);

final class MapDataValidator
{
    /**
     * Parses and sanity-checks the raw JSON text returned by an LLM.
     *
     * @throws RuntimeException when the payload cannot be trusted as map data
     */
    public static function parse(string $rawJson): array
    {
        $data = json_decode($rawJson, true);

        if (!is_array($data)) {
            throw new RuntimeException('Model response was not valid JSON.');
        }

        $data['title'] = is_string($data['title'] ?? null) ? $data['title'] : 'Untitled World';
        $data['width'] = self::toFiniteFloat($data['width'] ?? 1000, 1000);
        $data['height'] = self::toFiniteFloat($data['height'] ?? 700, 700);

        $data['landmasses'] = self::sanitizePolygonList($data['landmasses'] ?? [], true);
        $data['mountains'] = self::sanitizePolygonList($data['mountains'] ?? [], false);
        $data['rivers'] = self::sanitizePolygonList($data['rivers'] ?? [], false);
        $data['forests'] = self::sanitizePolygonList($data['forests'] ?? [], true);
        $data['states'] = self::sanitizePolygonList($data['states'] ?? [], true);

        $data['cities'] = self::sanitizeCities($data['cities'] ?? []);
        $data['labels'] = self::sanitizeLabels($data['labels'] ?? []);

        if (count($data['landmasses']) === 0) {
            throw new RuntimeException('Model response did not contain any landmasses.');
        }

        return $data;
    }

    private static function sanitizePolygonList(mixed $list, bool $closed): array
    {
        if (!is_array($list)) {
            return [];
        }

        $out = [];
        foreach ($list as $item) {
            if (!is_array($item) || !isset($item['points']) || !is_array($item['points'])) {
                continue;
            }

            $points = self::sanitizePoints($item['points']);
            $minPoints = $closed ? 3 : 2;

            if (count($points) < $minPoints) {
                continue;
            }

            $out[] = [
                'name' => is_string($item['name'] ?? null) ? $item['name'] : '',
                'biome' => is_string($item['biome'] ?? null) ? $item['biome'] : 'plains',
                'color' => is_string($item['color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $item['color'])
                    ? $item['color']
                    : null,
                'points' => $points,
            ];
        }

        return $out;
    }

    private static function sanitizePoints(array $points): array
    {
        $out = [];
        foreach ($points as $point) {
            if (!is_array($point) || count($point) < 2) {
                continue;
            }
            $x = self::toFiniteFloat($point[0] ?? null, null);
            $y = self::toFiniteFloat($point[1] ?? null, null);
            if ($x === null || $y === null) {
                continue;
            }
            $out[] = [max(0, min(1000, $x)), max(0, min(700, $y))];
        }

        return $out;
    }

    private static function sanitizeCities(mixed $list): array
    {
        if (!is_array($list)) {
            return [];
        }

        $allowedTypes = ['capital', 'town', 'village'];
        $out = [];

        foreach ($list as $item) {
            if (!is_array($item)) {
                continue;
            }
            $x = self::toFiniteFloat($item['x'] ?? null, null);
            $y = self::toFiniteFloat($item['y'] ?? null, null);
            if ($x === null || $y === null) {
                continue;
            }
            $type = is_string($item['type'] ?? null) ? strtolower($item['type']) : 'town';

            $out[] = [
                'name' => is_string($item['name'] ?? null) && $item['name'] !== '' ? $item['name'] : 'Unnamed',
                'x' => max(0, min(1000, $x)),
                'y' => max(0, min(700, $y)),
                'type' => in_array($type, $allowedTypes, true) ? $type : 'town',
            ];
        }

        return $out;
    }

    private static function sanitizeLabels(mixed $list): array
    {
        if (!is_array($list)) {
            return [];
        }

        $out = [];
        foreach ($list as $item) {
            if (!is_array($item) || !is_string($item['text'] ?? null)) {
                continue;
            }
            $x = self::toFiniteFloat($item['x'] ?? null, null);
            $y = self::toFiniteFloat($item['y'] ?? null, null);
            if ($x === null || $y === null) {
                continue;
            }

            $out[] = [
                'text' => $item['text'],
                'x' => max(0, min(1000, $x)),
                'y' => max(0, min(700, $y)),
                'size' => self::toFiniteFloat($item['size'] ?? 14, 14),
            ];
        }

        return $out;
    }

    private static function toFiniteFloat(mixed $value, ?float $default): ?float
    {
        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) ? (float) $value : $default;
        }
        if (is_string($value) && is_numeric($value)) {
            return (float) $value;
        }

        return $default;
    }
}
