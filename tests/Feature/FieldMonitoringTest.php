<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Field;
use App\Models\FieldObservation;
use App\Models\FieldRecommendation;
use App\Models\User;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class FieldMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private string $samplePolygon = '{"type":"Polygon","coordinates":[[[115.12,-8.54],[115.122,-8.54],[115.122,-8.538],[115.12,-8.538],[115.12,-8.54]]]}';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-test']);
        Http::preventStrayRequests();
        $this->travelTo(now('Asia/Makassar')->setDate(2026, 12, 3)->setTime(10, 0));
    }

    public function test_only_owner_farmer_can_access_field_monitoring_routes(): void
    {
        Http::fake([
            'api.bmkg.go.id/*' => Http::response($this->bmkgPayload('Cerah', 28, 75, 0)),
            'earth-search.aws.element84.com/*' => Http::response(['features' => []]),
        ]);

        $farmer = User::factory()->create(['role' => Role::Petani, 'district' => 'Tabanan']);
        $otherFarmer = User::factory()->create(['role' => Role::Petani]);
        $buyer = User::factory()->create(['role' => Role::Pembeli]);

        $this->get(route('petani.fields.index'))->assertRedirect(route('login'));
        $this->actingAs($buyer)->get(route('petani.fields.index'))->assertForbidden();

        $this->actingAs($farmer)->post(route('petani.fields.store'), [
            'name' => 'Sawah Subak Tabanan',
            'crop_type' => 'padi',
            'planted_on' => '2026-11-03',
            'district' => 'Tabanan',
            'polygon_geojson' => $this->samplePolygon,
        ])->assertRedirect();

        $field = Field::query()->sole();
        $this->assertSame('51.02.05.2001', $field->bmkg_adm4);
        $this->assertGreaterThan(4.0, (float) $field->area_hectares);

        $this->actingAs($otherFarmer)->get(route('petani.fields.show', $field))->assertForbidden();
        $this->post(route('petani.fields.weather.sync', $field))->assertForbidden();
        $this->post(route('petani.fields.observations.store', $field), [
            'observed_on' => '2026-12-01',
            'b08_nir' => '0.42',
            'b04_red' => '0.11',
        ])->assertForbidden();
        $this->post(route('petani.fields.recommendations.generate', $field))->assertForbidden();
        $this->delete(route('petani.fields.destroy', $field))->assertForbidden();
    }

    public function test_field_show_never_auto_calls_gemini_and_records_deterministic_ndvi_trends(): void
    {
        Http::fake([
            'api.bmkg.go.id/*' => Http::sequence()
                ->push($this->bmkgPayload('Cerah Berawan', 28, 76, 0))
                ->push($this->bmkgPayload('Hujan Lebat', 23, 94, 18.5)),
            'earth-search.aws.element84.com/*' => Http::response([
                'features' => [[
                    'id' => 'S2C_50LKR_20261202_0_L2A',
                    'properties' => [
                        'datetime' => '2026-12-02T02:40:15Z',
                        'eo:cloud_cover' => 14.5,
                    ],
                ]],
            ]),
        ]);

        $farmer = User::factory()->create(['role' => Role::Petani, 'district' => 'Tabanan']);
        $this->actingAs($farmer)->post(route('petani.fields.store'), [
            'name' => 'Kebun Cabai Munggu',
            'crop_type' => 'cabai-rawit-merah',
            'planted_on' => '2026-10-24',
            'district' => 'Badung',
            'polygon_geojson' => $this->samplePolygon,
        ])->assertRedirect();

        $field = Field::query()->sole();

        // Opening the dashboard/detail page must NOT trigger Gemini.
        $this->get(route('petani.fields.show', $field))
            ->assertOk()
            ->assertSee('Kebun Cabai Munggu')
            ->assertSee('40 hari')
            ->assertSee('Cerah Berawan')
            ->assertSee('bukan realtime');

        // STAC scene discovery populates real Sentinel-2 metadata.
        $this->post(route('petani.fields.observations.sync', $field))
            ->assertRedirect(route('petani.fields.show', $field));
        $this->get(route('petani.fields.show', $field))
            ->assertOk()
            ->assertSee('S2C_50LKR_20261202_0_L2A');

        // Record two band observations and verify deterministic NDVI = (B08 - B04) / (B08 + B04).
        $this->post(route('petani.fields.observations.store', $field), [
            'observed_on' => '2026-11-20',
            'b08_nir' => '0.4500',
            'b04_red' => '0.1000',
            'cloud_cover_pct' => '10',
        ])->assertRedirect(route('petani.fields.show', $field));

        $this->post(route('petani.fields.observations.store', $field), [
            'observed_on' => '2026-12-02',
            'scene_id' => 'S2C_50LKR_20261202_0_L2A',
            'b08_nir' => '0.3200',
            'b04_red' => '0.1400',
            'cloud_cover_pct' => '14.5',
        ])->assertRedirect(route('petani.fields.show', $field));

        $observations = FieldObservation::query()->where('field_id', $field->id)->orderBy('observed_on')->get();
        $this->assertCount(2, $observations);
        $this->assertSame('0.6364', $observations[0]->ndvi);
        $this->assertSame('0.3913', $observations[1]->ndvi);
        $this->assertTrue($field->refresh()->recommendation_stale);
        $this->assertSame('significant_ndvi_change', $field->recommendation_stale_reason);

        // BMKG weather change also flags relevant_weather_change.
        $this->post(route('petani.fields.weather.sync', $field))->assertRedirect();
        $this->assertSame('relevant_weather_change', $field->refresh()->recommendation_stale_reason);

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'generativelanguage.googleapis.com'));
    }

    public function test_gemini_recommendation_receives_structured_context_and_persists_output(): void
    {
        Http::fake([
            'api.bmkg.go.id/*' => Http::response($this->bmkgPayload('Hujan Ringan', 26, 86, 3.2)),
            'earth-search.aws.element84.com/*' => Http::response(['features' => []]),
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => ['parts' => [['text' => json_encode([
                        'condition_level' => 'perlu_pantauan',
                        'summary' => 'Nilai NDVI 0,3913 pada cabai rawit umur 40 HST turun dibanding observasi sebelumnya dengan kondisi hujan ringan.',
                        'possible_factors' => ['Penurunan kerapatan kanopi atau pengaruh tutupan awan 14,5%.', 'Kelembapan udara 86% berpotensi meningkatkan stres akar bila drainase terhambat.'],
                        'recommended_actions' => ['Periksa kondisi saluran drainase agar air hujan tidak menggenang.', 'Amati daun bawah dan perakaran pada beberapa titik lahan.'],
                        'confidence_level' => 'sedang',
                        'confidence_note' => 'Data satelit terakhir berusia 1 hari dan bersifat tidak realtime.',
                        'field_inspection_needed' => true,
                        'inspection_reason' => 'Terjadi penurunan NDVI signifikan dari 0,6364 ke 0,3913.',
                    ], JSON_THROW_ON_ERROR)]]],
                ]],
            ]),
        ]);

        $farmer = User::factory()->create(['role' => Role::Petani, 'district' => 'Tabanan']);
        $this->actingAs($farmer)->post(route('petani.fields.store'), [
            'name' => 'Kebun Cabai Tabanan',
            'crop_type' => 'cabai-rawit-merah',
            'planted_on' => '2026-10-24',
            'district' => 'Tabanan',
            'polygon_geojson' => $this->samplePolygon,
        ])->assertRedirect();

        $field = Field::query()->sole();
        $this->post(route('petani.fields.observations.store', $field), [
            'observed_on' => '2026-11-20',
            'b08_nir' => '0.4500',
            'b04_red' => '0.1000',
        ]);
        $this->post(route('petani.fields.observations.store', $field), [
            'observed_on' => '2026-12-02',
            'b08_nir' => '0.3200',
            'b04_red' => '0.1400',
            'cloud_cover_pct' => '14.5',
        ]);

        $this->post(route('petani.fields.recommendations.generate', $field))
            ->assertRedirect(route('petani.fields.show', $field))
            ->assertSessionHasNoErrors();

        $rec = FieldRecommendation::query()->where('field_id', $field->id)->sole();
        $this->assertSame('perlu_pantauan', $rec->condition_level);
        $this->assertSame('sedang', $rec->confidence_level);
        $this->assertTrue($rec->field_inspection_needed);
        $this->assertTrue($rec->ai_generated);
        $this->assertFalse($field->refresh()->recommendation_stale);

        Http::assertSent(function (Request $request): bool {
            if (! str_contains($request->url(), 'generativelanguage.googleapis.com')) {
                return false;
            }
            $context = json_decode($request['contents'][0]['parts'][0]['text'], true, flags: JSON_THROW_ON_ERROR);

            return $context['field']['crop_age_days'] === 40
                && $context['ndvi']['is_realtime'] === false
                && $context['ndvi']['latest']['ndvi'] === 0.3913
                && $context['weather']['weather_desc'] === 'Hujan Ringan';
        });

        $this->get(route('petani.fields.show', $field))
            ->assertOk()
            ->assertSee('Dibuat oleh Gemini AI')
            ->assertSee('Perlu cek langsung ke lahan');
    }

    public function test_copernicus_statistical_api_syncs_polygon_bands_when_configured(): void
    {
        config([
            'services.copernicus.client_id' => 'cdse-client',
            'services.copernicus.client_secret' => 'cdse-secret',
        ]);
        Http::fake([
            'api.bmkg.go.id/*' => Http::response($this->bmkgPayload('Cerah', 28, 75, 0)),
            'identity.dataspace.copernicus.eu/*' => Http::response(['access_token' => 'token-123']),
            'sh.dataspace.copernicus.eu/*' => Http::response([
                'data' => [[
                    'interval' => ['from' => '2026-12-01T00:00:00Z', 'to' => '2026-12-02T00:00:00Z'],
                    'outputs' => [
                        'bands' => [
                            'bands' => [
                                'B0' => ['stats' => ['mean' => 0.12, 'sampleCount' => 100, 'noDataCount' => 0]],
                                'B1' => ['stats' => ['mean' => 0.48, 'sampleCount' => 100, 'noDataCount' => 0]],
                            ],
                        ],
                    ],
                ]],
            ]),
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => ['parts' => [['text' => json_encode([
                        'condition_level' => 'baik',
                        'summary' => 'Kondisi vegetasi padi terpantau baik dengan NDVI 0,6000.',
                        'possible_factors' => ['Kerapatan kanopi berkembang normal.'],
                        'recommended_actions' => ['Pertahankan jadwal pengairan sesuai fase tanam.'],
                        'confidence_level' => 'sedang',
                        'confidence_note' => 'Data satelit terakhir bersifat tidak realtime.',
                        'field_inspection_needed' => false,
                        'inspection_reason' => 'Tidak ada indikasi penurunan tajam.',
                    ], JSON_THROW_ON_ERROR)]]],
                ]],
            ]),
        ]);

        $farmer = User::factory()->create(['role' => Role::Petani, 'district' => 'Tabanan']);
        $this->actingAs($farmer)->post(route('petani.fields.store'), [
            'name' => 'Sawah CDSE',
            'crop_type' => 'padi',
            'planted_on' => '2026-11-01',
            'district' => 'Tabanan',
            'polygon_geojson' => $this->samplePolygon,
        ])->assertRedirect();

        $field = Field::query()->sole();
        $this->post(route('petani.fields.observations.sync', $field))
            ->assertRedirect(route('petani.fields.show', $field))
            ->assertSessionHasNoErrors();

        $obs = FieldObservation::query()->where('field_id', $field->id)->sole();
        $this->assertSame('cdse_sentinel2', $obs->source);
        // (0.48 - 0.12) / (0.48 + 0.12) = 0.36 / 0.60 = 0.6000
        $this->assertSame('0.6000', $obs->ndvi);
        $this->assertTrue(FieldRecommendation::query()->where('field_id', $field->id)->exists());
    }

    /** @return array<string, array{int, int}> */
    public static function cogEncodings(): array
    {
        return ['raw' => [1, 1], 'deflate' => [8, 1], 'raw horizontal predictor' => [1, 2], 'deflate horizontal predictor' => [8, 2]];
    }

    #[DataProvider('cogEncodings')]
    public function test_stac_cog_automatically_extracts_sentinel2_bands_without_manual_input(int $compression, int $predictor): void
    {
        $b04Tiff = $this->buildSingleTileCog(2100, $compression, $predictor); // 2100 * 0.0001 - 0.1 = 0.1100
        $b08Tiff = $this->buildSingleTileCog(5200, $compression, $predictor); // 5200 * 0.0001 - 0.1 = 0.4200

        Http::fake([
            'api.bmkg.go.id/*' => Http::response($this->bmkgPayload('Cerah', 28, 75, 0)),
            'earth-search.aws.element84.com/*' => Http::response([
                'features' => [[
                    'id' => 'S2C_50LKR_20261202_0_L2A',
                    'properties' => [
                        'datetime' => '2026-12-02T02:40:15Z',
                        'eo:cloud_cover' => 12.0,
                        'grid:code' => 'MGRS-50LKR',
                    ],
                    'assets' => [
                        'red' => [
                            'href' => 'https://sentinel-cogs.example.test/B04.tif',
                            'proj:transform' => [10, 0, 199980, 0, -10, 9100000],
                            'raster:bands' => [['nodata' => 0, 'scale' => 0.0001, 'offset' => -0.1]],
                        ],
                        'nir' => [
                            'href' => 'https://sentinel-cogs.example.test/B08.tif',
                            'proj:transform' => [10, 0, 199980, 0, -10, 9100000],
                            'raster:bands' => [['nodata' => 0, 'scale' => 0.0001, 'offset' => -0.1]],
                        ],
                    ],
                ]],
            ]),
            'sentinel-cogs.example.test/B04.tif' => fn (Request $req) => $this->rangeResponse($b04Tiff, $req->header('Range')[0] ?? ''),
            'sentinel-cogs.example.test/B08.tif' => fn (Request $req) => $this->rangeResponse($b08Tiff, $req->header('Range')[0] ?? ''),
        ]);

        $farmer = User::factory()->create(['role' => Role::Petani, 'district' => 'Tabanan']);
        $this->actingAs($farmer)->post(route('petani.fields.store'), [
            'name' => 'Sawah Otomatis',
            'crop_type' => 'padi',
            'planted_on' => '2026-11-01',
            'district' => 'Tabanan',
            'polygon_geojson' => $this->samplePolygon,
        ])->assertRedirect();

        $field = Field::query()->sole();
        $obs = FieldObservation::query()->where('field_id', $field->id)->sole();
        $this->assertSame('stac_cog_sentinel2', $obs->source);
        $this->assertSame('0.110000', $obs->b04_red);
        $this->assertSame('0.420000', $obs->b08_nir);
        // (0.42 - 0.11) / (0.42 + 0.11) = 0.5849
        $this->assertSame('0.5849', $obs->ndvi);
    }

    private function buildSingleTileCog(int $dnValue, int $compression, int $predictor): string
    {
        $width = 10980;
        $height = 10980;
        $tileW = 1024;
        $tileH = 1024;
        $tilesAcross = (int) ceil($width / $tileW); // 11
        $tileCount = $tilesAcross * (int) ceil($height / $tileH); // 121

        // Constant uint16 tile; horizontal differences restart at each row.
        $row = $predictor === 2 ? pack('v', $dnValue).str_repeat(pack('v', 0), $tileW - 1) : str_repeat(pack('v', $dnValue), $tileW);
        $rawTile = str_repeat($row, $tileH);
        $compressedTile = $compression === 8 ? gzcompress($rawTile) : $rawTile;

        // Header (8) + IFD (2 + 10*12 + 4 = 126) + offsets array + counts array
        $ifdOffset = 8;
        $offsetsPos = $ifdOffset + 2 + 10 * 12 + 4;
        $countsPos = $offsetsPos + $tileCount * 4;
        $tileDataPos = $countsPos + $tileCount * 4;

        $entries = [
            [256, 4, 1, $width],
            [257, 4, 1, $height],
            [258, 3, 1, 16],
            [259, 3, 1, $compression],
            [317, 3, 1, $predictor],
            [322, 4, 1, $tileW],
            [323, 4, 1, $tileH],
            [324, 4, $tileCount, $offsetsPos],
            [325, 4, $tileCount, $countsPos],
            [339, 3, 1, 1],
        ];

        $bin = pack('vvV', 0x4949, 42, $ifdOffset);
        $bin .= pack('v', count($entries));
        foreach ($entries as [$tag, $type, $count, $val]) {
            $bin .= pack('vvVV', $tag, $type, $count, $val);
        }
        $bin .= pack('V', 0);

        $tileOffsets = str_repeat(pack('V', $tileDataPos), $tileCount);
        $tileCounts = str_repeat(pack('V', strlen($compressedTile)), $tileCount);

        return $bin.$tileOffsets.$tileCounts.$compressedTile;
    }

    private function rangeResponse(string $binary, string $rangeHeader): PromiseInterface
    {
        if (preg_match('/bytes=(\d+)-(\d+)/', $rangeHeader, $m)) {
            $start = (int) $m[1];
            $end = (int) $m[2];

            return Http::response(substr($binary, $start, $end - $start + 1), 206);
        }

        return Http::response($binary, 200);
    }

    /** @return array<string, mixed> */
    private function bmkgPayload(string $desc, float $temp, int $humidity, float $tp): array
    {
        return [
            'lokasi' => [
                'provinsi' => 'Bali',
                'kotkab' => 'Tabanan',
                'kecamatan' => 'Tabanan',
                'desa' => 'Sudimara',
            ],
            'data' => [[
                'cuaca' => [[
                    [
                        'local_datetime' => '2026-12-03 10:00:00',
                        'analysis_date' => '2026-12-03T00:00:00',
                        't' => $temp,
                        'hu' => $humidity,
                        'tp' => $tp,
                        'tcc' => 45,
                        'ws' => 8,
                        'weather_desc' => $desc,
                    ],
                ]],
            ]],
        ];
    }
}
