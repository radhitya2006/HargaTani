<?php

namespace App\Http\Controllers;

use App\Models\Field;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class FieldLocationController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        Gate::authorize('create', Field::class);
        $data = $request->validate(['q' => ['required', 'string', 'min:3', 'max:120']]);
        $query = Str::squish($data['q']);
        if (preg_match('/\A([+-]?\d+(?:\.\d+)?)\s*[,;]\s*([+-]?\d+(?:\.\d+)?)\z/', $query, $matches)) {
            $lat = (float) $matches[1];
            $lng = (float) $matches[2];
            abort_unless($this->inBali($lat, $lng), 422, 'Koordinat berada di luar area pencarian Bali. Gunakan urutan lintang, bujur.');

            return response()->json(['results' => [['label' => 'Koordinat '.$lat.', '.$lng, 'lat' => $lat, 'lng' => $lng]]])->header('Cache-Control', 'private, no-store');
        }
        $endpoint = config('services.field_geocoding.url');
        $cacheKey = 'field-location:'.hash('sha256', $endpoint.'|'.Str::lower($query));
        $results = Cache::get($cacheKey);
        if (! is_array($results)) {
            abort_unless(Cache::add('field-location-request-window', true, 2), 429, 'Pencarian sedang sibuk. Tunggu beberapa detik lalu coba lagi.');
            try {
                $response = Http::acceptJson()->withUserAgent('HargaTani/1.0 ('.config('app.url').')')->connectTimeout(4)->timeout(10)
                    ->get($endpoint, ['q' => $query, 'bbox' => '114.4,-8.95,115.75,-8', 'limit' => 5])->throw();
            } catch (ConnectionException|RequestException) {
                abort(503, 'Pencarian tempat belum dapat dihubungi. Gunakan koordinat atau lokasi perangkat.');
            }
            $features = $response->json('features');
            abort_unless(is_array($features), 503, 'Hasil pencarian belum tersedia. Coba lagi nanti.');
            $results = [];
            foreach ($features as $feature) {
                $coordinates = data_get($feature, 'geometry.coordinates');
                if (! is_array($coordinates) || ! is_numeric($coordinates[0] ?? null) || ! is_numeric($coordinates[1] ?? null)) {
                    continue;
                }
                [$lng, $lat] = [(float) $coordinates[0], (float) $coordinates[1]];
                $state = data_get($feature, 'properties.state');
                if (is_string($state) && stripos($state, 'Bali') === false) {
                    continue;
                }
                if (! $this->inBali($lat, $lng)) {
                    continue;
                }
                $parts = array_filter(array_map(fn ($key) => data_get($feature, 'properties.'.$key), ['name', 'district', 'city', 'county', 'state']), is_string(...));
                $label = implode(', ', array_unique($parts));
                if ($label !== '') {
                    $results[] = ['label' => Str::limit($label, 250), 'lat' => $lat, 'lng' => $lng];
                }
            }
            Cache::put($cacheKey, $results, now()->addDay());
        }

        return response()->json(['results' => array_slice($results, 0, 5)])->header('Cache-Control', 'private, no-store');
    }

    private function inBali(float $lat, float $lng): bool
    {
        return $lat >= -8.95 && $lat <= -8 && $lng >= 114.4 && $lng <= 115.75;
    }
}
