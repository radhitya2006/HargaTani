<?php

namespace App\Support;

final class PriceCommodities
{
    public const DEFAULT = 'bawang-merah';

    public const ALL_OPTION = 'all';

    public const PERIODS = [14, 30, 90];

    public const FEATURED = ['bawang-merah', 'cabai-merah-besar', 'cabai-rawit-merah'];

    // PIHPS reports these variants per kg. Cooking oil is excluded because it is per litre.
    public const ALL = [
        'bawang-merah' => ['name' => 'Bawang Merah Ukuran Sedang', 'tone' => 'shallot'],
        'bawang-putih' => ['name' => 'Bawang Putih Ukuran Sedang', 'tone' => 'shallot'],
        'cabai-merah-besar' => ['name' => 'Cabai Merah Besar', 'tone' => 'chili'],
        'cabai-merah-keriting' => ['name' => 'Cabai Merah Keriting', 'tone' => 'chili'],
        'cabai-rawit-hijau' => ['name' => 'Cabai Rawit Hijau', 'tone' => 'tomato'],
        'cabai-rawit-merah' => ['name' => 'Cabai Rawit Merah', 'tone' => 'tomato'],
        'beras-bawah-1' => ['name' => 'Beras Kualitas Bawah I', 'tone' => 'rice'],
        'beras-bawah-2' => ['name' => 'Beras Kualitas Bawah II', 'tone' => 'rice'],
        'beras-medium-1' => ['name' => 'Beras Kualitas Medium I', 'tone' => 'rice'],
        'beras-medium-2' => ['name' => 'Beras Kualitas Medium II', 'tone' => 'rice'],
        'beras-super-1' => ['name' => 'Beras Kualitas Super I', 'tone' => 'rice'],
        'beras-super-2' => ['name' => 'Beras Kualitas Super II', 'tone' => 'rice'],
        'daging-ayam-ras' => ['name' => 'Daging Ayam Ras Segar', 'tone' => 'poultry'],
        'daging-sapi-1' => ['name' => 'Daging Sapi Kualitas 1', 'tone' => 'meat'],
        'daging-sapi-2' => ['name' => 'Daging Sapi Kualitas 2', 'tone' => 'meat'],
        'telur-ayam-ras' => ['name' => 'Telur Ayam Ras Segar', 'tone' => 'egg'],
        'gula-premium' => ['name' => 'Gula Pasir Kualitas Premium', 'tone' => 'sugar'],
        'gula-lokal' => ['name' => 'Gula Pasir Lokal', 'tone' => 'sugar'],
    ];

    /** @return array<string, array{name: string, tone: string}> */
    public static function featured(): array
    {
        return array_intersect_key(self::ALL, array_flip(self::FEATURED));
    }
}
