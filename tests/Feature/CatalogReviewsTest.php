<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CatalogReviewsTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $farmer = User::factory()->create(['role' => Role::Petani]);
        $this->buyer = User::factory()->create([
            'role' => Role::Pembeli, 'name' => 'Identitas Pembeli Rahasia',
            'email' => 'pembeli-rahasia@example.test', 'transaction_contact' => 'Kontak transaksi rahasia',
        ]);
        $this->product = Product::forceCreate([
            'farmer_id' => $farmer->id, 'name' => 'Cabai Pilihan', 'commodity' => 'cabai-merah-besar',
            'description' => 'Hasil panen.', 'photo_path' => 'test.jpg', 'price_per_kg' => 25000,
            'stock_kg' => '0.00', 'harvested_on' => today()->toDateString(), 'district' => 'Tabanan',
            'pickup_location' => 'Pasar Tabanan', 'status' => 'aktif',
        ]);
    }

    private function review(int $rating, ?string $comment, array $fields = []): Order
    {
        $order = Order::forceCreate($fields + [
            'product_id' => $this->product->id, 'farmer_id' => $this->product->farmer_id,
            'buyer_id' => $this->buyer->id, 'status' => OrderStatus::Completed,
            'submission_token' => (string) Str::uuid(), 'quantity_kg' => '1.00',
            'price_per_kg' => 25000, 'total_price' => 25000, 'notes' => 'Catatan transaksi rahasia',
        ]);
        $order->review()->create(['rating' => $rating, 'comment' => $comment]);

        return $order;
    }

    public function test_public_reviews_share_completed_order_scope_and_all_page_rating_without_requesting_ai(): void
    {
        foreach ([5, 4, 2, 3, 5] as $index => $rating) {
            $this->review($rating, 'Masukan produk '.$index);
        }
        $this->review(1, 'Ulasan dibatalkan', ['status' => OrderStatus::Cancelled]);
        $other = User::factory()->create(['role' => Role::Petani]);
        $this->review(1, 'Relasi petani salah', ['farmer_id' => $other->id]);
        $foreign = $this->product->replicate();
        $foreign->name = 'Produk lain';
        $foreign->save();
        $this->review(1, 'Komentar produk lain', ['product_id' => $foreign->id]);

        foreach ([1, 2] as $page) {
            $response = $this->get(route('catalog.show', [$this->product, 'reviews_page' => $page]))
                ->assertOk()->assertSee('3,8')->assertSee('5 ulasan')->assertSee('Pembelian terverifikasi')
                ->assertDontSee('Ulasan dibatalkan')->assertDontSee('Relasi petani salah')
                ->assertDontSee('Komentar produk lain')->assertDontSee('Ringkas dengan AI');
            $this->assertSame(['count' => 5, 'average' => 3.8, 'comments' => 5], $response->viewData('reviewStats'));
            $this->assertCount($page === 1 ? 3 : 2, $response->viewData('reviews'));
        }
        $this->get(route('catalog.show', $this->product))->assertSee(
            route('catalog.show', [$this->product, 'reviews_page' => 2]).'#ulasan-pembeli'
        );
        Http::assertNothingSent();
    }

    public function test_public_comments_are_escaped_and_contacts_and_private_order_details_are_hidden(): void
    {
        $order = $this->review(4, '<script>alert("x")</script> Hubungi kontak@example.test atau 081234567890.');
        $this->get(route('catalog.show', $this->product))->assertOk()
            ->assertSee('<script>alert("x")</script>')->assertDontSee('<script>alert("x")</script>', false)
            ->assertSee('[kontak disamarkan]')->assertDontSee('kontak@example.test')->assertDontSee('081234567890')
            ->assertDontSee($this->buyer->name)->assertDontSee($this->buyer->email)
            ->assertDontSee($this->buyer->transaction_contact)->assertDontSee('Catatan transaksi rahasia')
            ->assertDontSee(route('orders.show', $order))->assertDontSee('Kirim ulasan');
        $this->buyer->delete();
        $this->get(route('catalog.show', $this->product))->assertOk()->assertSee('1 ulasan');
        Http::assertNothingSent();
    }

    public function test_empty_rating_only_and_out_of_range_pages_have_clear_states(): void
    {
        $this->get(route('catalog.show', $this->product))->assertOk()->assertSee('Belum ada ulasan.')
            ->assertViewHas('reviewStats', fn (array $stats): bool => $stats['average'] === null);
        $this->review(5, null);
        $this->get(route('catalog.show', $this->product))->assertOk()->assertSee('5,0')->assertSee('Tanpa komentar.');
        $this->get(route('catalog.show', [$this->product, 'reviews_page' => 99]))->assertOk()
            ->assertSee('Halaman ini kosong.')->assertSee('Lihat ulasan')->assertDontSee('Belum ada ulasan.');
    }

    public function test_reviews_do_not_make_hidden_products_or_inactive_farmers_public(): void
    {
        $this->review(5, 'Ulasan privat');
        foreach (['draf', 'arsip'] as $status) {
            $this->product->forceFill(['status' => $status])->save();
            $this->get(route('catalog.show', $this->product))->assertNotFound()->assertDontSee('Ulasan privat');
        }
        $this->product->forceFill(['status' => 'aktif'])->save();
        $this->product->farmer->forceFill(['is_active' => false])->save();
        $this->get(route('catalog.show', $this->product))->assertNotFound();
    }
}
