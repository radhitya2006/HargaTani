<?php

namespace App\Http\Controllers;

use App\Services\PihpsBaliPrices;
use App\Support\CsvExport;
use App\Support\MarketMonitoring;
use App\Support\PriceCommodities;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class MarketMonitoringController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $rows = MarketMonitoring::rows($filters['daerah'], $filters['tanggal']);
        $favorites = $request->user() ? DB::table('price_favorites')->where('user_id', $request->user()->id)
            ->where('region', $filters['daerah'])->pluck('commodity')->all() : [];
        $search = mb_strtolower(trim($request->string('cari')->limit(100)->toString()));
        $rows = array_values(array_filter($rows, fn ($row) => ($search === '' || str_contains(mb_strtolower($row['name']), $search))
            && (! $request->user() || ! $request->boolean('favorit') || in_array($row['commodity'], $favorites, true))));
        $sort = $request->string('urut', 'nama')->toString();
        usort($rows, static function ($a, $b) use ($sort): int {
            if ($sort === 'nama') {
                return strnatcasecmp($a['name'], $b['name']);
            }
            $key = in_array($sort, ['naik', 'turun'], true) ? 'percent' : 'price';
            if ($a[$key] === null || $b[$key] === null) {
                return ($a[$key] === null ? 1 : 0) <=> ($b[$key] === null ? 1 : 0);
            }

            return ($sort === 'turun' ? $a[$key] <=> $b[$key] : $b[$key] <=> $a[$key]) ?: strnatcasecmp($a['name'], $b['name']);
        });

        return view('prices.monitor', [
            ...$filters, 'rows' => $rows, 'favorites' => $favorites, 'regions' => PihpsBaliPrices::REGIONS,
            'sourceUrl' => PihpsBaliPrices::SOURCE_URL,
            'lastSync' => DB::table('price_sync_runs')->where('region', $filters['daerah'])->where('status', 'success')->max('finished_at'),
        ]);
    }

    public function compare(Request $request): View
    {
        $filters = $this->filters($request, MarketMonitoring::latestDate());

        return view('prices.compare', [...$filters, 'rows' => MarketMonitoring::comparison($filters['tanggal']),
            'regions' => PihpsBaliPrices::DISTRICTS, 'sourceUrl' => PihpsBaliPrices::SOURCE_URL]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $rows = [
            ['HargaTani — pantauan harga eceran'], ['Wilayah', PihpsBaliPrices::REGIONS[$filters['daerah']]['name']],
            ['Batas tanggal pengamatan', $filters['tanggal']], ['Sumber', PihpsBaliPrices::SOURCE_URL],
            ['Diunduh pada (WITA)', CarbonImmutable::now('Asia/Makassar')->toIso8601String()],
            ['Komoditas', 'Harga (Rp/kg)', 'Tanggal pengamatan', 'Perubahan (Rp/kg)', 'Perubahan (%)', 'Tanggal pembanding', 'Status'],
        ];
        foreach (MarketMonitoring::rows($filters['daerah'], $filters['tanggal']) as $row) {
            $rows[] = [$row['name'], $row['price'], $row['observed_on'], $row['change'], $row['percent'], $row['previous_on'], $row['status']['label']];
        }

        return CsvExport::download('hargatani-'.$filters['daerah'].'-'.$filters['tanggal'].'.csv', $rows);
    }

    public function favorite(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['commodity' => ['required', Rule::in(array_keys(PriceCommodities::ALL))],
            'region' => ['required', Rule::in(array_keys(PihpsBaliPrices::REGIONS))], 'favorite' => ['required', 'boolean']]);
        $key = ['user_id' => $request->user()->id, 'commodity' => $data['commodity'], 'region' => $data['region']];
        if ($request->boolean('favorite')) {
            DB::table('price_favorites')->upsert([$key + ['created_at' => now(), 'updated_at' => now()]],
                ['user_id', 'commodity', 'region'], ['updated_at']);
        } else {
            DB::table('price_favorites')->where($key)->delete();
        }

        return $request->expectsJson() ? response()->json(['favorite' => $request->boolean('favorite')])
            : back()->with('status', 'Favorit diperbarui.');
    }

    /** @return array{daerah: string, tanggal: string} */
    private function filters(Request $request, ?string $defaultDate = null): array
    {
        $today = CarbonImmutable::today('Asia/Makassar')->toDateString();
        $data = $request->validate(['daerah' => ['sometimes', Rule::in(array_keys(PihpsBaliPrices::REGIONS))],
            'tanggal' => ['sometimes', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'cari' => ['nullable', 'string', 'max:100'], 'urut' => ['sometimes', Rule::in(['nama', 'naik', 'turun', 'harga'])],
            'favorit' => ['sometimes', 'boolean']]);

        return ['daerah' => $data['daerah'] ?? 'bali', 'tanggal' => $data['tanggal'] ?? $defaultDate ?? $today];
    }
}
