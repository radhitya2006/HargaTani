<?php

namespace App\Support;

use App\Services\PihpsBaliPrices;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class HarvestCalculator
{
    public const COST_ITEMS = [
        'bibit' => 'Bibit', 'pupuk' => 'Pupuk', 'perawatan' => 'Perawatan tanaman', 'tenaga_kerja' => 'Tenaga kerja',
        'sewa' => 'Sewa lahan / alat', 'air' => 'Air dan irigasi', 'panen' => 'Pemanenan',
        'pengolahan' => 'Pengolahan / penggilingan', 'kemasan' => 'Kemasan', 'transportasi' => 'Transportasi', 'lainnya' => 'Biaya lain',
    ];

    /** @param array<string, mixed> $inputs
     * @return array<string, mixed>
     */
    public static function validate(array $inputs): array
    {
        $inputs += ['mode' => 'sederhana', 'daerah' => 'bali', 'susut_persen' => '0', 'bentuk_hasil' => 'langsung',
            'rendemen_persen' => null, 'ubah_harga_persen' => '0', 'ubah_biaya_persen' => '0',
            'ubah_hasil_persen' => '0', 'biaya_tambahan' => '0'];
        foreach (['jumlah_kg', 'tambahan_keuntungan', 'susut_persen', 'rendemen_persen', 'ubah_harga_persen', 'ubah_biaya_persen', 'ubah_hasil_persen'] as $key) {
            if (is_string($inputs[$key] ?? null)) {
                $inputs[$key] = str_replace(',', '.', trim($inputs[$key]));
            }
        }
        $money = ['bail', 'required', 'regex:'.SellingPriceCalculator::COST_PATTERN];
        $percent = ['bail', 'required', 'numeric', 'regex:/\A-?[0-9]{1,4}(?:\.[0-9]{1,2})?\z/'];
        $rules = [
            'komoditas' => ['bail', 'required', Rule::in(array_keys(PriceCommodities::ALL))],
            'daerah' => ['required', Rule::in(array_keys(PihpsBaliPrices::REGIONS))],
            'mode' => ['required', Rule::in(['sederhana', 'terperinci'])],
            'biaya_panen' => $inputs['mode'] === 'terperinci' ? ['nullable'] : $money,
            'rincian' => ['sometimes', 'array:'.implode(',', array_keys(self::COST_ITEMS))],
            'rincian.*' => ['nullable', 'regex:'.SellingPriceCalculator::COST_PATTERN],
            'jumlah_kg' => ['bail', 'required', 'regex:'.SellingPriceCalculator::WEIGHT_PATTERN, 'numeric', 'gt:0'],
            'tambahan_keuntungan' => ['bail', 'required', 'regex:'.SellingPriceCalculator::MARKUP_PATTERN],
            'harga_jual' => ['nullable', 'regex:'.SellingPriceCalculator::COST_PATTERN],
            'bentuk_hasil' => ['required', Rule::in(['langsung', 'gabah'])],
            'susut_persen' => [...$percent, 'min:0', 'max:99.99'],
            'rendemen_persen' => ['bail', 'required_if:bentuk_hasil,gabah', 'nullable', 'numeric', 'regex:/\A[0-9]{1,3}(?:\.[0-9]{1,2})?\z/', 'gt:0', 'max:100'],
            'ubah_harga_persen' => [...$percent, 'min:-100', 'max:1000'],
            'ubah_biaya_persen' => [...$percent, 'min:-100', 'max:1000'],
            'ubah_hasil_persen' => [...$percent, 'min:-100', 'max:1000'],
            'biaya_tambahan' => $money,
        ];
        $validator = Validator::make($inputs, $rules, [
            'komoditas.*' => 'Pilih komoditas yang tersedia.', 'daerah.*' => 'Pilih wilayah pantauan yang tersedia.',
            'biaya_panen.*' => 'Masukkan rupiah bulat dari 0 hingga 9.999.999.999 tanpa pemisah ribuan.',
            'rincian.*.regex' => 'Biaya harus berupa rupiah bulat dari 0 hingga 9.999.999.999.',
            'jumlah_kg.required' => 'Masukkan jumlah panen layak jual.',
            'jumlah_kg.regex' => 'Masukkan jumlah yang positif, maksimal 99.999.999,99 kg, dengan hingga dua angka desimal.',
            'jumlah_kg.gt' => 'Jumlah panen layak jual harus lebih dari 0 kg.',
            'tambahan_keuntungan.*' => 'Masukkan persentase dari 0 hingga 9.999,99 dengan hingga dua angka desimal.',
            'susut_persen.*' => 'Susut harus 0–99,99% dengan paling banyak dua angka desimal.',
            'rendemen_persen.*' => 'Rendemen harus lebih dari 0 hingga 100%.',
            'harga_jual.*' => 'Harga jual harus berupa rupiah bulat 0–9.999.999.999.',
            'ubah_harga_persen.*' => 'Perubahan harga harus -100 hingga 1.000%.',
            'ubah_biaya_persen.*' => 'Perubahan biaya harus -100 hingga 1.000%.',
            'ubah_hasil_persen.*' => 'Perubahan hasil harus -100 hingga 1.000%.',
            'biaya_tambahan.*' => 'Biaya tambahan harus berupa rupiah bulat 0–9.999.999.999.',
        ]);
        $data = $validator->validate();
        if ($data['mode'] === 'terperinci') {
            $data['biaya_panen'] = (string) array_sum(array_map(intval(...), $data['rincian'] ?? []));
            if ((int) $data['biaya_panen'] > 9_999_999_999) {
                throw ValidationException::withMessages(['rincian' => 'Total rincian biaya maksimal Rp9.999.999.999.']);
            }
        }
        if ($data['bentuk_hasil'] === 'gabah' && ! str_starts_with($data['komoditas'], 'beras-')) {
            throw ValidationException::withMessages(['bentuk_hasil' => 'Konversi gabah hanya digunakan untuk komoditas beras.']);
        }
        if (self::saleableWeight($data)->isLessThan('0.01')) {
            throw ValidationException::withMessages(['jumlah_kg' => 'Hasil layak jual setelah susut dan konversi minimal 0,01 kg.']);
        }

        return $data;
    }

    /** @param array<string, mixed> $inputs */
    private static function saleableWeight(array $inputs): BigDecimal
    {
        $weight = BigDecimal::of((string) $inputs['jumlah_kg'])->multipliedBy(BigDecimal::of(100)->minus((string) $inputs['susut_persen']))->withPointMovedLeft(2);
        if ($inputs['bentuk_hasil'] === 'gabah') {
            $weight = $weight->multipliedBy((string) $inputs['rendemen_persen'])->withPointMovedLeft(2);
        }

        return $weight->toScale(2, RoundingMode::HalfUp);
    }

    /** @param array<string, mixed> $inputs
     * @return array{costPerKg: int, suggestedPrice: int, base: array{cost: int, weight: string, price: int, revenue: int, profit: int, breakEvenPrice: int|null, breakEvenKg: string|null, margin: string|null}, scenario: array{cost: int, weight: string, price: int, revenue: int, profit: int, breakEvenPrice: int|null, breakEvenKg: string|null, margin: string|null}}
     */
    public static function calculate(array $inputs): array
    {
        $weight = self::saleableWeight($inputs);
        $cost = BigDecimal::of((string) $inputs['biaya_panen']);
        $costPerKg = $cost->dividedBy($weight, 0, RoundingMode::HalfUp)->toInt();
        $suggested = $cost->multipliedBy(BigDecimal::of(100)->plus((string) $inputs['tambahan_keuntungan']))
            ->dividedBy($weight->multipliedBy(100), 0, RoundingMode::HalfUp)->toInt();
        $price = isset($inputs['harga_jual']) && $inputs['harga_jual'] !== '' ? (int) $inputs['harga_jual'] : $suggested;
        $base = self::outcome($cost, $weight, BigDecimal::of($price));
        $scenarioCost = $cost->multipliedBy(BigDecimal::of(100)->plus((string) $inputs['ubah_biaya_persen']))->withPointMovedLeft(2)
            ->plus((string) $inputs['biaya_tambahan'])->toScale(0, RoundingMode::HalfUp);
        $scenarioWeight = $weight->multipliedBy(BigDecimal::of(100)->plus((string) $inputs['ubah_hasil_persen']))->withPointMovedLeft(2)->toScale(2, RoundingMode::HalfUp);
        $scenarioPrice = BigDecimal::of($price)->multipliedBy(BigDecimal::of(100)->plus((string) $inputs['ubah_harga_persen']))->withPointMovedLeft(2)->toScale(0, RoundingMode::HalfUp);

        return ['costPerKg' => $costPerKg, 'suggestedPrice' => $suggested, 'base' => $base,
            'scenario' => self::outcome($scenarioCost, $scenarioWeight, $scenarioPrice)];
    }

    /** @return array{cost: int, weight: string, price: int, revenue: int, profit: int, breakEvenPrice: int|null, breakEvenKg: string|null, margin: string|null} */
    private static function outcome(BigDecimal $cost, BigDecimal $weight, BigDecimal $price): array
    {
        $revenue = $weight->multipliedBy($price)->toScale(0, RoundingMode::HalfUp);
        $profit = $revenue->minus($cost);
        if ($revenue->isGreaterThan('9007199254740991') || $cost->isGreaterThan('9007199254740991')) {
            throw ValidationException::withMessages(['jumlah_kg' => 'Nilai skenario terlalu besar. Kurangi berat, harga, atau persentase perubahan.']);
        }

        return ['cost' => $cost->toInt(), 'weight' => (string) $weight, 'price' => $price->toInt(),
            'revenue' => $revenue->toInt(), 'profit' => $profit->toInt(),
            'breakEvenPrice' => $weight->isZero() ? null : $cost->dividedBy($weight, 0, RoundingMode::Ceiling)->toInt(),
            'breakEvenKg' => $price->isZero() ? null : (string) $cost->dividedBy($price, 2, RoundingMode::Ceiling),
            'margin' => $revenue->isZero() ? null : (string) $profit->multipliedBy(100)->dividedBy($revenue, 2, RoundingMode::HalfUp)];
    }
}
