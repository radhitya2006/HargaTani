<?php

namespace App\Http\Controllers;

use App\Models\Field;
use App\Models\SavedCalculation;
use App\Services\PihpsBaliPrices;
use App\Support\FieldJournalCosts;
use App\Support\HarvestCalculator;
use App\Support\MarketPriceSeries;
use App\Support\PriceCommodities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\ValidationException;

final class SellingPriceCalculatorController extends Controller
{
    public function show(Request $request): Response
    {
        $commodity = $request->query('komoditas');
        if (! is_string($commodity) || ! isset(PriceCommodities::ALL[$commodity])) {
            $commodity = PriceCommodities::DEFAULT;
        }

        $requestedRegion = $request->query('daerah');
        $inputs = ['komoditas' => $commodity, 'daerah' => is_string($requestedRegion) ? $requestedRegion : 'bali'];
        if (! isset(PihpsBaliPrices::REGIONS[$inputs['daerah']])) {
            $inputs['daerah'] = 'bali';
        }
        if ($request->filled('lahan')) {
            $request->validate(['lahan' => ['required', 'integer', 'min:1']]);
            $field = Field::query()->findOrFail($request->integer('lahan'));
            Gate::authorize('view', $field);
            $dates = FieldJournalCosts::dates($request, $field);
            $costs = FieldJournalCosts::summary($field, $dates['from'], $dates['to']);
            if ($costs['total'] > 9_999_999_999) {
                throw ValidationException::withMessages(['lahan' => 'Total biaya melebihi batas kalkulator. Persempit rentang tanggal pada jurnal.']);
            }
            $inputs['komoditas'] = isset(PriceCommodities::ALL[$field->crop_type]) ? $field->crop_type : '';
            $inputs['mode'] = 'terperinci';
            $inputs['rincian'] = array_map(strval(...), $costs['items']);
            $inputs['biaya_panen'] = (string) $costs['total'];

            return $this->page($inputs, journalSource: ['field' => $field, 'dates' => $dates, 'costs' => $costs]);
        }
        if ($request->user() && $request->filled('tersimpan')) {
            $request->validate(['tersimpan' => ['required', 'integer', 'min:1']]);
            $saved = SavedCalculation::query()->where('user_id', $request->user()->id)->findOrFail($request->integer('tersimpan'));
            $inputs = HarvestCalculator::validate($saved->inputs);
            $analysis = HarvestCalculator::calculate($inputs);

            return $this->page($inputs, result: ['costPerKg' => $analysis['costPerKg'], 'suggestedPrice' => $analysis['suggestedPrice']], analysis: $analysis);
        }

        return $this->page($inputs);
    }

    public function calculate(Request $request): Response|JsonResponse
    {
        $raw = $request->except('_token');
        try {
            $inputs = HarvestCalculator::validate($raw);
            $analysis = HarvestCalculator::calculate($inputs);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }
            $safe = array_filter($raw, fn ($value) => is_string($value) || is_array($value));
            $safe['komoditas'] = is_string($safe['komoditas'] ?? null) ? $safe['komoditas'] : '';

            return $this->page($safe, new MessageBag($exception->errors()));
        }
        if ($request->expectsJson()) {
            $reference = MarketPriceSeries::forCommodity($inputs['komoditas'], 1, $inputs['daerah']);

            $reference['latest'] = $reference['latest'] ? ['price' => $reference['latest']['price'], 'date' => $reference['latest']['date']->toDateString()] : null;

            return response()->json(['analysis' => $analysis, 'inputs' => $inputs, 'reference' => $reference,
                'referenceName' => PihpsBaliPrices::REGIONS[$inputs['daerah']]['name']])->header('Cache-Control', 'private, no-store');
        }

        return $this->page($raw + $inputs, result: ['costPerKg' => $analysis['costPerKg'], 'suggestedPrice' => $analysis['suggestedPrice']], analysis: $analysis);
    }

    /**
     * @param  array<string, mixed>  $inputs
     * @param  array{costPerKg: int, suggestedPrice: int}|null  $result
     * @param  array<string, mixed>|null  $analysis
     * @param  array<string, mixed>|null  $journalSource
     */
    private function page(array $inputs, ?MessageBag $validationErrors = null, ?array $result = null, ?array $analysis = null, ?array $journalSource = null): Response
    {
        return response()->view('calculator.index', [
            'commodities' => PriceCommodities::ALL,
            'inputs' => $inputs,
            'validationErrors' => $validationErrors,
            'result' => $result,
            'analysis' => $analysis,
            'reference' => $result === null ? null : MarketPriceSeries::forCommodity($inputs['komoditas'], 1, $inputs['daerah'] ?? 'bali'),
            'regions' => PihpsBaliPrices::REGIONS,
            'costItems' => HarvestCalculator::COST_ITEMS,
            'sourceUrl' => PihpsBaliPrices::SOURCE_URL,
            'journalSource' => $journalSource,
        ], $validationErrors === null ? 200 : 422)->header('Cache-Control', 'private, no-store');
    }
}
