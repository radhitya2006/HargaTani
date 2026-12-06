<?php

namespace App\Services;

use App\Models\NewsArticle;
use App\Models\NewsFeedStatus;
use App\Support\NewsTopics;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use UnexpectedValueException;

final class AgricultureNews
{
    public function refreshIfDue(): void
    {
        if (! config('news.refresh_on_visit')) {
            return;
        }
        $minutes = (int) config('news.refresh_minutes');
        $freshSources = NewsFeedStatus::query()->whereIn('source', array_keys(config('news.sources')))->where('checked_at', '>=', now()->subMinutes($minutes))->count();
        if ($freshSources === count(config('news.sources')) || ! Cache::add('news:visit-refresh', true, $minutes * 60)) {
            return;
        }
        try {
            $this->sync();
        } catch (RuntimeException) {
            // Another sync owns the lock; keep the last successful articles readable.
        }
    }

    /** @return array<string, array{ok: bool, count: int}> */
    public function sync(): array
    {
        $lock = Cache::lock('news:sync', 120);
        if (! $lock->get()) {
            throw new RuntimeException('Pembaruan berita masih berjalan. Coba lagi sebentar.');
        }
        try {
            $results = [];
            foreach (config('news.sources') as $key => $source) {
                $state = NewsFeedStatus::query()->firstOrNew(['source' => $key]);
                $state->checked_at = now();
                try {
                    $response = Http::withHeaders(['User-Agent' => 'HargaTani/1.0 RSS Reader', 'Accept' => 'application/rss+xml, application/xml, text/xml', 'Cache-Control' => 'no-cache', 'Pragma' => 'no-cache'])
                        ->withOptions(['allow_redirects' => false, 'stream' => true, 'read_timeout' => 8])->connectTimeout(3)->timeout(8)->get($source['feed']);
                    if (! $response->successful()) {
                        throw new UnexpectedValueException('Feed tidak berhasil diambil.');
                    }
                    $stream = $response->toPsrResponse()->getBody();
                    $xml = '';
                    try {
                        while (! $stream->eof()) {
                            $xml .= $stream->read(8192);
                            if (strlen($xml) > 2_000_000) {
                                throw new UnexpectedValueException('Feed terlalu besar.');
                            }
                        }
                    } finally {
                        $stream->close();
                    }
                    $items = $this->parse($xml, $key);
                    foreach ($items['articles'] as $data) {
                        $article = NewsArticle::query()->firstOrNew(['url_hash' => hash('sha256', $data['url'])]);
                        $article->fill($data)->save();
                    }
                    $state->fill(['succeeded_at' => now(), 'error' => null, 'items_seen' => $items['seen'], 'items_imported' => count($items['articles'])]);
                } catch (Throwable $exception) {
                    $state->error = 'Sumber belum berhasil diperbarui. Berita tersimpan tetap tersedia.';
                    Log::warning('Pembaruan RSS HargaTani gagal.', ['source' => $key, 'exception' => $exception::class]);
                }
                $state->save();
                $results[$key] = ['ok' => $state->error === null, 'count' => $state->items_imported];
            }

            return $results;
        } finally {
            $lock->release();
        }
    }

    /** @return array{articles: list<array<string, mixed>>, seen: int} */
    public function parse(string $xml, string $sourceKey): array
    {
        $source = config('news.sources.'.$sourceKey);
        if (! is_array($source) || strlen($xml) > 2_000_000 || preg_match('/<!\s*(?:DOCTYPE|ENTITY)\b/i', $xml)) {
            throw new UnexpectedValueException('Format feed tidak didukung.');
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $feed = simplexml_load_string($xml, options: LIBXML_NONET | LIBXML_NOCDATA);
            if ($feed === false || $feed->getName() !== 'rss' || ! isset($feed->channel)) {
                throw new UnexpectedValueException('Feed RSS tidak valid.');
            }
            $articles = [];
            $seen = 0;
            foreach ($feed->channel->item as $item) {
                if (++$seen > 200) {
                    break;
                }
                $title = $this->plain((string) $item->title, 300);
                $excerpt = $this->plain((string) $item->description, 300);
                $url = $this->safeUrl((string) $item->link, $source['hosts']);
                $date = trim((string) $item->pubDate);
                if ($title === '' || $url === null || ! preg_match('/\b\d{4}\b/', $date) || (! $source['focused'] && ! NewsTopics::relevant($title.' '.$excerpt))) {
                    continue;
                }
                try {
                    $published = CarbonImmutable::parse($date)->setTimezone(config('app.timezone'));
                } catch (Throwable) {
                    continue;
                }
                if ($published->isBefore(now()->subDays(120)) || $published->isAfter(now()->addHours(2))) {
                    continue;
                }
                $commodities = NewsTopics::commodities($title.' '.$excerpt);
                $image = null;
                $imageMarkup = (string) $item->description.' '.(string) $item->children('content', true)->encoded;
                if (preg_match('/<img\b[^>]*\bsrc\s*=\s*[\'"]([^\'"]+)[\'"]/i', $imageMarkup, $match)) {
                    $candidate = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    if (str_starts_with($candidate, '/') && ! str_starts_with($candidate, '//')) {
                        $candidate = $source['url'].$candidate;
                    }
                    $image = $this->safeUrl($candidate, $source['image_hosts']);
                }
                if (! $image && isset($item->enclosure['url'])) {
                    $image = $this->safeUrl((string) $item->enclosure['url'], $source['image_hosts']);
                }
                $articles[] = ['source' => $sourceKey, 'url' => $url, 'title' => $title, 'excerpt' => $excerpt, 'image_url' => $image,
                    'category' => NewsTopics::category($commodities), 'commodities' => $commodities, 'published_at' => $published, 'fetched_at' => now(),
                    'content_hash' => hash('sha256', $title."\n".$excerpt."\n".$published->toIso8601String())];
            }

            return ['articles' => $articles, 'seen' => min(200, $seen)];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function plain(string $html, int $limit): string
    {
        $text = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $text) ?? '';

        return Str::limit(Str::squish(strip_tags($text)), $limit, '…');
    }

    /** @param list<string> $hosts */
    private function safeUrl(string $url, array $hosts): ?string
    {
        $parts = parse_url(trim($url));
        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || ! isset($parts['host']) || ! in_array(strtolower($parts['host']), $hosts, true) || isset($parts['user']) || isset($parts['pass'])
            || (isset($parts['port']) && $parts['port'] !== 443) || strlen($url) > 2048 || empty($parts['path'])) {
            return null;
        }
        parse_str($parts['query'] ?? '', $query);
        $query = array_filter($query, fn (int|string $key): bool => is_int($key) || (! str_starts_with($key, 'utm_') && ! in_array($key, ['fbclid', 'gclid'], true)), ARRAY_FILTER_USE_KEY);

        return 'https://'.strtolower($parts['host']).$parts['path'].($query ? '?'.http_build_query($query) : '');
    }
}
