<?php

namespace App\Support;

use App\Enums\MarketChatIntent;
use App\Services\PihpsBaliPrices;
use Carbon\CarbonImmutable;

final class MarketRegionQuestion
{
    private const ONE_WEEK = '/\b(?:seminggu|sepekan|(?:1|satu)\s+(?:minggu|pekan))\s+(?:terakhir|belakangan)\b/iu';

    public static function asksForOneWeek(string $question): bool
    {
        return preg_match(self::ONE_WEEK, $question) === 1 && preg_match('/\b\d+\s+hari\b/iu', $question) !== 1;
    }

    public static function scope(string $question): ?string
    {
        $districts = self::districts($question);
        if (count($districts) === 1) {
            return $districts[0];
        }

        return $districts === [] && preg_match('/\b(?:daerah|wilayah|kota|kabupaten)\s+(?:mana(?:kah)?|termahal|termurah|tertinggi|terendah)\b|\bdi\s*mana(?:kah)?\b/iu', $question) === 1
            ? 'compare' : null;
    }

    /** @return list<string> */
    public static function districts(string $question): array
    {
        return array_values(array_filter(
            array_keys(PihpsBaliPrices::DISTRICTS),
            fn (string $region): bool => preg_match('/\b'.$region.'\b/iu', $question) === 1,
        ));
    }

    /** @return array{intent: MarketChatIntent, commodity: string, region: string, periods: list<int>, date: string|null}|null */
    public static function parse(string $question, string $region, string $defaultCommodity, int $defaultPeriod): ?array
    {
        // Leave date ranges and requests for forecasts or advice to the general classifier.
        $oneWeek = self::asksForOneWeek($question);
        $context = $oneWeek ? preg_replace(self::ONE_WEEK, '', $question) ?? $question : $question;
        if (preg_match('/\b(?:prediksi|prakiraan|besok|lusa|mendatang|kenapa|mengapa|penyebab|saran|tanggal|minggu|pekan|bulan|sejak|sampai|hingga|antara|bandingkan|dibanding|vs|selain|kecuali)\b|\b\d{1,4}[\/.-]\d{1,2}\b|\b(?:januari|februari|maret|april|mei|juni|juli|agustus|september|oktober|november|desember)\b/iu', $context) === 1) {
            return null;
        }
        if (preg_match('/\b(?:beras|bawang\s+putih|(?:cabai|cabe)\s+(?:merah\s+)?keriting|daging|ayam|sapi|telur|gula|minyak)\b/iu', $question) === 1) {
            return null;
        }
        $matches = [];
        foreach ([
            'bawang-merah' => '/\bbawang\s+merah\b/iu',
            'cabai-merah-besar' => '/\b(?:cabai|cabe)\s+(?:merah\s+besar|besar(?:\s+merah)?)\b/iu',
            'cabai-rawit-merah' => '/\b(?:cabai|cabe)\s+rawit\b(?!\s+hijau\b)(?:\s+merah)?/iu',
            'cabai-rawit-hijau' => '/\b(?:cabai|cabe)\s+rawit\s+hijau\b/iu',
        ] as $commodity => $pattern) {
            if (preg_match($pattern, $question) === 1) {
                $matches[] = $commodity;
            }
        }
        if (count($matches) > 1) {
            return null;
        }

        $intent = match (true) {
            preg_match('/\b(?:termahal|tertinggi|paling\s+(?:mahal|tinggi))\b/iu', $question) === 1 => MarketChatIntent::Maximum,
            preg_match('/\b(?:termurah|terendah|paling\s+(?:murah|rendah))\b/iu', $question) === 1 => MarketChatIntent::Minimum,
            preg_match('/\brata[\s-]+rata\b/iu', $question) === 1 => MarketChatIntent::Average,
            preg_match('/\b(?:rentang|kisaran|berkisar)\b/iu', $question) === 1 => MarketChatIntent::Range,
            preg_match('/\b(?:naik|turun|perubahan)\b/iu', $question) === 1 => MarketChatIntent::Change,
            preg_match('/\b(?:tren|ringkas|ringkasan)\b/iu', $question) === 1 => MarketChatIntent::Summary,
            preg_match('/\b(?:harga|berapa)\b/iu', $question) === 1 && $matches !== [] => MarketChatIntent::Latest,
            default => null,
        };
        if ($intent === null || ($region === 'compare' && ! in_array($intent, [MarketChatIntent::Maximum, MarketChatIntent::Minimum], true))) {
            return null;
        }
        if ($matches === [] && preg_match('/\b(?:cabai|cabe|bawang)\b/iu', $question) === 1) {
            return null;
        }

        $periods = $region === 'compare' ? [] : [$defaultPeriod];
        $date = null;
        if (preg_match('/\b(\d+(?:\s*(?:,\s*(?:dan\s+)?|dan\s+)\d+)*)\s+hari\b/iu', $question, $duration) === 1) {
            preg_match_all('/\d+/', $duration[1], $days);
            $periods = array_values(array_unique(array_map(intval(...), $days[0])));
            if ($periods === [] || count($periods) > 3 || ! array_all($periods, fn (int $days): bool => $days >= 1 && $days <= 90)) {
                return null;
            }
            sort($periods);
        } elseif ($oneWeek) {
            $periods = [7];
        } elseif (preg_match('/\b(hari\s+ini|kemarin)\b/iu', $question, $relative) === 1) {
            if (! in_array($intent, [MarketChatIntent::Latest, MarketChatIntent::Maximum, MarketChatIntent::Minimum], true)) {
                return null;
            }
            $today = CarbonImmutable::today('Asia/Makassar');
            $date = mb_strtolower($relative[1]) === 'kemarin' ? $today->subDay()->toDateString() : $today->toDateString();
        } elseif (preg_match('/\d|\bhari\b/iu', $question) === 1) {
            return null;
        }

        return ['intent' => $intent, 'commodity' => $matches[0] ?? $defaultCommodity, 'region' => $region, 'periods' => $periods, 'date' => $date];
    }
}
