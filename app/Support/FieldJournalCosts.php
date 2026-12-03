<?php

namespace App\Support;

use App\Models\Field;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class FieldJournalCosts
{
    /** @return array{from: string, to: string} */
    public static function dates(Request $request, Field $field): array
    {
        $data = $request->validate([
            'mulai' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        $from = $data['mulai'] ?? $field->journalEntries()->min('occurred_on') ?? $field->planted_on->toDateString();
        $to = $data['sampai'] ?? today()->toDateString();
        if (! isset($data['mulai']) && $from > $to) {
            $from = $to;
        }
        if ($from > $to) {
            throw ValidationException::withMessages(['sampai' => 'Tanggal akhir harus sama atau setelah tanggal awal.']);
        }

        return ['from' => $from, 'to' => $to];
    }

    /** @return array{items: array<string, int>, total: int, count: int} */
    public static function summary(Field $field, string $from, string $to): array
    {
        $query = $field->journalEntries()->whereBetween('occurred_on', [$from, $to]);
        $totals = (clone $query)->selectRaw('category, SUM(cost_rupiah) AS total')->groupBy('category')->pluck('total', 'category');
        $items = array_fill_keys(array_keys(HarvestCalculator::COST_ITEMS), 0);
        foreach ($totals as $category => $total) {
            $key = array_key_exists($category, $items) ? $category : 'lainnya';
            $items[$key] += (int) $total;
        }

        return ['items' => $items, 'total' => array_sum($items), 'count' => (clone $query)->count()];
    }
}
