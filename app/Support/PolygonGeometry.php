<?php

namespace App\Support;

use InvalidArgumentException;

final class PolygonGeometry
{
    private const EARTH_RADIUS_METERS = 6378137.0;

    /**
     * Validate and normalize a GeoJSON Polygon geometry, then compute centroid and geodesic area.
     *
     * @return array{
     *     geojson: array{type: string, coordinates: list<list<list<float>>>},
     *     centroid_lat: float,
     *     centroid_lng: float,
     *     area_hectares: float
     * }
     */
    public static function parseAndMeasure(mixed $input): array
    {
        $decoded = is_string($input) ? json_decode($input, true) : $input;
        if (! is_array($decoded) || ($decoded['type'] ?? null) !== 'Polygon') {
            throw new InvalidArgumentException('Geometri lahan harus berupa GeoJSON Polygon yang valid.');
        }

        $coordinates = $decoded['coordinates'] ?? null;
        if (! is_array($coordinates) || ! isset($coordinates[0]) || ! is_array($coordinates[0])) {
            throw new InvalidArgumentException('Koordinat polygon lahan tidak ditemukan.');
        }

        $ring = $coordinates[0];
        if (count($ring) < 3) {
            throw new InvalidArgumentException('Polygon lahan minimal memiliki 3 titik sudut.');
        }

        $normalized = [];
        foreach ($ring as $point) {
            if (! is_array($point) || count($point) < 2 || ! is_numeric($point[0]) || ! is_numeric($point[1])) {
                throw new InvalidArgumentException('Titik koordinat polygon harus berupa pasangan [longitude, latitude].');
            }
            $lng = (float) $point[0];
            $lat = (float) $point[1];
            if ($lng < -180.0 || $lng > 180.0 || $lat < -90.0 || $lat > 90.0) {
                throw new InvalidArgumentException('Koordinat polygon berada di luar rentang lintang/bujur yang sah.');
            }
            $normalized[] = [round($lng, 7), round($lat, 7)];
        }

        $first = $normalized[0];
        $last = $normalized[count($normalized) - 1];
        if ($first[0] !== $last[0] || $first[1] !== $last[1]) {
            $normalized[] = $first;
        }

        if (count($normalized) < 4) {
            throw new InvalidArgumentException('Polygon lahan minimal memiliki 3 titik sudut yang berbeda.');
        }

        $uniqueVertices = array_unique(array_map(fn (array $p): string => $p[0].','.$p[1], array_slice($normalized, 0, -1)));
        if (count($uniqueVertices) < 3) {
            throw new InvalidArgumentException('Polygon lahan harus memiliki minimal 3 titik sudut unik.');
        }

        $areaSqMeters = self::sphericalPolygonArea($normalized);
        $areaHectares = round($areaSqMeters / 10_000.0, 4);
        if ($areaHectares <= 0.0) {
            throw new InvalidArgumentException('Luas polygon lahan harus lebih besar dari nol.');
        }

        [$centroidLng, $centroidLat] = self::centroid($normalized);

        return [
            'geojson' => [
                'type' => 'Polygon',
                'coordinates' => [$normalized],
            ],
            'centroid_lat' => round($centroidLat, 7),
            'centroid_lng' => round($centroidLng, 7),
            'area_hectares' => $areaHectares,
        ];
    }

    /**
     * Geodesic polygon area on WGS84 sphere (Chamberlain & Duquette formula) in square meters.
     *
     * @param  non-empty-list<list<float>>  $ring
     */
    private static function sphericalPolygonArea(array $ring): float
    {
        $count = count($ring);
        if ($count < 4) {
            return 0.0;
        }

        $sum = 0.0;
        for ($i = 0; $i < $count - 1; $i++) {
            $p1 = $ring[$i];
            $p2 = $ring[$i + 1];
            $lambda1 = deg2rad($p1[0]);
            $phi1 = deg2rad($p1[1]);
            $lambda2 = deg2rad($p2[0]);
            $phi2 = deg2rad($p2[1]);

            $sum += ($lambda2 - $lambda1) * (2.0 + sin($phi1) + sin($phi2));
        }

        return abs($sum * self::EARTH_RADIUS_METERS * self::EARTH_RADIUS_METERS / 2.0);
    }

    /**
     * @param  non-empty-list<list<float>>  $ring
     * @return array{0: float, 1: float}
     */
    private static function centroid(array $ring): array
    {
        $vertices = array_slice($ring, 0, -1);
        $count = count($vertices);
        $sumLng = 0.0;
        $sumLat = 0.0;
        foreach ($vertices as [$lng, $lat]) {
            $sumLng += $lng;
            $sumLat += $lat;
        }

        return [$sumLng / $count, $sumLat / $count];
    }
}
