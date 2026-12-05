<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\OrderReview;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class OrderReviewConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    public function test_concurrent_submissions_return_the_same_original_review(): void
    {
        $farmer = User::factory()->create(['role' => Role::Petani]);
        $buyer = User::factory()->create(['role' => Role::Pembeli]);
        $product = Product::forceCreate([
            'farmer_id' => $farmer->id, 'name' => 'Produk uji ulasan', 'commodity' => 'bawang-merah',
            'description' => 'Produk uji.', 'photo_path' => 'test.jpg', 'price_per_kg' => 25000,
            'stock_kg' => '0.00', 'harvested_on' => today()->toDateString(), 'district' => 'Tabanan',
            'pickup_location' => 'Pasar Tabanan', 'status' => 'arsip',
        ]);
        $order = Order::forceCreate([
            'product_id' => $product->id, 'buyer_id' => $buyer->id, 'farmer_id' => $farmer->id,
            'status' => OrderStatus::Completed, 'submission_token' => (string) Str::uuid(),
            'quantity_kg' => '1.00', 'price_per_kg' => 25000, 'total_price' => 25000,
        ]);
        $this->assertSame('hargatani_testing', DB::connection()->getDatabaseName());
        $workers = [$this->worker($order, 3), $this->worker($order, 5)];

        try {
            DB::transaction(function () use ($order, $workers): void {
                Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
                foreach ($workers as $worker) {
                    $worker->start();
                }
                foreach ($workers as $worker) {
                    $this->assertTrue($worker->waitUntil(fn ($type, $output) => $type === Process::OUT && str_contains($output, 'locking order')), $worker->getErrorOutput());
                }
            });
            $results = [];
            foreach ($workers as $worker) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput().$worker->getOutput());
                $results[] = trim(substr($worker->getOutput(), strpos($worker->getOutput(), "\n") + 1));
            }
            $this->assertSame($results[0], $results[1]);
            $this->assertDatabaseCount('order_reviews', 1);
            $review = OrderReview::query()->sole();
            $this->assertSame('review:'.$review->id.':'.$review->rating, $results[0]);
            $this->assertSame('Rating '.$review->rating, $review->comment);
        } finally {
            foreach ($workers as $worker) {
                $worker->stop(0);
            }
        }
    }

    private function worker(Order $order, int $rating): Process
    {
        $code = <<<'PHP'
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            $db = Illuminate\Support\Facades\DB::connection();
            if ($db->getDatabaseName() !== 'hargatani_testing') {
                throw new RuntimeException('Expected the isolated testing database.');
            }
            $db->beforeExecuting(static function (string $query): void {
                if (str_contains($query, 'from `orders`') && str_contains($query, 'for update')) {
                    echo "locking order\n";
                    flush();
                }
            });
            $order = App\Models\Order::query()->findOrFail($argv[1]);
            $review = $app->make(App\Actions\CreateOrderReview::class)
                ->handle($order->buyer, $order, (int) $argv[2], 'Rating '.$argv[2]);
            echo 'review:'.$review->id.':'.$review->rating;
            PHP;

        return new Process(
            [PHP_BINARY, '-r', $code, (string) $order->id, (string) $rating], base_path(),
            ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'hargatani_testing', 'DB_URL' => ''],
            timeout: 20,
        );
    }
}
