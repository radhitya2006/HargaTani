<?php

namespace App\Support;

final class NewsTopics
{
    public const CATEGORIES = ['pangan' => 'Pangan & hortikultura', 'perkebunan' => 'Perkebunan', 'pertanian' => 'Pertanian umum'];

    public const COMMODITIES = ['beras' => 'Beras / padi', 'cabai' => 'Cabai', 'bawang-merah' => 'Bawang merah', 'bawang-putih' => 'Bawang putih', 'jagung' => 'Jagung', 'kedelai' => 'Kedelai', 'sawit' => 'Kelapa sawit', 'kopi' => 'Kopi', 'kakao' => 'Kakao', 'tebu' => 'Tebu', 'kelapa' => 'Kelapa', 'karet' => 'Karet'];

    /** @return list<string> */
    public static function commodities(string $text): array
    {
        $patterns = ['beras' => 'beras|padi|gabah', 'cabai' => 'cabai|cabe', 'bawang-merah' => 'bawang merah', 'bawang-putih' => 'bawang putih', 'jagung' => 'jagung', 'kedelai' => 'kedelai', 'sawit' => 'sawit|cpo', 'kopi' => 'kopi', 'kakao' => 'kakao|cokelat', 'tebu' => 'tebu', 'kelapa' => 'kelapa(?!\s+sawit)', 'karet' => 'karet'];

        return array_keys(array_filter($patterns, fn (string $pattern): bool => preg_match('/\b(?:'.$pattern.')\b/iu', $text) === 1));
    }

    public static function relevant(string $text): bool
    {
        return self::commodities($text) !== [] || preg_match('/\b(?:pertanian|perkebunan|petani|pekebun|pangan|panen|hortikultura|pupuk|irigasi|bulog|swasembada|agroindustri)\b/iu', $text) === 1;
    }

    /** @param list<string> $commodities */
    public static function category(array $commodities): string
    {
        if (array_intersect($commodities, ['beras', 'cabai', 'bawang-merah', 'bawang-putih', 'jagung', 'kedelai']) !== []) {
            return 'pangan';
        }

        return array_intersect($commodities, ['sawit', 'kopi', 'kakao', 'tebu', 'kelapa', 'karet']) !== [] ? 'perkebunan' : 'pertanian';
    }

    /** @param list<string> $commodities
     * @return list<string>
     */
    public static function priceCodes(array $commodities): array
    {
        return array_keys(array_filter(PriceCommodities::ALL, function (array $item, string $code) use ($commodities): bool {
            return (in_array('beras', $commodities, true) && str_starts_with($code, 'beras-'))
                || (in_array('cabai', $commodities, true) && str_starts_with($code, 'cabai-'))
                || in_array($code, array_intersect($commodities, ['bawang-merah', 'bawang-putih']), true);
        }, ARRAY_FILTER_USE_BOTH));
    }
}
