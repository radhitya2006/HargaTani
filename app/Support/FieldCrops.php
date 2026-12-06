<?php

namespace App\Support;

final class FieldCrops
{
    public const ALL = [
        'padi' => ['name' => 'Padi Sawah', 'typical_cycle_days' => 115],
        'bawang-merah' => ['name' => 'Bawang Merah', 'typical_cycle_days' => 65],
        'bawang-putih' => ['name' => 'Bawang Putih', 'typical_cycle_days' => 105],
        'cabai-rawit-merah' => ['name' => 'Cabai Rawit Merah', 'typical_cycle_days' => 120],
        'cabai-merah-besar' => ['name' => 'Cabai Merah Besar', 'typical_cycle_days' => 110],
        'cabai-merah-keriting' => ['name' => 'Cabai Merah Keriting', 'typical_cycle_days' => 110],
        'tomat' => ['name' => 'Tomat', 'typical_cycle_days' => 85],
        'jagung' => ['name' => 'Jagung', 'typical_cycle_days' => 100],
        'sayuran-daun' => ['name' => 'Sayuran Daun / Hortikultura', 'typical_cycle_days' => 45],
    ];

    public static function label(string $cropType): string
    {
        return self::ALL[$cropType]['name'] ?? ucfirst(str_replace('-', ' ', $cropType));
    }

    public static function typicalCycleDays(string $cropType): ?int
    {
        return self::ALL[$cropType]['typical_cycle_days'] ?? null;
    }
}
