<?php

namespace App\Support;

use App\Models\Field;
use App\Models\FieldObservation;
use Carbon\CarbonImmutable;

final class FieldMonitoringContext
{
    /**
     * Build a deterministic, structured monitoring context for Gemini interpretation.
     *
     * @return array<string, mixed>
     */
    public static function build(Field $field): array
    {
        $today = CarbonImmutable::today('Asia/Makassar');
        $observations = $field->observations()
            ->orderByDesc('observed_on')
            ->limit(6)
            ->get()
            ->values();

        /** @var FieldObservation|null $latest */
        $latest = $observations->get(0);
        /** @var FieldObservation|null $previous */
        $previous = $observations->get(1);

        $latestNdvi = $latest !== null ? (float) $latest->ndvi : null;
        $previousNdvi = $previous !== null ? (float) $previous->ndvi : null;
        $delta = ($latestNdvi !== null && $previousNdvi !== null)
            ? round($latestNdvi - $previousNdvi, 4)
            : null;

        $trendDirection = match (true) {
            $delta === null => 'belum_cukup_data',
            $delta >= 0.03 => 'meningkat',
            $delta <= -0.03 => 'menurun',
            default => 'stabil',
        };

        $freshness = NdviCalculator::freshness($latest?->observed_on, $today);
        $classification = $latestNdvi !== null ? NdviCalculator::classify($latestNdvi) : null;

        $weather = $field->latestWeather()->first();

        return [
            'today_wita' => $today->toDateString(),
            'field' => [
                'id' => $field->id,
                'name' => $field->name,
                'district' => $field->district,
                'area_hectares' => (float) $field->area_hectares,
                'centroid_lat' => (float) $field->centroid_lat,
                'centroid_lng' => (float) $field->centroid_lng,
                'crop_type' => $field->crop_type,
                'crop_name' => $field->cropLabel(),
                'typical_cycle_days' => FieldCrops::typicalCycleDays($field->crop_type),
                'planted_on' => $field->planted_on->toDateString(),
                'crop_age_days' => $field->ageDays($today),
                'notes' => $field->notes,
            ],
            'ndvi' => [
                'is_realtime' => false,
                'observation_count' => $field->observations()->count(),
                'freshness' => $freshness,
                'latest' => $latest === null ? null : [
                    'observed_on' => $latest->observed_on->toDateString(),
                    'ndvi' => $latestNdvi,
                    'b04_red' => (float) $latest->b04_red,
                    'b08_nir' => (float) $latest->b08_nir,
                    'classification' => $classification,
                    'cloud_cover_pct' => $latest->cloud_cover_pct !== null ? (float) $latest->cloud_cover_pct : null,
                    'source' => $latest->sourceLabel(),
                ],
                'previous' => $previous === null ? null : [
                    'observed_on' => $previous->observed_on->toDateString(),
                    'ndvi' => $previousNdvi,
                ],
                'delta' => $delta,
                'trend_direction' => $trendDirection,
                'recent_series' => $observations->reverse()->values()->map(fn (FieldObservation $obs): array => [
                    'observed_on' => $obs->observed_on->toDateString(),
                    'ndvi' => (float) $obs->ndvi,
                    'cloud_cover_pct' => $obs->cloud_cover_pct !== null ? (float) $obs->cloud_cover_pct : null,
                ])->all(),
            ],
            'weather' => $weather === null ? [
                'available' => false,
            ] : [
                'available' => true,
                'source' => 'BMKG Open Data',
                'location_label' => $weather->location_label,
                'fetched_at' => $weather->fetched_at->setTimezone('Asia/Makassar')->toIso8601String(),
                'temperature_c' => $weather->temperature_c !== null ? (float) $weather->temperature_c : null,
                'humidity_pct' => $weather->humidity_pct,
                'wind_speed_kmh' => $weather->wind_speed_kmh !== null ? (float) $weather->wind_speed_kmh : null,
                'cloud_cover_pct' => $weather->cloud_cover_pct,
                'precipitation_mm' => $weather->precipitation_mm !== null ? (float) $weather->precipitation_mm : null,
                'weather_desc' => $weather->weather_desc,
                'forecast_next_24h' => array_slice($weather->forecast_summary ?? [], 0, 4),
            ],
            'field_journal' => $field->journalEntries()->latest('occurred_on')->latest('id')->limit(5)->get()
                ->map(fn ($entry): array => ['date' => $entry->occurred_on->toDateString(), 'category' => $entry->category, 'farmer_report' => $entry->notes])->all(),
        ];
    }
}
