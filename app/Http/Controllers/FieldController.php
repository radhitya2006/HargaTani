<?php

namespace App\Http\Controllers;

use App\Http\Requests\FieldRequest;
use App\Models\Field;
use App\Services\BmkgWeatherService;
use App\Services\FieldRecommendationService;
use App\Services\GeminiAssistant;
use App\Services\Sentinel2Service;
use App\Support\BaliAdm4;
use App\Support\BaliDistricts;
use App\Support\FieldCrops;
use App\Support\FieldMonitoringContext;
use App\Support\NdviCalculator;
use App\Support\PolygonGeometry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use UnexpectedValueException;

final class FieldController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Field::class);

        $fields = Field::query()
            ->where('user_id', $request->user()->id)
            ->with(['latestObservation', 'latestWeather', 'latestRecommendation'])
            ->withCount(['tasks as pending_tasks_count' => fn ($query) => $query->whereNull('completed_at')])
            ->latest('id')
            ->paginate(12);

        return view('fields.index', [
            'fields' => $fields,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Field::class);

        return $this->form(defaultDistrict: $request->user()->district ?? 'Tabanan');
    }

    public function store(FieldRequest $request, BmkgWeatherService $bmkg, Sentinel2Service $sentinel2): RedirectResponse
    {
        $geometry = PolygonGeometry::parseAndMeasure($request->validated('polygon_geojson'));
        $district = $request->validated('district');
        $adm4 = $request->validated('bmkg_adm4') ?: BaliAdm4::adm4ForDistrict($district);

        $field = new Field($request->safe()->except('polygon_geojson'));
        $field->user_id = $request->user()->id;
        $field->bmkg_adm4 = $adm4;
        $field->polygon_geojson = $geometry['geojson'];
        $field->centroid_lat = number_format($geometry['centroid_lat'], 7, '.', '');
        $field->centroid_lng = number_format($geometry['centroid_lng'], 7, '.', '');
        $field->area_hectares = number_format($geometry['area_hectares'], 4, '.', '');
        $field->save();

        try {
            $bmkg->syncForField($field);
        } catch (UnexpectedValueException) {
            // Initial weather sync is best-effort; farmer can retry manually from field detail.
        }

        try {
            $sentinel2->syncForField($field);
        } catch (UnexpectedValueException) {
            // Initial satellite sync is best-effort; farmer can retry manually from field detail.
        }

        return to_route('petani.fields.show', $field)->with('status', 'Lahan berhasil ditambahkan.');
    }

    public function show(Request $request, Field $field): View
    {
        Gate::authorize('view', $field);

        $observations = $field->observations()->orderBy('observed_on')->get();
        $context = FieldMonitoringContext::build($field);
        $latestWeather = $field->latestWeather()->first();
        $latestRecommendation = $field->latestRecommendation()->first();

        $chartSeries = [];
        $previousNdvi = null;
        foreach ($observations as $obs) {
            $ndviVal = (float) $obs->ndvi;
            $delta = $previousNdvi !== null ? round($ndviVal - $previousNdvi, 4) : null;
            $chartSeries[] = [
                'date' => $obs->observed_on->translatedFormat('j M Y'),
                'iso_date' => $obs->observed_on->toDateString(),
                'ndvi' => $ndviVal,
                'delta' => $delta,
                'b04' => (float) $obs->b04_red,
                'b08' => (float) $obs->b08_nir,
                'cloud' => $obs->cloud_cover_pct !== null ? (float) $obs->cloud_cover_pct : null,
            ];
            $previousNdvi = $ndviVal;
        }

        return view('fields.show', [
            'field' => $field,
            'observations' => $observations->reverse()->values(),
            'chartSeries' => $chartSeries,
            'context' => $context,
            'latestWeather' => $latestWeather,
            'latestRecommendation' => $latestRecommendation,
            'stacScenes' => $request->session()->get('stac_scenes_'.$field->id, []),
            'geminiAvailable' => GeminiAssistant::available(),
            'copernicusConfigured' => Sentinel2Service::copernicusConfigured(),
            'pendingTasks' => $field->tasks()->whereNull('completed_at')->count(),
            'adoptedActions' => $latestRecommendation ? $field->tasks()->where('field_recommendation_id', $latestRecommendation->id)->pluck('action_index')->all() : [],
        ]);
    }

    public function edit(Field $field): View
    {
        Gate::authorize('update', $field);

        return $this->form($field);
    }

    public function update(FieldRequest $request, Field $field): RedirectResponse
    {
        $geometry = PolygonGeometry::parseAndMeasure($request->validated('polygon_geojson'));
        $district = $request->validated('district');
        $adm4 = $request->validated('bmkg_adm4') ?: BaliAdm4::adm4ForDistrict($district);

        $field->fill($request->safe()->except('polygon_geojson'));
        $field->bmkg_adm4 = $adm4;
        $field->polygon_geojson = $geometry['geojson'];
        $field->centroid_lat = number_format($geometry['centroid_lat'], 7, '.', '');
        $field->centroid_lng = number_format($geometry['centroid_lng'], 7, '.', '');
        $field->area_hectares = number_format($geometry['area_hectares'], 4, '.', '');
        $field->save();

        return to_route('petani.fields.show', $field)->with('status', 'Perubahan lahan disimpan.');
    }

    public function destroy(Field $field): RedirectResponse
    {
        Gate::authorize('delete', $field);
        $field->delete();

        return to_route('petani.fields.index')->with('status', 'Lahan dihapus.');
    }

    public function syncWeather(Field $field, BmkgWeatherService $bmkg, FieldRecommendationService $recommender): RedirectResponse
    {
        Gate::authorize('update', $field);

        try {
            $result = $bmkg->syncForField($field);
        } catch (UnexpectedValueException $e) {
            return to_route('petani.fields.show', $field)->withErrors(['weather' => $e->getMessage()]);
        }

        $message = 'Prakiraan cuaca BMKG Open Data diperbarui.';
        if ($result['relevant_change'] && GeminiAssistant::available() && $field->recommendations()->exists()) {
            try {
                $recommender->generate($field, 'relevant_weather_change');
                $message .= ' Rekomendasi Gemini AI ikut diperbarui karena terdapat perubahan cuaca relevan.';
            } catch (UnexpectedValueException) {
                $message .= ' Perubahan cuaca relevan terdeteksi; perbarui rekomendasi AI secara manual.';
            }
        }

        return to_route('petani.fields.show', $field)->with('status', $message);
    }

    public function syncSatellite(
        Request $request,
        Field $field,
        Sentinel2Service $sentinel2,
        FieldRecommendationService $recommender,
    ): RedirectResponse {
        Gate::authorize('update', $field);

        try {
            $result = $sentinel2->syncForField($field);
        } catch (UnexpectedValueException $e) {
            return to_route('petani.fields.show', $field)->withErrors(['satellite' => $e->getMessage()]);
        }

        $request->session()->put('stac_scenes_'.$field->id, $result['scenes']);
        $message = $result['message'];

        if ($result['synced_count'] > 0 && $field->refresh()->recommendation_stale && GeminiAssistant::available()) {
            try {
                $recommender->generate($field, $field->recommendation_stale_reason ?? 'new_observation');
                $message .= ' Rekomendasi Gemini AI diperbarui berdasarkan observasi satelit terbaru.';
            } catch (UnexpectedValueException) {
                // Keep stale flag set so user can re-trigger manually.
            }
        }

        return to_route('petani.fields.show', $field)->with('status', $message);
    }

    public function storeObservation(
        Request $request,
        Field $field,
        Sentinel2Service $sentinel2,
        FieldRecommendationService $recommender,
    ): RedirectResponse {
        Gate::authorize('update', $field);

        $data = $request->validate([
            'observed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'b08_nir' => ['required', 'numeric', 'min:0', 'max:10000'],
            'b04_red' => ['required', 'numeric', 'min:0', 'max:10000'],
            'cloud_cover_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'scene_id' => ['nullable', 'string', 'max:120'],
        ], [
            'observed_on.*' => 'Pilih tanggal observasi hari ini atau sebelumnya.',
            'b08_nir.*' => 'Masukkan nilai band B08 (NIR) antara 0 hingga 1 (atau 0 hingga 10.000).',
            'b04_red.*' => 'Masukkan nilai band B04 (Red) antara 0 hingga 1 (atau 0 hingga 10.000).',
            'cloud_cover_pct.*' => 'Tutupan awan harus antara 0% hingga 100%.',
        ]);

        if ((float) $data['b08_nir'] + (float) $data['b04_red'] <= 0.0) {
            throw ValidationException::withMessages([
                'b08_nir' => 'Penjumlahan B08 + B04 harus lebih besar dari nol untuk menghitung NDVI.',
            ]);
        }

        $result = $sentinel2->recordObservation($field, [
            'observed_on' => $data['observed_on'],
            'scene_id' => $data['scene_id'] ?? null,
            'source' => filled($data['scene_id'] ?? null) ? 'stac_manual_band' : 'manual_band',
            'b08_nir' => (float) $data['b08_nir'],
            'b04_red' => (float) $data['b04_red'],
            'cloud_cover_pct' => isset($data['cloud_cover_pct']) ? (float) $data['cloud_cover_pct'] : null,
        ]);

        $ndviFormatted = number_format((float) $result['observation']->ndvi, 4, ',', '.');
        $classification = NdviCalculator::classify((float) $result['observation']->ndvi)['label'];
        $message = "Observasi tanggal {$data['observed_on']} disimpan. NDVI = {$ndviFormatted} ({$classification}).";

        if (($result['significant_change'] || $result['is_new'])
            && $request->boolean('auto_recommend')
            && GeminiAssistant::available()) {
            try {
                $reason = $result['significant_change'] ? 'significant_ndvi_change' : 'new_observation';
                $recommender->generate($field, $reason);
                $message .= ' Rekomendasi Gemini AI diperbarui.';
            } catch (UnexpectedValueException) {
                $message .= ' Klik "Analisis Ulang dengan Gemini AI" untuk memperbarui rekomendasi.';
            }
        }

        return to_route('petani.fields.show', $field)->with('status', $message);
    }

    public function generateRecommendation(Field $field, FieldRecommendationService $recommender): RedirectResponse
    {
        Gate::authorize('update', $field);

        try {
            $recommender->generate($field, $field->recommendation_stale_reason ?? 'manual_request');
        } catch (UnexpectedValueException $e) {
            return to_route('petani.fields.show', $field)->withErrors(['recommendation' => $e->getMessage()]);
        }

        return to_route('petani.fields.show', $field)->with('status', 'Rekomendasi agronomi Gemini AI berhasil diperbarui.');
    }

    private function form(?Field $field = null, string $defaultDistrict = 'Tabanan'): View
    {
        return view('fields.form', [
            'field' => $field,
            'defaultDistrict' => $defaultDistrict,
            'districts' => BaliDistricts::ALL,
            'districtCenters' => BaliAdm4::BY_DISTRICT,
            'crops' => FieldCrops::ALL,
        ]);
    }
}
