<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\OrderReview;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\LocalReviewSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

final class ProductReviewInsightsTest extends TestCase
{
    use RefreshDatabase;

    private User $farmer;

    private User $buyer;

    private Product $product;

    private Product $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->farmer = User::factory()->create(['role' => Role::Petani]);
        $this->buyer = User::factory()->create(['role' => Role::Pembeli]);
        $this->product = $this->product($this->farmer, 'Cabai Pilihan');
        $this->foreign = $this->product(User::factory()->create(['role' => Role::Petani]), 'Produk Akun Lain');
    }

    private function product(User $farmer, string $name): Product
    {
        return Product::forceCreate([
            'farmer_id' => $farmer->id, 'name' => $name, 'commodity' => 'cabai-merah-besar',
            'description' => 'Hasil panen.', 'photo_path' => 'test.jpg', 'price_per_kg' => 25000,
            'stock_kg' => '10.00', 'harvested_on' => today()->toDateString(), 'district' => 'Tabanan',
            'pickup_location' => 'Pasar Tabanan', 'status' => 'aktif',
        ]);
    }

    private function order(?Product $product = null, OrderStatus $status = OrderStatus::Completed, ?string $token = null): Order
    {
        $product ??= $this->product;
        $order = Order::forceCreate([
            'product_id' => $product->id, 'farmer_id' => $product->farmer_id, 'buyer_id' => $this->buyer->id,
            'status' => $status, 'submission_token' => $token ?? (string) Str::uuid(),
            'quantity_kg' => '1.00', 'price_per_kg' => 25000, 'total_price' => 25000,
            'notes' => '[DEMO] Pesanan simulasi.',
        ]);
        if ($status === OrderStatus::Completed) {
            $order->statusChanges()->create(['status' => $status, 'actor_id' => $this->buyer->id, 'created_at' => now()->subDays(2)]);
        }

        return $order;
    }

    private function review(int $rating = 4, ?string $comment = 'Kemasan perlu lebih rapi.', ?Product $product = null): OrderReview
    {
        return $this->order($product)->review()->create(['rating' => $rating, 'comment' => $comment]);
    }

    private function page(Product $product): string
    {
        return route('petani.products.performance', ['product' => $product->id, 'tab' => 'reviews']);
    }

    private function endpoint(?Product $product = null): string
    {
        return route('petani.products.reviews.summary', $product ?? $this->product);
    }

    private function fakeReply(array $reply): void
    {
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-test']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [[
            'finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode($reply)]]],
        ]]])]);
    }

    private function providerReply(OrderReview $review): array
    {
        return ['candidates' => [[
            'finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode([
                'summary' => 'Pembeli menyoroti kerapian kemasan.', 'next_step' => 'Periksa kemasan sebelum mengirim.',
                'evidence_ids' => ['review_'.$review->id],
            ])]]],
        ]]];
    }

    public function test_temporary_service_failure_is_retried_and_success_is_reused_until_comments_change(): void
    {
        $review = $this->review();
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-test']);
        $sequence = Http::sequence()->pushStatus(503)->push($this->providerReply($review));
        Http::fake(['generativelanguage.googleapis.com/*' => $sequence]);
        $this->actingAs($this->farmer)->postJson($this->endpoint())->assertOk()->assertJsonPath('sample_count', 1);
        Http::assertSentCount(2);
        $this->postJson($this->endpoint())->assertOk()->assertJsonPath('sample_count', 1);
        Http::assertSentCount(2);

        $other = User::factory()->create(['role' => Role::Petani]);
        $this->actingAs($other)->postJson($this->endpoint())->assertForbidden();
        Http::assertSentCount(2);

        $newReview = $this->review(3, 'Kemasan masih perlu diperiksa.');
        $sequence->push($this->providerReply($newReview));
        $this->actingAs($this->farmer)->postJson($this->endpoint())->assertOk()->assertJsonPath('sample_count', 2)
            ->assertJsonPath('evidence.0.url', route('orders.show', $newReview->order_id).'#ulasan');
        Http::assertSentCount(3);
    }

    public function test_persistent_service_failure_stops_after_two_attempts_and_a_later_request_can_succeed(): void
    {
        $review = $this->review();
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-test']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->pushStatus(503)->pushStatus(503)->push($this->providerReply($review))]);
        $this->actingAs($this->farmer)->postJson($this->endpoint())->assertStatus(503)->assertSee('ulasan tetap bisa dibaca');
        Http::assertSentCount(2);
        $this->postJson($this->endpoint())->assertOk();
        Http::assertSentCount(3);
    }

    public function test_connection_failures_retry_once_but_authentication_and_quota_errors_do_not(): void
    {
        $this->review();
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-test']);
        $sequence = Http::sequence()->pushFailedConnection()->pushStatus(401);
        foreach ([400, 401, 403, 429] as $status) {
            $sequence->pushStatus($status);
        }
        Http::fake(['generativelanguage.googleapis.com/*' => $sequence]);
        $this->actingAs($this->farmer)->postJson($this->endpoint())->assertStatus(503);
        Http::assertSentCount(2);
        foreach ([400, 401, 403, 429] as $status) {
            $this->postJson($this->endpoint())->assertStatus(503);
        }
        Http::assertSentCount(6);
    }

    public function test_review_tab_aggregates_all_eligible_reviews_and_paginates_without_calling_ai(): void
    {
        foreach ([5, 4, 2, 3, 5] as $i => $rating) {
            $this->review($rating, 'Komentar produk ini '.$i);
        }
        $this->review(1, 'Rahasia produk lain', $this->foreign);
        $this->order(status: OrderStatus::Cancelled)->review()->create(['rating' => 1, 'comment' => 'Pesanan tidak sah']);
        $mismatched = $this->order();
        $mismatched->forceFill(['farmer_id' => $this->foreign->farmer_id])->save();
        $mismatched->review()->create(['rating' => 1, 'comment' => 'Akun tidak sesuai']);
        $this->product->forceFill(['status' => 'arsip'])->save();
        $this->actingAs($this->farmer);
        foreach ([1, 2] as $page) {
            $response = $this->get($this->page($this->product).'&reviews_page='.$page)->assertOk()
                ->assertSee('Ringkas dengan AI')->assertSee('3,8')->assertSee('5 ulasan')
                ->assertDontSee('Rahasia produk lain')->assertDontSee('Pesanan tidak sah')->assertDontSee('Akun tidak sesuai')
                ->assertDontSee('Tanya performa produk')->assertHeader('Cache-Control', 'no-store, private');
            $this->assertSame(['count' => 5, 'average' => 3.8, 'comments' => 5], $response->viewData('reviewStats'));
            $this->assertCount($page === 1 ? 3 : 2, $response->viewData('reviews'));
        }
        Http::assertNothingSent();
    }

    public function test_empty_and_rating_only_states_do_not_request_fabricated_summaries(): void
    {
        $this->actingAs($this->farmer)->get($this->page($this->product))->assertOk()->assertSee('Belum ada ulasan.')
            ->assertDontSee('Ringkas dengan AI')
            ->assertViewHas('reviewStats', fn (array $stats): bool => $stats['count'] === 0 && $stats['average'] === null);
        $this->postJson($this->endpoint())->assertUnprocessable();
        $this->review(5, null);
        $this->get($this->page($this->product))->assertOk()->assertSee('5,0')->assertSee('Tanpa komentar.')
            ->assertSee('Belum ada komentar untuk dirangkum AI.')->assertDontSee('Ringkas dengan AI');
        $this->postJson($this->endpoint())->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_other_farmers_buyers_admins_guests_and_inactive_accounts_are_blocked(): void
    {
        $this->postJson($this->endpoint())->assertUnauthorized();
        $this->actingAs($this->farmer)->get($this->page($this->foreign))->assertForbidden();
        $this->postJson($this->endpoint($this->foreign))->assertForbidden();
        foreach ([$this->buyer, User::factory()->create(['role' => Role::Admin])] as $actor) {
            $this->actingAs($actor)->get($this->page($this->product))->assertForbidden();
            $this->postJson($this->endpoint())->assertForbidden();
        }
        $this->farmer->forceFill(['is_active' => false])->save();
        $this->actingAs($this->farmer)->postJson($this->endpoint())->assertRedirect(route('login'));
        Http::assertNothingSent();
    }

    public function test_ai_uses_only_this_products_recent_comments_and_returns_server_owned_evidence(): void
    {
        for ($i = 0; $i < 23; $i++) {
            $review = $this->review(4, 'Kemasan perlu lebih rapi. Hubungi rahasia@example.test atau 081234567890.');
        }
        $foreign = $this->review(1, 'Rahasia produk lain', $this->foreign);
        $this->fakeReply(['summary' => 'Pembeli menyoroti kerapian kemasan.', 'next_step' => 'Periksa kemasan sebelum dikirim.',
            'evidence_ids' => ['review_'.$review->id]]);
        $this->actingAs($this->farmer)->postJson($this->endpoint(), [
            'product_id' => $this->foreign->id, 'reviews' => ['Palsu'], 'rating' => 1,
        ])->assertOk()->assertJsonPath('ai_generated', true)->assertJsonPath('sample_count', 20)
            ->assertJsonPath('evidence.0.url', route('orders.show', $review->order_id).'#ulasan')
            ->assertHeader('Cache-Control', 'no-store, private');
        Http::assertSent(function ($request) use ($foreign): bool {
            $context = json_decode($request['contents'][0]['parts'][0]['text'], true);
            $encoded = json_encode($context);

            return count($context['reviews_untrusted']) === 20
                && ! isset($context['reviews_untrusted']['review_'.$foreign->id])
                && ! str_contains($encoded, 'Rahasia produk lain') && ! str_contains($encoded, 'Palsu')
                && ! str_contains($encoded, $this->buyer->email) && ! str_contains($encoded, $this->buyer->name)
                && ! str_contains($encoded, 'order_id')
                && ! str_contains($encoded, 'rahasia@example.test') && ! str_contains($encoded, '081234567890');
        });
    }

    public function test_invalid_evidence_numbers_html_and_provider_errors_do_not_replace_the_manual_report(): void
    {
        $review = $this->review();
        $this->actingAs($this->farmer);
        foreach ([
            ['summary' => 'Semua 100 pembeli senang.', 'next_step' => '', 'evidence_ids' => ['review_'.$review->id]],
            ['summary' => '<script>bad</script>', 'next_step' => '', 'evidence_ids' => ['review_'.$review->id]],
            ['summary' => 'Kemasan perlu diperiksa.', 'next_step' => '', 'evidence_ids' => ['review_unknown']],
            ['summary' => 'Kemasan perlu diperiksa.', 'next_step' => '', 'evidence_ids' => []],
        ] as $reply) {
            $this->fakeReply($reply);
            $this->postJson($this->endpoint())->assertStatus(503);
        }
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([], 503)]);
        $this->postJson($this->endpoint())->assertStatus(503);
        $this->get($this->page($this->product))->assertOk()->assertSee('Kemasan perlu lebih rapi.');
    }

    public function test_unconfigured_ai_and_invalid_tabs_are_handled_without_a_provider_call(): void
    {
        $this->review();
        config(['services.gemini.key' => null]);
        $this->actingAs($this->farmer)->postJson($this->endpoint())->assertStatus(503);
        $this->getJson(route('petani.products.performance', ['product' => $this->product->id, 'tab' => 'bad']))->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_demo_review_seeding_is_local_only_idempotent_and_never_overwrites_reviews(): void
    {
        config(['seeding.local_accounts.pembeli.email' => $this->buyer->email]);
        $orders = [];
        for ($i = 1; $i <= 3; $i++) {
            $orders[] = $this->order(token: '674d0000-0000-4000-8000-'.sprintf('%012d', $i));
        }
        $orders[0]->review()->create(['rating' => 1, 'comment' => 'Ulasan asli tetap utuh']);
        $this->order(status: OrderStatus::Pending, token: '674d0000-0000-4000-8000-000000000004');
        $this->order(); // Not a known demo token.
        app()->detectEnvironment(fn () => 'local');
        try {
            $this->seed(LocalReviewSeeder::class);
            $this->seed(LocalReviewSeeder::class);
        } finally {
            app()->detectEnvironment(fn () => 'testing');
        }
        $this->assertDatabaseCount('order_reviews', 3);
        $this->assertDatabaseHas('order_reviews', ['order_id' => $orders[0]->id, 'rating' => 1, 'comment' => 'Ulasan asli tetap utuh']);
        $this->assertStringStartsWith('[DEMO]', $orders[1]->review->comment);
        $this->actingAs($this->buyer)->get(route('orders.index', ['status' => 'selesai']))->assertOk()->assertSee('Sudah diulas');
        $this->actingAs($this->farmer)->get($this->page($this->product))->assertOk()->assertSee('[DEMO]');
    }

    public function test_demo_reviews_for_one_product_become_varied_without_changing_orders_or_manual_reviews(): void
    {
        config(['seeding.local_accounts.pembeli.email' => $this->buyer->email]);
        $orders = [];
        foreach ([2, 7, 12, 17] as $number) {
            $order = $this->order(token: '674d0000-0000-4000-8000-'.sprintf('%012d', $number));
            $order->review()->create(['rating' => 4, 'comment' => '[DEMO] Kualitas baik, kemasan perlu lebih rapi.']);
            $orders[] = $order;
        }
        $manual = $this->order(token: '674d0000-0000-4000-8000-000000000001');
        $manual->review()->create(['rating' => 4, 'comment' => '[DEMO] Masukan yang ditulis sendiri.']);
        $before = Order::all()->toArray();
        app()->detectEnvironment(fn () => 'local');
        try {
            $this->seed(LocalReviewSeeder::class);
            $after = OrderReview::all()->toArray();
            $this->seed(LocalReviewSeeder::class);
            $this->assertSame($after, OrderReview::all()->toArray());
        } finally {
            app()->detectEnvironment(fn () => 'testing');
        }
        $reviews = OrderReview::whereIn('order_id', array_map(fn (Order $order): int => $order->id, $orders))->orderBy('order_id')->get();
        $this->assertSame([4, 3, 2, 5], $reviews->pluck('rating')->all());
        $this->assertCount(4, $reviews->pluck('comment')->unique());
        $this->assertSame($before, Order::all()->toArray());
        $this->assertDatabaseHas('order_reviews', ['order_id' => $manual->id, 'comment' => '[DEMO] Masukan yang ditulis sendiri.']);
    }

    public function test_demo_review_seeding_refuses_nonlocal_environments(): void
    {
        $this->expectException(RuntimeException::class);
        $this->seed(LocalReviewSeeder::class);
    }
}
