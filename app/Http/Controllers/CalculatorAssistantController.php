<?php

namespace App\Http\Controllers;

use App\Services\GeminiAssistant;
use App\Services\PihpsBaliPrices;
use App\Support\HarvestCalculator;
use App\Support\MarketPriceSeries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class CalculatorAssistantController extends Controller
{
    public function __invoke(Request $request, GeminiAssistant $assistant): JsonResponse
    {
        $data = $request->validate(['task' => ['required', Rule::in(['explain', 'scenario', 'fill'])],
            'question' => ['required_unless:task,explain', 'nullable', 'string', 'max:500'],
            'calculation' => ['required', 'json', 'max:20000']]);
        $raw = json_decode($data['calculation'], true);
        abort_unless(is_array($raw) && ! array_is_list($raw), 422);
        if (! GeminiAssistant::available()) {
            return response()->json(['message' => 'AI belum dikonfigurasi. Kalkulator tetap dapat digunakan.'], 503);
        }
        $inputs = $data['task'] === 'fill' ? $raw : HarvestCalculator::validate($raw);
        $proposedChanges = [];
        if ($data['task'] !== 'explain') {
            $plan = $assistant->planCalculation($data['question'], $inputs, $data['task']);
            if ($plan === null) {
                return $this->unavailable();
            }
            if (in_array($plan['action'], ['clarify', 'unsupported'], true)) {
                return response()->json(['message' => 'Sebutkan biaya, berat, atau perubahan skenario dengan jelas. AI ini tidak memprediksi harga.'], 422);
            }
            if ($plan['changes'] === [] || $plan['action'] !== ($data['task'] === 'fill' ? 'fill' : 'simulate')) {
                return $this->unavailable();
            }
            if ($data['task'] === 'fill' && array_key_exists('biaya_panen', $plan['changes'])) {
                $inputs['mode'] = 'sederhana';
                $proposedChanges['mode'] = 'sederhana';
            }
            if ($data['task'] === 'scenario') {
                $inputs = array_replace($inputs, array_fill_keys(['ubah_harga_persen', 'ubah_biaya_persen', 'ubah_hasil_persen', 'biaya_tambahan'], '0'));
            }
            $inputs = HarvestCalculator::validate(array_replace($inputs, $plan['changes']));
            $proposedChanges += $plan['changes'];
        }
        $analysis = HarvestCalculator::calculate($inputs);
        $base = $analysis['base'];
        $scenario = $analysis['scenario'];
        $money = static fn (int|float $amount): string => 'Rp'.number_format($amount, 0, ',', '.');
        $series = MarketPriceSeries::forCommodity($inputs['komoditas'], 1, $inputs['daerah']);
        $sections = [
            'cost' => 'Biaya per kilogram adalah '.$money($analysis['costPerKg']).', dengan hasil layak jual '.str_replace('.', ',', $base['weight']).' kg.',
            'profit' => 'Pendapatan kondisi awal '.$money($base['revenue']).' dengan biaya '.$money($base['cost']).'. '
                .($base['profit'] >= 0 ? 'Selisih pendapatan di atas biaya ' : 'Kekurangan untuk menutup biaya ').$money(abs($base['profit'])).'.',
            'scenario' => 'Pada skenario, harga jual '.$money($scenario['price']).'/kg, hasil layak jual '.str_replace('.', ',', $scenario['weight'])
                .' kg, dan biaya '.$money($scenario['cost']).'. Selisih pendapatan terhadap biaya adalah '.$money($scenario['profit']).'.',
            'assumptions' => 'Perhitungan mengasumsikan seluruh hasil layak jual terjual. Hanya biaya yang Anda masukkan yang dihitung. Skenario merupakan asumsi, bukan prediksi.',
        ];
        if ($series['latest']) {
            $sections['reference'] = 'Acuan harga eceran '.PihpsBaliPrices::REGIONS[$inputs['daerah']]['name'].' sebesar '
                .$money($series['latest']['price']).'/kg pada '.$series['latest']['date']->translatedFormat('j F Y')
                .'. Acuan eceran ini berbeda dari harga di tingkat petani.'.($series['isStale'] ? ' Data acuan lebih dari tujuh hari.' : '');
        }
        $text = $data['task'] === 'explain' ? $assistant->explainCalculation($sections)
            : implode("\n\n", [$sections['profit'], $sections['scenario'], $sections['assumptions']]);
        if ($text === null) {
            return $this->unavailable();
        }

        return response()->json(['text' => $text, 'inputs' => $inputs, 'analysis' => $analysis, 'ai_generated' => true,
            'task' => $data['task'], 'changes' => $proposedChanges, 'source_url' => PihpsBaliPrices::SOURCE_URL])->header('Cache-Control', 'private, no-store');
    }

    private function unavailable(): JsonResponse
    {
        return response()->json(['message' => 'AI sedang tidak tersedia atau jawabannya tidak valid. Gunakan isian dan simulasi manual.'], 503);
    }
}
