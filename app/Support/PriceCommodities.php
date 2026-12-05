<?php

namespace App\Support;

final class PriceCommodities
{
    public const DEFAULT = 'bawang-merah';

    public const ALL_OPTION = 'all';

    public const PERIODS = [14, 30, 90];

    public const FEATURED = ['bawang-merah', 'cabai-merah-besar', 'cabai-rawit-merah'];

    // Crop commodities reported per kg by PIHPS; animal products, sugar and oil are outside this catalogue.
    public const ALL = [
        'bawang-merah' => ['name' => 'Bawang Merah Ukuran Sedang', 'tone' => 'shallot', 'image' => 'shallot.webp'],
        'bawang-putih' => ['name' => 'Bawang Putih Ukuran Sedang', 'tone' => 'garlic', 'image' => 'garlic.webp'],
        'cabai-merah-besar' => ['name' => 'Cabai Merah Besar', 'tone' => 'chili', 'image' => 'garden.webp'],
        'cabai-merah-keriting' => ['name' => 'Cabai Merah Keriting', 'tone' => 'chili', 'image' => 'garden.webp'],
        'cabai-rawit-hijau' => ['name' => 'Cabai Rawit Hijau', 'tone' => 'green-chilli', 'image' => 'green-chilli.webp'],
        'cabai-rawit-merah' => ['name' => 'Cabai Rawit Merah', 'tone' => 'tomato', 'image' => 'cabai-rawit-merah.png'],
        'beras-bawah-1' => ['name' => 'Beras Kualitas Bawah I', 'tone' => 'rice', 'image' => 'rice.webp'],
        'beras-bawah-2' => ['name' => 'Beras Kualitas Bawah II', 'tone' => 'rice', 'image' => 'rice.webp'],
        'beras-medium-1' => ['name' => 'Beras Kualitas Medium I', 'tone' => 'rice', 'image' => 'rice.webp'],
        'beras-medium-2' => ['name' => 'Beras Kualitas Medium II', 'tone' => 'rice', 'image' => 'rice.webp'],
        'beras-super-1' => ['name' => 'Beras Kualitas Super I', 'tone' => 'rice', 'image' => 'rice.webp'],
        'beras-super-2' => ['name' => 'Beras Kualitas Super II', 'tone' => 'rice', 'image' => 'rice.webp'],
    ];

    /** @return array<string, array{name: string, tone: string, image: string}> */
    public static function featured(): array
    {
        return array_intersect_key(self::ALL, array_flip(self::FEATURED));
    }
}
