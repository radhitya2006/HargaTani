<?php

namespace App\Http\Controllers;

use App\Enums\MarketChatIntent;
use App\Models\MarketPrice;
use App\Services\GeminiAssistant;
use App\Services\PihpsBaliPrices;
use App\Support\MarketRegionComparison;
use App\Support\MarketRegionQuestion;
use App\Support\MarketTrend;
use App\Support\PriceCommodities;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/** @phpstan-import-type Stats from MarketTrend */
final class MarketChatController extends Controller
{
    public function __invoke(Request $request, GeminiAssistant $assistant): JsonResponse
    {
        $request->validate([
            'question' => ['required', 'string', 'max:300'],
            'commodity' => ['sometimes', 'required', Rule::in([PriceCommodities::ALL_OPTION, ...array_keys(PriceCommodities::ALL)])],
            'period' => ['sometimes', 'required', 'integer', Rule::in(PriceCommodities::PERIODS)],
            'region' => ['sometimes', 'required', Rule::in(array_keys(PihpsBaliPrices::REGIONS))],
        ], [
            'question.required' => 'Tulis pertanyaan tentang harga pasar.',
            'question.max' => 'Pertanyaan maksimal 300 karakter.',
        ]);

        $question = $request->string('question')->toString();
        $commodity = $request->string('commodity', PriceCommodities::ALL_OPTION)->toString();
        $period = $request->integer('period', PriceCommodities::PERIODS[0]);
        $selectedRegion = $request->string('region', 'bali')->toString();
        $regionalScope = MarketRegionQuestion::scope($question);
        $quick = MarketChatIntent::fromQuickQuestion($question, $period);
        $query = $quick === null
            ? (($regionalScope === null ? null : MarketRegionQuestion::parse($question, $regionalScope, $commodity, $period))
                ?? $assistant->classifyMarketQuestion($question, $commodity, $period, $regionalScope, $selectedRegion))
            : [
                'intent' => $quick,
                'commodity' => in_array($quick, [MarketChatIntent::Maximum, MarketChatIntent::Minimum], true)
                    ? PriceCommodities::ALL_OPTION : $commodity,
                'periods' => [$period],
                'date' => null,
                'region' => $selectedRegion,
            ];

        if ($query === null) {
            return response()->json(['message' => 'Chatbot belum bisa menjawab. Coba lagi atau gunakan pertanyaan cepat.'], 503);
        }

        $date = $query['date'];
        if ($date !== null && $date > CarbonImmutable::today('Asia/Makassar')->toDateString()) {
            $formatted = CarbonImmutable::parse($date, 'Asia/Makassar')->settings(['locale' => 'id'])->translatedFormat('j F Y');

            return $this->reply("Tanggal {$formatted} belum tiba. Pilih hari ini atau tanggal sebelumnya.");
        }

        $region = $query['region'];
        $intent = $query['intent'];
        $regions = $query['regions'] ?? [];
        $commodities = $query['commodities'] ?? [];
        $start = $query['start_date'] ?? null;
        $end = $query['end_date'] ?? null;
        if ($start !== null && $end !== null
            && ($start > $end || $end > CarbonImmutable::today('Asia/Makassar')->toDateString()
                || CarbonImmutable::parse($end)->subDays(89)->toDateString() > $start)) {
            return $this->reply('Pilih rentang maksimal 90 hari dengan tanggal awal dan akhir yang sudah berlalu atau jatuh hari ini.');
        }
        if (! in_array($intent, [MarketChatIntent::Unclear, MarketChatIntent::Unsupported, MarketChatIntent::OtherFilter], true)
            && ($regions !== [] || $commodities !== [] || $start !== null
                || ($region === 'compare' && ! in_array($intent, [MarketChatIntent::Maximum, MarketChatIntent::Minimum], true)))) {
            if ($intent === MarketChatIntent::OnDate && $date === null && $start === null) {
                return $this->reply('Sebutkan tanggal yang ingin diperiksa.');
            }

            return $this->answerSelections(
                $intent,
                $commodities ?: ($query['commodity'] === PriceCommodities::ALL_OPTION ? array_keys(PriceCommodities::ALL) : [$query['commodity']]),
                $regions ?: ($region === 'compare' ? array_keys(PihpsBaliPrices::DISTRICTS) : [$region]),
                $query['periods'],
                $period,
                $start ?? $date,
                $end ?? $date,
            );
        }
        if ($region === 'compare' && in_array($query['intent'], [MarketChatIntent::Maximum, MarketChatIntent::Minimum], true)) {
            return $this->compareRegions($query['intent'], $query['commodity'], $query['periods'], $date);
        }
        if ($region !== 'compare' && ($date !== null || $query['intent'] === MarketChatIntent::OnDate)) {
            return $this->answerOnDate($query['intent'], $query['commodity'], $date, $region);
        }

        return match ($query['intent']) {
            MarketChatIntent::OtherFilter => $this->reply('Sebutkan komoditas dan daerah yang ingin dibandingkan.'),
            MarketChatIntent::Unclear, MarketChatIntent::Unsupported => $this->reply(
                'Tanyakan harga PIHPS untuk Provinsi Bali, Denpasar, Singaraja, Badung, atau Tabanan. Coba “Harga cabai rawit di Badung hari ini?” atau “Daerah mana yang harga bawang merahnya paling mahal?”.',
            ),
            default => $this->answer($query['intent'], $query['commodity'], $query['periods'] ?: [$period], $region),
        };
    }

