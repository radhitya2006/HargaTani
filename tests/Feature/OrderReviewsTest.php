<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\OrderReview;
use App\Models\Product;
use App\Models\User;
use App\Services\MarketplaceOrders;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class OrderReviewsTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private User $farmer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buyer = User::factory()->create(['role' => Role::Pembeli]);
        $this->farmer = User::factory()->create(['role' => Role::Petani]);
        $this->product = Product::forceCreate([
            'farmer_id' => $this->farmer->id, 'name' => 'Cabai Panen Segar', 'commodity' => 'cabai-merah-besar',
            'description' => 'Hasil panen.', 'photo_path' => 'test.jpg', 'price_per_kg' => 25000,
            'stock_kg' => '10.00', 'harvested_on' => today()->toDateString(), 'district' => 'Tabanan',
            'pickup_location' => 'Pasar Tabanan', 'status' => ProductStatus::Active,
        ]);
    }

    private function order(OrderStatus $status = OrderStatus::Completed, ?User $buyer = null, ?Product $product = null): Order
    {
        $listing = $product ?? $this->product;

        return Order::forceCreate([
            'product_id' => $listing->id, 'buyer_id' => ($buyer ?? $this->buyer)->id, 'farmer_id' => $listing->farmer_id,
            'status' => $status, 'submission_token' => (string) Str::uuid(),
            'quantity_kg' => '1.00', 'price_per_kg' => 25000, 'total_price' => 25000,
        ]);
    }

    public function test_completed_purchase_can_be_reviewed_from_orders_and_is_visible_to_its_farmer(): void
    {
        $orders = app(MarketplaceOrders::class);
        $order = $orders->place($this->buyer, $this->product, '1', 25000, (string) Str::uuid(), null);
        $orders->transition($this->farmer, $order, OrderStatus::Accepted, null);
        $this->actingAs($this->buyer)->patch(route('orders.update', [$order, OrderStatus::Completed]))
            ->assertRedirect(route('orders.show', $order));

        $this->get(route('orders.index', ['status' => 'selesai']))->assertOk()->assertSee('Beri ulasan')
            ->assertSee(route('orders.show', $order).'#ulasan');
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Kirim ulasan')
            ->assertSee('Komentar (opsional)');
        $this->post(route('orders.review', $order), [
            'rating' => 5, 'comment' => '  Segar dan sesuai pesanan.  ',
            'order_id' => 999999, 'buyer_id' => $this->farmer->id, 'product_id' => 999999,
        ])->assertRedirect(route('orders.show', $order).'#ulasan')->assertSessionHas('status');

        $review = OrderReview::query()->sole();
        $this->assertSame($order->id, $review->order_id);
        $this->assertSame($this->buyer->id, $review->order->buyer_id);
        $this->assertSame($this->product->id, $review->order->product_id);
        $this->assertSame(5, $review->rating);
        $this->assertSame('Segar dan sesuai pesanan.', $review->comment);
        $this->assertSame($review->id, $this->product->reviews()->sole()->id);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Ulasan Anda')
            ->assertSee('Pembelian terverifikasi')->assertSee('Segar dan sesuai pesanan.')->assertDontSee('Kirim ulasan');
        $this->get(route('orders.index'))->assertOk()->assertSee('Sudah diulas')->assertDontSee('Beri ulasan');
        $this->actingAs($this->farmer)->get(route('orders.show', $order))->assertOk()
            ->assertSee('Ulasan pembeli')->assertSee('Segar dan sesuai pesanan.')->assertDontSee('Kirim ulasan');
        $this->assertSame('9.00', $this->product->refresh()->stock_kg);
        $this->assertSame(OrderStatus::Completed, $order->refresh()->status);
        $this->assertCount(3, $order->statusChanges);
    }

    public function test_only_completed_orders_show_or_accept_the_review_form(): void
    {
        $this->actingAs($this->buyer);
        foreach ([OrderStatus::Pending, OrderStatus::Accepted, OrderStatus::Rejected, OrderStatus::Cancelled] as $status) {
            $order = $this->order($status);
            $this->get(route('orders.show', $order))->assertOk()->assertDontSee('Kirim ulasan');
            $this->post(route('orders.review', $order), ['rating' => 5])->assertForbidden();
        }
        $this->get(route('orders.index'))->assertOk()->assertDontSee('Beri ulasan');
        $this->assertDatabaseCount('order_reviews', 0);
    }

    public function test_other_buyers_farmers_admins_guests_and_inactive_accounts_cannot_submit(): void
    {
        $order = $this->order();
        $url = route('orders.review', $order);
        $this->postJson($url, ['rating' => 5])->assertUnauthorized();
        foreach ([$this->farmer, User::factory()->create(['role' => Role::Admin]), User::factory()->create(['role' => Role::Pembeli])] as $actor) {
            $this->actingAs($actor)->postJson($url, ['rating' => 5])->assertForbidden();
        }
        $this->get(route('orders.show', $order))->assertForbidden();
        $this->buyer->forceFill(['is_active' => false])->save();
        $this->actingAs($this->buyer)->postJson($url, ['rating' => 5])->assertRedirect(route('login'));
        $this->assertDatabaseCount('order_reviews', 0);
    }

    public function test_rating_and_comment_validation_preserve_the_form_without_creating_reviews(): void
    {
        $order = $this->order();
        $this->actingAs($this->buyer);
        foreach ([null, 0, 6, -1, 1.5, 'bad', ['5']] as $rating) {
            $this->from(route('orders.show', $order))->post(route('orders.review', $order), ['rating' => $rating, 'comment' => 'Draf saya'])
                ->assertSessionHasErrors('rating');
            $this->get(route('orders.show', $order))->assertOk()->assertSee('Draf saya');
        }
        foreach ([['bad'], str_repeat('a', 501)] as $comment) {
            $this->postJson(route('orders.review', $order), ['rating' => 5, 'comment' => $comment])
                ->assertUnprocessable()->assertJsonValidationErrors('comment');
        }
        $this->assertDatabaseCount('order_reviews', 0);
    }

    public function test_comment_is_optional_and_repeated_submissions_do_not_overwrite_a_review(): void
    {
        $order = $this->order();
        $this->actingAs($this->buyer)->post(route('orders.review', $order), ['rating' => 4])->assertRedirect();
        $this->post(route('orders.review', $order), ['rating' => 1, 'comment' => 'Do not overwrite'])->assertRedirect();
        $this->assertDatabaseCount('order_reviews', 1);
        $this->assertDatabaseHas('order_reviews', ['order_id' => $order->id, 'rating' => 4, 'comment' => null]);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('4/5')->assertDontSee('Kirim ulasan');
    }

    public function test_each_completed_purchase_has_its_own_review_and_product_relations_stay_separate(): void
    {
        $otherProduct = $this->product->replicate();
        $otherProduct->name = 'Produk lain';
        $otherProduct->save();
        $this->actingAs($this->buyer);
        foreach ([$this->order(), $this->order(), $this->order(product: $otherProduct)] as $order) {
            $this->post(route('orders.review', $order), ['rating' => 5])->assertRedirect();
        }
        $this->assertSame(2, $this->product->reviews()->count());
        $this->assertSame(1, $otherProduct->reviews()->count());
        $this->assertDatabaseCount('order_reviews', 3);
    }

    public function test_archiving_products_and_deleting_buyer_accounts_do_not_erase_reviews(): void
    {
        $order = $this->order();
        $this->product->forceFill(['status' => ProductStatus::Archived])->save();
        $this->actingAs($this->buyer)->post(route('orders.review', $order), ['rating' => 5, 'comment' => 'Ulasan pembelian selesai'])
            ->assertRedirect();
        $this->buyer->delete();
        $this->assertNull($order->refresh()->buyer_id);
        $this->assertSame(1, $this->product->reviews()->count());
        $this->actingAs($this->farmer)->get(route('orders.show', $order))->assertOk()->assertSee('Ulasan pembelian selesai');
    }

    public function test_review_text_is_escaped_and_no_edit_or_delete_endpoint_is_exposed(): void
    {
        $order = $this->order();
        $this->actingAs($this->buyer)->post(route('orders.review', $order), ['rating' => 5, 'comment' => '<script>alert("x")</script>'])
            ->assertRedirect();
        $this->get(route('orders.show', $order))->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(', false);
        $this->delete(route('orders.review', $order))->assertMethodNotAllowed();
        $this->put(route('orders.review', $order), ['rating' => 1])->assertMethodNotAllowed();
        $this->assertDatabaseCount('order_reviews', 1);
    }

    public function test_database_rejects_a_second_review_for_the_same_order(): void
    {
        $order = $this->order();
        $order->review()->create(['rating' => 5]);
        $this->expectException(QueryException::class);
        $order->review()->create(['rating' => 4]);
    }

    public function test_missing_orders_are_not_found_and_order_history_cannot_be_deleted_with_a_review(): void
    {
        $this->actingAs($this->buyer)->postJson('/pesanan/999999999/ulasan', ['rating' => 5])->assertNotFound();
        $order = $this->order();
        $order->review()->create(['rating' => 5]);
        $this->expectException(QueryException::class);
        $order->delete();
    }
}
