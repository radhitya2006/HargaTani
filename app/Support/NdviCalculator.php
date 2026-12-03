<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

final class NdviCalculator
{
    public const SIGNIFICANT_DELTA_THRESHOLD = 0.08;

    /**
     * Deterministic NDVI formula: (B08 - B04) / (B08 + B04).
     */
    public static function calculate(float $b08Nir, float $b04Red): float
    {
        if ($b08Nir < 0.0 || $b04Red < 0.0) {
            throw new InvalidArgumentException('Nilai reflektansi band B08 dan B04 tidak boleh negatif.');
        }

        $denominator = $b08Nir + $b04Red;
        if ($denominator <= 0.0) {
            throw new InvalidArgumentException('Penjumlahan B08 + B04 harus lebih besar dari nol untuk menghitung NDVI.');
        }

        $ndvi = ($b08Nir - $b04Red) / $denominator;
        $clamped = max(-1.0, min(1.0, $ndvi));

        return round($clamped, 4);
    }

    /**
     * Normalize raw Sentinel-2 L2A digital number (0..10000) or surface reflectance (0..1) into 0..1.
     */
    public static function normalizeBandValue(float $value): float
    {
        if ($value < 0.0) {
            throw new InvalidArgumentException('Nilai band tidak boleh negatif.');
        }

        $normalized = $value > 1.0 ? $value / 10_000.0 : $value;
        if ($normalized > 1.0) {
            throw new InvalidArgumentException('Nilai reflektansi band melebihi rentang 0–1 (atau 0–10.000).');
        }

        return round($normalized, 6);
    }

    /** @return array{code: string, label: string, tone: string, summary: string} */
    public static function classify(float $ndvi): array
    {
        return match (true) {
            $ndvi < 0.15 => [
                'code' => 'sangat_rendah',
                'label' => 'Kehijauan Sangat Rendah',
                'tone' => 'warning',
                'summary' => 'Sinyal kehijauan vegetasi sangat rendah. Periksa umur tanaman, tutupan awan, dan kondisi lapangan.',
            ],
            $ndvi < 0.30 => [
                'code' => 'rendah',
                'label' => 'Kehijauan Rendah',
                'tone' => 'warning',
                'summary' => 'Sinyal kehijauan rendah. Bandingkan dengan fase tanam dan catatan pemeriksaan lapangan.',
            ],
            $ndvi < 0.50 => [
                'code' => 'sedang',
                'label' => 'Kehijauan Sedang',
                'tone' => 'neutral',
                'summary' => 'Sinyal kehijauan sedang. Perhatikan perubahan antarobservasi dan kondisi tanaman secara langsung.',
            ],
            $ndvi < 0.70 => [
                'code' => 'baik',
                'label' => 'Kehijauan Tinggi',
                'tone' => 'success',
                'summary' => 'Sinyal kehijauan tinggi. Nilai ini tidak memastikan kesehatan tanaman atau kesuburan tanah.',
            ],
            default => [
                'code' => 'sangat_lebat',
                'label' => 'Kehijauan Sangat Tinggi',
                'tone' => 'success',
                'summary' => 'Sinyal kehijauan sangat tinggi. Cocokkan dengan fase tanam dan pemeriksaan lapangan.',
            ],
        };
    }

    /** @return array{status: string, label: string, age_days: int|null} */
    public static function freshness(?CarbonImmutable $observedOn, ?CarbonImmutable $asOf = null): array
    {
        if ($observedOn === null) {
            return ['status' => 'empty', 'label' => 'Belum ada data satelit', 'age_days' => null];
        }

        $today = ($asOf ?? CarbonImmutable::today('Asia/Makassar'))->startOfDay();
        $ageDays = max(0, (int) $observedOn->startOfDay()->diffInDays($today, false));

        return match (true) {
            $ageDays <= 5 => ['status' => 'fresh', 'label' => "Baru ({$ageDays} hari lalu)", 'age_days' => $ageDays],
            $ageDays <= 14 => ['status' => 'moderate', 'label' => "Cukup baru ({$ageDays} hari lalu)", 'age_days' => $ageDays],
            default => ['status' => 'stale', 'label' => "Sudah {$ageDays} hari lalu", 'age_days' => $ageDays],
        };
    }

    public static function isSignificantChange(?float $previousNdvi, float $currentNdvi): bool
    {
        if ($previousNdvi === null) {
            return false;
        }

        if (abs($currentNdvi - $previousNdvi) >= self::SIGNIFICANT_DELTA_THRESHOLD) {
            return true;
        }

        return self::classify($previousNdvi)['code'] !== self::classify($currentNdvi)['code'];
    }
}
