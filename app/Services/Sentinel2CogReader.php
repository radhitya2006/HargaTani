<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

final class Sentinel2CogReader
{
    private const HEADER_RANGE_BYTES = 32767;

    /**
     * Extract polygon-mean surface reflectance from a Sentinel-2 L2A Cloud-Optimized GeoTIFF asset.
     *
     * @param  array<string, mixed>  $asset
     * @param  list<list<float>>  $ring  Closed GeoJSON outer ring [[lng, lat], ...]
     */
    public function readPolygonMean(array $asset, array $ring, int $utmZone): ?float
    {
        $url = $asset['href'] ?? null;
        $transform = $asset['proj:transform'] ?? null;
        if (! is_string($url) || $url === '' || ! is_array($transform) || count($transform) < 6) {
            return null;
        }

        $scale = is_numeric($asset['raster:bands'][0]['scale'] ?? null) ? (float) $asset['raster:bands'][0]['scale'] : 0.0001;
        $offset = is_numeric($asset['raster:bands'][0]['offset'] ?? null) ? (float) $asset['raster:bands'][0]['offset'] : 0.0;
        $nodata = is_numeric($asset['raster:bands'][0]['nodata'] ?? null) ? (int) $asset['raster:bands'][0]['nodata'] : 0;

        $head = $this->fetchRange($url, 0, self::HEADER_RANGE_BYTES);
        if ($head === null || strlen($head) < 16) {
            return null;
        }

        $header = unpack('vorder/vmagic/Vifd', substr($head, 0, 8));
        if (! is_array($header) || $header['order'] !== 0x4949 || $header['magic'] !== 42) {
            return null;
        }

        $ifdOffset = $header['ifd'];
        if ($ifdOffset + 2 > strlen($head)) {
            return null;
        }
        $entryCount = unpack('v', substr($head, $ifdOffset, 2))[1] ?? 0;
        if ($ifdOffset + 2 + $entryCount * 12 > strlen($head)) {
            return null;
        }

        $tags = [];
        for ($i = 0; $i < $entryCount; $i++) {
            $entry = unpack('vtag/vtype/Vcount/Vval', substr($head, $ifdOffset + 2 + $i * 12, 12));
            if (is_array($entry)) {
                $tags[$entry['tag']] = $entry;
            }
        }

        $width = $tags[256]['val'] ?? 0;
        $height = $tags[257]['val'] ?? 0;
        $bits = $tags[258]['val'] ?? 0;
        $compression = $tags[259]['val'] ?? 1;
        $predictor = $tags[317]['val'] ?? 1;
        $tileW = $tags[322]['val'] ?? 0;
        $tileH = $tags[323]['val'] ?? 0;
        $tileOffsetsTag = $tags[324] ?? null;
        $tileCountsTag = $tags[325] ?? null;

        if ($width <= 0 || $height <= 0 || $bits !== 16 || $tileW <= 0 || $tileH <= 0
            || ! in_array($compression, [1, 8], true)
            || $tileOffsetsTag === null || $tileCountsTag === null) {
            return null;
        }

        $tileCount = (int) ($tileOffsetsTag['count'] ?? 0);
        $offsets = $this->readUint32Array($head, (int) ($tileOffsetsTag['val'] ?? 0), $tileCount);
        $counts = $this->readUint32Array($head, (int) ($tileCountsTag['val'] ?? 0), $tileCount);
        if ($offsets === null || $counts === null) {
            return null;
        }

        $samplePixels = $this->samplePixelsInPolygon($ring, $utmZone, $transform, $width, $height);
        if ($samplePixels === []) {
            return null;
        }

        $tilesAcross = (int) ceil($width / $tileW);
        $tileCache = [];
        $sum = 0.0;
        $valid = 0;

        foreach ($samplePixels as [$col, $row]) {
            $tx = intdiv($col, $tileW);
            $ty = intdiv($row, $tileH);
            $idx = $ty * $tilesAcross + $tx;

            if (! array_key_exists($idx, $tileCache)) {
                $tOffset = $offsets[$idx] ?? 0;
                $tLength = $counts[$idx] ?? 0;
                if ($tOffset <= 0 || $tLength <= 0 || count($tileCache) >= 4) {
                    $tileCache[$idx] = null;
                } else {
                    $tileCache[$idx] = $this->decodeTile($url, $tOffset, $tLength, $tileW, $tileH, $compression, $predictor);
                }
            }

            $pixels = $tileCache[$idx];
            if ($pixels === null) {
                continue;
            }

            $localX = $col % $tileW;
            $localY = $row % $tileH;
            $dn = $pixels[$localY * $tileW + $localX] ?? $nodata;
            if ($dn !== $nodata && $dn > 0) {
                $reflectance = max(0.0, min(1.0, $dn * $scale + $offset));
                $sum += $reflectance;
                $valid++;
            }
        }

        return $valid > 0 ? round($sum / $valid, 6) : null;
    }

