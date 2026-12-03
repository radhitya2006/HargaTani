<?php

namespace App\Services;

use App\Models\Field;
use App\Models\FieldObservation;
use App\Support\NdviCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use UnexpectedValueException;

final class Sentinel2Service
{
    public const STAC_SEARCH_ENDPOINT = 'https://earth-search.aws.element84.com/v1/search';

    public const CDSE_TOKEN_ENDPOINT = 'https://identity.dataspace.copernicus.eu/auth/realms/CDSE/protocol/openid-connect/token';

    public const CDSE_STATISTICS_ENDPOINT = 'https://sh.dataspace.copernicus.eu/api/v1/statistics';

    public function __construct(private readonly Sentinel2CogReader $cogReader) {}

    public static function copernicusConfigured(): bool
    {
        return filled(config('services.copernicus.client_id'))
            && filled(config('services.copernicus.client_secret'));
    }

    public static function geeConfigured(): bool
    {
        return filled(config('services.gee.project_id'))
            && (filled(config('services.gee.access_token')) || filled(config('services.gee.service_account_json')));
    }

    /**
     * Synchronize Sentinel-2 data for the field:
     * 1) If Copernicus Statistical API is configured, fetch polygon-mean B04 & B08 and store observations.
     * 2) Otherwise discover real Sentinel-2 L2A scenes via public Earth Search STAC API so the farmer
     *    sees real acquisition dates, cloud cover, and scene IDs (and can record B08/B04 band values).
     *
     * @return array{
     *     provider: string,
     *     synced_count: int,
     *     scenes: list<array{scene_id: string, observed_on: string, observed_at: string, cloud_cover_pct: float|null}>,
     *     message: string
     * }
     */
    public function syncForField(Field $field, int $days = 45): array
    {
        if (self::copernicusConfigured()) {
            return $this->syncViaCopernicus($field, $days);
        }

        $scenes = $this->discoverStacScenes($field, $days);
        $ring = $field->polygon_geojson['coordinates'][0] ?? [];
        $synced = 0;

        foreach (array_slice($scenes, 0, 5) as $scene) {
            if ($scene['red_asset'] === null || $scene['nir_asset'] === null || $ring === []) {
                continue;
            }
            if ($scene['cloud_cover_pct'] !== null && $scene['cloud_cover_pct'] > 65.0) {
                continue;
            }

            $b04 = $this->cogReader->readPolygonMean($scene['red_asset'], $ring, $scene['utm_zone']);
            $b08 = $this->cogReader->readPolygonMean($scene['nir_asset'], $ring, $scene['utm_zone']);
            if ($b04 === null || $b08 === null || ($b04 + $b08) <= 0.0) {
                continue;
            }

            $this->recordObservation($field, [
                'observed_on' => $scene['observed_on'],
                'observed_at' => $scene['observed_at'],
                'scene_id' => $scene['scene_id'],
                'source' => 'stac_cog_sentinel2',
                'b04_red' => $b04,
                'b08_nir' => $b08,
                'cloud_cover_pct' => $scene['cloud_cover_pct'],
            ]);
            $synced++;
        }

        $count = count($scenes);
        $publicScenes = array_map(fn (array $s): array => [
            'scene_id' => $s['scene_id'],
            'observed_on' => $s['observed_on'],
            'observed_at' => $s['observed_at'],
            'cloud_cover_pct' => $s['cloud_cover_pct'],
        ], $scenes);

        return [
            'provider' => 'stac_cog_sentinel2',
            'synced_count' => $synced,
            'scenes' => $publicScenes,
            'message' => match (true) {
                $synced > 0 => "Berhasil mengambil {$synced} data citra Sentinel-2 L2A secara otomatis untuk lahan Anda.",
                $count > 0 => "Ditemukan {$count} jadwal foto Sentinel-2, namun area lahan tertutup awan atau data piksel belum tersedia.",
                default => 'Belum ditemukan foto satelit Sentinel-2 dalam '.$days.' hari terakhir pada lokasi lahan ini.',
            },
        ];
    }

