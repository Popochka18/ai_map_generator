<?php

declare(strict_types=1);

/**
 * Builds the prompts that turn a free-form world description into a "map spec"
 * for Azgaar's Fantasy Map Generator: a heightmap template written in FMG's
 * native DSL plus a few generation options. The real FMG engine (vendored in
 * public/fmg) then renders the actual map from that spec.
 */
final class MapPromptBuilder
{
    public static function systemPrompt(): string
    {
        return <<<PROMPT
You are a cartography engine that configures Azgaar's Fantasy Map Generator (FMG).
You do NOT draw the map yourself. Instead you translate a free-form description of a
world's geography into FMG's native inputs, and FMG generates the real map from them.

Return exactly ONE JSON object (no markdown fences, no commentary) with this shape:

{
  "name": string,            // the world/map name
  "seed": string,            // optional numeric seed as a string, e.g. "1234567"; omit or "" for random
  "template": string,        // a heightmap template in FMG DSL (see below), lines separated by \\n
  "options": {
    "states":   integer,     // number of sovereign states/kingdoms (1-40)
    "cultures":  integer,    // number of cultures (1-30)
    "religions": integer,    // number of religions (0-20)
    "provinces": integer     // provinces ratio 0-100 (optional, default 20)
  }
}

## Heightmap template DSL

The template is a list of lines. Each line is: <Tool> <arg2> <arg3> <arg4>.
Numeric ranges are written "min-max" and are PERCENTAGES of the map (0-100).
A single number (e.g. "3") is also allowed where a range is expected.

Tools (use ONLY these):
- Hill <count> <height> <rangeX> <rangeY>      add rounded elevations (land). height 0-100.
- Pit <count> <height> <rangeX> <rangeY>       carve depressions/basins.
- Range <count> <height> <rangeX> <rangeY>     add mountain ranges/ridges.
- Trough <count> <height> <rangeX> <rangeY>    carve valleys/rift lines.
- Strait <width> <vertical|horizontal>         cut a sea strait across the map.
- Add <amount> <all|land|min-max>              raise/lower height in a band (amount may be negative).
- Multiply <factor> <all|land|min-max>         scale height in a band.
- Smooth <factor>                              smooth the terrain (factor ~1-3).
- Mask <power>                                 fade toward edges (positive) or center (negative).
- Invert <probability> <x|y|both>              chance 0-1 to mirror the map on an axis.

Example (a large island with a central mountain range):
Hill 1 90-100 65-75 47-53
Add 7 all
Hill 5-6 20-30 25-55 45-55
Range 1 40-50 45-55 45-55
Multiply 0.8 land
Smooth 2
Mask 3

## Guidance
- Compose a template that reflects the description: number and placement of continents/islands,
  mountain ranges, deserts (low height + Mask), archipelagos (many small Hills + Troughs), etc.
- You may adapt one of FMG's built-in templates as a starting point:
  Volcano, High Island, Low Island, Continents, Archipelago, Atoll, Mediterranean,
  Peninsula, Pangea, Isthmus, Shattered, Taklamakan, Old World, Fractious.
- Land needs height >= 20 after the template runs; make sure enough Hills/Ranges create real land.
- Choose "states"/"cultures"/"religions" to match the described political complexity
  (a single kingdom -> states:1; a rich world of many realms -> states:15-25).
- Output MUST be valid JSON and nothing else.
PROMPT;
    }

    public static function userPrompt(string $description): string
    {
        $description = trim($description);

        return "World description:\n{$description}\n\nProduce the map spec JSON now.";
    }
}
