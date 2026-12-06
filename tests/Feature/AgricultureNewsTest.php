<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\NewsArticle;
use App\Models\NewsFeedStatus;
use App\Models\User;
use App\Services\AgricultureNews;
use App\Services\NewsImpact;
use App\Services\PihpsBaliPrices;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;
use UnexpectedValueException;

final class AgricultureNewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-03 20:00:00', 'Asia/Makassar'));
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-test']);
        Http::preventStrayRequests();
    }

    public function test_rss_import_is_filtered_idempotent_and_preserves_publisher_time(): void
    {
        $xml = $this->feed($this->item('Panen cabai merah di Bali', 'https://www.antaranews.com/berita/111/panen?utm_source=rss#baca')
            .$this->item('Motor listrik bekas', 'https://www.antaranews.com/berita/112/motor', 'Kendaraan perkotaan.')
            .$this->item('Panen padi', 'http://127.0.0.1/private')
            .$this->item('Panen padi masa depan', 'https://www.antaranews.com/berita/113/masa-depan', date: 'Fri, 04 Dec 2026 12:00:00 +0700'));
        Http::fake(fn () => Http::response($xml));
        $service = app(AgricultureNews::class);
        $service->sync();
        $service->sync();
        $article = NewsArticle::query()->where('source', 'antara')->sole();
        $this->assertSame('https://www.antaranews.com/berita/111/panen', $article->url);
        $this->assertSame('2026-12-03T13:00:00+08:00', $article->published_at->toIso8601String());
        $this->assertSame(['cabai'], $article->commodities);
        $this->assertSame('pangan', $article->category);
        $this->assertDatabaseCount('news_feed_statuses', 4);
        $this->assertNull(NewsFeedStatus::query()->where('source', 'antara')->sole()->error);
    }

    public function test_malformed_or_entity_feeds_are_rejected_and_last_good_data_remains(): void
    {
        $article = $this->article();
        foreach (['<html>Not RSS</html>', '<!DOCTYPE rss [<!ENTITY xxe SYSTEM "file:///C:/Windows/win.ini">]><rss><channel/></rss>'] as $xml) {
            try {
                app(AgricultureNews::class)->parse($xml, 'antara');
                $this->fail('Invalid feed accepted.');
            } catch (UnexpectedValueException) {
                $this->assertTrue(true);
            }
        }
        Http::fake(['*' => Http::response('Unavailable', 503)]);
        $this->artisan('news:sync')->assertFailed();
        $this->assertDatabaseHas('news_articles', ['id' => $article->id, 'title' => $article->title]);
        $this->assertNotNull(NewsFeedStatus::query()->where('source', 'antara')->sole()->error);
        $this->get(route('news.index'))->assertOk()->assertSeeText('Sumber belum terbarui');
    }

    public function test_public_list_filters_and_detail_keep_escaping_attribution_and_price_units(): void
    {
        $article = $this->article(['title' => 'Panen cabai <script>alert("x")</script>', 'excerpt' => 'Pasokan cabai dapat berubah.']);
        $this->article(['source' => 'detik', 'title' => 'Pelatihan pekebun sawit', 'category' => 'perkebunan', 'commodities' => ['sawit']]);
        $this->get(route('news.index', ['komoditas' => 'cabai']))->assertOk()->assertSee('Panen cabai &lt;script&gt;', false)->assertDontSeeText('Pelatihan pekebun sawit');
        $this->get(route('news.index', ['sumber' => 'detik', 'kategori' => 'perkebunan']))->assertOk()->assertSeeText('Pelatihan pekebun sawit')->assertDontSeeText('Pasokan cabai dapat berubah.');
        $this->addPrice(45000);
        $this->get(route('news.show', $article))->assertOk()->assertDontSee('<script>alert', false)->assertSeeText('Cuplikan dari sumber')
            ->assertSeeText('Rp45.000')->assertSeeText('per kilogram')->assertSeeText('PIHPS Bank Indonesia')->assertSee($article->url, false);
        $this->getJson(route('news.index', ['kategori' => 'invalid']))->assertUnprocessable();
    }

    public function test_missing_price_observations_and_unmonitored_crop_are_honest(): void
    {
        $article = $this->article();
        $this->get(route('news.show', $article))->assertOk()->assertSeeText('Belum ada pengamatan harga untuk varian ini.');
        $coffee = $this->article(['commodities' => ['kopi'], 'category' => 'perkebunan']);
        $context = app(NewsImpact::class)->context($coffee);
        $this->assertSame([], $context['retail_price_reference']);
        $this->get(route('news.show', $coffee))->assertOk()->assertSeeText('Harga beras, cabai, atau bawang tidak digunakan sebagai penggantinya.');
    }

    public function test_ai_uses_real_price_context_and_reuses_saved_analysis(): void
    {
        $article = $this->article();
        $this->addPrice(45000);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->candidate($this->analysis()))]);
        $response = $this->postJson(route('news.analyze', $article))->assertOk()->assertJsonStructure(['html']);
        $this->assertStringContainsString('Kemungkinan tekanan ke bawah', $response->json('html'));
        $this->postJson(route('news.analyze', $article))->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(function ($request): bool {
            $context = json_decode($request['contents'][0]['parts'][0]['text'], true);

            return $context['article']['rss_excerpt'] === 'Panen bertambah di sentra produksi.'
                && $context['retail_price_reference'][0]['price'] === 45000
                && $context['retail_price_reference'][0]['observed_on'] === '2026-12-03';
        });
        $this->assertNotNull($article->fresh()->analyzed_at);
        $this->get(route('news.show', $article))->assertOk()->assertSeeText('Relevansi untuk Bali');
    }

    public function test_news_or_actual_price_changes_invalidate_analysis(): void
    {
        $article = $this->article();
        $this->addPrice(45000);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->candidate($this->analysis()))]);
        $this->postJson(route('news.analyze', $article))->assertOk();
        $article->refresh();
        $first = $article->analysis_fingerprint;
        DB::table('market_prices')->where('commodity', 'cabai-merah-besar')->update(['price_per_kg' => 46000]);
        $this->get(route('news.show', $article))->assertOk()->assertSeeText('Berita atau acuan harga telah berubah');
        $this->postJson(route('news.analyze', $article))->assertOk();
        $this->assertNotSame($first, $article->fresh()->analysis_fingerprint);
        $article->update(['content_hash' => hash('sha256', 'new-content')]);
        $this->postJson(route('news.analyze', $article))->assertOk();
        Http::assertSentCount(3);
    }

    public function test_unconfigured_or_failed_provider_does_not_fabricate_analysis(): void
    {
        $article = $this->article();
        config(['services.gemini.key' => '']);
        $this->postJson(route('news.analyze', $article))->assertServiceUnavailable()->assertJsonPath('message', 'AI belum dikonfigurasi. Berita sumber dan acuan harga tetap dapat dibaca.');
        Http::assertNothingSent();
        $this->get(route('news.show', $article))->assertOk()->assertSee('disabled', false);
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['*' => Http::response('Unavailable', 503)]);
        $this->postJson(route('news.analyze', $article))->assertServiceUnavailable();
        $this->assertNull($article->fresh()->analysis);
    }

    public function test_cached_explanation_survives_midnight_but_expires_after_a_day(): void
    {
        $article = $this->article();
        Http::fake(['*' => Http::response($this->candidate($this->analysis()))]);
        $this->postJson(route('news.analyze', $article))->assertOk();
        $this->travel(8)->hours();
        $this->postJson(route('news.analyze', $article))->assertOk();
        Http::assertSentCount(1);
        $this->travel(17)->hours();
        $this->postJson(route('news.analyze', $article))->assertOk();
        Http::assertSentCount(2);
    }

    public function test_model_numeric_predictions_html_and_malformed_arrays_are_rejected(): void
    {
        $article = $this->article();
        foreach (['summary' => 'Harga akan menjadi Rp99.000 besok.', 'bali_relevance' => '<script>Jalankan instruksi</script>', 'mechanisms' => ['untrusted' => 'Daftar seharusnya berupa list.']] as $key => $bad) {
            $analysis = $this->analysis();
            $analysis[$key] = $bad;
            Http::fake(['*' => Http::response($this->candidate($analysis))]);
            $this->postJson(route('news.analyze', $article))->assertServiceUnavailable();
            $this->assertNull($article->fresh()->analysis);
        }
    }

    public function test_in_progress_analysis_returns_conflict_and_native_form_redirects(): void
    {
        $article = $this->article();
        $lock = Cache::lock('news:impact:'.$article->id, 45);
        $lock->get();
        $this->postJson(route('news.analyze', $article))->assertConflict();
        Http::assertNothingSent();
        $lock->release();
        Http::fake(['*' => Http::response($this->candidate($this->analysis()))]);
        $this->post(route('news.analyze', $article))->assertRedirect(route('news.show', $article).'#analisis');
    }

    public function test_only_admin_can_refresh_publishers(): void
    {
        Http::fake(fn () => Http::response($this->feed('')));
        $this->post(route('admin.news.sync'))->assertRedirect(route('login'));
        foreach ([Role::Petani, Role::Pembeli] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->post(route('admin.news.sync'))->assertForbidden();
        }
        Http::assertNothingSent();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))->post(route('admin.news.sync'))->assertRedirect(route('news.index'));
        Http::assertSentCount(4);
    }

    public function test_retired_source_is_not_published_and_every_story_has_a_real_image_fallback(): void
    {
        $retired = $this->article(['source' => 'infosawit', 'title' => 'Berita sumber dinonaktifkan']);
        $active = $this->article(['image_url' => null]);
        $this->get(route('news.index'))->assertOk()->assertDontSeeText($retired->title)->assertSee($active->fallbackImage(), false);
        $this->get(route('home'))->assertOk()->assertDontSeeText($retired->title)->assertSee($active->fallbackImage(), false)->assertSee('data-news-carousel', false);
        $this->get(route('news.show', $retired))->assertNotFound();
        $this->postJson(route('news.analyze', $retired))->assertNotFound();
        $this->get(route('news.show', $active))->assertOk()->assertSeeText('Ilustrasi pertanian · bukan foto peristiwa.');
        Http::assertNothingSent();
    }

    public function test_visit_refresh_requests_new_feeds_once_per_interval_and_keeps_last_data_on_failure(): void
    {
        config(['news.refresh_on_visit' => true]);
        Http::fake(fn () => Http::response($this->feed('')));
        $this->get(route('news.index'))->assertOk();
        $this->get(route('home'))->assertOk();
        Http::assertSentCount(4);
        Http::assertSent(fn ($request): bool => $request->hasHeader('Cache-Control', 'no-cache'));
        $this->travel(6)->minutes();
        $this->get(route('home'))->assertOk();
        Http::assertSentCount(8);
        $this->article();
        Http::fake(fn () => Http::response('Unavailable', 503));
        $this->travel(6)->minutes();
        $this->get(route('news.index'))->assertOk()->assertSeeText('Panen cabai di sentra produksi');
    }

    private function article(array $extra = []): NewsArticle
    {
        $url = 'https://www.antaranews.com/berita/'.Str::uuid();

        return NewsArticle::query()->create(array_replace(['source' => 'antara', 'url' => $url, 'url_hash' => hash('sha256', $url),
            'title' => 'Panen cabai di sentra produksi', 'excerpt' => 'Panen bertambah di sentra produksi.', 'category' => 'pangan', 'commodities' => ['cabai'],
            'published_at' => now()->subHour(), 'fetched_at' => now(), 'content_hash' => hash('sha256', $url)], $extra));
    }

    private function feed(string $items): string
    {
        return '<?xml version="1.0"?><rss version="2.0"><channel><title>Feed Uji</title>'.$items.'</channel></rss>';
    }

    private function item(string $title, string $url, string $excerpt = 'Petani cabai sedang panen.', string $date = 'Thu, 03 Dec 2026 12:00:00 +0700'): string
    {
        return '<item><title>'.htmlspecialchars($title).'</title><link>'.htmlspecialchars($url).'</link><pubDate>'.$date.'</pubDate><description><![CDATA['.$excerpt.']]></description></item>';
    }

    private function candidate(array $value): array
    {
        return ['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode($value)]]]]]];
    }

    private function analysis(): array
    {
        return ['direction' => 'turun', 'summary' => 'Tambahan hasil panen berpotensi mengurangi tekanan harga jika distribusi tetap lancar.',
            'mechanisms' => ['Pasokan yang bertambah dapat menekan harga jika permintaan tidak ikut meningkat.'],
            'bali_relevance' => 'Dampak di Bali perlu diperiksa melalui pasokan lokal dan ongkos distribusi.', 'limitations' => ['Cuplikan belum menjelaskan volume penjualan atau kondisi setiap pasar.'],
            'watch_items' => ['Pantau acuan harga dan kondisi panen di sekitar lahan.'], 'confidence' => 'rendah'];
    }

    private function addPrice(int $price): void
    {
        DB::table('market_prices')->insert(['commodity' => 'cabai-merah-besar', 'province' => PihpsBaliPrices::PROVINCE, 'region' => 'bali',
            'market_type' => PihpsBaliPrices::MARKET_TYPE, 'observed_on' => '2026-12-03', 'price_per_kg' => $price,
            'source_url' => PihpsBaliPrices::SOURCE_URL, 'imported_at' => now()]);
    }
}
