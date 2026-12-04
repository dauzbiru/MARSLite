<?php

namespace App\Services;

class PenjelasanFormulirValues
{
    public static function keyedForLabels(?array $values, array $labels): array
    {
        $values ??= [];
        $keyed = [];

        foreach (array_values($labels) as $index => $label) {
            $keyed[$label] = array_is_list($values)
                ? ($values[$index] ?? '')
                : ($values[$label] ?? '');
        }

        return $keyed;
    }

    public static function orderedForLabels(?array $values, array $labels): array
    {
        return array_values(self::keyedForLabels($values, $labels));
    }
}
