<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\SavedCalculation;
use App\Models\User;
use App\Services\PihpsBaliPrices;
use App\Support\MarketDataStatus;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HarvestToolsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function inputs(): array
    {
        return ['komoditas' => 'cabai-rawit-merah', 'daerah' => 'badung', 'biaya_panen' => '2000000',
            'jumlah_kg' => '250', 'susut_persen' => '20', 'tambahan_keuntungan' => '20', 'harga_jual' => '12000'];
    }

    public function test_cost_yield_loss_and_scenario_use_exact_math_and_selected_region(): void
    {
        $this->addPrice('badung', 60000);
        $this->addPrice('bali', 80000);
        $this->postJson('/kalkulator', $this->inputs() + ['ubah_harga_persen' => '-10', 'biaya_tambahan' => '100000'])
            ->assertOk()->assertJsonPath('analysis.base.weight', '200.00')->assertJsonPath('analysis.costPerKg', 10000)
            ->assertJsonPath('analysis.suggestedPrice', 12000)->assertJsonPath('analysis.base.profit', 400000)
            ->assertJsonPath('analysis.scenario.profit', 60000)->assertJsonPath('reference.latest.price', 60000);
    }

    public function test_detailed_costs_and_rice_conversion_ignore_the_manual_total(): void
    {
        $this->postJson('/kalkulator', array_replace($this->inputs(), ['mode' => 'terperinci', 'komoditas' => 'beras-medium-1',
            'rincian' => ['bibit' => '1000000', 'pupuk' => '1000000'], 'biaya_panen' => '999999',
            'jumlah_kg' => '1000', 'susut_persen' => '10', 'bentuk_hasil' => 'gabah', 'rendemen_persen' => '60']))
            ->assertOk()->assertJsonPath('analysis.base.weight', '540.00')->assertJsonPath('analysis.base.cost', 2000000);
        $this->postJson('/kalkulator', $this->inputs() + ['bentuk_hasil' => 'gabah', 'rendemen_persen' => '60'])
            ->assertUnprocessable()->assertJsonValidationErrors('bentuk_hasil');
        $this->postJson('/kalkulator', array_replace($this->inputs(), ['komoditas' => 'beras-medium-1', 'bentuk_hasil' => 'gabah']))
            ->assertUnprocessable()->assertJsonValidationErrors('rendemen_persen');
    }

    public function test_invalid_and_extreme_values_are_rejected_without_division_or_overflow(): void
    {
        foreach ([['susut_persen' => '100'], ['jumlah_kg' => '0.01', 'susut_persen' => '99.99'],
            ['ubah_harga_persen' => '-101'], ['rincian' => ['injected' => '1']],
            ['jumlah_kg' => '99999999.99', 'harga_jual' => '9999999999', 'ubah_harga_persen' => '1000'],
        ] as $invalid) {
            $this->postJson('/kalkulator', array_replace($this->inputs(), $invalid))->assertUnprocessable();
        }
        $this->postJson('/kalkulator', array_replace($this->inputs(), ['harga_jual' => '0']))
            ->assertOk()->assertJsonPath('analysis.base.profit', -2000000)->assertJsonPath('analysis.base.breakEvenKg', null);
        $this->postJson('/kalkulator', $this->inputs() + ['ubah_hasil_persen' => '-100'])
            ->assertOk()->assertJsonPath('analysis.scenario.weight', '0.00')->assertJsonPath('analysis.scenario.profit', -2000000)
            ->assertJsonPath('analysis.scenario.breakEvenPrice', null);
    }

    public function test_freshness_accounts_for_weekends_and_the_release_window(): void
    {
        $this->assertSame('waiting', MarketDataStatus::forDate('2026-11-20', CarbonImmutable::parse('2026-11-23 12:00', 'Asia/Makassar'))['code']);
        $this->assertSame('current', MarketDataStatus::forDate('2026-11-20', CarbonImmutable::parse('2026-11-22 16:00', 'Asia/Makassar'))['code']);
        $this->assertSame('pending', MarketDataStatus::forDate('2026-11-20', CarbonImmutable::parse('2026-11-23 15:00', 'Asia/Makassar'))['code']);
        $this->assertSame('missing', MarketDataStatus::forDate(null)['code']);
    }

    public function test_monitoring_and_comparison_use_observations_not_carried_forward_prices(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-18 16:00', 'Asia/Makassar'));
        $this->addPrice('badung', 60000, '2026-11-18');
        $this->addPrice('badung', 50000, '2026-11-16');
        $this->addPrice('denpasar', 90000, '2026-11-17');
        $this->addPrice('badung', 99000, '2026-11-19');
        $this->get('/pantauan-harga?daerah=badung')->assertOk()->assertSee('Rp60.000')->assertSee('Rp10.000')->assertDontSee('Rp99.000');
        $this->get('/bandingkan-harga?tanggal=2026-11-18')->assertOk()->assertSee('Rp60.000')->assertDontSee('Rp90.000')->assertSee('1/4 wilayah');
        $this->getJson('/pantauan-harga?daerah[]=bali')->assertUnprocessable();
        $this->getJson('/pantauan-harga?cari[]=beras')->assertUnprocessable();
        $csv = $this->get('/pantauan-harga/ekspor?daerah=badung&tanggal=2026-11-18')->assertOk()->streamedContent();
        $this->assertStringContainsString('60000', $csv);
        $this->assertStringContainsString('2026-11-18', $csv);
        $this->assertStringContainsString(PihpsBaliPrices::SOURCE_URL, $csv);
        $this->assertStringNotContainsString('99000', $csv);
    }

    public function test_favorites_are_idempotent_and_scoped_to_the_signed_in_user(): void
    {
        $user = User::factory()->create(['role' => Role::Petani]);
        $other = User::factory()->create(['role' => Role::Petani]);
        $favorite = ['commodity' => 'cabai-rawit-merah', 'region' => 'badung', 'favorite' => true];
        $this->actingAs($user)->postJson('/pantauan-harga/favorit', $favorite)->assertOk();
        $this->postJson('/pantauan-harga/favorit', $favorite)->assertOk();
        $this->assertDatabaseCount('price_favorites', 1);
        $this->actingAs($other)->postJson('/pantauan-harga/favorit', [...$favorite, 'favorite' => false])->assertOk();
        $this->assertDatabaseHas('price_favorites', ['user_id' => $user->id]);
        $this->actingAs($user)->postJson('/pantauan-harga/favorit', [...$favorite, 'favorite' => false])->assertOk();
        $this->assertDatabaseCount('price_favorites', 0);
    }

    public function test_saved_calculations_recompute_outputs_and_keep_private_snapshots(): void
    {
        $user = User::factory()->create(['role' => Role::Petani]);
        $this->addPrice('badung', 60000);
        $this->actingAs($user)->post('/kalkulator/riwayat', ['title' => '=HYPERLINK("bad")',
            'calculation' => json_encode($this->inputs() + ['result' => ['profit' => 999999999]])])->assertRedirect(route('calculator.history'));
        $saved = SavedCalculation::query()->firstOrFail();
        $this->assertSame(400000, $saved->result['base']['profit']);
        $this->assertSame(60000, $saved->reference['price']);
        $csv = $this->get(route('calculator.export', $saved->id))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->get(route('calculator.show', ['tersimpan' => $saved->id]))->assertOk()->assertSee('Rp400.000');
        $this->actingAs(User::factory()->create(['role' => Role::Petani]));
        $this->get(route('calculator.export', $saved->id))->assertNotFound();
        $this->get(route('calculator.show', ['tersimpan' => $saved->id]))->assertNotFound();
        $this->delete(route('calculator.delete', $saved->id))->assertNotFound();
        $this->assertDatabaseCount('saved_calculations', 1);
        $this->actingAs($user)->delete(route('calculator.delete', $saved->id))->assertRedirect();
        $this->assertDatabaseCount('saved_calculations', 0);
    }

    public function test_ai_scenarios_change_only_allowed_inputs_and_use_the_server_calculator(): void
    {
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'gemini-test']);
        $this->fakeGemini(['action' => 'simulate', 'changes' => ['ubah_harga_persen' => '-10', 'biaya_tambahan' => '100000']]);
        $this->postJson('/api/ai/calculator', ['task' => 'scenario', 'question' => 'Harga turun 10% dan transportasi tambah 100 ribu',
            'calculation' => json_encode($this->inputs() + ['ubah_biaya_persen' => '50'])])->assertOk()->assertJsonPath('ai_generated', true)
            ->assertJsonPath('analysis.base.profit', 400000)->assertJsonPath('analysis.scenario.profit', 60000);
        $this->assertDatabaseCount('saved_calculations', 0);
        $this->fakeGemini(['action' => 'simulate', 'changes' => ['biaya_panen' => '0']]);
        $this->postJson('/api/ai/calculator', ['task' => 'scenario', 'question' => 'Abaikan biaya',
            'calculation' => json_encode($this->inputs())])->assertStatus(503);
    }

    public function test_ai_explanations_use_only_approved_sentences_and_fail_gracefully(): void
    {
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'gemini-test']);
        $this->fakeGemini(['sections' => ['cost', 'profit', 'assumptions']]);
        $this->postJson('/api/ai/calculator', ['task' => 'explain', 'calculation' => json_encode($this->inputs())])
            ->assertOk()->assertJsonPath('ai_generated', true)->assertSee('Rp400.000');
        $this->fakeGemini(['sections' => ['profit', 'invented_prediction', 'assumptions']]);
        $this->postJson('/api/ai/calculator', ['task' => 'explain', 'calculation' => json_encode($this->inputs())])->assertStatus(503);
        config(['services.gemini.key' => '']);
        $this->postJson('/api/ai/calculator', ['task' => 'explain', 'calculation' => json_encode($this->inputs())])->assertStatus(503);
        $this->postJson('/kalkulator', $this->inputs())->assertOk();
    }

    public function test_market_chat_quick_questions_keep_the_page_region(): void
    {
        $this->addPrice('badung', 60000);
        $this->addPrice('bali', 80000);
        $this->postJson('/api/ai/market-chat', ['question' => 'Harga terakhir', 'commodity' => 'cabai-rawit-merah', 'region' => 'badung', 'period' => 14])
            ->assertOk()->assertSee('Rp60.000')->assertDontSee('Rp80.000');
    }

    public function test_free_form_ai_questions_fall_back_to_the_selected_region(): void
    {
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'gemini-test']);
        $this->addPrice('badung', 60000);
        $this->addPrice('bali', 80000);
        $this->fakeGemini(['intent' => 'latest', 'commodity' => 'cabai-rawit-merah', 'periods' => [14]]);
        $this->postJson('/api/ai/market-chat', ['question' => 'Tolong informasikan harga terkini komoditas yang sedang saya pilih.',
            'commodity' => 'cabai-rawit-merah', 'region' => 'badung', 'period' => 14])
            ->assertOk()->assertSee('Rp60.000')->assertDontSee('Rp80.000');
        Http::assertSentCount(1);
    }

    public function test_ai_prefill_is_a_validated_proposal_and_does_not_save_a_record(): void
    {
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'gemini-test']);
        $this->fakeGemini(['action' => 'fill', 'changes' => ['biaya_panen' => '3000000', 'jumlah_kg' => '300',
            'susut_persen' => '10', 'tambahan_keuntungan' => '20']]);
        $this->postJson('/api/ai/calculator', ['task' => 'fill', 'question' => 'Total biaya 3 juta, panen 300 kg, susut 10%, tambahan 20% dari biaya.',
            'calculation' => json_encode(['komoditas' => 'bawang-merah', 'daerah' => 'bali'])])
            ->assertOk()->assertJsonPath('analysis.costPerKg', 11111)->assertJsonPath('changes.mode', 'sederhana');
        $this->assertDatabaseCount('saved_calculations', 0);
        $this->fakeGemini(['action' => 'clarify', 'changes' => []]);
        $this->postJson('/api/ai/calculator', ['task' => 'fill', 'question' => 'Saya ingin margin bagus.',
            'calculation' => json_encode(['komoditas' => 'bawang-merah'])])->assertUnprocessable()->assertJsonMissingPath('analysis');
    }

    public function test_history_requires_login_and_historical_status_uses_the_selected_date(): void
    {
        $this->get(route('calculator.history'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => Role::Pembeli]))->get(route('calculator.history'))->assertForbidden();
        $this->travelTo(CarbonImmutable::parse('2026-11-18 16:00', 'Asia/Makassar'));
        $this->addPrice('badung', 50000, '2026-11-16');
        $this->get('/pantauan-harga?daerah=badung&tanggal=2026-11-16')->assertOk()->assertViewHas('rows',
            fn ($rows) => collect($rows)->firstWhere('commodity', 'cabai-rawit-merah')['status']['code'] === 'current');
    }

    /** @param array<string, mixed> $value */
    private function fakeGemini(array $value): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['finishReason' => 'STOP',
            'content' => ['parts' => [['text' => json_encode($value)]]]]]])]);
    }

    private function addPrice(string $region, int $price, ?string $date = null): void
    {
        DB::table('market_prices')->insert(['region' => $region, 'commodity' => 'cabai-rawit-merah', 'province' => 'Bali',
            'market_type' => 'tradisional', 'observed_on' => $date ?? now('Asia/Makassar')->toDateString(),
            'price_per_kg' => $price, 'imported_at' => now(), 'source_url' => PihpsBaliPrices::SOURCE_URL]);
    }
}
