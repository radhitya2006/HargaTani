<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\FarmerSales;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class FarmerSalesDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $farmer;

    private User $buyer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-05 12:00', 'Asia/Makassar'));
        Http::preventStrayRequests();
        $this->farmer = User::factory()->create(['role' => Role::Petani]);
        $this->buyer = User::factory()->create(['role' => Role::Pembeli]);
        $this->product = Product::forceCreate([
            'farmer_id' => $this->farmer->id, 'name' => 'Cabai Uji', 'commodity' => 'cabai-merah-besar',
            'description' => 'Produk pengujian', 'photo_path' => 'test.webp', 'price_per_kg' => 10000,
            'stock_kg' => '100.00', 'harvested_on' => '2026-12-01', 'district' => 'Tabanan',
            'pickup_location' => 'Lokasi uji', 'status' => 'aktif',
        ]);
    }

    private function order(OrderStatus $status, ?string $completedAt, string $quantity = '2.50', int $total = 25000): Order
    {
        $order = Order::forceCreate([
            'product_id' => $this->product->id, 'farmer_id' => $this->farmer->id, 'buyer_id' => $this->buyer->id,
            'quantity_kg' => $quantity, 'price_per_kg' => 10000, 'total_price' => $total,
            'status' => $status, 'submission_token' => (string) Str::uuid(),
            'created_at' => '2026-10-01 08:00:00', 'updated_at' => '2026-12-05 09:00:00',
        ]);
        if ($completedAt !== null) {
            $order->statusChanges()->create(['status' => OrderStatus::Completed, 'actor_id' => $this->buyer->id, 'created_at' => $completedAt]);
        }

        return $order;
    }

    private function data(): array
    {
        return ['from' => '2026-12-01', 'to' => '2026-12-05', 'question' => 'Bagaimana penjualan saya?'];
    }

    public function test_sales_use_completion_history_and_owner_not_creation_update_or_unfinished_orders(): void
    {
        $sale = $this->order(OrderStatus::Completed, '2026-12-01 00:00:00');
        // A duplicate status event must not double-count the same order.
        $sale->statusChanges()->create(['status' => OrderStatus::Completed, 'actor_id' => $this->buyer->id, 'created_at' => '2026-12-02 10:00:00']);
        $this->order(OrderStatus::Completed, '2026-12-05 23:59:59', '1.25', 12500);
        $this->order(OrderStatus::Completed, '2026-11-30 23:59:59', '5.00', 50000);
        foreach ([OrderStatus::Pending, OrderStatus::Accepted, OrderStatus::Cancelled, OrderStatus::Rejected] as $status) {
            $this->order($status, null);
        }
        $this->order(OrderStatus::Completed, null);
        $outside = $this->order(OrderStatus::Completed, '2026-12-03 12:00:00', '99.00', 990000);
        $outside->farmer_id = User::factory()->create(['role' => Role::Petani])->id;
        $outside->save();
        $report = FarmerSales::report($this->farmer->id, CarbonImmutable::parse('2026-12-01', 'Asia/Makassar'), CarbonImmutable::parse('2026-12-05', 'Asia/Makassar'));
        $this->assertSame(37500, $report['current']['revenue']);
        $this->assertSame(375, $report['current']['quantity_units']);
        $this->assertSame(2, $report['current']['orders']);
        $this->assertSame(18750, $report['current']['average']);
        $this->assertSame(50000, $report['previous']['revenue']);
        $this->assertSame(-25.0, $report['change_percent']);
        $this->assertSame(1, $report['missing_history']);
        $this->assertSame(5, count($report['daily']));
        $this->assertSame(37500, array_sum(array_column($report['daily'], 'revenue')));
        $this->actingAs($this->farmer)->get('/petani/dashboard?from=2026-12-01&to=2026-12-05')
            ->assertOk()->assertSeeText('Rp37.500')->assertSeeText('Kontribusi produk')
            ->assertSeeText('Tanya laporan penjualan')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_empty_report_zero_baseline_and_invalid_periods_are_handled(): void
    {
        $this->actingAs($this->farmer);
        $this->get('/petani/dashboard')->assertOk()->assertSeeText('Belum ada pesanan selesai pada periode terpilih.');
        $this->postJson(route('petani.sales.assistant'), $this->data())->assertOk()
            ->assertJsonPath('supported', false)->assertJsonPath('ai_generated', false)
            ->assertJsonPath('text', 'Belum ada pesanan selesai untuk dianalisis. Pilih periode lain.')
            ->assertJsonPath('evidence', [])->assertHeader('Cache-Control', 'no-store, private');
        foreach ([['from' => '2026-12-04', 'to' => '2026-12-01'], ['from' => '2026-01-01'], ['to' => '2026-12-06'], ['from' => ['bad']]] as $invalid) {
            $this->getJson(route('petani.dashboard', $invalid))->assertUnprocessable();
        }
        $this->order(OrderStatus::Completed, '2026-12-03 10:00:00');
        $this->get('/petani/dashboard?from=2026-12-01&to=2026-12-05')->assertOk()
            ->assertViewHas('sales', fn ($sales): bool => $sales['change_percent'] === null);
        Http::assertNothingSent();
    }

    public function test_buyer_admin_and_guests_cannot_use_private_sales_endpoints(): void
    {
        $this->postJson(route('petani.sales.assistant'), $this->data())->assertUnauthorized();
        foreach ([Role::Pembeli, Role::Admin] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->postJson(route('petani.sales.assistant'), $this->data())->assertForbidden();
            $this->get(route('petani.sales.export'))->assertForbidden();
        }
        Http::assertNothingSent();
    }

    public function test_period_presets_match_the_report_and_export_while_unknown_presets_are_rejected(): void
    {
        $this->actingAs($this->farmer);
        foreach ([
            ['last30', '2026-11-06', '2026-12-05'],
            ['this_month', '2026-12-01', '2026-12-05'],
            ['last_month', '2026-11-01', '2026-11-30'],
        ] as [$preset, $from, $to]) {
            $this->get(route('petani.dashboard', ['period' => $preset]))->assertOk()
                ->assertViewHas('sales', fn ($sales): bool => $sales['from'] === $from && $sales['to'] === $to);
            $csv = $this->get(route('petani.sales.export', ['period' => $preset]))->assertOk()->streamedContent();
            $this->assertStringContainsString($from, $csv);
            $this->assertStringContainsString($to, $csv);
        }
        $this->getJson(route('petani.dashboard', ['period' => 'unknown']))->assertUnprocessable();
    }

    public function test_csv_matches_report_and_neutralizes_spreadsheet_formula_names(): void
    {
        $this->product->name = '=HYPERLINK("bad")';
        $this->product->save();
        $this->order(OrderStatus::Completed, '2026-12-03 10:00:00');
        $response = $this->actingAs($this->farmer)->get(route('petani.sales.export', ['from' => '2026-12-01', 'to' => '2026-12-05']))->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('25000', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('2026-12-03', $csv);
    }

    public function test_month_to_date_uses_matching_calendar_dates_and_excludes_the_gap(): void
    {
        $this->order(OrderStatus::Completed, '2026-12-03 10:00:00');
        $this->order(OrderStatus::Completed, '2026-11-03 10:00:00', '5.00', 50000);
        $this->order(OrderStatus::Completed, '2026-11-30 10:00:00', '9.00', 90000);
        $response = $this->actingAs($this->farmer)->get(route('petani.dashboard'))->assertOk();
        $sales = $response->viewData('sales');
        $this->assertSame('2026-12-01', $sales['from']);
        $this->assertSame('2026-11-01', $sales['previous_from']);
        $this->assertSame('2026-11-05', $sales['previous_to']);
        $this->assertSame(25000, $sales['current']['revenue']);
        $this->assertSame(50000, $sales['previous']['revenue']);
        $this->assertSame('2026-11-03', $sales['daily'][2]['previous_date']);
        $this->assertSame(50000, $sales['daily'][2]['previous_revenue']);
        $csv = $this->get(route('petani.sales.export', [
            'from' => $sales['from'], 'to' => $sales['to'], 'comparison' => $sales['comparison'],
        ]))->assertOk()->streamedContent();
        $this->assertStringContainsString('2026-11-05', $csv);
        $this->assertStringNotContainsString('90000', $csv);
        $this->getJson(route('petani.dashboard', ['from' => '2026-11-06', 'to' => '2026-12-05', 'comparison' => 'calendar']))->assertUnprocessable();
    }

    public function test_calendar_comparisons_handle_short_months_leap_years_and_year_boundaries(): void
    {
        $this->actingAs($this->farmer);
        foreach ([
            ['2024-03-31', 'this_month', '2024-02-01', '2024-02-29', 31, 29],
            ['2026-03-05', 'last_month', '2026-01-01', '2026-01-31', 28, 31],
            ['2026-02-28', 'this_month', '2026-01-01', '2026-01-28', 28, 28],
            ['2026-01-05', 'this_month', '2025-12-01', '2025-12-05', 5, 5],
        ] as [$today, $preset, $previousFrom, $previousTo, $days, $previousDays]) {
            $this->travelTo(CarbonImmutable::parse($today.' 12:00', 'Asia/Makassar'));
            $response = $this->get(route('petani.dashboard', ['period' => $preset]))->assertOk();
            $sales = $response->viewData('sales');
            $this->assertSame($previousFrom, $sales['previous_from']);
            $this->assertSame($previousTo, $sales['previous_to']);
            $this->assertSame($days, $sales['days']);
            $this->assertSame($previousDays, $sales['previous_days']);
            $this->assertCount(max($days, $previousDays), $sales['daily']);
            $this->assertCount($days, array_unique(array_filter(array_column($sales['daily'], 'date'))));
            $this->assertCount($previousDays, array_unique(array_filter(array_column($sales['daily'], 'previous_date'))));
            if ($days !== $previousDays) {
                $last = $sales['daily'][max($days, $previousDays) - 1];
                $this->assertNull($last[$days < $previousDays ? 'date' : 'previous_date']);
                $this->assertNull($last[$days < $previousDays ? 'revenue' : 'previous_revenue']);
                $this->assertArrayHasKey('different_lengths', $sales['facts']);
            }
        }
    }

    public function test_short_month_sales_are_not_duplicated_and_daily_average_uses_calendar_days(): void
    {
        $this->travelTo(CarbonImmutable::parse('2024-03-31 12:00', 'Asia/Makassar'));
        $this->order(OrderStatus::Completed, '2024-02-29 10:00:00', '29.00', 290000);
        $this->order(OrderStatus::Completed, '2024-03-31 10:00:00', '31.00', 310000);
        $sales = $this->actingAs($this->farmer)->get(route('petani.dashboard'))->assertOk()->viewData('sales');
        $this->assertSame(290000, $sales['previous']['revenue']);
        $this->assertSame(310000, $sales['current']['revenue']);
        $this->assertSame(10000, $sales['current']['daily_average']);
        $this->assertSame(10000, $sales['previous']['daily_average']);
        $this->assertSame(290000, array_sum(array_column($sales['daily'], 'previous_revenue')));
        $this->assertNull($sales['daily'][29]['previous_revenue']);
        $this->assertNull($sales['daily'][30]['previous_revenue']);
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'gemini-test']);
        $sequence = Http::sequence();
        foreach ([['sales'], ['sales', 'daily_average']] as $evidence) {
            $sequence->push(['candidates' => [[
                'finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode([
                    'supported' => true, 'explanation' => 'Durasi kedua periode berbeda. Nilai penjualan per hari tercatat sama.', 'evidence_ids' => $evidence,
                ])]]],
            ]]]);
        }
        Http::fake(['generativelanguage.googleapis.com/*' => $sequence]);
        foreach ([['sales'], ['sales', 'daily_average']] as $evidence) {
            $response = $this->postJson(route('petani.sales.assistant'), [
                'from' => $sales['from'], 'to' => $sales['to'], 'comparison' => $sales['comparison'], 'question' => 'Apakah penjualan membaik?',
            ]);
            if (count($evidence) === 1) {
                $response->assertStatus(503);
            } else {
                $response->assertOk()->assertJsonPath('evidence.1.label', 'Penjualan per hari')
                    ->assertJsonPath('evidence.1.value', 'Rp10.000')->assertJsonPath('evidence.1.comparison', 'Rp10.000');
            }
        }
    }

    public function test_ai_receives_only_own_recomputed_facts_and_returns_server_evidence(): void
    {
        $this->order(OrderStatus::Completed, '2026-12-03 10:00:00');
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'gemini-test']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [[
            'finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode([
                'supported' => true, 'explanation' => 'Penjualan tercatat pada periode terpilih. Data pembanding belum tersedia.', 'evidence_ids' => ['sales', 'orders'],
            ])]]],
        ]]])]);
        $this->actingAs($this->farmer)->postJson(route('petani.sales.assistant'), $this->data() + [
            'farmer_id' => $this->buyer->id, 'revenue' => 999999999, 'comparison' => 'calendar',
        ])->assertOk()->assertJsonPath('ai_generated', true)->assertSee('Rp25.000')
            ->assertJsonPath('evidence.0.label', 'Penjualan')->assertJsonPath('evidence.0.value', 'Rp25.000')
            ->assertJsonPath('evidence.0.comparison', 'Rp0')
            ->assertJsonPath('period.previous_from', '2026-11-01')->assertJsonPath('period.previous_to', '2026-11-05');
        Http::assertSent(function ($request): bool {
            $context = json_decode($request['contents'][0]['parts'][0]['text'], true);
            $encoded = json_encode($context);

            return str_contains($context['facts']['sales'], 'Rp25.000')
                && ! str_contains($encoded, $this->buyer->email)
                && ! str_contains($encoded, '999999999');
        });
    }

    public function test_ai_invalid_evidence_fabricated_numbers_and_provider_failure_are_rejected(): void
    {
        $this->order(OrderStatus::Completed, '2026-12-03 10:00:00');
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'gemini-test']);
        $this->actingAs($this->farmer);
        foreach ([
            ['supported' => true, 'explanation' => 'Pendapatan Rp999999.', 'evidence_ids' => ['sales']],
            ['supported' => true, 'explanation' => 'Penjualan meningkat.', 'evidence_ids' => ['unknown']],
            ['supported' => true, 'explanation' => '<script>bad</script>', 'evidence_ids' => ['sales']],
            ['supported' => true, 'explanation' => 'Penjualan meningkat.', 'evidence_ids' => ['limits']],
        ] as $reply) {
            Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [[
                'finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode($reply)]]],
            ]]])]);
            $this->postJson(route('petani.sales.assistant'), $this->data())->assertStatus(503);
        }
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([], 503)]);
        $this->postJson(route('petani.sales.assistant'), $this->data())->assertStatus(503);
        $this->get('/petani/dashboard')->assertOk();
    }
}