    /**
     * @param  non-empty-list<string>  $commodities
     * @param  non-empty-list<string>  $regions
     * @param  list<int>  $periods
     */
    private function answerSelections(MarketChatIntent $intent, array $commodities, array $regions, array $periods, int $defaultPeriod, ?string $start, ?string $end): JsonResponse
    {
        $today = CarbonImmutable::today('Asia/Makassar');
        $usesLatestDate = in_array($intent, [MarketChatIntent::Latest, MarketChatIntent::Minimum, MarketChatIntent::Maximum], true);
        if ($start === null && $periods === [] && $usesLatestDate) {
            $latest = MarketPrice::query()->pihpsBali($commodities, $regions)
                ->where('price_per_kg', '>', 0)->where('observed_on', '<=', $today->toDateString())->max('observed_on');
            if (! is_string($latest)) {
                return $this->reply('Belum ada pengamatan PIHPS untuk komoditas dan daerah yang dipilih.');
            }
            $start = $end = $latest;
        }
        $windows = $start !== null && $end !== null
            ? [['period' => null, 'start' => $start, 'end' => $end]]
            : array_map(fn (int $days): array => [
                'period' => $days, 'start' => $today->subDays($days - 1)->toDateString(), 'end' => $today->toDateString(),
            ], $periods ?: [$defaultPeriod]);

        $intent = $intent === MarketChatIntent::OnDate ? MarketChatIntent::Latest : $intent;
        $extreme = match ($intent) {
            MarketChatIntent::Maximum => 'maximum',
            MarketChatIntent::Minimum => 'minimum',
            default => null,
        };
        $results = [];
        foreach (MarketTrend::forSelections($commodities, $regions, $windows) as $index => $regionalSeries) {
            $available = [];
            $missing = [];
            foreach ($regionalSeries as $region => $series) {
                foreach ($series as $commodity => $stats) {
                    $label = PriceCommodities::ALL[$commodity]['name'].' · '.PihpsBaliPrices::REGIONS[$region]['name'];
                    if ($stats['count'] > 0) {
                        $available[$label] = $stats;
                    } else {
                        $missing[] = $label;
                    }
                }
            }
            $values = $extreme !== null ? array_filter(array_column($available, $extreme), is_int(...)) : [];
            if ($values !== []) {
                $best = $extreme === 'maximum' ? max($values) : min($values);
                $available = array_filter($available, fn (array $stats): bool => $stats[$extreme] === $best);
            }
            $items = [];
            foreach ($available as $label => $stats) {
                $items[] = [
                    'commodity_name' => $label, 'text' => $this->answerText($intent, $stats),
                    'observed_on' => $this->observationDate($intent, $stats),
                ];
            }
            $result = $windows[$index] + ['items' => $items, 'missing' => $missing];
            $prices = array_filter(array_column($available, 'latest_price'), is_int(...));
            if ($intent === MarketChatIntent::Latest && count($prices) === 2 && $missing === []
                && count(array_unique(array_column($available, 'last_observation'))) === 1) {
                [$first, $second] = array_values($prices);
                $result['detail'] = 'Selisih harga '.MarketTrend::rupiah(abs($first - $second)).' per kg.';
            }
            $results[] = $result;
        }

        return response()->json(['text' => 'Berikut hasil dari pengamatan PIHPS.', 'reference' => null, 'results' => $results])
            ->header('Cache-Control', 'private, no-store');
    }