    /**
     * Discover real Sentinel-2 L2A scenes intersecting the field polygon via Element84 Earth Search STAC.
     *
     * @return list<array{
     *     scene_id: string,
     *     observed_on: string,
     *     observed_at: string,
     *     cloud_cover_pct: float|null,
     *     utm_zone: int,
     *     red_asset: array<string, mixed>|null,
     *     nir_asset: array<string, mixed>|null
     * }>
     */
    public function discoverStacScenes(Field $field, int $days = 45, int $limit = 6): array
    {
        $end = CarbonImmutable::now('UTC');
        $start = $end->subDays($days);

        try {
            $response = Http::acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post(self::STAC_SEARCH_ENDPOINT, [
                    'collections' => ['sentinel-2-l2a'],
                    'intersects' => $field->polygon_geojson,
                    'datetime' => $start->toIso8601String().'/'.$end->toIso8601String(),
                    'limit' => $limit,
                ])
                ->throw();
        } catch (ConnectionException|RequestException $e) {
            Log::warning('Sentinel-2 STAC discovery gagal.', ['field_id' => $field->id, 'error' => $e->getMessage()]);

            throw new UnexpectedValueException('Katalog citra Sentinel-2 (STAC) sedang tidak dapat dihubungi.');
        }

        $features = $response->json('features');
        if (! is_array($features)) {
            return [];
        }

        $scenes = [];
        foreach ($features as $feature) {
            if (! is_array($feature) || ! is_string($feature['id'] ?? null)) {
                continue;
            }
            $datetimeRaw = $feature['properties']['datetime'] ?? null;
            if (! is_string($datetimeRaw)) {
                continue;
            }
            try {
                $observedAt = CarbonImmutable::parse($datetimeRaw, 'UTC')->setTimezone('Asia/Makassar');
            } catch (\Throwable) {
                continue;
            }

            $cloud = $feature['properties']['eo:cloud_cover'] ?? null;
            $utmZone = 50;
            $gridCode = $feature['properties']['grid:code'] ?? '';
            if (is_string($gridCode) && preg_match('/MGRS-(\d{2})/', $gridCode, $matches)) {
                $utmZone = (int) $matches[1];
            } elseif (preg_match('/_(\d{2})[A-Z]{3}_/', $feature['id'], $matches)) {
                $utmZone = (int) $matches[1];
            }

            $redAsset = is_array($feature['assets']['red'] ?? null) ? $feature['assets']['red'] : null;
            $nirAsset = is_array($feature['assets']['nir'] ?? null) ? $feature['assets']['nir'] : null;

            $scenes[] = [
                'scene_id' => $feature['id'],
                'observed_on' => $observedAt->toDateString(),
                'observed_at' => $observedAt->toIso8601String(),
                'cloud_cover_pct' => is_numeric($cloud) ? round((float) $cloud, 2) : null,
                'utm_zone' => $utmZone,
                'red_asset' => $redAsset,
                'nir_asset' => $nirAsset,
            ];
        }

        usort($scenes, fn (array $a, array $b): int => strcmp($b['observed_at'], $a['observed_at']));

        return $scenes;
    }

    /**
     * Record a Sentinel-2 observation and deterministically compute NDVI = (B08 - B04) / (B08 + B04).
     *
     * @param  array{
     *     observed_on: string,
     *     observed_at?: string|null,
     *     scene_id?: string|null,
     *     source?: string,
     *     b04_red: float,
     *     b08_nir: float,
     *     cloud_cover_pct?: float|null
     * }  $input
     * @return array{observation: FieldObservation, is_new: bool, significant_change: bool}
     */
    public function recordObservation(Field $field, array $input): array
    {
        $b04 = NdviCalculator::normalizeBandValue((float) $input['b04_red']);
        $b08 = NdviCalculator::normalizeBandValue((float) $input['b08_nir']);
        $ndvi = NdviCalculator::calculate($b08, $b04);

        return DB::transaction(function () use ($field, $input, $b04, $b08, $ndvi): array {
            $observedOn = $input['observed_on'];
            $existing = FieldObservation::query()
                ->where('field_id', $field->id)
                ->where('observed_on', $observedOn)
                ->first();

            $previous = FieldObservation::query()
                ->where('field_id', $field->id)
                ->where('observed_on', '<', $observedOn)
                ->orderByDesc('observed_on')
                ->first();

            $isNew = $existing === null;
            $observation = $existing ?? new FieldObservation;
            $observation->field_id = $field->id;
            $observation->observed_on = CarbonImmutable::parse($observedOn, 'Asia/Makassar');
            $observation->observed_at = isset($input['observed_at'])
                ? CarbonImmutable::parse($input['observed_at'])
                : CarbonImmutable::parse($observedOn, 'Asia/Makassar')->setTime(10, 30);
            $observation->scene_id = filled($input['scene_id'] ?? null) ? trim((string) $input['scene_id']) : null;
            $observation->source = $input['source'] ?? ($observation->scene_id ? 'stac_manual_band' : 'manual_band');
            $observation->b04_red = number_format($b04, 6, '.', '');
            $observation->b08_nir = number_format($b08, 6, '.', '');
            $observation->ndvi = number_format($ndvi, 4, '.', '');
            $observation->cloud_cover_pct = isset($input['cloud_cover_pct'])
                ? number_format((float) $input['cloud_cover_pct'], 2, '.', '')
                : null;
            $observation->fetched_at = now();
            if ($isNew) {
                $observation->created_at = now();
            }
            $observation->save();

            $significantChange = NdviCalculator::isSignificantChange(
                $previous !== null ? (float) $previous->ndvi : null,
                $ndvi,
            );

            $latestDate = $field->observations()->max('observed_on');
            if ($latestDate === null || $observedOn >= $latestDate) {
                if ($significantChange) {
                    $field->recommendation_stale = true;
                    $field->recommendation_stale_reason = 'significant_ndvi_change';
                    $field->save();
                } elseif ($isNew) {
                    $field->recommendation_stale = true;
                    $field->recommendation_stale_reason = 'new_observation';
                    $field->save();
                }
            }

            return [
                'observation' => $observation,
                'is_new' => $isNew,
                'significant_change' => $significantChange,
            ];
        });
    }