    /**
     * @param  list<list<float>>  $ring
     * @param  array<int, float|int>  $transform
     * @return list<array{0: int, 1: int}>
     */
    private function samplePixelsInPolygon(array $ring, int $utmZone, array $transform, int $width, int $height): array
    {
        $scaleX = (float) $transform[0];
        $originX = (float) $transform[2];
        $scaleY = (float) $transform[4];
        $originY = (float) $transform[5];
        if ($scaleX == 0.0 || $scaleY == 0.0 || $ring === []) {
            return [];
        }

        $pixelPolygon = [];
        $cols = [];
        $rows = [];
        foreach ($ring as [$lng, $lat]) {
            [$easting, $northing] = $this->latLngToUtm((float) $lat, (float) $lng, $utmZone);
            $col = ($easting - $originX) / $scaleX;
            $row = ($northing - $originY) / $scaleY;
            $pixelPolygon[] = [$col, $row];
            $cols[] = $col;
            $rows[] = $row;
        }

        $minCol = max(0, (int) floor(min($cols)));
        $maxCol = min($width - 1, (int) ceil(max($cols)));
        $minRow = max(0, (int) floor(min($rows)));
        $maxRow = min($height - 1, (int) ceil(max($rows)));

        if ($minCol > $maxCol || $minRow > $maxRow) {
            return [];
        }

        $stepCol = max(1, (int) ceil(($maxCol - $minCol + 1) / 20));
        $stepRow = max(1, (int) ceil(($maxRow - $minRow + 1) / 20));

        $points = [];
        for ($r = $minRow; $r <= $maxRow; $r += $stepRow) {
            for ($c = $minCol; $c <= $maxCol; $c += $stepCol) {
                if ($this->pointInPolygon($c + 0.5, $r + 0.5, $pixelPolygon)) {
                    $points[] = [$c, $r];
                }
            }
        }

        if ($points === []) {
            $centerCol = max(0, min($width - 1, (int) round(array_sum($cols) / count($cols))));
            $centerRow = max(0, min($height - 1, (int) round(array_sum($rows) / count($rows))));
            $points[] = [$centerCol, $centerRow];
        }

        return $points;
    }

