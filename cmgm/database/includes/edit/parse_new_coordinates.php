<?php

function parseNewCoordinates($latitude, $longitude): ?array
{
    if (!is_string($latitude) || !is_string($longitude)) return null;

    if (str_contains($latitude, ',')) {
        $parts = explode(',', $latitude, 2);
        [$latitude, $longitude] = $parts;
    }

    $latitude = trim($latitude);
    $longitude = trim($longitude);
    if (!is_numeric($latitude) || !is_numeric($longitude)) return null;

    $lat = (float) $latitude;
    $lng = (float) $longitude;
    if (abs($lat) > 90 || abs($lng) > 180) return null;

    // Match the edit form's coordinate length and use decimal notation for WKT.
    $format = static fn(float $value): string => rtrim(rtrim(substr(sprintf('%.12F', $value), 0, 12), '0'), '.');
    return [$format($lat), $format($lng === -180.0 ? 180.0 : $lng)];
}