    /**
     * @return array{
     *     provider: string,
     *     synced_count: int,
     *     scenes: list<array{scene_id: string, observed_on: string, observed_at: string, cloud_cover_pct: float|null}>,
     *     message: string
     * }
     */
    private function syncViaCopernicus(Field $field, int $days): array
    {
        try {
            $tokenResponse = Http::asForm()
                ->connectTimeout(5)
                ->timeout(12)
                ->post(self::CDSE_TOKEN_ENDPOINT, [
                    'grant_type' => 'client_credentials',
                    'client_id' => config('services.copernicus.client_id'),
                    'client_secret' => config('services.copernicus.client_secret'),
                ])
                ->throw();
            $token = $tokenResponse->json('access_token');
            if (! is_string($token) || $token === '') {
                throw new UnexpectedValueException('Token akses Copernicus Data Space tidak valid.');
            }

            $to = CarbonImmutable::now('UTC');
            $from = $to->subDays($days);

            $evalscript = <<<'JS'
//VERSION=3
function setup() {
  return {
    input: [{ bands: ["B04", "B08", "dataMask"] }],
    output: [
      { id: "bands", bands: 2, sampleType: "FLOAT32" },
      { id: "dataMask", bands: 1 }
    ]
  };
}
function evaluatePixel(sample) {
  return {
    bands: [sample.B04, sample.B08],
    dataMask: [sample.dataMask]
  };
}
JS;

            $statsResponse = Http::withToken($token)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(20)
                ->post(self::CDSE_STATISTICS_ENDPOINT, [
                    'input' => [
                        'bounds' => ['geometry' => $field->polygon_geojson],
                        'data' => [[
                            'type' => 'sentinel-2-l2a',
                            'dataFilter' => [
                                'timeRange' => ['from' => $from->toIso8601String(), 'to' => $to->toIso8601String()],
                                'maxCloudCoverage' => 40,
                            ],
                        ]],
                    ],
                    'aggregation' => [
                        'timeRange' => ['from' => $from->toIso8601String(), 'to' => $to->toIso8601String()],
                        'aggregationInterval' => ['of' => 'P1D'],
                        'evalscript' => $evalscript,
                    ],
                ])
                ->throw();

            $intervals = $statsResponse->json('data');
            $synced = 0;
            $scenes = [];
            if (is_array($intervals)) {
                foreach ($intervals as $entry) {
                    $date = substr((string) ($entry['interval']['from'] ?? ''), 0, 10);
                    $b04 = data_get($entry, 'outputs.bands.bands.B0.stats.mean');
                    $b08 = data_get($entry, 'outputs.bands.bands.B1.stats.mean');
                    $validCount = (int) data_get($entry, 'outputs.bands.bands.B0.stats.sampleCount', 0);
                    $noDataCount = (int) data_get($entry, 'outputs.bands.bands.B0.stats.noDataCount', 0);
                    if ($date === '' || ! is_numeric($b04) || ! is_numeric($b08) || $validCount <= $noDataCount) {
                        continue;
                    }
                    if ((float) $b04 + (float) $b08 <= 0.0) {
                        continue;
                    }

                    $this->recordObservation($field, [
                        'observed_on' => $date,
                        'observed_at' => $entry['interval']['from'] ?? null,
                        'source' => 'cdse_sentinel2',
                        'b04_red' => (float) $b04,
                        'b08_nir' => (float) $b08,
                    ]);
                    $synced++;
                    $scenes[] = [
                        'scene_id' => 'CDSE-S2L2A-'.$date,
                        'observed_on' => $date,
                        'observed_at' => (string) ($entry['interval']['from'] ?? $date),
                        'cloud_cover_pct' => null,
                    ];
                }
            }

            return [
                'provider' => 'cdse_sentinel2',
                'synced_count' => $synced,
                'scenes' => $scenes,
                'message' => $synced > 0
                    ? "Berhasil menyinkronkan {$synced} observasi Sentinel-2 L2A dari Copernicus Data Space."
                    : 'Tidak ada piksel Sentinel-2 bebas awan dalam '.$days.' hari terakhir dari Copernicus Data Space.',
            ];
        } catch (ConnectionException|RequestException $e) {
            Log::warning('Copernicus Statistical API gagal.', ['field_id' => $field->id, 'error' => $e->getMessage()]);

            throw new UnexpectedValueException('Gagal mengambil statistik band Sentinel-2 dari Copernicus Data Space.');
        }
    }
}
