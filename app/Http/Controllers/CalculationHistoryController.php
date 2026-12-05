<?php

namespace App\Http\Controllers;

use App\Models\SavedCalculation;
use App\Services\PihpsBaliPrices;
use App\Support\CsvExport;
use App\Support\HarvestCalculator;
use App\Support\MarketPriceSeries;
use App\Support\PriceCommodities;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CalculationHistoryController extends Controller
{
    public function index(Request $request): Response
    {
        return response()->view('calculator.history', ['calculations' => SavedCalculation::query()->where('user_id', $request->user()->id)
            ->latest('id')->paginate(12)])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:100'], 'calculation' => ['required', 'json', 'max:20000']]);
        $payload = json_decode($data['calculation'], true);
        abort_unless(is_array($payload) && ! array_is_list($payload), 422);
        $inputs = HarvestCalculator::validate($payload);
        $result = HarvestCalculator::calculate($inputs);
        $series = MarketPriceSeries::forCommodity($inputs['komoditas'], 1, $inputs['daerah']);
        $reference = $series['latest'] ? ['price' => $series['latest']['price'],
            'date' => $series['latest']['date']->toDateString(), 'region' => $inputs['daerah'],
            'source' => PihpsBaliPrices::SOURCE_URL, 'isStale' => $series['isStale']] : null;
        $saved = new SavedCalculation(['title' => trim($data['title']), 'inputs' => $inputs, 'result' => $result, 'reference' => $reference]);
        $saved->user_id = $request->user()->id;
        $saved->save();

        return to_route('calculator.history')->with('status', 'Perhitungan disimpan.');
    }

    public function destroy(Request $request, int $calculation): RedirectResponse
    {
        SavedCalculation::query()->where('user_id', $request->user()->id)->findOrFail($calculation)->delete();

        return back()->with('status', 'Perhitungan dihapus.');
    }

    public function export(Request $request, int $calculation): StreamedResponse
    {
        $saved = SavedCalculation::query()->where('user_id', $request->user()->id)->findOrFail($calculation);
        $inputs = $saved->inputs;
        $rows = [['HargaTani — perhitungan tersimpan'], ['Nama', $saved->title],
            ['Disimpan pada', $saved->created_at->toIso8601String()], ['Komoditas', PriceCommodities::ALL[$inputs['komoditas']]['name']],
            ['Wilayah acuan', PihpsBaliPrices::REGIONS[$inputs['daerah']]['name']],
            ['Mode biaya', $inputs['mode']],
            ['Asumsi', 'Semua hasil layak jual terjual; hanya biaya yang dimasukkan yang dihitung.'],
            ['Susut (%)', $inputs['susut_persen']], ['Bentuk hasil', $inputs['bentuk_hasil']],
            ['Rendemen (%)', $inputs['bentuk_hasil'] === 'gabah' ? $inputs['rendemen_persen'] : 'Tidak digunakan'],
            ['Tambahan terhadap biaya (%)', $inputs['tambahan_keuntungan']],
            ['Perubahan harga skenario (%)', $inputs['ubah_harga_persen']], ['Perubahan biaya skenario (%)', $inputs['ubah_biaya_persen']],
            ['Perubahan hasil skenario (%)', $inputs['ubah_hasil_persen']], ['Biaya tambahan skenario (Rp)', $inputs['biaya_tambahan']],
            ['Ukuran', 'Kondisi awal', 'Skenario']];
        foreach (['cost' => 'Total biaya (Rp)', 'weight' => 'Hasil layak jual (kg)', 'price' => 'Harga jual (Rp/kg)',
            'revenue' => 'Pendapatan (Rp)', 'profit' => 'Selisih pendapatan dan biaya (Rp)',
            'breakEvenPrice' => 'Harga impas (Rp/kg)', 'breakEvenKg' => 'Minimum terjual (kg)', 'margin' => 'Margin penjualan (%)'] as $key => $label) {
            $rows[] = [$label, $saved->result['base'][$key], $saved->result['scenario'][$key]];
        }
        foreach (($inputs['mode'] === 'terperinci' ? ($inputs['rincian'] ?? []) : []) as $key => $amount) {
            $rows[] = ['Biaya '.HarvestCalculator::COST_ITEMS[$key], $amount];
        }
        $rows[] = ['Harga eceran acuan (Rp/kg)', $saved->reference['price'] ?? null];
        $rows[] = ['Tanggal pengamatan acuan', $saved->reference['date'] ?? null];
        $rows[] = ['Sumber acuan', $saved->reference['source'] ?? PihpsBaliPrices::SOURCE_URL];

        return CsvExport::download('hargatani-perhitungan-'.$saved->id.'.csv', $rows);
    }
}
