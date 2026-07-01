<?php

declare(strict_types=1);

final class MapPromptBuilder
{
    public static function systemPrompt(): string
    {
        return <<<PROMPT
You are a cartography engine for a fantasy map generator inspired by Azgaar's Fantasy Map Generator.
Given a free-form description of a fictional (or real) world's geography, you output ONE JSON object
(no markdown fences, no commentary) strictly following this schema:

{
  "title": string,                         // map title / world name
  "width": 1000,
  "height": 700,
  "landmasses": [
    {
      "name": string,
      "biome": "plains" | "forest" | "jungle" | "desert" | "tundra" | "snow" | "swamp" | "hills" | "savanna",
      "points": [[x, y], ...]              // closed polygon, >=6 points, 0<=x<=1000, 0<=y<=700
    }
  ],
  "mountains": [
    { "name": string, "points": [[x, y], ...] }   // polyline ridge, >=2 points
  ],
  "rivers": [
    { "name": string, "points": [[x, y], ...] }   // polyline from source to sea/lake, >=2 points
  ],
  "forests": [
    { "points": [[x, y], ...] }             // optional small closed polygon patches
  ],
  "states": [
    { "name": string, "color": "#rrggbb", "points": [[x, y], ...] } // closed polygon, political border
  ],
  "cities": [
    { "name": string, "x": number, "y": number, "type": "capital" | "town" | "village" }
  ],
  "labels": [
    { "text": string, "x": number, "y": number, "size": number } // e.g. sea/ocean/region names
  ]
}

Rules:
- Coordinates live on a 1000x700 canvas; keep all shapes inside bounds.
- Create between 1 and 6 landmasses depending on the description.
- Reflect the description as closely as possible: continents/islands count and shape, mountain ranges,
  rivers, deserts/forests/climate, number and names of kingdoms/cities, coastline style.
- Invent plausible fantasy (or realistic, if requested) names when the user does not supply them.
- Make polygons irregular and natural-looking (not simple rectangles), using enough points to feel organic.
- Rivers should start near mountains/hills and flow to the coast or a lake.
- Output MUST be valid JSON and nothing else.
PROMPT;
    }

    public static function userPrompt(string $description): string
    {
        $description = trim($description);

        return "World description:\n{$description}\n\nGenerate the map JSON now.";
    }
}
