<?php

namespace App\Services;

use App\Models\Field;
use App\Models\FieldWeatherSnapshot;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use UnexpectedValueException;

final class BmkgWeatherService
{
    public const ENDPOINT = 'https://api.bmkg.go.id/publik/prakiraan-cuaca';

    public const SOURCE_URL = 'https://data.bmkg.go.id';

    /**
     * Fetch BMKG 3-hourly weather forecast for the field's ADM4 code and store a snapshot.
     *
     * @return array{snapshot: FieldWeatherSnapshot, relevant_change: bool}
     */
    public function syncForField(Field $field): array
    {
        $adm4 = $field->bmkg_adm4;

        try {
            $response = Http::acceptJson()
                ->connectTimeout(5)
                ->timeout(12)
                ->get(self::ENDPOINT, ['adm4' => $adm4])
                ->throw();
        } catch (ConnectionException|RequestException $e) {
            Log::warning('BMKG Open Data gagal dihubungi.', ['adm4' => $adm4, 'error' => $e->getMessage()]);

            throw new UnexpectedValueException('Layanan BMKG Open Data sedang tidak dapat dihubungi.');
        }

        $payload = $response->json();
        if (! is_array($payload) || ! isset($payload['data'][0]['cuaca']) || ! is_array($payload['data'][0]['cuaca'])) {
            throw new UnexpectedValueException('Format data prakiraan cuaca BMKG tidak dikenali untuk kode wilayah '.$adm4.'.');
        }

        $slots = [];
        foreach ($payload['data'][0]['cuaca'] as $group) {
            if (! is_array($group)) {
                continue;
            }
            foreach ($group as $entry) {
                if (is_array($entry) && isset($entry['local_datetime'])) {
                    $slots[] = $entry;
                }
            }
        }

        if ($slots === []) {
            throw new UnexpectedValueException('Data prakiraan cuaca BMKG kosong untuk wilayah '.$adm4.'.');
        }

        $nowWita = CarbonImmutable::now('Asia/Makassar');
        $currentSlot = $this->pickNearestSlot($slots, $nowWita);
        $upcoming = array_slice($slots, 0, 8);
        $forecastSummary = [];
        foreach ($upcoming as $item) {
            $forecastSummary[] = [
                'local_datetime' => (string) $item['local_datetime'],
                't' => isset($item['t']) && is_numeric($item['t']) ? (float) $item['t'] : null,
                'hu' => isset($item['hu']) && is_numeric($item['hu']) ? (int) $item['hu'] : null,
                'tp' => isset($item['tp']) && is_numeric($item['tp']) ? (float) $item['tp'] : null,
                'tcc' => isset($item['tcc']) && is_numeric($item['tcc']) ? (int) $item['tcc'] : null,
                'ws' => isset($item['ws']) && is_numeric($item['ws']) ? (float) $item['ws'] : null,
                'weather_desc' => isset($item['weather_desc']) ? (string) $item['weather_desc'] : null,
            ];
        }

        $location = $payload['lokasi'] ?? [];
        $locationParts = array_filter([
            is_string($location['desa'] ?? null) ? $location['desa'] : null,
            is_string($location['kecamatan'] ?? null) ? $location['kecamatan'] : null,
            is_string($location['kotkab'] ?? null) ? $location['kotkab'] : null,
        ]);

        $previous = $field->latestWeather()->first();

        return DB::transaction(function () use ($field, $adm4, $locationParts, $currentSlot, $forecastSummary, $previous): array {
            $snapshot = new FieldWeatherSnapshot;
            $snapshot->field_id = $field->id;
            $snapshot->bmkg_adm4 = $adm4;
            $snapshot->location_label = $locationParts !== [] ? implode(', ', $locationParts) : $field->district;
            $snapshot->temperature_c = isset($currentSlot['t']) && is_numeric($currentSlot['t']) ? number_format((float) $currentSlot['t'], 2, '.', '') : null;
            $snapshot->humidity_pct = isset($currentSlot['hu']) && is_numeric($currentSlot['hu']) ? (int) $currentSlot['hu'] : null;
            $snapshot->wind_speed_kmh = isset($currentSlot['ws']) && is_numeric($currentSlot['ws']) ? number_format((float) $currentSlot['ws'], 2, '.', '') : null;
            $snapshot->cloud_cover_pct = isset($currentSlot['tcc']) && is_numeric($currentSlot['tcc']) ? (int) $currentSlot['tcc'] : null;
            $snapshot->precipitation_mm = isset($currentSlot['tp']) && is_numeric($currentSlot['tp']) ? number_format((float) $currentSlot['tp'], 2, '.', '') : null;
            $snapshot->weather_desc = isset($currentSlot['weather_desc']) ? (string) $currentSlot['weather_desc'] : null;
            $snapshot->forecast_summary = $forecastSummary;
            $snapshot->analysis_at = $this->parseDate($currentSlot['analysis_date'] ?? null, 'UTC');
            $snapshot->forecast_for = $this->parseDate($currentSlot['local_datetime'] ?? null, 'Asia/Makassar');
            $snapshot->fetched_at = now();
            $snapshot->source_url = self::SOURCE_URL;
            $snapshot->save();

            $relevantChange = $this->isRelevantWeatherChange($previous, $snapshot);
            if ($relevantChange) {
                $field->recommendation_stale = true;
                $field->recommendation_stale_reason = 'relevant_weather_change';
                $field->save();
            }

            return ['snapshot' => $snapshot, 'relevant_change' => $relevantChange];
        });
    }

    public function isRelevantWeatherChange(?FieldWeatherSnapshot $previous, FieldWeatherSnapshot $current): bool
    {
        if ($previous === null) {
            return false;
        }

        $prevDesc = mb_strtolower((string) $previous->weather_desc);
        $currDesc = mb_strtolower((string) $current->weather_desc);
        $heavyKeywords = ['hujan lebat', 'petir', 'hujan sedang'];
        foreach ($heavyKeywords as $keyword) {
            if (str_contains($currDesc, $keyword) && ! str_contains($prevDesc, $keyword)) {
                return true;
            }
        }

        if ($current->precipitation_mm !== null && (float) $current->precipitation_mm >= 5.0
            && ($previous->precipitation_mm === null || (float) $previous->precipitation_mm < 5.0)) {
            return true;
        }

        if ($previous->temperature_c !== null && $current->temperature_c !== null
            && abs((float) $current->temperature_c - (float) $previous->temperature_c) >= 4.0) {
            return true;
        }

        if ($previous->humidity_pct !== null && $current->humidity_pct !== null
            && abs($current->humidity_pct - $previous->humidity_pct) >= 15) {
            return true;
        }

        return false;
    }

    /**
     * @param  non-empty-list<array<string, mixed>>  $slots
     * @return array<string, mixed>
     */
    private function pickNearestSlot(array $slots, CarbonImmutable $nowWita): array
    {
        $best = $slots[0];
        $bestDiff = PHP_INT_MAX;

        foreach ($slots as $slot) {
            $slotTime = $this->parseDate($slot['local_datetime'] ?? null, 'Asia/Makassar');
            if ($slotTime === null) {
                continue;
            }
            $diff = abs($nowWita->getTimestamp() - $slotTime->getTimestamp());
            if ($diff < $bestDiff) {
                $bestDiff = $diff;
                $best = $slot;
            }
        }

        return $best;
    }

    private function parseDate(mixed $value, string $timezone): ?CarbonImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, $timezone);
        } catch (\Throwable) {
            return null;
        }
    }
}