    /** @param list<int> $periods */
    private function compareRegions(MarketChatIntent $intent, string $commodity, array $periods, ?string $date): JsonResponse
    {
        if ($commodity === PriceCommodities::ALL_OPTION) {
            return $this->reply('Sebutkan satu komoditas yang ingin dibandingkan antardaerah, misalnya cabai rawit merah.');
        }
        $highest = $intent === MarketChatIntent::Maximum;
        $name = PriceCommodities::ALL[$commodity]['name'];
        $results = MarketRegionComparison::forCommodity($commodity, $periods, $date, $highest);
        if ($results === []) {
            return $this->reply("Belum ada pengamatan PIHPS untuk {$name} di daerah pantauan Bali.");
        }

        $direction = $highest ? 'tertinggi' : 'terendah';

        return response()->json([
            'text' => "Harga {$direction} {$name} di daerah pantauan PIHPS Bali.",
            'reference' => null,
            'results' => $results,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function answerOnDate(MarketChatIntent $intent, string $commodity, ?string $date, string $region): JsonResponse
    {
        if ($date === null) {
            return $this->reply('Sebutkan satu tanggal yang valid, misalnya 20 November 2026.');
        }

        $formatted = CarbonImmutable::parse($date, 'Asia/Makassar')->settings(['locale' => 'id'])->translatedFormat('j F Y');
        $commodities = $commodity === PriceCommodities::ALL_OPTION ? array_keys(PriceCommodities::ALL) : [$commodity];
        $prices = MarketPrice::query()->pihpsBali($commodities, $region)->where('observed_on', $date)
            ->where('price_per_kg', '>', 0)->pluck('price_per_kg', 'commodity');
        $best = match ($intent) {
            MarketChatIntent::Maximum => $prices->max(),
            MarketChatIntent::Minimum => $prices->min(),
            default => null,
        };
        $available = [];
        $missing = [];
        foreach ($commodities as $slug) {
            $name = PriceCommodities::ALL[$slug]['name'];
            $price = $prices->get($slug);
            if ($price === null) {
                $missing[] = $name;
            } elseif ($best === null || (int) $price === (int) $best) {
                $available[] = $name.' '.MarketTrend::rupiah((int) $price).' per kg';
            }
        }

        $subject = match ($intent) {
            MarketChatIntent::Maximum => 'Harga tertinggi',
            MarketChatIntent::Minimum => 'Harga terendah',
            default => 'Harga',
        };
        $text = $available === []
            ? "Belum ada pengamatan PIHPS pada {$formatted} untuk ".implode(', ', $missing).'.'
            : "{$subject} PIHPS pada {$formatted} adalah ".implode(', ', $available).'.';
        if ($available !== [] && $missing !== []) {
            $text .= ' Belum ada pengamatan untuk '.implode(', ', $missing).'.';
        }

        return $this->reply($text, [
            'commodity' => $commodity,
            'commodity_name' => PriceCommodities::ALL[$commodity]['name'] ?? 'Semua komoditas',
            'region_name' => PihpsBaliPrices::REGIONS[$region]['name'],
            'start' => $date,
            'end' => $date,
            'count' => $prices->count(),
            'source_url' => PihpsBaliPrices::SOURCE_URL,
        ]);
    }

    /** @param non-empty-list<int> $periods */
    private function answer(MarketChatIntent $intent, string $commodity, array $periods, string $region): JsonResponse
    {
        $isMarketWide = $commodity === PriceCommodities::ALL_OPTION;
        if (! $isMarketWide && count($periods) === 1) {
            $stats = MarketTrend::forCommodity($commodity, $periods[0], $region);
            $reference = Arr::only($stats, ['commodity', 'start', 'end', 'count', 'source_url']) + [
                'commodity_name' => PriceCommodities::ALL[$commodity]['name'],
                'region_name' => PihpsBaliPrices::REGIONS[$region]['name'],
                'observed_on' => $this->observationDate($intent, $stats),
            ];

            return $this->reply($this->answerText($intent, $stats), $reference);
        }

        $commodities = $isMarketWide ? array_keys(PriceCommodities::ALL) : [$commodity];
        $extreme = match ($intent) {
            MarketChatIntent::Maximum => 'maximum',
            MarketChatIntent::Minimum => 'minimum',
            default => null,
        };
        $results = [];
        foreach (MarketTrend::forPeriods($commodities, $periods, $region) as $days => $series) {
            $available = array_filter($series, fn (array $stats): bool => $stats['count'] > 0);
            $missing = array_diff_key($series, $available);
            $ranked = $isMarketWide && $extreme !== null ? array_column($available, $extreme) : [];
            if ($ranked !== []) {
                $best = $extreme === 'maximum' ? max($ranked) : min($ranked);
                $available = array_filter($available, fn (array $stats): bool => $stats[$extreme] === $best);
            }

            $items = [];
            foreach ($available as $slug => $stats) {
                $items[] = [
                    'commodity' => $slug,
                    'commodity_name' => PriceCommodities::ALL[$slug]['name'],
                    'text' => $this->answerText($intent, $stats),
                    'observed_on' => $this->observationDate($intent, $stats),
                ];
            }
            $window = $series[$commodities[0]];
            $results[] = [
                'period' => $days,
                'region_name' => PihpsBaliPrices::REGIONS[$region]['name'],
                'start' => $window['start'],
                'end' => $window['end'],
                'items' => $items,
                'missing' => array_map(fn (string $slug): string => PriceCommodities::ALL[$slug]['name'], array_keys($missing)),
            ];
        }

        $heading = match (true) {
            $isMarketWide && $extreme === 'maximum' => 'Komoditas termahal berdasarkan harga tertinggi yang tercatat.',
            $isMarketWide && $extreme === 'minimum' => 'Komoditas termurah berdasarkan harga terendah yang tercatat.',
            default => 'Berikut hasil dari pengamatan PIHPS.',
        };

        return response()->json(['text' => $heading, 'reference' => null, 'results' => $results])
            ->header('Cache-Control', 'private, no-store');
    }

    /** @param Stats $stats */
    private function observationDate(MarketChatIntent $intent, array $stats): ?string
    {
        return match ($intent) {
            MarketChatIntent::Minimum => $stats['minimum_date'],
            MarketChatIntent::Maximum => $stats['maximum_date'],
            default => null,
        };
    }

    /** @param Stats $stats */
    private function answerText(MarketChatIntent $intent, array $stats): string
    {
        $latest = $stats['latest_price'];
        $latestDate = $stats['last_observation'];
        $minimum = $stats['minimum'];
        $maximum = $stats['maximum'];
        $average = $stats['average'];
        if ($latest === null || $latestDate === null || $minimum === null || $maximum === null || $average === null) {
            return 'Belum ada pengamatan PIHPS untuk komoditas dan periode ini.';
        }

        if ($intent === MarketChatIntent::Summary || $intent === MarketChatIntent::Change) {
            if ($stats['change'] === null) {
                return 'Perlu minimal dua pengamatan untuk melihat tren. Saat ini baru ada satu pengamatan dalam periode ini.';
            }
            $sections = MarketTrend::summarySections($stats['change'], $minimum, $maximum, $average);

            return $intent === MarketChatIntent::Change ? $sections['change'] : implode(' ', $sections);
        }

        return match ($intent) {
            MarketChatIntent::Latest => 'Harga terakhir '.MarketTrend::rupiah($latest).' per kg pada '
                .CarbonImmutable::parse($latestDate)->settings(['locale' => 'id'])->translatedFormat('j F Y').'.',
            MarketChatIntent::Average => 'Harga rata-rata '.MarketTrend::rupiah($average).' per kg.',
            MarketChatIntent::Minimum => 'Harga terendah '.MarketTrend::rupiah($minimum).' per kg.',
            MarketChatIntent::Maximum => 'Harga tertinggi '.MarketTrend::rupiah($maximum).' per kg.',
            MarketChatIntent::Range => 'Harga berkisar antara '.MarketTrend::rupiah($minimum).' dan '.MarketTrend::rupiah($maximum).' per kg.',
            default => throw new \LogicException('Unexpected market chat intent.'),
        };

    }

    /** @param array<string, int|string|null>|null $reference */
    private function reply(string $text, ?array $reference = null): JsonResponse
    {
        return response()->json(['text' => $text, 'reference' => $reference])
            ->header('Cache-Control', 'private, no-store');
    }
}
