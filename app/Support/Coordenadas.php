<?php

namespace App\Support;

class Coordenadas
{
    /**
     * "21.12, -101.65" → [21.12, -101.65]; null si no es una coordenada válida.
     */
    public static function parsear(?string $texto): ?array
    {
        if (! preg_match('/^\s*(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', (string) $texto, $m)) {
            return null;
        }

        [$lat, $lng] = [(float) $m[1], (float) $m[2]];

        return abs($lat) <= 90 && abs($lng) <= 180 ? [$lat, $lng] : null;
    }
}