    /** @param list<array{0: float, 1: float}> $polygon */
    private function pointInPolygon(float $x, float $y, array $polygon): bool
    {
        $inside = false;
        $count = count($polygon);
        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            [$xi, $yi] = $polygon[$i];
            [$xj, $yj] = $polygon[$j];
            $intersect = (($yi > $y) !== ($yj > $y))
                && ($x < ($xj - $xi) * ($y - $yi) / (($yj - $yi) ?: 1e-12) + $xi);
            if ($intersect) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    /** @return array{0: float, 1: float} */
    private function latLngToUtm(float $lat, float $lng, int $zone): array
    {
        $a = 6378137.0;
        $f = 1.0 / 298.257223563;
        $e2 = 2.0 * $f - $f * $f;
        $ep2 = $e2 / (1.0 - $e2);
        $k0 = 0.9996;

        $latRad = deg2rad($lat);
        $lngRad = deg2rad($lng);
        $lon0 = deg2rad(($zone - 1) * 6 - 180 + 3);

        $sinLat = sin($latRad);
        $cosLat = cos($latRad);
        $tanLat = tan($latRad);

        $n = $a / sqrt(1.0 - $e2 * $sinLat * $sinLat);
        $t = $tanLat * $tanLat;
        $c = $ep2 * $cosLat * $cosLat;
        $aCoeff = $cosLat * ($lngRad - $lon0);

        $m = $a * (
            (1.0 - $e2 / 4.0 - 3.0 * ($e2 ** 2) / 64.0 - 5.0 * ($e2 ** 3) / 256.0) * $latRad
            - (3.0 * $e2 / 8.0 + 3.0 * ($e2 ** 2) / 32.0 + 45.0 * ($e2 ** 3) / 1024.0) * sin(2.0 * $latRad)
            + (15.0 * ($e2 ** 2) / 256.0 + 45.0 * ($e2 ** 3) / 1024.0) * sin(4.0 * $latRad)
            - (35.0 * ($e2 ** 3) / 3072.0) * sin(6.0 * $latRad)
        );

        $easting = $k0 * $n * (
            $aCoeff
            + (1.0 - $t + $c) * ($aCoeff ** 3) / 6.0
            + (5.0 - 18.0 * $t + $t * $t + 72.0 * $c - 58.0 * $ep2) * ($aCoeff ** 5) / 120.0
        ) + 500000.0;

        $northing = $k0 * (
            $m + $n * $tanLat * (
                ($aCoeff ** 2) / 2.0
                + (5.0 - $t + 9.0 * $c + 4.0 * $c * $c) * ($aCoeff ** 4) / 24.0
                + (61.0 - 58.0 * $t + $t * $t + 600.0 * $c - 330.0 * $ep2) * ($aCoeff ** 6) / 720.0
            )
        );

        if ($lat < 0.0) {
            $northing += 10000000.0;
        }

        return [$easting, $northing];
    }

    /** @return list<int>|null */
    private function readUint32Array(string $head, int $valOrOffset, int $count): ?array
    {
        if ($count <= 0) {
            return null;
        }
        if ($count === 1) {
            return [$valOrOffset];
        }

        $bytesNeeded = $count * 4;
        if ($valOrOffset + $bytesNeeded > strlen($head)) {
            return null;
        }

        $values = unpack('V'.$count, substr($head, $valOrOffset, $bytesNeeded));

        return is_array($values) ? array_values(array_map('intval', $values)) : null;
    }

    /** @return list<int>|null */
    private function decodeTile(
        string $url,
        int $offset,
        int $length,
        int $tileW,
        int $tileH,
        int $compression,
        int $predictor,
    ): ?array {
        $compressed = $this->fetchRange($url, $offset, $offset + $length - 1);
        if ($compressed === null) {
            return null;
        }

        $raw = $compression === 8 ? @gzuncompress($compressed) : $compressed;
        if (! is_string($raw) || strlen($raw) < $tileW * $tileH * 2) {
            return null;
        }

        $unpacked = unpack('v*', substr($raw, 0, $tileW * $tileH * 2));
        if (! is_array($unpacked)) {
            return null;
        }

        $pixels = array_values(array_map('intval', $unpacked));
        if ($predictor === 2) {
            for ($ry = 0; $ry < $tileH; $ry++) {
                $base = $ry * $tileW;
                for ($rx = 1; $rx < $tileW; $rx++) {
                    $pixels[$base + $rx] = ($pixels[$base + $rx] + $pixels[$base + $rx - 1]) & 0xFFFF;
                }
            }
        }

        return array_values($pixels);
    }

    private function fetchRange(string $url, int $start, int $end): ?string
    {
        $response = Http::withHeaders(['Range' => "bytes={$start}-{$end}"])
            ->connectTimeout(5)
            ->timeout(15)
            ->get($url);

        return $response->successful() ? $response->body() : null;
    }
}
