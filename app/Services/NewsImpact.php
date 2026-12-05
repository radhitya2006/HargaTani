<?php

namespace App\Services;

use App\Models\NewsArticle;
use App\Support\MarketPriceSeries;
use App\Support\NewsTopics;
use App\Support\PriceCommodities;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class NewsImpact
{
    public const DIRECTIONS = ['naik' => 'Kemungkinan tekanan ke atas', 'turun' => 'Kemungkinan tekanan ke bawah', 'campuran' => 'Kemungkinan dampak beragam', 'belum_jelas' => 'Dampak harga belum jelas'];

    /** @return array<string, mixed> */
    public function context(NewsArticle $article): array
    {
        $prices = [];
        foreach (NewsTopics::priceCodes($article->commodities) as $code) {
            $series = MarketPriceSeries::forCommodity($code);
            $prices[] = ['code' => $code, 'name' => PriceCommodities::ALL[$code]['name'], 'region' => 'Bali', 'unit' => 'Rp/kg',
                'price' => $series['latest']['price'] ?? null, 'observed_on' => ($series['latest']['date'] ?? null)?->toDateString(),
                'previous_price' => $series['previous']['price'] ?? null, 'previous_observed_on' => ($series['previous']['date'] ?? null)?->toDateString(),
                'is_stale' => $series['isStale'], 'source' => 'PIHPS Bank Indonesia'];
        }

        return ['article' => ['title' => $article->title, 'rss_excerpt' => $article->excerpt, 'source' => config('news.sources.'.$article->source.'.name'),
            'published_at' => $article->published_at->toIso8601String(), 'content_hash' => $article->content_hash,
            'scope' => $article->source === 'antara-bali' ? 'Kanal Bali; lokasi kejadian tetap harus dilihat pada cuplikan.' : 'Kanal nasional; dampak ke Bali belum tentu langsung.',
            'commodity_labels' => array_intersect_key(NewsTopics::COMMODITIES, array_flip($article->commodities))],
            'retail_price_reference' => $prices, 'today_wita' => now('Asia/Makassar')->toDateString(), 'evidence_limit' => 'Judul dan cuplikan RSS saja, bukan artikel lengkap atau bukti kausalitas.'];
    }

    /** @param array<string, mixed> $context */
    public function fingerprint(array $context): string
    {
        // A midnight rollover alone does not invalidate an otherwise fresh explanation.
        // Price freshness flags and the explicit 24-hour limit still apply.
        unset($context['today_wita']);

        return hash('sha256', json_encode(['context' => $context, 'model' => config('services.gemini.model'), 'version' => 1], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /** @param array<string, mixed> $context */
    public function current(NewsArticle $article, array $context): bool
    {
        return $article->analysis !== null && $article->analysis_fingerprint === $this->fingerprint($context)
            && $article->analyzed_at?->isAfter(now()->subDay());
    }

    /** @return array<string, mixed> */
    public function generate(NewsArticle $article, GeminiAssistant $assistant): array
    {
        $context = $this->context($article);
        if ($article->analysis !== null && $this->current($article, $context)) {
            return $article->analysis;
        }
        if (! GeminiAssistant::available()) {
            throw new HttpException(503, 'AI belum dikonfigurasi. Berita sumber dan acuan harga tetap dapat dibaca.');
        }
        $lock = Cache::lock('news:impact:'.$article->id, 45);
        if (! $lock->get()) {
            throw new HttpException(409, 'Analisis berita ini sedang dibuat. Coba lagi sebentar.');
        }
        try {
            $article->refresh();
            $context = $this->context($article);
            if ($article->analysis !== null && $this->current($article, $context)) {
                return $article->analysis;
            }
            $fingerprint = $this->fingerprint($context);
            $analysis = $assistant->explainNewsImpact($context);
            if ($analysis === null) {
                throw new HttpException(503, 'AI belum berhasil menjelaskan berita ini. Coba lagi nanti; berita dan harga asli tetap tersedia.');
            }
            $article->refresh();
            if ($this->fingerprint($this->context($article)) !== $fingerprint) {
                throw new HttpException(409, 'Berita atau data harga baru saja berubah. Jalankan analisis kembali.');
            }
            $article->forceFill(['analysis' => $analysis, 'analysis_fingerprint' => $fingerprint, 'analysis_model' => config('services.gemini.model'), 'analyzed_at' => now()])->save();

            return $analysis;
        } finally {
            $lock->release();
        }
    }
}
