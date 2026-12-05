<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private User $farmer;

    private User $buyer;

    private Product $first;

    private Product $second;

    private Product $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-05 12:00', 'Asia/Makassar'));
        Http::preventStrayRequests();
        $this->farmer = User::factory()->create(['role' => Role::Petani]);
        $this->buyer = User::factory()->create(['role' => Role::Pembeli]);
        $this->first = $this->product($this->farmer, 'Cabai Pilihan');
        $this->second = $this->product($this->farmer, 'Produk Lain Milik Petani');
        $this->foreign = $this->product(User::factory()->create(['role' => Role::Petani]), 'Produk Rahasia Akun Lain');
    }

    private function product(User $owner, string $name): Product
    {
        return Product::forceCreate([
            'farmer_id' => $owner->id, 'name' => $name, 'commodity' => 'cabai-merah-besar',
            'description' => 'Produk uji', 'photo_path' => 'test.webp', 'price_per_kg' => 10000,
            'stock_kg' => '100.00', 'harvested_on' => '2026-12-01', 'district' => 'Tabanan',
            'pickup_location' => 'Lokasi uji', 'status' => 'aktif',
        ]);
    }

    private function order(Product $product, ?string $completedAt, int $total, string $quantity, OrderStatus $status = OrderStatus::Completed): Order
    {
        $order = Order::forceCreate([
            'product_id' => $product->id, 'farmer_id' => $product->farmer_id, 'buyer_id' => $this->buyer->id,
            'quantity_kg' => $quantity, 'price_per_kg' => 10000, 'total_price' => $total,
            'status' => $status, 'submission_token' => (string) Str::uuid(),
            'created_at' => '2026-10-01 08:00:00', 'updated_at' => '2026-12-05 09:00:00',
        ]);
        if ($completedAt !== null) {
            $order->statusChanges()->create(['status' => $status, 'actor_id' => $this->buyer->id, 'created_at' => $completedAt]);
        }

        return $order;
    }

    private function sales(): void
    {
        $sale = $this->order($this->first, '2026-12-02 10:00:00', 25000, '2.50');
        $sale->statusChanges()->create(['status' => OrderStatus::Completed, 'actor_id' => $this->buyer->id, 'created_at' => '2026-12-04 10:00:00']);
        $this->order($this->first, '2026-12-03 10:00:00', 12500, '1.25');
        $this->order($this->second, '2026-12-03 10:00:00', 37500, '3.75');
        $this->order($this->first, '2026-11-02 10:00:00', 12500, '1.25');
        $this->order($this->second, '2026-11-03 10:00:00', 37500, '3.75');
        $this->order($this->foreign, '2026-12-03 10:00:00', 900000, '90.00');
        $this->order($this->first, '2026-12-02 11:00:00', 500000, '50.00', OrderStatus::Cancelled);
        $this->order($this->first, null, 500000, '50.00', OrderStatus::Pending);
    }

    public function test_product_report_matches_dashboard_share_and_preserves_historical_prices(): void
    {
        $this->sales();
        $this->first->forceFill(['price_per_kg' => 55000, 'stock_kg' => '321.00', 'status' => 'arsip'])->save();
        $response = $this->actingAs($this->farmer)->get(route('petani.products.performance', $this->first))
            ->assertOk()->assertSeeText('Tanya performa produk')->assertSeeText('Harga saat ini')
            ->assertDontSeeText($this->second->name)->assertDontSeeText($this->foreign->name)
            ->assertHeader('Cache-Control', 'no-store, private');
        $sales = $response->viewData('sales');
        $this->assertSame(37500, $sales['current']['revenue']);
        $this->assertSame(375, $sales['current']['quantity_units']);
        $this->assertSame(2, $sales['current']['orders']);
        $this->assertSame(12500, $sales['previous']['revenue']);
        $this->assertSame(50.0, $sales['share_percent']);
        $this->assertSame(25.0, $sales['previous_share_percent']);
        $this->assertSame($this->first->id, $sales['scope']['id']);
        $this->assertCount(1, $sales['products']);
        $this->assertArrayNotHasKey('largest_growth', $sales['facts']);
        $dashboard = $this->get(route('petani.dashboard'))->assertOk()->viewData('sales');
        $row = collect($dashboard['products'])->firstWhere('id', $this->first->id);
        $this->assertSame($row['revenue'], $sales['current']['revenue']);
        $this->assertSame($row['share'], $sales['share_percent']);
    }

    public function test_foreign_accounts_cannot_read_export_or_analyze_a_product(): void
    {
        $this->actingAs($this->farmer);
        $this->get(route('petani.products.performance', $this->foreign))->assertForbidden();
        $this->get(route('petani.products.performance.export', $this->foreign))->assertForbidden();
        $this->postJson(route('petani.products.performance.assistant', $this->foreign), ['question' => 'Jelaskan produk ini.'])->assertForbidden();
        foreach ([Role::Pembeli, Role::Admin] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(route('petani.products.performance', $this->first))->assertForbidden();
            $this->get(route('petani.products.performance.export', $this->first))->assertForbidden();
            $this->postJson(route('petani.products.performance.assistant', $this->first), ['question' => 'Jelaskan produk ini.'])->assertForbidden();
        }
        Http::assertNothingSent();
    }

    public function test_missing_products_guests_and_inactive_farmers_cannot_use_performance(): void
    {
        $this->get(route('petani.products.performance', $this->first))->assertRedirect(route('login'));
        $this->postJson(route('petani.products.performance.assistant', $this->first), ['question' => 'Jelaskan.'])->assertUnauthorized();
        $this->actingAs($this->farmer)->get('/petani/produk/999999999/performa')->assertNotFound();
        $this->farmer->is_active = false;
        $this->farmer->save();
        $this->get(route('petani.products.performance', $this->first))->assertRedirect(route('login'));
        Http::assertNothingSent();
    }

    public function test_unsold_products_show_zero_sales_and_do_not_invent_a_percentage_when_total_is_zero(): void
    {
        $this->first->forceFill(['status' => 'draf'])->save();
        $this->order($this->second, null, 50000, '5.00');
        $this->actingAs($this->farmer);
        $report = $this->get(route('petani.products.performance', $this->first))->assertOk()->viewData('sales');
        $this->assertSame(0, $report['current']['revenue']);
        $this->assertNull($report['share_percent']);
        $this->assertSame(0, $report['missing_history']);
        $this->postJson(route('petani.products.performance.assistant', $this->first), ['question' => 'Jelaskan produk ini.'])->assertOk()
            ->assertJsonPath('supported', false)->assertJsonPath('ai_generated', false)
            ->assertJsonPath('text', 'Belum ada pesanan selesai untuk dianalisis. Pilih periode lain.')
            ->assertJsonPath('evidence', [])->assertHeader('Cache-Control', 'no-store, private');
        $this->order($this->second, '2026-12-03 10:00:00', 50000, '5.00');
        $report = $this->get(route('petani.products.performance', $this->first))->assertOk()->viewData('sales');
        $this->assertSame(0.0, $report['share_percent']);
        Http::assertNothingSent();
    }

    public function test_product_csv_contains_only_that_product_and_uses_the_same_calendar_comparison(): void
    {
        $this->sales();
        $this->first->name = '=PRODUCT';
        $this->first->save();
        $response = $this->actingAs($this->farmer)->get(route('petani.products.performance.export', [
            'product' => $this->first->id, 'from' => '2026-12-01', 'to' => '2026-12-05', 'comparison' => 'calendar',
        ]))->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=PRODUCT", $csv);
        $this->assertStringContainsString('37500', $csv);
        $this->assertStringContainsString('2026-11-05', $csv);
        $this->assertStringNotContainsString($this->second->name, $csv);
        $this->assertStringNotContainsString($this->foreign->name, $csv);
        $this->assertStringNotContainsString($this->buyer->email, $csv);
    }

    public function test_unsupported_questions_receive_a_visible_template_without_fabricated_evidence(): void
    {
        $this->sales();
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'gemini-test']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [[
            'finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode([
                'supported' => false, 'explanation' => '', 'evidence_ids' => [],
            ])]]],
        ]]])]);
        $this->actingAs($this->farmer);
        foreach ([route('petani.sales.assistant'), route('petani.products.performance.assistant', $this->first)] as $url) {
            $this->postJson($url, ['period' => 'last30', 'question' => 'Bagaimana merawat cabai?'])
                ->assertOk()->assertJsonPath('supported', false)->assertJsonPath('ai_generated', false)
                ->assertJsonPath('evidence', [])->assertSee('Tanya Tani AI')
                ->assertHeader('Cache-Control', 'no-store, private');
        }
    }

    public function test_typed_questions_and_followups_are_forwarded_on_both_report_pages(): void
    {
        $this->sales();
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'gemini-test']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [[
            'finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode([
                'supported' => true, 'explanation' => 'Perubahan penjualan dapat dibaca bersama berat terjual. Penyebab eksternalnya belum diketahui dari laporan.',
                'evidence_ids' => ['sales', 'volume'],
            ])]]],
        ]]])]);
        $question = 'kok penjualan turun ya? apa yg bisa aku evaluasi?';
        $history = [['role' => 'user', 'content' => 'Tolong bahas penjualan periode ini.']];
        $this->actingAs($this->farmer);
        foreach ([route('petani.sales.assistant'), route('petani.products.performance.assistant', $this->first)] as $url) {
            $this->postJson($url, ['period' => 'last30', 'question' => $question, 'history' => $history])
                ->assertOk()->assertJsonPath('ai_generated', true)->assertJsonPath('evidence.1.label', 'Terjual');
        }
        Http::assertSentCount(2);
        Http::assertSent(function ($request) use ($question, $history): bool {
            $context = json_decode($request['contents'][0]['parts'][0]['text'], true);
            $instruction = $request['systemInstruction']['parts'][0]['text'];

            return $context['question'] === $question && $context['history_untrusted'] === $history
                && str_contains($instruction, 'Tombol pertanyaan hanya contoh')
                && str_contains($instruction, 'Jangan menolak seluruh pertanyaan evaluasi');
        });
    }

    public function test_ai_uses_only_the_requested_product_and_recomputes_its_contribution(): void
    {
        $this->sales();
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'gemini-test']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [[
            'finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode([
                'supported' => true, 'explanation' => 'Nilai penjualan produk ini meningkat dibandingkan periode pembanding.',
                'evidence_ids' => ['sales', 'contribution'],
            ])]]],
        ]]])]);
        $this->actingAs($this->farmer)->postJson(route('petani.products.performance.assistant', $this->first), [
            'question' => 'Jelaskan kontribusi produk ini.', 'product_id' => $this->second->id, 'revenue' => 999999999,
        ])->assertOk()->assertJsonPath('evidence.0.value', 'Rp37.500')
            ->assertJsonPath('evidence.1.value', '50,0%')->assertJsonPath('evidence.1.comparison', '25,0%')
            ->assertJsonPath('period.previous_from', '2026-11-01');
        Http::assertSent(function ($request): bool {
            $context = json_decode($request['contents'][0]['parts'][0]['text'], true);
            $json = json_encode($context);

            return str_contains($context['facts']['scope'], $this->first->name)
                && ! str_contains($json, $this->second->name) && ! str_contains($json, $this->foreign->name)
                && ! str_contains($json, $this->buyer->email) && ! str_contains($json, '999999999');
        });
    }
}
